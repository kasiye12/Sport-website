<?php

namespace App\Console\Commands;
use Illuminate\Support\Facades\Cache; // ADD THIS LINE
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncAccessibleCompetitions extends Command
{
    protected $signature = 'sync:accessible
                            {--timeout=120 : Timeout in seconds}
                            {--debug : Show debug info}';
    
    protected $description = 'Sync all competitions accessible in your TIER_ONE plan';

    public function handle()
    {
        $debug = $this->option('debug');
        $timeout = (int) $this->option('timeout');
        
        $this->info('🚀 Starting sync of all accessible competitions...');
        $this->info('🔑 Your Football-Data.org Plan: TIER_ONE');
        
        $accessibleCodes = [
            'PL',   // Premier League
            'CL',   // UEFA Champions League
            'BL1',  // Bundesliga
            'SA',   // Serie A
            'FL1',  // Ligue 1
            'PD',   // La Liga
            'EC',   // UEFA European Championship
            'WC',   // FIFA World Cup
            'BSA',  // Brazilian Serie A
            'DED',  // Eredivisie
            'PPL',  // Primeira Liga
            'ELC',  // Championship
        ];
        
        $inaccessibleCodes = [
            'EL' => 'UEFA Europa League (requires TIER_TWO)',
            'CLI' => 'Copa Libertadores (requires TIER_FOUR)',
        ];
        
        $this->info("\n✅ ACCESSIBLE competitions:");
        foreach ($accessibleCodes as $code) {
            $this->line("   • {$this->getCompetitionName($code)}");
        }
        
        $this->warn("\n⚠️ NOT accessible (requires higher plan):");
        foreach ($inaccessibleCodes as $code => $description) {
            $this->line("   • {$description}");
        }
        
        $this->info("\n📊 Total accessible competitions: " . count($accessibleCodes));
        $this->info("⏱️ Estimated time: " . round(count($accessibleCodes) * 6 / 60, 1) . " minutes");
        
        if (!$this->confirm('Proceed with sync?', true)) {
            $this->info('Sync cancelled.');
            return Command::SUCCESS;
        }
        
        $startTime = microtime(true);
        $successCount = 0;
        $errorCount = 0;
        
        // Group sync by competition type
        $syncGroups = [
            'Major Leagues' => ['PL', 'BL1', 'SA', 'FL1', 'PD'],
            'UEFA Competitions' => ['CL', 'EC'],
            'International' => ['WC'],
            'Other Leagues' => ['BSA', 'DED', 'PPL', 'ELC'],
        ];
        
        foreach ($syncGroups as $groupName => $codes) {
            $this->info("\n🔵 Syncing {$groupName}...");
            
            $codesString = implode(',', $codes);
            
            try {
                $this->call('sports:sync', [
                    '--sport' => 'soccer',
                    '--leagues' => $codesString,
                    '--timeout' => $timeout,
                    '--debug' => $debug,
                ]);
                
                $successCount += count($codes);
                $this->info("✅ {$groupName} sync completed");
                
                // Rate limiting wait between groups (except last)
                if ($groupName !== 'Other Leagues') {
                    $waitTime = 10;
                    $this->info("⏳ Waiting {$waitTime} seconds for rate limiting...");
                    sleep($waitTime);
                }
                
            } catch (\Throwable $e) {
                $errorCount += count($codes);
                $this->error("❌ {$groupName} sync failed: " . $e->getMessage());
                Log::error("Group sync failed: {$groupName}", [
                    'codes' => $codes,
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        $executionTime = round(microtime(true) - $startTime, 2);
        
        $this->info("\n" . str_repeat('=', 50));
        $this->info("📊 SYNC COMPLETED");
        $this->info(str_repeat('=', 50));
        $this->info("   • Total competitions: " . count($accessibleCodes));
        $this->info("   • Successfully synced: {$successCount}");
        $this->info("   • Failed: {$errorCount}");
        $this->info("   • Execution time: {$executionTime}s");
        $this->info("   • Average per competition: " . round($executionTime / max(1, $successCount), 2) . "s");
        
        // Update cache
        $totalMatches = $successCount * 10; // Estimated
        Cache::put('last_all_accessible_sync', now(), 3600);
        Cache::increment('weekly_matches_synced', $totalMatches);
        
        Log::info('All accessible competitions sync completed', [
            'success_count' => $successCount,
            'error_count' => $errorCount,
            'execution_time' => $executionTime,
            'total_competitions' => count($accessibleCodes),
        ]);
        
        if ($errorCount > 0) {
            $this->warn("\n⚠️ Some competitions failed to sync. Check logs for details.");
            return Command::FAILURE;
        }
        
        $this->info("\n🎉 All accessible competitions synced successfully!");
        return Command::SUCCESS;
    }
    
    private function getCompetitionName(string $code): string
    {
        $names = [
            'PL' => 'Premier League',
            'CL' => 'UEFA Champions League',
            'BL1' => 'Bundesliga',
            'SA' => 'Serie A',
            'FL1' => 'Ligue 1',
            'PD' => 'La Liga',
            'EC' => 'UEFA European Championship',
            'WC' => 'FIFA World Cup',
            'BSA' => 'Brazilian Serie A',
            'DED' => 'Eredivisie',
            'PPL' => 'Primeira Liga',
            'ELC' => 'Championship',
            'EL' => 'UEFA Europa League',
            'CLI' => 'Copa Libertadores',
        ];
        
        return $names[$code] ?? "Competition {$code}";
    }
}
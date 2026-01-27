<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class AutoUpdateDaemon extends Command
{
    protected $signature = 'auto:update
        {--interval=60 : Interval in seconds between syncs}
        {--max-runtime=0 : Maximum runtime in seconds (0 for unlimited)}';
    
    protected $description = 'Continuous auto-update daemon for sports data';

    public function handle()
    {
        $this->info('🚀 Starting continuous auto-update daemon...');
        $this->info('Press Ctrl+C to stop');
        
        $interval = (int) $this->option('interval');
        $maxRuntime = (int) $this->option('max-runtime');
        $startTime = time();
        
        $cycle = 0;
        
        while (true) {
            $cycle++;
            $currentTime = time();
            
            // Check max runtime
            if ($maxRuntime > 0 && ($currentTime - $startTime) >= $maxRuntime) {
                $this->info("⏰ Maximum runtime reached ({$maxRuntime}s). Stopping.");
                break;
            }
            
            $this->info("\n🔄 Cycle #{$cycle} - " . date('Y-m-d H:i:s'));
            
            try {
                // Run sync commands
                $this->runSyncCycle();
                
            } catch (\Throwable $e) {
                $this->error("❌ Error in cycle #{$cycle}: " . $e->getMessage());
                Log::error('Auto-update error', ['error' => $e->getMessage()]);
            }
            
            // Wait for next cycle
            if ($interval > 0) {
                $this->info("⏳ Waiting {$interval} seconds before next cycle...");
                
                // Countdown display
                for ($i = $interval; $i > 0; $i--) {
                    if ($i % 10 === 0 || $i <= 5) {
                        echo "Next sync in {$i} seconds...\r";
                    }
                    sleep(1);
                }
                echo "\n";
            }
        }
        
        $this->info('✅ Auto-update daemon stopped.');
        return Command::SUCCESS;
    }
    
    protected function runSyncCycle(): void
    {
        // 1. Sync live matches (every cycle)
        $this->info('🔥 Syncing live matches...');
        $this->call('sports:sync', [
            '--live' => true,
            '--no-wait' => true,
            '--retry' => 2
        ]);
        
        // 2. Sync today's matches (every 5 cycles)
        if (time() % 300 < 60) { // Every ~5 minutes
            $this->info('📅 Syncing today\'s matches...');
            $this->call('sports:sync', [
                '--today' => true,
                '--no-wait' => true,
                '--clean-duplicates' => true
            ]);
        }
        
        // 3. Full sync (every 30 cycles ~30 minutes)
        if (time() % 1800 < 60) {
            $this->info('🔄 Running full sync...');
            $this->call('sports:sync', [
                '--full' => true,
                '--clean-duplicates' => true
            ]);
        }
        
        // 4. League rotation
        $leagues = ['PL', 'BL1', 'SA', 'FL1', 'PD', 'CL', 'EC'];
        $leagueIndex = (time() / 300) % count($leagues); // Rotate every 5 minutes
        $league = $leagues[(int)$leagueIndex];
        
        $this->info("🏆 Syncing {$league}...");
        $this->call('sports:sync', [
            '--leagues' => $league,
            '--today' => true,
            '--no-wait' => true
        ]);
    }
}
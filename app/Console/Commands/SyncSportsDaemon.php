<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncSportsDaemon extends Command
{
    protected $signature = 'sports:daemon
    {--competitions= : Comma-separated competition codes}
    {--interval=30 : Sync interval in seconds}
    {--max-runtime=7200 : Maximum runtime in seconds (0 for unlimited)}
    {--debug : Show debug info}';
    
    protected $description = 'Run continuous sports data sync daemon';
    
    public function handle(): int
    {
        $this->info('🚀 Starting sports sync daemon...');
        $this->info('Press Ctrl+C to stop');
        
        $interval = (int) $this->option('interval');
        $maxRuntime = (int) $this->option('max-runtime');
        $debug = $this->option('debug');
        $competitions = $this->option('competitions');
        
        $startTime = time();
        $iteration = 0;
        
        while (true) {
            $iteration++;
            $runtime = time() - $startTime;
            
            if ($maxRuntime > 0 && $runtime >= $maxRuntime) {
                $this->info("⏰ Maximum runtime ({$maxRuntime}s) reached");
                break;
            }
            
            $this->info("\n🔄 Iteration #{$iteration} (Runtime: {$runtime}s)");
            
            try {
                // Build command arguments
                $args = ['sports:sync', '--sport=soccer'];
                
                if ($competitions) {
                    $args['--leagues'] = $competitions;
                }
                
                if ($debug) {
                    $args['--debug'] = true;
                }
                
                // Always sync live
                $args['--live'] = true;
                
                // Run sync command
                $this->call('sports:sync', $args);
                
                // Update cache for frontend
                $this->updateFrontendCache();
                
                $this->info("✅ Sync completed. Waiting {$interval} seconds...");
                
            } catch (\Throwable $e) {
                $this->error("❌ Error in iteration #{$iteration}: " . $e->getMessage());
                Log::error('Sync daemon error', [
                    'iteration' => $iteration,
                    'error' => $e->getMessage()
                ]);
            }
            
            // Wait for next iteration
            sleep($interval);
        }
        
        $this->info('👋 Daemon stopped');
        return Command::SUCCESS;
    }
    
    protected function updateFrontendCache(): void
    {
        // Cache live matches for 30 seconds
        $liveMatches = \App\Models\SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->where('status', 'live')
            ->orderBy('match_minute', 'desc')
            ->take(10)
            ->get()
            ->map(function($match) {
                return [
                    'id' => $match->id,
                    'home_team' => $match->homeTeam->name,
                    'away_team' => $match->awayTeam->name,
                    'home_score' => $match->home_team_score,
                    'away_score' => $match->away_team_score,
                    'minute' => $match->match_minute,
                    'league' => $match->league->name,
                    'status' => $match->status,
                    'last_update' => $match->last_sync
                ];
            });
        
        \Illuminate\Support\Facades\Cache::put('frontend_live_matches', $liveMatches, 30);
        
        // Cache upcoming matches
        $upcomingMatches = \App\Models\SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->where('status', 'scheduled')
            ->where('event_date', '>', now())
            ->orderBy('event_date')
            ->take(5)
            ->get();
        
        \Illuminate\Support\Facades\Cache::put('frontend_upcoming_matches', $upcomingMatches, 300);
    }
}
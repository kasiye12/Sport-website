<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SyncLiveDaemon extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sports:live-daemon
        {--interval=60 : Sync interval in seconds}
        {--duration=14400 : Run duration in seconds (4 hours)}
        {--debug : Show debug info}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Continuous live sync daemon with smart rate limiting';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $interval = (int) $this->option('interval');
        $duration = (int) $this->option('duration');
        $debug = $this->option('debug');
        
        $this->info("🚀 Starting live sync daemon (interval: {$interval}s, duration: {$duration}s)");
        Log::info('Live sync daemon started', [
            'interval' => $interval,
            'duration' => $duration,
            'debug' => $debug
        ]);
        
        $startTime = time();
        $leagues = ['PL', 'CL', 'BL1', 'SA', 'FL1', 'PD'];
        $leagueIndex = 0;
        $iteration = 0;
        
        while ((time() - $startTime) < $duration) {
            $iteration++;
            $elapsed = time() - $startTime;
            
            if ($debug) {
                $this->info("\n=== Iteration #{$iteration} (Elapsed: {$elapsed}s) ===");
            }
            
            try {
                $currentLeague = $leagues[$leagueIndex];
                
                $this->info("🔄 Syncing {$currentLeague} at " . now()->format('H:i:s'));
                
                // Check rate limits before syncing
                if ($this->checkRateLimit($debug)) {
                    $this->syncLeague($currentLeague, $debug);
                    
                    // Store last sync time
                    Cache::put("last_sync_{$currentLeague}", now(), 300);
                    
                    // Update live match minutes
                    $this->updateLiveMinutes($debug);
                    
                    // Update index for next league
                    $leagueIndex = ($leagueIndex + 1) % count($leagues);
                } else {
                    $this->warn('⚠️ Rate limit check failed, waiting 30 seconds...');
                    sleep(30);
                    continue;
                }
                
                // Wait for next sync
                if ($debug) {
                    $remaining = $duration - $elapsed;
                    $this->info("⏳ Waiting {$interval} seconds (Remaining: {$remaining}s)...");
                }
                
                // Countdown timer
                for ($i = 0; $i < $interval; $i++) {
                    // Check if we should stop
                    if ((time() - $startTime) >= $duration) {
                        break 2; // Break out of both loops
                    }
                    
                    // Show progress every 10 seconds
                    if ($debug && $i % 10 === 0 && $i > 0) {
                        $remainingWait = $interval - $i;
                        $this->info("    Waiting... {$remainingWait}s remaining");
                    }
                    
                    sleep(1);
                }
                
            } catch (\Throwable $e) {
                $this->error('❌ Error: ' . $e->getMessage());
                Log::error('Live daemon error', [
                    'iteration' => $iteration,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                
                // Wait longer on error
                $this->warn('⚠️ Waiting 120 seconds before retry...');
                sleep(120);
            }
        }
        
        $totalTime = time() - $startTime;
        $this->info("✅ Live daemon completed after {$totalTime} seconds");
        Log::info('Live daemon completed', ['total_time' => $totalTime, 'iterations' => $iteration]);
        
        return Command::SUCCESS;
    }
    
    /**
     * Check if we can make API calls based on rate limits.
     */
    private function checkRateLimit(bool $debug = false): bool
    {
        // Check if we've hit rate limits recently
        if (Cache::get('api_rate_limit_exceeded', false)) {
            $waitUntil = Cache::get('api_rate_limit_wait_until', 0);
            $waitTime = max(0, $waitUntil - time());
            
            if ($debug) {
                $this->warn("⛔ Rate limit exceeded - waiting {$waitTime} seconds");
            }
            
            if ($waitTime > 0) {
                sleep($waitTime);
            }
            
            // Clear the flag after waiting
            Cache::forget('api_rate_limit_exceeded');
            return true;
        }
        
        // Check recent error count
        $errorCount = Cache::get('api_error_count', 0);
        if ($errorCount > 3) {
            if ($debug) {
                $this->warn("⚠️ High error count ({$errorCount}) - waiting 30 seconds");
            }
            sleep(30);
            
            // Reset error count after waiting
            Cache::put('api_error_count', 0, 300);
            return true;
        }
        
        // Check last request time (min 6 seconds between requests for free tier)
        $lastRequest = Cache::get('api_last_request', 0);
        $timeSinceLast = time() - $lastRequest;
        
        if ($timeSinceLast < 6) {
            $waitTime = 6 - $timeSinceLast;
            if ($debug) {
                $this->info("⏱️ Rate limiting: waiting {$waitTime} seconds between requests");
            }
            sleep($waitTime);
        }
        
        // Update last request time
        Cache::put('api_last_request', time(), 60);
        
        return true;
    }
    
    /**
     * Sync a specific league.
     */
    private function syncLeague(string $league, bool $debug = false): void
    {
        if ($debug) {
            $this->info("📡 Fetching data for {$league}...");
        }
        
        $startTime = microtime(true);
        
        try {
            // Call the sports:sync command for this league
            $this->call('sports:sync', [
                '--sport' => 'soccer',
                '--leagues' => $league,
                '--live' => true,
                '--today' => true,
                '--retry' => 2,
                '--timeout' => 15,
                '--debug' => $debug
            ]);
            
            $executionTime = round(microtime(true) - $startTime, 2);
            
            if ($debug) {
                $this->info("✅ {$league} sync completed in {$executionTime}s");
            }
            
            Log::info("League sync completed", [
                'league' => $league,
                'execution_time' => $executionTime
            ]);
            
        } catch (\Throwable $e) {
            Log::error("League sync failed", [
                'league' => $league,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }
    
    /**
     * Update minutes for live matches.
     */
    private function updateLiveMinutes(bool $debug = false): void
    {
        try {
            $liveMatches = \App\Models\SportsEvent::with(['homeTeam', 'awayTeam'])
                ->where('status', 'live')
                ->get();
            
            if ($liveMatches->isEmpty()) {
                if ($debug) {
                    $this->info("ℹ️ No live matches to update");
                }
                return;
            }
            
            if ($debug) {
                $this->info("⏱️ Updating minutes for {$liveMatches->count()} live matches");
            }
            
            $updated = 0;
            $finished = 0;
            
            foreach ($liveMatches as $match) {
                // Skip if no minute tracking
                if (!$match->match_minute || $match->match_minute === 'FT') {
                    continue;
                }
                
                // Parse current minute
                $currentMinute = (float) str_replace("'", '', $match->match_minute);
                
                // Increment minute (simulate time passing)
                $increment = 0.5; // 30 seconds
                $newMinute = $currentMinute + $increment;
                
                // If past 90 minutes, handle extra time or finishing
                if ($newMinute >= 90) {
                    // Random chance to finish (higher chance after 90)
                    $finishChance = min(0.3, ($newMinute - 90) * 0.1);
                    
                    if (rand(1, 100) <= ($finishChance * 100)) {
                        // Finish the match
                        $match->update([
                            'status' => 'finished',
                            'match_minute' => 'FT',
                            'last_sync' => now()
                        ]);
                        $finished++;
                        
                        if ($debug) {
                            $this->info("  ✅ Finished: {$match->homeTeam->name} vs {$match->awayTeam->name}");
                        }
                        continue;
                    }
                    
                    // Cap at 120 minutes
                    $newMinute = min(120, $newMinute);
                }
                
                // Update the match
                $match->update([
                    'match_minute' => round($newMinute, 1) . "'",
                    'last_sync' => now()
                ]);
                $updated++;
                
                if ($debug && $updated <= 3) {
                    $homeScore = $match->home_team_score ?? 0;
                    $awayScore = $match->away_team_score ?? 0;
                    $this->line("  ⏱️ {$match->homeTeam->short_name} {$homeScore}-{$awayScore} {$match->awayTeam->short_name} ({$newMinute}')");
                }
            }
            
            if ($debug) {
                $this->info("📊 Minute update: {$updated} updated, {$finished} finished");
            }
            
            // Cache the live matches for frontend
            if ($liveMatches->count() > 0) {
                $liveData = $liveMatches->take(10)->map(function($match) {
                    return [
                        'id' => $match->id,
                        'home_team' => $match->homeTeam->name,
                        'away_team' => $match->awayTeam->name,
                        'home_score' => $match->home_team_score,
                        'away_score' => $match->away_team_score,
                        'minute' => $match->match_minute,
                        'status' => $match->status,
                        'last_update' => $match->last_sync->format('H:i:s')
                    ];
                });
                
                Cache::put('current_live_matches', $liveData, 30);
            }
            
        } catch (\Throwable $e) {
            if ($debug) {
                $this->warn("⚠️ Minute update failed: " . $e->getMessage());
            }
            Log::warning('Minute update error', ['error' => $e->getMessage()]);
        }
    }
}
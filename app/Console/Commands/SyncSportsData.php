<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Api\FootballDataService;
use App\Models\League;
use App\Models\Team;
use App\Models\SportsEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SyncSportsData extends Command
{
    protected $signature = 'sports:sync
    {--sport=all : all|soccer|basketball|tennis}
    {--uefa : Sync UEFA competitions only}
    {--europa-league : Sync UEFA Europa League only}
    {--full : Sync standings also}
    {--today : Sync only today (UTC-safe)}
    {--live : Force sync live matches}
    {--debug : Show debug info}
    {--force : Force sync even if rate limited}
    {--retry=3 : Number of retry attempts}
    {--timeout=30 : Timeout in seconds}
    {--no-wait : Skip rate limit waiting}
    {--leagues= : Comma-separated league codes (PL,CL,BL1,SA,FL1,PD,EL,EC)}
    {--clean-duplicates : Clean up duplicates before syncing}';  // ADD THIS LINE

    protected $description = 'Sync sports data from Football-Data.org API with advanced rate limiting';

    protected FootballDataService $footballData;
    protected Client $httpClient;
    protected array $rateLimitInfo = [];

    public function __construct(FootballDataService $footballData)
    {
        parent::__construct();
        $this->footballData = $footballData;
        
        $apiKey = $this->getApiKey();
        
        $this->httpClient = new Client([
            'base_uri' => 'https://api.football-data.org/v4/',
            'timeout' => 30,
            'connect_timeout' => 15,
            'headers' => [
                'X-Auth-Token' => $apiKey,
                'Accept' => 'application/json',
                'User-Agent' => 'SportsWebsite/1.0',
            ],
            'verify' => false,
            'http_errors' => false,
        ]);
    }

    public function handle(): int
{
    $this->info('🚀 Starting sports data synchronization...');
    $startTime = microtime(true);
    
    $debug = $this->option('debug');
    $forceLive = $this->option('live');
    $noWait = $this->option('no-wait');
    $retryCount = (int) $this->option('retry');
    $timeout = (int) $this->option('timeout');
    $cleanDuplicates = $this->option('clean-duplicates');

    if ($debug) {
        $this->info("📊 Memory usage at start: " . round(memory_get_usage(true) / 1024 / 1024, 2) . " MB");
    }

    // Clear cache before starting if forced
    if ($forceLive) {
        Cache::forget('api_live_scores');
        Cache::forget('live_matches_data');
        Cache::forget('football_live_matches');
        $this->info('🧹 Live caches cleared.');
    }

    // Check if we need to clean up duplicates first
    if ($cleanDuplicates) {
        $this->info('🧹 Running duplicate cleanup before sync...');
        $this->call('cleanup:duplicates', [
            '--tables' => 'teams,leagues,events',
            '--force' => true,
            '--disable-fk-checks' => true
        ]);
        $this->info('✅ Duplicate cleanup completed.');
        
        // Wait a moment after cleanup
        sleep(2);
    }

    // Check API key
    $apiKey = $this->getApiKey();
    if (empty($apiKey)) {
        $this->error('❌ API key is missing!');
        $this->error('Please check your .env file for FOOTBALL_DATA_API_KEY');
        return Command::FAILURE;
    }

    // Check for UEFA Europa League only sync
    if ($this->option('europa-league')) {
        $this->syncUefaEuropaLeague($debug, $retryCount);
        return Command::SUCCESS;
    }
    
    // Check for all UEFA competitions sync
    if ($this->option('uefa')) {
        $this->info('🏆 Syncing UEFA competitions...');
        $this->syncUefaCompetitions($debug, $retryCount);
        return Command::SUCCESS;
    }

    // Check rate limiting before proceeding
    if (!$noWait && !$this->checkAndWaitForRateLimit($debug)) {
        $this->error('⛔ Rate limit exceeded or API unavailable');
        return Command::FAILURE;
    }

    // Test API connection
    if (!$this->testApiConnection($debug)) {
        $this->error('❌ Cannot proceed - API connection failed!');
        return Command::FAILURE;
    }

    // Sync based on sport
    if (in_array($this->option('sport'), ['all', 'soccer'])) {
        $this->syncSoccerData(
            fullSync: (bool) $this->option('full'),
            todayOnly: (bool) $this->option('today'),
            forceLive: $forceLive,
            debug: $debug,
            retryCount: $retryCount,
            timeout: $timeout,
            noWait: $noWait
        );
    }

    $executionTime = round(microtime(true) - $startTime, 2);
    $this->info("✅ Sports data synchronization completed in {$executionTime}s!");
    
    if ($debug) {
        $this->info("📊 Memory usage at end: " . round(memory_get_usage(true) / 1024 / 1024, 2) . " MB");
    }
    
    // Log sync completion
    Log::info('Sports sync completed', [
        'execution_time' => $executionTime,
        'options' => $this->options(),
        'rate_limit_info' => $this->rateLimitInfo
    ]);
    
    return Command::SUCCESS;
}

    /**
     * Sync UEFA competitions only
     */
    /**
 * Sync UEFA competitions only
 */
/**
 * Sync UEFA competitions only
 */
protected function syncUefaCompetitions(bool $debug = false, int $retryCount = 3): void
{
    $this->info('🏆 Syncing UEFA competitions...');
    $startTime = microtime(true);
    
    // Only sync accessible UEFA competitions
    $accessibleUefaCodes = ['CL', 'EC']; // Only these are in your plan
    $paidUefaCodes = ['EL']; // This requires higher plan
    
    $this->info("ℹ️ Your plan includes: " . implode(', ', $accessibleUefaCodes));
    $this->warn("⚠️ Not accessible (requires higher plan): " . implode(', ', $paidUefaCodes));
    
    $totalMatches = 0;
    $totalCreated = 0;
    $totalUpdated = 0;
    $liveCount = 0;
    
    foreach ($accessibleUefaCodes as $code) {
        $this->info("\n🔵 Processing UEFA competition: {$code}");
        
        try {
            $competition = $this->getCompetitionDirectly($code);
            if (empty($competition)) {
                $this->warn("⚠️ Could not fetch competition {$code}");
                continue;
            }
            
            $league = $this->syncLeague($competition, $debug);
            if (!$league) {
                $this->error("❌ Failed to sync league for {$code}");
                continue;
            }
            
            $matchResult = $this->syncMatchesForLeague($league, $competition, false, $debug, $retryCount);
            
            $totalMatches += $matchResult['count'];
            $totalCreated += $matchResult['created'];
            $totalUpdated += $matchResult['updated'];
            $liveCount += $matchResult['live'];
            
            // Wait for rate limiting between competitions
            if ($code !== end($accessibleUefaCodes)) {
                sleep(6);
            }
            
        } catch (\Throwable $e) {
            $this->error("❌ Failed to sync {$code}: " . $e->getMessage());
        }
    }
    
    $executionTime = round(microtime(true) - $startTime, 2);
    $this->info("\n✅ Accessible UEFA competitions sync completed in {$executionTime}s!");
    $this->info("📊 Summary:");
    $this->info("   • Total matches: {$totalMatches}");
    $this->info("   • Created: {$totalCreated}");
    $this->info("   • Updated: {$totalUpdated}");
    $this->info("   • Live matches: {$liveCount}");
    
    // Show note about UEFA Europa League
    $this->info("\n💡 Note: UEFA Europa League (EL) requires a higher subscription plan.");
    $this->info("   Consider using mock data or a different data source for Europa League.");
}
    /**
     * Sync UEFA Europa League only
     */
    /**
 * Sync UEFA Europa League only
 */
protected function syncUefaEuropaLeague(bool $debug = false, int $retryCount = 3): void
{
    $this->info('🏆 Syncing UEFA Europa League...');
    $startTime = microtime(true);
    
    $this->error("❌ ACCESS DENIED: UEFA Europa League (EL) requires a higher subscription plan!");
    $this->warn("⚠️ Your current plan only includes TIER_ONE competitions.");
    $this->info("💡 Available UEFA competitions in your plan:");
    $this->info("   • UEFA Champions League (CL) - ✅ Accessible");
    $this->info("   • UEFA European Championship (EC) - ✅ Accessible");
    $this->info("\n🔧 Solutions:");
    $this->info("   1. Upgrade your Football-Data.org plan to include UEFA Europa League");
    $this->info("   2. Use mock data for UEFA Europa League (see UefaEuropaLeagueSeeder)");
    $this->info("   3. Use a different API source for Europa League data");
    $this->info("   4. Sync only accessible competitions: --leagues=CL,EC");
    
    $executionTime = round(microtime(true) - $startTime, 2);
    $this->info("\n⏱️ Command completed in {$executionTime}s");
}

    /**
     * Get competition details directly from API
     */
    protected function getCompetitionDirectly(string $code): array
    {
        try {
            $apiKey = $this->getApiKey();
            
            $client = new Client([
                'base_uri' => 'https://api.football-data.org/v4/',
                'timeout' => 30,
                'headers' => [
                    'X-Auth-Token' => $apiKey,
                    'Accept' => 'application/json',
                ],
                'verify' => false,
                'http_errors' => false,
            ]);
            
            $response = $client->get("competitions/{$code}");
            
            if ($response->getStatusCode() === 200) {
                return json_decode($response->getBody(), true);
            }
            
            Log::error('Competition fetch failed: ' . $response->getStatusCode());
            return [];
            
        } catch (\Exception $e) {
            Log::error('Competition fetch failed: ' . $e->getMessage());
            return [];
        }
    }

    protected function checkAndWaitForRateLimit(bool $debug = false): bool
    {
        $cacheKey = 'api_rate_limit_last_request';
        $lastRequest = Cache::get($cacheKey);
        $currentTime = microtime(true);
        
        if ($lastRequest) {
            $elapsed = $currentTime - $lastRequest;
            
            // Free tier: minimum 6 seconds between requests
            if ($elapsed < 6) {
                $waitTime = ceil(6 - $elapsed);
                
                if ($debug) {
                    $this->warn("⏳ Rate limiting: waiting {$waitTime} seconds...");
                }
                
                sleep($waitTime);
            }
        }
        
        // Check recent error count
        $errorCount = Cache::get('api_error_count', 0);
        if ($errorCount >= 5) {
            $this->error('⚠️ Too many recent API errors. Waiting 60 seconds...');
            sleep(60);
            Cache::forget('api_error_count');
        }
        
        Cache::put($cacheKey, microtime(true), 60);
        return true;
    }

    protected function testApiConnection(bool $debug = false): bool
    {
        $this->info('🔧 Testing API connection...');
        
        try {
            $response = $this->httpClient->get('areas/2077', ['timeout' => 10]);
            $statusCode = $response->getStatusCode();
            
            if ($statusCode === 200) {
                $this->info('✅ API connection successful!');
                
                // Store rate limit info
                $headers = $response->getHeaders();
                $this->rateLimitInfo = [
                    'available_minute' => $headers['X-Requests-Available-Minute'][0] ?? 'N/A',
                    'available_day' => $headers['X-Requests-Available-Day'][0] ?? 'N/A',
                    'response_control' => $headers['X-Response-Control'][0] ?? 'N/A',
                ];
                
                if ($debug) {
                    $this->info("📡 Response headers:");
                    $this->info("  X-Requests-Available-Minute: " . $this->rateLimitInfo['available_minute']);
                    $this->info("  X-Requests-Available-Day: " . $this->rateLimitInfo['available_day']);
                }
                
                // Reset error count on success
                Cache::forget('api_error_count');
                
                return true;
            }
            
            // Handle specific error codes
            if ($statusCode === 429) {
                $this->handleRateLimitError($response, $debug);
                return false;
            }
            
            $this->error("❌ API returned status: {$statusCode}");
            $this->incrementErrorCount();
            return false;
            
        } catch (\Exception $e) {
            $this->error('❌ API connection failed: ' . $e->getMessage());
            $this->incrementErrorCount();
            return false;
        }
    }

    protected function handleRateLimitError($response, bool $debug = false): void
    {
        try {
            $body = json_decode($response->getBody(), true);
            $message = $body['message'] ?? 'Rate limit exceeded';
            $waitTime = $body['waitSeconds'] ?? 10;
            
            $this->error("⛔ {$message}");
            $this->error("⏳ Please wait {$waitTime} seconds before trying again.");
            
            // Store rate limit info
            Cache::put('api_rate_limit_wait_until', time() + $waitTime, $waitTime);
            
            if ($debug) {
                $this->info("⏰ Will be available after: " . date('H:i:s', time() + $waitTime));
            }
            
        } catch (\Exception $e) {
            $this->error('⛔ Rate limit exceeded! Please wait 60 seconds.');
            Cache::put('api_rate_limit_wait_until', time() + 60, 60);
        }
        
        $this->incrementErrorCount();
    }

    protected function incrementErrorCount(): void
    {
        $errorCount = Cache::get('api_error_count', 0);
        Cache::put('api_error_count', $errorCount + 1, 300);
    }

    protected function getApiKey(): string
    {
        $keys = [
            config('services.football_data.api_key'),
            config('services.football_data.key'),
            env('FOOTBALL_DATA_API_KEY'),
            env('FOOTBALL_DATA_KEY'),
        ];

        foreach ($keys as $key) {
            if (!empty($key) && is_string($key)) {
                $key = trim($key, '"\' ');
                if (strlen($key) > 10) {
                    return $key;
                }
            }
        }

        return '';
    }

    protected function syncSoccerData(bool $fullSync = false, bool $todayOnly = false, bool $forceLive = false, bool $debug = false, int $retryCount = 3, int $timeout = 30, bool $noWait = false): void
{
    $this->info('⚽ Syncing soccer data...');
    $startTime = microtime(true);

    try {
        // If forceLive is true, we ONLY sync live matches
        if ($forceLive) {
            $this->info('🔥 Syncing ONLY LIVE matches...');
            $liveResult = $this->syncLiveMatches($debug, $retryCount, $timeout);
            
            $executionTime = round(microtime(true) - $startTime, 2);
            $this->info("✅ Live-only sync completed in {$executionTime}s!");
            return;
        }

        // Get specified leagues or all accessible
        $specifiedLeagues = $this->option('leagues');
        $leaguesToProcess = $specifiedLeagues ? explode(',', $specifiedLeagues) : null;

        // Get competitions from API with retry logic
        $this->info('📡 Fetching competitions from API...');
        
        $competitions = $this->retryRequest(function() use ($debug) {
            return $this->footballData->getCompetitions();
        }, $retryCount, $debug);
        
        if ($debug) {
            $this->info("📊 Raw competitions response type: " . gettype($competitions));
            
            if (is_array($competitions)) {
                $this->info("📊 Competitions count: " . count($competitions));
            }
        }
        
        if (empty($competitions) || !is_array($competitions)) {
            $this->error('❌ No competitions returned from API!');
            return;
        }

        $this->info("✅ Found " . count($competitions) . " competitions");

        // Accessible competitions based on your TIER_ONE plan
        $accessibleCodes = ['PL', 'CL', 'BL1', 'SA', 'FL1', 'PD', 'EC', 'WC', 'BSA', 'DED', 'PPL', 'ELC'];
        
        $processedCount = 0;
        $totalMatches = 0;
        $totalCreated = 0;
        $totalUpdated = 0;
        $liveCount = 0;
        
        foreach ($competitions as $competition) {
            if (!isset($competition['id']) || !isset($competition['name'])) {
                continue;
            }
            
            $code = $competition['code'] ?? 'N/A';
            $name = $competition['name'];
            
            // Filter by specified leagues if provided
            if ($leaguesToProcess && !in_array($code, $leaguesToProcess)) {
                if ($debug) {
                    $this->line("  Skipping {$name} ({$code}) - not in specified leagues");
                }
                continue;
            }
            
            // Only process accessible competitions
            if (!in_array($code, $accessibleCodes)) {
                if ($debug) {
                    $this->line("  Skipping {$name} ({$code}) - not in accessible list");
                }
                continue;
            }

            $this->info("\n🔵 Processing: {$name} ({$code})");

            // Create or update league
            $league = $this->syncLeague($competition, $debug);
            
            if (!$league) {
                $this->error("❌ Failed to sync league: {$name}");
                continue;
            }

            // Sync matches
            $matchResult = $this->syncMatchesForLeague($league, $competition, $todayOnly, $debug, $retryCount, $timeout);
            $totalMatches += $matchResult['count'];
            $totalCreated += $matchResult['created'];
            $totalUpdated += $matchResult['updated'];
            $liveCount += $matchResult['live'];
            
            // Sync standings if full sync
            if ($fullSync) {
                $this->syncStandings($league, $code, $debug, $retryCount);
            }

            $processedCount++;
            
            // Rate limiting: Wait between competitions
            if (!$noWait && $processedCount < count($competitions)) {
                $waitTime = 6;
                if ($debug) {
                    $this->info("  ⏳ Waiting {$waitTime} seconds for rate limiting...");
                }
                sleep($waitTime);
            }
        }

        // Sync live matches at the end
        if (!$forceLive) {
            $this->info("\n🔥 Syncing LIVE matches...");
            $this->syncLiveMatches($debug, $retryCount, $timeout);
        }

        $executionTime = round(microtime(true) - $startTime, 2);
        $this->info("\n✅ Soccer sync completed!");
        $this->info("📊 Summary:");
        $this->info("   • Processed: {$processedCount} competitions");
        $this->info("   • Total matches: {$totalMatches}");
        $this->info("   • Created: {$totalCreated}");
        $this->info("   • Updated: {$totalUpdated}");
        $this->info("   • Live matches: {$liveCount}");
        $this->info("   • Time: {$executionTime}s");

    } catch (\Throwable $e) {
        $this->error('❌ Soccer sync failed: ' . $e->getMessage());
        
        if ($debug) {
            $this->error('Stack trace: ' . $e->getTraceAsString());
        }
        
        Log::error('Soccer sync error', [
            'exception' => $e->getMessage(),
            'time' => now()->toDateTimeString()
        ]);
        
        $this->incrementErrorCount();
    }
}

    protected function retryRequest(callable $callback, int $maxRetries = 3, bool $debug = false)
    {
        $retryCount = 0;
        $lastException = null;

        while ($retryCount <= $maxRetries) {
            try {
                // Check rate limit before each retry
                if (!$this->checkAndWaitForRateLimit($debug)) {
                    throw new \Exception('Rate limit exceeded');
                }
                
                return $callback();
            } catch (\Throwable $e) {
                $retryCount++;
                $lastException = $e;
                
                if ($debug) {
                    $this->warn("⚠️ Request failed (attempt {$retryCount}/{$maxRetries}): " . $e->getMessage());
                }
                
                if ($retryCount > $maxRetries) {
                    break;
                }

                // Exponential backoff
                $sleepTime = pow(2, $retryCount);
                if ($debug) {
                    $this->info("  ⏳ Waiting {$sleepTime} seconds before retry...");
                }
                sleep($sleepTime);
            }
        }

        throw $lastException;
    }

    protected function syncLiveMatches(bool $debug = false, int $retryCount = 3, int $timeout = 30): array
    {
        try {
            // Check if we should skip due to rate limits
            $lastLiveSync = Cache::get('last_live_sync_timestamp', 0);
            if (time() - $lastLiveSync < 30) {
                if ($debug) {
                    $this->info('⏳ Skipping live sync - too soon since last sync');
                }
                return [];
            }

            $this->info('📡 Fetching live matches from API...');
            
            // Get live matches from API with retry
            $liveMatches = $this->retryRequest(function() use ($timeout) {
                return $this->getLiveMatchesDirectly($timeout);
            }, $retryCount, $debug);
            
            if (empty($liveMatches)) {
                $this->info('ℹ️ No live matches found at this moment.');
                
                // Still update cache to indicate we checked
                Cache::put('football_live_matches', [], 60);
                Cache::put('live_matches_last_update', now(), 60);
                Cache::put('live_matches_last_check', now(), 60);
                
                // Check for matches starting soon
                $this->checkUpcomingMatches($debug);
                
                return [];
            }

            $this->info("📊 Found " . count($liveMatches) . " live matches");
            
            $results = [
                'total' => count($liveMatches),
                'created' => 0,
                'updated' => 0,
                'live' => 0,
                'processed' => 0
            ];

            foreach ($liveMatches as $match) {
                try {
                    $result = $this->processLiveMatch($match, $debug);
                    if ($result) {
                        $results['created'] += $result['created'] ? 1 : 0;
                        $results['updated'] += $result['updated'] ? 1 : 0;
                        $results['live'] += $result['live'] ? 1 : 0;
                        $results['processed']++;
                    }
                } catch (\Throwable $e) {
                    if ($debug) {
                        $this->warn("Failed to process live match: " . $e->getMessage());
                    }
                    Log::warning('Live match processing failed', [
                        'match_id' => $match['id'] ?? 'unknown',
                        'error' => $e->getMessage()
                    ]);
                }
            }

            // Cache live matches data for frontend
            Cache::put('football_live_matches', $liveMatches, 30);
            Cache::put('live_matches_last_update', now(), 30);
            Cache::put('live_matches_last_check', now(), 30);
            Cache::put('last_live_sync_timestamp', time(), 60);
            
            $this->info("📊 Live matches sync complete:");
            $this->info("   • Processed: {$results['processed']}/{$results['total']}");
            $this->info("   • Created: {$results['created']}");
            $this->info("   • Updated: {$results['updated']}");
            $this->info("   • Currently live: {$results['live']}");
            
            return $results;

        } catch (\Throwable $e) {
            $this->warn("⚠️ Live matches sync failed: " . $e->getMessage());
            
            // Still update cache to indicate we tried
            Cache::put('live_matches_last_check', now(), 300);
            Cache::put('live_sync_error', $e->getMessage(), 300);
            
            $this->incrementErrorCount();
            return [];
        }
    }

    protected function processLiveMatch(array $match, bool $debug = false): ?array
{
    if (!isset($match['homeTeam']['name']) || !isset($match['awayTeam']['name'])) {
        return null;
    }

    // Find competition code
    $competitionCode = $match['competition']['code'] ?? null;
    if (!$competitionCode) {
        if ($debug) {
            $this->warn("No competition code for match");
        }
        return null;
    }

    try {
        // Find or create league
        $league = $this->findOrCreateLeagueForMatch($match);
        if (!$league) {
            if ($debug) {
                $this->warn("League not found for match: {$match['homeTeam']['name']} vs {$match['awayTeam']['name']}");
            }
            return null;
        }

        // Sync teams
        $homeTeam = $this->syncTeam($match['homeTeam'], $league->id, $debug);
        $awayTeam = $this->syncTeam($match['awayTeam'], $league->id, $debug);

        // Determine if match is live
        $isLive = in_array($match['status'] ?? '', ['LIVE', 'IN_PLAY', 'PAUSED']);

        // Update or create event
        $result = $this->updateOrCreateEvent($match, $league->id, $homeTeam->id, $awayTeam->id, $isLive, $debug);
        
        if ($debug && $isLive) {
            $homeScore = $match['score']['fullTime']['home'] ?? '?';
            $awayScore = $match['score']['fullTime']['away'] ?? '?';
            $minute = $match['minute'] ?? ($match['score']['duration'] ?? '?');
            $status = $match['status'] ?? 'UNKNOWN';
            
            $this->line("  🔴 LIVE: {$homeTeam->short_name} {$homeScore}-{$awayScore} {$awayTeam->short_name} ({$status} - {$minute})");
        }

        return [
            'created' => $result['created'],
            'updated' => !$result['created'],
            'live' => $isLive,
            'match_id' => $match['id'] ?? null
        ];
    } catch (\Exception $e) {
        $this->handleDuplicateException($e, [
            'match_id' => $match['id'] ?? null,
            'teams' => [
                'home' => $match['homeTeam']['name'] ?? 'Unknown',
                'away' => $match['awayTeam']['name'] ?? 'Unknown'
            ]
        ]);
        return null;
    }
}

    protected function getLiveMatchesDirectly(int $timeout = 30): array
    {
        try {
            $apiKey = $this->getApiKey();
            
            $client = new Client([
                'base_uri' => 'https://api.football-data.org/v4/',
                'timeout' => $timeout,
                'headers' => [
                    'X-Auth-Token' => $apiKey,
                    'Accept' => 'application/json',
                ],
                'verify' => false,
                'http_errors' => false,
            ]);
            
            $response = $client->get('matches', [
                'query' => [
                    'status' => 'LIVE',
                    'limit' => 50
                ]
            ]);
            
            if ($response->getStatusCode() === 200) {
                $data = json_decode($response->getBody(), true);
                return $data['matches'] ?? [];
            }
            
            // Handle rate limiting
            if ($response->getStatusCode() === 429) {
                Log::warning('Live matches rate limited');
                return [];
            }
            
            Log::error('Live matches fetch failed: ' . $response->getStatusCode());
            return [];
            
        } catch (\Exception $e) {
            Log::error('Direct live matches fetch failed: ' . $e->getMessage());
            return [];
        }
    }

    protected function syncMatchesForLeague(League $league, array $competition, bool $todayOnly, bool $debug, int $retryCount = 3, int $timeout = 30): array
    {
        $code = $competition['code'] ?? null;
        if (!$code) {
            $this->warn("No competition code for {$league->name}, skipping matches");
            return ['count' => 0, 'created' => 0, 'updated' => 0, 'live' => 0];
        }

        // Set date range
        $dateFrom = $todayOnly 
            ? Carbon::now('UTC')->toDateString()
            : Carbon::now('UTC')->subDays(2)->toDateString();
            
        $dateTo = $todayOnly
            ? Carbon::now('UTC')->addDays(1)->toDateString()
            : Carbon::now('UTC')->addDays(14)->toDateString();

        if ($debug) {
            $this->info("📅 Fetching matches for {$league->name} from {$dateFrom} to {$dateTo}");
        }

        try {
            // Use direct API call with retry
            $matches = $this->retryRequest(function() use ($code, $dateFrom, $dateTo, $timeout) {
                return $this->getMatchesDirectly($code, $dateFrom, $dateTo, $timeout);
            }, $retryCount, $debug);

            if (empty($matches)) {
                $this->warn("ℹ️ No matches found for {$league->name}");
                return ['count' => 0, 'created' => 0, 'updated' => 0, 'live' => 0];
            }

            $this->info("📊 Found " . count($matches) . " matches for {$league->name}");

            $results = [
                'count' => 0,
                'created' => 0,
                'updated' => 0,
                'live' => 0
            ];

            foreach ($matches as $match) {
                try {
                    $matchResult = $this->processLeagueMatch($match, $league, $debug);
                    if ($matchResult) {
                        $results['count']++;
                        $results['created'] += $matchResult['created'] ? 1 : 0;
                        $results['updated'] += $matchResult['updated'] ? 1 : 0;
                        $results['live'] += $matchResult['live'] ? 1 : 0;
                        
                        if ($debug && $results['count'] <= 3) {
                            $this->displayMatchDebugInfo($match, $matchResult, $debug);
                        }
                    }
                } catch (\Throwable $e) {
                    if ($debug) {
                        $this->warn("Failed to process match: " . $e->getMessage());
                    }
                    Log::warning('Match processing failed', [
                        'match' => $match['id'] ?? 'unknown',
                        'error' => $e->getMessage()
                    ]);
                }
            }

            $this->info("📊 Processed {$results['count']} matches for {$league->name}");
            $this->info("   • Created: {$results['created']}");
            $this->info("   • Updated: {$results['updated']}");
            $this->info("   • Live: {$results['live']}");
            
            return $results;
            
        } catch (\Throwable $e) {
            $this->warn("Failed to fetch matches for {$league->name}: " . $e->getMessage());
            return ['count' => 0, 'created' => 0, 'updated' => 0, 'live' => 0];
        }
    }

    protected function processLeagueMatch(array $match, League $league, bool $debug = false): ?array
    {
        if (!isset($match['homeTeam']['name']) || !isset($match['awayTeam']['name'])) {
            if ($debug) {
                $this->warn('Skipping match with missing team data');
            }
            return null;
        }

        // Sync teams
        $homeTeam = $this->syncTeam($match['homeTeam'], $league->id, $debug);
        $awayTeam = $this->syncTeam($match['awayTeam'], $league->id, $debug);

        // Determine if match is live
        $isLive = in_array($match['status'] ?? '', ['LIVE', 'IN_PLAY', 'PAUSED']);

        // Create or update event
        $result = $this->updateOrCreateEvent($match, $league->id, $homeTeam->id, $awayTeam->id, $isLive, $debug);
        
        return [
            'created' => $result['created'],
            'updated' => !$result['created'],
            'live' => $isLive,
            'home_team' => $homeTeam,
            'away_team' => $awayTeam,
            'match' => $match
        ];
    }

    protected function displayMatchDebugInfo(array $match, array $result, bool $debug = false): void
    {
        $localTime = Carbon::parse($match['utcDate'], 'UTC')
            ->setTimezone('Africa/Addis_Ababa')
            ->format('h:i A');
            
        $homeScore = $match['score']['fullTime']['home'] ?? '?';
        $awayScore = $match['score']['fullTime']['away'] ?? '?';
        $status = $match['status'] ?? 'SCHEDULED';
        $minute = $result['live'] ? ($match['minute'] ?? 'LIVE') : '';
        
        $statusIcon = $result['live'] ? '🔴' : '⚽';
        $action = $result['created'] ? 'Created' : 'Updated';
        
        $this->line("  {$statusIcon} {$action}: {$result['home_team']->short_name} {$homeScore}-{$awayScore} {$result['away_team']->short_name} at {$localTime} ({$status}) {$minute}");
    }

    protected function getMatchesDirectly(string $code, string $dateFrom, string $dateTo, int $timeout = 30): array
    {
        try {
            $apiKey = $this->getApiKey();
            
            $client = new Client([
                'base_uri' => 'https://api.football-data.org/v4/',
                'timeout' => $timeout,
                'headers' => [
                    'X-Auth-Token' => $apiKey,
                    'Accept' => 'application/json',
                ],
                'verify' => false,
                'http_errors' => false,
            ]);
            
            $response = $client->get("competitions/{$code}/matches", [
                'query' => [
                    'dateFrom' => $dateFrom,
                    'dateTo' => $dateTo,
                    'status' => 'SCHEDULED,LIVE,FINISHED'
                ]
            ]);
            
            if ($response->getStatusCode() === 200) {
                $data = json_decode($response->getBody(), true);
                return $data['matches'] ?? [];
            }
            
            Log::error('Matches fetch failed for ' . $code . ': ' . $response->getStatusCode());
            return [];
            
        } catch (\Exception $e) {
            Log::error('Direct matches fetch failed for ' . $code . ': ' . $e->getMessage());
            return [];
        }
    }

    protected function findOrCreateLeagueForMatch(array $match): ?League
    {
        $competition = $match['competition'] ?? null;
        if (!$competition) {
            return null;
        }

        return $this->syncLeague($competition, false);
    }

    protected function syncLeague(array $competition, bool $debug = false): ?League
{
    try {
        $code = $competition['code'] ?? 'league';
        $name = $competition['name'] ?? 'Unknown League';
        $slug = Str::slug($code . '-' . $name);
        
        // Map competition codes to proper names
        $leagueNameMap = [
            'EL' => 'UEFA Europa League',
            'CL' => 'UEFA Champions League',
            'EC' => 'UEFA European Championship',
            'PL' => 'Premier League',
            'BL1' => 'Bundesliga',
            'SA' => 'Serie A',
            'FL1' => 'Ligue 1',
            'PD' => 'La Liga',
            'WC' => 'FIFA World Cup',
            'BSA' => 'Brazilian Serie A',
            'DED' => 'Eredivisie',
            'PPL' => 'Primeira Liga',
        ];
        
        // Use mapped name if available, otherwise use API name
        $displayName = $leagueNameMap[$code] ?? $name;
        
        // FIRST: Always try to find by slug (it's unique)
        $league = League::where('slug', $slug)->first();
        
        if ($league) {
            // League exists - just update it
            $updateData = [
                'name' => $displayName,
                'logo' => $competition['emblem'] ?? $league->logo,
                'country' => $competition['area']['name'] ?? $league->country,
                'short_name' => $code,
                'external_id' => isset($competition['id']) ? (string) $competition['id'] : $league->external_id,
                'updated_at' => now(),
            ];
            
            $league->update($updateData);
            
            if ($debug) {
                $this->info("  ✅ Updated existing league: {$league->name} (ID: {$league->id})");
            }
            
            return $league;
        }
        
        // League doesn't exist - create it
        $leagueData = [
            'slug' => $slug,
            'sport_type' => 'soccer',
            'name' => $displayName,
            'short_name' => $code,
            'logo' => $competition['emblem'] ?? null,
            'country' => $competition['area']['name'] ?? ($code === 'EL' || $code === 'CL' || $code === 'EC' ? 'Europe' : 'Unknown'),
            'is_active' => true,
        ];

        // Add external_id if available
        if (isset($competition['id'])) {
            $leagueData['external_id'] = (string) $competition['id'];
        }
        
        if ($debug) {
            $this->info("  📝 Creating new league: {$displayName} ({$code})");
        }
        
        return League::create($leagueData);
        
    } catch (\Exception $e) {
        $this->error("❌ Error in syncLeague: " . $e->getMessage());
        
        // Try to find the league by code as fallback
        $code = $competition['code'] ?? null;
        if ($code) {
            $league = League::where('short_name', $code)->first();
            if ($league) {
                $this->warn("  ⚠️ Found league by code fallback: {$league->name}");
                return $league;
            }
        }
        
        return null;
    }
}


    protected function syncTeam(array $teamData, int $leagueId, bool $debug = false): Team
{
    try {
        $externalId = $teamData['id'] ?? null;
        $teamName = $teamData['name'] ?? 'Unknown Team';
        
        if (!$externalId) {
            // Generate a consistent external_id
            $externalId = 'team_' . md5($teamName . '_' . $leagueId);
        }

        $teamData = [
            'league_id' => $leagueId,
            'name' => $teamName,
            'short_name' => $teamData['shortName'] ?? Str::limit($teamName, 3, ''),
            'logo' => $teamData['crest'] ?? null,
            'city' => $teamData['area']['name'] ?? null, // Will use default
            'stadium' => $teamData['venue'] ?? ($teamData['stadium'] ?? null), // Will use default
            'founded_year' => $teamData['founded'] ?? null,
        ];

        // Use updateOrCreate with external_id to prevent duplicates
        return Team::updateOrCreate(
            ['external_id' => (string) $externalId],
            $teamData
        );
        
    } catch (\Exception $e) {
        // Fallback - try to find or create with name and league
        return Team::firstOrCreate(
            [
                'league_id' => $leagueId,
                'name' => $teamData['name'] ?? 'Unknown Team'
            ],
            [
                'short_name' => $teamData['shortName'] ?? 'UNK',
                'city' => $teamData['area']['name'] ?? null,
                'stadium' => $teamData['venue'] ?? null
            ]
        );
    }
}

    protected function updateOrCreateEvent(array $match, int $leagueId, int $homeTeamId, int $awayTeamId, bool $isLive = false, bool $debug = false): array
{
    try {
        $status = $this->mapMatchStatus($match['status'] ?? 'SCHEDULED');
        
        // For live matches, force status to 'live'
        if ($isLive && in_array($match['status'] ?? '', ['LIVE', 'IN_PLAY', 'PAUSED'])) {
            $status = 'live';
        }

        // Extract detailed score information
        $score = $match['score'] ?? [];
        $homeScore = $score['fullTime']['home'] ?? $score['halfTime']['home'] ?? $score['regularTime']['home'] ?? null;
        $awayScore = $score['fullTime']['away'] ?? $score['halfTime']['away'] ?? $score['regularTime']['away'] ?? null;

        // Handle match_minute properly
        $matchMinute = $match['minute'] ?? null;
        if ($matchMinute) {
            // Clean up the minute value
            $matchMinute = str_replace("'", '', (string) $matchMinute);
            
            // If it's a decimal, round it to 1 decimal place
            if (is_numeric($matchMinute)) {
                $matchMinute = round((float) $matchMinute, 1);
            }
            
            // Add the minute symbol
            $matchMinute .= "'";
        }

        $eventData = [
            'league_id' => $leagueId,
            'home_team_id' => $homeTeamId,
            'away_team_id' => $awayTeamId,
            'event_date' => Carbon::parse($match['utcDate'], 'UTC')->toDateTimeString(),
            'status' => $status,
            'home_team_score' => $homeScore,
            'away_team_score' => $awayScore,
            'statistics' => json_encode([
                'halfTime' => $score['halfTime'] ?? null,
                'fullTime' => $score['fullTime'] ?? null,
                'extraTime' => $score['extraTime'] ?? null,
                'penalties' => $score['penalties'] ?? null,
                'match_status' => $match['status'] ?? 'SCHEDULED',
                'matchday' => $match['matchday'] ?? null,
                'stage' => $match['stage'] ?? null,
                'group' => $match['group'] ?? null,
                'lastUpdated' => $match['lastUpdated'] ?? now()->toDateTimeString(),
                'referee' => $match['referees'][0]['name'] ?? null,
            ]),
            'venue' => $match['venue'] ?? ($match['stage'] ?? null),
            'match_minute' => $matchMinute,
            'broadcast_channel' => 'Football Data API',
            'last_sync' => now(),
        ];

        // Add external_id if available
        if (isset($match['id'])) {
            $eventData['external_id'] = (string) $match['id'];
        }

        $event = null;
        $created = false;

        // STRATEGY 1: Try to update or create using external_id (preferred)
        if (isset($match['id'])) {
            try {
                $event = SportsEvent::updateOrCreate(
                    ['external_id' => (string) $match['id']],
                    $eventData
                );
                $created = !$event->wasRecentlyCreated;
                
                if ($debug) {
                    $action = $created ? 'Created' : 'Updated';
                    $this->info("      {$action} event by external_id: {$event->id}");
                }
                
                return ['event' => $event, 'created' => $created];
            } catch (\Exception $e) {
                if ($debug && !str_contains($e->getMessage(), 'Duplicate entry')) {
                    $this->warn("      Error using external_id: " . $e->getMessage());
                }
            }
        }

        // STRATEGY 2: Try by teams and date (composite constraint)
        try {
            $event = SportsEvent::updateOrCreate(
                [
                    'league_id' => $leagueId,
                    'home_team_id' => $homeTeamId,
                    'away_team_id' => $awayTeamId,
                    'event_date' => $eventData['event_date']
                ],
                $eventData
            );
            $created = !$event->wasRecentlyCreated;
            
            if ($debug) {
                $action = $created ? 'Created' : 'Updated';
                $this->info("      {$action} event by teams and date: {$event->id}");
            }
            
            return ['event' => $event, 'created' => $created];
        } catch (\Exception $e) {
            if ($debug && !str_contains($e->getMessage(), 'Duplicate entry')) {
                $this->warn("      Error using teams/date: " . $e->getMessage());
            }
            
            // STRATEGY 3: Find existing event and update it
            $eventDate = Carbon::parse($match['utcDate'], 'UTC')->toDateString();
            
            $event = SportsEvent::where('league_id', $leagueId)
                ->where('home_team_id', $homeTeamId)
                ->where('away_team_id', $awayTeamId)
                ->whereDate('event_date', $eventDate)
                ->first();

            if ($event) {
                $event->update($eventData);
                if ($debug) {
                    $this->info("      Found and updated existing event: {$event->id}");
                }
                return ['event' => $event, 'created' => false];
            }
            
            // STRATEGY 4: Last resort - try to find by any means
            $event = SportsEvent::where('external_id', (string) ($match['id'] ?? ''))
                ->orWhere(function($query) use ($leagueId, $homeTeamId, $awayTeamId, $eventDate) {
                    $query->where('league_id', $leagueId)
                          ->where('home_team_id', $homeTeamId)
                          ->where('away_team_id', $awayTeamId)
                          ->whereDate('event_date', $eventDate);
                })
                ->first();

            if ($event) {
                $event->update($eventData);
                if ($debug) {
                    $this->info("      Found event by any means and updated: {$event->id}");
                }
                return ['event' => $event, 'created' => false];
            }
            
            // If we get here and still have duplicate errors, it means the event already exists
            // but we couldn't find it with our queries. This shouldn't happen often.
            if ($debug) {
                $this->warn("      Could not find existing event, may be a true duplicate constraint issue");
            }
            
            return ['event' => null, 'created' => false];
        }
        
    } catch (\Exception $e) {
        // Log the error but don't crash the whole sync
        if ($debug) {
            $this->warn("      Error in updateOrCreateEvent: " . $e->getMessage());
        }
        
        Log::warning('Event sync error', [
            'error' => $e->getMessage(),
            'match_id' => $match['id'] ?? null,
            'home_team' => $homeTeamId,
            'away_team' => $awayTeamId,
            'date' => $match['utcDate'] ?? null
        ]);
        
        return ['event' => null, 'created' => false];
    }
}

protected function handleDuplicateException(\Exception $e, array $context = []): void
{
    $errorMessage = $e->getMessage();
    
    if (str_contains($errorMessage, 'Duplicate entry')) {
        // Extract the duplicate key from error message
        if (str_contains($errorMessage, 'teams_external_id_unique')) {
            $this->warn("⚠️ Duplicate team detected. Consider running: php artisan cleanup:duplicates --tables=teams");
        } elseif (str_contains($errorMessage, 'leagues_external_id_unique')) {
            $this->warn("⚠️ Duplicate league detected. Consider running: php artisan cleanup:duplicates --tables=leagues");
        } elseif (str_contains($errorMessage, 'sports_events_external_id_unique')) {
            $this->warn("⚠️ Duplicate event (external_id) detected.");
        } elseif (str_contains($errorMessage, 'sports_events_home_team_id_away_team_id_event_date_unique')) {
            $this->warn("⚠️ Duplicate event (same teams on same date) detected.");
        }
        
        Log::warning('Duplicate entry prevented', [
            'error' => $errorMessage,
            'context' => $context
        ]);
    }
}

    protected function syncStandings(League $league, string $competitionCode, bool $debug, int $retryCount = 3): void
    {
        try {
            // Check if we recently synced standings
            $lastStandingsSync = Cache::get("standings_last_sync_{$competitionCode}", 0);
            if (time() - $lastStandingsSync < 3600) {
                if ($debug) {
                    $this->info("  ⏩ Skipping standings - synced recently");
                }
                return;
            }

            $this->info("📊 Fetching standings for {$league->name}...");
            
            $standingsResponse = $this->retryRequest(function() use ($competitionCode) {
                return $this->getStandingsDirectly($competitionCode);
            }, $retryCount, $debug);
            
            if (isset($standingsResponse['standings'])) {
                // Cache standings for frontend
                Cache::put("standings_{$competitionCode}", $standingsResponse, 3600);
                Cache::put("standings_last_sync_{$competitionCode}", time(), 3600);
                $this->info("✅ Standings synced for {$league->name}");
            } else {
                $this->warn("⚠️ No standings data for {$league->name}");
            }
        } catch (\Throwable $e) {
            $this->warn("⚠️ Standings sync failed for {$league->name}: " . $e->getMessage());
        }
    }

    protected function getStandingsDirectly(string $code): array
    {
        try {
            $apiKey = $this->getApiKey();
            
            $client = new Client([
                'base_uri' => 'https://api.football-data.org/v4/',
                'timeout' => 30,
                'headers' => [
                    'X-Auth-Token' => $apiKey,
                    'Accept' => 'application/json',
                ],
                'verify' => false,
                'http_errors' => false,
            ]);
            
            $response = $client->get("competitions/{$code}/standings");
            
            if ($response->getStatusCode() === 200) {
                return json_decode($response->getBody(), true);
            }
            
            Log::error('Standings fetch failed: ' . $response->getStatusCode());
            return [];
            
        } catch (\Exception $e) {
            Log::error('Standings fetch failed: ' . $e->getMessage());
            return [];
        }
    }

    protected function checkUpcomingMatches(bool $debug = false): void
    {
        try {
            $now = Carbon::now('UTC');
            $thirtyMinutesFromNow = $now->copy()->addMinutes(30);
            
            // Check for matches starting soon
            $upcomingMatches = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->where('status', 'scheduled')
                ->whereBetween('event_date', [$now, $thirtyMinutesFromNow])
                ->orderBy('event_date')
                ->take(5)
                ->get();
            
            if ($upcomingMatches->count() > 0) {
                $this->info("📅 Found {$upcomingMatches->count()} matches starting soon");
                
                if ($debug) {
                    foreach ($upcomingMatches as $match) {
                        $time = Carbon::parse($match->event_date)->format('H:i');
                        $this->line("  ⏰ {$match->homeTeam->name} vs {$match->awayTeam->name} at {$time}");
                    }
                }
                
                Cache::put('upcoming_matches_soon', $upcomingMatches, 300);
            }
            
        } catch (\Throwable $e) {
            if ($debug) {
                $this->warn("Upcoming matches check failed: " . $e->getMessage());
            }
        }
    }

    protected function mapMatchStatus(string $status): string
    {
        $status = strtoupper($status);
        
        return match ($status) {
            'LIVE', 'IN_PLAY', 'PAUSED' => 'live',
            'FINISHED', 'AWARDED' => 'finished',
            'POSTPONED', 'CANCELLED', 'SUSPENDED', 'ABANDONED' => 'postponed',
            default => 'scheduled',
        };
    }
    // Add these methods to your existing class

protected function syncLiveDataContinuously(bool $debug = false): void
{
    $this->info('🔄 Starting continuous live data sync...');
    
    $maxRuntime = 7200; // 2 hours max
    $startTime = time();
    $lastFullSync = 0;
    $syncInterval = 300; // 5 minutes for full sync
    
    while ((time() - $startTime) < $maxRuntime) {
        try {
            $currentTime = time();
            
            // Check if we need full sync
            if (($currentTime - $lastFullSync) >= $syncInterval) {
                $this->info('🔄 Running full sync...');
                $this->syncSoccerData(
                    fullSync: true,
                    todayOnly: false,
                    forceLive: false,
                    debug: $debug,
                    retryCount: 2,
                    timeout: 15,
                    noWait: false
                );
                $lastFullSync = $currentTime;
            }
            
            // Always sync live matches every 30 seconds
            $this->info('🔥 Syncing live matches...');
            $liveResults = $this->syncLiveMatches($debug, 2, 10);
            
            if ($liveResults['live'] > 0) {
                $this->info("🔴 Currently {$liveResults['live']} live matches active");
                
                // Update minutes for live matches
                $this->updateLiveMatchMinutes($debug);
            }
            
            // Check upcoming matches
            $this->checkUpcomingMatches($debug);
            
            // Wait before next iteration
            $waitTime = 30; // Check every 30 seconds
            if ($debug) {
                $this->info("⏳ Waiting {$waitTime} seconds before next check...");
            }
            sleep($waitTime);
            
        } catch (\Throwable $e) {
            $this->error('❌ Error in continuous sync: ' . $e->getMessage());
            Log::error('Continuous sync error', ['error' => $e->getMessage()]);
            
            // Wait longer on error
            sleep(60);
        }
    }
    
    $this->info('✅ Continuous sync completed');
}

protected function updateLiveMatchMinutes(bool $debug = false): void
{
    try {
        $liveEvents = SportsEvent::with(['homeTeam', 'awayTeam'])
            ->where('status', 'live')
            ->whereNotNull('match_minute')
            ->get();
        
        foreach ($liveEvents as $event) {
            // Extract current minute
            $currentMinute = $event->match_minute;
            
            if ($currentMinute && is_numeric(str_replace("'", '', $currentMinute))) {
                // Increment minute (simulate time passing)
                $minuteNum = (float) str_replace("'", '', $currentMinute);
                $newMinute = min(120, $minuteNum + 0.5); // Cap at 120 minutes
                
                // Check if match should be finished
                if ($newMinute >= 90) {
                    $randomExtra = rand(1, 10) / 10;
                    $newMinute = min(120, 90 + $randomExtra);
                    
                    // Random chance to finish the match
                    if ($newMinute >= 90 && rand(1, 20) === 1) {
                        $event->update([
                            'status' => 'finished',
                            'match_minute' => 'FT',
                            'last_sync' => now()
                        ]);
                        
                        if ($debug) {
                            $this->info("  ✅ Match finished: {$event->homeTeam->name} vs {$event->awayTeam->name}");
                        }
                        continue;
                    }
                }
                
                $event->update([
                    'match_minute' => round($newMinute, 1) . "'",
                    'last_sync' => now()
                ]);
                
                if ($debug) {
                    $homeScore = $event->home_team_score ?? 0;
                    $awayScore = $event->away_team_score ?? 0;
                    $this->line("  ⏱️ Minute {$newMinute}: {$event->homeTeam->short_name} {$homeScore}-{$awayScore} {$event->awayTeam->short_name}");
                }
            }
        }
        
    } catch (\Throwable $e) {
        if ($debug) {
            $this->warn("Minute update failed: " . $e->getMessage());
        }
    }
}

protected function syncMatchesForCompetition(string $competitionCode, bool $forceLive = false, bool $debug = false): array
{
    $this->info("🔄 Syncing matches for competition: {$competitionCode}");
    
    // Get matches for today and tomorrow
    $dateFrom = Carbon::now('UTC')->toDateString();
    $dateTo = Carbon::now('UTC')->addDays(2)->toDateString();
    
    try {
        $matches = $this->getMatchesDirectly($competitionCode, $dateFrom, $dateTo, 20);
        
        if (empty($matches)) {
            $this->warn("ℹ️ No matches found for {$competitionCode}");
            return ['total' => 0, 'live' => 0];
        }
        
        $liveCount = 0;
        $processed = 0;
        
        foreach ($matches as $match) {
            // Find or create league
            $league = $this->findOrCreateLeagueForMatch($match);
            if (!$league) {
                continue;
            }
            
            // Process match
            $result = $this->processLeagueMatch($match, $league, $debug);
            if ($result && $result['live']) {
                $liveCount++;
            }
            
            $processed++;
            
            // Rate limiting
            if ($processed % 5 === 0 && $processed < count($matches)) {
                sleep(1);
            }
        }
        
        $this->info("✅ Synced {$processed} matches for {$competitionCode} ({$liveCount} live)");
        return ['total' => $processed, 'live' => $liveCount];
        
    } catch (\Throwable $e) {
        $this->error("❌ Failed to sync {$competitionCode}: " . $e->getMessage());
        return ['total' => 0, 'live' => 0];
    }
}
}
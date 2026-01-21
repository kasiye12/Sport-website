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
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SyncSportsData extends Command
{
    protected $signature = 'sports:sync
        {--sport=all : all|soccer}
        {--full : Sync standings also}
        {--today : Sync only today (UTC-safe)}
        {--live : Force sync live matches}
        {--debug : Show debug info}
        {--force : Force sync even if rate limited}';

    protected $description = 'Sync sports data from Football-Data.org API';

    protected FootballDataService $footballData;

    public function __construct(FootballDataService $footballData)
    {
        parent::__construct();
        $this->footballData = $footballData;
    }

    public function handle(): int
    {
        $this->info('🚀 Starting sports data synchronization...');
        $startTime = microtime(true);
        
        $debug = $this->option('debug');
        $forceLive = $this->option('live');

        if ($debug) {
            $this->info("📊 Memory usage at start: " . memory_get_usage(true) / 1024 / 1024 . " MB");
        }

        // Clear cache before starting
        if ($forceLive) {
            Cache::forget('api_live_scores');
            Cache::forget('live_matches_data');
            $this->info('🧹 Live caches cleared.');
        }

        if (in_array($this->option('sport'), ['all', 'soccer'])) {
            $this->syncSoccerData(
                fullSync: (bool) $this->option('full'),
                todayOnly: (bool) $this->option('today'),
                forceLive: $forceLive,
                debug: $debug
            );
        }

        $executionTime = round(microtime(true) - $startTime, 2);
        $this->info("✅ Sports data synchronization completed in {$executionTime}s!");
        
        if ($debug) {
            $this->info("📊 Memory usage at end: " . memory_get_usage(true) / 1024 / 1024 . " MB");
        }
        
        return Command::SUCCESS;
    }

    protected function syncSoccerData(bool $fullSync = false, bool $todayOnly = false, bool $forceLive = false, bool $debug = false): void
    {
        $this->info('⚽ Syncing soccer data...');
        $startTime = microtime(true);

        try {
            if ($debug) {
                $this->info('🔧 Testing API connection...');
                $apiStatus = $this->testDirectConnection();
                $this->info('API Status: ' . json_encode($apiStatus, JSON_PRETTY_PRINT));
            }

            // Get the API key
            $apiKey = config('services.football_data.key');
            
            // Clean the API key
            $apiKey = trim($apiKey, '"\'');
            
            if (empty($apiKey) || strlen($apiKey) < 10) {
                $this->error('❌ API key is missing or invalid!');
                $this->error('Please check your .env file for FOOTBALL_DATA_API_KEY');
                $this->error('Current key (first 10 chars): ' . substr($apiKey, 0, 10));
                return;
            }

            if ($debug) {
                $this->info("🔑 API Key validated, length: " . strlen($apiKey));
                $this->info("🌐 Base URL: https://api.football-data.org/v4/");
            }

            // Get competitions from API
            $this->info('📡 Fetching competitions from API...');
            $competitions = $this->footballData->getCompetitions();
            
            if ($debug) {
                $this->info("📊 Raw competitions response type: " . gettype($competitions));
                $this->info("📊 Competitions count: " . count($competitions));
                
                if (count($competitions) > 0 && isset($competitions[0])) {
                    $this->info("📊 Sample competition: " . json_encode($competitions[0], JSON_PRETTY_PRINT));
                }
            }
            
            if (empty($competitions) || !is_array($competitions)) {
                $this->error('❌ No competitions returned from API!');
                $this->error('Possible issues:');
                $this->error('1. API key is invalid or expired');
                $this->error('2. Rate limit exceeded (10 requests/minute for free tier)');
                $this->error('3. Network issue');
                
                // Try direct connection
                $directStatus = $this->testDirectConnection();
                if ($debug) {
                    $this->info("📡 Direct connection test: " . json_encode($directStatus, JSON_PRETTY_PRINT));
                }
                return;
            }

            $this->info("✅ Found " . count($competitions) . " competitions");

            // For free tier, only sync these competitions
            $freeTierCodes = ['PL', 'CL', 'BL1', 'SA', 'FL1', 'PD'];
            
            $processedCount = 0;
            $totalMatches = 0;
            
            foreach ($competitions as $competition) {
                if (!isset($competition['id']) || !isset($competition['name'])) {
                    if ($debug) {
                        $this->warn('⚠️ Skipping invalid competition structure');
                    }
                    continue;
                }
                
                $code = $competition['code'] ?? 'N/A';
                $name = $competition['name'];
                
                // Only process free tier competitions
                if (!in_array($code, $freeTierCodes)) {
                    if ($debug) {
                        $this->line("  Skipping {$name} ({$code}) - not in free tier");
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
                $matchCount = $this->syncMatchesForLeague($league, $competition, $todayOnly, $debug);
                $totalMatches += $matchCount;
                
                // Sync standings if full sync
                if ($fullSync) {
                    $this->syncStandings($league, $code, $debug);
                }

                $processedCount++;
                
                // Rate limiting: Wait 1 second between competitions
                if ($processedCount < count($competitions)) {
                    sleep(1);
                }
            }

            // Sync live matches at the end
            if ($forceLive) {
                $this->syncLiveMatches($debug, true);
            }

            $executionTime = round(microtime(true) - $startTime, 2);
            $this->info("\n✅ Soccer sync completed!");
            $this->info("📊 Summary:");
            $this->info("   • Processed: {$processedCount} competitions");
            $this->info("   • Total matches: {$totalMatches}");
            $this->info("   • Time: {$executionTime}s");

        } catch (\Throwable $e) {
            $this->error('❌ Soccer sync failed: ' . $e->getMessage());
            $this->error('Stack trace: ' . $e->getTraceAsString());
            Log::error('Soccer sync error', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'time' => now()->toDateTimeString()
            ]);
        }
    }

    protected function syncLiveMatches(bool $debug = false, bool $final = false): void
    {
        $this->info($final ? "\n🔄 Final live matches sync..." : "\n🔥 Syncing LIVE matches...");

        try {
            // Get live matches from API
            $liveMatches = $this->footballData->getMatches(['status' => 'LIVE']);
            
            if (empty($liveMatches)) {
                $this->info('ℹ️ No live matches found.');
                return;
            }

            $this->info("📊 Found " . count($liveMatches) . " live matches");
            
            $updatedCount = 0;
            $createdCount = 0;

            foreach ($liveMatches as $match) {
                try {
                    if (!isset($match['homeTeam']['name']) || !isset($match['awayTeam']['name'])) {
                        continue;
                    }

                    // Find competition code
                    $competitionCode = $match['competition']['code'] ?? null;
                    if (!$competitionCode) {
                        if ($debug) {
                            $this->warn("No competition code for match");
                        }
                        continue;
                    }

                    // Find or create league
                    $league = $this->findOrCreateLeagueForMatch($match);
                    if (!$league) {
                        if ($debug) {
                            $this->warn("League not found for match: {$match['homeTeam']['name']} vs {$match['awayTeam']['name']}");
                        }
                        continue;
                    }

                    // Sync teams
                    $homeTeam = $this->syncTeam($match['homeTeam'], $league->id, $debug);
                    $awayTeam = $this->syncTeam($match['awayTeam'], $league->id, $debug);

                    // Update or create event
                    $result = $this->updateOrCreateEvent($match, $league->id, $homeTeam->id, $awayTeam->id, true, $debug);
                    
                    if ($result['created']) {
                        $createdCount++;
                    } else {
                        $updatedCount++;
                    }

                    if ($debug && ($createdCount + $updatedCount) <= 3) {
                        $homeScore = $match['score']['fullTime']['home'] ?? '?';
                        $awayScore = $match['score']['fullTime']['away'] ?? '?';
                        $minute = $match['minute'] ?? '?';
                        
                        $this->line("  🔴 LIVE: {$homeTeam->short_name} {$homeScore}-{$awayScore} {$awayTeam->short_name} ({$minute}')");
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

            $this->info("📊 Live matches: {$createdCount} created, {$updatedCount} updated");

        } catch (\Throwable $e) {
            $this->warn("⚠️ Live matches sync failed: " . $e->getMessage());
        }
    }

    protected function syncMatchesForLeague(League $league, array $competition, bool $todayOnly, bool $debug): int
    {
        $code = $competition['code'] ?? null;
        if (!$code) {
            $this->warn("No competition code for {$league->name}, skipping matches");
            return 0;
        }

        // Set date range
        $dateFrom = $todayOnly 
            ? Carbon::now('UTC')->toDateString()
            : Carbon::now('UTC')->subDays(1)->toDateString();
            
        $dateTo = $todayOnly
            ? Carbon::now('UTC')->addDays(1)->toDateString()
            : Carbon::now('UTC')->addDays(7)->toDateString();

        if ($debug) {
            $this->info("📅 Fetching matches for {$league->name} from {$dateFrom} to {$dateTo}");
        }

        try {
            // Use the FootballDataService method
            $matches = $this->footballData->getMatches($code, $dateFrom, $dateTo);

            if (empty($matches)) {
                $this->warn("ℹ️ No matches found for {$league->name}");
                return 0;
            }

            $this->info("📊 Found " . count($matches) . " matches for {$league->name}");

            $matchCount = 0;
            $createdCount = 0;
            $updatedCount = 0;

            foreach ($matches as $match) {
                try {
                    if (!isset($match['homeTeam']['name']) || !isset($match['awayTeam']['name'])) {
                        if ($debug) {
                            $this->warn('Skipping match with missing team data');
                        }
                        continue;
                    }

                    // Sync teams
                    $homeTeam = $this->syncTeam($match['homeTeam'], $league->id, $debug);
                    $awayTeam = $this->syncTeam($match['awayTeam'], $league->id, $debug);

                    // Determine if match is live
                    $isLive = in_array($match['status'] ?? '', ['LIVE', 'IN_PLAY', 'PAUSED']);

                    // Create or update event
                    $result = $this->updateOrCreateEvent($match, $league->id, $homeTeam->id, $awayTeam->id, $isLive, $debug);
                    
                    if ($result['created']) {
                        $createdCount++;
                    } else {
                        $updatedCount++;
                    }

                    $matchCount++;

                    if ($debug && $matchCount <= 3) {
                        $localTime = Carbon::parse($match['utcDate'], 'UTC')
                            ->setTimezone('Africa/Addis_Ababa')
                            ->format('h:i A');
                            
                        $homeScore = $match['score']['fullTime']['home'] ?? '?';
                        $awayScore = $match['score']['fullTime']['away'] ?? '?';
                        $status = $match['status'] ?? 'SCHEDULED';
                        $minute = $isLive ? ($match['minute'] ?? 'LIVE') : '';
                        
                        $statusIcon = $isLive ? '🔴' : '⚽';
                        
                        $this->line("  {$statusIcon} {$homeTeam->short_name} {$homeScore}-{$awayScore} {$awayTeam->short_name} at {$localTime} ({$status}) {$minute}");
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

            $this->info("📊 Processed {$matchCount} matches for {$league->name} ({$createdCount} new, {$updatedCount} updated)");
            return $matchCount;
            
        } catch (\Throwable $e) {
            $this->warn("Failed to fetch matches for {$league->name}: " . $e->getMessage());
            return 0;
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

    protected function syncLeague(array $competition, bool $debug = false): League
    {
        $code = $competition['code'] ?? 'league';
        $name = $competition['name'] ?? 'Unknown League';
        $slug = Str::slug($code . '-' . $name);
        
        $leagueData = [
            'slug' => $slug,
            'sport_type' => 'soccer',
            'name' => $name,
            'logo' => $competition['emblem'] ?? null,
            'country' => $competition['area']['name'] ?? 'Unknown',
            'is_active' => true,
        ];

        // Add external_id if available
        if (isset($competition['id'])) {
            $leagueData['external_id'] = (string) $competition['id'];
        }

        // First try to find by external_id
        if (isset($competition['id'])) {
            $league = League::where('external_id', (string) $competition['id'])->first();
            if ($league) {
                if ($debug) {
                    $this->info("  Found existing league by external_id: {$league->name}");
                }
                $league->update($leagueData);
                return $league;
            }
        }
        
        // Then try by slug
        $league = League::where('slug', $slug)->first();
        if ($league) {
            if ($debug) {
                $this->info("  Found existing league by slug: {$league->name}");
            }
            $league->update($leagueData);
            return $league;
        }
        
        // Create new
        if ($debug) {
            $this->info("  Creating new league: {$name}");
        }
        return League::create($leagueData);
    }

    protected function syncTeam(array $teamData, int $leagueId, bool $debug = false): Team
    {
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
            'city' => $teamData['area']['name'] ?? 'Unknown',
            'stadium' => 'Unknown Stadium',
            'founded_year' => null,
        ];

        // First try to find by external_id
        if ($externalId) {
            $team = Team::where('external_id', (string) $externalId)->first();
            if ($team) {
                if ($debug) {
                    $this->info("    Found existing team by external_id: {$team->name}");
                }
                $team->update($teamData);
                return $team;
            }
        }
        
        // Then try by name and league
        $team = Team::where('name', $teamData['name'])
            ->where('league_id', $leagueId)
            ->first();
        
        if ($team) {
            if ($debug) {
                $this->info("    Found existing team by name: {$team->name}");
            }
            $team->update($teamData);
            return $team;
        }
        
        // Create new
        $teamData['external_id'] = (string) $externalId;
        if ($debug) {
            $this->info("    Creating new team: {$teamData['name']}");
        }
        return Team::create($teamData);
    }

    protected function updateOrCreateEvent(array $match, int $leagueId, int $homeTeamId, int $awayTeamId, bool $isLive = false, bool $debug = false): array
    {
        $status = $this->mapMatchStatus($match['status'] ?? 'SCHEDULED');
        
        // For live matches, force status to 'live'
        if ($isLive && in_array($match['status'] ?? '', ['LIVE', 'IN_PLAY', 'PAUSED'])) {
            $status = 'live';
        }

        $eventData = [
            'league_id' => $leagueId,
            'home_team_id' => $homeTeamId,
            'away_team_id' => $awayTeamId,
            'event_date' => Carbon::parse($match['utcDate'], 'UTC')->toDateTimeString(),
            'status' => $status,
            'home_team_score' => $match['score']['fullTime']['home'] ?? null,
            'away_team_score' => $match['score']['fullTime']['away'] ?? null,
            'statistics' => json_encode([
                'halfTime' => $match['score']['halfTime'] ?? null,
                'fullTime' => $match['score']['fullTime'] ?? null,
                'extraTime' => $match['score']['extraTime'] ?? null,
                'penalties' => $match['score']['penalties'] ?? null,
                'match_status' => $match['status'] ?? 'SCHEDULED',
                'matchday' => $match['matchday'] ?? null,
                'stage' => $match['stage'] ?? null,
                'group' => $match['group'] ?? null,
                'lastUpdated' => $match['lastUpdated'] ?? now()->toDateTimeString(),
            ]),
            'venue' => $match['venue'] ?? 'Unknown',
            'broadcast_channel' => 'Football Data API',
            'last_sync' => now(),
        ];

        // Add match minute for live matches
        if (isset($match['minute'])) {
            $eventData['match_minute'] = $match['minute'];
        }

        $created = false;
        $event = null;

        // Try to find by external_id first
        if (isset($match['id'])) {
            $event = SportsEvent::where('external_id', (string) $match['id'])->first();
            if ($event) {
                if ($debug) {
                    $this->info("      Found existing event by external_id: {$event->id}");
                }
                $event->update($eventData);
                return ['event' => $event, 'created' => false];
            }
            
            // If not found by external_id, try to create with it
            $eventData['external_id'] = (string) $match['id'];
            $event = SportsEvent::create($eventData);
            $created = true;
            if ($debug) {
                $this->info("      Created new event with external_id: {$event->id}");
            }
            return ['event' => $event, 'created' => true];
        }

        // If no external_id, try to find by teams and date
        $eventDate = Carbon::parse($match['utcDate'], 'UTC')->toDateString();
        
        $event = SportsEvent::where('league_id', $leagueId)
            ->where('home_team_id', $homeTeamId)
            ->where('away_team_id', $awayTeamId)
            ->whereDate('event_date', $eventDate)
            ->first();

        if ($event) {
            if ($debug) {
                $this->info("      Found existing event by teams and date: {$event->id}");
            }
            $event->update($eventData);
            return ['event' => $event, 'created' => false];
        }

        // Create new
        if ($debug) {
            $this->info("      Creating new event without external_id");
        }
        $event = SportsEvent::create($eventData);
        $created = true;
        
        return ['event' => $event, 'created' => $created];
    }

    protected function syncStandings(League $league, string $competitionCode, bool $debug): void
    {
        try {
            $this->info("📊 Fetching standings for {$league->name}...");
            $standingsResponse = $this->footballData->getStandings($competitionCode);
            
            if (isset($standingsResponse['standings'])) {
                $this->info("✅ Standings synced for {$league->name}");
            } else {
                $this->warn("⚠️ No standings data for {$league->name}");
            }
        } catch (\Throwable $e) {
            $this->warn("⚠️ Standings sync failed for {$league->name}: " . $e->getMessage());
        }
    }

    protected function testDirectConnection(): array
    {
        try {
            $apiKey = config('services.football_data.key');
            $apiKey = trim($apiKey, '"\'');
            
            if (empty($apiKey)) {
                return ['error' => 'API key is empty', 'success' => false];
            }
            
            $client = new Client([
                'base_uri' => 'https://api.football-data.org/v4/',
                'timeout' => 10,
                'headers' => [
                    'X-Auth-Token' => $apiKey,
                    'Accept' => 'application/json',
                ],
            ]);
            
            $response = $client->get('competitions/PL');
            $statusCode = $response->getStatusCode();
            $headers = $response->getHeaders();
            
            return [
                'status' => $statusCode,
                'headers' => [
                    'x_requests_available' => $headers['X-Requests-Available-Minute'][0] ?? 'N/A',
                    'x_response_time' => $headers['X-Response-Time'][0] ?? 'N/A',
                ],
                'success' => $statusCode >= 200 && $statusCode < 300,
            ];
        } catch (\Exception $e) {
            return [
                'error' => $e->getMessage(),
                'success' => false,
            ];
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
}
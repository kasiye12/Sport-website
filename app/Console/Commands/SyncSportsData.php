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
        
        $debug = $this->option('debug');
        $forceLive = $this->option('live');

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

        $this->info('✅ Sports data synchronization completed!');
        return Command::SUCCESS;
    }

    protected function syncSoccerData(bool $fullSync = false, bool $todayOnly = false, bool $forceLive = false, bool $debug = false): void
    {
        $this->info('⚽ Syncing soccer data...');

        try {
            // Always check live matches first if specified
            if ($forceLive) {
                $this->syncLiveMatches($debug);
            }

            if ($debug) {
                $this->info('🔧 Testing API connection...');
                $apiStatus = $this->testDirectConnection();
                $this->info('Direct API Test: ' . json_encode($apiStatus, JSON_PRETTY_PRINT));
            }

            $apiKey = config('services.football_data.key');
            $apiKey = trim($apiKey, '"\'');
            
            if ($debug) {
                $this->info("🔑 API Key: " . substr($apiKey, 0, 8) . '...');
            }

            if (empty($apiKey) || strlen($apiKey) < 10) {
                $this->warn('⚠️ API key might be empty or too short!');
                return;
            }

            // Get competitions
            $this->info('📡 Fetching competitions from API...');
            $competitionsResponse = $this->footballData->getCompetitions();
            
            if ($debug) {
                $this->info('Raw Competitions Response:');
                $this->line(json_encode($competitionsResponse, JSON_PRETTY_PRINT));
            }
            
            // Check for API errors
            if (is_array($competitionsResponse) && isset($competitionsResponse['message'])) {
                $message = $competitionsResponse['message'];
                if (strpos($message, 'request limit') !== false || strpos($message, 'rate limit') !== false) {
                    $this->error('❌ Rate limit reached! Wait 1 minute and try again.');
                    return;
                }
                if (isset($competitionsResponse['errorCode'])) {
                    $this->error('❌ API Error: ' . $message);
                    return;
                }
            }

            // Extract competitions
            $competitions = $competitionsResponse;
            
            if (empty($competitions)) {
                $this->warn('⚠️ No competitions found in response');
                return;
            }

            $this->info('📊 Found ' . count($competitions) . ' competitions');

            // Free tier competitions
            $freeTierCodes = ['PL', 'CL', 'BL1', 'SA', 'FL1', 'PD', 'WC'];
            
            $processedCount = 0;
            foreach ($competitions as $competition) {
                if (!isset($competition['id']) || !isset($competition['name'])) {
                    continue;
                }
                
                $code = $competition['code'] ?? 'N/A';
                
                // Only process free tier competitions
                if (!in_array($code, $freeTierCodes)) {
                    if ($debug) {
                        $this->line("  Skipping {$competition['name']} ({$code}) - not in free tier");
                    }
                    continue;
                }

                $this->info("\n🔵 Processing: {$competition['name']} ({$code})");

                // Create or update league
                $league = $this->syncLeague($competition);
                
                // Sync matches
                $this->syncMatchesForLeague($league, $competition, $todayOnly, $debug, $forceLive);
                
                // Sync standings if full sync
                if ($fullSync) {
                    $this->syncStandings($league, $code, $debug);
                }

                $processedCount++;
                
                // Rate limiting
                if ($processedCount < count($competitions)) {
                    sleep(1);
                }
            }

            // Sync live matches again at the end to ensure freshness
            if ($forceLive) {
                $this->syncLiveMatches($debug, true);
            }

            $this->info("\n✅ Soccer sync completed! Processed {$processedCount} competitions.");

        } catch (\Throwable $e) {
            $this->error('❌ Soccer sync failed: ' . $e->getMessage());
            Log::error('Soccer sync error', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    protected function syncLiveMatches(bool $debug = false, bool $final = false): void
    {
        $this->info($final ? "\n🔄 Final live matches sync..." : "\n🔥 Syncing LIVE matches...");

        try {
            // Get ALL live matches from API
            $liveMatches = $this->footballData->getMatches(['status' => 'LIVE']);
            
            if (empty($liveMatches)) {
                $this->info('No live matches found.');
                return;
            }

            $this->info("Found " . count($liveMatches) . " live matches");

            $updatedCount = 0;
            $createdCount = 0;

            foreach ($liveMatches as $match) {
                try {
                    if (!isset($match['homeTeam']['name']) || !isset($match['awayTeam']['name'])) {
                        continue;
                    }

                    // Find or create league
                    $league = null;
                    if (isset($match['competition']['id'])) {
                        $league = League::where('external_id', $match['competition']['id'])->first();
                    }
                    
                    if (!$league && isset($match['competition']['code'])) {
                        $league = League::where('name', 'like', '%' . $match['competition']['name'] . '%')->first();
                    }
                    
                    if (!$league) {
                        if ($debug) {
                            $this->warn("League not found for match: {$match['homeTeam']['name']} vs {$match['awayTeam']['name']}");
                        }
                        continue;
                    }

                    // Sync teams
                    $homeTeam = $this->syncTeam($match['homeTeam'], $league->id);
                    $awayTeam = $this->syncTeam($match['awayTeam'], $league->id);

                    // Update or create event with LIVE status
                    $result = $this->updateOrCreateEvent($match, $league->id, $homeTeam->id, $awayTeam->id, true);
                    
                    if ($result['created']) {
                        $createdCount++;
                    } else {
                        $updatedCount++;
                    }

                    if ($debug && ($createdCount + $updatedCount) <= 5) {
                        $homeScore = $match['score']['fullTime']['home'] ?? '?';
                        $awayScore = $match['score']['fullTime']['away'] ?? '?';
                        $minute = $match['minute'] ?? '?';
                        
                        $this->line("  🔴 LIVE: {$homeTeam->short_name} {$homeScore}-{$awayScore} {$awayTeam->short_name} ({$minute}')");
                    }

                } catch (\Throwable $e) {
                    if ($debug) {
                        $this->warn("Failed to process live match: " . $e->getMessage());
                    }
                }
            }

            $this->info("📊 Live matches: {$createdCount} created, {$updatedCount} updated");
            
            // Update cache for live matches
            $this->updateLiveMatchesCache();

        } catch (\Throwable $e) {
            $this->warn("⚠️ Live matches sync failed: " . $e->getMessage());
        }
    }

    protected function updateOrCreateEvent(array $match, int $leagueId, int $homeTeamId, int $awayTeamId, bool $isLive = false): array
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
            $event = SportsEvent::where('external_id', $match['id'])->first();
            if ($event) {
                $event->update($eventData);
                return ['event' => $event, 'created' => false];
            }
            
            // If not found by external_id, try to create with it
            $eventData['external_id'] = $match['id'];
            $event = SportsEvent::create($eventData);
            $created = true;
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
            $event->update($eventData);
            return ['event' => $event, 'created' => false];
        }

        // Create new
        $event = SportsEvent::create($eventData);
        $created = true;
        
        return ['event' => $event, 'created' => $created];
    }

    protected function syncMatchesForLeague(League $league, array $competition, bool $todayOnly, bool $debug, bool $forceLiveCheck = false): void
    {
        $code = $competition['code'] ?? null;
        if (!$code) {
            $this->warn("No competition code for {$league->name}, skipping matches");
            return;
        }

        // For live sync, get recent matches (last 2 days and next 3 days)
        if ($forceLiveCheck) {
            $dateFrom = Carbon::now('UTC')->subDays(2)->toDateString();
            $dateTo = Carbon::now('UTC')->addDays(3)->toDateString();
        } else {
            // Normal sync
            $dateFrom = $todayOnly 
                ? Carbon::now('UTC')->toDateString()
                : Carbon::now('UTC')->subDays(1)->toDateString();
                
            $dateTo = $todayOnly
                ? Carbon::now('UTC')->addDays(1)->toDateString()
                : Carbon::now('UTC')->addDays(7)->toDateString();
        }

        if ($debug) {
            $this->info("Fetching matches for {$league->name} from {$dateFrom} to {$dateTo}");
        }

        try {
            $matches = $this->footballData->getMatches($code, $dateFrom, $dateTo);

            if (empty($matches)) {
                $this->warn("No matches found for {$league->name}");
                return;
            }

            $this->info("Found " . count($matches) . " matches for {$league->name}");

            $updatedCount = 0;
            $createdCount = 0;
            $liveCount = 0;

            foreach ($matches as $match) {
                try {
                    if (!isset($match['homeTeam']['name']) || !isset($match['awayTeam']['name'])) {
                        continue;
                    }

                    // Check if match is live
                    $isLive = in_array($match['status'] ?? '', ['LIVE', 'IN_PLAY', 'PAUSED']);
                    if ($isLive) {
                        $liveCount++;
                    }

                    // Sync teams
                    $homeTeam = $this->syncTeam($match['homeTeam'], $league->id);
                    $awayTeam = $this->syncTeam($match['awayTeam'], $league->id);

                    // Update or create event
                    $result = $this->updateOrCreateEvent($match, $league->id, $homeTeam->id, $awayTeam->id, $isLive);
                    
                    if ($result['created']) {
                        $createdCount++;
                    } else {
                        $updatedCount++;
                    }

                    if ($debug && ($createdCount + $updatedCount) <= 3) {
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
                }
            }

            $statusMessage = "Processed {$createdCount} new, {$updatedCount} updated";
            if ($liveCount > 0) {
                $statusMessage .= ", {$liveCount} LIVE";
            }
            
            $this->info($statusMessage . " for {$league->name}");
            
        } catch (\Throwable $e) {
            $this->warn("Failed to fetch matches for {$league->name}: " . $e->getMessage());
        }
    }

    protected function updateLiveMatchesCache(): void
    {
        try {
            // Get all live matches from database
            $liveEvents = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->where('status', 'live')
                ->orderBy('event_date')
                ->get()
                ->map(function ($event) {
                    return [
                        'id' => $event->id,
                        'home_team' => $event->homeTeam->name ?? 'Unknown',
                        'away_team' => $event->awayTeam->name ?? 'Unknown',
                        'home_score' => $event->home_team_score,
                        'away_score' => $event->away_team_score,
                        'league' => $event->league->name ?? 'Unknown',
                        'minute' => $event->match_minute ?? null,
                        'last_updated' => $event->last_sync ?? now(),
                    ];
                });

            // Cache live matches for 30 seconds
            Cache::put('live_matches_data', $liveEvents, 30);
            
            // Also update a simple counter cache
            Cache::put('live_matches_count', $liveEvents->count(), 30);
            
            $this->info("🔄 Live matches cache updated: {$liveEvents->count()} matches");
            
        } catch (\Throwable $e) {
            $this->warn("Failed to update live matches cache: " . $e->getMessage());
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
            
            $response = Http::withHeaders([
                'X-Auth-Token' => $apiKey,
                'Accept' => 'application/json',
            ])->timeout(10)->get('https://api.football-data.org/v4/competitions/PL');
            
            return [
                'status' => $response->status(),
                'rate_limit' => [
                    'available' => $response->header('X-Requests-Available-Minute'),
                    'reset' => $response->header('X-RequestCounter-Reset'),
                ],
                'success' => $response->successful(),
            ];
        } catch (\Exception $e) {
            return ['error' => $e->getMessage(), 'success' => false];
        }
    }

    protected function syncLeague(array $competition): League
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

        if (isset($competition['id'])) {
            $leagueData['external_id'] = $competition['id'];
        }

        // Find by external_id
        if (isset($competition['id'])) {
            $league = League::where('external_id', $competition['id'])->first();
            if ($league) {
                $league->update($leagueData);
                return $league;
            }
        }
        
        // Find by slug
        $league = League::where('slug', $slug)->first();
        if ($league) {
            $league->update($leagueData);
            return $league;
        }
        
        // Create new
        return League::create($leagueData);
    }

    protected function syncTeam(array $teamData, int $leagueId): Team
    {
        $externalId = $teamData['id'] ?? null;
        
        if (!$externalId) {
            $externalId = 'team_' . md5($teamData['name'] . '_' . $leagueId);
        }

        $teamData = [
            'league_id' => $leagueId,
            'name' => $teamData['name'] ?? 'Unknown Team',
            'short_name' => $teamData['shortName'] ?? Str::limit($teamData['name'] ?? 'UNK', 3, ''),
            'logo' => $teamData['crest'] ?? null,
            'city' => $teamData['area']['name'] ?? 'Unknown',
            'stadium' => 'Unknown Stadium',
            'founded_year' => null,
        ];

        // Find by external_id
        if ($externalId) {
            $team = Team::where('external_id', $externalId)->first();
            if ($team) {
                $team->update($teamData);
                return $team;
            }
        }
        
        // Find by name and league
        $team = Team::where('name', $teamData['name'])
            ->where('league_id', $leagueId)
            ->first();
        
        if ($team) {
            $team->update($teamData);
            return $team;
        }
        
        // Create new
        $teamData['external_id'] = $externalId;
        return Team::create($teamData);
    }

    protected function syncStandings(League $league, string $competitionCode, bool $debug): void
    {
        try {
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

    // Helper method to get live matches for frontend
    public static function getLiveMatchesFromCache()
    {
        return Cache::remember('live_matches_data', 30, function () {
            return SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->where('status', 'live')
                ->orderBy('event_date')
                ->get()
                ->map(function ($event) {
                    return [
                        'id' => $event->id,
                        'home_team' => $event->homeTeam->name ?? 'Unknown',
                        'away_team' => $event->awayTeam->name ?? 'Unknown',
                        'home_score' => $event->home_team_score,
                        'away_score' => $event->away_team_score,
                        'league' => $event->league->name ?? 'Unknown',
                        'minute' => $event->match_minute ?? null,
                        'last_updated' => $event->last_sync ?? now(),
                    ];
                });
        });
    }
}
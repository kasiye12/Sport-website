<?php

namespace App\Services\Api;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class FootballDataService
{
    private $client;
    private $apiKey;
    private $baseUrl = 'https://api.football-data.org/v4';
    private $rateLimitRemaining = 10; // Default value
    private $lastRequestTime = null;

    public function __construct()
    {
        $this->apiKey = config('services.football_data.key', 'd78934cf458f090015d49dc25dbd465f');
        
        $this->client = new Client([
            'base_uri' => $this->baseUrl,
            'headers' => [
                'X-Auth-Token' => $this->apiKey,
                'Accept' => 'application/json',
                'User-Agent' => 'SportsWebsite/1.0'
            ],
            'timeout' => 15.0,
            'connect_timeout' => 5.0,
        ]);
    }

    /**
     * Get all available competitions
     */
    public function getCompetitions()
    {
        return Cache::remember('football_competitions_v2', 43200, function () { // 12 hours cache
            return $this->makeRequest('/competitions', 'competitions', []);
        });
    }

    /**
     * Get specific competition by code
     */
    public function getCompetition($code)
    {
        return Cache::remember("competition_{$code}_v2", 86400, function () use ($code) {
            return $this->makeRequest("/competitions/{$code}", null, []);
        });
    }

    /**
     * Get matches with various filters
     */
    public function getMatches(array $params = [])
    {
        $cacheKey = 'matches_' . md5(json_encode($params) . '_v2');
        $cacheTime = isset($params['status']) && $params['status'] === 'LIVE' ? 60 : 300; // 1 min for live, 5 min for others
        
        return Cache::remember($cacheKey, $cacheTime, function () use ($params) {
            try {
                $query = [];
                
                if (isset($params['competition'])) {
                    $url = "/competitions/{$params['competition']}/matches";
                } else {
                    $url = '/matches';
                }
                
                if (isset($params['dateFrom'])) {
                    $query['dateFrom'] = $params['dateFrom'];
                }
                if (isset($params['dateTo'])) {
                    $query['dateTo'] = $params['dateTo'];
                }
                if (isset($params['status'])) {
                    $query['status'] = $params['status'];
                }
                if (isset($params['matchday'])) {
                    $query['matchday'] = $params['matchday'];
                }
                if (isset($params['season'])) {
                    $query['season'] = $params['season'];
                }
                if (isset($params['limit'])) {
                    $query['limit'] = min($params['limit'], 100); // API max is 100
                }
                
                return $this->makeRequest($url, 'matches', $query);
            } catch (\Exception $e) {
                Log::error('Football Data Matches API Error: ' . $e->getMessage());
                return [];
            }
        });
    }

    /**
     * Get standings for a competition
     */
    public function getStandings($competitionCode, $season = null)
    {
        $cacheKey = "standings_{$competitionCode}_{$season}_v2";
        
        return Cache::remember($cacheKey, 7200, function () use ($competitionCode, $season) { // 2 hours cache
            try {
                $url = "/competitions/{$competitionCode}/standings";
                
                $query = [];
                if ($season) {
                    $query['season'] = $season;
                }
                
                return $this->makeRequest($url, null, $query);
            } catch (\Exception $e) {
                Log::error('Football Data Standings API Error: ' . $e->getMessage());
                return null;
            }
        });
    }

    /**
     * Get team details
     */
    public function getTeam($teamId)
    {
        return Cache::remember("team_{$teamId}_v2", 86400, function () use ($teamId) {
            return $this->makeRequest("/teams/{$teamId}", null, []);
        });
    }

    /**
     * Get team matches
     */
    public function getTeamMatches($teamId, array $params = [])
    {
        $cacheKey = "team_matches_{$teamId}_" . md5(json_encode($params) . '_v2');
        
        return Cache::remember($cacheKey, 1800, function () use ($teamId, $params) {
            try {
                $query = [];
                
                if (isset($params['dateFrom'])) {
                    $query['dateFrom'] = $params['dateFrom'];
                }
                if (isset($params['dateTo'])) {
                    $query['dateTo'] = $params['dateTo'];
                }
                if (isset($params['status'])) {
                    $query['status'] = $params['status'];
                }
                if (isset($params['limit'])) {
                    $query['limit'] = min($params['limit'], 50);
                }
                if (isset($params['competitions'])) {
                    $query['competitions'] = $params['competitions'];
                }
                
                return $this->makeRequest("/teams/{$teamId}/matches", 'matches', $query);
            } catch (\Exception $e) {
                Log::error('Football Data Team Matches API Error: ' . $e->getMessage());
                return [];
            }
        });
    }

    /**
     * Get current matchday for a competition
     */
    public function getCurrentMatchday($competitionCode)
    {
        return Cache::remember("matchday_{$competitionCode}_v2", 3600, function () use ($competitionCode) {
            try {
                $competition = $this->getCompetition($competitionCode);
                return $competition['currentSeason']['currentMatchday'] ?? 1;
            } catch (\Exception $e) {
                Log::error('Football Data Current Matchday Error: ' . $e->getMessage());
                return 1;
            }
        });
    }

    /**
     * Get scorers for a competition
     */
    public function getScorers($competitionCode, $limit = 20)
    {
        $cacheKey = "scorers_{$competitionCode}_{$limit}_v2";
        
        return Cache::remember($cacheKey, 7200, function () use ($competitionCode, $limit) {
            try {
                return $this->makeRequest("/competitions/{$competitionCode}/scorers", 'scorers', ['limit' => min($limit, 50)]);
            } catch (\Exception $e) {
                Log::error('Football Data Scorers API Error: ' . $e->getMessage());
                return [];
            }
        });
    }

    /**
     * Get areas (countries)
     */
    public function getAreas()
    {
        return Cache::remember('football_areas_v2', 86400, function () {
            return $this->makeRequest('/areas', 'areas', []);
        });
    }

    /**
     * Get API status and rate limits
     */
    public function getApiStatus()
    {
        return Cache::remember('api_status_v2', 300, function () { // 5 minutes cache
            try {
                $response = $this->client->get('/');
                $headers = $response->getHeaders();
                
                $status = [
                    'version' => $headers['X-API-Version'][0] ?? 'Unknown',
                    'requests_available' => $headers['X-Requests-Available-Minute'][0] ?? 'Unknown',
                    'client' => $headers['X-Authenticated-Client'][0] ?? 'Unknown',
                    'response_time' => $headers['X-Response-Time'][0] ?? 'Unknown',
                    'timestamp' => now()->toDateTimeString(),
                ];
                
                // Update rate limit tracking
                $this->rateLimitRemaining = (int)($status['requests_available'] ?? 10);
                $this->lastRequestTime = now();
                
                return $status;
            } catch (\Exception $e) {
                Log::error('Football Data API Status Error: ' . $e->getMessage());
                return [
                    'version' => 'Unknown',
                    'requests_available' => '0',
                    'client' => 'Unknown',
                    'response_time' => '0ms',
                    'timestamp' => now()->toDateTimeString(),
                    'error' => $e->getMessage(),
                ];
            }
        });
    }

    /**
     * Get today's matches for all competitions
     */
    public function getTodayMatches()
    {
        $today = date('Y-m-d');
        return $this->getMatches([
            'dateFrom' => $today,
            'dateTo' => $today,
            'limit' => 50
        ]);
    }

    /**
     * Get live matches
     */
    public function getLiveMatches()
    {
        return $this->getMatches(['status' => 'LIVE']);
    }

    /**
     * Get upcoming matches
     */
    public function getUpcomingMatches($limit = 20)
    {
        $today = date('Y-m-d');
        $nextWeek = date('Y-m-d', strtotime('+7 days'));
        
        return $this->getMatches([
            'dateFrom' => $today,
            'dateTo' => $nextWeek,
            'status' => 'SCHEDULED',
            'limit' => $limit
        ]);
    }

    /**
     * Get finished matches from today
     */
    public function getFinishedMatchesToday()
    {
        $today = date('Y-m-d');
        return $this->getMatches([
            'dateFrom' => $today,
            'dateTo' => $today,
            'status' => 'FINISHED',
            'limit' => 20
        ]);
    }

    /**
     * Search for teams by name
     */
    public function searchTeams($query, $limit = 10)
    {
        $cacheKey = 'team_search_' . md5($query . '_v2');
        
        return Cache::remember($cacheKey, 3600, function () use ($query, $limit) {
            try {
                // Note: Football-Data.org doesn't have a direct search endpoint
                // We'll filter from all teams (requires additional implementation)
                return [];
            } catch (\Exception $e) {
                Log::error('Football Data Team Search Error: ' . $e->getMessage());
                return [];
            }
        });
    }

    /**
     * Get head-to-head matches between two teams
     */
    public function getHeadToHead($team1Id, $team2Id, $limit = 10)
    {
        $cacheKey = "h2h_{$team1Id}_{$team2Id}_{$limit}_v2";
        
        return Cache::remember($cacheKey, 86400, function () use ($team1Id, $team2Id, $limit) {
            try {
                $team1Matches = $this->getTeamMatches($team1Id, ['limit' => 50]);
                $team2Matches = $this->getTeamMatches($team2Id, ['limit' => 50]);
                
                // Find common matches
                $h2hMatches = [];
                foreach ($team1Matches as $match1) {
                    foreach ($team2Matches as $match2) {
                        if ($match1['id'] === $match2['id']) {
                            $h2hMatches[] = $match1;
                            break;
                        }
                    }
                    if (count($h2hMatches) >= $limit) break;
                }
                
                return $h2hMatches;
            } catch (\Exception $e) {
                Log::error('Football Data Head-to-Head Error: ' . $e->getMessage());
                return [];
            }
        });
    }

    /**
     * Get match by ID
     */
    public function getMatch($matchId)
    {
        return Cache::remember("match_{$matchId}_v2", 300, function () use ($matchId) {
            try {
                // Football-Data.org doesn't have direct match endpoint in v4
                // We need to search through recent matches
                $today = date('Y-m-d');
                $matches = $this->getMatches([
                    'dateFrom' => date('Y-m-d', strtotime('-3 days')),
                    'dateTo' => date('Y-m-d', strtotime('+3 days')),
                ]);
                
                foreach ($matches as $match) {
                    if ($match['id'] == $matchId) {
                        return $match;
                    }
                }
                
                return null;
            } catch (\Exception $e) {
                Log::error('Football Data Get Match Error: ' . $e->getMessage());
                return null;
            }
        });
    }

    /**
     * Get competitions with active matches today
     */
    public function getCompetitionsWithMatchesToday()
    {
        $todayMatches = $this->getTodayMatches();
        $competitionIds = [];
        
        foreach ($todayMatches as $match) {
            if (isset($match['competition']['id'])) {
                $competitionIds[$match['competition']['id']] = $match['competition'];
            }
        }
        
        return array_values($competitionIds);
    }

    /**
     * Clear all cached football data
     */
    public function clearCache()
    {
        $keys = [
            'football_competitions_v2',
            'api_status_v2',
            'football_areas_v2',
        ];
        
        // Clear competition caches
        $competitions = ['PL', 'CL', 'PD', 'SA', 'BL1', 'FL1', 'WC', 'EC'];
        foreach ($competitions as $code) {
            $keys[] = "competition_{$code}_v2";
            $keys[] = "standings_{$code}_v2";
            $keys[] = "matchday_{$code}_v2";
        }
        
        foreach ($keys as $key) {
            Cache::forget($key);
        }
        
        Log::info('Football Data cache cleared');
        return count($keys);
    }

    /**
     * Make HTTP request with rate limiting and error handling
     */
    private function makeRequest($url, $dataKey = null, $query = [])
    {
        try {
            // Rate limiting check
            if ($this->rateLimitRemaining <= 1) {
                $waitTime = $this->lastRequestTime ? max(60 - now()->diffInSeconds($this->lastRequestTime), 0) : 60;
                if ($waitTime > 0) {
                    Log::warning('Football Data API rate limit reached, waiting ' . $waitTime . ' seconds');
                    sleep(min($waitTime, 5)); // Don't wait more than 5 seconds
                }
            }
            
            $response = $this->client->get($url, ['query' => $query]);
            $data = json_decode($response->getBody(), true);
            
            // Update rate limit info from headers
            $headers = $response->getHeaders();
            if (isset($headers['X-Requests-Available-Minute'][0])) {
                $this->rateLimitRemaining = (int)$headers['X-Requests-Available-Minute'][0];
                $this->lastRequestTime = now();
            }
            
            return $dataKey ? ($data[$dataKey] ?? []) : $data;
            
        } catch (RequestException $e) {
            $statusCode = $e->getResponse() ? $e->getResponse()->getStatusCode() : 0;
            
            if ($statusCode === 429) {
                Log::warning('Football Data API rate limit exceeded');
                // Wait before retry
                sleep(2);
                return $dataKey ? [] : null;
            }
            
            if ($statusCode === 404) {
                Log::warning('Football Data API resource not found: ' . $url);
                return $dataKey ? [] : null;
            }
            
            Log::error('Football Data API Request Error (' . $statusCode . '): ' . $e->getMessage() . ' | URL: ' . $url);
            return $dataKey ? [] : null;
            
        } catch (\Exception $e) {
            Log::error('Football Data API General Error: ' . $e->getMessage() . ' | URL: ' . $url);
            return $dataKey ? [] : null;
        }
    }
}
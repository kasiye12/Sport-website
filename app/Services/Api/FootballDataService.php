<?php

namespace App\Services\Api;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class FootballDataService
{
    private $client;
    private $apiKey;
    private $baseUrl = 'https://api.football-data.org/v4';

    public function __construct()
    {
        $this->apiKey = env('FOOTBALL_DATA_API_KEY', 'd78934cf458f090015d49dc25dbd465f');
        
        $this->client = new Client([
            'base_uri' => $this->baseUrl,
            'headers' => [
                'X-Auth-Token' => $this->apiKey,
                'Accept' => 'application/json',
            ],
            'timeout' => 30.0,
        ]);
    }

    public function getCompetitions()
{
    $client = new \GuzzleHttp\Client([
        'base_uri' => 'https://api.football-data.org/v4/',
        'headers' => [
            'X-Auth-Token' => env('d78934cf458f090015d49dc25dbd465f'),
            'Accept' => 'application/json',
        ],
        'timeout' => 10,
    ]);

    try {
        $response = $client->get('competitions');
        $data = json_decode($response->getBody(), true);

        // API v4 returns an array directly
        return is_array($data) ? $data : [];

    } catch (\Exception $e) {
        \Log::error('Football API error: ' . $e->getMessage());
        return [];
    }
}

    public function getCompetition($code)
    {
        return Cache::remember("competition_{$code}", 86400, function () use ($code) {
            try {
                $response = $this->client->get("/competitions/{$code}");
                return json_decode($response->getBody(), true);
            } catch (\Exception $e) {
                Log::error("Football Data Competition {$code} Error: " . $e->getMessage());
                return null;
            }
        });
    }

    public function getMatches(array $params = [])
    {
        $cacheKey = 'matches_' . md5(json_encode($params));
        
        return Cache::remember($cacheKey, 300, function () use ($params) {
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
                
                $response = $this->client->get($url, ['query' => $query]);
                $data = json_decode($response->getBody(), true);
                
                return $data['matches'] ?? [];
            } catch (\Exception $e) {
                Log::error('Football Data Matches API Error: ' . $e->getMessage());
                return [];
            }
        });
    }

    public function getStandings($competitionCode, $season = null)
    {
        $cacheKey = "standings_{$competitionCode}_{$season}";
        
        return Cache::remember($cacheKey, 3600, function () use ($competitionCode, $season) {
            try {
                $url = "/competitions/{$competitionCode}/standings";
                
                $query = [];
                if ($season) {
                    $query['season'] = $season;
                }
                
                $response = $this->client->get($url, ['query' => $query]);
                return json_decode($response->getBody(), true);
            } catch (\Exception $e) {
                Log::error('Football Data Standings API Error: ' . $e->getMessage());
                return null;
            }
        });
    }

    public function getTeam($teamId)
    {
        return Cache::remember("team_{$teamId}", 86400, function () use ($teamId) {
            try {
                $response = $this->client->get("/teams/{$teamId}");
                return json_decode($response->getBody(), true);
            } catch (\Exception $e) {
                Log::error('Football Data Team API Error: ' . $e->getMessage());
                return null;
            }
        });
    }

    public function getTeamMatches($teamId, array $params = [])
    {
        $cacheKey = "team_matches_{$teamId}_" . md5(json_encode($params));
        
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
                    $query['limit'] = $params['limit'];
                }
                
                $response = $this->client->get("/teams/{$teamId}/matches", ['query' => $query]);
                $data = json_decode($response->getBody(), true);
                
                return $data['matches'] ?? [];
            } catch (\Exception $e) {
                Log::error('Football Data Team Matches API Error: ' . $e->getMessage());
                return [];
            }
        });
    }

    public function getScorers($competitionCode, $limit = 20)
    {
        $cacheKey = "scorers_{$competitionCode}_{$limit}";
        
        return Cache::remember($cacheKey, 3600, function () use ($competitionCode, $limit) {
            try {
                $response = $this->client->get("/competitions/{$competitionCode}/scorers", [
                    'query' => ['limit' => $limit]
                ]);
                $data = json_decode($response->getBody(), true);
                
                return $data['scorers'] ?? [];
            } catch (\Exception $e) {
                Log::error('Football Data Scorers API Error: ' . $e->getMessage());
                return [];
            }
        });
    }

    public function getApiStatus()
    {
        return Cache::remember('api_status', 60, function () {
            try {
                $response = $this->client->get('/');
                $headers = $response->getHeaders();
                
                return [
                    'version' => $headers['X-API-Version'][0] ?? 'Unknown',
                    'requests_available' => $headers['X-Requests-Available-Minute'][0] ?? 'Unknown',
                    'client' => $headers['X-Authenticated-Client'][0] ?? 'Unknown',
                    'response_time' => $headers['X-Response-Time'][0] ?? 'Unknown',
                ];
            } catch (\Exception $e) {
                Log::error('Football Data API Status Error: ' . $e->getMessage());
                return null;
            }
        });
    }

    public function getCurrentMatchday($competitionCode)
    {
        return Cache::remember("matchday_{$competitionCode}", 3600, function () use ($competitionCode) {
            try {
                $competition = $this->getCompetition($competitionCode);
                return $competition['currentSeason']['currentMatchday'] ?? 1;
            } catch (\Exception $e) {
                Log::error('Football Data Current Matchday Error: ' . $e->getMessage());
                return 1;
            }
        });
    }
}
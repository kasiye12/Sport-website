<?php

namespace App\Services\Api;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class FootballDataService
{
    private Client $client;
    private string $apiKey;
    private string $baseUrl = 'https://api.football-data.org/v4/';

    public function __construct()
    {
        $this->apiKey = trim(env('FOOTBALL_DATA_API_KEY', ''));

        if (empty($this->apiKey)) {
            Log::error('FOOTBALL_DATA_API_KEY is missing in .env');
        }

        Log::info('FootballDataService initialized', [
            'api_key_prefix' => substr($this->apiKey, 0, 8) . '...'
        ]);

        $this->client = new Client([
            'base_uri' => $this->baseUrl,
            'timeout'  => 10,
            'headers'  => [
                'X-Auth-Token' => $this->apiKey,
                'Accept'       => 'application/json',
                'User-Agent'   => 'SportsWebsite/1.0',
            ],
            // Add SSL verification bypass for local development if needed
            'verify' => false,
        ]);
    }

    /**
     * Test API connection and authentication
     */
    public function testConnection(): array
    {
        try {
            $response = $this->client->get('competitions');

            return [
                'status' => 'online',
                'status_code' => $response->getStatusCode(),
                'authenticated_client' => $response->getHeaderLine('X-Authenticated-Client'),
                'requests_available'   => $response->getHeaderLine('X-Requests-Available-Minute'),
                'api_version'          => $response->getHeaderLine('X-API-Version'),
                'last_checked' => now()->toDateTimeString(),
            ];

        } catch (\Exception $e) {
            Log::error('Football API test failed: ' . $e->getMessage());
            return [
                'status' => 'offline',
                'error' => $e->getMessage(),
                'last_checked' => now()->toDateTimeString(),
            ];
        }
    }

    /**
     * Get API status (alias for testConnection)
     */
    public function getApiStatus(): array
    {
        return $this->testConnection();
    }

    /**
     * Get list of competitions
     */
    public function getCompetitions(): array
    {
        return Cache::remember('football_competitions', 3600, function () {
            try {
                $response = $this->client->get('competitions');
                $data = json_decode($response->getBody(), true);
                return $data['competitions'] ?? [];

            } catch (RequestException $e) {
                $this->logApiError($e, 'competitions');
                return [];
            }
        });
    }

    /**
     * Get specific competition by code or ID
     */
    public function getCompetition($identifier): ?array
    {
        $cacheKey = "competition_{$identifier}";
        
        return Cache::remember($cacheKey, 3600, function () use ($identifier) {
            try {
                // Try to get by competition code (like "PL", "CL", etc.)
                $response = $this->client->get("competitions/{$identifier}");
                $data = json_decode($response->getBody(), true);
                
                return $data;
            } catch (\Exception $e) {
                Log::error("Failed to fetch competition {$identifier}: " . $e->getMessage());
                return null;
            }
        });
    }

    /**
     * Get matches (optionally for a specific competition)
     * Accepts either competitionCode as string OR filters as array
     */
    public function getMatches(
        $competitionCodeOrFilters = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?string $status = null
    ): array {
        // Determine if first parameter is competition code or filters array
        $competitionCode = null;
        $additionalFilters = [];
        
        if (is_array($competitionCodeOrFilters)) {
            // First parameter is filters array
            $additionalFilters = $competitionCodeOrFilters;
        } else {
            // First parameter is competition code (or null)
            $competitionCode = $competitionCodeOrFilters;
            
            // If status is passed as fourth parameter, add it to filters
            if ($status) {
                $additionalFilters['status'] = $status;
            }
        }

        $cacheKey = md5("matches_{$competitionCode}_{$dateFrom}_{$dateTo}_" . json_encode($additionalFilters));
        
        return Cache::remember($cacheKey, 300, function () use ($competitionCode, $dateFrom, $dateTo, $additionalFilters) {
            try {
                $endpoint = $competitionCode
                    ? "competitions/{$competitionCode}/matches"
                    : 'matches';

                // Build query parameters
                $query = array_filter([
                    'dateFrom' => $dateFrom,
                    'dateTo'   => $dateTo,
                ]);

                // Merge with additional filters
                if (!empty($additionalFilters) && is_array($additionalFilters)) {
                    $query = array_merge($query, $additionalFilters);
                }

                // Add limit if not already specified
                if (!isset($query['limit'])) {
                    $query['limit'] = 50;
                }

                $response = $this->client->get($endpoint, ['query' => $query]);
                $data = json_decode($response->getBody(), true);

                return $data['matches'] ?? [];

            } catch (\Exception $e) {
                Log::error('Football API matches error: ' . $e->getMessage());
                return [];
            }
        });
    }

    /**
     * Get live matches - supports both old and new calling patterns
     */
    public function getLiveMatches(): array
    {
        return $this->getMatches(['status' => 'LIVE']);
    }

    /**
     * Get today’s matches
     */
    public function getTodayMatches(): array
    {
        $today = now()->format('Y-m-d');
        return $this->getMatches(null, $today, $today);
    }

    /**
     * Get matches with filters array (new method for clarity)
     */
    public function getMatchesWithFilters(array $filters = []): array
    {
        return $this->getMatches($filters);
    }

    /**
     * Get standings for competition
     */
    public function getStandings(string $competitionCode): ?array
    {
        $cacheKey = "standings_{$competitionCode}";
        
        return Cache::remember($cacheKey, 3600, function () use ($competitionCode) {
            try {
                $response = $this->client->get("competitions/{$competitionCode}/standings");
                return json_decode($response->getBody(), true);
            } catch (\Exception $e) {
                Log::error("Standings fetch failed: {$e->getMessage()}");
                return null;
            }
        });
    }

    /**
     * Get top scorers for competition
     */
    public function getScorers(string $competitionCode, int $limit = 10): array
    {
        $cacheKey = "scorers_{$competitionCode}_{$limit}";
        
        return Cache::remember($cacheKey, 86400, function () use ($competitionCode, $limit) {
            try {
                $response = $this->client->get("competitions/{$competitionCode}/scorers", [
                    'query' => ['limit' => $limit]
                ]);
                
                $data = json_decode($response->getBody(), true);
                
                if (empty($data['scorers'])) {
                    return $this->getMockScorers($limit);
                }
                
                return $this->formatScorers($data['scorers']);
                
            } catch (\Exception $e) {
                Log::error("Scorers fetch failed: {$e->getMessage()}");
                return $this->getMockScorers($limit);
            }
        });
    }

    /**
     * Get team details
     */
    public function getTeam(int $teamId): ?array
    {
        $cacheKey = "team_{$teamId}";
        
        return Cache::remember($cacheKey, 86400, function () use ($teamId) {
            try {
                $response = $this->client->get("teams/{$teamId}");
                return json_decode($response->getBody(), true);
            } catch (\Exception $e) {
                Log::error("Team fetch failed: {$e->getMessage()}");
                return null;
            }
        });
    }

    /**
     * Get latest football news (mock data since Football-Data.org doesn't have news endpoint)
     */
    public function getLatestNews(int $limit = 5): array
    {
        return Cache::remember("football_news_{$limit}", 3600, function () use ($limit) {
            return $this->getMockNews($limit);
        });
    }

    /**
     * Get featured events (upcoming important matches)
     */
    public function getFeaturedEvents(int $limit = 3): array
    {
        $cacheKey = "featured_events_{$limit}";
        
        return Cache::remember($cacheKey, 300, function () use ($limit) {
            try {
                $today = now()->format('Y-m-d');
                $tomorrow = now()->addDay()->format('Y-m-d');
                
                // Get matches from top competitions
                $matches = [];
                $topCompetitions = ['PL', 'CL', 'BL1', 'SA', 'FL1']; // Premier League, Champions League, etc.
                
                foreach ($topCompetitions as $comp) {
                    if (count($matches) >= $limit) break;
                    
                    $compMatches = $this->getMatches($comp, $today, $tomorrow);
                    
                    foreach ($compMatches as $match) {
                        if (count($matches) >= $limit) break;
                        
                        // Only include scheduled matches
                        if (($match['status'] ?? '') === 'SCHEDULED') {
                            $matches[] = $match;
                        }
                    }
                    
                    // Small delay to avoid rate limiting
                    usleep(100000); // 0.1 second
                }
                
                // Sort by competition importance and time
                usort($matches, function($a, $b) {
                    $competitionPriority = [
                        'CL' => 1,  // Champions League
                        'PL' => 2,  // Premier League
                        'BL1' => 3, // Bundesliga
                        'SA' => 4,  // Serie A
                        'FL1' => 5, // Ligue 1
                        'PD' => 6,  // La Liga
                    ];
                    
                    $aCode = $a['competition']['code'] ?? '';
                    $bCode = $b['competition']['code'] ?? '';
                    
                    $aPriority = $competitionPriority[$aCode] ?? 99;
                    $bPriority = $competitionPriority[$bCode] ?? 99;
                    
                    if ($aPriority !== $bPriority) {
                        return $aPriority <=> $bPriority;
                    }
                    
                    return strtotime($a['utcDate'] ?? '') <=> strtotime($b['utcDate'] ?? '');
                });
                
                return array_slice($matches, 0, $limit);
                
            } catch (\Exception $e) {
                Log::error("Featured events fetch failed: {$e->getMessage()}");
                return [];
            }
        });
    }

    /**
     * Get area/competition by ID
     */
    public function getArea(int $areaId): ?array
    {
        try {
            $response = $this->client->get("areas/{$areaId}");
            return json_decode($response->getBody(), true);
        } catch (\Exception $e) {
            Log::error("Area fetch failed: {$e->getMessage()}");
            return null;
        }
    }

    /**
     * Get person/player by ID
     */
    public function getPerson(int $personId): ?array
    {
        try {
            $response = $this->client->get("persons/{$personId}");
            return json_decode($response->getBody(), true);
        } catch (\Exception $e) {
            Log::error("Person fetch failed: {$e->getMessage()}");
            return null;
        }
    }

    /**
     * Format scorers data
     */
    private function formatScorers(array $scorers): array
    {
        $formatted = [];
        
        foreach ($scorers as $scorer) {
            $formatted[] = [
                'player' => [
                    'id' => $scorer['player']['id'] ?? null,
                    'name' => $scorer['player']['name'] ?? 'Unknown Player',
                    'nationality' => $scorer['player']['nationality'] ?? 'Unknown',
                    'position' => $scorer['player']['position'] ?? 'Forward',
                    'dateOfBirth' => $scorer['player']['dateOfBirth'] ?? null,
                ],
                'team' => [
                    'id' => $scorer['team']['id'] ?? null,
                    'name' => $scorer['team']['name'] ?? 'Unknown Team',
                    'logo' => $scorer['team']['crest'] ?? null,
                ],
                'goals' => $scorer['goals'] ?? 0,
                'assists' => $scorer['assists'] ?? 0,
                'penalties' => $scorer['penalties'] ?? 0,
                'playedMatches' => $scorer['playedMatches'] ?? 0,
            ];
        }
        
        return $formatted;
    }

    /**
     * Get mock scorers (fallback when API fails)
     */
    private function getMockScorers(int $limit = 10): array
    {
        $scorers = [
            [
                'player' => [
                    'id' => 1,
                    'name' => 'Erling Haaland',
                    'nationality' => 'Norway',
                    'position' => 'Forward',
                    'dateOfBirth' => '2000-07-21',
                ],
                'team' => [
                    'id' => 65,
                    'name' => 'Manchester City',
                    'logo' => 'https://crests.football-data.org/65.png',
                ],
                'goals' => 18,
                'assists' => 5,
                'penalties' => 3,
                'playedMatches' => 22,
            ],
            [
                'player' => [
                    'id' => 2,
                    'name' => 'Mohamed Salah',
                    'nationality' => 'Egypt',
                    'position' => 'Forward',
                    'dateOfBirth' => '1992-06-15',
                ],
                'team' => [
                    'id' => 64,
                    'name' => 'Liverpool',
                    'logo' => 'https://crests.football-data.org/64.png',
                ],
                'goals' => 15,
                'assists' => 8,
                'penalties' => 2,
                'playedMatches' => 24,
            ],
            [
                'player' => [
                    'id' => 3,
                    'name' => 'Harry Kane',
                    'nationality' => 'England',
                    'position' => 'Forward',
                    'dateOfBirth' => '1993-07-28',
                ],
                'team' => [
                    'id' => 5,
                    'name' => 'Bayern Munich',
                    'logo' => 'https://crests.football-data.org/5.png',
                ],
                'goals' => 22,
                'assists' => 6,
                'penalties' => 4,
                'playedMatches' => 21,
            ],
            [
                'player' => [
                    'id' => 4,
                    'name' => 'Kylian Mbappé',
                    'nationality' => 'France',
                    'position' => 'Forward',
                    'dateOfBirth' => '1998-12-20',
                ],
                'team' => [
                    'id' => 524,
                    'name' => 'Paris Saint-Germain',
                    'logo' => 'https://crests.football-data.org/524.png',
                ],
                'goals' => 20,
                'assists' => 4,
                'penalties' => 5,
                'playedMatches' => 23,
            ],
            [
                'player' => [
                    'id' => 5,
                    'name' => 'Victor Osimhen',
                    'nationality' => 'Nigeria',
                    'position' => 'Forward',
                    'dateOfBirth' => '1998-12-29',
                ],
                'team' => [
                    'id' => 113,
                    'name' => 'Napoli',
                    'logo' => 'https://crests.football-data.org/113.png',
                ],
                'goals' => 12,
                'assists' => 3,
                'penalties' => 1,
                'playedMatches' => 20,
            ],
            [
                'player' => [
                    'id' => 6,
                    'name' => 'Lionel Messi',
                    'nationality' => 'Argentina',
                    'position' => 'Forward',
                    'dateOfBirth' => '1987-06-24',
                ],
                'team' => [
                    'id' => 6927,
                    'name' => 'Inter Miami',
                    'logo' => 'https://crests.football-data.org/6927.png',
                ],
                'goals' => 10,
                'assists' => 12,
                'penalties' => 1,
                'playedMatches' => 15,
            ],
        ];
        
        return array_slice($scorers, 0, $limit);
    }

    /**
     * Get mock news (fallback)
     */
    private function getMockNews(int $limit = 5): array
    {
        $news = [
            [
                'title' => 'Major Transfer Rumors Heating Up',
                'excerpt' => 'Top European clubs are in a bidding war for the young sensation from Brazil.',
                'source' => 'Sky Sports',
                'published_at' => now()->subHours(2)->format('Y-m-d H:i:s'),
                'image' => 'https://images.unsplash.com/photo-1575361204480-aadea25e6e68?w=800',
                'url' => '#',
                'category' => 'Transfers',
            ],
            [
                'title' => 'Champions League Quarterfinals Draw',
                'excerpt' => 'Exciting matchups revealed for the next round of Champions League. Manchester City vs Real Madrid rematch confirmed.',
                'source' => 'UEFA',
                'published_at' => now()->subHours(5)->format('Y-m-d H:i:s'),
                'image' => 'https://images.unsplash.com/photo-1598880940080-ff9a29891b85?w=800',
                'url' => '#',
                'category' => 'Champions League',
            ],
            [
                'title' => 'Injury Update: Star Player Returns',
                'excerpt' => 'Key midfielder returns to training after month-long absence. Expected to start this weekend.',
                'source' => 'BBC Sport',
                'published_at' => now()->subHours(8)->format('Y-m-d H:i:s'),
                'image' => 'https://images.unsplash.com/photo-1574623452334-1e0ac2b3ccb4?w=800',
                'url' => '#',
                'category' => 'Injuries',
            ],
            [
                'title' => 'Manager Press Conference Highlights',
                'excerpt' => 'Top managers discuss upcoming fixtures and team strategies. Guardiola praises team mentality.',
                'source' => 'ESPN',
                'published_at' => now()->subHours(12)->format('Y-m-d H:i:s'),
                'image' => 'https://images.unsplash.com/photo-1529900748604-07564a03e7a6?w=800',
                'url' => '#',
                'category' => 'Press Conference',
            ],
            [
                'title' => 'Youth Academy Talent Breakthrough',
                'excerpt' => '18-year-old makes debut and scores winning goal in crucial match. Could be the next big star.',
                'source' => 'The Athletic',
                'published_at' => now()->subHours(24)->format('Y-m-d H:i:s'),
                'image' => 'https://images.unsplash.com/photo-1575361204480-aadea25e6e68?w=800',
                'url' => '#',
                'category' => 'Youth',
            ],
        ];
        
        return array_slice($news, 0, $limit);
    }

    /**
     * Log API errors
     */
    private function logApiError(RequestException $e, string $context): void
    {
        $response = $e->getResponse();
        $statusCode = $response ? $response->getStatusCode() : 'No response';
        $body = $response ? $response->getBody()->getContents() : 'No body';
        
        Log::error("Football API error [{$context}]", [
            'status_code' => $statusCode,
            'message' => $e->getMessage(),
            'body' => $body,
            'context' => $context,
        ]);
    }
}
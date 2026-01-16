<?php

namespace App\Services\Api;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Cache;

class NbaService
{
    private $client;
    private $baseUrl = 'https://data.nba.net';

    public function __construct()
    {
        $this->client = new Client([
            'base_uri' => $this->baseUrl,
            'timeout' => 30.0,
        ]);
    }

    public function getCurrentScoreboard()
    {
        return Cache::remember('nba_scoreboard', 60, function () {
            try {
                $response = $this->client->get('/prod/v2/' . date('Ymd') . '/scoreboard.json');
                $data = json_decode($response->getBody(), true);
                
                return [
                    'games' => $data['games'] ?? [],
                    'date' => $data['scoreboard']['gameDate'] ?? date('Y-m-d'),
                ];
            } catch (\Exception $e) {
                \Log::error('NBA API Error: ' . $e->getMessage());
                return ['games' => []];
            }
        });
    }

    public function getTeams()
    {
        return Cache::remember('nba_teams', 86400, function () {
            try {
                $response = $this->client->get('/prod/v2/current/teams.json');
                $data = json_decode($response->getBody(), true);
                
                return $data['league']['standard'] ?? [];
            } catch (\Exception $e) {
                \Log::error('NBA Teams API Error: ' . $e->getMessage());
                return [];
            }
        });
    }

    public function getPlayerStats($playerId)
    {
        $cacheKey = "nba_player_stats_{$playerId}";
        
        return Cache::remember($cacheKey, 3600, function () use ($playerId) {
            try {
                $response = $this->client->get("/prod/v1/2023/players/{$playerId}_profile.json");
                return json_decode($response->getBody(), true);
            } catch (\Exception $e) {
                \Log::error('NBA Player Stats API Error: ' . $e->getMessage());
                return [];
            }
        });
    }
}
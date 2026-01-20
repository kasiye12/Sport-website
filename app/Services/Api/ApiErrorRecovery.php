<?php

namespace App\Services\Api;

class ApiErrorRecovery
{
    private $fallbackUrls = [
        'sportsdataio' => [
            'nba_games' => 'https://cdn.nba.com/static/json/liveData/scoreboard/todaysScoreboard_00.json',
        ],
        'football_data' => [
            'competitions' => 'https://raw.githubusercontent.com/openfootball/football.json/master/2020-21/en.1.json',
        ],
    ];

    public function tryFallback($api, $endpoint, $params)
    {
        if (!isset($this->fallbackUrls[$api][$endpoint])) {
            return null;
        }

        try {
            $client = new \GuzzleHttp\Client();
            $response = $client->get($this->fallbackUrls[$api][$endpoint], [
                'timeout' => 10,
            ]);
            
            return $this->transformFallbackData($api, $endpoint, json_decode($response->getBody(), true));
        } catch (\Exception $e) {
            return null;
        }
    }

    private function transformFallbackData($api, $endpoint, $data)
    {
        switch ($endpoint) {
            case 'nba_games':
                return $this->transformNbaFallback($data);
            case 'competitions':
                return $this->transformFootballFallback($data);
            default:
                return $data;
        }
    }

    private function transformNbaFallback($data)
    {
        $games = [];
        if (isset($data['scoreboard']['games'])) {
            foreach ($data['scoreboard']['games'] as $game) {
                $games[] = [
                    'gameId' => $game['gameId'],
                    'statusNum' => $game['status'],
                    'hTeam' => [
                        'teamId' => $game['homeTeam']['teamId'],
                        'score' => $game['homeTeam']['score'],
                        'fullName' => $game['homeTeam']['teamName'],
                    ],
                    'vTeam' => [
                        'teamId' => $game['awayTeam']['teamId'],
                        'score' => $game['awayTeam']['score'],
                        'fullName' => $game['awayTeam']['teamName'],
                    ],
                    'startTimeUTC' => $game['gameTimeUTC'],
                ];
            }
        }
        return $games;
    }
}
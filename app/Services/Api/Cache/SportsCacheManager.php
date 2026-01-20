<?php

namespace App\Services\Cache;

use Illuminate\Support\Facades\Cache;

class SportsCacheManager
{
    private $cacheTimes = [
        'live_scores' => 60,      // 1 minute
        'standings' => 3600,      // 1 hour
        'teams' => 86400,         // 24 hours
        'events' => 300,          // 5 minutes
        'players' => 3600,        // 1 hour
    ];

    public function remember($key, $callback, $type = 'events', $tags = [])
    {
        $ttl = $this->cacheTimes[$type] ?? 300;

        if (!empty($tags)) {
            return Cache::tags($tags)->remember($key, $ttl, $callback);
        }

        return Cache::remember($key, $ttl, $callback);
    }

    public function invalidateByTags($tags)
    {
        Cache::tags($tags)->flush();
    }

    public function invalidateLeagueData($leagueId)
    {
        $tags = [
            "league_{$leagueId}",
            "standings_{$leagueId}",
            "teams_{$leagueId}",
        ];

        $this->invalidateByTags($tags);
    }

    public function getWithFallback($key, $callback, $fallbackKey = null)
    {
        $data = Cache::get($key);

        if ($data !== null) {
            return $data;
        }

        try {
            $data = $callback();
            Cache::put($key, $data, $this->cacheTimes['events']);
            return $data;
        } catch (\Exception $e) {
            if ($fallbackKey) {
                return Cache::get($fallbackKey);
            }
            throw $e;
        }
    }

    public function warmUpCache()
    {
        $warmupData = [
            'popular_leagues' => ['premier-league', 'nba', 'nfl', 'mlb'],
            'endpoints' => ['live-scores', 'today-events', 'top-teams'],
        ];

        foreach ($warmupData['popular_leagues'] as $league) {
            $this->remember(
                "league_home_{$league}",
                function () use ($league) {
                    // Simulated data fetching
                    return ['league' => $league, 'data' => []];
                },
                'events',
                ["league_{$league}"]
            );
        }

        \Log::info('Cache warm-up completed');
    }
}
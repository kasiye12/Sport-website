<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SportsEvent;
use App\Models\League;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class LiveScoreController extends Controller
{
    public function getLiveScores(Request $request)
    {
        // Check cache first
        $cached = Cache::get('football_live_matches_api');
        if ($cached && !$request->has('force')) {
            return response()->json([
                'success' => true,
                'cached' => true,
                'live_matches' => $cached,
                'total' => count($cached),
                'last_update' => Cache::get('live_matches_last_update'),
                'timestamp' => now()->toDateTimeString()
            ]);
        }

        try {
            // Get live matches from database
            $liveMatches = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->where('status', 'live')
                ->orderBy('event_date')
                ->get()
                ->map(function($event) {
                    return [
                        'id' => $event->id,
                        'external_id' => $event->external_id,
                        'home_team' => [
                            'id' => $event->homeTeam->id,
                            'name' => $event->homeTeam->name,
                            'short_name' => $event->homeTeam->short_name,
                            'logo' => $event->homeTeam->logo,
                        ],
                        'away_team' => [
                            'id' => $event->awayTeam->id,
                            'name' => $event->awayTeam->name,
                            'short_name' => $event->awayTeam->short_name,
                            'logo' => $event->awayTeam->logo,
                        ],
                        'home_score' => $event->home_team_score,
                        'away_score' => $event->away_team_score,
                        'minute' => $event->match_minute,
                        'league' => [
                            'id' => $event->league->id,
                            'name' => $event->league->name,
                            'logo' => $event->league->logo,
                            'country' => $event->league->country,
                        ],
                        'status' => $event->status,
                        'match_status' => $this->getMatchStatus($event->statistics),
                        'event_date' => $event->event_date,
                        'venue' => $event->venue,
                        'last_updated' => $event->last_sync,
                        'is_live' => $event->status === 'live',
                    ];
                })->toArray();

            // Cache for 30 seconds
            Cache::put('football_live_matches_api', $liveMatches, 30);
            Cache::put('live_matches_last_update', now(), 30);

            return response()->json([
                'success' => true,
                'cached' => false,
                'live_matches' => $liveMatches,
                'total' => count($liveMatches),
                'last_update' => now()->toDateTimeString(),
                'timestamp' => now()->toDateTimeString()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch live scores',
                'error' => $e->getMessage(),
                'live_matches' => [],
                'total' => 0,
                'timestamp' => now()->toDateTimeString()
            ], 500);
        }
    }

    public function getFootballLive(Request $request)
    {
        // Alternative endpoint for football live scores
        $matches = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->whereIn('status', ['live', 'finished', 'scheduled'])
            ->where('event_date', '>=', Carbon::now()->subHours(2))
            ->orderByRaw("FIELD(status, 'live', 'scheduled', 'finished')")
            ->orderBy('event_date')
            ->limit(20)
            ->get()
            ->map(function($event) {
                return [
                    'id' => $event->id,
                    'match_id' => $event->external_id,
                    'home_team' => $event->homeTeam->name,
                    'away_team' => $event->awayTeam->name,
                    'home_score' => $event->home_team_score,
                    'away_score' => $event->away_team_score,
                    'minute' => $event->match_minute,
                    'league' => $event->league->name,
                    'league_logo' => $event->league->logo,
                    'status' => $event->status,
                    'match_status' => $this->getMatchStatus($event->statistics),
                    'start_time' => Carbon::parse($event->event_date)->format('H:i'),
                    'date' => Carbon::parse($event->event_date)->format('Y-m-d'),
                    'is_live' => $event->status === 'live',
                ];
            });

        return response()->json([
            'success' => true,
            'matches' => $matches,
            'total' => $matches->count(),
            'live_count' => $matches->where('is_live', true)->count(),
            'timestamp' => now()->toDateTimeString()
        ]);
    }

    public function refreshLiveScores()
    {
        // Trigger sync command
        \Artisan::call('sports:sync --sport=soccer --live --no-wait');
        
        return response()->json([
            'success' => true,
            'message' => 'Live scores refresh initiated',
            'output' => \Artisan::output()
        ]);
    }

    public function getTodayMatches()
    {
        $today = Carbon::today();
        $tomorrow = Carbon::tomorrow();

        $matches = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->whereBetween('event_date', [$today, $tomorrow])
            ->orderBy('event_date')
            ->get()
            ->groupBy(function($match) {
                return Carbon::parse($match->event_date)->format('Y-m-d');
            })
            ->map(function($dateMatches, $date) {
                return [
                    'date' => $date,
                    'matches' => $dateMatches->map(function($match) {
                        return [
                            'id' => $match->id,
                            'home_team' => $match->homeTeam->name,
                            'away_team' => $match->awayTeam->name,
                            'home_score' => $match->home_team_score,
                            'away_score' => $match->away_team_score,
                            'status' => $match->status,
                            'start_time' => Carbon::parse($match->event_date)->format('H:i'),
                            'league' => $match->league->name,
                        ];
                    })
                ];
            });

        return response()->json([
            'success' => true,
            'matches_by_date' => $matches,
            'total_matches' => $matches->sum(function($date) {
                return count($date['matches']);
            }),
            'date_range' => [
                'start' => $today->format('Y-m-d'),
                'end' => $tomorrow->format('Y-m-d')
            ]
        ]);
    }

    public function getLeagueMatches($leagueCode)
    {
        $league = League::where('slug', 'like', "%{$leagueCode}%")->first();

        if (!$league) {
            return response()->json([
                'success' => false,
                'message' => 'League not found'
            ], 404);
        }

        $matches = SportsEvent::with(['homeTeam', 'awayTeam'])
            ->where('league_id', $league->id)
            ->where('event_date', '>=', Carbon::now()->subDays(1))
            ->orderBy('event_date')
            ->limit(10)
            ->get()
            ->map(function($match) use ($league) {
                return [
                    'id' => $match->id,
                    'home_team' => $match->homeTeam->name,
                    'away_team' => $match->awayTeam->name,
                    'home_score' => $match->home_team_score,
                    'away_score' => $match->away_team_score,
                    'status' => $match->status,
                    'start_time' => Carbon::parse($match->event_date)->format('H:i'),
                    'date' => Carbon::parse($match->event_date)->format('Y-m-d'),
                    'minute' => $match->match_minute,
                    'is_live' => $match->status === 'live',
                ];
            });

        return response()->json([
            'success' => true,
            'league' => [
                'id' => $league->id,
                'name' => $league->name,
                'logo' => $league->logo,
                'country' => $league->country,
            ],
            'matches' => $matches,
            'total' => $matches->count(),
            'live_count' => $matches->where('is_live', true)->count(),
        ]);
    }

    private function getMatchStatus($statisticsJson)
    {
        if (!$statisticsJson) {
            return 'SCHEDULED';
        }

        $stats = json_decode($statisticsJson, true);
        return $stats['match_status'] ?? 'SCHEDULED';
    }
}
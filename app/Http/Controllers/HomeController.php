<?php

namespace App\Http\Controllers;

use App\Models\SportsEvent;
use App\Models\League;
use App\Models\Team;
use App\Services\Api\FootballDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class HomeController extends Controller
{
    protected $footballData;

    public function __construct(FootballDataService $footballData)
    {
        $this->footballData = $footballData;
    }

    public function index()
    {
        // Get live football matches from API
        $footballLiveMatches = Cache::remember('football_live_matches', 60, function () {
            try {
                return $this->footballData->getMatches(['status' => 'LIVE']);
            } catch (\Exception $e) {
                \Log::error('Error fetching live football matches: ' . $e->getMessage());
                return [];
            }
        });

        // Get today's featured football matches
        $footballTodayMatches = Cache::remember('football_today_matches', 300, function () {
            try {
                return $this->footballData->getMatches([
                    'dateFrom' => Carbon::today()->format('Y-m-d'),
                    'dateTo' => Carbon::today()->format('Y-m-d'),
                    'competition' => 'PL' // Premier League featured
                ]);
            } catch (\Exception $e) {
                \Log::error('Error fetching today\'s football matches: ' . $e->getMessage());
                return [];
            }
        });

        // Get featured football competitions
        $featuredCompetitions = Cache::remember('featured_football_competitions', 3600, function () {
            try {
                $allCompetitions = $this->footballData->getCompetitions();
                return collect($allCompetitions)->filter(function($comp) {
                    return in_array($comp['code'], ['PL', 'CL', 'PD', 'SA', 'BL1', 'FL1', 'WC', 'EC']);
                })->values()->take(8);
            } catch (\Exception $e) {
                \Log::error('Error fetching football competitions: ' . $e->getMessage());
                return collect([]);
            }
        });

        // Get football standings for top competitions
        $footballStandings = [];
        if (Cache::has('football_competitions')) {
            try {
                $premierLeagueStandings = $this->footballData->getStandings('PL');
                if ($premierLeagueStandings && isset($premierLeagueStandings['standings'])) {
                    $footballStandings['PL'] = $premierLeagueStandings;
                }
            } catch (\Exception $e) {
                \Log::error('Error fetching PL standings: ' . $e->getMessage());
            }
        }

        // Get football top scorers
        $footballTopScorers = Cache::remember('football_top_scorers', 7200, function () {
            try {
                return $this->footballData->getScorers('PL', 5);
            } catch (\Exception $e) {
                \Log::error('Error fetching top scorers: ' . $e->getMessage());
                return [];
            }
        });

        // Get API status for footer
        $apiStatus = Cache::remember('football_api_status', 1800, function () {
            try {
                return $this->footballData->getApiStatus();
            } catch (\Exception $e) {
                return null;
            }
        });

        // Existing database data
        $featuredEvents = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->where('status', 'live')
            ->orWhere('status', 'scheduled')
            ->orderBy('event_date')
            ->take(10)
            ->get();

        $leagues = League::with(['teams'])->where('is_active', true)->get();
        
        $liveEvents = SportsEvent::with(['homeTeam', 'awayTeam'])
            ->where('status', 'live')
            ->orderBy('event_date')
            ->get();

        $upcomingEvents = SportsEvent::with(['homeTeam', 'awayTeam'])
            ->where('status', 'scheduled')
            ->where('event_date', '>=', now())
            ->orderBy('event_date')
            ->take(5)
            ->get();

        return view('home', compact(
            'featuredEvents',
            'leagues',
            'liveEvents',
            'upcomingEvents',
            'footballLiveMatches',
            'footballTodayMatches',
            'featuredCompetitions',
            'footballStandings',
            'footballTopScorers',
            'apiStatus'
        ));
    }

    public function showEvent($id)
    {
        $event = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])->findOrFail($id);
        $relatedEvents = SportsEvent::where('league_id', $event->league_id)
            ->where('id', '!=', $id)
            ->latest()
            ->take(4)
            ->get();

        return view('events.show', compact('event', 'relatedEvents'));
    }

    /**
     * Get league icon based on sport type
     */
    public static function getLeagueIcon($sportType)
    {
        $icons = [
            'soccer' => 'futbol',
            'football' => 'football-ball',
            'basketball' => 'basketball-ball',
            'baseball' => 'baseball-ball',
            'hockey' => 'hockey-puck',
            'tennis' => 'tennis-ball',
            'cricket' => 'cricket',
            'rugby' => 'football-ball',
            'golf' => 'golf-ball',
            'volleyball' => 'volleyball-ball',
        ];

        return $icons[strtolower($sportType)] ?? 'trophy';
    }

    /**
     * AJAX endpoint for live football scores (for top banner)
     */
    public function liveFootballScores()
    {
        try {
            $matches = $this->footballData->getMatches(['status' => 'LIVE']);
            
            $formattedMatches = [];
            foreach ($matches as $match) {
                $formattedMatches[] = [
                    'home_team' => $match['homeTeam']['shortName'] ?? $match['homeTeam']['name'] ?? 'TBD',
                    'away_team' => $match['awayTeam']['shortName'] ?? $match['awayTeam']['name'] ?? 'TBD',
                    'home_score' => $match['score']['fullTime']['home'] ?? '0',
                    'away_score' => $match['score']['fullTime']['away'] ?? '0',
                    'home_crest' => $match['homeTeam']['crest'] ?? 'https://via.placeholder.com/16',
                    'away_crest' => $match['awayTeam']['crest'] ?? 'https://via.placeholder.com/16',
                    'minute' => $match['minute'] ?? 'LIVE',
                    'competition' => $match['competition']['name'] ?? 'Football',
                ];
            }

            return response()->json([
                'success' => true,
                'matches' => $formattedMatches,
                'count' => count($formattedMatches),
                'timestamp' => now()->toDateTimeString(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Error in liveFootballScores: ' . $e->getMessage());
            
            // Return upcoming matches if live not available
            try {
                $todayMatches = $this->footballData->getMatches([
                    'dateFrom' => Carbon::today()->format('Y-m-d'),
                    'dateTo' => Carbon::today()->format('Y-m-d'),
                    'status' => 'SCHEDULED'
                ]);
                
                $upcoming = array_slice($todayMatches, 0, 3);
                $formattedUpcoming = [];
                
                foreach ($upcoming as $match) {
                    $formattedUpcoming[] = [
                        'home_team' => $match['homeTeam']['shortName'] ?? $match['homeTeam']['name'] ?? 'TBD',
                        'away_team' => $match['awayTeam']['shortName'] ?? $match['awayTeam']['name'] ?? 'TBD',
                        'time' => Carbon::parse($match['utcDate'])->format('H:i'),
                        'competition' => $match['competition']['name'] ?? 'Football',
                        'type' => 'upcoming'
                    ];
                }
                
                return response()->json([
                    'success' => true,
                    'matches' => $formattedUpcoming,
                    'count' => count($formattedUpcoming),
                    'message' => 'Showing upcoming matches',
                    'timestamp' => now()->toDateTimeString(),
                ]);
            } catch (\Exception $e2) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unable to fetch match data',
                    'error' => $e->getMessage(),
                ], 500);
            }
        }
    }

    /**
     * Get football competition details
     */
    public function footballCompetition($code)
    {
        try {
            $competition = $this->footballData->getCompetition($code);
            
            if (!$competition) {
                abort(404, 'Competition not found');
            }

            $standings = $this->footballData->getStandings($code);
            $matches = $this->footballData->getMatches(['competition' => $code]);
            $scorers = $this->footballData->getScorers($code, 10);
            $currentMatchday = $competition['currentSeason']['currentMatchday'] ?? 1;

            return view('football.competition', compact(
                'competition', 
                'standings', 
                'matches', 
                'scorers',
                'currentMatchday'
            ));
        } catch (\Exception $e) {
            \Log::error('Error fetching competition ' . $code . ': ' . $e->getMessage());
            abort(404, 'Unable to load competition data');
        }
    }

    /**
     * Get football matches with filters
     */
    public function footballMatches(Request $request)
    {
        try {
            $params = $request->only(['competition', 'dateFrom', 'dateTo', 'status']);
            
            if ($request->has('date')) {
                $params['dateFrom'] = $request->date;
                $params['dateTo'] = $request->date;
            }

            $matches = $this->footballData->getMatches($params);
            $competitions = $this->footballData->getCompetitions();

            return view('football.matches', compact('matches', 'competitions', 'params'));
        } catch (\Exception $e) {
            \Log::error('Error fetching football matches: ' . $e->getMessage());
            return view('football.matches', [
                'matches' => [],
                'competitions' => [],
                'params' => [],
                'error' => 'Unable to load matches'
            ]);
        }
    }

    /**
     * Get live football matches
     */
    public function footballLive()
    {
        try {
            $matches = $this->footballData->getMatches(['status' => 'LIVE']);
            
            return view('football.live', [
                'matches' => $matches,
                'count' => count($matches),
                'timestamp' => now()->toDateTimeString(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Error fetching live football matches: ' . $e->getMessage());
            return view('football.live', [
                'matches' => [],
                'count' => 0,
                'error' => 'Unable to load live matches'
            ]);
        }
    }

    /**
     * Get team details
     */
    public function footballTeam($id)
    {
        try {
            $team = $this->footballData->getTeam($id);
            
            if (!$team) {
                abort(404, 'Team not found');
            }

            $matches = $this->footballData->getTeamMatches($id, ['limit' => 10]);

            return view('football.team', compact('team', 'matches'));
        } catch (\Exception $e) {
            \Log::error('Error fetching team ' . $id . ': ' . $e->getMessage());
            abort(404, 'Unable to load team data');
        }
    }

    /**
     * Get standings for a competition
     */
    public function footballStandings($code)
    {
        try {
            $standings = $this->footballData->getStandings($code);
            $competition = $this->footballData->getCompetition($code);

            if (!$standings || !$competition) {
                abort(404, 'Standings not found');
            }

            return view('football.standings', compact('standings', 'competition'));
        } catch (\Exception $e) {
            \Log::error('Error fetching standings for ' . $code . ': ' . $e->getMessage());
            abort(404, 'Unable to load standings');
        }
    }

    /**
     * Get top scorers for a competition
     */
    public function footballScorers($code)
    {
        try {
            $scorers = $this->footballData->getScorers($code);
            $competition = $this->footballData->getCompetition($code);

            return view('football.scorers', compact('scorers', 'competition'));
        } catch (\Exception $e) {
            \Log::error('Error fetching scorers for ' . $code . ': ' . $e->getMessage());
            return view('football.scorers', [
                'scorers' => [],
                'competition' => null,
                'error' => 'Unable to load scorers'
            ]);
        }
    }

    /**
     * Get API status
     */
    public function footballApiStatus()
    {
        try {
            $status = $this->footballData->getApiStatus();
            
            return view('football.status', compact('status'));
        } catch (\Exception $e) {
            \Log::error('Error fetching API status: ' . $e->getMessage());
            return view('football.status', [
                'status' => null,
                'error' => 'Unable to fetch API status'
            ]);
        }
    }

    /**
     * Football home page
     */
    public function footballIndex()
    {
        try {
            $liveMatches = $this->footballData->getMatches(['status' => 'LIVE']);
            $todayMatches = $this->footballData->getMatches([
                'dateFrom' => Carbon::today()->format('Y-m-d'),
                'dateTo' => Carbon::today()->format('Y-m-d'),
            ]);
            $competitions = $this->footballData->getCompetitions();
            
            // Filter for major competitions
            $majorCompetitions = collect($competitions)->filter(function($comp) {
                return in_array($comp['code'], ['PL', 'CL', 'PD', 'SA', 'BL1', 'FL1', 'WC', 'EC']);
            });

            return view('football.index', compact('liveMatches', 'todayMatches', 'competitions', 'majorCompetitions'));
        } catch (\Exception $e) {
            \Log::error('Error in football index: ' . $e->getMessage());
            return view('football.index', [
                'liveMatches' => [],
                'todayMatches' => [],
                'competitions' => [],
                'majorCompetitions' => collect([]),
                'error' => 'Unable to load football data'
            ]);
        }
    }

    /**
     * AJAX endpoint for refreshing live scores
     */
    public function refreshLiveScores()
    {
        try {
            $matches = $this->footballData->getMatches(['status' => 'LIVE']);
            
            $html = '';
            if (count($matches) > 0) {
                foreach ($matches as $match) {
                    $html .= view('partials.live-score-item', ['match' => $match])->render();
                }
            } else {
                // Show upcoming matches if no live
                $todayMatches = $this->footballData->getMatches([
                    'dateFrom' => Carbon::today()->format('Y-m-d'),
                    'dateTo' => Carbon::today()->format('Y-m-d'),
                    'status' => 'SCHEDULED'
                ]);
                
                $upcoming = array_slice($todayMatches, 0, 3);
                foreach ($upcoming as $match) {
                    $html .= view('partials.upcoming-match-item', ['match' => $match])->render();
                }
            }

            return response()->json([
                'success' => true,
                'html' => $html,
                'count' => count($matches),
                'timestamp' => now()->toDateTimeString(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Error refreshing live scores: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Unable to refresh scores',
            ], 500);
        }
    }

    /**
     * Get football statistics for dashboard
     */
    public function footballStats()
    {
        try {
            $stats = [
                'live_matches' => count($this->footballData->getMatches(['status' => 'LIVE'])),
                'today_matches' => count($this->footballData->getMatches([
                    'dateFrom' => Carbon::today()->format('Y-m-d'),
                    'dateTo' => Carbon::today()->format('Y-m-d'),
                ])),
                'competitions' => count($this->footballData->getCompetitions()),
                'api_status' => $this->footballData->getApiStatus(),
            ];

            return response()->json([
                'success' => true,
                'stats' => $stats,
                'timestamp' => now()->toDateTimeString(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Error fetching football stats: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Unable to fetch statistics',
            ], 500);
        }
    }

    /**
     * Get match by ID
     */
    public function footballMatch($id)
    {
        try {
            // Note: Football-Data.org doesn't have direct match endpoint
            // We'll need to search through today's matches
            $todayMatches = $this->footballData->getMatches([
                'dateFrom' => Carbon::today()->subDays(1)->format('Y-m-d'),
                'dateTo' => Carbon::today()->addDays(1)->format('Y-m-d'),
            ]);
            
            $match = collect($todayMatches)->firstWhere('id', $id);
            
            if (!$match) {
                abort(404, 'Match not found');
            }

            // Get related matches from same competition
            $relatedMatches = collect($todayMatches)->filter(function($m) use ($match) {
                return $m['competition']['id'] == $match['competition']['id'] && $m['id'] != $match['id'];
            })->take(3);

            return view('football.match', compact('match', 'relatedMatches'));
        } catch (\Exception $e) {
            \Log::error('Error fetching football match ' . $id . ': ' . $e->getMessage());
            abort(404, 'Unable to load match details');
        }
    }
}
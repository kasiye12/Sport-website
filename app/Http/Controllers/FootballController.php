<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SportsEvent;
use App\Models\League;
use App\Models\Team;
use App\Services\Api\FootballDataService;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class FootballController extends Controller
{
    protected $footballData;

    public function __construct(FootballDataService $footballData)
    {
        $this->footballData = $footballData;
    }

    /**
     * Football home page
     */
    public function index()
    {
        try {
            // Get football leagues
            $footballLeagues = League::where('sport_type', 'soccer')
                ->where('is_active', true)
                ->orderBy('name')
                ->get();

            // Get upcoming football matches
            $upcomingMatches = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->whereHas('league', function($query) {
                    $query->where('sport_type', 'soccer');
                })
                ->where('status', 'scheduled')
                ->where('event_date', '>=', now())
                ->orderBy('event_date')
                ->take(10)
                ->get()
                ->map(function ($event) {
                    return $this->formatEvent($event);
                });

            // Get live football matches
            $liveMatches = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->whereHas('league', function($query) {
                    $query->where('sport_type', 'soccer');
                })
                ->where('status', 'live')
                ->orderBy('event_date')
                ->get()
                ->map(function ($event) {
                    return $this->formatEvent($event);
                });

            // Get top scorers
            $topScorers = Cache::remember('football_top_scorers_index', 3600, function () {
                try {
                    return $this->footballData->getScorers('PL', 5);
                } catch (\Exception $e) {
                    \Log::error('Error fetching scorers: ' . $e->getMessage());
                    return $this->getMockScorers(5);
                }
            });

            // Get latest news
            $latestNews = Cache::remember('football_news_index', 1800, function () {
                try {
                    return $this->footballData->getLatestNews(3);
                } catch (\Exception $e) {
                    \Log::error('Error fetching news: ' . $e->getMessage());
                    return $this->getMockNews(3);
                }
            });

            // Get featured competitions
            $featuredCompetitions = Cache::remember('featured_competitions', 3600, function () {
                try {
                    return $this->footballData->getCompetitions(['plan' => 'TIER_ONE'], 6);
                } catch (\Exception $e) {
                    \Log::error('Error fetching competitions: ' . $e->getMessage());
                    return $this->getMockCompetitions(6);
                }
            });

            // Get today's matches
            $todaysMatches = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->whereHas('league', function($query) {
                    $query->where('sport_type', 'soccer');
                })
                ->whereDate('event_date', today())
                ->orderBy('event_date')
                ->get()
                ->map(function ($event) {
                    return $this->formatEvent($event);
                });

            return view('football.index', compact(
                'footballLeagues',
                'upcomingMatches',
                'liveMatches',
                'topScorers',
                'latestNews',
                'featuredCompetitions',
                'todaysMatches'
            ));

        } catch (\Exception $e) {
            \Log::error('FootballController index error: ' . $e->getMessage());
            
            // Fallback to simple view with mock data
            return view('football.index', [
                'footballLeagues' => $this->getMockLeagues(),
                'upcomingMatches' => collect(),
                'liveMatches' => collect(),
                'todaysMatches' => collect(),
                'topScorers' => $this->getMockScorers(5),
                'latestNews' => $this->getMockNews(3),
                'featuredCompetitions' => $this->getMockCompetitions(6),
                'error' => 'Error loading football data. Please try again later.'
            ]);
        }
    }

    /**
     * Live football scores
     */
    public function live()
    {
        try {
            // Get live football events
            $liveEvents = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->whereHas('league', function($query) {
                    $query->where('sport_type', 'soccer');
                })
                ->where('status', 'live')
                ->orderBy('event_date')
                ->get()
                ->map(function ($event) {
                    return $this->formatEvent($event);
                });

            // Get live scores from API for more accuracy
            $apiLiveScores = Cache::remember('api_live_scores', 30, function () {
                try {
                    return $this->footballData->getMatches(['status' => 'LIVE']);
                } catch (\Exception $e) {
                    \Log::error('Error fetching API live scores: ' . $e->getMessage());
                    return [];
                }
            });

            $timestamp = now()->format('H:i:s');

            return view('football.live', compact('liveEvents', 'apiLiveScores', 'timestamp'));

        } catch (\Exception $e) {
            \Log::error('FootballController live error: ' . $e->getMessage());
            
            return view('football.live', [
                'liveEvents' => [],
                'apiLiveScores' => [],
                'timestamp' => now()->format('H:i:s'),
                'error' => 'Error loading live scores. Please try again later.'
            ]);
        }
    }
    
    /**
     * Get live scores with auto-refresh
     */
    public function liveScores(Request $request)
    {
        try {
            // Get live matches from database
            $liveEvents = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->whereHas('league', function($query) {
                    $query->where('sport_type', 'soccer');
                })
                ->where('status', 'live')
                ->orderBy('event_date')
                ->get()
                ->map(function ($event) {
                    $eventArray = $this->formatEvent($event);
                    
                    // Add match minute from statistics if available
                    $statistics = json_decode($event->statistics ?? '{}', true);
                    if (isset($statistics['match_status']) && in_array($statistics['match_status'], ['LIVE', 'IN_PLAY'])) {
                        $eventArray['match_minute'] = $event->match_minute ?? 'LIVE';
                        $eventArray['is_live'] = true;
                    }
                    
                    return $eventArray;
                });

            // Get live matches from API for comparison
            $apiLiveScores = Cache::remember('api_live_scores', 30, function () {
                try {
                    return $this->footballData->getMatches(['status' => 'LIVE']);
                } catch (\Exception $e) {
                    return [];
                }
            });

            $timestamp = now()->format('H:i:s');
            $refreshIn = 30; // seconds

            return response()->json([
                'success' => true,
                'liveEvents' => $liveEvents,
                'apiLiveCount' => count($apiLiveScores),
                'timestamp' => $timestamp,
                'refreshIn' => $refreshIn,
                'totalLive' => $liveEvents->count(),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'liveEvents' => [],
                'timestamp' => now()->format('H:i:s'),
            ], 500);
        }
    }

    /**
     * Football matches listing
     */
    public function matches(Request $request)
    {
        try {
            $query = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->whereHas('league', function($q) {
                    $q->where('sport_type', 'soccer');
                });

            // Apply filters
            if ($request->has('league')) {
                $query->where('league_id', $request->league);
            }

            if ($request->has('date')) {
                $query->whereDate('event_date', $request->date);
            } else {
                $query->whereDate('event_date', '>=', today()->subDays(1));
            }

            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            $matches = $query->orderBy('event_date')
                ->paginate(20)
                ->through(function ($event) {
                    return $this->formatEvent($event);
                });

            $leagues = League::where('sport_type', 'soccer')
                ->where('is_active', true)
                ->get();

            $dates = [
                'today' => today()->format('Y-m-d'),
                'tomorrow' => today()->addDay()->format('Y-m-d'),
                'yesterday' => today()->subDay()->format('Y-m-d'),
            ];

            return view('football.matches', compact('matches', 'leagues', 'dates'));

        } catch (\Exception $e) {
            \Log::error('FootballController matches error: ' . $e->getMessage());
            
            return view('football.matches', [
                'matches' => collect(),
                'leagues' => collect(),
                'dates' => [],
                'error' => 'Error loading matches. Please try again later.'
            ]);
        }
    }

    /**
     * Competition details - FIXED VERSION
     */
    public function competition($code)
    {
        try {
            // Try to get from API first
            $competition = Cache::remember("competition_{$code}", 3600, function () use ($code) {
                try {
                    return $this->footballData->getCompetition($code);
                } catch (\Exception $e) {
                    \Log::error("Error fetching competition {$code}: " . $e->getMessage());
                    return null;
                }
            });

            // Initialize variables
            $league = null;
            $matches = [];
            $standings = [];
            $scorers = [];
            $isFromApi = false;

            if (!$competition) {
                // Fallback to database
                $league = League::where('slug', $code)
                    ->orWhere('api_code', $code)
                    ->firstOrFail();

                // Get matches for this league
                $matches = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                    ->where('league_id', $league->id)
                    ->where('event_date', '>=', now()->subDays(7))
                    ->orderBy('event_date', 'desc')
                    ->take(10)
                    ->get()
                    ->map(function ($event) {
                        return $this->formatEvent($event);
                    });

                $isFromApi = false;
            } else {
                // Get data from API
                $isFromApi = true;
                
                // Get standings from API
                $standings = Cache::remember("standings_{$code}", 3600, function () use ($code) {
                    try {
                        return $this->footballData->getStandings($code);
                    } catch (\Exception $e) {
                        \Log::error("Error fetching standings for {$code}: " . $e->getMessage());
                        return [];
                    }
                });

                // Get matches from API
                $matches = Cache::remember("matches_{$code}", 1800, function () use ($code) {
                    try {
                        return $this->footballData->getMatches(['competitions' => $code], 10);
                    } catch (\Exception $e) {
                        \Log::error("Error fetching matches for {$code}: " . $e->getMessage());
                        return [];
                    }
                });

                // Get top scorers from API - ADDED THIS
                $scorers = Cache::remember("scorers_{$code}", 3600, function () use ($code) {
                    try {
                        return $this->footballData->getScorers($code, 10);
                    } catch (\Exception $e) {
                        \Log::error("Error fetching scorers for {$code}: " . $e->getMessage());
                        return $this->getMockScorers(10);
                    }
                });

                // Try to find league in database
                $league = League::where('external_id', $competition['id'] ?? '')
                    ->orWhere('api_code', $code)
                    ->orWhere('slug', $code)
                    ->first();
            }

            // Ensure scorers is always an array
            if (!is_array($scorers)) {
                $scorers = [];
            }

            return view('football.competition', [
                'competition' => $competition,
                'league' => $league,
                'standings' => $standings,
                'matches' => $matches,
                'scorers' => $scorers, // ADDED THIS LINE - was missing
                'isFromApi' => $isFromApi
            ]);

        } catch (\Exception $e) {
            \Log::error('FootballController competition error: ' . $e->getMessage());
            abort(404, 'Competition not found');
        }
    }

    /**
     * League standings
     */
    public function standings($code)
    {
        try {
            $standings = Cache::remember("standings_full_{$code}", 3600, function () use ($code) {
                try {
                    return $this->footballData->getStandings($code);
                } catch (\Exception $e) {
                    \Log::error('Error fetching standings: ' . $e->getMessage());
                    return $this->getMockStandings();
                }
            });

            $competition = Cache::remember("competition_info_{$code}", 3600, function () use ($code) {
                try {
                    return $this->footballData->getCompetition($code);
                } catch (\Exception $e) {
                    return null;
                }
            });

            return view('football.standings', compact('standings', 'competition'));

        } catch (\Exception $e) {
            \Log::error('FootballController standings error: ' . $e->getMessage());
            
            return view('football.standings', [
                'standings' => $this->getMockStandings(),
                'competition' => null,
                'error' => 'Error loading standings. Please try again later.'
            ]);
        }
    }

    /**
     * Top scorers
     */
    public function scorers($code)
    {
        try {
            $scorers = Cache::remember("scorers_{$code}", 3600, function () use ($code) {
                try {
                    return $this->footballData->getScorers($code, 20);
                } catch (\Exception $e) {
                    \Log::error('Error fetching scorers: ' . $e->getMessage());
                    return $this->getMockScorers(20);
                }
            });

            $competition = Cache::remember("competition_for_scorers_{$code}", 3600, function () use ($code) {
                try {
                    return $this->footballData->getCompetition($code);
                } catch (\Exception $e) {
                    return null;
                }
            });

            return view('football.scorers', compact('scorers', 'competition'));

        } catch (\Exception $e) {
            \Log::error('FootballController scorers error: ' . $e->getMessage());
            
            return view('football.scorers', [
                'scorers' => $this->getMockScorers(20),
                'competition' => null,
                'error' => 'Error loading scorers. Please try again later.'
            ]);
        }
    }

    /**
     * Team details
     */
    public function team($id)
    {
        try {
            $team = Team::with(['league', 'homeEvents', 'awayEvents'])
                ->findOrFail($id);

            // Get team matches
            $matches = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->where(function($query) use ($id) {
                    $query->where('home_team_id', $id)
                          ->orWhere('away_team_id', $id);
                })
                ->orderBy('event_date', 'desc')
                ->take(10)
                ->get()
                ->map(function ($event) {
                    return $this->formatEvent($event);
                });

            // Get team stats
            $stats = [
                'played' => $team->homeEvents()->where('status', 'finished')->count() + 
                           $team->awayEvents()->where('status', 'finished')->count(),
                'wins' => $team->homeEvents()->where('status', 'finished')
                    ->whereColumn('home_team_score', '>', 'away_team_score')->count() +
                    $team->awayEvents()->where('status', 'finished')
                    ->whereColumn('away_team_score', '>', 'home_team_score')->count(),
                'draws' => $team->homeEvents()->where('status', 'finished')
                    ->whereColumn('home_team_score', '=', 'away_team_score')->count() +
                    $team->awayEvents()->where('status', 'finished')
                    ->whereColumn('home_team_score', '=', 'away_team_score')->count(),
                'losses' => $team->homeEvents()->where('status', 'finished')
                    ->whereColumn('home_team_score', '<', 'away_team_score')->count() +
                    $team->awayEvents()->where('status', 'finished')
                    ->whereColumn('away_team_score', '<', 'home_team_score')->count(),
            ];

            return view('football.team', compact('team', 'matches', 'stats'));

        } catch (\Exception $e) {
            \Log::error('FootballController team error: ' . $e->getMessage());
            abort(404, 'Team not found');
        }
    }

    /**
     * Match details
     */
    public function match($id)
    {
        try {
            $event = SportsEvent::with(['homeTeam', 'awayTeam', 'league', 'comments.user'])
                ->findOrFail($id);

            $formattedEvent = $this->formatEvent($event);

            // Get head to head matches
            $headToHead = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->where('home_team_id', $event->home_team_id)
                ->where('away_team_id', $event->away_team_id)
                ->where('id', '!=', $event->id)
                ->where('status', 'finished')
                ->orderBy('event_date', 'desc')
                ->take(5)
                ->get()
                ->map(function ($hthEvent) {
                    return $this->formatEvent($hthEvent);
                });

            return view('football.match', compact('formattedEvent', 'headToHead'));

        } catch (\Exception $e) {
            \Log::error('FootballController match error: ' . $e->getMessage());
            abort(404, 'Match not found');
        }
    }

    /**
     * API status
     */
    public function status()
    {
        try {
            $status = Cache::remember('api_status_full', 600, function () {
                try {
                    return $this->footballData->getApiStatus();
                } catch (\Exception $e) {
                    return [
                        'status' => 'error',
                        'message' => $e->getMessage(),
                        'last_checked' => now()->toDateTimeString()
                    ];
                }
            });

            // Get API usage stats
            $usage = [
                'requests_today' => Cache::get('api_requests_today', 0),
                'requests_total' => Cache::get('api_requests_total', 0),
                'last_sync' => Cache::get('last_api_sync', 'Never'),
            ];

            return view('football.status', compact('status', 'usage'));

        } catch (\Exception $e) {
            \Log::error('FootballController status error: ' . $e->getMessage());
            
            return view('football.status', [
                'status' => [
                    'status' => 'error',
                    'message' => $e->getMessage(),
                    'last_checked' => now()->toDateTimeString()
                ],
                'usage' => [
                    'requests_today' => 0,
                    'requests_total' => 0,
                    'last_sync' => 'Error'
                ],
                'error' => 'Error checking API status.'
            ]);
        }
    }

    /**
     * Format event for display
     */
    private function formatEvent($event): array
    {
        try {
            $time = Carbon::parse($event->event_date)->format('H:i');
            $status = $event->status;
            $isLive = $status === 'live';
            
            $timeElapsed = '';
            if ($isLive) {
                $start = Carbon::parse($event->event_date);
                $now = Carbon::now();
                if ($start->lt($now)) {
                    $diff = $start->diff($now);
                    $timeElapsed = $diff->h > 0 ? $diff->h . "'" : $diff->i . "'";
                }
            }

            return [
                'id' => $event->id,
                'home_team' => [
                    'id' => $event->homeTeam->id ?? 0,
                    'name' => $event->homeTeam->name ?? 'Unknown',
                    'short_name' => $event->homeTeam->short_name ?? substr($event->homeTeam->name ?? 'UNK', 0, 3),
                    'logo' => $event->homeTeam->logo ?? null,
                    'score' => $event->home_team_score ?? 0,
                ],
                'away_team' => [
                    'id' => $event->awayTeam->id ?? 0,
                    'name' => $event->awayTeam->name ?? 'Unknown',
                    'short_name' => $event->awayTeam->short_name ?? substr($event->awayTeam->name ?? 'UNK', 0, 3),
                    'logo' => $event->awayTeam->logo ?? null,
                    'score' => $event->away_team_score ?? 0,
                ],
                'league' => [
                    'id' => $event->league->id ?? 0,
                    'name' => $event->league->name ?? 'Unknown League',
                    'short_name' => $event->league->short_name ?? substr($event->league->name ?? 'UNK', 0, 3),
                    'logo' => $event->league->logo ?? null,
                ],
                'time' => $time,
                'date' => Carbon::parse($event->event_date)->format('Y-m-d'),
                'datetime' => $event->event_date,
                'status' => $status,
                'time_elapsed' => $timeElapsed,
                'venue' => $event->venue ?? 'Unknown',
                'is_live' => $isLive,
                'is_finished' => $status === 'finished',
                'is_scheduled' => $status === 'scheduled',
            ];
        } catch (\Exception $e) {
            \Log::error('Error formatting event: ' . $e->getMessage());
            return [
                'id' => $event->id ?? 0,
                'home_team' => ['name' => 'Error', 'score' => 0],
                'away_team' => ['name' => 'Error', 'score' => 0],
                'league' => ['name' => 'Error'],
                'time' => '00:00',
                'status' => 'error',
                'is_live' => false,
                'is_finished' => false,
                'is_scheduled' => false,
            ];
        }
    }

    /**
     * Get mock leagues
     */
    private function getMockLeagues()
    {
        return collect([
            (object)['id' => 1, 'name' => 'Premier League', 'slug' => 'premier-league', 'sport_type' => 'soccer', 'country' => 'England', 'logo' => null],
            (object)['id' => 2, 'name' => 'La Liga', 'slug' => 'la-liga', 'sport_type' => 'soccer', 'country' => 'Spain', 'logo' => null],
            (object)['id' => 3, 'name' => 'Serie A', 'slug' => 'serie-a', 'sport_type' => 'soccer', 'country' => 'Italy', 'logo' => null],
            (object)['id' => 4, 'name' => 'Bundesliga', 'slug' => 'bundesliga', 'sport_type' => 'soccer', 'country' => 'Germany', 'logo' => null],
            (object)['id' => 5, 'name' => 'Ligue 1', 'slug' => 'ligue-1', 'sport_type' => 'soccer', 'country' => 'France', 'logo' => null],
            (object)['id' => 6, 'name' => 'Champions League', 'slug' => 'champions-league', 'sport_type' => 'soccer', 'country' => 'Europe', 'logo' => null],
        ]);
    }

    /**
     * Get mock competitions
     */
    private function getMockCompetitions($limit = 6)
    {
        return [
            [
                'id' => 2021,
                'name' => 'Premier League',
                'code' => 'PL',
                'type' => 'LEAGUE',
                'emblem' => 'https://crests.football-data.org/PL.png',
                'plan' => 'TIER_ONE',
                'currentSeason' => ['currentMatchday' => 24, 'endDate' => '2024-05-19']
            ],
            [
                'id' => 2014,
                'name' => 'La Liga',
                'code' => 'PD',
                'type' => 'LEAGUE',
                'emblem' => 'https://crests.football-data.org/PD.png',
                'plan' => 'TIER_ONE',
                'currentSeason' => ['currentMatchday' => 26, 'endDate' => '2024-05-26']
            ],
            [
                'id' => 2019,
                'name' => 'Serie A',
                'code' => 'SA',
                'type' => 'LEAGUE',
                'emblem' => 'https://crests.football-data.org/SA.png',
                'plan' => 'TIER_ONE',
                'currentSeason' => ['currentMatchday' => 25, 'endDate' => '2024-05-26']
            ],
            [
                'id' => 2002,
                'name' => 'Bundesliga',
                'code' => 'BL1',
                'type' => 'LEAGUE',
                'emblem' => 'https://crests.football-data.org/BL1.png',
                'plan' => 'TIER_ONE',
                'currentSeason' => ['currentMatchday' => 23, 'endDate' => '2024-05-18']
            ],
            [
                'id' => 2015,
                'name' => 'Ligue 1',
                'code' => 'FL1',
                'type' => 'LEAGUE',
                'emblem' => 'https://crests.football-data.org/FL1.png',
                'plan' => 'TIER_ONE',
                'currentSeason' => ['currentMatchday' => 24, 'endDate' => '2024-05-18']
            ],
            [
                'id' => 2001,
                'name' => 'Champions League',
                'code' => 'CL',
                'type' => 'CUP',
                'emblem' => 'https://crests.football-data.org/CL.png',
                'plan' => 'TIER_ONE',
                'currentSeason' => ['currentMatchday' => 8, 'endDate' => '2024-06-01']
            ]
        ];
    }

    /**
     * Get mock scorers
     */
    private function getMockScorers(int $limit = 5): array
    {
        $allScorers = [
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
                    'name' => 'Jude Bellingham',
                    'nationality' => 'England',
                    'position' => 'Midfielder',
                    'dateOfBirth' => '2003-06-29',
                ],
                'team' => [
                    'id' => 86,
                    'name' => 'Real Madrid',
                    'logo' => 'https://crests.football-data.org/86.png',
                ],
                'goals' => 16,
                'assists' => 4,
                'penalties' => 2,
                'playedMatches' => 24,
            ],
            [
                'player' => [
                    'id' => 7,
                    'name' => 'Robert Lewandowski',
                    'nationality' => 'Poland',
                    'position' => 'Forward',
                    'dateOfBirth' => '1988-08-21',
                ],
                'team' => [
                    'id' => 81,
                    'name' => 'Barcelona',
                    'logo' => 'https://crests.football-data.org/81.png',
                ],
                'goals' => 12,
                'assists' => 5,
                'penalties' => 3,
                'playedMatches' => 22,
            ],
            [
                'player' => [
                    'id' => 8,
                    'name' => 'Lautaro Martínez',
                    'nationality' => 'Argentina',
                    'position' => 'Forward',
                    'dateOfBirth' => '1997-08-22',
                ],
                'team' => [
                    'id' => 108,
                    'name' => 'Inter Milan',
                    'logo' => 'https://crests.football-data.org/108.png',
                ],
                'goals' => 19,
                'assists' => 2,
                'penalties' => 4,
                'playedMatches' => 23,
            ],
            [
                'player' => [
                    'id' => 9,
                    'name' => 'Serhou Guirassy',
                    'nationality' => 'Guinea',
                    'position' => 'Forward',
                    'dateOfBirth' => '1996-03-12',
                ],
                'team' => [
                    'id' => 4,
                    'name' => 'VfB Stuttgart',
                    'logo' => 'https://crests.football-data.org/4.png',
                ],
                'goals' => 17,
                'assists' => 1,
                'penalties' => 2,
                'playedMatches' => 20,
            ],
            [
                'player' => [
                    'id' => 10,
                    'name' => 'Alexandre Lacazette',
                    'nationality' => 'France',
                    'position' => 'Forward',
                    'dateOfBirth' => '1991-05-28',
                ],
                'team' => [
                    'id' => 116,
                    'name' => 'Lyon',
                    'logo' => 'https://crests.football-data.org/116.png',
                ],
                'goals' => 11,
                'assists' => 3,
                'penalties' => 3,
                'playedMatches' => 22,
            ],
        ];

        return array_slice($allScorers, 0, $limit);
    }

    /**
     * Get mock standings
     */
    private function getMockStandings()
    {
        return [
            'competition' => [
                'id' => 2021,
                'name' => 'Premier League',
                'code' => 'PL',
                'type' => 'LEAGUE',
                'emblem' => 'https://crests.football-data.org/PL.png'
            ],
            'standings' => [
                [
                    'type' => 'TOTAL',
                    'table' => [
                        [
                            'position' => 1,
                            'team' => [
                                'id' => 65,
                                'name' => 'Manchester City',
                                'logo' => 'https://crests.football-data.org/65.png'
                            ],
                            'playedGames' => 24,
                            'won' => 17,
                            'draw' => 4,
                            'lost' => 3,
                            'points' => 55,
                            'goalsFor' => 58,
                            'goalsAgainst' => 26,
                            'goalDifference' => 32
                        ],
                        [
                            'position' => 2,
                            'team' => [
                                'id' => 64,
                                'name' => 'Liverpool',
                                'logo' => 'https://crests.football-data.org/64.png'
                            ],
                            'playedGames' => 24,
                            'won' => 16,
                            'draw' => 6,
                            'lost' => 2,
                            'points' => 54,
                            'goalsFor' => 55,
                            'goalsAgainst' => 23,
                            'goalDifference' => 32
                        ],
                        [
                            'position' => 3,
                            'team' => [
                                'id' => 57,
                                'name' => 'Arsenal',
                                'logo' => 'https://crests.football-data.org/57.png'
                            ],
                            'playedGames' => 24,
                            'won' => 16,
                            'draw' => 4,
                            'lost' => 4,
                            'points' => 52,
                            'goalsFor' => 53,
                            'goalsAgainst' => 22,
                            'goalDifference' => 31
                        ],
                        [
                            'position' => 4,
                            'team' => [
                                'id' => 66,
                                'name' => 'Aston Villa',
                                'logo' => 'https://crests.football-data.org/66.png'
                            ],
                            'playedGames' => 24,
                            'won' => 15,
                            'draw' => 4,
                            'lost' => 5,
                            'points' => 49,
                            'goalsFor' => 50,
                            'goalsAgainst' => 34,
                            'goalDifference' => 16
                        ],
                        [
                            'position' => 5,
                            'team' => [
                                'id' => 73,
                                'name' => 'Tottenham Hotspur',
                                'logo' => 'https://crests.football-data.org/73.png'
                            ],
                            'playedGames' => 24,
                            'won' => 14,
                            'draw' => 5,
                            'lost' => 5,
                            'points' => 47,
                            'goalsFor' => 51,
                            'goalsAgainst' => 36,
                            'goalDifference' => 15
                        ]
                    ]
                ]
            ]
        ];
    }

    /**
     * Get mock news
     */
    private function getMockNews(int $limit = 3): array
    {
        $allNews = [
            [
                'title' => 'Football Transfer News',
                'excerpt' => 'Latest updates from the transfer market as clubs prepare for the window',
                'source' => 'Sky Sports',
                'published_at' => now()->subHours(2)->format('Y-m-d H:i:s'),
                'image' => 'https://images.unsplash.com/photo-1575361204480-aadea25e6e68?w=800',
                'url' => '#',
                'category' => 'Transfers',
            ],
            [
                'title' => 'Match Preview: Big Clash This Weekend',
                'excerpt' => 'What to expect from this weekends big derby match between rivals',
                'source' => 'BBC Sport',
                'published_at' => now()->subHours(5)->format('Y-m-d H:i:s'),
                'image' => 'https://images.unsplash.com/photo-1574623452334-1e0ac2b3ccb4?w=800',
                'url' => '#',
                'category' => 'Preview',
            ],
            [
                'title' => 'Injury Updates Ahead of Crucial Fixtures',
                'excerpt' => 'Several key players return from injury ahead of important matches',
                'source' => 'ESPN',
                'published_at' => now()->subHours(8)->format('Y-m-d H:i:s'),
                'image' => 'https://images.unsplash.com/photo-1529900748604-07564a03e7a6?w=800',
                'url' => '#',
                'category' => 'Injuries',
            ],
            [
                'title' => 'Champions League Quarterfinals Draw',
                'excerpt' => 'Exciting matchups revealed for the next round of Champions League',
                'source' => 'UEFA',
                'published_at' => now()->subHours(12)->format('Y-m-d H:i:s'),
                'image' => 'https://images.unsplash.com/photo-1598880940080-ff9a29891b85?w=800',
                'url' => '#',
                'category' => 'Champions League',
            ],
            [
                'title' => 'Manager Press Conference Highlights',
                'excerpt' => 'Top managers discuss upcoming fixtures and team strategies',
                'source' => 'ESPN',
                'published_at' => now()->subHours(15)->format('Y-m-d H:i:s'),
                'image' => 'https://images.unsplash.com/photo-1543321269-9d86d3680e1c?w=800',
                'url' => '#',
                'category' => 'Press Conference',
            ],
        ];

        return array_slice($allNews, 0, $limit);
    }
}
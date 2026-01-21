<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SportsEvent;
use App\Models\League;
use App\Models\Team;
use App\Services\Api\FootballDataService;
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
        try {
            // Get live events from database
            $liveEvents = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->where('status', 'live')
                ->orderBy('event_date')
                ->get()
                ->map(function ($event) {
                    return $this->formatEvent($event);
                });

            // If no live events, show today's upcoming events
            if ($liveEvents->isEmpty()) {
                $liveEvents = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                    ->whereDate('event_date', Carbon::today())
                    ->where('status', 'scheduled')
                    ->orderBy('event_date')
                    ->take(6)
                    ->get()
                    ->map(function ($event) {
                        return $this->formatEvent($event);
                    });
            }

            // Get featured leagues
            $featuredLeagues = League::whereIn('slug', ['premier-league', 'champions-league', 'la-liga'])
                ->with(['sportsEvents' => function($query) {
                    $query->whereDate('event_date', Carbon::today())
                          ->orderBy('event_date')
                          ->take(2);
                }, 'sportsEvents.homeTeam', 'sportsEvents.awayTeam'])
                ->get()
                ->map(function ($league) {
                    return [
                        'id' => $league->id,
                        'name' => $league->name,
                        'slug' => $league->slug,
                        'logo' => $league->logo,
                        'events' => $league->sportsEvents->map(function ($event) {
                            return $this->formatEvent($event);
                        }),
                    ];
                });

            // Get football top scorers
            $footballTopScorers = Cache::remember('football_top_scorers', 3600, function () {
                try {
                    return $this->footballData->getScorers('PL', 5);
                } catch (\Exception $e) {
                    \Log::error('Error fetching top scorers: ' . $e->getMessage());
                    return $this->getMockScorers(5);
                }
            });

            // Get latest news
            $latestNews = Cache::remember('football_latest_news', 1800, function () {
                try {
                    return $this->footballData->getLatestNews(4);
                } catch (\Exception $e) {
                    \Log::error('Error fetching news: ' . $e->getMessage());
                    return $this->getMockNews(4);
                }
            });

            // Get API status
            $apiStatus = Cache::remember('football_api_status', 600, function () {
                try {
                    return $this->footballData->getApiStatus();
                } catch (\Exception $e) {
                    \Log::error('Error checking API status: ' . $e->getMessage());
                    return ['status' => 'offline', 'last_checked' => now()];
                }
            });

            // Get top teams
            $topTeams = Team::with('league')
                ->withCount(['homeEvents as wins' => function($query) {
                    $query->where('status', 'finished')
                        ->whereColumn('home_team_score', '>', 'away_team_score');
                }])
                ->orderBy('wins', 'desc')
                ->take(6)
                ->get();

            // Today's date
            $today = Carbon::today()->format('l, F j, Y');

            return view('home', compact(
                'liveEvents',
                'featuredLeagues',
                'footballTopScorers',
                'latestNews',
                'apiStatus',
                'topTeams',
                'today'
            ));

        } catch (\Exception $e) {
            \Log::error('HomeController error: ' . $e->getMessage());
            
            // Return a simple view with error message for debugging
            return view('home', [
                'liveEvents' => [],
                'featuredLeagues' => [],
                'footballTopScorers' => $this->getMockScorers(5),
                'latestNews' => $this->getMockNews(4),
                'apiStatus' => ['status' => 'error', 'message' => $e->getMessage()],
                'topTeams' => [],
                'today' => Carbon::today()->format('l, F j, Y'),
                'error' => $e->getMessage()
            ]);
        }
    }



    public function footballLive()
    {
        try {
            // Get live football events
            $liveEvents = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->where('sport_type', 'soccer')
                ->where('status', 'live')
                ->orderBy('event_date')
                ->get()
                ->map(function ($event) {
                    return $this->formatEvent($event);
                });

            // Get football leagues
            $footballLeagues = League::where('sport_type', 'soccer')
                ->where('is_active', true)
                ->get();

            // Get standings for top leagues
            $standings = [];
            $topLeagues = ['premier-league', 'la-liga', 'bundesliga', 'serie-a', 'ligue-1'];
            
            foreach ($topLeagues as $slug) {
                $league = League::where('slug', $slug)->first();
                if ($league) {
                    $standings[$slug] = [
                        'league' => $league,
                        'teams' => Team::where('league_id', $league->id)
                            ->orderByRaw('(wins * 3) + draws DESC')
                            ->take(5)
                            ->get()
                    ];
                }
            }

            return view('football.live', compact('liveEvents', 'footballLeagues', 'standings'));

        } catch (\Exception $e) {
            \Log::error('Football live page error: ' . $e->getMessage());
            
            return view('football.live', [
                'liveEvents' => [],
                'footballLeagues' => [],
                'standings' => [],
                'error' => $e->getMessage()
            ]);
        }
    }
    public function calculateTeamWins()
{
    $teams = \App\Models\Team::with('league')
        ->whereHas('league', function($query) {
            $query->where('sport_type', 'soccer');
        })
        ->get()
        ->map(function ($team) {
            // Calculate wins from home events
            $homeWins = \App\Models\SportsEvent::where('home_team_id', $team->id)
                ->where('status', 'finished')
                ->whereColumn('home_team_score', '>', 'away_team_score')
                ->count();
            
            // Calculate wins from away events
            $awayWins = \App\Models\SportsEvent::where('away_team_id', $team->id)
                ->where('status', 'finished')
                ->whereColumn('away_team_score', '>', 'home_team_score')
                ->count();
            
            $team->total_wins = $homeWins + $awayWins;
            return $team;
        })
        ->sortByDesc('total_wins')
        ->take(5)
        ->values();

    return $teams;
}
public function getLiveScores()
{
    $liveEvents = \App\Models\SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
        ->whereIn('status', ['live', 'finished', 'scheduled'])
        ->where('event_date', '>=', now()->subHours(6))
        ->orderByRaw("CASE 
            WHEN status = 'live' THEN 1
            WHEN status = 'scheduled' THEN 2
            WHEN status = 'finished' THEN 3
            ELSE 4 END")
        ->orderBy('event_date')
        ->take(8)
        ->get();

    $html = view('partials.live-scores', compact('liveEvents'))->render();
    
    return response()->json([
        'success' => true,
        'html' => $html
    ]);
}

public function getUpcomingEvents()
{
    $upcomingEvents = \App\Models\SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
        ->where('status', 'scheduled')
        ->where('event_date', '>=', now())
        ->orderBy('event_date')
        ->take(3)
        ->get();

    $html = view('partials.upcoming-events', compact('upcomingEvents'))->render();
    
    return response()->json([
        'success' => true,
        'html' => $html
    ]);
}

public function getStats()
{
    return response()->json([
        'success' => true,
        'events_count' => \App\Models\SportsEvent::count(),
        'live_count' => \App\Models\SportsEvent::where('status', 'live')->count(),
        'teams_count' => \App\Models\Team::count(),
        'leagues_count' => \App\Models\League::count()
    ]);
}

public function getTopTeams()
{
    $footballTeams = \App\Models\Team::with('league')
        ->whereHas('league', function($query) {
            $query->where('sport_type', 'soccer');
        })
        ->take(8)
        ->get();
    
    $topTeams = collect();
    foreach ($footballTeams as $team) {
        $homeWins = \App\Models\SportsEvent::where('home_team_id', $team->id)
            ->where('status', 'finished')
            ->whereColumn('home_team_score', '>', 'away_team_score')
            ->count();
        
        $awayWins = \App\Models\SportsEvent::where('away_team_id', $team->id)
            ->where('status', 'finished')
            ->whereColumn('away_team_score', '>', 'home_team_score')
            ->count();
        
        $totalWins = $homeWins + $awayWins;
        
        $team->total_wins = $totalWins;
        $topTeams->push($team);
    }
    
    $topTeams = $topTeams->sortByDesc('total_wins')->take(5);
    
    $html = view('partials.top-teams', compact('topTeams'))->render();
    
    return response()->json([
        'success' => true,
        'html' => $html
    ]);
}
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
                    'short_name' => $event->homeTeam->short_name ?? 'UNK',
                    'logo' => $event->homeTeam->logo ?? null,
                    'score' => $event->home_team_score,
                ],
                'away_team' => [
                    'id' => $event->awayTeam->id ?? 0,
                    'name' => $event->awayTeam->name ?? 'Unknown',
                    'short_name' => $event->awayTeam->short_name ?? 'UNK',
                    'logo' => $event->awayTeam->logo ?? null,
                    'score' => $event->away_team_score,
                ],
                'league' => [
                    'id' => $event->league->id ?? 0,
                    'name' => $event->league->name ?? 'Unknown League',
                    'logo' => $event->league->logo ?? null,
                ],
                'time' => $time,
                'status' => $status,
                'time_elapsed' => $timeElapsed,
                'venue' => $event->venue,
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

    private function getMockScorers(int $limit = 5): array
    {
        return [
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
        ];
    }

    private function getMockNews(int $limit = 4): array
    {
        return [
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
                'excerpt' => 'Exciting matchups revealed for the next round of Champions League.',
                'source' => 'UEFA',
                'published_at' => now()->subHours(5)->format('Y-m-d H:i:s'),
                'image' => 'https://images.unsplash.com/photo-1598880940080-ff9a29891b85?w=800',
                'url' => '#',
                'category' => 'Champions League',
            ],
            [
                'title' => 'Injury Update: Star Player Returns',
                'excerpt' => 'Key midfielder returns to training after month-long absence.',
                'source' => 'BBC Sport',
                'published_at' => now()->subHours(8)->format('Y-m-d H:i:s'),
                'image' => 'https://images.unsplash.com/photo-1574623452334-1e0ac2b3ccb4?w=800',
                'url' => '#',
                'category' => 'Injuries',
            ],
            [
                'title' => 'Manager Press Conference Highlights',
                'excerpt' => 'Top managers discuss upcoming fixtures and team strategies.',
                'source' => 'ESPN',
                'published_at' => now()->subHours(12)->format('Y-m-d H:i:s'),
                'image' => 'https://images.unsplash.com/photo-1529900748604-07564a03e7a6?w=800',
                'url' => '#',
                'category' => 'Press Conference',
            ],
        ];
    }
}
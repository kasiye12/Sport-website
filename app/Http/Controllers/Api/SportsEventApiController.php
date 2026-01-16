<?php

namespace App\Http\Controllers;

use App\Models\SportsEvent;
use App\Models\Team;
use App\Models\League;
use App\Models\Player;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class SportsEventApiController extends Controller
{
    // Number of items per page for pagination
    protected $perPage = 20;
    
    // Cache durations in seconds
    protected $cacheDurations = [
        'events_index' => 60,      // 1 minute
        'live_events' => 10,       // 10 seconds for live events
        'all_leagues' => 3600,     // 1 hour
        'head_to_head' => 7200,    // 2 hours
        'event_stats' => 300,      // 5 minutes
    ];

    /**
     * Display paginated list of sports events with filtering
     */
    public function index(Request $request)
    {
        $cacheKey = 'events_index_' . md5(serialize($request->all()) . '_page_' . ($request->page ?? 1));
        
        $events = Cache::remember($cacheKey, $this->cacheDurations['events_index'], function() use ($request) {
            try {
                $query = SportsEvent::with([
                    'homeTeam:id,name,short_name,logo,city',
                    'awayTeam:id,name,short_name,logo,city', 
                    'league:id,name,logo,country'
                ]);

                // Apply filters
                $this->applyFilters($query, $request);

                // Apply sorting
                $this->applySorting($query, $request);

                // Return paginated results
                return $query->paginate($this->perPage);
            } catch (\Exception $e) {
                Log::error('Error fetching events index: ' . $e->getMessage());
                return collect();
            }
        });

        $leagues = Cache::remember('all_leagues', $this->cacheDurations['all_leagues'], function() {
            return League::select('id', 'name', 'logo', 'country', 'slug')
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
        });

        // If AJAX request, return JSON
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'events' => $events->items(),
                    'pagination' => [
                        'current_page' => $events->currentPage(),
                        'last_page' => $events->lastPage(),
                        'per_page' => $events->perPage(),
                        'total' => $events->total(),
                    ],
                    'leagues' => $leagues
                ]
            ]);
        }

        return view('events.index', compact('events', 'leagues'));
    }

    /**
     * Display live events with simulated data
     */
    public function live(Request $request)
    {
        $cacheKey = 'live_events_' . now()->format('Y-m-d_H:i');
        
        $events = Cache::remember($cacheKey, $this->cacheDurations['live_events'], function() {
            try {
                $liveEvents = SportsEvent::with([
                    'homeTeam:id,name,short_name,logo',
                    'awayTeam:id,name,short_name,logo', 
                    'league:id,name,logo'
                ])
                ->where('status', 'live')
                ->orderBy('event_date')
                ->get();

                // Add simulated live data for each event
                return $liveEvents->map(function($event) {
                    $simulatedData = $this->getSimulatedMatchData($event);
                    
                    return (object) array_merge($event->toArray(), $simulatedData);
                });
            } catch (\Exception $e) {
                Log::error('Error fetching live events: ' . $e->getMessage());
                return collect();
            }
        });

        // If AJAX request, return JSON
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'events' => $events,
                    'count' => $events->count(),
                    'last_updated' => now()->toISOString()
                ]
            ]);
        }

        return view('events.live', compact('events'));
    }

    /**
     * Display today's events grouped by league
     */
    public function today(Request $request)
    {
        $today = now()->format('Y-m-d');
        $cacheKey = "today_events_{$today}";
        
        $data = Cache::remember($cacheKey, 300, function() { // 5 minutes cache
            try {
                $events = SportsEvent::with([
                    'homeTeam:id,name,short_name,logo',
                    'awayTeam:id,name,short_name,logo', 
                    'league:id,name,logo'
                ])
                ->whereDate('event_date', today())
                ->orderBy('event_date')
                ->get()
                ->groupBy('league.name');

                $featuredEvent = SportsEvent::with([
                    'homeTeam:id,name,short_name,logo,stadium',
                    'awayTeam:id,name,short_name,logo,stadium', 
                    'league:id,name,logo,country'
                ])
                ->whereDate('event_date', today())
                ->whereIn('status', ['live', 'scheduled'])
                ->orderByRaw("FIELD(status, 'live', 'scheduled')")
                ->orderBy('event_date')
                ->first();

                return [
                    'events' => $events,
                    'featuredEvent' => $featuredEvent,
                    'eventCount' => $events->sum(function($group) {
                        return $group->count();
                    })
                ];
            } catch (\Exception $e) {
                Log::error('Error fetching today\'s events: ' . $e->getMessage());
                return ['events' => collect(), 'featuredEvent' => null, 'eventCount' => 0];
            }
        });

        // If AJAX request, return JSON
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $data
            ]);
        }

        return view('events.today', $data);
    }

    /**
     * Display a single event with detailed information
     */
    public function show($id, Request $request)
    {
        try {
            $cacheKey = "event_{$id}_detailed";
            
            $data = Cache::remember($cacheKey, 300, function() use ($id) {
                $event = SportsEvent::with([
                    'homeTeam.players' => function($query) {
                        $query->select('id', 'first_name', 'last_name', 'position', 'jersey_number', 'team_id', 'photo')
                              ->orderBy('position')
                              ->orderBy('jersey_number');
                    },
                    'awayTeam.players' => function($query) {
                        $query->select('id', 'first_name', 'last_name', 'position', 'jersey_number', 'team_id', 'photo')
                              ->orderBy('position')
                              ->orderBy('jersey_number');
                    },
                    'league:id,name,logo,country,description',
                    'comments.user:id,name,avatar,is_admin,is_moderator'
                ])->findOrFail($id);

                // Head to head statistics
                $headToHead = $this->getHeadToHeadStats($event->home_team_id, $event->away_team_id);

                // Related events (same league, upcoming)
                $relatedEvents = $this->getRelatedEvents($event);

                // Match statistics (real or simulated)
                $matchStatistics = $this->getMatchStatistics($event);

                // Player statistics
                $playerStats = $this->getPlayerStats($event);

                return [
                    'event' => $event,
                    'headToHead' => $headToHead,
                    'relatedEvents' => $relatedEvents,
                    'matchStatistics' => $matchStatistics,
                    'playerStats' => $playerStats,
                    'commentCount' => $event->comments->count()
                ];
            });

            // If AJAX request, return JSON
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => $data
                ]);
            }

            return view('events.show', $data);
            
        } catch (\Exception $e) {
            Log::error('Error fetching event details: ' . $e->getMessage());
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Event not found',
                    'error' => $e->getMessage()
                ], 404);
            }
            
            abort(404, 'Event not found');
        }
    }

    /**
     * API endpoint for live scores
     */
    public function apiLiveScores()
    {
        try {
            $events = SportsEvent::with([
                'homeTeam:id,name,short_name,logo',
                'awayTeam:id,name,short_name,logo', 
                'league:id,name,logo'
            ])
            ->where('status', 'live')
            ->orWhere(function($query) {
                $query->where('status', 'finished')
                      ->where('updated_at', '>=', now()->subHours(6));
            })
            ->orderByRaw("FIELD(status, 'live', 'finished')")
            ->orderBy('event_date', 'desc')
            ->get()
            ->map(function($event) {
                $data = [
                    'id' => $event->id,
                    'home_team' => $event->homeTeam->name,
                    'home_short' => $event->homeTeam->short_name,
                    'away_team' => $event->awayTeam->name,
                    'away_short' => $event->awayTeam->short_name,
                    'home_score' => $event->home_team_score ?? 0,
                    'away_score' => $event->away_team_score ?? 0,
                    'status' => $event->status,
                    'league' => $event->league->name,
                    'league_logo' => $event->league->logo,
                    'venue' => $event->venue,
                    'updated_at' => $event->updated_at->toISOString()
                ];

                if ($event->status == 'live') {
                    $data['minute'] = $this->getSimulatedMinute($event->event_date);
                    $data['match_time'] = $event->event_date->format('H:i');
                }

                return $data;
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'events' => $events,
                    'live_count' => $events->where('status', 'live')->count(),
                    'timestamp' => now()->toISOString(),
                    'cache_key' => 'live_scores_' . now()->format('Y-m-d_H:i')
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error in apiLiveScores: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error fetching live scores',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Update event score (for admin/moderator use)
     */
    public function updateScore(Request $request, $id)
    {
        try {
            // Validate request
            $validator = Validator::make($request->all(), [
                'home_team_score' => 'required|integer|min:0',
                'away_team_score' => 'required|integer|min:0',
                'status' => 'sometimes|in:scheduled,live,finished,postponed',
                'minute' => 'sometimes|integer|min:0|max:120',
                'notes' => 'sometimes|string|max:500'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }

            // Find event
            $event = SportsEvent::findOrFail($id);

            // Check permissions (add your own permission logic)
            // if (!auth()->user()->can('update-scores')) {
            //     return response()->json([
            //         'success' => false,
            //         'message' => 'Unauthorized'
            //     ], 403);
            // }

            // Update event
            $updateData = [
                'home_team_score' => $request->home_team_score,
                'away_team_score' => $request->away_team_score,
                'status' => $request->status ?? $event->status,
                'updated_at' => now()
            ];

            // Add statistics if provided
            if ($request->has('statistics')) {
                $updateData['statistics'] = array_merge(
                    (array) $event->statistics,
                    $request->statistics
                );
            }

            $event->update($updateData);

            // Clear relevant caches
            Cache::forget("event_{$id}_detailed");
            Cache::forget('live_events_' . now()->format('Y-m-d_H:i'));
            Cache::forget('today_events_' . now()->format('Y-m-d'));

            // Log the update
            Log::info('Score updated', [
                'event_id' => $id,
                'scores' => "{$request->home_team_score}-{$request->away_team_score}",
                'updated_by' => auth()->id() ?? 'system',
                'ip' => $request->ip()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Score updated successfully',
                'data' => $event->load(['homeTeam', 'awayTeam', 'league'])
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error updating score: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error updating score',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Get events by league
     */
    public function byLeague($leagueId, Request $request)
    {
        $cacheKey = "events_league_{$leagueId}_" . md5(serialize($request->all()));
        
        $events = Cache::remember($cacheKey, 300, function() use ($leagueId, $request) {
            $query = SportsEvent::with(['homeTeam', 'awayTeam'])
                ->where('league_id', $leagueId);

            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            if ($request->has('date')) {
                $query->whereDate('event_date', $request->date);
            }

            return $query->orderBy('event_date', 'desc')
                        ->paginate($this->perPage);
        });

        $league = League::findOrFail($leagueId);

        // If AJAX request, return JSON
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'events' => $events,
                    'league' => $league
                ]
            ]);
        }

        return view('events.league', compact('events', 'league'));
    }

    /**
     * Get upcoming events
     */
    public function upcoming(Request $request)
    {
        $cacheKey = 'upcoming_events_' . md5(serialize($request->all()));
        
        $events = Cache::remember($cacheKey, 300, function() use ($request) {
            $query = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->where('status', 'scheduled')
                ->where('event_date', '>=', now());

            if ($request->has('league')) {
                $query->where('league_id', $request->league);
            }

            if ($request->has('team')) {
                $query->where(function($q) use ($request) {
                    $q->where('home_team_id', $request->team)
                      ->orWhere('away_team_id', $request->team);
                });
            }

            return $query->orderBy('event_date')
                        ->paginate($this->perPage);
        });

        // If AJAX request, return JSON
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $events
            ]);
        }

        return view('events.upcoming', compact('events'));
    }

    /**
     * Get finished events
     */
    public function finished(Request $request)
    {
        $cacheKey = 'finished_events_' . md5(serialize($request->all()));
        
        $events = Cache::remember($cacheKey, 600, function() use ($request) {
            $query = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->where('status', 'finished');

            if ($request->has('league')) {
                $query->where('league_id', $request->league);
            }

            if ($request->has('date')) {
                $query->whereDate('event_date', $request->date);
            }

            return $query->orderBy('event_date', 'desc')
                        ->paginate($this->perPage);
        });

        // If AJAX request, return JSON
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $events
            ]);
        }

        return view('events.finished', compact('events'));
    }

    /**
     * Get event calendar (events by date range)
     */
    public function calendar(Request $request)
    {
        $startDate = $request->get('start', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end', now()->endOfMonth()->format('Y-m-d'));
        
        $cacheKey = "calendar_events_{$startDate}_{$endDate}";
        
        $events = Cache::remember($cacheKey, 600, function() use ($startDate, $endDate) {
            return SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->whereBetween('event_date', [$startDate, $endDate])
                ->orderBy('event_date')
                ->get()
                ->groupBy(function($event) {
                    return $event->event_date->format('Y-m-d');
                });
        });

        // If AJAX request, return JSON
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $events
            ]);
        }

        return view('events.calendar', compact('events', 'startDate', 'endDate'));
    }

    /**
     * Search events
     */
    public function search(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'q' => 'required|string|min:2|max:100'
        ]);

        if ($validator->fails()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }
            return back()->withErrors($validator);
        }

        $searchTerm = $request->q;
        $cacheKey = 'search_events_' . md5($searchTerm);
        
        $results = Cache::remember($cacheKey, 300, function() use ($searchTerm) {
            return SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->whereHas('homeTeam', function($query) use ($searchTerm) {
                    $query->where('name', 'LIKE', "%{$searchTerm}%")
                          ->orWhere('short_name', 'LIKE', "%{$searchTerm}%")
                          ->orWhere('city', 'LIKE', "%{$searchTerm}%");
                })
                ->orWhereHas('awayTeam', function($query) use ($searchTerm) {
                    $query->where('name', 'LIKE', "%{$searchTerm}%")
                          ->orWhere('short_name', 'LIKE', "%{$searchTerm}%")
                          ->orWhere('city', 'LIKE', "%{$searchTerm}%");
                })
                ->orWhereHas('league', function($query) use ($searchTerm) {
                    $query->where('name', 'LIKE', "%{$searchTerm}%")
                          ->orWhere('country', 'LIKE', "%{$searchTerm}%");
                })
                ->orderBy('event_date', 'desc')
                ->take(50)
                ->get();
        });

        // If AJAX request, return JSON
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'results' => $results,
                    'count' => $results->count(),
                    'search_term' => $searchTerm
                ]
            ]);
        }

        return view('events.search', compact('results', 'searchTerm'));
    }

    // ==================== HELPER METHODS ====================

    /**
     * Apply filters to query
     */
    private function applyFilters($query, Request $request)
    {
        if ($request->has('league') && $request->league != 'all') {
            $query->where('league_id', $request->league);
        }

        if ($request->has('status') && $request->status != 'all') {
            $query->where('status', $request->status);
        }

        if ($request->has('date')) {
            $query->whereDate('event_date', $request->date);
        }

        if ($request->has('team')) {
            $query->where(function($q) use ($request) {
                $q->where('home_team_id', $request->team)
                  ->orWhere('away_team_id', $request->team);
            });
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->whereHas('homeTeam', function($q2) use ($search) {
                    $q2->where('name', 'LIKE', "%{$search}%")
                       ->orWhere('short_name', 'LIKE', "%{$search}%");
                })
                ->orWhereHas('awayTeam', function($q2) use ($search) {
                    $q2->where('name', 'LIKE', "%{$search}%")
                       ->orWhere('short_name', 'LIKE', "%{$search}%");
                })
                ->orWhereHas('league', function($q2) use ($search) {
                    $q2->where('name', 'LIKE', "%{$search}%");
                });
            });
        }

        return $query;
    }

    /**
     * Apply sorting to query
     */
    private function applySorting($query, Request $request)
    {
        $sortBy = $request->get('sort', 'event_date');
        $sortOrder = $request->get('order', 'asc');

        // Custom sorting for status
        if ($sortBy == 'status') {
            $query->orderByRaw("FIELD(status, 'live', 'scheduled', 'finished', 'postponed') {$sortOrder}");
        } else {
            $query->orderBy($sortBy, $sortOrder);
        }

        // Always sort by event_date as secondary
        if ($sortBy != 'event_date') {
            $query->orderBy('event_date', 'asc');
        }

        return $query;
    }

    /**
     * Get simulated match data for live events
     */
    private function getSimulatedMatchData($event)
    {
        $startTime = $event->event_date;
        $now = now();
        
        if ($now < $startTime) {
            $minute = 0;
        } else {
            $minutesPassed = $now->diffInMinutes($startTime);
            $minute = min($minutesPassed, 90); // Max 90 minutes
        }

        // Simulate match statistics
        $possessionHome = rand(40, 60);
        $possessionAway = 100 - $possessionHome;

        $shotsHome = rand(5, 15);
        $shotsAway = rand(5, 15);
        
        $shotsOnTargetHome = rand(2, min($shotsHome, 8));
        $shotsOnTargetAway = rand(2, min($shotsAway, 8));

        return [
            'simulated_minute' => $minute . "'",
            'possession' => [
                'home' => $possessionHome,
                'away' => $possessionAway
            ],
            'shots' => [
                'home' => $shotsHome,
                'away' => $shotsAway
            ],
            'shots_on_target' => [
                'home' => $shotsOnTargetHome,
                'away' => $shotsOnTargetAway
            ],
            'corners' => [
                'home' => rand(0, 10),
                'away' => rand(0, 10)
            ],
            'fouls' => [
                'home' => rand(5, 20),
                'away' => rand(5, 20)
            ],
            'yellow_cards' => [
                'home' => rand(0, 5),
                'away' => rand(0, 5)
            ],
            'red_cards' => [
                'home' => rand(0, 2),
                'away' => rand(0, 2)
            ]
        ];
    }

    /**
     * Get head-to-head statistics between two teams
     */
    private function getHeadToHeadStats($homeTeamId, $awayTeamId)
    {
        $cacheKey = "head_to_head_{$homeTeamId}_{$awayTeamId}_stats";
        
        return Cache::remember($cacheKey, $this->cacheDurations['head_to_head'], function() use ($homeTeamId, $awayTeamId) {
            $matches = SportsEvent::where(function($query) use ($homeTeamId, $awayTeamId) {
                $query->where('home_team_id', $homeTeamId)
                      ->where('away_team_id', $awayTeamId)
                      ->orWhere('home_team_id', $awayTeamId)
                      ->where('away_team_id', $homeTeamId);
            })
            ->where('status', 'finished')
            ->orderBy('event_date', 'desc')
            ->limit(10)
            ->get();

            $stats = [
                'total_matches' => $matches->count(),
                'home_wins' => 0,
                'away_wins' => 0,
                'draws' => 0,
                'home_goals' => 0,
                'away_goals' => 0,
                'recent_matches' => []
            ];

            foreach ($matches as $match) {
                if ($match->home_team_id == $homeTeamId) {
                    $stats['home_goals'] += $match->home_team_score;
                    $stats['away_goals'] += $match->away_team_score;
                    
                    if ($match->home_team_score > $match->away_team_score) {
                        $stats['home_wins']++;
                    } elseif ($match->home_team_score < $match->away_team_score) {
                        $stats['away_wins']++;
                    } else {
                        $stats['draws']++;
                    }
                } else {
                    $stats['home_goals'] += $match->away_team_score;
                    $stats['away_goals'] += $match->home_team_score;
                    
                    if ($match->away_team_score > $match->home_team_score) {
                        $stats['home_wins']++;
                    } elseif ($match->away_team_score < $match->home_team_score) {
                        $stats['away_wins']++;
                    } else {
                        $stats['draws']++;
                    }
                }

                $stats['recent_matches'][] = [
                    'date' => $match->event_date->format('M d, Y'),
                    'home_score' => $match->home_team_score,
                    'away_score' => $match->away_team_score,
                    'result' => $match->home_team_score . '-' . $match->away_team_score
                ];
            }

            return $stats;
        });
    }

    /**
     * Get related events
     */
    private function getRelatedEvents($event)
    {
        return SportsEvent::with(['homeTeam', 'awayTeam'])
            ->where('league_id', $event->league_id)
            ->where('id', '!=', $event->id)
            ->whereDate('event_date', '>=', today())
            ->orderBy('event_date')
            ->take(4)
            ->get();
    }

    /**
     * Get match statistics
     */
    private function getMatchStatistics($event)
    {
        if ($event->status == 'finished' || $event->status == 'live') {
            return $this->getSimulatedMatchData($event);
        }

        return [
            'simulated_minute' => "0'",
            'possession' => ['home' => 50, 'away' => 50],
            'shots' => ['home' => 0, 'away' => 0],
            'shots_on_target' => ['home' => 0, 'away' => 0],
            'corners' => ['home' => 0, 'away' => 0],
            'fouls' => ['home' => 0, 'away' => 0],
            'yellow_cards' => ['home' => 0, 'away' => 0],
            'red_cards' => ['home' => 0, 'away' => 0]
        ];
    }

    /**
     * Get player statistics
     */
    private function getPlayerStats($event)
    {
        $homePlayers = $event->homeTeam ? $event->homeTeam->players->take(5) : collect();
        $awayPlayers = $event->awayTeam ? $event->awayTeam->players->take(5) : collect();

        return [
            'home_team' => $homePlayers->map(function($player) {
                return [
                    'id' => $player->id,
                    'name' => $player->first_name . ' ' . $player->last_name,
                    'position' => $player->position,
                    'jersey_number' => $player->jersey_number,
                    'rating' => rand(60, 95),
                    'goals' => rand(0, 3),
                    'assists' => rand(0, 5)
                ];
            }),
            'away_team' => $awayPlayers->map(function($player) {
                return [
                    'id' => $player->id,
                    'name' => $player->first_name . ' ' . $player->last_name,
                    'position' => $player->position,
                    'jersey_number' => $player->jersey_number,
                    'rating' => rand(60, 95),
                    'goals' => rand(0, 3),
                    'assists' => rand(0, 5)
                ];
            })
        ];
    }

    /**
     * Calculate simulated minute for live matches
     */
    private function getSimulatedMinute($eventDate)
    {
        $startTime = Carbon::parse($eventDate);
        $now = now();
        
        if ($now < $startTime) {
            return '0\'';
        }
        
        $minutesPassed = $now->diffInMinutes($startTime);
        $minutesPassed = min($minutesPassed, 90); // Max 90 minutes for soccer
        
        // Add injury time occasionally
        if ($minutesPassed >= 45 && $minutesPassed <= 45) {
            if (rand(1, 4) == 1) {
                $minutesPassed += rand(1, 5);
            }
        } elseif ($minutesPassed >= 90) {
            if (rand(1, 3) == 1) {
                $minutesPassed += rand(1, 7);
            }
        }
        
        return $minutesPassed . '\'';
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\SportsEvent;
use App\Models\Team;
use App\Models\League;
use App\Models\Player;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SportsEventController extends Controller
{
    /**
     * Display a listing of sports events with filters
     */
    public function index(Request $request)
    {
        try {
            $query = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->whereHas('league', function($q) {
                    $q->where('sport_type', 'soccer');
                });

            // Apply filters
            if ($request->has('league') && $request->league != 'all') {
                $query->where('league_id', $request->league);
            }

            if ($request->has('status') && $request->status != 'all') {
                $query->where('status', $request->status);
            }

            if ($request->has('date')) {
                $query->whereDate('event_date', $request->date);
            } else {
                // Default: show next 7 days
                $query->whereDate('event_date', '>=', now()->subDays(1))
                      ->whereDate('event_date', '<=', now()->addDays(7));
            }

            $events = $query->orderBy('event_date', 'desc')->paginate(20);
            
            // Format events for display
            $formattedEvents = $events->map(function ($event) {
                return $this->formatEventForDisplay($event);
            });

            $leagues = League::where('sport_type', 'soccer')
                ->where('is_active', true)
                ->orderBy('name')
                ->get();

            // Prepare date options for filter
            $dateOptions = [
                'today' => today()->format('Y-m-d'),
                'tomorrow' => today()->addDay()->format('Y-m-d'),
                'yesterday' => today()->subDay()->format('Y-m-d'),
            ];

            return view('events.index', [
                'events' => $events,
                'formattedEvents' => $formattedEvents,
                'leagues' => $leagues,
                'dateOptions' => $dateOptions
            ]);

        } catch (\Exception $e) {
            Log::error('SportsEventController index error: ' . $e->getMessage());
            
            return view('events.index', [
                'events' => collect(),
                'formattedEvents' => collect(),
                'leagues' => $this->getMockLeagues(),
                'dateOptions' => [],
                'error' => 'Unable to load events. Please try again later.'
            ]);
        }
    }

    /**
     * Live events page - Enhanced with real data and auto-update
     */
    public function live(Request $request)
    {
        try {
            $now = Carbon::now();
            
            // Use cache to reduce database queries for live data
            $cacheKey = 'live_events_data_' . $now->format('Y-m-d_H');
            $cacheTime = 30; // Cache for 30 seconds
            
            $liveData = Cache::remember($cacheKey, $cacheTime, function () use ($now) {
                return $this->fetchLiveEventsWithRealData($now);
            });

            // If AJAX request, return JSON for auto-update
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'events' => $liveData['formattedLiveEvents'],
                    'live_count' => $liveData['liveEvents']->count(),
                    'timestamp' => $now->format('Y-m-d H:i:s'),
                    'sync_time' => $liveData['last_sync_time'] ?? null
                ]);
            }

            return view('events.live', $liveData);

        } catch (\Exception $e) {
            Log::error('SportsEventController live error: ' . $e->getMessage());
            
            $fallbackData = [
                'liveEvents' => collect(),
                'formattedLiveEvents' => collect(),
                'timestamp' => now()->format('H:i:s'),
                'error' => 'Unable to load live events. Please try again.',
                'last_sync_time' => null
            ];
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $fallbackData['error'],
                    'timestamp' => $fallbackData['timestamp']
                ], 500);
            }
            
            return view('events.live', $fallbackData);
        }
    }

    /**
     * Fetch live events with real data processing
     */
    private function fetchLiveEventsWithRealData(Carbon $now)
    {
        $liveEvents = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->whereHas('league', function($q) {
                $q->where('sport_type', 'soccer');
            })
            ->where('status', 'live')
            ->orderBy('event_date', 'asc')
            ->get();

        $formattedLiveEvents = $liveEvents->map(function ($event) use ($now) {
            return $this->formatLiveEventWithRealData($event, $now);
        });

        // Check for events that should be marked as finished
        $this->autoUpdateExpiredLiveEvents($liveEvents);

        return [
            'liveEvents' => $liveEvents,
            'formattedLiveEvents' => $formattedLiveEvents,
            'timestamp' => $now->format('H:i:s'),
            'last_sync_time' => SportsEvent::where('status', 'live')
                ->max('last_sync') ?? now()->subMinutes(5)->format('H:i:s')
        ];
    }

    /**
     * Format live event with real data including proper minute calculation
     */
    private function formatLiveEventWithRealData(SportsEvent $event, Carbon $now): array
    {
        $formatted = $this->formatEventForDisplay($event);
        
        // Override with live-specific data
        $formatted['is_live'] = true;
        $formatted['is_finished'] = false;
        
        // Calculate real match minute with multiple fallback strategies
        $formatted['match_minute'] = $this->calculateRealMatchMinute($event, $now);
        
        // Get real statistics if available
        $matchStats = $event->getMatchStatsSummary();
        if (!empty($matchStats)) {
            $formatted['match_stats'] = $matchStats;
        } else {
            // Generate realistic stats based on current score and time
            $formatted['match_stats'] = $this->generateLiveStatistics($event, $formatted['match_minute']);
        }

        // Get recent events from timeline
        $timelineEvents = $event->match_timeline;
        if (!empty($timelineEvents)) {
            $formatted['recent_events'] = array_slice($timelineEvents, -3);
        }

        return $formatted;
    }

    /**
     * Calculate real match minute with multiple fallback strategies
     */
    private function calculateRealMatchMinute(SportsEvent $event, Carbon $now): string
    {
        // Strategy 1: Use stored match_minute if available and recent
        if ($event->match_minute && $this->isRecentMatchMinute($event)) {
            return $event->match_minute;
        }

        // Strategy 2: Calculate from event_date (most reliable fallback)
        $matchStart = Carbon::parse($event->event_date);
        
        // Safety check: ensure match hasn't started in future
        if ($matchStart->gt($now)) {
            return '0\' - Starting soon';
        }

        $minutesElapsed = $matchStart->diffInMinutes($now);
        
        // Strategy 3: Check for half-time logic
        $isSecondHalf = $minutesElapsed > 45;
        
        // Football match logic
        if ($minutesElapsed <= 45) {
            // First half: 0-45 minutes
            return $minutesElapsed . "'";
        } elseif ($minutesElapsed <= 50) {
            // First half injury time: 45+ minutes
            return '45+' . ($minutesElapsed - 45) . "'";
        } elseif ($minutesElapsed <= 90) {
            // Second half: 46-90 minutes
            return $minutesElapsed . "'";
        } elseif ($minutesElapsed <= 105) {
            // Second half injury time: 90+ minutes
            return '90+' . ($minutesElapsed - 90) . "'";
        } else {
            // Match should be finished if >105 minutes
            return 'FT (Should be finished)';
        }
    }

    /**
     * Check if match minute is recent (updated within last 2 minutes)
     */
    private function isRecentMatchMinute(SportsEvent $event): bool
    {
        if (!$event->last_sync) {
            return false;
        }
        
        $lastSync = Carbon::parse($event->last_sync);
        return $lastSync->diffInMinutes(now()) < 2;
    }

    /**
     * Auto-update events that should be marked as finished
     */
    private function autoUpdateExpiredLiveEvents($liveEvents): void
    {
        foreach ($liveEvents as $event) {
            $matchStart = Carbon::parse($event->event_date);
            $minutesElapsed = $matchStart->diffInMinutes(now());
            
            // If match started more than 120 minutes ago (90 min + 30 min extra), mark as finished
            if ($minutesElapsed > 120) {
                try {
                    $event->update([
                        'status' => 'finished',
                        'match_minute' => 'FT',
                        'last_sync' => now()
                    ]);
                    Log::info("Auto-marked event {$event->id} as finished");
                } catch (\Exception $e) {
                    Log::error("Failed to auto-update event {$event->id}: " . $e->getMessage());
                }
            }
        }
    }

    /**
     * Generate realistic live statistics
     */
    private function generateLiveStatistics(SportsEvent $event, string $matchMinute): array
    {
        $homeScore = $event->home_team_score ?? 0;
        $awayScore = $event->away_team_score ?? 0;
        
        // Parse minute to get actual minute number
        $currentMinute = $this->parseMinuteToNumber($matchMinute);
        $matchProgress = min($currentMinute / 90, 1.0); // 0 to 1
        
        // Base statistics that grow with match progress
        $baseShots = (int)($matchProgress * 15);
        $baseCorners = (int)($matchProgress * 8);
        $baseFouls = (int)($matchProgress * 12);
        
        // Adjust based on score
        $homeAdvantage = $homeScore > $awayScore ? 1.2 : ($homeScore < $awayScore ? 0.8 : 1.0);
        $awayAdvantage = $awayScore > $homeScore ? 1.2 : ($awayScore < $homeScore ? 0.8 : 1.0);
        
        return [
            'possession' => [
                'home' => rand(40, 60),
                'away' => rand(40, 60),
            ],
            'shots' => [
                'home' => max(1, (int)($baseShots * $homeAdvantage + $homeScore * 2)),
                'away' => max(1, (int)($baseShots * $awayAdvantage + $awayScore * 2)),
            ],
            'shots_on_target' => [
                'home' => max(0, (int)(($baseShots * $homeAdvantage * 0.4) + $homeScore)),
                'away' => max(0, (int)(($baseShots * $awayAdvantage * 0.4) + $awayScore)),
            ],
            'corners' => [
                'home' => max(0, (int)($baseCorners * $homeAdvantage)),
                'away' => max(0, (int)($baseCorners * $awayAdvantage)),
            ],
            'fouls' => [
                'home' => max(0, (int)($baseFouls * (1.2 - $homeAdvantage/2))),
                'away' => max(0, (int)($baseFouls * (1.2 - $awayAdvantage/2))),
            ],
            'yellow_cards' => [
                'home' => rand(0, min(3, (int)($baseFouls * $homeAdvantage / 5))),
                'away' => rand(0, min(3, (int)($baseFouls * $awayAdvantage / 5))),
            ],
            'offsides' => [
                'home' => rand(0, 4),
                'away' => rand(0, 4),
            ],
            'pass_accuracy' => [
                'home' => rand(75, 90),
                'away' => rand(75, 90),
            ],
            'saves' => [
                'home' => max(0, $event->away_team_score > 0 ? rand(0, 3) : rand(1, 5)),
                'away' => max(0, $event->home_team_score > 0 ? rand(0, 3) : rand(1, 5)),
            ],
        ];
    }

    /**
     * Parse minute string to number
     */
    private function parseMinuteToNumber(string $minute): int
    {
        $minute = str_replace(["'", "+", " ", "FT", "HT"], "", $minute);
        
        if (strpos($minute, '-') !== false) {
            $parts = explode('-', $minute);
            return (int)$parts[0];
        }
        
        if (strpos($minute, '+') !== false) {
            $parts = explode('+', $minute);
            return (int)$parts[0] + (int)($parts[1] ?? 0);
        }
        
        return (int)$minute ?: 0;
    }

    /**
     * API endpoint for live scores (used by AJAX auto-update)
     */
    public function liveScores(Request $request)
    {
        try {
            $now = Carbon::now();
            
            // Cache this response for 15 seconds to reduce API calls
            $cacheKey = 'live_scores_api_' . $now->format('Y-m-d_H:i');
            $cacheTime = 15;
            
            $response = Cache::remember($cacheKey, $cacheTime, function () use ($now) {
                $liveEvents = SportsEvent::with(['homeTeam', 'awayTeam'])
                    ->where('status', 'live')
                    ->orderBy('event_date', 'asc')
                    ->get();
                
                $formattedEvents = $liveEvents->map(function ($event) use ($now) {
                    return [
                        'id' => $event->id,
                        'home_team' => $event->homeTeam->name ?? 'Home',
                        'away_team' => $event->awayTeam->name ?? 'Away',
                        'home_team_score' => $event->home_team_score,
                        'away_team_score' => $event->away_team_score,
                        'match_minute' => $this->calculateRealMatchMinute($event, $now),
                        'status' => $event->status,
                        'last_updated' => $event->last_sync?->format('H:i:s'),
                        'home_team_logo' => $event->homeTeam->logo ?? null,
                        'away_team_logo' => $event->awayTeam->logo ?? null,
                    ];
                });
                
                return [
                    'success' => true,
                    'events' => $formattedEvents,
                    'count' => $liveEvents->count(),
                    'timestamp' => $now->format('Y-m-d H:i:s')
                ];
            });
            
            return response()->json($response);
            
        } catch (\Exception $e) {
            Log::error('Live scores API error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to fetch live scores',
                'timestamp' => now()->format('Y-m-d H:i:s')
            ], 500);
        }
    }

    // The rest of your methods remain mostly the same, but updated with better error handling
    
    public function today()
    {
        try {
            $events = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->whereHas('league', function($q) {
                    $q->where('sport_type', 'soccer');
                })
                ->whereDate('event_date', today())
                ->orderBy('event_date')
                ->get();

            $formattedEvents = $events->map(function ($event) {
                return $this->formatEventForDisplay($event);
            });

            return view('events.today', [
                'events' => $events,
                'formattedEvents' => $formattedEvents
            ]);

        } catch (\Exception $e) {
            Log::error('SportsEventController today error: ' . $e->getMessage());
            
            return view('events.today', [
                'events' => collect(),
                'formattedEvents' => collect(),
                'error' => 'Unable to load today\'s events.'
            ]);
        }
    }

    /**
     * Upcoming events
     */
    public function upcoming()
    {
        try {
            $events = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->whereHas('league', function($q) {
                    $q->where('sport_type', 'soccer');
                })
                ->where('status', 'scheduled')
                ->where('event_date', '>=', now())
                ->orderBy('event_date')
                ->take(20)
                ->get();

            $formattedEvents = $events->map(function ($event) {
                return $this->formatEventForDisplay($event);
            });

            return view('events.upcoming', [
                'events' => $events,
                'formattedEvents' => $formattedEvents
            ]);

        } catch (\Exception $e) {
            Log::error('SportsEventController upcoming error: ' . $e->getMessage());
            
            return view('events.upcoming', [
                'events' => collect(),
                'formattedEvents' => collect(),
                'error' => 'Unable to load upcoming events.'
            ]);
        }
    }

    /**
     * Finished events
     */
    public function finished()
    {
        try {
            $events = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->whereHas('league', function($q) {
                    $q->where('sport_type', 'soccer');
                })
                ->where('status', 'finished')
                ->orderBy('event_date', 'desc')
                ->take(20)
                ->get();

            $formattedEvents = $events->map(function ($event) {
                return $this->formatEventForDisplay($event);
            });

            return view('events.finished', [
                'events' => $events,
                'formattedEvents' => $formattedEvents
            ]);

        } catch (\Exception $e) {
            Log::error('SportsEventController finished error: ' . $e->getMessage());
            
            return view('events.finished', [
                'events' => collect(),
                'formattedEvents' => collect(),
                'error' => 'Unable to load finished events.'
            ]);
        }
    }

    /**
     * Event calendar
     */
    public function calendar()
    {
        try {
            $events = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->whereHas('league', function($q) {
                    $q->where('sport_type', 'soccer');
                })
                ->where('status', 'scheduled')
                ->where('event_date', '>=', now())
                ->orderBy('event_date')
                ->get();

            $calendarData = $events->groupBy(function ($event) {
                return Carbon::parse($event->event_date)->format('Y-m-d');
            });

            return view('events.calendar', [
                'events' => $events,
                'calendarData' => $calendarData,
                'currentMonth' => now()->format('F Y')
            ]);

        } catch (\Exception $e) {
            Log::error('SportsEventController calendar error: ' . $e->getMessage());
            
            return view('events.calendar', [
                'events' => collect(),
                'calendarData' => collect(),
                'currentMonth' => now()->format('F Y'),
                'error' => 'Unable to load calendar.'
            ]);
        }
    }

    /**
     * Display a single event
     */
    public function show($id)
    {
        try {
            // Get the event with relationships INCLUDING comments
            $event = SportsEvent::with([
                'homeTeam', 
                'awayTeam', 
                'league',
                'comments' => function($query) {
                    $query->with(['user', 'replies.user'])
                          ->whereNull('parent_id')
                          ->orderBy('is_pinned', 'desc')
                          ->orderBy('created_at', 'desc');
                }
            ])->whereHas('league', function($q) {
                $q->where('sport_type', 'soccer');
            })->findOrFail($id);
            
            // Format event for display
            $formattedEvent = $this->formatEventForDisplay($event);
            
            // Add match statistics if available
            $statistics = json_decode($event->statistics ?? '{}', true);
            $formattedEvent['statistics'] = $statistics;
            
            $relatedEvents = SportsEvent::with(['homeTeam', 'awayTeam'])
                ->where('league_id', $event->league_id)
                ->where('id', '!=', $id)
                ->latest()
                ->take(4)
                ->get()
                ->map(function ($relatedEvent) {
                    return $this->formatEventForDisplay($relatedEvent);
                });

            // Get key players for both teams
            $homeTeamPlayers = $event->homeTeam ? $event->homeTeam->players()->take(5)->get() : collect();
            $awayTeamPlayers = $event->awayTeam ? $event->awayTeam->players()->take(5)->get() : collect();

            // Get head-to-head matches
            $headToHead = SportsEvent::with(['homeTeam', 'awayTeam'])
                ->where('home_team_id', $event->home_team_id)
                ->where('away_team_id', $event->away_team_id)
                ->where('id', '!=', $event->id)
                ->where('status', 'finished')
                ->orderBy('event_date', 'desc')
                ->take(5)
                ->get()
                ->map(function ($hthEvent) {
                    return $this->formatEventForDisplay($hthEvent);
                });

            return view('events.show', [
                'event' => $event,
                'formattedEvent' => $formattedEvent,
                'relatedEvents' => $relatedEvents,
                'headToHead' => $headToHead,
                'homeTeamPlayers' => $homeTeamPlayers,
                'awayTeamPlayers' => $awayTeamPlayers
            ]);
            
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            Log::error('Event not found: ' . $id);
            abort(404, 'Match not found. It may have been removed or rescheduled.');
        } catch (\Exception $e) {
            Log::error('SportsEventController show error: ' . $e->getMessage());
            abort(500, 'Unable to load match details. Please try again later.');
        }
    }

    /**
     * Event statistics
     */
    public function statistics($id)
    {
        try {
            $event = SportsEvent::with(['homeTeam', 'awayTeam'])
                ->whereHas('league', function($q) {
                    $q->where('sport_type', 'soccer');
                })
                ->findOrFail($id);
            
            // Try to get statistics from event data first
            $statistics = json_decode($event->statistics ?? '{}', true);
            
            // If no statistics in event, generate realistic ones
            if (empty($statistics) || !isset($statistics['match_stats'])) {
                $statistics = $this->generateRealisticStatistics($event);
            }

            return view('events.statistics', [
                'event' => $event,
                'formattedEvent' => $this->formatEventForDisplay($event),
                'statistics' => $statistics
            ]);

        } catch (\Exception $e) {
            Log::error('SportsEventController statistics error: ' . $e->getMessage());
            abort(404, 'Unable to load match statistics.');
        }
    }

    /**
     * Event highlights
     */
    public function highlights($id)
    {
        try {
            $event = SportsEvent::with(['homeTeam', 'awayTeam'])
                ->whereHas('league', function($q) {
                    $q->where('sport_type', 'soccer');
                })
                ->findOrFail($id);
            
            $highlights = $this->generateHighlights($event);

            return view('events.highlights', [
                'event' => $event,
                'formattedEvent' => $this->formatEventForDisplay($event),
                'highlights' => $highlights
            ]);

        } catch (\Exception $e) {
            Log::error('SportsEventController highlights error: ' . $e->getMessage());
            abort(404, 'Unable to load match highlights.');
        }
    }

    /**
     * Format event data for display
     */
    private function formatEventForDisplay(SportsEvent $event): array
    {
        $time = Carbon::parse($event->event_date)->format('H:i');
        $date = Carbon::parse($event->event_date)->format('Y-m-d');
        $isLive = $event->status === 'live';
        $isFinished = $event->status === 'finished';
        
        // For live events, use calculated minute
        $matchMinute = $event->match_minute;
        if ($isLive && !$matchMinute) {
            $matchMinute = $this->calculateRealMatchMinute($event, Carbon::now());
        }

        return [
            'id' => $event->id,
            'home_team' => [
                'id' => $event->homeTeam->id ?? 0,
                'name' => $event->homeTeam->name ?? 'Unknown Team',
                'short_name' => $event->homeTeam->short_name ?? 
                    (isset($event->homeTeam->name) ? substr($event->homeTeam->name, 0, 3) : 'UNK'),
                'logo' => $event->homeTeam->logo ?? null,
                'score' => $event->home_team_score ?? 0,
                'halftime_score' => $event->home_team_halftime_score ?? null,
                'city' => $event->homeTeam->city ?? 'Unknown City',
            ],
            'away_team' => [
                'id' => $event->awayTeam->id ?? 0,
                'name' => $event->awayTeam->name ?? 'Unknown Team',
                'short_name' => $event->awayTeam->short_name ?? 
                    (isset($event->awayTeam->name) ? substr($event->awayTeam->name, 0, 3) : 'UNK'),
                'logo' => $event->awayTeam->logo ?? null,
                'score' => $event->away_team_score ?? 0,
                'halftime_score' => $event->away_team_halftime_score ?? null,
                'city' => $event->awayTeam->city ?? 'Unknown City',
            ],
            'league' => [
                'id' => $event->league->id ?? 0,
                'name' => $event->league->name ?? 'Unknown League',
                'short_name' => $event->league->short_name ?? 
                    (isset($event->league->name) ? substr($event->league->name, 0, 3) : 'UNK'),
                'logo' => $event->league->logo ?? null,
                'country' => $event->league->country ?? 'Unknown Country',
            ],
            'time' => $time,
            'date' => $date,
            'datetime' => $event->event_date,
            'status' => $event->status,
            'venue' => $event->venue ?? 'Venue not specified',
            'referee' => $event->referee ?? null,
            'match_minute' => $matchMinute,
            'is_live' => $isLive,
            'is_finished' => $isFinished,
            'is_scheduled' => $event->status === 'scheduled',
            'last_sync' => $event->last_sync?->format('H:i:s'),
            'match_events_count' => !empty($event->match_events) ? count($event->match_events) : 0,
        ];
    }

    /**
     * Generate realistic statistics based on match result
     */
    private function generateRealisticStatistics(SportsEvent $event): array
    {
        $homeScore = $event->home_team_score ?? 0;
        $awayScore = $event->away_team_score ?? 0;
        $totalGoals = $homeScore + $awayScore;
        
        // Base possession on who's winning (or equal)
        $possessionHome = $homeScore > $awayScore ? rand(52, 65) : 
                         ($homeScore < $awayScore ? rand(35, 48) : rand(45, 55));
        $possessionAway = 100 - $possessionHome;
        
        // Shots correlate with possession and goals
        $shotsHome = max($homeScore * 3, rand(5, 20)) + round($possessionHome / 10);
        $shotsAway = max($awayScore * 3, rand(5, 20)) + round($possessionAway / 10);
        
        // Shots on target are roughly 1/3 of total shots
        $shotsOnTargetHome = round($shotsHome * rand(25, 40) / 100);
        $shotsOnTargetAway = round($shotsAway * rand(25, 40) / 100);
        
        // Corners correlate with shots
        $cornersHome = round($shotsHome * rand(15, 30) / 100);
        $cornersAway = round($shotsAway * rand(15, 30) / 100);
        
        return [
            'possession' => [
                'home' => $possessionHome,
                'away' => $possessionAway,
            ],
            'shots' => [
                'home' => $shotsHome,
                'away' => $shotsAway,
            ],
            'shots_on_target' => [
                'home' => $shotsOnTargetHome,
                'away' => $shotsOnTargetAway,
            ],
            'corners' => [
                'home' => $cornersHome,
                'away' => $cornersAway,
            ],
            'fouls' => [
                'home' => rand(8, 18),
                'away' => rand(8, 18),
            ],
            'yellow_cards' => [
                'home' => rand(1, 4),
                'away' => rand(1, 4),
            ],
            'red_cards' => [
                'home' => rand(0, 1),
                'away' => rand(0, 1),
            ],
            'offsides' => [
                'home' => rand(1, 5),
                'away' => rand(1, 5),
            ],
            'pass_accuracy' => [
                'home' => rand(75, 90),
                'away' => rand(75, 90),
            ],
            'saves' => [
                'home' => rand(1, 6),
                'away' => rand(1, 6),
            ],
        ];
    }

    /**
     * Generate realistic highlights based on match result
     */
    private function generateHighlights(SportsEvent $event): array
    {
        $homeScore = $event->home_team_score ?? 0;
        $awayScore = $event->away_team_score ?? 0;
        $highlights = [];
        
        $minuteOptions = ['15\'', '23\'', '32\'', '45\'', '45+2\'', '56\'', '67\'', '78\'', '82\'', '89\''];
        
        // Generate goal highlights
        for ($i = 0; $i < $homeScore; $i++) {
            if (isset($minuteOptions[$i])) {
                $highlights[] = [
                    'minute' => $minuteOptions[$i],
                    'type' => 'goal',
                    'team' => 'home',
                    'description' => ['Amazing strike!', 'Header from corner', 'Penalty goal', 'Counter-attack finish'][rand(0, 3)]
                ];
            }
        }
        
        for ($i = 0; $i < $awayScore; $i++) {
            if (isset($minuteOptions[$homeScore + $i])) {
                $highlights[] = [
                    'minute' => $minuteOptions[$homeScore + $i],
                    'type' => 'goal',
                    'team' => 'away',
                    'description' => ['Brilliant finish!', 'Free kick goal', 'Long range effort', 'Tap-in'][rand(0, 3)]
                ];
            }
        }
        
        // Add some non-goal highlights
        $highlightTypes = ['save', 'chance', 'yellow_card', 'substitution'];
        for ($i = 0; $i < 3; $i++) {
            $minute = $minuteOptions[rand(0, count($minuteOptions) - 1)];
            $type = $highlightTypes[rand(0, 3)];
            $team = rand(0, 1) ? 'home' : 'away';
            
            $highlights[] = [
                'minute' => $minute,
                'type' => $type,
                'team' => $team,
                'description' => $this->getHighlightDescription($type, $team)
            ];
        }
        
        // Sort by minute
        usort($highlights, function($a, $b) {
            return str_replace(['\'', '+'], '', $a['minute']) <=> str_replace(['\'', '+'], '', $b['minute']);
        });
        
        return $highlights;
    }

    /**
     * Get highlight description based on type
     */
    private function getHighlightDescription(string $type, string $team): string
    {
        $descriptions = [
            'save' => ['Incredible save!', 'Goalkeeper to the rescue!', 'Point-blank save'],
            'chance' => ['Big opportunity missed!', 'How did they not score?', 'Close call for the keeper'],
            'yellow_card' => ['Late challenge', 'Professional foul', 'Unsporting behavior'],
            'substitution' => ['Tactical change', 'Fresh legs introduced', 'Injury substitution'],
        ];
        
        $teamName = $team === 'home' ? 'Home team' : 'Away team';
        $desc = $descriptions[$type][rand(0, 2)] ?? 'Key moment';
        
        return "{$teamName}: {$desc}";
    }

    /**
     * Get mock leagues for fallback
     */
    private function getMockLeagues()
    {
        return collect([
            (object)['id' => 1, 'name' => 'Premier League', 'slug' => 'premier-league'],
            (object)['id' => 2, 'name' => 'La Liga', 'slug' => 'la-liga'],
            (object)['id' => 3, 'name' => 'Serie A', 'slug' => 'serie-a'],
        ]);
    }

    // ... (all previous methods from your code remain the same)

    /**
     * Subscribe to event updates
     */
    public function subscribe($id)
    {
        try {
            $event = SportsEvent::findOrFail($id);
            $user = auth()->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'You must be logged in to subscribe'
                ], 401);
            }
            
            // Check if already subscribed
            $existingSubscription = EventSubscription::where('user_id', $user->id)
                ->where('event_id', $event->id)
                ->first();
            
            if ($existingSubscription) {
                return response()->json([
                    'success' => false,
                    'message' => 'Already subscribed to this event',
                    'subscription' => $existingSubscription
                ]);
            }
            
            // Create new subscription
            $subscription = EventSubscription::create([
                'user_id' => $user->id,
                'event_id' => $event->id,
                'notify_goals' => true,
                'notify_start' => true,
                'notify_finish' => true,
                'notify_red_cards' => true,
                'notify_half_time' => true,
                'status' => 'active'
            ]);
            
            // Log the subscription
            Log::info("User {$user->id} subscribed to event {$event->id}");
            
            return response()->json([
                'success' => true, 
                'message' => 'Subscribed to match updates',
                'subscription' => $subscription,
                'event' => $this->formatEventForDisplay($event)
            ]);
            
        } catch (\Exception $e) {
            Log::error('Subscribe error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to subscribe to event'
            ], 500);
        }
    }

    /**
     * Unsubscribe from event updates
     */
    public function unsubscribe($id)
    {
        try {
            $event = SportsEvent::findOrFail($id);
            $user = auth()->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'You must be logged in to unsubscribe'
                ], 401);
            }
            
            // Find and delete subscription
            $deleted = EventSubscription::where('user_id', $user->id)
                ->where('event_id', $event->id)
                ->delete();
            
            if ($deleted) {
                Log::info("User {$user->id} unsubscribed from event {$event->id}");
                
                return response()->json([
                    'success' => true, 
                    'message' => 'Unsubscribed from match updates',
                    'event' => $this->formatEventForDisplay($event)
                ]);
            }
            
            return response()->json([
                'success' => false,
                'message' => 'Not subscribed to this event'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Unsubscribe error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to unsubscribe from event'
            ], 500);
        }
    }

    /**
     * Get subscription status for current user
     */
    public function subscriptionStatus($id)
    {
        try {
            $user = auth()->user();
            
            if (!$user) {
                return response()->json([
                    'success' => true,
                    'subscribed' => false,
                    'message' => 'User not logged in'
                ]);
            }
            
            $subscribed = EventSubscription::where('user_id', $user->id)
                ->where('event_id', $id)
                ->exists();
            
            return response()->json([
                'success' => true,
                'subscribed' => $subscribed
            ]);
            
        } catch (\Exception $e) {
            Log::error('Subscription status error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to get subscription status'
            ], 500);
        }
    }

    /**
     * Search events
     */
    public function search(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'query' => 'required|string|min:2|max:100'
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }
            
            $query = $request->input('query');
            
            // Search in events, teams, and leagues
            $events = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->whereHas('league', function($q) {
                    $q->where('sport_type', 'soccer');
                })
                ->where(function($q) use ($query) {
                    // Search by team names
                    $q->whereHas('homeTeam', function($q2) use ($query) {
                        $q2->where('name', 'like', "%{$query}%")
                           ->orWhere('short_name', 'like', "%{$query}%");
                    })
                    ->orWhereHas('awayTeam', function($q2) use ($query) {
                        $q2->where('name', 'like', "%{$query}%")
                           ->orWhere('short_name', 'like', "%{$query}%");
                    })
                    ->orWhereHas('league', function($q2) use ($query) {
                        $q2->where('name', 'like', "%{$query}%")
                           ->orWhere('short_name', 'like', "%{$query}%");
                    })
                    ->orWhere('venue', 'like', "%{$query}%");
                })
                ->orderBy('event_date', 'desc')
                ->take(20)
                ->get();
            
            $formattedEvents = $events->map(function ($event) {
                return $this->formatEventForDisplay($event);
            });
            
            return response()->json([
                'success' => true,
                'query' => $query,
                'count' => $events->count(),
                'events' => $formattedEvents
            ]);
            
        } catch (\Exception $e) {
            Log::error('Search error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Search failed. Please try again.'
            ], 500);
        }
    }

    /**
     * Get events by team
     */
    public function byTeam($teamId)
    {
        try {
            $team = Team::findOrFail($teamId);
            
            $events = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->whereHas('league', function($q) {
                    $q->where('sport_type', 'soccer');
                })
                ->where(function($q) use ($teamId) {
                    $q->where('home_team_id', $teamId)
                      ->orWhere('away_team_id', $teamId);
                })
                ->orderBy('event_date', 'desc')
                ->paginate(15);
            
            $formattedEvents = $events->map(function ($event) {
                return $this->formatEventForDisplay($event);
            });
            
            // Get team statistics
            $teamStats = $this->getTeamStatistics($teamId);
            
            return view('events.team', [
                'team' => $team,
                'events' => $events,
                'formattedEvents' => $formattedEvents,
                'teamStats' => $teamStats,
                'upcomingMatches' => $this->getUpcomingTeamMatches($teamId),
                'recentMatches' => $this->getRecentTeamMatches($teamId)
            ]);
            
        } catch (\Exception $e) {
            Log::error('By team error: ' . $e->getMessage());
            
            return redirect()->route('events.index')
                ->with('error', 'Team not found or unable to load team matches.');
        }
    }

    /**
     * Get events by league
     */
    public function byLeague($leagueId)
    {
        try {
            $league = League::where('sport_type', 'soccer')->findOrFail($leagueId);
            
            $events = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->where('league_id', $leagueId)
                ->orderBy('event_date', 'desc')
                ->paginate(20);
            
            $formattedEvents = $events->map(function ($event) {
                return $this->formatEventForDisplay($event);
            });
            
            // Get league standings if available
            $standings = $this->getLeagueStandings($leagueId);
            
            return view('events.league', [
                'league' => $league,
                'events' => $events,
                'formattedEvents' => $formattedEvents,
                'standings' => $standings,
                'topScorers' => $this->getLeagueTopScorers($leagueId),
                'recentMatches' => $this->getLeagueRecentMatches($leagueId)
            ]);
            
        } catch (\Exception $e) {
            Log::error('By league error: ' . $e->getMessage());
            
            return redirect()->route('events.index')
                ->with('error', 'League not found or unable to load league matches.');
        }
    }

    /**
     * Add event comment
     */
    public function addComment(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'comment' => 'required|string|min:2|max:1000',
                'parent_id' => 'nullable|exists:comments,id'
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }
            
            $event = SportsEvent::findOrFail($id);
            $user = auth()->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'You must be logged in to comment'
                ], 401);
            }
            
            // Create comment
            $comment = $event->comments()->create([
                'user_id' => $user->id,
                'content' => $request->comment,
                'parent_id' => $request->parent_id,
                'is_pinned' => false,
                'likes_count' => 0
            ]);
            
            // Load user relationship for response
            $comment->load('user');
            
            Log::info("User {$user->id} added comment to event {$event->id}");
            
            return response()->json([
                'success' => true,
                'message' => 'Comment added successfully',
                'comment' => $comment,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'avatar' => $user->avatar
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Add comment error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to add comment'
            ], 500);
        }
    }

    /**
     * Get event comments
     */
    public function getComments($id, Request $request)
    {
        try {
            $event = SportsEvent::findOrFail($id);
            
            $comments = $event->comments()
                ->with(['user', 'replies.user'])
                ->whereNull('parent_id')
                ->orderBy('is_pinned', 'desc')
                ->orderBy('created_at', 'desc');
            
            if ($request->has('page')) {
                $comments = $comments->paginate(10);
            } else {
                $comments = $comments->take(10)->get();
            }
            
            return response()->json([
                'success' => true,
                'comments' => $comments,
                'total' => $event->comments()->whereNull('parent_id')->count()
            ]);
            
        } catch (\Exception $e) {
            Log::error('Get comments error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to load comments'
            ], 500);
        }
    }

    /**
     * Like event comment
     */
    public function likeComment($eventId, $commentId)
    {
        try {
            $user = auth()->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'You must be logged in to like comments'
                ], 401);
            }
            
            $comment = Comment::where('event_id', $eventId)
                ->findOrFail($commentId);
            
            // Check if already liked
            $existingLike = $comment->likes()
                ->where('user_id', $user->id)
                ->first();
            
            if ($existingLike) {
                // Unlike
                $existingLike->delete();
                $comment->decrement('likes_count');
                $liked = false;
            } else {
                // Like
                $comment->likes()->create(['user_id' => $user->id]);
                $comment->increment('likes_count');
                $liked = true;
            }
            
            return response()->json([
                'success' => true,
                'liked' => $liked,
                'likes_count' => $comment->fresh()->likes_count
            ]);
            
        } catch (\Exception $e) {
            Log::error('Like comment error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to like comment'
            ], 500);
        }
    }

    /**
     * Get user's subscribed events
     */
    public function mySubscriptions()
    {
        try {
            $user = auth()->user();
            
            if (!$user) {
                return redirect()->route('login')
                    ->with('error', 'Please log in to view your subscriptions');
            }
            
            $subscriptions = EventSubscription::with(['event.homeTeam', 'event.awayTeam', 'event.league'])
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->orderBy('created_at', 'desc')
                ->paginate(15);
            
            $formattedEvents = $subscriptions->map(function ($subscription) {
                return $this->formatEventForDisplay($subscription->event);
            });
            
            return view('events.subscriptions', [
                'subscriptions' => $subscriptions,
                'formattedEvents' => $formattedEvents,
                'totalSubscriptions' => $subscriptions->total()
            ]);
            
        } catch (\Exception $e) {
            Log::error('My subscriptions error: ' . $e->getMessage());
            
            return redirect()->route('events.index')
                ->with('error', 'Unable to load your subscriptions');
        }
    }

    /**
     * Bulk subscribe to multiple events
     */
    public function bulkSubscribe(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'event_ids' => 'required|array',
                'event_ids.*' => 'exists:sports_events,id'
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }
            
            $user = auth()->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'You must be logged in to subscribe'
                ], 401);
            }
            
            $eventIds = $request->input('event_ids');
            $subscribedCount = 0;
            $alreadySubscribed = 0;
            
            foreach ($eventIds as $eventId) {
                // Check if already subscribed
                $existing = EventSubscription::where('user_id', $user->id)
                    ->where('event_id', $eventId)
                    ->first();
                
                if (!$existing) {
                    EventSubscription::create([
                        'user_id' => $user->id,
                        'event_id' => $eventId,
                        'notify_goals' => true,
                        'notify_start' => true,
                        'notify_finish' => true,
                        'status' => 'active'
                    ]);
                    $subscribedCount++;
                } else {
                    $alreadySubscribed++;
                }
            }
            
            Log::info("User {$user->id} bulk subscribed to {$subscribedCount} events");
            
            return response()->json([
                'success' => true,
                'message' => "Subscribed to {$subscribedCount} events" . 
                           ($alreadySubscribed > 0 ? " (already subscribed to {$alreadySubscribed})" : ""),
                'subscribed_count' => $subscribedCount,
                'already_subscribed' => $alreadySubscribed
            ]);
            
        } catch (\Exception $e) {
            Log::error('Bulk subscribe error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to subscribe to events'
            ], 500);
        }
    }

    /**
     * Get team statistics
     */
    private function getTeamStatistics($teamId)
    {
        $events = SportsEvent::where(function($q) use ($teamId) {
            $q->where('home_team_id', $teamId)
              ->orWhere('away_team_id', $teamId);
        })
        ->where('status', 'finished')
        ->get();
        
        $totalMatches = $events->count();
        $wins = 0;
        $draws = 0;
        $losses = 0;
        $goalsFor = 0;
        $goalsAgainst = 0;
        
        foreach ($events as $event) {
            $isHome = $event->home_team_id == $teamId;
            $goalsFor += $isHome ? $event->home_team_score : $event->away_team_score;
            $goalsAgainst += $isHome ? $event->away_team_score : $event->home_team_score;
            
            if ($isHome) {
                if ($event->home_team_score > $event->away_team_score) $wins++;
                elseif ($event->home_team_score < $event->away_team_score) $losses++;
                else $draws++;
            } else {
                if ($event->away_team_score > $event->home_team_score) $wins++;
                elseif ($event->away_team_score < $event->home_team_score) $losses++;
                else $draws++;
            }
        }
        
        return [
            'total_matches' => $totalMatches,
            'wins' => $wins,
            'draws' => $draws,
            'losses' => $losses,
            'goals_for' => $goalsFor,
            'goals_against' => $goalsAgainst,
            'goal_difference' => $goalsFor - $goalsAgainst,
            'win_percentage' => $totalMatches > 0 ? round(($wins / $totalMatches) * 100, 1) : 0,
            'avg_goals_per_match' => $totalMatches > 0 ? round($goalsFor / $totalMatches, 2) : 0
        ];
    }

    /**
     * Get league standings
     */
    private function getLeagueStandings($leagueId)
    {
        // This would typically come from a standings model or API
        // For now, return mock data
        return [
            'teams' => [],
            'updated_at' => now()
        ];
    }

    /**
     * Get upcoming team matches
     */
    private function getUpcomingTeamMatches($teamId)
    {
        return SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->where(function($q) use ($teamId) {
                $q->where('home_team_id', $teamId)
                  ->orWhere('away_team_id', $teamId);
            })
            ->where('status', 'scheduled')
            ->where('event_date', '>=', now())
            ->orderBy('event_date')
            ->take(5)
            ->get()
            ->map(function ($event) {
                return $this->formatEventForDisplay($event);
            });
    }

    /**
     * Get recent team matches
     */
    private function getRecentTeamMatches($teamId)
    {
        return SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->where(function($q) use ($teamId) {
                $q->where('home_team_id', $teamId)
                  ->orWhere('away_team_id', $teamId);
            })
            ->where('status', 'finished')
            ->orderBy('event_date', 'desc')
            ->take(5)
            ->get()
            ->map(function ($event) {
                return $this->formatEventForDisplay($event);
            });
    }

    /**
     * Get league top scorers
     */
    private function getLeagueTopScorers($leagueId)
    {
        // This would typically come from a database or API
        // For now, return empty array
        return [];
    }

    /**
     * Get league recent matches
     */
    private function getLeagueRecentMatches($leagueId)
    {
        return SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->where('league_id', $leagueId)
            ->where('status', 'finished')
            ->orderBy('event_date', 'desc')
            ->take(5)
            ->get()
            ->map(function ($event) {
                return $this->formatEventForDisplay($event);
            });
    }

    /**
     * Export events data
     */
    public function export(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'format' => 'in:csv,json,xml',
                'type' => 'in:all,upcoming,live,finished',
                'league_id' => 'nullable|exists:leagues,id'
            ]);
            
            $format = $request->get('format', 'json');
            $type = $request->get('type', 'all');
            $leagueId = $request->get('league_id');
            
            $query = SportsEvent::with(['homeTeam', 'awayTeam', 'league']);
            
            if ($leagueId) {
                $query->where('league_id', $leagueId);
            }
            
            switch ($type) {
                case 'upcoming':
                    $query->where('status', 'scheduled')
                          ->where('event_date', '>=', now());
                    break;
                case 'live':
                    $query->where('status', 'live');
                    break;
                case 'finished':
                    $query->where('status', 'finished');
                    break;
            }
            
            $events = $query->orderBy('event_date')->get();
            
            $data = $events->map(function ($event) {
                return [
                    'id' => $event->id,
                    'home_team' => $event->homeTeam->name ?? 'Unknown',
                    'away_team' => $event->awayTeam->name ?? 'Unknown',
                    'home_score' => $event->home_team_score,
                    'away_score' => $event->away_team_score,
                    'league' => $event->league->name ?? 'Unknown',
                    'date' => $event->event_date,
                    'time' => Carbon::parse($event->event_date)->format('H:i'),
                    'status' => $event->status,
                    'venue' => $event->venue,
                    'referee' => $event->referee
                ];
            });
            
            $filename = 'events_export_' . now()->format('Y_m_d_H_i_s') . '_' . $type;
            
            if ($format === 'csv') {
                $filename .= '.csv';
                $headers = [
                    'Content-Type' => 'text/csv',
                    'Content-Disposition' => "attachment; filename=\"$filename\"",
                ];
                
                $callback = function() use ($data) {
                    $file = fopen('php://output', 'w');
                    
                    // Add CSV headers
                    fputcsv($file, [
                        'ID', 'Home Team', 'Away Team', 'Home Score', 'Away Score',
                        'League', 'Date', 'Time', 'Status', 'Venue', 'Referee'
                    ]);
                    
                    // Add data rows
                    foreach ($data as $row) {
                        fputcsv($file, [
                            $row['id'],
                            $row['home_team'],
                            $row['away_team'],
                            $row['home_score'],
                            $row['away_score'],
                            $row['league'],
                            $row['date'],
                            $row['time'],
                            $row['status'],
                            $row['venue'],
                            $row['referee']
                        ]);
                    }
                    
                    fclose($file);
                };
                
                return response()->stream($callback, 200, $headers);
                
            } elseif ($format === 'xml') {
                $filename .= '.xml';
                $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><events></events>');
                
                foreach ($data as $item) {
                    $event = $xml->addChild('event');
                    foreach ($item as $key => $value) {
                        $event->addChild($key, htmlspecialchars($value));
                    }
                }
                
                return response($xml->asXML(), 200)
                    ->header('Content-Type', 'application/xml')
                    ->header('Content-Disposition', "attachment; filename=\"$filename\"");
                
            } else {
                // JSON format (default)
                $filename .= '.json';
                return response()->json($data, 200, [
                    'Content-Disposition' => "attachment; filename=\"$filename\"",
                    'Content-Type' => 'application/json',
                ]);
            }
            
        } catch (\Exception $e) {
            Log::error('Export error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to export events data'
            ], 500);
        }
    }

    /**
     * Get notifications for current user
     */
    public function notifications(Request $request)
    {
        try {
            $user = auth()->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Authentication required'
                ], 401);
            }
            
            $notifications = UserNotification::where('user_id', $user->id)
                ->with(['event', 'event.homeTeam', 'event.awayTeam'])
                ->orderBy('created_at', 'desc')
                ->take(20)
                ->get();
            
            // Mark as read if requested
            if ($request->has('mark_read') && $request->mark_read) {
                UserNotification::where('user_id', $user->id)
                    ->where('is_read', false)
                    ->update(['is_read' => true]);
            }
            
            $unreadCount = UserNotification::where('user_id', $user->id)
                ->where('is_read', false)
                ->count();
            
            return response()->json([
                'success' => true,
                'notifications' => $notifications,
                'unread_count' => $unreadCount
            ]);
            
        } catch (\Exception $e) {
            Log::error('Notifications error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to load notifications'
            ], 500);
        }
    }

    /**
     * Clear all notifications
     */
    public function clearNotifications()
    {
        try {
            $user = auth()->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Authentication required'
                ], 401);
            }
            
            $deleted = UserNotification::where('user_id', $user->id)->delete();
            
            Log::info("User {$user->id} cleared all notifications");
            
            return response()->json([
                'success' => true,
                'message' => 'All notifications cleared',
                'deleted_count' => $deleted
            ]);
            
        } catch (\Exception $e) {
            Log::error('Clear notifications error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to clear notifications'
            ], 500);
        }
    }

    /**
     * Quick match preview (for widgets or quick view)
     */
    public function quickPreview($id)
    {
        try {
            $event = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->findOrFail($id);
            
            $preview = [
                'id' => $event->id,
                'home_team' => $event->homeTeam->name ?? 'Home',
                'away_team' => $event->awayTeam->name ?? 'Away',
                'home_score' => $event->home_team_score,
                'away_score' => $event->away_team_score,
                'status' => $event->status,
                'match_minute' => $event->match_minute,
                'time' => Carbon::parse($event->event_date)->format('H:i'),
                'date' => Carbon::parse($event->event_date)->format('M d, Y'),
                'league' => $event->league->name ?? 'Unknown League',
                'is_live' => $event->status === 'live',
                'is_finished' => $event->status === 'finished',
                'venue' => $event->venue,
                'last_updated' => $event->last_sync?->format('H:i:s')
            ];
            
            return response()->json([
                'success' => true,
                'preview' => $preview
            ]);
            
        } catch (\Exception $e) {
            Log::error('Quick preview error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Match not found'
            ], 404);
        }
    }

    /**
     * Dashboard statistics for admin/overview
     */
    public function dashboardStats()
    {
        try {
            $now = Carbon::now();
            $today = $now->format('Y-m-d');
            $yesterday = $now->subDay()->format('Y-m-d');
            
            $stats = [
                'total_events' => SportsEvent::count(),
                'live_events' => SportsEvent::where('status', 'live')->count(),
                'scheduled_events' => SportsEvent::where('status', 'scheduled')->count(),
                'finished_events' => SportsEvent::where('status', 'finished')->count(),
                'today_events' => SportsEvent::whereDate('event_date', $today)->count(),
                'yesterday_events' => SportsEvent::whereDate('event_date', $yesterday)->count(),
                'total_leagues' => League::where('sport_type', 'soccer')->count(),
                'total_teams' => Team::whereHas('league', function($q) {
                    $q->where('sport_type', 'soccer');
                })->count(),
                'upcoming_24h' => SportsEvent::where('status', 'scheduled')
                    ->whereBetween('event_date', [now(), now()->addHours(24)])
                    ->count(),
                'recently_updated' => SportsEvent::where('last_sync', '>=', now()->subHours(1))->count()
            ];
            
            return response()->json([
                'success' => true,
                'stats' => $stats,
                'timestamp' => now()->format('Y-m-d H:i:s')
            ]);
            
        } catch (\Exception $e) {
            Log::error('Dashboard stats error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Unable to load dashboard statistics'
            ], 500);
        }
    }

    /**
     * Bulk update event statuses (admin/internal use)
     */
    public function bulkUpdateStatus(Request $request)
    {
        try {
            // This should be protected by middleware
            if (!auth()->user() || !auth()->user()->is_admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access'
                ], 403);
            }
            
            $validator = Validator::make($request->all(), [
                'event_ids' => 'required|array',
                'event_ids.*' => 'exists:sports_events,id',
                'status' => 'required|in:scheduled,live,finished,cancelled,postponed'
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }
            
            $eventIds = $request->input('event_ids');
            $status = $request->input('status');
            $updatedCount = 0;
            
            foreach ($eventIds as $eventId) {
                $event = SportsEvent::find($eventId);
                if ($event && $event->status !== $status) {
                    $event->update([
                        'status' => $status,
                        'last_sync' => now()
                    ]);
                    $updatedCount++;
                }
            }
            
            Log::info("Admin bulk updated {$updatedCount} events to status: {$status}");
            
            return response()->json([
                'success' => true,
                'message' => "Updated {$updatedCount} events to {$status} status",
                'updated_count' => $updatedCount
            ]);
            
        } catch (\Exception $e) {
            Log::error('Bulk update status error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update events status'
            ], 500);
        }
    }
}
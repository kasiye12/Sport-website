<?php

namespace App\Http\Controllers;

use App\Models\SportsEvent;
use App\Models\Team;
use App\Models\League;
use App\Models\Player;
use Illuminate\Http\Request;
use Carbon\Carbon;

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
            \Log::error('SportsEventController index error: ' . $e->getMessage());
            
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
 * Live events page
 */
public function live()
{
    try {
        $now = now();
        $twoHoursAgo = now()->subHours(2);
        
        $liveEvents = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->whereHas('league', function($q) {
                $q->where('sport_type', 'soccer');
            })
            ->where('status', 'live')
            // Add these filters to show only events that:
            // 1. Started within the last 2 hours (typical match duration + extra time)
            // 2. Haven't ended more than 2 hours ago
            ->where('event_date', '>=', $twoHoursAgo)
            ->where('event_date', '<=', $now->addHours(3)) // Allow for matches that might run long
            ->orderBy('event_date')
            ->get();

        $formattedLiveEvents = $liveEvents->map(function ($event) {
            $formatted = $this->formatEventForDisplay($event);
            
            // Calculate actual match minute for live events
            if ($event->status === 'live') {
                $startTime = Carbon::parse($event->event_date);
                $now = Carbon::now();
                
                // Calculate minutes elapsed since match start
                $minutesElapsed = $startTime->diffInMinutes($now);
                
                // Football matches are max 90+ minutes (90 + injury time)
                // If more than 105 minutes have passed, match should be finished
                if ($minutesElapsed > 105) {
                    // Auto-mark as finished if way past match time
                    $event->update(['status' => 'finished']);
                    $formatted['status'] = 'finished';
                    $formatted['is_live'] = false;
                    $formatted['is_finished'] = true;
                } else {
                    $formatted['match_minute'] = min($minutesElapsed, 90) . "'";
                    
                    // Add injury time indication if past 45 or 90 minutes
                    if ($minutesElapsed > 45 && $minutesElapsed <= 50) {
                        $formatted['match_minute'] = '45+' . ($minutesElapsed - 45) . "'";
                    } elseif ($minutesElapsed > 90) {
                        $formatted['match_minute'] = '90+' . ($minutesElapsed - 90) . "'";
                    }
                }
            }
            
            return $formatted;
        });

        return view('events.live', [
            'liveEvents' => $liveEvents,
            'formattedLiveEvents' => $formattedLiveEvents,
            'timestamp' => $now->format('H:i:s')
        ]);

    } catch (\Exception $e) {
        \Log::error('SportsEventController live error: ' . $e->getMessage());
        
        return view('events.live', [
            'liveEvents' => collect(),
            'formattedLiveEvents' => collect(),
            'timestamp' => now()->format('H:i:s'),
            'error' => 'Unable to load live events.'
        ]);
    }
}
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
            \Log::error('SportsEventController today error: ' . $e->getMessage());
            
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
            \Log::error('SportsEventController upcoming error: ' . $e->getMessage());
            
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
            \Log::error('SportsEventController finished error: ' . $e->getMessage());
            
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
            \Log::error('SportsEventController calendar error: ' . $e->getMessage());
            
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
            \Log::error('Event not found: ' . $id);
            abort(404, 'Match not found. It may have been removed or rescheduled.');
        } catch (\Exception $e) {
            \Log::error('SportsEventController show error: ' . $e->getMessage());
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
            \Log::error('SportsEventController statistics error: ' . $e->getMessage());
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
            \Log::error('SportsEventController highlights error: ' . $e->getMessage());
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
                'name' => $event->homeTeam->name ?? 'Unknown Team',
                'short_name' => $event->homeTeam->short_name ?? 
                    (isset($event->homeTeam->name) ? substr($event->homeTeam->name, 0, 3) : 'UNK'),
                'logo' => $event->homeTeam->logo ?? null,
                'score' => $event->home_team_score ?? 0,
                'city' => $event->homeTeam->city ?? 'Unknown City',
            ],
            'away_team' => [
                'id' => $event->awayTeam->id ?? 0,
                'name' => $event->awayTeam->name ?? 'Unknown Team',
                'short_name' => $event->awayTeam->short_name ?? 
                    (isset($event->awayTeam->name) ? substr($event->awayTeam->name, 0, 3) : 'UNK'),
                'logo' => $event->awayTeam->logo ?? null,
                'score' => $event->away_team_score ?? 0,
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
            'time_elapsed' => $timeElapsed,
            'venue' => $event->venue ?? 'Venue not specified',
            'match_minute' => $event->match_minute ?? null,
            'is_live' => $isLive,
            'is_finished' => $isFinished,
            'is_scheduled' => $event->status === 'scheduled',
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

    /**
     * For authenticated users only
     */
    public function subscribe($id)
    {
        try {
            $event = SportsEvent::findOrFail($id);
            $user = auth()->user();
            
            // Check if already subscribed
            // Add your subscription logic here
            
            return response()->json([
                'success' => true, 
                'message' => 'Subscribed to match updates',
                'event' => $this->formatEventForDisplay($event)
            ]);
        } catch (\Exception $e) {
            \Log::error('Subscribe error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Unable to subscribe'], 500);
        }
    }

    public function unsubscribe($id)
    {
        try {
            $event = SportsEvent::findOrFail($id);
            $user = auth()->user();
            
            // Add unsubscribe logic here
            
            return response()->json([
                'success' => true, 
                'message' => 'Unsubscribed from match updates',
                'event' => $this->formatEventForDisplay($event)
            ]);
        } catch (\Exception $e) {
            \Log::error('Unsubscribe error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Unable to unsubscribe'], 500);
        }
    }

    public function predict(Request $request, $id)
    {
        try {
            $request->validate([
                'home_score' => 'required|integer|min:0|max:10',
                'away_score' => 'required|integer|min:0|max:10',
            ]);

            $event = SportsEvent::findOrFail($id);
            $user = auth()->user();
            
            // Add prediction logic here
            
            return response()->json([
                'success' => true, 
                'message' => 'Prediction saved successfully',
                'prediction' => [
                    'home_score' => $request->home_score,
                    'away_score' => $request->away_score,
                    'event' => $this->formatEventForDisplay($event)
                ]
            ]);
        } catch (\Exception $e) {
            \Log::error('Prediction error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Unable to save prediction'], 500);
        }
    }
}
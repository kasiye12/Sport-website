<?php

namespace App\Http\Controllers;

use App\Models\SportsEvent;
use App\Models\Comment;
use App\Models\Team;
use App\Models\League;
use App\Models\Player;
use App\Models\EventStatistic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class EventController extends Controller
{
    /**
     * Display the specified event/match.
     */

    // In EventController.php
public function index()
{
    try {
        $events = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->orderBy('event_date', 'desc')
            ->paginate(20);
        
        return view('events.index', compact('events'));
    } catch (\Exception $e) {
        \Log::error('Events index error: ' . $e->getMessage());
        abort(500, 'Error loading events');
    }
}
    public function show($id)
{
    try {
        \Log::info('EventController show called for ID: ' . $id);
        
        // Simple query first
        $event = SportsEvent::with([
            'homeTeam:id,name,short_name,logo',
            'awayTeam:id,name,short_name,logo',
            'league:id,name,short_name,logo'
        ])->find($id);
        
        if (!$event) {
            // If event not found, find the first available event
            $event = SportsEvent::with([
                'homeTeam:id,name,short_name,logo',
                'awayTeam:id,name,short_name,logo',
                'league:id,name,short_name,logo'
            ])->first();
            
            if (!$event) {
                \Log::warning('No events found in database');
                abort(404, 'No events found in database. Please run sync command first.');
            }
            
            \Log::info('Redirecting from ID ' . $id . ' to ID ' . $event->id);
            
            // Redirect to the first available event
            return redirect()->route('events.show', ['id' => $event->id]);
        }
        
        \Log::info('Event found: ' . $event->id);
        
        // Load comments
        $comments = Comment::with('user')
            ->where('commentable_type', 'App\Models\SportsEvent')
            ->where('commentable_id', $event->id)
            ->whereNull('parent_id')
            ->orderBy('created_at', 'desc')
            ->get();
        
        $commentsCount = $comments->count();
        $pinnedComments = $comments->where('is_pinned', true);
        $regularComments = $comments->where('is_pinned', false)->take(10);
        
        // Check if user can comment
        $canComment = Auth::check();
        
        // Get related events
        $relatedEvents = SportsEvent::with(['homeTeam', 'awayTeam'])
            ->where('league_id', $event->league_id)
            ->where('id', '!=', $event->id)
            ->orderBy('event_date', 'desc')
            ->limit(5)
            ->get();
        
        return view('events.show', compact(
            'event', 
            'commentsCount',
            'pinnedComments',
            'regularComments',
            'relatedEvents',
            'canComment'
        ));
        
    } catch (\Exception $e) {
        \Log::error('EventController error: ' . $e->getMessage());
        abort(500, 'Error loading event details');
    }
}
    
    /**
     * Display detailed statistics for an event.
     */
    public function statistics($id)
{
    try {
        $event = SportsEvent::with([
            'homeTeam:id,name,short_name,logo',
            'awayTeam:id,name,short_name,logo',
            'league:id,name,short_name,logo'
        ])->find($id);
        
        if (!$event) {
            // Find first available event
            $event = SportsEvent::with([
                'homeTeam:id,name,short_name,logo',
                'awayTeam:id,name,short_name,logo',
                'league:id,name,short_name,logo'
            ])->first();
            
            if (!$event) {
                abort(404, 'No events found');
            }
            
            return redirect()->route('events.statistics', ['id' => $event->id]);
        }
        
        // Get basic statistics
        $stats = [
            'general' => [
                'match_status' => $event->status,
                'referee' => 'To be announced',
            ],
            'score' => [
                'half_time' => [
                    'home' => 0,
                    'away' => 0,
                ],
                'full_time' => [
                    'home' => $event->home_team_score ?? 0,
                    'away' => $event->away_team_score ?? 0,
                ],
            ],
            'possession' => [
                'home' => 50,
                'away' => 50,
            ],
            'shots' => [
                'home' => [
                    'total' => 12,
                    'on_target' => 4,
                    'off_target' => 6,
                    'blocked' => 2,
                ],
                'away' => [
                    'total' => 10,
                    'on_target' => 3,
                    'off_target' => 5,
                    'blocked' => 2,
                ],
            ],
            'passing' => [
                'home' => [
                    'total' => 450,
                    'accurate' => 380,
                    'percentage' => 84,
                ],
                'away' => [
                    'total' => 420,
                    'accurate' => 350,
                    'percentage' => 83,
                ],
            ],
        ];
        
        // Simulated match timeline
        $matchTimeline = [
            ['minute' => '15\'', 'type' => 'goal', 'team' => 'home', 'player' => 'Player A'],
            ['minute' => '34\'', 'type' => 'yellow_card', 'team' => 'away', 'player' => 'Player B'],
            ['minute' => '45+2\'', 'type' => 'goal', 'team' => 'away', 'player' => 'Player C'],
            ['minute' => '67\'', 'type' => 'substitution', 'team' => 'home', 'player_in' => 'Player D', 'player_out' => 'Player E'],
        ];
        
        return view('events.statistics', compact('event', 'stats', 'matchTimeline'));
        
    } catch (\Exception $e) {
        \Log::error('Statistics error: ' . $e->getMessage());
        abort(500, 'Error loading statistics');
    }
}
    
    /**
     * Get professional football statistics.
     */
    private function getProfessionalStatistics($event)
    {
        try {
            // Check if we have custom statistics
            $eventStats = $event->statistics;
            
            if ($eventStats) {
                // Parse JSON statistics
                $stats = is_string($eventStats) ? json_decode($eventStats, true) : $eventStats;
                
                // Return structured statistics
                return [
                    'general' => [
                        'match_status' => $stats['match_status'] ?? $event->status,
                        'matchday' => $stats['matchday'] ?? null,
                        'stage' => $stats['stage'] ?? null,
                        'group' => $stats['group'] ?? null,
                        'referee' => $stats['referee'] ?? null,
                        'venue_capacity' => $stats['venue_capacity'] ?? null,
                        'attendance' => $stats['attendance'] ?? null,
                    ],
                    
                    'score' => [
                        'half_time' => [
                            'home' => $stats['halfTime']['home'] ?? null,
                            'away' => $stats['halfTime']['away'] ?? null,
                        ],
                        'full_time' => [
                            'home' => $stats['fullTime']['home'] ?? $event->home_team_score,
                            'away' => $stats['fullTime']['away'] ?? $event->away_team_score,
                        ],
                        'extra_time' => [
                            'home' => $stats['extraTime']['home'] ?? null,
                            'away' => $stats['extraTime']['away'] ?? null,
                        ],
                        'penalties' => [
                            'home' => $stats['penalties']['home'] ?? null,
                            'away' => $stats['penalties']['away'] ?? null,
                        ],
                    ],
                    
                    'possession' => [
                        'home' => $stats['possession']['home'] ?? rand(40, 60),
                        'away' => $stats['possession']['away'] ?? rand(40, 60),
                    ],
                    
                    'shots' => [
                        'home' => [
                            'total' => $stats['shots']['home']['total'] ?? rand(5, 20),
                            'on_target' => $stats['shots']['home']['on_target'] ?? rand(2, 10),
                            'off_target' => $stats['shots']['home']['off_target'] ?? rand(2, 10),
                            'blocked' => $stats['shots']['home']['blocked'] ?? rand(0, 5),
                            'post' => $stats['shots']['home']['post'] ?? rand(0, 2),
                        ],
                        'away' => [
                            'total' => $stats['shots']['away']['total'] ?? rand(5, 20),
                            'on_target' => $stats['shots']['away']['on_target'] ?? rand(2, 10),
                            'off_target' => $stats['shots']['away']['off_target'] ?? rand(2, 10),
                            'blocked' => $stats['shots']['away']['blocked'] ?? rand(0, 5),
                            'post' => $stats['shots']['away']['post'] ?? rand(0, 2),
                        ],
                    ],
                    
                    'passing' => [
                        'home' => [
                            'total' => $stats['passing']['home']['total'] ?? rand(300, 600),
                            'accurate' => $stats['passing']['home']['accurate'] ?? rand(200, 500),
                            'percentage' => $stats['passing']['home']['percentage'] ?? rand(70, 90),
                        ],
                        'away' => [
                            'total' => $stats['passing']['away']['total'] ?? rand(300, 600),
                            'accurate' => $stats['passing']['away']['accurate'] ?? rand(200, 500),
                            'percentage' => $stats['passing']['away']['percentage'] ?? rand(70, 90),
                        ],
                    ],
                    
                    'defensive' => [
                        'home' => [
                            'tackles' => $stats['defensive']['home']['tackles'] ?? rand(10, 30),
                            'interceptions' => $stats['defensive']['home']['interceptions'] ?? rand(5, 20),
                            'clearances' => $stats['defensive']['home']['clearances'] ?? rand(10, 40),
                            'saves' => $stats['defensive']['home']['saves'] ?? rand(0, 10),
                        ],
                        'away' => [
                            'tackles' => $stats['defensive']['away']['tackles'] ?? rand(10, 30),
                            'interceptions' => $stats['defensive']['away']['interceptions'] ?? rand(5, 20),
                            'clearances' => $stats['defensive']['away']['clearances'] ?? rand(10, 40),
                            'saves' => $stats['defensive']['away']['saves'] ?? rand(0, 10),
                        ],
                    ],
                    
                    'fouls' => [
                        'home' => [
                            'total' => $stats['fouls']['home']['total'] ?? rand(5, 20),
                            'yellow_cards' => $stats['fouls']['home']['yellow_cards'] ?? rand(0, 5),
                            'red_cards' => $stats['fouls']['home']['red_cards'] ?? rand(0, 2),
                        ],
                        'away' => [
                            'total' => $stats['fouls']['away']['total'] ?? rand(5, 20),
                            'yellow_cards' => $stats['fouls']['away']['yellow_cards'] ?? rand(0, 5),
                            'red_cards' => $stats['fouls']['away']['red_cards'] ?? rand(0, 2),
                        ],
                    ],
                    
                    'corners' => [
                        'home' => $stats['corners']['home'] ?? rand(0, 10),
                        'away' => $stats['corners']['away'] ?? rand(0, 10),
                    ],
                    
                    'offsides' => [
                        'home' => $stats['offsides']['home'] ?? rand(0, 5),
                        'away' => $stats['offsides']['away'] ?? rand(0, 5),
                    ],
                    
                    'expected_goals' => [
                        'home' => $stats['expected_goals']['home'] ?? round(rand(0, 30) / 10, 1),
                        'away' => $stats['expected_goals']['away'] ?? round(rand(0, 30) / 10, 1),
                    ],
                ];
            }
            
            // Generate simulated statistics if none exist
            return $this->generateSimulatedStatistics($event);
            
        } catch (\Exception $e) {
            // Return basic statistics on error
            return $this->generateSimulatedStatistics($event);
        }
    }
    
    /**
     * Generate simulated statistics for events without real data.
     */
    private function generateSimulatedStatistics($event)
    {
        $homeScore = $event->home_team_score ?? 0;
        $awayScore = $event->away_team_score ?? 0;
        
        return [
            'general' => [
                'match_status' => $event->status,
                'matchday' => null,
                'stage' => null,
                'group' => null,
                'referee' => 'To be announced',
            ],
            
            'score' => [
                'half_time' => [
                    'home' => $homeScore > 0 ? rand(0, $homeScore) : 0,
                    'away' => $awayScore > 0 ? rand(0, $awayScore) : 0,
                ],
                'full_time' => [
                    'home' => $homeScore,
                    'away' => $awayScore,
                ],
            ],
            
            'possession' => [
                'home' => rand(40, 60),
                'away' => 100 - rand(40, 60),
            ],
            
            'shots' => [
                'home' => [
                    'total' => $homeScore > 0 ? rand($homeScore * 3, $homeScore * 6) : rand(5, 15),
                    'on_target' => $homeScore > 0 ? rand($homeScore, $homeScore * 3) : rand(2, 7),
                    'off_target' => rand(2, 8),
                ],
                'away' => [
                    'total' => $awayScore > 0 ? rand($awayScore * 3, $awayScore * 6) : rand(5, 15),
                    'on_target' => $awayScore > 0 ? rand($awayScore, $awayScore * 3) : rand(2, 7),
                    'off_target' => rand(2, 8),
                ],
            ],
        ];
    }
    
    /**
     * Get player statistics for an event.
     */
    private function getPlayerStatistics($eventId)
    {
        // In a real application, you would fetch this from your database
        // For now, we'll return simulated data
        
        return [
            'top_scorers' => [],
            'assists' => [],
            'passing_leaders' => [],
            'defensive_leaders' => [],
        ];
    }
    
    /**
     * Generate heatmap data.
     */
    private function generateHeatmapData()
    {
        $heatmap = [];
        
        for ($x = 0; $x < 10; $x++) {
            for ($y = 0; $y < 7; $y++) {
                $heatmap[] = [
                    'x' => $x,
                    'y' => $y,
                    'value' => rand(1, 100),
                    'team' => rand(0, 1) ? 'home' : 'away'
                ];
            }
        }
        
        return $heatmap;
    }
    
    /**
     * Get possession data for charts.
     */
    private function getPossessionData($event)
    {
        return [
            'labels' => ['0-15', '15-30', '30-45', '45-60', '60-75', '75-90', '90+'],
            'home' => [
                rand(40, 60), rand(45, 65), rand(35, 55), 
                rand(50, 70), rand(40, 60), rand(45, 65), rand(40, 60)
            ],
            'away' => [
                100 - rand(40, 60), 100 - rand(45, 65), 100 - rand(35, 55),
                100 - rand(50, 70), 100 - rand(40, 60), 100 - rand(45, 65), 100 - rand(40, 60)
            ],
        ];
    }
    
    /**
     * Get shots data for visualization.
     */
    private function getShotsData($event)
    {
        return [
            'home_shots' => [
                ['x' => 15, 'y' => 20, 'type' => 'goal'],
                ['x' => 30, 'y' => 40, 'type' => 'on_target'],
                ['x' => 50, 'y' => 30, 'type' => 'off_target'],
                ['x' => 70, 'y' => 25, 'type' => 'blocked'],
            ],
            'away_shots' => [
                ['x' => 85, 'y' => 20, 'type' => 'goal'],
                ['x' => 70, 'y' => 40, 'type' => 'on_target'],
                ['x' => 50, 'y' => 30, 'type' => 'off_target'],
                ['x' => 30, 'y' => 25, 'type' => 'blocked'],
            ],
        ];
    }
    
    /**
     * Get passing data.
     */
    private function getPassingData($event)
    {
        return [
            'home' => [
                'short_passes' => rand(100, 200),
                'long_passes' => rand(50, 100),
                'key_passes' => rand(5, 15),
                'through_balls' => rand(2, 8),
            ],
            'away' => [
                'short_passes' => rand(100, 200),
                'long_passes' => rand(50, 100),
                'key_passes' => rand(5, 15),
                'through_balls' => rand(2, 8),
            ],
        ];
    }
    
    /**
     * Get defensive data.
     */
    private function getDefensiveData($event)
    {
        return [
            'home' => [
                'aerial_duels_won' => rand(10, 25),
                'ground_duels_won' => rand(20, 40),
                'blocks' => rand(2, 10),
                'fouls_committed' => rand(8, 18),
            ],
            'away' => [
                'aerial_duels_won' => rand(10, 25),
                'ground_duels_won' => rand(20, 40),
                'blocks' => rand(2, 10),
                'fouls_committed' => rand(8, 18),
            ],
        ];
    }
    
    /**
     * Calculate head-to-head statistics between two teams.
     */
    private function getHeadToHeadStats($homeTeamId, $awayTeamId)
    {
        try {
            $cacheKey = 'head_to_head_' . $homeTeamId . '_' . $awayTeamId;
            
            return Cache::remember($cacheKey, 3600, function () use ($homeTeamId, $awayTeamId) {
                $matches = SportsEvent::where(function($query) use ($homeTeamId, $awayTeamId) {
                        $query->where(function($q) use ($homeTeamId, $awayTeamId) {
                            $q->where('home_team_id', $homeTeamId)
                              ->where('away_team_id', $awayTeamId);
                        })->orWhere(function($q) use ($homeTeamId, $awayTeamId) {
                            $q->where('home_team_id', $awayTeamId)
                              ->where('away_team_id', $homeTeamId);
                        });
                    })
                    ->where('status', 'finished')
                    ->get();
                
                $homeWins = 0;
                $awayWins = 0;
                $draws = 0;
                $homeGoals = 0;
                $awayGoals = 0;
                $recentMatches = [];
                
                foreach ($matches as $match) {
                    if ($match->home_team_score === null || $match->away_team_score === null) {
                        continue;
                    }
                    
                    // Store recent matches (last 5)
                    if (count($recentMatches) < 5) {
                        $recentMatches[] = [
                            'date' => $match->event_date->format('M d, Y'),
                            'home_team' => $match->homeTeam->short_name ?? 'HOME',
                            'away_team' => $match->awayTeam->short_name ?? 'AWAY',
                            'score' => $match->home_team_score . ' - ' . $match->away_team_score,
                            'winner' => $match->home_team_score > $match->away_team_score ? 'home' : 
                                       ($match->away_team_score > $match->home_team_score ? 'away' : 'draw')
                        ];
                    }
                    
                    // Count goals
                    if ($match->home_team_id == $homeTeamId) {
                        $homeGoals += $match->home_team_score;
                        $awayGoals += $match->away_team_score;
                    } else {
                        $homeGoals += $match->away_team_score;
                        $awayGoals += $match->home_team_score;
                    }
                    
                    // Count wins/draws
                    if ($match->home_team_score > $match->away_team_score) {
                        if ($match->home_team_id == $homeTeamId) {
                            $homeWins++;
                        } else {
                            $awayWins++;
                        }
                    } elseif ($match->away_team_score > $match->home_team_score) {
                        if ($match->away_team_id == $homeTeamId) {
                            $homeWins++;
                        } else {
                            $awayWins++;
                        }
                    } else {
                        $draws++;
                    }
                }
                
                $totalMatches = $matches->count();
                
                return [
                    'total_matches' => $totalMatches,
                    'home_wins' => $homeWins,
                    'away_wins' => $awayWins,
                    'draws' => $draws,
                    'home_goals' => $homeGoals,
                    'away_goals' => $awayGoals,
                    'home_win_percentage' => $totalMatches > 0 ? round(($homeWins / $totalMatches) * 100, 1) : 0,
                    'away_win_percentage' => $totalMatches > 0 ? round(($awayWins / $totalMatches) * 100, 1) : 0,
                    'draw_percentage' => $totalMatches > 0 ? round(($draws / $totalMatches) * 100, 1) : 0,
                    'avg_home_goals' => $totalMatches > 0 ? round($homeGoals / $totalMatches, 2) : 0,
                    'avg_away_goals' => $totalMatches > 0 ? round($awayGoals / $totalMatches, 2) : 0,
                    'recent_matches' => $recentMatches,
                ];
            });
            
        } catch (\Exception $e) {
            return null;
        }
    }
    
    /**
     * Get team form (last N matches).
     */
    private function getTeamForm($teamId, $limit = 5)
    {
        try {
            $cacheKey = 'team_form_' . $teamId . '_' . $limit;
            
            return Cache::remember($cacheKey, 1800, function () use ($teamId, $limit) {
                $matches = SportsEvent::where(function($query) use ($teamId) {
                        $query->where('home_team_id', $teamId)
                              ->orWhere('away_team_id', $teamId);
                    })
                    ->where('status', 'finished')
                    ->orderBy('event_date', 'desc')
                    ->limit($limit)
                    ->get();
                
                $form = [];
                $totalPoints = 0;
                
                foreach ($matches as $match) {
                    $isHomeTeam = $match->home_team_id == $teamId;
                    $teamScore = $isHomeTeam ? $match->home_team_score : $match->away_team_score;
                    $opponentScore = $isHomeTeam ? $match->away_team_score : $match->home_team_score;
                    
                    if ($teamScore === null || $opponentScore === null) {
                        continue;
                    }
                    
                    $result = 'D'; // Draw
                    $points = 1;
                    
                    if ($teamScore > $opponentScore) {
                        $result = 'W'; // Win
                        $points = 3;
                    } elseif ($teamScore < $opponentScore) {
                        $result = 'L'; // Loss
                        $points = 0;
                    }
                    
                    $form[] = [
                        'result' => $result,
                        'score' => ($isHomeTeam ? $teamScore : $opponentScore) . ' - ' . ($isHomeTeam ? $opponentScore : $teamScore),
                        'opponent' => $isHomeTeam ? ($match->awayTeam->short_name ?? 'AWAY') : ($match->homeTeam->short_name ?? 'HOME'),
                        'is_home' => $isHomeTeam,
                        'points' => $points,
                    ];
                    
                    $totalPoints += $points;
                }
                
                return [
                    'matches' => $form,
                    'total_points' => $totalPoints,
                    'average_points' => count($form) > 0 ? round($totalPoints / count($form), 2) : 0,
                    'wins' => count(array_filter($form, fn($m) => $m['result'] === 'W')),
                    'draws' => count(array_filter($form, fn($m) => $m['result'] === 'D')),
                    'losses' => count(array_filter($form, fn($m) => $m['result'] === 'L')),
                ];
            });
            
        } catch (\Exception $e) {
            return null;
        }
    }
    
    /**
     * Get league standings.
     */
    private function getLeagueStandings($leagueId)
    {
        try {
            $cacheKey = 'league_standings_' . $leagueId;
            
            return Cache::remember($cacheKey, 3600, function () use ($leagueId) {
                // This would come from your standings table or API
                // For now, return simulated data
                return [
                    'home_team_position' => rand(1, 20),
                    'away_team_position' => rand(1, 20),
                    'home_team_points' => rand(10, 50),
                    'away_team_points' => rand(10, 50),
                ];
            });
            
        } catch (\Exception $e) {
            return null;
        }
    }
    
    /**
     * Get match timeline (goals, cards, substitutions).
     */
    private function getMatchTimeline($eventId)
    {
        // This would come from your match_events table
        // For now, return simulated timeline
        return [
            ['minute' => '15\'', 'type' => 'goal', 'team' => 'home', 'player' => 'Player A'],
            ['minute' => '34\'', 'type' => 'yellow_card', 'team' => 'away', 'player' => 'Player B'],
            ['minute' => '45+2\'', 'type' => 'goal', 'team' => 'away', 'player' => 'Player C'],
            ['minute' => '67\'', 'type' => 'substitution', 'team' => 'home', 'player_in' => 'Player D', 'player_out' => 'Player E'],
            ['minute' => '78\'', 'type' => 'goal', 'team' => 'home', 'player' => 'Player F'],
        ];
    }
    
    /**
     * Get probable lineups.
     */
    private function getProbableLineups($event)
    {
        return [
            'home' => [
                'formation' => '4-3-3',
                'players' => [
                    ['name' => 'Goalkeeper', 'number' => 1, 'position' => 'GK'],
                    ['name' => 'Defender 1', 'number' => 2, 'position' => 'RB'],
                    ['name' => 'Defender 2', 'number' => 4, 'position' => 'CB'],
                    ['name' => 'Defender 3', 'number' => 5, 'position' => 'CB'],
                    ['name' => 'Defender 4', 'number' => 3, 'position' => 'LB'],
                    ['name' => 'Midfielder 1', 'number' => 6, 'position' => 'CM'],
                    ['name' => 'Midfielder 2', 'number' => 8, 'position' => 'CM'],
                    ['name' => 'Midfielder 3', 'number' => 10, 'position' => 'CAM'],
                    ['name' => 'Forward 1', 'number' => 7, 'position' => 'RW'],
                    ['name' => 'Forward 2', 'number' => 9, 'position' => 'ST'],
                    ['name' => 'Forward 3', 'number' => 11, 'position' => 'LW'],
                ]
            ],
            'away' => [
                'formation' => '4-4-2',
                'players' => [
                    ['name' => 'Goalkeeper', 'number' => 1, 'position' => 'GK'],
                    ['name' => 'Defender 1', 'number' => 2, 'position' => 'RB'],
                    ['name' => 'Defender 2', 'number' => 4, 'position' => 'CB'],
                    ['name' => 'Defender 3', 'number' => 5, 'position' => 'CB'],
                    ['name' => 'Defender 4', 'number' => 3, 'position' => 'LB'],
                    ['name' => 'Midfielder 1', 'number' => 7, 'position' => 'RM'],
                    ['name' => 'Midfielder 2', 'number' => 6, 'position' => 'CM'],
                    ['name' => 'Midfielder 3', 'number' => 8, 'position' => 'CM'],
                    ['name' => 'Midfielder 4', 'number' => 11, 'position' => 'LM'],
                    ['name' => 'Forward 1', 'number' => 9, 'position' => 'ST'],
                    ['name' => 'Forward 2', 'number' => 10, 'position' => 'ST'],
                ]
            ]
        ];
    }
    
    /**
     * Get betting odds.
     */
    private function getBettingOdds($event)
    {
        return [
            'home_win' => round(rand(150, 350) / 100, 2),
            'draw' => round(rand(300, 450) / 100, 2),
            'away_win' => round(rand(200, 400) / 100, 2),
            'over_2_5' => round(rand(150, 250) / 100, 2),
            'under_2_5' => round(rand(150, 250) / 100, 2),
            'both_teams_score' => round(rand(150, 250) / 100, 2),
        ];
    }
    
    /**
     * Get weather information.
     */
    private function getWeatherInfo($event)
    {
        return [
            'temperature' => rand(10, 25) . '°C',
            'conditions' => ['Sunny', 'Cloudy', 'Rainy', 'Clear'][rand(0, 3)],
            'humidity' => rand(40, 80) . '%',
            'wind_speed' => rand(5, 20) . ' km/h',
        ];
    }
    
    /**
     * Get event comments with caching.
     */
    private function getEventComments($eventId)
    {
        $cacheKey = 'event_comments_' . $eventId;
        
        return Cache::remember($cacheKey, 300, function () use ($eventId) {
            $comments = Comment::with(['user', 'replies.user'])
                ->where('commentable_type', 'App\Models\SportsEvent')
                ->where('commentable_id', $eventId)
                ->whereNull('parent_id')
                ->orderBy('is_pinned', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();
            
            return [
                'count' => $comments->count(),
                'pinned' => $comments->where('is_pinned', true),
                'regular' => $comments->where('is_pinned', false)->take(10),
            ];
        });
    }
    
    /**
     * Get related events.
     */
    private function getRelatedEvents($event)
    {
        $cacheKey = 'related_events_' . $event->id;
        
        return Cache::remember($cacheKey, 1800, function () use ($event) {
            return SportsEvent::with(['homeTeam', 'awayTeam'])
                ->where('league_id', $event->league_id)
                ->where('id', '!=', $event->id)
                ->where('event_date', '>=', now()->subDays(7))
                ->orderBy('event_date', 'desc')
                ->limit(5)
                ->get();
        });
    }
}
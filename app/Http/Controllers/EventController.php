<?php

namespace App\Http\Controllers;

use App\Models\SportsEvent;
use App\Models\Comment;
use App\Models\Team;
use App\Models\League;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EventController extends Controller
{
    /**
     * Display the specified event/match.
     */
    public function show($id)
    {
        try {
            // Find the event with ALL necessary relationships loaded
            $event = SportsEvent::with([
                'homeTeam', 
                'awayTeam', 
                'league'
            ])->findOrFail($id);
            
            // If relationships aren't loaded, load them manually
            if (!$event->relationLoaded('homeTeam') || !$event->homeTeam) {
                $event->homeTeam = Team::find($event->home_team_id);
            }
            
            if (!$event->relationLoaded('awayTeam') || !$event->awayTeam) {
                $event->awayTeam = Team::find($event->away_team_id);
            }
            
            if (!$event->relationLoaded('league') || !$event->league) {
                $event->league = League::find($event->league_id);
            }
            
            // Load comments separately to avoid N+1 issues
            $comments = Comment::with('user')
                ->where('commentable_type', 'App\Models\SportsEvent')
                ->where('commentable_id', $event->id)
                ->whereNull('parent_id')
                ->orderBy('created_at', 'desc')
                ->get();
            
            $commentsCount = $comments->count();
            $pinnedComments = $comments->where('is_pinned', true);
            $regularComments = $comments->where('is_pinned', false)->take(10);
            
            // Get related events (same league, recent)
            $relatedEvents = SportsEvent::with(['homeTeam', 'awayTeam'])
                ->where('league_id', $event->league_id)
                ->where('id', '!=', $event->id)
                ->where('event_date', '>=', now()->subDays(7))
                ->orderBy('event_date', 'desc')
                ->limit(5)
                ->get();
            
            // Get head-to-head stats if both teams exist
            $headToHead = null;
            if ($event->homeTeam && $event->awayTeam) {
                $headToHead = $this->getHeadToHeadStats(
                    $event->home_team_id, 
                    $event->away_team_id
                );
            }
            
            // Check if user is logged in for comment form
            $canComment = Auth::check();
            
            return view('events.show', compact(
                'event', 
                'commentsCount',
                'pinnedComments',
                'regularComments',
                'relatedEvents', 
                'headToHead',
                'canComment'
            ));
            
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            abort(404, 'Event not found');
        }
    }
    
    /**
     * Calculate head-to-head statistics between two teams.
     */
    private function getHeadToHeadStats($homeTeamId, $awayTeamId)
    {
        try {
            $matches = SportsEvent::where(function($query) use ($homeTeamId, $awayTeamId) {
                    $query->where(function($q) use ($homeTeamId, $awayTeamId) {
                        $q->where('home_team_id', $homeTeamId)
                          ->where('away_team_id', $awayTeamId);
                    })->orWhere(function($q) use ($homeTeamId, $awayTeamId) {
                        $q->where('home_team_id', $awayTeamId)
                          ->where('away_team_id', $homeTeamId);
                    });
                })
                ->where('status', 'completed')
                ->get();
            
            $homeWins = 0;
            $awayWins = 0;
            $draws = 0;
            $homeGoals = 0;
            $awayGoals = 0;
            
            foreach ($matches as $match) {
                if ($match->home_team_score === null || $match->away_team_score === null) {
                    continue;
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
            
            return [
                'total_matches' => $matches->count(),
                'home_wins' => $homeWins,
                'away_wins' => $awayWins,
                'draws' => $draws,
                'home_goals' => $homeGoals,
                'away_goals' => $awayGoals,
            ];
        } catch (\Exception $e) {
            return null;
        }
    }
}
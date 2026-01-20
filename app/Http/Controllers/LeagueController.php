<?php

namespace App\Http\Controllers;

use App\Models\League;
use App\Models\Team;
use App\Models\Event;
use Illuminate\Http\Request;

class LeagueController extends Controller
{
    public function index()
    {
        $leagues = League::where('is_active', true)
            ->orderBy('sport_type')
            ->orderBy('name')
            ->get()
            ->groupBy('sport_type');
        
        return view('leagues.index', compact('leagues'));
    }
    
    public function show($id)
    {
        $league = League::findOrFail($id);
        
        // Get teams in this league
        $teams = Team::where('league_id', $id)
            ->orderBy('name')
            ->get();
        
        // Get upcoming matches
        $upcomingEvents = Event::with(['homeTeam', 'awayTeam'])
            ->where('league_id', $id)
            ->where('status', 'scheduled')
            ->where('event_date', '>', now())
            ->orderBy('event_date', 'asc')
            ->limit(10)
            ->get();
        
        // Get recent matches
        $recentEvents = Event::with(['homeTeam', 'awayTeam'])
            ->where('league_id', $id)
            ->where('status', 'completed')
            ->orderBy('event_date', 'desc')
            ->limit(10)
            ->get();
        
        return view('leagues.show', compact('league', 'teams', 'upcomingEvents', 'recentEvents'));
    }
    
    public function showBySlug($slug)
    {
        $league = League::where('slug', $slug)
            ->firstOrFail();
        
        return $this->show($league->id);
    }
    
    public function standings($id)
    {
        $league = League::findOrFail($id);
        $teams = Team::where('league_id', $id)->get();
        
        $standings = [];
        foreach ($teams as $team) {
            $stats = app(TeamController::class)->calculateTeamStats($team);
            $standings[] = [
                'team' => $team,
                'stats' => $stats
            ];
        }
        
        // Sort by points, then goal difference, then goals for
        usort($standings, function($a, $b) {
            if ($b['stats']['points'] !== $a['stats']['points']) {
                return $b['stats']['points'] - $a['stats']['points'];
            }
            if ($b['stats']['goal_difference'] !== $a['stats']['goal_difference']) {
                return $b['stats']['goal_difference'] - $a['stats']['goal_difference'];
            }
            return $b['stats']['goals_for'] - $a['stats']['goals_for'];
        });
        
        return view('leagues.standings', compact('league', 'standings'));
    }
    
    public function schedule($id)
    {
        $league = League::findOrFail($id);
        
        $events = Event::with(['homeTeam', 'awayTeam'])
            ->where('league_id', $id)
            ->orderBy('event_date', 'asc')
            ->paginate(30);
        
        return view('leagues.schedule', compact('league', 'events'));
    }
}
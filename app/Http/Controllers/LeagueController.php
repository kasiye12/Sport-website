<?php

namespace App\Http\Controllers;

use App\Models\League;
use App\Models\SportsEvent;
use App\Models\Team;
use Illuminate\Http\Request;
use Carbon\Carbon;

class LeagueController extends Controller
{
    public function index()
    {
        // Get all active leagues with pagination
        $leagues = League::where('is_active', true)
            ->orderBy('sport_type')
            ->orderBy('name')
            ->paginate(12);
        
        // Get total count for stats (not using paginator's total)
        $totalLeagues = League::where('is_active', true)->count();
        $totalFootballLeagues = League::where('is_active', true)
            ->where('sport_type', 'soccer')
            ->count();
        $totalLiveMatches = SportsEvent::where('status', 'live')->count();
        $totalTeams = Team::count();
        
        return view('leagues.index', compact(
            'leagues', 
            'totalLeagues',
            'totalFootballLeagues',
            'totalLiveMatches',
            'totalTeams'
        ));
    }
    
     public function show($id)
    {
        // Change 'events' to 'sportsEvents' here
        $league = League::with(['teams', 'sportsEvents' => function($query) {
            $query->where('event_date', '>=', Carbon::now()->subDays(7))
                  ->orderBy('event_date');
        }])->findOrFail($id);
        
        // Change events() to sportsEvents() here
        $upcomingEvents = $league->sportsEvents()
            ->where('status', 'scheduled')
            ->where('event_date', '>=', Carbon::now())
            ->with(['homeTeam', 'awayTeam'])
            ->orderBy('event_date')
            ->take(5)
            ->get();
            
        // Change events() to sportsEvents() here
        $recentEvents = $league->sportsEvents()
            ->where('status', 'finished')
            ->with(['homeTeam', 'awayTeam'])
            ->orderBy('event_date', 'desc')
            ->take(5)
            ->get();
        
        return view('leagues.show', compact('league', 'upcomingEvents', 'recentEvents'));
    }
    
    public function standings($id)
    {
        $league = League::findOrFail($id);
        
        // Get standings from cache or API
        $standings = cache()->remember("standings_{$league->external_id}", 3600, function() use ($league) {
            // You would fetch from API here
            return null;
        });
        
        return view('leagues.standings', compact('league', 'standings'));
    }
    
    public function schedule($id)
    {
        $league = League::findOrFail($id);
        
        $events = SportsEvent::where('league_id', $league->id)
            ->where('event_date', '>=', Carbon::now()->subDays(1))
            ->with(['homeTeam', 'awayTeam'])
            ->orderBy('event_date')
            ->paginate(20);
        
        return view('leagues.schedule', compact('league', 'events'));
    }
    
    public function teams($id)
    {
        $league = League::findOrFail($id);
        
        $teams = Team::where('league_id', $league->id)
            ->orderBy('name')
            ->paginate(20);
        
        return view('leagues.teams', compact('league', 'teams'));
    }
}
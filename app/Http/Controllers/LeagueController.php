<?php

namespace App\Http\Controllers;

use App\Models\League;
use Illuminate\Http\Request;

class LeagueController extends Controller
{
    public function index()
    {
        $leagues = League::withCount('teams')->paginate(20);
        return view('leagues.index', compact('leagues'));
    }

    public function show($id)
    {
        $league = League::with(['teams', 'sportsEvents'])->findOrFail($id);
        $upcomingEvents = $league->sportsEvents()
            ->where('status', 'scheduled')
            ->where('event_date', '>=', now())
            ->orderBy('event_date')
            ->take(10)
            ->get();
            
        return view('leagues.show', compact('league', 'upcomingEvents'));
    }
}
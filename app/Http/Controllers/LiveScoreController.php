<?php

namespace App\Http\Controllers;

use App\Models\SportsEvent;
use App\Models\League;
use Illuminate\Http\Request;
use Carbon\Carbon;

class LiveScoreController extends Controller
{
    public function todayMatches()
    {
        $today = Carbon::today();
        $tomorrow = Carbon::tomorrow();

        $matches = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->whereBetween('event_date', [$today, $tomorrow])
            ->orderBy('event_date')
            ->get();

        // Group matches by date
        $groupedMatches = $matches->groupBy(function($match) {
            return Carbon::parse($match->event_date)->format('Y-m-d');
        })->map(function($dateMatches, $date) {
            return [
                'date' => $date,
                'matches' => $dateMatches
            ];
        });

        return view('matches.today', [
            'matches' => $groupedMatches
        ]);
    }
    
    public function leagueMatches($leagueSlug)
    {
        $league = League::where('slug', $leagueSlug)->firstOrFail();
        
        $matches = SportsEvent::with(['homeTeam', 'awayTeam'])
            ->where('league_id', $league->id)
            ->where('event_date', '>=', Carbon::now()->subDays(1))
            ->orderBy('event_date')
            ->paginate(20);
        
        return view('matches.league', compact('league', 'matches'));
    }
    
    public function matchDetails($id)
    {
        $match = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->findOrFail($id);
        
        return view('matches.details', compact('match'));
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\League;
use App\Models\Event;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    public function index(Request $request)
    {
        $query = Team::with(['league'])
            ->orderBy('name', 'asc');
        
        // Filter by league
        if ($request->has('league')) {
            $query->where('league_id', $request->league);
        }
        
        // Filter by sport type
        if ($request->has('sport_type')) {
            $query->whereHas('league', function($q) use ($request) {
                $q->where('sport_type', $request->sport_type);
            });
        }
        
        $teams = $query->paginate(24);
        $leagues = League::where('is_active', true)->get();
        
        return view('teams.index', compact('teams', 'leagues'));
    }
    
    public function show($id)
    {
        $team = Team::with(['league'])
            ->findOrFail($id);
        
        // Get recent matches
        $recentMatches = Event::where(function($query) use ($id) {
                $query->where('home_team_id', $id)
                      ->orWhere('away_team_id', $id);
            })
            ->where('status', 'completed')
            ->orderBy('event_date', 'desc')
            ->limit(10)
            ->get();
        
        // Get upcoming matches
        $upcomingMatches = Event::where(function($query) use ($id) {
                $query->where('home_team_id', $id)
                      ->orWhere('away_team_id', $id);
            })
            ->where('status', 'scheduled')
            ->orderBy('event_date', 'asc')
            ->limit(5)
            ->get();
        
        // Calculate team stats
        $stats = $this->calculateTeamStats($team);
        
        return view('teams.show', compact('team', 'recentMatches', 'upcomingMatches', 'stats'));
    }
    
    public function showBySlug($slug)
    {
        $team = Team::with(['league'])
            ->where('slug', $slug)
            ->firstOrFail();
        
        return $this->show($team->id);
    }
    
    public function schedule($id)
    {
        $team = Team::findOrFail($id);
        
        $schedule = Event::where(function($query) use ($id) {
                $query->where('home_team_id', $id)
                      ->orWhere('away_team_id', $id);
            })
            ->orderBy('event_date', 'asc')
            ->paginate(20);
        
        return view('teams.schedule', compact('team', 'schedule'));
    }
    
    public function roster($id)
    {
        $team = Team::findOrFail($id);
        
        // This would typically come from a Player model
        $roster = [
            'coach' => 'Sample Coach ' . rand(1, 10),
            'players' => $this->generateSamplePlayers()
        ];
        
        return view('teams.roster', compact('team', 'roster'));
    }
    
    private function calculateTeamStats($team)
    {
        $matches = Event::where(function($query) use ($team) {
                $query->where('home_team_id', $team->id)
                      ->orWhere('away_team_id', $team->id);
            })
            ->where('status', 'completed')
            ->get();
        
        $wins = 0;
        $losses = 0;
        $draws = 0;
        $goalsFor = 0;
        $goalsAgainst = 0;
        
        foreach ($matches as $match) {
            if ($match->home_team_id == $team->id) {
                $goalsFor += $match->home_team_score;
                $goalsAgainst += $match->away_team_score;
                
                if ($match->home_team_score > $match->away_team_score) {
                    $wins++;
                } elseif ($match->home_team_score < $match->away_team_score) {
                    $losses++;
                } else {
                    $draws++;
                }
            } else {
                $goalsFor += $match->away_team_score;
                $goalsAgainst += $match->home_team_score;
                
                if ($match->away_team_score > $match->home_team_score) {
                    $wins++;
                } elseif ($match->away_team_score < $match->home_team_score) {
                    $losses++;
                } else {
                    $draws++;
                }
            }
        }
        
        $played = $wins + $losses + $draws;
        $points = ($wins * 3) + $draws;
        
        return [
            'played' => $played,
            'wins' => $wins,
            'losses' => $losses,
            'draws' => $draws,
            'goals_for' => $goalsFor,
            'goals_against' => $goalsAgainst,
            'goal_difference' => $goalsFor - $goalsAgainst,
            'points' => $points,
            'win_percentage' => $played > 0 ? round(($wins / $played) * 100, 1) : 0
        ];
    }
    
    private function generateSamplePlayers()
    {
        $positions = ['Goalkeeper', 'Defender', 'Midfielder', 'Forward'];
        
        $players = [];
        for ($i = 1; $i <= 23; $i++) {
            $players[] = [
                'number' => $i,
                'name' => 'Player ' . $i,
                'position' => $positions[array_rand($positions)],
                'nationality' => ['USA', 'England', 'Brazil', 'Spain', 'France'][array_rand([0,1,2,3,4])],
                'age' => rand(18, 35),
                'height' => rand(165, 195) . ' cm',
                'weight' => rand(65, 90) . ' kg',
                'joined' => '20' . rand(18, 23) . '-' . str_pad(rand(1, 12), 2, '0', STR_PAD_LEFT) . '-01'
            ];
        }
        
        return $players;
    }
}
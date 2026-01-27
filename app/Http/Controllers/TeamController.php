<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\League;
use App\Models\Player;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TeamController extends Controller
{
    /**
     * Display a listing of teams
     */
    public function index(Request $request)
    {
        try {
            // Get all teams with eager loading - REMOVE the problematic filter
            $query = Team::with(['league', 'players'])
                ->withCount(['players', 'homeEvents', 'awayEvents'])
                ->where('is_active', true); // Only show active teams

            // REMOVE this filter - it's causing the "No Teams Found" issue
            // ->whereHas('league', function($q) {
            //     $q->where('sport_type', 'soccer');
            // });

            // Apply search filter
            if ($request->has('search') && $request->search) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('short_name', 'like', "%{$search}%")
                      ->orWhere('city', 'like', "%{$search}%")
                      ->orWhere('country', 'like', "%{$search}%")
                      ->orWhere('stadium', 'like', "%{$search}%")
                      ->orWhereHas('league', function($q2) use ($search) {
                          $q2->where('name', 'like', "%{$search}%");
                      });
                });
            }

            // Apply league filter
            if ($request->has('league') && $request->league) {
                $query->where('league_id', $request->league);
            }

            // Apply country filter
            if ($request->has('country') && $request->country) {
                $query->where('country', $request->country);
            }

            // Apply sorting
            $sortBy = $request->get('sort', 'name');
            $sortOrder = $request->get('order', 'asc');
            
            switch ($sortBy) {
                case 'created_at':
                    $query->orderBy('created_at', $sortOrder);
                    break;
                case 'players_count':
                    $query->orderBy('players_count', $sortOrder);
                    break;
                case 'trophies':
                    $query->orderBy('trophies_count', $sortOrder);
                    break;
                default:
                    $query->orderBy('name', $sortOrder);
            }

            // Get paginated results
            $teams = $query->paginate(12)->withQueryString();

            // Get leagues for filter dropdown - REMOVE sport_type filter here too
            $leagues = League::where('is_active', true)
                ->orderBy('name')
                ->get();

            // Get unique countries for filter dropdown
            $countries = Team::select('country')
                ->whereNotNull('country')
                ->where('country', '!=', '')
                ->distinct()
                ->orderBy('country')
                ->pluck('country');

            // Get statistics for the dashboard
            $totalPlayers = Player::count();
            $activeTeamsCount = Team::where('is_active', true)->count();
            
            // Get top league (league with most teams)
            $topLeague = League::withCount(['teams' => function($query) {
                $query->where('is_active', true);
            }])
            ->orderBy('teams_count', 'desc')
            ->first();

            // Get featured teams
            $featuredTeams = Team::with('league')
                ->where('is_active', true)
                ->where(function($q) {
                    $q->where('is_featured', true)
                      ->orWhereHas('league', function($q2) {
                          $q2->whereIn('name', ['Premier League', 'La Liga', 'Serie A']);
                      });
                })
                ->inRandomOrder()
                ->limit(3)
                ->get();

            return view('teams.index', [
                'teams' => $teams,
                'leagues' => $leagues,
                'countries' => $countries,
                'totalPlayers' => $totalPlayers,
                'activeTeamsCount' => $activeTeamsCount,
                'topLeague' => $topLeague,
                'featuredTeams' => $featuredTeams,
                'search' => $request->search ?? '',
                'selectedLeague' => $request->league ?? '',
                'selectedCountry' => $request->country ?? '',
                'selectedSort' => $sortBy,
                'selectedOrder' => $sortOrder
            ]);

        } catch (\Exception $e) {
            \Log::error('TeamController index error: ' . $e->getMessage());
            
            // Return empty results on error
            return view('teams.index', [
                'teams' => Team::where('id', '<', 0)->paginate(12), // Empty paginator
                'leagues' => collect(),
                'countries' => collect(),
                'totalPlayers' => 0,
                'activeTeamsCount' => 0,
                'topLeague' => null,
                'featuredTeams' => collect(),
                'search' => '',
                'selectedLeague' => '',
                'selectedCountry' => '',
                'selectedSort' => 'name',
                'selectedOrder' => 'asc',
                'error' => 'Unable to load teams. Please try again later.'
            ]);
        }
    }

    /**
     * Show the form for creating a new team
     */
    public function create()
    {
        // REMOVE sport_type filter
        $leagues = League::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('teams.create', compact('leagues'));
    }

    /**
     * Store a newly created team
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'short_name' => 'required|string|max:50',
            'league_id' => 'required|exists:leagues,id',
            'city' => 'required|string|max:255',
            'country' => 'required|string|max:255',
            'stadium' => 'required|string|max:255',
            'founded_year' => 'nullable|integer|min:1800|max:' . date('Y'),
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'cover_photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'website' => 'nullable|url',
            'description' => 'nullable|string',
            'trophies_count' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
            'is_featured' => 'boolean'
        ]);

        try {
            // Handle logo upload
            if ($request->hasFile('logo')) {
                $logoPath = $request->file('logo')->store('team-logos', 'public');
                $validated['logo'] = $logoPath;
            }

            // Handle cover photo upload
            if ($request->hasFile('cover_photo')) {
                $coverPath = $request->file('cover_photo')->store('team-covers', 'public');
                $validated['cover_photo'] = $coverPath;
            }

            // Set default values
            $validated['is_active'] = $request->has('is_active');
            $validated['is_featured'] = $request->has('is_featured');

            $team = Team::create($validated);

            return redirect()->route('teams.show', $team->id)
                ->with('success', 'Team created successfully!');

        } catch (\Exception $e) {
            \Log::error('TeamController store error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Failed to create team. Please try again.');
        }
    }

    /**
     * Display the specified team
     */
    public function show($id)
    {
        try {
            $team = Team::with([
                'league',
                'players' => function($query) {
                    $query->orderBy('position')->orderBy('jersey_number');
                }
            ])->findOrFail($id);

            // Calculate team statistics
            $teamStats = $this->calculateTeamStatistics($team);

            return view('teams.show', [
                'team' => $team,
                'teamStats' => $teamStats
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            abort(404, 'Team not found.');
        } catch (\Exception $e) {
            \Log::error('TeamController show error: ' . $e->getMessage());
            abort(500, 'Unable to load team details.');
        }
    }

    /**
     * Show the team players
     */
    public function players($id)
    {
        try {
            $team = Team::with([
                'league',
                'players' => function($query) {
                    $query->orderBy('position')
                          ->orderBy('jersey_number')
                          ->orderBy('last_name');
                }
            ])->findOrFail($id);

            return view('teams.players', [
                'team' => $team,
                'players' => $team->players
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            abort(404, 'Team not found.');
        } catch (\Exception $e) {
            \Log::error('TeamController players error: ' . $e->getMessage());
            abort(500, 'Unable to load team players.');
        }
    }

    /**
     * Show the team matches
     */
    public function matches($id)
    {
        try {
            $team = Team::with(['league'])->findOrFail($id);
            
            // Get upcoming matches
            $upcomingMatches = $team->homeEvents()
                ->where('status', 'scheduled')
                ->orWhere(function($query) use ($id) {
                    $query->where('away_team_id', $id)
                          ->where('status', 'scheduled');
                })
                ->with(['homeTeam', 'awayTeam', 'league'])
                ->orderBy('event_date')
                ->get();

            // Get past matches
            $pastMatches = $team->homeEvents()
                ->where('status', 'finished')
                ->orWhere(function($query) use ($id) {
                    $query->where('away_team_id', $id)
                          ->where('status', 'finished');
                })
                ->with(['homeTeam', 'awayTeam', 'league'])
                ->orderBy('event_date', 'desc')
                ->limit(10)
                ->get();

            return view('teams.matches', [
                'team' => $team,
                'upcomingMatches' => $upcomingMatches,
                'pastMatches' => $pastMatches
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            abort(404, 'Team not found.');
        } catch (\Exception $e) {
            \Log::error('TeamController matches error: ' . $e->getMessage());
            abort(500, 'Unable to load team matches.');
        }
    }

    /**
     * Show the form for editing a team
     */
    public function edit($id)
    {
        try {
            $team = Team::findOrFail($id);
            $leagues = League::where('sport_type', 'soccer')
                ->where('is_active', true)
                ->orderBy('name')
                ->get();

            return view('teams.edit', compact('team', 'leagues'));

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            abort(404, 'Team not found.');
        }
    }

    /**
     * Update the specified team
     */
    public function update(Request $request, $id)
    {
        $team = Team::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'short_name' => 'required|string|max:50',
            'league_id' => 'required|exists:leagues,id',
            'city' => 'required|string|max:255',
            'country' => 'required|string|max:255',
            'stadium' => 'required|string|max:255',
            'founded_year' => 'nullable|integer|min:1800|max:' . date('Y'),
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'cover_photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'website' => 'nullable|url',
            'description' => 'nullable|string',
            'trophies_count' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
            'is_featured' => 'boolean'
        ]);

        try {
            // Handle logo upload
            if ($request->hasFile('logo')) {
                // Delete old logo if exists
                if ($team->logo && Storage::disk('public')->exists($team->logo)) {
                    Storage::disk('public')->delete($team->logo);
                }
                
                $logoPath = $request->file('logo')->store('team-logos', 'public');
                $validated['logo'] = $logoPath;
            } else {
                unset($validated['logo']);
            }

            // Handle cover photo upload
            if ($request->hasFile('cover_photo')) {
                // Delete old cover if exists
                if ($team->cover_photo && Storage::disk('public')->exists($team->cover_photo)) {
                    Storage::disk('public')->delete($team->cover_photo);
                }
                
                $coverPath = $request->file('cover_photo')->store('team-covers', 'public');
                $validated['cover_photo'] = $coverPath;
            } else {
                unset($validated['cover_photo']);
            }

            // Set boolean values
            $validated['is_active'] = $request->has('is_active');
            $validated['is_featured'] = $request->has('is_featured');

            $team->update($validated);

            return redirect()->route('teams.show', $team->id)
                ->with('success', 'Team updated successfully!');

        } catch (\Exception $e) {
            \Log::error('TeamController update error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Failed to update team. Please try again.');
        }
    }

    /**
     * Remove the specified team
     */
    public function destroy($id)
    {
        try {
            $team = Team::findOrFail($id);

            // Delete associated files
            if ($team->logo && Storage::disk('public')->exists($team->logo)) {
                Storage::disk('public')->delete($team->logo);
            }
            if ($team->cover_photo && Storage::disk('public')->exists($team->cover_photo)) {
                Storage::disk('public')->delete($team->cover_photo);
            }

            $team->delete();

            return redirect()->route('teams.index')
                ->with('success', 'Team deleted successfully!');

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            abort(404, 'Team not found.');
        } catch (\Exception $e) {
            \Log::error('TeamController destroy error: ' . $e->getMessage());
            return back()->with('error', 'Failed to delete team. Please try again.');
        }
    }

    /**
     * Toggle favorite status for a team
     */
    public function favorite($id)
    {
        try {
            $team = Team::findOrFail($id);
            $user = auth()->user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Authentication required'
                ], 401);
            }

            // Check if already favorited
            $isFavorited = $user->favoriteTeams()->where('team_id', $id)->exists();

            if ($isFavorited) {
                $user->favoriteTeams()->detach($id);
                $message = 'Team removed from favorites';
            } else {
                $user->favoriteTeams()->attach($id);
                $message = 'Team added to favorites';
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'is_favorited' => !$isFavorited
            ]);

        } catch (\Exception $e) {
            \Log::error('TeamController favorite error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update favorite status'
            ], 500);
        }
    }

    /**
     * Search teams via AJAX
     */
   public function search(Request $request)
    {
        try {
            $query = Team::with('league')
                ->withCount('players')
                ->where('is_active', true); // REMOVE the sport_type filter here too

            if ($request->has('query') && $request->query) {
                $search = $request->query;
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('short_name', 'like', "%{$search}%")
                      ->orWhere('city', 'like', "%{$search}%")
                      ->orWhereHas('league', function($q2) use ($search) {
                          $q2->where('name', 'like', "%{$search}%");
                      });
                });
            }

            if ($request->has('league_id') && $request->league_id) {
                $query->where('league_id', $request->league_id);
            }

            if ($request->has('country') && $request->country) {
                $query->where('country', $request->country);
            }

            $teams = $query->orderBy('name')->limit(20)->get();

            $formattedTeams = $teams->map(function ($team) {
                return [
                    'id' => $team->id,
                    'name' => $team->name,
                    'short_name' => $team->short_name,
                    'logo' => $team->logo,
                    'league' => $team->league->name ?? 'Unknown',
                    'players_count' => $team->players_count,
                    'city' => $team->city,
                    'country' => $team->country
                ];
            });

            return response()->json([
                'success' => true,
                'teams' => $formattedTeams,
                'count' => $teams->count()
            ]);

        } catch (\Exception $e) {
            \Log::error('TeamController search error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Search failed'
            ], 500);
        }
    }

    /**
     * Get featured teams
     */
    public function featured()
    {
        try {
            $featuredTeams = Team::with(['league', 'players'])
                ->withCount('players')
                ->where('is_active', true)
                ->where(function($q) {
                    $q->where('is_featured', true)
                      ->orWhereHas('league', function($q2) {
                          $q2->whereIn('name', ['Premier League', 'La Liga', 'Serie A', 'Bundesliga', 'Ligue 1']);
                      });
                })
                ->orderBy('league_id')
                ->orderBy('name')
                ->paginate(12);

            $leagues = League::where('is_active', true)
                ->orderBy('name')
                ->get();

            return view('teams.featured', [
                'featuredTeams' => $featuredTeams,
                'leagues' => $leagues
            ]);

        } catch (\Exception $e) {
            \Log::error('TeamController featured error: ' . $e->getMessage());
            return redirect()->route('teams.index')
                ->with('error', 'Unable to load featured teams.');
        }
    }

    /**
     * Calculate team statistics
     */
    private function calculateTeamStatistics($team)
    {
        // Get all matches for this team
        $homeMatches = $team->homeEvents()->where('status', 'finished')->get();
        $awayMatches = $team->awayEvents()->where('status', 'finished')->get();
        $allMatches = $homeMatches->merge($awayMatches);

        $totalMatches = $allMatches->count();
        $wins = 0;
        $draws = 0;
        $losses = 0;
        $goalsFor = 0;
        $goalsAgainst = 0;

        foreach ($allMatches as $match) {
            $isHomeTeam = $match->home_team_id == $team->id;
            
            if ($isHomeTeam) {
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

        $winPercentage = $totalMatches > 0 ? round(($wins / $totalMatches) * 100, 1) : 0;

        return [
            'total_matches' => $totalMatches,
            'wins' => $wins,
            'draws' => $draws,
            'losses' => $losses,
            'goals_for' => $goalsFor,
            'goals_against' => $goalsAgainst,
            'goal_difference' => $goalsFor - $goalsAgainst,
            'win_percentage' => $winPercentage,
            'clean_sheets' => $allMatches->where(function($match) use ($team) {
                $isHome = $match->home_team_id == $team->id;
                return $isHome ? $match->away_team_score == 0 : $match->home_team_score == 0;
            })->count()
        ];
    }

    /**
     * Export teams data
     */
    public function export(Request $request)
    {
        try {
            $teams = Team::with('league')
                ->whereHas('league', function($q) {
                    $q->where('sport_type', 'soccer');
                })
                ->orderBy('league_id')
                ->orderBy('name')
                ->get();

            $format = $request->get('format', 'csv');
            $filename = 'teams_export_' . date('Y_m_d_H_i_s') . '.' . $format;

            if ($format === 'csv') {
                $headers = [
                    'Content-Type' => 'text/csv',
                    'Content-Disposition' => "attachment; filename=\"$filename\"",
                ];

                $callback = function() use ($teams) {
                    $file = fopen('php://output', 'w');
                    
                    // CSV headers
                    fputcsv($file, [
                        'ID', 'Name', 'Short Name', 'League', 'City', 'Country',
                        'Stadium', 'Founded', 'Players', 'Active', 'Created At'
                    ]);

                    // Data rows
                    foreach ($teams as $team) {
                        fputcsv($file, [
                            $team->id,
                            $team->name,
                            $team->short_name,
                            $team->league->name ?? 'N/A',
                            $team->city,
                            $team->country,
                            $team->stadium,
                            $team->founded_year ?? 'N/A',
                            $team->players_count,
                            $team->is_active ? 'Yes' : 'No',
                            $team->created_at->format('Y-m-d H:i:s')
                        ]);
                    }

                    fclose($file);
                };

                return response()->stream($callback, 200, $headers);
            } else {
                // JSON format
                $data = $teams->map(function ($team) {
                    return [
                        'id' => $team->id,
                        'name' => $team->name,
                        'short_name' => $team->short_name,
                        'league' => $team->league->name ?? null,
                        'city' => $team->city,
                        'country' => $team->country,
                        'stadium' => $team->stadium,
                        'founded_year' => $team->founded_year,
                        'players_count' => $team->players_count,
                        'is_active' => $team->is_active,
                        'created_at' => $team->created_at
                    ];
                });

                return response()->json($data, 200, [
                    'Content-Disposition' => "attachment; filename=\"$filename\"",
                    'Content-Type' => 'application/json',
                ]);
            }

        } catch (\Exception $e) {
            \Log::error('TeamController export error: ' . $e->getMessage());
            return back()->with('error', 'Failed to export teams data.');
        }
    }

    /**
     * Show team statistics
     */
    public function statistics($id)
    {
        try {
            $team = Team::with(['league'])->findOrFail($id);
            $stats = $this->calculateTeamStatistics($team);

            return view('teams.statistics', [
                'team' => $team,
                'stats' => $stats
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            abort(404, 'Team not found.');
        } catch (\Exception $e) {
            \Log::error('TeamController statistics error: ' . $e->getMessage());
            abort(500, 'Unable to load team statistics.');
        }
    }
}
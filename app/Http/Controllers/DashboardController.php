<?php

namespace App\Http\Controllers;

use App\Models\SportsEvent;
use App\Models\Team;
use App\Models\League;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        // Get user's favorite teams and leagues from profile
        $favoriteTeams = $user->profile->favorite_teams ?? [];
        $favoriteLeagues = $user->profile->favorite_leagues ?? [];
        
        // Get events for favorite teams
        $teamEvents = collect();
        if (!empty($favoriteTeams)) {
            $teamEvents = SportsEvent::whereIn('home_team_id', $favoriteTeams)
                ->orWhereIn('away_team_id', $favoriteTeams)
                ->with(['homeTeam', 'awayTeam', 'league'])
                ->orderBy('event_date', 'desc')
                ->take(5)
                ->get();
        }

        // Get events for favorite leagues
        $leagueEvents = collect();
        if (!empty($favoriteLeagues)) {
            $leagueEvents = SportsEvent::whereIn('league_id', $favoriteLeagues)
                ->with(['homeTeam', 'awayTeam', 'league'])
                ->orderBy('event_date', 'desc')
                ->take(5)
                ->get();
        }

        // Get live events
        $liveEvents = SportsEvent::where('status', 'live')
            ->with(['homeTeam', 'awayTeam', 'league'])
            ->orderBy('event_date')
            ->take(3)
            ->get();

        // Get upcoming events
        $upcomingEvents = SportsEvent::where('status', 'scheduled')
            ->where('event_date', '>=', now())
            ->with(['homeTeam', 'awayTeam', 'league'])
            ->orderBy('event_date')
            ->take(5)
            ->get();

        // Get favorite teams data
        $favoriteTeamsData = collect();
        if (!empty($favoriteTeams)) {
            $favoriteTeamsData = Team::whereIn('id', $favoriteTeams)->get();
        }

        // Get favorite leagues data
        $favoriteLeaguesData = collect();
        if (!empty($favoriteLeagues)) {
            $favoriteLeaguesData = League::whereIn('id', $favoriteLeagues)->get();
        }

        return view('dashboard', compact(
            'user',
            'teamEvents',
            'leagueEvents',
            'liveEvents',
            'upcomingEvents',
            'favoriteTeamsData',
            'favoriteLeaguesData'
        ));
    }

    public function profile()
    {
        $user = Auth::user();
        $leagues = League::all();
        $teams = Team::all();
        
        return view('profile.index', compact('user', 'leagues', 'teams'));
    }
public function updateProfile(Request $request)
{
    $user = Auth::user();
    
    $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
        'phone' => ['nullable', 'string', 'max:20'],
        'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        'date_of_birth' => ['nullable', 'date'],
        'gender' => ['nullable', 'string', 'in:male,female,other'],
        'country' => ['nullable', 'string', 'max:100'],
        'city' => ['nullable', 'string', 'max:100'],
        'favorite_sport' => ['nullable', 'string', 'max:50'],
        'favorite_teams' => ['nullable', 'array'], // Changed: validate as array
        'favorite_leagues' => ['nullable', 'array'], // Changed: validate as array
        'bio' => ['nullable', 'string', 'max:500'],
        'website' => ['nullable', 'url', 'max:255'],
        'twitter' => ['nullable', 'string', 'max:255'],
        'facebook' => ['nullable', 'string', 'max:255'],
        'instagram' => ['nullable', 'string', 'max:255'],
    ]);

    // Update user
    $user->update([
        'name' => $request->name,
        'email' => $request->email,
        'phone' => $request->phone,
    ]);

    // Handle avatar upload
    if ($request->hasFile('avatar')) {
        $path = $request->file('avatar')->store('avatars', 'public');
        $user->avatar = $path;
        $user->save();
    }

    // Update profile - FIXED THE JSON_DECODE ISSUE
    $user->profile()->updateOrCreate(
        ['user_id' => $user->id],
        [
            'date_of_birth' => $request->date_of_birth,
            'gender' => $request->gender,
            'country' => $request->country,
            'city' => $request->city,
            'favorite_sport' => $request->favorite_sport,
            // FIX: Remove json_decode() since these are already arrays
            'favorite_teams' => $request->favorite_teams ?? [],
            'favorite_leagues' => $request->favorite_leagues ?? [],
            'bio' => $request->bio,
            'website' => $request->website,
            'twitter' => $request->twitter,
            'facebook' => $request->facebook,
            'instagram' => $request->instagram,
        ]
    );

    return redirect()->route('profile')->with('success', 'Profile updated successfully!');
}

    public function updatePreferences(Request $request)
    {
        $user = Auth::user();
        
        $request->validate([
            'notifications' => ['nullable', 'array'],
            'timezone' => ['required', 'string', 'timezone'],
            'theme' => ['nullable', 'string', 'in:light,dark,system'],
        ]);

        $user->update([
            'timezone' => $request->timezone,
        ]);

        $user->profile()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'notification_preferences' => $request->notifications ?? []
            ]
        );

        return redirect()->route('profile')->with('success', 'Preferences updated successfully!');
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $user = Auth::user();
        $user->update([
            'password' => bcrypt($request->password),
        ]);

        return redirect()->route('profile')->with('success', 'Password changed successfully!');
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\SportsEvent;
use App\Models\Team;
use App\Models\League;
use App\Models\User;
use App\Models\Favorite;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
 public function index()
{
    $user = Auth::user();
    
    // Get user's profile with default values
    $profile = $user->profile()->firstOrCreate(
        ['user_id' => $user->id],
        [
            'favorite_teams' => [],
            'favorite_leagues' => [],
            'favorite_sport' => 'football',
            'country' => 'US',
            'city' => 'New York'
        ]
    );

    // Get favorite teams IDs from profile
    $favoriteTeams = $profile->favorite_teams ?? [];
    $favoriteLeagues = $profile->favorite_leagues ?? [];

    // Get all live events (including football)
    $liveEvents = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
        ->where('status', 'live')
        ->where('event_date', '>=', Carbon::now()->subHours(3))
        ->orderBy('event_date')
        ->take(5)
        ->get();

    // Get live football events specifically
    $liveFootballEvents = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
        ->where('status', 'live')
        ->whereHas('league', function($query) {
            $query->where('sport_type', 'soccer');
        })
        ->where('event_date', '>=', Carbon::now()->subHours(3))
        ->orderBy('event_date')
        ->take(3)
        ->get();

    // Get upcoming events
    $upcomingEvents = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
        ->where('status', 'scheduled')
        ->where('event_date', '>=', Carbon::now())
        ->where('event_date', '<=', Carbon::now()->addDays(7))
        ->orderBy('event_date')
        ->take(10)
        ->get();

    // Get upcoming football events
    $upcomingFootballEvents = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
        ->where('status', 'scheduled')
        ->whereHas('league', function($query) {
            $query->where('sport_type', 'soccer');
        })
        ->where('event_date', '>=', Carbon::now())
        ->where('event_date', '<=', Carbon::now()->addDays(3))
        ->orderBy('event_date')
        ->take(5)
        ->get();

    // Get favorite teams data with logos
    $favoriteTeamsData = Team::with('league')
        ->whereIn('id', $favoriteTeams)
        ->get()
        ->map(function($team) {
            // Add fallback logo if none exists
            if (!$team->logo) {
                $team->logo = $this->getTeamFallbackLogo($team->sport_type ?? 'soccer');
            }
            return $team;
        });

    // Get favorite leagues data
    $favoriteLeaguesData = League::whereIn('id', $favoriteLeagues)->get();

    // Get events for favorite teams
    $teamEvents = collect();
    if ($favoriteTeamsData->isNotEmpty()) {
        $favoriteTeamIds = $favoriteTeamsData->pluck('id')->toArray();
        $teamEvents = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->where(function($query) use ($favoriteTeamIds) {
                $query->whereIn('home_team_id', $favoriteTeamIds)
                      ->orWhereIn('away_team_id', $favoriteTeamIds);
            })
            ->where('event_date', '>=', Carbon::now()->subDays(1))
            ->where('event_date', '<=', Carbon::now()->addDays(7))
            ->orderBy('event_date')
            ->take(6)
            ->get();
    }

    // Get recent football event for activity
    $recentFootballEvent = SportsEvent::with(['homeTeam', 'awayTeam'])
        ->whereHas('league', function($query) {
            $query->where('sport_type', 'soccer');
        })
        ->where('event_date', '>=', Carbon::now()->subDays(2))
        ->orderBy('event_date', 'desc')
        ->first();

    // Get user's recent activity
    $recentActivity = $this->getRecentActivity($user);

    // Get notifications count with error handling
    $unreadNotifications = 0;
    try {
        $unreadNotifications = $user->unreadNotifications()->count();
    } catch (\Exception $e) {
        // Table doesn't exist, notifications not implemented
        // Log error if needed: Log::warning('Notifications table not found');
    }

    // Calculate user's engagement stats
    $engagementStats = [
        'favorite_teams_count' => $favoriteTeamsData->count(),
        'favorite_leagues_count' => $favoriteLeaguesData->count(),
        'events_attended' => 0,
        'comments_made' => method_exists($user, 'comments') ? $user->comments()->count() : 0,
        'predictions_made' => 0,
    ];

    return view('dashboard', [
        'user' => $user,
        'profile' => $profile,
        'liveEvents' => $liveEvents,
        'liveFootballEvents' => $liveFootballEvents,
        'upcomingEvents' => $upcomingEvents,
        'upcomingFootballEvents' => $upcomingFootballEvents,
        'favoriteTeamsData' => $favoriteTeamsData,
        'favoriteLeaguesData' => $favoriteLeaguesData,
        'teamEvents' => $teamEvents,
        'recentFootballEvent' => $recentFootballEvent,
        'recentActivity' => $recentActivity,
        'unreadNotifications' => $unreadNotifications,
        'engagementStats' => $engagementStats,
        'favoriteTeams' => $favoriteTeams,
        'favoriteLeagues' => $favoriteLeagues,
    ]);
}

    private function getRecentActivity($user)
{
    $activities = collect();

    // Add login activity
    if ($user->last_login_at) {
        $activities->push([
            'type' => 'login',
            'title' => 'Logged in successfully',
            'description' => 'You accessed your account',
            'time' => $user->last_login_at->diffForHumans(),
            'icon' => 'sign-in-alt',
            'color' => 'green',
        ]);
    }

    // Add favorite team activity (if any favorites)
    if ($user->profile && !empty($user->profile->favorite_teams)) {
        $activities->push([
            'type' => 'favorite',
            'title' => 'Updated favorites',
            'description' => 'Modified your favorite teams',
            'time' => 'Recently',
            'icon' => 'heart',
            'color' => 'red',
        ]);
    }

    // Add comment activity (if any comments)
    // CHECK IF COMMENTS RELATIONSHIP EXISTS FIRST
    if (method_exists($user, 'comments')) {
        $recentComment = $user->comments()->latest()->first();
        if ($recentComment) {
            $activities->push([
                'type' => 'comment',
                'title' => 'Posted a comment',
                'description' => 'Commented on a match',
                'time' => $recentComment->created_at->diffForHumans(),
                'icon' => 'comment',
                'color' => 'blue',
            ]);
        }
    } else {
        // If comments relationship doesn't exist, you might want to create it or skip
        // For now, we'll just skip or add a placeholder
        $activities->push([
            'type' => 'feature',
            'title' => 'Comments feature',
            'description' => 'Comment system will be available soon',
            'time' => 'Coming soon',
            'icon' => 'comment',
            'color' => 'gray',
        ]);
    }

    // Add view activity (simulated - you can implement actual view tracking)
    $activities->push([
        'type' => 'view',
        'title' => 'Viewed live scores',
        'description' => 'Checked football matches',
        'time' => 'Today',
        'icon' => 'eye',
        'color' => 'purple',
    ]);

    // Limit to 4 activities
    return $activities->take(4);
}

    private function getTeamFallbackLogo($sportType)
    {
        $logos = [
            'soccer' => 'https://cdn-icons-png.flaticon.com/512/53/53283.png',
            'football' => 'https://cdn-icons-png.flaticon.com/512/53/53283.png',
            'basketball' => 'https://cdn-icons-png.flaticon.com/512/3048/3048122.png',
            'baseball' => 'https://cdn-icons-png.flaticon.com/512/3048/3048153.png',
            'hockey' => 'https://cdn-icons-png.flaticon.com/512/3048/3048098.png',
            'tennis' => 'https://cdn-icons-png.flaticon.com/512/3048/3048135.png',
        ];

        return $logos[$sportType] ?? $logos['soccer'];
    }

    public function profile()
{
    $user = Auth::user();
    $profile = $user->profile()->firstOrCreate(
        ['user_id' => $user->id],
        [
            'favorite_teams' => [],
            'favorite_leagues' => [],
            'favorite_sport' => 'football'
        ]
    );

    // Get all teams for selection (without grouping)
    $teams = Team::with('league')
        ->orderBy('name')
        ->get();

    // Get all leagues for selection
    $leagues = League::orderBy('name')->get();

    // Get user's favorite teams data
    $favoriteTeams = Team::with('league')
        ->whereIn('id', $profile->favorite_teams ?? [])
        ->get();

    // Get user's favorite leagues data
    $favoriteLeagues = League::whereIn('id', $profile->favorite_leagues ?? [])->get();

    return view('profile.index', compact(
        'user',
        'profile',
        'teams',
        'leagues',
        'favoriteTeams',
        'favoriteLeagues'
    ));
}

    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:20'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:5120'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'in:male,female,other'],
            'country' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'favorite_sport' => ['nullable', 'string', 'max:50'],
            'favorite_teams' => ['nullable', 'array'],
            'favorite_leagues' => ['nullable', 'array'],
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

        // Clean up empty arrays
        $favoriteTeams = $request->favorite_teams ? array_filter($request->favorite_teams) : [];
        $favoriteLeagues = $request->favorite_leagues ? array_filter($request->favorite_leagues) : [];

        // Update profile
        $user->profile()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'date_of_birth' => $request->date_of_birth,
                'gender' => $request->gender,
                'country' => $request->country,
                'city' => $request->city,
                'favorite_sport' => $request->favorite_sport,
                'favorite_teams' => $favoriteTeams,
                'favorite_leagues' => $favoriteLeagues,
                'bio' => $request->bio,
                'website' => $request->website,
                'twitter' => $request->twitter,
                'facebook' => $request->facebook,
                'instagram' => $request->instagram,
            ]
        );

        // Update last_updated timestamp
        $user->touch();

        return redirect()->route('profile')
            ->with('success', 'Profile updated successfully!')
            ->with('show_refresh', true);
    }

    public function updatePreferences(Request $request)
    {
        $user = Auth::user();
        
        $request->validate([
            'notifications_email' => ['nullable', 'boolean'],
            'notifications_sms' => ['nullable', 'boolean'],
            'notifications_push' => ['nullable', 'boolean'],
            'timezone' => ['required', 'string', 'timezone'],
            'theme' => ['nullable', 'string', 'in:light,dark,system'],
            'language' => ['nullable', 'string', 'max:10'],
        ]);

        $notificationPreferences = [
            'email' => (bool) $request->notifications_email,
            'sms' => (bool) $request->notifications_sms,
            'push' => (bool) $request->notifications_push,
        ];

        $user->update([
            'timezone' => $request->timezone,
        ]);

        $user->profile()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'notification_preferences' => $notificationPreferences,
                'theme_preference' => $request->theme,
                'language' => $request->language,
            ]
        );

        return redirect()->route('profile')
            ->with('success', 'Preferences updated successfully!')
            ->with('active_tab', 'preferences');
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

        return redirect()->route('profile')
            ->with('success', 'Password changed successfully!')
            ->with('active_tab', 'security');
    }

    public function activity()
    {
        $user = Auth::user();
        
        // Get user's recent comments
        $comments = $user->comments()
            ->with('commentable')
            ->latest()
            ->paginate(10);

        // Get user's favorite history (simplified)
        $favoriteHistory = collect();

        return view('profile.activity', compact('user', 'comments', 'favoriteHistory'));
    }

    public function favorites()
    {
        $user = Auth::user();
        $profile = $user->profile()->first();

        if (!$profile) {
            $favoriteTeams = collect();
            $favoriteLeagues = collect();
        } else {
            $favoriteTeams = Team::with('league')
                ->whereIn('id', $profile->favorite_teams ?? [])
                ->get();

            $favoriteLeagues = League::whereIn('id', $profile->favorite_leagues ?? [])->get();
        }

        return view('profile.favorites', compact('user', 'favoriteTeams', 'favoriteLeagues'));
    }

    public function notifications()
{
    $user = Auth::user();
    
    // Check if notifications table exists
    try {
        // Get all notifications
        $notifications = $user->notifications()->paginate(20);
    } catch (\Exception $e) {
        // If notifications table doesn't exist, return empty
        $notifications = collect([])->paginate(20);
    }
    
    // Mark all as read if requested (only if table exists)
    if (request('mark_read') === 'all') {
        try {
            $user->unreadNotifications->markAsRead();
            return redirect()->route('profile.notifications')
                ->with('success', 'All notifications marked as read!');
        } catch (\Exception $e) {
            // Silently ignore if notifications not available
        }
    }

    return view('profile.notifications', compact('user', 'notifications'));
}

    public function deleteAccount(Request $request)
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = Auth::user();
        
        // Logout the user
        Auth::logout();
        
        // Delete user data (you might want to soft delete instead)
        $user->delete();
        
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('info', 'Your account has been deleted.');
    }

    public function getDashboardStats()
{
    $user = Auth::user();
    $profile = $user->profile()->first();

    try {
        $notificationCount = $user->unreadNotifications()->count();
    } catch (\Exception $e) {
        $notificationCount = 0;
    }

    $stats = [
        'favorite_teams' => count($profile->favorite_teams ?? []),
        'favorite_leagues' => count($profile->favorite_leagues ?? []),
        'live_matches' => SportsEvent::where('status', 'live')->count(),
        'upcoming_matches' => SportsEvent::where('status', 'scheduled')
            ->where('event_date', '>=', Carbon::now())
            ->where('event_date', '<=', Carbon::now()->addDays(7))
            ->count(),
        'total_comments' => method_exists($user, 'comments') ? $user->comments()->count() : 0,
        'notifications' => $notificationCount,
    ];

    return response()->json([
        'success' => true,
        'stats' => $stats,
        'timestamp' => now()->toDateTimeString()
    ]);
}
}
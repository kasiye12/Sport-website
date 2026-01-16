<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\SportsEvent;
use App\Models\Team;
use App\Models\League;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware('admin');
    }

    public function dashboard()
    {
        $stats = [
            'total_users' => User::count(),
            'active_users' => User::where('is_active', true)->count(),
            'total_events' => SportsEvent::count(),
            'live_events' => SportsEvent::where('status', 'live')->count(),
            'total_teams' => Team::count(),
            'total_leagues' => League::count(),
            'new_users_today' => User::whereDate('created_at', today())->count(),
        ];

        $recentUsers = User::with('profile')
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        $recentEvents = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentUsers', 'recentEvents'));
    }

    public function users()
    {
        $users = User::with('profile')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    public function editUser($id)
    {
        $user = User::with('profile')->findOrFail($id);
        return view('admin.users.edit', compact('user'));
    }

    public function updateUser(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'role' => ['required', 'string', 'in:user,editor,admin'],
            'is_active' => ['required', 'boolean'],
        ]);

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
            'is_active' => $request->is_active,
        ]);

        return redirect()->route('admin.users')->with('success', 'User updated successfully!');
    }

    public function deleteUser($id)
    {
        $user = User::findOrFail($id);
        
        // Don't allow self-deletion
        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users')->with('error', 'You cannot delete your own account!');
        }

        $user->delete();

        return redirect()->route('admin.users')->with('success', 'User deleted successfully!');
    }

    public function manageEvents()
    {
        $events = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->orderBy('event_date', 'desc')
            ->paginate(20);

        $teams = Team::all();
        $leagues = League::all();

        return view('admin.events.index', compact('events', 'teams', 'leagues'));
    }

    public function createEvent()
    {
        $teams = Team::all();
        $leagues = League::all();

        return view('admin.events.create', compact('teams', 'leagues'));
    }

    public function storeEvent(Request $request)
    {
        $request->validate([
            'home_team_id' => ['required', 'exists:teams,id'],
            'away_team_id' => ['required', 'exists:teams,id', 'different:home_team_id'],
            'league_id' => ['required', 'exists:leagues,id'],
            'event_date' => ['required', 'date'],
            'venue' => ['required', 'string', 'max:255'],
            'status' => ['required', 'in:scheduled,live,finished,postponed'],
            'home_team_score' => ['nullable', 'integer', 'min:0'],
            'away_team_score' => ['nullable', 'integer', 'min:0'],
            'broadcast_channel' => ['nullable', 'string', 'max:255'],
        ]);

        SportsEvent::create($request->all());

        return redirect()->route('admin.events')->with('success', 'Event created successfully!');
    }

    public function editEvent($id)
    {
        $event = SportsEvent::findOrFail($id);
        $teams = Team::all();
        $leagues = League::all();

        return view('admin.events.edit', compact('event', 'teams', 'leagues'));
    }

    public function updateEvent(Request $request, $id)
    {
        $event = SportsEvent::findOrFail($id);

        $request->validate([
            'home_team_id' => ['required', 'exists:teams,id'],
            'away_team_id' => ['required', 'exists:teams,id', 'different:home_team_id'],
            'league_id' => ['required', 'exists:leagues,id'],
            'event_date' => ['required', 'date'],
            'venue' => ['required', 'string', 'max:255'],
            'status' => ['required', 'in:scheduled,live,finished,postponed'],
            'home_team_score' => ['nullable', 'integer', 'min:0'],
            'away_team_score' => ['nullable', 'integer', 'min:0'],
            'broadcast_channel' => ['nullable', 'string', 'max:255'],
        ]);

        $event->update($request->all());

        return redirect()->route('admin.events')->with('success', 'Event updated successfully!');
    }

    public function deleteEvent($id)
    {
        $event = SportsEvent::findOrFail($id);
        $event->delete();

        return redirect()->route('admin.events')->with('success', 'Event deleted successfully!');
    }

    public function analytics()
    {
        // User growth over time
        $userGrowth = User::select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('COUNT(*) as count')
        )
        ->where('created_at', '>=', now()->subDays(30))
        ->groupBy('date')
        ->orderBy('date')
        ->get();

        // Top favorite sports
        $topSports = DB::table('user_profiles')
            ->select('favorite_sport', DB::raw('COUNT(*) as count'))
            ->whereNotNull('favorite_sport')
            ->groupBy('favorite_sport')
            ->orderBy('count', 'desc')
            ->take(10)
            ->get();

        // Active users by time of day
        $activeHours = User::select(
            DB::raw('HOUR(last_login_at) as hour'),
            DB::raw('COUNT(*) as count')
        )
        ->whereNotNull('last_login_at')
        ->where('last_login_at', '>=', now()->subDays(7))
        ->groupBy('hour')
        ->orderBy('hour')
        ->get();

        return view('admin.analytics', compact('userGrowth', 'topSports', 'activeHours'));
    }
}
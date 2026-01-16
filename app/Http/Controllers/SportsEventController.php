<?php

namespace App\Http\Controllers;

use App\Models\SportsEvent;
use App\Models\Team;
use App\Models\League;
use App\Models\Player;
use Illuminate\Http\Request;

class SportsEventController extends Controller
{
    public function index(Request $request)
    {
        $query = SportsEvent::with(['homeTeam', 'awayTeam', 'league']);

        if ($request->has('league')) {
            $query->where('league_id', $request->league);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('date')) {
            $query->whereDate('event_date', $request->date);
        }

        $events = $query->orderBy('event_date', 'desc')->paginate(20);
        $leagues = League::all();

        return view('events.index', compact('events', 'leagues'));
    }

   public function live()
{
    $liveEvents = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
        ->where('status', 'live')
        ->orderBy('event_date')
        ->get();

    return view('events.live', compact('liveEvents'));
}

    public function today()
    {
        $events = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->whereDate('event_date', today())
            ->orderBy('event_date')
            ->get();

        return view('events.today', compact('events'));
    }

    public function upcoming()
    {
        $events = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->where('status', 'scheduled')
            ->where('event_date', '>=', now())
            ->orderBy('event_date')
            ->take(20)
            ->get();

        return view('events.upcoming', compact('events'));
    }

    public function finished()
    {
        $events = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->where('status', 'finished')
            ->orderBy('event_date', 'desc')
            ->take(20)
            ->get();

        return view('events.finished', compact('events'));
    }

    public function calendar()
    {
        $events = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->where('status', 'scheduled')
            ->where('event_date', '>=', now())
            ->orderBy('event_date')
            ->get();

        return view('events.calendar', compact('events'));
    }

    public function show($id)
{
    try {
        // Get the event with relationships INCLUDING comments
        $event = SportsEvent::with([
            'homeTeam', 
            'awayTeam', 
            'league',
            'comments' => function($query) {
                $query->with(['user', 'replies.user'])
                      ->whereNull('parent_id')
                      ->orderBy('is_pinned', 'desc')
                      ->orderBy('created_at', 'desc');
            }
        ])->findOrFail($id);
        
        $relatedEvents = SportsEvent::with(['homeTeam', 'awayTeam'])
            ->where('league_id', $event->league_id)
            ->where('id', '!=', $id)
            ->latest()
            ->take(4)
            ->get();

        // Get key players for both teams
        $homeTeamPlayers = $event->homeTeam ? $event->homeTeam->players()->take(3)->get() : collect();
        $awayTeamPlayers = $event->awayTeam ? $event->awayTeam->players()->take(3)->get() : collect();

        return view('events.show', [
            'event' => $event,
            'relatedEvents' => $relatedEvents,
            'homeTeamPlayers' => $homeTeamPlayers,
            'awayTeamPlayers' => $awayTeamPlayers
        ]);
        
    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
        abort(404, 'Event not found');
    }
}
    public function statistics($id)
    {
        $event = SportsEvent::with(['homeTeam', 'awayTeam'])->findOrFail($id);
        
        $statistics = [
            'possession' => [
                'home' => rand(40, 60),
                'away' => rand(40, 60),
            ],
            'shots' => [
                'home' => rand(5, 15),
                'away' => rand(5, 15),
            ],
            'shots_on_target' => [
                'home' => rand(2, 8),
                'away' => rand(2, 8),
            ],
            'corners' => [
                'home' => rand(0, 10),
                'away' => rand(0, 10),
            ],
            'fouls' => [
                'home' => rand(5, 20),
                'away' => rand(5, 20),
            ],
            'yellow_cards' => [
                'home' => rand(0, 5),
                'away' => rand(0, 5),
            ],
            'red_cards' => [
                'home' => rand(0, 2),
                'away' => rand(0, 2),
            ],
            'offsides' => [
                'home' => rand(0, 5),
                'away' => rand(0, 5),
            ],
        ];

        return view('events.statistics', compact('event', 'statistics'));
    }

    public function highlights($id)
    {
        $event = SportsEvent::with(['homeTeam', 'awayTeam'])->findOrFail($id);
        
        $highlights = [
            ['minute' => '23\'', 'type' => 'goal', 'team' => 'home', 'description' => 'Amazing free kick!'],
            ['minute' => '45\'', 'type' => 'save', 'team' => 'away', 'description' => 'Incredible save by the goalkeeper'],
            ['minute' => '67\'', 'type' => 'goal', 'team' => 'away', 'description' => 'Header from corner'],
        ];

        return view('events.highlights', compact('event', 'highlights'));
    }

    // For authenticated users only
    public function subscribe($id)
    {
        $event = SportsEvent::findOrFail($id);
        $user = auth()->user();
        
        // Add subscription logic here
        return response()->json(['success' => true, 'message' => 'Subscribed to match updates']);
    }

    public function unsubscribe($id)
    {
        $event = SportsEvent::findOrFail($id);
        $user = auth()->user();
        
        // Add unsubscribe logic here
        return response()->json(['success' => true, 'message' => 'Unsubscribed from match updates']);
    }

    public function predict(Request $request, $id)
    {
        $request->validate([
            'home_score' => 'required|integer|min:0',
            'away_score' => 'required|integer|min:0',
        ]);

        $event = SportsEvent::findOrFail($id);
        $user = auth()->user();
        
        // Add prediction logic here
        return response()->json(['success' => true, 'message' => 'Prediction saved']);
    }

    public function voteMVP(Request $request, $id)
    {
        $request->validate([
            'player_id' => 'required|exists:players,id',
        ]);

        $event = SportsEvent::findOrFail($id);
        $user = auth()->user();
        
        // Add MVP voting logic here
        return response()->json(['success' => true, 'message' => 'MVP vote recorded']);
    }

    public function rate(Request $request, $id)
    {
        $request->validate([
            'rating' => 'required|integer|between:1,5',
            'comment' => 'nullable|string|max:500',
        ]);

        $event = SportsEvent::findOrFail($id);
        $user = auth()->user();
        
        // Add rating logic here
        return response()->json(['success' => true, 'message' => 'Rating submitted']);
    }
}
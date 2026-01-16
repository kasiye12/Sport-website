<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        $leagues = \App\Models\League::all();
        $teams = \App\Models\Team::all();
        
        return view('auth.register', compact('leagues', 'teams'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'phone' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:100'],
            'favorite_sport' => ['nullable', 'string', 'max:50'],
            'terms' => ['required', 'accepted'],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'phone' => $request->phone,
            'role' => 'user',
            'is_active' => true,
        ]);

        // Create user profile
        $user->profile()->create([
            'country' => $request->country,
            'favorite_sport' => $request->favorite_sport,
            'favorite_teams' => $request->favorite_teams ? json_decode($request->favorite_teams, true) : [],
            'favorite_leagues' => $request->favorite_leagues ? json_decode($request->favorite_leagues, true) : [],
            'notification_preferences' => [
                'email' => [
                    'scores' => true,
                    'news' => true,
                    'promotions' => false,
                ],
                'push' => [
                    'live_matches' => true,
                    'favorite_team' => true,
                ]
            ]
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
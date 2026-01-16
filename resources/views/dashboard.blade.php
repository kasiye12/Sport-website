@extends('layouts.app')

@section('title', 'Dashboard - Sports Network')

@section('content')
<div class="space-y-6">
    <!-- Welcome Section -->
    <div class="bg-gradient-to-r from-gray-800 to-gray-900 rounded-xl p-6 text-white">
        <div class="flex flex-col md:flex-row md:items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold">Welcome back, {{ Auth::user()->name }}!</h1>
                <p class="text-gray-300 mt-2">Here's what's happening with your sports world.</p>
                <div class="flex items-center mt-4 space-x-4">
                    <div class="flex items-center">
                        <div class="w-10 h-10 rounded-full bg-gradient-to-r from-red-600 to-red-700 flex items-center justify-center">
                            <i class="fas fa-trophy"></i>
                        </div>
                        <div class="ml-3">
                            <div class="text-sm text-gray-400">Favorite Sport</div>
                            <div class="font-medium">{{ $user->profile->favorite_sport ?? 'Not set' }}</div>
                        </div>
                    </div>
                    <div class="flex items-center">
                        <div class="w-10 h-10 rounded-full bg-gradient-to-r from-blue-600 to-blue-700 flex items-center justify-center">
                            <i class="fas fa-flag"></i>
                        </div>
                        <div class="ml-3">
                            <div class="text-sm text-gray-400">Location</div>
                            <div class="font-medium">{{ $user->profile->country ?? 'Not set' }}</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="mt-4 md:mt-0">
                <div class="text-right">
                    <div class="text-sm text-gray-400">Member Since</div>
                    <div class="font-medium">{{ $user->created_at->format('M d, Y') }}</div>
                </div>
                @if($user->last_login_at)
                <div class="text-right mt-2">
                    <div class="text-sm text-gray-400">Last Login</div>
                    <div class="font-medium">{{ $user->last_login_at->diffForHumans() }}</div>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 rounded-lg bg-red-100 flex items-center justify-center">
                    <i class="fas fa-heart text-red-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <div class="text-2xl font-bold">{{ $favoriteTeamsData->count() }}</div>
                    <div class="text-gray-600">Favorite Teams</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 rounded-lg bg-blue-100 flex items-center justify-center">
                    <i class="fas fa-trophy text-blue-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <div class="text-2xl font-bold">{{ $favoriteLeaguesData->count() }}</div>
                    <div class="text-gray-600">Favorite Leagues</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 rounded-lg bg-green-100 flex items-center justify-center">
                    <i class="fas fa-broadcast-tower text-green-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <div class="text-2xl font-bold">{{ $liveEvents->count() }}</div>
                    <div class="text-gray-600">Live Matches</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 rounded-lg bg-purple-100 flex items-center justify-center">
                    <i class="fas fa-calendar-alt text-purple-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <div class="text-2xl font-bold">{{ $upcomingEvents->count() }}</div>
                    <div class="text-gray-600">Upcoming Events</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Column: Favorite Teams/Leagues -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Live Events -->
            @if($liveEvents->count() > 0)
            <div class="bg-white rounded-lg shadow">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h2 class="text-xl font-bold text-gray-800">
                        <i class="fas fa-broadcast-tower text-red-600 mr-2"></i>Live Now
                    </h2>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        @foreach($liveEvents as $event)
                        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                            <div class="flex items-center">
                                <div class="w-12 h-12 rounded-full bg-gray-200 flex items-center justify-center">
                                    <i class="fas fa-running text-gray-600"></i>
                                </div>
                                <div class="ml-4">
                                    <div class="font-bold">{{ $event->homeTeam->name }} vs {{ $event->awayTeam->name }}</div>
                                    <div class="text-sm text-gray-600">{{ $event->league->name }}</div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-xl font-bold text-red-600">
                                    {{ $event->home_team_score ?? '0' }} - {{ $event->away_team_score ?? '0' }}
                                </div>
                                <div class="text-sm text-gray-600">{{ $event->event_date->format('H:i') }}</div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            <!-- Favorite Teams Events -->
            @if($teamEvents->count() > 0)
            <div class="bg-white rounded-lg shadow">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h2 class="text-xl font-bold text-gray-800">
                        <i class="fas fa-heart text-red-600 mr-2"></i>Your Teams in Action
                    </h2>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        @foreach($teamEvents as $event)
                        <div class="flex items-center justify-between p-4 border rounded-lg hover:border-red-300 transition">
                            <div>
                                <div class="font-bold">{{ $event->homeTeam->name }} vs {{ $event->awayTeam->name }}</div>
                                <div class="text-sm text-gray-600">{{ $event->league->name }} • {{ $event->venue }}</div>
                                <div class="text-sm text-gray-500 mt-1">{{ $event->event_date->format('M d, Y • H:i') }}</div>
                            </div>
                            <div class="text-right">
                                <span class="px-3 py-1 rounded-full text-sm font-medium 
                                    {{ $event->status == 'live' ? 'bg-red-100 text-red-800' : 
                                       ($event->status == 'finished' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800') }}">
                                    {{ ucfirst($event->status) }}
                                </span>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            <!-- Upcoming Events -->
            <div class="bg-white rounded-lg shadow">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h2 class="text-xl font-bold text-gray-800">
                        <i class="fas fa-calendar-alt text-blue-600 mr-2"></i>Upcoming Events
                    </h2>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        @foreach($upcomingEvents as $event)
                        <div class="flex items-center justify-between p-4 hover:bg-gray-50 rounded transition">
                            <div>
                                <div class="font-bold">{{ $event->homeTeam->name }} vs {{ $event->awayTeam->name }}</div>
                                <div class="text-sm text-gray-600">{{ $event->league->name }}</div>
                            </div>
                            <div class="text-right">
                                <div class="font-medium">{{ $event->event_date->format('M d') }}</div>
                                <div class="text-sm text-gray-600">{{ $event->event_date->format('H:i') }}</div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Quick Actions & Favorites -->
        <div class="space-y-6">
            <!-- Quick Actions -->
            <div class="bg-white rounded-lg shadow">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h2 class="text-xl font-bold text-gray-800">Quick Actions</h2>
                </div>
                <div class="p-6">
                    <div class="space-y-3">
                        <a href="{{ route('profile') }}" 
                           class="flex items-center p-3 hover:bg-gray-50 rounded-lg transition">
                            <div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center">
                                <i class="fas fa-user-edit text-blue-600"></i>
                            </div>
                            <div class="ml-3">
                                <div class="font-medium">Edit Profile</div>
                                <div class="text-sm text-gray-600">Update your information</div>
                            </div>
                        </a>
                        
                        <a href="#" 
                           class="flex items-center p-3 hover:bg-gray-50 rounded-lg transition">
                            <div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center">
                                <i class="fas fa-bell text-green-600"></i>
                            </div>
                            <div class="ml-3">
                                <div class="font-medium">Notifications</div>
                                <div class="text-sm text-gray-600">Manage alerts</div>
                            </div>
                        </a>
                        
                        <a href="#" 
                           class="flex items-center p-3 hover:bg-gray-50 rounded-lg transition">
                            <div class="w-10 h-10 rounded-lg bg-purple-100 flex items-center justify-center">
                                <i class="fas fa-cog text-purple-600"></i>
                            </div>
                            <div class="ml-3">
                                <div class="font-medium">Settings</div>
                                <div class="text-sm text-gray-600">Account preferences</div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Favorite Teams -->
            <div class="bg-white rounded-lg shadow">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h2 class="text-xl font-bold text-gray-800">Favorite Teams</h2>
                </div>
                <div class="p-6">
                    @if($favoriteTeamsData->count() > 0)
                    <div class="space-y-4">
                        @foreach($favoriteTeamsData as $team)
                        <div class="flex items-center">
                            <div class="w-12 h-12 rounded-full bg-gray-200 flex items-center justify-center">
                                <i class="fas fa-users text-gray-600"></i>
                            </div>
                            <div class="ml-3">
                                <div class="font-medium">{{ $team->name }}</div>
                                <div class="text-sm text-gray-600">{{ $team->league->name }}</div>
                            </div>
                            <div class="ml-auto">
                                <button class="text-red-600 hover:text-red-800">
                                    <i class="fas fa-heart"></i>
                                </button>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @else
                    <div class="text-center py-4">
                        <div class="w-16 h-16 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-3">
                            <i class="fas fa-heart text-gray-400 text-xl"></i>
                        </div>
                        <p class="text-gray-600">No favorite teams yet</p>
                        <a href="{{ route('profile') }}" class="text-red-600 hover:text-red-800 text-sm mt-2 inline-block">
                            Add teams to your favorites
                        </a>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="bg-white rounded-lg shadow">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h2 class="text-xl font-bold text-gray-800">Recent Activity</h2>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        <div class="flex items-start">
                            <div class="w-8 h-8 rounded-full bg-green-100 flex items-center justify-center mt-1">
                                <i class="fas fa-sign-in-alt text-green-600 text-sm"></i>
                            </div>
                            <div class="ml-3">
                                <div class="text-sm">Logged in successfully</div>
                                <div class="text-xs text-gray-500">{{ now()->diffForHumans() }}</div>
                            </div>
                        </div>
                        
                        <div class="flex items-start">
                            <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center mt-1">
                                <i class="fas fa-eye text-blue-600 text-sm"></i>
                            </div>
                            <div class="ml-3">
                                <div class="text-sm">Viewed live scores</div>
                                <div class="text-xs text-gray-500">2 hours ago</div>
                            </div>
                        </div>
                        
                        <div class="flex items-start">
                            <div class="w-8 h-8 rounded-full bg-purple-100 flex items-center justify-center mt-1">
                                <i class="fas fa-heart text-purple-600 text-sm"></i>
                            </div>
                            <div class="ml-3">
                                <div class="text-sm">Added favorite team</div>
                                <div class="text-xs text-gray-500">Yesterday</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
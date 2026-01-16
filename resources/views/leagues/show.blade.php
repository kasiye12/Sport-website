@extends('layouts.app')

@section('title', $league->name . ' - Sports Network')

@section('content')
<div class="space-y-6">
    <!-- League Header -->
    <div class="bg-gradient-to-r from-gray-800 to-gray-900 rounded-xl p-8 text-white">
        <div class="flex flex-col md:flex-row md:items-center justify-between">
            <div class="flex items-center">
                <div class="w-20 h-20 rounded-full bg-gradient-to-br from-gray-700 to-gray-800 flex items-center justify-center mr-6">
                    @php
                        $icon = match($league->sport_type) {
                            'soccer' => 'futbol',
                            'basketball' => 'basketball-ball',
                            'football' => 'football-ball',
                            'baseball' => 'baseball-ball',
                            'hockey' => 'hockey-puck',
                            default => 'trophy'
                        };
                    @endphp
                    <i class="fas fa-{{ $icon }} text-3xl text-white"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold">{{ $league->name }}</h1>
                    <div class="flex items-center mt-2 space-x-4">
                        <span class="flex items-center">
                            <i class="fas fa-map-marker-alt mr-2"></i>
                            {{ $league->country }}
                        </span>
                        <span class="flex items-center">
                            <i class="fas fa-trophy mr-2"></i>
                            {{ ucfirst($league->sport_type) }}
                        </span>
                        <span class="px-3 py-1 rounded-full text-sm font-medium 
                            {{ $league->is_active ? 'bg-green-500 text-white' : 'bg-gray-500 text-white' }}">
                            {{ $league->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>
                </div>
            </div>
            <div class="mt-6 md:mt-0 text-center md:text-right">
                <div class="text-4xl font-bold">{{ $league->teams->count() }}</div>
                <div class="text-gray-300">Teams</div>
            </div>
        </div>
    </div>

    <!-- League Stats -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 rounded-lg bg-red-100 flex items-center justify-center">
                    <i class="fas fa-calendar-alt text-red-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <div class="text-2xl font-bold">{{ $league->sportsEvents->count() }}</div>
                    <div class="text-gray-600">Total Events</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 rounded-lg bg-blue-100 flex items-center justify-center">
                    <i class="fas fa-broadcast-tower text-blue-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <div class="text-2xl font-bold">{{ $league->sportsEvents->where('status', 'live')->count() }}</div>
                    <div class="text-gray-600">Live Now</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 rounded-lg bg-green-100 flex items-center justify-center">
                    <i class="fas fa-calendar-day text-green-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <div class="text-2xl font-bold">{{ $upcomingEvents->count() }}</div>
                    <div class="text-gray-600">Upcoming</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Teams Section -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h2 class="text-xl font-bold text-gray-800">League Teams</h2>
                </div>
                <div class="p-6">
                    @if($league->teams->count() > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($league->teams as $team)
                        <a href="{{ route('teams.show', $team->id) }}" 
                           class="flex items-center p-4 border rounded-lg hover:border-red-300 hover:shadow-md transition">
                            <div class="w-12 h-12 rounded-full bg-gray-200 flex items-center justify-center">
                                <i class="fas fa-users text-gray-600"></i>
                            </div>
                            <div class="ml-4">
                                <div class="font-bold text-gray-800">{{ $team->name }}</div>
                                <div class="text-sm text-gray-600">{{ $team->city }}</div>
                                <div class="text-xs text-gray-500 mt-1">{{ $team->stadium }}</div>
                            </div>
                            <div class="ml-auto">
                                <i class="fas fa-chevron-right text-gray-400"></i>
                            </div>
                        </a>
                        @endforeach
                    </div>
                    @else
                    <div class="text-center py-8">
                        <div class="w-16 h-16 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-4">
                            <i class="fas fa-users text-gray-400 text-xl"></i>
                        </div>
                        <p class="text-gray-600">No teams in this league yet.</p>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Upcoming Events -->
            @if($upcomingEvents->count() > 0)
            <div class="bg-white rounded-lg shadow mt-6">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h2 class="text-xl font-bold text-gray-800">Upcoming Events</h2>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        @foreach($upcomingEvents as $event)
                        <div class="flex items-center justify-between p-4 border rounded-lg hover:border-red-300 transition">
                            <div>
                                <div class="font-bold">{{ $event->homeTeam->name }} vs {{ $event->awayTeam->name }}</div>
                                <div class="text-sm text-gray-600">{{ $event->venue }}</div>
                                <div class="text-sm text-gray-500 mt-1">{{ $event->event_date->format('M d, Y • H:i') }}</div>
                            </div>
                            <div>
                                <a href="{{ route('events.show', $event->id) }}" 
                                   class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-black transition">
                                    View Details
                                </a>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Quick Stats -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="font-bold text-gray-800 mb-4">League Information</h3>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Sport Type:</span>
                        <span class="font-medium">{{ ucfirst($league->sport_type) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Country:</span>
                        <span class="font-medium">{{ $league->country }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Status:</span>
                        <span class="font-medium {{ $league->is_active ? 'text-green-600' : 'text-red-600' }}">
                            {{ $league->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Teams:</span>
                        <span class="font-medium">{{ $league->teams->count() }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Total Events:</span>
                        <span class="font-medium">{{ $league->sportsEvents->count() }}</span>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="font-bold text-gray-800 mb-4">Recent Activity</h3>
                <div class="space-y-4">
                    @php
                        $recentEvents = $league->sportsEvents()->latest()->take(3)->get();
                    @endphp
                    
                    @foreach($recentEvents as $recentEvent)
                    <div class="border-l-4 border-red-500 pl-4 py-2">
                        <div class="text-sm font-medium">{{ $recentEvent->homeTeam->short_name }} {{ $recentEvent->home_team_score ?? '0' }} - {{ $recentEvent->away_team_score ?? '0' }} {{ $recentEvent->awayTeam->short_name }}</div>
                        <div class="text-xs text-gray-500">{{ $recentEvent->event_date->format('M d') }} • {{ ucfirst($recentEvent->status) }}</div>
                    </div>
                    @endforeach
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="font-bold text-gray-800 mb-4">Quick Actions</h3>
                <div class="space-y-3">
                    <a href="{{ route('events.index', ['league' => $league->id]) }}" 
                       class="flex items-center p-3 hover:bg-gray-50 rounded-lg transition">
                        <div class="w-10 h-10 rounded-lg bg-red-100 flex items-center justify-center">
                            <i class="fas fa-calendar-alt text-red-600"></i>
                        </div>
                        <div class="ml-3">
                            <div class="font-medium">View All Events</div>
                            <div class="text-sm text-gray-600">See full schedule</div>
                        </div>
                    </a>
                    
                    <a href="#" 
                       class="flex items-center p-3 hover:bg-gray-50 rounded-lg transition">
                        <div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center">
                            <i class="fas fa-chart-bar text-blue-600"></i>
                        </div>
                        <div class="ml-3">
                            <div class="font-medium">View Standings</div>
                            <div class="text-sm text-gray-600">League standings</div>
                        </div>
                    </a>
                    
                    <a href="#" 
                       class="flex items-center p-3 hover:bg-gray-50 rounded-lg transition">
                        <div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center">
                            <i class="fas fa-star text-green-600"></i>
                        </div>
                        <div class="ml-3">
                            <div class="font-medium">Follow League</div>
                            <div class="text-sm text-gray-600">Get notifications</div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
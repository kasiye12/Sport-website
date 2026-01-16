@extends('layouts.app')

@section('title', 'Leagues - Sports Network')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-800">Sports Leagues</h1>
            <p class="text-gray-600">Browse all professional sports leagues</p>
        </div>
        <div class="flex items-center space-x-3">
            <div class="relative">
                <input type="text" placeholder="Search leagues..." 
                       class="bg-white border border-gray-300 rounded-lg px-4 py-2 pl-10 focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent">
                <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
            </div>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-gradient-to-r from-red-600 to-red-700 rounded-lg p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold">{{ $leagues->total() }}</div>
                    <div class="text-red-100">Total Leagues</div>
                </div>
                <div class="w-12 h-12 rounded-lg bg-white/20 flex items-center justify-center">
                    <i class="fas fa-trophy text-2xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-gradient-to-r from-blue-600 to-blue-700 rounded-lg p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold">{{ \App\Models\Team::count() }}</div>
                    <div class="text-blue-100">Total Teams</div>
                </div>
                <div class="w-12 h-12 rounded-lg bg-white/20 flex items-center justify-center">
                    <i class="fas fa-users text-2xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-gradient-to-r from-green-600 to-green-700 rounded-lg p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold">{{ \App\Models\SportsEvent::count() }}</div>
                    <div class="text-green-100">Total Events</div>
                </div>
                <div class="w-12 h-12 rounded-lg bg-white/20 flex items-center justify-center">
                    <i class="fas fa-calendar-alt text-2xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-gradient-to-r from-purple-600 to-purple-700 rounded-lg p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold">{{ \App\Models\SportsEvent::where('status', 'live')->count() }}</div>
                    <div class="text-purple-100">Live Now</div>
                </div>
                <div class="w-12 h-12 rounded-lg bg-white/20 flex items-center justify-center">
                    <i class="fas fa-broadcast-tower text-2xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Leagues Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        @foreach($leagues as $league)
        <a href="{{ route('leagues.show', $league->id) }}" 
           class="bg-white rounded-lg shadow hover:shadow-xl transition transform hover:-translate-y-1">
            <div class="p-6">
                <div class="text-center">
                    <!-- League Logo -->
                    <div class="w-20 h-20 mx-auto rounded-full bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center mb-4">
                        @php
                            $icon = match($league->sport_type) {
                                'soccer' => 'futbol',
                                'basketball' => 'basketball-ball',
                                'football' => 'football-ball',
                                'baseball' => 'baseball-ball',
                                'hockey' => 'hockey-puck',
                                'tennis' => 'tennis-ball',
                                default => 'trophy'
                            };
                        @endphp
                        <i class="fas fa-{{ $icon }} text-gray-600 text-3xl"></i>
                    </div>
                    
                    <!-- League Name -->
                    <h3 class="text-xl font-bold text-gray-800 mb-2">{{ $league->name }}</h3>
                    
                    <!-- League Info -->
                    <div class="space-y-2 mb-4">
                        <div class="flex items-center justify-center text-gray-600">
                            <i class="fas fa-map-marker-alt mr-2"></i>
                            <span>{{ $league->country }}</span>
                        </div>
                        <div class="flex items-center justify-center text-gray-600">
                            <i class="fas fa-users mr-2"></i>
                            <span>{{ $league->teams_count }} teams</span>
                        </div>
                    </div>
                    
                    <!-- Status Badge -->
                    <div class="inline-block px-3 py-1 rounded-full text-sm font-medium 
                        {{ $league->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                        {{ $league->is_active ? 'Active' : 'Inactive' }}
                    </div>
                </div>
            </div>
            
            <!-- League Footer -->
            <div class="bg-gray-50 rounded-b-lg p-4 border-t">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-600">
                        <i class="fas fa-calendar-alt mr-1"></i>
                        {{ \App\Models\SportsEvent::where('league_id', $league->id)->whereDate('event_date', today())->count() }} today
                    </span>
                    <span class="text-red-600 font-medium">
                        View League <i class="fas fa-arrow-right ml-1"></i>
                    </span>
                </div>
            </div>
        </a>
        @endforeach
    </div>

    <!-- Pagination -->
    @if($leagues->hasPages())
    <div class="mt-6">
        {{ $leagues->links() }}
    </div>
    @endif

    <!-- Sport Types -->
    <div class="bg-white rounded-lg shadow p-6 mt-8">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Browse by Sport Type</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
            @php
                $sportTypes = [
                    'soccer' => ['icon' => 'futbol', 'color' => 'bg-green-500', 'name' => 'Soccer'],
                    'basketball' => ['icon' => 'basketball-ball', 'color' => 'bg-orange-500', 'name' => 'Basketball'],
                    'football' => ['icon' => 'football-ball', 'color' => 'bg-brown-500', 'name' => 'Football'],
                    'baseball' => ['icon' => 'baseball-ball', 'color' => 'bg-blue-500', 'name' => 'Baseball'],
                    'hockey' => ['icon' => 'hockey-puck', 'color' => 'bg-red-500', 'name' => 'Hockey'],
                    'tennis' => ['icon' => 'tennis-ball', 'color' => 'bg-yellow-500', 'name' => 'Tennis'],
                ];
            @endphp
            
            @foreach($sportTypes as $key => $sport)
            <a href="{{ route('events.index', ['sport_type' => $key]) }}" 
               class="flex flex-col items-center p-4 rounded-lg hover:bg-gray-50 transition">
                <div class="w-12 h-12 rounded-full {{ $sport['color'] }} flex items-center justify-center mb-2">
                    <i class="fas fa-{{ $sport['icon'] }} text-white text-xl"></i>
                </div>
                <div class="font-medium text-gray-800">{{ $sport['name'] }}</div>
                <div class="text-sm text-gray-600">
                    {{ \App\Models\League::where('sport_type', $key)->count() }} leagues
                </div>
            </a>
            @endforeach
        </div>
    </div>
</div>
@endsection
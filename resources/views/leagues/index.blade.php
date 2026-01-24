@extends('layouts.app')

@section('title', 'Football Leagues')

@section('breadcrumbs')
    <li><a href="/" class="text-red-600 hover:text-red-800">Home</a></li>
    <li><i class="fas fa-chevron-right text-gray-400 text-xs"></i></li>
@endsection

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="bg-gradient-to-r from-gray-800 to-gray-900 rounded-xl p-6 text-white">
        <div class="flex flex-col md:flex-row md:items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">Football Leagues</h1>
                <p class="text-gray-300 mt-2">Browse all football leagues from around the world</p>
                <div class="flex items-center mt-4 space-x-4">
                    <span class="px-3 py-1 bg-white/20 rounded-full text-sm">
                        <i class="fas fa-futbol mr-1"></i> Football
                    </span>
                    <span class="px-3 py-1 bg-white/20 rounded-full text-sm">
                        <i class="fas fa-globe mr-1"></i> Worldwide
                    </span>
                </div>
            </div>
            <div class="mt-4 md:mt-0">
                <div class="text-right">
                    <div class="text-sm text-gray-300">Last Updated</div>
                    <div class="font-medium">{{ now()->format('M d, Y • h:i A') }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-gradient-to-r from-red-600 to-red-700 rounded-lg p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold">{{ $totalLeagues }}</div>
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
                    <div class="text-2xl font-bold">{{ $totalFootballLeagues }}</div>
                    <div class="text-blue-100">Football Leagues</div>
                </div>
                <div class="w-12 h-12 rounded-lg bg-white/20 flex items-center justify-center">
                    <i class="fas fa-futbol text-2xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-gradient-to-r from-green-600 to-green-700 rounded-lg p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold">{{ $totalLiveMatches }}</div>
                    <div class="text-green-100">Live Matches</div>
                </div>
                <div class="w-12 h-12 rounded-lg bg-white/20 flex items-center justify-center">
                    <i class="fas fa-broadcast-tower text-2xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-gradient-to-r from-purple-600 to-purple-700 rounded-lg p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold">{{ $totalTeams }}</div>
                    <div class="text-purple-100">Total Teams</div>
                </div>
                <div class="w-12 h-12 rounded-lg bg-white/20 flex items-center justify-center">
                    <i class="fas fa-users text-2xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Options -->
    <div class="bg-white rounded-lg shadow p-4">
        <div class="flex flex-wrap items-center justify-between">
            <div class="flex space-x-2 mb-2 md:mb-0">
                <button class="px-4 py-2 bg-red-600 text-white rounded-lg font-medium">
                    All Sports
                </button>
                <button class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-medium hover:bg-gray-200">
                    Football
                </button>
                <button class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-medium hover:bg-gray-200">
                    Basketball
                </button>
                <button class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg font-medium hover:bg-gray-200">
                    Baseball
                </button>
            </div>
            <div class="relative">
                <input type="text" placeholder="Search leagues..." 
                       class="bg-gray-100 border border-gray-300 rounded-lg py-2 px-4 pr-10 focus:outline-none focus:ring-2 focus:ring-red-500">
                <button class="absolute right-3 top-2.5 text-gray-500">
                    <i class="fas fa-search"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Leagues Grid -->
    <div class="bg-white rounded-lg shadow">
        <div class="border-b border-gray-200 px-6 py-4">
            <h2 class="text-xl font-bold text-gray-800">
                <i class="fas fa-list text-red-600 mr-2"></i>All Leagues
            </h2>
        </div>
        
        <div class="p-6">
            @if($leagues->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($leagues as $league)
                    <div class="border border-gray-200 rounded-lg p-6 hover:border-red-300 hover:shadow-lg transition-all">
                        <div class="flex items-center mb-4">
                            <div class="w-12 h-12 rounded-lg bg-gray-100 flex items-center justify-center overflow-hidden mr-4">
                                @if($league->logo)
                                    <img src="{{ $league->logo }}" alt="{{ $league->name }}" class="w-full h-full object-contain">
                                @else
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
                                    <i class="fas fa-{{ $icon }} text-gray-400 text-xl"></i>
                                @endif
                            </div>
                            <div>
                                <h3 class="font-bold text-lg text-gray-800">{{ $league->name }}</h3>
                                <div class="flex items-center mt-1">
                                    <span class="text-sm text-gray-600">{{ $league->country }}</span>
                                    <span class="mx-2 text-gray-400">•</span>
                                    <span class="text-sm px-2 py-1 rounded-full 
                                        {{ $league->sport_type === 'soccer' ? 'bg-red-100 text-red-800' : 
                                           ($league->sport_type === 'basketball' ? 'bg-orange-100 text-orange-800' : 'bg-blue-100 text-blue-800') }}">
                                        {{ ucfirst($league->sport_type) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <p class="text-gray-600 text-sm mb-4">
                            {{ $league->description ?? 'Professional football league' }}
                        </p>
                        
                        <div class="flex items-center justify-between text-sm text-gray-500 mb-4">
                            <div class="flex items-center">
                                <i class="fas fa-calendar-alt mr-1"></i>
                                <span>{{ $league->season ?? '2023-24' }}</span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-star mr-1 text-yellow-500"></i>
                                <span>Active</span>
                            </div>
                        </div>
                        
                        <div class="flex space-x-2">
                            <a href="{{ route('leagues.show', $league->id) }}" 
                               class="flex-1 bg-red-600 text-white text-center py-2 rounded-lg font-medium hover:bg-red-700 transition">
                                View League
                            </a>
                            <a href="{{ route('leagues.schedule', $league->id) }}" 
                               class="flex-1 bg-gray-100 text-gray-700 text-center py-2 rounded-lg font-medium hover:bg-gray-200 transition">
                                Schedule
                            </a>
                        </div>
                    </div>
                    @endforeach
                </div>
                
                <!-- Pagination -->
                @if($leagues->hasPages())
                <div class="mt-8 pt-8 border-t border-gray-200">
                    {{ $leagues->links() }}
                </div>
                @endif
            @else
                <div class="text-center py-12">
                    <div class="w-20 h-20 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-4">
                        <i class="fas fa-trophy text-gray-400 text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-700 mb-2">No Leagues Found</h3>
                    <p class="text-gray-600 mb-6">There are no active leagues available at the moment.</p>
                    <button onclick="location.reload()" 
                           class="inline-flex items-center bg-red-600 text-white px-6 py-3 rounded-lg font-bold hover:bg-red-700 transition">
                        <i class="fas fa-redo mr-2"></i> Refresh Page
                    </button>
                </div>
            @endif
        </div>
    </div>

    <!-- Popular Football Leagues -->
    <div class="bg-white rounded-lg shadow">
        <div class="border-b border-gray-200 px-6 py-4">
            <h2 class="text-xl font-bold text-gray-800">
                <i class="fas fa-futbol text-red-600 mr-2"></i>Popular Football Leagues
            </h2>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                @php
                    $popularLeagues = [
                        ['code' => 'PL', 'name' => 'Premier League', 'country' => 'England'],
                        ['code' => 'CL', 'name' => 'Champions League', 'country' => 'Europe'],
                        ['code' => 'PD', 'name' => 'La Liga', 'country' => 'Spain'],
                        ['code' => 'SA', 'name' => 'Serie A', 'country' => 'Italy'],
                    ];
                @endphp
                
                @foreach($popularLeagues as $league)
                <a href="{{ route('football.competition', $league['code']) }}" 
                   class="border border-gray-200 rounded-lg p-4 text-center hover:border-red-300 hover:bg-red-50 transition group">
                    <div class="w-12 h-12 mx-auto rounded-lg bg-gray-100 flex items-center justify-center mb-3">
                        <img src="https://crests.football-data.org/{{ $league['code'] }}.png" 
                             alt="{{ $league['name'] }}" 
                             class="w-full h-full object-contain">
                    </div>
                    <div class="font-bold text-gray-800 group-hover:text-red-600">{{ $league['name'] }}</div>
                    <div class="text-sm text-gray-600">{{ $league['country'] }}</div>
                </a>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.league-card {
    transition: all 0.3s ease;
}

.league-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
}
</style>
@endpush
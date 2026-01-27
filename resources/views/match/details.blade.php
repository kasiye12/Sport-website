@extends('layouts.app')

@section('title', $match->homeTeam->name . ' vs ' . $match->awayTeam->name)

@section('breadcrumbs')
    <li><a href="{{ route('events.today') }}" class="text-red-600 hover:text-red-800">Today</a></li>
    <li><i class="fas fa-chevron-right text-gray-400 text-xs"></i></li>
@endsection

@section('content')
<div class="space-y-6">
    <!-- Match Header -->
    <div class="bg-gradient-to-r from-gray-800 to-gray-900 rounded-xl p-6 text-white">
        <div class="flex flex-col md:flex-row md:items-center justify-between">
            <div class="text-center md:text-left mb-4 md:mb-0">
                <h1 class="text-3xl font-bold mb-2">Match Details</h1>
                <div class="flex items-center justify-center md:justify-start space-x-4">
                    <span class="px-3 py-1 rounded-full text-sm font-medium 
                        {{ $match->status === 'live' ? 'bg-red-500' : 
                           ($match->status === 'finished' ? 'bg-green-500' : 'bg-blue-500') }}">
                        {{ ucfirst($match->status) }}
                    </span>
                    <span class="text-gray-300">
                        {{ Carbon\Carbon::parse($match->event_date)->format('l, F j, Y • h:i A') }}
                    </span>
                </div>
            </div>
            <div class="text-center md:text-right">
                <div class="text-sm text-gray-300">League</div>
                <div class="text-xl font-bold">{{ $match->league->name }}</div>
            </div>
        </div>
    </div>

    <!-- Teams and Score -->
    <div class="bg-white rounded-lg shadow">
        <div class="p-8">
            <div class="flex flex-col md:flex-row items-center justify-between">
                <!-- Home Team -->
                <div class="text-center mb-8 md:mb-0 md:w-1/3">
                    <div class="w-24 h-24 mx-auto rounded-full bg-gray-100 border-4 border-gray-200 flex items-center justify-center overflow-hidden mb-4">
                        @if($match->homeTeam->logo)
                            <img src="{{ $match->homeTeam->logo }}" alt="{{ $match->homeTeam->name }}" 
                                 class="w-full h-full object-contain p-2">
                        @else
                            <i class="fas fa-users text-gray-400 text-4xl"></i>
                        @endif
                    </div>
                    <h2 class="text-2xl font-bold text-gray-800">{{ $match->homeTeam->name }}</h2>
                    @if($match->homeTeam->short_name)
                    <div class="text-gray-600 mt-1">{{ $match->homeTeam->short_name }}</div>
                    @endif
                    <div class="mt-2 text-sm text-gray-500">
                        <i class="fas fa-map-marker-alt mr-1"></i> {{ $match->homeTeam->city ?? 'Unknown' }}
                    </div>
                </div>
                
                <!-- Score and Info -->
                <div class="text-center mb-8 md:mb-0 md:w-1/3">
                    <div class="text-5xl font-bold text-gray-800 mb-2">
                        {{ $match->home_team_score ?? '0' }} - {{ $match->away_team_score ?? '0' }}
                    </div>
                    
                    @if($match->status === 'live')
                    <div class="text-red-600 font-bold text-lg mb-2">
                        <i class="fas fa-circle animate-pulse"></i> LIVE
                        @if($match->match_minute)
                            {{ $match->match_minute }}
                        @endif
                    </div>
                    @endif
                    
                    <div class="text-gray-600 mb-4">
                        {{ Carbon\Carbon::parse($match->event_date)->format('h:i A') }}
                    </div>
                    
                    <div class="text-sm text-gray-500">
                        <i class="fas fa-map-marker-alt mr-1"></i> {{ $match->venue ?? 'TBD' }}
                    </div>
                    
                    <div class="mt-4">
                        <span class="px-4 py-2 rounded-full text-sm font-medium 
                            {{ $match->status === 'live' ? 'bg-red-100 text-red-800' : 
                               ($match->status === 'finished' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800') }}">
                            {{ ucfirst($match->status) }}
                        </span>
                    </div>
                </div>
                
                <!-- Away Team -->
                <div class="text-center md:w-1/3">
                    <div class="w-24 h-24 mx-auto rounded-full bg-gray-100 border-4 border-gray-200 flex items-center justify-center overflow-hidden mb-4">
                        @if($match->awayTeam->logo)
                            <img src="{{ $match->awayTeam->logo }}" alt="{{ $match->awayTeam->name }}" 
                                 class="w-full h-full object-contain p-2">
                        @else
                            <i class="fas fa-users text-gray-400 text-4xl"></i>
                        @endif
                    </div>
                    <h2 class="text-2xl font-bold text-gray-800">{{ $match->awayTeam->name }}</h2>
                    @if($match->awayTeam->short_name)
                    <div class="text-gray-600 mt-1">{{ $match->awayTeam->short_name }}</div>
                    @endif
                    <div class="mt-2 text-sm text-gray-500">
                        <i class="fas fa-map-marker-alt mr-1"></i> {{ $match->awayTeam->city ?? 'Unknown' }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Match Statistics -->
    @if($match->statistics)
    <div class="bg-white rounded-lg shadow">
        <div class="border-b border-gray-200 px-6 py-4">
            <h2 class="text-xl font-bold text-gray-800">
                <i class="fas fa-chart-bar text-red-600 mr-2"></i>Match Statistics
            </h2>
        </div>
        <div class="p-6">
            @php
                $stats = json_decode($match->statistics, true);
            @endphp
            
            @if($stats && is_array($stats))
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Basic Stats -->
                    <div>
                        <h3 class="font-bold text-gray-700 mb-4">Match Information</h3>
                        <div class="space-y-3">
                            @if(isset($stats['match_status']))
                            <div class="flex justify-between">
                                <span class="text-gray-600">Status</span>
                                <span class="font-medium">{{ $stats['match_status'] }}</span>
                            </div>
                            @endif
                            
                            @if(isset($stats['matchday']))
                            <div class="flex justify-between">
                                <span class="text-gray-600">Matchday</span>
                                <span class="font-medium">{{ $stats['matchday'] }}</span>
                            </div>
                            @endif
                            
                            @if(isset($stats['stage']))
                            <div class="flex justify-between">
                                <span class="text-gray-600">Stage</span>
                                <span class="font-medium">{{ $stats['stage'] }}</span>
                            </div>
                            @endif
                            
                            @if(isset($stats['group']))
                            <div class="flex justify-between">
                                <span class="text-gray-600">Group</span>
                                <span class="font-medium">{{ $stats['group'] }}</span>
                            </div>
                            @endif
                            
                            @if(isset($stats['referee']))
                            <div class="flex justify-between">
                                <span class="text-gray-600">Referee</span>
                                <span class="font-medium">{{ $stats['referee'] }}</span>
                            </div>
                            @endif
                        </div>
                    </div>
                    
                    <!-- Score Breakdown -->
                    <div>
                        <h3 class="font-bold text-gray-700 mb-4">Score Breakdown</h3>
                        <div class="space-y-3">
                            @if(isset($stats['halfTime']))
                            <div class="flex justify-between">
                                <span class="text-gray-600">Half Time</span>
                                <span class="font-medium">
                                    {{ $stats['halfTime']['home'] ?? '0' }} - {{ $stats['halfTime']['away'] ?? '0' }}
                                </span>
                            </div>
                            @endif
                            
                            @if(isset($stats['fullTime']))
                            <div class="flex justify-between">
                                <span class="text-gray-600">Full Time</span>
                                <span class="font-medium">
                                    {{ $stats['fullTime']['home'] ?? '0' }} - {{ $stats['fullTime']['away'] ?? '0' }}
                                </span>
                            </div>
                            @endif
                            
                            @if(isset($stats['extraTime']))
                            <div class="flex justify-between">
                                <span class="text-gray-600">Extra Time</span>
                                <span class="font-medium">
                                    {{ $stats['extraTime']['home'] ?? '0' }} - {{ $stats['extraTime']['away'] ?? '0' }}
                                </span>
                            </div>
                            @endif
                            
                            @if(isset($stats['penalties']))
                            <div class="flex justify-between">
                                <span class="text-gray-600">Penalties</span>
                                <span class="font-medium">
                                    {{ $stats['penalties']['home'] ?? '0' }} - {{ $stats['penalties']['away'] ?? '0' }}
                                </span>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
                
                @if(isset($stats['lastUpdated']))
                <div class="mt-6 pt-6 border-t border-gray-200 text-sm text-gray-500">
                    <i class="fas fa-clock mr-1"></i> Last updated: {{ $stats['lastUpdated'] }}
                </div>
                @endif
            @else
                <p class="text-gray-600 text-center py-4">No statistics available for this match.</p>
            @endif
        </div>
    </div>
    @endif

    <!-- Quick Links -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <a href="{{ route('teams.show', $match->homeTeam->id) }}" 
           class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition text-center group">
            <div class="w-12 h-12 mx-auto rounded-full bg-red-100 flex items-center justify-center mb-4">
                <i class="fas fa-home text-red-600 text-xl"></i>
            </div>
            <h3 class="font-bold text-gray-800 mb-2">Home Team</h3>
            <p class="text-gray-600 text-sm">View {{ $match->homeTeam->name }} details</p>
        </a>
        
        <a href="{{ route('teams.show', $match->awayTeam->id) }}" 
           class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition text-center group">
            <div class="w-12 h-12 mx-auto rounded-full bg-blue-100 flex items-center justify-center mb-4">
                <i class="fas fa-plane text-blue-600 text-xl"></i>
            </div>
            <h3 class="font-bold text-gray-800 mb-2">Away Team</h3>
            <p class="text-gray-600 text-sm">View {{ $match->awayTeam->name }} details</p>
        </a>
        
        <a href="{{ route('leagues.show', $match->league->id) }}" 
           class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition text-center group">
            <div class="w-12 h-12 mx-auto rounded-full bg-green-100 flex items-center justify-center mb-4">
                <i class="fas fa-trophy text-green-600 text-xl"></i>
            </div>
            <h3 class="font-bold text-gray-800 mb-2">League</h3>
            <p class="text-gray-600 text-sm">View {{ $match->league->name }} matches</p>
        </a>
    </div>
</div>

@if($match->status === 'live')
@push('scripts')
<script>
// Auto-refresh live match every 30 seconds
setInterval(function() {
    location.reload();
}, 30000);
</script>
@endpush
@endif
@endsection
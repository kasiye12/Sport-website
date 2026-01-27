@extends('layouts.app')

@section('title', $league->name . ' Matches')

@section('breadcrumbs')
    <li><a href="{{ route('leagues.index') }}" class="text-red-600 hover:text-red-800">Leagues</a></li>
    <li><i class="fas fa-chevron-right text-gray-400 text-xs"></i></li>
@endsection

@section('content')
<div class="space-y-6">
    <!-- League Header -->
    <div class="bg-gradient-to-r from-gray-800 to-gray-900 rounded-xl p-6 text-white">
        <div class="flex flex-col md:flex-row md:items-center justify-between">
            <div class="flex items-center">
                @if($league->logo)
                <img src="{{ $league->logo }}" alt="{{ $league->name }}" class="w-16 h-16 mr-4 rounded-lg">
                @else
                <div class="w-16 h-16 mr-4 rounded-lg bg-gray-700 flex items-center justify-center">
                    <i class="fas fa-trophy text-2xl"></i>
                </div>
                @endif
                <div>
                    <h1 class="text-3xl font-bold">{{ $league->name }}</h1>
                    <p class="text-gray-300 mt-1">{{ $league->country }}</p>
                    <div class="flex items-center mt-2 space-x-4">
                        <span class="text-sm bg-gray-700 px-3 py-1 rounded-full">
                            <i class="fas fa-futbol mr-1"></i> Football
                        </span>
                        @if($league->season)
                        <span class="text-sm bg-gray-700 px-3 py-1 rounded-full">
                            Season: {{ $league->season }}
                        </span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="mt-4 md:mt-0">
                <div class="text-right">
                    <div class="text-sm text-gray-300">Total Matches</div>
                    <div class="text-2xl font-bold">{{ $matches->total() }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Matches -->
    <div class="bg-white rounded-lg shadow">
        <div class="border-b border-gray-200 px-6 py-4">
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-bold text-gray-800">
                    <i class="fas fa-calendar text-red-600 mr-2"></i>Recent & Upcoming Matches
                </h2>
                <div class="flex space-x-2">
                    <a href="{{ route('leagues.standings', $league->id) }}" 
                       class="text-sm text-gray-600 hover:text-red-600 font-medium">
                        <i class="fas fa-list-ol mr-1"></i> Standings
                    </a>
                    <a href="{{ route('leagues.teams', $league->id) }}" 
                       class="text-sm text-gray-600 hover:text-red-600 font-medium ml-4">
                        <i class="fas fa-users mr-1"></i> Teams
                    </a>
                </div>
            </div>
        </div>
        
        <div class="p-6">
            @if($matches->count() > 0)
                <div class="space-y-4">
                    @foreach($matches as $match)
                    <div class="border border-gray-200 rounded-lg p-4 hover:border-red-300 transition">
                        <div class="flex flex-col md:flex-row md:items-center justify-between">
                            <!-- Teams and Score -->
                            <div class="flex-1">
                                <div class="flex items-center justify-between mb-3">
                                    <!-- Home Team -->
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 rounded-full bg-gray-100 border border-gray-200 flex items-center justify-center overflow-hidden">
                                            @if($match->homeTeam->logo)
                                                <img src="{{ $match->homeTeam->logo }}" alt="{{ $match->homeTeam->name }}" 
                                                     class="w-full h-full object-contain">
                                            @else
                                                <i class="fas fa-users text-gray-400"></i>
                                            @endif
                                        </div>
                                        <div class="ml-3">
                                            <div class="font-bold">{{ $match->homeTeam->name }}</div>
                                            @if($match->homeTeam->short_name)
                                            <div class="text-xs text-gray-500">{{ $match->homeTeam->short_name }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    
                                    <!-- Score and Time -->
                                    <div class="text-center">
                                        <div class="text-xl font-bold text-gray-800">
                                            {{ $match->home_team_score ?? '0' }} - {{ $match->away_team_score ?? '0' }}
                                        </div>
                                        <div class="text-sm text-gray-600 mt-1">
                                            @if($match->status === 'live')
                                                <span class="text-red-600 font-bold">
                                                    <i class="fas fa-circle animate-pulse"></i> LIVE
                                                    @if($match->match_minute)
                                                        {{ $match->match_minute }}
                                                    @endif
                                                </span>
                                            @elseif($match->status === 'finished')
                                                <span class="text-green-600 font-bold">FT</span>
                                            @else
                                                {{ Carbon\Carbon::parse($match->event_date)->format('M j, h:i A') }}
                                            @endif
                                        </div>
                                    </div>
                                    
                                    <!-- Away Team -->
                                    <div class="flex items-center">
                                        <div class="mr-3 text-right">
                                            <div class="font-bold">{{ $match->awayTeam->name }}</div>
                                            @if($match->awayTeam->short_name)
                                            <div class="text-xs text-gray-500">{{ $match->awayTeam->short_name }}</div>
                                            @endif
                                        </div>
                                        <div class="w-10 h-10 rounded-full bg-gray-100 border border-gray-200 flex items-center justify-center overflow-hidden">
                                            @if($match->awayTeam->logo)
                                                <img src="{{ $match->awayTeam->logo }}" alt="{{ $match->awayTeam->name }}" 
                                                     class="w-full h-full object-contain">
                                            @else
                                                <i class="fas fa-users text-gray-400"></i>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Match Details -->
                                <div class="flex items-center justify-between text-sm text-gray-600 pt-3 border-t border-gray-100">
                                    <div>
                                        <i class="fas fa-map-marker-alt mr-1"></i>
                                        {{ $match->venue ?? 'TBD' }}
                                    </div>
                                    <div>
                                        <span class="px-3 py-1 rounded-full text-xs font-medium 
                                            {{ $match->status === 'live' ? 'bg-red-100 text-red-800' : 
                                               ($match->status === 'finished' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800') }}">
                                            {{ ucfirst($match->status) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Action Button -->
                            <div class="mt-4 md:mt-0 md:ml-6">
                                <a href="{{ route('events.show', $match->id) }}" 
                                   class="inline-flex items-center text-red-600 hover:text-red-800 font-medium">
                                    <i class="fas fa-arrow-right mr-2"></i> Details
                                </a>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                
                <!-- Pagination -->
                @if($matches->hasPages())
                <div class="mt-6 pt-6 border-t border-gray-200">
                    {{ $matches->links() }}
                </div>
                @endif
            @else
                <div class="text-center py-12">
                    <div class="w-20 h-20 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-4">
                        <i class="fas fa-calendar-times text-gray-400 text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-700 mb-2">No Matches Found</h3>
                    <p class="text-gray-600 mb-6">There are no matches available for this league.</p>
                    <a href="{{ route('leagues.index') }}" 
                       class="inline-flex items-center bg-red-600 text-white px-6 py-3 rounded-lg font-bold hover:bg-red-700 transition">
                        <i class="fas fa-arrow-left mr-2"></i> Back to Leagues
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
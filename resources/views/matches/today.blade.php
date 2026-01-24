@extends('layouts.app')

@section('title', 'Today\'s Matches')

@section('breadcrumbs')
    <li><a href="{{ route('events.index') }}" class="text-red-600 hover:text-red-800">Events</a></li>
    <li><i class="fas fa-chevron-right text-gray-400 text-xs"></i></li>
@endsection

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="bg-gradient-to-r from-red-600 to-red-800 rounded-xl p-6 text-white">
        <div class="flex flex-col md:flex-row md:items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">Today's Football Matches</h1>
                <p class="text-red-100 mt-2">All football matches scheduled for today</p>
                <div class="flex items-center mt-4 space-x-4">
                    <div class="flex items-center">
                        <div class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                        <div class="ml-3">
                            <div class="text-sm text-red-200">Date</div>
                            <div class="font-medium">{{ now()->format('l, F j, Y') }}</div>
                        </div>
                    </div>
                    <div class="flex items-center">
                        <div class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center">
                            <i class="fas fa-futbol"></i>
                        </div>
                        <div class="ml-3">
                            <div class="text-sm text-red-200">Total Matches</div>
                            <div class="font-medium">{{ $matches->sum(function($date) { return count($date['matches']); }) }}</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="mt-4 md:mt-0">
                <a href="{{ route('football.live') }}" 
                   class="inline-flex items-center bg-white text-red-600 px-6 py-3 rounded-lg font-bold hover:bg-gray-100 transition">
                    <i class="fas fa-broadcast-tower mr-2"></i> View Live Scores
                </a>
            </div>
        </div>
    </div>

    <!-- Today's Matches -->
    <div class="bg-white rounded-lg shadow">
        <div class="border-b border-gray-200 px-6 py-4">
            <h2 class="text-xl font-bold text-gray-800">
                <i class="fas fa-calendar-day text-red-600 mr-2"></i>Matches by Date
            </h2>
        </div>
        
        <div class="p-6">
            @if(count($matches) > 0)
                @foreach($matches as $date => $dateMatches)
                <div class="mb-8">
                    <h3 class="text-lg font-bold text-gray-800 mb-4 pb-2 border-b border-gray-200">
                        <i class="fas fa-calendar-alt text-red-600 mr-2"></i>
                        {{ Carbon\Carbon::parse($date)->format('l, F j, Y') }}
                    </h3>
                    
                    <div class="space-y-4">
                        @foreach($dateMatches['matches'] as $match)
                        <div class="border border-gray-200 rounded-lg p-4 hover:border-red-300 transition">
                            <div class="flex flex-col md:flex-row md:items-center justify-between">
                                <!-- Match Info -->
                                <div class="flex-1">
                                    <div class="flex items-center space-x-4 mb-3">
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
                                                <div class="font-bold text-lg">{{ $match->homeTeam->name }}</div>
                                                <div class="text-xs text-gray-500">Home</div>
                                            </div>
                                        </div>
                                        
                                        <!-- Score -->
                                        <div class="text-center">
                                            <div class="text-2xl font-bold text-gray-800">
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
                                                    {{ Carbon\Carbon::parse($match->event_date)->format('h:i A') }}
                                                @endif
                                            </div>
                                        </div>
                                        
                                        <!-- Away Team -->
                                        <div class="flex items-center">
                                            <div class="mr-3 text-right">
                                                <div class="font-bold text-lg">{{ $match->awayTeam->name }}</div>
                                                <div class="text-xs text-gray-500">Away</div>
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
                                    <div class="flex items-center justify-between text-sm text-gray-600 mt-3 pt-3 border-t border-gray-100">
                                        <div class="flex items-center">
                                            <i class="fas fa-trophy mr-2"></i>
                                            <span>{{ $match->league->name }}</span>
                                        </div>
                                        <div class="flex items-center">
                                            <i class="fas fa-map-marker-alt mr-2"></i>
                                            <span>{{ $match->venue ?? 'TBD' }}</span>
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
                                
                                <!-- Actions -->
                                <div class="mt-4 md:mt-0 md:ml-6">
                                    <a href="{{ route('events.show', $match->id) }}" 
                                       class="inline-flex items-center bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition">
                                        <i class="fas fa-eye mr-2"></i> View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endforeach
            @else
                <div class="text-center py-12">
                    <div class="w-20 h-20 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-4">
                        <i class="fas fa-calendar-times text-gray-400 text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-700 mb-2">No Matches Today</h3>
                    <p class="text-gray-600 mb-6">There are no football matches scheduled for today.</p>
                    <a href="{{ route('events.upcoming') }}" 
                       class="inline-flex items-center bg-red-600 text-white px-6 py-3 rounded-lg font-bold hover:bg-red-700 transition">
                        <i class="fas fa-calendar-alt mr-2"></i> View Upcoming Matches
                    </a>
                </div>
            @endif
        </div>
    </div>

    <!-- Quick Links -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <a href="{{ route('football.live') }}" 
           class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition text-center group">
            <div class="w-12 h-12 mx-auto rounded-full bg-red-100 flex items-center justify-center mb-4">
                <i class="fas fa-broadcast-tower text-red-600 text-xl"></i>
            </div>
            <h3 class="font-bold text-gray-800 mb-2">Live Scores</h3>
            <p class="text-gray-600 text-sm">Real-time football action</p>
        </a>
        
        <a href="{{ route('leagues.index') }}" 
           class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition text-center group">
            <div class="w-12 h-12 mx-auto rounded-full bg-blue-100 flex items-center justify-center mb-4">
                <i class="fas fa-trophy text-blue-600 text-xl"></i>
            </div>
            <h3 class="font-bold text-gray-800 mb-2">All Leagues</h3>
            <p class="text-gray-600 text-sm">Browse football leagues</p>
        </a>
        
        <a href="{{ route('events.calendar') }}" 
           class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition text-center group">
            <div class="w-12 h-12 mx-auto rounded-full bg-green-100 flex items-center justify-center mb-4">
                <i class="fas fa-calendar-alt text-green-600 text-xl"></i>
            </div>
            <h3 class="font-bold text-gray-800 mb-2">Match Calendar</h3>
            <p class="text-gray-600 text-sm">View upcoming schedule</p>
        </a>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Auto-refresh live matches every 30 seconds
function refreshLiveMatches() {
    const liveMatches = document.querySelectorAll('.border-red-300');
    if (liveMatches.length > 0) {
        location.reload();
    }
}

// Refresh every 30 seconds if there are live matches
setInterval(refreshLiveMatches, 30000);
</script>
@endpush
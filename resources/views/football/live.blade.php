@extends('layouts.app')

@section('title', 'Live Football Matches - Sports Network')

@section('breadcrumbs')
    <li><a href="{{ route('football.index') }}" class="text-red-600 hover:text-red-800">Football</a></li>
    <li><i class="fas fa-chevron-right text-gray-400 text-xs"></i></li>
    <li class="text-gray-600">Live Matches</li>
@endsection

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Live Football Matches</h1>
        <p class="text-gray-600">Real-time scores from ongoing football matches</p>
    </div>

    @if(isset($error))
    <div class="bg-red-50 border-l-4 border-red-400 p-4 mb-6">
        <div class="flex">
            <div class="flex-shrink-0">
                <i class="fas fa-exclamation-triangle text-red-400"></i>
            </div>
            <div class="ml-3">
                <p class="text-sm text-red-700">{{ $error }}</p>
            </div>
        </div>
    </div>
    @endif

    @if($count > 0)
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <span class="live-badge px-3 py-1 rounded-full text-white font-bold">
                    <i class="fas fa-circle animate-pulse mr-2"></i>LIVE NOW
                </span>
                <span class="text-sm text-gray-600">{{ $count }} match{{ $count > 1 ? 'es' : '' }} in progress</span>
            </div>
            <div class="text-sm text-gray-500">
                Last updated: {{ $timestamp }}
            </div>
        </div>
    </div>

    <div class="space-y-4">
        @foreach($matches as $match)
        <div class="score-card bg-white rounded-lg border-l-4 border-red-600 shadow-lg hover:shadow-xl transition">
            <div class="p-6">
                <!-- Match Header -->
                <div class="flex justify-between items-center mb-4">
                    <div class="flex items-center space-x-2">
                        <img src="{{ $match['competition']['emblem'] ?? 'https://via.placeholder.com/24' }}" 
                             alt="{{ $match['competition']['name'] }}" 
                             class="h-6 w-6">
                        <span class="font-medium text-gray-700">{{ $match['competition']['name'] }}</span>
                        <span class="text-sm text-gray-500">• Matchday {{ $match['matchday'] ?? '?' }}</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-sm font-bold">
                            <i class="fas fa-circle animate-pulse mr-1"></i>{{ $match['minute'] ?? 'LIVE' }}
                        </span>
                        <span class="text-sm text-gray-500">{{ $match['venue'] ?? '' }}</span>
                    </div>
                </div>

                <!-- Teams and Score -->
                <div class="grid grid-cols-3 gap-4 items-center">
                    <!-- Home Team -->
                    <div class="text-center">
                        <img src="{{ $match['homeTeam']['crest'] ?? 'https://via.placeholder.com/80' }}" 
                             alt="{{ $match['homeTeam']['name'] }}" 
                             class="h-20 w-20 mx-auto mb-3 team-logo">
                        <h3 class="font-bold text-lg">{{ $match['homeTeam']['shortName'] }}</h3>
                        <p class="text-sm text-gray-600">{{ $match['homeTeam']['name'] }}</p>
                        <div class="mt-2">
                            <div class="inline-block px-3 py-1 bg-gray-100 rounded text-sm">
                                {{ $match['score']['halfTime']['home'] ?? '0' }} HT
                            </div>
                        </div>
                    </div>

                    <!-- Score -->
                    <div class="text-center">
                        <div class="text-5xl font-bold mb-2 score-animation">
                            {{ $match['score']['fullTime']['home'] ?? '0' }} - {{ $match['score']['fullTime']['away'] ?? '0' }}
                        </div>
                        <div class="text-sm text-gray-500 mb-2">{{ $match['status'] }}</div>
                        
                        @if(isset($match['score']['winner']))
                        <div class="inline-block px-3 py-1 text-xs rounded-full 
                            @if($match['score']['winner'] == 'HOME') bg-green-100 text-green-800
                            @elseif($match['score']['winner'] == 'AWAY') bg-red-100 text-red-800
                            @else bg-gray-100 text-gray-800 @endif">
                            {{ $match['score']['winner'] == 'DRAW' ? 'Draw' : 'Winning' }}
                        </div>
                        @endif
                    </div>

                    <!-- Away Team -->
                    <div class="text-center">
                        <img src="{{ $match['awayTeam']['crest'] ?? 'https://via.placeholder.com/80' }}" 
                             alt="{{ $match['awayTeam']['name'] }}" 
                             class="h-20 w-20 mx-auto mb-3 team-logo">
                        <h3 class="font-bold text-lg">{{ $match['awayTeam']['shortName'] }}</h3>
                        <p class="text-sm text-gray-600">{{ $match['awayTeam']['name'] }}</p>
                        <div class="mt-2">
                            <div class="inline-block px-3 py-1 bg-gray-100 rounded text-sm">
                                {{ $match['score']['halfTime']['away'] ?? '0' }} HT
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Match Details -->
                <div class="mt-6 pt-4 border-t border-gray-200">
                    <div class="grid grid-cols-3 gap-4 text-center text-sm text-gray-600">
                        <div>
                            <i class="fas fa-users mr-1"></i>
                            Referee: {{ $match['referees'][0]['name'] ?? 'TBD' }}
                        </div>
                        <div>
                            <i class="fas fa-map-marker-alt mr-1"></i>
                            {{ $match['venue'] ?? 'Unknown Stadium' }}
                        </div>
                        <div>
                            <i class="fas fa-clock mr-1"></i>
                            {{ \Carbon\Carbon::parse($match['utcDate'])->format('H:i') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="mt-8 text-center text-gray-500 text-sm">
        <p>Matches auto-refresh every 30 seconds</p>
        <p class="mt-1">Last update: {{ $timestamp }}</p>
    </div>

    @else
    <div class="bg-white rounded-lg shadow p-8 text-center">
        <div class="mb-4">
            <i class="fas fa-futbol text-gray-300 text-6xl"></i>
        </div>
        <h3 class="text-xl font-bold text-gray-700 mb-2">No Live Matches</h3>
        <p class="text-gray-600 mb-6">There are no football matches currently in progress.</p>
        
        <div class="space-y-4 max-w-md mx-auto">
            <a href="{{ route('football.matches') }}" 
               class="block bg-blue-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-blue-700 transition">
                <i class="fas fa-calendar-alt mr-2"></i>View Upcoming Matches
            </a>
            <a href="{{ route('football.index') }}" 
               class="block bg-gray-800 text-white px-6 py-3 rounded-lg font-medium hover:bg-gray-900 transition">
                <i class="fas fa-home mr-2"></i>Return to Football Hub
            </a>
        </div>
    </div>
    @endif
</div>

@push('scripts')
<script>
// Auto-refresh every 30 seconds
setTimeout(() => {
    window.location.reload();
}, 30000);

// Update timestamp every minute
setInterval(() => {
    const now = new Date();
    const timeString = now.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
    document.querySelectorAll('.last-update').forEach(el => {
        el.textContent = timeString;
    });
}, 60000);
</script>
@endpush
@endsection
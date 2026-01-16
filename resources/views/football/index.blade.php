@extends('layouts.app')

@section('title', 'Football - Sports Network')

@section('breadcrumbs')
    <li><a href="{{ route('football.index') }}" class="text-red-600 hover:text-red-800">Football</a></li>
@endsection

@section('content')
<div class="container mx-auto px-4 py-8">
    <!-- Header -->
    <div class="mb-8">
        <div class="bg-gradient-to-r from-green-800 to-green-600 rounded-xl p-6 text-white">
            <h1 class="text-3xl md:text-4xl font-bold mb-2">Football Hub</h1>
            <p class="text-green-100">Live scores, standings, and news from world football</p>
        </div>
    </div>

    <!-- Live Matches -->
    @if(count($liveMatches) > 0)
    <div class="mb-8">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-2xl font-bold text-gray-800">
                <i class="fas fa-broadcast-tower text-red-600 mr-2"></i>Live Now
            </h2>
            <a href="{{ route('football.live') }}" class="text-red-600 hover:text-red-800 font-medium">
                View All Live <i class="fas fa-arrow-right ml-1"></i>
            </a>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($liveMatches as $match)
            <div class="score-card bg-white rounded-lg border-l-4 border-red-600 p-4">
                <div class="flex justify-between items-center mb-2">
                    <span class="text-sm font-medium text-gray-500">
                        {{ $match['competition']['name'] ?? 'Football' }}
                    </span>
                    <span class="live-badge px-2 py-1 rounded-full text-xs font-bold text-white">
                        <i class="fas fa-circle animate-pulse mr-1"></i>LIVE {{ $match['minute'] ?? '' }}
                    </span>
                </div>
                
                <div class="flex items-center justify-between mb-4">
                    <div class="text-center flex-1">
                        <img src="{{ $match['homeTeam']['crest'] ?? 'https://via.placeholder.com/40' }}" 
                             alt="{{ $match['homeTeam']['shortName'] }}" 
                             class="h-12 w-12 mx-auto mb-2 team-logo">
                        <div class="font-bold">{{ $match['homeTeam']['shortName'] }}</div>
                    </div>
                    
                    <div class="text-center mx-4">
                        <div class="text-3xl font-bold">
                            {{ $match['score']['fullTime']['home'] ?? '0' }} - {{ $match['score']['fullTime']['away'] ?? '0' }}
                        </div>
                        <div class="text-xs text-gray-500 mt-1">HT: {{ $match['score']['halfTime']['home'] ?? '0' }}-{{ $match['score']['halfTime']['away'] ?? '0' }}</div>
                    </div>
                    
                    <div class="text-center flex-1">
                        <img src="{{ $match['awayTeam']['crest'] ?? 'https://via.placeholder.com/40' }}" 
                             alt="{{ $match['awayTeam']['shortName'] }}" 
                             class="h-12 w-12 mx-auto mb-2 team-logo">
                        <div class="font-bold">{{ $match['awayTeam']['shortName'] }}</div>
                    </div>
                </div>
                
                <div class="text-center text-sm text-gray-600">
                    {{ $match['venue'] ?? 'Stadium' }} | {{ $match['competition']['name'] ?? '' }}
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <!-- Today's Matches -->
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-gray-800 mb-4">
            <i class="far fa-calendar-alt text-blue-600 mr-2"></i>Today's Matches
        </h2>
        
        @if(count($todayMatches) > 0)
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Match</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Competition</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($todayMatches as $match)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    {{ \Carbon\Carbon::parse($match['utcDate'])->format('H:i') }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <img src="{{ $match['homeTeam']['crest'] ?? 'https://via.placeholder.com/24' }}" 
                                         alt="" class="h-6 w-6 mr-2">
                                    <span class="font-medium">{{ $match['homeTeam']['shortName'] }}</span>
                                    <span class="mx-2">vs</span>
                                    <span class="font-medium">{{ $match['awayTeam']['shortName'] }}</span>
                                    <img src="{{ $match['awayTeam']['crest'] ?? 'https://via.placeholder.com/24' }}" 
                                         alt="" class="h-6 w-6 ml-2">
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ $match['competition']['name'] }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 py-1 text-xs rounded-full 
                                    @if($match['status'] == 'LIVE') bg-red-100 text-red-800
                                    @elseif($match['status'] == 'FINISHED') bg-green-100 text-green-800
                                    @else bg-blue-100 text-blue-800 @endif">
                                    {{ $match['status'] }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @else
        <div class="bg-white rounded-lg shadow p-8 text-center">
            <i class="fas fa-futbol text-gray-300 text-4xl mb-4"></i>
            <h3 class="text-lg font-medium text-gray-700 mb-2">No matches today</h3>
            <p class="text-gray-500">Check back tomorrow for more football action!</p>
        </div>
        @endif
    </div>

    <!-- Competitions Grid -->
    @if(count($majorCompetitions) > 0)
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-gray-800 mb-4">
            <i class="fas fa-trophy text-yellow-600 mr-2"></i>Football Leagues
        </h2>
        
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
            @foreach($majorCompetitions as $competition)
            <a href="{{ route('football.competition', $competition['code']) }}" 
               class="bg-white rounded-lg shadow p-4 text-center hover:shadow-lg transition transform hover:-translate-y-1">
                <div class="league-logo mb-2">
                    <img src="{{ $competition['emblem'] ?? 'https://via.placeholder.com/60' }}" 
                         alt="{{ $competition['name'] }}" 
                         class="h-16 w-16 mx-auto">
                </div>
                <div class="font-medium text-gray-800">{{ $competition['name'] }}</div>
                <div class="text-xs text-gray-500">{{ $competition['area']['name'] ?? '' }}</div>
            </a>
            @endforeach
        </div>
    </div>
    @endif

    <!-- Quick Links -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
        <a href="{{ route('football.live') }}" 
           class="bg-gradient-to-r from-red-600 to-red-800 text-white rounded-lg shadow p-6 text-center hover:shadow-lg transition">
            <i class="fas fa-play-circle text-3xl mb-2"></i>
            <h3 class="text-xl font-bold">Live Scores</h3>
            <p class="text-red-200">Follow live matches</p>
        </a>
        
        <a href="{{ route('football.matches') }}" 
           class="bg-gradient-to-r from-blue-600 to-blue-800 text-white rounded-lg shadow p-6 text-center hover:shadow-lg transition">
            <i class="fas fa-calendar-alt text-3xl mb-2"></i>
            <h3 class="text-xl font-bold">All Matches</h3>
            <p class="text-blue-200">Browse all fixtures</p>
        </a>
        
        <a href="{{ route('football.status') }}" 
           class="bg-gradient-to-r from-green-600 to-green-800 text-white rounded-lg shadow p-6 text-center hover:shadow-lg transition">
            <i class="fas fa-chart-line text-3xl mb-2"></i>
            <h3 class="text-xl font-bold">API Status</h3>
            <p class="text-green-200">Check API limits</p>
        </a>
    </div>
</div>

@push('scripts')
<script>
// Auto-refresh for live scores
setInterval(() => {
    if (window.location.pathname === '/football' || window.location.pathname === '/football/live') {
        window.location.reload();
    }
}, 30000); // Refresh every 30 seconds
</script>
@endpush
@endsection
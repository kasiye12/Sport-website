@extends('layouts.app')

@section('title', 'Football Home')

@section('content')
<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold mb-6">Football</h1>
    
    @if(isset($error))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            {{ $error }}
        </div>
    @endif
    
    <!-- Live Matches Section -->
    @if($liveMatches->count() > 0)
    <div class="mb-8">
        <h2 class="text-2xl font-bold mb-4 flex items-center">
            <span class="bg-red-500 text-white text-xs px-2 py-1 rounded mr-2">LIVE</span>
            Live Matches
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($liveMatches as $match)
            <a href="{{ route('football.match', $match['id']) }}" class="bg-white rounded-lg shadow p-4 hover:shadow-lg transition">
                <div class="flex items-center justify-between mb-2">
                    <div class="text-sm text-gray-500">{{ $match['league']['name'] }}</div>
                    <div class="text-sm font-bold text-red-600">{{ $match['time_elapsed'] }}</div>
                </div>
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <div class="w-8 h-8 bg-gray-200 rounded-full mr-2"></div>
                        <span>{{ $match['home_team']['name'] }}</span>
                    </div>
                    <span class="font-bold text-xl">{{ $match['home_team']['score'] }}</span>
                </div>
                <div class="flex items-center justify-between mt-2">
                    <div class="flex items-center">
                        <div class="w-8 h-8 bg-gray-200 rounded-full mr-2"></div>
                        <span>{{ $match['away_team']['name'] }}</span>
                    </div>
                    <span class="font-bold text-xl">{{ $match['away_team']['score'] }}</span>
                </div>
            </a>
            @endforeach
        </div>
    </div>
    @endif
    
    <!-- Upcoming Matches -->
    @if($upcomingMatches->count() > 0)
    <div class="mb-8">
        <h2 class="text-2xl font-bold mb-4">Upcoming Matches</h2>
        <div class="bg-white rounded-lg shadow overflow-hidden">
            @foreach($upcomingMatches as $match)
            <a href="{{ route('football.match', $match['id']) }}" class="flex items-center justify-between p-4 border-b hover:bg-gray-50">
                <div class="text-sm text-gray-500">{{ $match['time'] }}</div>
                <div class="flex-1 mx-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-6 h-6 bg-gray-200 rounded-full mr-2"></div>
                            <span>{{ $match['home_team']['name'] }}</span>
                        </div>
                        <span class="text-gray-400">vs</span>
                        <div class="flex items-center">
                            <span>{{ $match['away_team']['name'] }}</span>
                            <div class="w-6 h-6 bg-gray-200 rounded-full ml-2"></div>
                        </div>
                    </div>
                </div>
                <div class="text-sm text-gray-500">{{ $match['league']['short_name'] ?? $match['league']['name'] }}</div>
            </a>
            @endforeach
        </div>
    </div>
    @endif
    
    <!-- Top Scorers -->
    @if(!empty($topScorers))
    <div class="mb-8">
        <h2 class="text-2xl font-bold mb-4">Top Scorers</h2>
        <div class="bg-white rounded-lg shadow overflow-hidden">
            @foreach($topScorers as $scorer)
            <div class="flex items-center justify-between p-4 border-b">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-gray-200 rounded-full mr-3"></div>
                    <div>
                        <div class="font-semibold">{{ $scorer['player']['name'] }}</div>
                        <div class="text-sm text-gray-500">{{ $scorer['team']['name'] }}</div>
                    </div>
                </div>
                <div class="text-lg font-bold">{{ $scorer['goals'] }} goals</div>
            </div>
            @endforeach
        </div>
    </div>
    @endif
    
    <!-- Latest News -->
    @if(!empty($latestNews))
    <div class="mb-8">
        <h2 class="text-2xl font-bold mb-4">Latest News</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach($latestNews as $news)
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="h-40 bg-gray-300"></div>
                <div class="p-4">
                    <div class="text-sm text-gray-500 mb-1">{{ $news['category'] }}</div>
                    <h3 class="font-bold mb-2">{{ $news['title'] }}</h3>
                    <p class="text-gray-600 text-sm mb-3">{{ $news['excerpt'] }}</p>
                    <div class="flex justify-between items-center">
                        <span class="text-xs text-gray-500">{{ $news['source'] }}</span>
                        <span class="text-xs text-gray-500">{{ \Carbon\Carbon::parse($news['published_at'])->diffForHumans() }}</span>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif
    
    <!-- Quick Links -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <a href="{{ route('football.live') }}" class="bg-blue-500 text-white rounded-lg p-4 text-center hover:bg-blue-600 transition">
            <div class="text-lg font-bold">Live Scores</div>
        </a>
        <a href="{{ route('football.matches') }}" class="bg-green-500 text-white rounded-lg p-4 text-center hover:bg-green-600 transition">
            <div class="text-lg font-bold">Matches</div>
        </a>
        <a href="{{ route('football.standings', 'PL') }}" class="bg-purple-500 text-white rounded-lg p-4 text-center hover:bg-purple-600 transition">
            <div class="text-lg font-bold">Standings</div>
        </a>
        <a href="{{ route('football.scorers', 'PL') }}" class="bg-yellow-500 text-white rounded-lg p-4 text-center hover:bg-yellow-600 transition">
            <div class="text-lg font-bold">Top Scorers</div>
        </a>
    </div>
</div>
@endsection
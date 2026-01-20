@extends('layouts.app')

@section('title', 'Sports Network - Live Scores, News & Highlights')
@section('breadcrumbs')
    <li class="text-gray-600">Home</li>
@endsection

@section('content')
    <!-- Main Hero Section -->
    <div class="mb-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Featured Content -->
            <div class="lg:col-span-2">
                <div class="highlight-card rounded-xl overflow-hidden">
                    <div class="p-8">
                        <div class="flex items-center mb-4">
                            <span class="live-badge px-4 py-1 rounded-full text-white font-bold text-sm">
                                <i class="fas fa-circle animate-pulse mr-2"></i>LIVE NOW
                            </span>
                            <span class="ml-4 text-gray-300">{{ now()->format('F j, Y • g:i A') }}</span>
                        </div>
                        
                        <h1 class="text-4xl font-bold mb-4 text-white">Championship Final: Live Coverage</h1>
                        <p class="text-gray-300 mb-6 text-lg">
                            Follow minute-by-minute updates from the biggest game of the season. Expert analysis and real-time stats.
                        </p>
                        
                        <div class="flex items-center justify-between mb-6">
                            <div class="text-center">
                                <img src="https://cdn.pixabay.com/photo/2016/11/29/12/13/football-1869536_1280.jpg" 
                                     alt="Team A" class="team-logo w-24 h-24 mx-auto mb-3">
                                <div class="text-2xl font-bold text-white">M. United</div>
                                <div class="text-gray-400">Manchester, UK</div>
                            </div>
                            
                            <div class="text-center mx-6">
                                <div class="text-5xl font-bold text-white score-animation">2 - 1</div>
                                <div class="text-gray-400 mt-2">65'</div>
                                <div class="mt-4">
                                    <button class="bg-red-600 text-white px-6 py-2 rounded-lg font-bold hover:bg-red-700 transition">
                                        <i class="fas fa-play mr-2"></i>Watch Live
                                    </button>
                                </div>
                            </div>
                            
                            <div class="text-center">
                                <img src="https://cdn.pixabay.com/photo/2016/11/29/12/30/football-1869545_1280.jpg" 
                                     alt="Team B" class="team-logo w-24 h-24 mx-auto mb-3">
                                <div class="text-2xl font-bold text-white">Barcelona</div>
                                <div class="text-gray-400">Barcelona, ES</div>
                            </div>
                        </div>
                        
                        <div class="bg-black/50 rounded-lg p-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-gray-400 text-sm">LIVE STATS</div>
                                    <div class="text-white">Possession: 58% - 42% • Shots: 12 - 8</div>
                                </div>
                                <a href="#" class="text-red-400 hover:text-red-300 font-medium">
                                    Full Match Details <i class="fas fa-arrow-right ml-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Live Scores Sidebar -->
            <div class="space-y-4">
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <div class="bg-gray-800 text-white px-4 py-3">
                        <h2 class="font-bold text-lg">
                            <i class="fas fa-broadcast-tower mr-2 text-red-400"></i>LIVE SCORES
                        </h2>
                    </div>
                    
                    <div class="divide-y divide-gray-200">
                        @if(count($liveEvents) > 0)
                            @foreach($liveEvents as $event)
                            <div class="p-4 hover:bg-gray-50 transition">
                                <div class="flex justify-between items-center mb-2">
                                    <span class="text-xs font-medium text-gray-500">{{ $event['league']['name'] ?? 'Unknown League' }}</span>
                                    @if($event['is_live'] ?? false)
                                    <span class="text-xs bg-red-100 text-red-800 px-2 py-1 rounded-full">
                                        <i class="fas fa-circle animate-pulse mr-1"></i>LIVE
                                    </span>
                                    @elseif($event['is_finished'] ?? false)
                                    <span class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded-full">
                                        FINISHED
                                    </span>
                                    @else
                                    <span class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded-full">
                                        {{ strtoupper($event['status'] ?? 'SCHEDULED') }}
                                    </span>
                                    @endif
                                </div>
                                
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="font-bold">{{ $event['home_team']['short_name'] ?? 'HOME' }}</div>
                                        <div class="text-xs text-gray-600">{{ $event['home_team']['name'] ?? 'Unknown Team' }}</div>
                                    </div>
                                    <div class="text-center mx-2">
                                        <div class="text-xl font-bold live-score">
                                            {{ $event['home_team']['score'] ?? '0' }} - {{ $event['away_team']['score'] ?? '0' }}
                                        </div>
                                        <div class="text-xs text-gray-500">{{ $event['time'] ?? '00:00' }}</div>
                                    </div>
                                    <div class="flex-1 text-right">
                                        <div class="font-bold">{{ $event['away_team']['short_name'] ?? 'AWAY' }}</div>
                                        <div class="text-xs text-gray-600">{{ $event['away_team']['name'] ?? 'Unknown Team' }}</div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        @else
                            <div class="p-4 text-center text-gray-500">
                                <i class="fas fa-tv text-gray-300 text-2xl mb-2"></i>
                                <div>No live events at the moment</div>
                                <div class="text-sm mt-1">Check back later for updates</div>
                            </div>
                        @endif
                    </div>
                    
                    <div class="bg-gray-50 p-4 text-center">
                        <a href="{{ route('events.index') }}" class="text-blue-600 hover:text-blue-800 font-medium">
                            View All Scores <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
                
                <!-- Quick Links -->
                <div class="bg-white rounded-lg shadow p-4">
                    <h3 class="font-bold text-gray-800 mb-3">QUICK LINKS</h3>
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('events.index') }}" 
                           class="bg-gray-100 hover:bg-red-50 p-3 rounded-lg text-center transition">
                            <i class="fas fa-calendar-day text-red-600 mb-2"></i>
                            <div class="font-medium">Today's Games</div>
                        </a>
                        <a href="{{ route('leagues.index') }}" 
                           class="bg-gray-100 hover:bg-blue-50 p-3 rounded-lg text-center transition">
                            <i class="fas fa-trophy text-blue-600 mb-2"></i>
                            <div class="font-medium">Leagues</div>
                        </a>
                        <a href="#" 
                           class="bg-gray-100 hover:bg-green-50 p-3 rounded-lg text-center transition">
                            <i class="fas fa-newspaper text-green-600 mb-2"></i>
                            <div class="font-medium">News</div>
                        </a>
                        <a href="#" 
                           class="bg-gray-100 hover:bg-purple-50 p-3 rounded-lg text-center transition">
                            <i class="fas fa-chart-line text-purple-600 mb-2"></i>
                            <div class="font-medium">Stats</div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Sports Categories Grid -->
    <div class="mb-8">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold text-gray-800">POPULAR SPORTS</h2>
            <a href="{{ route('leagues.index') }}" class="text-red-600 hover:text-red-800 font-medium">
                All Sports <i class="fas fa-arrow-right ml-1"></i>
            </a>
        </div>
        
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
            @php
                $featuredLeagues = $featuredLeagues ?? collect();
            @endphp
            @if(count($featuredLeagues) > 0)
                @foreach($featuredLeagues as $league)
                <a href="{{ route('events.index', ['league' => $league['id'] ?? 1]) }}" 
                   class="bg-white rounded-lg shadow p-4 text-center hover:shadow-lg transition transform hover:-translate-y-1">
                    <div class="league-logo mb-3">
                        @if($league['logo'] ?? false)
                            <img src="{{ $league['logo'] }}" alt="{{ $league['name'] }}" class="w-16 h-16 mx-auto rounded-full">
                        @else
                            <div class="w-16 h-16 mx-auto rounded-full bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center">
                                @php
                                    $icon = match($league['sport_type'] ?? 'soccer') {
                                        'soccer' => 'futbol',
                                        'basketball' => 'basketball-ball',
                                        'football' => 'football-ball',
                                        'baseball' => 'baseball-ball',
                                        'hockey' => 'hockey-puck',
                                        'tennis' => 'tennis-ball',
                                        'cricket' => 'cricket',
                                        'rugby' => 'football-ball',
                                        'golf' => 'golf-ball',
                                        'volleyball' => 'volleyball-ball',
                                        'american-football' => 'football-ball',
                                        default => 'trophy'
                                    };
                                @endphp
                                <i class="fas fa-{{ $icon }} text-2xl text-gray-600"></i>
                            </div>
                        @endif
                    </div>
                    <div class="font-bold text-gray-800">{{ $league['name'] ?? 'Unknown League' }}</div>
                    <div class="text-xs text-gray-500 mt-1">{{ $league['country'] ?? 'Unknown' }}</div>
                </a>
                @endforeach
            @else
                @php
                    $defaultLeagues = [
                        ['name' => 'Premier League', 'sport_type' => 'soccer', 'country' => 'England'],
                        ['name' => 'Champions League', 'sport_type' => 'soccer', 'country' => 'Europe'],
                        ['name' => 'La Liga', 'sport_type' => 'soccer', 'country' => 'Spain'],
                        ['name' => 'NBA', 'sport_type' => 'basketball', 'country' => 'USA'],
                        ['name' => 'NFL', 'sport_type' => 'american-football', 'country' => 'USA'],
                        ['name' => 'MLB', 'sport_type' => 'baseball', 'country' => 'USA'],
                    ];
                @endphp
                @foreach($defaultLeagues as $league)
                <div class="bg-white rounded-lg shadow p-4 text-center">
                    <div class="league-logo mb-3">
                        <div class="w-16 h-16 mx-auto rounded-full bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center">
                            @php
                                $icon = match($league['sport_type']) {
                                    'soccer' => 'futbol',
                                    'basketball' => 'basketball-ball',
                                    'football' => 'football-ball',
                                    'baseball' => 'baseball-ball',
                                    'hockey' => 'hockey-puck',
                                    'tennis' => 'tennis-ball',
                                    'cricket' => 'cricket',
                                    'rugby' => 'football-ball',
                                    'golf' => 'golf-ball',
                                    'volleyball' => 'volleyball-ball',
                                    'american-football' => 'football-ball',
                                    default => 'trophy'
                                };
                            @endphp
                            <i class="fas fa-{{ $icon }} text-2xl text-gray-600"></i>
                        </div>
                    </div>
                    <div class="font-bold text-gray-800">{{ $league['name'] }}</div>
                    <div class="text-xs text-gray-500 mt-1">{{ $league['country'] }}</div>
                </div>
                @endforeach
            @endif
        </div>
    </div>
    
    <!-- Upcoming Events Section -->
    <div class="mb-8">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold text-gray-800">UPCOMING EVENTS</h2>
            <a href="{{ route('events.index') }}" class="text-red-600 hover:text-red-800 font-medium">
                View Schedule <i class="fas fa-arrow-right ml-1"></i>
            </a>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @php
                // Get upcoming events from database
                $upcomingEvents = \App\Models\SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                    ->where('status', 'scheduled')
                    ->where('event_date', '>=', now())
                    ->orderBy('event_date')
                    ->take(3)
                    ->get();
            @endphp
            
            @if(count($upcomingEvents) > 0)
                @foreach($upcomingEvents as $event)
                <div class="score-card bg-white rounded-xl overflow-hidden">
                    <div class="bg-gradient-to-r from-gray-800 to-gray-900 text-white p-4">
                        <div class="flex justify-between items-center">
                            <div class="font-medium">{{ $event->league->name ?? 'Unknown League' }}</div>
                            <div class="text-sm">
                                <i class="far fa-clock mr-1"></i>
                                <span class="countdown" data-time="{{ $event->event_date->toISOString() }}">
                                    {{ $event->event_date->diffForHumans() }}
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-6">
                            <div class="text-center">
                                @if($event->homeTeam->logo ?? false)
                                    <img src="{{ $event->homeTeam->logo }}" alt="{{ $event->homeTeam->name }}" class="w-16 h-16 mx-auto mb-2 rounded-full">
                                @else
                                    <div class="w-16 h-16 rounded-full bg-gray-100 mx-auto mb-2 flex items-center justify-center">
                                        <i class="fas fa-users text-gray-600 text-2xl"></i>
                                    </div>
                                @endif
                                <div class="font-bold">{{ $event->homeTeam->short_name ?? $event->homeTeam->name }}</div>
                                <div class="text-sm text-gray-600">{{ $event->homeTeam->city ?? '' }}</div>
                            </div>
                            
                            <div class="text-center">
                                <div class="text-3xl font-bold text-gray-800">VS</div>
                                <div class="text-sm text-gray-500 mt-2">{{ $event->event_date->format('M j • H:i') }}</div>
                            </div>
                            
                            <div class="text-center">
                                @if($event->awayTeam->logo ?? false)
                                    <img src="{{ $event->awayTeam->logo }}" alt="{{ $event->awayTeam->name }}" class="w-16 h-16 mx-auto mb-2 rounded-full">
                                @else
                                    <div class="w-16 h-16 rounded-full bg-gray-100 mx-auto mb-2 flex items-center justify-center">
                                        <i class="fas fa-users text-gray-600 text-2xl"></i>
                                    </div>
                                @endif
                                <div class="font-bold">{{ $event->awayTeam->short_name ?? $event->awayTeam->name }}</div>
                                <div class="text-sm text-gray-600">{{ $event->awayTeam->city ?? '' }}</div>
                            </div>
                        </div>
                        
                        <div class="text-center">
                            <a href="{{ route('events.show', $event->id) }}" 
                               class="inline-block bg-gray-800 text-white px-6 py-2 rounded-lg font-medium hover:bg-black transition">
                                <i class="far fa-calendar-alt mr-2"></i>View Details
                            </a>
                        </div>
                    </div>
                </div>
                @endforeach
            @else
                @for($i = 1; $i <= 3; $i++)
                <div class="score-card bg-white rounded-xl overflow-hidden">
                    <div class="bg-gradient-to-r from-gray-800 to-gray-900 text-white p-4">
                        <div class="flex justify-between items-center">
                            <div class="font-medium">Premier League</div>
                            <div class="text-sm">
                                <i class="far fa-clock mr-1"></i>
                                <span>Tomorrow</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-6">
                            <div class="text-center">
                                <div class="w-16 h-16 rounded-full bg-gray-100 mx-auto mb-2 flex items-center justify-center">
                                    <i class="fas fa-users text-gray-600 text-2xl"></i>
                                </div>
                                <div class="font-bold">Team A</div>
                                <div class="text-sm text-gray-600">City</div>
                            </div>
                            
                            <div class="text-center">
                                <div class="text-3xl font-bold text-gray-800">VS</div>
                                <div class="text-sm text-gray-500 mt-2">Tomorrow • 15:00</div>
                            </div>
                            
                            <div class="text-center">
                                <div class="w-16 h-16 rounded-full bg-gray-100 mx-auto mb-2 flex items-center justify-center">
                                    <i class="fas fa-users text-gray-600 text-2xl"></i>
                                </div>
                                <div class="font-bold">Team B</div>
                                <div class="text-sm text-gray-600">City</div>
                            </div>
                        </div>
                        
                        <div class="text-center">
                            <a href="#" 
                               class="inline-block bg-gray-800 text-white px-6 py-2 rounded-lg font-medium hover:bg-black transition">
                                <i class="far fa-calendar-alt mr-2"></i>View Details
                            </a>
                        </div>
                    </div>
                </div>
                @endfor
            @endif
        </div>
    </div>
    
    <!-- Stats & Leaderboards -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                    <!-- Top Teams -->
            @php
                // Simple solution - get teams and calculate wins manually
                $footballTeams = \App\Models\Team::with('league')
                    ->whereHas('league', function($query) {
                        $query->where('sport_type', 'soccer');
                    })
                    ->take(8)
                    ->get();
                
                // Calculate wins for each team
                $topTeams = collect();
                foreach ($footballTeams as $team) {
                    $homeWins = \App\Models\SportsEvent::where('home_team_id', $team->id)
                        ->where('status', 'finished')
                        ->whereColumn('home_team_score', '>', 'away_team_score')
                        ->count();
                    
                    $awayWins = \App\Models\SportsEvent::where('away_team_id', $team->id)
                        ->where('status', 'finished')
                        ->whereColumn('away_team_score', '>', 'home_team_score')
                        ->count();
                    
                    $totalWins = $homeWins + $awayWins;
                    
                    $team->total_wins = $totalWins;
                    $topTeams->push($team);
                }
                
                // Sort by wins and take top 5
                $topTeams = $topTeams->sortByDesc('total_wins')->take(5);
            @endphp
            
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="bg-green-800 text-white px-4 py-3">
                    <h3 class="font-bold">
                        <i class="fas fa-crown mr-2"></i>TOP TEAMS
                    </h3>
                </div>
                <div class="p-4">
                    <div class="space-y-3">
                        @if($topTeams->count() > 0)
                            @foreach($topTeams as $index => $team)
                            <div class="flex items-center p-2 rounded hover:bg-gray-50">
                                <div class="w-6 text-center font-bold text-gray-700">{{ $index + 1 }}</div>
                                <div class="flex-1 flex items-center ml-2">
                                    @if($team->logo)
                                        <img src="{{ $team->logo }}" alt="{{ $team->name }}" class="w-6 h-6 mr-2 rounded">
                                    @else
                                        <div class="w-6 h-6 rounded bg-green-100 flex items-center justify-center mr-2">
                                            <i class="fas fa-users text-green-600 text-xs"></i>
                                        </div>
                                    @endif
                                    <span class="text-sm">{{ $team->short_name ?? $team->name }}</span>
                                </div>
                                <div class="font-bold text-green-600">{{ $team->total_wins ?? 0 }}W</div>
                            </div>
                            @endforeach
                        @else
                            @for($i = 1; $i <= 5; $i++)
                            <div class="flex items-center p-2 rounded hover:bg-gray-50">
                                <div class="w-6 text-center font-bold text-gray-700">{{ $i }}</div>
                                <div class="flex-1 flex items-center ml-2">
                                    <div class="w-6 h-6 rounded bg-green-100 flex items-center justify-center mr-2">
                                        <i class="fas fa-users text-green-600 text-xs"></i>
                                    </div>
                                    <span class="text-sm">Team {{ $i }}</span>
                                </div>
                                <div class="font-bold text-green-600">{{ rand(5, 15) }}W</div>
                            </div>
                            @endfor
                        @endif
                    </div>
                </div>
            </div>
        
        <!-- Recent News -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-gradient-to-r from-blue-600 to-blue-700 text-white px-6 py-4">
                <h2 class="text-xl font-bold">
                    <i class="fas fa-newspaper mr-3"></i>LATEST NEWS
                </h2>
            </div>
            
            <div class="p-6">
                <div class="space-y-4">
                    @if(isset($latestNews) && count($latestNews) > 0)
                        @foreach($latestNews as $news)
                        <div class="flex items-start pb-4 border-b border-gray-100 last:border-0 last:pb-0">
                            <div class="flex-shrink-0 w-20 h-20 bg-gray-200 rounded-lg overflow-hidden mr-4">
                                <img src="{{ $news['image'] ?? 'https://cdn.pixabay.com/photo/2016/11/29/09/10/american-football-1868704_1280.jpg' }}" 
                                     alt="News" class="w-full h-full object-cover">
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-800 mb-1 hover:text-red-600 transition">
                                    <a href="#">{{ $news['title'] ?? 'News Title' }}</a>
                                </h3>
                                <p class="text-sm text-gray-600 mb-2">{{ $news['excerpt'] ?? 'News excerpt...' }}</p>
                                <div class="flex items-center text-xs text-gray-500">
                                    <span><i class="far fa-clock mr-1"></i>{{ $news['published_at'] ?? '2 hours ago' }}</span>
                                    <span class="mx-2">•</span>
                                    <span><i class="far fa-eye mr-1"></i>{{ rand(1, 10) }}k views</span>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    @else
                        @for($i = 1; $i <= 3; $i++)
                        <div class="flex items-start pb-4 border-b border-gray-100 last:border-0 last:pb-0">
                            <div class="flex-shrink-0 w-20 h-20 bg-gray-200 rounded-lg overflow-hidden mr-4">
                                <img src="https://cdn.pixabay.com/photo/2016/11/29/09/10/american-football-1868704_1280.jpg" 
                                     alt="News" class="w-full h-full object-cover">
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-800 mb-1 hover:text-red-600 transition">
                                    <a href="#">Sports News Headline {{ $i }}</a>
                                </h3>
                                <p class="text-sm text-gray-600 mb-2">Latest updates from the world of sports...</p>
                                <div class="flex items-center text-xs text-gray-500">
                                    <span><i class="far fa-clock mr-1"></i>{{ $i }} hour{{ $i > 1 ? 's' : '' }} ago</span>
                                    <span class="mx-2">•</span>
                                    <span><i class="far fa-eye mr-1"></i>{{ rand(1, 10) }}k views</span>
                                </div>
                            </div>
                        </div>
                        @endfor
                    @endif
                </div>
                
                <div class="mt-6 text-center">
                    <a href="#" class="inline-block bg-gray-100 hover:bg-gray-200 text-gray-800 px-6 py-2 rounded-lg font-medium transition">
                        <i class="fas fa-plus mr-2"></i>Load More News
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Video Highlights -->
    <div class="mb-8">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold text-gray-800">
                <i class="fas fa-play-circle text-red-600 mr-3"></i>VIDEO HIGHLIGHTS
            </h2>
            <a href="#" class="text-red-600 hover:text-red-800 font-medium">
                All Videos <i class="fas fa-arrow-right ml-1"></i>
            </a>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @for($i = 1; $i <= 4; $i++)
            <div class="bg-white rounded-lg shadow overflow-hidden hover:shadow-xl transition">
                <div class="relative">
                    <img src="https://cdn.pixabay.com/photo/2016/11/29/03/28/audience-1866738_1280.jpg" 
                         alt="Highlight" class="w-full h-48 object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent"></div>
                    <div class="absolute bottom-4 left-4">
                        <span class="bg-red-600 text-white px-3 py-1 rounded-full text-sm font-bold">
                            <i class="fas fa-play mr-1"></i>HIGHLIGHT
                        </span>
                    </div>
                    <div class="absolute top-4 right-4 bg-black/70 text-white px-2 py-1 rounded text-sm">
                        02:45
                    </div>
                </div>
                <div class="p-4">
                    <h3 class="font-bold text-gray-800 mb-2 hover:text-red-600 transition">
                        <a href="#">Top {{ $i * 5 }} Plays of the Week</a>
                    </h3>
                    <p class="text-sm text-gray-600 mb-3">Incredible moments from this week's games that you can't miss.</p>
                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <span><i class="far fa-eye mr-1"></i>{{ rand(10, 100) }}k views</span>
                        <span>{{ $i }} hour{{ $i > 1 ? 's' : '' }} ago</span>
                    </div>
                </div>
            </div>
            @endfor
        </div>
    </div>
    
    <!-- Bottom Stats -->
    <div class="bg-gradient-to-r from-gray-800 to-gray-900 rounded-xl p-8 text-white">
        <h2 class="text-2xl font-bold mb-8 text-center">SPORTS NETWORK STATS</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
            <div class="text-center">
                <div class="text-4xl font-bold mb-2">{{ \App\Models\SportsEvent::count() }}+</div>
                <div class="text-gray-300">Events Tracked</div>
            </div>
            <div class="text-center">
                <div class="text-4xl font-bold mb-2">{{ \App\Models\SportsEvent::where('status', 'live')->count() }}</div>
                <div class="text-gray-300">Live Now</div>
            </div>
            <div class="text-center">
                <div class="text-4xl font-bold mb-2">{{ \App\Models\Team::count() }}+</div>
                <div class="text-gray-300">Teams</div>
            </div>
            <div class="text-center">
                <div class="text-4xl font-bold mb-2">{{ \App\Models\League::count() }}+</div>
                <div class="text-gray-300">Leagues</div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    // Countdown timer update function
    function updateCountdowns() {
        document.querySelectorAll('.countdown').forEach(element => {
            const targetTime = new Date(element.dataset.time);
            const now = new Date();
            const diff = targetTime - now;
            
            if (diff > 0) {
                const days = Math.floor(diff / (1000 * 60 * 60 * 24));
                const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                
                if (days > 0) {
                    element.textContent = `${days}d ${hours}h`;
                } else if (hours > 0) {
                    element.textContent = `${hours}h ${minutes}m`;
                } else {
                    element.textContent = `${minutes}m`;
                }
            } else {
                element.textContent = 'LIVE';
                element.classList.add('text-red-500', 'font-bold');
                element.classList.remove('countdown');
            }
        });
    }

    // Live score simulation
    function simulateLiveScores() {
        document.querySelectorAll('.live-score').forEach(score => {
            if (Math.random() > 0.8) { // 20% chance to update
                const scores = score.textContent.split(' - ');
                if (scores.length === 2) {
                    const home = parseInt(scores[0]);
                    const away = parseInt(scores[1]);
                    
                    // Randomly increase one score
                    if (Math.random() > 0.5) {
                        scores[0] = home + 1;
                    } else {
                        scores[1] = away + 1;
                    }
                    
                    score.textContent = scores.join(' - ');
                    score.classList.add('score-animation');
                    
                    setTimeout(() => {
                        score.classList.remove('score-animation');
                    }, 500);
                }
            }
        });
    }

    // Initialize when page loads
    document.addEventListener('DOMContentLoaded', function() {
        updateCountdowns();
        
        // Update countdowns every minute
        setInterval(updateCountdowns, 60000);
        
        // If on home page and there are live events, simulate score updates
        if (document.querySelector('.live-score') && window.location.pathname === '/') {
            setInterval(simulateLiveScores, 10000); // Update every 10 seconds
        }
    });
</script>
@endsection

<style>
.highlight-card {
    background: linear-gradient(135deg, #1a202c 0%, #2d3748 100%);
}

.live-badge {
    background: linear-gradient(90deg, #dc2626 0%, #ef4444 100%);
}

.team-logo {
    border: 4px solid rgba(255, 255, 255, 0.2);
}

.score-animation {
    animation: pulse 0.5s ease-in-out;
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

.data-table th {
    padding: 12px;
    font-weight: 600;
    text-align: left;
    border-bottom: 2px solid #e5e7eb;
}

.data-table td {
    padding: 12px;
    border-bottom: 1px solid #f3f4f6;
}

.data-table tr:hover {
    background-color: #f9fafb;
}

.stat-bar {
    background: linear-gradient(90deg, #dc2626 0%, #ef4444 100%);
    height: 100%;
    border-radius: 9999px;
}

.score-card {
    border: 1px solid #e5e7eb;
    transition: all 0.3s ease;
}

.score-card:hover {
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    transform: translateY(-5px);
}

.league-logo img {
    object-fit: contain;
}
</style>
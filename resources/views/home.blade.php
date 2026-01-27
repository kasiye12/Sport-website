@extends('layouts.app')

@section('title', 'Sports Network - Live Scores, News & Highlights')
@section('breadcrumbs')
    <li class="text-gray-600">Home</li>
@endsection



@push('head')
    <!-- Laravel Echo and Pusher -->
    <script src="https://js.pusher.com/7.0/pusher.min.js"></script>
    <script src="{{ asset('js/app.js') }}" defer></script>
@endpush

@section('content')
    <!-- Real-time Connection Status -->
    <div id="connection-status" class="hidden fixed top-4 right-4 z-50 bg-green-500 text-white px-4 py-2 rounded-lg shadow-lg">
        <i class="fas fa-wifi mr-2"></i>
        <span id="connection-text">Connected to live updates</span>
    </div>

    <!-- Main Hero Section -->
    <div class="mb-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Featured Content - Show first live event or upcoming event -->
            @php
                // Get first live event
                $featuredEvent = \App\Models\SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                    ->where('status', 'live')
                    ->orderBy('event_date')
                    ->first();
                
                if (!$featuredEvent) {
                    $featuredEvent = \App\Models\SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                        ->where('status', 'scheduled')
                        ->where('event_date', '>=', now())
                        ->orderBy('event_date')
                        ->first();
                }
                
                // Parse match stats if available
                $matchStats = $featuredEvent && $featuredEvent->match_stats ? json_decode($featuredEvent->match_stats, true) : null;
            @endphp
            
            <div class="lg:col-span-2">
                <div class="highlight-card rounded-xl overflow-hidden" id="featured-event" data-event-id="{{ $featuredEvent->id ?? 0 }}">
                    <div class="p-8">
                        @if($featuredEvent)
                            <div class="flex items-center mb-4">
                                <span id="featured-status" class="live-badge px-4 py-1 rounded-full text-white font-bold text-sm">
                                    @if($featuredEvent->status === 'live')
                                    <i class="fas fa-circle animate-pulse mr-2"></i> LIVE NOW
                                    @elseif($featuredEvent->status === 'finished')
                                    <i class="fas fa-check-circle mr-2"></i> FINISHED
                                    @else
                                    <i class="far fa-clock mr-2"></i> UPCOMING
                                    @endif
                                </span>
                                <span class="ml-4 text-gray-300" id="featured-time">{{ now()->format('F j, Y • g:i A') }}</span>
                            </div>
                            
                            <h1 class="text-4xl font-bold mb-4 text-white">
                                <span id="featured-league">{{ $featuredEvent->league->name ?? 'Match' }}</span>: Live Coverage
                            </h1>
                            <p class="text-gray-300 mb-6 text-lg">
                                Follow minute-by-minute updates from this exciting match.
                            </p>
                            
                            <div class="flex items-center justify-between mb-6" id="featured-teams">
                                <div class="text-center">
                                    @if($featuredEvent->homeTeam->logo ?? false)
                                        <img src="{{ $featuredEvent->homeTeam->logo }}" 
                                             alt="{{ $featuredEvent->homeTeam->name }}" 
                                             class="team-logo w-24 h-24 mx-auto mb-3 rounded-full"
                                             id="featured-home-logo">
                                    @else
                                        <div class="team-logo w-24 h-24 mx-auto mb-3 rounded-full bg-gray-700 flex items-center justify-center">
                                            <i class="fas fa-users text-gray-400 text-3xl"></i>
                                        </div>
                                    @endif
                                    <div class="text-2xl font-bold text-white" id="featured-home-name">{{ $featuredEvent->homeTeam->short_name ?? $featuredEvent->homeTeam->name }}</div>
                                    <div class="text-gray-400" id="featured-home-city">{{ $featuredEvent->homeTeam->city ?? '' }}</div>
                                </div>
                                
                                <div class="text-center mx-6">
                                    @if($featuredEvent->status === 'live' || $featuredEvent->status === 'finished')
                                        <div class="text-5xl font-bold text-white score-animation" id="featured-score">
                                            {{ $featuredEvent->home_team_score ?? 0 }} - {{ $featuredEvent->away_team_score ?? 0 }}
                                        </div>
                                        @if($featuredEvent->status === 'live')
                                            <div class="text-gray-400 mt-2" id="featured-minute">
                                                {{ $featuredEvent->match_minute ?? \Carbon\Carbon::parse($featuredEvent->event_date)->diffInMinutes(now()) }}'
                                            </div>
                                        @endif
                                    @else
                                        <div class="text-3xl font-bold text-white">VS</div>
                                        <div class="text-gray-400 mt-2" id="featured-start-time">
                                            {{ \Carbon\Carbon::parse($featuredEvent->event_date)->format('H:i') }}
                                        </div>
                                    @endif
                                    <div class="mt-4">
                                        <a href="{{ route('events.show', $featuredEvent->id) }}" 
                                           class="bg-red-600 text-white px-6 py-2 rounded-lg font-bold hover:bg-red-700 transition inline-block">
                                            <i class="fas fa-info-circle mr-2"></i>Match Details
                                        </a>
                                    </div>
                                </div>
                                
                                <div class="text-center">
                                    @if($featuredEvent->awayTeam->logo ?? false)
                                        <img src="{{ $featuredEvent->awayTeam->logo }}" 
                                             alt="{{ $featuredEvent->awayTeam->name }}" 
                                             class="team-logo w-24 h-24 mx-auto mb-3 rounded-full"
                                             id="featured-away-logo">
                                    @else
                                        <div class="team-logo w-24 h-24 mx-auto mb-3 rounded-full bg-gray-700 flex items-center justify-center">
                                            <i class="fas fa-users text-gray-400 text-3xl"></i>
                                        </div>
                                    @endif
                                    <div class="text-2xl font-bold text-white" id="featured-away-name">{{ $featuredEvent->awayTeam->short_name ?? $featuredEvent->awayTeam->name }}</div>
                                    <div class="text-gray-400" id="featured-away-city">{{ $featuredEvent->awayTeam->city ?? '' }}</div>
                                </div>
                            </div>
                            
                            <!-- Match Statistics -->
                            @if($matchStats)
                            <div class="bg-black/50 rounded-lg p-4 mb-4">
                                <h3 class="text-white font-bold mb-3">
                                    <i class="fas fa-chart-bar mr-2"></i>Match Statistics
                                </h3>
                                <div class="space-y-3">
                                    @if(isset($matchStats['possession']))
                                    <div>
                                        <div class="flex justify-between text-sm text-gray-300 mb-1">
                                            <span>Possession</span>
                                            <span>{{ $matchStats['possession']['home'] ?? 50 }}% - {{ $matchStats['possession']['away'] ?? 50 }}%</span>
                                        </div>
                                        <div class="w-full bg-gray-700 h-4 rounded-full overflow-hidden">
                                            <div class="bg-blue-500 h-full text-xs flex items-center justify-center text-white" style="width: {{ $matchStats['possession']['home'] ?? 50 }}%">
                                                {{ $matchStats['possession']['home'] ?? 50 }}%
                                            </div>
                                            <div class="bg-red-500 h-full text-xs flex items-center justify-center text-white" style="width: {{ $matchStats['possession']['away'] ?? 50 }}%">
                                                {{ $matchStats['possession']['away'] ?? 50 }}%
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                    
                                    <div class="grid grid-cols-2 gap-4">
                                        @if(isset($matchStats['shots']))
                                        <div class="text-center">
                                            <div class="text-white text-lg font-bold">{{ $matchStats['shots']['home'] ?? 0 }}</div>
                                            <div class="text-gray-300 text-xs">Shots</div>
                                            <div class="text-white text-lg font-bold">{{ $matchStats['shots']['away'] ?? 0 }}</div>
                                        </div>
                                        @endif
                                        
                                        @if(isset($matchStats['shotsOnTarget']))
                                        <div class="text-center">
                                            <div class="text-white text-lg font-bold">{{ $matchStats['shotsOnTarget']['home'] ?? 0 }}</div>
                                            <div class="text-gray-300 text-xs">On Target</div>
                                            <div class="text-white text-lg font-bold">{{ $matchStats['shotsOnTarget']['away'] ?? 0 }}</div>
                                        </div>
                                        @endif
                                        
                                        @if(isset($matchStats['fouls']))
                                        <div class="text-center">
                                            <div class="text-white text-lg font-bold">{{ $matchStats['fouls']['home'] ?? 0 }}</div>
                                            <div class="text-gray-300 text-xs">Fouls</div>
                                            <div class="text-white text-lg font-bold">{{ $matchStats['fouls']['away'] ?? 0 }}</div>
                                        </div>
                                        @endif
                                        
                                        @if(isset($matchStats['corners']))
                                        <div class="text-center">
                                            <div class="text-white text-lg font-bold">{{ $matchStats['corners']['home'] ?? 0 }}</div>
                                            <div class="text-gray-300 text-xs">Corners</div>
                                            <div class="text-white text-lg font-bold">{{ $matchStats['corners']['away'] ?? 0 }}</div>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @endif
                            
                            <div class="bg-black/50 rounded-lg p-4">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="text-gray-400 text-sm">MATCH INFO</div>
                                        <div class="text-white" id="featured-info">
                                            {{ $featuredEvent->venue ?? 'Venue not specified' }} • 
                                            {{ \Carbon\Carbon::parse($featuredEvent->event_date)->format('M j, Y • H:i') }}
                                        </div>
                                    </div>
                                    <a href="{{ route('events.show', $featuredEvent->id) }}" class="text-red-400 hover:text-red-300 font-medium">
                                        Full Details <i class="fas fa-arrow-right ml-1"></i>
                                    </a>
                                </div>
                            </div>
                        @else
                        
                            <!-- No events found -->
                            <div class="text-center py-8">
                                <i class="fas fa-calendar-alt text-gray-400 text-6xl mb-4"></i>
                                <h2 class="text-2xl font-bold text-white mb-2">No Events Scheduled</h2>
                                <p class="text-gray-300 mb-6">Check back later for upcoming matches.</p>
                                <a href="{{ route('events.index') }}" class="bg-red-600 text-white px-6 py-3 rounded-lg font-bold hover:bg-red-700 transition inline-block">
                                    <i class="fas fa-search mr-2"></i>Browse All Events
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            
            <!-- Live Scores Sidebar - REAL-TIME -->
            <div class="space-y-4">
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <div class="bg-gray-800 text-white px-4 py-3 flex justify-between items-center">
                        <h2 class="font-bold text-lg">
                            <i class="fas fa-broadcast-tower mr-2 text-red-400"></i>LIVE SCORES
                        </h2>
                        <button id="refresh-live-scores" class="text-sm bg-gray-700 hover:bg-gray-600 px-3 py-1 rounded transition">
                            <i class="fas fa-sync-alt mr-1"></i> Refresh
                        </button>
                    </div>
                    
                    <div class="divide-y divide-gray-200" id="live-scores-container">
                        @php
                            // Get live events
                            $liveEvents = \App\Models\SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                                ->whereIn('status', ['live', 'finished', 'scheduled'])
                                ->where('event_date', '>=', now()->subHours(6))
                                ->orderByRaw("CASE 
                                    WHEN status = 'live' THEN 1
                                    WHEN status = 'scheduled' THEN 2
                                    WHEN status = 'finished' THEN 3
                                    ELSE 4 END")
                                ->orderBy('event_date')
                                ->take(8)
                                ->get();
                        @endphp
                        
                        @if(count($liveEvents) > 0)
                            @foreach($liveEvents as $event)
                            <div class="p-4 hover:bg-gray-50 transition" 
                                 data-match-id="{{ $event->id }}"
                                 data-status="{{ $event->status }}">
                                <div class="flex justify-between items-center mb-2">
                                    <span class="text-xs font-medium text-gray-500">{{ $event->league->name ?? 'Unknown League' }}</span>
                                    @if($event->status === 'live')
                                    <span class="text-xs bg-red-100 text-red-800 px-2 py-1 rounded-full">
                                        <i class="fas fa-circle animate-pulse mr-1"></i>LIVE
                                        @if($event->match_minute)
                                            <span class="ml-1">{{ $event->match_minute }}'</span>
                                        @endif
                                    </span>
                                    @elseif($event->status === 'finished')
                                    <span class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded-full">
                                        FT
                                    </span>
                                    @else
                                    <span class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded-full">
                                        {{ \Carbon\Carbon::parse($event->event_date)->format('H:i') }}
                                    </span>
                                    @endif
                                </div>
                                
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="font-bold">{{ $event->homeTeam->short_name ?? $event->homeTeam->name }}</div>
                                        <div class="text-xs text-gray-600">{{ $event->homeTeam->name ?? 'Unknown Team' }}</div>
                                    </div>
                                    <div class="text-center mx-2">
                                        <div class="text-xl font-bold live-score" 
                                             data-home-score="{{ $event->home_team_score ?? 0 }}"
                                             data-away-score="{{ $event->away_team_score ?? 0 }}">
                                            {{ $event->home_team_score ?? '0' }} - {{ $event->away_team_score ?? '0' }}
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            @if($event->status === 'live' && $event->match_minute)
                                                {{ $event->match_minute }}'
                                            @elseif($event->status === 'finished')
                                                FT
                                            @else
                                                {{ \Carbon\Carbon::parse($event->event_date)->format('H:i') }}
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex-1 text-right">
                                        <div class="font-bold">{{ $event->awayTeam->short_name ?? $event->awayTeam->name }}</div>
                                        <div class="text-xs text-gray-600">{{ $event->awayTeam->name ?? 'Unknown Team' }}</div>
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
                        <a href="{{ route('events.live') }}" class="text-blue-600 hover:text-blue-800 font-medium">
                            View Live Scores <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
                
                <!-- Quick Links -->
                <div class="bg-white rounded-lg shadow p-4">
                    <h3 class="font-bold text-gray-800 mb-3">QUICK LINKS</h3>
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('events.today') }}" 
                           class="bg-gray-100 hover:bg-red-50 p-3 rounded-lg text-center transition">
                            <i class="fas fa-calendar-day text-red-600 mb-2"></i>
                            <div class="font-medium">Today's Games</div>
                        </a>
                        <a href="{{ route('leagues.index') }}" 
                           class="bg-gray-100 hover:bg-blue-50 p-3 rounded-lg text-center transition">
                            <i class="fas fa-trophy text-blue-600 mb-2"></i>
                            <div class="font-medium">Leagues</div>
                        </a>
                        <a href="{{ route('players.top-scorers') }}" 
                           class="bg-gray-100 hover:bg-green-50 p-3 rounded-lg text-center transition">
                            <i class="fas fa-futbol text-green-600 mb-2"></i>
                            <div class="font-medium">Top Scorers</div>
                        </a>
                        <a href="{{ route('teams.index') }}" 
                           class="bg-gray-100 hover:bg-purple-50 p-3 rounded-lg text-center transition">
                            <i class="fas fa-users text-purple-600 mb-2"></i>
                            <div class="font-medium">Teams</div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Latest News Section -->
    <div class="mb-12">
    <div class="container mx-auto px-4">
        <div class="flex justify-between items-center mb-8">
            <h2 class="text-3xl font-bold text-gray-900">Latest News</h2>
            <a href="{{ route('news.index') }}" class="text-blue-600 hover:text-blue-800 font-semibold">
                View all news →
            </a>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            @php
                $latestNews = \App\Models\News::published()
                    ->with('categories')
                    ->recent()
                    ->limit(3)
                    ->get();
            @endphp
            
            @foreach($latestNews as $article)
            <article class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow duration-300">
                @if($article->thumbnail && is_string($article->thumbnail))
                <a href="{{ route('news.show', $article->slug) }}">
                    <img src="{{ asset('storage/' . $article->thumbnail) }}" alt="{{ $article->title }}" class="w-full h-48 object-cover">
                </a>
                @endif
                <div class="p-6">
                    <div class="flex items-center space-x-2 mb-3">
                        @if($article->categories && $article->categories->isNotEmpty())
                            @foreach($article->categories->take(1) as $category)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium" style="background-color: {{ $category->color }}20; color: {{ $category->color }};">
                                {{ $category->name }}
                            </span>
                            @endforeach
                        @endif
                    </div>
                    
                    <h3 class="text-xl font-bold text-gray-900 mb-3">
                        <a href="{{ route('news.show', $article->slug) }}" class="hover:text-blue-600 transition-colors duration-150">
                            {{ $article->title }}
                        </a>
                    </h3>
                    
                    <p class="text-gray-600 mb-4">{{ Str::limit($article->excerpt, 100) }}</p>
                    
                    <div class="flex items-center justify-between text-sm text-gray-500">
                        <span>{{ $article->getPublishedDateRelative() }}</span>
                        <span>{{ $article->getReadingTime() }} min read</span>
                    </div>
                </div>
            </article>
            @endforeach
        </div>
    </div>
    </div>
    <!-- Continue with the rest of your original home.blade.php -->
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
                $popularLeagues = \App\Models\League::where('is_active', true)
                    ->orderByRaw("CASE WHEN sport_type = 'soccer' THEN 1 ELSE 2 END")
                    ->orderBy('name')
                    ->take(6)
                    ->get();
            @endphp
            
            @if(count($popularLeagues) > 0)
                @foreach($popularLeagues as $league)
                <a href="{{ route('leagues.show', $league->id) }}" 
                   class="bg-white rounded-lg shadow p-4 text-center hover:shadow-lg transition transform hover:-translate-y-1">
                    <div class="league-logo mb-3">
                        @if($league->logo)
                            <img src="{{ $league->logo }}" alt="{{ $league->name }}" class="w-16 h-16 mx-auto rounded-full object-contain">
                        @else
                            <div class="w-16 h-16 mx-auto rounded-full bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center">
                                @php
                                    $icon = match($league->sport_type) {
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
                    <div class="font-bold text-gray-800">{{ $league->name }}</div>
                    <div class="text-xs text-gray-500 mt-1">{{ $league->country }}</div>
                </a>
                @endforeach
            @else
                <div class="col-span-6 text-center py-8">
                    <i class="fas fa-trophy text-gray-300 text-4xl mb-3"></i>
                    <div class="text-gray-500">No leagues found. Run sync to load leagues.</div>
                </div>
            @endif
        </div>
    </div>
    
    <!-- Upcoming Events Section - Auto Refresh -->
    <div class="mb-8">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold text-gray-800">UPCOMING EVENTS</h2>
            <div class="flex space-x-2">
                <button id="refresh-upcoming" class="text-sm bg-gray-200 hover:bg-gray-300 px-3 py-1 rounded transition">
                    <i class="fas fa-sync-alt mr-1"></i> Refresh
                </button>
                <a href="{{ route('events.upcoming') }}" class="text-red-600 hover:text-red-800 font-medium">
                    View Schedule <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="upcoming-events-container">
            @php
                $upcomingEvents = \App\Models\SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                    ->where('status', 'scheduled')
                    ->where('event_date', '>=', now())
                    ->orderBy('event_date')
                    ->take(3)
                    ->get();
            @endphp
            
            @if(count($upcomingEvents) > 0)
                @foreach($upcomingEvents as $event)
                <div class="score-card bg-white rounded-xl overflow-hidden" data-event-id="{{ $event->id }}">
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
                <div class="col-span-3 bg-white rounded-xl p-8 text-center">
                    <i class="fas fa-calendar text-gray-300 text-4xl mb-3"></i>
                    <h3 class="text-xl font-bold text-gray-700 mb-2">No Upcoming Events</h3>
                    <p class="text-gray-500 mb-4">Check back later for scheduled matches.</p>
                    <a href="{{ route('events.calendar') }}" class="text-red-600 hover:text-red-800 font-medium">
                        View Calendar <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            @endif
        </div>
    </div>
    
    <!-- Stats & Leaderboards -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
        <!-- Top Teams -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-green-800 text-white px-4 py-3">
                <h3 class="font-bold">
                    <i class="fas fa-crown mr-2"></i>TOP TEAMS
                </h3>
            </div>
            <div class="p-4" id="top-teams-container">
                <!-- Content will be updated via AJAX -->
                @php
                    $footballTeams = \App\Models\Team::with('league')
                        ->whereHas('league', function($query) {
                            $query->where('sport_type', 'soccer');
                        })
                        ->take(8)
                        ->get();
                    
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
                    
                    $topTeams = $topTeams->sortByDesc('total_wins')->take(5);
                @endphp
                
                @if($topTeams->count() > 0)
                    <div class="space-y-3">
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
                                <span class="ml-2 text-xs text-gray-500">{{ $team->league->name ?? '' }}</span>
                            </div>
                            <div class="font-bold text-green-600">{{ $team->total_wins ?? 0 }}W</div>
                        </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-4 text-gray-500">
                        <i class="fas fa-users text-gray-300 text-3xl mb-2"></i>
                        <div>No team data available</div>
                        <div class="text-sm">Run sync to load team data</div>
                    </div>
                @endif
            </div>
        </div>
        
        <!-- Recent News -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-gradient-to-r from-blue-600 to-blue-700 text-white px-6 py-4">
                <h2 class="text-xl font-bold">
                    <i class="fas fa-newspaper mr-3"></i>LATEST NEWS
                </h2>
            </div>
            
            <div class="p-6" id="news-container">
                @php
                    $newsData = [];
                    if (class_exists('App\Services\Api\FootballDataService')) {
                        try {
                            $footballService = app('App\Services\Api\FootballDataService');
                            $newsData = $footballService->getLatestNews(3);
                        } catch (Exception $e) {
                            $newsData = [];
                        }
                    }
                @endphp
                
                @if(count($newsData) > 0)
                    <div class="space-y-4">
                        @foreach($newsData as $news)
                        <div class="flex items-start pb-4 border-b border-gray-100 last:border-0 last:pb-0">
                            <div class="flex-shrink-0 w-20 h-20 bg-gray-200 rounded-lg overflow-hidden mr-4">
                                <img src="{{ $news['image'] ?? 'https://images.unsplash.com/photo-1575361204480-aadea25e6e68?w=800' }}" 
                                     alt="News" class="w-full h-full object-cover">
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-800 mb-1 hover:text-red-600 transition">
                                    <a href="#">{{ $news['title'] ?? 'News Title' }}</a>
                                </h3>
                                <p class="text-sm text-gray-600 mb-2">{{ $news['excerpt'] ?? 'News excerpt...' }}</p>
                                <div class="flex items-center text-xs text-gray-500">
                                    <span><i class="far fa-clock mr-1"></i>{{ $news['published_at'] ?? 'Recent' }}</span>
                                    <span class="mx-2">•</span>
                                    <span>{{ $news['source'] ?? 'Sports Network' }}</span>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                @else
                    <div class="space-y-4">
                        @for($i = 1; $i <= 3; $i++)
                        <div class="flex items-start pb-4 border-b border-gray-100 last:border-0 last:pb-0">
                            <div class="flex-shrink-0 w-20 h-20 bg-gray-200 rounded-lg overflow-hidden mr-4">
                                <div class="w-full h-full bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center">
                                    <i class="fas fa-newspaper text-gray-400 text-2xl"></i>
                                </div>
                            </div>
                            <div>
                                <h3 class="font-bold text-gray-800 mb-1">Latest Sports Updates</h3>
                                <p class="text-sm text-gray-600 mb-2">Stay tuned for the latest news from the world of sports.</p>
                                <div class="flex items-center text-xs text-gray-500">
                                    <span><i class="far fa-clock mr-1"></i>Recently</span>
                                    <span class="mx-2">•</span>
                                    <span>Sports Network</span>
                                </div>
                            </div>
                        </div>
                        @endfor
                    </div>
                @endif
                
                <div class="mt-6 text-center">
                    <a href="{{ route('football.index') }}" class="inline-block bg-gray-100 hover:bg-gray-200 text-gray-800 px-6 py-2 rounded-lg font-medium transition">
                        <i class="fas fa-football-ball mr-2"></i>Football Home
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Finished Matches -->
    <div class="mb-8">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold text-gray-800">
                <i class="fas fa-history text-red-600 mr-3"></i>RECENT RESULTS
            </h2>
            <a href="{{ route('events.finished') }}" class="text-red-600 hover:text-red-800 font-medium">
                All Results <i class="fas fa-arrow-right ml-1"></i>
            </a>
        </div>
        
        @php
            $recentResults = \App\Models\SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->where('status', 'finished')
                ->orderBy('event_date', 'desc')
                ->take(4)
                ->get();
        @endphp
        
        @if(count($recentResults) > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4" id="recent-results-container">
                @foreach($recentResults as $result)
                <div class="bg-white rounded-lg shadow overflow-hidden" data-result-id="{{ $result->id }}">
                    <div class="bg-gray-800 text-white px-4 py-2">
                        <div class="flex justify-between items-center">
                            <span class="text-sm font-medium">{{ $result->league->name ?? 'League' }}</span>
                            <span class="text-xs bg-green-600 px-2 py-1 rounded">FT</span>
                        </div>
                    </div>
                    <div class="p-4">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex-1 text-right pr-2">
                                <div class="font-bold text-sm">{{ $result->homeTeam->short_name ?? $result->homeTeam->name }}</div>
                            </div>
                            <div class="text-center">
                                <div class="text-lg font-bold">{{ $result->home_team_score ?? 0 }}</div>
                            </div>
                            <div class="text-center mx-2 text-gray-500">-</div>
                            <div class="text-center">
                                <div class="text-lg font-bold">{{ $result->away_team_score ?? 0 }}</div>
                            </div>
                            <div class="flex-1 text-left pl-2">
                                <div class="font-bold text-sm">{{ $result->awayTeam->short_name ?? $result->awayTeam->name }}</div>
                            </div>
                        </div>
                        <div class="text-center text-xs text-gray-500">
                            {{ \Carbon\Carbon::parse($result->event_date)->format('M j, H:i') }}
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        @else
            <div class="bg-white rounded-lg shadow p-8 text-center">
                <i class="fas fa-clipboard-list text-gray-300 text-4xl mb-3"></i>
                <h3 class="text-xl font-bold text-gray-700 mb-2">No Recent Results</h3>
                <p class="text-gray-500">Check back later for match results.</p>
            </div>
        @endif
    </div>
    
    <!-- Bottom Stats - Auto Update -->
    <div class="bg-gradient-to-r from-gray-800 to-gray-900 rounded-xl p-8 text-white">
        <h2 class="text-2xl font-bold mb-8 text-center">SPORTS NETWORK STATS</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6" id="stats-container">
            <div class="text-center">
                <div class="text-4xl font-bold mb-2" id="events-count">{{ \App\Models\SportsEvent::count() }}</div>
                <div class="text-gray-300">Events Tracked</div>
            </div>
            <div class="text-center">
                <div class="text-4xl font-bold mb-2" id="live-count">{{ \App\Models\SportsEvent::where('status', 'live')->count() }}</div>
                <div class="text-gray-300">Live Now</div>
            </div>
            <div class="text-center">
                <div class="text-4xl font-bold mb-2" id="teams-count">{{ \App\Models\Team::count() }}</div>
                <div class="text-gray-300">Teams</div>
            </div>
            <div class="text-center">
                <div class="text-4xl font-bold mb-2" id="leagues-count">{{ \App\Models\League::count() }}</div>
                <div class="text-gray-300">Leagues</div>
            </div>
        </div>
        @if(\App\Models\SportsEvent::count() === 0)
        <div class="mt-6 text-center">
            <p class="text-gray-300 mb-3">No data yet. Run sync to load sports data.</p>
            <button onclick="refreshAllData()" class="inline-block bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg font-medium transition">
                <i class="fas fa-sync-alt mr-2"></i>Check for Updates
            </button>
        </div>
        @endif
    </div>
@endsection

@section('scripts')
<script>
    // Real-time update functions
    function showConnectionStatus(message, type = 'success') {
        const statusEl = document.getElementById('connection-status');
        const textEl = document.getElementById('connection-text');
        
        statusEl.classList.remove('hidden', 'bg-red-500', 'bg-green-500', 'bg-yellow-500');
        statusEl.classList.add('block');
        
        if (type === 'error') {
            statusEl.classList.add('bg-red-500');
        } else if (type === 'warning') {
            statusEl.classList.add('bg-yellow-500');
        } else {
            statusEl.classList.add('bg-green-500');
        }
        
        textEl.textContent = message;
        
        setTimeout(() => {
            statusEl.classList.add('hidden');
            statusEl.classList.remove('block');
        }, 3000);
    }

    // Update live scores via WebSocket/SSE
    function initializeRealtimeUpdates() {
        // Try Pusher/WebSocket first
        if (typeof Echo !== 'undefined') {
            Echo.channel('sports')
                .listen('MatchUpdated', (e) => {
                    updateMatchData(e.match);
                    showConnectionStatus('Live score updated!', 'success');
                })
                .listen('NewMatchStarted', (e) => {
                    showConnectionStatus('New match started!', 'success');
                    refreshLiveScores();
                });
        } else {
            // Fallback to AJAX polling
            console.log('Using AJAX polling for real-time updates');
            setInterval(refreshLiveScores, 15000); // Every 15 seconds
            setInterval(refreshStats, 30000); // Every 30 seconds
        }
    }

    // Update match data on the page
    function updateMatchData(match) {
        // Update featured event if it matches
        const featuredEventId = document.getElementById('featured-event')?.dataset?.eventId;
        if (featuredEventId && featuredEventId == match.id) {
            updateFeaturedMatch(match);
        }
        
        // Update live scores list
        updateLiveScoreItem(match);
        
        // Update recent results if finished
        if (match.status === 'finished') {
            updateRecentResults(match);
        }
    }

    function updateFeaturedMatch(match) {
        if (!match) return;
        
        // Update status badge
        const statusEl = document.getElementById('featured-status');
        if (statusEl) {
            if (match.status === 'live') {
                statusEl.innerHTML = '<i class="fas fa-circle animate-pulse mr-2"></i> LIVE NOW';
                statusEl.className = 'live-badge px-4 py-1 rounded-full text-white font-bold text-sm';
            } else if (match.status === 'finished') {
                statusEl.innerHTML = '<i class="fas fa-check-circle mr-2"></i> FINISHED';
                statusEl.className = 'px-4 py-1 rounded-full text-white font-bold text-sm bg-green-600';
            } else {
                statusEl.innerHTML = '<i class="far fa-clock mr-2"></i> UPCOMING';
                statusEl.className = 'px-4 py-1 rounded-full text-white font-bold text-sm bg-blue-600';
            }
        }
        
        // Update score
        const scoreEl = document.getElementById('featured-score');
        if (scoreEl && match.home_score !== undefined && match.away_score !== undefined) {
            scoreEl.textContent = `${match.home_score} - ${match.away_score}`;
            scoreEl.classList.add('score-animation');
            setTimeout(() => scoreEl.classList.remove('score-animation'), 500);
        }
        
        // Update minute if live
        const minuteEl = document.getElementById('featured-minute');
        if (minuteEl && match.minute) {
            minuteEl.textContent = `${match.minute}'`;
        }
    }

    function updateLiveScoreItem(match) {
        const matchElement = document.querySelector(`[data-match-id="${match.id}"]`);
        if (!matchElement) return;
        
        // Update status badge
        const statusBadge = matchElement.querySelector('.text-xs');
        if (statusBadge) {
            if (match.status === 'live') {
                let liveText = '<i class="fas fa-circle animate-pulse mr-1"></i>LIVE';
                if (match.minute) {
                    liveText += ` <span class="ml-1">${match.minute}'</span>`;
                }
                statusBadge.innerHTML = liveText;
                statusBadge.className = 'text-xs bg-red-100 text-red-800 px-2 py-1 rounded-full';
            } else if (match.status === 'finished') {
                statusBadge.innerHTML = 'FT';
                statusBadge.className = 'text-xs bg-green-100 text-green-800 px-2 py-1 rounded-full';
            } else {
                statusBadge.innerHTML = new Date(match.event_date).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
                statusBadge.className = 'text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded-full';
            }
        }
        
        // Update score
        const scoreElement = matchElement.querySelector('.live-score');
        if (scoreElement && match.home_score !== undefined && match.away_score !== undefined) {
            scoreElement.textContent = `${match.home_score} - ${match.away_score}`;
            scoreElement.classList.add('score-animation');
            setTimeout(() => scoreElement.classList.remove('score-animation'), 500);
        }
        
        // Update time
        const timeElement = matchElement.querySelector('.text-xs.text-gray-500');
        if (timeElement) {
            if (match.status === 'live' && match.minute) {
                timeElement.textContent = `${match.minute}'`;
            } else if (match.status === 'finished') {
                timeElement.textContent = 'FT';
            } else if (match.event_date) {
                const date = new Date(match.event_date);
                timeElement.textContent = date.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
            }
        }
    }

    // AJAX refresh functions
    function refreshLiveScores() {
        fetch('/api/live-scores')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.html) {
                    document.getElementById('live-scores-container').innerHTML = data.html;
                    showConnectionStatus('Live scores refreshed', 'success');
                }
            })
            .catch(error => {
                console.error('Error refreshing live scores:', error);
            });
    }

    function refreshUpcomingEvents() {
        fetch('/api/upcoming-events')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.html) {
                    document.getElementById('upcoming-events-container').innerHTML = data.html;
                    updateCountdowns();
                    showConnectionStatus('Upcoming events refreshed', 'success');
                }
            })
            .catch(error => {
                console.error('Error refreshing upcoming events:', error);
            });
    }

    function refreshStats() {
        fetch('/api/stats')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('events-count').textContent = data.events_count || 0;
                    document.getElementById('live-count').textContent = data.live_count || 0;
                    document.getElementById('teams-count').textContent = data.teams_count || 0;
                    document.getElementById('leagues-count').textContent = data.leagues_count || 0;
                }
            })
            .catch(error => {
                console.error('Error refreshing stats:', error);
            });
    }

    function refreshAllData() {
        showConnectionStatus('Refreshing all data...', 'warning');
        
        // Refresh everything
        refreshLiveScores();
        refreshUpcomingEvents();
        refreshStats();
        
        // Also refresh top teams
        fetch('/api/top-teams')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.html) {
                    document.getElementById('top-teams-container').innerHTML = data.html;
                }
            });
    }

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
                
                // Trigger refresh if match starts
                setTimeout(refreshLiveScores, 2000);
            }
        });
    }

    // Initialize when page loads
    document.addEventListener('DOMContentLoaded', function() {
        updateCountdowns();
        
        // Update countdowns every minute
        setInterval(updateCountdowns, 60000);
        
        // Initialize real-time updates
        initializeRealtimeUpdates();
        
        // Setup refresh buttons
        document.getElementById('refresh-live-scores')?.addEventListener('click', refreshLiveScores);
        document.getElementById('refresh-upcoming')?.addEventListener('click', refreshUpcomingEvents);
        
        // Auto-refresh stats every 5 minutes
        setInterval(refreshStats, 300000);
        
        // Auto-refresh live scores every 2 minutes
        setInterval(refreshLiveScores, 120000);
        
        // Show connection status
        setTimeout(() => {
            showConnectionStatus('Connected to live updates', 'success');
        }, 1000);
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

/* Connection status animation */
#connection-status {
    animation: slideInRight 0.3s ease-out;
}

@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}
</style>
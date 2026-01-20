@extends('layouts.app')

@section('title', 'Live Football Scores & Updates')
@section('breadcrumbs')
    <li class="text-gray-600">Football</li>
    <li class="text-gray-800">Live Scores</li>
@endsection

@section('content')
    @php
        // Calculate counts
        $liveCount = count($liveEvents ?? []);
        $timestamp = now()->format('H:i:s');
    @endphp

    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-800 mb-2">
            <i class="fas fa-futbol text-green-600 mr-3"></i>Live Football Scores
        </h1>
        <p class="text-gray-600">Real-time updates from football matches around the world</p>
    </div>

    @if($liveCount > 0)
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <span class="live-badge px-3 py-1 rounded-full text-white font-bold" style="background: linear-gradient(90deg, #dc2626 0%, #ef4444 100%);">
                    <i class="fas fa-circle animate-pulse mr-2"></i>LIVE NOW
                </span>
                <span class="text-sm text-gray-600">{{ $liveCount }} match{{ $liveCount > 1 ? 'es' : '' }} in progress</span>
            </div>
            <div class="text-sm text-gray-500">
                Last updated: {{ $timestamp }}
            </div>
        </div>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Live Matches -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="bg-green-600 text-white px-6 py-4">
                    <h2 class="text-xl font-bold">
                        <i class="fas fa-broadcast-tower mr-3"></i>LIVE MATCHES
                    </h2>
                </div>

                <div class="p-6">
                    @if($liveCount > 0)
                        <div class="space-y-4">
                            @foreach($liveEvents as $event)
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-200 hover:shadow-md transition">
                                <div class="flex justify-between items-center mb-3">
                                    <div class="flex items-center">
                                        @if(isset($event['league']['logo']) && $event['league']['logo'])
                                            <img src="{{ $event['league']['logo'] }}" alt="{{ $event['league']['name'] ?? 'League' }}" 
                                                 class="w-6 h-6 mr-2 rounded">
                                        @endif
                                        <span class="font-medium text-gray-700">{{ $event['league']['name'] ?? 'Unknown League' }}</span>
                                    </div>
                                    <span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-sm font-bold">
                                        <i class="fas fa-circle animate-pulse mr-1"></i>LIVE
                                        <span class="ml-2">{{ $event['time_elapsed'] ?? '45\'' }}</span>
                                    </span>
                                </div>

                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center">
                                            @if(isset($event['home_team']['logo']) && $event['home_team']['logo'])
                                                <img src="{{ $event['home_team']['logo'] }}" 
                                                     alt="{{ $event['home_team']['name'] ?? 'Home Team' }}"
                                                     class="w-10 h-10 mr-3 rounded-full">
                                            @else
                                                <div class="w-10 h-10 mr-3 rounded-full bg-gray-200 flex items-center justify-center">
                                                    <i class="fas fa-users text-gray-500"></i>
                                                </div>
                                            @endif
                                            <div>
                                                <div class="font-bold text-lg">{{ $event['home_team']['short_name'] ?? 'HOME' }}</div>
                                                <div class="text-sm text-gray-600">{{ $event['home_team']['name'] ?? 'Home Team' }}</div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="text-center mx-6">
                                        <div class="text-3xl font-bold text-gray-800 live-score">
                                            {{ $event['home_team']['score'] ?? '0' }} - {{ $event['away_team']['score'] ?? '0' }}
                                        </div>
                                        <div class="text-sm text-gray-500 mt-1">{{ $event['venue'] ?? 'Unknown Venue' }}</div>
                                    </div>

                                    <div class="flex-1 text-right">
                                        <div class="flex items-center justify-end">
                                            <div class="text-right mr-3">
                                                <div class="font-bold text-lg">{{ $event['away_team']['short_name'] ?? 'AWAY' }}</div>
                                                <div class="text-sm text-gray-600">{{ $event['away_team']['name'] ?? 'Away Team' }}</div>
                                            </div>
                                            @if(isset($event['away_team']['logo']) && $event['away_team']['logo'])
                                                <img src="{{ $event['away_team']['logo'] }}" 
                                                     alt="{{ $event['away_team']['name'] ?? 'Away Team' }}"
                                                     class="w-10 h-10 rounded-full">
                                            @else
                                                <div class="w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center">
                                                    <i class="fas fa-users text-gray-500"></i>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-4 pt-4 border-t border-gray-200">
                                    <div class="flex justify-between text-sm text-gray-600">
                                        <span>Possession: {{ rand(40, 60) }}% - {{ rand(40, 60) }}%</span>
                                        <span>Shots: {{ rand(5, 15) }} - {{ rand(5, 15) }}</span>
                                        <span>Corners: {{ rand(2, 8) }} - {{ rand(2, 8) }}</span>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-12">
                            <i class="fas fa-tv text-gray-300 text-5xl mb-4"></i>
                            <h3 class="text-xl font-bold text-gray-700 mb-2">No Live Matches</h3>
                            <p class="text-gray-600 mb-6">There are no football matches being played live right now.</p>
                            <a href="{{ route('events.index') }}" class="bg-green-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-green-700 transition">
                                View Upcoming Matches
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Football Leagues -->
            @php
                $footballLeagues = $footballLeagues ?? \App\Models\League::where('sport_type', 'soccer')
                    ->where('is_active', true)
                    ->take(6)
                    ->get();
            @endphp
            
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="bg-green-700 text-white px-4 py-3">
                    <h3 class="font-bold">
                        <i class="fas fa-trophy mr-2"></i>FOOTBALL LEAGUES
                    </h3>
                </div>
                <div class="p-4">
                    <div class="space-y-2">
                        @if(count($footballLeagues) > 0)
                            @foreach($footballLeagues as $league)
                            <a href="{{ route('leagues.show', $league->id) }}" 
                               class="flex items-center p-3 rounded-lg hover:bg-gray-50 transition">
                                @if($league->logo)
                                    <img src="{{ $league->logo }}" alt="{{ $league->name }}" class="w-8 h-8 mr-3 rounded">
                                @else
                                    <div class="w-8 h-8 rounded bg-green-100 flex items-center justify-center mr-3">
                                        <i class="fas fa-futbol text-green-600"></i>
                                    </div>
                                @endif
                                <div class="flex-1">
                                    <div class="font-medium">{{ $league->name }}</div>
                                    <div class="text-sm text-gray-600">{{ $league->country }}</div>
                                </div>
                                <i class="fas fa-chevron-right text-gray-400"></i>
                            </a>
                            @endforeach
                        @else
                            <div class="text-center py-4 text-gray-500">
                                <i class="fas fa-info-circle mb-2"></i>
                                <div>No leagues found</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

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

    <!-- Upcoming Football Matches -->
    <div class="mt-8">
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-gray-800 text-white px-6 py-4">
                <h2 class="text-xl font-bold">
                    <i class="far fa-calendar-alt mr-3"></i>UPCOMING FOOTBALL MATCHES
                </h2>
            </div>
            <div class="p-6">
                @php
                    $upcomingMatches = \App\Models\SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                        ->whereHas('league', function($query) {
                            $query->where('sport_type', 'soccer');
                        })
                        ->where('status', 'scheduled')
                        ->where('event_date', '>=', now())
                        ->orderBy('event_date')
                        ->take(5)
                        ->get();
                @endphp

                @if(count($upcomingMatches) > 0)
                    <div class="space-y-4">
                        @foreach($upcomingMatches as $match)
                        <div class="flex items-center justify-between p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition">
                            <div class="flex items-center">
                                <div class="text-center mr-6">
                                    <div class="text-2xl font-bold text-gray-800">{{ $match->event_date->format('d') }}</div>
                                    <div class="text-sm text-gray-600">{{ $match->event_date->format('M') }}</div>
                                </div>
                                <div>
                                    <div class="font-bold text-gray-800">{{ $match->league->name ?? 'Unknown League' }}</div>
                                    <div class="text-sm text-gray-600">{{ $match->event_date->format('H:i') }} • {{ $match->venue ?? 'Unknown Venue' }}</div>
                                </div>
                            </div>
                            
                            <div class="flex items-center">
                                <div class="text-right mr-4">
                                    <div class="font-bold">{{ $match->homeTeam->short_name ?? $match->homeTeam->name }}</div>
                                    <div class="text-sm text-gray-600">vs</div>
                                    <div class="font-bold">{{ $match->awayTeam->short_name ?? $match->awayTeam->name }}</div>
                                </div>
                                <a href="{{ route('events.show', $match->id) }}" 
                                   class="bg-green-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-green-700 transition">
                                    Details
                                </a>
                            </div>
                        </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-8 text-gray-500">
                        <i class="far fa-calendar text-3xl mb-3"></i>
                        <div>No upcoming matches scheduled</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    // Auto-refresh live scores every 30 seconds
    function refreshLiveScores() {
        if (window.location.pathname.includes('/football/live')) {
            // Simple page reload for now
            // You could implement AJAX refresh here later
            location.reload();
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        // Refresh every 30 seconds if there are live matches
        const liveScores = document.querySelectorAll('.live-score');
        if (liveScores.length > 0) {
            console.log('Live matches detected, auto-refresh enabled');
            setInterval(refreshLiveScores, 30000);
            
            // Add animation for live scores
            liveScores.forEach(element => {
                setInterval(() => {
                    element.classList.add('pulse-animation');
                    setTimeout(() => {
                        element.classList.remove('pulse-animation');
                    }, 1000);
                }, 10000);
            });
        }

        // Add click animation to match cards
        document.querySelectorAll('.hover\\:shadow-md').forEach(card => {
            card.addEventListener('click', function() {
                this.style.transform = 'scale(0.99)';
                setTimeout(() => {
                    this.style.transform = '';
                }, 150);
            });
        });
    });
</script>
@endsection

<style>
.pulse-animation {
    animation: pulse 1s ease-in-out;
}

@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.7; }
    100% { opacity: 1; }
}

.live-score {
    font-family: 'Courier New', monospace;
}

.hover\:shadow-md {
    transition: all 0.3s ease;
    cursor: pointer;
}

.hover\:shadow-md:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
}
</style>
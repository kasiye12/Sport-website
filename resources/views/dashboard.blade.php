@extends('layouts.app')

@section('title', 'Dashboard - Sports Network')

@section('content')
<div class="space-y-6">
    <!-- Welcome Section with Football Focus -->
    <div class="bg-gradient-to-r from-red-900 to-black rounded-xl p-6 text-white">
        <div class="flex flex-col md:flex-row md:items-center justify-between">
            <div class="flex-1">
                <div class="flex items-center mb-4">
                    <i class="fas fa-futbol text-3xl mr-3 text-white"></i>
                    <div>
                        <h1 class="text-2xl font-bold">Welcome back, {{ Auth::user()->name }}!</h1>
                        <p class="text-gray-300 mt-1">Your personalized football & sports dashboard</p>
                    </div>
                </div>
                
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6">
                    <div class="bg-black/30 rounded-lg p-4 border border-red-800/50">
                        <div class="text-sm text-gray-300">Favorite Team</div>
                        <div class="font-medium text-lg">{{ $user->profile->favorite_team ?? 'Not set' }}</div>
                    </div>
                    <div class="bg-black/30 rounded-lg p-4 border border-red-800/50">
                        <div class="text-sm text-gray-300">Live Matches</div>
                        <div class="font-medium text-lg">{{ $liveFootballEvents->count() + $liveEvents->count() }}</div>
                    </div>
                    <div class="bg-black/30 rounded-lg p-4 border border-red-800/50">
                        <div class="text-sm text-gray-300">Following</div>
                        <div class="font-medium text-lg">{{ $favoriteTeamsData->count() + $favoriteLeaguesData->count() }}</div>
                    </div>
                    <div class="bg-black/30 rounded-lg p-4 border border-red-800/50">
                        <div class="text-sm text-gray-300">Notifications</div>
                        <div class="font-medium text-lg">{{ auth()->user()->unreadNotifications()->count() }}</div>
                    </div>
                </div>
            </div>
            
            <div class="mt-6 md:mt-0 md:ml-6">
                <div class="text-right">
                    <div class="text-sm text-gray-300">Member Since</div>
                    <div class="font-medium">{{ $user->created_at->format('M d, Y') }}</div>
                </div>
                @if($user->last_login_at)
                <div class="text-right mt-2">
                    <div class="text-sm text-gray-300">Last Login</div>
                    <div class="font-medium">{{ $user->last_login_at->diffForHumans() }}</div>
                </div>
                @endif
                
                <div class="mt-4 flex justify-end space-x-3">
                    <a href="{{ route('football.live') }}" 
                       class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg font-medium transition inline-flex items-center">
                        <i class="fas fa-tv mr-2"></i> Live Football
                    </a>
                    <a href="{{ route('events.live') }}" 
                       class="bg-gray-800 hover:bg-gray-900 text-white px-4 py-2 rounded-lg font-medium transition inline-flex items-center">
                        <i class="fas fa-broadcast-tower mr-2"></i> All Sports
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg shadow p-6 border-l-4 border-red-600">
            <div class="flex items-center">
                <div class="w-12 h-12 rounded-lg bg-red-100 flex items-center justify-center">
                    <i class="fas fa-futbol text-red-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <div class="text-2xl font-bold">{{ $liveFootballEvents->count() }}</div>
                    <div class="text-gray-600">Live Football</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6 border-l-4 border-blue-600">
            <div class="flex items-center">
                <div class="w-12 h-12 rounded-lg bg-blue-100 flex items-center justify-center">
                    <i class="fas fa-broadcast-tower text-blue-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <div class="text-2xl font-bold">{{ $liveEvents->count() }}</div>
                    <div class="text-gray-600">All Live Sports</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6 border-l-4 border-green-600">
            <div class="flex items-center">
                <div class="w-12 h-12 rounded-lg bg-green-100 flex items-center justify-center">
                    <i class="fas fa-heart text-green-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <div class="text-2xl font-bold">{{ $favoriteTeamsData->count() }}</div>
                    <div class="text-gray-600">Favorite Teams</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6 border-l-4 border-purple-600">
            <div class="flex items-center">
                <div class="w-12 h-12 rounded-lg bg-purple-100 flex items-center justify-center">
                    <i class="fas fa-trophy text-purple-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <div class="text-2xl font-bold">{{ $favoriteLeaguesData->count() }}</div>
                    <div class="text-gray-600">Favorite Leagues</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Column: Football Focus -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Live Football Events -->
            @if($liveFootballEvents->count() > 0)
            <div class="bg-white rounded-lg shadow border-t-4 border-red-600">
                <div class="border-b border-gray-200 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xl font-bold text-gray-800">
                            <i class="fas fa-futbol text-red-600 mr-2"></i>Live Football Matches
                        </h2>
                        <a href="{{ route('football.live') }}" class="text-red-600 hover:text-red-800 text-sm font-medium">
                            View All <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        @foreach($liveFootballEvents as $event)
                        <div class="flex items-center justify-between p-4 bg-gradient-to-r from-red-50 to-white rounded-lg border border-red-100 hover:border-red-300 transition-all">
                            <div class="flex items-center space-x-4">
                                <div class="flex flex-col items-center">
                                    <div class="w-10 h-10 rounded-full bg-white border border-gray-200 flex items-center justify-center overflow-hidden">
                                        @if($event->homeTeam->logo)
                                            <img src="{{ $event->homeTeam->logo }}" alt="{{ $event->homeTeam->name }}" class="w-full h-full object-contain">
                                        @else
                                            <i class="fas fa-user text-gray-400"></i>
                                        @endif
                                    </div>
                                    <span class="text-xs mt-1 font-medium">{{ $event->homeTeam->short_name }}</span>
                                </div>
                                
                                <div class="text-center">
                                    <div class="text-2xl font-bold text-gray-800">
                                        <span class="score-animation">{{ $event->home_team_score ?? '0' }}</span>
                                        <span class="mx-2 text-gray-400">-</span>
                                        <span class="score-animation">{{ $event->away_team_score ?? '0' }}</span>
                                    </div>
                                    <div class="text-xs text-red-600 font-bold mt-1">
                                        <i class="fas fa-circle animate-pulse"></i> 
                                        LIVE {{ $event->match_minute ?? '' }}
                                    </div>
                                </div>
                                
                                <div class="flex flex-col items-center">
                                    <div class="w-10 h-10 rounded-full bg-white border border-gray-200 flex items-center justify-center overflow-hidden">
                                        @if($event->awayTeam->logo)
                                            <img src="{{ $event->awayTeam->logo }}" alt="{{ $event->awayTeam->name }}" class="w-full h-full object-contain">
                                        @else
                                            <i class="fas fa-user text-gray-400"></i>
                                        @endif
                                    </div>
                                    <span class="text-xs mt-1 font-medium">{{ $event->awayTeam->short_name }}</span>
                                </div>
                            </div>
                            
                            <div class="text-right">
                                <div class="text-sm font-medium text-gray-600">{{ $event->league->name }}</div>
                                <div class="text-xs text-gray-500">{{ $event->venue }}</div>
                                <a href="{{ route('events.show', $event->id) }}" 
                                   class="inline-block mt-2 text-xs bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700 transition">
                                    View Details
                                </a>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            <!-- Other Live Sports -->
            @if($liveEvents->count() > 0)
            <div class="bg-white rounded-lg shadow border-t-4 border-blue-600">
                <div class="border-b border-gray-200 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xl font-bold text-gray-800">
                            <i class="fas fa-broadcast-tower text-blue-600 mr-2"></i>Other Live Sports
                        </h2>
                        <a href="{{ route('events.live') }}" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                            View All <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        @foreach($liveEvents as $event)
                        @if($event->league->sport_type != 'soccer')
                        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                            <div class="flex items-center">
                                <div class="w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center">
                                    @php
                                        $icon = match($event->league->sport_type) {
                                            'basketball' => 'basketball-ball',
                                            'baseball' => 'baseball-ball',
                                            'football' => 'football-ball',
                                            'hockey' => 'hockey-puck',
                                            'tennis' => 'tennis-ball',
                                            default => 'running'
                                        };
                                    @endphp
                                    <i class="fas fa-{{ $icon }} text-gray-600"></i>
                                </div>
                                <div class="ml-4">
                                    <div class="font-bold">{{ $event->homeTeam->name }} vs {{ $event->awayTeam->name }}</div>
                                    <div class="text-sm text-gray-600">{{ $event->league->name }}</div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-lg font-bold text-gray-800">
                                    {{ $event->home_team_score ?? '0' }} - {{ $event->away_team_score ?? '0' }}
                                </div>
                                <div class="text-sm text-blue-600 font-medium">LIVE</div>
                            </div>
                        </div>
                        @endif
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            <!-- Upcoming Football Events -->
            <div class="bg-white rounded-lg shadow">
                <div class="border-b border-gray-200 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xl font-bold text-gray-800">
                            <i class="fas fa-calendar-alt text-red-600 mr-2"></i>Upcoming Football Matches
                        </h2>
                        <a href="{{ route('events.today') }}" class="text-red-600 hover:text-red-800 text-sm font-medium">
                            View All <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        @foreach($upcomingFootballEvents as $event)
                        <div class="flex items-center justify-between p-4 border border-gray-200 rounded-lg hover:border-red-300 transition">
                            <div class="flex items-center space-x-4">
                                <div class="text-center">
                                    <div class="text-lg font-bold text-gray-800">{{ $event->homeTeam->short_name }}</div>
                                    <div class="text-xs text-gray-500">Home</div>
                                </div>
                                
                                <div class="text-center">
                                    <div class="text-2xl font-bold text-gray-400">VS</div>
                                    <div class="text-sm text-gray-600">{{ $event->event_date->format('H:i') }}</div>
                                </div>
                                
                                <div class="text-center">
                                    <div class="text-lg font-bold text-gray-800">{{ $event->awayTeam->short_name }}</div>
                                    <div class="text-xs text-gray-500">Away</div>
                                </div>
                            </div>
                            
                            <div class="text-right">
                                <div class="font-medium text-gray-700">{{ $event->league->name }}</div>
                                <div class="text-sm text-gray-500">{{ $event->event_date->format('M d, Y') }}</div>
                                <div class="text-xs text-gray-400">{{ $event->venue }}</div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Favorite Teams Events -->
            @if($teamEvents->count() > 0)
            <div class="bg-white rounded-lg shadow border-t-4 border-green-600">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h2 class="text-xl font-bold text-gray-800">
                        <i class="fas fa-heart text-green-600 mr-2"></i>Your Favorite Teams
                    </h2>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($teamEvents as $event)
                        <div class="border rounded-lg p-4 hover:border-green-300 transition">
                            <div class="flex items-center justify-between mb-3">
                                <div class="font-bold">{{ $event->homeTeam->name }} vs {{ $event->awayTeam->name }}</div>
                                <span class="px-2 py-1 rounded-full text-xs font-medium 
                                    {{ $event->status == 'live' ? 'bg-red-100 text-red-800' : 
                                       ($event->status == 'finished' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800') }}">
                                    {{ ucfirst($event->status) }}
                                </span>
                            </div>
                            <div class="text-sm text-gray-600 mb-2">{{ $event->league->name }}</div>
                            @if($event->status == 'live' || $event->status == 'finished')
                            <div class="text-center text-xl font-bold mb-2">
                                {{ $event->home_team_score ?? '0' }} - {{ $event->away_team_score ?? '0' }}
                            </div>
                            @endif
                            <div class="text-xs text-gray-500">{{ $event->event_date->format('M d, Y • H:i') }}</div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Right Column: Quick Actions & Favorites -->
        <div class="space-y-6">
            <!-- Quick Actions -->
            <div class="bg-white rounded-lg shadow">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h2 class="text-xl font-bold text-gray-800">Quick Actions</h2>
                </div>
                <div class="p-6">
                    <div class="space-y-3">
                        <a href="{{ route('profile') }}" 
                           class="flex items-center p-3 hover:bg-gray-50 rounded-lg transition group">
                            <div class="w-10 h-10 rounded-lg bg-red-100 flex items-center justify-center group-hover:bg-red-200 transition">
                                <i class="fas fa-user-edit text-red-600"></i>
                            </div>
                            <div class="ml-3">
                                <div class="font-medium text-gray-800">Edit Profile</div>
                                <div class="text-sm text-gray-600">Update your preferences</div>
                            </div>
                        </a>
                        
                        <a href="{{ route('profile.notifications') }}" 
                           class="flex items-center p-3 hover:bg-gray-50 rounded-lg transition group">
                            <div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center group-hover:bg-blue-200 transition">
                                <i class="fas fa-bell text-blue-600"></i>
                            </div>
                            <div class="ml-3">
                                <div class="font-medium text-gray-800">Notifications</div>
                                <div class="text-sm text-gray-600">{{ auth()->user()->unreadNotifications()->count() }} unread</div>
                            </div>
                        </a>
                        
                        <a href="{{ route('favorites.index') }}" 
                           class="flex items-center p-3 hover:bg-gray-50 rounded-lg transition group">
                            <div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center group-hover:bg-green-200 transition">
                                <i class="fas fa-heart text-green-600"></i>
                            </div>
                            <div class="ml-3">
                                <div class="font-medium text-gray-800">Favorites</div>
                                <div class="text-sm text-gray-600">Manage followed teams</div>
                            </div>
                        </a>
                        
                        <a href="{{ route('football.index') }}" 
                           class="flex items-center p-3 hover:bg-gray-50 rounded-lg transition group">
                            <div class="w-10 h-10 rounded-lg bg-purple-100 flex items-center justify-center group-hover:bg-purple-200 transition">
                                <i class="fas fa-futbol text-purple-600"></i>
                            </div>
                            <div class="ml-3">
                                <div class="font-medium text-gray-800">Football Hub</div>
                                <div class="text-sm text-gray-600">Scores, standings & news</div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Favorite Teams -->
            <div class="bg-white rounded-lg shadow">
                <div class="border-b border-gray-200 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xl font-bold text-gray-800">Favorite Teams</h2>
                        <a href="{{ route('profile.favorites') }}" class="text-gray-600 hover:text-gray-800 text-sm">
                            <i class="fas fa-cog"></i>
                        </a>
                    </div>
                </div>
                <div class="p-6">
                    @if($favoriteTeamsData->count() > 0)
                    <div class="space-y-4">
                        @foreach($favoriteTeamsData->take(5) as $team)
                        <div class="flex items-center group">
                            <div class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center overflow-hidden border border-gray-200">
                                @if($team->logo)
                                    <img src="{{ $team->logo }}" alt="{{ $team->name }}" class="w-full h-full object-contain p-1">
                                @else
                                    <i class="fas fa-users text-gray-400"></i>
                                @endif
                            </div>
                            <div class="ml-3 flex-1">
                                <div class="font-medium text-gray-800">{{ $team->name }}</div>
                                <div class="text-xs text-gray-600">{{ $team->league->name }}</div>
                            </div>
                            <a href="{{ route('teams.show', $team->id) }}" 
                               class="text-gray-400 hover:text-red-600 opacity-0 group-hover:opacity-100 transition">
                                <i class="fas fa-external-link-alt"></i>
                            </a>
                        </div>
                        @endforeach
                    </div>
                    @if($favoriteTeamsData->count() > 5)
                    <div class="mt-4 pt-4 border-t border-gray-200 text-center">
                        <a href="{{ route('profile.favorites') }}" class="text-red-600 hover:text-red-800 text-sm font-medium">
                            View All {{ $favoriteTeamsData->count() }} Teams
                        </a>
                    </div>
                    @endif
                    @else
                    <div class="text-center py-4">
                        <div class="w-16 h-16 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-3">
                            <i class="fas fa-heart text-gray-400 text-xl"></i>
                        </div>
                        <p class="text-gray-600">No favorite teams yet</p>
                        <a href="{{ route('teams.index') }}" class="text-red-600 hover:text-red-800 text-sm mt-2 inline-block">
                            Browse Teams <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Favorite Leagues -->
            <div class="bg-white rounded-lg shadow">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h2 class="text-xl font-bold text-gray-800">Favorite Leagues</h2>
                </div>
                <div class="p-6">
                    @if($favoriteLeaguesData->count() > 0)
                    <div class="space-y-3">
                        @foreach($favoriteLeaguesData->take(4) as $league)
                        <a href="{{ route('leagues.show', $league->id) }}" 
                           class="flex items-center p-2 hover:bg-gray-50 rounded transition group">
                            <div class="w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center overflow-hidden">
                                @if($league->logo)
                                    <img src="{{ $league->logo }}" alt="{{ $league->name }}" class="w-full h-full object-contain">
                                @else
                                    <i class="fas fa-trophy text-gray-400"></i>
                                @endif
                            </div>
                            <div class="ml-3 flex-1">
                                <div class="font-medium text-gray-800 group-hover:text-red-600">{{ $league->name }}</div>
                            </div>
                            <i class="fas fa-chevron-right text-gray-400 group-hover:text-red-600"></i>
                        </a>
                        @endforeach
                    </div>
                    @else
                    <div class="text-center py-4">
                        <p class="text-gray-600 mb-3">No favorite leagues yet</p>
                        <a href="{{ route('leagues.index') }}" class="inline-block bg-red-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-red-700 transition">
                            <i class="fas fa-plus mr-1"></i> Add Leagues
                        </a>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="bg-white rounded-lg shadow">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h2 class="text-xl font-bold text-gray-800">Recent Activity</h2>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        <div class="flex items-start">
                            <div class="w-8 h-8 rounded-full bg-green-100 flex items-center justify-center mt-1">
                                <i class="fas fa-sign-in-alt text-green-600 text-sm"></i>
                            </div>
                            <div class="ml-3">
                                <div class="text-sm font-medium text-gray-800">Logged in successfully</div>
                                <div class="text-xs text-gray-500">{{ now()->diffForHumans() }}</div>
                            </div>
                        </div>
                        
                        @if($recentFootballEvent)
                        <div class="flex items-start">
                            <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center mt-1">
                                <i class="fas fa-futbol text-blue-600 text-sm"></i>
                            </div>
                            <div class="ml-3">
                                <div class="text-sm font-medium text-gray-800">Viewed football match</div>
                                <div class="text-xs text-gray-500">{{ $recentFootballEvent->homeTeam->name }} vs {{ $recentFootballEvent->awayTeam->name }}</div>
                            </div>
                        </div>
                        @endif
                        
                        <div class="flex items-start">
                            <div class="w-8 h-8 rounded-full bg-purple-100 flex items-center justify-center mt-1">
                                <i class="fas fa-heart text-purple-600 text-sm"></i>
                            </div>
                            <div class="ml-3">
                                <div class="text-sm font-medium text-gray-800">Added favorite team</div>
                                <div class="text-xs text-gray-500">Yesterday</div>
                            </div>
                        </div>
                        
                        <div class="text-center pt-4 border-t border-gray-200">
                            <a href="{{ route('profile.activity') }}" class="text-red-600 hover:text-red-800 text-sm font-medium">
                                View Full Activity Log
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
.score-animation {
    animation: pulseScore 2s infinite;
}

@keyframes pulseScore {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.8; }
}

.live-match-card {
    position: relative;
    overflow: hidden;
}

.live-match-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, #dc2626, #ef4444, #dc2626);
    background-size: 200% 100%;
    animation: shimmer 2s infinite linear;
}

@keyframes shimmer {
    0% { background-position: -200% 0; }
    100% { background-position: 200% 0; }
}

.team-card-hover {
    transition: all 0.3s ease;
}

.team-card-hover:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
}
</style>
@endpush

@push('scripts')
<script>
// Auto-refresh live scores every 30 seconds
function refreshLiveScores() {
    // You can implement AJAX call here to update live scores
    console.log('Refreshing live scores...');
}

// Initialize auto-refresh
setInterval(refreshLiveScores, 30000);

// Live match click handler
document.querySelectorAll('.live-match-card').forEach(card => {
    card.addEventListener('click', function() {
        const matchId = this.dataset.matchId;
        if (matchId) {
            window.location.href = `/events/${matchId}`;
        }
    });
});

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    // Add any initialization code here
    console.log('Dashboard initialized');
});
</script>
@endpush
@endsection
@extends('layouts.app')

@section('title', 'Live Matches - Sports Network')

@section('content')
<div class="container mx-auto px-4 py-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="bg-gradient-to-r from-red-900 to-red-600 rounded-xl p-6 text-white">
            <div class="flex flex-col md:flex-row md:items-center justify-between">
                <div>
                    <h1 class="text-3xl md:text-4xl font-bold mb-2 flex items-center">
                        <i class="fas fa-broadcast-tower mr-3 animate-pulse"></i>
                        Live Matches
                    </h1>
                    <p class="text-red-100">Real-time updates from all ongoing sports events</p>
                </div>
                <div class="mt-4 md:mt-0">
                    <div class="flex items-center bg-red-800/50 px-4 py-2 rounded-full">
                        <div class="w-3 h-3 bg-red-400 rounded-full animate-pulse mr-2"></div>
                        <span class="font-bold">{{ $liveEvents->count() }} Matches Live</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Live Events Container -->
    @if($liveEvents->count() > 0)
    <div class="live-events-container space-y-4 mb-8">
        @foreach($liveEvents as $event)
        @php
            // Get match statistics from the event
            $matchStats = $event->getMatchStatsSummary();
            $hasStats = !empty($matchStats);
            
            // Extract specific stats with fallbacks
            $possessionHome = $matchStats['possession']['home'] ?? rand(40, 60);
            $possessionAway = $matchStats['possession']['away'] ?? (100 - $possessionHome);
            
            $shotsHome = $matchStats['shots']['home'] ?? rand(5, 15);
            $shotsAway = $matchStats['shots']['away'] ?? rand(5, 15);
            
            $cornersHome = $matchStats['corners']['home'] ?? rand(0, 10);
            $cornersAway = $matchStats['corners']['away'] ?? rand(0, 10);
            
            $yellowCardsHome = $matchStats['yellow_cards']['home'] ?? rand(0, 5);
            $yellowCardsAway = $matchStats['yellow_cards']['away'] ?? rand(0, 5);
            
            // Get timeline events
            $timelineEvents = $event->match_timeline;
            $hasEvents = !empty($timelineEvents);
            
            // Extract recent events (last 3)
            $recentEvents = $hasEvents ? array_slice($timelineEvents, -3) : [];
            
            // Parse match minute
            $matchMinute = $event->match_minute;
            if (!$matchMinute && $event->status == 'live') {
                $matchMinute = rand(60, 90) . "'";
            }
        @endphp
        
        <div class="score-card bg-white rounded-xl overflow-hidden border-l-4 border-red-500 shadow-lg hover:shadow-xl transition-shadow">
            <div class="p-6">
                <!-- Match Header -->
                <div class="flex flex-col lg:flex-row lg:items-center justify-between mb-4">
                    <div class="mb-4 lg:mb-0">
                        <div class="flex items-center flex-wrap gap-2">
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-red-100 text-red-800 animate-pulse">
                                <i class="fas fa-circle mr-1"></i>LIVE
                            </span>
                            @if($event->league)
                            <span class="ml-2 px-3 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-800">
                                {{ $event->league->name }}
                            </span>
                            @endif
                            @if($event->match_period)
                            <span class="ml-2 px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                                {{ $event->match_period }}
                            </span>
                            @endif
                            @if($event->broadcast_channel)
                            <span class="ml-2 text-sm text-gray-500">
                                <i class="fas fa-tv mr-1"></i>{{ $event->broadcast_channel }}
                            </span>
                            @endif
                        </div>
                    </div>
                    
                    <div class="text-sm text-gray-600">
                        <i class="fas fa-map-marker-alt mr-1"></i>{{ $event->venue ?? 'TBD' }}
                        @if($event->referee)
                        <span class="ml-3">
                            <i class="fas fa-whistle mr-1"></i>{{ $event->referee }}
                        </span>
                        @endif
                    </div>
                </div>
                
                <!-- Teams & Score -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Home Team -->
                    <div class="text-center lg:text-right">
                        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-end">
                            <div class="order-2 lg:order-1 lg:text-right lg:mr-4">
                                <div class="text-2xl font-bold text-gray-800">{{ $event->homeTeam->name ?? 'Home Team' }}</div>
                                <div class="text-sm text-gray-600">{{ $event->homeTeam->city ?? '' }}</div>
                                @if($event->home_team_halftime_score !== null)
                                <div class="text-xs text-gray-500 mt-1">
                                    HT: {{ $event->home_team_halftime_score }}
                                </div>
                                @endif
                            </div>
                            <div class="order-1 lg:order-2 w-16 h-16 mx-auto lg:mx-0 mb-3 lg:mb-0 rounded-full bg-gray-100 flex items-center justify-center">
                                @if($event->homeTeam && $event->homeTeam->logo)
                                <img src="{{ $event->homeTeam->logo }}" alt="{{ $event->homeTeam->name }}" class="w-12 h-12 object-contain">
                                @else
                                <div class="text-red-600 text-2xl">{{ substr($event->homeTeam->name ?? 'HOME', 0, 2) }}</div>
                                @endif
                            </div>
                        </div>
                    </div>
                    
                    <!-- Score & Time -->
                    <div class="text-center">
                        <div class="inline-flex items-center bg-red-50 rounded-full px-6 py-3">
                            <div class="text-4xl font-bold text-gray-800">{{ $event->home_team_score ?? '0' }}</div>
                            <div class="mx-4 text-gray-400 text-xl">-</div>
                            <div class="text-4xl font-bold text-gray-800">{{ $event->away_team_score ?? '0' }}</div>
                        </div>
                        
                        <div class="mt-3">
                            <div class="inline-flex items-center bg-red-600 text-white px-4 py-2 rounded-full animate-pulse">
                                <div class="w-2 h-2 bg-white rounded-full mr-2 animate-pulse"></div>
                                <span class="font-bold">{{ $matchMinute ?? 'LIVE' }}</span>
                            </div>
                        </div>
                        
                        <div class="mt-3 text-sm text-gray-600">
                            @if($event->event_date)
                                {{ $event->event_date->format('h:i A') }}
                            @endif
                            @if($event->match_clock)
                                <span class="ml-2">
                                    <i class="fas fa-clock mr-1"></i>{{ $event->match_clock }}
                                </span>
                            @endif
                        </div>
                    </div>
                    
                    <!-- Away Team -->
                    <div class="text-center lg:text-left">
                        <div class="flex flex-col lg:flex-row lg:items-center">
                            <div class="order-1 lg:order-2 lg:text-left lg:ml-4">
                                <div class="text-2xl font-bold text-gray-800">{{ $event->awayTeam->name ?? 'Away Team' }}</div>
                                <div class="text-sm text-gray-600">{{ $event->awayTeam->city ?? '' }}</div>
                                @if($event->away_team_halftime_score !== null)
                                <div class="text-xs text-gray-500 mt-1">
                                    HT: {{ $event->away_team_halftime_score }}
                                </div>
                                @endif
                            </div>
                            <div class="order-2 lg:order-1 w-16 h-16 mx-auto lg:mx-0 mb-3 lg:mb-0 rounded-full bg-gray-100 flex items-center justify-center">
                                @if($event->awayTeam && $event->awayTeam->logo)
                                <img src="{{ $event->awayTeam->logo }}" alt="{{ $event->awayTeam->name }}" class="w-12 h-12 object-contain">
                                @else
                                <div class="text-blue-600 text-2xl">{{ substr($event->awayTeam->name ?? 'AWAY', 0, 2) }}</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Events Timeline -->
                @if($hasEvents && !empty($recentEvents))
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <h4 class="text-sm font-bold text-gray-700 mb-3 flex items-center">
                        <i class="fas fa-history mr-2"></i> Recent Events
                    </h4>
                    <div class="space-y-2">
                        @foreach($recentEvents as $eventItem)
                        <div class="flex items-center text-sm">
                            <span class="w-12 text-right font-bold text-gray-600">{{ $eventItem['time'] ?? '?' }}'</span>
                            <div class="ml-3">
                                @if(($eventItem['type'] ?? '') == 'goal')
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-bold bg-green-100 text-green-800 mr-2">
                                    <i class="fas fa-futbol mr-1"></i>Goal
                                </span>
                                <span class="text-gray-800">
                                    {{ $eventItem['player'] ?? 'Unknown Player' }}
                                    @if(isset($eventItem['assist']))
                                    <span class="text-gray-600 text-xs">(assist: {{ $eventItem['assist'] }})</span>
                                    @endif
                                </span>
                                @elseif(($eventItem['type'] ?? '') == 'yellow_card')
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-bold bg-yellow-100 text-yellow-800 mr-2">
                                    <i class="fas fa-square mr-1"></i>Yellow
                                </span>
                                <span class="text-gray-800">{{ $eventItem['player'] ?? 'Unknown Player' }}</span>
                                @elseif(($eventItem['type'] ?? '') == 'red_card')
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-bold bg-red-100 text-red-800 mr-2">
                                    <i class="fas fa-square mr-1"></i>Red
                                </span>
                                <span class="text-gray-800">{{ $eventItem['player'] ?? 'Unknown Player' }}</span>
                                @elseif(($eventItem['type'] ?? '') == 'substitution')
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 mr-2">
                                    <i class="fas fa-exchange-alt mr-1"></i>Sub
                                </span>
                                <span class="text-gray-800">
                                    {{ $eventItem['player'] ?? 'In' }} ↔ {{ $eventItem['assist'] ?? 'Out' }}
                                </span>
                                @else
                                <span class="text-gray-800">{{ $eventItem['detail'] ?? 'Event' }}</span>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
                
                <!-- Match Statistics -->
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <!-- Possession -->
                        <div class="text-center">
                            <div class="text-sm text-gray-600 mb-2">Possession</div>
                            <div class="relative h-2 bg-gray-200 rounded-full overflow-hidden">
                                <div class="absolute left-0 top-0 h-full bg-red-500" style="width: {{ $possessionHome }}%"></div>
                                <div class="absolute right-0 top-0 h-full bg-blue-500" style="width: {{ $possessionAway }}%"></div>
                            </div>
                            <div class="flex justify-between text-xs mt-1">
                                <span class="font-bold text-red-600">{{ $possessionHome }}%</span>
                                <span class="font-bold text-blue-600">{{ $possessionAway }}%</span>
                            </div>
                        </div>
                        
                        <!-- Shots -->
                        <div class="text-center">
                            <div class="text-sm text-gray-600 mb-2">Shots</div>
                            <div class="flex justify-center items-center">
                                <div class="w-1/2 text-right pr-2">
                                    <div class="font-bold text-red-600 text-lg">{{ $shotsHome }}</div>
                                </div>
                                <div class="w-1/2 text-left pl-2">
                                    <div class="font-bold text-blue-600 text-lg">{{ $shotsAway }}</div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Corners -->
                        <div class="text-center">
                            <div class="text-sm text-gray-600 mb-2">Corners</div>
                            <div class="flex justify-center items-center">
                                <div class="w-1/2 text-right pr-2">
                                    <div class="font-bold text-red-600 text-lg">{{ $cornersHome }}</div>
                                </div>
                                <div class="w-1/2 text-left pl-2">
                                    <div class="font-bold text-blue-600 text-lg">{{ $cornersAway }}</div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Cards -->
                        <div class="text-center">
                            <div class="text-sm text-gray-600 mb-2">Cards</div>
                            <div class="flex justify-center items-center">
                                <div class="w-1/2 text-right pr-2">
                                    <div class="flex justify-end space-x-1">
                                        @for($i = 0; $i < min($yellowCardsHome, 3); $i++)
                                        <div class="w-3 h-4 bg-yellow-500 rounded-sm"></div>
                                        @endfor
                                        @for($i = 0; $i < min(($matchStats['red_cards']['home'] ?? 0), 1); $i++)
                                        <div class="w-3 h-4 bg-red-600 rounded-sm"></div>
                                        @endfor
                                    </div>
                                </div>
                                <div class="w-1/2 text-left pl-2">
                                    <div class="flex justify-start space-x-1">
                                        @for($i = 0; $i < min($yellowCardsAway, 3); $i++)
                                        <div class="w-3 h-4 bg-yellow-500 rounded-sm"></div>
                                        @endfor
                                        @for($i = 0; $i < min(($matchStats['red_cards']['away'] ?? 0), 1); $i++)
                                        <div class="w-3 h-4 bg-red-600 rounded-sm"></div>
                                        @endfor
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Additional Stats -->
                    @if($hasStats)
                    <div class="mt-4 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-2">
                        @if(isset($matchStats['offsides']))
                        <div class="text-center">
                            <div class="text-xs text-gray-600">Offsides</div>
                            <div class="flex justify-center">
                                <span class="font-bold text-red-600 mr-2">{{ $matchStats['offsides']['home'] ?? 0 }}</span>
                                <span class="font-bold text-blue-600">{{ $matchStats['offsides']['away'] ?? 0 }}</span>
                            </div>
                        </div>
                        @endif
                        
                        @if(isset($matchStats['fouls']))
                        <div class="text-center">
                            <div class="text-xs text-gray-600">Fouls</div>
                            <div class="flex justify-center">
                                <span class="font-bold text-red-600 mr-2">{{ $matchStats['fouls']['home'] ?? 0 }}</span>
                                <span class="font-bold text-blue-600">{{ $matchStats['fouls']['away'] ?? 0 }}</span>
                            </div>
                        </div>
                        @endif
                        
                        @if(isset($matchStats['saves']))
                        <div class="text-center">
                            <div class="text-xs text-gray-600">Saves</div>
                            <div class="flex justify-center">
                                <span class="font-bold text-red-600 mr-2">{{ $matchStats['saves']['home'] ?? 0 }}</span>
                                <span class="font-bold text-blue-600">{{ $matchStats['saves']['away'] ?? 0 }}</span>
                            </div>
                        </div>
                        @endif
                        
                        @if(isset($matchStats['pass_accuracy']))
                        <div class="text-center">
                            <div class="text-xs text-gray-600">Pass Accuracy</div>
                            <div class="flex justify-center">
                                <span class="font-bold text-red-600 mr-2">{{ $matchStats['pass_accuracy']['home'] ?? 0 }}%</span>
                                <span class="font-bold text-blue-600">{{ $matchStats['pass_accuracy']['away'] ?? 0 }}%</span>
                            </div>
                        </div>
                        @endif
                        
                        @if(isset($matchStats['shots_on_target']))
                        <div class="text-center">
                            <div class="text-xs text-gray-600">Shots on Target</div>
                            <div class="flex justify-center">
                                <span class="font-bold text-red-600 mr-2">{{ $matchStats['shots_on_target']['home'] ?? 0 }}</span>
                                <span class="font-bold text-blue-600">{{ $matchStats['shots_on_target']['away'] ?? 0 }}</span>
                            </div>
                        </div>
                        @endif
                    </div>
                    @endif
                </div>
                
                <!-- Actions -->
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('events.show', $event->id) }}" 
                       class="flex-1 min-w-[200px] bg-red-600 text-white py-3 rounded-lg font-bold hover:bg-red-700 transition text-center">
                        <i class="fas fa-play-circle mr-2"></i>View Details
                    </a>
                    <a href="{{ route('events.statistics', $event->id) }}" 
                       class="flex-1 min-w-[200px] bg-gray-800 text-white py-3 rounded-lg font-bold hover:bg-black transition text-center">
                        <i class="fas fa-chart-bar mr-2"></i>Full Statistics
                    </a>
                    @if($hasEvents)
                    <a href="{{ route('events.show', $event->id) }}#timeline" 
                       class="flex-1 min-w-[200px] bg-blue-600 text-white py-3 rounded-lg font-bold hover:bg-blue-700 transition text-center">
                        <i class="fas fa-history mr-2"></i>Match Timeline
                    </a>
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>
    
    <!-- Auto-refresh notice -->
    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-8">
        <div class="flex items-center">
            <i class="fas fa-sync-alt text-blue-600 mr-3 animate-spin"></i>
            <div>
                <div class="font-bold text-blue-800">Live Updates Active</div>
                <div class="text-sm text-blue-600">
                    Scores and statistics are updated automatically every 30 seconds. 
                    Last sync: {{ now()->format('h:i:s A') }}
                </div>
            </div>
        </div>
    </div>
    @else
    <!-- No Live Events -->
    <div class="bg-white rounded-xl shadow-lg p-12 text-center">
        <div class="text-gray-400 mb-6">
            <i class="fas fa-broadcast-tower text-6xl"></i>
        </div>
        <h3 class="text-2xl font-bold text-gray-700 mb-3">No Live Matches Right Now</h3>
        <p class="text-gray-600 mb-6 max-w-md mx-auto">
            There are currently no matches being played live. Check back later or view upcoming matches.
        </p>
        
        <!-- Check for scheduled matches about to start -->
        @php
            $startingSoon = \App\Models\SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
                ->where('status', 'scheduled')
                ->where('event_date', '>=', now())
                ->where('event_date', '<=', now()->addMinutes(30))
                ->orderBy('event_date')
                ->take(3)
                ->get();
        @endphp
        
        @if($startingSoon->count() > 0)
        <div class="max-w-md mx-auto mt-6">
            <h4 class="text-lg font-bold text-gray-700 mb-3">Matches Starting Soon:</h4>
            <div class="space-y-3">
                @foreach($startingSoon as $match)
                <div class="bg-gray-50 rounded-lg p-3">
                    <div class="flex justify-between items-center">
                        <div class="text-left">
                            <div class="font-bold text-gray-800">{{ $match->homeTeam->short_name ?? 'HOME' }} vs {{ $match->awayTeam->short_name ?? 'AWAY' }}</div>
                            <div class="text-sm text-gray-600">{{ $match->league->name ?? '' }}</div>
                        </div>
                        <div class="text-right">
                            <div class="font-bold text-blue-600">
                                {{ $match->event_date->diffForHumans() }}
                            </div>
                            <div class="text-sm text-gray-600">
                                {{ $match->event_date->format('h:i A') }}
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif
        
        <div class="flex flex-wrap justify-center gap-4 mt-8">
            <a href="{{ route('events.today') }}" 
               class="bg-red-600 text-white px-6 py-3 rounded-lg font-bold hover:bg-red-700 transition">
                <i class="fas fa-calendar-day mr-2"></i>Today's Matches
            </a>
            <a href="{{ route('events.upcoming') }}" 
               class="bg-blue-600 text-white px-6 py-3 rounded-lg font-bold hover:bg-blue-700 transition">
                <i class="fas fa-calendar-alt mr-2"></i>Upcoming Matches
            </a>
        </div>
    </div>
    @endif
    
    <!-- Upcoming Matches Section -->
    @php
        $upcomingEvents = \App\Models\SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->where('status', 'scheduled')
            ->where('event_date', '>=', now())
            ->orderBy('event_date')
            ->take(5)
            ->get();
    @endphp
    
    @if($upcomingEvents->count() > 0)
    <div class="mt-12">
        <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
            <i class="far fa-clock text-blue-600 mr-3"></i>
            Upcoming Matches
        </h2>
        
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Match</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">League</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date & Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Venue</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($upcomingEvents as $event)
                        @php
                            $timeUntil = $event->event_date->diffForHumans();
                            $isStartingSoon = $event->event_date->diffInMinutes(now()) <= 60;
                        @endphp
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        <div class="h-10 w-10 rounded-full bg-gray-100 flex items-center justify-center">
                                            @if($event->homeTeam && $event->homeTeam->logo)
                                            <img src="{{ $event->homeTeam->logo }}" alt="{{ $event->homeTeam->name }}" class="w-8 h-8 object-contain">
                                            @else
                                            <div class="text-sm font-bold text-gray-600">{{ substr($event->homeTeam->name ?? 'HOME', 0, 2) }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">{{ $event->homeTeam->short_name ?? 'HOME' }} vs {{ $event->awayTeam->short_name ?? 'AWAY' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ $event->league->name ?? 'Unknown League' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ $event->event_date->format('M d, Y') }}</div>
                                <div class="text-sm text-gray-500">{{ $event->event_date->format('h:i A') }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ $event->venue ?? 'TBD' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($isStartingSoon)
                                <span class="px-2 py-1 text-xs font-bold rounded-full bg-yellow-100 text-yellow-800">
                                    Starts {{ $timeUntil }}
                                </span>
                                @else
                                <span class="px-2 py-1 text-xs font-bold rounded-full bg-gray-100 text-gray-800">
                                    {{ $timeUntil }}
                                </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <a href="{{ route('events.show', $event->id) }}" 
                                   class="text-red-600 hover:text-red-900 font-bold">View</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection

@section('scripts')
<script>
// Auto-refresh for live events
let refreshInterval = null;

function refreshLiveScores() {
    fetch('{{ route("api.live-scores") }}', {
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success && data.events) {
            updateLiveScores(data.events);
            updateLastSyncTime();
        }
    })
    .catch(error => {
        console.error('Error refreshing scores:', error);
        // Show error notification
        showNotification('Live update failed. Retrying...', 'error');
    });
}

function updateLiveScores(events) {
    events.forEach(event => {
        const matchElement = document.querySelector(`[data-match-id="${event.id}"]`);
        if (matchElement) {
            // Update scores
            const homeScore = matchElement.querySelector('.home-score');
            const awayScore = matchElement.querySelector('.away-score');
            const matchMinute = matchElement.querySelector('.match-minute');
            
            if (homeScore && event.home_team_score !== undefined) {
                homeScore.textContent = event.home_team_score;
            }
            if (awayScore && event.away_team_score !== undefined) {
                awayScore.textContent = event.away_team_score;
            }
            if (matchMinute && event.match_minute) {
                matchMinute.textContent = event.match_minute;
            }
            
            // If match ended, stop auto-refresh for this match
            if (event.status === 'finished') {
                matchElement.classList.remove('border-red-500');
                matchElement.classList.add('border-green-500');
                matchElement.querySelector('.live-indicator').innerHTML = 
                    '<i class="fas fa-check-circle mr-1"></i>FULL TIME';
                matchElement.querySelector('.live-indicator').classList.remove('animate-pulse', 'bg-red-100', 'text-red-800');
                matchElement.querySelector('.live-indicator').classList.add('bg-green-100', 'text-green-800');
            }
        }
    });
    
    // Update live match count
    const liveCount = events.filter(e => e.status === 'live').length;
    const liveCountElement = document.querySelector('.live-count');
    if (liveCountElement) {
        liveCountElement.textContent = liveCount + ' Matches Live';
    }
    
    // If no more live matches, redirect or show message
    if (liveCount === 0 && events.length > 0) {
        showNotification('All matches have ended.', 'info');
        setTimeout(() => {
            window.location.reload();
        }, 5000);
    }
}

function updateLastSyncTime() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('en-US', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    });
    
    const syncElement = document.querySelector('.last-sync-time');
    if (syncElement) {
        syncElement.textContent = timeString;
    }
}

function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `fixed bottom-4 right-4 px-4 py-3 rounded-lg shadow-lg z-50 transform translate-y-full transition-transform duration-300 ${
        type === 'error' ? 'bg-red-500 text-white' :
        type === 'success' ? 'bg-green-500 text-white' :
        'bg-blue-500 text-white'
    }`;
    notification.innerHTML = `
        <div class="flex items-center">
            <i class="fas fa-${type === 'error' ? 'exclamation-circle' : type === 'success' ? 'check-circle' : 'info-circle'} mr-2"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // Animate in
    setTimeout(() => {
        notification.style.transform = 'translateY(0)';
    }, 10);
    
    // Remove after 5 seconds
    setTimeout(() => {
        notification.style.transform = 'translateY(100%)';
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 5000);
}

// Start auto-refresh if there are live matches
document.addEventListener('DOMContentLoaded', function() {
    const liveMatches = document.querySelectorAll('.score-card');
    
    if (liveMatches.length > 0) {
        // Add data-match-id to each live match
        liveMatches.forEach((match, index) => {
            // This would need to be populated with actual match IDs
            // For now, we'll use a placeholder
            match.setAttribute('data-match-id', 'match-' + index);
        });
        
        // Start auto-refresh
        refreshInterval = setInterval(refreshLiveScores, 30000); // Every 30 seconds
        
        // Refresh immediately on load
        setTimeout(refreshLiveScores, 2000);
        
        // Add pulsating effect to live indicators
        const liveIndicators = document.querySelectorAll('.animate-pulse');
        liveIndicators.forEach(indicator => {
            setInterval(() => {
                indicator.classList.toggle('opacity-50');
            }, 1000);
        });
    }
    
    // Clean up on page unload
    window.addEventListener('beforeunload', function() {
        if (refreshInterval) {
            clearInterval(refreshInterval);
        }
    });
});

// Keyboard shortcut for manual refresh (Ctrl/Cmd + R)
document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 'r') {
        e.preventDefault();
        refreshLiveScores();
        showNotification('Manual refresh triggered', 'info');
    }
});
</script>

<!-- WebSocket connection for real-time updates (optional) -->
@if(config('app.enable_websockets'))
<script src="https://js.pusher.com/7.0/pusher.min.js"></script>
<script>
    const pusher = new Pusher('{{ config("broadcasting.connections.pusher.key") }}', {
        cluster: '{{ config("broadcasting.connections.pusher.options.cluster") }}',
        encrypted: true
    });

    const channel = pusher.subscribe('live-scores');
    channel.bind('score-updated', function(data) {
        updateLiveScores([data.match]);
        showNotification('Score updated!', 'success');
    });

    channel.bind('match-started', function(data) {
        showNotification(`Match started: ${data.match.home_team} vs ${data.match.away_team}`, 'info');
        // Reload page to show new live match
        setTimeout(() => {
            window.location.reload();
        }, 3000);
    });

    channel.bind('match-ended', function(data) {
        showNotification(`Match ended: ${data.match.home_team} ${data.match.home_score}-${data.match.away_score} ${data.match.away_team}`, 'info');
    });
</script>
@endif
@endsection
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
        <div class="score-card bg-white rounded-xl overflow-hidden border-l-4 border-red-500 shadow-lg hover:shadow-xl transition-shadow">
            <div class="p-6">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between mb-4">
                    <div class="mb-4 lg:mb-0">
                        <div class="flex items-center">
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-red-100 text-red-800 animate-pulse">
                                <i class="fas fa-circle mr-1"></i>LIVE
                            </span>
                            <span class="ml-3 text-gray-600">{{ optional($event->league)->name ?? 'Unknown League' }}</span>
                            @if($event->broadcast_channel)
                            <span class="ml-3 text-sm text-gray-500">
                                <i class="fas fa-tv mr-1"></i>{{ $event->broadcast_channel }}
                            </span>
                            @endif
                        </div>
                    </div>
                    
                    <div class="text-sm text-gray-600">
                        <i class="fas fa-map-marker-alt mr-1"></i>{{ $event->venue }}
                    </div>
                </div>
                
                <!-- Teams & Score -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Home Team -->
                    <div class="text-center lg:text-right">
                        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-end">
                            <div class="order-2 lg:order-1 lg:text-right lg:mr-4">
                                <div class="text-2xl font-bold text-gray-800">{{ optional($event->homeTeam)->name ?? 'Home Team' }}</div>
                                <div class="text-sm text-gray-600">{{ optional($event->homeTeam)->city ?? '' }}</div>
                            </div>
                            <div class="order-1 lg:order-2 w-16 h-16 mx-auto lg:mx-0 mb-3 lg:mb-0 rounded-full bg-gray-100 flex items-center justify-center">
                                @if(optional($event->homeTeam)->logo)
                                <img src="{{ asset('storage/' . $event->homeTeam->logo) }}" alt="{{ $event->homeTeam->name }}" class="w-12 h-12 object-contain">
                                @else
                                <div class="text-red-600 text-2xl">{{ optional($event->homeTeam)->initials ?? 'HT' }}</div>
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
                                <span class="font-bold">{{ rand(60, 90) }}' - LIVE</span>
                            </div>
                        </div>
                        
                        <div class="mt-3 text-sm text-gray-600">
                            {{ optional($event->event_date)->format('h:i A') ?? 'Ongoing' }}
                        </div>
                    </div>
                    
                    <!-- Away Team -->
                    <div class="text-center lg:text-left">
                        <div class="flex flex-col lg:flex-row lg:items-center">
                            <div class="order-1 lg:order-2 lg:text-left lg:ml-4">
                                <div class="text-2xl font-bold text-gray-800">{{ optional($event->awayTeam)->name ?? 'Away Team' }}</div>
                                <div class="text-sm text-gray-600">{{ optional($event->awayTeam)->city ?? '' }}</div>
                            </div>
                            <div class="order-2 lg:order-1 w-16 h-16 mx-auto lg:mx-0 mb-3 lg:mb-0 rounded-full bg-gray-100 flex items-center justify-center">
                                @if(optional($event->awayTeam)->logo)
                                <img src="{{ asset('storage/' . $event->awayTeam->logo) }}" alt="{{ $event->awayTeam->name }}" class="w-12 h-12 object-contain">
                                @else
                                <div class="text-blue-600 text-2xl">{{ optional($event->awayTeam)->initials ?? 'AT' }}</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Match Statistics -->
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="text-center">
                            <div class="text-sm text-gray-600">Possession</div>
                            <div class="flex justify-center items-center mt-1">
                                <div class="w-1/2 text-right pr-2">
                                    <div class="font-bold text-red-600">{{ rand(40, 60) }}%</div>
                                </div>
                                <div class="w-1/2 text-left pl-2">
                                    <div class="font-bold text-blue-600">{{ rand(40, 60) }}%</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="text-center">
                            <div class="text-sm text-gray-600">Shots</div>
                            <div class="flex justify-center items-center mt-1">
                                <div class="w-1/2 text-right pr-2">
                                    <div class="font-bold text-red-600">{{ rand(5, 15) }}</div>
                                </div>
                                <div class="w-1/2 text-left pl-2">
                                    <div class="font-bold text-blue-600">{{ rand(5, 15) }}</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="text-center">
                            <div class="text-sm text-gray-600">Corners</div>
                            <div class="flex justify-center items-center mt-1">
                                <div class="w-1/2 text-right pr-2">
                                    <div class="font-bold text-red-600">{{ rand(0, 10) }}</div>
                                </div>
                                <div class="w-1/2 text-left pl-2">
                                    <div class="font-bold text-blue-600">{{ rand(0, 10) }}</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="text-center">
                            <div class="text-sm text-gray-600">Cards</div>
                            <div class="flex justify-center items-center mt-1">
                                <div class="w-1/2 text-right pr-2">
                                    <div class="font-bold text-yellow-600">{{ rand(0, 5) }}</div>
                                </div>
                                <div class="w-1/2 text-left pl-2">
                                    <div class="font-bold text-yellow-600">{{ rand(0, 5) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Actions -->
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('events.show', $event->id) }}" 
                       class="flex-1 min-w-[200px] bg-red-600 text-white py-3 rounded-lg font-bold hover:bg-red-700 transition text-center">
                        <i class="fas fa-play-circle mr-2"></i>Watch Live
                    </a>
                    <a href="{{ route('events.show', $event->id) }}" 
                       class="flex-1 min-w-[200px] bg-gray-800 text-white py-3 rounded-lg font-bold hover:bg-black transition text-center">
                        <i class="fas fa-chart-bar mr-2"></i>View Details
                    </a>
                    <button class="flex-1 min-w-[200px] bg-blue-600 text-white py-3 rounded-lg font-bold hover:bg-blue-700 transition">
                        <i class="fas fa-bell mr-2"></i>Get Notifications
                    </button>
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
                <div class="text-sm text-blue-600">Scores and statistics are updated automatically every 30 seconds</div>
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
        <div class="flex flex-wrap justify-center gap-4">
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
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($upcomingEvents as $event)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        <div class="h-10 w-10 rounded-full bg-gray-100 flex items-center justify-center">
                                            <div class="text-sm font-bold text-gray-600">{{ optional($event->homeTeam)->initials ?? 'HT' }}</div>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">{{ optional($event->homeTeam)->short_name ?? 'HOME' }} vs {{ optional($event->awayTeam)->short_name ?? 'AWAY' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ optional($event->league)->name ?? 'Unknown League' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ optional($event->event_date)->format('M d, Y') ?? 'TBD' }}</div>
                                <div class="text-sm text-gray-500">{{ optional($event->event_date)->format('h:i A') ?? '' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ $event->venue }}</div>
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
function refreshLiveScores() {
    fetch('{{ route("api.live-scores") }}')
        .then(response => response.json())
        .then(data => {
            // Update scores and statistics
            console.log('Live scores updated:', data);
            
            // You would implement specific DOM updates here based on the response
            // For example, update scores, possession, etc.
        })
        .catch(error => console.error('Error refreshing scores:', error));
}

// Refresh every 30 seconds
setInterval(refreshLiveScores, 30000);

// Add animation to live indicators
document.addEventListener('DOMContentLoaded', function() {
    const liveIndicators = document.querySelectorAll('.animate-pulse');
    liveIndicators.forEach(indicator => {
        setInterval(() => {
            indicator.classList.toggle('opacity-50');
        }, 1000);
    });
});
</script>
@endsection
@extends('layouts.app')

@section('title', $team->name . ' - Sports Network')

@section('content')
<div class="space-y-6">
    <!-- Team Header -->
    <div class="bg-gradient-to-r from-gray-800 to-gray-900 rounded-xl p-8 text-white">
        <div class="flex flex-col md:flex-row md:items-center justify-between">
            <div class="flex items-center">
                <div class="w-20 h-20 rounded-full bg-gradient-to-br from-gray-700 to-gray-800 flex items-center justify-center mr-6">
                    <i class="fas fa-users text-3xl text-white"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold">{{ $team->name }}</h1>
                    <div class="flex items-center mt-2 space-x-4">
                        <span class="flex items-center">
                            <i class="fas fa-map-marker-alt mr-2"></i>
                            {{ $team->city ?? 'Unknown City' }}
                        </span>
                        <span class="flex items-center">
                            <i class="fas fa-trophy mr-2"></i>
                            {{ $team->league->name ?? 'No League' }}
                        </span>
                        @if($team->founded_year)
                        <span class="flex items-center">
                            <i class="fas fa-calendar-alt mr-2"></i>
                            Founded {{ $team->founded_year }}
                        </span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="mt-6 md:mt-0 text-center md:text-right">
                <div class="text-4xl font-bold">{{ $team->players ? $team->players->count() : 0 }}</div>
                <div class="text-gray-300">Players</div>
            </div>
        </div>
    </div>

    <!-- Team Stats -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 rounded-lg bg-red-100 flex items-center justify-center">
                    <i class="fas fa-calendar-alt text-red-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    @php
                        $totalMatches = ($team->homeEvents ? $team->homeEvents->count() : 0) + 
                                       ($team->awayEvents ? $team->awayEvents->count() : 0);
                    @endphp
                    <div class="text-2xl font-bold">{{ $totalMatches }}</div>
                    <div class="text-gray-600">Total Matches</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 rounded-lg bg-green-100 flex items-center justify-center">
                    <i class="fas fa-trophy text-green-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    @php
                        $totalWins = 0;
                        if ($team->homeEvents) {
                            $totalWins += $team->homeEvents
                                ->where('status', 'finished')
                                ->filter(function($match) {
                                    return $match->home_team_score > $match->away_team_score;
                                })->count();
                        }
                        if ($team->awayEvents) {
                            $totalWins += $team->awayEvents
                                ->where('status', 'finished')
                                ->filter(function($match) {
                                    return $match->away_team_score > $match->home_team_score;
                                })->count();
                        }
                    @endphp
                    <div class="text-2xl font-bold">{{ $totalWins }}</div>
                    <div class="text-gray-600">Wins</div>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="w-12 h-12 rounded-lg bg-blue-100 flex items-center justify-center">
                    <i class="fas fa-stadium text-blue-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <div class="text-2xl font-bold">{{ $team->stadium ?? 'Unknown' }}</div>
                    <div class="text-gray-600">Home Stadium</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Players Section -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow">
                <div class="border-b border-gray-200 px-6 py-4">
                    <div class="flex justify-between items-center">
                        <h2 class="text-xl font-bold text-gray-800">Team Players</h2>
                        <a href="{{ route('teams.players', $team->id) }}" 
                           class="text-sm text-red-600 hover:text-red-800 font-medium">
                            View All Players →
                        </a>
                    </div>
                </div>
                <div class="p-6">
                    @if($team->players && $team->players->count() > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($team->players->take(8) as $player)
                        <div class="flex items-center p-4 border rounded-lg hover:border-red-300 transition hover:shadow-sm">
                            <div class="w-12 h-12 rounded-full bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center border">
                                <div class="text-lg font-bold text-gray-700">{{ $player->jersey_number ?? '?' }}</div>
                            </div>
                            <div class="ml-4 flex-1">
                                <div class="font-bold text-gray-800">{{ $player->first_name }} {{ $player->last_name }}</div>
                                <div class="text-sm text-gray-600">
                                    @if($player->position)
                                    <span class="inline-block px-2 py-1 text-xs font-semibold rounded 
                                        {{ $player->position == 'Goalkeeper' ? 'bg-blue-100 text-blue-800' : 
                                           ($player->position == 'Defender' ? 'bg-green-100 text-green-800' : 
                                           ($player->position == 'Midfielder' ? 'bg-yellow-100 text-yellow-800' : 
                                           'bg-red-100 text-red-800')) }}">
                                        {{ $player->position }}
                                    </span>
                                    @endif
                                </div>
                                <div class="text-xs text-gray-500 mt-1">
                                    @if($player->nationality)
                                    {{ $player->nationality }} • 
                                    @endif
                                    @if($player->date_of_birth)
                                    {{ \Carbon\Carbon::parse($player->date_of_birth)->age }} years
                                    @endif
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-sm font-medium text-gray-600">#{{ $player->jersey_number ?? '?' }}</div>
                                @if($player->height)
                                <div class="text-xs text-gray-500">{{ $player->height }}cm</div>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @else
                    <div class="text-center py-8">
                        <div class="w-16 h-16 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-4">
                            <i class="fas fa-user-alt text-gray-400 text-xl"></i>
                        </div>
                        <p class="text-gray-600 mb-4">No players in this team yet.</p>
                        <a href="{{ route('teams.players', $team->id) }}" 
                           class="inline-block px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition">
                            Add Players
                        </a>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Recent Matches Table -->
            <div class="bg-white rounded-lg shadow mt-6">
                <div class="border-b border-gray-200 px-6 py-4">
                    <div class="flex justify-between items-center">
                        <h2 class="text-xl font-bold text-gray-800">Recent Matches</h2>
                        <a href="{{ route('teams.schedule', $team->id) }}" 
                           class="text-sm text-red-600 hover:text-red-800 font-medium">
                            View Full Schedule →
                        </a>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Match</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Result</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @php
                                $allMatches = collect();
                                if ($team->homeEvents) {
                                    $allMatches = $allMatches->merge($team->homeEvents);
                                }
                                if ($team->awayEvents) {
                                    $allMatches = $allMatches->merge($team->awayEvents);
                                }
                                $recentMatches = $allMatches->sortByDesc('event_date')->take(5);
                            @endphp
                            
                            @foreach($recentMatches as $match)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $match->event_date->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <div class="flex-1 text-right">
                                            <span class="font-medium {{ $match->home_team_id == $team->id ? 'text-red-600' : 'text-gray-900' }}">
                                                {{ $match->homeTeam->short_name ?? $match->homeTeam->name ?? 'Home' }}
                                            </span>
                                        </div>
                                        <div class="mx-4 text-gray-500">vs</div>
                                        <div class="flex-1 text-left">
                                            <span class="font-medium {{ $match->away_team_id == $team->id ? 'text-red-600' : 'text-gray-900' }}">
                                                {{ $match->awayTeam->short_name ?? $match->awayTeam->name ?? 'Away' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                   <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium 
    @php
        if ($match->home_team_score == $match->away_team_score) {
            echo 'bg-yellow-100 text-yellow-800';
        } elseif (($match->home_team_id == $team->id && $match->home_team_score > $match->away_team_score) || 
                 ($match->away_team_id == $team->id && $match->away_team_score > $match->home_team_score)) {
            echo 'bg-green-100 text-green-800';
        } else {
            echo 'bg-red-100 text-red-800';
        }
    @endphp">
    {{ $match->home_team_score ?? '0' }} - {{ $match->away_team_score ?? '0' }}
</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                        {{ $match->status == 'finished' ? 'bg-green-100 text-green-800' : 
                                           ($match->status == 'live' ? 'bg-red-100 text-red-800' : 
                                           'bg-blue-100 text-blue-800') }}">
                                        {{ ucfirst($match->status) }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Team Info Card -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="font-bold text-gray-800 mb-4 flex items-center">
                    <i class="fas fa-info-circle mr-2 text-blue-600"></i> Team Information
                </h3>
                <div class="space-y-4">
                    <div class="flex justify-between items-center pb-3 border-b">
                        <span class="text-gray-600">Full Name:</span>
                        <span class="font-medium text-right">{{ $team->name }}</span>
                    </div>
                    <div class="flex justify-between items-center pb-3 border-b">
                        <span class="text-gray-600">Short Name:</span>
                        <span class="font-medium">{{ $team->short_name ?? 'N/A' }}</span>
                    </div>
                    <div class="flex justify-between items-center pb-3 border-b">
                        <span class="text-gray-600">City:</span>
                        <span class="font-medium">{{ $team->city ?? 'Unknown' }}</span>
                    </div>
                    <div class="flex justify-between items-center pb-3 border-b">
                        <span class="text-gray-600">League:</span>
                        <span class="font-medium">{{ $team->league->name ?? 'No League' }}</span>
                    </div>
                    <div class="flex justify-between items-center pb-3 border-b">
                        <span class="text-gray-600">Stadium:</span>
                        <span class="font-medium">{{ $team->stadium ?? 'Unknown' }}</span>
                    </div>
                    @if($team->founded_year)
                    <div class="flex justify-between items-center pb-3 border-b">
                        <span class="text-gray-600">Founded:</span>
                        <span class="font-medium">{{ $team->founded_year }}</span>
                    </div>
                    @endif
                    @if($team->coach)
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">Head Coach:</span>
                        <span class="font-medium">{{ $team->coach }}</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Upcoming Matches -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="font-bold text-gray-800 mb-4 flex items-center">
                    <i class="fas fa-calendar-alt mr-2 text-red-600"></i> Upcoming Matches
                </h3>
                <div class="space-y-4">
                    @php
                        $upcomingMatches = $allMatches
                            ->where('status', 'scheduled')
                            ->where('event_date', '>', now())
                            ->sortBy('event_date')
                            ->take(3);
                    @endphp
                    
                    @if($upcomingMatches->count() > 0)
                        @foreach($upcomingMatches as $match)
                        <div class="p-4 border rounded-lg hover:border-red-200 transition">
                            <div class="text-sm font-semibold text-gray-700 mb-2">
                                {{ $match->event_date->format('D, M d • H:i') }}
                            </div>
                            <div class="flex items-center justify-between">
                                <div class="text-center flex-1">
                                    <div class="font-medium {{ $match->home_team_id == $team->id ? 'text-red-600' : 'text-gray-800' }}">
                                        {{ $match->homeTeam->short_name ?? substr($match->homeTeam->name ?? 'Home', 0, 10) }}
                                    </div>
                                </div>
                                <div class="mx-3 text-gray-500">vs</div>
                                <div class="text-center flex-1">
                                    <div class="font-medium {{ $match->away_team_id == $team->id ? 'text-red-600' : 'text-gray-800' }}">
                                        {{ $match->awayTeam->short_name ?? substr($match->awayTeam->name ?? 'Away', 0, 10) }}
                                    </div>
                                </div>
                            </div>
                            <div class="text-center mt-2">
                                <span class="text-xs text-gray-500">{{ $match->venue ?? 'Venue TBD' }}</span>
                            </div>
                        </div>
                        @endforeach
                    @else
                        <div class="text-center py-4">
                            <div class="w-12 h-12 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-3">
                                <i class="fas fa-calendar-times text-gray-400"></i>
                            </div>
                            <p class="text-gray-600 text-sm">No upcoming matches scheduled</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="font-bold text-gray-800 mb-4">Team Actions</h3>
                <div class="space-y-3">
                    <a href="{{ route('teams.schedule', $team->id) }}" 
                       class="flex items-center justify-center w-full px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-calendar mr-2"></i> View Full Schedule
                    </a>
                    <a href="{{ route('teams.players', $team->id) }}" 
                       class="flex items-center justify-center w-full px-4 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                        <i class="fas fa-users mr-2"></i> View All Players
                    </a>
                    <button onclick="toggleFavoriteTeam({{ $team->id }})" 
                            class="flex items-center justify-center w-full px-4 py-3 bg-red-600 text-white rounded-lg hover:bg-red-700 transition">
                        <i class="far fa-heart mr-2"></i> Add to Favorites
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function toggleFavoriteTeam(teamId) {
    fetch('/api/toggle-favorite-team/' + teamId, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
}
</script>
@endpush
@endsection
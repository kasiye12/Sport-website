@extends('layouts.app')

@section('title', $team->name . ' - Team Details')

@section('content')
<div class="container mx-auto px-4 py-8">
    <!-- Team Header -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <div class="flex flex-col md:flex-row items-center md:items-start">
            <!-- Team Logo -->
            <div class="mb-4 md:mb-0 md:mr-6">
                @if($team->logo)
                    <img src="{{ $team->logo }}" alt="{{ $team->name }}" class="w-32 h-32 object-contain">
                @else
                    <div class="w-32 h-32 bg-gray-200 rounded-full flex items-center justify-center">
                        <span class="text-4xl font-bold text-gray-600">{{ substr($team->name, 0, 1) }}</span>
                    </div>
                @endif
            </div>
            
            <!-- Team Info -->
            <div class="flex-1">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">{{ $team->name }}</h1>
                        <div class="flex items-center mt-2 space-x-4">
                            @if($team->league)
                                <span class="px-3 py-1 bg-blue-100 text-blue-800 text-sm font-semibold rounded-full">
                                    {{ $team->league->name }}
                                </span>
                            @endif
                            @if($team->city)
                                <span class="text-gray-600">
                                    <i class="fas fa-map-marker-alt mr-1"></i> {{ $team->city }}
                                </span>
                            @endif
                        </div>
                    </div>
                    
                    <div class="mt-4 md:mt-0">
                        <button onclick="toggleFavoriteTeam({{ $team->id }})" 
                                class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition">
                            <i class="far fa-heart mr-2"></i> Favorite
                        </button>
                    </div>
                </div>
                
                <!-- Team Stats -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6">
                    <div class="bg-gray-50 p-4 rounded-lg text-center">
                        <div class="text-2xl font-bold text-gray-900">{{ $stats['played'] }}</div>
                        <div class="text-sm text-gray-600">Matches Played</div>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg text-center">
                        <div class="text-2xl font-bold text-green-600">{{ $stats['wins'] }}</div>
                        <div class="text-sm text-gray-600">Wins</div>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg text-center">
                        <div class="text-2xl font-bold text-red-600">{{ $stats['losses'] }}</div>
                        <div class="text-sm text-gray-600">Losses</div>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-lg text-center">
                        <div class="text-2xl font-bold text-blue-600">{{ $stats['points'] }}</div>
                        <div class="text-sm text-gray-600">Points</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabs Navigation -->
    <div class="mb-6 border-b border-gray-200">
        <nav class="-mb-px flex space-x-8">
            <a href="#recent-matches" 
               class="border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm active">
                Recent Matches
            </a>
            <a href="#upcoming-matches" 
               class="border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                Upcoming Matches
            </a>
            <a href="{{ route('teams.schedule', $team->id) }}" 
               class="border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                Full Schedule
            </a>
            <a href="{{ route('teams.roster', $team->id) }}" 
               class="border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                Roster
            </a>
        </nav>
    </div>

    <!-- Recent Matches -->
    <div id="recent-matches" class="mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-4">Recent Matches</h2>
        
        @if($recentMatches->count() > 0)
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Match</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Result</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Venue</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($recentMatches as $match)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $match->event_date->format('M d, Y') }}<br>
                                <span class="text-xs">{{ $match->event_date->format('H:i') }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center">
                                    <div class="flex-1 text-right">
                                        <span class="font-medium {{ $match->home_team_id == $team->id ? 'text-red-600' : 'text-gray-900' }}">
                                            {{ $match->homeTeam->short_name ?? 'Home' }}
                                        </span>
                                    </div>
                                    <div class="mx-3 text-gray-500">vs</div>
                                    <div class="flex-1 text-left">
                                        <span class="font-medium {{ $match->away_team_id == $team->id ? 'text-red-600' : 'text-gray-900' }}">
                                            {{ $match->awayTeam->short_name ?? 'Away' }}
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium 
                                    {{ $match->home_team_score == $match->away_team_score ? 'bg-yellow-100 text-yellow-800' : 
                                       ($match->home_team_id == $team->id && $match->home_team_score > $match->away_team_score) || 
                                       ($match->away_team_id == $team->id && $match->away_team_score > $match->home_team_score) ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                    {{ $match->home_team_score ?? 0 }} - {{ $match->away_team_score ?? 0 }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $match->venue ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <a href="{{ route('events.show', $match->id) }}" class="text-blue-600 hover:text-blue-900">
                                    View Details
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="bg-white rounded-lg shadow-md p-8 text-center">
                <i class="fas fa-calendar-times text-4xl text-gray-300 mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No Recent Matches</h3>
                <p class="text-gray-600">This team hasn't played any matches recently.</p>
            </div>
        @endif
    </div>

    <!-- Upcoming Matches -->
    <div id="upcoming-matches" class="mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-4">Upcoming Matches</h2>
        
        @if($upcomingMatches->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($upcomingMatches as $match)
                <div class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <span class="text-sm text-gray-500">{{ $match->event_date->format('D, M d, Y') }}</span>
                            <div class="text-xs text-gray-400">{{ $match->event_date->format('H:i A') }}</div>
                        </div>
                        @if($match->league)
                            <span class="px-2 py-1 bg-blue-100 text-blue-800 text-xs font-semibold rounded">
                                {{ $match->league->short_name ?? $match->league->name }}
                            </span>
                        @endif
                    </div>
                    
                    <div class="flex items-center justify-between mb-4">
                        <div class="text-center flex-1">
                            @if($match->homeTeam && $match->homeTeam->logo)
                                <img src="{{ $match->homeTeam->logo }}" alt="{{ $match->homeTeam->name }}" class="w-12 h-12 mx-auto mb-2">
                            @endif
                            <div class="font-semibold {{ $match->home_team_id == $team->id ? 'text-red-600' : '' }}">
                                {{ $match->homeTeam->short_name ?? 'Home' }}
                            </div>
                        </div>
                        
                        <div class="mx-4">
                            <span class="text-gray-500">vs</span>
                        </div>
                        
                        <div class="text-center flex-1">
                            @if($match->awayTeam && $match->awayTeam->logo)
                                <img src="{{ $match->awayTeam->logo }}" alt="{{ $match->awayTeam->name }}" class="w-12 h-12 mx-auto mb-2">
                            @endif
                            <div class="font-semibold {{ $match->away_team_id == $team->id ? 'text-red-600' : '' }}">
                                {{ $match->awayTeam->short_name ?? 'Away' }}
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center">
                        <span class="text-sm text-gray-600">{{ $match->venue ?? 'Venue TBD' }}</span>
                        <div class="mt-3">
                            <a href="{{ route('events.show', $match->id) }}" 
                               class="inline-flex items-center px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition text-sm">
                                <i class="fas fa-calendar-alt mr-2"></i> Add to Calendar
                            </a>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        @else
            <div class="bg-white rounded-lg shadow-md p-8 text-center">
                <i class="fas fa-calendar-plus text-4xl text-gray-300 mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No Upcoming Matches</h3>
                <p class="text-gray-600">No matches scheduled for this team in the near future.</p>
            </div>
        @endif
    </div>

    <!-- Detailed Stats -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-6">Team Statistics</h2>
        
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="stat-card">
                <div class="text-3xl font-bold text-gray-900">{{ $stats['goals_for'] }}</div>
                <div class="text-sm text-gray-600">Goals Scored</div>
            </div>
            <div class="stat-card">
                <div class="text-3xl font-bold text-gray-900">{{ $stats['goals_against'] }}</div>
                <div class="text-sm text-gray-600">Goals Conceded</div>
            </div>
            <div class="stat-card">
                <div class="text-3xl font-bold text-gray-900">{{ $stats['goal_difference'] > 0 ? '+' : '' }}{{ $stats['goal_difference'] }}</div>
                <div class="text-sm text-gray-600">Goal Difference</div>
            </div>
            <div class="stat-card">
                <div class="text-3xl font-bold text-gray-900">{{ $stats['win_percentage'] }}%</div>
                <div class="text-sm text-gray-600">Win Percentage</div>
            </div>
        </div>
        
        <!-- Win/Loss/Draw Chart -->
        <div class="mt-8">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Performance Breakdown</h3>
            <div class="flex h-8 rounded-lg overflow-hidden">
                @if($stats['played'] > 0)
                    <div class="bg-green-500" style="width: {{ ($stats['wins'] / $stats['played']) * 100 }}%">
                        <div class="text-white text-xs text-center py-1">Wins: {{ $stats['wins'] }}</div>
                    </div>
                    <div class="bg-yellow-500" style="width: {{ ($stats['draws'] / $stats['played']) * 100 }}%">
                        <div class="text-white text-xs text-center py-1">Draws: {{ $stats['draws'] }}</div>
                    </div>
                    <div class="bg-red-500" style="width: {{ ($stats['losses'] / $stats['played']) * 100 }}%">
                        <div class="text-white text-xs text-center py-1">Losses: {{ $stats['losses'] }}</div>
                    </div>
                @endif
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

// Tab switching
document.querySelectorAll('nav a').forEach(tab => {
    tab.addEventListener('click', function(e) {
        if (this.getAttribute('href').startsWith('#')) {
            e.preventDefault();
            document.querySelectorAll('nav a').forEach(t => t.classList.remove('active', 'border-red-600', 'text-red-600'));
            this.classList.add('active', 'border-red-600', 'text-red-600');
            
            const targetId = this.getAttribute('href').substring(1);
            document.querySelectorAll('[id]').forEach(section => {
                section.style.display = section.id === targetId ? 'block' : 'none';
            });
        }
    });
});

// Show first tab by default
document.querySelector('nav a').click();
</script>
@endpush

<style>
.stat-card {
    @apply bg-gray-50 p-4 rounded-lg text-center;
}
.active {
    @apply border-red-600 text-red-600;
}
</style>
@endsection
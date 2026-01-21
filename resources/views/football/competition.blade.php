@extends('layouts.app')

@section('title', ($competition['name'] ?? 'Football Competition') . ' - Sports Network')

@section('breadcrumbs')
    <li><a href="{{ route('football.index') }}" class="text-red-600 hover:text-red-800">Football</a></li>
    <li><i class="fas fa-chevron-right text-gray-400 text-xs"></i></li>
    <li class="text-gray-600">{{ $competition['name'] ?? 'Competition' }}</li>
@endsection

@section('content')
<div class="container mx-auto px-4 py-8">
    <!-- Competition Header -->
    <div class="bg-gradient-to-r from-gray-800 to-gray-900 rounded-xl p-6 text-white mb-8">
        <div class="flex items-center space-x-4">
            @if(isset($competition['emblem']))
            <img src="{{ $competition['emblem'] }}" alt="{{ $competition['name'] }}" class="h-20 w-20">
            @endif
            <div>
                <h1 class="text-3xl font-bold">{{ $competition['name'] ?? 'Football Competition' }}</h1>
                <p class="text-gray-300">{{ $competition['area']['name'] ?? '' }}</p>
                <div class="flex space-x-4 mt-2">
                    @if(isset($competition['currentSeason']))
                    <span class="text-sm bg-white/20 px-3 py-1 rounded-full">
                        <i class="fas fa-calendar mr-1"></i>
                        Season: {{ substr($competition['currentSeason']['startDate'] ?? '', 0, 4) }}-{{ substr($competition['currentSeason']['endDate'] ?? '', 0, 4) }}
                    </span>
                    @endif
                    <span class="text-sm bg-white/20 px-3 py-1 rounded-full">
                        <i class="fas fa-futbol mr-1"></i>
                        Matchday: {{ $competition['currentSeason']['currentMatchday'] ?? '?' }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="mb-8">
        <div class="border-b border-gray-200">
            <nav class="-mb-px flex space-x-8 overflow-x-auto">
                <a href="#standings" 
                   class="border-b-2 border-blue-500 text-blue-600 px-1 py-4 font-medium whitespace-nowrap">
                    <i class="fas fa-list-ol mr-2"></i>Standings
                </a>
                <a href="#matches" 
                   class="border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 px-1 py-4 font-medium whitespace-nowrap">
                    <i class="fas fa-calendar mr-2"></i>Matches
                </a>
                <a href="#scorers" 
                   class="border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 px-1 py-4 font-medium whitespace-nowrap">
                    <i class="fas fa-futbol mr-2"></i>Top Scorers
                </a>
            </nav>
        </div>
    </div>

    <!-- Standings -->
    <div id="standings" class="mb-12">
        <h2 class="text-2xl font-bold text-gray-800 mb-4">Standings</h2>
        
        @if(!empty($standings) && isset($standings['standings']) && is_array($standings['standings']) && count($standings['standings']) > 0)
            @foreach($standings['standings'] as $standing)
            <div class="bg-white rounded-lg shadow overflow-hidden mb-6">
                <div class="bg-gray-50 px-6 py-3">
                    <h3 class="font-medium text-gray-700">{{ $standing['type'] ?? 'Table' }}</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pos</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Team</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">P</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">W</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">D</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">L</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">GD</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pts</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($standing['table'] ?? [] as $team)
                            <tr class="@if($team['position'] <= 4) bg-green-50 @elseif($team['position'] >= 18) bg-red-50 @endif hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    {{ $team['position'] ?? '' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <img src="{{ $team['team']['crest'] ?? 'https://via.placeholder.com/24' }}" 
                                             alt="{{ $team['team']['name'] ?? '' }}" 
                                             class="h-6 w-6 mr-3">
                                        <span class="font-medium">{{ $team['team']['shortName'] ?? $team['team']['name'] ?? 'Unknown' }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $team['playedGames'] ?? 0 }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $team['won'] ?? 0 }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $team['draw'] ?? 0 }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $team['lost'] ?? 0 }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $team['goalDifference'] ?? 0 }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900">
                                    {{ $team['points'] ?? 0 }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endforeach
        @else
        <div class="bg-white rounded-lg shadow p-8 text-center">
            <i class="fas fa-chart-line text-gray-300 text-4xl mb-4"></i>
            <h3 class="text-lg font-medium text-gray-700 mb-2">Standings not available</h3>
            <p class="text-gray-500">Standings data is not available for this competition.</p>
        </div>
        @endif
    </div>

    <!-- Recent Matches -->
    <div id="matches" class="mb-12">
        <h2 class="text-2xl font-bold text-gray-800 mb-4">Recent Matches</h2>
        
        @if(!empty($matches) && is_array($matches) && count($matches) > 0)
        <div class="space-y-4">
            @foreach($matches as $match)
            <div class="bg-white rounded-lg shadow hover:shadow-md transition overflow-hidden">
                <div class="md:flex">
                    <div class="bg-gray-800 text-white p-4 md:w-32 text-center flex flex-col justify-center">
                        <div class="text-sm">{{ isset($match['utcDate']) ? date('M d, Y', strtotime($match['utcDate'])) : 'TBD' }}</div>
                        <div class="text-lg font-bold">{{ isset($match['utcDate']) ? date('H:i', strtotime($match['utcDate'])) : 'TBD' }}</div>
                        <div class="mt-2">
                            <span class="inline-block px-2 py-1 text-xs 
                                @if(isset($match['status']) && $match['status'] == 'LIVE') bg-red-600
                                @elseif(isset($match['status']) && $match['status'] == 'FINISHED') bg-green-600
                                @else bg-blue-600 @endif rounded">
                                {{ $match['status'] ?? 'SCHEDULED' }}
                            </span>
                        </div>
                    </div>
                    
                    <div class="flex-1 p-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center flex-1">
                                <img src="{{ $match['homeTeam']['crest'] ?? 'https://via.placeholder.com/40' }}" 
                                     alt="{{ $match['homeTeam']['name'] ?? 'Home Team' }}" class="h-10 w-10 mr-3">
                                <div>
                                    <div class="font-bold">{{ $match['homeTeam']['shortName'] ?? $match['homeTeam']['name'] ?? 'Home' }}</div>
                                </div>
                            </div>
                            
                            <div class="text-center mx-4">
                                @if(isset($match['status']) && $match['status'] == 'SCHEDULED')
                                <div class="text-gray-500">VS</div>
                                @else
                                <div class="text-2xl font-bold">
                                    {{ $match['score']['fullTime']['home'] ?? '0' }} - {{ $match['score']['fullTime']['away'] ?? '0' }}
                                </div>
                                @endif
                            </div>
                            
                            <div class="flex items-center flex-1 justify-end">
                                <div class="text-right mr-3">
                                    <div class="font-bold">{{ $match['awayTeam']['shortName'] ?? $match['awayTeam']['name'] ?? 'Away' }}</div>
                                </div>
                                <img src="{{ $match['awayTeam']['crest'] ?? 'https://via.placeholder.com/40' }}" 
                                     alt="{{ $match['awayTeam']['name'] ?? 'Away Team' }}" class="h-10 w-10">
                            </div>
                        </div>
                        
                        <div class="border-t pt-2 mt-2">
                            <div class="text-sm text-gray-600">
                                Matchday: {{ $match['matchday'] ?? '?' }} | 
                                Venue: {{ $match['venue'] ?? 'Unknown' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="bg-white rounded-lg shadow p-8 text-center">
            <i class="fas fa-calendar-times text-gray-300 text-4xl mb-4"></i>
            <h3 class="text-lg font-medium text-gray-700 mb-2">No matches available</h3>
            <p class="text-gray-500">No match data is available for this competition.</p>
        </div>
        @endif
    </div>

    <!-- Top Scorers -->
    @if(!empty($scorers) && is_array($scorers) && count($scorers) > 0)
    <div id="scorers" class="mb-12">
        <h2 class="text-2xl font-bold text-gray-800 mb-4">Top Scorers</h2>
        
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Player</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Team</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Goals</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Assists</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Penalties</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($scorers as $scorer)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        <div class="h-10 w-10 rounded-full bg-gray-200 flex items-center justify-center">
                                            <span class="font-bold">{{ substr($scorer['player']['name'] ?? '?', 0, 1) }}</span>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">{{ $scorer['player']['name'] ?? 'Unknown' }}</div>
                                        <div class="text-sm text-gray-500">{{ $scorer['player']['nationality'] ?? '' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <img src="{{ $scorer['team']['crest'] ?? $scorer['team']['logo'] ?? 'https://via.placeholder.com/24' }}" 
                                         alt="{{ $scorer['team']['name'] ?? 'Team' }}" class="h-6 w-6 mr-2">
                                    <span class="text-sm text-gray-900">{{ $scorer['team']['shortName'] ?? $scorer['team']['name'] ?? 'Unknown' }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-lg font-bold text-gray-900">{{ $scorer['goals'] ?? 0 }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-lg font-bold text-gray-900">{{ $scorer['assists'] ?? 0 }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ $scorer['penalties'] ?? 0 }}</div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @else
    <div id="scorers" class="mb-12">
        <div class="bg-white rounded-lg shadow p-8 text-center">
            <i class="fas fa-user-slash text-gray-300 text-4xl mb-4"></i>
            <h3 class="text-lg font-medium text-gray-700 mb-2">Top scorers not available</h3>
            <p class="text-gray-500">Top scorer data is not available for this competition.</p>
        </div>
    </div>
    @endif
</div>

@push('scripts')
<script>
// Tab switching
document.addEventListener('DOMContentLoaded', function() {
    const navLinks = document.querySelectorAll('nav a');
    const sections = ['standings', 'matches', 'scorers'];
    
    // Function to show a specific section
    function showSection(sectionId) {
        sections.forEach(section => {
            const element = document.getElementById(section);
            if (element) {
                if (section === sectionId) {
                    element.style.display = 'block';
                } else {
                    element.style.display = 'none';
                }
            }
        });
        
        // Update active tab
        navLinks.forEach(link => {
            link.classList.remove('border-blue-500', 'text-blue-600');
            link.classList.add('border-transparent', 'text-gray-500');
            
            if (link.getAttribute('href') === `#${sectionId}`) {
                link.classList.remove('border-transparent', 'text-gray-500');
                link.classList.add('border-blue-500', 'text-blue-600');
            }
        });
    }
    
    // Add click event listeners to navigation links
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            const targetId = this.getAttribute('href').substring(1);
            showSection(targetId);
            
            // Update URL hash without scrolling
            history.pushState(null, null, `#${targetId}`);
        });
    });
    
    // Check URL hash on page load
    const hash = window.location.hash.substring(1);
    if (sections.includes(hash)) {
        showSection(hash);
    } else {
        // Show standings by default
        showSection('standings');
    }
    
    // Handle browser back/forward buttons
    window.addEventListener('popstate', function() {
        const hash = window.location.hash.substring(1);
        if (sections.includes(hash)) {
            showSection(hash);
        } else {
            showSection('standings');
        }
    });
});
</script>
@endpush
@endsection
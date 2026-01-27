@extends('layouts.app')

@section('title', $team->name . ' Matches')

@section('content')
<div class="container mx-auto px-4 py-6">
    <!-- Breadcrumb -->
    <div class="mb-6">
        <nav class="flex" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-1 md:space-x-3">
                <li class="inline-flex items-center">
                    <a href="{{ route('teams.index') }}" class="inline-flex items-center text-sm font-medium text-gray-700 hover:text-red-600">
                        <i class="fas fa-home mr-2"></i>
                        Teams
                    </a>
                </li>
                <li>
                    <div class="flex items-center">
                        <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
                        <a href="{{ route('teams.show', $team->id) }}" class="ml-1 text-sm font-medium text-gray-700 hover:text-red-600 md:ml-2">
                            {{ $team->name }}
                        </a>
                    </div>
                </li>
                <li aria-current="page">
                    <div class="flex items-center">
                        <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
                        <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">Matches</span>
                    </div>
                </li>
            </ol>
        </nav>
    </div>

    <!-- Team Header -->
    <div class="flex items-center gap-4 mb-6">
        @if($team->logo)
        <div class="w-20 h-20 rounded-full bg-white p-1 shadow">
            <img src="{{ asset('storage/' . $team->logo) }}" alt="{{ $team->name }}" class="w-full h-full rounded-full object-contain">
        </div>
        @else
        <div class="w-20 h-20 rounded-full bg-gradient-to-br from-red-100 to-red-200 p-1 shadow flex items-center justify-center">
            <i class="fas fa-users text-red-600 text-3xl"></i>
        </div>
        @endif
        <div>
            <h1 class="text-3xl font-bold text-gray-800">{{ $team->name }} Matches</h1>
        </div>
    </div>

    <!-- Match Tabs -->
    <div class="mb-6 border-b border-gray-200">
        <ul class="flex flex-wrap -mb-px text-sm font-medium text-center" role="tablist">
            <li class="mr-2" role="presentation">
                <button class="inline-block p-4 border-b-2 rounded-t-lg {{ request('type', 'upcoming') == 'upcoming' ? 'border-red-600 text-red-600' : 'border-transparent hover:text-gray-600 hover:border-gray-300' }}"
                        onclick="showTab('upcoming')">
                    Upcoming Matches
                </button>
            </li>
            <li class="mr-2" role="presentation">
                <button class="inline-block p-4 border-b-2 rounded-t-lg {{ request('type') == 'past' ? 'border-red-600 text-red-600' : 'border-transparent hover:text-gray-600 hover:border-gray-300' }}"
                        onclick="showTab('past')">
                    Past Matches
                </button>
            </li>
        </ul>
    </div>

    <!-- Upcoming Matches Tab -->
    <div id="upcomingTab" class="tab-content {{ request('type', 'upcoming') == 'upcoming' ? 'block' : 'hidden' }}">
        @if($upcomingMatches->count() > 0)
        <div class="space-y-4">
            @foreach($upcomingMatches as $match)
            <div class="bg-white rounded-lg shadow-sm hover:shadow-md transition-all duration-300 border border-gray-100 p-6">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <!-- Home Team -->
                    <div class="flex-1 flex items-center justify-end gap-4">
                        <div class="text-right">
                            <h3 class="text-lg font-bold text-gray-800">{{ $match->homeTeam->name ?? 'TBA' }}</h3>
                            @if($match->homeTeam && $match->homeTeam->city)
                            <p class="text-sm text-gray-600">{{ $match->homeTeam->city }}</p>
                            @endif
                        </div>
                        @if($match->homeTeam && $match->homeTeam->logo)
                        <div class="w-16 h-16 rounded-full bg-white p-1 shadow">
                            <img src="{{ asset('storage/' . $match->homeTeam->logo) }}" alt="{{ $match->homeTeam->name }}" class="w-full h-full rounded-full object-contain">
                        </div>
                        @else
                        <div class="w-16 h-16 rounded-full bg-gray-100 p-1 shadow flex items-center justify-center">
                            <i class="fas fa-users text-gray-400 text-2xl"></i>
                        </div>
                        @endif
                    </div>

                    <!-- Match Info -->
                    <div class="text-center">
                        <div class="mb-2">
                            <span class="bg-red-100 text-red-700 text-xs font-medium px-3 py-1 rounded-full">
                                {{ \Carbon\Carbon::parse($match->event_date)->format('M d, Y') }}
                            </span>
                        </div>
                        <div class="text-2xl font-bold mb-1">
                            {{ \Carbon\Carbon::parse($match->event_date)->format('H:i') }}
                        </div>
                        @if($match->league)
                        <div class="text-sm text-gray-600">
                            {{ $match->league->name }}
                        </div>
                        @endif
                        @if($match->venue)
                        <div class="text-sm text-gray-500">
                            <i class="fas fa-map-marker-alt mr-1"></i>
                            {{ $match->venue }}
                        </div>
                        @endif
                    </div>

                    <!-- Away Team -->
                    <div class="flex-1 flex items-center gap-4">
                        @if($match->awayTeam && $match->awayTeam->logo)
                        <div class="w-16 h-16 rounded-full bg-white p-1 shadow">
                            <img src="{{ asset('storage/' . $match->awayTeam->logo) }}" alt="{{ $match->awayTeam->name }}" class="w-full h-full rounded-full object-contain">
                        </div>
                        @else
                        <div class="w-16 h-16 rounded-full bg-gray-100 p-1 shadow flex items-center justify-center">
                            <i class="fas fa-users text-gray-400 text-2xl"></i>
                        </div>
                        @endif
                        <div class="text-left">
                            <h3 class="text-lg font-bold text-gray-800">{{ $match->awayTeam->name ?? 'TBA' }}</h3>
                            @if($match->awayTeam && $match->awayTeam->city)
                            <p class="text-sm text-gray-600">{{ $match->awayTeam->city }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="bg-white rounded-xl shadow-sm p-12 text-center">
            <div class="max-w-md mx-auto">
                <div class="w-20 h-20 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-6">
                    <i class="fas fa-calendar-times text-gray-400 text-3xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800 mb-3">No Upcoming Matches</h3>
                <p class="text-gray-600 mb-6">
                    There are no scheduled matches for this team.
                </p>
            </div>
        </div>
        @endif
    </div>

    <!-- Past Matches Tab -->
    <div id="pastTab" class="tab-content {{ request('type') == 'past' ? 'block' : 'hidden' }}">
        @if($pastMatches->count() > 0)
        <div class="space-y-4">
            @foreach($pastMatches as $match)
            <div class="bg-white rounded-lg shadow-sm hover:shadow-md transition-all duration-300 border border-gray-100 p-6">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <!-- Home Team -->
                    <div class="flex-1 flex items-center justify-end gap-4">
                        <div class="text-right">
                            <h3 class="text-lg font-bold text-gray-800">{{ $match->homeTeam->name ?? 'Unknown' }}</h3>
                            @if($match->homeTeam && $match->homeTeam->city)
                            <p class="text-sm text-gray-600">{{ $match->homeTeam->city }}</p>
                            @endif
                        </div>
                        @if($match->homeTeam && $match->homeTeam->logo)
                        <div class="w-16 h-16 rounded-full bg-white p-1 shadow">
                            <img src="{{ asset('storage/' . $match->homeTeam->logo) }}" alt="{{ $match->homeTeam->name }}" class="w-full h-full rounded-full object-contain">
                        </div>
                        @else
                        <div class="w-16 h-16 rounded-full bg-gray-100 p-1 shadow flex items-center justify-center">
                            <i class="fas fa-users text-gray-400 text-2xl"></i>
                        </div>
                        @endif
                    </div>

                    <!-- Match Result -->
                    <div class="text-center">
                        <div class="mb-2">
                            <span class="bg-gray-100 text-gray-700 text-xs font-medium px-3 py-1 rounded-full">
                                {{ \Carbon\Carbon::parse($match->event_date)->format('M d, Y') }}
                            </span>
                        </div>
                        <div class="text-3xl font-bold mb-2">
                            {{ $match->home_team_score ?? 0 }} - {{ $match->away_team_score ?? 0 }}
                        </div>
                        @if($match->match_minute)
                        <div class="text-sm font-medium text-gray-600 mb-1">
                            {{ $match->match_minute }}
                        </div>
                        @endif
                        @if($match->league)
                        <div class="text-sm text-gray-600">
                            {{ $match->league->name }}
                        </div>
                        @endif
                        @if($match->venue)
                        <div class="text-sm text-gray-500">
                            <i class="fas fa-map-marker-alt mr-1"></i>
                            {{ $match->venue }}
                        </div>
                        @endif
                    </div>

                    <!-- Away Team -->
                    <div class="flex-1 flex items-center gap-4">
                        @if($match->awayTeam && $match->awayTeam->logo)
                        <div class="w-16 h-16 rounded-full bg-white p-1 shadow">
                            <img src="{{ asset('storage/' . $match->awayTeam->logo) }}" alt="{{ $match->awayTeam->name }}" class="w-full h-full rounded-full object-contain">
                        </div>
                        @else
                        <div class="w-16 h-16 rounded-full bg-gray-100 p-1 shadow flex items-center justify-center">
                            <i class="fas fa-users text-gray-400 text-2xl"></i>
                        </div>
                        @endif
                        <div class="text-left">
                            <h3 class="text-lg font-bold text-gray-800">{{ $match->awayTeam->name ?? 'Unknown' }}</h3>
                            @if($match->awayTeam && $match->awayTeam->city)
                            <p class="text-sm text-gray-600">{{ $match->awayTeam->city }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="bg-white rounded-xl shadow-sm p-12 text-center">
            <div class="max-w-md mx-auto">
                <div class="w-20 h-20 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-6">
                    <i class="fas fa-history text-gray-400 text-3xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800 mb-3">No Past Matches</h3>
                <p class="text-gray-600 mb-6">
                    There are no recorded past matches for this team.
                </p>
            </div>
        </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
function showTab(tabName) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.add('hidden');
    });
    
    // Show selected tab
    document.getElementById(tabName + 'Tab').classList.remove('hidden');
    
    // Update URL without reloading
    const url = new URL(window.location);
    if (tabName === 'upcoming') {
        url.searchParams.delete('type');
    } else {
        url.searchParams.set('type', tabName);
    }
    window.history.pushState({}, '', url);
}

// Initialize tab based on URL parameter
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const type = urlParams.get('type') || 'upcoming';
    showTab(type);
});
</script>
@endpush
@endsection
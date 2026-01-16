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
                            {{ $team->city }}
                        </span>
                        <span class="flex items-center">
                            <i class="fas fa-trophy mr-2"></i>
                            {{ $team->league->name }}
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
                <div class="text-4xl font-bold">{{ $team->players->count() }}</div>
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
                    <div class="text-2xl font-bold">{{ $team->homeEvents->count() + $team->awayEvents->count() }}</div>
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
                    <div class="text-2xl font-bold">{{ $team->homeEvents->where('status', 'finished')->where('home_team_score', '>', 'away_team_score')->count() + $team->awayEvents->where('status', 'finished')->where('away_team_score', '>', 'home_team_score')->count() }}</div>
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
                    <div class="text-2xl font-bold">{{ $team->stadium }}</div>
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
                    <h2 class="text-xl font-bold text-gray-800">Team Players</h2>
                </div>
                <div class="p-6">
                    @if($team->players->count() > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($team->players as $player)
                        <div class="flex items-center p-4 border rounded-lg hover:border-red-300 transition">
                            <div class="w-12 h-12 rounded-full bg-gray-200 flex items-center justify-center">
                                <div class="text-lg font-bold text-gray-700">{{ $player->jersey_number }}</div>
                            </div>
                            <div class="ml-4 flex-1">
                                <div class="font-bold text-gray-800">{{ $player->first_name }} {{ $player->last_name }}</div>
                                <div class="text-sm text-gray-600">{{ $player->position }}</div>
                                <div class="text-xs text-gray-500 mt-1">
                                    {{ $player->nationality }} • {{ $player->date_of_birth->age }} years
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-sm text-gray-600">#{{ $player->jersey_number }}</div>
                                <div class="text-xs text-gray-500">{{ $player->height ? $player->height . 'cm' : '' }}</div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @else
                    <div class="text-center py-8">
                        <div class="w-16 h-16 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-4">
                            <i class="fas fa-user-alt text-gray-400 text-xl"></i>
                        </div>
                        <p class="text-gray-600">No players in this team yet.</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Team Info -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="font-bold text-gray-800 mb-4">Team Information</h3>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Full Name:</span>
                        <span class="font-medium">{{ $team->name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Short Name:</span>
                        <span class="font-medium">{{ $team->short_name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">City:</span>
                        <span class="font-medium">{{ $team->city }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">League:</span>
                        <span class="font-medium">{{ $team->league->name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Stadium:</span>
                        <span class="font-medium">{{ $team->stadium }}</span>
                    </div>
                    @if($team->founded_year)
                    <div class="flex justify-between">
                        <span class="text-gray-600">Founded:</span>
                        <span class="font-medium">{{ $team->founded_year }}</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Recent Matches -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="font-bold text-gray-800 mb-4">Recent Matches</h3>
                <div class="space-y-3">
                    @php
                        $recentMatches = $team->homeEvents->merge($team->awayEvents)
                            ->sortByDesc('event_date')
                            ->take(3);
                    @endphp
                    
                    @foreach($recentMatches as $match)
                    <div class="border-l-4 {{ $match->home_team_id == $team->id ? 'border-red-500' : 'border-blue-500' }} pl-4 py-2">
                        <div class="text-sm font-medium">
                            {{ $match->homeTeam->short_name }} {{ $match->home_team_score ?? '0' }} - {{ $match->away_team_score ?? '0' }} {{ $match->awayTeam->short_name }}
                        </div>
                        <div class="text-xs text-gray-500">
                            {{ $match->event_date->format('M d') }} • 
                            <span class="{{ $match->status == 'finished' ? 'text-green-600' : ($match->status == 'live' ? 'text-red-600' : 'text-blue-600') }}">
                                {{ ucfirst($match->status) }}
                            </span>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
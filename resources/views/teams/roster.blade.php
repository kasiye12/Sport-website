@extends('layouts.app')

@section('title', $team->name . ' - Roster')

@section('content')
<div class="container mx-auto px-4 py-8">
    <!-- Back button -->
    <div class="mb-6">
        <a href="{{ route('teams.show', $team->id) }}" 
           class="inline-flex items-center text-red-600 hover:text-red-800 font-medium">
            <i class="fas fa-arrow-left mr-2"></i> Back to Team
        </a>
    </div>
    
    <!-- Header -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between">
            <div class="flex items-center">
                @if($team->logo)
                    <img src="{{ $team->logo }}" alt="{{ $team->name }}" class="w-16 h-16 rounded-full mr-4">
                @else
                    <div class="w-16 h-16 rounded-full bg-gradient-to-br from-gray-200 to-gray-300 flex items-center justify-center mr-4">
                        <i class="fas fa-users text-2xl text-gray-600"></i>
                    </div>
                @endif
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">{{ $team->name }} Roster</h1>
                    <p class="text-gray-600 mt-2">Season {{ date('Y') }}</p>
                </div>
            </div>
            <div class="mt-4 md:mt-0">
                <div class="text-center md:text-right">
                    <div class="text-4xl font-bold text-red-600">{{ count($roster['players']) }}</div>
                    <div class="text-gray-600">Total Players</div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Coaching Staff -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Coaching Staff</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="border rounded-lg p-4 hover:border-red-300 transition">
                <div class="flex items-center">
                    <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center mr-4">
                        <i class="fas fa-user-tie text-blue-600"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900">{{ $roster['coach'] }}</h3>
                        <p class="text-sm text-gray-600">Head Coach</p>
                    </div>
                </div>
            </div>
            <!-- Add more coaching staff here if needed -->
        </div>
    </div>
    
    <!-- Players Grid -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden mb-6">
        <div class="border-b border-gray-200 px-6 py-4">
            <h2 class="text-xl font-bold text-gray-800">Players</h2>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($roster['players'] as $player)
                <div class="border rounded-lg p-4 hover:border-red-300 hover:shadow-sm transition">
                    <div class="flex items-center">
                        <div class="w-12 h-12 rounded-full bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center border mr-4">
                            <div class="text-lg font-bold text-gray-700">{{ $player['number'] }}</div>
                        </div>
                        <div class="flex-1">
                            <h3 class="font-bold text-gray-900">{{ $player['full_name'] }}</h3>
                            <div class="flex items-center mt-1">
                                <span class="inline-block px-2 py-1 text-xs font-semibold rounded mr-2
                                    {{ $player['position'] == 'Goalkeeper' ? 'bg-blue-100 text-blue-800' : 
                                       ($player['position'] == 'Defender' ? 'bg-green-100 text-green-800' : 
                                       ($player['position'] == 'Midfielder' ? 'bg-yellow-100 text-yellow-800' : 
                                       'bg-red-100 text-red-800')) }}">
                                    {{ $player['position'] }}
                                </span>
                                <span class="text-xs text-gray-500">#{{ $player['number'] }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-2 text-sm">
                        <div class="text-gray-600">Nationality:</div>
                        <div class="font-medium">{{ $player['nationality'] }}</div>
                        
                        <div class="text-gray-600">Age:</div>
                        <div class="font-medium">{{ $player['age'] }} years</div>
                        
                        <div class="text-gray-600">Height:</div>
                        <div class="font-medium">{{ $player['height'] }}</div>
                        
                        <div class="text-gray-600">Weight:</div>
                        <div class="font-medium">{{ $player['weight'] }}</div>
                        
                        <div class="text-gray-600">Joined:</div>
                        <div class="font-medium">{{ $player['joined'] }}</div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    
    <!-- Statistics -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Team Statistics</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            @php
                $goalkeepers = collect($roster['players'])->where('position', 'Goalkeeper')->count();
                $defenders = collect($roster['players'])->where('position', 'Defender')->count();
                $midfielders = collect($roster['players'])->where('position', 'Midfielder')->count();
                $forwards = collect($roster['players'])->where('position', 'Forward')->count();
            @endphp
            
            <div class="text-center p-4 bg-gray-50 rounded-lg">
                <div class="text-2xl font-bold text-gray-900">{{ count($roster['players']) }}</div>
                <div class="text-gray-600">Total Players</div>
            </div>
            <div class="text-center p-4 bg-blue-50 rounded-lg">
                <div class="text-2xl font-bold text-blue-600">{{ $goalkeepers }}</div>
                <div class="text-blue-700">Goalkeepers</div>
            </div>
            <div class="text-center p-4 bg-green-50 rounded-lg">
                <div class="text-2xl font-bold text-green-600">{{ $defenders }}</div>
                <div class="text-green-700">Defenders</div>
            </div>
            <div class="text-center p-4 bg-yellow-50 rounded-lg">
                <div class="text-2xl font-bold text-yellow-600">{{ $midfielders }}</div>
                <div class="text-yellow-700">Midfielders</div>
            </div>
            <div class="text-center p-4 bg-red-50 rounded-lg">
                <div class="text-2xl font-bold text-red-600">{{ $forwards }}</div>
                <div class="text-red-700">Forwards</div>
            </div>
        </div>
        
        <!-- Position Distribution Chart -->
        <div class="mt-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Position Distribution</h3>
            <div class="flex h-8 rounded-lg overflow-hidden">
                @php
                    $totalPlayers = count($roster['players']);
                @endphp
                @if($totalPlayers > 0)
                    <div class="bg-blue-500" style="width: {{ ($goalkeepers / $totalPlayers) * 100 }}%">
                        <div class="text-white text-xs text-center py-1">GK: {{ $goalkeepers }}</div>
                    </div>
                    <div class="bg-green-500" style="width: {{ ($defenders / $totalPlayers) * 100 }}%">
                        <div class="text-white text-xs text-center py-1">DEF: {{ $defenders }}</div>
                    </div>
                    <div class="bg-yellow-500" style="width: {{ ($midfielders / $totalPlayers) * 100 }}%">
                        <div class="text-white text-xs text-center py-1">MID: {{ $midfielders }}</div>
                    </div>
                    <div class="bg-red-500" style="width: {{ ($forwards / $totalPlayers) * 100 }}%">
                        <div class="text-white text-xs text-center py-1">FWD: {{ $forwards }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
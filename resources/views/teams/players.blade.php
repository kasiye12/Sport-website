@extends('layouts.app')

@section('title', $team->name . ' Players')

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
                        <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">Players</span>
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
            <h1 class="text-3xl font-bold text-gray-800">{{ $team->name }} Players</h1>
            <p class="text-gray-600">{{ $players->count() }} players</p>
        </div>
    </div>

    <!-- Players Grid -->
    @if($players->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            @foreach($players as $player)
            <div class="bg-white rounded-lg shadow-sm hover:shadow-md transition-all duration-300 border border-gray-100 overflow-hidden">
                <!-- Player Header -->
                <div class="relative h-32 bg-gradient-to-r from-gray-50 to-gray-100">
                    @if($player->photo)
                    <div class="absolute -bottom-8 left-1/2 transform -translate-x-1/2">
                        <div class="w-20 h-20 rounded-full bg-white p-1 shadow">
                            <img src="{{ asset('storage/' . $player->photo) }}" alt="{{ $player->name }}" class="w-full h-full rounded-full object-cover">
                        </div>
                    </div>
                    @else
                    <div class="absolute -bottom-8 left-1/2 transform -translate-x-1/2">
                        <div class="w-20 h-20 rounded-full bg-gradient-to-br from-blue-100 to-blue-200 p-1 shadow flex items-center justify-center">
                            <i class="fas fa-user text-blue-600 text-3xl"></i>
                        </div>
                    </div>
                    @endif
                </div>
                
                <!-- Player Content -->
                <div class="pt-12 pb-4 px-4 text-center">
                    <!-- Player Name -->
                    <h3 class="text-lg font-bold text-gray-800 mb-1">{{ $player->first_name }} {{ $player->last_name }}</h3>
                    
                    <!-- Position and Number -->
                    <div class="flex items-center justify-center gap-2 mb-3">
                        @if($player->position)
                        <span class="bg-red-100 text-red-700 text-xs font-medium px-2 py-1 rounded">
                            {{ $player->position }}
                        </span>
                        @endif
                        @if($player->jersey_number)
                        <span class="bg-gray-100 text-gray-700 text-xs font-medium px-2 py-1 rounded">
                            #{{ $player->jersey_number }}
                        </span>
                        @endif
                    </div>
                    
                    <!-- Player Info -->
                    <div class="space-y-2 text-sm text-gray-600">
                        @if($player->nationality)
                        <div class="flex items-center justify-center">
                            <i class="fas fa-flag mr-2 text-gray-400"></i>
                            <span>{{ $player->nationality }}</span>
                        </div>
                        @endif
                        @if($player->date_of_birth)
                        <div class="flex items-center justify-center">
                            <i class="fas fa-birthday-cake mr-2 text-gray-400"></i>
                            <span>{{ \Carbon\Carbon::parse($player->date_of_birth)->age }} years</span>
                        </div>
                        @endif
                        @if($player->height || $player->weight)
                        <div class="flex items-center justify-center">
                            <i class="fas fa-ruler mr-2 text-gray-400"></i>
                            <span>
                                @if($player->height){{ $player->height }} cm @endif
                                @if($player->height && $player->weight) • @endif
                                @if($player->weight){{ $player->weight }} kg @endif
                            </span>
                        </div>
                        @endif
                    </div>
                </div>
                
                <!-- View Button -->
                <div class="border-t border-gray-100 p-4 bg-gray-50">
                    @if($player->id)
                    <a href="#" 
                       class="block text-center bg-red-600 text-white font-medium py-2 px-4 rounded-lg hover:bg-red-700 transition">
                        View Player
                    </a>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    @else
        <!-- Empty State -->
        <div class="bg-white rounded-xl shadow-sm p-12 text-center">
            <div class="max-w-md mx-auto">
                <div class="w-20 h-20 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-6">
                    <i class="fas fa-users text-gray-400 text-3xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800 mb-3">No Players Found</h3>
                <p class="text-gray-600 mb-6">
                    This team has no players registered yet.
                </p>
                <a href="{{ route('teams.show', $team->id) }}" 
                   class="bg-red-600 text-white font-semibold py-2.5 px-6 rounded-lg hover:bg-red-700 transition inline-flex items-center gap-2">
                    <i class="fas fa-arrow-left"></i>
                    Back to Team
                </a>
            </div>
        </div>
    @endif
</div>
@endsection
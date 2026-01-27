@extends('layouts.app')

@section('title', $team->name . ' Statistics')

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
                        <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">Statistics</span>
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
            <h1 class="text-3xl font-bold text-gray-800">{{ $team->name }} Statistics</h1>
            <p class="text-gray-600">Performance overview and team stats</p>
        </div>
    </div>

    @if($stats)
    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 mb-8">
        <div class="bg-gradient-to-r from-blue-500 to-cyan-500 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Total Matches</p>
                    <p class="text-3xl font-bold mt-1">{{ $stats['total_matches'] }}</p>
                </div>
                <i class="fas fa-futbol text-3xl opacity-80"></i>
            </div>
        </div>
        
        <div class="bg-gradient-to-r from-green-500 to-emerald-500 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Wins</p>
                    <p class="text-3xl font-bold mt-1">{{ $stats['wins'] }}</p>
                </div>
                <i class="fas fa-trophy text-3xl opacity-80"></i>
            </div>
        </div>
        
        <div class="bg-gradient-to-r from-yellow-500 to-orange-500 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Draws</p>
                    <p class="text-3xl font-bold mt-1">{{ $stats['draws'] }}</p>
                </div>
                <i class="fas fa-handshake text-3xl opacity-80"></i>
            </div>
        </div>
        
        <div class="bg-gradient-to-r from-red-500 to-pink-500 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Losses</p>
                    <p class="text-3xl font-bold mt-1">{{ $stats['losses'] }}</p>
                </div>
                <i class="fas fa-times-circle text-3xl opacity-80"></i>
            </div>
        </div>
    </div>

    <!-- Detailed Statistics -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Goals Statistics -->
        <div class="bg-white rounded-xl shadow-sm p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4">Goals Statistics</h2>
            <div class="space-y-4">
                <div>
                    <div class="flex justify-between mb-1">
                        <span class="text-gray-700">Goals For</span>
                        <span class="font-bold text-gray-800">{{ $stats['goals_for'] }}</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2.5">
                        <div class="bg-green-500 h-2.5 rounded-full" style="width: {{ min(100, ($stats['goals_for'] / max(1, $stats['goals_for'] + $stats['goals_against'])) * 100) }}%"></div>
                    </div>
                </div>
                <div>
                    <div class="flex justify-between mb-1">
                        <span class="text-gray-700">Goals Against</span>
                        <span class="font-bold text-gray-800">{{ $stats['goals_against'] }}</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2.5">
                        <div class="bg-red-500 h-2.5 rounded-full" style="width: {{ min(100, ($stats['goals_against'] / max(1, $stats['goals_for'] + $stats['goals_against'])) * 100) }}%"></div>
                    </div>
                </div>
                <div>
                    <div class="flex justify-between mb-1">
                        <span class="text-gray-700">Goal Difference</span>
                        <span class="font-bold {{ $stats['goal_difference'] > 0 ? 'text-green-600' : ($stats['goal_difference'] < 0 ? 'text-red-600' : 'text-gray-800') }}">
                            {{ $stats['goal_difference'] > 0 ? '+' : '' }}{{ $stats['goal_difference'] }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Performance Statistics -->
        <div class="bg-white rounded-xl shadow-sm p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4">Performance</h2>
            <div class="space-y-4">
                <div>
                    <div class="flex justify-between mb-1">
                        <span class="text-gray-700">Win Percentage</span>
                        <span class="font-bold text-gray-800">{{ $stats['win_percentage'] }}%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2.5">
                        <div class="bg-blue-500 h-2.5 rounded-full" style="width: {{ min(100, $stats['win_percentage']) }}%"></div>
                    </div>
                </div>
                <div>
                    <div class="flex justify-between mb-1">
                        <span class="text-gray-700">Clean Sheets</span>
                        <span class="font-bold text-gray-800">{{ $stats['clean_sheets'] ?? 0 }}</span>
                    </div>
                </div>
                <div>
                    <div class="flex justify-between mb-1">
                        <span class="text-gray-700">Avg. Goals per Match</span>
                        <span class="font-bold text-gray-800">
                            @php
                                $avgGoals = $stats['total_matches'] > 0 ? round(($stats['goals_for'] + $stats['goals_against']) / $stats['total_matches'], 2) : 0;
                            @endphp
                            {{ $avgGoals }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Match Results Breakdown -->
    <div class="mt-6 bg-white rounded-xl shadow-sm p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Match Results Breakdown</h2>
        <div class="flex flex-col md:flex-row items-center gap-6">
            <!-- Pie Chart Placeholder -->
            <div class="w-48 h-48 relative">
                <div class="w-full h-full rounded-full bg-gray-100 flex items-center justify-center">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-gray-800">
                            {{ $stats['total_matches'] > 0 ? round(($stats['wins'] / $stats['total_matches']) * 100) : 0 }}%
                        </div>
                        <div class="text-sm text-gray-600">Win Rate</div>
                    </div>
                </div>
            </div>
            
            <!-- Legend -->
            <div class="flex-1">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="w-4 h-4 rounded-full bg-green-500"></div>
                            <span class="text-gray-700">Wins</span>
                        </div>
                        <div class="font-bold text-gray-800">{{ $stats['wins'] }} ({{ $stats['total_matches'] > 0 ? round(($stats['wins'] / $stats['total_matches']) * 100, 1) : 0 }}%)</div>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="w-4 h-4 rounded-full bg-yellow-500"></div>
                            <span class="text-gray-700">Draws</span>
                        </div>
                        <div class="font-bold text-gray-800">{{ $stats['draws'] }} ({{ $stats['total_matches'] > 0 ? round(($stats['draws'] / $stats['total_matches']) * 100, 1) : 0 }}%)</div>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="w-4 h-4 rounded-full bg-red-500"></div>
                            <span class="text-gray-700">Losses</span>
                        </div>
                        <div class="font-bold text-gray-800">{{ $stats['losses'] }} ({{ $stats['total_matches'] > 0 ? round(($stats['losses'] / $stats['total_matches']) * 100, 1) : 0 }}%)</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @else
        <div class="bg-white rounded-xl shadow-sm p-12 text-center">
            <div class="max-w-md mx-auto">
                <div class="w-20 h-20 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-6">
                    <i class="fas fa-chart-bar text-gray-400 text-3xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800 mb-3">No Statistics Available</h3>
                <p class="text-gray-600 mb-6">
                    There are no statistics available for this team yet.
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
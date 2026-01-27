@extends('layouts.app')

@section('title', 'Manage Events - Admin')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Event Management</h1>
            <p class="text-gray-600 mt-1">Manage sports events, matches, and schedules</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('admin.events.create') }}" class="px-4 py-2.5 bg-gradient-to-r from-red-600 to-red-700 text-white rounded-lg hover:from-red-700 hover:to-red-800 transition">
                <i class="fas fa-plus mr-2"></i>Create Event
            </a>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold text-gray-800">{{ $events->total() }}</div>
                    <div class="text-sm text-gray-600">Total Events</div>
                </div>
                <div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center">
                    <i class="fas fa-calendar text-blue-600"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white p-4 rounded-xl border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold text-gray-800">{{ $events->where('status', 'live')->count() }}</div>
                    <div class="text-sm text-gray-600">Live Now</div>
                </div>
                <div class="w-10 h-10 rounded-lg bg-red-100 flex items-center justify-center">
                    <i class="fas fa-play text-red-600"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white p-4 rounded-xl border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold text-gray-800">{{ $events->where('status', 'scheduled')->count() }}</div>
                    <div class="text-sm text-gray-600">Upcoming</div>
                </div>
                <div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center">
                    <i class="fas fa-clock text-green-600"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white p-4 rounded-xl border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold text-gray-800">{{ $events->where('status', 'finished')->count() }}</div>
                    <div class="text-sm text-gray-600">Completed</div>
                </div>
                <div class="w-10 h-10 rounded-lg bg-purple-100 flex items-center justify-center">
                    <i class="fas fa-check-circle text-purple-600"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <form method="GET" action="{{ route('admin.events.index') }}" class="flex flex-col md:flex-row md:items-center justify-between space-y-4 md:space-y-0">
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative">
                    <select name="status" onchange="this.form.submit()" class="appearance-none bg-white pl-4 pr-10 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition">
                        <option value="all" {{ !request('status') || request('status') == 'all' ? 'selected' : '' }}>All Status</option>
                        <option value="scheduled" {{ request('status') == 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                        <option value="live" {{ request('status') == 'live' ? 'selected' : '' }}>Live</option>
                        <option value="finished" {{ request('status') == 'finished' ? 'selected' : '' }}>Finished</option>
                        <option value="postponed" {{ request('status') == 'postponed' ? 'selected' : '' }}>Postponed</option>
                        <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                        <i class="fas fa-chevron-down text-gray-400"></i>
                    </div>
                </div>
                
                <div class="relative">
                    <select name="league" onchange="this.form.submit()" class="appearance-none bg-white pl-4 pr-10 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition">
                        <option value="all" {{ !request('league') || request('league') == 'all' ? 'selected' : '' }}>All Leagues</option>
                        @foreach($leagues as $league)
                        <option value="{{ $league->id }}" {{ request('league') == $league->id ? 'selected' : '' }}>
                            {{ $league->name }}
                        </option>
                        @endforeach
                    </select>
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                        <i class="fas fa-chevron-down text-gray-400"></i>
                    </div>
                </div>
                
                <div class="relative">
                    <input type="date" 
                           name="date" 
                           value="{{ request('date') }}"
                           onchange="this.form.submit()"
                           class="pl-4 pr-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition">
                </div>
            </div>
            
            <div class="flex items-center space-x-2">
                <a href="{{ route('admin.events.index') }}" class="px-4 py-2.5 text-gray-700 hover:text-gray-900 hover:bg-gray-100 rounded-lg transition">
                    <i class="fas fa-times mr-2"></i>Clear
                </a>
                <button type="submit" class="px-4 py-2.5 bg-gradient-to-r from-red-600 to-red-700 text-white rounded-lg hover:from-red-700 hover:to-red-800 transition">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Events Table -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Match</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">League</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Date & Time</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Score</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($events as $event)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 h-10 w-10 bg-gray-100 rounded-lg flex items-center justify-center">
                                    @if($event->homeTeam->logo_url ?? $event->homeTeam->logo)
                                    <img src="{{ $event->homeTeam->logo_url ?? $event->homeTeam->logo }}" 
                                         alt="{{ $event->homeTeam->name }}" 
                                         class="h-6 w-6 object-contain">
                                    @else
                                    <i class="fas fa-shield-alt text-gray-400"></i>
                                    @endif
                                </div>
                                <div class="ml-4">
                                    <div class="font-medium text-gray-900">{{ $event->homeTeam->name ?? 'TBD' }}</div>
                                </div>
                            </div>
                            <div class="mt-2 flex items-center">
                                <div class="flex-shrink-0 h-10 w-10 bg-gray-100 rounded-lg flex items-center justify-center">
                                    @if($event->awayTeam->logo_url ?? $event->awayTeam->logo)
                                    <img src="{{ $event->awayTeam->logo_url ?? $event->awayTeam->logo }}" 
                                         alt="{{ $event->awayTeam->name }}" 
                                         class="h-6 w-6 object-contain">
                                    @else
                                    <i class="fas fa-shield-alt text-gray-400"></i>
                                    @endif
                                </div>
                                <div class="ml-4">
                                    <div class="font-medium text-gray-900">{{ $event->awayTeam->name ?? 'TBD' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-5">
                            <div class="text-sm text-gray-900">{{ $event->league->name ?? 'No League' }}</div>
                            <div class="text-sm text-gray-500">{{ $event->venue }}</div>
                        </td>
                        <td class="px-6 py-5">
                            <div class="text-sm text-gray-900">{{ $event->event_date->format('M d, Y') }}</div>
                            <div class="text-sm text-gray-500">{{ $event->event_date->format('h:i A') }}</div>
                        </td>
                        <td class="px-6 py-5">
                            <span class="px-3 py-1.5 text-xs font-medium rounded-full
                                {{ $event->status == 'live' ? 'bg-red-100 text-red-800 border border-red-200' : 
                                   ($event->status == 'finished' ? 'bg-green-100 text-green-800 border border-green-200' : 
                                   ($event->status == 'postponed' ? 'bg-yellow-100 text-yellow-800 border border-yellow-200' : 
                                   ($event->status == 'cancelled' ? 'bg-gray-100 text-gray-800 border border-gray-200' : 
                                   'bg-blue-100 text-blue-800 border border-blue-200'))) }}">
                                {{ ucfirst($event->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-5">
                            @if($event->home_team_score !== null && $event->away_team_score !== null)
                            <div class="text-lg font-bold text-gray-900">
                                {{ $event->home_team_score }} - {{ $event->away_team_score }}
                            </div>
                            @else
                            <div class="text-sm text-gray-500">Not started</div>
                            @endif
                        </td>
                        <td class="px-6 py-5">
                            <div class="flex items-center space-x-2">
                                <a href="{{ route('admin.events.edit', $event->id) }}" 
                                   class="px-3 py-1.5 text-sm bg-blue-50 text-blue-700 hover:bg-blue-100 rounded-lg transition">
                                    <i class="fas fa-edit mr-1"></i> Edit
                                </a>
                                <form action="{{ route('admin.events.delete', $event->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            onclick="return confirm('Are you sure?')"
                                            class="px-3 py-1.5 text-sm bg-red-50 text-red-700 hover:bg-red-100 rounded-lg transition">
                                        <i class="fas fa-trash mr-1"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-16 text-center">
                            <div class="w-20 h-20 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-6">
                                <i class="fas fa-calendar text-gray-400 text-2xl"></i>
                            </div>
                            <h4 class="text-lg font-medium text-gray-800 mb-2">No events found</h4>
                            <p class="text-gray-600 mb-6">Create your first event to get started</p>
                            <a href="{{ route('admin.events.create') }}" class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-red-600 to-red-700 text-white rounded-lg hover:from-red-700 hover:to-red-800 transition">
                                <i class="fas fa-plus mr-2"></i>
                                Create Event
                            </a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        @if($events->hasPages())
        <div class="px-6 py-4 border-t border-gray-200">
            {{ $events->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
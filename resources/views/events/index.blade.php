@extends('layouts.app')

@section('title', 'All Sports Events')

@section('content')
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-800">All Sports Events</h1>
        <p class="text-gray-600">Browse through all scheduled and completed events</p>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow p-4 mb-6">
        <form action="{{ route('events.index') }}" method="GET" class="space-y-4 md:space-y-0 md:flex md:space-x-4">
            <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-1">League</label>
                <select name="league" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                    <option value="">All Leagues</option>
                    @foreach($leagues as $league)
                        <option value="{{ $league->id }}" {{ request('league') == $league->id ? 'selected' : '' }}>
                            {{ $league->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            
            <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select name="status" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                    <option value="">All Status</option>
                    <option value="scheduled" {{ request('status') == 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                    <option value="live" {{ request('status') == 'live' ? 'selected' : '' }}>Live</option>
                    <option value="finished" {{ request('status') == 'finished' ? 'selected' : '' }}>Finished</option>
                </select>
            </div>
            
            <div class="flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-1">Date</label>
                <input type="date" name="date" value="{{ request('date') }}" 
                       class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
            </div>
            
            <div class="flex items-end">
                <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 transition">
                    <i class="fas fa-filter mr-1"></i>Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Events List -->
    <div class="space-y-4">
        @foreach($events as $event)
        <div class="bg-white rounded-lg shadow hover:shadow-md transition overflow-hidden">
            <div class="md:flex">
                <!-- Event Date/Time -->
                <div class="bg-gray-800 text-white p-4 md:w-24 text-center flex flex-col justify-center">
                    <div class="text-sm uppercase">{{ $event->event_date->format('M') }}</div>
                    <div class="text-2xl font-bold">{{ $event->event_date->format('d') }}</div>
                    <div class="text-sm">{{ $event->event_date->format('h:i A') }}</div>
                    <div class="mt-2">
                        @if($event->status == 'live')
                        <span class="inline-block px-2 py-1 text-xs bg-red-600 rounded">LIVE</span>
                        @elseif($event->status == 'finished')
                        <span class="inline-block px-2 py-1 text-xs bg-green-600 rounded">FT</span>
                        @else
                        <span class="inline-block px-2 py-1 text-xs bg-blue-600 rounded">UPCOMING</span>
                        @endif
                    </div>
                </div>
                
                <!-- Teams & Scores -->
                <div class="flex-1 p-4">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center flex-1">
                            <img src="https://via.placeholder.com/40" 
                                 alt="{{ $event->homeTeam->name }}" 
                                 class="h-10 w-10 mr-3">
                            <div>
                                <div class="font-bold">{{ $event->homeTeam->name }}</div>
                                <div class="text-sm text-gray-600">{{ $event->homeTeam->city }}</div>
                            </div>
                        </div>
                        
                        <div class="text-center mx-4">
                            @if($event->status == 'scheduled')
                            <div class="text-gray-500">VS</div>
                            @else
                            <div class="text-2xl font-bold">
                                {{ $event->home_team_score ?? '0' }} - {{ $event->away_team_score ?? '0' }}
                            </div>
                            @endif
                        </div>
                        
                        <div class="flex items-center flex-1 justify-end">
                            <div class="text-right mr-3">
                                <div class="font-bold">{{ $event->awayTeam->name }}</div>
                                <div class="text-sm text-gray-600">{{ $event->awayTeam->city }}</div>
                            </div>
                            <img src="https://via.placeholder.com/40" 
                                 alt="{{ $event->awayTeam->name }}" 
                                 class="h-10 w-10">
                        </div>
                    </div>
                    
                    <div class="border-t pt-2 mt-2">
                        <div class="flex justify-between text-sm text-gray-600">
                            <span><i class="fas fa-trophy mr-1"></i>{{ $event->league->name }}</span>
                            <span><i class="fas fa-map-marker-alt mr-1"></i>{{ $event->venue }}</span>
                            @if($event->broadcast_channel)
                            <span><i class="fas fa-tv mr-1"></i>{{ $event->broadcast_channel }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                
                <!-- Action Button -->
                <div class="bg-gray-50 p-4 flex items-center justify-center">
                    <a href="{{ route('events.show', $event->id) }}" 
                       class="bg-black text-white px-4 py-2 rounded hover:bg-gray-800 transition">
                        <i class="fas fa-eye mr-1"></i>View
                    </a>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <!-- Pagination -->
    @if($events->hasPages())
    <div class="mt-6">
        {{ $events->links() }}
    </div>
    @endif
@endsection
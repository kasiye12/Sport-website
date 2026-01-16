@extends('layouts.app')

@section('title', "Today's Events - Sports Network")

@section('content')
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-800">Today's Events</h1>
        <p class="text-gray-600">{{ now()->format('l, F j, Y') }}</p>
    </div>

    @if($events->count() > 0)
        <div class="space-y-4">
            @foreach($events as $event)
            <div class="bg-white rounded-lg shadow hover:shadow-md transition overflow-hidden">
                <div class="p-6">
                    <div class="flex flex-col md:flex-row md:items-center justify-between mb-4">
                        <div class="mb-4 md:mb-0">
                            <div class="flex items-center">
                                <span class="px-3 py-1 rounded-full text-xs font-bold 
                                    {{ $event->status == 'live' ? 'bg-red-100 text-red-800' : 
                                       ($event->status == 'finished' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800') }}">
                                    @if($event->status == 'live')
                                    <i class="fas fa-circle animate-pulse mr-1"></i>LIVE
                                    @elseif($event->status == 'finished')
                                    <i class="fas fa-check-circle mr-1"></i>FINAL
                                    @else
                                    <i class="far fa-clock mr-1"></i>UPCOMING
                                    @endif
                                </span>
                                <span class="ml-4 text-gray-600">{{ $event->league->name }}</span>
                            </div>
                        </div>
                        
                        <div class="flex items-center space-x-4">
                            <div class="text-center">
                                <div class="text-sm text-gray-600">TIME</div>
                                <div class="font-medium">{{ $event->event_date->format('H:i') }}</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-center mb-6">
                        <!-- Home Team -->
                        <div class="text-center md:text-right">
                            <div class="flex md:justify-end items-center">
                                <div class="mr-4 md:order-2">
                                    <div class="text-2xl md:text-3xl font-bold 
                                        {{ $event->status == 'live' ? 'score-animation' : '' }}">
                                        {{ $event->home_team_score ?? '0' }}
                                    </div>
                                </div>
                                <div>
                                    <div class="text-xl font-bold text-gray-800">{{ $event->homeTeam->name }}</div>
                                    <div class="text-sm text-gray-600">{{ $event->homeTeam->city }}</div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Center (VS) -->
                        <div class="text-center">
                            <div class="text-lg font-bold text-gray-500">VS</div>
                        </div>
                        
                        <!-- Away Team -->
                        <div class="text-center md:text-left">
                            <div class="flex md:justify-start items-center">
                                <div>
                                    <div class="text-xl font-bold text-gray-800">{{ $event->awayTeam->name }}</div>
                                    <div class="text-sm text-gray-600">{{ $event->awayTeam->city }}</div>
                                </div>
                                <div class="ml-4">
                                    <div class="text-2xl md:text-3xl font-bold 
                                        {{ $event->status == 'live' ? 'score-animation' : '' }}">
                                        {{ $event->away_team_score ?? '0' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex justify-between items-center mt-6">
                        <div class="text-sm text-gray-600">
                            <i class="fas fa-map-marker-alt mr-1"></i>{{ $event->venue }}
                            @if($event->broadcast_channel)
                            <span class="ml-4">
                                <i class="fas fa-tv mr-1"></i>{{ $event->broadcast_channel }}
                            </span>
                            @endif
                        </div>
                        <div class="flex space-x-3">
                            <a href="{{ route('events.show', $event->id) }}" 
                               class="bg-gray-800 text-white px-5 py-2 rounded-lg font-medium hover:bg-black transition">
                                <i class="fas fa-chart-bar mr-2"></i>View Details
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    @else
        <div class="text-center py-12">
            <div class="w-24 h-24 mx-auto mb-6 rounded-full bg-gray-100 flex items-center justify-center">
                <i class="fas fa-calendar-times text-gray-400 text-3xl"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-700 mb-2">No Events Today</h3>
            <p class="text-gray-600 mb-6">There are no scheduled events for today.</p>
            <a href="{{ route('events.index') }}" 
               class="inline-block bg-red-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-red-700 transition">
                View All Events
            </a>
        </div>
    @endif
@endsection
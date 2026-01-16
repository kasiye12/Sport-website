@extends('layouts.app')

@section('title', 'Teams - Sports Network')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-800">Teams</h1>
            <p class="text-gray-600">Browse all professional sports teams</p>
        </div>
        <div class="flex items-center space-x-3">
            <div class="relative">
                <input type="text" placeholder="Search teams..." 
                       class="bg-white border border-gray-300 rounded-lg px-4 py-2 pl-10 focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent">
                <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
            </div>
        </div>
    </div>

    <!-- Teams Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        @foreach($teams as $team)
        <a href="{{ route('teams.show', $team->id) }}" 
           class="bg-white rounded-lg shadow hover:shadow-xl transition transform hover:-translate-y-1">
            <div class="p-6">
                <div class="text-center">
                    <!-- Team Logo -->
                    <div class="w-20 h-20 mx-auto rounded-full bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center mb-4">
                        <i class="fas fa-users text-gray-600 text-3xl"></i>
                    </div>
                    
                    <!-- Team Name -->
                    <h3 class="text-xl font-bold text-gray-800 mb-2">{{ $team->name }}</h3>
                    <div class="text-gray-600 mb-3">{{ $team->short_name }}</div>
                    
                    <!-- Team Info -->
                    <div class="space-y-2 mb-4">
                        <div class="flex items-center justify-center text-gray-600">
                            <i class="fas fa-map-marker-alt mr-2"></i>
                            <span>{{ $team->city }}</span>
                        </div>
                        <div class="flex items-center justify-center text-gray-600">
                            <i class="fas fa-trophy mr-2"></i>
                            <span>{{ $team->league->name }}</span>
                        </div>
                    </div>
                    
                    <!-- Stadium -->
                    <div class="text-sm text-gray-500">
                        <i class="fas fa-stadium mr-1"></i>
                        {{ $team->stadium }}
                    </div>
                </div>
            </div>
            
            <!-- Team Footer -->
            <div class="bg-gray-50 rounded-b-lg p-4 border-t">
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-600">
                        <i class="fas fa-user-alt mr-1"></i>
                        {{ $team->players->count() }} players
                    </span>
                    <span class="text-red-600 font-medium">
                        View Team <i class="fas fa-arrow-right ml-1"></i>
                    </span>
                </div>
            </div>
        </a>
        @endforeach
    </div>

    <!-- Pagination -->
    @if($teams->hasPages())
    <div class="mt-6">
        {{ $teams->links() }}
    </div>
    @endif
</div>
@endsection
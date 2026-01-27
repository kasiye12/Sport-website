@extends('layouts.app')

@section('title', 'Teams - Sports Network')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white rounded-xl shadow-sm p-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-2">
                <div class="flex items-center gap-3">
                    <h1 class="text-3xl font-bold text-gray-800">Teams</h1>
                    <span class="bg-red-100 text-red-600 text-sm font-semibold px-3 py-1 rounded-full">
                        {{ $teams->total() ?? 0 }} Teams
                    </span>
                </div>
                <p class="text-gray-600 max-w-2xl">
                    Browse professional sports teams across various leagues. Track team performance, view player rosters, and follow your favorite teams.
                </p>
            </div>
            
            <!-- Search and Filter Section -->
            <div class="flex flex-col sm:flex-row gap-3">
                <form method="GET" action="{{ route('teams.index') }}" class="relative flex-1 max-w-md">
                    <input type="text" 
                           name="search" 
                           value="{{ request('search', '') }}"
                           placeholder="Search teams..." 
                           class="w-full bg-gray-50 border border-gray-200 rounded-lg px-4 py-3 pl-11 focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent transition-all duration-200">
                    <i class="fas fa-search absolute left-4 top-3.5 text-gray-400"></i>
                    @if(request('search'))
                    <a href="{{ route('teams.index') }}" class="absolute right-3 top-3.5 text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </a>
                    @endif
                </form>
                
                <div class="relative">
                    <button type="button" 
                            id="filterDropdownBtn"
                            class="bg-white border border-gray-200 rounded-lg px-4 py-3 text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-red-500 flex items-center gap-2">
                        <i class="fas fa-filter"></i>
                        <span>Filter</span>
                        <i class="fas fa-chevron-down text-xs"></i>
                    </button>
                    
                    <!-- Filter Dropdown -->
                    <div id="filterDropdown" class="absolute right-0 mt-2 w-64 bg-white rounded-lg shadow-lg border border-gray-200 z-10 hidden">
                        <form method="GET" action="{{ route('teams.index') }}">
                            <div class="p-4 space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">League</label>
                                    <select name="league" class="w-full border border-gray-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                                        <option value="">All Leagues</option>
                                        @foreach($leagues ?? [] as $league)
                                        <option value="{{ $league->id }}" {{ request('league') == $league->id ? 'selected' : '' }}>
                                            {{ $league->name }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Country</label>
                                    <select name="country" class="w-full border border-gray-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                                        <option value="">All Countries</option>
                                        @foreach($countries ?? [] as $country)
                                        <option value="{{ $country }}" {{ request('country') == $country ? 'selected' : '' }}>
                                            {{ $country }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Sort By</label>
                                    <select name="sort" class="w-full border border-gray-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500">
                                        <option value="name" {{ request('sort', 'name') == 'name' ? 'selected' : '' }}>Team Name (A-Z)</option>
                                        <option value="created_at" {{ request('sort') == 'created_at' ? 'selected' : '' }}>Recently Added</option>
                                        <option value="players_count" {{ request('sort') == 'players_count' ? 'selected' : '' }}>Most Players</option>
                                        <option value="trophies_count" {{ request('sort') == 'trophies_count' ? 'selected' : '' }}>Most Trophies</option>
                                    </select>
                                </div>
                                <div class="pt-2 flex gap-2">
                                    <button type="submit" 
                                            class="flex-1 bg-red-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-red-700 transition">
                                        Apply Filters
                                    </button>
                                    <a href="{{ route('teams.index') }}" 
                                       class="bg-gray-200 text-gray-700 font-semibold py-2 px-4 rounded-lg hover:bg-gray-300 transition">
                                        Clear
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Active Filters -->
        @if(request('search') || request('league') || request('country') || request('sort') != 'name')
        <div class="mt-4 flex flex-wrap gap-2">
            @if(request('search'))
            <div class="bg-gray-100 text-gray-700 text-sm px-3 py-1.5 rounded-full flex items-center gap-1.5">
                <span>Search: {{ request('search') }}</span>
                <a href="{{ route('teams.index', array_merge(request()->except('search'), ['page' => 1])) }}" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xs"></i>
                </a>
            </div>
            @endif
            
            @if(request('league') && $leagues->find(request('league')))
            <div class="bg-gray-100 text-gray-700 text-sm px-3 py-1.5 rounded-full flex items-center gap-1.5">
                <span>League: {{ $leagues->find(request('league'))->name }}</span>
                <a href="{{ route('teams.index', array_merge(request()->except('league'), ['page' => 1])) }}" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xs"></i>
                </a>
            </div>
            @endif
            
            @if(request('country'))
            <div class="bg-gray-100 text-gray-700 text-sm px-3 py-1.5 rounded-full flex items-center gap-1.5">
                <span>Country: {{ request('country') }}</span>
                <a href="{{ route('teams.index', array_merge(request()->except('country'), ['page' => 1])) }}" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xs"></i>
                </a>
            </div>
            @endif
            
            @if(request('sort') && request('sort') != 'name')
            <div class="bg-gray-100 text-gray-700 text-sm px-3 py-1.5 rounded-full flex items-center gap-1.5">
                <span>Sorted by: {{ ucfirst(str_replace('_', ' ', request('sort'))) }}</span>
                <a href="{{ route('teams.index', array_merge(request()->except('sort'), ['page' => 1])) }}" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xs"></i>
                </a>
            </div>
            @endif
        </div>
        @endif
    </div>

    <!-- Stats Overview -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-gradient-to-r from-red-500 to-orange-500 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Top League</p>
                    <p class="text-2xl font-bold mt-1">{{ $topLeague->name ?? 'Premier League' }}</p>
                </div>
                <i class="fas fa-trophy text-3xl opacity-80"></i>
            </div>
        </div>
        
        <div class="bg-gradient-to-r from-blue-500 to-cyan-500 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Total Players</p>
                    <p class="text-2xl font-bold mt-1">{{ number_format($totalPlayers ?? 0) }}</p>
                </div>
                <i class="fas fa-users text-3xl opacity-80"></i>
            </div>
        </div>
        
        <div class="bg-gradient-to-r from-green-500 to-emerald-500 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Active Teams</p>
                    <p class="text-2xl font-bold mt-1">{{ $activeTeamsCount ?? 0 }}</p>
                </div>
                <i class="fas fa-check-circle text-3xl opacity-80"></i>
            </div>
        </div>
        
        <div class="bg-gradient-to-r from-purple-500 to-pink-500 rounded-xl p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm opacity-90">Countries</p>
                    <p class="text-2xl font-bold mt-1">{{ $countries ? $countries->count() : 0 }}</p>
                </div>
                <i class="fas fa-globe text-3xl opacity-80"></i>
            </div>
        </div>
    </div>

    <!-- Teams Grid -->
    @if($teams && $teams->count() > 0)
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        @foreach($teams as $team)
        <div class="bg-white rounded-xl shadow-sm hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 border border-gray-100 overflow-hidden">
            <!-- Team Header with Logo -->
            <div class="relative">
                @if(!empty($team->cover_photo))
                <div class="h-24 bg-gradient-to-r from-gray-900 to-gray-700">
                    @if(str_starts_with($team->cover_photo, 'http'))
                    <img src="{{ $team->cover_photo }}" alt="{{ $team->name }} cover" class="w-full h-full object-cover opacity-50">
                    @else
                    <img src="{{ asset('storage/' . $team->cover_photo) }}" alt="{{ $team->name }} cover" class="w-full h-full object-cover opacity-50">
                    @endif
                </div>
                @else
                <div class="h-24 bg-gradient-to-r from-gray-800 to-gray-600"></div>
                @endif
                
                <!-- Team Logo -->
                <div class="absolute -bottom-8 left-1/2 transform -translate-x-1/2">
                    @if(!empty($team->logo))
                    <div class="w-20 h-20 rounded-full bg-white p-1 shadow-lg">
                        @if(str_starts_with($team->logo, 'http'))
                        <img src="{{ $team->logo }}" alt="{{ $team->name }} logo" class="w-full h-full rounded-full object-contain">
                        @else
                        <img src="{{ asset('storage/' . $team->logo) }}" alt="{{ $team->name }} logo" class="w-full h-full rounded-full object-contain">
                        @endif
                    </div>
                    @else
                    <div class="w-20 h-20 rounded-full bg-gradient-to-br from-red-100 to-red-200 p-1 shadow-lg flex items-center justify-center">
                        <i class="fas fa-users text-red-600 text-3xl"></i>
                    </div>
                    @endif
                </div>
            </div>
            
            <!-- Team Content -->
            <div class="pt-10 pb-6 px-6 text-center">
                <!-- Team Name -->
                <h3 class="text-xl font-bold text-gray-800 mb-1">{{ $team->name ?? 'Unknown Team' }}</h3>
                <div class="text-gray-500 text-sm mb-4">{{ $team->short_name ?? '' }}</div>
                
                <!-- League Badge -->
                @if($team->league)
                <div class="inline-flex items-center gap-2 bg-gray-50 text-gray-700 text-sm font-medium px-3 py-1.5 rounded-full mb-4">
                    @if(!empty($team->league->logo))
                        @if(str_starts_with($team->league->logo, 'http'))
                        <img src="{{ $team->league->logo }}" alt="{{ $team->league->name }}" class="w-4 h-4">
                        @else
                        <img src="{{ asset('storage/' . $team->league->logo) }}" alt="{{ $team->league->name }}" class="w-4 h-4">
                        @endif
                    @endif
                    <span>{{ $team->league->name ?? 'Unknown League' }}</span>
                </div>
                @endif
                
                <!-- Team Info -->
                <div class="space-y-3 mb-6">
                    @if(!empty($team->city) || !empty($team->country))
                    <div class="flex items-center justify-center text-gray-600">
                        <i class="fas fa-map-marker-alt mr-2 text-gray-400"></i>
                        <span class="font-medium">
                            {{ $team->city ?? '' }}{{ !empty($team->city) && !empty($team->country) ? ', ' : '' }}{{ $team->country ?? '' }}
                        </span>
                    </div>
                    @endif
                    
                    @if(!empty($team->founded_year))
                    <div class="flex items-center justify-center text-gray-600">
                        <i class="fas fa-calendar-alt mr-2 text-gray-400"></i>
                        <span>Founded: {{ $team->founded_year }}</span>
                    </div>
                    @endif
                    
                    @if(!empty($team->stadium))
                    <div class="flex items-center justify-center text-gray-600">
                        <i class="fas fa-stadium mr-2 text-gray-400"></i>
                        <span>{{ $team->stadium }}</span>
                    </div>
                    @endif
                </div>
                
                <!-- Team Stats -->
                <div class="flex justify-center gap-4 text-sm border-t border-gray-100 pt-4">
                    <div class="text-center">
                        <div class="font-bold text-gray-800">{{ $team->players_count ?? 0 }}</div>
                        <div class="text-gray-500 text-xs">Players</div>
                    </div>
                    <div class="text-center">
                        <div class="font-bold text-gray-800">
                            {{ ($team->home_events_count ?? 0) + ($team->away_events_count ?? 0) }}
                        </div>
                        <div class="text-gray-500 text-xs">Matches</div>
                    </div>
                    <div class="text-center">
                        <div class="font-bold text-gray-800">{{ $team->trophies_count ?? 0 }}</div>
                        <div class="text-gray-500 text-xs">Trophies</div>
                    </div>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="border-t border-gray-100 p-4 bg-gray-50">
                <div class="flex gap-2">
                    <a href="{{ route('teams.show', $team->id) }}" 
                       class="flex-1 bg-red-600 text-white font-semibold py-2.5 px-4 rounded-lg hover:bg-red-700 transition text-center">
                        View Team
                    </a>
                    @auth
                    <button type="button" 
                            class="bg-white border border-gray-200 text-gray-700 font-medium py-2.5 px-3 rounded-lg hover:bg-gray-50 transition"
                            onclick="toggleFavorite({{ $team->id }})">
                        <i class="far fa-heart"></i>
                    </button>
                    @endauth
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <!-- Pagination -->
    @if($teams->hasPages())
    <div class="mt-8">
        <div class="bg-white rounded-xl shadow-sm p-6">
            {{ $teams->withQueryString()->links('vendor.pagination.tailwind') }}
            
            <!-- Results Count -->
            <div class="mt-4 text-center text-gray-600 text-sm">
                Showing {{ $teams->firstItem() }} to {{ $teams->lastItem() }} of {{ $teams->total() }} teams
            </div>
        </div>
    </div>
    @endif

    @else
    <!-- Empty State -->
    <div class="bg-white rounded-xl shadow-sm p-12 text-center">
        <div class="max-w-md mx-auto">
            <div class="w-20 h-20 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-6">
                <i class="fas fa-users text-gray-400 text-3xl"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-800 mb-3">No Teams Found</h3>
            <p class="text-gray-600 mb-6">
                @if(request('search') || request('league') || request('country'))
                We couldn't find any teams matching your criteria. Try adjusting your search or filters.
                @else
                There are no teams in the database yet.
                @endif
            </p>
            <a href="{{ route('teams.index') }}" 
               class="bg-red-600 text-white font-semibold py-2.5 px-6 rounded-lg hover:bg-red-700 transition inline-flex items-center gap-2">
                <i class="fas fa-redo"></i>
                Clear All Filters
            </a>
        </div>
    </div>
    @endif

    <!-- Featured Teams Section -->
    @if($featuredTeams && $featuredTeams->count() > 0)
    <div class="mt-12">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold text-gray-800">Featured Teams</h2>
            <a href="{{ route('teams.featured') }}" class="text-red-600 font-semibold hover:text-red-700 flex items-center gap-1">
                View All <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach($featuredTeams as $team)
            <div class="bg-gradient-to-r from-gray-900 to-gray-800 rounded-xl overflow-hidden text-white">
                <div class="p-6">
                    <div class="flex items-start justify-between">
                        <div>
                            <div class="text-sm opacity-80 mb-2">Featured</div>
                            <h3 class="text-xl font-bold mb-2">{{ $team->name }}</h3>
                            <p class="text-gray-300 text-sm mb-4">{{ $team->league->name ?? 'Unknown League' }}</p>
                        </div>
                        @if(!empty($team->logo))
                            @if(str_starts_with($team->logo, 'http'))
                            <img src="{{ $team->logo }}" alt="{{ $team->name }}" class="w-16 h-16">
                            @else
                            <img src="{{ asset('storage/' . $team->logo) }}" alt="{{ $team->name }}" class="w-16 h-16">
                            @endif
                        @endif
                    </div>
                    <a href="{{ route('teams.show', $team->id) }}" 
                       class="inline-flex items-center gap-2 bg-white text-gray-900 font-semibold py-2 px-4 rounded-lg hover:bg-gray-100 transition">
                        View Profile <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
// Filter Dropdown Toggle
const filterBtn = document.getElementById('filterDropdownBtn');
const filterDropdown = document.getElementById('filterDropdown');

if (filterBtn && filterDropdown) {
    filterBtn.addEventListener('click', (e) => {
        filterDropdown.classList.toggle('hidden');
        e.stopPropagation();
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', (e) => {
        if (!filterBtn.contains(e.target) && !filterDropdown.contains(e.target)) {
            filterDropdown.classList.add('hidden');
        }
    });
}

function toggleFavorite(teamId) {
    fetch('/teams/' + teamId + '/favorite', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const heartIcon = event.currentTarget.querySelector('i');
            if (heartIcon.classList.contains('far')) {
                heartIcon.classList.remove('far');
                heartIcon.classList.add('fas', 'text-red-600');
            } else {
                heartIcon.classList.remove('fas', 'text-red-600');
                heartIcon.classList.add('far');
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

// Remove the old JavaScript functions since we're using form submission now
</script>

<style>
/* Custom styles for team cards */
.hover-lift {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.hover-lift:hover {
    transform: translateY(-4px);
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
}

/* Animation for favorite button */
@keyframes heartBeat {
    0% { transform: scale(1); }
    14% { transform: scale(1.3); }
    28% { transform: scale(1); }
    42% { transform: scale(1.3); }
    70% { transform: scale(1); }
}

.heart-animation {
    animation: heartBeat 0.7s ease-in-out;
}
</style>
@endpush
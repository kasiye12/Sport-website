@extends('layouts.app')

@section('title', $team->name . ' - Schedule')

@section('content')
<div class="container mx-auto px-4 py-8">
    <!-- Team Header -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <div class="flex items-center">
            <a href="{{ route('teams.show', $team->id) }}" class="mr-4 text-gray-600 hover:text-red-600">
                <i class="fas fa-arrow-left"></i>
            </a>
            @if($team->logo)
                <img src="{{ $team->logo }}" alt="{{ $team->name }}" class="w-16 h-16 mr-4">
            @endif
            <div>
                <h1 class="text-2xl font-bold text-gray-900">{{ $team->name }} - Full Schedule</h1>
                @if($team->league)
                    <p class="text-gray-600">{{ $team->league->name }}</p>
                @endif
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow-md p-4 mb-6">
        <div class="flex flex-wrap gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Season</label>
                <select class="border-gray-300 rounded-md shadow-sm">
                    <option>2023-2024</option>
                    <option>2022-2023</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select class="border-gray-300 rounded-md shadow-sm">
                    <option value="">All Matches</option>
                    <option value="scheduled">Upcoming</option>
                    <option value="live">Live</option>
                    <option value="completed">Completed</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Competition</label>
                <select class="border-gray-300 rounded-md shadow-sm">
                    <option value="">All Competitions</option>
                    @if($team->league)
                        <option value="{{ $team->league->id }}">{{ $team->league->name }}</option>
                    @endif
                </select>
            </div>
        </div>
    </div>

    <!-- Schedule Table -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date & Time</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Match</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Competition</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Venue</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Result</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($schedule as $match)
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900">{{ $match->event_date->format('M d, Y') }}</div>
                        <div class="text-sm text-gray-500">{{ $match->event_date->format('H:i') }}</div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center">
                            <div class="flex-1 text-right">
                                <span class="font-medium {{ $match->home_team_id == $team->id ? 'text-red-600' : 'text-gray-900' }}">
                                    {{ $match->homeTeam->short_name ?? 'Home' }}
                                </span>
                                @if($match->homeTeam && $match->homeTeam->logo)
                                    <img src="{{ $match->homeTeam->logo }}" alt="{{ $match->homeTeam->name }}" class="w-6 h-6 inline ml-2">
                                @endif
                            </div>
                            <div class="mx-4 text-gray-500 font-bold">vs</div>
                            <div class="flex-1 text-left">
                                @if($match->awayTeam && $match->awayTeam->logo)
                                    <img src="{{ $match->awayTeam->logo }}" alt="{{ $match->awayTeam->name }}" class="w-6 h-6 inline mr-2">
                                @endif
                                <span class="font-medium {{ $match->away_team_id == $team->id ? 'text-red-600' : 'text-gray-900' }}">
                                    {{ $match->awayTeam->short_name ?? 'Away' }}
                                </span>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        @if($match->league)
                            <span class="px-2 py-1 bg-blue-100 text-blue-800 text-xs font-semibold rounded">
                                {{ $match->league->short_name ?? $match->league->name }}
                            </span>
                        @else
                            <span class="text-gray-500 text-sm">-</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {{ $match->venue ?? 'TBD' }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        @if($match->status == 'scheduled')
                            <span class="px-2 py-1 bg-blue-100 text-blue-800 text-xs font-semibold rounded">Upcoming</span>
                        @elseif($match->status == 'live')
                            <span class="px-2 py-1 bg-green-100 text-green-800 text-xs font-semibold rounded">Live</span>
                        @elseif($match->status == 'completed')
                            <span class="px-2 py-1 bg-gray-100 text-gray-800 text-xs font-semibold rounded">Completed</span>
                        @else
                            <span class="px-2 py-1 bg-yellow-100 text-yellow-800 text-xs font-semibold rounded">{{ ucfirst($match->status) }}</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        @if($match->status == 'completed' || $match->status == 'live')
                            <span class="font-bold {{ $match->home_team_id == $team->id && $match->home_team_score > $match->away_team_score ? 'text-green-600' : 
                                ($match->away_team_id == $team->id && $match->away_team_score > $match->home_team_score ? 'text-green-600' : 
                                ($match->home_team_score == $match->away_team_score ? 'text-yellow-600' : 'text-red-600')) }}">
                                {{ $match->home_team_score ?? 0 }} - {{ $match->away_team_score ?? 0 }}
                            </span>
                        @elseif($match->status == 'scheduled')
                            <span class="text-gray-400">-</span>
                        @else
                            <span class="text-gray-500">TBD</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-12 text-center">
                        <i class="fas fa-calendar-times text-4xl text-gray-300 mb-4"></i>
                        <h3 class="text-lg font-medium text-gray-900 mb-2">No Matches Scheduled</h3>
                        <p class="text-gray-600">No matches found for this team.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
        
        <!-- Pagination -->
        @if($schedule->hasPages())
            <div class="px-6 py-4 border-t border-gray-200">
                {{ $schedule->links() }}
            </div>
        @endif
    </div>

    <!-- Calendar Export -->
    <div class="mt-6 bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-lg font-medium text-gray-900">Export Schedule</h3>
                <p class="text-gray-600 text-sm">Download or sync the schedule to your calendar</p>
            </div>
            <div class="space-x-3">
                <button class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-calendar-alt mr-2"></i> Add to Google Calendar
                </button>
                <button class="px-4 py-2 bg-gray-800 text-white rounded-lg hover:bg-gray-900 transition">
                    <i class="fas fa-file-download mr-2"></i> Download ICS
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
// Filter functionality
document.querySelectorAll('select').forEach(select => {
    select.addEventListener('change', function() {
        // Implement filter logic here
        console.log('Filter changed:', this.name, this.value);
    });
});
</script>
@endpush
@endsection
@extends('layouts.app')

@section('title', 'Edit Event - Admin')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Edit Event</h1>
            <p class="text-gray-600 mt-1">Update event details and scores</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('admin.events.index') }}" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                <i class="fas fa-arrow-left mr-2"></i> Back to Events
            </a>
        </div>
    </div>

    <!-- Edit Form -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <form action="{{ route('admin.events.update', $event->id) }}" method="POST" class="p-6">
            @csrf
            @method('PUT')
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Left Column -->
                <div class="space-y-4">
                    <div>
                        <label for="home_team_id" class="block text-sm font-medium text-gray-700 mb-1">Home Team *</label>
                        <select name="home_team_id" 
                                id="home_team_id"
                                required
                                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition">
                            <option value="">Select Home Team</option>
                            @foreach($teams as $team)
                            <option value="{{ $team->id }}" {{ old('home_team_id', $event->home_team_id) == $team->id ? 'selected' : '' }}>
                                {{ $team->name }}
                            </option>
                            @endforeach
                        </select>
                        @error('home_team_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <div>
                        <label for="away_team_id" class="block text-sm font-medium text-gray-700 mb-1">Away Team *</label>
                        <select name="away_team_id" 
                                id="away_team_id"
                                required
                                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition">
                            <option value="">Select Away Team</option>
                            @foreach($teams as $team)
                            <option value="{{ $team->id }}" {{ old('away_team_id', $event->away_team_id) == $team->id ? 'selected' : '' }}>
                                {{ $team->name }}
                            </option>
                            @endforeach
                        </select>
                        @error('away_team_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <div>
                        <label for="league_id" class="block text-sm font-medium text-gray-700 mb-1">League *</label>
                        <select name="league_id" 
                                id="league_id"
                                required
                                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition">
                            <option value="">Select League</option>
                            @foreach($leagues as $league)
                            <option value="{{ $league->id }}" {{ old('league_id', $event->league_id) == $league->id ? 'selected' : '' }}>
                                {{ $league->name }}
                            </option>
                            @endforeach
                        </select>
                        @error('league_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                
                <!-- Right Column -->
                <div class="space-y-4">
                    <div>
                        <label for="event_date" class="block text-sm font-medium text-gray-700 mb-1">Event Date & Time *</label>
                        <input type="datetime-local" 
                               name="event_date" 
                               id="event_date"
                               value="{{ old('event_date', $event->event_date ? $event->event_date->format('Y-m-d\TH:i') : '') }}"
                               required
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition">
                        @error('event_date')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <div>
                        <label for="venue" class="block text-sm font-medium text-gray-700 mb-1">Venue *</label>
                        <input type="text" 
                               name="venue" 
                               id="venue"
                               value="{{ old('venue', $event->venue) }}"
                               required
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition">
                        @error('venue')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status *</label>
                        <select name="status" 
                                id="status"
                                required
                                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition">
                            <option value="scheduled" {{ old('status', $event->status) == 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                            <option value="live" {{ old('status', $event->status) == 'live' ? 'selected' : '' }}>Live</option>
                            <option value="finished" {{ old('status', $event->status) == 'finished' ? 'selected' : '' }}>Finished</option>
                            <option value="postponed" {{ old('status', $event->status) == 'postponed' ? 'selected' : '' }}>Postponed</option>
                            <option value="cancelled" {{ old('status', $event->status) == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                        @error('status')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
            
            <!-- Additional Fields -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                <div>
                    <label for="home_team_score" class="block text-sm font-medium text-gray-700 mb-1">Home Team Score</label>
                    <input type="number" 
                           name="home_team_score" 
                           id="home_team_score"
                           value="{{ old('home_team_score', $event->home_team_score) }}"
                           min="0"
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition">
                    @error('home_team_score')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                
                <div>
                    <label for="away_team_score" class="block text-sm font-medium text-gray-700 mb-1">Away Team Score</label>
                    <input type="number" 
                           name="away_team_score" 
                           id="away_team_score"
                           value="{{ old('away_team_score', $event->away_team_score) }}"
                           min="0"
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition">
                    @error('away_team_score')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            
            <div class="mt-6">
                <label for="broadcast_channel" class="block text-sm font-medium text-gray-700 mb-1">Broadcast Channel</label>
                <input type="text" 
                       name="broadcast_channel" 
                       id="broadcast_channel"
                       value="{{ old('broadcast_channel', $event->broadcast_channel) }}"
                       placeholder="TV channel or streaming service"
                       class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition">
                @error('broadcast_channel')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            
            <div class="mt-6">
                <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                <textarea name="description" 
                          id="description"
                          rows="3"
                          class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition">{{ old('description', $event->description) }}</textarea>
                @error('description')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            
            <!-- Action Buttons -->
            <div class="flex items-center justify-between pt-6 mt-6 border-t border-gray-200">
                <div>
                    <form action="{{ route('admin.events.delete', $event->id) }}" method="POST" class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" 
                                onclick="return confirm('Are you sure you want to delete this event?')"
                                class="px-4 py-2.5 bg-gradient-to-r from-red-50 to-red-100 text-red-700 border border-red-200 rounded-lg hover:from-red-100 hover:to-red-200 transition">
                            <i class="fas fa-trash mr-2"></i>Delete Event
                        </button>
                    </form>
                </div>
                
                <div class="flex items-center space-x-3">
                    <a href="{{ route('admin.events.index') }}" class="px-4 py-2.5 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                        Cancel
                    </a>
                    <button type="submit" class="px-4 py-2.5 bg-gradient-to-r from-red-600 to-red-700 text-white rounded-lg hover:from-red-700 hover:to-red-800 transition">
                        <i class="fas fa-save mr-2"></i>Save Changes
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    // Prevent selecting same team for both sides
    document.getElementById('home_team_id').addEventListener('change', function() {
        const homeTeamId = this.value;
        const awayTeamSelect = document.getElementById('away_team_id');
        const currentAwayTeam = awayTeamSelect.value;
        
        if (homeTeamId && homeTeamId === currentAwayTeam) {
            alert('Home and Away teams cannot be the same!');
            this.value = '';
        }
    });
    
    document.getElementById('away_team_id').addEventListener('change', function() {
        const awayTeamId = this.value;
        const homeTeamSelect = document.getElementById('home_team_id');
        const currentHomeTeam = homeTeamSelect.value;
        
        if (awayTeamId && awayTeamId === currentHomeTeam) {
            alert('Home and Away teams cannot be the same!');
            this.value = '';
        }
    });
</script>
@endpush

@endsection
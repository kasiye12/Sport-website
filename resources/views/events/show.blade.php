@extends('layouts.app')

@section('title', 'Match Details - Sports Network')

@php
    // Safety check - handle both array and object
    if (is_array($event)) {
        // Convert array to object
        $eventData = json_decode(json_encode($event));
    } else {
        $eventData = $event;
    }
    
    // Helper function to safely access properties
    function safeAccess($data, $property, $default = null) {
        if (is_object($data) && property_exists($data, $property)) {
            return $data->{$property};
        } elseif (is_array($data) && array_key_exists($property, $data)) {
            return $data[$property];
        }
        return $default;
    }
    
    // Get nested properties safely
    function getNested($data, $path, $default = null) {
        if (empty($data) || empty($path)) return $default;
        
        $keys = explode('.', $path);
        $value = $data;
        
        foreach ($keys as $key) {
            if (is_object($value) && property_exists($value, $key)) {
                $value = $value->{$key};
            } elseif (is_array($value) && array_key_exists($key, $value)) {
                $value = $value[$key];
            } else {
                return $default;
            }
        }
        
        return $value;
    }
    
    // Extract data safely
    $eventStatus = safeAccess($eventData, 'status', 'scheduled');
    $homeTeam = safeAccess($eventData, 'homeTeam');
    $awayTeam = safeAccess($eventData, 'awayTeam');
    $league = safeAccess($eventData, 'league');
    
    // Get scores with defaults
    $homeScore = safeAccess($eventData, 'home_team_score', 0);
    $awayScore = safeAccess($eventData, 'away_team_score', 0);
    
    // Format date
    $eventDate = safeAccess($eventData, 'event_date');
    if ($eventDate) {
        try {
            if (is_string($eventDate)) {
                $eventDate = \Carbon\Carbon::parse($eventDate);
            } elseif ($eventDate instanceof \Carbon\Carbon) {
                // Already Carbon instance
            } else {
                $eventDate = now();
            }
        } catch (\Exception $e) {
            $eventDate = now();
        }
    } else {
        $eventDate = now();
    }
    
    // Get team names safely
    $homeTeamName = is_object($homeTeam) ? ($homeTeam->name ?? 'Home Team') : (is_array($homeTeam) ? ($homeTeam['name'] ?? 'Home Team') : 'Home Team');
    $awayTeamName = is_object($awayTeam) ? ($awayTeam->name ?? 'Away Team') : (is_array($awayTeam) ? ($awayTeam['name'] ?? 'Away Team') : 'Away Team');
    $homeTeamShort = is_object($homeTeam) ? ($homeTeam->short_name ?? $homeTeamName) : (is_array($homeTeam) ? ($homeTeam['short_name'] ?? $homeTeamName) : $homeTeamName);
    $awayTeamShort = is_object($awayTeam) ? ($awayTeam->short_name ?? $awayTeamName) : (is_array($awayTeam) ? ($awayTeam['short_name'] ?? $awayTeamName) : $awayTeamName);
    
    // League name
    $leagueName = is_object($league) ? ($league->name ?? 'Unknown League') : (is_array($league) ? ($league['name'] ?? 'Unknown League') : 'Unknown League');
@endphp

@section('breadcrumbs')
    <li><a href="{{ route('events.index') }}" class="text-red-600 hover:text-red-800">Events</a></li>
    <li><i class="fas fa-chevron-right text-gray-400 text-xs"></i></li>
    <li class="text-gray-600">Match Details</li>
@endsection

@section('content')
<div class="space-y-6">
    <!-- Match Header -->
    <div class="bg-gradient-to-r from-gray-800 to-gray-900 rounded-xl p-6 text-white">
        <div class="flex flex-col md:flex-row md:items-center justify-between">
            <div>
                <div class="flex items-center mb-4">
                    <span class="px-4 py-2 rounded-full text-sm font-bold 
                        {{ $eventStatus == 'live' ? 'bg-red-600' : 
                           ($eventStatus == 'finished' ? 'bg-green-600' : 'bg-blue-600') }}">
                        @if($eventStatus == 'live')
                        <i class="fas fa-circle animate-pulse mr-2"></i>LIVE
                        @elseif($eventStatus == 'finished')
                        <i class="fas fa-check-circle mr-2"></i>FINAL
                        @else
                        <i class="far fa-clock mr-2"></i>UPCOMING
                        @endif
                    </span>
                    <span class="ml-4">{{ $leagueName }}</span>
                    @if(safeAccess($eventData, 'broadcast_channel'))
                    <span class="ml-4">
                        <i class="fas fa-tv mr-1"></i>{{ safeAccess($eventData, 'broadcast_channel') }}
                    </span>
                    @endif
                </div>
                
                <h1 class="text-3xl font-bold mb-2">Match Details</h1>
                <p class="text-gray-300">{{ safeAccess($eventData, 'venue', 'Venue not specified') }} • {{ $eventDate->format('l, F j, Y • g:i A') }}</p>
            </div>
            
            <div class="mt-4 md:mt-0 text-center md:text-right">
                <div class="text-5xl font-bold mb-2">
                    {{ $homeScore }} - {{ $awayScore }}
                </div>
                @if($eventStatus == 'live')
                <div class="text-red-300 font-medium">{{ rand(60, 90) }}'</div>
                @endif
            </div>
        </div>
    </div>

    <!-- Teams & Match Info -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Home Team -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="text-center">
                <div class="w-24 h-24 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-4">
                    <i class="fas fa-users text-gray-600 text-3xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-gray-800">{{ $homeTeamName }}</h2>
                <p class="text-gray-600">
                    {{ is_object($homeTeam) ? ($homeTeam->city ?? 'Unknown City') : (is_array($homeTeam) ? ($homeTeam['city'] ?? 'Unknown City') : 'Unknown City') }}
                </p>
                <div class="mt-4">
                    <div class="text-sm text-gray-500">Stadium</div>
                    <div class="font-medium">
                        {{ is_object($homeTeam) ? ($homeTeam->stadium ?? 'Unknown Stadium') : (is_array($homeTeam) ? ($homeTeam['stadium'] ?? 'Unknown Stadium') : 'Unknown Stadium') }}
                    </div>
                </div>
                <div class="mt-4">
                    <div class="text-sm text-gray-500">Founded</div>
                    <div class="font-medium">
                        {{ is_object($homeTeam) ? ($homeTeam->founded_year ?? 'N/A') : (is_array($homeTeam) ? ($homeTeam['founded_year'] ?? 'N/A') : 'N/A') }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Match Info -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="text-center">
                <div class="mb-6">
                    <div class="text-sm text-gray-500">MATCH DATE & TIME</div>
                    <div class="text-xl font-bold text-gray-800">{{ $eventDate->format('F j, Y') }}</div>
                    <div class="text-lg text-gray-600">{{ $eventDate->format('g:i A') }}</div>
                </div>
                
                <div class="mb-6">
                    <div class="text-sm text-gray-500">VENUE</div>
                    <div class="text-lg font-bold text-gray-800">{{ safeAccess($eventData, 'venue', 'Venue not specified') }}</div>
                </div>
                
                <div class="mb-6">
                    <div class="text-sm text-gray-500">LEAGUE</div>
                    <div class="text-lg font-bold text-gray-800">{{ $leagueName }}</div>
                    <div class="text-gray-600">
                        {{ is_object($league) ? ($league->country ?? 'Unknown Country') : (is_array($league) ? ($league['country'] ?? 'Unknown Country') : 'Unknown Country') }}
                    </div>
                </div>
                
                <div class="space-y-3">
                    @if($eventStatus == 'live')
                    <button class="w-full bg-red-600 text-white py-3 rounded-lg font-bold hover:bg-red-700 transition">
                        <i class="fas fa-play mr-2"></i>Watch Live
                    </button>
                    @endif
                    <button class="w-full bg-gray-800 text-white py-3 rounded-lg font-bold hover:bg-black transition">
                        <i class="fas fa-chart-bar mr-2"></i>View Statistics
                    </button>
                </div>
            </div>
        </div>

        <!-- Away Team -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="text-center">
                <div class="w-24 h-24 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-4">
                    <i class="fas fa-users text-gray-600 text-3xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-gray-800">{{ $awayTeamName }}</h2>
                <p class="text-gray-600">
                    {{ is_object($awayTeam) ? ($awayTeam->city ?? 'Unknown City') : (is_array($awayTeam) ? ($awayTeam['city'] ?? 'Unknown City') : 'Unknown City') }}
                </p>
                <div class="mt-4">
                    <div class="text-sm text-gray-500">Stadium</div>
                    <div class="font-medium">
                        {{ is_object($awayTeam) ? ($awayTeam->stadium ?? 'Unknown Stadium') : (is_array($awayTeam) ? ($awayTeam['stadium'] ?? 'Unknown Stadium') : 'Unknown Stadium') }}
                    </div>
                </div>
                <div class="mt-4">
                    <div class="text-sm text-gray-500">Founded</div>
                    <div class="font-medium">
                        {{ is_object($awayTeam) ? ($awayTeam->founded_year ?? 'N/A') : (is_array($awayTeam) ? ($awayTeam['founded_year'] ?? 'N/A') : 'N/A') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Match Statistics -->
    @if($eventStatus == 'live' || $eventStatus == 'finished')
    <div class="bg-white rounded-lg shadow">
        <div class="border-b border-gray-200 px-6 py-4">
            <h2 class="text-xl font-bold text-gray-800">Match Statistics</h2>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Statistics cards (same as before, using safe values) -->
                <div class="text-center">
                    <div class="text-sm text-gray-600 mb-2">POSSESSION</div>
                    <div class="flex items-center justify-center">
                        <div class="w-1/2 text-right pr-4">
                            <div class="text-xl font-bold text-red-600">{{ rand(40, 60) }}%</div>
                            <div class="text-sm text-gray-500">Home</div>
                        </div>
                        <div class="w-1/2 text-left pl-4">
                            <div class="text-xl font-bold text-blue-600">{{ rand(40, 60) }}%</div>
                            <div class="text-sm text-gray-500">Away</div>
                        </div>
                    </div>
                    <div class="mt-2">
                        <div class="h-2 bg-gray-200 rounded-full overflow-hidden">
                            <div class="h-full bg-gradient-to-r from-red-600 to-blue-600" 
                                 style="width: {{ rand(40, 60) }}%"></div>
                        </div>
                    </div>
                </div>
                
                <!-- Add other statistics cards here -->
                <div class="text-center">
                    <div class="text-sm text-gray-600 mb-2">SHOTS</div>
                    <div class="flex items-center justify-center">
                        <div class="w-1/2 text-right pr-4">
                            <div class="text-xl font-bold text-red-600">{{ rand(5, 15) }}</div>
                            <div class="text-sm text-gray-500">Home</div>
                        </div>
                        <div class="w-1/2 text-left pl-4">
                            <div class="text-xl font-bold text-blue-600">{{ rand(5, 15) }}</div>
                            <div class="text-sm text-gray-500">Away</div>
                        </div>
                    </div>
                </div>
                
                <div class="text-center">
                    <div class="text-sm text-gray-600 mb-2">SHOTS ON TARGET</div>
                    <div class="flex items-center justify-center">
                        <div class="w-1/2 text-right pr-4">
                            <div class="text-xl font-bold text-red-600">{{ rand(2, 8) }}</div>
                            <div class="text-sm text-gray-500">Home</div>
                        </div>
                        <div class="w-1/2 text-left pl-4">
                            <div class="text-xl font-bold text-blue-600">{{ rand(2, 8) }}</div>
                            <div class="text-sm text-gray-500">Away</div>
                        </div>
                    </div>
                </div>
                
                <div class="text-center">
                    <div class="text-sm text-gray-600 mb-2">CORNERS</div>
                    <div class="flex items-center justify-center">
                        <div class="w-1/2 text-right pr-4">
                            <div class="text-xl font-bold text-red-600">{{ rand(0, 10) }}</div>
                            <div class="text-sm text-gray-500">Home</div>
                        </div>
                        <div class="w-1/2 text-left pl-4">
                            <div class="text-xl font-bold text-blue-600">{{ rand(0, 10) }}</div>
                            <div class="text-sm text-gray-500">Away</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Related Events -->
    @if(isset($relatedEvents) && $relatedEvents->count() > 0)
    <div class="bg-white rounded-lg shadow">
        <div class="border-b border-gray-200 px-6 py-4">
            <h2 class="text-xl font-bold text-gray-800">Related Matches</h2>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-{{ min(3, $relatedEvents->count()) }} gap-4">
                @foreach($relatedEvents as $relatedEvent)
                <a href="{{ route('events.show', $relatedEvent->id) }}" 
                   class="border rounded-lg p-4 hover:border-red-300 hover:shadow-md transition">
                    <div class="flex items-center justify-between mb-2">
                        <div class="text-sm text-gray-600">{{ optional($relatedEvent->league)->name ?? 'Unknown League' }}</div>
                        <span class="px-2 py-1 text-xs rounded-full 
                            {{ $relatedEvent->status == 'live' ? 'bg-red-100 text-red-800' : 
                               ($relatedEvent->status == 'finished' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800') }}">
                            {{ ucfirst($relatedEvent->status) }}
                        </span>
                    </div>
                    <div class="font-bold">{{ optional($relatedEvent->homeTeam)->short_name ?? 'HOME' }} vs {{ optional($relatedEvent->awayTeam)->short_name ?? 'AWAY' }}</div>
                    <div class="text-sm text-gray-600 mt-1">{{ optional($relatedEvent->event_date)->format('M d • H:i') ?? 'Date not set' }}</div>
                    @if($relatedEvent->status == 'finished')
                    <div class="mt-2 text-lg font-bold">
                        {{ $relatedEvent->home_team_score }} - {{ $relatedEvent->away_team_score }}
                    </div>
                    @endif
                </a>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    <!-- Match Timeline -->
    <div class="bg-white rounded-lg shadow">
        <div class="border-b border-gray-200 px-6 py-4">
            <h2 class="text-xl font-bold text-gray-800">Match Timeline</h2>
        </div>
        <div class="p-6">
            <div class="space-y-4">
                @for($i = 1; $i <= 5; $i++)
                <div class="flex items-start">
                    <div class="w-8 h-8 rounded-full {{ $i % 2 == 0 ? 'bg-blue-100' : 'bg-red-100' }} 
                         flex items-center justify-center flex-shrink-0 mt-1">
                        @if($i == 1)
                        <i class="fas fa-futbol text-green-600"></i>
                        @elseif($i == 3)
                        <i class="fas fa-exclamation-triangle text-yellow-600"></i>
                        @else
                        <i class="fas fa-exchange-alt text-gray-600"></i>
                        @endif
                    </div>
                    <div class="ml-4">
                        <div class="font-medium">
                            {{ $i % 2 == 0 ? $awayTeamName : $homeTeamName }}
                            {{ ['scored a goal', 'yellow card', 'substitution', 'corner kick', 'free kick'][$i-1] }}
                        </div>
                        <div class="text-sm text-gray-600">{{ rand(1, 90) }}' • Player {{ $i }}</div>
                    </div>
                    <div class="ml-auto text-gray-500 text-sm">
                        {{ rand(1, 90) }}'
                    </div>
                </div>
                @endfor
            </div>
        </div>
    </div>

    <!-- Key Players -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Home Team Key Players -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="bg-gradient-to-r from-red-50 to-red-100 px-6 py-4">
                <h3 class="text-lg font-bold text-gray-800 flex items-center">
                    <i class="fas fa-star mr-2 text-yellow-500"></i>
                    {{ $homeTeamShort }} - Key Players
                </h3>
            </div>
            <div class="p-6">
                <div class="space-y-4">
                    @for($i = 1; $i <= 3; $i++)
                    <div class="flex items-center p-3 bg-gray-50 hover:bg-gray-100 rounded-lg transition">
                        <div class="w-12 h-12 rounded-full bg-gray-200 flex items-center justify-center mr-4">
                            <div class="text-lg font-bold text-gray-600">{{ $i }}</div>
                        </div>
                        <div class="flex-1">
                            <div class="font-medium">Player {{ $i }}</div>
                            <div class="text-sm text-gray-500">Forward • Rating: {{ rand(65, 95) }}/100</div>
                        </div>
                        <div class="text-right">
                            <div class="font-bold text-gray-800">{{ rand(1, 3) }} goals</div>
                            <div class="text-sm text-gray-500">{{ rand(1, 5) }} assists</div>
                        </div>
                    </div>
                    @endfor
                </div>
            </div>
        </div>
        
        <!-- Away Team Key Players -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="bg-gradient-to-r from-blue-50 to-blue-100 px-6 py-4">
                <h3 class="text-lg font-bold text-gray-800 flex items-center">
                    <i class="fas fa-star mr-2 text-yellow-500"></i>
                    {{ $awayTeamShort }} - Key Players
                </h3>
            </div>
            <div class="p-6">
                <div class="space-y-4">
                    @for($i = 1; $i <= 3; $i++)
                    <div class="flex items-center p-3 bg-gray-50 hover:bg-gray-100 rounded-lg transition">
                        <div class="w-12 h-12 rounded-full bg-gray-200 flex items-center justify-center mr-4">
                            <div class="text-lg font-bold text-gray-600">{{ $i + 3 }}</div>
                        </div>
                        <div class="flex-1">
                            <div class="font-medium">Player {{ $i + 3 }}</div>
                            <div class="text-sm text-gray-500">Midfielder • Rating: {{ rand(65, 95) }}/100</div>
                        </div>
                        <div class="text-right">
                            <div class="font-bold text-gray-800">{{ rand(1, 3) }} goals</div>
                            <div class="text-sm text-gray-500">{{ rand(1, 5) }} assists</div>
                        </div>
                    </div>
                    @endfor
                </div>
            </div>
        </div>
    </div>
        <!-- Comments Section -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden mt-8">
        <div class="border-b border-gray-200 px-6 py-4">
            <h2 class="text-xl font-bold text-gray-800 flex items-center">
                <i class="fas fa-comments mr-2 text-blue-600"></i>
                Match Discussion
                <span class="ml-2 text-gray-500 text-sm">({{ $event->comments()->count() ?? 0 }})</span>
            </h2>
        </div>
        
        <div class="p-6">
            <!-- Comment Form -->
            @auth
            <div class="mb-8">
                <form id="comment-form" class="space-y-4" 
                      data-commentable-type="App\Models\SportsEvent" 
                      data-commentable-id="{{ $event->id }}">
                    @csrf
                    <div class="flex items-start">
                        <div class="flex-shrink-0 mr-4">
                            <img src="{{ auth()->user()->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode(auth()->user()->name) . '&background=random' }}" 
                                 alt="{{ auth()->user()->name }}" 
                                 class="h-12 w-12 rounded-full">
                        </div>
                        <div class="flex-1">
                            <textarea name="content" 
                                      rows="4" 
                                      placeholder="Join the discussion about this match..."
                                      class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                      required></textarea>
                            <div class="mt-3 flex justify-between items-center">
                                <div class="text-sm text-gray-500">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Be respectful in your comments
                                </div>
                                <button type="submit" 
                                        class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-medium">
                                    Post Comment
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            @else
            <div class="text-center py-8 border-b border-gray-200">
                <div class="text-gray-400 mb-4">
                    <i class="fas fa-comment-slash text-4xl"></i>
                </div>
                <p class="text-gray-600 mb-4">
                    <a href="{{ route('login') }}" class="text-blue-600 hover:text-blue-800 font-medium">Sign in</a> 
                    to join the discussion
                </p>
                <p class="text-sm text-gray-500">
                    Or <a href="{{ route('register') }}" class="text-blue-600 hover:text-blue-800">create an account</a> 
                    to comment and interact with other fans
                </p>
            </div>
            @endauth
            
            <!-- Comments List -->
            <div id="comments-container">
                @php
                    $comments = $event->comments()->with(['user', 'replies.user'])
                        ->whereNull('parent_id')
                        ->orderBy('is_pinned', 'desc')
                        ->orderBy('created_at', 'desc')
                        ->paginate(10);
                @endphp
                
                @if($comments->count() > 0)
                    <div class="space-y-6">
                        <!-- Pinned Comments -->
                        @foreach($comments->where('is_pinned', true) as $comment)
                            @include('comments.partials.comment', ['comment' => $comment])
                        @endforeach
                        
                        <!-- Regular Comments -->
                        @foreach($comments->where('is_pinned', false) as $comment)
                            @include('comments.partials.comment', ['comment' => $comment])
                        @endforeach
                    </div>
                    
                    <!-- Pagination -->
                    @if($comments->hasPages())
                    <div class="mt-8">
                        {{ $comments->links() }}
                    </div>
                    @endif
                @else
                    <div class="text-center py-12">
                        <div class="text-gray-400 mb-4">
                            <i class="fas fa-comments text-4xl"></i>
                        </div>
                        <h3 class="text-lg font-medium text-gray-600 mb-2">No comments yet</h3>
                        <p class="text-gray-500">Be the first to start the discussion!</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    // Live score update simulation
    @if($eventStatus == 'live')
    function simulateLiveUpdate() {
        // This would be replaced with real WebSocket or AJAX updates
        console.log('Live score update simulation');
    }
    
    // Simulate updates every 10 seconds for live matches
    setInterval(simulateLiveUpdate, 10000);
    @endif
</script>
@endsection
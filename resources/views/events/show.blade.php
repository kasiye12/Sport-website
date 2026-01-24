@extends('layouts.app')

@php
    // Get event data
    $eventObject = $event ?? null;
    
    // Get team data
    $homeTeam = $eventObject->homeTeam ?? null;
    $awayTeam = $eventObject->awayTeam ?? null;
    $league = $eventObject->league ?? null;
    
    // Basic event data
    $eventStatus = $eventObject->status ?? 'scheduled';
    $homeScore = $eventObject->home_team_score ?? 0;
    $awayScore = $eventObject->away_team_score ?? 0;
    $venue = $eventObject->venue ?? 'Venue not specified';
    $broadcastChannel = $eventObject->broadcast_channel ?? null;
    $matchMinute = $eventObject->match_minute ?? null;
    
    // Format date
    $eventDate = $eventObject->event_date ?? now();
    if (is_string($eventDate)) {
        try {
            $eventDate = \Carbon\Carbon::parse($eventDate);
        } catch (\Exception $e) {
            $eventDate = now();
        }
    } elseif (!$eventDate instanceof \Carbon\Carbon) {
        $eventDate = now();
    }
    
    // Team names and info
    $homeTeamName = $homeTeam->name ?? 'Home Team';
    $homeTeamShort = $homeTeam->short_name ?? $homeTeamName;
    $homeCity = $homeTeam->city ?? 'Unknown City';
    $homeStadium = $homeTeam->stadium ?? 'Unknown Stadium';
    $homeFounded = $homeTeam->founded_year ?? 'N/A';
    $homeLogo = $homeTeam->logo ?? null;
    
    $awayTeamName = $awayTeam->name ?? 'Away Team';
    $awayTeamShort = $awayTeam->short_name ?? $awayTeamName;
    $awayCity = $awayTeam->city ?? 'Unknown City';
    $awayStadium = $awayTeam->stadium ?? 'Unknown Stadium';
    $awayFounded = $awayTeam->founded_year ?? 'N/A';
    $awayLogo = $awayTeam->logo ?? null;
    
    // League info
    $leagueName = $league->name ?? 'Unknown League';
    $leagueCountry = $league->country ?? 'Unknown Country';
    
    // Comments data
    $commentsCount = $commentsCount ?? 0;
    $pinnedComments = $pinnedComments ?? collect();
    $regularComments = $regularComments ?? collect();
    
    // Related events
    $relatedEvents = $relatedEvents ?? collect();
    
    // Head to head
    $headToHead = $headToHead ?? null;
    
    // Page title
    $pageTitle = $homeTeamName . ' vs ' . $awayTeamName . ' - Match Details';
@endphp

@section('title', $pageTitle)

@section('breadcrumbs')
    <li><a href="{{ route('events.index') }}" class="text-red-600 hover:text-red-800">Events</a></li>
    <li><i class="fas fa-chevron-right text-gray-400 text-xs"></i></li>
    <li class="text-gray-600">{{ $homeTeamName }} vs {{ $awayTeamName }}</li>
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
                    @if($broadcastChannel)
                    <span class="ml-4">
                        <i class="fas fa-tv mr-1"></i>{{ $broadcastChannel }}
                    </span>
                    @endif
                </div>
                
                <h1 class="text-3xl font-bold mb-2">{{ $homeTeamName }} vs {{ $awayTeamName }}</h1>
                <p class="text-gray-300">{{ $venue }} • {{ $eventDate->format('l, F j, Y • g:i A') }}</p>
            </div>
            
            <div class="mt-4 md:mt-0 text-center md:text-right">
                @if($eventStatus == 'scheduled')
                <div class="text-2xl font-bold mb-2">VS</div>
                <div class="text-gray-300">Starts at {{ $eventDate->format('H:i') }}</div>
                @else
                <div class="text-5xl font-bold mb-2">
                    {{ $homeScore }} - {{ $awayScore }}
                </div>
                @if($eventStatus == 'live' && $matchMinute)
                <div class="text-red-300 font-medium">{{ $matchMinute }}</div>
                @endif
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
                    @if($homeLogo && filter_var($homeLogo, FILTER_VALIDATE_URL))
                        <img src="{{ $homeLogo }}" alt="{{ $homeTeamName }}" class="w-20 h-20 object-contain">
                    @elseif($homeLogo && file_exists(public_path('storage/' . $homeLogo)))
                        <img src="{{ asset('storage/' . $homeLogo) }}" alt="{{ $homeTeamName }}" class="w-20 h-20 object-contain">
                    @else
                        <div class="w-20 h-20 rounded-full bg-gray-200 flex items-center justify-center">
                            <i class="fas fa-users text-gray-600 text-3xl"></i>
                        </div>
                    @endif
                </div>
                <h2 class="text-2xl font-bold text-gray-800">{{ $homeTeamName }}</h2>
                <p class="text-gray-600">{{ $homeCity }}</p>
                <div class="mt-4">
                    <div class="text-sm text-gray-500">Stadium</div>
                    <div class="font-medium">{{ $homeStadium }}</div>
                </div>
                <div class="mt-4">
                    <div class="text-sm text-gray-500">Founded</div>
                    <div class="font-medium">{{ $homeFounded }}</div>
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
                    <div class="text-lg font-bold text-gray-800">{{ $venue }}</div>
                </div>
                
                <div class="mb-6">
                    <div class="text-sm text-gray-500">LEAGUE</div>
                    <div class="text-lg font-bold text-gray-800">{{ $leagueName }}</div>
                    <div class="text-gray-600">{{ $leagueCountry }}</div>
                </div>
                
                <div class="space-y-3">
                    @if($eventStatus == 'live' && $eventObject)
                    <a href="{{ route('events.statistics', $eventObject->id) }}" 
                       class="block w-full bg-red-600 text-white py-3 rounded-lg font-bold hover:bg-red-700 transition text-center">
                        <i class="fas fa-chart-bar mr-2"></i>Live Statistics
                    </a>
                    @elseif($eventStatus == 'finished' && $eventObject)
                    <a href="{{ route('events.statistics', $eventObject->id) }}" 
                       class="block w-full bg-green-600 text-white py-3 rounded-lg font-bold hover:bg-green-700 transition text-center">
                        <i class="fas fa-chart-bar mr-2"></i>View Statistics
                    </a>
                    @else
                    <button class="w-full bg-blue-600 text-white py-3 rounded-lg font-bold hover:bg-blue-700 transition">
                        <i class="far fa-bell mr-2"></i>Set Reminder
                    </button>
                    @endif
                    @if($eventObject)
                    <a href="{{ route('events.highlights', $eventObject->id) }}" 
                       class="block w-full bg-gray-800 text-white py-3 rounded-lg font-bold hover:bg-black transition text-center">
                        <i class="fas fa-play mr-2"></i>Match Highlights
                    </a>
                    @endif
                </div>
            </div>
        </div>

        <!-- Away Team -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="text-center">
                <div class="w-24 h-24 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-4">
                    @if($awayLogo && filter_var($awayLogo, FILTER_VALIDATE_URL))
                        <img src="{{ $awayLogo }}" alt="{{ $awayTeamName }}" class="w-20 h-20 object-contain">
                    @elseif($awayLogo && file_exists(public_path('storage/' . $awayLogo)))
                        <img src="{{ asset('storage/' . $awayLogo) }}" alt="{{ $awayTeamName }}" class="w-20 h-20 object-contain">
                    @else
                        <div class="w-20 h-20 rounded-full bg-gray-200 flex items-center justify-center">
                            <i class="fas fa-users text-gray-600 text-3xl"></i>
                        </div>
                    @endif
                </div>
                <h2 class="text-2xl font-bold text-gray-800">{{ $awayTeamName }}</h2>
                <p class="text-gray-600">{{ $awayCity }}</p>
                <div class="mt-4">
                    <div class="text-sm text-gray-500">Stadium</div>
                    <div class="font-medium">{{ $awayStadium }}</div>
                </div>
                <div class="mt-4">
                    <div class="text-sm text-gray-500">Founded</div>
                    <div class="font-medium">{{ $awayFounded }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Head-to-Head Section -->
    @if($headToHead && $headToHead['total_matches'] > 0)
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-2xl font-bold text-gray-800 mb-4">Head-to-Head History</h2>
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div class="text-center p-4 bg-gray-50 rounded-lg">
                <div class="text-3xl font-bold text-gray-900">{{ $headToHead['total_matches'] }}</div>
                <div class="text-sm text-gray-600">Total Meetings</div>
            </div>
            <div class="text-center p-4 bg-red-50 rounded-lg">
                <div class="text-3xl font-bold text-red-700">{{ $headToHead['home_wins'] }}</div>
                <div class="text-sm text-gray-600">{{ $homeTeamShort }} Wins</div>
            </div>
            <div class="text-center p-4 bg-blue-50 rounded-lg">
                <div class="text-3xl font-bold text-blue-700">{{ $headToHead['draws'] }}</div>
                <div class="text-sm text-gray-600">Draws</div>
            </div>
            <div class="text-center p-4 bg-green-50 rounded-lg">
                <div class="text-3xl font-bold text-green-700">{{ $headToHead['away_wins'] }}</div>
                <div class="text-sm text-gray-600">{{ $awayTeamShort }} Wins</div>
            </div>
            <div class="text-center p-4 bg-gray-100 rounded-lg">
                <div class="text-xl font-bold text-gray-900">{{ $headToHead['home_goals'] }}:{{ $headToHead['away_goals'] }}</div>
                <div class="text-sm text-gray-600">Goals (H:A)</div>
            </div>
        </div>
    </div>
    @endif

    <!-- Comments Section -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden mt-8">
        <div class="border-b border-gray-200 px-6 py-4">
            <h2 class="text-xl font-bold text-gray-800 flex items-center">
                <i class="fas fa-comments mr-2 text-blue-600"></i>
                Match Discussion
                <span class="ml-2 text-gray-500 text-sm" id="comments-count">{{ $commentsCount }}</span>
            </h2>
        </div>
        
        <div class="p-6">
            <!-- Comment Form -->
            @auth
            <div class="mb-8">
                <form id="comment-form" class="space-y-4 comment-form" action="{{ route('comments.store') }}" method="POST">
                    @csrf
                    @if($eventObject)
                    <input type="hidden" name="commentable_id" value="{{ $eventObject->id }}">
                    @endif
                    <input type="hidden" name="commentable_type" value="App\Models\SportsEvent">
                    
                    <div class="flex items-start">
                        <div class="flex-shrink-0 mr-4">
                            @php
                                $user = auth()->user();
                                $userAvatar = $user->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($user->name) . '&background=random';
                            @endphp
                            <img src="{{ $userAvatar }}" 
                                 alt="{{ $user->name }}" 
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
            
            <!-- Comments Container -->
            <div id="comments-container">
                @if($commentsCount > 0)
                    <div class="space-y-6">
                        <!-- Pinned Comments -->
                        @foreach($pinnedComments as $comment)
                            @php
                                $isPinned = $comment->is_pinned ?? false;
                                $timeAgo = $comment->created_at ? $comment->created_at->diffForHumans() : 'Recently';
                            @endphp
                            @include('comments.partials.comment', [
                                'comment' => $comment,
                                'isPinned' => $isPinned,
                                'time_ago' => $timeAgo
                            ])
                        @endforeach
                        
                        <!-- Regular Comments -->
                        @foreach($regularComments as $comment)
                            @php
                                $isPinned = $comment->is_pinned ?? false;
                                $timeAgo = $comment->created_at ? $comment->created_at->diffForHumans() : 'Recently';
                            @endphp
                            @include('comments.partials.comment', [
                                'comment' => $comment,
                                'isPinned' => $isPinned,
                                'time_ago' => $timeAgo
                            ])
                        @endforeach
                    </div>
                    
                    <!-- Load More Button -->
                    @if($commentsCount > 10)
                    <div class="mt-8 text-center">
                        <button id="load-more-comments" 
                                class="px-6 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition font-medium"
                                data-page="2"
                                data-commentable-id="{{ $eventObject ? $eventObject->id : '' }}"
                                data-commentable-type="App\Models\SportsEvent">
                            Load More Comments
                        </button>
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
    
    <!-- Related Matches -->
    @if($relatedEvents->count() > 0)
    <div class="bg-white rounded-lg shadow mt-6">
        <div class="border-b border-gray-200 px-6 py-4">
            <h2 class="text-xl font-bold text-gray-800">Related Matches</h2>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-{{ min(3, $relatedEvents->count()) }} gap-4">
                @foreach($relatedEvents as $relatedEvent)
                    @php
                        $relatedId = $relatedEvent->id ?? 0;
                        $relatedStatus = $relatedEvent->status ?? 'scheduled';
                        $relatedHomeTeam = $relatedEvent->homeTeam ?? null;
                        $relatedAwayTeam = $relatedEvent->awayTeam ?? null;
                        $relatedLeague = $relatedEvent->league ?? null;
                        $relatedDate = $relatedEvent->event_date ?? null;
                        $relatedHomeScore = $relatedEvent->home_team_score ?? 0;
                        $relatedAwayScore = $relatedEvent->away_team_score ?? 0;
                        $relatedHomeTeamName = $relatedHomeTeam->name ?? 'Home Team';
                        $relatedAwayTeamName = $relatedAwayTeam->name ?? 'Away Team';
                    @endphp
                    <a href="{{ route('events.show', $relatedId) }}" 
                       class="border rounded-lg p-4 hover:border-red-300 hover:shadow-md transition">
                        <div class="flex items-center justify-between mb-2">
                            <div class="text-sm text-gray-600">{{ optional($relatedLeague)->name ?? 'Unknown League' }}</div>
                            <span class="px-2 py-1 text-xs rounded-full 
                                {{ $relatedStatus == 'live' ? 'bg-red-100 text-red-800' : 
                                   ($relatedStatus == 'finished' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800') }}">
                                {{ ucfirst($relatedStatus) }}
                            </span>
                        </div>
                        <div class="font-bold">
                            {{ $relatedHomeTeamName }} vs {{ $relatedAwayTeamName }}
                        </div>
                        <div class="text-sm text-gray-600 mt-1">
                            {{ optional($relatedDate)->format('M d • H:i') ?? 'Date not set' }}
                        </div>
                        @if($relatedStatus == 'finished' || $relatedStatus == 'live')
                        <div class="mt-2 text-lg font-bold">
                            {{ $relatedHomeScore }} - {{ $relatedAwayScore }}
                        </div>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </div>
    @endif
</div>
@endsection

@section('scripts')
<script>
// Comment System JavaScript
document.addEventListener('DOMContentLoaded', function() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    
    // Handle main comment form submission
    const commentForm = document.getElementById('comment-form');
    if (commentForm && csrfToken) {
        commentForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitButton = this.querySelector('button[type="submit"]');
            const originalText = submitButton.textContent;
            
            // Show loading state
            submitButton.disabled = true;
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Posting...';
            
            try {
                const response = await fetch(this.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    // Clear form
                    this.reset();
                    
                    // Add new comment to the list
                    if (data.html) {
                        const commentsContainer = document.querySelector('#comments-container');
                        if (commentsContainer) {
                            // Check if there's a "no comments" message to remove
                            const noCommentsMessage = commentsContainer.querySelector('.text-center');
                            if (noCommentsMessage) {
                                noCommentsMessage.remove();
                            }
                            
                            // Add new comment at the top
                            commentsContainer.insertAdjacentHTML('afterbegin', data.html);
                            
                            // Update comments count
                            const commentsCount = document.getElementById('comments-count');
                            if (commentsCount) {
                                let currentCount = parseInt(commentsCount.textContent) || 0;
                                commentsCount.textContent = currentCount + 1;
                            }
                        }
                    }
                    
                    // Show success message
                    showAlert('Comment posted successfully!', 'success');
                    
                } else {
                    showAlert(data.message || 'Error posting comment', 'error');
                    console.error('Comment error:', data.errors);
                }
            } catch (error) {
                console.error('Error:', error);
                showAlert('Network error. Please try again.', 'error');
            } finally {
                // Reset button state
                submitButton.disabled = false;
                submitButton.textContent = originalText;
            }
        });
    }
    
    // Show alert function
    function showAlert(message, type = 'info') {
        // Create alert element
        const alert = document.createElement('div');
        alert.className = `fixed top-4 right-4 px-6 py-3 rounded-lg shadow-lg z-50 transition-all duration-300 transform translate-x-full ${
            type === 'success' ? 'bg-green-100 text-green-800 border border-green-300' :
            type === 'error' ? 'bg-red-100 text-red-800 border border-red-300' :
            'bg-blue-100 text-blue-800 border border-blue-300'
        }`;
        alert.textContent = message;
        
        // Add to page
        document.body.appendChild(alert);
        
        // Animate in
        setTimeout(() => {
            alert.classList.remove('translate-x-full');
            alert.classList.add('translate-x-0');
        }, 10);
        
        // Remove after 3 seconds
        setTimeout(() => {
            alert.classList.remove('translate-x-0');
            alert.classList.add('translate-x-full');
            setTimeout(() => alert.remove(), 300);
        }, 3000);
    }
});
</script>
@endsection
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
            <form id="comment-form" class="space-y-4">
                @csrf
                @if($eventObject)
                <input type="hidden" name="commentable_id" value="{{ $eventObject->id }}">
                @endif
                <input type="hidden" name="commentable_type" value="event"> <!-- CHANGED FROM 'App\Models\SportsEvent' to 'event' -->
                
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
                                  id="comment-content"
                                  rows="4" 
                                  placeholder="Join the discussion about this match..."
                                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                  required></textarea>
                        <div id="content-error" class="text-red-600 text-sm mt-1 hidden"></div>
                        <div class="mt-3 flex justify-between items-center">
                            <div class="text-sm text-gray-500">
                                <i class="fas fa-info-circle mr-1"></i>
                                Be respectful in your comments
                            </div>
                            <button type="button" 
                                    id="submit-comment-btn"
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
                            data-commentable-type="event"> <!-- CHANGED TO 'event' -->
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
    
    // Handle comment form submission
    const submitCommentBtn = document.getElementById('submit-comment-btn');
    const commentContent = document.getElementById('comment-content');
    const contentError = document.getElementById('content-error');
    
    if (submitCommentBtn && commentContent && csrfToken) {
        submitCommentBtn.addEventListener('click', async function() {
            // Get form data
            const commentableId = document.querySelector('input[name="commentable_id"]')?.value;
            const commentableType = document.querySelector('input[name="commentable_type"]')?.value;
            const content = commentContent.value.trim();
            
            // Clear previous error
            if (contentError) {
                contentError.classList.add('hidden');
                contentError.textContent = '';
            }
            
            // Validate content
            if (!content || content.length < 3) {
                if (contentError) {
                    contentError.textContent = 'Comment must be at least 3 characters long';
                    contentError.classList.remove('hidden');
                }
                return;
            }
            
            // Prepare data
            const formData = {
                content: content,
                commentable_type: commentableType, // This should be 'event'
                commentable_id: commentableId,
                parent_id: null
            };
            
            console.log('Submitting comment:', formData);
            
            // Show loading state
            const originalText = submitCommentBtn.textContent;
            submitCommentBtn.disabled = true;
            submitCommentBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Posting...';
            
            try {
                const response = await fetch('{{ route("comments.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(formData)
                });

                const data = await response.json();

                if (data.success) {
                    // Clear form
                    commentContent.value = '';
                    
                    // Add new comment to the list
                    if (data.html) {
                        const commentsContainer = document.getElementById('comments-container');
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
                    // Show validation errors
                    if (data.errors) {
                        if (data.errors.content && contentError) {
                            contentError.textContent = data.errors.content[0];
                            contentError.classList.remove('hidden');
                        } else {
                            showAlert(data.message || 'Error posting comment', 'error');
                        }
                    } else {
                        showAlert(data.message || 'Error posting comment', 'error');
                    }
                    console.error('Comment error:', data.errors || data.message);
                }
            } catch (error) {
                console.error('Error:', error);
                showAlert('Network error. Please try again.', 'error');
            } finally {
                // Reset button state
                submitCommentBtn.disabled = false;
                submitCommentBtn.textContent = originalText;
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
    
    // Load more comments functionality
    const loadMoreBtn = document.getElementById('load-more-comments');
    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', async function() {
            const page = this.getAttribute('data-page');
            const commentableId = this.getAttribute('data-commentable-id');
            const commentableType = this.getAttribute('data-commentable-type');
            
            const originalText = this.textContent;
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Loading...';
            
            try {
                const response = await fetch(`{{ route("comments.ajax") }}?commentable_id=${commentableId}&commentable_type=${commentableType}&page=${page}&sort=recent`);
                const data = await response.json();
                
                if (data.success && data.html) {
                    const commentsContainer = document.getElementById('comments-container');
                    if (commentsContainer) {
                        // Append new comments
                        const tempDiv = document.createElement('div');
                        tempDiv.innerHTML = data.html;
                        commentsContainer.appendChild(tempDiv.firstChild);
                        
                        // Update page number
                        const nextPage = parseInt(page) + 1;
                        this.setAttribute('data-page', nextPage);
                        
                        // Hide button if no more comments
                        if (!data.has_more) {
                            this.style.display = 'none';
                        }
                    }
                }
            } catch (error) {
                console.error('Error loading more comments:', error);
            } finally {
                this.disabled = false;
                this.textContent = originalText;
            }
        });
    }
});
// Handle comment interactions (like, reply, etc.)
document.addEventListener('DOMContentLoaded', function() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    
    // ========== LIKE FUNCTIONALITY ==========
    // Handle comment likes
    document.addEventListener('click', function(e) {
        // Like comment
        if (e.target.closest('.like-comment-btn')) {
            e.preventDefault();
            const likeBtn = e.target.closest('.like-comment-btn');
            const commentId = likeBtn.getAttribute('data-comment-id');
            handleLikeComment(commentId, likeBtn);
        }
        
        // Like reply
        if (e.target.closest('.like-reply-btn')) {
            e.preventDefault();
            const likeBtn = e.target.closest('.like-reply-btn');
            const replyId = likeBtn.getAttribute('data-reply-id');
            handleLikeReply(replyId, likeBtn);
        }
    });
    
    // ========== REPLY FUNCTIONALITY ==========
    // Show/hide reply form
    document.addEventListener('click', function(e) {
        // Show reply form
        if (e.target.closest('.reply-comment-btn')) {
            e.preventDefault();
            const replyBtn = e.target.closest('.reply-comment-btn');
            const commentId = replyBtn.getAttribute('data-comment-id');
            
            // Hide all other reply forms
            document.querySelectorAll('.reply-form').forEach(form => {
                form.classList.add('hidden');
            });
            
            // Show this reply form
            const replyForm = document.getElementById(`reply-form-${commentId}`);
            if (replyForm) {
                replyForm.classList.remove('hidden');
                replyForm.querySelector('textarea').focus();
            }
        }
        
        // Cancel reply
        if (e.target.closest('.cancel-reply-btn')) {
            e.preventDefault();
            const cancelBtn = e.target.closest('.cancel-reply-btn');
            const commentId = cancelBtn.getAttribute('data-comment-id');
            
            const replyForm = document.getElementById(`reply-form-${commentId}`);
            if (replyForm) {
                replyForm.classList.add('hidden');
                replyForm.querySelector('textarea').value = '';
            }
        }
        
        // Submit reply
        if (e.target.closest('.reply-comment-form')) {
            e.preventDefault();
            const form = e.target.closest('.reply-comment-form');
            const submitBtn = form.querySelector('button[type="submit"]');
            const parentId = form.getAttribute('data-parent-id');
            
            handleSubmitReply(form, submitBtn, parentId);
        }
        
        // Show/hide replies
        if (e.target.closest('.view-replies-btn')) {
            e.preventDefault();
            const viewBtn = e.target.closest('.view-replies-btn');
            const commentId = viewBtn.getAttribute('data-comment-id');
            const repliesContainer = document.getElementById(`replies-${commentId}`);
            
            if (repliesContainer) {
                if (repliesContainer.classList.contains('hidden')) {
                    repliesContainer.classList.remove('hidden');
                    viewBtn.querySelector('i').classList.replace('fa-chevron-down', 'fa-chevron-up');
                } else {
                    repliesContainer.classList.add('hidden');
                    viewBtn.querySelector('i').classList.replace('fa-chevron-up', 'fa-chevron-down');
                }
            }
        }
    });
    
    // ========== ACTION MENUS ==========
    // Toggle comment actions menu
    document.addEventListener('click', function(e) {
        // Comment actions menu
        if (e.target.closest('.comment-actions-btn')) {
            e.preventDefault();
            const btn = e.target.closest('.comment-actions-btn');
            const menu = btn.nextElementSibling;
            
            // Close all other menus
            document.querySelectorAll('.comment-actions-menu').forEach(m => {
                if (m !== menu) m.classList.add('hidden');
            });
            
            // Toggle this menu
            menu.classList.toggle('hidden');
        }
        
        // Reply actions menu
        if (e.target.closest('.reply-actions-btn')) {
            e.preventDefault();
            const btn = e.target.closest('.reply-actions-btn');
            const menu = btn.nextElementSibling;
            
            // Close all other menus
            document.querySelectorAll('.reply-actions-menu').forEach(m => {
                if (m !== menu) m.classList.add('hidden');
            });
            
            // Toggle this menu
            menu.classList.toggle('hidden');
        }
        
        // Close menus when clicking outside
        if (!e.target.closest('.comment-actions-btn') && !e.target.closest('.comment-actions-menu')) {
            document.querySelectorAll('.comment-actions-menu').forEach(menu => {
                menu.classList.add('hidden');
            });
        }
        
        if (!e.target.closest('.reply-actions-btn') && !e.target.closest('.reply-actions-menu')) {
            document.querySelectorAll('.reply-actions-menu').forEach(menu => {
                menu.classList.add('hidden');
            });
        }
    });
    
    // ========== HELPER FUNCTIONS ==========
    
    // Handle comment like
    async function handleLikeComment(commentId, likeBtn) {
        if (!csrfToken) {
            showAlert('Authentication error. Please refresh the page.', 'error');
            return;
        }
        
        const heartIcon = likeBtn.querySelector('i');
        const likesCount = likeBtn.querySelector('.likes-count');
        const isLiked = likeBtn.getAttribute('data-liked') === 'true';
        
        try {
            const response = await fetch(`/comments/${commentId}/like`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Update UI
                if (data.liked) {
                    heartIcon.classList.add('text-red-600');
                    likeBtn.setAttribute('data-liked', 'true');
                } else {
                    heartIcon.classList.remove('text-red-600');
                    likeBtn.setAttribute('data-liked', 'false');
                }
                
                // Update likes count
                if (likesCount) {
                    likesCount.textContent = data.likes_count;
                }
            } else {
                showAlert(data.message || 'Failed to like comment', 'error');
            }
        } catch (error) {
            console.error('Error liking comment:', error);
            showAlert('Network error. Please try again.', 'error');
        }
    }
    
    // Handle reply like
    async function handleLikeReply(replyId, likeBtn) {
        if (!csrfToken) {
            showAlert('Authentication error. Please refresh the page.', 'error');
            return;
        }
        
        const heartIcon = likeBtn.querySelector('i');
        const likesCount = likeBtn.querySelector('.likes-count');
        const isLiked = likeBtn.getAttribute('data-liked') === 'true';
        
        try {
            // Since replies are also comments, use the same endpoint
            const response = await fetch(`/comments/${replyId}/like`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Update UI
                if (data.liked) {
                    heartIcon.classList.add('text-red-600');
                    likeBtn.setAttribute('data-liked', 'true');
                } else {
                    heartIcon.classList.remove('text-red-600');
                    likeBtn.setAttribute('data-liked', 'false');
                }
                
                // Update likes count
                if (likesCount) {
                    likesCount.textContent = data.likes_count;
                }
            } else {
                showAlert(data.message || 'Failed to like reply', 'error');
            }
        } catch (error) {
            console.error('Error liking reply:', error);
            showAlert('Network error. Please try again.', 'error');
        }
    }
    
    // Handle reply submission
    async function handleSubmitReply(form, submitBtn, parentId) {
        if (!csrfToken) {
            showAlert('Authentication error. Please refresh the page.', 'error');
            return;
        }
        
        const textarea = form.querySelector('textarea[name="content"]');
        const content = textarea.value.trim();
        
        if (!content || content.length < 3) {
            showAlert('Reply must be at least 3 characters long', 'error');
            return;
        }
        
        const formData = new FormData(form);
        const commentableId = formData.get('commentable_id');
        const commentableType = formData.get('commentable_type');
        
        const data = {
            content: content,
            commentable_id: commentableId,
            commentable_type: commentableType,
            parent_id: parentId
        };
        
        // Show loading
        const originalText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Posting...';
        
        try {
            const response = await fetch('{{ route("comments.store") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(data)
            });
            
            const responseData = await response.json();
            
            if (responseData.success) {
                // Clear form
                textarea.value = '';
                form.closest('.reply-form').classList.add('hidden');
                
                // Add reply to the list
                if (responseData.html) {
                    const repliesContainer = document.getElementById(`replies-${parentId}`);
                    if (repliesContainer) {
                        // Make sure replies container is visible
                        repliesContainer.classList.remove('hidden');
                        
                        // Add new reply
                        const tempDiv = document.createElement('div');
                        tempDiv.innerHTML = responseData.html;
                        repliesContainer.appendChild(tempDiv.firstChild);
                        
                        // Update reply count
                        const viewBtn = document.querySelector(`[data-comment-id="${parentId}"] .view-replies-btn`);
                        if (viewBtn) {
                            const countSpan = viewBtn.querySelector('.reply-count');
                            if (countSpan) {
                                const currentCount = parseInt(countSpan.textContent) || 0;
                                countSpan.textContent = `${currentCount + 1} ${currentCount + 1 === 1 ? 'reply' : 'replies'}`;
                            }
                        }
                    }
                }
                
                showAlert('Reply posted successfully!', 'success');
                
            } else {
                if (responseData.errors) {
                    let errorMsg = '';
                    Object.values(responseData.errors).forEach(errors => {
                        errorMsg += errors[0] + ' ';
                    });
                    showAlert(errorMsg.trim(), 'error');
                } else {
                    showAlert(responseData.message || 'Failed to post reply', 'error');
                }
            }
        } catch (error) {
            console.error('Error posting reply:', error);
            showAlert('Network error. Please try again.', 'error');
        } finally {
            // Reset button
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    }
    
    // ========== DELETE FUNCTIONALITY ==========
    // Handle comment deletion
    document.addEventListener('click', function(e) {
        // Delete comment
        if (e.target.closest('.delete-comment-btn')) {
            e.preventDefault();
            const deleteBtn = e.target.closest('.delete-comment-btn');
            const commentId = deleteBtn.getAttribute('data-comment-id');
            
            if (confirm('Are you sure you want to delete this comment?')) {
                handleDeleteComment(commentId);
            }
        }
        
        // Delete reply
        if (e.target.closest('.delete-reply-btn')) {
            e.preventDefault();
            const deleteBtn = e.target.closest('.delete-reply-btn');
            const replyId = deleteBtn.getAttribute('data-reply-id');
            
            if (confirm('Are you sure you want to delete this reply?')) {
                handleDeleteComment(replyId);
            }
        }
    });
    
    async function handleDeleteComment(commentId) {
        if (!csrfToken) {
            showAlert('Authentication error. Please refresh the page.', 'error');
            return;
        }
        
        try {
            const response = await fetch(`/comments/${commentId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Remove comment from UI
                const commentElement = document.getElementById(`comment-${commentId}`);
                const replyElement = document.querySelector(`[data-reply-id="${commentId}"]`);
                
                if (commentElement) {
                    commentElement.remove();
                    
                    // Update comments count
                    const commentsCount = document.getElementById('comments-count');
                    if (commentsCount) {
                        let currentCount = parseInt(commentsCount.textContent) || 0;
                        commentsCount.textContent = Math.max(0, currentCount - 1);
                    }
                }
                
                if (replyElement) {
                    replyElement.remove();
                    
                    // Update reply count for parent comment
                    const parentId = replyElement.closest('.replies-container')?.id?.replace('replies-', '');
                    if (parentId) {
                        const viewBtn = document.querySelector(`[data-comment-id="${parentId}"] .view-replies-btn`);
                        if (viewBtn) {
                            const countSpan = viewBtn.querySelector('.reply-count');
                            if (countSpan) {
                                const currentCount = parseInt(countSpan.textContent) || 0;
                                countSpan.textContent = `${Math.max(0, currentCount - 1)} ${Math.max(0, currentCount - 1) === 1 ? 'reply' : 'replies'}`;
                            }
                        }
                    }
                }
                
                showAlert('Comment deleted successfully', 'success');
            } else {
                showAlert(data.message || 'Failed to delete comment', 'error');
            }
        } catch (error) {
            console.error('Error deleting comment:', error);
            showAlert('Network error. Please try again.', 'error');
        }
    }
    
    // Show alert function (keep your existing one or use this)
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
@extends('layouts.app')

@section('title', $formattedEvent['home_team']['name'] . ' vs ' . $formattedEvent['away_team']['name'] . ' - Match Details')

@php
    // Determine which event data to use
    $useFormattedEvent = isset($formattedEvent) && is_array($formattedEvent);
    $eventObject = $event; // Eloquent model
    $eventArray = $formattedEvent ?? []; // Formatted array
    
    // Helper function to get data from either source
    function getEventData($object, $array, $key, $default = null) {
        if (is_array($array) && array_key_exists($key, $array)) {
            return $array[$key];
        }
        
        if (is_object($object)) {
            if (str_contains($key, '.')) {
                $keys = explode('.', $key);
                $value = $object;
                foreach ($keys as $k) {
                    if (is_object($value) && property_exists($value, $k)) {
                        $value = $value->$k;
                    } else {
                        return $default;
                    }
                }
                return $value;
            }
            
            if (property_exists($object, $key)) {
                return $object->$key;
            }
        }
        
        return $default;
    }
    
    // Get event data
    $eventStatus = getEventData($eventObject, $eventArray, 'status', 'scheduled');
    $homeTeamData = getEventData($eventObject, $eventArray, 'home_team', []);
    $awayTeamData = getEventData($eventObject, $eventArray, 'away_team', []);
    $leagueData = getEventData($eventObject, $eventArray, 'league', []);
    
    // Get scores
    $homeScore = getEventData($eventObject, $eventArray, 'home_team_score', 0);
    $awayScore = getEventData($eventObject, $eventArray, 'away_team_score', 0);
    
    // Format date
    $eventDate = getEventData($eventObject, $eventArray, 'event_date');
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
    
    // Team names
    $homeTeamName = is_array($homeTeamData) ? ($homeTeamData['name'] ?? 'Home Team') : 
                   (is_object($homeTeamData) ? ($homeTeamData->name ?? 'Home Team') : 'Home Team');
    $awayTeamName = is_array($awayTeamData) ? ($awayTeamData['name'] ?? 'Away Team') : 
                   (is_object($awayTeamData) ? ($awayTeamData->name ?? 'Away Team') : 'Away Team');
    
    $homeTeamShort = is_array($homeTeamData) ? ($homeTeamData['short_name'] ?? $homeTeamName) : 
                    (is_object($homeTeamData) ? ($homeTeamData->short_name ?? $homeTeamName) : $homeTeamName);
    $awayTeamShort = is_array($awayTeamData) ? ($awayTeamData['short_name'] ?? $awayTeamName) : 
                    (is_object($awayTeamData) ? ($awayTeamData->short_name ?? $awayTeamName) : $awayTeamName);
    
    // League name
    $leagueName = is_array($leagueData) ? ($leagueData['name'] ?? 'Unknown League') : 
                 (is_object($leagueData) ? ($leagueData->name ?? 'Unknown League') : 'Unknown League');
    
    // Related events
    $hasFormattedRelatedEvents = isset($formattedRelatedEvents) && is_iterable($formattedRelatedEvents);
    $hasRawRelatedEvents = isset($rawRelatedEvents) && $rawRelatedEvents->count() > 0;
    
    if ($hasFormattedRelatedEvents) {
        $relatedEvents = $formattedRelatedEvents;
        $useFormattedRelatedEvents = true;
    } elseif ($hasRawRelatedEvents) {
        $relatedEvents = $rawRelatedEvents;
        $useFormattedRelatedEvents = false;
    } else {
        $relatedEvents = collect();
        $useFormattedRelatedEvents = false;
    }
    
    // Comments data
    $commentsCount = $eventObject->comments()->whereNull('parent_id')->count();
    $pinnedComments = $eventObject->comments()->where('is_pinned', true)->whereNull('parent_id')->get();
    $regularComments = $eventObject->comments()->where('is_pinned', false)->whereNull('parent_id')->take(10)->get();
@endphp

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
                    @if(getEventData($eventObject, $eventArray, 'broadcast_channel'))
                    <span class="ml-4">
                        <i class="fas fa-tv mr-1"></i>{{ getEventData($eventObject, $eventArray, 'broadcast_channel') }}
                    </span>
                    @endif
                </div>
                
                <h1 class="text-3xl font-bold mb-2">{{ $homeTeamName }} vs {{ $awayTeamName }}</h1>
                <p class="text-gray-300">{{ getEventData($eventObject, $eventArray, 'venue', 'Venue not specified') }} • {{ $eventDate->format('l, F j, Y • g:i A') }}</p>
            </div>
            
            <div class="mt-4 md:mt-0 text-center md:text-right">
                @if($eventStatus == 'scheduled')
                <div class="text-2xl font-bold mb-2">VS</div>
                <div class="text-gray-300">Starts at {{ $eventDate->format('H:i') }}</div>
                @else
                <div class="text-5xl font-bold mb-2">
                    {{ $homeScore }} - {{ $awayScore }}
                </div>
                @if($eventStatus == 'live')
                <div class="text-red-300 font-medium">{{ getEventData($eventObject, $eventArray, 'match_minute', rand(60, 90)) }}'</div>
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
                    @if(is_array($homeTeamData) && isset($homeTeamData['logo']) && $homeTeamData['logo'])
                        <img src="{{ $homeTeamData['logo'] }}" alt="{{ $homeTeamName }}" class="w-20 h-20 object-contain">
                    @elseif(is_object($homeTeamData) && $homeTeamData->logo)
                        <img src="{{ $homeTeamData->logo }}" alt="{{ $homeTeamName }}" class="w-20 h-20 object-contain">
                    @else
                        <i class="fas fa-users text-gray-600 text-3xl"></i>
                    @endif
                </div>
                <h2 class="text-2xl font-bold text-gray-800">{{ $homeTeamName }}</h2>
                <p class="text-gray-600">
                    {{ is_array($homeTeamData) ? ($homeTeamData['city'] ?? 'Unknown City') : 
                       (is_object($homeTeamData) ? ($homeTeamData->city ?? 'Unknown City') : 'Unknown City') }}
                </p>
                <div class="mt-4">
                    <div class="text-sm text-gray-500">Stadium</div>
                    <div class="font-medium">
                        {{ is_array($homeTeamData) ? ($homeTeamData['stadium'] ?? 'Unknown Stadium') : 
                           (is_object($homeTeamData) ? ($homeTeamData->stadium ?? 'Unknown Stadium') : 'Unknown Stadium') }}
                    </div>
                </div>
                <div class="mt-4">
                    <div class="text-sm text-gray-500">Founded</div>
                    <div class="font-medium">
                        {{ is_array($homeTeamData) ? ($homeTeamData['founded_year'] ?? 'N/A') : 
                           (is_object($homeTeamData) ? ($homeTeamData->founded_year ?? 'N/A') : 'N/A') }}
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
                    <div class="text-lg font-bold text-gray-800">{{ getEventData($eventObject, $eventArray, 'venue', 'Venue not specified') }}</div>
                </div>
                
                <div class="mb-6">
                    <div class="text-sm text-gray-500">LEAGUE</div>
                    <div class="text-lg font-bold text-gray-800">{{ $leagueName }}</div>
                    <div class="text-gray-600">
                        {{ is_array($leagueData) ? ($leagueData['country'] ?? 'Unknown Country') : 
                           (is_object($leagueData) ? ($leagueData->country ?? 'Unknown Country') : 'Unknown Country') }}
                    </div>
                </div>
                
                <div class="space-y-3">
                    @if($eventStatus == 'live')
                    <a href="{{ route('events.statistics', $eventObject->id) }}" 
                       class="block w-full bg-red-600 text-white py-3 rounded-lg font-bold hover:bg-red-700 transition text-center">
                        <i class="fas fa-chart-bar mr-2"></i>Live Statistics
                    </a>
                    @elseif($eventStatus == 'finished')
                    <a href="{{ route('events.statistics', $eventObject->id) }}" 
                       class="block w-full bg-green-600 text-white py-3 rounded-lg font-bold hover:bg-green-700 transition text-center">
                        <i class="fas fa-chart-bar mr-2"></i>View Statistics
                    </a>
                    @else
                    <button class="w-full bg-blue-600 text-white py-3 rounded-lg font-bold hover:bg-blue-700 transition">
                        <i class="far fa-bell mr-2"></i>Set Reminder
                    </button>
                    @endif
                    <a href="{{ route('events.highlights', $eventObject->id) }}" 
                       class="block w-full bg-gray-800 text-white py-3 rounded-lg font-bold hover:bg-black transition text-center">
                        <i class="fas fa-play mr-2"></i>Match Highlights
                    </a>
                </div>
            </div>
        </div>

        <!-- Away Team -->
        <div class="bg-white rounded-lg shadow p-6">
            <div class="text-center">
                <div class="w-24 h-24 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-4">
                    @if(is_array($awayTeamData) && isset($awayTeamData['logo']) && $awayTeamData['logo'])
                        <img src="{{ $awayTeamData['logo'] }}" alt="{{ $awayTeamName }}" class="w-20 h-20 object-contain">
                    @elseif(is_object($awayTeamData) && $awayTeamData->logo)
                        <img src="{{ $awayTeamData->logo }}" alt="{{ $awayTeamName }}" class="w-20 h-20 object-contain">
                    @else
                        <i class="fas fa-users text-gray-600 text-3xl"></i>
                    @endif
                </div>
                <h2 class="text-2xl font-bold text-gray-800">{{ $awayTeamName }}</h2>
                <p class="text-gray-600">
                    {{ is_array($awayTeamData) ? ($awayTeamData['city'] ?? 'Unknown City') : 
                       (is_object($awayTeamData) ? ($awayTeamData->city ?? 'Unknown City') : 'Unknown City') }}
                </p>
                <div class="mt-4">
                    <div class="text-sm text-gray-500">Stadium</div>
                    <div class="font-medium">
                        {{ is_array($awayTeamData) ? ($awayTeamData['stadium'] ?? 'Unknown Stadium') : 
                           (is_object($awayTeamData) ? ($awayTeamData->stadium ?? 'Unknown Stadium') : 'Unknown Stadium') }}
                    </div>
                </div>
                <div class="mt-4">
                    <div class="text-sm text-gray-500">Founded</div>
                    <div class="font-medium">
                        {{ is_array($awayTeamData) ? ($awayTeamData['founded_year'] ?? 'N/A') : 
                           (is_object($awayTeamData) ? ($awayTeamData->founded_year ?? 'N/A') : 'N/A') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Comments Section - FULLY UPDATED -->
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
                    <input type="hidden" name="commentable_id" value="{{ $eventObject->id }}">
                    <input type="hidden" name="commentable_type" value="event">
                    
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
            
            <!-- Comments Container -->
            <div id="comments-container">
                @if($commentsCount > 0)
                    <div class="space-y-6">
                        <!-- Pinned Comments -->
                        @foreach($pinnedComments as $comment)
                            @php
                                $isPinned = $comment->is_pinned;
                                $timeAgo = $comment->created_at->diffForHumans();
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
                                $isPinned = $comment->is_pinned;
                                $timeAgo = $comment->created_at->diffForHumans();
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
                                data-commentable-id="{{ $eventObject->id }}"
                                data-commentable-type="event">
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
                    @if($useFormattedRelatedEvents)
                        @php
                            $relatedId = $relatedEvent['id'] ?? 0;
                            $relatedStatus = $relatedEvent['status'] ?? 'scheduled';
                            $relatedHomeTeam = $relatedEvent['home_team'] ?? [];
                            $relatedAwayTeam = $relatedEvent['away_team'] ?? [];
                            $relatedLeague = $relatedEvent['league'] ?? [];
                            $relatedDate = $relatedEvent['datetime'] ?? null;
                            $relatedHomeScore = $relatedEvent['home_team']['score'] ?? 0;
                            $relatedAwayScore = $relatedEvent['away_team']['score'] ?? 0;
                        @endphp
                        <a href="{{ route('events.show', $relatedId) }}" 
                           class="border rounded-lg p-4 hover:border-red-300 hover:shadow-md transition">
                            <div class="flex items-center justify-between mb-2">
                                <div class="text-sm text-gray-600">{{ $relatedLeague['name'] ?? 'Unknown League' }}</div>
                                <span class="px-2 py-1 text-xs rounded-full 
                                    {{ $relatedStatus == 'live' ? 'bg-red-100 text-red-800' : 
                                       ($relatedStatus == 'finished' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800') }}">
                                    {{ ucfirst($relatedStatus) }}
                                </span>
                            </div>
                            <div class="font-bold">
                                {{ $relatedHomeTeam['short_name'] ?? 'HOME' }} vs {{ $relatedAwayTeam['short_name'] ?? 'AWAY' }}
                            </div>
                            <div class="text-sm text-gray-600 mt-1">
                                @if($relatedDate)
                                    {{ \Carbon\Carbon::parse($relatedDate)->format('M d • H:i') }}
                                @else
                                    Date not set
                                @endif
                            </div>
                            @if($relatedStatus == 'finished')
                            <div class="mt-2 text-lg font-bold">
                                {{ $relatedHomeScore }} - {{ $relatedAwayScore }}
                            </div>
                            @endif
                        </a>
                    @else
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
                            <div class="font-bold">
                                {{ optional($relatedEvent->homeTeam)->short_name ?? 'HOME' }} vs {{ optional($relatedEvent->awayTeam)->short_name ?? 'AWAY' }}
                            </div>
                            <div class="text-sm text-gray-600 mt-1">
                                {{ optional($relatedEvent->event_date)->format('M d • H:i') ?? 'Date not set' }}
                            </div>
                            @if($relatedEvent->status == 'finished')
                            <div class="mt-2 text-lg font-bold">
                                {{ $relatedEvent->home_team_score ?? 0 }} - {{ $relatedEvent->away_team_score ?? 0 }}
                            </div>
                            @endif
                        </a>
                    @endif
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
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    
    // Handle main comment form submission
    const commentForm = document.getElementById('comment-form');
    if (commentForm) {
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
                    
                    // Initialize event listeners for the new comment
                    initializeCommentListeners(document.querySelector(`#comment-${data.comment.id}`));
                    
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
    
    // Function to initialize comment listeners
    function initializeCommentListeners(commentElement) {
        if (!commentElement) return;
        
        // Like button
        const likeBtn = commentElement.querySelector('.like-comment-btn');
        if (likeBtn) {
            likeBtn.addEventListener('click', handleLike);
        }
        
        // Reply button
        const replyBtn = commentElement.querySelector('.reply-comment-btn');
        if (replyBtn) {
            replyBtn.addEventListener('click', toggleReplyForm);
        }
        
        // View replies button
        const viewRepliesBtn = commentElement.querySelector('.view-replies-btn');
        if (viewRepliesBtn) {
            viewRepliesBtn.addEventListener('click', toggleReplies);
        }
        
        // Actions menu button
        const actionsBtn = commentElement.querySelector('.comment-actions-btn');
        if (actionsBtn) {
            actionsBtn.addEventListener('click', toggleActionsMenu);
        }
        
        // Edit button
        const editBtn = commentElement.querySelector('.edit-comment-btn');
        if (editBtn) {
            editBtn.addEventListener('click', handleEdit);
        }
        
        // Delete button
        const deleteBtn = commentElement.querySelector('.delete-comment-btn');
        if (deleteBtn) {
            deleteBtn.addEventListener('click', handleDelete);
        }
        
        // Pin button
        const pinBtn = commentElement.querySelector('.pin-comment-btn');
        if (pinBtn) {
            pinBtn.addEventListener('click', handlePin);
        }
        
        // Reply form submission
        const replyForm = commentElement.querySelector('.reply-comment-form');
        if (replyForm) {
            replyForm.addEventListener('submit', handleReplySubmit);
        }
        
        // Cancel reply button
        const cancelReplyBtn = commentElement.querySelector('.cancel-reply-btn');
        if (cancelReplyBtn) {
            cancelReplyBtn.addEventListener('click', function() {
                this.closest('.reply-form').classList.add('hidden');
            });
        }
    }
    
    // Initialize existing comments
    document.querySelectorAll('.comment-item').forEach(comment => {
        initializeCommentListeners(comment);
    });
    
    // Handle like
    async function handleLike(e) {
        const button = e.currentTarget;
        const commentId = button.closest('.comment-item').dataset.commentId;
        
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
                // Update like count
                const likesCount = button.querySelector('.likes-count');
                if (likesCount) {
                    likesCount.textContent = data.likes_count;
                }
                
                // Update icon
                const icon = button.querySelector('i');
                if (data.liked) {
                    icon.classList.add('text-red-600');
                    button.dataset.liked = 'true';
                } else {
                    icon.classList.remove('text-red-600');
                    button.dataset.liked = 'false';
                }
            }
        } catch (error) {
            console.error('Error:', error);
            showAlert('Error liking comment', 'error');
        }
    }
    
    // Toggle reply form
    function toggleReplyForm(e) {
        const button = e.currentTarget;
        const commentItem = button.closest('.comment-item');
        const replyForm = commentItem.querySelector('.reply-form');
        replyForm.classList.toggle('hidden');
    }
    
    // Toggle replies visibility
    function toggleReplies(e) {
        const button = e.currentTarget;
        const commentItem = button.closest('.comment-item');
        const repliesContainer = commentItem.querySelector('.replies-container');
        const icon = button.querySelector('i');
        
        if (repliesContainer.classList.contains('hidden')) {
            // Load replies if not loaded
            if (repliesContainer.children.length === 0) {
                loadReplies(commentItem.dataset.commentId, repliesContainer);
            }
            repliesContainer.classList.remove('hidden');
            icon.classList.replace('fa-chevron-down', 'fa-chevron-up');
        } else {
            repliesContainer.classList.add('hidden');
            icon.classList.replace('fa-chevron-up', 'fa-chevron-down');
        }
    }
    
    // Load replies
    async function loadReplies(commentId, container) {
        try {
            const response = await fetch(`/comments/${commentId}/replies`);
            const data = await response.json();
            
            if (data.success && data.html) {
                container.innerHTML = data.html;
            }
        } catch (error) {
            console.error('Error loading replies:', error);
        }
    }
    
    // Toggle actions menu
    function toggleActionsMenu(e) {
        e.stopPropagation();
        const button = e.currentTarget;
        const menu = button.nextElementSibling;
        menu.classList.toggle('hidden');
        
        // Close other open menus
        document.querySelectorAll('.comment-actions-menu').forEach(otherMenu => {
            if (otherMenu !== menu && !otherMenu.classList.contains('hidden')) {
                otherMenu.classList.add('hidden');
            }
        });
    }
    
    // Close menus when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.comment-actions-btn')) {
            document.querySelectorAll('.comment-actions-menu').forEach(menu => {
                menu.classList.add('hidden');
            });
        }
    });
    
    // Handle edit
    async function handleEdit(e) {
        const button = e.currentTarget;
        const commentItem = button.closest('.comment-item');
        const commentId = commentItem.dataset.commentId;
        const contentDiv = commentItem.querySelector('.comment-content p');
        const currentContent = contentDiv.textContent.trim();

        const newContent = prompt('Edit your comment:', currentContent);
        
        if (newContent !== null && newContent !== currentContent) {
            try {
                const response = await fetch(`/comments/${commentId}`, {
                    method: 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ content: newContent })
                });

                const data = await response.json();

                if (data.success) {
                    contentDiv.textContent = newContent;
                    
                    // Show edited indicator
                    const editedSpan = commentItem.querySelector('.comment-content span');
                    if (!editedSpan) {
                        contentDiv.insertAdjacentHTML('afterend', '<span class="text-xs text-gray-500 italic">(edited)</span>');
                    }
                    
                    showAlert('Comment updated successfully!', 'success');
                } else {
                    showAlert(data.message || 'Error updating comment', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showAlert('Network error. Please try again.', 'error');
            }
        }
    }
    
    // Handle delete
    async function handleDelete(e) {
        const button = e.currentTarget;
        const commentItem = button.closest('.comment-item');
        const commentId = commentItem.dataset.commentId;

        if (!confirm('Are you sure you want to delete this comment?')) {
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
                // Remove comment from DOM
                commentItem.remove();
                
                // Update comments count
                const commentsCount = document.getElementById('comments-count');
                if (commentsCount) {
                    let currentCount = parseInt(commentsCount.textContent) || 0;
                    commentsCount.textContent = Math.max(0, currentCount - 1);
                }
                
                showAlert('Comment deleted successfully!', 'success');
            } else {
                showAlert(data.message || 'Error deleting comment', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showAlert('Network error. Please try again.', 'error');
        }
    }
    
    // Handle pin
    async function handlePin(e) {
        const button = e.currentTarget;
        const commentItem = button.closest('.comment-item');
        const commentId = commentItem.dataset.commentId;

        try {
            const response = await fetch(`/comments/${commentId}/pin`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                }
            });

            const data = await response.json();

            if (data.success) {
                // Toggle pinned styling
                if (data.pinned) {
                    commentItem.classList.add('border-yellow-300', 'bg-yellow-50');
                    button.innerHTML = '<i class="fas fa-thumbtack mr-2"></i>Unpin';
                } else {
                    commentItem.classList.remove('border-yellow-300', 'bg-yellow-50');
                    button.innerHTML = '<i class="fas fa-thumbtack mr-2"></i>Pin';
                }
                
                // Hide menu
                button.closest('.comment-actions-menu').classList.add('hidden');
                
                showAlert(data.message, 'success');
            } else {
                showAlert(data.message || 'Error pinning comment', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showAlert('Network error. Please try again.', 'error');
        }
    }
    
    // Handle reply submission
    async function handleReplySubmit(e) {
        e.preventDefault();
        const form = e.target;
        const parentId = form.dataset.parentId;
        const formData = new FormData(form);
        const submitButton = form.querySelector('button[type="submit"]');
        const originalText = submitButton.textContent;
        
        // Add parent_id to form data
        formData.append('parent_id', parentId);
        formData.append('commentable_id', '{{ $eventObject->id }}');
        formData.append('commentable_type', 'event');

        // Show loading state
        submitButton.disabled = true;
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Posting...';

        try {
            const response = await fetch('/comments', {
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
                form.reset();
                
                // Hide reply form
                form.closest('.reply-form').classList.add('hidden');
                
                // Add reply to the list
                if (data.html) {
                    const commentItem = form.closest('.comment-item');
                    const repliesContainer = commentItem.querySelector('.replies-container');
                    
                    if (repliesContainer) {
                        // Show container if hidden
                        repliesContainer.classList.remove('hidden');
                        
                        // Add reply
                        repliesContainer.insertAdjacentHTML('beforeend', data.html);
                        
                        // Update reply count
                        const viewRepliesBtn = commentItem.querySelector('.view-replies-btn');
                        if (viewRepliesBtn) {
                            const countSpan = viewRepliesBtn.querySelector('.reply-count');
                            const currentCount = parseInt(countSpan.textContent) || 0;
                            countSpan.textContent = `${currentCount + 1} replies`;
                            
                            // Update icon
                            viewRepliesBtn.querySelector('i').classList.replace('fa-chevron-down', 'fa-chevron-up');
                        }
                    }
                }
                
                showAlert('Reply posted successfully!', 'success');
            } else {
                showAlert(data.message || 'Error posting reply', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            showAlert('Network error. Please try again.', 'error');
        } finally {
            // Reset button state
            submitButton.disabled = false;
            submitButton.textContent = originalText;
        }
    }
    
    // Load more comments
    const loadMoreBtn = document.getElementById('load-more-comments');
    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', async function() {
            const page = this.dataset.page;
            const commentableId = this.dataset.commentableId;
            const commentableType = this.dataset.commentableType;
            
            try {
                const response = await fetch(`/ajax/comments?commentable_id=${commentableId}&commentable_type=${commentableType}&page=${page}`);
                const data = await response.json();
                
                if (data.success && data.html) {
                    // Append new comments
                    const commentsContainer = document.getElementById('comments-container');
                    const commentsList = commentsContainer.querySelector('.space-y-6');
                    commentsList.insertAdjacentHTML('beforeend', data.html);
                    
                    // Update page number
                    this.dataset.page = parseInt(page) + 1;
                    
                    // Initialize listeners for new comments
                    const newComments = commentsList.querySelectorAll('.comment-item');
                    newComments.forEach(comment => {
                        if (!comment.dataset.initialized) {
                            initializeCommentListeners(comment);
                            comment.dataset.initialized = 'true';
                        }
                    });
                    
                    // Hide button if no more pages
                    if (data.comments.current_page >= data.comments.last_page) {
                        this.style.display = 'none';
                    }
                }
            } catch (error) {
                console.error('Error loading more comments:', error);
                showAlert('Error loading more comments', 'error');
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
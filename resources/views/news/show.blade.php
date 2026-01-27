@extends('layouts.app')

@section('title', $news->title)
@section('description', $news->excerpt)
@section('og:image', $news->image ? asset('storage/' . $news->image) : '')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="max-w-4xl mx-auto">
        <!-- Breadcrumb -->
        <nav class="flex mb-6" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-1 md:space-x-3">
                <li class="inline-flex items-center">
                    <a href="{{ route('home') }}" class="inline-flex items-center text-sm font-medium text-gray-700 hover:text-blue-600">
                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z" />
                        </svg>
                        Home
                    </a>
                </li>
                <li>
                    <div class="flex items-center">
                        <svg class="w-6 h-6 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                        <a href="{{ route('news.index') }}" class="ml-1 text-sm font-medium text-gray-700 hover:text-blue-600 md:ml-2">News</a>
                    </div>
                </li>
                @if($news->categories && $news->categories->isNotEmpty())
                    @foreach($news->categories as $category)
                    <li>
                        <div class="flex items-center">
                            <svg class="w-6 h-6 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                            </svg>
                            <a href="{{ route('news.category', $category->slug) }}" class="ml-1 text-sm font-medium text-gray-700 hover:text-blue-600 md:ml-2">{{ $category->name }}</a>
                        </div>
                    </li>
                    @endforeach
                @endif
            </ol>
        </nav>

        <!-- Article Header -->
        <article>
            <header class="mb-8">
                <!-- Categories & Breaking Badge -->
                <div class="flex flex-wrap items-center gap-2 mb-4">
                    @if($news->categories && $news->categories->isNotEmpty())
                        @foreach($news->categories as $category)
                        <a href="{{ route('news.category', $category->slug) }}" class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium hover:opacity-80 transition-opacity" style="background-color: {{ $category->color }}20; color: {{ $category->color }};">
                            {{ $category->name }}
                        </a>
                        @endforeach
                    @endif
                    @if($news->is_breaking)
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">
                        <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M12.395 2.553a1 1 0 00-1.45-.385c-.345.23-.614.558-.822.88-.214.33-.403.713-.57 1.116-.334.804-.614 1.768-.84 2.734a31.365 31.365 0 00-.613 3.58 2.64 2.64 0 01-.945-1.067c-.328-.68-.398-1.534-.398-2.654A1 1 0 005.05 6.05 6.981 6.981 0 003 11a7 7 0 1011.95-4.95c-.592-.591-.98-.985-1.348-1.467-.363-.476-.724-1.063-1.207-2.03zM12.12 15.12A3 3 0 017 13s.879.5 2.5.5c0-1 .5-4 1.25-4.5.5 1 .786 1.293 1.371 1.879A2.99 2.99 0 0113 13a2.99 2.99 0 01-.879 2.121z" clip-rule="evenodd" />
                        </svg>
                        BREAKING NEWS
                    </span>
                    @endif
                    @if($news->type == 'video')
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-purple-100 text-purple-800">
                        <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM9.555 7.168A1 1 0 008 8v4a1 1 0 001.555.832l3-2a1 1 0 000-1.664l-3-2z" clip-rule="evenodd" />
                        </svg>
                        VIDEO
                    </span>
                    @elseif($news->type == 'podcast')
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                        <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 3a1 1 0 00-1.447-.894L8.763 6H5a3 3 0 000 6h.28l1.771 5.316A1 1 0 008 18h1a1 1 0 001-1v-4.382l6.553 3.276A1 1 0 0018 15V3z" clip-rule="evenodd" />
                        </svg>
                        PODCAST
                    </span>
                    @endif
                </div>

                <!-- Title -->
                <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">{{ $news->title }}</h1>

                <!-- Meta Information -->
                <div class="flex flex-wrap items-center justify-between gap-4 text-sm text-gray-600 mb-6">
                    <div class="flex items-center space-x-4">
                        <div class="flex items-center">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>{{ $news->getPublishedDateFormatted() }} • {{ $news->getPublishedDateRelative() }}</span>
                        </div>
                        <div class="flex items-center">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>{{ $news->getReadingTime() }} min read</span>
                        </div>
                    </div>
                    
                    <div class="flex items-center space-x-4">
                        @if($news->source)
                        <div class="flex items-center">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
                            </svg>
                            <span>Source: {{ $news->source }}</span>
                        </div>
                        @endif
                        @if($news->author)
                        <div class="flex items-center">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            <span>By {{ $news->author }}</span>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- Featured Image -->
                @if($news->image)
                <div class="mb-8">
                    <img src="{{ asset('storage/' . $news->image) }}" alt="{{ $news->title }}" class="w-full h-auto rounded-lg shadow-lg">
                    @if($news->source_url)
                    <p class="text-sm text-gray-500 mt-2">Source: <a href="{{ $news->source_url }}" target="_blank" class="text-blue-600 hover:underline">{{ $news->source_url }}</a></p>
                    @endif
                </div>
                @endif
            </header>

            <!-- Article Content -->
            <div class="prose prose-lg max-w-none mb-8">
                {!! $news->content !!}
            </div>

            <!-- Tags -->
            @php
                $tagsArray = [];
                if ($news->tags) {
                    if (is_array($news->tags)) {
                        $tagsArray = $news->tags;
                    } elseif (is_string($news->tags)) {
                        $decoded = json_decode($news->tags, true);
                        if (is_array($decoded)) {
                            $tagsArray = $decoded;
                        }
                    }
                }
            @endphp

            @if(!empty($tagsArray))
            <div class="mb-8">
                <h3 class="text-lg font-semibold text-gray-900 mb-3">Tags</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($tagsArray as $tag)
                    <a href="{{ route('news.search') }}?q={{ urlencode($tag) }}" class="inline-flex items-center px-3 py-1 rounded-full text-sm bg-gray-100 text-gray-800 hover:bg-gray-200 transition-colors duration-150">
                        #{{ $tag }}
                    </a>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Stats & Actions -->
            <div class="flex flex-wrap items-center justify-between gap-4 py-6 border-t border-b border-gray-200 mb-8">
                <!-- Stats -->
                <div class="flex items-center space-x-6">
                    <button id="likeButton" class="flex items-center space-x-2 text-gray-600 hover:text-red-600 transition-colors duration-150">
                        <svg id="likeIcon" class="w-6 h-6" fill="{{ $news->isLikedBy(auth()->user() ?? null) ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                        </svg>
                        <span id="likeCount">{{ number_format($news->like_count) }}</span>
                    </button>
                    
                    <div class="flex items-center space-x-2 text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <span>{{ number_format($news->view_count) }} views</span>
                    </div>
                    
                    <div class="flex items-center space-x-2 text-gray-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                        </svg>
                        <span>{{ number_format($news->share_count) }} shares</span>
                    </div>
                </div>

                <!-- Share Buttons -->
                <div class="flex items-center space-x-3">
                    <span class="text-sm text-gray-600">Share:</span>
                    <div class="flex space-x-2">
                        <a href="https://twitter.com/intent/tweet?url={{ urlencode(route('news.show', $news->slug)) }}&text={{ urlencode($news->title) }}" 
                           target="_blank" 
                           class="p-2 bg-blue-100 text-blue-600 rounded-full hover:bg-blue-200 transition-colors duration-150">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M8.29 20.251c7.547 0 11.675-6.253 11.675-11.675 0-.178 0-.355-.012-.53A8.348 8.348 0 0022 5.92a8.19 8.19 0 01-2.357.646 4.118 4.118 0 001.804-2.27 8.224 8.224 0 01-2.605.996 4.107 4.107 0 00-6.993 3.743 11.65 11.65 0 01-8.457-4.287 4.106 4.106 0 001.27 5.477A4.072 4.072 0 012.8 9.713v.052a4.105 4.105 0 003.292 4.022 4.095 4.095 0 01-1.853.07 4.108 4.108 0 003.834 2.85A8.233 8.233 0 012 18.407a11.616 11.616 0 006.29 1.84" />
                            </svg>
                        </a>
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(route('news.show', $news->slug)) }}" 
                           target="_blank" 
                           class="p-2 bg-blue-100 text-blue-600 rounded-full hover:bg-blue-200 transition-colors duration-150">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path fill-rule="evenodd" d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z" clip-rule="evenodd" />
                            </svg>
                        </a>
                        <button onclick="navigator.clipboard.writeText('{{ route('news.show', $news->slug) }}')" 
                                class="p-2 bg-gray-100 text-gray-600 rounded-full hover:bg-gray-200 transition-colors duration-150">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </article>

        <!-- Comments Section -->
        @if($news->allow_comments && $comments)
        <div class="mb-12">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">Comments ({{ $news->comment_count }})</h2>
            
            <!-- Comment Form -->
            @auth
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-8">
                <form id="commentForm" action="{{ route('news.comment.store', $news->id) }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label for="content" class="block text-sm font-medium text-gray-700 mb-2">Add your comment</label>
                        <textarea id="content" name="content" rows="4" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Share your thoughts..."></textarea>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors duration-150">
                            Post Comment
                        </button>
                    </div>
                </form>
            </div>
            @else
            <div class="bg-blue-50 rounded-lg p-6 mb-8">
                <p class="text-blue-800">
                    <a href="{{ route('login') }}" class="font-semibold hover:underline">Sign in</a> to join the discussion.
                </p>
            </div>
            @endauth

            <!-- Comments List -->
            <div id="commentsContainer">
                @if($comments->isEmpty())
                <div class="text-center py-8">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">No comments yet</h3>
                    <p class="mt-1 text-sm text-gray-500">Be the first to share your thoughts!</p>
                </div>
                @else
                <div class="space-y-6">
                    @foreach($comments as $comment)
                    @include('partials.comment', ['comment' => $comment])
                    @endforeach
                </div>

                <!-- Comments Pagination -->
                <div class="mt-8">
                    {{ $comments->links() }}
                </div>
                @endif
            </div>
        </div>
        @endif

        <!-- Related News -->
        @if(isset($relatedNews) && $relatedNews && $relatedNews->isNotEmpty())
        <div class="mb-8">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">Related News</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($relatedNews as $related)
                <article class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden hover:shadow-md transition-shadow duration-300">
                    <div class="p-6">
                        <div class="flex items-center space-x-2 mb-3">
                            @if($related->categories && $related->categories->isNotEmpty())
                                @foreach($related->categories->take(1) as $category)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium" style="background-color: {{ $category->color }}20; color: {{ $category->color }};">
                                    {{ $category->name }}
                                </span>
                                @endforeach
                            @endif
                        </div>
                        <h3 class="text-lg font-bold text-gray-900 mb-3">
                            <a href="{{ route('news.show', $related->slug) }}" class="hover:text-blue-600 transition-colors duration-150">
                                {{ $related->title }}
                            </a>
                        </h3>
                        <div class="flex items-center justify-between text-sm text-gray-500">
                            <span>{{ $related->getPublishedDateRelative() }}</span>
                            <span>{{ $related->getReadingTime() }} min read</span>
                        </div>
                    </div>
                </article>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Like functionality
        const likeButton = document.getElementById('likeButton');
        const likeIcon = document.getElementById('likeIcon');
        const likeCount = document.getElementById('likeCount');
        
        if (likeButton) {
            likeButton.addEventListener('click', function() {
                @auth
                fetch('{{ route("news.like", $news->id) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        likeCount.textContent = data.like_count.toLocaleString();
                        if (data.liked) {
                            likeIcon.setAttribute('fill', 'currentColor');
                        } else {
                            likeIcon.setAttribute('fill', 'none');
                        }
                    }
                })
                .catch(error => console.error('Error:', error));
                @else
                window.location.href = '{{ route("login") }}';
                @endauth
            });
        }

        // Share functionality
        const shareButtons = document.querySelectorAll('[data-share]');
        shareButtons.forEach(button => {
            button.addEventListener('click', function() {
                const url = this.dataset.url;
                const text = this.dataset.text;
                
                if (navigator.share) {
                    navigator.share({
                        title: '{{ $news->title }}',
                        text: text,
                        url: url
                    });
                } else {
                    window.open(url, '_blank');
                }
            });
        });

        // Comment form submission
        const commentForm = document.getElementById('commentForm');
        if (commentForm) {
            commentForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                
                fetch(this.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Clear form
                        document.getElementById('content').value = '';
                        
                        // Add new comment to list
                        const commentsContainer = document.getElementById('commentsContainer');
                        
                        // Create new comment element
                        const commentHTML = `
                            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                                <div class="flex items-start space-x-3">
                                    <div class="flex-shrink-0">
                                        <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                                            <span class="text-blue-600 font-semibold">${data.comment.user.name.charAt(0)}</span>
                                        </div>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-center justify-between mb-2">
                                            <div>
                                                <span class="font-semibold text-gray-900">${data.comment.user.name}</span>
                                                <span class="text-sm text-gray-500 ml-2">Just now</span>
                                            </div>
                                        </div>
                                        <p class="text-gray-700">${data.comment.content}</p>
                                    </div>
                                </div>
                            </div>
                        `;
                        
                        // Insert at the beginning of comments
                        if (commentsContainer.querySelector('.space-y-6')) {
                            commentsContainer.querySelector('.space-y-6').insertAdjacentHTML('afterbegin', commentHTML);
                        } else {
                            // No comments yet, replace empty state
                            commentsContainer.innerHTML = `
                                <div class="space-y-6">
                                    ${commentHTML}
                                </div>
                            `;
                        }
                    }
                })
                .catch(error => console.error('Error:', error));
            });
        }
    });
</script>
@endpush
@endsection
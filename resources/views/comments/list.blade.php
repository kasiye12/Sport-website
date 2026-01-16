@if($comments->count() > 0)
    <div id="comments-container" class="space-y-6">
        <!-- Pinned Comments -->
        @foreach($comments->where('is_pinned', true) as $pinnedComment)
            @include('comments.partials.comment', ['comment' => $pinnedComment, 'isPinned' => true])
        @endforeach

        <!-- Regular Comments -->
        @foreach($comments->where('is_pinned', false) as $comment)
            @include('comments.partials.comment', ['comment' => $comment, 'isPinned' => false])
        @endforeach
    </div>

    <!-- Pagination -->
    @if($comments->hasPages())
    <div class="mt-6">
        <button id="load-more-comments" 
                data-page="2"
                data-commentable-id="{{ $commentable_id }}"
                data-commentable-type="{{ $commentable_type }}"
                class="w-full py-3 bg-gray-100 hover:bg-gray-200 rounded-lg text-center text-gray-700 font-medium transition">
            Load More Comments
        </button>
    </div>
    @endif
@else
    <div class="text-center py-10">
        <div class="text-gray-400 mb-4">
            <i class="fas fa-comments text-4xl"></i>
        </div>
        <h3 class="text-lg font-medium text-gray-600 mb-2">No comments yet</h3>
        <p class="text-gray-500">Be the first to start the discussion!</p>
    </div>
@endif
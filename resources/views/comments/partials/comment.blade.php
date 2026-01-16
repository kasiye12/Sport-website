<div class="comment-item bg-white rounded-lg border {{ $isPinned ? 'border-yellow-300 bg-yellow-50' : 'border-gray-200' }} p-4"
     data-comment-id="{{ $comment->id }}"
     id="comment-{{ $comment->id }}">
    
    @if($isPinned)
    <div class="flex items-center mb-2 text-yellow-600">
        <i class="fas fa-thumbtack mr-1"></i>
        <span class="text-sm font-medium">Pinned Comment</span>
    </div>
    @endif

    <div class="flex">
        <!-- User Avatar -->
        <div class="flex-shrink-0 mr-3">
            <img src="{{ $comment->user->avatar_url }}" 
                 alt="{{ $comment->user->name }}"
                 class="h-10 w-10 rounded-full bg-gray-200">
        </div>

        <!-- Comment Content -->
        <div class="flex-1">
            <!-- Comment Header -->
            <div class="flex justify-between items-start mb-2">
                <div>
                    <div class="flex items-center">
                        <span class="font-bold text-gray-800">{{ $comment->user->name }}</span>
                        @if($comment->user->is_admin)
                        <span class="ml-2 px-2 py-0.5 text-xs bg-red-100 text-red-800 rounded">Admin</span>
                        @endif
                        @if($comment->user->is_moderator)
                        <span class="ml-2 px-2 py-0.5 text-xs bg-blue-100 text-blue-800 rounded">Mod</span>
                        @endif
                        <span class="ml-2 text-sm text-gray-500">{{ $comment->time_ago }}</span>
                    </div>
                </div>
                
                <!-- Comment Actions Menu -->
                <div class="relative">
                    <button class="comment-actions-btn text-gray-400 hover:text-gray-600 p-1">
                        <i class="fas fa-ellipsis-v"></i>
                    </button>
                    
                    <div class="comment-actions-menu hidden absolute right-0 mt-1 w-48 bg-white rounded-md shadow-lg border border-gray-200 z-10">
                        @auth
                            @if(auth()->id() === $comment->user_id || auth()->user()->is_admin || auth()->user()->is_moderator)
                            <button class="edit-comment-btn w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                <i class="fas fa-edit mr-2"></i>Edit
                            </button>
                            @endif
                            
                            @if(auth()->id() === $comment->user_id || auth()->user()->is_admin || auth()->user()->is_moderator)
                            <button class="delete-comment-btn w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-gray-100">
                                <i class="fas fa-trash mr-2"></i>Delete
                            </button>
                            @endif
                            
                            @if(auth()->user()->is_admin || auth()->user()->is_moderator)
                            <button class="pin-comment-btn w-full text-left px-4 py-2 text-sm text-yellow-600 hover:bg-gray-100">
                                <i class="fas fa-thumbtack mr-2"></i>
                                {{ $comment->is_pinned ? 'Unpin' : 'Pin' }}
                            </button>
                            @endif
                            
                            <button class="report-comment-btn w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                <i class="fas fa-flag mr-2"></i>Report
                            </button>
                        @endauth
                    </div>
                </div>
            </div>

            <!-- Comment Body -->
            <div class="comment-content mb-3">
                <p class="text-gray-800 whitespace-pre-line">{{ $comment->content }}</p>
                @if($comment->is_edited)
                <span class="text-xs text-gray-500 italic">(edited)</span>
                @endif
            </div>

            <!-- Comment Footer -->
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4">
                    <!-- Like Button -->
                    <button class="like-comment-btn flex items-center space-x-1 text-gray-500 hover:text-red-600 transition"
                            data-liked="{{ $comment->isLikedBy(auth()->user()) ? 'true' : 'false' }}">
                        <i class="fas fa-heart {{ $comment->isLikedBy(auth()->user()) ? 'text-red-600' : '' }}"></i>
                        <span class="likes-count">{{ $comment->likes_count }}</span>
                    </button>

                    <!-- Reply Button -->
                    <button class="reply-comment-btn flex items-center space-x-1 text-gray-500 hover:text-blue-600 transition">
                        <i class="fas fa-reply"></i>
                        <span>Reply</span>
                    </button>

                    <!-- View Replies -->
                    @if($comment->reply_count > 0)
                    <button class="view-replies-btn flex items-center space-x-1 text-gray-500 hover:text-gray-700 transition">
                        <i class="fas fa-chevron-down"></i>
                        <span class="reply-count">{{ $comment->reply_count }} replies</span>
                    </button>
                    @endif
                </div>
            </div>

            <!-- Reply Form (Initially Hidden) -->
            <div class="reply-form mt-4 hidden">
                <form class="reply-comment-form" data-parent-id="{{ $comment->id }}">
                    <textarea name="content" 
                              placeholder="Write a reply..." 
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                              rows="2"></textarea>
                    <div class="mt-2 flex justify-end space-x-2">
                        <button type="button" class="cancel-reply-btn px-4 py-2 text-gray-600 hover:text-gray-800">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                            Reply
                        </button>
                    </div>
                </form>
            </div>

            <!-- Replies Section -->
            @if($comment->replies->count() > 0)
            <div class="replies-container mt-4 pl-6 border-l-2 border-gray-200 hidden">
                @foreach($comment->replies as $reply)
                    @include('comments.partials.reply', ['reply' => $reply])
                @endforeach
            </div>
            @endif
        </div>
    </div>
</div>
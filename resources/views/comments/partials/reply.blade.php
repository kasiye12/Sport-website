<div class="reply-item mb-3 last:mb-0" data-reply-id="{{ $reply->id }}">
    <div class="flex">
        <!-- User Avatar -->
        <div class="flex-shrink-0 mr-3">
            @php
                $userAvatar = $reply->user->avatar_url ?? 
                    'https://ui-avatars.com/api/?name=' . urlencode($reply->user->name ?? 'User') . '&background=random';
            @endphp
            <img src="{{ $userAvatar }}" 
                 alt="{{ $reply->user->name ?? 'User' }}"
                 class="h-8 w-8 rounded-full bg-gray-200 object-cover">
        </div>

        <!-- Reply Content -->
        <div class="flex-1">
            <div class="flex justify-between items-start mb-1">
                <div>
                    <div class="flex items-center">
                        <span class="font-medium text-gray-800 text-sm">{{ $reply->user->name ?? 'User' }}</span>
                        @if($reply->user->is_admin ?? false)
                        <span class="ml-1 px-1 py-0.5 text-xs bg-red-100 text-red-800 rounded">Admin</span>
                        @endif
                        <span class="ml-2 text-xs text-gray-500">{{ $reply->created_at->diffForHumans() }}</span>
                    </div>
                </div>
                
                @auth
                @if(auth()->id() === $reply->user_id || (auth()->user()->is_admin ?? false) || (auth()->user()->is_moderator ?? false))
                <div class="relative">
                    <button class="reply-actions-btn text-gray-400 hover:text-gray-600 p-1">
                        <i class="fas fa-ellipsis-v text-xs"></i>
                    </button>
                    
                    <div class="reply-actions-menu hidden absolute right-0 mt-1 w-40 bg-white rounded-md shadow-lg border border-gray-200 z-10">
                        @if(auth()->id() === $reply->user_id || (auth()->user()->is_admin ?? false) || (auth()->user()->is_moderator ?? false))
                        <button class="edit-reply-btn w-full text-left px-3 py-2 text-xs text-gray-700 hover:bg-gray-100"
                                data-reply-id="{{ $reply->id }}">
                            <i class="fas fa-edit mr-2"></i>Edit
                        </button>
                        @endif
                        
                        @if(auth()->id() === $reply->user_id || (auth()->user()->is_admin ?? false) || (auth()->user()->is_moderator ?? false))
                        <button class="delete-reply-btn w-full text-left px-3 py-2 text-xs text-red-600 hover:bg-gray-100"
                                data-reply-id="{{ $reply->id }}">
                            <i class="fas fa-trash mr-2"></i>Delete
                        </button>
                        @endif
                    </div>
                </div>
                @endif
                @endauth
            </div>
            
            <!-- Reply Body -->
            <div class="mb-2">
                <p class="text-gray-700 text-sm whitespace-pre-line">{{ $reply->content }}</p>
                @if($reply->is_edited)
                <span class="text-xs text-gray-500 italic">(edited)</span>
                @endif
            </div>
            
            <!-- Reply Actions -->
            <div class="flex items-center space-x-3">
                <!-- Like Button for Reply -->
                <button class="like-reply-btn flex items-center space-x-1 text-gray-500 hover:text-red-600 transition text-xs"
                        data-reply-id="{{ $reply->id }}"
                        data-liked="{{ $reply->isLikedBy(auth()->user()) ? 'true' : 'false' }}">
                    <i class="fas fa-heart {{ $reply->isLikedBy(auth()->user()) ? 'text-red-600' : '' }}"></i>
                    <span class="likes-count">{{ $reply->likes_count ?? 0 }}</span>
                </button>
            </div>
        </div>
    </div>
</div>
<div class="reply-item mb-4" data-reply-id="{{ $reply->id }}">
    <div class="flex">
        <div class="flex-shrink-0 mr-3">
            <img src="{{ $reply->user->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($reply->user->name) . '&background=random' }}" 
                 alt="{{ $reply->user->name }}"
                 class="h-8 w-8 rounded-full">
        </div>
        
        <div class="flex-1">
            <div class="flex justify-between items-start mb-1">
                <div>
                    <span class="font-medium text-sm text-gray-800">{{ $reply->user->name }}</span>
                    <span class="ml-2 text-xs text-gray-500">{{ $reply->created_at->diffForHumans() }}</span>
                </div>
            </div>
            
            <div class="reply-content mb-2">
                <p class="text-sm text-gray-700 whitespace-pre-line">{{ $reply->content }}</p>
                @if($reply->is_edited)
                <span class="text-xs text-gray-500 italic">(edited)</span>
                @endif
            </div>
            
            <div class="flex items-center space-x-3">
                <button class="like-reply-btn flex items-center space-x-1 text-xs text-gray-500 hover:text-red-600"
                        data-reply-id="{{ $reply->id }}">
                    <i class="fas fa-heart"></i>
                    <span class="likes-count">{{ $reply->likes_count }}</span>
                </button>
            </div>
        </div>
    </div>
</div>
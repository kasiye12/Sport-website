<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
    <div class="flex items-start space-x-4">
        <!-- User Avatar -->
        <div class="flex-shrink-0">
            @if($comment->user->avatar)
            <img src="{{ asset('storage/' . $comment->user->avatar) }}" alt="{{ $comment->user->name }}" class="w-10 h-10 rounded-full">
            @else
            <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                <span class="text-blue-600 font-semibold">{{ substr($comment->user->name, 0, 1) }}</span>
            </div>
            @endif
        </div>

        <!-- Comment Content -->
        <div class="flex-1">
            <!-- Comment Header -->
            <div class="flex items-center justify-between mb-2">
                <div>
                    <span class="font-semibold text-gray-900">{{ $comment->user->name }}</span>
                    <span class="text-sm text-gray-500 ml-2">{{ $comment->created_at->diffForHumans() }}</span>
                    @if($comment->user->is_admin)
                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                        Admin
                    </span>
                    @endif
                </div>
                
                @auth
                <div class="flex items-center space-x-2">
                    @if(auth()->id() === $comment->user_id || auth()->user()->is_admin)
                    <button class="text-sm text-gray-500 hover:text-gray-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                    </button>
                    <button class="text-sm text-gray-500 hover:text-red-600">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>
                    @endif
                </div>
                @endauth
            </div>

            <!-- Comment Text -->
            <p class="text-gray-700 mb-4">{{ $comment->content }}</p>

            <!-- Comment Actions -->
            <div class="flex items-center space-x-4 text-sm text-gray-500">
                <button class="flex items-center space-x-1 hover:text-blue-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 10h4.764a2 2 0 011.789 2.894l-3.5 7A2 2 0 0115.263 21h-4.017c-.163 0-.326-.02-.485-.06L7 20m7-10V5a2 2 0 00-2-2h-.095c-.5 0-.905.405-.905.905 0 .714-.211 1.412-.608 2.006L7 11v9m7-10h-2M7 20H5a2 2 0 01-2-2v-6a2 2 0 012-2h2.5" />
                    </svg>
                    <span>Like</span>
                </button>
                <button class="flex items-center space-x-1 hover:text-blue-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                    </svg>
                    <span>Reply</span>
                </button>
            </div>

            <!-- Replies -->
            @if($comment->replies->isNotEmpty())
            <div class="mt-6 space-y-4">
                @foreach($comment->replies as $reply)
                <div class="bg-gray-50 rounded-lg p-4">
                    <div class="flex items-start space-x-3">
                        <div class="flex-shrink-0">
                            @if($reply->user->avatar)
                            <img src="{{ asset('storage/' . $reply->user->avatar) }}" alt="{{ $reply->user->name }}" class="w-8 h-8 rounded-full">
                            @else
                            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                                <span class="text-blue-600 text-sm font-semibold">{{ substr($reply->user->name, 0, 1) }}</span>
                            </div>
                            @endif
                        </div>
                        <div class="flex-1">
                            <div class="flex items-center justify-between mb-1">
                                <div>
                                    <span class="font-medium text-gray-900 text-sm">{{ $reply->user->name }}</span>
                                    <span class="text-xs text-gray-500 ml-2">{{ $reply->created_at->diffForHumans() }}</span>
                                </div>
                            </div>
                            <p class="text-sm text-gray-700">{{ $reply->content }}</p>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>
</div>
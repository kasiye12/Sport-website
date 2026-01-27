@extends('layouts.app')

@section('title', 'News Comments - Admin')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">News Comments Management</h1>
            <p class="text-gray-600 mt-1">Moderate and manage comments on news articles</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('admin.news.index') }}" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                <i class="fas fa-arrow-left mr-2"></i> Back to News
            </a>
            <a href="{{ route('admin.comments.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                View All Comments
            </a>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold text-gray-800">{{ $comments->total() }}</div>
                    <div class="text-sm text-gray-600">Total Comments</div>
                </div>
                <div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center">
                    <i class="fas fa-comments text-blue-600"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white p-4 rounded-xl border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    @php
                        $pendingCount = 0;
                        foreach($comments as $comment) {
                            if (!$comment->is_approved && !$comment->is_rejected) $pendingCount++;
                        }
                    @endphp
                    <div class="text-2xl font-bold text-gray-800">{{ $pendingCount }}</div>
                    <div class="text-sm text-gray-600">Pending</div>
                </div>
                <div class="w-10 h-10 rounded-lg bg-yellow-100 flex items-center justify-center">
                    <i class="fas fa-clock text-yellow-600"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white p-4 rounded-xl border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    @php
                        $approvedCount = 0;
                        foreach($comments as $comment) {
                            if ($comment->is_approved) $approvedCount++;
                        }
                    @endphp
                    <div class="text-2xl font-bold text-gray-800">{{ $approvedCount }}</div>
                    <div class="text-sm text-gray-600">Approved</div>
                </div>
                <div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center">
                    <i class="fas fa-check text-green-600"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white p-4 rounded-xl border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    @php
                        $featuredCount = 0;
                        foreach($comments as $comment) {
                            if ($comment->is_featured) $featuredCount++;
                        }
                    @endphp
                    <div class="text-2xl font-bold text-gray-800">{{ $featuredCount }}</div>
                    <div class="text-sm text-gray-600">Featured</div>
                </div>
                <div class="w-10 h-10 rounded-lg bg-purple-100 flex items-center justify-center">
                    <i class="fas fa-star text-purple-600"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <form method="GET" action="{{ route('admin.news.comments') }}" class="flex flex-col md:flex-row md:items-center justify-between space-y-4 md:space-y-0">
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative">
                    <select name="status" class="appearance-none bg-white pl-4 pr-10 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition">
                        <option value="">All Status</option>
                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                        <i class="fas fa-chevron-down text-gray-400"></i>
                    </div>
                </div>
                
                <div class="relative">
                    <input type="text" 
                           name="search" 
                           value="{{ request('search') }}"
                           placeholder="Search comments or users..."
                           class="pl-4 pr-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition w-full md:w-64">
                </div>
            </div>
            
            <div class="flex items-center space-x-2">
                <a href="{{ route('admin.news.comments') }}" class="px-4 py-2.5 text-gray-700 hover:text-gray-900 hover:bg-gray-100 rounded-lg transition">
                    <i class="fas fa-times mr-2"></i>Clear
                </a>
                <button type="submit" class="px-4 py-2.5 bg-gradient-to-r from-red-600 to-red-700 text-white rounded-lg hover:from-red-700 hover:to-red-800 transition">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Bulk Actions -->
    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <span class="text-sm text-gray-600">{{ $comments->total() }} comments found</span>
                @if(request()->hasAny(['status', 'search']))
                <span class="text-xs text-gray-500 px-2 py-1 bg-gray-100 rounded">
                    Filters applied
                </span>
                @endif
            </div>
            <div class="flex items-center space-x-2">
                <button onclick="selectAll()" class="text-sm text-blue-600 hover:text-blue-800">
                    Select All
                </button>
                <button onclick="deselectAll()" class="text-sm text-gray-600 hover:text-gray-800">
                    Deselect All
                </button>
            </div>
        </div>
    </div>

    <!-- Comments Table -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider w-10">
                            <input type="checkbox" id="selectAllCheckbox" onclick="toggleSelectAll()">
                        </th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Comment & User</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">News Article</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($comments as $comment)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-5">
                            <input type="checkbox" class="comment-checkbox" value="{{ $comment->id }}">
                        </td>
                        <td class="px-6 py-5">
                            <div class="flex items-start">
                                <div class="flex-shrink-0 h-10 w-10 rounded-full bg-gray-200 flex items-center justify-center overflow-hidden">
                                    @if($comment->user->avatar_url ?? $comment->user->avatar)
                                        <img src="{{ $comment->user->avatar_url ?? $comment->user->avatar }}" 
                                             alt="{{ $comment->user->name }}" 
                                             class="h-full w-full object-cover">
                                    @else
                                        <span class="text-sm font-bold text-gray-600">
                                            {{ substr($comment->user->name, 0, 2) }}
                                        </span>
                                    @endif
                                </div>
                                <div class="ml-4 flex-1">
                                    <div class="flex items-center">
                                        <div class="text-sm font-medium text-gray-900">{{ $comment->user->name }}</div>
                                        @if($comment->user->role == 'admin' || $comment->user->is_admin)
                                        <span class="ml-2 px-1.5 py-0.5 text-xs bg-red-100 text-red-800 rounded">Admin</span>
                                        @endif
                                    </div>
                                    <div class="text-sm text-gray-600 mt-2">{{ $comment->content }}</div>
                                    
                                    <!-- Reply indicator -->
                                    @if($comment->replies && $comment->replies->count() > 0)
                                    <div class="mt-2 text-xs text-gray-500">
                                        <i class="fas fa-reply mr-1"></i>
                                        {{ $comment->replies->count() }} {{ Str::plural('reply', $comment->replies->count()) }}
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-5">
                            @if($comment->commentable)
                            <a href="{{ route('news.show', $comment->commentable->slug ?? $comment->commentable->id) }}" 
                               target="_blank"
                               class="text-sm text-blue-600 hover:text-blue-800 hover:underline block">
                                {{ Str::limit($comment->commentable->title, 50) }}
                            </a>
                            <div class="text-xs text-gray-500 mt-1">
                                <i class="far fa-calendar mr-1"></i>
                                {{ $comment->commentable->created_at->format('M d, Y') }}
                            </div>
                            @else
                            <span class="text-sm text-gray-500 italic">Article deleted</span>
                            @endif
                        </td>
                        <td class="px-6 py-5">
                            <div class="space-y-2">
                                <span class="px-3 py-1.5 text-xs font-medium rounded-full
                                    {{ $comment->is_approved ? 'bg-green-100 text-green-800 border border-green-200' : 
                                       ($comment->is_rejected ? 'bg-red-100 text-red-800 border border-red-200' : 
                                       'bg-yellow-100 text-yellow-800 border border-yellow-200') }}">
                                    {{ $comment->is_approved ? 'Approved' : ($comment->is_rejected ? 'Rejected' : 'Pending') }}
                                </span>
                                
                                @if($comment->is_featured)
                                <span class="px-3 py-1.5 text-xs font-medium rounded-full bg-purple-100 text-purple-800 border border-purple-200">
                                    Featured
                                </span>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-5">
                            <div class="text-sm text-gray-900">{{ $comment->created_at->format('M d, Y') }}</div>
                            <div class="text-xs text-gray-500">{{ $comment->created_at->format('h:i A') }}</div>
                            @if($comment->moderated_at)
                            <div class="text-xs text-gray-400 mt-1">
                                Moderated: {{ $comment->moderated_at->diffForHumans() }}
                            </div>
                            @endif
                        </td>
                        <td class="px-6 py-5">
                            <div class="flex flex-wrap gap-2">
                                <!-- Pending Actions -->
                                @if(!$comment->is_approved && !$comment->is_rejected)
                                <form action="{{ route('admin.news.comments.approve', $comment->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" 
                                            class="px-3 py-1.5 text-xs bg-green-100 text-green-700 hover:bg-green-200 rounded-lg transition">
                                        <i class="fas fa-check mr-1"></i>Approve
                                    </button>
                                </form>
                                
                                <form action="{{ route('admin.news.comments.reject', $comment->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" 
                                            class="px-3 py-1.5 text-xs bg-red-100 text-red-700 hover:bg-red-200 rounded-lg transition">
                                        <i class="fas fa-times mr-1"></i>Reject
                                    </button>
                                </form>
                                @endif
                                
                                <!-- Approved Actions -->
                                @if($comment->is_approved)
                                    @if($comment->is_featured)
                                    <form action="{{ route('admin.news.comments.unfeature', $comment->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" 
                                                class="px-3 py-1.5 text-xs bg-yellow-100 text-yellow-700 hover:bg-yellow-200 rounded-lg transition">
                                            <i class="fas fa-star mr-1"></i>Unfeature
                                        </button>
                                    </form>
                                    @else
                                    <form action="{{ route('admin.news.comments.feature', $comment->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" 
                                                class="px-3 py-1.5 text-xs bg-purple-100 text-purple-700 hover:bg-purple-200 rounded-lg transition">
                                            <i class="fas fa-star mr-1"></i>Feature
                                        </button>
                                    </form>
                                    @endif
                                @endif
                                
                                <!-- View Replies -->
                                @if($comment->replies && $comment->replies->count() > 0)
                                <button type="button" 
                                        onclick="toggleReplies({{ $comment->id }})"
                                        class="px-3 py-1.5 text-xs bg-blue-100 text-blue-700 hover:bg-blue-200 rounded-lg transition">
                                    <i class="fas fa-comments mr-1"></i>View Replies
                                </button>
                                @endif
                                
                                <!-- Delete -->
                                <form action="{{ route('admin.news.comments.delete', $comment->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            onclick="return confirm('Are you sure you want to delete this comment?')"
                                            class="px-3 py-1.5 text-xs bg-red-50 text-red-700 hover:bg-red-100 rounded-lg transition">
                                        <i class="fas fa-trash mr-1"></i>Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    
                    <!-- Replies Section (Hidden by default) -->
                    @if($comment->replies && $comment->replies->count() > 0)
                    <tr id="replies-{{ $comment->id }}" class="hidden bg-gray-50">
                        <td colspan="6" class="px-6 py-4">
                            <div class="ml-10 space-y-3">
                                <h4 class="text-sm font-medium text-gray-700 mb-2">
                                    <i class="fas fa-reply mr-2"></i>Replies ({{ $comment->replies->count() }})
                                </h4>
                                
                                @foreach($comment->replies as $reply)
                                <div class="bg-white rounded-lg border border-gray-200 p-4">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1">
                                            <div class="flex items-center mb-2">
                                                <div class="flex-shrink-0 h-8 w-8 rounded-full bg-gray-200 flex items-center justify-center overflow-hidden">
                                                    @if($reply->user->avatar_url ?? $reply->user->avatar)
                                                        <img src="{{ $reply->user->avatar_url ?? $reply->user->avatar }}" 
                                                             alt="{{ $reply->user->name }}" 
                                                             class="h-full w-full object-cover">
                                                    @else
                                                        <span class="text-xs font-bold text-gray-600">
                                                            {{ substr($reply->user->name, 0, 2) }}
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="ml-3">
                                                    <div class="text-sm font-medium text-gray-900">{{ $reply->user->name }}</div>
                                                    <div class="text-xs text-gray-500">{{ $reply->created_at->diffForHumans() }}</div>
                                                </div>
                                            </div>
                                            <div class="text-sm text-gray-600 ml-11">{{ $reply->content }}</div>
                                        </div>
                                        
                                        <div class="flex items-center space-x-2 ml-4">
                                            @if(!$reply->is_approved && !$reply->is_rejected)
                                            <form action="{{ route('admin.news.comments.approve', $reply->id) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit" 
                                                        class="text-green-600 hover:text-green-800 text-xs">
                                                    Approve
                                                </button>
                                            </form>
                                            @endif
                                            
                                            <form action="{{ route('admin.news.comments.delete', $reply->id) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" 
                                                        onclick="return confirm('Delete this reply?')"
                                                        class="text-red-600 hover:text-red-800 text-xs">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </td>
                    </tr>
                    @endif
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-16 text-center">
                            <div class="w-20 h-20 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-6">
                                <i class="fas fa-comments text-gray-400 text-2xl"></i>
                            </div>
                            <h4 class="text-lg font-medium text-gray-800 mb-2">No comments found</h4>
                            <p class="text-gray-600 mb-6">
                                @if(request()->hasAny(['status', 'search']))
                                Try adjusting your filters or search terms
                                @else
                                No comments have been posted yet
                                @endif
                            </p>
                            @if(request()->hasAny(['status', 'search']))
                            <a href="{{ route('admin.news.comments') }}" class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-red-600 to-red-700 text-white rounded-lg hover:from-red-700 hover:to-red-800 transition">
                                <i class="fas fa-times mr-2"></i>
                                Clear All Filters
                            </a>
                            @endif
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Bulk Actions Footer -->
        <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex items-center justify-between">
            <div class="text-sm text-gray-600">
                Selected: <span id="selectedCount">0</span> comments
            </div>
            <div class="flex items-center space-x-2">
                <select id="bulkAction" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <option value="">Bulk Actions</option>
                    <option value="approve">Approve Selected</option>
                    <option value="reject">Reject Selected</option>
                    <option value="delete">Delete Selected</option>
                </select>
                <button onclick="applyBulkAction()" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition text-sm">
                    Apply
                </button>
            </div>
        </div>
        
        <!-- Pagination -->
        @if($comments->hasPages())
        <div class="px-6 py-4 border-t border-gray-200">
            <div class="flex flex-col md:flex-row md:items-center justify-between">
                <div class="text-sm text-gray-700 mb-4 md:mb-0">
                    Showing {{ $comments->firstItem() ?? 0 }} to {{ $comments->lastItem() ?? 0 }} of {{ $comments->total() }} comments
                </div>
                <div class="flex items-center space-x-2">
                    {{ $comments->links() }}
                </div>
            </div>
        </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
    // Toggle replies visibility
    function toggleReplies(commentId) {
        const repliesRow = document.getElementById(`replies-${commentId}`);
        if (repliesRow) {
            repliesRow.classList.toggle('hidden');
        }
    }
    
    // Bulk selection
    let selectedComments = [];
    
    function toggleSelectAll() {
        const selectAll = document.getElementById('selectAllCheckbox');
        const checkboxes = document.querySelectorAll('.comment-checkbox');
        
        checkboxes.forEach(checkbox => {
            checkbox.checked = selectAll.checked;
            updateSelected(checkbox);
        });
        
        updateSelectedCount();
    }
    
    function selectAll() {
        const checkboxes = document.querySelectorAll('.comment-checkbox');
        checkboxes.forEach(checkbox => {
            checkbox.checked = true;
            updateSelected(checkbox);
        });
        document.getElementById('selectAllCheckbox').checked = true;
        updateSelectedCount();
    }
    
    function deselectAll() {
        const checkboxes = document.querySelectorAll('.comment-checkbox');
        checkboxes.forEach(checkbox => {
            checkbox.checked = false;
            updateSelected(checkbox);
        });
        document.getElementById('selectAllCheckbox').checked = false;
        updateSelectedCount();
    }
    
    function updateSelected(checkbox) {
        const commentId = checkbox.value;
        
        if (checkbox.checked && !selectedComments.includes(commentId)) {
            selectedComments.push(commentId);
        } else if (!checkbox.checked && selectedComments.includes(commentId)) {
            const index = selectedComments.indexOf(commentId);
            if (index > -1) {
                selectedComments.splice(index, 1);
            }
        }
    }
    
    function updateSelectedCount() {
        document.getElementById('selectedCount').textContent = selectedComments.length;
    }
    
    // Initialize checkbox listeners
    document.addEventListener('DOMContentLoaded', function() {
        const checkboxes = document.querySelectorAll('.comment-checkbox');
        checkboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                updateSelected(this);
                updateSelectedCount();
            });
        });
    });
    
    // Bulk actions
    function applyBulkAction() {
        const action = document.getElementById('bulkAction').value;
        const commentIds = selectedComments;
        
        if (!action || commentIds.length === 0) {
            alert('Please select an action and at least one comment.');
            return;
        }
        
        if (confirm(`Are you sure you want to ${action} ${commentIds.length} comment(s)?`)) {
            // Create a form and submit it
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            
            // Add CSRF token
            const csrfToken = document.createElement('input');
            csrfToken.type = 'hidden';
            csrfToken.name = '_token';
            csrfToken.value = '{{ csrf_token() }}';
            form.appendChild(csrfToken);
            
            // Add comment IDs
            commentIds.forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'comment_ids[]';
                input.value = id;
                form.appendChild(input);
            });
            
            // Set action URL
            switch(action) {
                case 'approve':
                    form.action = '{{ route("admin.news.comments.bulk-approve") }}';
                    break;
                case 'reject':
                    form.action = '{{ route("admin.news.comments.bulk-reject") }}';
                    break;
                case 'delete':
                    form.action = '{{ route("admin.news.comments.bulk-delete") }}';
                    form.method = 'DELETE';
                    break;
            }
            
            document.body.appendChild(form);
            form.submit();
        }
    }
    
    // Quick status change with AJAX
    function quickStatusChange(commentId, status) {
        fetch(`/admin/news/comments/${commentId}/${status}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred');
        });
    }
</script>
@endpush

@endsection
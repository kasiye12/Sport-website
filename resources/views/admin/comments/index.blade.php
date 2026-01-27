<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Comments - Admin</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        [x-cloak] { display: none; }
    </style>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen">
        <!-- Navigation -->
        <nav class="bg-white shadow-md border-b">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-16">
                    <div class="flex items-center">
                        <a href="/admin" class="text-xl font-bold text-gray-800">Admin Panel</a>
                        <div class="hidden sm:ml-6 sm:flex sm:space-x-8">
                            <a href="/admin/dashboard" class="text-gray-500 hover:text-gray-700 px-3 py-2 text-sm font-medium">Dashboard</a>
                            <a href="/admin/comments" class="text-gray-900 border-b-2 border-blue-500 px-3 py-2 text-sm font-medium">Comments</a>
                            <a href="/admin/users" class="text-gray-500 hover:text-gray-700 px-3 py-2 text-sm font-medium">Users</a>
                        </div>
                    </div>
                    <div class="flex items-center">
                        <button class="p-2 rounded-md text-gray-400 hover:text-gray-500">
                            <i class="fas fa-bell"></i>
                        </button>
                        <div class="ml-3 relative">
                            <div class="h-8 w-8 rounded-full bg-gray-300 flex items-center justify-center">
                                <span class="text-sm font-medium text-gray-600">A</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Main Content -->
        <main class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
            <div class="px-4 py-6 sm:px-0">
                <!-- Header -->
                <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-8">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900">Comments Management</h1>
                        <p class="mt-1 text-sm text-gray-600">Manage and moderate user comments</p>
                    </div>
                    <div class="mt-4 md:mt-0 flex space-x-3">
                        <a href="/admin/news/comments" class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:outline-none focus:border-blue-700 focus:ring ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150">
                            <i class="fas fa-newspaper mr-2"></i> News Comments
                        </a>
                        <button class="inline-flex items-center px-4 py-2 bg-gray-200 border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-300 focus:outline-none focus:border-gray-400 focus:ring ring-gray-300 disabled:opacity-25 transition ease-in-out duration-150">
                            <i class="fas fa-filter mr-2"></i> Filter
                        </button>
                    </div>
                </div>

                <!-- Stats -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="px-4 py-5 sm:p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 bg-blue-100 rounded-md p-3">
                                    <i class="fas fa-comments text-blue-600 text-xl"></i>
                                </div>
                                <div class="ml-5">
                                    <p class="text-sm font-medium text-gray-500">Total Comments</p>
                                    <p class="text-2xl font-semibold text-gray-900">{{ $comments->total() }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="px-4 py-5 sm:p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 bg-yellow-100 rounded-md p-3">
                                    <i class="fas fa-clock text-yellow-600 text-xl"></i>
                                </div>
                                <div class="ml-5">
                                    <p class="text-sm font-medium text-gray-500">Pending</p>
                                    @php
                                        $pendingCount = $comments->where('is_approved', false)->where('is_rejected', false)->count();
                                    @endphp
                                    <p class="text-2xl font-semibold text-gray-900">{{ $pendingCount }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="px-4 py-5 sm:p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 bg-green-100 rounded-md p-3">
                                    <i class="fas fa-check-circle text-green-600 text-xl"></i>
                                </div>
                                <div class="ml-5">
                                    <p class="text-sm font-medium text-gray-500">Approved</p>
                                    @php
                                        $approvedCount = $comments->where('is_approved', true)->count();
                                    @endphp
                                    <p class="text-2xl font-semibold text-gray-900">{{ $approvedCount }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="px-4 py-5 sm:p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 bg-red-100 rounded-md p-3">
                                    <i class="fas fa-times-circle text-red-600 text-xl"></i>
                                </div>
                                <div class="ml-5">
                                    <p class="text-sm font-medium text-gray-500">Rejected</p>
                                    @php
                                        $rejectedCount = $comments->where('is_rejected', true)->count();
                                    @endphp
                                    <p class="text-2xl font-semibold text-gray-900">{{ $rejectedCount }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Comments Table -->
                <div class="bg-white shadow overflow-hidden sm:rounded-lg">
                    <div class="px-4 py-5 sm:px-6">
                        <h3 class="text-lg leading-6 font-medium text-gray-900">All Comments</h3>
                        <p class="mt-1 max-w-2xl text-sm text-gray-500">Click actions to moderate comments</p>
                    </div>
                    
                    @if($comments->count() > 0)
                    <div class="border-t border-gray-200">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Comment & User</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($comments as $comment)
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="flex items-start">
                                                <div class="flex-shrink-0 h-10 w-10 rounded-full bg-gray-200 flex items-center justify-center">
                                                    @if($comment->user && ($comment->user->avatar_url ?? $comment->user->avatar))
                                                        <img src="{{ $comment->user->avatar_url ?? $comment->user->avatar }}" 
                                                             alt="{{ $comment->user->name }}" 
                                                             class="h-10 w-10 rounded-full">
                                                    @else
                                                        <span class="text-sm font-medium text-gray-600">
                                                            {{ $comment->user ? substr($comment->user->name, 0, 2) : '??' }}
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="ml-4">
                                                    <div class="text-sm font-medium text-gray-900">
                                                        {{ $comment->user->name ?? 'Deleted User' }}
                                                        @if($comment->user && ($comment->user->role == 'admin' || $comment->user->is_admin))
                                                        <span class="ml-2 px-2 py-1 text-xs bg-red-100 text-red-800 rounded-full">Admin</span>
                                                        @endif
                                                    </div>
                                                    <div class="text-sm text-gray-700 mt-1 max-w-md">{{ $comment->content }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            @if(isset($comment->commentable_type))
                                                @php
                                                    $type = class_basename($comment->commentable_type);
                                                    $typeColors = [
                                                        'News' => 'bg-blue-100 text-blue-800',
                                                        'SportsEvent' => 'bg-green-100 text-green-800',
                                                        'Event' => 'bg-green-100 text-green-800',
                                                    ];
                                                    $typeColor = $typeColors[$type] ?? 'bg-gray-100 text-gray-800';
                                                @endphp
                                                <span class="px-3 py-1 text-xs font-medium rounded-full {{ $typeColor }}">
                                                    {{ $type }}
                                                </span>
                                            @elseif(isset($comment->news_id))
                                                <span class="px-3 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-800">
                                                    News
                                                </span>
                                            @elseif(isset($comment->event_id))
                                                <span class="px-3 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800">
                                                    Event
                                                </span>
                                            @else
                                                <span class="px-3 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-800">
                                                    Unknown
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4">
                                            @if($comment->is_approved)
                                            <span class="px-3 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800">
                                                Approved
                                            </span>
                                            @elseif($comment->is_rejected)
                                            <span class="px-3 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800">
                                                Rejected
                                            </span>
                                            @else
                                            <span class="px-3 py-1 text-xs font-medium rounded-full bg-yellow-100 text-yellow-800">
                                                Pending
                                            </span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900">
                                            {{ $comment->created_at->format('M d, Y') }}<br>
                                            <span class="text-gray-500">{{ $comment->created_at->format('h:i A') }}</span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="flex flex-wrap gap-2">
                                                @if(!$comment->is_approved && !$comment->is_rejected)
                                                <form action="{{ route('admin.comments.approve', $comment->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <button type="submit" 
                                                            class="inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded-md shadow-sm text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                                                        <i class="fas fa-check mr-1"></i> Approve
                                                    </button>
                                                </form>
                                                
                                                <form action="{{ route('admin.comments.reject', $comment->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <button type="submit" 
                                                            class="inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded-md shadow-sm text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500">
                                                        <i class="fas fa-times mr-1"></i> Reject
                                                    </button>
                                                </form>
                                                @endif
                                                
                                                <form action="{{ route('admin.comments.delete', $comment->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" 
                                                            onclick="return confirm('Are you sure you want to delete this comment?')"
                                                            class="inline-flex items-center px-3 py-1.5 border border-gray-300 text-xs font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">
                                                        <i class="fas fa-trash mr-1"></i> Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Pagination -->
                    @if($comments->hasPages())
                    <div class="px-4 py-4 border-t border-gray-200">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                            <div class="text-sm text-gray-700">
                                Showing {{ $comments->firstItem() ?? 0 }} to {{ $comments->lastItem() ?? 0 }} of {{ $comments->total() }} comments
                            </div>
                            <div class="mt-4 sm:mt-0">
                                {{ $comments->links() }}
                            </div>
                        </div>
                    </div>
                    @endif
                    
                    @else
                    <div class="px-4 py-12 text-center">
                        <i class="fas fa-comments text-gray-400 text-5xl mb-4"></i>
                        <h3 class="text-lg font-medium text-gray-900 mb-2">No comments found</h3>
                        <p class="text-gray-500">There are no comments to moderate at the moment.</p>
                    </div>
                    @endif
                </div>
            </div>
        </main>
    </div>

    <!-- Flash Messages -->
    @if(session('success'))
    <div id="flash-message" class="fixed top-4 right-4 z-50">
        <div class="rounded-md bg-green-50 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-green-400"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm font-medium text-green-800">{{ session('success') }}</p>
                </div>
                <div class="ml-auto pl-3">
                    <div class="-mx-1.5 -my-1.5">
                        <button type="button" onclick="document.getElementById('flash-message').remove()" class="inline-flex rounded-md bg-green-50 p-1.5 text-green-500 hover:bg-green-100">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <script>
        // Auto-hide flash message
        setTimeout(() => {
            const flash = document.getElementById('flash-message');
            if (flash) flash.remove();
        }, 5000);
    </script>
</body>
</html>
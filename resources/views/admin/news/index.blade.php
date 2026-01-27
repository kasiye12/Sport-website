@extends('layouts.app')

@section('title', 'Manage News')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Manage News</h1>
        <a href="{{ route('admin.news.create') }}" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
            + Create News
        </a>
    </div>

    <!-- Enhanced Filters -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
        <form method="GET" action="{{ route('admin.news.index') }}" class="space-y-6">
            <!-- Search Bar -->
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" 
                       placeholder="Search news by title, content, or slug..." 
                       class="pl-10 block w-full border-gray-300 rounded-md shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <!-- Status Filter -->
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select id="status" name="status" class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                        <option value="">All Status</option>
                        <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="published" {{ request('status') == 'published' ? 'selected' : '' }}>Published</option>
                        <option value="archived" {{ request('status') == 'archived' ? 'selected' : '' }}>Archived</option>
                    </select>
                </div>
                
                <!-- Type Filter -->
                <div>
                    <label for="type" class="block text-sm font-medium text-gray-700 mb-1">Type</label>
                    <select id="type" name="type" class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                        <option value="">All Types</option>
                        <option value="article" {{ request('type') == 'article' ? 'selected' : '' }}>Article</option>
                        <option value="video" {{ request('type') == 'video' ? 'selected' : '' }}>Video</option>
                        <option value="podcast" {{ request('type') == 'podcast' ? 'selected' : '' }}>Podcast</option>
                        <option value="infographic" {{ request('type') == 'infographic' ? 'selected' : '' }}>Infographic</option>
                    </select>
                </div>
                
                <!-- Category Filter -->
                <div>
                    <label for="category" class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                    <select id="category" name="category" class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                        <option value="">All Categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ request('category') == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                
                <!-- Author Filter -->
                <div>
                    <label for="author" class="block text-sm font-medium text-gray-700 mb-1">Author</label>
                    <select id="author" name="author" class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                        <option value="">All Authors</option>
                        @foreach($authors as $author)
                            <option value="{{ $author->id }}" {{ request('author') == $author->id ? 'selected' : '' }}>
                                {{ $author->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <!-- Date Range -->
                <div>
                    <label for="date_from" class="block text-sm font-medium text-gray-700 mb-1">Date From</label>
                    <input type="date" id="date_from" name="date_from" value="{{ request('date_from') }}" 
                           class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                </div>
                
                <div>
                    <label for="date_to" class="block text-sm font-medium text-gray-700 mb-1">Date To</label>
                    <input type="date" id="date_to" name="date_to" value="{{ request('date_to') }}" 
                           class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                </div>
                
                <!-- Featured Filter -->
                <div>
                    <label for="featured" class="block text-sm font-medium text-gray-700 mb-1">Featured</label>
                    <select id="featured" name="featured" class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                        <option value="">All</option>
                        <option value="yes" {{ request('featured') == 'yes' ? 'selected' : '' }}>Featured Only</option>
                        <option value="no" {{ request('featured') == 'no' ? 'selected' : '' }}>Not Featured</option>
                    </select>
                </div>
                
                <!-- Breaking News Filter -->
                <div>
                    <label for="breaking" class="block text-sm font-medium text-gray-700 mb-1">Breaking News</label>
                    <select id="breaking" name="breaking" class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                        <option value="">All</option>
                        <option value="yes" {{ request('breaking') == 'yes' ? 'selected' : '' }}>Breaking Only</option>
                        <option value="no" {{ request('breaking') == 'no' ? 'selected' : '' }}>Not Breaking</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Sort By -->
                <div>
                    <label for="sort_by" class="block text-sm font-medium text-gray-700 mb-1">Sort By</label>
                    <select id="sort_by" name="sort_by" class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                        <option value="created_at" {{ request('sort_by') == 'created_at' ? 'selected' : '' }}>Created Date</option>
                        <option value="published_at" {{ request('sort_by') == 'published_at' ? 'selected' : '' }}>Published Date</option>
                        <option value="updated_at" {{ request('sort_by') == 'updated_at' ? 'selected' : '' }}>Updated Date</option>
                        <option value="view_count" {{ request('sort_by') == 'view_count' ? 'selected' : '' }}>Views</option>
                        <option value="title" {{ request('sort_by') == 'title' ? 'selected' : '' }}>Title</option>
                        <option value="status" {{ request('sort_by') == 'status' ? 'selected' : '' }}>Status</option>
                        <option value="type" {{ request('sort_by') == 'type' ? 'selected' : '' }}>Type</option>
                    </select>
                </div>
                
                <!-- Sort Order -->
                <div>
                    <label for="sort_order" class="block text-sm font-medium text-gray-700 mb-1">Sort Order</label>
                    <select id="sort_order" name="sort_order" class="w-full border-gray-300 rounded-md shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                        <option value="desc" {{ request('sort_order') == 'desc' ? 'selected' : '' }}>Descending</option>
                        <option value="asc" {{ request('sort_order') == 'asc' ? 'selected' : '' }}>Ascending</option>
                    </select>
                </div>
                
                <!-- Actions -->
                <div class="flex items-end space-x-2">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 w-full">
                        <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        Apply Filters
                    </button>
                    <a href="{{ route('admin.news.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300 w-full text-center">
                        <svg class="w-4 h-4 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        Clear All
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Results Summary -->
    @if(request()->anyFilled(['search', 'status', 'type', 'category', 'author', 'date_from', 'date_to', 'featured', 'breaking']))
    <div class="mb-4 bg-blue-50 border border-blue-200 rounded-lg p-4">
        <div class="flex items-center">
            <svg class="w-5 h-5 text-blue-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="text-sm font-medium text-blue-800">
                Showing {{ $news->total() }} results with filters applied
                @if(request('search'))
                    • Search: "{{ request('search') }}"
                @endif
                @if(request('status'))
                    • Status: {{ ucfirst(request('status')) }}
                @endif
                @if(request('type'))
                    • Type: {{ ucfirst(request('type')) }}
                @endif
                @if(request('category') && $categories->find(request('category')))
                    • Category: {{ $categories->find(request('category'))->name }}
                @endif
            </span>
        </div>
    </div>
    @endif

    <!-- News Table -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Title
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Author
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Status
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Type
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Published
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Views
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($news as $article)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div class="flex items-center">
                                @if($article->thumbnail || $article->image)
                                <div class="flex-shrink-0 h-12 w-16 mr-3">
                                    @php
                                        $image = $article->thumbnail ?: $article->image;
                                    @endphp
                                    @if(filter_var($image, FILTER_VALIDATE_URL))
                                        <img class="h-12 w-16 rounded object-cover" src="{{ $image }}" alt="{{ $article->title }}">
                                    @else
                                        <img class="h-12 w-16 rounded object-cover" src="{{ asset('storage/' . $image) }}" alt="{{ $article->title }}">
                                    @endif
                                </div>
                                @endif
                                <div>
                                    <div class="text-sm font-medium text-gray-900">
                                        <a href="{{ route('news.show', $article->slug) }}" class="hover:text-blue-600" target="_blank">
                                            {{ Str::limit($article->title, 50) }}
                                        </a>
                                    </div>
                                    <div class="text-xs text-gray-500 mt-1">
                                        @if($article->categories->isNotEmpty())
                                            @foreach($article->categories->take(3) as $category)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium mr-1 mb-1" style="background-color: {{ $category->color }}20; color: {{ $category->color }};">
                                                {{ $category->name }}
                                            </span>
                                            @endforeach
                                            @if($article->categories->count() > 3)
                                            <span class="text-xs text-gray-400">+{{ $article->categories->count() - 3 }} more</span>
                                            @endif
                                        @else
                                            <span class="text-xs text-gray-400">No categories</span>
                                        @endif
                                    </div>
                                    @if($article->excerpt)
                                    <div class="text-xs text-gray-600 mt-1">
                                        {{ Str::limit($article->excerpt, 80) }}
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            @if($article->user)
                            <div class="flex items-center">
                                <div class="flex-shrink-0 h-8 w-8 rounded-full bg-gray-200 flex items-center justify-center overflow-hidden">
                                    @if($article->user->avatar)
                                        @if(filter_var($article->user->avatar, FILTER_VALIDATE_URL))
                                            <img src="{{ $article->user->avatar }}" 
                                                 alt="{{ $article->user->name }}" 
                                                 class="h-8 w-8 object-cover">
                                        @else
                                            <img src="{{ asset('storage/' . $article->user->avatar) }}" 
                                                 alt="{{ $article->user->name }}" 
                                                 class="h-8 w-8 object-cover">
                                        @endif
                                    @else
                                        <span class="text-xs font-medium text-gray-600">
                                            {{ substr($article->user->name, 0, 2) }}
                                        </span>
                                    @endif
                                </div>
                                <div class="ml-3">
                                    <div class="text-sm font-medium text-gray-900">
                                        {{ $article->user->name }}
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        {{ $article->user->email }}
                                    </div>
                                </div>
                            </div>
                            @elseif($article->author)
                            <div class="text-sm font-medium text-gray-900">
                                {{ $article->author }}
                            </div>
                            <div class="text-xs text-gray-500">
                                External Author
                            </div>
                            @else
                            <span class="text-sm text-gray-500">Unknown Author</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="space-y-1">
                                @if($article->status == 'published')
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                    Published
                                </span>
                                @elseif($article->status == 'draft')
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                    Draft
                                </span>
                                @elseif($article->status == 'archived')
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">
                                    Archived
                                </span>
                                @else
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">
                                    {{ ucfirst($article->status) }}
                                </span>
                                @endif
                                
                                @if($article->is_featured)
                                <div>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                        Featured
                                    </span>
                                </div>
                                @endif
                                
                                @if($article->is_breaking)
                                <div>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                        Breaking
                                    </span>
                                </div>
                                @endif
                                
                                @if($article->allow_comments)
                                <div>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-indigo-100 text-indigo-800">
                                        Comments On
                                    </span>
                                </div>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500">
                            <span class="px-2 py-1 text-xs font-medium rounded-full 
                                {{ $article->type == 'video' ? 'bg-purple-100 text-purple-800' : 
                                   ($article->type == 'podcast' ? 'bg-indigo-100 text-indigo-800' : 
                                   ($article->type == 'infographic' ? 'bg-pink-100 text-pink-800' : 
                                   'bg-gray-100 text-gray-800')) }}">
                                {{ ucfirst($article->type ?? 'article') }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500">
                            <div>
                                @if($article->published_at)
                                    <div>{{ $article->published_at->format('M d, Y') }}</div>
                                    <div class="text-xs text-gray-400">{{ $article->published_at->diffForHumans() }}</div>
                                @else
                                    <div>Not published</div>
                                    <div class="text-xs text-gray-400">Created: {{ $article->created_at->format('M d, Y') }}</div>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="space-y-1">
                                <div class="flex items-center text-sm text-gray-500">
                                    <svg class="w-4 h-4 text-gray-400 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    {{ number_format($article->view_count ?? 0) }}
                                </div>
                                <div class="flex items-center text-xs text-gray-400">
                                    <svg class="w-3 h-3 text-gray-400 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                    </svg>
                                    {{ number_format($article->like_count ?? 0) }}
                                </div>
                                <div class="flex items-center text-xs text-gray-400">
                                    <svg class="w-3 h-3 text-gray-400 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                    </svg>
                                    {{ number_format($article->comment_count ?? 0) }}
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex flex-col space-y-2">
                                <div class="flex space-x-2">
                                    <a href="{{ route('admin.news.edit', $article->id) }}" 
                                       class="inline-flex items-center px-2 py-1 text-xs bg-blue-50 text-blue-700 rounded hover:bg-blue-100">
                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                        Edit
                                    </a>
                                    <a href="{{ route('news.show', $article->slug) }}" target="_blank"
                                       class="inline-flex items-center px-2 py-1 text-xs bg-green-50 text-green-700 rounded hover:bg-green-100">
                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        View
                                    </a>
                                </div>
                                <div class="flex space-x-2">
                                    @if($article->status == 'draft')
                                    <form action="{{ route('admin.news.publish', $article->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" 
                                                onclick="return confirm('Publish this news article?')"
                                                class="inline-flex items-center px-2 py-1 text-xs bg-green-50 text-green-700 rounded hover:bg-green-100">
                                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                            </svg>
                                            Publish
                                        </button>
                                    </form>
                                    @endif
                                    
                                    @if($article->status == 'published')
                                    <form action="{{ route('admin.news.unpublish', $article->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" 
                                                onclick="return confirm('Unpublish this news article?')"
                                                class="inline-flex items-center px-2 py-1 text-xs bg-yellow-50 text-yellow-700 rounded hover:bg-yellow-100">
                                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                            Unpublish
                                        </button>
                                    </form>
                                    @endif
                                    
                                    <form action="{{ route('admin.news.destroy', $article->id) }}" method="POST" 
                                          onsubmit="return confirm('Are you sure you want to delete this news article?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="inline-flex items-center px-2 py-1 text-xs bg-red-50 text-red-700 rounded hover:bg-red-100">
                                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">No news articles found</h3>
                            <p class="mt-1 text-sm text-gray-500">
                                @if(request()->anyFilled(['search', 'status', 'type', 'category', 'author', 'date_from', 'date_to', 'featured', 'breaking']))
                                    Try adjusting your filters or search terms
                                @else
                                    Get started by creating a new news article
                                @endif
                            </p>
                            <div class="mt-6 space-x-2">
                                @if(request()->anyFilled(['search', 'status', 'type', 'category', 'author', 'date_from', 'date_to', 'featured', 'breaking']))
                                <a href="{{ route('admin.news.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md shadow-sm text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                    Clear Filters
                                </a>
                                @endif
                                <a href="{{ route('admin.news.create') }}" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                    + Create News
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        @if($news->hasPages())
        <div class="px-6 py-4 border-t border-gray-200">
            {{ $news->links() }}
        </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
    // Set max date for date_to to today
    document.addEventListener('DOMContentLoaded', function() {
        const today = new Date().toISOString().split('T')[0];
        const dateToInput = document.getElementById('date_to');
        if (dateToInput) {
            dateToInput.max = today;
        }
        
        // Set min date for date_from based on date_to
        const dateFromInput = document.getElementById('date_from');
        const dateToInputField = document.getElementById('date_to');
        
        if (dateFromInput && dateToInputField) {
            dateFromInput.addEventListener('change', function() {
                dateToInputField.min = this.value;
            });
            
            dateToInputField.addEventListener('change', function() {
                dateFromInput.max = this.value;
            });
        }
        
        // Auto-submit on select change for some filters
        const autoSubmitFilters = ['sort_by', 'sort_order'];
        autoSubmitFilters.forEach(filterId => {
            const filter = document.getElementById(filterId);
            if (filter) {
                filter.addEventListener('change', function() {
                    this.form.submit();
                });
            }
        });
        
        // Confirm actions
        const publishForms = document.querySelectorAll('form[action*="publish"], form[action*="unpublish"]');
        publishForms.forEach(form => {
            form.addEventListener('submit', function(e) {
                const action = this.action.includes('publish') ? 'publish' : 'unpublish';
                if (!confirm(`Are you sure you want to ${action} this news article?`)) {
                    e.preventDefault();
                }
            });
        });
    });
</script>
@endpush

@endsection
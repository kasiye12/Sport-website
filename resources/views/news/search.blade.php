@extends('layouts.app')

@section('title', 'Search Results' . ($query ? " for \"{$query}\"" : ''))

@section('content')
<div class="container mx-auto px-4 py-8">
    <!-- Search Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-4">
            @if($query)
            Search Results for "{{ $query }}"
            @else
            Search News
            @endif
        </h1>
        
        <!-- Search Form -->
        <form action="{{ route('news.search') }}" method="GET" class="max-w-2xl">
            <div class="flex gap-2">
                <div class="flex-1">
                    <input type="text" 
                           name="q" 
                           value="{{ $query }}" 
                           placeholder="Search news articles..." 
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                <button type="submit" class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors duration-150">
                    Search
                </button>
            </div>
        </form>
    </div>

    <!-- Results -->
    @if($query)
    <div class="mb-6">
        <p class="text-gray-600">
            Found {{ $news->total() }} {{ Str::plural('result', $news->total()) }}
        </p>
    </div>
    @endif

    @if($news->isEmpty())
    <div class="text-center py-12">
        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <h3 class="mt-2 text-sm font-medium text-gray-900">No results found</h3>
        <p class="mt-1 text-sm text-gray-500">
            @if($query)
            Try searching with different keywords or browse all news.
            @else
            Enter a search term to find news articles.
            @endif
        </p>
        @if($query)
        <div class="mt-6">
            <a href="{{ route('news.index') }}" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                Browse All News
            </a>
        </div>
        @endif
    </div>
    @else
    <div class="space-y-6">
        @foreach($news as $article)
        <article class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow duration-300">
            <div class="flex flex-col md:flex-row gap-6">
                @if($article->thumbnail && is_string($article->thumbnail))
                <div class="md:w-48 flex-shrink-0">
                    <a href="{{ route('news.show', $article->slug) }}" class="block">
                        <img src="{{ asset('storage/' . $article->thumbnail) }}" alt="{{ $article->title }}" class="w-full h-48 object-cover rounded-lg">
                    </a>
                </div>
                @endif
                <div class="flex-1">
                    <div class="flex flex-wrap items-center gap-2 mb-3">
                        @if($article->categories && $article->categories->isNotEmpty())
                            @foreach($article->categories->take(3) as $category)
                            <a href="{{ route('news.category', $category->slug) }}" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium" style="background-color: {{ $category->color }}20; color: {{ $category->color }};">
                                {{ $category->name }}
                            </a>
                            @endforeach
                        @endif
                    </div>
                    
                    <h3 class="text-xl font-bold text-gray-900 mb-3">
                        <a href="{{ route('news.show', $article->slug) }}" class="hover:text-blue-600 transition-colors duration-150">
                            {{ $article->title }}
                        </a>
                    </h3>
                    
                    <p class="text-gray-600 mb-4">{{ $article->excerpt }}</p>
                    
                    <div class="flex items-center justify-between text-sm text-gray-500">
                        <span>{{ $article->getPublishedDateFormatted() }} • {{ $article->getReadingTime() }} min read</span>
                        <span>{{ number_format($article->view_count) }} views</span>
                    </div>
                </div>
            </div>
        </article>
        @endforeach
    </div>

    <!-- Pagination -->
    <div class="mt-8">
        {{ $news->appends(['q' => $query])->links() }}
    </div>
    @endif
</div>
@endsection
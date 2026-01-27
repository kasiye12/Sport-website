@extends('layouts.app')

@section('title', 'Trending News - Most Popular Articles')

@section('content')
<div class="container mx-auto px-4 py-8">
    <!-- Header -->
    <div class="mb-8 text-center">
        <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">Trending News</h1>
        <p class="text-gray-600 max-w-2xl mx-auto">Discover the most popular and talked-about sports news articles from around the world.</p>
    </div>

    <!-- Trending News -->
    @if($news->isEmpty())
    <div class="text-center py-12">
        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
        </svg>
        <h3 class="mt-2 text-sm font-medium text-gray-900">No trending articles found</h3>
        <p class="mt-1 text-sm text-gray-500">Check back later for trending news.</p>
    </div>
    @else
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Top 3 Trending -->
        <div class="lg:col-span-2">
            @foreach($news->take(3) as $index => $article)
            <article class="{{ $index > 0 ? 'mt-8' : '' }} bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow duration-300">
                <div class="md:flex">
                    @if($article->thumbnail && is_string($article->thumbnail))
                    <div class="md:w-48 flex-shrink-0">
                        <a href="{{ route('news.show', $article->slug) }}">
                            <img src="{{ asset('storage/' . $article->thumbnail) }}" alt="{{ $article->title }}" class="w-full h-48 md:h-full object-cover">
                        </a>
                    </div>
                    @endif
                    <div class="p-6 flex-1">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center space-x-2">
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-blue-100 text-blue-800 font-bold">
                                    {{ $index + 1 }}
                                </span>
                                @if($article->categories && $article->categories->isNotEmpty())
                                    @foreach($article->categories->take(2) as $category)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium" style="background-color: {{ $category->color }}20; color: {{ $category->color }};">
                                        {{ $category->name }}
                                    </span>
                                    @endforeach
                                @endif
                            </div>
                            <div class="flex items-center space-x-2 text-sm text-gray-500">
                                <span class="flex items-center">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    {{ number_format($article->view_count) }}
                                </span>
                            </div>
                        </div>
                        
                        <h3 class="text-xl font-bold text-gray-900 mb-3">
                            <a href="{{ route('news.show', $article->slug) }}" class="hover:text-blue-600 transition-colors duration-150">
                                {{ $article->title }}
                            </a>
                        </h3>
                        
                        <p class="text-gray-600 mb-4">{{ $article->excerpt }}</p>
                        
                        <div class="flex items-center justify-between text-sm text-gray-500">
                            <span>{{ $article->getPublishedDateFormatted() }} • {{ $article->getReadingTime() }} min read</span>
                        </div>
                    </div>
                </div>
            </article>
            @endforeach
        </div>

        <!-- Trending List -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Most Viewed</h3>
                <div class="space-y-4">
                    @foreach($news->skip(3)->take(10) as $index => $article)
                    <a href="{{ route('news.show', $article->slug) }}" class="block group">
                        <div class="flex items-start space-x-3">
                            <span class="flex-shrink-0 w-6 h-6 rounded-full bg-gray-100 flex items-center justify-center text-sm font-medium text-gray-600">
                                {{ $index + 4 }}
                            </span>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-gray-900 group-hover:text-blue-600 truncate">{{ $article->title }}</p>
                                <div class="flex items-center space-x-2 text-xs text-gray-500 mt-1">
                                    <span>{{ $article->getPublishedDateRelative() }}</span>
                                    <span>•</span>
                                    <span>{{ number_format($article->view_count) }} views</span>
                                </div>
                            </div>
                        </div>
                    </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- More Trending -->
    @if($news->count() > 13)
    <div class="mt-12">
        <h3 class="text-2xl font-bold text-gray-900 mb-6">More Trending Articles</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($news->skip(13) as $article)
            <article class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow duration-300">
                <div class="flex items-center space-x-2 mb-3">
                    @if($article->categories && $article->categories->isNotEmpty())
                        @foreach($article->categories->take(1) as $category)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium" style="background-color: {{ $category->color }}20; color: {{ $category->color }};">
                            {{ $category->name }}
                        </span>
                        @endforeach
                    @endif
                </div>
                
                <h4 class="text-lg font-bold text-gray-900 mb-3">
                    <a href="{{ route('news.show', $article->slug) }}" class="hover:text-blue-600 transition-colors duration-150">
                        {{ $article->title }}
                    </a>
                </h4>
                
                <div class="flex items-center justify-between text-sm text-gray-500">
                    <span>{{ $article->getPublishedDateFormatted() }}</span>
                    <span>{{ number_format($article->view_count) }} views</span>
                </div>
            </article>
            @endforeach
        </div>
    </div>
    @endif

    <!-- Pagination -->
    <div class="mt-12">
        {{ $news->links() }}
    </div>
    @endif
</div>
@endsection
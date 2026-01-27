@extends('layouts.app')

@section('title', ucfirst($type) . ' News')

@section('content')
<div class="container mx-auto px-4 py-8">
    <!-- Header -->
    <div class="mb-8 text-center">
        @if($type == 'video')
        <div class="inline-flex items-center px-4 py-2 rounded-full mb-4 bg-purple-100 text-purple-800">
            <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM9.555 7.168A1 1 0 008 8v4a1 1 0 001.555.832l3-2a1 1 0 000-1.664l-3-2z" clip-rule="evenodd" />
            </svg>
            <span class="text-lg font-semibold">Video Content</span>
        </div>
        @elseif($type == 'podcast')
        <div class="inline-flex items-center px-4 py-2 rounded-full mb-4 bg-green-100 text-green-800">
            <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 3a1 1 0 00-1.447-.894L8.763 6H5a3 3 0 000 6h.28l1.771 5.316A1 1 0 008 18h1a1 1 0 001-1v-4.382l6.553 3.276A1 1 0 0018 15V3z" clip-rule="evenodd" />
            </svg>
            <span class="text-lg font-semibold">Podcasts</span>
        </div>
        @else
        <div class="inline-flex items-center px-4 py-2 rounded-full mb-4 bg-blue-100 text-blue-800">
            <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z" clip-rule="evenodd" />
            </svg>
            <span class="text-lg font-semibold">Articles</span>
        </div>
        @endif
        
        <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">{{ ucfirst($type) }} News</h1>
        <p class="text-gray-600 max-w-2xl mx-auto">
            @if($type == 'video')
            Watch the latest video content, highlights, and interviews from the world of sports.
            @elseif($type == 'podcast')
            Listen to insightful podcasts, interviews, and discussions about sports.
            @else
            Read in-depth articles, analysis, and reports from our sports journalists.
            @endif
        </p>
    </div>

    <!-- News Grid -->
    @if($news->isEmpty())
    <div class="text-center py-12">
        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
        </svg>
        <h3 class="mt-2 text-sm font-medium text-gray-900">No {{ $type }} articles found</h3>
        <p class="mt-1 text-sm text-gray-500">Check back later for new content.</p>
        <div class="mt-6">
            <a href="{{ route('news.index') }}" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                Browse All News
            </a>
        </div>
    </div>
    @else
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        @foreach($news as $article)
        <article class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow duration-300">
            @if($article->thumbnail && is_string($article->thumbnail))
            <a href="{{ route('news.show', $article->slug) }}">
                <img src="{{ asset('storage/' . $article->thumbnail) }}" alt="{{ $article->title }}" class="w-full h-48 object-cover">
            </a>
            @endif
            <div class="p-6">
                <div class="flex items-center space-x-2 mb-3">
                    @if($article->categories && $article->categories->isNotEmpty())
                        @foreach($article->categories->take(2) as $category)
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
                    <span>{{ $article->getPublishedDateFormatted() }}</span>
                    <div class="flex items-center space-x-2">
                        <span>{{ $article->getReadingTime() }} min read</span>
                        <span>•</span>
                        <span>{{ number_format($article->view_count) }} views</span>
                    </div>
                </div>
            </div>
        </article>
        @endforeach
    </div>

    <!-- Pagination -->
    <div class="mt-12">
        {{ $news->links() }}
    </div>
    @endif
</div>
@endsection
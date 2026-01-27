@extends('layouts.app')

@section('title', 'Sports News & Latest Updates')
@section('description', 'Get the latest sports news, match reports, transfer updates, and analysis from around the world.')

@section('content')
<div class="container mx-auto px-4 py-8">
    <!-- Breaking News Banner -->
    @if(isset($breakingNews) && $breakingNews && $breakingNews->isNotEmpty())
    <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4">
        <div class="flex items-center">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 mr-3">
                BREAKING
            </span>
            <div class="flex-1">
                @foreach($breakingNews as $news)
                <a href="{{ route('news.show', $news->slug) }}" class="block hover:text-red-600 transition duration-150">
                    <div class="font-semibold">{{ $news->title }}</div>
                    <div class="text-sm text-gray-600">{{ $news->getPublishedDateRelative() }}</div>
                </a>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    <div class="flex flex-col lg:flex-row gap-8">
        <!-- Main Content -->
        <div class="lg:w-2/3">
            <!-- Featured News -->
            @if(isset($featuredNews) && $featuredNews && $featuredNews->isNotEmpty())
            <div class="mb-8">
                <h2 class="text-2xl font-bold text-gray-900 mb-4">Featured News</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @foreach($featuredNews as $news)
                    <article class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow duration-300">
                        <div class="p-6">
                            <div class="flex items-center space-x-2 mb-2">
                                @if($news->categories && $news->categories->isNotEmpty())
                                    @foreach($news->categories->take(2) as $category)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium" style="background-color: {{ $category->color }}20; color: {{ $category->color }};">
                                        {{ $category->name }}
                                    </span>
                                    @endforeach
                                @endif
                            </div>
                            <h3 class="text-xl font-bold text-gray-900 mb-3">
                                <a href="{{ route('news.show', $news->slug) }}" class="hover:text-blue-600 transition-colors duration-150">
                                    {{ $news->title }}
                                </a>
                            </h3>
                            <p class="text-gray-600 mb-4">{{ $news->excerpt }}</p>
                            <div class="flex items-center justify-between text-sm text-gray-500">
                                <div class="flex items-center space-x-4">
                                    <span>{{ $news->getPublishedDateFormatted() }}</span>
                                    <span>•</span>
                                    <span>{{ $news->getReadingTime() }} min read</span>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <span class="flex items-center">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        {{ number_format($news->view_count) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </article>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Latest News -->
            <div>
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-bold text-gray-900">Latest News</h2>
                    <div class="flex space-x-2">
                        <select id="categoryFilter" class="border-gray-300 rounded-md shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                            <option value="">All Categories</option>
                            @if(isset($categories) && $categories)
                                @foreach($categories as $category)
                                <option value="{{ $category->slug }}" {{ request('category') == $category->slug ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                                @endforeach
                            @endif
                        </select>
                        <select id="typeFilter" class="border-gray-300 rounded-md shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                            <option value="">All Types</option>
                            <option value="article" {{ request('type') == 'article' ? 'selected' : '' }}>Articles</option>
                            <option value="video" {{ request('type') == 'video' ? 'selected' : '' }}>Videos</option>
                            <option value="podcast" {{ request('type') == 'podcast' ? 'selected' : '' }}>Podcasts</option>
                        </select>
                    </div>
                </div>

                @if($news->count() == 0)
                <div class="text-center py-12">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">No news articles found</h3>
                    <p class="mt-1 text-sm text-gray-500">Check back later for the latest updates.</p>
                </div>
                @else
                <div class="space-y-6">
                    @foreach($news as $article)
                    @if($article && is_object($article))
                    <article class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow duration-300">
                        <div class="flex flex-col md:flex-row gap-6">
                            @if(property_exists($article, 'thumbnail') && !empty($article->thumbnail) && is_string($article->thumbnail))
                            <div class="md:w-48 flex-shrink-0">
                                <a href="{{ route('news.show', $article->slug) }}" class="block">
                                    <img src="{{ asset('storage/' . $article->thumbnail) }}" alt="{{ $article->title }}" class="w-full h-48 object-cover rounded-lg">
                                </a>
                            </div>
                            @endif
                            <div class="flex-1">
                                <div class="flex flex-wrap items-center gap-2 mb-3">
                                    @if(property_exists($article, 'categories') && $article->categories && $article->categories->isNotEmpty())
                                        @foreach($article->categories->take(3) as $category)
                                        <a href="{{ route('news.category', $category->slug) }}" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium hover:opacity-80 transition-opacity" style="background-color: {{ $category->color }}20; color: {{ $category->color }};">
                                            {{ $category->name }}
                                        </a>
                                        @endforeach
                                    @endif
                                    @if(property_exists($article, 'is_breaking') && $article->is_breaking)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                        BREAKING
                                    </span>
                                    @endif
                                    @if(property_exists($article, 'type') && $article->type == 'video')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                        <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM9.555 7.168A1 1 0 008 8v4a1 1 0 001.555.832l3-2a1 1 0 000-1.664l-3-2z" clip-rule="evenodd" />
                                        </svg>
                                        VIDEO
                                    </span>
                                    @elseif(property_exists($article, 'type') && $article->type == 'podcast')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M18 3a1 1 0 00-1.447-.894L8.763 6H5a3 3 0 000 6h.28l1.771 5.316A1 1 0 008 18h1a1 1 0 001-1v-4.382l6.553 3.276A1 1 0 0018 15V3z" clip-rule="evenodd" />
                                        </svg>
                                        PODCAST
                                    </span>
                                    @endif
                                </div>
                                
                                <h3 class="text-xl font-bold text-gray-900 mb-3">
                                    <a href="{{ route('news.show', $article->slug) }}" class="hover:text-blue-600 transition-colors duration-150">
                                        {{ $article->title ?? 'Untitled Article' }}
                                    </a>
                                </h3>
                                
                                <p class="text-gray-600 mb-4">{{ $article->excerpt ?? 'No excerpt available' }}</p>
                                
                                <div class="flex flex-wrap items-center justify-between text-sm text-gray-500">
                                    <div class="flex items-center space-x-4">
                                        <span>{{ $article->getPublishedDateRelative() ?? 'Unknown date' }}</span>
                                        <span>•</span>
                                        <span>{{ $article->getReadingTime() ?? 1 }} min read</span>
                                        @if(property_exists($article, 'source') && $article->source)
                                        <span>•</span>
                                        <span>Source: {{ $article->source }}</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center space-x-4 mt-2 md:mt-0">
                                        <span class="flex items-center">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            {{ number_format($article->view_count ?? 0) }}
                                        </span>
                                        <span class="flex items-center">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                            </svg>
                                            {{ number_format($article->like_count ?? 0) }}
                                        </span>
                                        <span class="flex items-center">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                            </svg>
                                            {{ number_format($article->comment_count ?? 0) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </article>
                    @endif
                    @endforeach
                </div>

                <!-- Pagination -->
                <div class="mt-8">
                    {{ $news->links() }}
                </div>
                @endif
            </div>
        </div>

        <!-- Sidebar -->
        <div class="lg:w-1/3">
            <!-- Categories -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Categories</h3>
                <div class="space-y-2">
                    @if(isset($categories) && $categories && $categories->isNotEmpty())
                        @foreach($categories as $category)
                        <a href="{{ route('news.category', $category->slug) }}" class="flex items-center justify-between p-2 rounded-lg hover:bg-gray-50 transition-colors duration-150">
                            <div class="flex items-center">
                                <span class="w-3 h-3 rounded-full mr-3" style="background-color: {{ $category->color }}"></span>
                                <span class="text-gray-700">{{ $category->name }}</span>
                            </div>
                            <span class="text-sm text-gray-500">{{ $category->news_count ?? 0 }}</span>
                        </a>
                        @endforeach
                    @else
                    <p class="text-gray-500 text-sm">No categories available</p>
                    @endif
                </div>
            </div>

            <!-- Trending News -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Trending Now</h3>
                <div class="space-y-4">
                    @if(isset($featuredNews) && $featuredNews && $featuredNews->isNotEmpty())
                        @foreach($featuredNews->take(5) as $news)
                        <a href="{{ route('news.show', $news->slug) }}" class="block group">
                            <div class="flex items-start space-x-3">
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900 group-hover:text-blue-600 truncate">{{ $news->title }}</p>
                                    <div class="flex items-center space-x-2 text-xs text-gray-500 mt-1">
                                        <span>{{ $news->getPublishedDateRelative() }}</span>
                                        <span>•</span>
                                        <span>{{ $news->view_count }} views</span>
                                    </div>
                                </div>
                            </div>
                        </a>
                        @endforeach
                    @else
                    <p class="text-gray-500 text-sm">No trending news available</p>
                    @endif
                </div>
                <div class="mt-4">
                    <a href="{{ route('news.trending') }}" class="text-sm font-medium text-blue-600 hover:text-blue-800">View all trending →</a>
                </div>
            </div>

            <!-- Newsletter Signup -->
            <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg shadow-sm border border-blue-100 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Stay Updated</h3>
                <p class="text-sm text-gray-600 mb-4">Get the latest sports news delivered to your inbox.</p>
                <form action="#" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <input type="email" name="email" placeholder="Your email address" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                    <button type="submit" class="w-full bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors duration-150">
                        Subscribe
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const categoryFilter = document.getElementById('categoryFilter');
        const typeFilter = document.getElementById('typeFilter');
        
        function updateFilters() {
            const params = new URLSearchParams(window.location.search);
            
            if (categoryFilter && categoryFilter.value) {
                params.set('category', categoryFilter.value);
            } else {
                params.delete('category');
            }
            
            if (typeFilter && typeFilter.value) {
                params.set('type', typeFilter.value);
            } else {
                params.delete('type');
            }
            
            // Reset to page 1 when filtering
            params.delete('page');
            
            window.location.href = '{{ route("news.index") }}?' + params.toString();
        }
        
        if (categoryFilter) {
            categoryFilter.addEventListener('change', updateFilters);
        }
        
        if (typeFilter) {
            typeFilter.addEventListener('change', updateFilters);
        }
    });
</script>
@endpush
@endsection
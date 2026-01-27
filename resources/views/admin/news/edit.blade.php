@extends('layouts.app')


@section('title', 'Edit News Article')
<link rel="stylesheet" href="https://unpkg.com/trix@2.0.0/dist/trix.css">
<script src="https://unpkg.com/trix@2.0.0/dist/trix.umd.min.js"></script>

<!-- Replace textarea with: -->
<trix-editor input="content" class="trix-content"></trix-editor>
<input type="hidden" id="content" name="content" value="{{ old('content', $news->content ?? '') }}">
@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="max-w-4xl mx-auto">
        <!-- Header -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Edit News Article</h1>
                    <p class="text-gray-600 mt-2">Edit "{{ $news->title }}"</p>
                </div>
                <a href="{{ route('news.show', $news->slug) }}" target="_blank" 
                   class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2">
                    View Article
                </a>
            </div>
        </div>

        <!-- Edit Form -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <form action="{{ route('admin.news.update', $news->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                
                <!-- Current Images Preview -->
                @if($news->image || $news->thumbnail)
                <div class="mb-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-3">Current Images</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @if($news->image)
                        <div>
                            <p class="text-sm font-medium text-gray-700 mb-2">Featured Image</p>
                            <img src="{{ asset('storage/' . $news->image) }}" alt="Current featured image" class="w-full h-48 object-cover rounded-md">
                            <p class="mt-1 text-sm text-gray-500">{{ $news->image }}</p>
                        </div>
                        @endif
                        
                        @if($news->thumbnail)
                        <div>
                            <p class="text-sm font-medium text-gray-700 mb-2">Thumbnail</p>
                            <img src="{{ asset('storage/' . $news->thumbnail) }}" alt="Current thumbnail" class="w-full h-48 object-cover rounded-md">
                            <p class="mt-1 text-sm text-gray-500">{{ $news->thumbnail }}</p>
                        </div>
                        @endif
                    </div>
                </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Left Column -->
                    <div class="space-y-6">
                        <!-- Title -->
                        <div>
                            <label for="title" class="block text-sm font-medium text-gray-700 mb-2">Title *</label>
                            <input type="text" id="title" name="title" value="{{ old('title', $news->title) }}" 
                                   required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('title') border-red-500 @enderror">
                            @error('title')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Excerpt -->
                        <div>
                            <label for="excerpt" class="block text-sm font-medium text-gray-700 mb-2">Excerpt</label>
                            <textarea id="excerpt" name="excerpt" rows="3" 
                                      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">{{ old('excerpt', $news->excerpt) }}</textarea>
                        </div>

                        <!-- Content -->
                        <div class="md:col-span-2">
                            <label for="content" class="block text-sm font-medium text-gray-700 mb-2">Content *</label>
                            <textarea id="content" name="content" rows="10" 
                                      required
                                      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('content') border-red-500 @enderror">{{ old('content', $news->content) }}</textarea>
                            @error('content')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Source Information -->
                        <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label for="source" class="block text-sm font-medium text-gray-700 mb-2">Source</label>
                                <input type="text" id="source" name="source" value="{{ old('source', $news->source) }}" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            
                            <div>
                                <label for="source_url" class="block text-sm font-medium text-gray-700 mb-2">Source URL</label>
                                <input type="url" id="source_url" name="source_url" value="{{ old('source_url', $news->source_url) }}" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            
                            <div>
                                <label for="author" class="block text-sm font-medium text-gray-700 mb-2">Author</label>
                                <input type="text" id="author" name="author" value="{{ old('author', $news->author) }}" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div class="space-y-6">
                        <!-- Status & Type -->
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="status" class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                                <select id="status" name="status" 
                                        required
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <option value="draft" {{ old('status', $news->status) == 'draft' ? 'selected' : '' }}>Draft</option>
                                    <option value="published" {{ old('status', $news->status) == 'published' ? 'selected' : '' }}>Published</option>
                                    <option value="archived" {{ old('status', $news->status) == 'archived' ? 'selected' : '' }}>Archived</option>
                                </select>
                            </div>
                            
                            <div>
                                <label for="type" class="block text-sm font-medium text-gray-700 mb-2">Type *</label>
                                <select id="type" name="type" 
                                        required
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    <option value="article" {{ old('type', $news->type) == 'article' ? 'selected' : '' }}>Article</option>
                                    <option value="video" {{ old('type', $news->type) == 'video' ? 'selected' : '' }}>Video</option>
                                    <option value="podcast" {{ old('type', $news->type) == 'podcast' ? 'selected' : '' }}>Podcast</option>
                                </select>
                            </div>
                        </div>

                        <!-- Published At -->
                        <div>
                            <label for="published_at" class="block text-sm font-medium text-gray-700 mb-2">Publish Date & Time</label>
                            <input type="datetime-local" id="published_at" name="published_at" 
                                   value="{{ old('published_at', $news->published_at ? $news->published_at->format('Y-m-d\TH:i') : '') }}" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>

                        <!-- Checkboxes -->
                        <div class="space-y-3">
                            <div class="flex items-center">
                                <input type="checkbox" id="is_featured" name="is_featured" value="1" 
                                       {{ old('is_featured', $news->is_featured) ? 'checked' : '' }}
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label for="is_featured" class="ml-2 text-sm text-gray-700">Featured Article</label>
                            </div>
                            
                            <div class="flex items-center">
                                <input type="checkbox" id="is_breaking" name="is_breaking" value="1" 
                                       {{ old('is_breaking', $news->is_breaking) ? 'checked' : '' }}
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label for="is_breaking" class="ml-2 text-sm text-gray-700">Breaking News</label>
                            </div>
                            
                            <div class="flex items-center">
                                <input type="checkbox" id="allow_comments" name="allow_comments" value="1" 
                                       {{ old('allow_comments', $news->allow_comments) ? 'checked' : '' }}
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                <label for="allow_comments" class="ml-2 text-sm text-gray-700">Allow Comments</label>
                            </div>
                        </div>

                        <!-- Categories -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Categories</label>
                            <div class="space-y-2 max-h-60 overflow-y-auto p-3 border border-gray-300 rounded-md">
                                @foreach($categories as $category)
                                <div class="flex items-center">
                                    <input type="checkbox" id="category_{{ $category->id }}" name="categories[]" value="{{ $category->id }}" 
                                           {{ in_array($category->id, old('categories', $news->categories->pluck('id')->toArray())) ? 'checked' : '' }}
                                           class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                    <label for="category_{{ $category->id }}" class="ml-2 text-sm text-gray-700">
                                        <span class="inline-block w-3 h-3 rounded-full mr-2" style="background-color: {{ $category->color }}"></span>
                                        {{ $category->name }}
                                    </label>
                                </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Tags -->
                        <div>
                            <label for="tags" class="block text-sm font-medium text-gray-700 mb-2">Tags</label>
                            @php
                                $tagsString = '';
                                if ($news->tags) {
                                    if (is_array($news->tags)) {
                                        $tagsString = implode(', ', $news->tags);
                                    } elseif (is_string($news->tags)) {
                                        $decoded = json_decode($news->tags, true);
                                        if (is_array($decoded)) {
                                            $tagsString = implode(', ', $decoded);
                                        }
                                    }
                                }
                            @endphp
                            <input type="text" id="tags" name="tags" value="{{ old('tags', $tagsString) }}" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <p class="mt-1 text-sm text-gray-500">Separate tags with commas</p>
                        </div>
                    </div>
                </div>

                <!-- Images Upload -->
                <div class="mt-8 border-t border-gray-200 pt-8">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Update Images</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Featured Image -->
                        <div>
                            <label for="image" class="block text-sm font-medium text-gray-700 mb-2">New Featured Image</label>
                            <input type="file" id="image" name="image" accept="image/*"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <p class="mt-1 text-sm text-gray-500">Leave empty to keep current image</p>
                        </div>
                        
                        <!-- Thumbnail -->
                        <div>
                            <label for="thumbnail" class="block text-sm font-medium text-gray-700 mb-2">New Thumbnail Image</label>
                            <input type="file" id="thumbnail" name="thumbnail" accept="image/*"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <p class="mt-1 text-sm text-gray-500">Leave empty to keep current image</p>
                        </div>
                    </div>
                </div>

                <!-- Stats -->
                <div class="mt-8 border-t border-gray-200 pt-8">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Article Statistics</h3>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-sm text-gray-500">Views</p>
                            <p class="text-2xl font-semibold text-gray-900">{{ number_format($news->view_count) }}</p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-sm text-gray-500">Likes</p>
                            <p class="text-2xl font-semibold text-gray-900">{{ number_format($news->like_count) }}</p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-sm text-gray-500">Shares</p>
                            <p class="text-2xl font-semibold text-gray-900">{{ number_format($news->share_count) }}</p>
                        </div>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-sm text-gray-500">Comments</p>
                            <p class="text-2xl font-semibold text-gray-900">{{ number_format($news->comment_count) }}</p>
                        </div>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="mt-8 flex justify-between items-center">
                    <div>
                        <p class="text-sm text-gray-500">
                            Created: {{ $news->created_at->format('M d, Y H:i') }} |
                            Last Updated: {{ $news->updated_at->format('M d, Y H:i') }}
                        </p>
                    </div>
                    <div class="flex space-x-3">
                        <a href="{{ route('admin.news.index') }}" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            Cancel
                        </a>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md text-sm font-medium hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            Update Article
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const contentTextarea = document.getElementById('content');
        
        // Auto-resize textarea
        contentTextarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });
        
        // Initialize with current height
        contentTextarea.style.height = 'auto';
        contentTextarea.style.height = (contentTextarea.scrollHeight) + 'px';
    });
</script>
@endpush
@endsection
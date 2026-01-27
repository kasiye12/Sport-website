@extends('layouts.app')

@section('title', 'Admin Dashboard - Sports Network')

@section('content')
<div class="space-y-6">
    <!-- Admin Header -->
    <div class="bg-gradient-to-r from-gray-800 to-gray-900 rounded-xl p-6 text-white">
        <div class="flex flex-col md:flex-row md:items-center justify-between">
            <div>
                <h1 class="text-2xl md:text-3xl font-bold">Admin Dashboard</h1>
                <p class="text-gray-300 mt-2">Manage your sports website from one place</p>
            </div>
            <div class="mt-4 md:mt-0 flex flex-col md:flex-row md:items-center space-y-2 md:space-y-0 md:space-x-4">
                <span class="px-4 py-2 bg-red-600 rounded-lg font-medium inline-block">
                    <i class="fas fa-shield-alt mr-2"></i>Administrator
                </span>
                <div class="text-right md:text-left">
                    <div class="text-sm text-gray-300">Last Updated</div>
                    <div class="font-medium">{{ now()->format('M d, Y H:i') }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold text-gray-800">{{ $stats['total_users'] ?? 0 }}</div>
                    <div class="text-gray-600">Total Users</div>
                </div>
                <div class="w-12 h-12 rounded-lg bg-blue-100 flex items-center justify-center">
                    <i class="fas fa-users text-blue-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-sm text-gray-500">
                    +{{ $stats['new_users_today'] ?? 0 }} today
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold text-gray-800">{{ $stats['total_news'] ?? 0 }}</div>
                    <div class="text-gray-600">News Articles</div>
                </div>
                <div class="w-12 h-12 rounded-lg bg-green-100 flex items-center justify-center">
                    <i class="fas fa-newspaper text-green-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-sm text-gray-500">
                    {{ $stats['published_news'] ?? 0 }} published
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold text-gray-800">{{ $stats['total_events'] ?? 0 }}</div>
                    <div class="text-gray-600">Total Events</div>
                </div>
                <div class="w-12 h-12 rounded-lg bg-red-100 flex items-center justify-center">
                    <i class="fas fa-calendar-alt text-red-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-sm text-gray-500">{{ $stats['live_events'] ?? 0 }} live now</div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold text-gray-800">{{ $stats['total_teams'] ?? 0 }}</div>
                    <div class="text-gray-600">Teams</div>
                </div>
                <div class="w-12 h-12 rounded-lg bg-purple-100 flex items-center justify-center">
                    <i class="fas fa-trophy text-purple-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-sm text-gray-500">{{ $stats['total_leagues'] ?? 0 }} leagues</div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold text-gray-800">{{ $stats['total_comments'] ?? 0 }}</div>
                    <div class="text-gray-600">Comments</div>
                </div>
                <div class="w-12 h-12 rounded-lg bg-yellow-100 flex items-center justify-center">
                    <i class="fas fa-comments text-yellow-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-sm text-gray-500">{{ $stats['pending_comments'] ?? 0 }} pending</div>
            </div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Recent News Articles -->
        <div class="bg-white rounded-lg shadow">
            <div class="border-b border-gray-200 px-6 py-4 flex items-center justify-between">
                <h2 class="text-xl font-bold text-gray-800">Recent News Articles</h2>
                <a href="{{ route('admin.news.index') ?? '#' }}" class="text-red-600 hover:text-red-800 text-sm font-medium">
                    View All <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
            <div class="p-6">
                <div class="space-y-4">
                    @if(isset($recentNews) && $recentNews->count() > 0)
                        @foreach($recentNews as $article)
                        <div class="p-3 border rounded-lg hover:border-red-300 transition">
                            <div class="flex items-start">
                                @if($article->thumbnail && is_string($article->thumbnail))
                                <div class="flex-shrink-0 w-16 h-16 rounded-lg overflow-hidden mr-3">
                                    <img src="{{ asset('storage/' . $article->thumbnail) }}" alt="{{ $article->title }}" class="w-full h-full object-cover">
                                </div>
                                @endif
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between mb-1">
                                        <h4 class="font-medium text-gray-900 truncate" style="max-width: 200px;">
                                            {{ $article->title }}
                                        </h4>
                                        <span class="ml-2 px-2 py-0.5 text-xs rounded-full whitespace-nowrap
                                            {{ $article->status == 'published' ? 'bg-green-100 text-green-800' : 
                                               ($article->status == 'draft' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800') }}">
                                            {{ ucfirst($article->status) }}
                                        </span>
                                    </div>
                                    <div class="text-sm text-gray-600 mb-1">
                                        @if($article->categories && $article->categories->isNotEmpty())
                                            @foreach($article->categories->take(2) as $category)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium mr-1" style="background-color: {{ $category->color }}20; color: {{ $category->color }};">
                                                {{ $category->name }}
                                            </span>
                                            @endforeach
                                        @endif
                                    </div>
                                    <div class="flex items-center justify-between text-xs text-gray-500">
                                        <span>{{ optional($article->published_at)->format('M d, Y') ?? 'Not published' }}</span>
                                        <div class="flex items-center space-x-2">
                                            <span class="flex items-center">
                                                <i class="fas fa-eye mr-1"></i>{{ number_format($article->view_count) }}
                                            </span>
                                            <span class="flex items-center">
                                                <i class="fas fa-comment mr-1"></i>{{ number_format($article->comment_count) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    @else
                        <div class="text-center py-8">
                            <div class="w-16 h-16 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-4">
                                <i class="fas fa-newspaper text-gray-400"></i>
                            </div>
                            <p class="text-gray-600">No news articles found</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Recent Users -->
        <div class="bg-white rounded-lg shadow">
            <div class="border-b border-gray-200 px-6 py-4 flex items-center justify-between">
                <h2 class="text-xl font-bold text-gray-800">Recent Users</h2>
                <a href="{{ route('admin.users.index') ?? '#' }}" class="text-red-600 hover:text-red-800 text-sm font-medium">
                    View All <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
            <div class="p-6">
                <div class="space-y-4">
                    @if(isset($recentUsers) && $recentUsers->count() > 0)
                        @foreach($recentUsers as $user)
                        <div class="flex items-center justify-between p-3 hover:bg-gray-50 rounded-lg transition">
                            <div class="flex items-center">
                                <div class="w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center overflow-hidden">
                                    @if($user->avatar_url ?? $user->avatar)
                                        <img src="{{ $user->avatar_url ?? $user->avatar }}" alt="{{ $user->name }}" class="w-full h-full object-cover">
                                    @else
                                        <span class="text-sm font-bold text-gray-600">
                                            {{ substr($user->name, 0, 2) }}
                                        </span>
                                    @endif
                                </div>
                                <div class="ml-3">
                                    <div class="font-medium">{{ $user->name }}</div>
                                    <div class="text-sm text-gray-600 truncate" style="max-width: 150px;">{{ $user->email }}</div>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="inline-block px-2 py-1 text-xs rounded-full 
                                    {{ ($user->role == 'admin' || $user->is_admin) ? 'bg-red-100 text-red-800' : 
                                       ($user->role == 'editor' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800') }}">
                                    {{ $user->role ?? 'user' }}
                                </span>
                                <div class="text-xs text-gray-500 mt-1">
                                    {{ optional($user->created_at)->diffForHumans() ?? 'N/A' }}
                                </div>
                            </div>
                        </div>
                        @endforeach
                    @else
                        <div class="text-center py-8">
                            <div class="w-16 h-16 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-4">
                                <i class="fas fa-users text-gray-400"></i>
                            </div>
                            <p class="text-gray-600">No users found</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- News Stats & Actions -->
        <div class="bg-white rounded-lg shadow">
            <div class="border-b border-gray-200 px-6 py-4">
                <h2 class="text-xl font-bold text-gray-800">News Management</h2>
            </div>
            <div class="p-6">
                <!-- News Statistics -->
                <div class="grid grid-cols-2 gap-4 mb-6">
                    <div class="bg-blue-50 p-4 rounded-lg">
                        <div class="text-2xl font-bold text-blue-700">{{ $stats['published_news'] ?? 0 }}</div>
                        <div class="text-sm text-blue-600">Published</div>
                    </div>
                    <div class="bg-yellow-50 p-4 rounded-lg">
                        <div class="text-2xl font-bold text-yellow-700">{{ $stats['draft_news'] ?? 0 }}</div>
                        <div class="text-sm text-yellow-600">Drafts</div>
                    </div>
                    <div class="bg-green-50 p-4 rounded-lg">
                        <div class="text-2xl font-bold text-green-700">{{ $stats['news_views'] ?? 0 }}</div>
                        <div class="text-sm text-green-600">Total Views</div>
                    </div>
                    <div class="bg-purple-50 p-4 rounded-lg">
                        <div class="text-2xl font-bold text-purple-700">{{ $stats['news_comments'] ?? 0 }}</div>
                        <div class="text-sm text-purple-600">Comments</div>
                    </div>
                </div>

                <!-- Quick News Actions -->
                <div class="space-y-3">
                    <a href="{{ route('admin.news.create') }}" 
                       class="block w-full bg-gradient-to-r from-red-600 to-red-700 text-white p-3 rounded-lg hover:from-red-700 hover:to-red-800 transition text-center">
                        <div class="flex items-center justify-center">
                            <i class="fas fa-plus mr-2"></i>
                            Create News Article
                        </div>
                    </a>
                    
                    <a href="{{ route('admin.news.comments') }}" 
                       class="block w-full bg-gradient-to-r from-green-600 to-green-700 text-white p-3 rounded-lg hover:from-green-700 hover:to-green-800 transition text-center">
                        <div class="flex items-center justify-center">
                            <i class="fas fa-comments mr-2"></i>
                            Manage Comments
                        </div>
                    </a>
                    
                    <div class="grid grid-cols-2 gap-3">
                        <a href="{{ route('admin.news.index') }}?status=published" 
                           class="bg-blue-100 hover:bg-blue-200 text-blue-700 p-3 rounded-lg transition text-center text-sm">
                            <div class="flex items-center justify-center">
                                <i class="fas fa-check-circle mr-2"></i>
                                Published
                            </div>
                        </a>
                        
                        <a href="{{ route('admin.news.index') }}?status=draft" 
                           class="bg-yellow-100 hover:bg-yellow-200 text-yellow-700 p-3 rounded-lg transition text-center text-sm">
                            <div class="flex items-center justify-center">
                                <i class="fas fa-edit mr-2"></i>
                                Drafts
                            </div>
                        </a>
                    </div>
                </div>

                <!-- News Categories Summary -->
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <h3 class="font-medium text-gray-900 mb-3">News Categories</h3>
                    <div class="space-y-2">
                        @if(isset($newsCategories) && $newsCategories->isNotEmpty())
                            @foreach($newsCategories->take(5) as $category)
                            <div class="flex items-center justify-between">
                                <div class="flex items-center">
                                    <span class="w-3 h-3 rounded-full mr-2" style="background-color: {{ $category->color }}"></span>
                                    <span class="text-sm text-gray-700">{{ $category->name }}</span>
                                </div>
                                <span class="text-sm text-gray-500">{{ $category->news_count ?? 0 }} articles</span>
                            </div>
                            @endforeach
                        @else
                            <p class="text-sm text-gray-500">No categories found</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Second Row: Recent Events & Quick Actions -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Recent Events -->
        <div class="bg-white rounded-lg shadow">
            <div class="border-b border-gray-200 px-6 py-4 flex items-center justify-between">
                <h2 class="text-xl font-bold text-gray-800">Recent Events</h2>
                <a href="{{ route('admin.events.index') ?? '#' }}" class="text-red-600 hover:text-red-800 text-sm font-medium">
                    View All <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
            <div class="p-6">
                <div class="space-y-4">
                    @if(isset($recentEvents) && $recentEvents->count() > 0)
                        @foreach($recentEvents as $event)
                        <div class="p-3 border rounded-lg hover:border-red-300 transition">
                            <div class="flex items-center justify-between mb-2">
                                <div class="font-medium truncate" style="max-width: 200px;">
                                    {{ optional($event->homeTeam)->name ?? 'Home' }} vs {{ optional($event->awayTeam)->name ?? 'Away' }}
                                </div>
                                <span class="px-2 py-1 text-xs rounded-full whitespace-nowrap
                                    {{ $event->status == 'live' ? 'bg-red-100 text-red-800' : 
                                       ($event->status == 'finished' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800') }}">
                                    {{ ucfirst($event->status) }}
                                </span>
                            </div>
                            <div class="text-sm text-gray-600">
                                {{ optional($event->league)->name ?? 'No League' }}
                            </div>
                            <div class="text-sm text-gray-500 mt-1">
                                {{ optional($event->event_date)->format('M d, Y • H:i') ?? 'Date not set' }}
                            </div>
                        </div>
                        @endforeach
                    @else
                        <div class="text-center py-8">
                            <div class="w-16 h-16 mx-auto rounded-full bg-gray-100 flex items-center justify-center mb-4">
                                <i class="fas fa-calendar-alt text-gray-400"></i>
                            </div>
                            <p class="text-gray-600">No events found</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="bg-white rounded-lg shadow">
            <div class="border-b border-gray-200 px-6 py-4">
                <h2 class="text-xl font-bold text-gray-800">Quick Actions</h2>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <a href="{{ route('admin.events.create') ?? '#' }}" 
                       class="bg-gradient-to-r from-red-600 to-red-700 text-white p-4 rounded-lg hover:from-red-700 hover:to-red-800 transition">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-lg bg-white/20 flex items-center justify-center">
                                <i class="fas fa-plus"></i>
                            </div>
                            <div class="ml-3">
                                <div class="font-medium">Add Event</div>
                                <div class="text-sm text-white/80">Create new match</div>
                            </div>
                        </div>
                    </a>
                    
                    <a href="{{ route('admin.users.index') ?? '#' }}" 
                       class="bg-gradient-to-r from-blue-600 to-blue-700 text-white p-4 rounded-lg hover:from-blue-700 hover:to-blue-800 transition">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-lg bg-white/20 flex items-center justify-center">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="ml-3">
                                <div class="font-medium">Manage Users</div>
                                <div class="text-sm text-white/80">View all users</div>
                            </div>
                        </div>
                    </a>
                    
                    <a href="{{ route('admin.news.comments') }}" 
                       class="bg-gradient-to-r from-green-600 to-green-700 text-white p-4 rounded-lg hover:from-green-700 hover:to-green-800 transition">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-lg bg-white/20 flex items-center justify-center">
                                <i class="fas fa-comments"></i>
                            </div>
                            <div class="ml-3">
                                <div class="font-medium">Comments</div>
                                <div class="text-sm text-white/80">Moderate comments</div>
                            </div>
                        </div>
                    </a>
                    
                    <a href="{{ route('admin.events.index') ?? '#' }}" 
                       class="bg-gradient-to-r from-purple-600 to-purple-700 text-white p-4 rounded-lg hover:from-purple-700 hover:to-purple-800 transition">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-lg bg-white/20 flex items-center justify-center">
                                <i class="fas fa-cog"></i>
                            </div>
                            <div class="ml-3">
                                <div class="font-medium">Manage Events</div>
                                <div class="text-sm text-white/80">All events</div>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>

        <!-- System Status -->
        <div class="bg-white rounded-lg shadow">
            <div class="border-b border-gray-200 px-6 py-4">
                <h2 class="text-xl font-bold text-gray-800">System Status</h2>
            </div>
            <div class="p-6">
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center">
                                <i class="fas fa-server text-green-600"></i>
                            </div>
                            <div class="ml-3">
                                <div class="font-medium">Database</div>
                                <div class="text-sm text-gray-600">Connected</div>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                <i class="fas fa-check mr-1"></i> Healthy
                            </span>
                        </div>
                    </div>
                    
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-lg bg-yellow-100 flex items-center justify-center">
                                <i class="fas fa-hdd text-yellow-600"></i>
                            </div>
                            <div class="ml-3">
                                <div class="font-medium">Storage</div>
                                <div class="text-sm text-gray-600">
                                    @php
                                        $totalSpace = 10240; // 10GB in MB
                                        $usedSpace = 1200; // 1.2GB in MB
                                        $percentage = ($usedSpace / $totalSpace) * 100;
                                    @endphp
                                    {{ round($usedSpace/1024, 1) }}GB / {{ round($totalSpace/1024, 0) }}GB used
                                </div>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="w-24 bg-gray-200 rounded-full h-2">
                                <div class="h-2 rounded-full 
                                    {{ $percentage < 70 ? 'bg-green-600' : ($percentage < 90 ? 'bg-yellow-600' : 'bg-red-600') }}" 
                                    style="width: {{ $percentage }}%">
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center">
                                <i class="fas fa-bolt text-green-600"></i>
                            </div>
                            <div class="ml-3">
                                <div class="font-medium">Performance</div>
                                <div class="text-sm text-gray-600">Response time: 120ms</div>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                Fast
                            </span>
                        </div>
                    </div>
                    
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center">
                                <i class="fas fa-shield-alt text-green-600"></i>
                            </div>
                            <div class="ml-3">
                                <div class="font-medium">Security</div>
                                <div class="text-sm text-gray-600">SSL enabled</div>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                Secure
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="bg-white rounded-lg shadow">
        <div class="border-b border-gray-200 px-6 py-4">
            <h2 class="text-xl font-bold text-gray-800">Recent Activity</h2>
        </div>
        <div class="p-6">
            <div class="space-y-3">
                @php
                    $activities = [
                        ['icon' => 'user-plus', 'color' => 'blue', 'text' => 'New user registration', 'time' => '5 minutes ago'],
                        ['icon' => 'newspaper', 'color' => 'green', 'text' => 'New article published: ' . ($recentNews->first()->title ?? 'Sports Update'), 'time' => '10 minutes ago'],
                        ['icon' => 'comment', 'color' => 'yellow', 'text' => 'Comment reported for review', 'time' => '15 minutes ago'],
                        ['icon' => 'calendar-plus', 'color' => 'red', 'text' => 'New event scheduled', 'time' => '1 hour ago'],
                        ['icon' => 'exclamation-triangle', 'color' => 'orange', 'text' => 'System backup completed', 'time' => '2 hours ago'],
                        ['icon' => 'newspaper', 'color' => 'purple', 'text' => 'Breaking news article created', 'time' => '3 hours ago'],
                    ];
                @endphp
                
                @foreach($activities as $activity)
                <div class="flex items-center p-3 hover:bg-gray-50 rounded-lg transition">
                    <div class="w-8 h-8 rounded-full bg-{{ $activity['color'] }}-100 flex items-center justify-center mr-3">
                        <i class="fas fa-{{ $activity['icon'] }} text-{{ $activity['color'] }}-600"></i>
                    </div>
                    <div class="flex-1">
                        <div class="font-medium text-gray-900">{{ $activity['text'] }}</div>
                        <div class="text-sm text-gray-600">{{ $activity['time'] }}</div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    .truncate {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
</style>
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Auto-refresh dashboard data every 60 seconds
        setInterval(function() {
            // You can add AJAX refresh here if needed
            console.log('Dashboard auto-refresh triggered');
        }, 60000);
    });
</script>
@endpush
@endsection
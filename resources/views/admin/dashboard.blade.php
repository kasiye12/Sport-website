@extends('layouts.app')

@section('title', 'Admin Dashboard - Sports Network')

@section('content')
<div class="space-y-6">
    <!-- Admin Header -->
    <div class="bg-gradient-to-r from-gray-800 to-gray-900 rounded-xl p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold">Admin Dashboard</h1>
                <p class="text-gray-300 mt-2">Manage your sports website from one place</p>
            </div>
            <div class="flex items-center space-x-4">
                <span class="px-4 py-2 bg-red-600 rounded-lg font-medium">
                    <i class="fas fa-shield-alt mr-2"></i>Administrator
                </span>
                <div class="text-right">
                    <div class="text-sm text-gray-300">Last Updated</div>
                    <div class="font-medium">{{ now()->format('M d, Y H:i') }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold text-gray-800">{{ $stats['total_users'] }}</div>
                    <div class="text-gray-600">Total Users</div>
                </div>
                <div class="w-12 h-12 rounded-lg bg-blue-100 flex items-center justify-center">
                    <i class="fas fa-users text-blue-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-sm text-gray-500">+{{ $stats['new_users_today'] }} today</div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold text-gray-800">{{ $stats['active_users'] }}</div>
                    <div class="text-gray-600">Active Users</div>
                </div>
                <div class="w-12 h-12 rounded-lg bg-green-100 flex items-center justify-center">
                    <i class="fas fa-user-check text-green-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-sm text-gray-500">{{ round(($stats['active_users'] / $stats['total_users']) * 100, 1) }}% active rate</div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold text-gray-800">{{ $stats['total_events'] }}</div>
                    <div class="text-gray-600">Total Events</div>
                </div>
                <div class="w-12 h-12 rounded-lg bg-red-100 flex items-center justify-center">
                    <i class="fas fa-calendar-alt text-red-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-sm text-gray-500">{{ $stats['live_events'] }} live now</div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-2xl font-bold text-gray-800">{{ $stats['total_teams'] }}</div>
                    <div class="text-gray-600">Teams</div>
                </div>
                <div class="w-12 h-12 rounded-lg bg-purple-100 flex items-center justify-center">
                    <i class="fas fa-trophy text-purple-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4">
                <div class="text-sm text-gray-500">{{ $stats['total_leagues'] }} leagues</div>
            </div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Users -->
        <div class="bg-white rounded-lg shadow">
            <div class="border-b border-gray-200 px-6 py-4 flex items-center justify-between">
                <h2 class="text-xl font-bold text-gray-800">Recent Users</h2>
                <a href="{{ route('admin.users') }}" class="text-red-600 hover:text-red-800 text-sm font-medium">
                    View All <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
            <div class="p-6">
                <div class="space-y-4">
                    @foreach($recentUsers as $user)
                    <div class="flex items-center justify-between p-3 hover:bg-gray-50 rounded-lg transition">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center overflow-hidden">
                                @if($user->avatar)
                                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-full h-full object-cover">
                                @else
                                    <span class="text-sm font-bold text-gray-600">{{ $user->initials }}</span>
                                @endif
                            </div>
                            <div class="ml-3">
                                <div class="font-medium">{{ $user->name }}</div>
                                <div class="text-sm text-gray-600">{{ $user->email }}</div>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="inline-block px-2 py-1 text-xs rounded-full 
                                {{ $user->role == 'admin' ? 'bg-red-100 text-red-800' : 
                                   ($user->role == 'editor' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800') }}">
                                {{ ucfirst($user->role) }}
                            </span>
                            <div class="text-xs text-gray-500 mt-1">{{ $user->created_at->diffForHumans() }}</div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Recent Events -->
        <div class="bg-white rounded-lg shadow">
            <div class="border-b border-gray-200 px-6 py-4 flex items-center justify-between">
                <h2 class="text-xl font-bold text-gray-800">Recent Events</h2>
                <a href="{{ route('admin.events') }}" class="text-red-600 hover:text-red-800 text-sm font-medium">
                    View All <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
            <div class="p-6">
                <div class="space-y-4">
                    @foreach($recentEvents as $event)
                    <div class="p-3 border rounded-lg hover:border-red-300 transition">
                        <div class="flex items-center justify-between mb-2">
                            <div class="font-medium">{{ $event->homeTeam->name }} vs {{ $event->awayTeam->name }}</div>
                            <span class="px-2 py-1 text-xs rounded-full 
                                {{ $event->status == 'live' ? 'bg-red-100 text-red-800' : 
                                   ($event->status == 'finished' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800') }}">
                                {{ ucfirst($event->status) }}
                            </span>
                        </div>
                        <div class="text-sm text-gray-600">{{ $event->league->name }}</div>
                        <div class="text-sm text-gray-500 mt-1">{{ $event->event_date->format('M d, Y • H:i') }}</div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="bg-white rounded-lg shadow">
            <div class="border-b border-gray-200 px-6 py-4">
                <h2 class="text-xl font-bold text-gray-800">Quick Actions</h2>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-2 gap-4">
                    <a href="{{ route('admin.events.create') }}" 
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
                    
                    <a href="{{ route('admin.users') }}" 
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
                    
                    <a href="{{ route('admin.analytics') }}" 
                       class="bg-gradient-to-r from-green-600 to-green-700 text-white p-4 rounded-lg hover:from-green-700 hover:to-green-800 transition">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-lg bg-white/20 flex items-center justify-center">
                                <i class="fas fa-chart-bar"></i>
                            </div>
                            <div class="ml-3">
                                <div class="font-medium">Analytics</div>
                                <div class="text-sm text-white/80">View statistics</div>
                            </div>
                        </div>
                    </a>
                    
                    <a href="#" 
                       class="bg-gradient-to-r from-purple-600 to-purple-700 text-white p-4 rounded-lg hover:from-purple-700 hover:to-purple-800 transition">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-lg bg-white/20 flex items-center justify-center">
                                <i class="fas fa-cog"></i>
                            </div>
                            <div class="ml-3">
                                <div class="font-medium">Settings</div>
                                <div class="text-sm text-white/80">System settings</div>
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
                            <div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center">
                                <i class="fas fa-hdd text-green-600"></i>
                            </div>
                            <div class="ml-3">
                                <div class="font-medium">Storage</div>
                                <div class="text-sm text-gray-600">1.2GB / 10GB used</div>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="w-24 bg-gray-200 rounded-full h-2">
                                <div class="bg-green-600 h-2 rounded-full" style="width: 12%"></div>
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
</div>
@endsection
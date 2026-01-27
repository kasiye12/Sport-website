@extends('layouts.app')

@section('title', 'Manage Users - Admin')

@section('content')
<div class="space-y-6">
    <!-- Header with Stats -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2">
            <div>
                <h1 class="text-2xl md:text-3xl font-bold text-gray-800">User Management</h1>
                <p class="text-gray-600 mt-2">Manage user accounts, roles, and permissions</p>
            </div>
            
            <!-- Quick Stats -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-4">
                <div class="bg-gradient-to-br from-blue-50 to-blue-100 border border-blue-200 rounded-xl p-4">
                    <div class="text-lg font-bold text-blue-700">{{ $totalUsers ?? $users->total() }}</div>
                    <div class="text-sm text-blue-600">Total Users</div>
                </div>
                <div class="bg-gradient-to-br from-red-50 to-red-100 border border-red-200 rounded-xl p-4">
                    <div class="text-lg font-bold text-red-700">{{ $adminCount ?? 0 }}</div>
                    <div class="text-sm text-red-600">Admins</div>
                </div>
                <div class="bg-gradient-to-br from-green-50 to-green-100 border border-green-200 rounded-xl p-4">
                    <div class="text-lg font-bold text-green-700">{{ $activeUsers ?? 0 }}</div>
                    <div class="text-sm text-green-600">Active</div>
                </div>
                <div class="bg-gradient-to-br from-purple-50 to-purple-100 border border-purple-200 rounded-xl p-4">
                    <div class="text-lg font-bold text-purple-700">{{ $newUsersToday ?? 0 }}</div>
                    <div class="text-sm text-purple-600">New Today</div>
                </div>
            </div>
        </div>
        
        <!-- Search and Actions -->
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <h3 class="font-medium text-gray-900 mb-3">Quick Actions</h3>
            <div class="space-y-3">
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="fas fa-search text-gray-400"></i>
                    </div>
                    <input type="text" 
                           name="search" 
                           value="{{ request('search') }}"
                           placeholder="Search users..." 
                           onkeyup="if(event.key === 'Enter') this.form.submit()"
                           class="pl-10 w-full pr-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition">
                </div>
                
                <div class="grid grid-cols-2 gap-2">
                    <a href="#" class="bg-gradient-to-r from-blue-600 to-blue-700 text-white p-3 rounded-lg hover:from-blue-700 hover:to-blue-800 transition text-center text-sm">
                        <i class="fas fa-user-plus mr-2"></i>
                        Add User
                    </a>
                    <button onclick="showComingSoon()" class="bg-gradient-to-r from-gray-600 to-gray-700 text-white p-3 rounded-lg hover:from-gray-700 hover:to-gray-800 transition text-center text-sm">
                        <i class="fas fa-download mr-2"></i>
                        Export
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative group">
                    <div class="absolute -top-2 left-3 px-2 py-0.5 bg-red-600 text-white text-xs rounded opacity-0 group-hover:opacity-100 transition pointer-events-none z-10">
                        Filter by Role
                    </div>
                    <select name="role" onchange="this.form.submit()" class="appearance-none bg-white pl-4 pr-10 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition cursor-pointer">
                        <option value="all" {{ !request('role') || request('role') == 'all' ? 'selected' : '' }}>All Roles</option>
                        <option value="user" {{ request('role') == 'user' ? 'selected' : '' }}>User</option>
                        <option value="editor" {{ request('role') == 'editor' ? 'selected' : '' }}>Editor</option>
                        <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Admin</option>
                        <option value="superadmin" {{ request('role') == 'superadmin' ? 'selected' : '' }}>Super Admin</option>
                        <option value="author" {{ request('role') == 'author' ? 'selected' : '' }}>Author</option>
                    </select>
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                        <i class="fas fa-chevron-down text-gray-400"></i>
                    </div>
                </div>
                
                <div class="relative group">
                    <div class="absolute -top-2 left-3 px-2 py-0.5 bg-red-600 text-white text-xs rounded opacity-0 group-hover:opacity-100 transition pointer-events-none z-10">
                        Filter by Status
                    </div>
                    <select name="status" onchange="this.form.submit()" class="appearance-none bg-white pl-4 pr-10 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition cursor-pointer">
                        <option value="all" {{ !request('status') || request('status') == 'all' ? 'selected' : '' }}>All Status</option>
                        <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active Only</option>
                        <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive Only</option>
                    </select>
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                        <i class="fas fa-chevron-down text-gray-400"></i>
                    </div>
                </div>
                
                <div class="relative group">
                    <div class="absolute -top-2 left-3 px-2 py-0.5 bg-red-600 text-white text-xs rounded opacity-0 group-hover:opacity-100 transition pointer-events-none z-10">
                        Sort Users
                    </div>
                    <select name="sort" onchange="this.form.submit()" class="appearance-none bg-white pl-4 pr-10 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition cursor-pointer">
                        <option value="newest" {{ !request('sort') || request('sort') == 'newest' ? 'selected' : '' }}>Newest First</option>
                        <option value="oldest" {{ request('sort') == 'oldest' ? 'selected' : '' }}>Oldest First</option>
                        <option value="name_asc" {{ request('sort') == 'name_asc' ? 'selected' : '' }}>Name A → Z</option>
                        <option value="name_desc" {{ request('sort') == 'name_desc' ? 'selected' : '' }}>Name Z → A</option>
                    </select>
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                        <i class="fas fa-chevron-down text-gray-400"></i>
                    </div>
                </div>
            </div>
            
            <div class="flex items-center space-x-2">
                <a href="{{ route('admin.users.index') }}" class="px-4 py-2.5 text-gray-700 hover:text-gray-900 hover:bg-gray-100 rounded-lg transition">
                    <i class="fas fa-times mr-2"></i>Clear All
                </a>
                <button type="submit" form="filterForm" class="px-4 py-2.5 bg-gradient-to-r from-red-600 to-red-700 text-white rounded-lg hover:from-red-700 hover:to-red-800 transition flex items-center">
                    <i class="fas fa-filter mr-2"></i>Apply Filters
                </button>
            </div>
        </div>
    </div>

    <!-- Users Table Card -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <!-- Table Header -->
        <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-gray-100">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <i class="fas fa-users text-gray-600 mr-3"></i>
                    <h3 class="font-semibold text-gray-900">User Accounts</h3>
                    <span class="ml-2 px-2 py-1 text-xs bg-gray-200 text-gray-700 rounded-full">
                        {{ $users->total() }} users
                    </span>
                </div>
                <div class="text-sm text-gray-600">
                    Page {{ $users->currentPage() }} of {{ $users->lastPage() }}
                </div>
            </div>
        </div>
        
        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">
                            <div class="flex items-center">
                                <span>User Profile</span>
                                <button class="ml-1 text-gray-400 hover:text-gray-600">
                                    <i class="fas fa-sort"></i>
                                </button>
                            </div>
                        </th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">
                            Role & Permissions
                        </th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">
                            Account Status
                        </th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">
                            Last Activity
                        </th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">
                            Member Since
                        </th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($users as $user)
                    <tr class="hover:bg-gray-50/80 transition-all duration-200">
                        <td class="px-6 py-5">
                            <div class="flex items-center">
                                <div class="relative">
                                    <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-gray-300 to-gray-400 flex items-center justify-center overflow-hidden shadow-sm ring-2 ring-white">
                                        @if($user->avatar_url ?? $user->avatar)
                                            <img src="{{ $user->avatar_url ?? $user->avatar }}" 
                                                 alt="{{ $user->name }}" 
                                                 class="h-full w-full object-cover">
                                        @else
                                            <span class="text-sm font-bold text-white">
                                                {{ substr($user->name, 0, 2) }}
                                            </span>
                                        @endif
                                    </div>
                                    @if($user->last_login_at && $user->last_login_at->diffInMinutes(now()) < 5)
                                    <div class="absolute -bottom-1 -right-1 h-4 w-4 bg-green-500 rounded-full border-2 border-white"></div>
                                    @endif
                                </div>
                                <div class="ml-4">
                                    <div class="flex items-center">
                                        <div class="font-semibold text-gray-900">{{ $user->name }}</div>
                                        @if($user->id === auth()->id())
                                        <span class="ml-2 px-2 py-0.5 text-xs bg-blue-100 text-blue-800 rounded-full">You</span>
                                        @endif
                                    </div>
                                    <div class="text-sm text-gray-600 mt-1">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-5">
                            <div class="space-y-2">
                                <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium
                                    {{ $user->role == 'superadmin' ? 'bg-gradient-to-r from-purple-100 to-purple-200 text-purple-800 border border-purple-300' : 
                                       ($user->role == 'admin' ? 'bg-gradient-to-r from-red-100 to-red-200 text-red-800 border border-red-300' : 
                                       ($user->role == 'editor' ? 'bg-gradient-to-r from-blue-100 to-blue-200 text-blue-800 border border-blue-300' : 
                                       ($user->role == 'author' ? 'bg-gradient-to-r from-green-100 to-green-200 text-green-800 border border-green-300' : 
                                       'bg-gradient-to-r from-gray-100 to-gray-200 text-gray-800 border border-gray-300'))) }}">
                                    <i class="fas fa-user-shield mr-1.5"></i>
                                    {{ ucfirst($user->role) }}
                                </span>
                                @if($user->email_verified_at)
                                <div class="text-xs text-gray-500 flex items-center">
                                    <i class="fas fa-check-circle text-green-500 mr-1"></i>
                                    Email Verified
                                </div>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-5">
                            <div class="space-y-2">
                                <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium
                                    {{ $user->is_active ? 'bg-gradient-to-r from-green-100 to-green-200 text-green-800 border border-green-300' : 'bg-gradient-to-r from-red-100 to-red-200 text-red-800 border border-red-300' }}">
                                    <i class="fas fa-circle mr-1.5 text-[10px]"></i>
                                    {{ $user->is_active ? 'Active' : 'Inactive' }}
                                </span>
                                @if($user->last_login_at)
                                <div class="text-xs text-gray-500">
                                    <i class="fas fa-sign-in-alt mr-1"></i>
                                    {{ $user->last_login_at->diffForHumans() }}
                                </div>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-5">
                            <div class="space-y-1">
                                @if($user->last_login_at)
                                <div class="text-sm text-gray-900">{{ $user->last_login_at->format('M d, Y') }}</div>
                                <div class="text-xs text-gray-500">{{ $user->last_login_at->format('h:i A') }}</div>
                                @else
                                <div class="text-sm text-gray-400 italic">No activity</div>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-5">
                            <div class="space-y-1">
                                <div class="text-sm text-gray-900">{{ $user->created_at->format('M d, Y') }}</div>
                                <div class="text-xs text-gray-500">{{ $user->created_at->diffForHumans() }}</div>
                            </div>
                        </td>
                        <td class="px-6 py-5">
                            <div class="flex items-center space-x-2">
                                <!-- Quick Actions Dropdown -->
                                <div class="relative group">
                                    <button class="p-2 text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-lg transition">
                                        <i class="fas fa-ellipsis-h"></i>
                                    </button>
                                    <div class="absolute right-0 mt-1 w-48 bg-white border border-gray-200 rounded-lg shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-10">
                                        <div class="py-1">
                                            <a href="{{ route('admin.users.edit', $user->id) }}" 
                                               class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                                <i class="fas fa-edit mr-2 text-blue-600"></i>
                                                Edit Profile
                                            </a>
                                            <a href="#" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                                <i class="fas fa-key mr-2 text-yellow-600"></i>
                                                Reset Password
                                            </a>
                                            @if($user->id !== auth()->id())
                                            <a href="#" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                                <i class="fas fa-user-shield mr-2 text-purple-600"></i>
                                                {{ ($user->role === 'admin' || $user->is_admin) ? 'Remove Admin' : 'Make Admin' }}
                                            </a>
                                            @endif
                                            @if($user->id !== auth()->id())
                                            <form action="{{ route('admin.users.delete', $user->id) }}" method="POST" class="w-full">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" 
                                                        onclick="return confirmDelete(event, '{{ addslashes($user->name) }}')"
                                                        class="flex items-center w-full px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                                    <i class="fas fa-trash mr-2"></i>
                                                    Delete Account
                                                </button>
                                            </form>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Quick View Button -->
                                <a href="{{ route('admin.users.edit', $user->id) }}" 
                                   class="px-3 py-1.5 text-sm bg-gradient-to-r from-blue-50 to-blue-100 text-blue-700 hover:from-blue-100 hover:to-blue-200 rounded-lg transition border border-blue-200 flex items-center">
                                    <i class="fas fa-eye mr-1.5"></i> View
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-16 text-center">
                            <div class="w-20 h-20 mx-auto rounded-full bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center mb-6">
                                <i class="fas fa-users text-gray-400 text-2xl"></i>
                            </div>
                            <h4 class="text-lg font-medium text-gray-800 mb-2">No users found</h4>
                            <p class="text-gray-600 max-w-md mx-auto mb-6">
                                @if(request()->hasAny(['role', 'status', 'search', 'sort']))
                                Try adjusting your filters or search terms
                                @else
                                No users have been registered yet
                                @endif
                            </p>
                            @if(request()->hasAny(['role', 'status', 'search', 'sort']))
                            <a href="{{ route('admin.users.index') }}" class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-red-600 to-red-700 text-white rounded-lg hover:from-red-700 hover:to-red-800 transition">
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
        
        <!-- Pagination & Footer -->
        @if($users->hasPages())
        <div class="px-6 py-4 border-t border-gray-200 bg-gradient-to-r from-gray-50 to-gray-100">
            <div class="flex flex-col md:flex-row md:items-center justify-between">
                <div class="text-sm text-gray-700 mb-4 md:mb-0">
                    <span class="font-medium">{{ $users->firstItem() ?? 0 }}-{{ $users->lastItem() ?? 0 }}</span> of 
                    <span class="font-medium">{{ $users->total() }}</span> users
                </div>
                <div class="flex items-center space-x-2">
                    {{ $users->onEachSide(1)->links('vendor.pagination.tailwind') }}
                </div>
            </div>
        </div>
        @endif
    </div>
</div>

@push('styles')
<style>
    select:focus {
        box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
    }
    
    .group:hover .group-hover\:tooltip {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }
    
    .tooltip {
        opacity: 0;
        visibility: hidden;
        transform: translateY(-5px);
        transition: all 0.2s ease;
    }
</style>
@endpush

@push('scripts')
<script>
    // Simple coming soon message
    function showComingSoon() {
        alert('This feature is coming soon!');
    }
    
    // Enhanced delete confirmation
    function confirmDelete(event, userName) {
        event.preventDefault();
        const form = event.target.closest('form');
        
        if (confirm(`Are you sure you want to delete "${userName}"?\n\nThis action cannot be undone.`)) {
            form.submit();
        }
        
        return false;
    }
    
    // Initialize tooltips
    document.addEventListener('DOMContentLoaded', function() {
        // Add any JavaScript enhancements here
        console.log('User management page loaded');
    });
</script>
@endpush

@endsection
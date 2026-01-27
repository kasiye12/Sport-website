@extends('layouts.app')

@section('title', 'Edit User - Admin')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Edit User</h1>
            <p class="text-gray-600 mt-1">Update user information and permissions</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('admin.users.index') }}" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                <i class="fas fa-arrow-left mr-2"></i> Back to Users
            </a>
        </div>
    </div>

    <!-- User Info Card -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-gray-50 to-gray-100">
            <div class="flex items-center">
                <div class="relative">
                    <div class="h-16 w-16 rounded-xl bg-gradient-to-br from-gray-300 to-gray-400 flex items-center justify-center overflow-hidden shadow-sm ring-2 ring-white">
                        @if($user->avatar_url ?? $user->avatar)
                            <img src="{{ $user->avatar_url ?? $user->avatar }}" 
                                 alt="{{ $user->name }}" 
                                 class="h-full w-full object-cover">
                        @else
                            <span class="text-lg font-bold text-white">
                                {{ substr($user->name, 0, 2) }}
                            </span>
                        @endif
                    </div>
                </div>
                <div class="ml-4">
                    <h3 class="font-semibold text-gray-900">{{ $user->name }}</h3>
                    <p class="text-gray-600">{{ $user->email }}</p>
                    <div class="flex items-center space-x-2 mt-1">
                        <span class="px-2.5 py-1 text-xs font-medium rounded-full
                            {{ $user->role == 'superadmin' ? 'bg-purple-100 text-purple-800' : 
                               ($user->role == 'admin' ? 'bg-red-100 text-red-800' : 
                               ($user->role == 'editor' ? 'bg-blue-100 text-blue-800' : 
                               ($user->role == 'author' ? 'bg-green-100 text-green-800' : 
                               'bg-gray-100 text-gray-800'))) }}">
                            {{ ucfirst($user->role) }}
                        </span>
                        <span class="px-2.5 py-1 text-xs font-medium rounded-full
                            {{ $user->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            {{ $user->is_active ? 'Active' : 'Inactive' }}
                        </span>
                        @if($user->email_verified_at)
                        <span class="px-2.5 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-800">
                            Verified
                        </span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Form -->
        <form action="{{ route('admin.users.update', $user->id) }}" method="POST" id="editForm" class="p-6">
            @csrf
            @method('PUT')
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Left Column -->
                <div class="space-y-4">
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                        <input type="text" 
                               name="name" 
                               id="name"
                               value="{{ old('name', $user->name) }}"
                               required
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition">
                        @error('name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                        <input type="email" 
                               name="email" 
                               id="email"
                               value="{{ old('email', $user->email) }}"
                               required
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition">
                        @error('email')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                
                <!-- Right Column -->
                <div class="space-y-4">
                    <div>
                        <label for="role" class="block text-sm font-medium text-gray-700 mb-1">User Role</label>
                        <select name="role" 
                                id="role"
                                class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition">
                            @foreach($roles as $role)
                            <option value="{{ $role }}" {{ old('role', $user->role) == $role ? 'selected' : '' }}>
                                {{ ucfirst($role) }}
                            </option>
                            @endforeach
                        </select>
                        @error('role')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Account Status</label>
                        <div class="flex items-center space-x-4">
                            <label class="flex items-center">
                                <input type="radio" 
                                       name="is_active" 
                                       value="1" 
                                       {{ old('is_active', $user->is_active) ? 'checked' : '' }}
                                       class="h-4 w-4 text-red-600 focus:ring-red-500 border-gray-300">
                                <span class="ml-2 text-sm text-gray-700">Active</span>
                            </label>
                            <label class="flex items-center">
                                <input type="radio" 
                                       name="is_active" 
                                       value="0" 
                                       {{ !old('is_active', $user->is_active) ? 'checked' : '' }}
                                       class="h-4 w-4 text-red-600 focus:ring-red-500 border-gray-300">
                                <span class="ml-2 text-sm text-gray-700">Inactive</span>
                            </label>
                        </div>
                        @error('is_active')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="flex items-center justify-between pt-6 mt-6 border-t border-gray-200">
                <div class="flex items-center space-x-3">
                    @if($user->id !== auth()->id())
                    <a href="{{ route('admin.users.reset-password-form', $user->id) }}" 
                       class="px-4 py-2.5 bg-gradient-to-r from-yellow-50 to-yellow-100 text-yellow-700 border border-yellow-200 rounded-lg hover:from-yellow-100 hover:to-yellow-200 transition">
                        <i class="fas fa-key mr-2"></i>Reset Password
                    </a>
                    
                    <!-- Separate Delete Form (NOT inside the edit form) -->
                    <div class="inline">
                        <button type="button" 
                                onclick="confirmDelete()"
                                class="px-4 py-2.5 bg-gradient-to-r from-red-50 to-red-100 text-red-700 border border-red-200 rounded-lg hover:from-red-100 hover:to-red-200 transition">
                            <i class="fas fa-trash mr-2"></i>Delete User
                        </button>
                    </div>
                    @endif
                </div>
                
                <div class="flex items-center space-x-3">
                    <a href="{{ route('admin.users.index') }}" class="px-4 py-2.5 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                        Cancel
                    </a>
                    <button type="submit" class="px-4 py-2.5 bg-gradient-to-r from-red-600 to-red-700 text-white rounded-lg hover:from-red-700 hover:to-red-800 transition">
                        <i class="fas fa-save mr-2"></i>Save Changes
                    </button>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Recent Activity -->
    <div class="bg-white rounded-xl border border-gray-200 p-6">
        <h3 class="font-semibold text-gray-900 mb-4">Recent Activity</h3>
        <div class="space-y-3">
            <div class="flex items-center text-sm text-gray-600">
                <i class="fas fa-calendar mr-3 text-gray-400"></i>
                <span>Joined: {{ $user->created_at->format('M d, Y') }} ({{ $user->created_at->diffForHumans() }})</span>
            </div>
            @if($user->last_login_at)
            <div class="flex items-center text-sm text-gray-600">
                <i class="fas fa-sign-in-alt mr-3 text-gray-400"></i>
                <span>Last login: {{ $user->last_login_at->format('M d, Y H:i') }} ({{ $user->last_login_at->diffForHumans() }})</span>
            </div>
            @endif
            @if($user->email_verified_at)
            <div class="flex items-center text-sm text-gray-600">
                <i class="fas fa-check-circle mr-3 text-green-400"></i>
                <span>Email verified: {{ $user->email_verified_at->format('M d, Y') }}</span>
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Hidden Delete Form (Outside all other forms) -->
@if($user->id !== auth()->id())
<form action="{{ route('admin.users.delete', $user->id) }}" method="POST" id="deleteForm" style="display: none;">
    @csrf
    @method('DELETE')
</form>
@endif

@push('scripts')
<script>
    // Delete confirmation
    function confirmDelete() {
        if (confirm('Are you sure you want to delete {{ addslashes($user->name) }}?\n\nThis action cannot be undone.')) {
            document.getElementById('deleteForm').submit();
        }
    }
    
    // Form validation
    document.getElementById('editForm').addEventListener('submit', function(e) {
        const name = document.getElementById('name').value.trim();
        const email = document.getElementById('email').value.trim();
        
        if (!name || !email) {
            e.preventDefault();
            alert('Please fill in all required fields');
            return false;
        }
        
        // Email validation
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            e.preventDefault();
            alert('Please enter a valid email address');
            return false;
        }
        
        return true;
    });
    
    // Check if form was submitted with validation errors
    @if($errors->any())
    document.addEventListener('DOMContentLoaded', function() {
        // Scroll to first error
        const firstError = document.querySelector('.text-red-600');
        if (firstError) {
            firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
    @endif
</script>
@endpush

@endsection
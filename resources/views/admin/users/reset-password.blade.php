@extends('layouts.app')

@section('title', 'Reset Password - Admin')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Reset Password</h1>
            <p class="text-gray-600 mt-1">Set a new password for {{ $user->name }}</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('admin.users.edit', $user->id) }}" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                <i class="fas fa-arrow-left mr-2"></i> Back to Edit
            </a>
        </div>
    </div>

    <!-- Reset Password Card -->
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-yellow-50 to-yellow-100">
            <div class="flex items-center">
                <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-yellow-300 to-yellow-400 flex items-center justify-center shadow-sm">
                    <i class="fas fa-key text-white text-lg"></i>
                </div>
                <div class="ml-4">
                    <h3 class="font-semibold text-gray-900">Password Reset</h3>
                    <p class="text-yellow-700 text-sm">Setting new password for {{ $user->name }}</p>
                </div>
            </div>
        </div>

        <!-- Reset Form -->
        <form action="{{ route('admin.users.reset-password', $user->id) }}" method="POST" class="p-6">
            @csrf
            
            <!-- Security Warning -->
            @if($user->id === auth()->id())
            <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-triangle text-red-400"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-red-800">Security Notice</h3>
                        <div class="mt-2 text-sm text-red-700">
                            <p>You cannot reset your own password through the admin panel for security reasons.</p>
                            <p class="mt-1">Please use the profile settings page to change your own password.</p>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <div class="space-y-4">
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                    <div class="relative">
                        <input type="password" 
                               name="password" 
                               id="password"
                               required
                               minlength="8"
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition">
                        <button type="button" 
                                onclick="togglePassword('password')"
                                class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    @error('password')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-xs text-gray-500">Minimum 8 characters with letters and numbers</p>
                </div>
                
                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>
                    <div class="relative">
                        <input type="password" 
                               name="password_confirmation" 
                               id="password_confirmation"
                               required
                               minlength="8"
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 outline-none transition">
                        <button type="button" 
                                onclick="togglePassword('password_confirmation')"
                                class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="pt-4">
                    <div class="flex items-center">
                        <input type="checkbox" 
                               name="notify_user" 
                               id="notify_user"
                               value="1"
                               class="h-4 w-4 text-red-600 focus:ring-red-500 border-gray-300 rounded">
                        <label for="notify_user" class="ml-2 block text-sm text-gray-700">
                            Send password reset notification email to user
                        </label>
                    </div>
                    <p class="mt-1 text-xs text-gray-500">
                        User will receive an email with instructions to use their new password
                    </p>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="flex items-center justify-between pt-6 mt-6 border-t border-gray-200">
                <a href="{{ route('admin.users.edit', $user->id) }}" class="px-4 py-2.5 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                    Cancel
                </a>
                <button type="submit" 
                        {{ $user->id === auth()->id() ? 'disabled' : '' }}
                        class="px-4 py-2.5 bg-gradient-to-r from-red-600 to-red-700 text-white rounded-lg hover:from-red-700 hover:to-red-800 transition disabled:opacity-50 disabled:cursor-not-allowed">
                    <i class="fas fa-key mr-2"></i>Reset Password
                </button>
            </div>
        </form>
    </div>
    
    <!-- Password Guidelines -->
    <div class="bg-white rounded-xl border border-gray-200 p-6">
        <h3 class="font-semibold text-gray-900 mb-4">Password Guidelines</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="space-y-2">
                <div class="flex items-center text-sm">
                    <i class="fas fa-check text-green-500 mr-2"></i>
                    <span class="text-gray-600">At least 8 characters long</span>
                </div>
                <div class="flex items-center text-sm">
                    <i class="fas fa-check text-green-500 mr-2"></i>
                    <span class="text-gray-600">Include uppercase letters</span>
                </div>
                <div class="flex items-center text-sm">
                    <i class="fas fa-check text-green-500 mr-2"></i>
                    <span class="text-gray-600">Include lowercase letters</span>
                </div>
            </div>
            <div class="space-y-2">
                <div class="flex items-center text-sm">
                    <i class="fas fa-check text-green-500 mr-2"></i>
                    <span class="text-gray-600">Include numbers (0-9)</span>
                </div>
                <div class="flex items-center text-sm">
                    <i class="fas fa-check text-green-500 mr-2"></i>
                    <span class="text-gray-600">Include special characters</span>
                </div>
                <div class="flex items-center text-sm">
                    <i class="fas fa-times text-gray-400 mr-2"></i>
                    <span class="text-gray-600">Avoid common words</span>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function togglePassword(fieldId) {
        const field = document.getElementById(fieldId);
        const type = field.getAttribute('type') === 'password' ? 'text' : 'password';
        field.setAttribute('type', type);
    }
    
    // Password strength indicator
    document.getElementById('password').addEventListener('input', function(e) {
        const password = e.target.value;
        const strength = checkPasswordStrength(password);
        updateStrengthIndicator(strength);
    });
    
    function checkPasswordStrength(password) {
        let strength = 0;
        
        if (password.length >= 8) strength++;
        if (password.match(/[a-z]+/)) strength++;
        if (password.match(/[A-Z]+/)) strength++;
        if (password.match(/[0-9]+/)) strength++;
        if (password.match(/[$@#&!]+/)) strength++;
        
        return strength;
    }
    
    function updateStrengthIndicator(strength) {
        // You can implement a visual strength indicator here
        console.log('Password strength:', strength);
    }
</script>
@endpush

@endsection
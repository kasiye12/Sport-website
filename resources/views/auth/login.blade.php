@extends('layouts.app')

@section('title', 'Login - Sports Network')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-gray-900 to-black py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8">
        <div>
            <div class="flex justify-center">
                <i class="fas fa-basketball-ball text-5xl text-red-500"></i>
            </div>
            <h2 class="mt-6 text-center text-3xl font-extrabold text-white">
                Welcome Back
            </h2>
            <p class="mt-2 text-center text-sm text-gray-400">
                Sign in to your Sports Network account
            </p>
        </div>
        
        <div class="bg-gray-800 rounded-xl shadow-xl p-8">
            <form class="space-y-6" method="POST" action="{{ route('login') }}">
                @csrf
                
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-300">
                        Email Address
                    </label>
                    <div class="mt-1">
                        <input id="email" name="email" type="email" autocomplete="email" required
                               class="appearance-none relative block w-full px-3 py-3 border border-gray-700 
                                      placeholder-gray-500 text-white bg-gray-900 rounded-lg 
                                      focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent
                                      @error('email') border-red-500 @enderror"
                               placeholder="Enter your email"
                               value="{{ old('email') }}">
                        @error('email')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-300">
                        Password
                    </label>
                    <div class="mt-1 relative">
                        <input id="password" name="password" type="password" autocomplete="current-password" required
                               class="appearance-none relative block w-full px-3 py-3 border border-gray-700 
                                      placeholder-gray-500 text-white bg-gray-900 rounded-lg 
                                      focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent
                                      pr-10 @error('password') border-red-500 @enderror"
                               placeholder="Enter your password">
                        <button type="button" onclick="togglePassword()" 
                                class="absolute inset-y-0 right-0 pr-3 flex items-center">
                            <i class="fas fa-eye text-gray-400 hover:text-gray-300"></i>
                        </button>
                        @error('password')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <input id="remember-me" name="remember" type="checkbox"
                               class="h-4 w-4 text-red-600 focus:ring-red-500 border-gray-700 rounded bg-gray-900">
                        <label for="remember-me" class="ml-2 block text-sm text-gray-300">
                            Remember me
                        </label>
                    </div>

                    @if (Route::has('password.request'))
                    <div class="text-sm">
                        <a href="{{ route('password.request') }}" class="font-medium text-red-500 hover:text-red-400">
                            Forgot your password?
                        </a>
                    </div>
                    @endif
                </div>

                <div>
                    <button type="submit"
                            class="group relative w-full flex justify-center py-3 px-4 border border-transparent 
                                   text-sm font-medium rounded-lg text-white bg-gradient-to-r from-red-600 to-red-700 
                                   hover:from-red-700 hover:to-red-800 focus:outline-none focus:ring-2 focus:ring-offset-2 
                                   focus:ring-red-500 transition-all duration-300">
                        <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                            <i class="fas fa-sign-in-alt text-red-300 group-hover:text-red-200"></i>
                        </span>
                        Sign In
                    </button>
                </div>
            </form>

            <div class="mt-6">
                <div class="relative">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-700"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="px-2 bg-gray-800 text-gray-400">
                            Or continue with
                        </span>
                    </div>
                </div>

                <div class="mt-6 grid grid-cols-2 gap-3">
                    <a href="#" class="w-full inline-flex justify-center py-2 px-4 border border-gray-700 
                                        rounded-lg shadow-sm text-sm font-medium text-gray-300 
                                        bg-gray-900 hover:bg-gray-800 transition">
                        <i class="fab fa-google text-red-500"></i>
                        <span class="ml-2">Google</span>
                    </a>
                    <a href="#" class="w-full inline-flex justify-center py-2 px-4 border border-gray-700 
                                        rounded-lg shadow-sm text-sm font-medium text-gray-300 
                                        bg-gray-900 hover:bg-gray-800 transition">
                        <i class="fab fa-facebook text-blue-500"></i>
                        <span class="ml-2">Facebook</span>
                    </a>
                </div>
            </div>

            <div class="mt-6 text-center">
                <p class="text-sm text-gray-400">
                    Don't have an account?
                    <a href="{{ route('register') }}" class="font-medium text-red-500 hover:text-red-400">
                        Sign up now
                    </a>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
    function togglePassword() {
        const passwordInput = document.getElementById('password');
        const icon = document.querySelector('#password + button i');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            passwordInput.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
</script>
@endsection
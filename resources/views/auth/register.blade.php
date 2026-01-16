@extends('layouts.app')

@section('title', 'Register - Sports Network')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-gray-900 to-black py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-2xl w-full">
        <div class="text-center mb-8">
            <div class="flex justify-center">
                <i class="fas fa-basketball-ball text-5xl text-red-500"></i>
            </div>
            <h2 class="mt-6 text-3xl font-extrabold text-white">
                Join Sports Network
            </h2>
            <p class="mt-2 text-gray-400">
                Create your account and never miss a game
            </p>
        </div>
        
        <div class="bg-gray-800 rounded-xl shadow-xl p-8">
            <form class="space-y-6" method="POST" action="{{ route('register') }}">
                @csrf
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Personal Info -->
                    <div class="space-y-6">
                        <h3 class="text-lg font-medium text-white border-b border-gray-700 pb-2">
                            Personal Information
                        </h3>
                        
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-300">
                                Full Name *
                            </label>
                            <div class="mt-1">
                                <input id="name" name="name" type="text" required
                                       class="appearance-none relative block w-full px-3 py-3 border border-gray-700 
                                              placeholder-gray-500 text-white bg-gray-900 rounded-lg 
                                              focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent"
                                       placeholder="John Doe"
                                       value="{{ old('name') }}">
                                @error('name')
                                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-300">
                                Email Address *
                            </label>
                            <div class="mt-1">
                                <input id="email" name="email" type="email" required
                                       class="appearance-none relative block w-full px-3 py-3 border border-gray-700 
                                              placeholder-gray-500 text-white bg-gray-900 rounded-lg 
                                              focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent"
                                       placeholder="john@example.com"
                                       value="{{ old('email') }}">
                                @error('email')
                                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        
                        <div>
                            <label for="phone" class="block text-sm font-medium text-gray-300">
                                Phone Number
                            </label>
                            <div class="mt-1">
                                <input id="phone" name="phone" type="tel"
                                       class="appearance-none relative block w-full px-3 py-3 border border-gray-700 
                                              placeholder-gray-500 text-white bg-gray-900 rounded-lg 
                                              focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent"
                                       placeholder="+1 (555) 123-4567"
                                       value="{{ old('phone') }}">
                            </div>
                        </div>
                        
                        <div>
                            <label for="country" class="block text-sm font-medium text-gray-300">
                                Country
                            </label>
                            <div class="mt-1">
                                <select id="country" name="country"
                                        class="appearance-none relative block w-full px-3 py-3 border border-gray-700 
                                               text-white bg-gray-900 rounded-lg 
                                               focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                    <option value="">Select Country</option>
                                    <option value="US" {{ old('country') == 'US' ? 'selected' : '' }}>United States</option>
                                    <option value="UK" {{ old('country') == 'UK' ? 'selected' : '' }}>United Kingdom</option>
                                    <option value="CA" {{ old('country') == 'CA' ? 'selected' : '' }}>Canada</option>
                                    <option value="AU" {{ old('country') == 'AU' ? 'selected' : '' }}>Australia</option>
                                    <!-- Add more countries as needed -->
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Sports Preferences -->
                    <div class="space-y-6">
                        <h3 class="text-lg font-medium text-white border-b border-gray-700 pb-2">
                            Sports Preferences
                        </h3>
                        
                        <div>
                            <label for="favorite_sport" class="block text-sm font-medium text-gray-300">
                                Favorite Sport
                            </label>
                            <div class="mt-1">
                                <select id="favorite_sport" name="favorite_sport"
                                        class="appearance-none relative block w-full px-3 py-3 border border-gray-700 
                                               text-white bg-gray-900 rounded-lg 
                                               focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent">
                                    <option value="">Select Sport</option>
                                    <option value="Football" {{ old('favorite_sport') == 'Football' ? 'selected' : '' }}>Football</option>
                                    <option value="Basketball" {{ old('favorite_sport') == 'Basketball' ? 'selected' : '' }}>Basketball</option>
                                    <option value="Baseball" {{ old('favorite_sport') == 'Baseball' ? 'selected' : '' }}>Baseball</option>
                                    <option value="Soccer" {{ old('favorite_sport') == 'Soccer' ? 'selected' : '' }}>Soccer</option>
                                    <option value="Hockey" {{ old('favorite_sport') == 'Hockey' ? 'selected' : '' }}>Hockey</option>
                                    <option value="Tennis" {{ old('favorite_sport') == 'Tennis' ? 'selected' : '' }}>Tennis</option>
                                </select>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-2">
                                Favorite Leagues
                            </label>
                            <div class="space-y-2 max-h-40 overflow-y-auto p-2 border border-gray-700 rounded-lg">
                                @foreach($leagues as $league)
                                <div class="flex items-center">
                                    <input type="checkbox" id="league_{{ $league->id }}" 
                                           name="favorite_leagues[]" value="{{ $league->id }}"
                                           class="h-4 w-4 text-red-600 focus:ring-red-500 border-gray-700 rounded bg-gray-900">
                                    <label for="league_{{ $league->id }}" class="ml-2 text-sm text-gray-300">
                                        {{ $league->name }}
                                    </label>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-2">
                                Favorite Teams
                            </label>
                            <div class="space-y-2 max-h-40 overflow-y-auto p-2 border border-gray-700 rounded-lg">
                                @foreach($teams as $team)
                                <div class="flex items-center">
                                    <input type="checkbox" id="team_{{ $team->id }}" 
                                           name="favorite_teams[]" value="{{ $team->id }}"
                                           class="h-4 w-4 text-red-600 focus:ring-red-500 border-gray-700 rounded bg-gray-900">
                                    <label for="team_{{ $team->id }}" class="ml-2 text-sm text-gray-300">
                                        {{ $team->name }}
                                    </label>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        
                        <!-- Password Fields -->
                        <div class="pt-4 border-t border-gray-700">
                            <h4 class="text-lg font-medium text-white mb-4">Account Security</h4>
                            
                            <div>
                                <label for="password" class="block text-sm font-medium text-gray-300">
                                    Password *
                                </label>
                                <div class="mt-1 relative">
                                    <input id="password" name="password" type="password" required
                                           class="appearance-none relative block w-full px-3 py-3 border border-gray-700 
                                                  placeholder-gray-500 text-white bg-gray-900 rounded-lg 
                                                  focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent pr-10"
                                           placeholder="Create a password">
                                    <button type="button" onclick="togglePassword('password')" 
                                            class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                        <i class="fas fa-eye text-gray-400 hover:text-gray-300"></i>
                                    </button>
                                    @error('password')
                                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="mt-4">
                                <label for="password_confirmation" class="block text-sm font-medium text-gray-300">
                                    Confirm Password *
                                </label>
                                <div class="mt-1 relative">
                                    <input id="password_confirmation" name="password_confirmation" type="password" required
                                           class="appearance-none relative block w-full px-3 py-3 border border-gray-700 
                                                  placeholder-gray-500 text-white bg-gray-900 rounded-lg 
                                                  focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent pr-10"
                                           placeholder="Confirm your password">
                                    <button type="button" onclick="togglePassword('password_confirmation')" 
                                            class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                        <i class="fas fa-eye text-gray-400 hover:text-gray-300"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Terms and Submit -->
                <div class="space-y-4">
                    <div class="flex items-center">
                        <input id="terms" name="terms" type="checkbox" required
                               class="h-4 w-4 text-red-600 focus:ring-red-500 border-gray-700 rounded bg-gray-900">
                        <label for="terms" class="ml-2 block text-sm text-gray-300">
                            I agree to the 
                            <a href="#" class="text-red-500 hover:text-red-400">Terms of Service</a> 
                            and 
                            <a href="#" class="text-red-500 hover:text-red-400">Privacy Policy</a>
                        </label>
                        @error('terms')
                            <p class="ml-2 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                    
                    <div class="flex items-center">
                        <input id="newsletter" name="newsletter" type="checkbox" 
                               class="h-4 w-4 text-red-600 focus:ring-red-500 border-gray-700 rounded bg-gray-900">
                        <label for="newsletter" class="ml-2 block text-sm text-gray-300">
                            Subscribe to newsletter for updates and offers
                        </label>
                    </div>
                    
                    <div>
                        <button type="submit"
                                class="group relative w-full flex justify-center py-3 px-4 border border-transparent 
                                       text-sm font-medium rounded-lg text-white bg-gradient-to-r from-red-600 to-red-700 
                                       hover:from-red-700 hover:to-red-800 focus:outline-none focus:ring-2 focus:ring-offset-2 
                                       focus:ring-red-500 transition-all duration-300">
                            <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                                <i class="fas fa-user-plus text-red-300 group-hover:text-red-200"></i>
                            </span>
                            Create Account
                        </button>
                    </div>
                </div>
            </form>
            
            <div class="mt-6 text-center">
                <p class="text-sm text-gray-400">
                    Already have an account?
                    <a href="{{ route('login') }}" class="font-medium text-red-500 hover:text-red-400">
                        Sign in here
                    </a>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
    function togglePassword(fieldId) {
        const input = document.getElementById(fieldId);
        const icon = document.querySelector(`#${fieldId} + button i`);
        
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
</script>
@endsection
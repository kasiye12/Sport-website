@extends('layouts.app')

@section('title', 'My Profile - Sports Network')

@section('content')
<div class="space-y-6">
    <!-- Profile Header -->
    <div class="bg-white rounded-xl shadow">
        <div class="bg-gradient-to-r from-gray-800 to-gray-900 h-32 rounded-t-xl"></div>
        <div class="relative px-8 pb-8">
            <div class="absolute -top-12 left-8">
                <div class="w-24 h-24 rounded-full border-4 border-white bg-gray-200 overflow-hidden">
                    @if($user->avatar)
                        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-full h-full object-cover">
                    @else
                        <div class="w-full h-full flex items-center justify-center bg-gradient-to-r from-red-600 to-red-700">
                            <span class="text-white text-2xl font-bold">{{ $user->initials }}</span>
                        </div>
                    @endif
                </div>
            </div>
            <div class="pt-16">
                <div class="flex flex-col md:flex-row md:items-center justify-between">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-800">{{ $user->name }}</h1>
                        <p class="text-gray-600 mt-1">{{ $user->email }}</p>
                        <div class="flex items-center mt-2 space-x-4">
                            @if($user->profile->country)
                            <span class="flex items-center text-gray-600">
                                <i class="fas fa-map-marker-alt mr-2"></i>
                                {{ $user->profile->city ? $user->profile->city . ', ' : '' }}{{ $user->profile->country }}
                            </span>
                            @endif
                            @if($user->profile->favorite_sport)
                            <span class="flex items-center text-gray-600">
                                <i class="fas fa-trophy mr-2"></i>
                                {{ $user->profile->favorite_sport }}
                            </span>
                            @endif
                        </div>
                    </div>
                    <div class="mt-4 md:mt-0">
                        <span class="inline-block px-4 py-2 rounded-full text-sm font-medium 
                            {{ $user->role == 'admin' ? 'bg-red-100 text-red-800' : 
                               ($user->role == 'editor' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800') }}">
                            {{ ucfirst($user->role) }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Profile Navigation -->
    <div class="bg-white rounded-lg shadow">
        <div class="border-b border-gray-200">
            <nav class="flex overflow-x-auto">
                <a href="#personal" 
                   class="profile-tab px-6 py-4 font-medium whitespace-nowrap border-b-2 border-red-600 text-red-600">
                    <i class="fas fa-user mr-2"></i>Personal Info
                </a>
                <a href="#preferences" 
                   class="profile-tab px-6 py-4 font-medium whitespace-nowrap border-b-2 border-transparent text-gray-600 hover:text-red-600">
                    <i class="fas fa-cog mr-2"></i>Preferences
                </a>
                <a href="#security" 
                   class="profile-tab px-6 py-4 font-medium whitespace-nowrap border-b-2 border-transparent text-gray-600 hover:text-red-600">
                    <i class="fas fa-shield-alt mr-2"></i>Security
                </a>
                <a href="#activity" 
                   class="profile-tab px-6 py-4 font-medium whitespace-nowrap border-b-2 border-transparent text-gray-600 hover:text-red-600">
                    <i class="fas fa-history mr-2"></i>Activity
                </a>
            </nav>
        </div>

        <!-- Personal Info Tab -->
        <div id="personal" class="profile-content p-6">
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Basic Information -->
                    <div class="space-y-6">
                        <h3 class="text-lg font-bold text-gray-800 border-b pb-2">Basic Information</h3>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Profile Picture</label>
                            <div class="flex items-center space-x-4">
                                <div class="w-20 h-20 rounded-full overflow-hidden bg-gray-200">
                                    @if($user->avatar)
                                        <img src="{{ $user->avatar_url }}" alt="Avatar" class="w-full h-full object-cover" id="avatarPreview">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center bg-gradient-to-r from-red-600 to-red-700" id="avatarPreview">
                                            <span class="text-white text-xl font-bold">{{ $user->initials }}</span>
                                        </div>
                                    @endif
                                </div>
                                <div>
                                    <input type="file" name="avatar" id="avatar" accept="image/*" 
                                           class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 
                                                  file:rounded-full file:border-0 file:text-sm file:font-semibold 
                                                  file:bg-red-50 file:text-red-700 hover:file:bg-red-100"
                                           onchange="previewAvatar(event)">
                                    <p class="text-xs text-gray-500 mt-1">JPG, PNG or GIF (Max 2MB)</p>
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Full Name *</label>
                            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required
                                   class="w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500">
                            @error('name')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address *</label>
                            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required
                                   class="w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500">
                            @error('email')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        
                        <div>
                            <label for="phone" class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                            <input type="tel" id="phone" name="phone" value="{{ old('phone', $user->phone) }}"
                                   class="w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500">
                        </div>
                    </div>
                    
                    <!-- Personal Details -->
                    <div class="space-y-6">
                        <h3 class="text-lg font-bold text-gray-800 border-b pb-2">Personal Details</h3>
                        
                        <div>
                            <label for="date_of_birth" class="block text-sm font-medium text-gray-700 mb-1">Date of Birth</label>
                            <input type="date" id="date_of_birth" name="date_of_birth" 
                                   value="{{ old('date_of_birth', $user->profile->date_of_birth?->format('Y-m-d')) }}"
                                   class="w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500">
                        </div>
                        
                        <div>
                            <label for="gender" class="block text-sm font-medium text-gray-700 mb-1">Gender</label>
                            <select id="gender" name="gender"
                                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500">
                                <option value="">Select Gender</option>
                                <option value="male" {{ old('gender', $user->profile->gender) == 'male' ? 'selected' : '' }}>Male</option>
                                <option value="female" {{ old('gender', $user->profile->gender) == 'female' ? 'selected' : '' }}>Female</option>
                                <option value="other" {{ old('gender', $user->profile->gender) == 'other' ? 'selected' : '' }}>Other</option>
                            </select>
                        </div>
                        
                        <div>
                            <label for="country" class="block text-sm font-medium text-gray-700 mb-1">Country</label>
                            <select id="country" name="country"
                                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500">
                                <option value="">Select Country</option>
                                <option value="US" {{ old('country', $user->profile->country) == 'US' ? 'selected' : '' }}>United States</option>
                                <option value="UK" {{ old('country', $user->profile->country) == 'UK' ? 'selected' : '' }}>United Kingdom</option>
                                <option value="CA" {{ old('country', $user->profile->country) == 'CA' ? 'selected' : '' }}>Canada</option>
                                <option value="AU" {{ old('country', $user->profile->country) == 'AU' ? 'selected' : '' }}>Australia</option>
                                <!-- Add more countries -->
                            </select>
                        </div>
                        
                        <div>
                            <label for="city" class="block text-sm font-medium text-gray-700 mb-1">City</label>
                            <input type="text" id="city" name="city" value="{{ old('city', $user->profile->city) }}"
                                   class="w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500">
                        </div>
                    </div>
                    
                    <!-- Sports Preferences -->
                    <div class="md:col-span-2 space-y-6">
                        <h3 class="text-lg font-bold text-gray-800 border-b pb-2">Sports Preferences</h3>
                        
                        <div>
                            <label for="favorite_sport" class="block text-sm font-medium text-gray-700 mb-1">Favorite Sport</label>
                            <select id="favorite_sport" name="favorite_sport"
                                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500">
                                <option value="">Select Favorite Sport</option>
                                <option value="Football" {{ old('favorite_sport', $user->profile->favorite_sport) == 'Football' ? 'selected' : '' }}>Football</option>
                                <option value="Basketball" {{ old('favorite_sport', $user->profile->favorite_sport) == 'Basketball' ? 'selected' : '' }}>Basketball</option>
                                <option value="Baseball" {{ old('favorite_sport', $user->profile->favorite_sport) == 'Baseball' ? 'selected' : '' }}>Baseball</option>
                                <option value="Soccer" {{ old('favorite_sport', $user->profile->favorite_sport) == 'Soccer' ? 'selected' : '' }}>Soccer</option>
                                <option value="Hockey" {{ old('favorite_sport', $user->profile->favorite_sport) == 'Hockey' ? 'selected' : '' }}>Hockey</option>
                                <option value="Tennis" {{ old('favorite_sport', $user->profile->favorite_sport) == 'Tennis' ? 'selected' : '' }}>Tennis</option>
                            </select>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Favorite Leagues</label>
                                <div class="space-y-2 max-h-60 overflow-y-auto p-3 border rounded-lg">
                                    @foreach($leagues as $league)
                                    <div class="flex items-center">
                                        <input type="checkbox" id="league_{{ $league->id }}" 
                                               name="favorite_leagues[]" value="{{ $league->id }}"
                                               class="h-4 w-4 text-red-600 focus:ring-red-500 border-gray-300 rounded"
                                               {{ in_array($league->id, old('favorite_leagues', $user->profile->favorite_leagues ?? [])) ? 'checked' : '' }}>
                                        <label for="league_{{ $league->id }}" class="ml-2 text-sm text-gray-700">
                                            {{ $league->name }}
                                        </label>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Favorite Teams</label>
                                <div class="space-y-2 max-h-60 overflow-y-auto p-3 border rounded-lg">
                                    @foreach($teams as $team)
                                    <div class="flex items-center">
                                        <input type="checkbox" id="team_{{ $team->id }}" 
                                               name="favorite_teams[]" value="{{ $team->id }}"
                                               class="h-4 w-4 text-red-600 focus:ring-red-500 border-gray-300 rounded"
                                               {{ in_array($team->id, old('favorite_teams', $user->profile->favorite_teams ?? [])) ? 'checked' : '' }}>
                                        <label for="team_{{ $team->id }}" class="ml-2 text-sm text-gray-700">
                                            {{ $team->name }}
                                        </label>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <label for="bio" class="block text-sm font-medium text-gray-700 mb-1">Bio</label>
                            <textarea id="bio" name="bio" rows="3"
                                      class="w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500"
                                      placeholder="Tell us about your sports passion...">{{ old('bio', $user->profile->bio) }}</textarea>
                        </div>
                    </div>
                    
                    <!-- Social Links -->
                    <div class="md:col-span-2 space-y-6">
                        <h3 class="text-lg font-bold text-gray-800 border-b pb-2">Social Links</h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="website" class="block text-sm font-medium text-gray-700 mb-1">Website</label>
                                <input type="url" id="website" name="website" value="{{ old('website', $user->profile->website) }}"
                                       class="w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500"
                                       placeholder="https://example.com">
                            </div>
                            
                            <div>
                                <label for="twitter" class="block text-sm font-medium text-gray-700 mb-1">Twitter</label>
                                <div class="flex">
                                    <span class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-gray-300 bg-gray-50 text-gray-500">
                                        @
                                    </span>
                                    <input type="text" id="twitter" name="twitter" value="{{ old('twitter', $user->profile->twitter) }}"
                                           class="flex-1 rounded-r-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500"
                                           placeholder="username">
                                </div>
                            </div>
                            
                            <div>
                                <label for="facebook" class="block text-sm font-medium text-gray-700 mb-1">Facebook</label>
                                <input type="text" id="facebook" name="facebook" value="{{ old('facebook', $user->profile->facebook) }}"
                                       class="w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500"
                                       placeholder="facebook.com/username">
                            </div>
                            
                            <div>
                                <label for="instagram" class="block text-sm font-medium text-gray-700 mb-1">Instagram</label>
                                <div class="flex">
                                    <span class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-gray-300 bg-gray-50 text-gray-500">
                                        @
                                    </span>
                                    <input type="text" id="instagram" name="instagram" value="{{ old('instagram', $user->profile->instagram) }}"
                                           class="flex-1 rounded-r-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500"
                                           placeholder="username">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="mt-8 pt-6 border-t flex justify-end">
                    <button type="submit"
                            class="bg-red-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-red-700 transition">
                        <i class="fas fa-save mr-2"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>

        <!-- Preferences Tab -->
        <div id="preferences" class="profile-content p-6 hidden">
            <form method="POST" action="{{ route('profile.preferences') }}">
                @csrf
                @method('PUT')
                
                <div class="space-y-6">
                    <!-- Notification Preferences -->
                    <div>
                        <h3 class="text-lg font-bold text-gray-800 mb-4">Notification Preferences</h3>
                        
                        <div class="space-y-4">
                            <div>
                                <h4 class="font-medium text-gray-700 mb-2">Email Notifications</h4>
                                <div class="space-y-2">
                                    <label class="flex items-center">
                                        <input type="checkbox" name="notifications[email][scores]" value="1"
                                               class="h-4 w-4 text-red-600 focus:ring-red-500 border-gray-300 rounded"
                                               {{ ($user->profile->notification_preferences['email']['scores'] ?? true) ? 'checked' : '' }}>
                                        <span class="ml-2 text-gray-700">Live scores updates</span>
                                    </label>
                                    
                                    <label class="flex items-center">
                                        <input type="checkbox" name="notifications[email][news]" value="1"
                                               class="h-4 w-4 text-red-600 focus:ring-red-500 border-gray-300 rounded"
                                               {{ ($user->profile->notification_preferences['email']['news'] ?? true) ? 'checked' : '' }}>
                                        <span class="ml-2 text-gray-700">News and articles</span>
                                    </label>
                                    
                                    <label class="flex items-center">
                                        <input type="checkbox" name="notifications[email][promotions]" value="1"
                                               class="h-4 w-4 text-red-600 focus:ring-red-500 border-gray-300 rounded"
                                               {{ ($user->profile->notification_preferences['email']['promotions'] ?? false) ? 'checked' : '' }}>
                                        <span class="ml-2 text-gray-700">Promotions and offers</span>
                                    </label>
                                </div>
                            </div>
                            
                            <div>
                                <h4 class="font-medium text-gray-700 mb-2">Push Notifications</h4>
                                <div class="space-y-2">
                                    <label class="flex items-center">
                                        <input type="checkbox" name="notifications[push][live_matches]" value="1"
                                               class="h-4 w-4 text-red-600 focus:ring-red-500 border-gray-300 rounded"
                                               {{ ($user->profile->notification_preferences['push']['live_matches'] ?? true) ? 'checked' : '' }}>
                                        <span class="ml-2 text-gray-700">Live matches of favorite teams</span>
                                    </label>
                                    
                                    <label class="flex items-center">
                                        <input type="checkbox" name="notifications[push][favorite_team]" value="1"
                                               class="h-4 w-4 text-red-600 focus:ring-red-500 border-gray-300 rounded"
                                               {{ ($user->profile->notification_preferences['push']['favorite_team'] ?? true) ? 'checked' : '' }}>
                                        <span class="ml-2 text-gray-700">Favorite team news</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Display Preferences -->
                    <div>
                        <h3 class="text-lg font-bold text-gray-800 mb-4">Display Preferences</h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="timezone" class="block text-sm font-medium text-gray-700 mb-1">Timezone *</label>
                                <select id="timezone" name="timezone" required
                                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500">
                                    <option value="">Select Timezone</option>
                                    @foreach(timezone_identifiers_list() as $tz)
                                    <option value="{{ $tz }}" {{ old('timezone', $user->timezone) == $tz ? 'selected' : '' }}>
                                        {{ $tz }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <div>
                                <label for="theme" class="block text-sm font-medium text-gray-700 mb-1">Theme</label>
                                <select id="theme" name="theme"
                                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500">
                                    <option value="light" {{ old('theme', 'light') == 'light' ? 'selected' : '' }}>Light</option>
                                    <option value="dark" {{ old('theme', 'light') == 'dark' ? 'selected' : '' }}>Dark</option>
                                    <option value="system" {{ old('theme', 'light') == 'system' ? 'selected' : '' }}>System</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="mt-8 pt-6 border-t flex justify-end">
                    <button type="submit"
                            class="bg-red-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-red-700 transition">
                        <i class="fas fa-save mr-2"></i>Save Preferences
                    </button>
                </div>
            </form>
        </div>

        <!-- Security Tab -->
        <div id="security" class="profile-content p-6 hidden">
            <form method="POST" action="{{ route('profile.password') }}">
                @csrf
                @method('PUT')
                
                <div class="space-y-6 max-w-lg">
                    <div>
                        <h3 class="text-lg font-bold text-gray-800 mb-4">Change Password</h3>
                        
                        <div class="space-y-4">
                            <div>
                                <label for="current_password" class="block text-sm font-medium text-gray-700 mb-1">
                                    Current Password *
                                </label>
                                <div class="relative">
                                    <input type="password" id="current_password" name="current_password" required
                                           class="w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 pr-10">
                                    <button type="button" onclick="togglePasswordVisibility('current_password')" 
                                            class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                        <i class="fas fa-eye text-gray-400 hover:text-gray-600"></i>
                                    </button>
                                </div>
                                @error('current_password')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            
                            <div>
                                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">
                                    New Password *
                                </label>
                                <div class="relative">
                                    <input type="password" id="password" name="password" required
                                           class="w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 pr-10">
                                    <button type="button" onclick="togglePasswordVisibility('password')" 
                                            class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                        <i class="fas fa-eye text-gray-400 hover:text-gray-600"></i>
                                    </button>
                                </div>
                                @error('password')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            
                            <div>
                                <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">
                                    Confirm New Password *
                                </label>
                                <div class="relative">
                                    <input type="password" id="password_confirmation" name="password_confirmation" required
                                           class="w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 pr-10">
                                    <button type="button" onclick="togglePasswordVisibility('password_confirmation')" 
                                            class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                        <i class="fas fa-eye text-gray-400 hover:text-gray-600"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4">
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-exclamation-triangle text-yellow-400"></i>
                                    </div>
                                    <div class="ml-3">
                                        <p class="text-sm text-yellow-700">
                                            Password must be at least 8 characters long and include uppercase, lowercase, numbers, and symbols.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Two-Factor Authentication -->
                    <div>
                        <h3 class="text-lg font-bold text-gray-800 mb-4">Two-Factor Authentication</h3>
                        
                        <div class="bg-gray-50 rounded-lg p-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="font-medium text-gray-800">Two-Factor Authentication</div>
                                    <div class="text-sm text-gray-600">Add an extra layer of security to your account</div>
                                </div>
                                <div>
                                    <label class="inline-flex items-center cursor-pointer">
                                        <input type="checkbox" class="sr-only peer">
                                        <div class="relative w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 
                                                    peer-focus:ring-red-300 rounded-full peer peer-checked:after:translate-x-full 
                                                    peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] 
                                                    after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full 
                                                    after:h-5 after:w-5 after:transition-all peer-checked:bg-red-600">
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="mt-8 pt-6 border-t flex justify-end">
                    <button type="submit"
                            class="bg-red-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-red-700 transition">
                        <i class="fas fa-key mr-2"></i>Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Profile tab switching
    document.querySelectorAll('.profile-tab').forEach(tab => {
        tab.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Update active tab
            document.querySelectorAll('.profile-tab').forEach(t => {
                t.classList.remove('border-red-600', 'text-red-600');
                t.classList.add('border-transparent', 'text-gray-600');
            });
            this.classList.add('border-red-600', 'text-red-600');
            this.classList.remove('border-transparent', 'text-gray-600');
            
            // Show selected content
            const targetId = this.getAttribute('href').substring(1);
            document.querySelectorAll('.profile-content').forEach(content => {
                content.classList.add('hidden');
            });
            document.getElementById(targetId).classList.remove('hidden');
        });
    });

    // Avatar preview
    function previewAvatar(event) {
        const reader = new FileReader();
        const preview = document.getElementById('avatarPreview');
        
        reader.onload = function() {
            preview.innerHTML = `<img src="${reader.result}" alt="Avatar Preview" class="w-full h-full object-cover">`;
        }
        
        if (event.target.files[0]) {
            reader.readAsDataURL(event.target.files[0]);
        }
    }

    // Toggle password visibility
    function togglePasswordVisibility(fieldId) {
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
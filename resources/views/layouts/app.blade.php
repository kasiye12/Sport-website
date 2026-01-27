<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sports Network - ESPN Clone')</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-red: #d22a2e;
            --primary-black: #121212;
            --secondary-gray: #f2f2f2;
            --accent-blue: #005a9c;
            --accent-green: #0a7e1c;
        }
        
        * {
            font-family: 'Roboto', sans-serif;
        }
        
        .navbar-gradient {
            background: linear-gradient(90deg, #000000 0%, #1a1a1a 50%, #000000 100%);
            border-bottom: 3px solid var(--primary-red);
        }
        
        .live-badge {
            animation: pulse 1.5s infinite;
            background: linear-gradient(90deg, #ff0000, #ff3333);
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }
        
        .score-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .score-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 20px rgba(0, 0, 0, 0.15);
        }
        
        .highlight-card {
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        .highlight-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-red), var(--accent-blue));
        }
        
        .team-logo {
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));
            transition: transform 0.3s ease;
        }
        
        .team-logo:hover {
            transform: scale(1.1);
        }
        
        .nav-link {
            position: relative;
            padding: 0.5rem 1rem;
            font-weight: 500;
            transition: color 0.3s ease;
        }
        
        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -3px;
            left: 0;
            width: 0;
            height: 3px;
            background: var(--primary-red);
            transition: width 0.3s ease;
        }
        
        .nav-link:hover::after {
            width: 100%;
        }
        
        .score-animation {
            animation: scoreChange 0.5s ease;
        }
        
        @keyframes scoreChange {
            0% { transform: scale(1); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }
        
        .countdown {
            font-variant-numeric: tabular-nums;
        }
        
        .stat-bar {
            background: linear-gradient(90deg, var(--primary-red), #ff6b6b);
            height: 4px;
            border-radius: 2px;
            transition: width 0.5s ease;
        }
        
        /* ESPN-like table styling */
        .data-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .data-table thead {
            background: linear-gradient(90deg, #2d2d2d, #3d3d3d);
            color: white;
        }
        
        .data-table th {
            padding: 12px 16px;
            text-align: left;
            font-weight: 600;
            border-bottom: 3px solid var(--primary-red);
        }
        
        .data-table tbody tr {
            background: white;
            transition: background 0.3s ease;
        }
        
        .data-table tbody tr:nth-child(even) {
            background: #f9f9f9;
        }
        
        .data-table tbody tr:hover {
            background: #e8f4ff;
        }
        
        .data-table td {
            padding: 14px 16px;
            border-bottom: 1px solid #e5e5e5;
        }
        
        /* Mobile responsive adjustments */
        @media (max-width: 768px) {
            .mobile-hidden {
                display: none;
            }
            
            .mobile-flex-col {
                flex-direction: column;
            }
            
            .mobile-full {
                width: 100%;
            }
        }

        /* Marquee animation */
        @keyframes marquee {
            0% { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }
        
        .animate-marquee {
            animation: marquee 30s linear infinite;
            white-space: nowrap;
            display: inline-block;
        }
        
        .marquee-container {
            overflow: hidden;
            position: relative;
        }
        
        .marquee-container:hover .animate-marquee {
            animation-play-state: paused;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Top Banner -->
    <div class="bg-black text-white text-sm py-2 px-4">
        <div class="container mx-auto flex justify-between items-center">
            <div class="flex items-center space-x-4">
                <span class="text-red-500 font-bold">
                    <i class="fas fa-broadcast-tower mr-1"></i>LIVE FOOTBALL
                </span>
                <div class="marquee-container" style="width: 300px;">
                    <div class="flex space-x-6 animate-marquee" id="liveFootballScores">
                        <!-- Will be populated by JavaScript -->
                        <span class="text-yellow-300">Loading live scores...</span>
                    </div>
                </div>
            </div>
            <div class="text-xs">
                {{ now()->format('l, F j, Y') }} | {{ now()->format('g:i A') }} ET
            </div>
        </div>
    </div>

    <!-- Main Navigation -->
    <nav class="navbar-gradient shadow-lg">
        <div class="container mx-auto px-4">
            <div class="flex items-center justify-between py-3">
                <!-- Logo -->
                <div class="flex items-center">
                    <a href="/" class="text-2xl font-bold text-white flex items-center">
                        <i class="fas fa-futbol mr-2 text-red-500"></i>
                        <span class="text-white">SPORTS</span>
                        <span class="text-red-500 ml-1">NET</span>
                    </a>
                </div>

                <!-- Desktop Navigation -->
                <div class="hidden lg:flex items-center space-x-1">
                    <a href="/" class="nav-link text-white hover:text-red-300">
                        <i class="fas fa-home mr-2"></i>HOME
                    </a>
                    <a href="{{ route('events.live') }}" class="nav-link text-white hover:text-red-300">
                        <i class="fas fa-broadcast-tower mr-2"></i>LIVE SCORES
                    </a>
                    <a href="{{ route('events.today') }}" class="nav-link text-white hover:text-red-300">
                        <i class="fas fa-calendar-day mr-2"></i>TODAY
                    </a>
                    
                    <!-- Leagues Dropdown -->
                    <div class="relative group">
                        <button class="nav-link text-white hover:text-red-300 flex items-center">
                            <i class="fas fa-trophy mr-2"></i>LEAGUES
                            <i class="fas fa-chevron-down ml-1 text-xs"></i>
                        </button>
                        <div class="absolute hidden group-hover:block bg-white shadow-xl rounded-lg mt-2 py-3 w-64 z-50">
                            @php
                                $leagues = \App\Models\League::take(6)->get() ?? collect();
                            @endphp
                            @foreach($leagues as $league)
                            <a href="{{ route('leagues.show', $league->id) }}" 
                               class="flex items-center px-4 py-3 hover:bg-gray-100 transition">
                                <div class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center mr-3">
                                    @php
                                        $icon = match($league->sport_type ?? '') {
                                            'soccer' => 'futbol',
                                            'basketball' => 'basketball-ball',
                                            'football' => 'football-ball',
                                            'baseball' => 'baseball-ball',
                                            'hockey' => 'hockey-puck',
                                            default => 'trophy'
                                        };
                                    @endphp
                                    <i class="fas fa-{{ $icon }} text-gray-600"></i>
                                </div>
                                <div>
                                    <div class="font-medium text-gray-800">{{ $league->name ?? 'Unknown League' }}</div>
                                    <div class="text-xs text-gray-500">{{ $league->country ?? '' }}</div>
                                </div>
                            </a>
                            @endforeach
                            <div class="border-t mt-2 pt-2">
                                <a href="{{ route('leagues.index') }}" class="block text-center text-blue-600 hover:text-blue-800 font-medium px-4 py-2">
                                    View All Leagues
                                </a>
                            </div>
                        </div>
                    </div>
<!-- In your navigation section -->

                    <!-- Football Dropdown -->
                    <div class="relative group">
                        <button class="nav-link text-white hover:text-red-300 flex items-center">
                            <i class="fas fa-futbol mr-2"></i>FOOTBALL
                            <i class="fas fa-chevron-down ml-1 text-xs"></i>
                        </button>
                        <div class="absolute hidden group-hover:block bg-white shadow-xl rounded-lg mt-2 py-3 w-64 z-50">
                            <div class="px-4 py-2 text-xs text-gray-500 font-medium">FOOTBALL HUB</div>
                            <a href="{{ route('football.index') }}" class="flex items-center px-4 py-3 hover:bg-gray-100 transition">
                                <div class="w-8 h-8 rounded-full bg-red-100 flex items-center justify-center mr-3">
                                    <i class="fas fa-home text-red-600"></i>
                                </div>
                                <div>
                                    <div class="font-medium text-gray-800">Football Home</div>
                                    <div class="text-xs text-gray-500">Scores, standings & news</div>
                                </div>
                            </a>
                            <a href="{{ route('football.live') }}" class="flex items-center px-4 py-3 hover:bg-gray-100 transition">
                                <div class="w-8 h-8 rounded-full bg-red-100 flex items-center justify-center mr-3">
                                    <i class="fas fa-broadcast-tower text-red-600"></i>
                                </div>
                                <div>
                                    <div class="font-medium text-gray-800">Live Scores</div>
                                    <div class="text-xs text-gray-500">Real-time football action</div>
                                </div>
                            </a>
                            <div class="border-t my-2"></div>
                            <div class="px-4 py-2 text-xs text-gray-500 font-medium">MAJOR LEAGUES</div>
                            <a href="{{ route('football.competition', 'PL') }}" class="flex items-center px-4 py-2 hover:bg-gray-100 transition">
                                <img src="https://crests.football-data.org/PL.png" alt="Premier League" class="w-6 h-6 mr-3">
                                <span class="font-medium text-gray-800">Premier League</span>
                            </a>
                            <a href="{{ route('football.competition', 'CL') }}" class="flex items-center px-4 py-2 hover:bg-gray-100 transition">
                                <img src="https://crests.football-data.org/CL.png" alt="Champions League" class="w-6 h-6 mr-3">
                                <span class="font-medium text-gray-800">Champions League</span>
                            </a>
                            <a href="{{ route('football.competition', 'PD') }}" class="flex items-center px-4 py-2 hover:bg-gray-100 transition">
                                <img src="https://crests.football-data.org/PD.png" alt="La Liga" class="w-6 h-6 mr-3">
                                <span class="font-medium text-gray-800">La Liga</span>
                            </a>
                            <a href="{{ route('football.competition', 'SA') }}" class="flex items-center px-4 py-2 hover:bg-gray-100 transition">
                                <img src="https://crests.football-data.org/SA.png" alt="Serie A" class="w-6 h-6 mr-3">
                                <span class="font-medium text-gray-800">Serie A</span>
                            </a>
                            <div class="border-t mt-2 pt-2">
                                <a href="{{ route('football.matches') }}" class="block text-center text-blue-600 hover:text-blue-800 font-medium px-4 py-2">
                                    View All Football
                                </a>
                            </div>
                        </div>
                    </div>
                     <!-- News Dropdown (Styled Same as First One) -->
<div class="relative group">
    <button class="nav-link text-white hover:text-red-300 flex items-center">
        <i class="nav-link text-white hover:text-red-300">NEWS</i>
        <i class="fas fa-chevron-down ml-1 text-xs"></i>
    </button>

    <div class="absolute hidden group-hover:block bg-white shadow-xl rounded-lg mt-2 py-3 w-64 z-50">
        <div class="px-4 py-2 text-xs text-gray-500 font-medium uppercase">News</div>

        <a href="{{ route('news.index') }}" class="flex items-center px-4 py-3 hover:bg-gray-100 transition">
            <div class="w-8 h-8 rounded-full bg-red-100 flex items-center justify-center mr-3">
                <i class="fas fa-home text-red-600"></i>
            </div>
            <div>
                <div class="font-medium text-gray-800">All News</div>
                <div class="text-xs text-gray-500">Latest updates</div>
            </div>
        </a>

        <a href="{{ route('news.trending') }}" class="flex items-center px-4 py-3 hover:bg-gray-100 transition">
            <div class="w-8 h-8 rounded-full bg-red-100 flex items-center justify-center mr-3">
                <i class="fas fa-broadcast-tower text-red-600"></i>
            </div>
            <div>
                <div class="font-medium text-gray-800">Trending</div>
                <div class="text-xs text-gray-500">Hot topics</div>
            </div>
        </a>

        <div class="border-t my-2"></div>

        <a href="{{ route('news.type', 'video') }}" class="flex items-center px-4 py-3 hover:bg-gray-100 transition">
            <div class="w-8 h-8 rounded-full bg-red-100 flex items-center justify-center mr-3">
                <i class="fas fa-video text-red-600"></i>
            </div>
            <div>
                <div class="font-medium text-gray-800">Videos</div>
                <div class="text-xs text-gray-500">Watch highlights</div>
            </div>
        </a>

        <a href="{{ route('news.type', 'podcast') }}" class="flex items-center px-4 py-3 hover:bg-gray-100 transition">
            <div class="w-8 h-8 rounded-full bg-red-100 flex items-center justify-center mr-3">
                <i class="fas fa-microphone text-red-600"></i>
            </div>
            <div>
                <div class="font-medium text-gray-800">Podcasts</div>
                <div class="text-xs text-gray-500">Listen shows</div>
            </div>
        </a>
    </div>
</div>

                    
                    <a href="{{ route('teams.index') }}" class="nav-link text-white hover:text-red-300">
                        <i class="fas fa-users mr-2"></i>TEAMS
                    </a>
                    <a href="{{ route('news.index') }}" class="nav-link text-white hover:text-red-300">
                        <i class="fas fa-newspaper mr-2"></i>NEWS
                    </a>
                    <a href="#" class="nav-link text-white hover:text-red-300">
                        <i class="fas fa-chart-bar mr-2"></i>STATS
                    </a>
                </div>

                <!-- Right Side Actions -->
                <div class="flex items-center space-x-4">
                    <!-- Search -->
                    <div class="hidden md:block relative">
                        <div class="relative">
                            <input type="text" placeholder="Search games, teams..." 
                                   id="searchInput"
                                   class="bg-gray-800 text-white placeholder-gray-400 rounded-full py-2 px-4 pr-10 focus:outline-none focus:ring-2 focus:ring-red-500 focus:bg-gray-900 transition">
                            <button class="absolute right-3 top-2.5 text-gray-400 hover:text-white" onclick="performSearch()">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Mobile Menu Button -->
                    <button id="mobileMenuButton" class="lg:hidden text-white hover:text-red-300">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    
                    <!-- User Menu - FIXED SECTION -->
                    @auth
                    @php
                        $user = Auth::user();
                    @endphp
                    <div class="relative group">
                        <button class="flex items-center space-x-2 text-white hover:text-red-300">
                            <div class="w-8 h-8 rounded-full bg-gray-700 flex items-center justify-center overflow-hidden">
                                @if($user && $user->avatar)
                                    <img src="{{ $user->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($user->name ?? 'User') . '&background=random' }}" 
                                         alt="{{ $user->name ?? 'User' }}" 
                                         class="w-full h-full object-cover">
                                @elseif($user)
                                    <span class="text-sm font-bold text-white">
                                        {{ $user->initials ?? substr($user->name ?? 'U', 0, 1) }}
                                    </span>
                                @else
                                    <i class="fas fa-user text-gray-400"></i>
                                @endif
                            </div>
                            <span class="hidden md:inline">{{ $user->name ?? 'User' }}</span>
                            <i class="fas fa-chevron-down text-xs"></i>
                        </button>
                        <div class="absolute right-0 hidden group-hover:block bg-white shadow-xl rounded-lg mt-2 py-2 w-48 z-50">
                            <div class="px-4 py-3 border-b">
                                <div class="font-medium text-gray-800">{{ $user->name ?? 'User' }}</div>
                                <div class="text-xs text-gray-500">{{ $user->email ?? '' }}</div>
                                @if($user && method_exists($user, 'isAdmin') && $user->isAdmin())
                                    <span class="inline-block mt-1 px-2 py-1 text-xs bg-red-100 text-red-800 rounded">Admin</span>
                                @endif
                            </div>
                            <a href="{{ route('dashboard') }}" class="block px-4 py-3 hover:bg-gray-100 text-gray-800">
                                <i class="fas fa-tachometer-alt mr-2"></i>Dashboard
                            </a>
                            <a href="{{ route('profile') }}" class="block px-4 py-3 hover:bg-gray-100 text-gray-800">
                                <i class="fas fa-user-circle mr-2"></i>Profile
                            </a>
                            <a href="#" class="block px-4 py-3 hover:bg-gray-100 text-gray-800">
                                <i class="fas fa-cog mr-2"></i>Settings
                            </a>
                            
                            {{-- Safely handle admin link --}}
                            @if($user && method_exists($user, 'isAdmin') && $user->isAdmin())
                                @php
                                    // Check if route exists
                                    $adminRouteExists = Route::has('admin.dashboard');
                                @endphp
                                @if($adminRouteExists)
                                    <a href="{{ route('admin.dashboard') }}" class="block px-4 py-3 hover:bg-gray-100 text-blue-600">
                                        <i class="fas fa-shield-alt mr-2"></i>Admin Panel
                                    </a>
                                @else
                                    {{-- Fallback to direct URL --}}
                                    <a href="/admin/dashboard" class="block px-4 py-3 hover:bg-gray-100 text-blue-600">
                                        <i class="fas fa-shield-alt mr-2"></i>Admin Panel
                                    </a>
                                @endif
                            @endif
                            
                            <div class="border-t mt-2 pt-2">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="block w-full text-left px-4 py-3 hover:bg-gray-100 text-red-600">
                                        <i class="fas fa-sign-out-alt mr-2"></i>Sign Out
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    @else
                    <div class="flex items-center space-x-3">
                        <a href="{{ route('login') }}" class="text-white hover:text-red-300 font-medium">
                            <i class="fas fa-sign-in-alt mr-1"></i>Login
                        </a>
                        <a href="{{ route('register') }}" class="bg-red-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-red-700 transition">
                            <i class="fas fa-user-plus mr-1"></i>Register
                        </a>
                    </div>
                    @endauth
                </div>
            </div>

            <!-- Mobile Menu -->
            <div id="mobileMenu" class="lg:hidden hidden bg-black border-t border-gray-800 px-4 py-3">
                <div class="space-y-2">
                    <a href="/" class="block text-white py-2 hover:text-red-300">
                        <i class="fas fa-home mr-3"></i>Home
                    </a>
                    <a href="{{ route('events.live') }}" class="block text-white py-2 hover:text-red-300">
                        <i class="fas fa-broadcast-tower mr-3"></i>Live Scores
                    </a>
                    <a href="{{ route('events.today') }}" class="block text-white py-2 hover:text-red-300">
                        <i class="fas fa-calendar-day mr-3"></i>Today's Games
                    </a>

                    <!-- Football Section in Mobile Menu -->
                    <div class="pt-2 border-t border-gray-800">
                        <div class="text-gray-400 text-sm font-medium mb-2">FOOTBALL</div>
                        <a href="{{ route('football.index') }}" class="block text-white py-2 hover:text-red-300">
                            <i class="fas fa-futbol mr-3"></i>Football Home
                        </a>
                        <a href="{{ route('football.live') }}" class="block text-white py-2 hover:text-red-300">
                            <i class="fas fa-broadcast-tower mr-3"></i>Live Football
                        </a>
                        <div class="grid grid-cols-2 gap-2 mt-2">
                            <a href="{{ route('football.competition', 'PL') }}" class="bg-gray-800 rounded p-2 text-white text-sm hover:bg-gray-700">
                                Premier League
                            </a>
                            <a href="{{ route('football.competition', 'CL') }}" class="bg-gray-800 rounded p-2 text-white text-sm hover:bg-gray-700">
                                Champions League
                            </a>
                        </div>
                    </div>
                    
                    <!-- Mobile Search -->
                    <div class="pt-2 border-t border-gray-800">
                        <div class="relative">
                            <input type="text" placeholder="Search games, teams..." 
                                   id="mobileSearchInput"
                                   class="w-full bg-gray-800 text-white rounded-full py-2 px-4 pr-10 focus:outline-none focus:ring-2 focus:ring-red-500">
                            <button class="absolute right-3 top-2.5 text-gray-400 hover:text-white" onclick="performMobileSearch()">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Secondary Navigation -->
    <div class="bg-gray-100 border-b border-gray-300">
        <div class="container mx-auto px-4">
            <div class="flex overflow-x-auto py-2 space-x-6">
                <a href="{{ route('football.index') }}" class="whitespace-nowrap px-3 py-1 text-sm font-medium rounded-full bg-red-600 text-white">
                    <i class="fas fa-futbol mr-1"></i>Football
                </a>
                <a href="#" class="whitespace-nowrap px-3 py-1 text-sm text-gray-700 hover:text-red-600">
                    <i class="fas fa-basketball-ball mr-1"></i>Basketball
                </a>
                <a href="#" class="whitespace-nowrap px-3 py-1 text-sm text-gray-700 hover:text-red-600">
                    <i class="fas fa-football-ball mr-1"></i>Football (NFL)
                </a>
                <a href="#" class="whitespace-nowrap px-3 py-1 text-sm text-gray-700 hover:text-red-600">
                    <i class="fas fa-baseball-ball mr-1"></i>Baseball
                </a>
                <a href="{{ route('football.competition', 'PL') }}" class="whitespace-nowrap px-3 py-1 text-sm text-gray-700 hover:text-red-600">
                    Premier League
                </a>
                <a href="{{ route('football.competition', 'CL') }}" class="whitespace-nowrap px-3 py-1 text-sm text-gray-700 hover:text-red-600">
                    Champions League
                </a>
                <a href="{{ route('football.competition', 'WC') }}" class="whitespace-nowrap px-3 py-1 text-sm text-gray-700 hover:text-red-600">
                    World Cup
                </a>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <main class="container mx-auto px-4 py-6">
        <!-- Breadcrumbs -->
        <div class="mb-6">
            <nav class="text-sm">
                <ol class="flex items-center space-x-2">
                    <li><a href="/" class="text-red-600 hover:text-red-800"><i class="fas fa-home"></i></a></li>
                    <li><i class="fas fa-chevron-right text-gray-400 text-xs"></i></li>
                    @yield('breadcrumbs')
                    <li class="text-gray-600">@yield('title')</li>
                </ol>
            </nav>
        </div>

        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-black text-white pt-12 pb-8">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-8">
                <!-- Brand Column -->
                <div>
                    <div class="flex items-center mb-6">
                        <i class="fas fa-futbol text-3xl text-red-500 mr-3"></i>
                        <div>
                            <div class="text-2xl font-bold">SPORTS NET</div>
                            <div class="text-gray-400 text-sm">The Worldwide Leader in Sports</div>
                        </div>
                    </div>
                    <p class="text-gray-400 mb-6">
                        Your premier destination for live scores, breaking news, and in-depth sports coverage from leagues around the world.
                    </p>
                    <div class="flex space-x-4">
                        <a href="#" class="w-10 h-10 rounded-full bg-gray-800 flex items-center justify-center hover:bg-red-600 transition">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="w-10 h-10 rounded-full bg-gray-800 flex items-center justify-center hover:bg-red-600 transition">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="w-10 h-10 rounded-full bg-gray-800 flex items-center justify-center hover:bg-red-600 transition">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="w-10 h-10 rounded-full bg-gray-800 flex items-center justify-center hover:bg-red-600 transition">
                            <i class="fab fa-youtube"></i>
                        </a>
                    </div>
                </div>

                <!-- Quick Links -->
                <div>
                    <h3 class="text-lg font-bold mb-6 border-l-4 border-red-600 pl-3">QUICK LINKS</h3>
                    <ul class="space-y-3">
                        <li><a href="/" class="text-gray-400 hover:text-white transition">Home</a></li>
                        <li><a href="{{ route('events.live') }}" class="text-gray-400 hover:text-white transition">Live Scores</a></li>
                        <li><a href="{{ route('events.today') }}" class="text-gray-400 hover:text-white transition">Today's Events</a></li>
                        <li><a href="{{ route('leagues.index') }}" class="text-gray-400 hover:text-white transition">All Leagues</a></li>
                        <li><a href="{{ route('teams.index') }}" class="text-gray-400 hover:text-white transition">Teams</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition">News & Articles</a></li>
                    </ul>
                </div>

                <!-- Featured Leagues -->
                <div>
                    <h3 class="text-lg font-bold mb-6 border-l-4 border-red-600 pl-3">FOOTBALL LEAGUES</h3>
                    <ul class="space-y-3">
                        <li>
                            <a href="{{ route('football.competition', 'PL') }}" 
                               class="flex items-center text-gray-400 hover:text-white transition group">
                                <img src="https://crests.football-data.org/PL.png" alt="Premier League" class="w-6 h-6 mr-3">
                                Premier League
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('football.competition', 'CL') }}" 
                               class="flex items-center text-gray-400 hover:text-white transition group">
                                <img src="https://crests.football-data.org/CL.png" alt="Champions League" class="w-6 h-6 mr-3">
                                Champions League
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('football.competition', 'PD') }}" 
                               class="flex items-center text-gray-400 hover:text-white transition group">
                                <img src="https://crests.football-data.org/PD.png" alt="La Liga" class="w-6 h-6 mr-3">
                                La Liga
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('football.competition', 'SA') }}" 
                               class="flex items-center text-gray-400 hover:text-white transition group">
                                <img src="https://crests.football-data.org/SA.png" alt="Serie A" class="w-6 h-6 mr-3">
                                Serie A
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('football.competition', 'WC') }}" 
                               class="flex items-center text-gray-400 hover:text-white transition group">
                                <img src="https://crests.football-data.org/WC.png" alt="World Cup" class="w-6 h-6 mr-3">
                                FIFA World Cup
                            </a>
                        </li>
                    </ul>
                </div>
                
                <!-- Newsletter -->
                <div>
                    <h3 class="text-lg font-bold mb-6 border-l-4 border-red-600 pl-3">NEWSLETTER</h3>
                    <p class="text-gray-400 mb-4">Subscribe to get the latest sports news and updates.</p>
                    <form class="space-y-3" id="newsletterForm">
                        <input type="email" placeholder="Your email address" 
                               class="w-full bg-gray-800 text-white rounded px-4 py-3 focus:outline-none focus:ring-2 focus:ring-red-500"
                               required>
                        <button type="submit" 
                                class="w-full bg-red-600 text-white rounded px-4 py-3 font-medium hover:bg-red-700 transition">
                            Subscribe Now
                        </button>
                    </form>
                </div>
            </div>

            <!-- Bottom Bar -->
            <div class="border-t border-gray-800 pt-8">
                <div class="flex flex-col md:flex-row justify-between items-center">
                    <div class="text-gray-400 text-sm mb-4 md:mb-0">
                        &copy; {{ date('Y') }} Sports Network. All rights reserved. ESPN-like UI Clone.
                    </div>
                    <div class="flex flex-wrap gap-4 text-sm">
                        <a href="#" class="text-gray-400 hover:text-white">Privacy Policy</a>
                        <a href="#" class="text-gray-400 hover:text-white">Terms of Service</a>
                        <a href="#" class="text-gray-400 hover:text-white">Cookie Policy</a>
                        <a href="#" class="text-gray-400 hover:text-white">Careers</a>
                        <a href="#" class="text-gray-400 hover:text-white">Contact Us</a>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- JavaScript -->
    <script>
        // Mobile Menu Toggle
        document.getElementById('mobileMenuButton')?.addEventListener('click', function() {
            const menu = document.getElementById('mobileMenu');
            if (menu) {
                menu.classList.toggle('hidden');
            }
        });

        // Live Scores Marquee Animation
        function initMarquee() {
            const marquee = document.querySelector('.animate-marquee');
            if (marquee) {
                // Clone content for seamless loop
                const originalContent = marquee.innerHTML;
                marquee.innerHTML = originalContent + ' ' + originalContent;
            }
        }

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });

        // Search functionality
        function performSearch() {
            const searchInput = document.getElementById('searchInput');
            const query = searchInput.value.trim();
            if (query) {
                window.location.href = `/search?q=${encodeURIComponent(query)}`;
            }
        }

        function performMobileSearch() {
            const searchInput = document.getElementById('mobileSearchInput');
            const query = searchInput.value.trim();
            if (query) {
                window.location.href = `/search?q=${encodeURIComponent(query)}`;
            }
        }

        // Enter key support for search
        document.getElementById('searchInput')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                performSearch();
            }
        });

        document.getElementById('mobileSearchInput')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                performMobileSearch();
            }
        });

        // Newsletter form submission
        document.getElementById('newsletterForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            const email = this.querySelector('input[type="email"]').value;
            // In a real application, you would send this to your backend
            alert(`Thank you for subscribing with email: ${email}`);
            this.reset();
        });

        // Initialize when page loads
        document.addEventListener('DOMContentLoaded', function() {
            initMarquee();
        });
    </script>
    
    <!-- Live Football Scores Script -->
    <script>
        // Live Football Scores Marquee
        async function loadLiveFootballScores() {
            try {
                const response = await fetch('/api/live-scores');
                const data = await response.json();
                
                const scoresContainer = document.getElementById('liveFootballScores');
                
                if (data.success && data.live_matches && data.live_matches.length > 0) {
                    scoresContainer.innerHTML = '';
                    
                    data.live_matches.forEach(match => {
                        const scoreElement = document.createElement('span');
                        scoreElement.className = 'flex items-center space-x-2 mr-6';
                        scoreElement.innerHTML = `
                            <span class="font-bold text-white">${match.home_team?.short_name || match.home_team?.name || 'HOME'}</span>
                            <span class="text-red-400 font-bold mx-1">${match.home_score ?? '0'}</span>
                            <span class="text-gray-400">-</span>
                            <span class="text-red-400 font-bold mx-1">${match.away_score ?? '0'}</span>
                            <span class="font-bold text-white">${match.away_team?.short_name || match.away_team?.name || 'AWAY'}</span>
                            ${match.minute ? `<span class="text-xs text-yellow-300 ml-2">${match.minute}'</span>` : ''}
                        `;
                        scoresContainer.appendChild(scoreElement);
                    });
                    
                    // Clone for seamless marquee
                    const originalContent = scoresContainer.innerHTML;
                    scoresContainer.innerHTML = originalContent + ' ' + originalContent;
                } else {
                    // Show upcoming matches if no live games
                    fetch('/api/matches/today')
                        .then(response => response.json())
                        .then(data => {
                            if (data.success && data.matches_by_date) {
                                scoresContainer.innerHTML = '';
                                Object.values(data.matches_by_date).forEach(dateMatches => {
                                    dateMatches.matches.slice(0, 2).forEach(match => {
                                        const upcomingElement = document.createElement('span');
                                        upcomingElement.className = 'flex items-center space-x-2 mr-6';
                                        upcomingElement.innerHTML = `
                                            <span class="text-gray-300">${match.home_team || 'Home'} vs ${match.away_team || 'Away'}</span>
                                            <span class="text-xs text-gray-400">${match.start_time || ''}</span>
                                        `;
                                        scoresContainer.appendChild(upcomingElement);
                                    });
                                });
                                
                                // Clone for seamless marquee
                                const originalContent = scoresContainer.innerHTML;
                                scoresContainer.innerHTML = originalContent + ' ' + originalContent;
                            }
                        })
                        .catch(error => {
                            scoresContainer.innerHTML = '<span class="text-yellow-300">Live scores unavailable</span>';
                        });
                }
            } catch (error) {
                console.error('Error loading live scores:', error);
                const scoresContainer = document.getElementById('liveFootballScores');
                scoresContainer.innerHTML = '<span class="text-yellow-300">Live scores loading...</span>';
            }
        }

        // Auto-refresh live scores
        function startLiveScoresRefresh() {
            loadLiveFootballScores();
            // Refresh every 30 seconds
            setInterval(loadLiveFootballScores, 30000);
        }

        // Initialize when page loads
        document.addEventListener('DOMContentLoaded', function() {
            // Existing initialization
            initMarquee();
            
            // Load live football scores on all pages
            startLiveScoresRefresh();
        });
    </script>
    
    @yield('scripts')
</body>
</html>
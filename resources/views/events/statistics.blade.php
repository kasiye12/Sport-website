<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $event->homeTeam->name ?? 'Home' }} vs {{ $event->awayTeam->name ?? 'Away' }} - Statistics</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>
    <style>
        :root {
            --primary-color: #1a73e8;
            --secondary-color: #34a853;
            --danger-color: #ea4335;
            --warning-color: #fbbc05;
            --dark-color: #202124;
            --light-color: #f8f9fa;
            --gray-color: #dadce0;
            --border-radius: 12px;
            --box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }
        
        body {
            background-color: #f5f5f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #333;
        }
        
        .statistics-header {
            background: linear-gradient(135deg, #1a237e 0%, #283593 100%);
            color: white;
            border-radius: var(--border-radius);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--box-shadow);
        }
        
        .team-badge {
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            border: 3px solid white;
        }
        
        .team-badge img {
            max-width: 70px;
            max-height: 70px;
        }
        
        .score-display {
            font-size: 3.5rem;
            font-weight: 800;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            margin: 0 1rem;
        }
        
        .match-status {
            font-size: 0.9rem;
            background: rgba(255,255,255,0.2);
            padding: 0.25rem 1rem;
            border-radius: 20px;
            display: inline-block;
        }
        
        .stats-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--box-shadow);
            transition: transform 0.3s ease;
            border: none;
        }
        
        .stats-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
        }
        
        .stats-card .card-title {
            color: var(--dark-color);
            font-weight: 600;
            border-bottom: 2px solid var(--gray-color);
            padding-bottom: 0.75rem;
            margin-bottom: 1.5rem;
        }
        
        .stat-bar-container {
            margin-bottom: 1.5rem;
        }
        
        .stat-bar {
            height: 30px;
            border-radius: 15px;
            overflow: hidden;
            position: relative;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .stat-bar-fill {
            height: 100%;
            border-radius: 15px;
            transition: width 1s ease-in-out;
        }
        
        .stat-bar-home {
            background: linear-gradient(90deg, #1a73e8 0%, #4285f4 100%);
        }
        
        .stat-bar-away {
            background: linear-gradient(90deg, #ea4335 0%, #fbbc05 100%);
        }
        
        .stat-bar-label {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            color: white;
            font-weight: 600;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
            padding: 0 15px;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .stat-comparison {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 1rem;
        }
        
        .stat-comparison-item {
            text-align: center;
            flex: 1;
        }
        
        .heatmap-container {
            width: 100%;
            height: 300px;
            background: linear-gradient(180deg, #4CAF50 0%, #2196F3 100%);
            border-radius: var(--border-radius);
            position: relative;
            overflow: hidden;
        }
        
        .heatmap-point {
            position: absolute;
            border-radius: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.7;
            transition: all 0.3s ease;
        }
        
        .heatmap-point:hover {
            opacity: 1;
            transform: translate(-50%, -50%) scale(1.2);
        }
        
        .timeline-event {
            display: flex;
            align-items: center;
            padding: 0.75rem;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            border-left: 4px solid transparent;
        }
        
        .timeline-event.goal { border-left-color: #34a853; }
        .timeline-event.yellow_card { border-left-color: #fbbc05; }
        .timeline-event.red_card { border-left-color: #ea4335; }
        .timeline-event.substitution { border-left-color: #1a73e8; }
        
        .event-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            font-size: 1rem;
            color: white;
        }
        
        .event-icon.goal { background-color: #34a853; }
        .event-icon.yellow_card { background-color: #fbbc05; }
        .event-icon.red_card { background-color: #ea4335; }
        .event-icon.substitution { background-color: #1a73e8; }
        
        .player-card {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border-left: 4px solid var(--primary-color);
        }
        
        .player-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #e8f0fe;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: var(--primary-color);
            margin-right: 1rem;
        }
        
        .progress-stat {
            margin-bottom: 1rem;
        }
        
        .progress-stat .progress {
            height: 8px;
            border-radius: 4px;
        }
        
        .stat-pill {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 500;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .stat-pill.home { background-color: #e8f0fe; color: #1a73e8; }
        .stat-pill.away { background-color: #fce8e6; color: #ea4335; }
        
        .nav-tabs .nav-link {
            border: none;
            color: #666;
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
        }
        
        .nav-tabs .nav-link.active {
            background: white;
            color: var(--primary-color);
            border-bottom: 3px solid var(--primary-color);
        }
        
        .tab-content {
            background: white;
            border-radius: 0 0 var(--border-radius) var(--border-radius);
            padding: 2rem;
            box-shadow: var(--box-shadow);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .stats-grid-item {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
        }
        
        .expected-goals {
            font-size: 2.5rem;
            font-weight: 700;
            color: #34a853;
        }
        
        .no-data {
            text-align: center;
            padding: 3rem;
            color: #666;
            background: #f8f9fa;
            border-radius: var(--border-radius);
        }
        
        .no-data i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #ccc;
        }
        
        @media (max-width: 768px) {
            .score-display {
                font-size: 2.5rem;
            }
            
            .team-badge {
                width: 60px;
                height: 60px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    @php
        // Extract real data from SportsEvent model
        $eventDetails = $event->getMatchDetails();
        $matchStats = $event->getMatchStatsSummary();
        $matchEvents = $event->match_events;
        $timelineEvents = $event->match_timeline;
        $statistics = $event->statistics;
        
        // Parse statistics from JSON or array
        if (is_string($statistics)) {
            $statistics = json_decode($statistics, true) ?? [];
        }
        
        // Extract scores from statistics if available
        $scoreData = $statistics['score'] ?? [];
        $halfTimeScore = $scoreData['halfTime'] ?? null;
        $fullTimeScore = $scoreData['fullTime'] ?? null;
        
        // Generate timeline from match events
        $matchTimeline = [];
        if (!empty($matchEvents)) {
            foreach ($matchEvents as $eventItem) {
                if (isset($eventItem['type'])) {
                    $matchTimeline[] = [
                        'type' => $eventItem['type'],
                        'time' => $eventItem['time'] ?? null,
                        'team' => $eventItem['team'] ?? null,
                        'player' => $eventItem['player'] ?? null,
                        'assist' => $eventItem['assist'] ?? null,
                        'detail' => $eventItem['detail'] ?? null
                    ];
                }
            }
        }
        
        // Get shot data from match stats
        $shotsHome = $matchStats['shots']['home'] ?? 0;
        $shotsAway = $matchStats['shots']['away'] ?? 0;
        $shotsOnTargetHome = $matchStats['shots_on_target']['home'] ?? 0;
        $shotsOnTargetAway = $matchStats['shots_on_target']['away'] ?? 0;
        $possessionHome = $matchStats['possession']['home'] ?? 50;
        $possessionAway = $matchStats['possession']['away'] ?? 50;
        $cornersHome = $matchStats['corners']['home'] ?? 0;
        $cornersAway = $matchStats['corners']['away'] ?? 0;
        $foulsHome = $matchStats['fouls']['home'] ?? 0;
        $foulsAway = $matchStats['fouls']['away'] ?? 0;
        $yellowCardsHome = $matchStats['yellow_cards']['home'] ?? 0;
        $yellowCardsAway = $matchStats['yellow_cards']['away'] ?? 0;
        $redCardsHome = $matchStats['red_cards']['home'] ?? 0;
        $redCardsAway = $matchStats['red_cards']['away'] ?? 0;
        $offsidesHome = $matchStats['offsides']['home'] ?? 0;
        $offsidesAway = $matchStats['offsides']['away'] ?? 0;
        $savesHome = $matchStats['saves']['home'] ?? 0;
        $savesAway = $matchStats['saves']['away'] ?? 0;
        $passesHome = $matchStats['passes']['home'] ?? 0;
        $passesAway = $matchStats['passes']['away'] ?? 0;
        $passAccuracyHome = $matchStats['pass_accuracy']['home'] ?? 0;
        $passAccuracyAway = $matchStats['pass_accuracy']['away'] ?? 0;
        
        // Calculate derived statistics
        $totalShots = $shotsHome + $shotsAway;
        $shotsOnTargetPercentHome = $shotsHome > 0 ? round(($shotsOnTargetHome / $shotsHome) * 100) : 0;
        $shotsOnTargetPercentAway = $shotsAway > 0 ? round(($shotsOnTargetAway / $shotsAway) * 100) : 0;
        
        // Default possession timeline data
        $possessionData = [
            'labels' => ['0-15', '15-30', '30-45', '45-60', '60-75', '75-90', '90+'],
            'home' => [
                round($possessionHome * 0.9),
                round($possessionHome * 1.1),
                round($possessionHome * 0.8),
                round($possessionHome * 1.2),
                round($possessionHome * 0.95),
                round($possessionHome * 1.05),
                $possessionHome
            ],
            'away' => [
                100 - round($possessionHome * 0.9),
                100 - round($possessionHome * 1.1),
                100 - round($possessionHome * 0.8),
                100 - round($possessionHome * 1.2),
                100 - round($possessionHome * 0.95),
                100 - round($possessionHome * 1.05),
                $possessionAway
            ]
        ];
        
        // Check if we have real data
        $hasRealData = !empty($matchStats) || !empty($matchEvents) || !empty($statistics);
        $hasStatistics = !empty($matchStats);
        $hasEvents = !empty($matchEvents);
        $hasTimeline = !empty($timelineEvents);
    @endphp

    <!-- Header -->
    <div class="statistics-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-4 text-center">
                    <div class="d-flex flex-column align-items-center">
                        <div class="team-badge mb-2">
                            @if($event->homeTeam && $event->homeTeam->logo)
                                <img src="{{ $event->homeTeam->logo }}" alt="{{ $event->homeTeam->name }}" class="img-fluid">
                            @else
                                <span class="text-muted">{{ substr($event->homeTeam->name ?? 'HOME', 0, 2) }}</span>
                            @endif
                        </div>
                        <h5 class="mb-0 fw-bold">{{ $event->homeTeam->name ?? 'Home Team' }}</h5>
                        <small class="text-light">{{ $event->homeTeam->short_name ?? 'HOME' }}</small>
                    </div>
                </div>
                
                <div class="col-md-4 text-center">
                    <div class="d-flex flex-column align-items-center">
                        <div class="score-display">
                            {{ $event->home_team_score ?? '0' }} - {{ $event->away_team_score ?? '0' }}
                        </div>
                        
                        @if($event->home_team_halftime_score !== null && $event->away_team_halftime_score !== null)
                        <div class="mt-1">
                            <small class="text-light">(HT: {{ $event->home_team_halftime_score }} - {{ $event->away_team_halftime_score }})</small>
                        </div>
                        @endif
                        
                        <div class="mt-2">
                            <span class="match-status">
                                @if($event->status == 'live')
                                    <i class="bi bi-circle-fill text-danger me-1"></i> LIVE {{ $event->match_minute ?? '' }}
                                @elseif($event->status == 'finished')
                                    <i class="bi bi-check-circle-fill text-success me-1"></i> FULL TIME
                                @elseif($event->status == 'scheduled')
                                    <i class="bi bi-clock-fill text-warning me-1"></i> SCHEDULED
                                @else
                                    <i class="bi bi-flag-fill text-info me-1"></i> {{ strtoupper($event->status) }}
                                @endif
                            </span>
                        </div>
                        
                        <div class="mt-2">
                            <span class="text-light">{{ $event->league->name ?? 'Unknown League' }}</span>
                            <span class="mx-2">•</span>
                            <span class="text-light">{{ $event->event_date->format('M d, Y - H:i') }}</span>
                        </div>
                        
                        @if($event->venue)
                            <div class="mt-1">
                                <small><i class="bi bi-geo-alt me-1"></i> {{ $event->venue }}</small>
                            </div>
                        @endif
                        
                        @if($event->referee)
                            <div class="mt-1">
                                <small><i class="bi bi-person-badge me-1"></i> {{ $event->referee }}</small>
                            </div>
                        @endif
                    </div>
                </div>
                
                <div class="col-md-4 text-center">
                    <div class="d-flex flex-column align-items-center">
                        <div class="team-badge mb-2">
                            @if($event->awayTeam && $event->awayTeam->logo)
                                <img src="{{ $event->awayTeam->logo }}" alt="{{ $event->awayTeam->name }}" class="img-fluid">
                            @else
                                <span class="text-muted">{{ substr($event->awayTeam->name ?? 'AWAY', 0, 2) }}</span>
                            @endif
                        </div>
                        <h5 class="mb-0 fw-bold">{{ $event->awayTeam->name ?? 'Away Team' }}</h5>
                        <small class="text-light">{{ $event->awayTeam->short_name ?? 'AWAY' }}</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Navigation Tabs -->
        <ul class="nav nav-tabs mb-3" id="statsTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview" type="button" role="tab">Overview</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="possession-tab" data-bs-toggle="tab" data-bs-target="#possession" type="button" role="tab">Possession</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="attacking-tab" data-bs-toggle="tab" data-bs-target="#attacking" type="button" role="tab">Attacking</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="defensive-tab" data-bs-toggle="tab" data-bs-target="#defensive" type="button" role="tab">Defensive</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="timeline-tab" data-bs-toggle="tab" data-bs-target="#timeline" type="button" role="tab">Timeline</button>
            </li>
            @if($hasEvents)
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="events-tab" data-bs-toggle="tab" data-bs-target="#events" type="button" role="tab">Events</button>
            </li>
            @endif
        </ul>

        <!-- Tab Content -->
        <div class="tab-content" id="statsTabContent">
            
            <!-- Overview Tab -->
            <div class="tab-pane fade show active" id="overview" role="tabpanel">
                @if(!$hasRealData)
                <div class="no-data">
                    <i class="bi bi-bar-chart"></i>
                    <h4>No Statistics Available</h4>
                    <p>Detailed statistics are not available for this match yet.</p>
                    <small class="text-muted">Statistics are updated after the match is completed or during live matches.</small>
                </div>
                @else
                <div class="row">
                    <div class="col-md-4">
                        <div class="stats-card">
                            <h5 class="card-title">Match Information</h5>
                            <div class="stats-grid">
                                <div class="stats-grid-item">
                                    <div class="stat-label">Referee</div>
                                    <div class="stat-number">{{ $event->referee ?? 'TBA' }}</div>
                                </div>
                                <div class="stats-grid-item">
                                    <div class="stat-label">Venue</div>
                                    <div class="stat-number">{{ $event->venue ?? 'TBD' }}</div>
                                </div>
                                <div class="stats-grid-item">
                                    <div class="stat-label">Status</div>
                                    <div class="stat-number">{{ ucfirst($event->status) }}</div>
                                </div>
                                @if($event->match_minute)
                                <div class="stats-grid-item">
                                    <div class="stat-label">Minute</div>
                                    <div class="stat-number">{{ $event->match_minute }}</div>
                                </div>
                                @endif
                            </div>
                        </div>
                        
                        <!-- Half Time Score -->
                        @if($event->home_team_halftime_score !== null && $event->away_team_halftime_score !== null)
                        <div class="stats-card">
                            <h5 class="card-title">Half Time Score</h5>
                            <div class="text-center">
                                <div class="score-display" style="font-size: 2.5rem;">
                                    {{ $event->home_team_halftime_score }} - {{ $event->away_team_halftime_score }}
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                    
                    <div class="col-md-8">
                        <div class="stats-card">
                            <h5 class="card-title">Key Statistics</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <!-- Possession -->
                                    <div class="stat-bar-container">
                                        <div class="d-flex justify-content-between mb-2">
                                            <span class="fw-bold text-primary">{{ $possessionHome }}%</span>
                                            <span class="fw-bold">Possession</span>
                                            <span class="fw-bold text-danger">{{ $possessionAway }}%</span>
                                        </div>
                                        <div class="stat-bar">
                                            <div class="stat-bar-fill stat-bar-home" style="width: {{ $possessionHome }}%">
                                                <span class="stat-bar-label">{{ $possessionHome }}%</span>
                                            </div>
                                            <div class="stat-bar-fill stat-bar-away" style="width: {{ $possessionAway }}%; margin-left: -{{ $possessionHome }}%">
                                                <span class="stat-bar-label" style="right: 10px;">{{ $possessionAway }}%</span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Total Shots -->
                                    <div class="stat-bar-container">
                                        <div class="d-flex justify-content-between mb-2">
                                            <span class="fw-bold text-primary">{{ $shotsHome }}</span>
                                            <span class="fw-bold">Total Shots</span>
                                            <span class="fw-bold text-danger">{{ $shotsAway }}</span>
                                        </div>
                                        @php
                                            $totalShots = $shotsHome + $shotsAway;
                                            $homeShotPercent = $totalShots > 0 ? round(($shotsHome / $totalShots) * 100) : 50;
                                            $awayShotPercent = 100 - $homeShotPercent;
                                        @endphp
                                        <div class="stat-bar">
                                            <div class="stat-bar-fill stat-bar-home" style="width: {{ $homeShotPercent }}%">
                                                <span class="stat-bar-label">{{ $shotsHome }}</span>
                                            </div>
                                            <div class="stat-bar-fill stat-bar-away" style="width: {{ $awayShotPercent }}%; margin-left: -{{ $homeShotPercent }}%">
                                                <span class="stat-bar-label" style="right: 10px;">{{ $shotsAway }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Shots on Target -->
                                    <div class="stat-bar-container">
                                        <div class="d-flex justify-content-between mb-2">
                                            <span class="fw-bold text-primary">{{ $shotsOnTargetHome }}</span>
                                            <span class="fw-bold">Shots on Target</span>
                                            <span class="fw-bold text-danger">{{ $shotsOnTargetAway }}</span>
                                        </div>
                                        @php
                                            $totalShotsOnTarget = $shotsOnTargetHome + $shotsOnTargetAway;
                                            $homeShotOnTargetPercent = $totalShotsOnTarget > 0 ? round(($shotsOnTargetHome / $totalShotsOnTarget) * 100) : 50;
                                            $awayShotOnTargetPercent = 100 - $homeShotOnTargetPercent;
                                        @endphp
                                        <div class="stat-bar">
                                            <div class="stat-bar-fill stat-bar-home" style="width: {{ $homeShotOnTargetPercent }}%">
                                                <span class="stat-bar-label">{{ $shotsOnTargetHome }}</span>
                                            </div>
                                            <div class="stat-bar-fill stat-bar-away" style="width: {{ $awayShotOnTargetPercent }}%; margin-left: -{{ $homeShotOnTargetPercent }}%">
                                                <span class="stat-bar-label" style="right: 10px;">{{ $shotsOnTargetAway }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <!-- Quick Stats Grid -->
                                    <div class="stats-grid">
                                        <div class="stats-grid-item">
                                            <div class="stat-label">Corners</div>
                                            <div class="stat-comparison">
                                                <span class="text-primary fw-bold">{{ $cornersHome }}</span>
                                                <span class="text-muted">-</span>
                                                <span class="text-danger fw-bold">{{ $cornersAway }}</span>
                                            </div>
                                        </div>
                                        <div class="stats-grid-item">
                                            <div class="stat-label">Offsides</div>
                                            <div class="stat-comparison">
                                                <span class="text-primary fw-bold">{{ $offsidesHome }}</span>
                                                <span class="text-muted">-</span>
                                                <span class="text-danger fw-bold">{{ $offsidesAway }}</span>
                                            </div>
                                        </div>
                                        <div class="stats-grid-item">
                                            <div class="stat-label">Pass Accuracy</div>
                                            <div class="stat-comparison">
                                                <span class="text-primary fw-bold">{{ $passAccuracyHome }}%</span>
                                                <span class="text-muted">-</span>
                                                <span class="text-danger fw-bold">{{ $passAccuracyAway }}%</span>
                                            </div>
                                        </div>
                                        <div class="stats-grid-item">
                                            <div class="stat-label">Fouls</div>
                                            <div class="stat-comparison">
                                                <span class="text-primary fw-bold">{{ $foulsHome }}</span>
                                                <span class="text-muted">-</span>
                                                <span class="text-danger fw-bold">{{ $foulsAway }}</span>
                                            </div>
                                        </div>
                                        <div class="stats-grid-item">
                                            <div class="stat-label">Yellow Cards</div>
                                            <div class="stat-comparison">
                                                <span class="text-primary fw-bold">{{ $yellowCardsHome }}</span>
                                                <span class="text-muted">-</span>
                                                <span class="text-danger fw-bold">{{ $yellowCardsAway }}</span>
                                            </div>
                                        </div>
                                        <div class="stats-grid-item">
                                            <div class="stat-label">Saves</div>
                                            <div class="stat-comparison">
                                                <span class="text-primary fw-bold">{{ $savesHome }}</span>
                                                <span class="text-muted">-</span>
                                                <span class="text-danger fw-bold">{{ $savesAway }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Match Stats Chart -->
                <div class="stats-card">
                    <h5 class="card-title">Match Statistics Comparison</h5>
                    <div class="row">
                        <div class="col-md-12">
                            <canvas id="matchStatsChart" height="100"></canvas>
                        </div>
                    </div>
                </div>
                @endif
            </div>
            
            <!-- Possession Tab -->
            <div class="tab-pane fade" id="possession" role="tabpanel">
                @if(!$hasRealData)
                <div class="no-data">
                    <i class="bi bi-pie-chart"></i>
                    <h4>No Possession Data</h4>
                    <p>Possession statistics are not available for this match.</p>
                </div>
                @else
                <div class="row">
                    <div class="col-md-6">
                        <div class="stats-card">
                            <h5 class="card-title">Possession Timeline</h5>
                            <canvas id="possessionChart"></canvas>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="stats-card">
                            <h5 class="card-title">Passing Statistics</h5>
                            <div class="row">
                                <div class="col-6">
                                    <div class="text-center mb-4">
                                        <div class="stat-number text-primary">{{ $passesHome }}</div>
                                        <div class="stat-label">Total Passes</div>
                                        
                                        <div class="progress-stat mt-3">
                                            <div class="d-flex justify-content-between">
                                                <small>Accuracy</small>
                                                <small>{{ $passAccuracyHome }}%</small>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar bg-primary" style="width: {{ $passAccuracyHome }}%"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-6">
                                    <div class="text-center mb-4">
                                        <div class="stat-number text-danger">{{ $passesAway }}</div>
                                        <div class="stat-label">Total Passes</div>
                                        
                                        <div class="progress-stat mt-3">
                                            <div class="d-flex justify-content-between">
                                                <small>Accuracy</small>
                                                <small>{{ $passAccuracyAway }}%</small>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar bg-danger" style="width: {{ $passAccuracyAway }}%"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row mt-4">
                                <div class="col-6">
                                    <span class="stat-pill home">
                                        <i class="bi bi-check-circle-fill me-1"></i>
                                        {{ round($passesHome * ($passAccuracyHome / 100)) }} accurate passes
                                    </span>
                                </div>
                                <div class="col-6">
                                    <span class="stat-pill away">
                                        <i class="bi bi-check-circle-fill me-1"></i>
                                        {{ round($passesAway * ($passAccuracyAway / 100)) }} accurate passes
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
            </div>
            
            <!-- Attacking Tab -->
            <div class="tab-pane fade" id="attacking" role="tabpanel">
                @if(!$hasRealData)
                <div class="no-data">
                    <i class="bi bi-bullseye"></i>
                    <h4>No Attacking Data</h4>
                    <p>Attacking statistics are not available for this match.</p>
                </div>
                @else
                <div class="row">
                    <div class="col-md-6">
                        <div class="stats-card">
                            <h5 class="card-title">Shots Analysis</h5>
                            <div class="row mb-4">
                                <div class="col-6">
                                    <div class="text-center">
                                        <div class="stat-number text-primary">{{ $shotsHome }}</div>
                                        <div class="stat-label">Total Shots</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="text-center">
                                        <div class="stat-number text-danger">{{ $shotsAway }}</div>
                                        <div class="stat-label">Total Shots</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-6">
                                    <div class="progress-stat">
                                        <div class="d-flex justify-content-between">
                                            <small>On Target</small>
                                            <small>{{ $shotsOnTargetHome }}</small>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar bg-success" style="width: {{ $shotsOnTargetPercentHome }}%"></div>
                                        </div>
                                    </div>
                                    
                                    <div class="progress-stat">
                                        <div class="d-flex justify-content-between">
                                            <small>Off Target</small>
                                            <small>{{ $shotsHome - $shotsOnTargetHome }}</small>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar bg-warning" style="width: {{ 100 - $shotsOnTargetPercentHome }}%"></div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-6">
                                    <div class="progress-stat">
                                        <div class="d-flex justify-content-between">
                                            <small>On Target</small>
                                            <small>{{ $shotsOnTargetAway }}</small>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar bg-success" style="width: {{ $shotsOnTargetPercentAway }}%"></div>
                                        </div>
                                    </div>
                                    
                                    <div class="progress-stat">
                                        <div class="d-flex justify-content-between">
                                            <small>Off Target</small>
                                            <small>{{ $shotsAway - $shotsOnTargetAway }}</small>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar bg-warning" style="width: {{ 100 - $shotsOnTargetPercentAway }}%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="stats-card">
                            <h5 class="card-title">Attacking Distribution</h5>
                            <div class="text-center">
                                <canvas id="shotDistributionChart" style="max-height: 300px;"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Corners and Offsides -->
                <div class="row mt-3">
                    <div class="col-md-6">
                        <div class="stats-card">
                            <h5 class="card-title">Corners</h5>
                            <div class="stat-bar-container">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="fw-bold text-primary">{{ $cornersHome }}</span>
                                    <span class="fw-bold">Corners</span>
                                    <span class="fw-bold text-danger">{{ $cornersAway }}</span>
                                </div>
                                @php
                                    $totalCorners = $cornersHome + $cornersAway;
                                    $homeCornerPercent = $totalCorners > 0 ? round(($cornersHome / $totalCorners) * 100) : 50;
                                    $awayCornerPercent = 100 - $homeCornerPercent;
                                @endphp
                                <div class="stat-bar">
                                    <div class="stat-bar-fill stat-bar-home" style="width: {{ $homeCornerPercent }}%">
                                        <span class="stat-bar-label">{{ $cornersHome }}</span>
                                    </div>
                                    <div class="stat-bar-fill stat-bar-away" style="width: {{ $awayCornerPercent }}%; margin-left: -{{ $homeCornerPercent }}%">
                                        <span class="stat-bar-label" style="right: 10px;">{{ $cornersAway }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="stats-card">
                            <h5 class="card-title">Offsides</h5>
                            <div class="stat-bar-container">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="fw-bold text-primary">{{ $offsidesHome }}</span>
                                    <span class="fw-bold">Offsides</span>
                                    <span class="fw-bold text-danger">{{ $offsidesAway }}</span>
                                </div>
                                @php
                                    $totalOffsides = $offsidesHome + $offsidesAway;
                                    $homeOffsidePercent = $totalOffsides > 0 ? round(($offsidesHome / $totalOffsides) * 100) : 50;
                                    $awayOffsidePercent = 100 - $homeOffsidePercent;
                                @endphp
                                <div class="stat-bar">
                                    <div class="stat-bar-fill stat-bar-home" style="width: {{ $homeOffsidePercent }}%">
                                        <span class="stat-bar-label">{{ $offsidesHome }}</span>
                                    </div>
                                    <div class="stat-bar-fill stat-bar-away" style="width: {{ $awayOffsidePercent }}%; margin-left: -{{ $homeOffsidePercent }}%">
                                        <span class="stat-bar-label" style="right: 10px;">{{ $offsidesAway }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
            </div>
            
            <!-- Defensive Tab -->
            <div class="tab-pane fade" id="defensive" role="tabpanel">
                @if(!$hasRealData)
                <div class="no-data">
                    <i class="bi bi-shield-check"></i>
                    <h4>No Defensive Data</h4>
                    <p>Defensive statistics are not available for this match.</p>
                </div>
                @else
                <div class="row">
                    <div class="col-md-6">
                        <div class="stats-card">
                            <h5 class="card-title">Defensive Actions</h5>
                            <div class="row">
                                <div class="col-6">
                                    <div class="text-center mb-4">
                                        <div class="stat-number text-primary">{{ $savesHome }}</div>
                                        <div class="stat-label">Saves (Home)</div>
                                    </div>
                                    
                                    <div class="progress-stat">
                                        <div class="d-flex justify-content-between">
                                            <small>Success Rate</small>
                                            <small>{{ $shotsOnTargetAway > 0 ? round(($savesHome / $shotsOnTargetAway) * 100) : 0 }}%</small>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar bg-success" style="width: {{ $shotsOnTargetAway > 0 ? min(100, ($savesHome / $shotsOnTargetAway) * 100) : 0 }}%"></div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-6">
                                    <div class="text-center mb-4">
                                        <div class="stat-number text-danger">{{ $savesAway }}</div>
                                        <div class="stat-label">Saves (Away)</div>
                                    </div>
                                    
                                    <div class="progress-stat">
                                        <div class="d-flex justify-content-between">
                                            <small>Success Rate</small>
                                            <small>{{ $shotsOnTargetHome > 0 ? round(($savesAway / $shotsOnTargetHome) * 100) : 0 }}%</small>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar bg-success" style="width: {{ $shotsOnTargetHome > 0 ? min(100, ($savesAway / $shotsOnTargetHome) * 100) : 0 }}%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="stats-card">
                            <h5 class="card-title">Disciplinary Record</h5>
                            <div class="row">
                                <div class="col-6">
                                    <div class="text-center">
                                        <div class="stat-number text-warning">{{ $yellowCardsHome }}</div>
                                        <div class="stat-label">Yellow Cards</div>
                                    </div>
                                    
                                    <div class="mt-4">
                                        <div class="stat-number text-danger">{{ $redCardsHome }}</div>
                                        <div class="stat-label">Red Cards</div>
                                    </div>
                                    
                                    <div class="mt-4">
                                        <div class="stat-number">{{ $foulsHome }}</div>
                                        <div class="stat-label">Total Fouls</div>
                                    </div>
                                </div>
                                
                                <div class="col-6">
                                    <div class="text-center">
                                        <div class="stat-number text-warning">{{ $yellowCardsAway }}</div>
                                        <div class="stat-label">Yellow Cards</div>
                                    </div>
                                    
                                    <div class="mt-4">
                                        <div class="stat-number text-danger">{{ $redCardsAway }}</div>
                                        <div class="stat-label">Red Cards</div>
                                    </div>
                                    
                                    <div class="mt-4">
                                        <div class="stat-number">{{ $foulsAway }}</div>
                                        <div class="stat-label">Total Fouls</div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Fouls Comparison -->
                            <div class="mt-4">
                                <div class="progress-stat">
                                    <div class="d-flex justify-content-between">
                                        <small>Fouls (Home)</small>
                                        <small>{{ $foulsHome }}</small>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar bg-primary" style="width: {{ min(100, ($foulsHome / max(1, $foulsHome + $foulsAway)) * 100) }}%"></div>
                                    </div>
                                </div>
                                
                                <div class="progress-stat">
                                    <div class="d-flex justify-content-between">
                                        <small>Fouls (Away)</small>
                                        <small>{{ $foulsAway }}</small>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar bg-danger" style="width: {{ min(100, ($foulsAway / max(1, $foulsHome + $foulsAway)) * 100) }}%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
            </div>
            
            <!-- Timeline Tab -->
            <div class="tab-pane fade" id="timeline" role="tabpanel">
                <div class="stats-card">
                    <h5 class="card-title">Match Timeline</h5>
                    @if(empty($matchTimeline))
                    <div class="no-data" style="padding: 2rem;">
                        <i class="bi bi-clock-history"></i>
                        <h5>No Timeline Data</h5>
                        <p>Match events timeline is not available for this match.</p>
                    </div>
                    @else
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">
                                <i class="bi bi-house-door-fill me-2"></i> 
                                {{ $event->homeTeam->short_name ?? 'HOME' }} Events
                            </h6>
                            @foreach(array_filter($matchTimeline, function($e) { return isset($e['team']) && $e['team'] == 'home'; }) as $eventItem)
                                <div class="timeline-event {{ $eventItem['type'] ?? 'unknown' }}">
                                    <div class="event-icon {{ $eventItem['type'] ?? 'unknown' }}">
                                        @if(($eventItem['type'] ?? '') == 'goal')
                                            <i class="bi bi-soccer"></i>
                                        @elseif(($eventItem['type'] ?? '') == 'yellow_card')
                                            <i class="bi bi-square-fill"></i>
                                        @elseif(($eventItem['type'] ?? '') == 'red_card')
                                            <i class="bi bi-square-fill"></i>
                                        @elseif(($eventItem['type'] ?? '') == 'substitution')
                                            <i class="bi bi-arrow-left-right"></i>
                                        @else
                                            <i class="bi bi-info-circle"></i>
                                        @endif
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="fw-bold">{{ $eventItem['time'] ?? '?' }}'</div>
                                        <div class="text-muted">
                                            @if(($eventItem['type'] ?? '') == 'goal')
                                                Goal! {{ $eventItem['player'] ?? 'Unknown Player' }}
                                                @if(isset($eventItem['assist']))
                                                    <br><small>Assist: {{ $eventItem['assist'] }}</small>
                                                @endif
                                            @elseif(($eventItem['type'] ?? '') == 'yellow_card')
                                                Yellow card for {{ $eventItem['player'] ?? 'Unknown Player' }}
                                            @elseif(($eventItem['type'] ?? '') == 'red_card')
                                                Red card for {{ $eventItem['player'] ?? 'Unknown Player' }}
                                            @elseif(($eventItem['type'] ?? '') == 'substitution')
                                                Substitution: {{ $eventItem['player'] ?? 'In' }} ↔ {{ $eventItem['assist'] ?? 'Out' }}
                                            @else
                                                {{ $eventItem['detail'] ?? 'Event' }}
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        
                        <div class="col-md-6">
                            <h6 class="text-danger mb-3">
                                <i class="bi bi-airplane-fill me-2"></i> 
                                {{ $event->awayTeam->short_name ?? 'AWAY' }} Events
                            </h6>
                            @foreach(array_filter($matchTimeline, function($e) { return isset($e['team']) && $e['team'] == 'away'; }) as $eventItem)
                                <div class="timeline-event {{ $eventItem['type'] ?? 'unknown' }}">
                                    <div class="event-icon {{ $eventItem['type'] ?? 'unknown' }}">
                                        @if(($eventItem['type'] ?? '') == 'goal')
                                            <i class="bi bi-soccer"></i>
                                        @elseif(($eventItem['type'] ?? '') == 'yellow_card')
                                            <i class="bi bi-square-fill"></i>
                                        @elseif(($eventItem['type'] ?? '') == 'red_card')
                                            <i class="bi bi-square-fill"></i>
                                        @elseif(($eventItem['type'] ?? '') == 'substitution')
                                            <i class="bi bi-arrow-left-right"></i>
                                        @else
                                            <i class="bi bi-info-circle"></i>
                                        @endif
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="fw-bold">{{ $eventItem['time'] ?? '?' }}'</div>
                                        <div class="text-muted">
                                            @if(($eventItem['type'] ?? '') == 'goal')
                                                Goal! {{ $eventItem['player'] ?? 'Unknown Player' }}
                                                @if(isset($eventItem['assist']))
                                                    <br><small>Assist: {{ $eventItem['assist'] }}</small>
                                                @endif
                                            @elseif(($eventItem['type'] ?? '') == 'yellow_card')
                                                Yellow card for {{ $eventItem['player'] ?? 'Unknown Player' }}
                                            @elseif(($eventItem['type'] ?? '') == 'red_card')
                                                Red card for {{ $eventItem['player'] ?? 'Unknown Player' }}
                                            @elseif(($eventItem['type'] ?? '') == 'substitution')
                                                Substitution: {{ $eventItem['player'] ?? 'In' }} ↔ {{ $eventItem['assist'] ?? 'Out' }}
                                            @else
                                                {{ $eventItem['detail'] ?? 'Event' }}
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
            </div>
            
            <!-- Events Tab -->
            @if($hasEvents)
            <div class="tab-pane fade" id="events" role="tabpanel">
                <div class="stats-card">
                    <h5 class="card-title">Match Events Detail</h5>
                    @if(empty($matchEvents))
                    <div class="no-data" style="padding: 2rem;">
                        <i class="bi bi-calendar-event"></i>
                        <h5>No Event Details</h5>
                        <p>Detailed match events are not available.</p>
                    </div>
                    @else
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Minute</th>
                                    <th>Type</th>
                                    <th>Team</th>
                                    <th>Player</th>
                                    <th>Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($matchEvents as $eventItem)
                                <tr>
                                    <td>{{ $eventItem['time'] ?? '?' }}'</td>
                                    <td>
                                        <span class="badge bg-{{ 
                                            ($eventItem['type'] ?? '') == 'goal' ? 'success' : 
                                            (($eventItem['type'] ?? '') == 'yellow_card' ? 'warning' : 
                                            (($eventItem['type'] ?? '') == 'red_card' ? 'danger' : 
                                            (($eventItem['type'] ?? '') == 'substitution' ? 'info' : 'secondary')))
                                        }}">
                                            {{ ucfirst(str_replace('_', ' ', $eventItem['type'] ?? 'unknown')) }}
                                        </span>
                                    </td>
                                    <td>{{ $eventItem['team'] ?? 'Unknown' }}</td>
                                    <td>{{ $eventItem['player'] ?? 'Unknown' }}</td>
                                    <td>
                                        @if(($eventItem['type'] ?? '') == 'goal' && isset($eventItem['assist']))
                                            <small>Assist: {{ $eventItem['assist'] }}</small>
                                        @elseif(($eventItem['type'] ?? '') == 'substitution' && isset($eventItem['assist']))
                                            <small>In: {{ $eventItem['player'] }}, Out: {{ $eventItem['assist'] }}</small>
                                        @else
                                            {{ $eventItem['detail'] ?? '' }}
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        @if($hasRealData)
        // Match Statistics Comparison Chart
        const matchStatsCtx = document.getElementById('matchStatsChart').getContext('2d');
        const matchStatsChart = new Chart(matchStatsCtx, {
            type: 'bar',
            data: {
                labels: ['Shots', 'Shots on Target', 'Corners', 'Fouls', 'Yellow Cards', 'Offsides', 'Saves'],
                datasets: [
                    {
                        label: '{{ $event->homeTeam->short_name ?? "HOME" }}',
                        data: [
                            {{ $shotsHome }},
                            {{ $shotsOnTargetHome }},
                            {{ $cornersHome }},
                            {{ $foulsHome }},
                            {{ $yellowCardsHome }},
                            {{ $offsidesHome }},
                            {{ $savesHome }}
                        ],
                        backgroundColor: 'rgba(26, 115, 232, 0.8)',
                        borderColor: '#1a73e8',
                        borderWidth: 1
                    },
                    {
                        label: '{{ $event->awayTeam->short_name ?? "AWAY" }}',
                        data: [
                            {{ $shotsAway }},
                            {{ $shotsOnTargetAway }},
                            {{ $cornersAway }},
                            {{ $foulsAway }},
                            {{ $yellowCardsAway }},
                            {{ $offsidesAway }},
                            {{ $savesAway }}
                        ],
                        backgroundColor: 'rgba(234, 67, 53, 0.8)',
                        borderColor: '#ea4335',
                        borderWidth: 1
                    }
                ]
            },
            options: {
                responsive: true,
                scales: {
                    x: {
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                    }
                }
            }
        });
        
        // Possession Chart
        const possessionCtx = document.getElementById('possessionChart').getContext('2d');
        const possessionChart = new Chart(possessionCtx, {
            type: 'line',
            data: {
                labels: {!! json_encode($possessionData['labels']) !!},
                datasets: [{
                    label: '{{ $event->homeTeam->short_name ?? "HOME" }}',
                    data: {!! json_encode($possessionData['home']) !!},
                    borderColor: '#1a73e8',
                    backgroundColor: 'rgba(26, 115, 232, 0.1)',
                    tension: 0.4,
                    fill: true
                }, {
                    label: '{{ $event->awayTeam->short_name ?? "AWAY" }}',
                    data: {!! json_encode($possessionData['away']) !!},
                    borderColor: '#ea4335',
                    backgroundColor: 'rgba(234, 67, 53, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + context.parsed.y + '%';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            callback: function(value) {
                                return value + '%';
                            }
                        }
                    }
                }
            }
        });
        
        // Shot Distribution Chart
        const shotDistributionCtx = document.getElementById('shotDistributionChart').getContext('2d');
        const shotDistributionChart = new Chart(shotDistributionCtx, {
            type: 'doughnut',
            data: {
                labels: ['On Target (Home)', 'Off Target (Home)', 'On Target (Away)', 'Off Target (Away)'],
                datasets: [{
                    data: [
                        {{ $shotsOnTargetHome }},
                        {{ $shotsHome - $shotsOnTargetHome }},
                        {{ $shotsOnTargetAway }},
                        {{ $shotsAway - $shotsOnTargetAway }}
                    ],
                    backgroundColor: [
                        '#34a853',
                        '#fbbc05',
                        '#ea4335',
                        '#ff6b6b'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = Math.round((value / total) * 100);
                                return `${label}: ${value} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
        @endif
        
        // Tab functionality
        document.querySelectorAll('button[data-bs-toggle="tab"]').forEach(tab => {
            tab.addEventListener('shown.bs.tab', function (event) {
                // Redraw charts on tab switch
                if (event.target.id === 'possession-tab' && typeof possessionChart !== 'undefined') {
                    possessionChart.resize();
                }
                if (event.target.id === 'attacking-tab' && typeof shotDistributionChart !== 'undefined') {
                    shotDistributionChart.resize();
                }
            });
        });
        
        // Auto-refresh for live matches
        @if($event->status == 'live')
        let refreshCount = 0;
        const maxRefreshAttempts = 30; // 15 minutes at 30 second intervals
        
        function refreshLiveData() {
            if (refreshCount >= maxRefreshAttempts) {
                console.log('Stopping live updates after maximum attempts');
                return;
            }
            
            fetch(window.location.href)
                .then(response => {
                    if (!response.ok) throw new Error('Network response was not ok');
                    return response.text();
                })
                .then(html => {
                    // Simple notification for live updates
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    
                    // Check if score changed
                    const newScore = doc.querySelector('.score-display')?.textContent.trim();
                    const currentScore = document.querySelector('.score-display')?.textContent.trim();
                    
                    if (newScore && newScore !== currentScore) {
                        // Show update notification
                        showLiveUpdateNotification('Score updated: ' + newScore);
                        
                        // Update the score display
                        document.querySelector('.score-display').textContent = newScore;
                        
                        // Update match minute if available
                        const newMinute = doc.querySelector('.match-status')?.textContent.trim();
                        if (newMinute) {
                            document.querySelector('.match-status').textContent = newMinute;
                        }
                    }
                    
                    refreshCount++;
                    
                    // Schedule next refresh if still live
                    if (refreshCount < maxRefreshAttempts) {
                        setTimeout(refreshLiveData, 30000); // Every 30 seconds
                    }
                })
                .catch(error => {
                    console.error('Live update error:', error);
                    refreshCount++;
                    if (refreshCount < maxRefreshAttempts) {
                        setTimeout(refreshLiveData, 60000); // Retry after 1 minute on error
                    }
                });
        }
        
        function showLiveUpdateNotification(message) {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = 'position-fixed bottom-0 end-0 m-3 p-3 bg-success text-white rounded shadow-lg';
            notification.style.zIndex = '1060';
            notification.innerHTML = `
                <div class="d-flex align-items-center">
                    <i class="bi bi-bell-fill me-2"></i>
                    <div>${message}</div>
                    <button type="button" class="btn-close btn-close-white ms-3" onclick="this.parentElement.parentElement.remove()"></button>
                </div>
            `;
            
            document.body.appendChild(notification);
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 5000);
        }
        
        // Start live updates after 10 seconds
        setTimeout(refreshLiveData, 10000);
        @endif
    </script>
</body>
</html>
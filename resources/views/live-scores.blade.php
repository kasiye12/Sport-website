@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-danger text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">
                            <i class="fas fa-fire me-2"></i>Live Football Scores
                        </h4>
                        <div class="d-flex align-items-center gap-2">
                            <span id="live-update-timestamp" class="text-white-50 me-3"></span>
                            <button id="refresh-live-scores" class="btn btn-sm btn-light">
                                <i class="fas fa-sync-alt me-1"></i>Refresh
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div id="live-scores-container" class="live-scores-container">
                        <!-- Scores will be loaded here dynamically -->
                        <div class="live-scores-loading">
                            <div class="spinner-live"></div>
                            <p class="mt-2 text-muted">Loading live scores...</p>
                        </div>
                    </div>
                </div>
                <div class="card-footer text-muted py-2">
                    <small>
                        <i class="fas fa-info-circle me-1"></i>
                        Live scores update every 10-15 seconds. Data provided by Football-Data.org
                    </small>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Recent Finished Matches</h5>
                </div>
                <div class="card-body">
                    <div id="recent-matches">
                        <!-- Recent matches will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Upcoming Matches</h5>
                </div>
                <div class="card-body">
                    <div id="upcoming-matches">
                        <!-- Upcoming matches will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('styles')
<link rel="stylesheet" href="{{ asset('css/live-scores.css') }}">
@endsection

@section('scripts')
<script src="{{ asset('js/live-scores.js') }}"></script>
<script>
    // Additional functions for match details
    function showMatchDetails(matchId) {
        // Implement match details modal or page
        window.location.href = `/matches/${matchId}`;
    }
    
    // Fetch recent and upcoming matches
    async function loadAdditionalMatches() {
        try {
            const [recentResponse, upcomingResponse] = await Promise.all([
                fetch('/api/matches/recent'),
                fetch('/api/matches/upcoming')
            ]);
            
            if (recentResponse.ok) {
                const recent = await recentResponse.json();
                document.getElementById('recent-matches').innerHTML = 
                    recent.map(match => createMatchRow(match)).join('');
            }
            
            if (upcomingResponse.ok) {
                const upcoming = await upcomingResponse.json();
                document.getElementById('upcoming-matches').innerHTML = 
                    upcoming.map(match => createMatchRow(match)).join('');
            }
        } catch (error) {
            console.error('Failed to load additional matches:', error);
        }
    }
    
    function createMatchRow(match) {
        return `
            <div class="match-row">
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <div>
                        <strong>${match.home_team}</strong> vs <strong>${match.away_team}</strong>
                    </div>
                    <div>
                        ${match.home_score !== null ? match.home_score : '-'} - ${match.away_score !== null ? match.away_score : '-'}
                    </div>
                </div>
            </div>
        `;
    }
    
    // Load additional matches when page loads
    document.addEventListener('DOMContentLoaded', loadAdditionalMatches);
</script>
@endsection
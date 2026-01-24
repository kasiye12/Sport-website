<div id="live-scores-container" class="live-scores-container">
    <div class="card">
        <div class="card-header bg-danger text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="fas fa-fire me-2"></i>Live Football Scores
                <span id="live-badge" class="badge bg-light text-danger ms-2">0 LIVE</span>
            </h5>
            <div>
                <small id="last-updated" class="text-white-50 me-3">Last updated: --:--:--</small>
                <button id="refresh-live-btn" class="btn btn-sm btn-light" title="Refresh">
                    <i class="fas fa-sync-alt"></i>
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <div id="live-matches-list" class="live-matches-list">
                <!-- Matches will be loaded here -->
                <div class="text-center py-5">
                    <div class="spinner-border text-danger" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-3 text-muted">Loading live scores...</p>
                </div>
            </div>
        </div>
        <div class="card-footer text-muted py-2">
            <small>
                <i class="fas fa-info-circle me-1"></i>
                Live scores update every 30 seconds
            </small>
        </div>
    </div>
</div>

@push('styles')
<style>
.live-scores-container {
    margin-bottom: 20px;
}

.live-matches-list {
    min-height: 100px;
    max-height: 500px;
    overflow-y: auto;
}

.live-match-item {
    padding: 15px;
    border-bottom: 1px solid #eee;
    transition: background-color 0.3s;
}

.live-match-item:hover {
    background-color: #f8f9fa;
}

.live-match-item.live {
    border-left: 4px solid #dc3545;
    background-color: #fff5f5;
}

.match-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.match-status {
    font-size: 0.8rem;
    font-weight: 600;
    padding: 3px 10px;
    border-radius: 12px;
}

.status-live {
    background-color: #dc3545;
    color: white;
}

.status-finished {
    background-color: #28a745;
    color: white;
}

.status-scheduled {
    background-color: #6c757d;
    color: white;
}

.match-time {
    font-size: 0.8rem;
    color: #6c757d;
}

.match-teams {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
}

.team {
    flex: 1;
    display: flex;
    align-items: center;
}

.team-home {
    justify-content: flex-start;
}

.team-away {
    justify-content: flex-end;
}

.team-name {
    font-weight: 600;
    margin: 0 10px;
}

.team-logo {
    width: 24px;
    height: 24px;
    object-fit: contain;
}

.match-score {
    font-size: 1.5rem;
    font-weight: 700;
    margin: 0 15px;
    min-width: 60px;
    text-align: center;
}

.score-live {
    color: #dc3545;
}

.match-minute {
    font-size: 0.8rem;
    font-weight: 600;
    color: #dc3545;
    background: rgba(220, 53, 69, 0.1);
    padding: 2px 8px;
    border-radius: 10px;
    margin-left: 10px;
}

.match-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.8rem;
    color: #6c757d;
}

.league-info {
    display: flex;
    align-items: center;
}

.league-logo {
    width: 16px;
    height: 16px;
    margin-right: 5px;
}

.no-matches {
    text-align: center;
    padding: 40px 20px;
    color: #6c757d;
}

.no-matches i {
    font-size: 3rem;
    margin-bottom: 15px;
    opacity: 0.5;
}

.pulse {
    animation: pulse 1.5s infinite;
    display: inline-block;
    margin-right: 5px;
}

@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.5; }
    100% { opacity: 1; }
}

.score-updated {
    animation: scoreUpdate 1s ease;
}

@keyframes scoreUpdate {
    0% { transform: scale(1); }
    50% { transform: scale(1.2); }
    100% { transform: scale(1); }
}
</style>
@endpush

@push('scripts')
<script>
class LiveScoresUpdater {
    constructor() {
        this.container = document.getElementById('live-matches-list');
        this.badge = document.getElementById('live-badge');
        this.lastUpdated = document.getElementById('last-updated');
        this.refreshBtn = document.getElementById('refresh-live-btn');
        this.updateInterval = null;
        this.isUpdating = false;
        this.lastData = null;
        
        this.init();
    }
    
    init() {
        this.loadLiveScores();
        
        // Set up auto-refresh every 30 seconds
        this.updateInterval = setInterval(() => {
            this.loadLiveScores();
        }, 30000);
        
        // Manual refresh button
        if (this.refreshBtn) {
            this.refreshBtn.addEventListener('click', () => {
                this.forceRefresh();
            });
        }
        
        // Update last updated time every second
        setInterval(() => {
            this.updateTimestamp();
        }, 1000);
    }
    
    async loadLiveScores() {
        if (this.isUpdating) return;
        
        this.isUpdating = true;
        
        try {
            const response = await fetch('/api/live-scores');
            const data = await response.json();
            
            if (data.success) {
                this.renderMatches(data.live_matches);
                this.updateBadge(data.live_matches.length);
                this.lastData = data;
                
                // Store last update time
                if (data.last_update) {
                    localStorage.setItem('lastLiveUpdate', data.last_update);
                }
            } else {
                this.showError('Failed to load live scores');
            }
        } catch (error) {
            console.error('Error loading live scores:', error);
            this.showError('Connection error');
        } finally {
            this.isUpdating = false;
        }
    }
    
    renderMatches(matches) {
        if (!this.container) return;
        
        if (!matches || matches.length === 0) {
            this.container.innerHTML = `
                <div class="no-matches">
                    <i class="fas fa-futbol"></i>
                    <p class="mb-0">No live matches at the moment</p>
                    <small>Check back later for live action</small>
                </div>
            `;
            return;
        }
        
        let html = '';
        
        matches.forEach(match => {
            const isLive = match.is_live;
            const statusClass = `status-${match.status}`;
            const statusText = this.getStatusText(match.status, match.minute);
            
            const homeLogo = match.home_team.logo ? 
                `<img src="${match.home_team.logo}" alt="${match.home_team.name}" class="team-logo">` : 
                '<i class="fas fa-users text-muted"></i>';
            
            const awayLogo = match.away_team.logo ? 
                `<img src="${match.away_team.logo}" alt="${match.away_team.name}" class="team-logo">` : 
                '<i class="fas fa-users text-muted"></i>';
            
            const leagueLogo = match.league.logo ? 
                `<img src="${match.league.logo}" alt="${match.league.name}" class="league-logo">` : '';
            
            const matchTime = new Date(match.event_date).toLocaleTimeString([], { 
                hour: '2-digit', 
                minute: '2-digit' 
            });
            
            html += `
                <div class="live-match-item ${isLive ? 'live' : ''}">
                    <div class="match-header">
                        <span class="match-status ${statusClass}">
                            ${isLive ? '<span class="pulse">●</span>' : ''}
                            ${statusText}
                        </span>
                        <span class="match-time">${matchTime}</span>
                    </div>
                    
                    <div class="match-teams">
                        <div class="team team-home">
                            ${homeLogo}
                            <span class="team-name">${match.home_team.short_name || match.home_team.name}</span>
                        </div>
                        
                        <div class="match-score ${isLive ? 'score-live' : ''}">
                            ${match.home_score !== null ? match.home_score : '-'}
                            :
                            ${match.away_score !== null ? match.away_score : '-'}
                            ${isLive && match.minute ? 
                                `<span class="match-minute">${match.minute}</span>` : ''}
                        </div>
                        
                        <div class="team team-away">
                            <span class="team-name">${match.away_team.short_name || match.away_team.name}</span>
                            ${awayLogo}
                        </div>
                    </div>
                    
                    <div class="match-footer">
                        <div class="league-info">
                            ${leagueLogo}
                            <span>${match.league.name}</span>
                            ${match.league.country ? `<small class="ms-2">(${match.league.country})</small>` : ''}
                        </div>
                        <div>
                            <small>${match.venue || 'Stadium'}</small>
                        </div>
                    </div>
                </div>
            `;
        });
        
        this.container.innerHTML = html;
        
        // Add animation to scores if they changed
        if (this.lastData) {
            this.animateScoreChanges();
        }
    }
    
    animateScoreChanges() {
        // Implement score change animation if needed
        const scores = this.container.querySelectorAll('.match-score');
        scores.forEach(score => {
            score.classList.add('score-updated');
            setTimeout(() => {
                score.classList.remove('score-updated');
            }, 1000);
        });
    }
    
    updateBadge(liveCount) {
        if (!this.badge) return;
        
        this.badge.textContent = `${liveCount} LIVE`;
        
        if (liveCount > 0) {
            this.badge.classList.add('pulse');
        } else {
            this.badge.classList.remove('pulse');
        }
    }
    
    updateTimestamp() {
        if (!this.lastUpdated) return;
        
        const lastUpdate = localStorage.getItem('lastLiveUpdate');
        if (lastUpdate) {
            const updateTime = new Date(lastUpdate);
            const now = new Date();
            const diff = Math.floor((now - updateTime) / 1000);
            
            if (diff < 60) {
                this.lastUpdated.textContent = `Updated: ${diff}s ago`;
            } else if (diff < 3600) {
                this.lastUpdated.textContent = `Updated: ${Math.floor(diff / 60)}m ago`;
            } else {
                this.lastUpdated.textContent = `Updated: ${updateTime.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`;
            }
        } else {
            this.lastUpdated.textContent = 'Updated: Never';
        }
    }
    
    getStatusText(status, minute) {
        switch(status) {
            case 'live':
                return minute ? `LIVE ${minute}` : 'LIVE';
            case 'finished':
                return 'FT';
            case 'scheduled':
                return 'UPCOMING';
            case 'postponed':
                return 'POSTPONED';
            default:
                return status.toUpperCase();
        }
    }
    
    showError(message) {
        if (!this.container) return;
        
        this.container.innerHTML = `
            <div class="alert alert-warning m-3">
                <i class="fas fa-exclamation-triangle me-2"></i>
                ${message}
            </div>
        `;
    }
    
    forceRefresh() {
        if (this.refreshBtn) {
            this.refreshBtn.classList.add('fa-spin');
            setTimeout(() => {
                this.refreshBtn.classList.remove('fa-spin');
            }, 1000);
        }
        
        this.loadLiveScores();
    }
    
    destroy() {
        if (this.updateInterval) {
            clearInterval(this.updateInterval);
        }
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    window.liveScoresUpdater = new LiveScoresUpdater();
});
</script>
@endpush
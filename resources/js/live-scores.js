class LiveScoreUpdater {
    constructor() {
        this.eventSource = null;
        this.updateInterval = null;
        this.isPolling = false;
        this.lastUpdate = null;
        this.containerId = 'live-scores-container';
        this.retryCount = 0;
        this.maxRetries = 5;
    }

    // Method 1: Server-Sent Events (Real-time)
    startSSE() {
        if (typeof EventSource === 'undefined') {
            console.warn('SSE not supported, falling back to polling');
            this.startPolling();
            return;
        }

        try {
            if (this.eventSource) {
                this.eventSource.close();
            }

            this.eventSource = new EventSource('/live-scores/stream');
            
            this.eventSource.onmessage = (event) => {
                this.retryCount = 0; // Reset retry on successful message
                const data = JSON.parse(event.data);
                this.updateUI(data.live_matches);
                this.lastUpdate = new Date();
                this.updateTimestamp();
            };

            this.eventSource.onerror = (error) => {
                console.error('SSE Error:', error);
                this.retryCount++;
                
                if (this.retryCount >= this.maxRetries) {
                    this.eventSource.close();
                    console.log('Falling back to polling due to SSE errors');
                    this.startPolling();
                } else {
                    // Try to reconnect
                    setTimeout(() => {
                        if (this.eventSource.readyState === EventSource.CLOSED) {
                            this.startSSE();
                        }
                    }, 3000);
                }
            };

            this.eventSource.onopen = () => {
                console.log('Live scores SSE connection established');
                this.retryCount = 0;
            };

        } catch (error) {
            console.error('Failed to start SSE:', error);
            this.startPolling();
        }
    }

    // Method 2: Polling (Fallback)
    startPolling(interval = 15000) {
        if (this.isPolling) return;
        
        this.isPolling = true;
        console.log('Starting polling for live scores');
        
        // Initial fetch
        this.fetchLiveScores();
        
        // Set up interval
        this.updateInterval = setInterval(() => {
            this.fetchLiveScores();
        }, interval);
    }

    async fetchLiveScores() {
        try {
            const response = await fetch('/api/live-scores');
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            
            const data = await response.json();
            
            if (data.success) {
                this.updateUI(data.live_matches);
                this.lastUpdate = new Date(data.timestamp || new Date());
                this.updateTimestamp();
                this.retryCount = 0;
            }
        } catch (error) {
            console.error('Failed to fetch live scores:', error);
            this.retryCount++;
            
            // Show error in UI
            this.showError(`Update failed (${this.retryCount}/${this.maxRetries})`);
            
            if (this.retryCount >= this.maxRetries) {
                this.stopPolling();
                this.showError('Live scores temporarily unavailable');
            }
        }
    }

    updateUI(matches) {
        const container = document.getElementById(this.containerId);
        if (!container) return;
        
        if (!matches || matches.length === 0) {
            container.innerHTML = `
                <div class="no-live-matches">
                    <div class="text-center py-4">
                        <i class="fas fa-futbol fa-2x mb-3 text-muted"></i>
                        <p class="text-muted mb-0">No live matches at the moment</p>
                    </div>
                </div>
            `;
            return;
        }
        
        container.innerHTML = matches.map(match => this.createMatchCard(match)).join('');
        
        // Add CSS animation for score updates
        this.animateScoreUpdates();
    }

    createMatchCard(match) {
        const lastUpdated = new Date(match.last_updated);
        const minutesAgo = Math.floor((new Date() - lastUpdated) / 60000);
        
        return `
            <div class="live-match-card" data-match-id="${match.id}">
                <div class="match-header">
                    <span class="match-status ${match.status}">
                        <i class="fas fa-circle live-pulse"></i> LIVE
                        ${match.minute ? `<span class="match-minute">${match.minute}'</span>` : ''}
                    </span>
                    <span class="last-updated" title="Last updated: ${lastUpdated.toLocaleTimeString()}">
                        ${minutesAgo > 0 ? `${minutesAgo}m ago` : 'Just now'}
                    </span>
                </div>
                
                <div class="match-teams">
                    <div class="team home-team">
                        <span class="team-name">${this.escapeHtml(match.home_team)}</span>
                        <span class="team-score ${this.getScoreClass(match.home_score, match.away_score, 'home')}">
                            ${match.home_score !== null ? match.home_score : '-'}
                        </span>
                    </div>
                    
                    <div class="vs-separator">VS</div>
                    
                    <div class="team away-team">
                        <span class="team-name">${this.escapeHtml(match.away_team)}</span>
                        <span class="team-score ${this.getScoreClass(match.home_score, match.away_score, 'away')}">
                            ${match.away_score !== null ? match.away_score : '-'}
                        </span>
                    </div>
                </div>
                
                <div class="match-footer">
                    <span class="league-name">
                        <i class="fas fa-trophy"></i> ${this.escapeHtml(match.league)}
                    </span>
                    <button class="btn-match-details" onclick="showMatchDetails(${match.id})">
                        <i class="fas fa-chart-line"></i> Details
                    </button>
                </div>
            </div>
        `;
    }

    getScoreClass(homeScore, awayScore, team) {
        if (homeScore === null || awayScore === null) return '';
        
        if (homeScore > awayScore && team === 'home') return 'score-winning';
        if (awayScore > homeScore && team === 'away') return 'score-winning';
        if (homeScore === awayScore) return 'score-draw';
        
        return 'score-losing';
    }

    animateScoreUpdates() {
        // Highlight score changes
        document.querySelectorAll('.team-score').forEach(scoreElement => {
            scoreElement.classList.add('score-updated');
            setTimeout(() => {
                scoreElement.classList.remove('score-updated');
            }, 3000);
        });
    }

    updateTimestamp() {
        const timestampElement = document.getElementById('live-update-timestamp');
        if (timestampElement && this.lastUpdate) {
            timestampElement.textContent = `Last updated: ${this.lastUpdate.toLocaleTimeString()}`;
        }
    }

    showError(message) {
        const container = document.getElementById(this.containerId);
        if (container) {
            const errorDiv = document.createElement('div');
            errorDiv.className = 'live-scores-error';
            errorDiv.innerHTML = `
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            `;
            container.prepend(errorDiv);
        }
    }

    stopPolling() {
        if (this.updateInterval) {
            clearInterval(this.updateInterval);
            this.updateInterval = null;
            this.isPolling = false;
        }
        
        if (this.eventSource) {
            this.eventSource.close();
            this.eventSource = null;
        }
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Manual refresh
    async manualRefresh() {
        try {
            const response = await fetch('/api/refresh-live-scores', { method: 'POST' });
            const data = await response.json();
            
            if (data.success) {
                console.log('Manual refresh initiated:', data.message);
                // Show success notification
                this.showNotification('Live scores refresh started', 'success');
                
                // Wait 3 seconds then fetch updated scores
                setTimeout(() => this.fetchLiveScores(), 3000);
            }
        } catch (error) {
            console.error('Manual refresh failed:', error);
            this.showNotification('Refresh failed', 'error');
        }
    }

    showNotification(message, type = 'info') {
        // Implementation depends on your notification system
        // Example using Bootstrap toast
        const toast = document.createElement('div');
        toast.className = `toast align-items-center text-bg-${type} border-0`;
        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        `;
        
        const container = document.getElementById('notifications') || document.body;
        container.appendChild(toast);
        
        const bsToast = new bootstrap.Toast(toast);
        bsToast.show();
        
        // Remove after hide
        toast.addEventListener('hidden.bs.toast', () => {
            toast.remove();
        });
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    const liveScoreUpdater = new LiveScoreUpdater();
    window.liveScoreUpdater = liveScoreUpdater;
    
    // Start live updates
    liveScoreUpdater.startSSE();
    
    // Manual refresh button
    const refreshBtn = document.getElementById('refresh-live-scores');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', () => {
            liveScoreUpdater.manualRefresh();
        });
    }
    
    // Stop updates when page is hidden (to save resources)
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            liveScoreUpdater.stopPolling();
        } else {
            liveScoreUpdater.startSSE();
        }
    });
});
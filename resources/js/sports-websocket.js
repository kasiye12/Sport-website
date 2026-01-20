import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

const sportsEcho = new Echo({
    broadcaster: 'pusher',
    key: process.env.MIX_PUSHER_APP_KEY,
    cluster: process.env.MIX_PUSHER_APP_CLUSTER,
    forceTLS: true,
    enabledTransports: ['ws', 'wss']
});

// Subscribe to live scores channel
sportsEcho.channel('live-scores')
    .listen('.score.updated', (event) => {
        console.log('Score updated:', event);
        this.updateLiveScore(event);
    });

// Subscribe to league-specific updates
sportsEcho.private(`league-updates.${leagueId}`)
    .listen('.league.updated', (event) => {
        console.log('League updated:', event);
        this.refreshLeagueData(event.league_id);
    });

// Methods
const updateLiveScore = (event) => {
    const gameElement = document.querySelector(`[data-game-id="${event.id}"]`);
    
    if (gameElement) {
        // Update scores
        gameElement.querySelector('.home-score').textContent = event.home_score;
        gameElement.querySelector('.away-score').textContent = event.away_score;
        
        // Update status
        gameElement.querySelector('.game-status').textContent = 
            event.status === 'live' ? 'LIVE' : event.status;
        
        // Add animation
        gameElement.classList.add('score-updated');
        setTimeout(() => {
            gameElement.classList.remove('score-updated');
        }, 2000);
        
        // Update time
        if (event.time_elapsed) {
            gameElement.querySelector('.game-time').textContent = event.time_elapsed;
        }
    }
    
    // Show notification
    showNotification(`${event.home_team} ${event.home_score} - ${event.away_score} ${event.away_team}`);
};

const showNotification = (message) => {
    if ('Notification' in window && Notification.permission === 'granted') {
        new Notification('Score Updated!', {
            body: message,
            icon: '/favicon.ico'
        });
    }
    
    // Fallback browser notification
    const notification = document.createElement('div');
    notification.className = 'score-notification';
    notification.innerHTML = `
        <div class="notification-content">
            <span class="notification-icon">⚽</span>
            <span class="notification-text">${message}</span>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 5000);
};

// Request notification permission
if ('Notification' in window) {
    Notification.requestPermission();
}

export default sportsEcho;
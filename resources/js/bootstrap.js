import axios from 'axios';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';


window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'pusher',
    key: process.env.MIX_PUSHER_APP_KEY,
    cluster: process.env.MIX_PUSHER_APP_CLUSTER,
    forceTLS: true
});

// Listen for match updates
window.Echo.channel('matches')
    .listen('.match.updated', (data) => {
        console.log('Match updated:', data);
        
        // Update UI
        updateMatchUI(data);
    });

function updateMatchUI(match) {
    // Find the match element and update it
    const matchElement = document.querySelector(`.match[data-match-id="${match.id}"]`);
    
    if (matchElement) {
        // Update scores
        matchElement.querySelector('.home-score').textContent = match.home_score || '0';
        matchElement.querySelector('.away-score').textContent = match.away_score || '0';
        
        // Update status
        matchElement.querySelector('.match-status').textContent = match.status;
        
        // Add live indicator for live matches
        if (match.status === 'live') {
            matchElement.classList.add('live-match');
            matchElement.querySelector('.match-minute').textContent = match.minute || "'";
        }
    }
}
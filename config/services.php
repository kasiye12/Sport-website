<?php

return [
    // ... other services
    
    'sportsdataio' => [
        'key' => env('SPORTSDATAIO_API_KEY'),
    ],
    
    'football_data' => [
        'key' => env('FOOTBALL_DATA_API_KEY'),
        'base_uri' => 'https://api.football-data.org/v4/',
    ],
 
    
    'the_odds_api' => [
        'key' => env('THE_ODDS_API_KEY'),
    ],
];
<?php

namespace App\Helpers;

class SportsHelper
{
    /**
     * Get Font Awesome icon for sport type
     */
    public static function getLeagueIcon($sportType)
    {
        $icons = [
            'soccer' => 'futbol',
            'football' => 'football-ball',
            'basketball' => 'basketball-ball',
            'baseball' => 'baseball-ball',
            'hockey' => 'hockey-puck',
            'tennis' => 'tennis-ball',
            'cricket' => 'cricket',
            'rugby' => 'football-ball',
            'golf' => 'golf-ball',
            'volleyball' => 'volleyball-ball',
            'american-football' => 'football-ball',
        ];

        return $icons[strtolower($sportType)] ?? 'trophy';
    }

    /**
     * Format match status
     */
    public static function formatStatus($status)
    {
        $statuses = [
            'scheduled' => 'Upcoming',
            'live' => 'Live',
            'finished' => 'Final',
            'postponed' => 'Postponed',
            'cancelled' => 'Cancelled'
        ];

        return $statuses[$status] ?? $status;
    }

    /**
     * Get status color class
     */
    public static function getStatusColor($status)
    {
        $colors = [
            'scheduled' => 'bg-blue-100 text-blue-800',
            'live' => 'bg-red-100 text-red-800',
            'finished' => 'bg-green-100 text-green-800',
            'postponed' => 'bg-yellow-100 text-yellow-800',
            'cancelled' => 'bg-gray-100 text-gray-800'
        ];

        return $colors[$status] ?? 'bg-gray-100 text-gray-800';
    }

    /**
     * Format score display
     */
    public static function formatScore($homeScore, $awayScore, $status)
    {
        if ($status === 'scheduled') {
            return 'VS';
        }

        if ($homeScore === null || $awayScore === null) {
            return 'TBD';
        }

        return $homeScore . ' - ' . $awayScore;
    }

    /**
     * Format date for display
     */
    public static function formatEventDate($date, $includeTime = true)
    {
        if (!$date) {
            return 'TBD';
        }

        $dateObj = is_string($date) ? new \DateTime($date) : $date;

        if ($includeTime) {
            return $dateObj->format('M j, Y • g:i A');
        }

        return $dateObj->format('M j, Y');
    }

    /**
     * Get random team logo URL
     */
    public static function getTeamLogo($teamName)
    {
        $logos = [
            'Manchester United' => 'https://upload.wikimedia.org/wikipedia/en/thumb/7/7a/Manchester_United_FC_crest.svg/1200px-Manchester_United_FC_crest.svg.png',
            'Manchester City' => 'https://upload.wikimedia.org/wikipedia/en/thumb/e/eb/Manchester_City_FC_badge.svg/1200px-Manchester_City_FC_badge.svg.png',
            'Liverpool' => 'https://upload.wikimedia.org/wikipedia/en/thumb/0/0c/Liverpool_FC.svg/1200px-Liverpool_FC.svg.png',
            'Chelsea' => 'https://upload.wikimedia.org/wikipedia/en/thumb/c/cc/Chelsea_FC.svg/1200px-Chelsea_FC.svg.png',
            'Arsenal' => 'https://upload.wikimedia.org/wikipedia/en/thumb/5/53/Arsenal_FC.svg/1200px-Arsenal_FC.svg.png',
        ];

        return $logos[$teamName] ?? 'https://cdn.pixabay.com/photo/2016/11/29/12/13/football-1869536_1280.jpg';
    }
}
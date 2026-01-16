<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\League;
use App\Models\Team;
use App\Models\SportsEvent;
use App\Models\Player;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Clear existing data (optional - comment out if you want to keep existing data)
        // $this->clearExistingData();

        // Create Leagues
        $premierLeague = $this->createOrUpdateLeague([
            'name' => 'Premier League',
            'slug' => 'premier-league-' . Str::random(6),
            'sport_type' => 'soccer',
            'country' => 'England',
            'is_active' => true,
        ]);

        $nba = $this->createOrUpdateLeague([
            'name' => 'NBA',
            'slug' => 'nba-' . Str::random(6),
            'sport_type' => 'basketball',
            'country' => 'USA',
            'is_active' => true,
        ]);

        $nfl = $this->createOrUpdateLeague([
            'name' => 'NFL',
            'slug' => 'nfl-' . Str::random(6),
            'sport_type' => 'american-football',
            'country' => 'USA',
            'is_active' => true,
        ]);

        $mlb = $this->createOrUpdateLeague([
            'name' => 'MLB',
            'slug' => 'mlb-' . Str::random(6),
            'sport_type' => 'baseball',
            'country' => 'USA',
            'is_active' => true,
        ]);

        $nhl = $this->createOrUpdateLeague([
            'name' => 'NHL',
            'slug' => 'nhl-' . Str::random(6),
            'sport_type' => 'hockey',
            'country' => 'USA',
            'is_active' => true,
        ]);

        // Create Teams for Premier League
        $premierLeagueTeams = [
            ['name' => 'Manchester United', 'short_name' => 'MUN', 'city' => 'Manchester'],
            ['name' => 'Manchester City', 'short_name' => 'MCI', 'city' => 'Manchester'],
            ['name' => 'Liverpool', 'short_name' => 'LIV', 'city' => 'Liverpool'],
            ['name' => 'Chelsea', 'short_name' => 'CHE', 'city' => 'London'],
            ['name' => 'Arsenal', 'short_name' => 'ARS', 'city' => 'London'],
            ['name' => 'Tottenham Hotspur', 'short_name' => 'TOT', 'city' => 'London'],
            ['name' => 'Leicester City', 'short_name' => 'LEI', 'city' => 'Leicester'],
            ['name' => 'West Ham United', 'short_name' => 'WHU', 'city' => 'London'],
        ];

        foreach ($premierLeagueTeams as $teamData) {
            $team = $this->createOrUpdateTeam(array_merge($teamData, [
                'league_id' => $premierLeague->id,
                'stadium' => $teamData['city'] . ' Stadium',
                'founded_year' => rand(1800, 1950),
            ]));

            // Create players for each team
            for ($i = 1; $i <= 11; $i++) { // 11 players for soccer team
                $this->createOrUpdatePlayer([
                    'first_name' => 'Player',
                    'last_name' => $teamData['short_name'] . $i,
                    'position' => $this->getRandomPosition('soccer'),
                    'jersey_number' => $i,
                    'team_id' => $team->id,
                    'nationality' => 'English',
                    'date_of_birth' => now()->subYears(rand(20, 35)),
                    'height' => rand(170, 190),
                    'weight' => rand(65, 85),
                ]);
            }
        }

        // Create Teams for NBA
        $nbaTeams = [
            ['name' => 'Los Angeles Lakers', 'short_name' => 'LAL', 'city' => 'Los Angeles'],
            ['name' => 'Golden State Warriors', 'short_name' => 'GSW', 'city' => 'San Francisco'],
            ['name' => 'Boston Celtics', 'short_name' => 'BOS', 'city' => 'Boston'],
            ['name' => 'Chicago Bulls', 'short_name' => 'CHI', 'city' => 'Chicago'],
            ['name' => 'Miami Heat', 'short_name' => 'MIA', 'city' => 'Miami'],
        ];

        foreach ($nbaTeams as $teamData) {
            $team = $this->createOrUpdateTeam(array_merge($teamData, [
                'league_id' => $nba->id,
                'stadium' => $teamData['city'] . ' Arena',
                'founded_year' => rand(1940, 1970),
            ]));

            // Create players for each team (basketball has 12-15 players)
            for ($i = 1; $i <= rand(12, 15); $i++) {
                $this->createOrUpdatePlayer([
                    'first_name' => 'Player',
                    'last_name' => $teamData['short_name'] . $i,
                    'position' => $this->getRandomPosition('basketball'),
                    'jersey_number' => $i,
                    'team_id' => $team->id,
                    'nationality' => 'American',
                    'date_of_birth' => now()->subYears(rand(20, 35)),
                    'height' => rand(185, 215),
                    'weight' => rand(80, 120),
                ]);
            }
        }

        // Create Sports Events
        $teams = Team::all();
        
        // Create events for the past 7 days and next 30 days
        for ($i = -7; $i <= 30; $i++) {
            $date = now()->addDays($i);
            
            // Create multiple events per day
            for ($j = 0; $j < rand(2, 5); $j++) {
                $homeTeam = $teams->random();
                $awayTeam = $teams->where('league_id', $homeTeam->league_id)
                    ->where('id', '!=', $homeTeam->id)
                    ->random();
                
                // Determine status based on date
                if ($i < 0) {
                    $status = 'finished';
                } elseif ($i == 0) {
                    $status = rand(0, 1) ? 'live' : 'scheduled';
                } else {
                    $status = 'scheduled';
                }
                
                $this->createOrUpdateEvent([
                    'home_team_id' => $homeTeam->id,
                    'away_team_id' => $awayTeam->id,
                    'league_id' => $homeTeam->league_id,
                    'event_date' => $date->copy()->addHours(rand(12, 22))->addMinutes(rand(0, 59)),
                    'venue' => $homeTeam->stadium,
                    'status' => $status,
                    'home_team_score' => $status === 'finished' ? rand(0, 5) : ($status === 'live' ? rand(0, 3) : null),
                    'away_team_score' => $status === 'finished' ? rand(0, 5) : ($status === 'live' ? rand(0, 3) : null),
                    'broadcast_channel' => $this->getRandomBroadcastChannel(),
                ]);
            }
        }

        // Create Users (if not already created)
        $this->createUsers();

        echo "Database seeded successfully!\n";
        echo "Admin Login: admin@sportsnet.com / password123\n";
        echo "User Login: user1@sportsnet.com / password123\n";
    }

    private function createOrUpdateLeague(array $data)
    {
        // Check if league with this name already exists
        $league = League::where('name', $data['name'])->first();
        
        if ($league) {
            // Update existing league
            $league->update($data);
            return $league;
        }
        
        // Create new league
        return League::create($data);
    }

    private function createOrUpdateTeam(array $data)
    {
        // Check if team with this name and league already exists
        $team = Team::where('name', $data['name'])
            ->where('league_id', $data['league_id'])
            ->first();
        
        if ($team) {
            // Update existing team
            $team->update($data);
            return $team;
        }
        
        // Create new team
        return Team::create($data);
    }

    private function createOrUpdatePlayer(array $data)
    {
        // Check if player with this name and team already exists
        $player = Player::where('first_name', $data['first_name'])
            ->where('last_name', $data['last_name'])
            ->where('team_id', $data['team_id'])
            ->first();
        
        if ($player) {
            // Update existing player
            $player->update($data);
            return $player;
        }
        
        // Create new player
        return Player::create($data);
    }

    private function createOrUpdateEvent(array $data)
    {
        // Check if similar event already exists (same teams on same day)
        $event = SportsEvent::where('home_team_id', $data['home_team_id'])
            ->where('away_team_id', $data['away_team_id'])
            ->whereDate('event_date', $data['event_date'])
            ->first();
        
        if ($event) {
            // Update existing event
            $event->update($data);
            return $event;
        }
        
        // Create new event
        return SportsEvent::create($data);
    }

    private function createUsers()
    {
        // Create admin user if not exists
        $admin = User::where('email', 'admin@sportsnet.com')->first();
        if (!$admin) {
            $admin = User::create([
                'name' => 'Admin User',
                'email' => 'admin@sportsnet.com',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'phone' => '+1234567890',
                'is_active' => true,
            ]);

            $admin->profile()->create([
                'country' => 'US',
                'city' => 'New York',
                'favorite_sport' => 'Basketball',
                'bio' => 'Site administrator and sports enthusiast.',
                'favorite_teams' => [1, 2, 3],
                'favorite_leagues' => [1, 2],
            ]);
        }

        // Create regular users
        for ($i = 1; $i <= 10; $i++) {
            $email = 'user' . $i . '@sportsnet.com';
            $user = User::where('email', $email)->first();
            
            if (!$user) {
                $user = User::create([
                    'name' => 'User ' . $i,
                    'email' => $email,
                    'password' => Hash::make('password123'),
                    'role' => 'user',
                    'phone' => '+123456789' . $i,
                    'is_active' => true,
                ]);

                $user->profile()->create([
                    'country' => ['US', 'UK', 'CA', 'AU'][rand(0, 3)],
                    'city' => ['New York', 'London', 'Toronto', 'Sydney'][rand(0, 3)],
                    'favorite_sport' => ['Football', 'Basketball', 'Soccer', 'Baseball'][rand(0, 3)],
                    'bio' => 'Sports fan and enthusiast.',
                    'favorite_teams' => [rand(1, 5), rand(6, 10), rand(11, 13)],
                    'favorite_leagues' => [rand(1, 5)],
                ]);
            }
        }
    }

    private function getRandomPosition($sport): string
    {
        $positions = [
            'soccer' => ['Goalkeeper', 'Defender', 'Midfielder', 'Forward'],
            'basketball' => ['Point Guard', 'Shooting Guard', 'Small Forward', 'Power Forward', 'Center'],
            'american-football' => ['Quarterback', 'Running Back', 'Wide Receiver', 'Tight End', 'Defensive End'],
            'baseball' => ['Pitcher', 'Catcher', 'First Baseman', 'Second Baseman', 'Shortstop', 'Third Baseman', 'Outfielder'],
            'hockey' => ['Goalie', 'Defenseman', 'Center', 'Left Wing', 'Right Wing'],
        ];

        $sport = strtolower($sport);
        return $positions[$sport][array_rand($positions[$sport])] ?? 'Player';
    }

    private function getRandomBroadcastChannel(): string
    {
        $channels = ['ESPN', 'Fox Sports', 'NBC Sports', 'CBS Sports', 'Sky Sports', 'BT Sport', 'TNT Sports'];
        return $channels[array_rand($channels)];
    }

    // Optional: Clear existing data before seeding
    private function clearExistingData()
    {
        echo "Clearing existing data...\n";
        
        // Clear in correct order (respecting foreign keys)
        \DB::statement('SET FOREIGN_KEY_CHECKS=0');
        
        SportsEvent::truncate();
        Player::truncate();
        Team::truncate();
        League::truncate();
        User::truncate();
        
        \DB::statement('SET FOREIGN_KEY_CHECKS=1');
        
        echo "Existing data cleared.\n";
    }
}
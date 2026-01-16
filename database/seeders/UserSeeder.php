<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Create admin user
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
        ]);

        // Create regular users
        for ($i = 1; $i <= 20; $i++) {
            $user = User::create([
                'name' => 'User ' . $i,
                'email' => 'user' . $i . '@sportsnet.com',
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
            ]);
        }

        // Create editor users
        for ($i = 1; $i <= 5; $i++) {
            $editor = User::create([
                'name' => 'Editor ' . $i,
                'email' => 'editor' . $i . '@sportsnet.com',
                'password' => Hash::make('password123'),
                'role' => 'editor',
                'phone' => '+198765432' . $i,
                'is_active' => true,
            ]);

            $editor->profile()->create([
                'country' => 'US',
                'city' => 'Chicago',
                'favorite_sport' => 'Football',
                'bio' => 'Content editor and sports analyst.',
            ]);
        }
    }
}
<?php

namespace Database\Seeders;

use App\Models\NewsCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NewsCategorySeeder extends Seeder
{
    public function run()
    {
        // Disable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        
        // Clear existing categories and pivot table data
        DB::table('news_news_category')->truncate();
        DB::table('news_categories')->truncate();
        
        // Re-enable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        
        $categories = [
            [
                'name' => 'Latest News', 
                'slug' => 'latest', 
                'color' => '#3B82F6',
                'description' => 'Latest news and updates from the world of sports',
                'order' => 1,
                'is_active' => true
            ],
            [
                'name' => 'Match Reports', 
                'slug' => 'match-reports', 
                'color' => '#EF4444',
                'description' => 'Detailed reports from recent matches',
                'order' => 2,
                'is_active' => true
            ],
            [
                'name' => 'Transfer News', 
                'slug' => 'transfers', 
                'color' => '#10B981',
                'description' => 'Latest transfer rumors and confirmed deals',
                'order' => 3,
                'is_active' => true
            ],
            [
                'name' => 'Injury Updates', 
                'slug' => 'injuries', 
                'color' => '#F59E0B',
                'description' => 'Player injury news and recovery updates',
                'order' => 4,
                'is_active' => true
            ],
            [
                'name' => 'Team News', 
                'slug' => 'team-news', 
                'color' => '#8B5CF6',
                'description' => 'News and updates about specific teams',
                'order' => 5,
                'is_active' => true
            ],
            [
                'name' => 'League News', 
                'slug' => 'league-news', 
                'color' => '#EC4899',
                'description' => 'Updates from various sports leagues',
                'order' => 6,
                'is_active' => true
            ],
            [
                'name' => 'Player Interviews', 
                'slug' => 'interviews', 
                'color' => '#6366F1',
                'description' => 'Exclusive interviews with players and coaches',
                'order' => 7,
                'is_active' => true
            ],
            [
                'name' => 'Match Previews', 
                'slug' => 'previews', 
                'color' => '#14B8A6',
                'description' => 'Previews and predictions for upcoming matches',
                'order' => 8,
                'is_active' => true
            ],
            [
                'name' => 'Analysis', 
                'slug' => 'analysis', 
                'color' => '#F97316',
                'description' => 'In-depth analysis of matches and tactics',
                'order' => 9,
                'is_active' => true
            ],
            [
                'name' => 'Opinion', 
                'slug' => 'opinion', 
                'color' => '#84CC16',
                'description' => 'Opinion pieces and editorials',
                'order' => 10,
                'is_active' => true
            ],
            [
                'name' => 'Breaking News', 
                'slug' => 'breaking', 
                'color' => '#DC2626',
                'description' => 'Urgent breaking news and updates',
                'order' => 0, // Top priority
                'is_active' => true
            ],
        ];
        
        foreach ($categories as $category) {
            NewsCategory::create($category);
        }
        
        $this->command->info('✓ News categories seeded successfully!');
        $this->command->info('Total categories created: ' . count($categories));
    }
}
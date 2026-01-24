<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use GuzzleHttp\Client;

class TestApiAccess extends Command
{
    protected $signature = 'api:test';
    protected $description = 'Test Football-Data.org API access';

    public function handle()
    {
        $apiKey = $this->getApiKey();
        
        if (empty($apiKey)) {
            $this->error('❌ No API key found!');
            return Command::FAILURE;
        }
        
        $this->info("🔑 API Key: " . substr($apiKey, 0, 10) . "...");
        $this->info("📏 Key length: " . strlen($apiKey) . " characters");
        
        $client = new Client([
            'base_uri' => 'https://api.football-data.org/v4/',
            'headers' => [
                'X-Auth-Token' => $apiKey,
                'Accept' => 'application/json',
            ],
            'verify' => false,
            'http_errors' => false,
        ]);
        
        // Test competitions endpoint
        $this->info("\n📡 Testing competitions endpoint...");
        $response = $client->get('competitions');
        
        if ($response->getStatusCode() === 200) {
            $data = json_decode($response->getBody(), true);
            $competitions = $data['competitions'] ?? [];
            
            $this->info("✅ Success! Found " . count($competitions) . " competitions");
            
            $this->info("\n📊 Available competitions:");
            foreach ($competitions as $comp) {
                $code = $comp['code'] ?? 'N/A';
                $name = $comp['name'] ?? 'Unknown';
                $plan = $comp['plan'] ?? 'unknown';
                
                $this->line("  • {$name} ({$code}) - Plan: {$plan}");
            }
            
            // Test specific competition access
            $this->info("\n🔍 Testing specific competition access:");
            
            $testCodes = ['PL', 'CL', 'EL', 'EC', 'BL1', 'SA', 'FL1', 'PD'];
            
            foreach ($testCodes as $code) {
                $this->info("  Testing {$code}...");
                $compResponse = $client->get("competitions/{$code}");
                
                if ($compResponse->getStatusCode() === 200) {
                    $this->info("    ✅ Access granted to {$code}");
                } elseif ($compResponse->getStatusCode() === 403) {
                    $this->error("    ❌ No access to {$code} (plan restriction)");
                } elseif ($compResponse->getStatusCode() === 429) {
                    $this->warn("    ⚠️ Rate limited for {$code}");
                } else {
                    $this->warn("    ⚠️ Status {$compResponse->getStatusCode()} for {$code}");
                }
                
                sleep(2); // Rate limiting
            }
            
        } else {
            $this->error("❌ Failed to get competitions: Status " . $response->getStatusCode());
            
            $body = json_decode($response->getBody(), true);
            if (isset($body['message'])) {
                $this->error("Message: " . $body['message']);
            }
        }
        
        return Command::SUCCESS;
    }
    
    private function getApiKey(): string
    {
        $keys = [
            config('services.football_data.api_key'),
            config('services.football_data.key'),
            env('FOOTBALL_DATA_API_KEY'),
            env('FOOTBALL_DATA_KEY'),
        ];

        foreach ($keys as $key) {
            if (!empty($key) && is_string($key)) {
                $key = trim($key, '"\' ');
                if (strlen($key) > 10) {
                    return $key;
                }
            }
        }

        return '';
    }
}
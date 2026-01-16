<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

class DebugFootballApi extends Command
{
    protected $signature = 'debug:football-api';
    protected $description = 'Debug Football Data API connection';
// 
    public function handle()
    {
        $this->info('🔍 Debugging Football Data API Connection...');

        $apiKey = env('FOOTBALL_DATA_API_KEY', 'c586418012cb4968bec50f32c8523956');

        $this->info('API Key: ' . substr($apiKey, 0, 8) . '...');
        $this->info('API Key Length: ' . strlen($apiKey));

        if (empty($apiKey) || $apiKey === 'your_football_data_key_here') {
            $this->error('❌ API key is not set or is placeholder!');
            $this->info('Please update your .env file with:');
            $this->info('FOOTBALL_DATA_API_KEY=c586418012cb4968bec50f32c8523956');
            return Command::FAILURE;
        }

        try {
            $client = new Client([
                'base_uri' => 'https://api.football-data.org/v4/',
                'headers' => [
                    'X-Auth-Token' => $apiKey,
                    'Accept' => 'application/json',
                ],
                'timeout' => 10.0,
                'verify' => false, // Disable SSL for debugging only
            ]);

            $this->info("\n📡 Testing connection to /competitions...");

            $response = $client->get('competitions');

            $this->info('✅ Connection Successful!');
            $this->info('Status Code: ' . $response->getStatusCode());

            // Headers
            $headers = $response->getHeaders();
            $this->info('Rate Limit Available: ' . ($headers['X-Requests-Available-Minute'][0] ?? 'N/A'));
            $this->info('Response Time: ' . ($headers['X-Response-Time'][0] ?? 'N/A'));

            // Decode response
            $body = json_decode($response->getBody()->getContents(), true);

            $this->info("\n📊 Response Analysis:");
            $this->info('Response Keys: ' . implode(', ', array_keys($body)));

            if (isset($body['competitions'])) {
                $this->info('Number of Competitions: ' . count($body['competitions']));

                if (count($body['competitions']) > 0) {
                    $this->info("\nFirst 5 Competitions:");
                    foreach (array_slice($body['competitions'], 0, 5) as $index => $comp) {
                        $name = $comp['name'] ?? 'Unknown';
                        $code = $comp['code'] ?? 'N/A';
                        $this->info("  {$index}. {$name} ({$code})");
                    }
                } else {
                    $this->warn('⚠️ Competitions array exists but is empty!');
                    print_r($body);
                }
            } else {
                $this->error('❌ No "competitions" key in response!');
                print_r($body);
            }

            // Matches test
            $this->info("\n📡 Testing /matches endpoint...");
            $today = date('Y-m-d');

            try {
                $matchesResponse = $client->get('matches', [
                    'query' => [
                        'dateFrom' => $today,
                        'dateTo' => $today,
                        'limit' => 3,
                    ],
                ]);

                $matchesBody = json_decode($matchesResponse->getBody()->getContents(), true);

                if (isset($matchesBody['matches'])) {
                    $this->info('Matches found today: ' . count($matchesBody['matches']));

                    foreach ($matchesBody['matches'] as $match) {
                        $home = $match['homeTeam']['shortName']
                            ?? $match['homeTeam']['name']
                            ?? 'Unknown';

                        $away = $match['awayTeam']['shortName']
                            ?? $match['awayTeam']['name']
                            ?? 'Unknown';

                        $status = $match['status'] ?? 'N/A';

                        $this->info("  - {$home} vs {$away} ({$status})");
                    }
                } else {
                    $this->warn('⚠️ No matches key in response');
                }
            } catch (\Exception $e) {
                $this->warn('Matches endpoint error: ' . $e->getMessage());
            }

        } catch (RequestException $e) {
            $this->error('❌ Request Exception: ' . $e->getMessage());

            if ($e->hasResponse()) {
                $response = $e->getResponse();
                $this->error('Status Code: ' . $response->getStatusCode());
                $this->error('Response Body: ' . $response->getBody()->getContents());
            }

        } catch (\Exception $e) {
            $this->error('❌ General Exception: ' . $e->getMessage());
            $this->error($e->getTraceAsString());
        }

        $this->info("\n🎯 Debug completed.");
        return Command::SUCCESS;
    }
}

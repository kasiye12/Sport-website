<?php

namespace App\Services\Data;

class DataValidator
{
    private $rules = [
        'team' => [
            'name' => 'required|string|max:255',
            'external_id' => 'required|string',
        ],
        'event' => [
            'home_team_id' => 'required|exists:teams,id',
            'away_team_id' => 'required|exists:teams,id|different:home_team_id',
            'home_team_score' => 'nullable|integer|min:0',
            'away_team_score' => 'nullable|integer|min:0',
        ],
    ];

    public function validate($type, $data)
    {
        if (!isset($this->rules[$type])) {
            throw new \Exception("Validation rules not defined for type: {$type}");
        }

        $validator = \Validator::make($data, $this->rules[$type]);

        if ($validator->fails()) {
            \Log::warning("Data validation failed for {$type}", [
                'data' => $data,
                'errors' => $validator->errors()->toArray(),
            ]);
            return false;
        }

        return true;
    }

    public function sanitizeEventData($data)
    {
        return [
            'home_team_score' => intval($data['home_team_score'] ?? 0),
            'away_team_score' => intval($data['away_team_score'] ?? 0),
            'status' => $this->sanitizeStatus($data['status'] ?? 'scheduled'),
            'event_date' => $this->sanitizeDate($data['event_date']),
            'statistics' => $this->sanitizeStatistics($data['statistics'] ?? []),
        ];
    }

    private function sanitizeStatus($status)
    {
        $allowed = ['scheduled', 'live', 'finished', 'postponed', 'cancelled'];
        return in_array($status, $allowed) ? $status : 'scheduled';
    }

    private function sanitizeDate($date)
    {
        try {
            return \Carbon\Carbon::parse($date);
        } catch (\Exception $e) {
            return now();
        }
    }

    private function sanitizeStatistics($stats)
    {
        if (is_string($stats)) {
            $stats = json_decode($stats, true);
        }

        return is_array($stats) ? $stats : [];
    }
}
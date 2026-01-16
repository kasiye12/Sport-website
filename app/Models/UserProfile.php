<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'date_of_birth',
        'gender',
        'country',
        'city',
        'favorite_sport',
        'favorite_teams',
        'favorite_leagues',
        'notification_preferences',
        'bio',
        'website',
        'twitter',
        'facebook',
        'instagram'
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'favorite_teams' => 'array',
        'favorite_leagues' => 'array',
        'notification_preferences' => 'array'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getAgeAttribute()
    {
        if (!$this->date_of_birth) {
            return null;
        }
        return $this->date_of_birth->age;
    }
}
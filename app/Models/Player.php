<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Player extends Model
{
    use HasFactory;

    protected $fillable = [
        'first_name',
        'last_name',
        'position',
        'jersey_number',
        'team_id',
        'nationality',
        'date_of_birth',
        'height',
        'weight',
        'photo',
        'stats'
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'stats' => 'array'
    ];

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function getFullNameAttribute()
    {
        return $this->first_name . ' ' . $this->last_name;
    }

    // Add this relationship for comments
    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    public function getCommentCountAttribute()
    {
        return $this->comments()->count();
    }
}
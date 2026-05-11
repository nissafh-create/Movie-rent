<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Rating Model
 * 
 * Represents a review and 1-5 star score given to a movie by a user.
 */
class Rating extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'movie_id',
        'rating',
        'review',
    ];

    /**
     * Relationship: Every rating belongs to ONE User (the person who wrote it).
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relationship: Every rating belongs to ONE Movie (what it was written about).
     */
    public function movie()
    {
        return $this->belongsTo(Movie::class);
    }
}
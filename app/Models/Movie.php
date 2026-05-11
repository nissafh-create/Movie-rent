<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Movie Model
 * 
 * The central entity of the application. It ties together genres,
 * actors, rentals, and ratings.
 */
class Movie extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that can be safely assigned via a form request.
     */
    protected $fillable = [
        'title',
        'description',
        'release_year',
        'duration',
        'poster',
        'genre_id',
        'price_per_day',
    ];

    /**
     * Relationship: A Movie belongs to ONE Genre.
     * 
     * Links this movie to its parent Genre using the 'genre_id' column.
     */
    public function genre()
    {
        return $this->belongsTo(Genre::class);
    }

    /**
     * Relationship: A Movie belongs to MANY Actors.
     * 
     * Uses the 'actor_movie' pivot table to return a collection of Actors.
     */
    public function actors()
    {
        return $this->belongsToMany(Actor::class);
    }

    /**
     * Relationship: A Movie can have MANY Rentals.
     * 
     * Returns the rental history for this specific movie.
     */
    public function rentals()
    {
        return $this->hasMany(Rental::class);
    }

    /**
     * Relationship: A Movie can have MANY Ratings.
     * 
     * Returns the user reviews and rating scores for this movie.
     */
    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }
}
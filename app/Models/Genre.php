<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Genre Model
 * 
 * This model corresponds to the 'genres' database table. It defines
 * categories like Action, Comedy, Horror, etc., that movies belong to.
 */
class Genre extends Model
{
    use HasFactory;

    /**
     * Mass Assignable fields allowed during creation or updates.
     */
    protected $fillable = [
        'name',
        'description',
        'icon',
    ];

    /**
     * Relationship: One Genre has Many Movies.
     * 
     * When you call $genre->movies, Laravel executes a SQL query to find
     * all records in the 'movies' table where 'genre_id' matches this genre's ID.
     */
    public function movies()
    {
        return $this->hasMany(Movie::class);
    }
}
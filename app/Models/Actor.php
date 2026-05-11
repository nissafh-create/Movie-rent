<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Actor Model
 * 
 * This model represents a single record in the 'actors' database table.
 * It uses Laravel's Eloquent ORM to interact with the database using PHP objects.
 */
class Actor extends Model
{
    use HasFactory;

    /**
     * Mass Assignable Attributes (Security)
     * 
     * The $fillable array prevents "Mass Assignment Vulnerabilities". 
     * Only the columns listed here are allowed to be saved to the database 
     * when we use Actor::create() or $actor->update() with an array of data.
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'birth_date',
        'photo',
        'description',
    ];

    /**
     * Relationship: An Actor belongs to Many Movies.
     * 
     * Returns a collection of Movie models. Laravel automatically uses the 
     * pivot table 'actor_movie' to find which movies this actor has starred in.
     */
    public function movies()
    {
        return $this->belongsToMany(Movie::class);
    }
}
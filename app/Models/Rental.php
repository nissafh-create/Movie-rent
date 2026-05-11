<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Rental Model
 * 
 * This model tracks transactions when a User rents a Movie.
 * Payment is upfront: the user selects rental days and pays before renting.
 */
class Rental extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'movie_id',
        'rental_date',
        'rental_days',
        'due_date',
        'return_date',
        'status',
        'total_price',
        'payment_status',
    ];

    /**
     * Type Casting
     */
    protected $casts = [
        'rental_date' => 'date',
        'due_date' => 'date',
        'return_date' => 'date',
        'total_price' => 'decimal:2',
    ];

    /**
     * Relationship: The User who rented the movie.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relationship: The Movie that was rented.
     */
    public function movie()
    {
        return $this->belongsTo(Movie::class);
    }
}
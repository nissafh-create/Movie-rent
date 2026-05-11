<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * User Model
 * 
 * Inherits from Authenticatable because this model handles logins and security.
 */
class User extends Authenticatable
{
    use Notifiable;

    /**
     * Safe fields that can be populated when a user registers or updates profile.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'wallet_balance',
        'email_verified_at',
    ];

    /**
     * Hidden Attributes
     * 
     * Extremely important for security. When Laravel converts a User object 
     * into an array or JSON, these fields are wiped completely, preventing 
     * passwords and tokens from leaking into APIs or debug screens.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Type Casting
     * 
     * Ensures wallet_balance is always treated as a decimal with 2 places.
     */
    protected $casts = [
        'wallet_balance' => 'decimal:2',
    ];

    /**
     * Relationship: A User has many Rentals (their rental history).
     */
    public function rentals()
    {
        return $this->hasMany(Rental::class);
    }

    /**
     * Relationship: A User has many Ratings (reviews they've left).
     */
    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }
}
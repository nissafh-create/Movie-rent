<?php

namespace App\Http\Controllers;

use App\Models\Rental;
use App\Models\Movie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * RentalController
 * 
 * Handles renting (with upfront payment), extending, and returning movies.
 * 
 * Flow:
 * 1. RENT: User picks number of days → pays upfront from wallet → rental created
 * 2. EXTEND: User adds more days → pays for the extension
 * 3. RETURN: Just marks as returned, no payment needed
 */
class RentalController extends Controller
{
    /**
     * Rent a movie with upfront payment.
     * 
     * Route: POST /rentals
     */
    public function store(Request $request)
    {
        $request->validate([
            'movie_id' => 'required|exists:movies,id',
            'rental_days' => 'required|integer|min:1|max:30',
        ]);

        $user = Auth::user();
        $movieId = $request->movie_id;
        $rentalDays = (int) $request->rental_days;

        // 1. Enforce rental limit (max 3 simultaneous ongoing rentals)
        $ongoingCount = Rental::where('user_id', $user->id)
            ->where('status', 'ongoing')
            ->count();

        if ($ongoingCount >= 3) {
            return back()->with('error', 'Rental limit reached. You can only have 3 ongoing rentals at a time.');
        }

        // 2. Prevent duplicate active rentals
        $existing = Rental::where('user_id', $user->id)
            ->where('movie_id', $movieId)
            ->where('status', 'ongoing')
            ->first();

        if ($existing) {
            return back()->with('error', 'You already rented this movie.');
        }

        // 3. Calculate price
        $movie = Movie::findOrFail($movieId);
        $totalPrice = round($rentalDays * $movie->price_per_day, 2);

        // 4. Check wallet balance
        if ($user->wallet_balance < $totalPrice) {
            return back()->with('error', "Insufficient wallet balance. You need \${$totalPrice} but have \${$user->wallet_balance}. Please deposit funds first.");
        }

        // 5. Atomic transaction: deduct wallet + create rental
        DB::transaction(function () use ($user, $movie, $rentalDays, $totalPrice) {
            $user->decrement('wallet_balance', $totalPrice);

            Rental::create([
                'user_id' => $user->id,
                'movie_id' => $movie->id,
                'rental_date' => now(),
                'rental_days' => $rentalDays,
                'due_date' => now()->addDays($rentalDays),
                'status' => 'ongoing',
                'total_price' => $totalPrice,
                'payment_status' => 'paid',
            ]);
        });

        return back()->with('success', "Movie rented for {$rentalDays} day(s)! \${$totalPrice} deducted from wallet.");
    }

    /**
     * Extend an ongoing rental by additional days.
     * 
     * Route: POST /rentals/{id}/extend
     */
    public function extend(Request $request, $id)
    {
        $request->validate([
            'extra_days' => 'required|integer|min:1|max:30',
        ]);

        $user = Auth::user();
        $extraDays = (int) $request->extra_days;

        // Find the rental (must be ongoing and owned by user)
        $rental = Rental::where('id', $id)
            ->where('user_id', $user->id)
            ->where('status', 'ongoing')
            ->firstOrFail();

        $rental->load('movie');

        // Calculate extension price
        $extensionPrice = round($extraDays * $rental->movie->price_per_day, 2);

        // Check wallet balance
        if ($user->wallet_balance < $extensionPrice) {
            return back()->with('error', "Insufficient wallet balance. You need \${$extensionPrice} but have \${$user->wallet_balance}.");
        }

        // Atomic transaction
        DB::transaction(function () use ($user, $rental, $extraDays, $extensionPrice) {
            $user->decrement('wallet_balance', $extensionPrice);

            $rental->update([
                'rental_days' => $rental->rental_days + $extraDays,
                'due_date' => $rental->due_date->addDays($extraDays),
                'total_price' => $rental->total_price + $extensionPrice,
            ]);
        });

        return back()->with('success', "Rental extended by {$extraDays} day(s)! \${$extensionPrice} deducted from wallet.");
    }

    /**
     * Return a movie. No payment needed — it was paid upfront.
     * 
     * Route: POST /rentals/{id}/return
     */
    public function returnMovie($id)
    {
        $rental = Rental::where('id', $id)
            ->where('user_id', Auth::id())
            ->where('status', 'ongoing')
            ->firstOrFail();

        $rental->update([
            'status' => 'returned',
            'return_date' => now(),
        ]);

        return back()->with('success', 'Movie returned successfully.');
    }

    /**
     * Display the authenticated user's rental history.
     */
    public function mine()
    {
        $rentals = Auth::user()
            ->rentals()
            ->with(['movie' => function($query) {
                $query->withTrashed()->with('genre');
            }])
            ->latest()
            ->get();

        return view('rentals.mine', compact('rentals'));
    }
}
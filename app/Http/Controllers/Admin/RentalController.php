<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Rental;
use App\Models\User;
use App\Models\Movie;
use Illuminate\Http\Request;

/**
 * Admin RentalController
 * 
 * Manages the global rental history across the application.
 * Admin creates rentals with upfront payment flow.
 */
class RentalController extends Controller
{
    /**
     * Display a paginated list of all rentals.
     */
    public function index()
    {
        $rentals = Rental::with(['user', 'movie' => fn($q) => $q->withTrashed()])->latest()->paginate(15);
        return view('admin.rentals.index', compact('rentals'));
    }

    /**
     * Form to create a manual rental assignment.
     */
    public function create()
    {
        $users = User::orderBy('name')->get();
        $movies = Movie::orderBy('title')->get();
        return view('admin.rentals.create', compact('users', 'movies'));
    }

    /**
     * Store a rental (admin can bypass wallet check).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'movie_id' => 'required|exists:movies,id',
            'status' => 'required|in:ongoing,returned',
            'rental_date' => 'required|date',
            'rental_days' => 'required|integer|min:1',
            'return_date' => 'nullable|date|after_or_equal:rental_date',
        ]);

        // Prevent duplicate active rentals
        if ($validated['status'] === 'ongoing') {
            $existing = Rental::where('user_id', $validated['user_id'])
                ->where('movie_id', $validated['movie_id'])
                ->where('status', 'ongoing')
                ->first();

            if ($existing) {
                return back()->with('error', 'User already has an ongoing rental for this movie.');
            }
        }

        // Compute price
        $movie = Movie::findOrFail($validated['movie_id']);
        $totalPrice = round($validated['rental_days'] * $movie->price_per_day, 2);

        $validated['total_price'] = $totalPrice;
        $validated['payment_status'] = 'paid';
        $validated['due_date'] = \Carbon\Carbon::parse($validated['rental_date'])->addDays((int) $validated['rental_days']);

        Rental::create($validated);

        return redirect()->route('admin.rentals.index')->with('success', 'Rental created successfully.');
    }

    /**
     * Update the status of a specific rental.
     */
    public function update(Request $request, Rental $rental)
    {
        $validated = $request->validate([
            'status' => 'required|in:ongoing,returned',
        ]);

        // If marking as returned, set the return date
        if ($validated['status'] === 'returned' && $rental->status !== 'returned') {
            $validated['return_date'] = now();
        } elseif ($validated['status'] === 'ongoing' && $rental->status === 'returned') {
            // If marking back to ongoing, clear the return date
            $validated['return_date'] = null;
        }

        $rental->update($validated);

        return redirect()->route('admin.rentals.index')->with('success', 'Rental status updated.');
    }

    /**
     * Delete a rental transaction completely.
     */
    public function destroy(Rental $rental)
    {
        $rental->delete();
        return redirect()->route('admin.rentals.index')->with('success', 'Rental deleted.');
    }
}

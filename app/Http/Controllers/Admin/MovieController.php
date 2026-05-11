<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use App\Models\Genre;
use App\Models\Actor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Admin MovieController
 * 
 * Handles the actual creation, editting, and deletion of Movies by the Administrator.
 */
class MovieController extends Controller
{
    /**
     * Show a paginated table of all movies in the admin dashboard.
     */
    public function index()
    {
        // Fetch movies ordered by newest first, and securely load relationships
        $movies = Movie::with(['genre', 'actors'])->latest()->paginate(15);
        return view('admin.movies.index', compact('movies'));
    }

    /**
     * Show the create movie form.
     */
    public function create()
    {
        // We need all genres so the Admin can select one from a dropdown menu
        $genres = Genre::orderBy('name')->get();
        // Also fetch all actors for the cast multi-select
        $actors = Actor::orderBy('first_name')->get();
        
        return view('admin.movies.create', compact('genres', 'actors'));
    }

    /**
     * Store a newly created movie.
     */
    public function store(Request $request)
    {
        // 1. Validate form fields
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'release_year' => 'required|integer|min:1900|max:' . date('Y'),
            'duration' => 'required|integer|min:1',
            'genre_id' => 'nullable|exists:genres,id',
            'price_per_day' => 'required|numeric|min:0.01|max:99.99',
            'poster' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'actors' => 'nullable|array',
            'actors.*' => 'exists:actors,id',
        ]);

        // 2. Handle Image Upload
        if ($request->hasFile('poster')) {
            // Stores the file physically on the server, and returns the file path (e.g. 'posters/xyz.jpg')
            $validated['poster'] = $request->file('poster')->store('posters', 'public');
        }

        // 3. Save Movie
        $movie = Movie::create($validated);
        
        // 4. Sync Actors in Pivot Table
        if ($request->has('actors')) {
            $movie->actors()->sync($request->actors);
        }

        // 5. Redirect Admin back to the dashboard table
        return redirect()->route('admin.movies.index')->with('success', 'Movie created successfully.');
    }

    /**
     * Show edit movie form.
     */
    public function edit(Movie $movie)
    {
        $genres = Genre::orderBy('name')->get();
        $actors = Actor::orderBy('first_name')->get();
        
        return view('admin.movies.edit', compact('movie', 'genres', 'actors'));
    }

    /**
     * Update an existing movie.
     */
    public function update(Request $request, Movie $movie)
    {
        // 1. Validate Request ensuring rules are met
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'release_year' => 'required|integer|min:1900|max:' . date('Y'),
            'duration' => 'required|integer|min:1',
            'genre_id' => 'nullable|exists:genres,id',
            'price_per_day' => 'required|numeric|min:0.01|max:99.99',
            'poster' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'actors' => 'nullable|array',
            'actors.*' => 'exists:actors,id',
        ]);

        // 2. Handle image replacement
        if ($request->hasFile('poster')) {
            // Automatically clean up old images before saving new ones so the server doesn't bloat
            if ($movie->poster) {
                Storage::disk('public')->delete($movie->poster);
            }

            $validated['poster'] = $request->file('poster')->store('posters', 'public');
        }

        // 3. Update the movie with the validated array
        $movie->update($validated);
        
        // 4. Update the Actor pivot records
        // Using sync() automatically deletes any missing records and inserts any new ones.
        // It's much safer than looping manual insert/delete logic!
        if ($request->has('actors')) {
            $movie->actors()->sync($request->actors);
        } else {
            // If the user unselected every actor, we need to completely wipe the pivot table.
            $movie->actors()->detach();
        }

        return redirect()->route('admin.movies.index')->with('success', 'Movie updated successfully.');
    }

    /**
     * Delete a movie.
     * 
     * If there are ongoing rentals, the users are refunded and the rentals are cancelled.
     */
    public function destroy(Movie $movie)
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($movie) {
            // 1. Find all ongoing rentals for this movie
            $ongoingRentals = $movie->rentals()->where('status', 'ongoing')->with('user')->get();

            foreach ($ongoingRentals as $rental) {
                // 2. Refund the user
                $rental->user->increment('wallet_balance', $rental->total_price);

                // 3. Mark rental as cancelled
                $rental->update([
                    'status' => 'cancelled',
                    'return_date' => now(),
                ]);
            }

            // 4. Delete the poster image from disk
            if ($movie->poster) {
                Storage::disk('public')->delete($movie->poster);
            }

            // 5. Soft delete the movie
            $movie->delete();
        });

        return redirect()->route('admin.movies.index')->with('success', 'Movie deleted successfully. Ongoing rentals were refunded and cancelled.');
    }
}

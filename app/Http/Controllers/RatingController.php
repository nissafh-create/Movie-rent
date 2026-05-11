<?php

namespace App\Http\Controllers;

use App\Models\Rating;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * RatingController
 * 
 * Handles users submitting reviews and 1-5 star ratings for movies.
 */
class RatingController extends Controller
{
    /**
     * Create or update a rating (Upsert logic).
     * 
     * Triggered when a user submits a review form on a movie details page.
     */
    public function store(Request $request)
    {
        // 1. Ensure security constraints
        $request->validate([
            'movie_id' => 'required|exists:movies,id',
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string',
        ]);

        $userId = Auth::id();
        $movieId = $request->movie_id;

        // 2. Check if this user has already rated this specific movie
        $rating = Rating::where('user_id', $userId)
            ->where('movie_id', $movieId)
            ->first();

        if ($rating) {
            // 3a. If they HAVE rated it, we UPDATE their existing record (Upsert)
            $rating->update([
                'rating' => $request->rating,
                'review' => $request->review,
            ]);

            return back()->with('success', 'Rating updated.');
        }

        // 3b. If they HAVEN'T rated it, we CREATE a new record
        Rating::create([
            'user_id' => $userId,
            'movie_id' => $movieId,
            'rating' => $request->rating,
            'review' => $request->review,
        ]);

        return back()->with('success', 'Rating submitted.');
    }

    /**
     * Delete a rating.
     */
    public function destroy($id)
    {
        // Locate rating, verifying the logged-in user actually owns it!
        $rating = Rating::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $rating->delete();

        return back()->with('success', 'Rating removed.');
    }
}
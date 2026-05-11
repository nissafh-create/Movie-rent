<?php

namespace App\Http\Controllers;

use App\Models\Actor;
use App\Models\Movie;
use Illuminate\Http\Request;

/**
 * ActorController
 * 
 * Handles listing and viewing Actors on the public-facing side.
 */
class ActorController extends Controller
{
    /**
     * Display a searchable, paginated list of all actors.
     * 
     * Accepts query parameters:
     *   - search: keyword to match against first_name or last_name
     */
    public function index(Request $request)
    {
        $query = Actor::withCount('movies');

        // Search by name
        $query->when($request->filled('search'), function ($q) use ($request) {
            $search = $request->search;
            $q->where(function ($q2) use ($search) {
                $q2->where('first_name', 'like', '%' . $search . '%')
                   ->orWhere('last_name', 'like', '%' . $search . '%');
            });
        });

        $actors = $query->orderBy('first_name')->paginate(12)->withQueryString();

        return view('actors.index', compact('actors'));
    }

    /**
     * Display a specific actor's details including:
     * - Number of movies they've worked in
     * - Top 3 genres they're popular for
     * - Last 5 movies (for horizontal scroll)
     */
    public function show(Actor $actor)
    {
        $actor->load(['movies.genre']);

        $movieCount = $actor->movies->count();

        // Top 3 genres: count movies per genre for this actor
        $topGenres = $actor->movies
            ->pluck('genre')
            ->filter()
            ->countBy('name')
            ->sortDesc()
            ->take(3);

        // Last 5 movies (most recent by release_year)
        $recentMovies = $actor->movies
            ->sortByDesc('release_year')
            ->take(5);

        return view('actors.show', compact('actor', 'movieCount', 'topGenres', 'recentMovies'));
    }

    /**
     * Show all movies for a specific actor, with pagination.
     * 
     * Route: GET /actors/{actor}/movies
     */
    public function movies(Actor $actor)
    {
        $movies = $actor->movies()
            ->with(['genre'])
            ->withAvg('ratings', 'rating')
            ->withCount('ratings')
            ->latest('release_year')
            ->paginate(12);

        return view('actors.movies', compact('actor', 'movies'));
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\Genre;
use Illuminate\Http\Request;

/**
 * MovieController
 * 
 * Handles the display of the main Movie entity to the public users.
 * Supports search by title, filtering by genre/year/duration, and sorting.
 */
class MovieController extends Controller
{
    /**
     * Display a filtered, searchable, paginated list of all movies.
     * 
     * Accepts query parameters:
     *   - search: keyword to match against movie title
     *   - genre: genre_id to filter by
     *   - year_from: release year (filters for movies released in or after this year)
     *   - duration: short (< 90min), medium (90-150min), long (> 150min)
     *   - sort: title_asc, title_desc, year_asc, year_desc, rating_desc, price_asc, price_desc, newest
     */
    public function index(Request $request)
    {
        // Start building the query with eager-loaded relationships and average rating
        $query = Movie::with(['genre', 'actors'])
            ->withAvg('ratings', 'rating')
            ->withCount('ratings');

        // --- Search by title ---
        $query->when($request->filled('search'), function ($q) use ($request) {
            $q->where('title', 'like', '%' . $request->search . '%');
        });

        // --- Filter by genre ---
        $query->when($request->filled('genre'), function ($q) use ($request) {
            $q->where('genre_id', $request->genre);
        });

        // --- Filter by release year ---
        $query->when($request->filled('year_from'), function ($q) use ($request) {
            $q->where('release_year', '>=', $request->year_from);
        });

        // --- Filter by duration preset ---
        $query->when($request->filled('duration'), function ($q) use ($request) {
            match ($request->duration) {
                'short'  => $q->where('duration', '<', 90),
                'medium' => $q->whereBetween('duration', [90, 150]),
                'long'   => $q->where('duration', '>', 150),
                default  => null,
            };
        });

        // --- Sorting ---
        $sort = $request->input('sort', 'newest');
        match ($sort) {
            'title_asc'   => $query->orderBy('title', 'asc'),
            'title_desc'  => $query->orderBy('title', 'desc'),
            'year_asc'    => $query->orderBy('release_year', 'asc'),
            'year_desc'   => $query->orderBy('release_year', 'desc'),
            'rating_desc' => $query->orderByDesc('ratings_avg_rating'),
            'price_asc'   => $query->orderBy('price_per_day', 'asc'),
            'price_desc'  => $query->orderBy('price_per_day', 'desc'),
            default       => $query->orderBy('release_year', 'desc')->orderBy('created_at', 'desc'), // 'newest' uses release year then upload date
        };

        // Paginate (12 per page) and preserve query string across pages
        $movies = $query->paginate(12)->withQueryString();

        // Fetch all genres for the filter dropdown
        $genres = Genre::orderBy('name')->get();

        return view('movies.index', compact('movies', 'genres'));
    }

    /**
     * Show details of a specific movie, including actors, ratings, and rental options.
     */
    public function show(Movie $movie)
    {
        // Eager load related data: the movie's genre, its cast of actors, 
        // and its ratings (along with the users who made those ratings).
        $movie->load(['genre', 'actors', 'ratings.user'])
            ->loadAvg('ratings', 'rating')
            ->loadCount('ratings');
        
        return view('movies.show', compact('movie'));
    }
}
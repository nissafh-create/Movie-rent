<?php

namespace App\Http\Controllers;

use App\Models\Genre;
use App\Models\Movie;
use Illuminate\Http\Request;

/**
 * GenreController
 * 
 * Handles the display of Genres and their associated movies.
 */
class GenreController extends Controller
{
    /**
     * Display the index page listing all genres with pagination.
     */
    public function index()
    {
        $genres = Genre::withCount('movies')->paginate(12);
        return view('genres.index', compact('genres'));
    }

    /**
     * Show movies belonging to a specific genre, with pagination.
     * 
     * When a user clicks on a genre, they see a page of movies in that category.
     */
    public function show(Genre $genre)
    {
        $movies = Movie::where('genre_id', $genre->id)
            ->with(['genre', 'actors'])
            ->withAvg('ratings', 'rating')
            ->withCount('ratings')
            ->latest()
            ->paginate(12);

        return view('genres.show', compact('genre', 'movies'));
    }
}
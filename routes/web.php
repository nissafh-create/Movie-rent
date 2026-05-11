<?php

use App\Http\Controllers\MovieController;
use App\Http\Controllers\ActorController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\RentalController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\MovieController as AdminMovieController;
use App\Http\Controllers\Admin\ActorController as AdminActorController;
use App\Http\Controllers\Admin\GenreController as AdminGenreController;
use App\Http\Controllers\Admin\RentalController as AdminRentalController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Models\Movie;
use App\Models\Actor;
use App\Models\Genre;
use App\Models\Rental;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/**
 * ==========================================
 * BREEZE AUTHENTICATION ROUTES
 * ==========================================
 * This requires the routes built by Laravel Breeze for login/registration/passwords.
 */
require __DIR__.'/auth.php';

/**
 * ==========================================
 * PUBLIC GUEST ROUTES
 * ==========================================
 * Anyone can access these pages without logging in.
 */
// The homepage loads the Movie index page
Route::get('/', [MovieController::class, 'index']);

// Movies
Route::get('/movies', [MovieController::class, 'index']);
// {movie} is a Route Parameter. Laravel automatically queries the database for the Movie with that ID.
Route::get('/movies/{movie}', [MovieController::class, 'show']);

// Actors
Route::get('/actors', [ActorController::class, 'index']);
Route::get('/actors/{actor}', [ActorController::class, 'show'])->name('actors.show');
Route::get('/actors/{actor}/movies', [ActorController::class, 'movies'])->name('actors.movies');

// Genres
Route::get('/genres', [GenreController::class, 'index']);
Route::get('/genres/{genre}', [GenreController::class, 'show'])->name('genres.show');


/**
 * ==========================================
 * ROLE-BASED REDIRECTION
 * ==========================================
 * When a user logs in, they hit the `/dashboard` route. This closure checks
 * their role and sends them to their respective portal.
 * Use of `->middleware('auth')` ensures guests are kicked to the login page.
 */
Route::get('/dashboard', function () {
    if (Auth::user()->role === 'admin') {
        return redirect('/admin/dashboard');
    }
    return redirect('/my-rentals');
})->middleware('auth')->name('dashboard');

/**
 * ==========================================
 * AUTHENTICATED USER ROUTES
 * ==========================================
 * These routes require the user to be logged in. The 'auth' middleware is applied 
 * to the entire group, meaning every route inside inherits this protection.
 */
Route::middleware('auth')->group(function () {

    // Rental API Actions
    Route::post('/rentals', [RentalController::class, 'store'])->name('rentals.store');
    Route::post('/rentals/{id}/return', [RentalController::class, 'returnMovie'])->name('rentals.return');
    Route::post('/rentals/{id}/extend', [RentalController::class, 'extend'])->name('rentals.extend');

    // Ratings API Actions
    Route::post('/ratings', [RatingController::class, 'store']);
    Route::delete('/ratings/{rating}', [RatingController::class, 'destroy']);

    // Wallet — User self-service deposit
    Route::post('/wallet/deposit', [WalletController::class, 'deposit'])->name('wallet.deposit');

    // User Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // User's personal rental history page
    Route::get('/my-rentals', [RentalController::class, 'mine'])->name('rentals.mine');

    /**
     * ==========================================
     * ADMIN DASHBOARD ROUTES
     * ==========================================
     * Route::prefix('admin') pushes this entire group under the `/admin/` URL space.
     * e.g. `/admin/movies`, `/admin/users`
     * 
     * The 'admin' middleware (IsAdmin) ensures only users with role='admin'
     * can access any route in this group. Non-admins get a 403 Forbidden page.
     */
    Route::prefix('admin')->middleware('admin')->group(function () {
        
        // Admin Master Dashboard Endpoint
        Route::get('/dashboard', function () {
            // Fetch quick numbers for dashboard widgets
            $stats = [
                'movies' => Movie::count(),
                'actors' => Actor::count(),
                'genres' => Genre::count(),
                'rentals' => Rental::where('status', 'ongoing')->count(),
                'revenue' => Rental::where('payment_status', 'paid')->sum('total_price'),
                'pending_returns' => Rental::where('status', 'ongoing')->count(), // Changed from sum of price to count
            ];

            // Fetch recent activity
            $recentRentals = Rental::with(['user', 'movie'])
                ->latest()
                ->take(10)
                ->get();

            return view('admin.dashboard', compact('stats', 'recentRentals'));
        })->name('admin.dashboard');

        // Note on Route Names: ->name('admin.movies.index') allows us to use `route('admin.movies.index')` 
        // in our HTML blades instead of hardcoding the url `/admin/movies`. If we ever change the URL, 
        // the HTML links won't break!

        // Movie CRUD (Create, Read, Update, Delete) Routes
        Route::get('/movies', [AdminMovieController::class, 'index'])->name('admin.movies.index');
        Route::get('/movies/create', [AdminMovieController::class, 'create'])->name('admin.movies.create');
        Route::post('/movies', [AdminMovieController::class, 'store'])->name('admin.movies.store');
        Route::get('/movies/{movie}/edit', [AdminMovieController::class, 'edit'])->name('admin.movies.edit');
        Route::put('/movies/{movie}', [AdminMovieController::class, 'update'])->name('admin.movies.update');
        Route::delete('/movies/{movie}', [AdminMovieController::class, 'destroy'])->name('admin.movies.destroy');

        // Actor CRUD Routes
        Route::get('/actors', [AdminActorController::class, 'index'])->name('admin.actors.index');
        Route::get('/actors/create', [AdminActorController::class, 'create'])->name('admin.actors.create');
        Route::post('/actors', [AdminActorController::class, 'store'])->name('admin.actors.store');
        Route::get('/actors/{actor}/edit', [AdminActorController::class, 'edit'])->name('admin.actors.edit');
        Route::put('/actors/{actor}', [AdminActorController::class, 'update'])->name('admin.actors.update');
        Route::delete('/actors/{actor}', [AdminActorController::class, 'destroy'])->name('admin.actors.destroy');

        // Genre CRUD Routes
        Route::get('/genres', [AdminGenreController::class, 'index'])->name('admin.genres.index');
        Route::get('/genres/create', [AdminGenreController::class, 'create'])->name('admin.genres.create');
        Route::post('/genres', [AdminGenreController::class, 'store'])->name('admin.genres.store');
        Route::get('/genres/{genre}/edit', [AdminGenreController::class, 'edit'])->name('admin.genres.edit');
        Route::put('/genres/{genre}', [AdminGenreController::class, 'update'])->name('admin.genres.update');
        Route::delete('/genres/{genre}', [AdminGenreController::class, 'destroy'])->name('admin.genres.destroy');

        // Rental CRUD Routes
        Route::get('/rentals', [AdminRentalController::class, 'index'])->name('admin.rentals.index');
        Route::get('/rentals/create', [AdminRentalController::class, 'create'])->name('admin.rentals.create');
        Route::post('/rentals', [AdminRentalController::class, 'store'])->name('admin.rentals.store');
        Route::put('/rentals/{rental}', [AdminRentalController::class, 'update'])->name('admin.rentals.update');
        Route::delete('/rentals/{rental}', [AdminRentalController::class, 'destroy'])->name('admin.rentals.destroy');

        // User CRUD Routes
        Route::get('/users', [AdminUserController::class, 'index'])->name('admin.users.index');
        Route::get('/users/create', [AdminUserController::class, 'create'])->name('admin.users.create');
        Route::post('/users', [AdminUserController::class, 'store'])->name('admin.users.store');
        Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('admin.users.edit');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('admin.users.update');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('admin.users.destroy');
        Route::post('/users/{user}/wallet', [AdminUserController::class, 'updateWallet'])->name('admin.users.wallet');
    });
});

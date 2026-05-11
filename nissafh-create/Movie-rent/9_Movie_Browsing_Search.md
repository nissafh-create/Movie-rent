# Movie Browsing & Search

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/Admin/MovieController.php](app/Http/Controllers/Admin/MovieController.php)
- [app/Http/Controllers/MovieController.php](app/Http/Controllers/MovieController.php)
- [app/Http/Controllers/RatingController.php](app/Http/Controllers/RatingController.php)
- [app/Http/Controllers/RentalController.php](app/Http/Controllers/RentalController.php)
- [app/Models/Actor.php](app/Models/Actor.php)
- [app/Models/Movie.php](app/Models/Movie.php)
- [app/Models/Rating.php](app/Models/Rating.php)
- [app/Models/Rental.php](app/Models/Rental.php)
- [resources/views/movies/index.blade.php](resources/views/movies/index.blade.php)
- [resources/views/movies/show.blade.php](resources/views/movies/show.blade.php)

</details>



The public-facing movie catalog is the primary interface for users to discover and explore the movie collection. This system provides a comprehensive filtering pipeline, detailed movie profiles, and the integration of user-generated ratings and rental actions.

## Movie Index & Filtering Pipeline

The movie catalog is served by `MovieController@index`, which implements a dynamic query builder to handle search, categorization, and sorting.

### Filter Logic
The filtering system uses the `when()` method on the Eloquent query builder to conditionally apply constraints based on the `Request` parameters [app/Http/Controllers/MovieController.php:27-58]().

| Parameter | Logic | Implementation |
|:---|:---|:---|
| `search` | Partial title match | `where('title', 'like', '%' . $request->search . '%')` |
| `genre` | Exact ID match | `where('genre_id', $request->genre)` |
| `year_from` | Minimum release year | `where('release_year', '>=', $request->year_from)` |
| `duration` | Range presets | `match` expression for 'short' (<90), 'medium' (90-150), or 'long' (>150) |

### Sorting & Pagination
The application defaults to a "newest" sort (by release year and creation date) but allows users to override this via the `sort` parameter [app/Http/Controllers/MovieController.php:59-70](). Results are paginated at 12 items per page, preserving the filter query string across page links [app/Http/Controllers/MovieController.php:72-73]().

### Data Flow: Catalog Request
The following diagram illustrates how the `MovieController` interacts with the `Movie` model and the view layer to render the catalog.

**Movie Catalog Rendering Flow**
```mermaid
sequenceDiagram
    participant U as User Browser
    participant C as MovieController@index
    participant M as Movie Model
    participant V as movies/index.blade.php

    U->>C: GET /movies?genre=1&sort=rating_desc
    C->>M: with(['genre', 'actors'])
    C->>M: withAvg('ratings', 'rating')
    C->>M: withCount('ratings')
    M-->>C: Collection (Paginated)
    C->>V: view(movies, genres)
    V-->>U: HTML Page
```
Sources: [app/Http/Controllers/MovieController.php:15-79](), [resources/views/movies/index.blade.php:11-78]()

---

## Movie Detail Page

The `MovieController@show` method handles the display of individual movie profiles. It eager-loads relationships to minimize database queries (N+1 prevention) [app/Http/Controllers/MovieController.php:84-93]().

### Detail Page Components
1.  **Metadata Display**: Shows title, release year, duration, and price per day [resources/views/movies/show.blade.php:38-69]().
2.  **Cast List**: Displays associated actors with links to their profiles [resources/views/movies/show.blade.php:76-89]().
3.  **Ratings Summary**: Displays the average star rating and total review count [resources/views/movies/show.blade.php:43-53]().
4.  **Rental Interface**: A context-aware section that changes based on the user's rental status and wallet balance [resources/views/movies/show.blade.php:92-145]().

### Ratings Logic
Ratings are handled by the `RatingController`. The system uses an "upsert" pattern: if a user has already rated a movie, the existing record is updated; otherwise, a new one is created [app/Http/Controllers/RatingController.php:21-57]().

**Rating Entity Relationship**
```mermaid
classDiagram
    class Movie {
        +int id
        +string title
        +decimal price_per_day
    }
    class Rating {
        +int id
        +int user_id
        +int movie_id
        +int rating (1-5)
        +text review
    }
    class User {
        +int id
        +string name
    }
    Movie "1" -- "*" Rating : hasMany
    User "1" -- "*" Rating : hasMany
```
Sources: [app/Models/Movie.php:67-70](), [app/Models/Rating.php:13-39](), [app/Http/Controllers/RatingController.php:33-54]()

---

## Poster Image Resolution

The application supports both external URLs (for seeded/placeholder data) and local storage paths (for admin-uploaded files).

### Logic Implementation
In both the index and show views, the `src` attribute for movie posters is determined by checking the string prefix:
*   **External**: If the path starts with `http://` or `https://`, it is used directly [resources/views/movies/show.blade.php:24]().
*   **Internal**: Otherwise, it is treated as a local path in the `public` disk and resolved via `asset('storage/' . $movie->poster)` [resources/views/movies/show.blade.php:24]().

### Admin Upload Handling
When an admin updates a movie poster, the `Admin\MovieController` handles the physical file storage and ensures the old file is deleted from the disk to prevent storage bloat [app/Http/Controllers/Admin/MovieController.php:108-115]().

**Poster Resolution Logic**
```mermaid
graph TD
    A["Movie->poster value"] --> B{"Starts with http?"}
    B -- "Yes" --> C["Use raw string as URL"]
    B -- "No" --> D["Prepend asset('storage/...')"]
    C --> E["Render <img> tag"]
    D --> E
```
Sources: [resources/views/movies/show.blade.php:23-31](), [resources/views/movies/index.blade.php:100-109](), [app/Http/Controllers/Admin/MovieController.php:61-64]()

---

## Rental Limit & Availability Logic

The detail page performs checks to determine if a user is eligible to rent the movie [resources/views/movies/show.blade.php:93-104]():

1.  **Duplicate Check**: Prevents renting the same movie if an `ongoing` rental already exists [app/Http/Controllers/RentalController.php:49-56]().
2.  **Concurrency Limit**: Enforces a maximum of 3 `ongoing` rentals per user [app/Http/Controllers/RentalController.php:39-46]().
3.  **Wallet Check**: Verifies the user has sufficient funds for the selected duration [app/Http/Controllers/RentalController.php:63-65]().

Sources: [app/Http/Controllers/RentalController.php:28-84](), [resources/views/movies/show.blade.php:107-111]()
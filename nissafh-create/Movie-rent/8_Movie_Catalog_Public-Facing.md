# Movie Catalog (Public-Facing)

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/ActorController.php](app/Http/Controllers/ActorController.php)
- [app/Http/Controllers/Admin/MovieController.php](app/Http/Controllers/Admin/MovieController.php)
- [app/Http/Controllers/MovieController.php](app/Http/Controllers/MovieController.php)
- [app/Http/Controllers/RentalController.php](app/Http/Controllers/RentalController.php)
- [resources/views/actors/index.blade.php](resources/views/actors/index.blade.php)
- [resources/views/actors/movies.blade.php](resources/views/actors/movies.blade.php)
- [resources/views/actors/show.blade.php](resources/views/actors/show.blade.php)
- [resources/views/genres/show.blade.php](resources/views/genres/show.blade.php)
- [resources/views/movies/index.blade.php](resources/views/movies/index.blade.php)
- [resources/views/movies/show.blade.php](resources/views/movies/show.blade.php)

</details>



The public-facing movie catalog provides an interface for users to discover, filter, and view details about available movies, actors, and genres. This subsystem is designed to handle high-volume browsing while providing rich metadata such as average ratings, filmographies, and genre-specific listings.

### Overview of Public Subsystems

The catalog is divided into three primary entities, each managed by a dedicated controller and set of views.

| Entity | Controller | Primary Views | Key Features |
|:---|:---|:---|:---|
| **Movies** | `MovieController` | `index`, `show` | Search, filtering, rental logic integration, average ratings. |
| **Actors** | `ActorController` | `index`, `show`, `movies` | Name search, filmography stats, paginated movie listings. |
| **Genres** | `GenreController` | `index`, `show` | Categorized browsing, genre-specific movie grids. |

For technical details on the filtering pipeline and detail pages, see [Movie Browsing & Search](#3.1).
For technical details on actor profiles and genre views, see [Genres & Actors (Public Views)](#3.2).

### System Flow & Entity Relationships

The following diagram illustrates how a user navigates from the high-level catalog to specific detail pages and eventually into the rental system.

**Catalog Navigation Flow**
```mermaid
graph TD
    subgraph "Public Discovery Space"
        A["MovieController@index"] -- "filters" --> A
        A -- "select movie" --> B["MovieController@show"]
        B -- "click actor" --> C["ActorController@show"]
        C -- "view all" --> D["ActorController@movies"]
        B -- "click genre" --> E["GenreController@show"]
    end

    subgraph "Code Entity Space"
        B -- "POST /rentals" --> F["RentalController@store"]
        B -- "POST /ratings" --> G["RatingController@store"]
    end

    style A stroke-dasharray: 5 5
    style B stroke-width: 2px
```
Sources: [app/Http/Controllers/MovieController.php:15-94](), [app/Http/Controllers/ActorController.php:14-84](), [app/Http/Controllers/RentalController.php:28-84]()

### Movie Browsing & Search
The `MovieController` serves as the entry point for the application. It implements a complex filtering pipeline in the `index` method [app/Http/Controllers/MovieController.php:27-79](), allowing users to narrow down results by title, genre, release year, and duration presets.

The movie detail page (`show` view) aggregates data from multiple relationships:
*   **Ratings**: Displays a calculated average using `withAvg('ratings', 'rating')` [app/Http/Controllers/MovieController.php:31-32]().
*   **Cast**: Lists actors linked via the `actor_movie` pivot table [resources/views/movies/show.blade.php:76-89]().
*   **Rental Logic**: Authenticated users see a rental form that calculates total price based on `price_per_day` and selected duration [resources/views/movies/show.blade.php:112-145]().

For details, see [Movie Browsing & Search](#3.1).

### Genres & Actors
The application provides dedicated directories for actors and genres to enhance discoverability. 

The `ActorController` provides a profile view (`show`) that calculates "Top Genres" for an actor by counting occurrences of genres within their filmography [app/Http/Controllers/ActorController.php:52-58](). It also provides a dedicated paginated list of all movies for a specific actor [app/Http/Controllers/ActorController.php:73-83]().

**Actor Data Resolution**
```mermaid
classDiagram
    class ActorController {
        +index(Request)
        +show(Actor)
        +movies(Actor)
    }
    class Actor {
        +first_name
        +last_name
        +photo
    }
    class Movie {
        +title
        +release_year
    }
    ActorController ..> Actor : query
    Actor "1" *-- "many" Movie : filmography
```
Sources: [app/Http/Controllers/ActorController.php:14-84](), [resources/views/actors/show.blade.php:41-63]()

For details, see [Genres & Actors (Public Views)](#3.2).

### Image Resolution Logic
Both movies and actors share a common logic for displaying images. The system checks if the `poster` or `photo` field is a full URL (external) or a local path (stored in `public` disk) [resources/views/movies/show.blade.php:24-26]().

```php
// Example of logic used in views/movies/show.blade.php and views/actors/show.blade.php
Str::startsWith($movie->poster, ['http://', 'https://']) 
    ? $movie->poster 
    : asset('storage/' . $movie->poster)
```
Sources: [resources/views/movies/show.blade.php:24-26](), [resources/views/actors/show.blade.php:12-14]()
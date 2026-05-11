# Genres & Actors (Public Views)

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/ActorController.php](app/Http/Controllers/ActorController.php)
- [app/Http/Controllers/GenreController.php](app/Http/Controllers/GenreController.php)
- [app/Models/Genre.php](app/Models/Genre.php)
- [database/seeders/AdminUserSeeder.php](database/seeders/AdminUserSeeder.php)
- [database/seeders/DatabaseSeeder.php](database/seeders/DatabaseSeeder.php)
- [database/seeders/GenreSeeder.php](database/seeders/GenreSeeder.php)
- [resources/views/actors/index.blade.php](resources/views/actors/index.blade.php)
- [resources/views/actors/movies.blade.php](resources/views/actors/movies.blade.php)
- [resources/views/actors/show.blade.php](resources/views/actors/show.blade.php)
- [resources/views/genres/index.blade.php](resources/views/genres/index.blade.php)
- [resources/views/genres/show.blade.php](resources/views/genres/show.blade.php)

</details>



The public views for Genres and Actors provide users with alternative discovery paths for the movie catalog. While the primary movie index offers filters, the Genre and Actor subsystems allow users to explore content based on specific categories or the filmographies of their favorite performers.

## Genre Exploration

The genre system categorizes movies into distinct groups (e.g., Action, Comedy, Horror). Users can browse a directory of all available genres or view a filtered list of movies belonging to a specific genre.

### Genre Index & Detail
The `GenreController` handles the retrieval of genres and their associated movies. The index view displays all genres with a count of how many movies are assigned to each, using the `withCount('movies')` Eloquent method [app/Http/Controllers/GenreController.php:21-21]().

When a user selects a specific genre, the `show` method retrieves movies filtered by `genre_id`, including average ratings and total rating counts for display in the grid [app/Http/Controllers/GenreController.php:32-37]().

### Data Flow: Genre Navigation
The following diagram illustrates the flow from the genre list to a specific genre's movie catalog.

**Genre Navigation Logic**
```mermaid
graph TD
    subgraph "Web Routes"
        R1["GET /genres"] --> C1["GenreController@index"]
        R2["GET /genres/{id}"] --> C2["GenreController@show"]
    end

    subgraph "Controller Logic"
        C1 --> M1["Genre::withCount('movies')"]
        C2 --> M2["Movie::where('genre_id', id)"]
        M2 --> M3["withAvg('ratings', 'rating')"]
    end

    subgraph "View Layer"
        C1 --> V1["genres.index"]
        C2 --> V2["genres.show"]
        V1 -- "User clicks Genre Card" --> R2
    end
```
Sources: [app/Http/Controllers/GenreController.php:14-41](), [resources/views/genres/index.blade.php:13-36](), [resources/views/genres/show.blade.php:30-59]()

### Genre UI Components
The application uses a specialized Blade component, `<x-genre-icon>`, to render icons based on the `icon` string stored in the database [resources/views/genres/index.blade.php:18-18](). The `GenreSeeder` populates these icons with standard Heroicons identifiers (e.g., 'bolt' for Action, 'face-smile' for Comedy) [database/seeders/GenreSeeder.php:16-28]().

## Actor Directory & Search

The `ActorController` provides a searchable directory of all actors. The `index` method implements a keyword search that matches against the `first_name` or `last_name` columns using SQL `LIKE` operators [app/Http/Controllers/ActorController.php:27-33]().

### Actor Search Implementation
The search logic is encapsulated within a `when` closure, ensuring the filter is only applied if the `search` query parameter is present in the request [app/Http/Controllers/ActorController.php:27-27](). Results are ordered alphabetically by first name and paginated in sets of 12 [app/Http/Controllers/ActorController.php:35-35]().

| Feature | Implementation | File |
| :--- | :--- | :--- |
| **Search Logic** | `where('first_name', 'like', ...)` | [app/Http/Controllers/ActorController.php:30-31]() |
| **Movie Count** | `withCount('movies')` | [app/Http/Controllers/ActorController.php:24-24]() |
| **Pagination** | `paginate(12)->withQueryString()` | [app/Http/Controllers/ActorController.php:35-35]() |

Sources: [app/Http/Controllers/ActorController.php:14-38](), [resources/views/actors/index.blade.php:7-23]()

## Actor Profiles & Filmography

The actor profile page (`actors.show`) serves as a comprehensive overview of an actor's career within the platform. It combines static biographical data with dynamic statistics and a preview of their filmography.

### Profile Statistics & Logic
The `show(Actor $actor)` method performs several data aggregations:
1.  **Total Movie Count**: Calculated from the loaded `movies` relationship [app/Http/Controllers/ActorController.php:50-50]().
2.  **Top Genres**: Determines the top 3 genres the actor is "Popular For" by plucking genres from their movies, counting occurrences, and sorting in descending order [app/Http/Controllers/ActorController.php:53-58]().
3.  **Recent Movies**: Retrieves the 5 most recent movies based on `release_year` for a horizontal scroll preview [app/Http/Controllers/ActorController.php:61-63]().

### Full Filmography Listing
If an actor has more than 5 movies, a "View All" button links to the `actors.movies` route [resources/views/actors/show.blade.php:97-105](). This dedicated page provides a paginated grid of every movie the actor has appeared in, including average ratings and pricing [app/Http/Controllers/ActorController.php:73-80]().

**Actor Data Entity Space**
```mermaid
classDiagram
    class ActorController {
        +index(Request)
        +show(Actor)
        +movies(Actor)
    }
    class Actor {
        +string first_name
        +string last_name
        +date birth_date
        +string photo
        +string description
    }
    class ActorMoviesView {
        +Pagination links()
        +Average Ratings
    }

    ActorController ..> Actor : Queries
    ActorController ..> ActorMoviesView : Renders
    Actor "1" -- "*" Movie : Belongs to Many
```
Sources: [app/Http/Controllers/ActorController.php:46-83](), [resources/views/actors/show.blade.php:41-63](), [resources/views/actors/movies.blade.php:28-66]()

### Image Handling
For both genres and actors, the views handle image resolution (posters and profile photos) by checking if the path is an external URL or a local storage path. If `Str::startsWith($path, ['http://', 'https://'])` is true, it uses the raw path; otherwise, it generates a URL using `asset('storage/' . $path)` [resources/views/actors/show.blade.php:12-12](), [resources/views/genres/show.blade.php:35-35]().
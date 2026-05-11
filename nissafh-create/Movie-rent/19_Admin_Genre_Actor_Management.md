# Admin Genre & Actor Management

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/Admin/ActorController.php](app/Http/Controllers/Admin/ActorController.php)
- [app/Http/Controllers/Admin/GenreController.php](app/Http/Controllers/Admin/GenreController.php)
- [database/migrations/2026_04_18_142935_create_genres_table.php](database/migrations/2026_04_18_142935_create_genres_table.php)
- [database/migrations/2026_04_18_143321_create_actors_table.php](database/migrations/2026_04_18_143321_create_actors_table.php)
- [database/migrations/2026_04_18_143804_create_movies_table.php](database/migrations/2026_04_18_143804_create_movies_table.php)
- [resources/views/admin/actors/create.blade.php](resources/views/admin/actors/create.blade.php)
- [resources/views/admin/actors/edit.blade.php](resources/views/admin/actors/edit.blade.php)
- [resources/views/admin/actors/index.blade.php](resources/views/admin/actors/index.blade.php)
- [resources/views/admin/genres/create.blade.php](resources/views/admin/genres/create.blade.php)
- [resources/views/admin/genres/edit.blade.php](resources/views/admin/genres/edit.blade.php)
- [resources/views/admin/genres/index.blade.php](resources/views/admin/genres/index.blade.php)

</details>



The admin portal provides dedicated interfaces for managing the metadata that categorizes and populates the movie catalog. This section covers the administrative CRUD (Create, Read, Update, Delete) operations for **Genres** and **Actors**, which are essential for maintaining the relational integrity of the movie database.

## Admin Genre Management

The `Admin\GenreController` handles the lifecycle of movie categories. Each genre consists of a unique name, an optional description, and an emoji-based icon used throughout the UI.

### Implementation Details
The genre management system utilizes standard Laravel resource patterns. The index view displays a list of genres with a count of associated movies, calculated via Eloquent relationships [resources/views/admin/genres/index.blade.php:38-38]().

| Feature | Implementation |
| :--- | :--- |
| **Controller** | `App\Http\Controllers\Admin\GenreController` [app/Http/Controllers/Admin/GenreController.php:14-14]() |
| **Data Fetching** | Uses `Genre::with('movies')->paginate(15)` to optimize query count for the movie tally [app/Http/Controllers/Admin/GenreController.php:21-21]() |
| **Icon Display** | Rendered via the `<x-genre-icon>` Blade component [resources/views/admin/genres/index.blade.php:34-34]() |
| **Validation** | Requires `name` (string), allows optional `description` and `icon` [app/Http/Controllers/Admin/GenreController.php:38-42]() |

### Genre Data Flow
The following diagram illustrates the flow from the Admin UI through the controller to the `genres` table.

**Genre CRUD Entity Map**
```mermaid
graph TD
    subgraph "Admin UI (Blade Views)"
        A["admin.genres.index"] -- "DELETE" --> B["admin.genres.destroy"]
        C["admin.genres.create"] -- "POST" --> D["admin.genres.store"]
        E["admin.genres.edit"] -- "PUT" --> F["admin.genres.update"]
    end

    subgraph "App\Http\Controllers\Admin\GenreController"
        D --> D1["store(Request $request)"]
        F --> F1["update(Request $request, Genre $genre)"]
        B --> B1["destroy(Genre $genre)"]
    end

    subgraph "Database (genres table)"
        D1 --> DB[("id, name, description, icon")]
        F1 --> DB
        B1 --> DB
    end
```
**Sources:** [app/Http/Controllers/Admin/GenreController.php:1-75](), [database/migrations/2026_04_18_142935_create_genres_table.php:14-21]()

## Admin Actor Management

The `Admin\ActorController` manages the database of performers. Unlike genres, actors require more detailed metadata including separate name fields, birth dates, and external photo URLs.

### Actor Schema & Validation
Actors are stored in the `actors` table with indexes on both `first_name` and `last_name` to facilitate efficient searching in the admin panel and public directory [database/migrations/2026_04_18_143321_create_actors_table.php:17-18]().

The `store` and `update` methods enforce the following validation rules:
*   `first_name` & `last_name`: Required, string, max 255 characters [app/Http/Controllers/Admin/ActorController.php:39-40]().
*   `birth_date`: Optional, must be a valid date format [app/Http/Controllers/Admin/ActorController.php:41-41]().
*   `photo`: Optional, string (URL), max 2048 characters [app/Http/Controllers/Admin/ActorController.php:42-42]().
*   `description`: Optional, string for biographical information [app/Http/Controllers/Admin/ActorController.php:43-43]().

### Actor Management Implementation
The index view provides a summary of the actor's profile, including a thumbnail of their photo (or an "N/A" placeholder) and a count of movies they are credited in [resources/views/admin/actors/index.blade.php:34-42]().

**Actor Management Logic**
```mermaid
sequenceDiagram
    participant Admin as "Admin User"
    participant AC as "Admin\ActorController"
    participant M as "Actor Model"
    participant DB as "actors Table"

    Admin->>AC: index()
    AC->>M: with('movies')->latest()->paginate(15)
    M-->>Admin: Render admin.actors.index

    Admin->>AC: store(validated_data)
    AC->>M: create()
    M->>DB: INSERT INTO actors
    DB-->>Admin: Redirect with success message

    Admin->>AC: destroy(actor_id)
    AC->>M: delete()
    M->>DB: DELETE FROM actors
```
**Sources:** [app/Http/Controllers/Admin/ActorController.php:19-85](), [resources/views/admin/actors/index.blade.php:1-66]()

## Relational Constraints & UI Components

### Movie Count Display
Both controllers utilize Eager Loading (`with('movies')`) to prevent N+1 query issues when displaying the movie count for each entity in the list views [app/Http/Controllers/Admin/GenreController.php:21-21](), [app/Http/Controllers/Admin/ActorController.php:21-21](). This data is accessed via the `$genre->movies->count()` and `$actor->movies->count()` calls in the Blade templates [resources/views/admin/genres/index.blade.php:38-38](), [resources/views/admin/actors/index.blade.php:42-42]().

### Deletion Behavior
*   **Genres:** The `movies` table uses a `nullOnDelete()` constraint on the `genre_id` foreign key [database/migrations/2026_04_18_143804_create_movies_table.php:30-30](). Deleting a genre will not delete the associated movies; it will simply set their genre to `NULL`.
*   **Actors:** Deleting an actor will remove their association with movies in the `actor_movie` pivot table (handled by database cascade or Eloquent cleanup), but will not delete the movies themselves.

### Common View Elements
Both management modules share consistent UI patterns:
1.  **Pagination:** Both lists are paginated at 15 items per page using Tailwind-styled links [resources/views/admin/genres/index.blade.php:57-57](), [resources/views/admin/actors/index.blade.php:61-61]().
2.  **Confirmation:** Destructive actions (Delete) include a JavaScript `confirm()` prompt to prevent accidental data loss [resources/views/admin/genres/index.blade.php:42-42](), [resources/views/admin/actors/index.blade.php:46-46]().
3.  **Layout:** Both modules extend the `<x-admin-layout>` component for consistent navigation and sidebar access [resources/views/admin/genres/index.blade.php:1-1](), [resources/views/admin/actors/index.blade.php:1-1]().

**Sources:** [database/migrations/2026_04_18_143804_create_movies_table.php:30-30](), [app/Http/Controllers/Admin/GenreController.php:21-21](), [app/Http/Controllers/Admin/ActorController.php:21-21]()
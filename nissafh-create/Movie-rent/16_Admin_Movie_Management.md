# Admin Movie Management

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/Admin/MovieController.php](app/Http/Controllers/Admin/MovieController.php)
- [app/Http/Controllers/MovieController.php](app/Http/Controllers/MovieController.php)
- [database/migrations/2026_04_18_142935_create_genres_table.php](database/migrations/2026_04_18_142935_create_genres_table.php)
- [database/migrations/2026_04_18_143321_create_actors_table.php](database/migrations/2026_04_18_143321_create_actors_table.php)
- [database/migrations/2026_04_18_143804_create_movies_table.php](database/migrations/2026_04_18_143804_create_movies_table.php)
- [database/migrations/2026_04_24_104803_add_price_per_day_to_movies_table.php](database/migrations/2026_04_24_104803_add_price_per_day_to_movies_table.php)
- [database/migrations/2026_04_24_104805_add_payment_fields_to_rentals_table.php](database/migrations/2026_04_24_104805_add_payment_fields_to_rentals_table.php)
- [database/migrations/2026_04_24_111301_add_rental_days_and_due_date_to_rentals_table.php](database/migrations/2026_04_24_111301_add_rental_days_and_due_date_to_rentals_table.php)
- [database/migrations/2026_04_25_211239_update_rentals_status_and_add_soft_deletes_to_movies.php](database/migrations/2026_04_25_211239_update_rentals_status_and_add_soft_deletes_to_movies.php)
- [resources/views/admin/movies/create.blade.php](resources/views/admin/movies/create.blade.php)
- [resources/views/admin/movies/edit.blade.php](resources/views/admin/movies/edit.blade.php)
- [resources/views/admin/movies/index.blade.php](resources/views/admin/movies/index.blade.php)

</details>



The **Admin Movie Management** system provides administrative users with full CRUD (Create, Read, Update, Delete) capabilities over the movie catalog. This subsystem manages complex data relationships, including many-to-many associations with actors, file storage for movie posters, and business logic for handling ongoing rentals when a movie is removed from the platform.

## 1. Controller Implementation

The core logic resides in `App\Http\Controllers\Admin\MovieController`. This controller is restricted to users with administrative privileges (typically enforced via the `IsAdmin` middleware in the routing layer).

### Key Actions and Data Flow

| Action | Method | Logic Summary |
|:---|:---|:---|
| `index` | GET | Retrieves a paginated list (15 per page) of movies, eager-loading `genre` and `actors` relationships [app/Http/Controllers/Admin/MovieController.php:22-27](). |
| `store` | POST | Validates input, handles file upload to the `public` disk, creates the `Movie` record, and syncs actor IDs to the pivot table [app/Http/Controllers/Admin/MovieController.php:45-76](). |
| `update` | PUT | Updates movie attributes, manages image replacement (deleting old files to prevent storage bloat), and updates the actor pivot table using `sync()` [app/Http/Controllers/Admin/MovieController.php:92-131](). |
| `destroy` | DELETE | Executes a database transaction to refund users for ongoing rentals, cancels those rentals, deletes the poster file, and soft-deletes the movie [app/Http/Controllers/Admin/MovieController.php:138-165](). |

**Sources:** [app/Http/Controllers/Admin/MovieController.php:17-167]()

## 2. File Upload and Storage

Movie posters are stored using Laravel's `Storage` facade. When a new image is uploaded via the `poster` field in the `create` or `edit` forms, the system performs the following:

1.  **Validation:** Ensures the file is an image (jpg, jpeg, png, webp) and does not exceed 2048 KB [app/Http/Controllers/Admin/MovieController.php:55]().
2.  **Storage:** The file is saved to the `posters` directory on the `public` disk [app/Http/Controllers/Admin/MovieController.php:63]().
3.  **Cleanup:** During an update, if a new poster is provided, the previous file is deleted from the disk using `Storage::disk('public')->delete()` [app/Http/Controllers/Admin/MovieController.php:111-112]().
4.  **Path Resolution:** In Blade views, paths are resolved using `asset('storage/' . $movie->poster)` unless the path is an external URL [resources/views/admin/movies/edit.blade.php:102]().

**Sources:** [app/Http/Controllers/Admin/MovieController.php:61-64](), [app/Http/Controllers/Admin/MovieController.php:108-115](), [resources/views/admin/movies/edit.blade.php:98-110]()

## 3. Actor Pivot Synchronization

The relationship between Movies and Actors is many-to-many. The admin interface uses a multiple-select input to manage this relationship [resources/views/admin/movies/create.blade.php:82-93]().

The synchronization logic uses the Eloquent `sync()` method:
*   **Update with selection:** `sync($request->actors)` adds new associations and removes ones not present in the request [app/Http/Controllers/Admin/MovieController.php:124]().
*   **Empty selection:** If no actors are selected, `detach()` is called to clear the pivot table for that movie [app/Http/Controllers/Admin/MovieController.php:127]().

**Sources:** [app/Http/Controllers/Admin/MovieController.php:120-128](), [resources/views/admin/movies/edit.blade.php:81-95]()

## 4. Deletion and Refund Flow

When an administrator deletes a movie, the system must protect users who currently have an "ongoing" rental. This process is wrapped in a database transaction to ensure data integrity [app/Http/Controllers/Admin/MovieController.php:140]().

### Refund Logic Diagram

The following diagram illustrates the transition from the `destroy` request to the financial and status updates in the database.

**Movie Deletion & Refund Process**
```mermaid
sequenceDiagram
    participant A as Admin\MovieController
    participant DB as Database (Transaction)
    participant S as Storage Disk

    A->>DB: Query ongoing rentals for Movie
    loop For each Rental
        A->>DB: increment(users.wallet_balance, total_price)
        A->>DB: update(rentals.status = 'cancelled')
    end
    A->>S: delete(movie.poster)
    A->>DB: delete(movie) (Soft Delete)
    DB-->>A: Commit Transaction
```

**Sources:** [app/Http/Controllers/Admin/MovieController.php:138-165](), [database/migrations/2026_04_25_211239_update_rentals_status_and_add_soft_deletes_to_movies.php:15-20]()

## 5. Database Schema & Soft Deletes

The `movies` table includes several key columns added through successive migrations:
*   **Base Fields:** `title`, `description`, `release_year`, `duration`, and `poster` [database/migrations/2026_04_18_143804_create_movies_table.php:17-27]().
*   **Pricing:** `price_per_day` (decimal 8,2) allows per-movie pricing [database/migrations/2026_04_24_104803_add_price_per_day_to_movies_table.php:18]().
*   **Soft Deletes:** The `deleted_at` column allows movies to be removed from the public catalog while preserving historical rental records [database/migrations/2026_04_25_211239_update_rentals_status_and_add_soft_deletes_to_movies.php:16]().

### Entity Relationship Context

**Admin Management Entity Map**
```mermaid
classDiagram
    class MovieController {
        +index()
        +store(Request)
        +update(Request, Movie)
        +destroy(Movie)
    }
    class Movie {
        +string title
        +decimal price_per_day
        +datetime deleted_at
    }
    class Rental {
        +string status
        +decimal total_price
    }
    class User {
        +decimal wallet_balance
    }

    MovieController ..> Movie : Manages
    Movie "1" -- "*" Rental : hasMany
    Rental "*" -- "1" User : belongsTo
    Movie "*" -- "*" Actor : belongsToMany (Pivot)
```

**Sources:** [database/migrations/2026_04_18_143804_create_movies_table.php:14-36](), [database/migrations/2026_04_24_104803_add_price_per_day_to_movies_table.php:15-20](), [database/migrations/2026_04_25_211239_update_rentals_status_and_add_soft_deletes_to_movies.php:12-21]()
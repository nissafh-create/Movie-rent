# Glossary

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/Admin/GenreController.php](app/Http/Controllers/Admin/GenreController.php)
- [app/Http/Controllers/Admin/RentalController.php](app/Http/Controllers/Admin/RentalController.php)
- [app/Http/Controllers/Admin/UserController.php](app/Http/Controllers/Admin/UserController.php)
- [app/Http/Controllers/Auth/RegisteredUserController.php](app/Http/Controllers/Auth/RegisteredUserController.php)
- [app/Http/Controllers/RatingController.php](app/Http/Controllers/RatingController.php)
- [app/Http/Middleware/IsAdmin.php](app/Http/Middleware/IsAdmin.php)
- [app/Models/Actor.php](app/Models/Actor.php)
- [app/Models/Genre.php](app/Models/Genre.php)
- [app/Models/Movie.php](app/Models/Movie.php)
- [app/Models/Rating.php](app/Models/Rating.php)
- [app/Models/Rental.php](app/Models/Rental.php)
- [bootstrap/app.php](bootstrap/app.php)
- [composer.lock](composer.lock)
- [database/migrations/2026_04_24_104803_add_price_per_day_to_movies_table.php](database/migrations/2026_04_24_104803_add_price_per_day_to_movies_table.php)
- [database/migrations/2026_04_24_104805_add_payment_fields_to_rentals_table.php](database/migrations/2026_04_24_104805_add_payment_fields_to_rentals_table.php)
- [database/migrations/2026_04_24_111301_add_rental_days_and_due_date_to_rentals_table.php](database/migrations/2026_04_24_111301_add_rental_days_and_due_date_to_rentals_table.php)
- [database/migrations/2026_04_25_211239_update_rentals_status_and_add_soft_deletes_to_movies.php](database/migrations/2026_04_25_211239_update_rentals_status_and_add_soft_deletes_to_movies.php)
- [database/seeders/AdminUserSeeder.php](database/seeders/AdminUserSeeder.php)
- [database/seeders/DatabaseSeeder.php](database/seeders/DatabaseSeeder.php)
- [database/seeders/GenreSeeder.php](database/seeders/GenreSeeder.php)
- [resources/views/admin/dashboard.blade.php](resources/views/admin/dashboard.blade.php)
- [resources/views/admin/genres/create.blade.php](resources/views/admin/genres/create.blade.php)
- [resources/views/admin/genres/edit.blade.php](resources/views/admin/genres/edit.blade.php)
- [resources/views/admin/genres/index.blade.php](resources/views/admin/genres/index.blade.php)
- [resources/views/admin/rentals/create.blade.php](resources/views/admin/rentals/create.blade.php)
- [resources/views/admin/rentals/index.blade.php](resources/views/admin/rentals/index.blade.php)
- [resources/views/admin/users/create.blade.php](resources/views/admin/users/create.blade.php)
- [resources/views/admin/users/edit.blade.php](resources/views/admin/users/edit.blade.php)
- [resources/views/admin/users/index.blade.php](resources/views/admin/users/index.blade.php)
- [resources/views/rentals/mine.blade.php](resources/views/rentals/mine.blade.php)
- [routes/auth.php](routes/auth.php)
- [routes/web.php](routes/web.php)

</details>



This page provides definitions for domain-specific terms, architectural patterns, and technical jargon used within the Movie Rent codebase. It serves as a reference for onboarding engineers to understand how business logic maps to technical implementation.

## Domain Concepts

### Rental Lifecycle
The core business process where a `User` pays a daily rate to access a `Movie`.
*   **Ongoing**: A rental that has been paid for and is currently within its `due_date` window or is overdue but not yet returned [app/Models/Rental.php:21-25]().
*   **Returned**: A completed rental where the `return_date` has been recorded [resources/views/admin/rentals/index.blade.php:57-59]().
*   **Extension**: The process of adding `extra_days` to an existing rental by deducting additional funds from the `wallet_balance` [app/Http/Controllers/RentalController.php:81]().

### Wallet System
A virtual credit system allowing users to deposit funds and spend them on rentals.
*   **Wallet Balance**: A `decimal(10,2)` field on the `users` table representing available funds [app/Http/Controllers/Admin/UserController.php:112]().
*   **Credit/Debit**: Admins can manually adjust balances (positive for credit, negative for debit) via the `updateWallet` method [app/Http/Controllers/Admin/UserController.php:105-123]().
*   **Balance Floor**: The system prevents the `wallet_balance` from dropping below `$0.00` [app/Http/Controllers/Admin/UserController.php:115-117]().

### Roles & Permissions
*   **Admin**: A user with the `role` attribute set to `'admin'`. Admins bypass standard user restrictions and access the `/admin` route prefix [routes/web.php:108-129]().
*   **User**: A standard customer with the `role` attribute set to `'user'`. They are redirected to `/my-rentals` upon login [routes/web.php:62-67]().

---

## Technical Terms & Jargon

### Soft Deletes
A feature provided by Eloquent where records are not actually removed from the database but marked with a `deleted_at` timestamp.
*   **Usage**: Applied to the `Movie` model to ensure that historical rental records remain valid even if a movie is "deleted" from the catalog [app/Models/Movie.php:17]().
*   **Restoration**: In migrations, this is implemented using `$table->softDeletes()` [database/migrations/2026_04_25_211239_update_rentals_status_and_add_soft_deletes_to_movies.php]().

### Pivot Table
A database table used to facilitate a Many-to-Many relationship.
*   **actor_movie**: Connects `Actor` and `Movie` models [app/Models/Movie.php:47-50](). It contains only the foreign keys `actor_id` and `movie_id`.

### Route Parameters
Placeholders in URL definitions that Laravel automatically resolves into Model instances.
*   **Example**: In `/movies/{movie}`, the `{movie}` parameter triggers **Route Model Binding**, where Laravel fetches the `Movie` record matching the ID in the URL [routes/web.php:42]().

---

## Architecture & Data Flow

### Authentication & Redirection
The system uses a custom dashboard logic to route users based on their internal role immediately after the `auth` middleware validates their session.

**Dashboard Redirection Logic**
```mermaid
graph TD
    A["GET /dashboard"] --> B{"auth Middleware"}
    B -- "Unauthenticated" --> C["Redirect to /login"]
    B -- "Authenticated" --> D{"Check User Role"}
    D -- "role == 'admin'" --> E["Redirect to /admin/dashboard"]
    D -- "role == 'user'" --> F["Redirect to /my-rentals"]
    
    subgraph "Code Entities"
        E -.-> G["AdminUserController"]
        F -.-> H["RentalController@mine"]
    end
```
**Sources:** [routes/web.php:62-67](), [app/Http/Controllers/RentalController.php:96]()

### Entity Relationship Mapping
The following diagram maps the Natural Language concepts of the "Movie Store" to the specific Eloquent classes and database columns used in the implementation.

**Domain to Code Entity Mapping**
```mermaid
erDiagram
    "User (App\Models\User)" ||--o{ "Rental (App\Models\Rental)" : "places"
    "Movie (App\Models\Movie)" ||--o{ "Rental (App\Models\Rental)" : "is_rented"
    "Movie (App\Models\Movie)" }|--|| "Genre (App\Models\Genre)" : "categorized_by"
    "Movie (App\Models\Movie)" ||--o{ "Rating (App\Models\Rating)" : "reviewed_by"
    "Movie (App\Models\Movie)" }|--|{ "Actor (App\Models\Actor)" : "stars"

    "User (App\Models\User)" {
        string role "admin|user"
        decimal wallet_balance "Default: 0.00"
    }
    "Rental (App\Models\Rental)" {
        string status "ongoing|returned"
        datetime due_date "Calculated at store"
        decimal total_price "rental_days * price_per_day"
    }
    "Movie (App\Models\Movie)" {
        decimal price_per_day "Cost per 24h"
        boolean deleted_at "SoftDelete flag"
    }
```
**Sources:** [app/Models/Movie.php:15-71](), [app/Models/User.php](), [app/Models/Rental.php](), [database/migrations/2026_04_24_104805_add_payment_fields_to_rentals_table.php]()

---

## Glossary Table

| Term | Implementation / File | Description |
| :--- | :--- | :--- |
| **Breeze** | `routes/auth.php` | The starter kit used for authentication scaffolding [routes/web.php:28](). |
| **IsAdmin** | `app/Http/Middleware/IsAdmin.php` | Middleware that restricts access to admin routes by checking `auth()->user()->role` [routes/web.php:108](). |
| **Upsert** | `RatingController.php` | Logic that either updates an existing rating or creates a new one for a user/movie pair [app/Http/Controllers/RatingController.php](). |
| **Verification Code** | `EmailVerificationController.php` | A 6-digit numeric code sent via mail to verify new registrations before a `User` record is created [routes/auth.php:22-26](). |
| **Genre Icon** | `x-genre-icon` | A Blade component that renders Heroicons based on a string stored in the `genres` table [resources/views/admin/genres/index.blade.php:34](). |
| **Price Per Day** | `movies.price_per_day` | The daily cost of renting a specific movie, added in a schema evolution migration [database/migrations/2026_04_24_104803_add_price_per_day_to_movies_table.php](). |

**Sources:** [app/Http/Controllers/Auth/EmailVerificationController.php](), [app/Http/Middleware/IsAdmin.php](), [resources/views/admin/genres/index.blade.php:34](), [database/migrations/2026_04_24_104803_add_price_per_day_to_movies_table.php]()
# Eloquent Data Models

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/RatingController.php](app/Http/Controllers/RatingController.php)
- [app/Models/Actor.php](app/Models/Actor.php)
- [app/Models/EmailVerification.php](app/Models/EmailVerification.php)
- [app/Models/Genre.php](app/Models/Genre.php)
- [app/Models/Movie.php](app/Models/Movie.php)
- [app/Models/Rating.php](app/Models/Rating.php)
- [app/Models/Rental.php](app/Models/Rental.php)
- [app/Models/User.php](app/Models/User.php)
- [database/factories/UserFactory.php](database/factories/UserFactory.php)
- [database/migrations/2026_04_18_142935_create_genres_table.php](database/migrations/2026_04_18_142935_create_genres_table.php)
- [database/migrations/2026_04_18_143321_create_actors_table.php](database/migrations/2026_04_18_143321_create_actors_table.php)
- [database/migrations/2026_04_18_143804_create_movies_table.php](database/migrations/2026_04_18_143804_create_movies_table.php)
- [database/migrations/2026_04_18_144119_create_actor_movie_table.php](database/migrations/2026_04_18_144119_create_actor_movie_table.php)
- [database/migrations/2026_04_18_144615_create_rentals_table.php](database/migrations/2026_04_18_144615_create_rentals_table.php)
- [database/migrations/2026_04_18_144708_create_ratings_table.php](database/migrations/2026_04_18_144708_create_ratings_table.php)
- [database/migrations/2026_04_25_210940_change_movie_id_foreign_on_rentals_table.php](database/migrations/2026_04_25_210940_change_movie_id_foreign_on_rentals_table.php)
- [database/seeders/AdminUserSeeder.php](database/seeders/AdminUserSeeder.php)
- [database/seeders/DatabaseSeeder.php](database/seeders/DatabaseSeeder.php)
- [database/seeders/GenreSeeder.php](database/seeders/GenreSeeder.php)

</details>



This section provides a deep dive into the seven Eloquent models that form the backbone of the Movie Rent application. These models manage the data lifecycle, define complex relationships between entities, and enforce data integrity through type casting and mass-assignment protection.

## Core Entity Relationships

The application architecture centers around the `Movie` model, which acts as a hub connecting genres, actors, ratings, and rental transactions.

### Code Entity Relationship Diagram
This diagram maps the code-level relationships defined in the `app/Models` directory.

```mermaid
erDiagram
    "User [app/Models/User.php]" ||--o{ "Rental [app/Models/Rental.php]" : "rentals()"
    "User [app/Models/User.php]" ||--o{ "Rating [app/Models/Rating.php]" : "ratings()"
    "Movie [app/Models/Movie.php]" ||--o{ "Rental [app/Models/Rental.php]" : "rentals()"
    "Movie [app/Models/Movie.php]" ||--o{ "Rating [app/Models/Rating.php]" : "ratings()"
    "Movie [app/Models/Movie.php]" }o--|| "Genre [app/Models/Genre.php]" : "genre()"
    "Movie [app/Models/Movie.php]" }o--o{ "Actor [app/Models/Actor.php]" : "actors()"
    "EmailVerification [app/Models/EmailVerification.php]" |o--o| "User [app/Models/User.php]" : "pre-registration"
```
**Sources:** [app/Models/User.php:51-64](), [app/Models/Movie.php:33-70](), [app/Models/Rental.php:41-54](), [app/Models/Rating.php:25-38]().

---

## Model Specifications

### 1. User Model
The `User` model extends `Authenticatable` to handle authentication and security. It manages the user's role (admin/user) and their `wallet_balance` [app/Models/User.php:13-15]().

| Feature | Implementation |
| :--- | :--- |
| **File Path** | `app/Models/User.php` |
| **Fillable** | `name`, `email`, `password`, `role`, `wallet_balance`, `email_verified_at` [app/Models/User.php:20-27]() |
| **Hidden** | `password`, `remember_token` [app/Models/User.php:36-39]() |
| **Casts** | `wallet_balance` => `decimal:2` [app/Models/User.php:46-48]() |
| **Relationships** | `rentals()` (HasMany), `ratings()` (HasMany) [app/Models/User.php:51-64]() |

**Sources:** [app/Models/User.php:1-65]()

### 2. Movie Model
The central entity of the system. It utilizes `SoftDeletes` to ensure that deleting a movie does not break historical rental records [app/Models/Movie.php:15-17]().

| Feature | Implementation |
| :--- | :--- |
| **File Path** | `app/Models/Movie.php` |
| **Fillable** | `title`, `description`, `release_year`, `duration`, `poster`, `genre_id`, `price_per_day` [app/Models/Movie.php:22-30]() |
| **Soft Deletes** | Enabled via `use SoftDeletes` [app/Models/Movie.php:17-17]() |
| **Relationships** | `genre()` (BelongsTo), `actors()` (BelongsToMany), `rentals()` (HasMany), `ratings()` (HasMany) [app/Models/Movie.php:33-70]() |

**Sources:** [app/Models/Movie.php:1-71]()

### 3. Rental Model
Tracks transactions and the lifecycle of a movie rental. It includes logic for upfront payments and due date tracking [app/Models/Rental.php:9-13]().

| Feature | Implementation |
| :--- | :--- |
| **File Path** | `app/Models/Rental.php` |
| **Fillable** | `user_id`, `movie_id`, `rental_date`, `rental_days`, `due_date`, `return_date`, `status`, `total_price`, `payment_status` [app/Models/Rental.php:18-28]() |
| **Casts** | `rental_date` (date), `due_date` (date), `return_date` (date), `total_price` (decimal:2) [app/Models/Rental.php:33-38]() |
| **Status Enum** | `ongoing`, `returned` [database/migrations/2026_04_18_144615_create_rentals_table.php:34-34]() |

**Sources:** [app/Models/Rental.php:1-55](), [database/migrations/2026_04_18_144615_create_rentals_table.php:14-37]()

### 4. Rating Model
Handles user feedback. The system uses an "upsert" pattern in the `RatingController` to ensure a user only has one rating per movie [app/Http/Controllers/RatingController.php:34-54]().

| Feature | Implementation |
| :--- | :--- |
| **File Path** | `app/Models/Rating.php` |
| **Fillable** | `user_id`, `movie_id`, `rating`, `review` [app/Models/Rating.php:17-22]() |
| **Constraints** | Unique composite index on `[user_id, movie_id]` [database/migrations/2026_04_18_144708_create_ratings_table.php:39-39]() |
| **Relationships** | `user()` (BelongsTo), `movie()` (BelongsTo) [app/Models/Rating.php:25-38]() |

**Sources:** [app/Models/Rating.php:1-39](), [app/Http/Controllers/RatingController.php:14-73]()

### 5. Genre Model
Categorizes movies. Each genre can have an associated emoji or icon path for UI rendering [database/migrations/2026_04_18_142935_create_genres_table.php:18-18]().

| Feature | Implementation |
| :--- | :--- |
| **File Path** | `app/Models/Genre.php` |
| **Schema** | `name` (unique), `description`, `icon` [database/migrations/2026_04_18_142935_create_genres_table.php:14-20]() |

**Sources:** [database/migrations/2026_04_18_142935_create_genres_table.php:1-30]()

### 6. Actor Model
Stores performer metadata. Linked to movies via a many-to-many pivot table `actor_movie` [database/migrations/2026_04_18_144119_create_actor_movie_table.php:14-27]().

| Feature | Implementation |
| :--- | :--- |
| **File Path** | `app/Models/Actor.php` |
| **Pivot Table** | `actor_movie` with `actor_id` and `movie_id` [database/migrations/2026_04_18_144119_create_actor_movie_table.php:15-21]() |

**Sources:** [database/migrations/2026_04_18_144119_create_actor_movie_table.php:1-37]()

### 7. EmailVerification Model
A temporary storage model used during the two-stage registration process. It holds user data until the 6-digit verification code is validated [app/Models/EmailVerification.php:8-18]().

| Feature | Implementation |
| :--- | :--- |
| **File Path** | `app/Models/EmailVerification.php` |
| **Fillable** | `email`, `name`, `password`, `code`, `expires_at` [app/Models/EmailVerification.php:12-18]() |
| **Casts** | `expires_at` => `datetime` [app/Models/EmailVerification.php:20-22]() |

**Sources:** [app/Models/EmailVerification.php:1-23]()

---

## Data Flow & Integrity

### Natural Language to Code Entity Mapping
This diagram illustrates how real-world actions translate into specific code entities and database constraints.

```mermaid
graph TD
    subgraph "Natural Language Space"
        A["'I want to rent Interstellar'"]
        B["'I want to review it'"]
        C["'Delete this movie'"]
    end

    subgraph "Code Entity Space"
        A -->|Create| R["Rental Model [app/Models/Rental.php]"]
        R -->|Foreign Key| M["Movie Table [movies]"]
        
        B -->|Upsert| RT["Rating Model [app/Models/Rating.php]"]
        RT -->|Constraint| UC["Unique(user_id, movie_id)"]
        
        C -->|SoftDelete| SD["deleted_at column"]
        SD -->|Prevents| DB_ERR["Integrity Constraint Violation"]
    end
```
**Sources:** [app/Models/Rental.php:51-54](), [app/Http/Controllers/RatingController.php:34-54](), [database/migrations/2026_04_18_144708_create_ratings_table.php:39-39](), [app/Models/Movie.php:17-17]().

### Foreign Key Strategies
The application employs different deletion strategies to maintain data integrity:
*   **Cascade Delete:** Used in `actor_movie` and `ratings` so that removing a parent entity (Actor or Movie) automatically cleans up associated records [database/migrations/2026_04_18_144119_create_actor_movie_table.php:17-21](), [database/migrations/2026_04_18_144708_create_ratings_table.php:20-25]().
*   **Null on Delete:** Used for `genre_id` in the `movies` table; if a genre is deleted, the movie remains but becomes uncategorized [database/migrations/2026_04_18_143804_create_movies_table.php:30-30]().
*   **Restrict/Update:** The `rentals` table originally restricted movie deletion [database/migrations/2026_04_18_144615_create_rentals_table.php:25-25](), but was later updated to allow cascading in conjunction with Soft Deletes [database/migrations/2026_04_25_210940_change_movie_id_foreign_on_rentals_table.php:16-22]().

**Sources:** [database/migrations/2026_04_18_144119_create_actor_movie_table.php:1-37](), [database/migrations/2026_04_18_143804_create_movies_table.php:30-30](), [database/migrations/2026_04_25_210940_change_movie_id_foreign_on_rentals_table.php:14-23]().
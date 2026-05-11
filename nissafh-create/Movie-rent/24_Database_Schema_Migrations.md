# Database Schema & Migrations

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [database/migrations/0001_01_01_000000_create_users_table.php](database/migrations/0001_01_01_000000_create_users_table.php)
- [database/migrations/0001_01_01_000001_create_cache_table.php](database/migrations/0001_01_01_000001_create_cache_table.php)
- [database/migrations/0001_01_01_000002_create_jobs_table.php](database/migrations/0001_01_01_000002_create_jobs_table.php)
- [database/migrations/2026_04_18_142935_create_genres_table.php](database/migrations/2026_04_18_142935_create_genres_table.php)
- [database/migrations/2026_04_18_143321_create_actors_table.php](database/migrations/2026_04_18_143321_create_actors_table.php)
- [database/migrations/2026_04_18_143804_create_movies_table.php](database/migrations/2026_04_18_143804_create_movies_table.php)
- [database/migrations/2026_04_18_144119_create_actor_movie_table.php](database/migrations/2026_04_18_144119_create_actor_movie_table.php)
- [database/migrations/2026_04_18_144615_create_rentals_table.php](database/migrations/2026_04_18_144615_create_rentals_table.php)
- [database/migrations/2026_04_18_144708_create_ratings_table.php](database/migrations/2026_04_18_144708_create_ratings_table.php)
- [database/migrations/2026_04_24_104739_add_wallet_balance_to_users_table.php](database/migrations/2026_04_24_104739_add_wallet_balance_to_users_table.php)
- [database/migrations/2026_04_24_104803_add_price_per_day_to_movies_table.php](database/migrations/2026_04_24_104803_add_price_per_day_to_movies_table.php)
- [database/migrations/2026_04_24_104805_add_payment_fields_to_rentals_table.php](database/migrations/2026_04_24_104805_add_payment_fields_to_rentals_table.php)
- [database/migrations/2026_04_24_111301_add_rental_days_and_due_date_to_rentals_table.php](database/migrations/2026_04_24_111301_add_rental_days_and_due_date_to_rentals_table.php)
- [database/migrations/2026_04_25_102642_create_email_verifications_table.php](database/migrations/2026_04_25_102642_create_email_verifications_table.php)
- [database/migrations/2026_04_25_210940_change_movie_id_foreign_on_rentals_table.php](database/migrations/2026_04_25_210940_change_movie_id_foreign_on_rentals_table.php)
- [database/migrations/2026_04_25_211239_update_rentals_status_and_add_soft_deletes_to_movies.php](database/migrations/2026_04_25_211239_update_rentals_status_and_add_soft_deletes_to_movies.php)

</details>



The Movie-rent application utilizes a relational database schema managed through Laravel's migration system. The schema has evolved from a basic catalog into a complex system supporting upfront payments, wallet balances, and soft deletes. The database consists of 16 migration files that define the lifecycle of the application's data structures.

### Schema Overview

The system is built around several core domains: identity management, movie cataloging, and the rental transaction lifecycle. Relationships are enforced via foreign key constraints, and performance is optimized through strategic indexing on frequently queried columns like `title`, `user_id`, and `movie_id`.

#### Entity Relationship Diagram
This diagram maps the high-level code entities to their database representations and shows the primary relationships.

```mermaid
erDiagram
    "User [User.php]" {
        bigint id PK
        string email UK
        decimal wallet_balance
        string role
    }
    "Movie [Movie.php]" {
        bigint id PK
        string title
        decimal price_per_day
        timestamp deleted_at
    }
    "Genre [Genre.php]" {
        bigint id PK
        string name UK
    }
    "Actor [Actor.php]" {
        bigint id PK
        string first_name
        string last_name
    }
    "Rental [Rental.php]" {
        bigint id PK
        enum status
        date due_date
        decimal total_price
    }
    "Rating [Rating.php]" {
        bigint id PK
        tinyint rating
    }

    "User [User.php]" ||--o{ "Rental [Rental.php]" : "places"
    "Movie [Movie.php]" ||--o{ "Rental [Rental.php]" : "is_rented_in"
    "User [User.php]" ||--o{ "Rating [Rating.php]" : "writes"
    "Movie [Movie.php]" ||--o{ "Rating [Rating.php]" : "receives"
    "Genre [Genre.php]" ||--o{ "Movie [Movie.php]" : "categorizes"
    "Movie [Movie.php]" }|--|{ "Actor [Actor.php]" : "actor_movie (pivot)"
```
**Sources:**
- [database/migrations/0001_01_01_000000_create_users_table.php:14-23]()
- [database/migrations/2026_04_18_143804_create_movies_table.php:14-36]()
- [database/migrations/2026_04_18_144615_create_rentals_table.php:14-37]()
- [database/migrations/2026_04_18_144119_create_actor_movie_table.php:14-27]()

---

### Core Tables

The foundational tables store the movie catalog and user information. The `users` table includes a `role` column to distinguish between standard customers and administrators [0001_01_01_000000_create_users_table.php:20](). The movie catalog is normalized across `movies`, `genres`, and `actors`, with a many-to-many relationship between movies and actors handled by the `actor_movie` pivot table [2026_04_18_144119_create_actor_movie_table.php:14-27]().

For details, see [Core Tables (Users, Movies, Genres, Actors)](#7.1).

**Sources:**
- [database/migrations/2026_04_18_142935_create_genres_table.php:14-20]()
- [database/migrations/2026_04_18_143321_create_actors_table.php:14-30]()

---

### Rental & Rating Systems

The `rentals` table tracks the lifecycle of a movie loan, including the status (ongoing, returned, or cancelled) and financial data. The system was updated to support upfront pricing, adding `price_per_day` to movies and `total_price` to rentals. Ratings are stored in a dedicated table with a unique constraint on the `user_id` and `movie_id` pair to prevent multiple reviews for the same film by one user [2026_04_18_144708_create_ratings_table.php:39]().

For details, see [Rental & Rating Tables and Schema Evolution](#7.2).

**Sources:**
- [database/migrations/2026_04_18_144615_create_rentals_table.php:34]()
- [database/migrations/2026_04_24_104803_add_price_per_day_to_movies_table.php:17-19]()
- [database/migrations/2026_04_24_111301_add_rental_days_and_due_date_to_rentals_table.php:15-18]()

---

### Schema Evolution & Migrations

The schema followed an additive evolution pattern. Initially, rentals were simple date-based records. Later migrations introduced a wallet system, upfront payment fields, and soft deletion for movies to maintain referential integrity in rental history.

#### Migration Timeline & Key Changes

| Migration File | Key Changes |
| :--- | :--- |
| `create_users_table` | Base user identity, roles, and session management. |
| `create_movies_table` | Initial catalog structure with title/year unique constraint. |
| `add_wallet_balance_to_users_table` | Added `wallet_balance` (decimal) to `users`. |
| `add_price_per_day_to_movies_table` | Introduced daily rental costs for movies. |
| `add_rental_days_and_due_date_to_rentals_table` | Shifted to upfront duration tracking. |
| `update_rentals_status_and_add_soft_deletes_to_movies` | Added `cancelled` status and `deleted_at` column. |
| `change_movie_id_foreign_on_rentals_table` | Updated `movie_id` constraint from `restrict` to `cascade`. |

#### Data Integrity Flow
This diagram illustrates how the system handles movie deletion while preserving rental records using Soft Deletes.

```mermaid
sequenceDiagram
    participant Admin as "AdminController [Admin/MovieController.php]"
    participant DB_Movie as "Table [movies]"
    participant DB_Rental as "Table [rentals]"

    Admin->>DB_Movie: call delete()
    Note over DB_Movie: SoftDeletes Trait
    DB_Movie->>DB_Movie: Set deleted_at = NOW()
    Note over DB_Rental: Foreign Key: ON DELETE CASCADE
    DB_Movie-->>DB_Rental: Rental status updated to 'cancelled'
```

**Sources:**
- [database/migrations/2026_04_25_211239_update_rentals_status_and_add_soft_deletes_to_movies.php:14-21]()
- [database/migrations/2026_04_25_210940_change_movie_id_foreign_on_rentals_table.php:14-23]()
- [database/migrations/2026_04_24_104739_add_wallet_balance_to_users_table.php:1-15]()
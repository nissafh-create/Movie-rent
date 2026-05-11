# Core Tables (Users, Movies, Genres, Actors)

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Models/Genre.php](app/Models/Genre.php)
- [database/migrations/0001_01_01_000000_create_users_table.php](database/migrations/0001_01_01_000000_create_users_table.php)
- [database/migrations/0001_01_01_000001_create_cache_table.php](database/migrations/0001_01_01_000001_create_cache_table.php)
- [database/migrations/0001_01_01_000002_create_jobs_table.php](database/migrations/0001_01_01_000002_create_jobs_table.php)
- [database/migrations/2026_04_18_142935_create_genres_table.php](database/migrations/2026_04_18_142935_create_genres_table.php)
- [database/migrations/2026_04_18_143321_create_actors_table.php](database/migrations/2026_04_18_143321_create_actors_table.php)
- [database/migrations/2026_04_18_143804_create_movies_table.php](database/migrations/2026_04_18_143804_create_movies_table.php)
- [database/migrations/2026_04_18_144119_create_actor_movie_table.php](database/migrations/2026_04_18_144119_create_actor_movie_table.php)
- [database/migrations/2026_04_25_102642_create_email_verifications_table.php](database/migrations/2026_04_25_102642_create_email_verifications_table.php)
- [database/seeders/AdminUserSeeder.php](database/seeders/AdminUserSeeder.php)
- [database/seeders/DatabaseSeeder.php](database/seeders/DatabaseSeeder.php)
- [database/seeders/GenreSeeder.php](database/seeders/GenreSeeder.php)

</details>



This page provides a detailed technical reference for the foundational database tables in the Movie Rent application. These tables form the backbone of the system's identity, catalog, and relationship management.

## System Entity Overview

The following diagram maps the relationship between the core database tables and their corresponding Eloquent models.

**Entity Relationship and Code Mapping**

```mermaid
classDiagram
    class "User Model" as User {
        +id: bigint
        +name: string
        +email: string
        +role: string
        +wallet_balance: decimal
        +email_verified_at: timestamp
    }
    class "Movie Model" as Movie {
        +id: bigint
        +title: string
        +genre_id: foreignId
        +price_per_day: decimal
        +duration: unsignedInt
    }
    class "Genre Model" as Genre {
        +id: bigint
        +name: string
        +icon: string
    }
    class "Actor Model" as Actor {
        +id: bigint
        +first_name: string
        +last_name: string
    }

    User "1" -- "0..*" Movie : rents (via rentals table)
    Movie "0..*" -- "1" Genre : belongs to
    Movie "0..*" -- "0..*" Actor : pivot (actor_movie)
```

**Sources:** [app/Models/Genre.php:14-36](), [database/migrations/0001_01_01_000000_create_users_table.php:14-23](), [database/migrations/2026_04_18_143804_create_movies_table.php:14-36]().

---

## Users Table

The `users` table handles authentication and authorization. It distinguishes between standard users and administrators through a `role` column and tracks financial state via `wallet_balance`.

### Schema Definition
| Column | Type | Description |
| :--- | :--- | :--- |
| `id` | `bigint` | Primary key. |
| `name` | `string` | User's full display name. |
| `email` | `string` | Unique email address for login. |
| `email_verified_at`| `timestamp`| Nullable; used to track successful verification. |
| `password` | `string` | Hashed password. |
| `role` | `string` | Defaults to `'user'`. Values: `user`, `admin`. |
| `wallet_balance` | `decimal` | (Added via later migration) Tracks available funds. |
| `remember_token` | `string` | For "remember me" functionality. |

### Key Implementation Details
*   **Role Logic:** The `role` column is used by the `IsAdmin` middleware to gate access to the `/admin` route prefix [database/migrations/0001_01_01_000000_create_users_table.php:20-20]().
*   **Initial Seeding:** The `AdminUserSeeder` creates a default administrator account with the `admin` role [database/seeders/AdminUserSeeder.php:13-20]().

**Sources:** [database/migrations/0001_01_01_000000_create_users_table.php:14-23](), [database/seeders/AdminUserSeeder.php:9-26]().

---

## Genres Table

The `genres` table provides categorization for the movie catalog. Each genre includes a name and a Heroicon identifier for UI rendering.

### Schema Definition
| Column | Type | Description |
| :--- | :--- | :--- |
| `id` | `bigint` | Primary key. |
| `name` | `string` | Unique name (e.g., "Sci-Fi", "Horror"). |
| `description` | `text` | Nullable; brief overview of the genre. |
| `icon` | `string` | Nullable; name of the icon used in Blade components. |

### Relationships
*   **One-to-Many:** One `Genre` has many `Movie` records. This is implemented via `genre_id` on the `movies` table with a `nullOnDelete()` constraint to prevent movie loss if a category is removed [app/Models/Genre.php:33-36](), [database/migrations/2026_04_18_143804_create_movies_table.php:30-30]().

**Sources:** [database/migrations/2026_04_18_142935_create_genres_table.php:14-20](), [app/Models/Genre.php:21-36](), [database/seeders/GenreSeeder.php:15-35]().

---

## Actors and Movie Associations

The system manages actors independently and links them to movies using a many-to-many relationship.

### Actors Table
| Column | Type | Description |
| :--- | :--- | :--- |
| `id` | `bigint` | Primary key. |
| `first_name` | `string` | Indexed for search performance. |
| `last_name` | `string` | Indexed for search performance. |
| `birth_date` | `date` | Nullable; actor's date of birth. |
| `photo` | `string` | Nullable; path to the profile image file. |
| `description` | `text` | Biography or career highlights. |

### Actor-Movie Pivot Table (`actor_movie`)
This table facilitates the many-to-many relationship. It uses a composite primary key to ensure an actor cannot be associated with the same movie multiple times [database/migrations/2026_04_18_144119_create_actor_movie_table.php:26-26]().

**Data Flow: Actor-Movie Linking**

```mermaid
sequenceDiagram
    participant Admin as Admin\MovieController
    participant DB as MariaDB/SQLite
    participant Pivot as actor_movie table

    Admin->>DB: create() or update() Movie
    Admin->>Pivot: sync(actor_ids)
    Note over Pivot: Deletes old associations<br/>Inserts new actor_id/movie_id pairs
    Pivot-->>Admin: Success
```

**Sources:** [database/migrations/2026_04_18_143321_create_actors_table.php:14-30](), [database/migrations/2026_04_18_144119_create_actor_movie_table.php:14-27]().

---

## Movies Table

The `movies` table is the central entity for the catalog. It stores metadata, pricing, and references to genres.

### Schema Definition
| Column | Type | Description |
| :--- | :--- | :--- |
| `id` | `bigint` | Primary key. |
| `title` | `string` | Indexed; title of the film. |
| `description` | `text` | Full synopsis. |
| `release_year` | `year` | Four-digit year of release. |
| `duration` | `unsignedInt`| Length of the movie in minutes. |
| `poster` | `string` | Nullable; storage path for the poster image. |
| `genre_id` | `foreignId` | Reference to `genres.id`. |
| `price_per_day` | `decimal` | (Added via later migration) Daily rental cost. |

### Constraints
*   **Uniqueness:** A unique constraint is placed on the combination of `['title', 'release_year']` to prevent duplicate entries of the same film [database/migrations/2026_04_18_143804_create_movies_table.php:35-35]().
*   **Genre Integrity:** Uses `nullOnDelete()` so that if a genre is deleted, the movie remains in the database but becomes uncategorized [database/migrations/2026_04_18_143804_create_movies_table.php:30-30]().

**Sources:** [database/migrations/2026_04_18_143804_create_movies_table.php:14-36]().

---

## Supporting Infrastructure Tables

Beyond core business entities, the database includes several tables for system operations:

*   **email_verifications:** Temporarily stores `email`, `name`, `password`, and a 6-digit `code` during the two-stage registration process before a `User` record is created [database/migrations/2026_04_25_102642_create_email_verifications_table.php:14-22]().
*   **sessions:** Stores session data including `user_id`, `ip_address`, and `user_agent` for web authentication [database/migrations/0001_01_01_000000_create_users_table.php:31-41]().
*   **jobs / failed_jobs:** Supports asynchronous processing (e.g., sending verification emails) [database/migrations/0001_01_01_000002_create_jobs_table.php:14-45]().

**Sources:** [database/migrations/2026_04_25_102642_create_email_verifications_table.php:14-22](), [database/migrations/0001_01_01_000000_create_users_table.php:31-41](), [database/migrations/0001_01_01_000002_create_jobs_table.php:14-45]().
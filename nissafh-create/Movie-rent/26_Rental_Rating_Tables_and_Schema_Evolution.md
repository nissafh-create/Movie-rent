# Rental & Rating Tables and Schema Evolution

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/RatingController.php](app/Http/Controllers/RatingController.php)
- [app/Models/Actor.php](app/Models/Actor.php)
- [app/Models/Movie.php](app/Models/Movie.php)
- [app/Models/Rating.php](app/Models/Rating.php)
- [app/Models/Rental.php](app/Models/Rental.php)
- [database/migrations/2026_04_18_144615_create_rentals_table.php](database/migrations/2026_04_18_144615_create_rentals_table.php)
- [database/migrations/2026_04_18_144708_create_ratings_table.php](database/migrations/2026_04_18_144708_create_ratings_table.php)
- [database/migrations/2026_04_24_104739_add_wallet_balance_to_users_table.php](database/migrations/2026_04_24_104739_add_wallet_balance_to_users_table.php)
- [database/migrations/2026_04_24_104803_add_price_per_day_to_movies_table.php](database/migrations/2026_04_24_104803_add_price_per_day_to_movies_table.php)
- [database/migrations/2026_04_24_104805_add_payment_fields_to_rentals_table.php](database/migrations/2026_04_24_104805_add_payment_fields_to_rentals_table.php)
- [database/migrations/2026_04_24_111301_add_rental_days_and_due_date_to_rentals_table.php](database/migrations/2026_04_24_111301_add_rental_days_and_due_date_to_rentals_table.php)
- [database/migrations/2026_04_25_210940_change_movie_id_foreign_on_rentals_table.php](database/migrations/2026_04_25_210940_change_movie_id_foreign_on_rentals_table.php)
- [database/migrations/2026_04_25_211239_update_rentals_status_and_add_soft_deletes_to_movies.php](database/migrations/2026_04_25_211239_update_rentals_status_and_add_soft_deletes_to_movies.php)

</details>



This page details the database schema and Eloquent models for the rental and rating systems. It also tracks the additive migrations that evolved the schema from a basic tracking system to a robust upfront-payment rental model with soft-deletion support.

## Rental System Schema

The rental system is centered around the `rentals` table, which manages the lifecycle of a movie loan. Originally designed for simple tracking, it evolved to support upfront pricing, duration-based due dates, and cancellation states.

### Rental Data Model
The `Rental` model [app/Models/Rental.php:15-28]() manages the following attributes:
*   **Status**: Tracks the current state using an enum: `ongoing`, `returned`, or `cancelled` [database/migrations/2026_04_25_211239_update_rentals_status_and_add_soft_deletes_to_movies.php:20-20]().
*   **Payment**: Includes `total_price` (decimal) and `payment_status` (`paid`/`unpaid`) [app/Models/Rental.php:37-38]().
*   **Temporal Fields**: Tracks `rental_date`, `due_date`, and `return_date` as date objects [app/Models/Rental.php:33-36]().

### Code-to-Schema Mapping: Rental Lifecycle
The following diagram illustrates how the `Rental` model and its migrations represent the physical database state.

**Diagram: Rental Entity Architecture**
```mermaid
classDiagram
    class RentalModel["Rental Model (app/Models/Rental.php)"] {
        +int user_id
        +int movie_id
        +date rental_date
        +int rental_days
        +date due_date
        +decimal total_price
        +enum status
    }

    class RentalsTable["Table: rentals"] {
        +id BIGINT
        +user_id FK
        +movie_id FK
        +status ENUM('ongoing', 'returned', 'cancelled')
        +payment_status ENUM('unpaid', 'paid')
        +total_price DECIMAL(8,2)
        +rental_days INT
    }

    RentalModel --|> RentalsTable : "Maps to"
    RentalsTable --o "users" : "belongsTo (user_id)"
    RentalsTable --o "movies" : "belongsTo (movie_id)"
```
Sources: [app/Models/Rental.php:15-55](), [database/migrations/2026_04_18_144615_create_rentals_table.php:14-37](), [database/migrations/2026_04_24_111301_add_rental_days_and_due_date_to_rentals_table.php:15-18]()

## Rating & Review System

The rating system allows users to provide feedback on movies. It implements a strict "one review per user per movie" constraint using a unique database index [database/migrations/2026_04_18_144708_create_ratings_table.php:39-39]().

### Upsert Implementation
The `RatingController` uses an "upsert" pattern (Update or Insert). When a user submits a rating, the system checks for an existing record [app/Http/Controllers/RatingController.php:34-36](). If found, it updates the `rating` (1-5) and `review` text; otherwise, it creates a new entry [app/Http/Controllers/RatingController.php:38-54]().

**Diagram: Rating Submission Flow**
```mermaid
sequenceDiagram
    participant U as User
    participant RC as RatingController (store)
    participant RM as Rating Model
    participant DB as "ratings" Table

    U->>RC: Submit Movie ID, Score, Review
    RC->>RM: where('user_id', current)->where('movie_id', target)
    RM->>DB: SELECT *
    alt Record Exists
        RC->>RM: update()
        RM->>DB: UPDATE ratings SET ...
    else New Rating
        RC->>RM: create()
        RM->>DB: INSERT INTO ratings ...
    end
    RC-->>U: Redirect back with success
```
Sources: [app/Http/Controllers/RatingController.php:21-57](), [app/Models/Rating.php:13-39](), [database/migrations/2026_04_18_144708_create_ratings_table.php:14-41]()

## Schema Evolution & Migrations

The database schema evolved through several additive migrations to support advanced business logic.

### Evolution Timeline

| Migration Purpose | Key Changes | File Reference |
| :--- | :--- | :--- |
| **Initial Creation** | Defined base `rentals` and `ratings` tables. | [database/migrations/2026_04_18_144615_create_rentals_table.php]() |
| **Pricing Support** | Added `price_per_day` to `movies` table. | [database/migrations/2026_04_24_104803_add_price_per_day_to_movies_table.php]() |
| **Payment Tracking** | Added `total_price` and `payment_status` to `rentals`. | [database/migrations/2026_04_24_104805_add_payment_fields_to_rentals_table.php]() |
| **Duration Logic** | Added `rental_days` and `due_date` for upfront rental periods. | [database/migrations/2026_04_24_111301_add_rental_days_and_due_date_to_rentals_table.php]() |
| **Integrity Change** | Switched `movie_id` on rentals from `restrictOnDelete` to `cascade`. | [database/migrations/2026_04_25_210940_change_movie_id_foreign_on_rentals_table.php]() |
| **Soft Deletion** | Enabled `SoftDeletes` on `Movie` and added `cancelled` status to rentals. | [database/migrations/2026_04_25_211239_update_rentals_status_and_add_soft_deletes_to_movies.php]() |

### Handling Movie Deletion
To maintain referential integrity while allowing administrators to remove movies, the system uses two mechanisms:
1.  **Soft Deletes**: The `Movie` model uses the `SoftDeletes` trait [app/Models/Movie.php:17-17](), ensuring the record remains in the database for historical rental references.
2.  **Cascading Foreign Keys**: The `rentals` table was updated to `onDelete('cascade')` for `movie_id` [database/migrations/2026_04_25_210940_change_movie_id_foreign_on_rentals_table.php:19-22](). However, business logic typically prevents hard deletion of movies with active rentals.

Sources: [database/migrations/2026_04_25_211239_update_rentals_status_and_add_soft_deletes_to_movies.php:15-20](), [app/Models/Movie.php:57-60]()
# User Rental Lifecycle

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/Admin/RentalController.php](app/Http/Controllers/Admin/RentalController.php)
- [app/Http/Controllers/RatingController.php](app/Http/Controllers/RatingController.php)
- [app/Http/Controllers/RentalController.php](app/Http/Controllers/RentalController.php)
- [app/Models/Actor.php](app/Models/Actor.php)
- [app/Models/Movie.php](app/Models/Movie.php)
- [app/Models/Rating.php](app/Models/Rating.php)
- [app/Models/Rental.php](app/Models/Rental.php)
- [database/migrations/2026_04_18_144615_create_rentals_table.php](database/migrations/2026_04_18_144615_create_rentals_table.php)
- [resources/views/admin/dashboard.blade.php](resources/views/admin/dashboard.blade.php)
- [resources/views/admin/rentals/create.blade.php](resources/views/admin/rentals/create.blade.php)
- [resources/views/admin/rentals/index.blade.php](resources/views/admin/rentals/index.blade.php)
- [resources/views/movies/index.blade.php](resources/views/movies/index.blade.php)
- [resources/views/movies/show.blade.php](resources/views/movies/show.blade.php)
- [resources/views/rentals/mine.blade.php](resources/views/rentals/mine.blade.php)

</details>



The User Rental Lifecycle governs how authenticated users interact with the movie catalog to borrow content. This system enforces business rules such as a three-movie rental limit, upfront payment via a virtual wallet, and structured extension/return flows.

## Core Rental Workflow

The rental process is managed by the `RentalController` and follows a strict "pay-before-access" model [app/Http/Controllers/RentalController.php:11-20](). All transactions that modify both the user's wallet and the rental records are wrapped in database transactions to ensure data integrity [app/Http/Controllers/RentalController.php:67-81]().

### 1. Renting a Movie (`store`)
Users initiate a rental from the movie detail page [resources/views/movies/show.blade.php:113-143](). 
- **Validation**: The system validates that the movie exists and the requested days are between 1 and 30 [app/Http/Controllers/RentalController.php:30-33]().
- **Rental Limit**: A user cannot have more than **3 ongoing rentals** at any time [app/Http/Controllers/RentalController.php:44-46]().
- **Duplicate Prevention**: The system blocks renting the same movie if an "ongoing" rental for it already exists for that user [app/Http/Controllers/RentalController.php:54-56]().
- **Payment**: The total price is calculated as `rental_days * movie.price_per_day` [app/Http/Controllers/RentalController.php:60](). If the `wallet_balance` is insufficient, the request is rejected [app/Http/Controllers/RentalController.php:63-65]().

### 2. Extending a Rental (`extend`)
Users can add more time to an existing "ongoing" rental through the "My Rentals" dashboard [resources/views/rentals/mine.blade.php:114-125]().
- **Calculation**: Extension costs are calculated based on the movie's current `price_per_day` [app/Http/Controllers/RentalController.php:109]().
- **Update Logic**: Upon successful payment, the `due_date` is pushed forward and the `total_price` of the rental record is incremented [app/Http/Controllers/RentalController.php:120-124]().

### 3. Returning a Movie (`returnMovie`)
Returning a movie is a simple status transition. Since payment is handled upfront, no balance calculation occurs at this stage [app/Http/Controllers/RentalController.php:131-135]().
- **Effect**: The status changes from `ongoing` to `returned`, and the `return_date` is set to the current timestamp [app/Http/Controllers/RentalController.php:142-145]().

### Rental State Transitions
The following diagram illustrates the lifecycle of a rental record and its interaction with the `User` wallet.

**Rental State & Wallet Flow**
```mermaid
graph TD
    subgraph "Natural Language Space"
        A["User browses Movie"]
        B["User pays for Rental"]
        C["User extends time"]
        D["User returns Movie"]
    end

    subgraph "Code Entity Space"
        E["Movie Detail View (movies/show.blade.php)"]
        F["RentalController@store"]
        G["RentalController@extend"]
        H["RentalController@returnMovie"]
        I[("Database: rentals table")]
        J[("Database: users table")]
    end

    A --> E
    E -- "POST /rentals" --> F
    F -- "DB::transaction" --> J
    F -- "status: ongoing" --> I
    
    C -- "POST /rentals/{id}/extend" --> G
    G -- "Decrement wallet_balance" --> J
    G -- "Update due_date" --> I
    
    D -- "POST /rentals/{id}/return" --> H
    H -- "status: returned" --> I
```
Sources: [app/Http/Controllers/RentalController.php:28-148](), [resources/views/movies/show.blade.php:113-143](), [database/migrations/2026_04_18_144615_create_rentals_table.php:14-37]()

---

## Data Model: The Rental Entity

The `Rental` model [app/Models/Rental.php:14-15]() acts as a join entity between `User` and `Movie`. It stores financial data and timestamps crucial for tracking overdue items.

| Field | Type | Description |
| :--- | :--- | :--- |
| `user_id` | Foreign Key | Owner of the rental [app/Models/Rental.php:43-46]() |
| `movie_id` | Foreign Key | The rented movie [app/Models/Rental.php:51-54]() |
| `rental_date` | Date | When the rental started [app/Models/Rental.php:34]() |
| `due_date` | Date | Expected return date [app/Models/Rental.php:35]() |
| `return_date` | Date | Actual return date (nullable) [app/Models/Rental.php:36]() |
| `status` | Enum | `ongoing` or `returned` [database/migrations/2026_04_18_144615_create_rentals_table.php:34]() |
| `total_price` | Decimal | Total amount paid (including extensions) [app/Models/Rental.php:37]() |

Sources: [app/Models/Rental.php:18-38](), [database/migrations/2026_04_18_144615_create_rentals_table.php:14-37]()

---

## My Rentals Dashboard

The "My Rentals" view (`rentals.mine`) serves as the user's primary management interface. It provides a real-time summary of active and past transactions.

### Key Features
- **Wallet Integration**: Displays current `wallet_balance` and provides a quick deposit form [resources/views/rentals/mine.blade.php:19-34]().
- **Overdue Indicators**: If a rental is `ongoing` and the `due_date` is in the past, the UI highlights the date in red with an "(OVERDUE)" label [resources/views/rentals/mine.blade.php:76-81]().
- **Soft Delete Support**: The controller uses `withTrashed()` when loading movies [app/Http/Controllers/RentalController.php:157-159](). This ensures that if an admin deletes a movie from the catalog, users who have already rented it can still see the title and return it.

**Dashboard Logic Flow**
```mermaid
sequenceDiagram
    participant U as User (Blade)
    participant C as RentalController@mine
    participant M as Movie Model (SoftDeletes)
    participant R as Rental Model

    U->>C: Request /rentals/mine
    C->>R: Query rentals for Auth::id()
    R->>M: withTrashed() relationship
    M-->>R: Return movie data (even if deleted)
    R-->>C: Return collection
    C->>U: Render rentals.mine view
```
Sources: [app/Http/Controllers/RentalController.php:153-164](), [resources/views/rentals/mine.blade.php:43-95]()

---

## Enforcement of Business Rules

### The 3-Rental Limit
The limit is enforced both in the backend and the frontend:
- **Backend**: `RentalController@store` counts ongoing rentals and returns a redirect with an error if the count is $\ge 3$ [app/Http/Controllers/RentalController.php:40-46]().
- **Frontend**: The `show.blade.php` view calculates `$atRentalLimit` and disables the rental form, showing a warning message instead [resources/views/movies/show.blade.php:103-111]().

### Transaction Integrity
Because renting involves both creating a record and deducting money, the system uses `DB::transaction`. If the `Rental::create` call fails (e.g., database constraint violation), the `user->decrement` is rolled back automatically [app/Http/Controllers/RentalController.php:68-81]().

Sources: [app/Http/Controllers/RentalController.php:39-81](), [resources/views/movies/show.blade.php:99-111]()
# Admin Rental Management

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/Admin/RentalController.php](app/Http/Controllers/Admin/RentalController.php)
- [database/migrations/2026_04_18_144615_create_rentals_table.php](database/migrations/2026_04_18_144615_create_rentals_table.php)
- [database/migrations/2026_04_24_104803_add_price_per_day_to_movies_table.php](database/migrations/2026_04_24_104803_add_price_per_day_to_movies_table.php)
- [database/migrations/2026_04_24_104805_add_payment_fields_to_rentals_table.php](database/migrations/2026_04_24_104805_add_payment_fields_to_rentals_table.php)
- [database/migrations/2026_04_24_111301_add_rental_days_and_due_date_to_rentals_table.php](database/migrations/2026_04_24_111301_add_rental_days_and_due_date_to_rentals_table.php)
- [database/migrations/2026_04_25_211239_update_rentals_status_and_add_soft_deletes_to_movies.php](database/migrations/2026_04_25_211239_update_rentals_status_and_add_soft_deletes_to_movies.php)
- [resources/views/admin/dashboard.blade.php](resources/views/admin/dashboard.blade.php)
- [resources/views/admin/rentals/create.blade.php](resources/views/admin/rentals/create.blade.php)
- [resources/views/admin/rentals/index.blade.php](resources/views/admin/rentals/index.blade.php)
- [resources/views/rentals/mine.blade.php](resources/views/rentals/mine.blade.php)

</details>



The **Admin Rental Management** system provides administrators with a global overview and control over all movie rental transactions within the application. Unlike the user-facing rental flow, which enforces wallet balances and specific rental limits, the administrative interface allows for manual rental overrides, status adjustments, and management of rentals associated with soft-deleted movies.

## Implementation Overview

The administrative rental logic is encapsulated in the `App\Http\Controllers\Admin\RentalController` [app/Http/Controllers/Admin/RentalController.php:17-17](). This controller handles the lifecycle of rental records from a management perspective, including paginated listings, manual creation, status transitions, and hard deletion.

### Data Flow: Admin Rental Creation
The following diagram illustrates the manual rental creation process where an administrator bypasses the standard user wallet checks.

**Admin Manual Rental Flow**
```mermaid
sequenceDiagram
    participant A as Admin (Web UI)
    participant C as Admin\RentalController
    participant M as Movie Model
    participant R as Rental Model
    participant DB as SQLite/MySQL

    A->>C: store(Request)
    C->>C: validate(user_id, movie_id, rental_days)
    C->>R: Check for existing 'ongoing' rental [53-62]
    alt Already Rented
        R-->>C: Existing Record Found
        C-->>A: redirect back with error
    else Available
        C->>M: findOrFail(movie_id) [65-65]
        C->>C: Calculate total_price (days * price_per_day) [66-66]
        C->>C: Calculate due_date (rental_date + days) [70-70]
        C->>R: create([status: 'ongoing', payment_status: 'paid', ...]) [72-72]
        R->>DB: INSERT INTO rentals
        C-->>A: redirect to index with success
    end
```
**Sources:** [app/Http/Controllers/Admin/RentalController.php:41-75](), [resources/views/admin/rentals/create.blade.php:15-106]()

---

## Key Features

### 1. Paginated Rental Index
The index view provides a comprehensive list of all rentals, ordered by the most recent transactions [app/Http/Controllers/Admin/RentalController.php:24-24]().
*   **Soft-Deleted Support**: The controller uses `withTrashed()` on the `movie` relationship [app/Http/Controllers/Admin/RentalController.php:24-24](). This ensures that if a movie is soft-deleted, the historical rental record remains visible in the admin panel with the movie title intact, rather than appearing as "Deleted" [resources/views/admin/rentals/index.blade.php:42-42]().
*   **Status Indicators**: The UI distinguishes between `ongoing`, `returned`, and `overdue` states using color-coded badges [resources/views/admin/rentals/index.blade.php:57-65]().

### 2. Manual Rental Creation
Administrators can manually assign a rental to any user. 
*   **Wallet Bypass**: Unlike `RentalController::store` for users, the admin `store` method does not check `auth()->user()->wallet_balance`. It assumes the payment is handled externally and sets `payment_status` to `'paid'` automatically [app/Http/Controllers/Admin/RentalController.php:69-69]().
*   **Price Calculation**: The system calculates the `total_price` based on the movie's `price_per_day` and the requested `rental_days` [app/Http/Controllers/Admin/RentalController.php:66-66]().

### 3. Status Transitions
Administrators can manually update the status of a rental via the `update` method [app/Http/Controllers/Admin/RentalController.php:80-97]().
*   **Mark as Returned**: When an admin marks a rental as `returned`, the system automatically sets the `return_date` to `now()` [app/Http/Controllers/Admin/RentalController.php:88-88]().
*   **Reverting Status**: If a rental is moved back to `ongoing`, the `return_date` is cleared (`null`) [app/Http/Controllers/Admin/RentalController.php:91-91]().

**Sources:** [app/Http/Controllers/Admin/RentalController.php:1-108](), [resources/views/admin/rentals/index.blade.php:1-101]()

---

## Database Schema Integration

The rental management system interacts with several fields added through iterative migrations to support pricing and duration tracking.

| Field | Type | Description | Migration |
|:---|:---|:---|:---|
| `rental_days` | Integer | Number of days the movie is rented for upfront. | [database/migrations/2026_04_24_111301_add_rental_days_and_due_date_to_rentals_table.php:16-16]() |
| `due_date` | Date | The deadline for returning the movie. | [database/migrations/2026_04_24_111301_add_rental_days_and_due_date_to_rentals_table.php:17-17]() |
| `total_price` | Decimal | Calculated cost (days * price_per_day). | [database/migrations/2026_04_24_104805_add_payment_fields_to_rentals_table.php:19-19]() |
| `status` | Enum | `ongoing`, `returned`, `cancelled`. | [database/migrations/2026_04_25_211239_update_rentals_status_and_add_soft_deletes_to_movies.php:20-20]() |

**Code Entity Mapping**
```mermaid
classDiagram
    class AdminRentalController {
        +index()
        +create()
        +store(Request)
        +update(Request, Rental)
        +destroy(Rental)
    }
    class Rental {
        +int id
        +int user_id
        +int movie_id
        +string status
        +decimal total_price
        +date rental_date
        +date due_date
        +date return_date
    }
    class Movie {
        +decimal price_per_day
        +datetime deleted_at
    }
    AdminRentalController --> Rental : Manages
    Rental --> Movie : belongsTo
    Rental --> User : belongsTo
```
**Sources:** [app/Http/Controllers/Admin/RentalController.php:17-107](), [database/migrations/2026_04_18_144615_create_rentals_table.php:14-37]()

---

## Administrative Actions

### Rental Deletion
The `destroy` method performs a hard delete on the `Rental` record [app/Http/Controllers/Admin/RentalController.php:102-106](). This is intended for correcting data entry errors. Unlike movie deletion, which triggers refunds, deleting a rental record simply removes the transaction history from the database.

### Dashboard Integration
The Admin Dashboard (`Admin\DashboardController`) aggregates rental data to provide high-level metrics:
*   **Active Rentals**: Count of rentals where status is `ongoing` [resources/views/admin/dashboard.blade.php:28-31]().
*   **Total Revenue**: Sum of `total_price` from all `paid` rentals [resources/views/admin/dashboard.blade.php:34-37]().
*   **Recent Rentals**: A list of the 5-10 most recent transactions displayed on the dashboard home [resources/views/admin/dashboard.blade.php:47-100]().

**Sources:** [app/Http/Controllers/Admin/RentalController.php:102-106](), [resources/views/admin/dashboard.blade.php:1-102]()
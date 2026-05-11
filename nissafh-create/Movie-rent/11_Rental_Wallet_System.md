# Rental & Wallet System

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
- [resources/views/admin/dashboard.blade.php](resources/views/admin/dashboard.blade.php)
- [resources/views/admin/rentals/create.blade.php](resources/views/admin/rentals/create.blade.php)
- [resources/views/admin/rentals/index.blade.php](resources/views/admin/rentals/index.blade.php)
- [resources/views/movies/index.blade.php](resources/views/movies/index.blade.php)
- [resources/views/movies/show.blade.php](resources/views/movies/show.blade.php)
- [resources/views/rentals/mine.blade.php](resources/views/rentals/mine.blade.php)

</details>



The **Rental & Wallet System** manages the core commercial transactions of the application. It facilitates movie rentals via an upfront payment model using a virtual wallet, allows for rental duration extensions, and handles movie returns. The system also includes a feedback loop where users can rate and review movies they have engaged with.

### System Overview Diagram
This diagram illustrates the relationship between the user's wallet, the rental transaction, and the movie catalog.

**Rental Transaction Flow**
```mermaid
graph TD
    User["User Model"] -- "wallet_balance" --> Wallet["Wallet System"]
    User -- "rentals()" --> Rental["Rental Model"]
    Rental -- "belongsTo" --> Movie["Movie Model"]
    Movie -- "price_per_day" --> Rental
    Rental -- "total_price" --> Transaction["DB::transaction"]
    Transaction -- "decrement balance" --> User
    Transaction -- "create record" --> Rental
```
**Sources:** [app/Models/User.php:1-50](), [app/Models/Rental.php:41-55](), [app/Http/Controllers/RentalController.php:67-81]()

---

## User Rental Lifecycle
The rental lifecycle is managed by the `RentalController`. Users can browse the catalog and rent movies for a duration of 1 to 30 days [app/Http/Controllers/RentalController.php:32](). 

Key constraints enforced by the system include:
*   **3-Rental Limit**: Users are restricted to a maximum of 3 simultaneous ongoing rentals [app/Http/Controllers/RentalController.php:40-46]().
*   **Upfront Payment**: The `total_price` is calculated as `rental_days * price_per_day` and must be available in the user's `wallet_balance` before the rental is processed [app/Http/Controllers/RentalController.php:58-65]().
*   **Extensions**: Users can extend an `ongoing` rental by paying for additional days, which updates the `due_date` and `total_price` [app/Http/Controllers/RentalController.php:117-125]().

For detailed implementation of the rental flow, see [User Rental Lifecycle](#4.1).

**Sources:** [app/Http/Controllers/RentalController.php:21-165](), [resources/views/movies/show.blade.php:92-145]()

---

## Wallet System
The wallet is a virtual currency system tied to the `User` model via the `wallet_balance` field. It acts as the primary payment method for all rental activities.

*   **Self-Service Deposits**: Users can add funds (between $1 and $500) to their wallet through the "My Rentals" dashboard [resources/views/rentals/mine.blade.php:25-32]().
*   **Atomic Deductions**: To ensure data integrity, wallet deductions and rental creations are wrapped in a `DB::transaction` [app/Http/Controllers/RentalController.php:68-81]().
*   **Admin Overrides**: Admins can manually adjust user balances and create rentals that bypass wallet checks for administrative purposes [app/Http/Controllers/Admin/RentalController.php:39-40]().

For details on balance enforcement and deposit logic, see [Wallet System](#4.2).

**Sources:** [app/Http/Controllers/RentalController.php:69-70](), [resources/views/rentals/mine.blade.php:18-34]()

---

## Ratings & Reviews
The `RatingController` allows users to provide feedback on movies. This system uses an "upsert" pattern: if a user has already rated a movie, their existing review is updated rather than creating a duplicate [app/Http/Controllers/RatingController.php:38-46]().

*   **Scoring**: Users provide a 1-5 star integer rating and an optional text review [app/Http/Controllers/RatingController.php:24-28]().
*   **Display**: Average ratings and review counts are aggregated and displayed on movie cards and detail pages [resources/views/movies/show.blade.php:43-53]().
*   **Ownership**: Users can only delete or modify ratings they created [app/Http/Controllers/RatingController.php:65-67]().

For details on the rating submission and display logic, see [Ratings & Reviews](#4.3).

**Sources:** [app/Http/Controllers/RatingController.php:14-73](), [app/Models/Rating.php:1-39]()

---

## Code Entity Mapping
The following diagram maps the business logic actions to the specific Controller methods and Eloquent Models involved.

**Logic to Code Mapping**
```mermaid
graph LR
    subgraph "Rental Actions"
        A["Rent Movie"] --> B["RentalController@store"]
        C["Extend Rental"] --> D["RentalController@extend"]
        E["Return Movie"] --> F["RentalController@returnMovie"]
    end

    subgraph "Wallet Actions"
        G["Deposit"] --> H["WalletController@deposit"]
        I["Admin Adjust"] --> J["UserController@updateWallet"]
    end

    subgraph "Data Entities"
        B & D & F --> K["Rental Model"]
        H & J --> L["User Model"]
    end
```
**Sources:** [app/Http/Controllers/RentalController.php:21-165](), [app/Models/Rental.php:14-28](), [app/Models/User.php:15-30]()

### Summary Table of Rental States

| Status | Description | Impact on User |
| :--- | :--- | :--- |
| `ongoing` | Movie is currently with the user. | Counts towards the 3-rental limit [app/Http/Controllers/RentalController.php:40-42](). |
| `returned` | Movie has been returned by the user. | Frees up a rental slot; `return_date` is recorded [app/Http/Controllers/RentalController.php:142-145](). |
| `overdue` | Current date is past the `due_date`. | Visual warning in UI; does not block returns [resources/views/rentals/mine.blade.php:76-81](). |

**Sources:** [app/Models/Rental.php:18-28](), [resources/views/rentals/mine.blade.php:99-111]()
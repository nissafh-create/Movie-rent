# Wallet System

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/Admin/UserController.php](app/Http/Controllers/Admin/UserController.php)
- [app/Http/Controllers/WalletController.php](app/Http/Controllers/WalletController.php)
- [database/migrations/2026_04_24_104739_add_wallet_balance_to_users_table.php](database/migrations/2026_04_24_104739_add_wallet_balance_to_users_table.php)
- [resources/views/admin/users/create.blade.php](resources/views/admin/users/create.blade.php)
- [resources/views/admin/users/edit.blade.php](resources/views/admin/users/edit.blade.php)
- [resources/views/admin/users/index.blade.php](resources/views/admin/users/index.blade.php)

</details>



The Wallet System provides a virtual currency mechanism within the Movie Rent application, allowing users to maintain a balance for movie rentals and extensions. It supports user self-service deposits and administrative adjustments.

## Data Model & Storage

The wallet balance is stored directly on the `users` table via the `wallet_balance` field. This field is a decimal with a precision of 10 and a scale of 2, ensuring accurate financial calculations [database/migrations/2026_04_24_104739_add_wallet_balance_to_users_table.php:18-18]().

### User Model Integration
The `User` model manages the state of the balance. By default, new users start with a balance of `0.00` [database/migrations/2026_04_24_104739_add_wallet_balance_to_users_table.php:18-18](). During manual user creation by an admin, this can be initialized to a specific value [app/Http/Controllers/Admin/UserController.php:56-56]().

**Sources:**
- [database/migrations/2026_04_24_104739_add_wallet_balance_to_users_table.php:15-20]()
- [app/Http/Controllers/Admin/UserController.php:49-59]()

## User Self-Service Deposits

Users can add funds to their own accounts through the `WalletController`. This system simulates a payment gateway transaction.

### Deposit Implementation
The `deposit` function handles incoming requests to increase the balance. It enforces a minimum deposit of $1.00 and a maximum of $500.00 per transaction to prevent anomalous data entry [app/Http/Controllers/WalletController.php:23-25]().

| Feature | Specification |
| :--- | :--- |
| **Controller** | `WalletController` |
| **Method** | `deposit(Request $request)` |
| **Route** | `POST /wallet/deposit` |
| **Logic** | Uses Eloquent's `increment()` to ensure atomic updates to `wallet_balance` [app/Http/Controllers/WalletController.php:30-30]() |

**Sources:**
- [app/Http/Controllers/WalletController.php:14-34]()

## Admin Wallet Management

Administrators have granular control over user balances via the `Admin\UserController`. This is primarily used for manual credits, refunds, or correcting balance errors.

### Administrative Adjustments
The `updateWallet` method allows admins to provide a positive or negative "adjustment" value [app/Http/Controllers/Admin/UserController.php:105-123]().

1.  **Validation**: The adjustment must be numeric [app/Http/Controllers/Admin/UserController.php:108-109]().
2.  **Floor Enforcement**: The system calculates the `newBalance` and explicitly prevents it from dropping below `$0.00` [app/Http/Controllers/Admin/UserController.php:112-117]().
3.  **Persistence**: The user record is updated with the calculated `newBalance` [app/Http/Controllers/Admin/UserController.php:119-119]().

### Admin UI Components
The admin interface provides a dedicated "Wallet Management" card within the user edit view [resources/views/admin/users/edit.blade.php:20-38](). It displays the current balance using `number_format` for readability [resources/views/admin/users/edit.blade.php:24-24]().

**Sources:**
- [app/Http/Controllers/Admin/UserController.php:105-123]()
- [resources/views/admin/users/edit.blade.php:20-38]()

## Technical Workflows

### Deposit Logic Flow
The following diagram illustrates the data flow when a user initiates a self-service deposit.

**User Deposit Sequence**
```mermaid
sequenceDiagram
    participant U as "User (Browser)"
    participant WC as "WalletController@deposit"
    participant DB as "users Table (SQLite/MySQL)"

    U->>WC: POST /wallet/deposit {amount}
    Note over WC: validate(amount >= 1 && amount <= 500)
    WC->>DB: increment("wallet_balance", amount)
    DB-->>WC: Success
    WC-->>U: Redirect Back with Success Message
```
**Sources:**
- [app/Http/Controllers/WalletController.php:21-33]()

### Admin Adjustment Logic Flow
The following diagram maps the admin's interaction with the `UserController` to the underlying database changes.

**Admin Wallet Adjustment Mapping**
```mermaid
graph TD
    subgraph "View Layer"
        V_EDIT["admin/users/edit.blade.php"]
    end

    subgraph "Controller Layer"
        C_ADMIN["Admin\UserController"]
        M_UPDATE["updateWallet(Request, User)"]
    end

    subgraph "Database Layer"
        MODEL_USER["App\Models\User"]
        FIELD_BAL["wallet_balance"]
    end

    V_EDIT -- "POST /admin/users/{user}/wallet" --> M_UPDATE
    M_UPDATE -- "round(adjustment, 2)" --> M_UPDATE
    M_UPDATE -- "Check newBalance < 0" --> M_UPDATE
    M_UPDATE -- "$user->update()" --> MODEL_USER
    MODEL_USER -- "SQL UPDATE" --> FIELD_BAL
```
**Sources:**
- [app/Http/Controllers/Admin/UserController.php:105-123]()
- [resources/views/admin/users/edit.blade.php:26-37]()

## Balance Enforcement Rules

| Rule | Enforcement Location | Description |
| :--- | :--- | :--- |
| **Non-Negative Balance** | `UserController@updateWallet` | Admins cannot debit a wallet if the resulting balance would be less than zero [app/Http/Controllers/Admin/UserController.php:115-117](). |
| **Precision** | `WalletController` & `UserController` | All inputs are cast to floats and rounded to 2 decimal places before persistence [app/Http/Controllers/WalletController.php:28-28](), [app/Http/Controllers/Admin/UserController.php:111-111](). |
| **Initial State** | `database migration` | Default balance is set to `0.00` at the database schema level [database/migrations/2026_04_24_104739_add_wallet_balance_to_users_table.php:18-18](). |

**Sources:**
- [app/Http/Controllers/Admin/UserController.php:105-123]()
- [app/Http/Controllers/WalletController.php:21-33]()
- [database/migrations/2026_04_24_104739_add_wallet_balance_to_users_table.php:15-20]()
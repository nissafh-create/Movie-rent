# Admin User Management

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/Admin/UserController.php](app/Http/Controllers/Admin/UserController.php)
- [resources/views/admin/users/create.blade.php](resources/views/admin/users/create.blade.php)
- [resources/views/admin/users/edit.blade.php](resources/views/admin/users/edit.blade.php)
- [resources/views/admin/users/index.blade.php](resources/views/admin/users/index.blade.php)

</details>



The Admin User Management module provides administrative control over all user accounts within the Movie Rent application. Managed via the `Admin\UserController`, it facilitates account creation, profile updates, role assignments, and direct wallet balance adjustments.

## Core Functionality

The `Admin\UserController` handles the lifecycle of user accounts with specific safeguards for security (password hashing) and system integrity (prevention of self-deletion).

### User Listing and Statistics
The user index provides a paginated overview of all registered accounts. To optimize performance, it utilizes Eloquent's `withCount` method to retrieve the number of rentals per user without loading full rental objects.

*   **Implementation**: `UserController::index()` [app/Http/Controllers/Admin/UserController.php:22-28]()
*   **Data Retrieval**: `User::withCount('rentals')->latest()->paginate(15)` [app/Http/Controllers/Admin/UserController.php:26-26]()
*   **View**: `resources/views/admin/users/index.blade.php` [resources/views/admin/users/index.blade.php:1-75]()

### Account Creation and Role Assignment
Admins can manually create users, assigning them either the `admin` or `user` role. During creation, an initial wallet balance can be set.

*   **Validation**: The `store` method enforces unique email addresses and password confirmation [app/Http/Controllers/Admin/UserController.php:41-50]().
*   **Security**: Passwords are encrypted using `Hash::make()` before persistence [app/Http/Controllers/Admin/UserController.php:53-53]().
*   **Defaulting**: If no wallet balance is provided, it defaults to `0` [app/Http/Controllers/Admin/UserController.php:56-56]().

### User Update Logic
The update process handles sensitive fields like email and password with specific conditional logic:
1.  **Email Uniqueness**: Uses `Rule::unique('users')->ignore($user->id)` to allow the user to keep their current email while preventing duplicates with other accounts [app/Http/Controllers/Admin/UserController.php:81-81]().
2.  **Optional Password Change**: If the password field is left empty in the edit form, the `password` key is removed from the update array to prevent overwriting the existing hash with null [app/Http/Controllers/Admin/UserController.php:87-92]().

### Self-Deletion Prevention
To prevent an administrator from locking themselves out of the system, the `destroy` method includes a safety check comparing the authenticated user's ID with the target user's ID.

*   **Logic**: `if (auth()->id() === $user->id)` [app/Http/Controllers/Admin/UserController.php:131-133]()
*   **UI Safeguard**: The "Delete" button is hidden for the current user's row in the index table [resources/views/admin/users/index.blade.php:50-57]().

**Sources:**
- `app/Http/Controllers/Admin/UserController.php`
- `resources/views/admin/users/index.blade.php`
- `resources/views/admin/users/create.blade.php`

---

## Wallet Adjustment System

Beyond standard CRUD, the `UserController` includes a specialized endpoint for modifying user funds. This is used for manual refunds, bonuses, or corrections.

### Implementation Detail
The `updateWallet` function accepts an `adjustment` value (positive for credits, negative for debits). It enforces a floor of `$0.00` to prevent users from having negative balances.

| Step | Logic | Code Entity |
| :--- | :--- | :--- |
| **Validation** | Ensure adjustment is numeric | `UserController::updateWallet` [app/Http/Controllers/Admin/UserController.php:107-109]() |
| **Calculation** | `$user->wallet_balance + $adjustment` | `UserController::updateWallet` [app/Http/Controllers/Admin/UserController.php:112-112]() |
| **Constraint** | Reject if `newBalance < 0` | `UserController::updateWallet` [app/Http/Controllers/Admin/UserController.php:115-117]() |
| **Persistence** | Update `wallet_balance` column | `UserController::updateWallet` [app/Http/Controllers/Admin/UserController.php:119-119]() |

**Sources:**
- `app/Http/Controllers/Admin/UserController.php`
- `resources/views/admin/users/edit.blade.php`

---

## Technical Diagrams

### User Management Data Flow
This diagram illustrates the interaction between the Admin Controller and the User Model during account updates.

```mermaid
sequenceDiagram
    participant A as Admin (Browser)
    participant C as UserController
    participant M as User Model (Eloquent)
    participant D as DB: users table

    A->>C: update(Request, User)
    Note over C: Validate Name, Email, Role
    alt Password Provided
        C->>C: Hash::make(password)
    else Password Empty
        C->>C: unset(validated['password'])
    end
    C->>M: update(validated)
    M->>D: UPDATE users SET ... WHERE id = ?
    D-->>M: Success
    M-->>C: Boolean
    C->>A: Redirect to admin.users.index
```
**Sources:**
- `app/Http/Controllers/Admin/UserController.php:75-98`()

### Code Entity Mapping
Associates UI components and routes with the underlying Controller methods and Model properties.

```mermaid
graph TD
    subgraph "Blade Views"
        V_INDEX["admin/users/index.blade.php"]
        V_EDIT["admin/users/edit.blade.php"]
        V_CREATE["admin/users/create.blade.php"]
    end

    subgraph "Admin\UserController"
        UC_INDEX["index()"]
        UC_STORE["store()"]
        UC_UPDATE["update()"]
        UC_WALLET["updateWallet()"]
        UC_DELETE["destroy()"]
    end

    subgraph "App\Models\User"
        M_USER["User Model"]
        P_WALLET["wallet_balance"]
        P_ROLE["role"]
        R_RENTALS["rentals() relationship"]
    end

    V_INDEX -- "GET /admin/users" --> UC_INDEX
    UC_INDEX -- "withCount('rentals')" --> R_RENTALS
    
    V_CREATE -- "POST /admin/users" --> UC_STORE
    UC_STORE -- "create()" --> M_USER

    V_EDIT -- "PUT /admin/users/{user}" --> UC_UPDATE
    V_EDIT -- "POST /admin/users/{user}/wallet" --> UC_WALLET
    
    UC_WALLET -- "update()" --> P_WALLET
    UC_UPDATE -- "update()" --> P_ROLE
    
    V_INDEX -- "DELETE /admin/users/{user}" --> UC_DELETE
    UC_DELETE -- "delete()" --> M_USER
```
**Sources:**
- `app/Http/Controllers/Admin/UserController.php:17-138`()
- `resources/views/admin/users/index.blade.php:4-59`()
- `resources/views/admin/users/edit.blade.php:26-42`()
# Admin Panel

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/Admin/RentalController.php](app/Http/Controllers/Admin/RentalController.php)
- [app/Http/Middleware/IsAdmin.php](app/Http/Middleware/IsAdmin.php)
- [bootstrap/app.php](bootstrap/app.php)
- [resources/views/admin/dashboard.blade.php](resources/views/admin/dashboard.blade.php)
- [resources/views/admin/rentals/create.blade.php](resources/views/admin/rentals/create.blade.php)
- [resources/views/admin/rentals/index.blade.php](resources/views/admin/rentals/index.blade.php)
- [resources/views/layouts/admin.blade.php](resources/views/layouts/admin.blade.php)
- [resources/views/layouts/app.blade.php](resources/views/layouts/app.blade.php)
- [resources/views/layouts/guest.blade.php](resources/views/layouts/guest.blade.php)
- [resources/views/rentals/mine.blade.php](resources/views/rentals/mine.blade.php)

</details>



The Admin Panel provides a centralized management interface for administrators to oversee the movie rental ecosystem. It encompasses dashboard analytics, user account management, catalog curation (movies, actors, genres), and manual rental transaction handling.

## Overview and Access Control

Access to the admin portal is restricted via the `IsAdmin` middleware [app/Http/Middleware/IsAdmin.php:18-31](), which checks the `role` attribute of the authenticated `User` model. This middleware is aliased as `admin` in the application configuration [bootstrap/app.php:15-17]().

The interface is built using a dedicated layout component, `admin.blade.php` [resources/views/layouts/admin.blade.php:1-68](), which features a persistent sidebar for navigation between the various management modules.

### Admin System Mapping
The following diagram maps high-level administrative tasks to the specific code entities responsible for their execution.

| Admin Task | Controller | View Directory |
|:---|:---|:---|
| Dashboard & Stats | `DashboardController` | `resources/views/admin/dashboard.blade.php` |
| Catalog Management | `Admin\MovieController` | `resources/views/admin/movies/` |
| User & Wallet Oversight | `Admin\UserController` | `resources/views/admin/users/` |
| Rental Transactions | `Admin\RentalController` | `resources/views/admin/rentals/` |
| Taxonomy (Genres/Actors) | `Admin\GenreController` | `resources/views/admin/genres/` |

**Sources:**
- [app/Http/Middleware/IsAdmin.php:18-31]()
- [bootstrap/app.php:15-17]()
- [resources/views/layouts/admin.blade.php:26-57]()

## Dashboard and Analytics

The landing page of the admin portal provides a high-level summary of the system's health and financial performance [resources/views/admin/dashboard.blade.php:3-5](). It displays key performance indicators (KPIs) and recent activity.

*   **Catalog Stats:** Total counts for movies, actors, and genres [resources/views/admin/dashboard.blade.php:9-25]().
*   **Financial Metrics:** Total revenue from paid rentals and the current "pending" value of movies currently rented out [resources/views/admin/dashboard.blade.php:33-43]().
*   **Recent Activity:** A table displaying the most recent rental transactions, including user details, movie titles, and payment status [resources/views/admin/dashboard.blade.php:47-100]().

**Sources:**
- [resources/views/admin/dashboard.blade.php:1-103]()

## Management Modules

The admin panel is divided into specialized modules, each handled by a dedicated controller under the `App\Http\Controllers\Admin` namespace.

### Catalog Management
Administrators have full CRUD (Create, Read, Update, Delete) capabilities over the movie library and its associated metadata.
*   **Movies:** Manage titles, pricing, and posters. For details, see [Admin Movie Management](#5.1).
*   **Genres & Actors:** Manage the taxonomies used to categorize and describe movies. For details, see [Admin Genre & Actor Management](#5.4).

### User and Financial Oversight
This module allows admins to manage the user base and intervene in the wallet system.
*   **Users:** View user activity, edit profiles, or change roles.
*   **Wallets:** Manually adjust user balances (e.g., for refunds or manual credits). For details, see [Admin User Management](#5.2).

### Rental Lifecycle Management
While users rent movies via the public storefront, admins have a specialized interface for global rental oversight [app/Http/Controllers/Admin/RentalController.php:17-107]().
*   **Manual Entry:** Admins can create rentals manually, bypassing the standard wallet balance checks required for regular users [app/Http/Controllers/Admin/RentalController.php:39-75]().
*   **Status Control:** Admins can manually mark rentals as "returned" or delete erroneous transaction records [app/Http/Controllers/Admin/RentalController.php:80-106]().
*   **Soft Delete Support:** The rental index specifically includes movies that have been soft-deleted to ensure historical records remain accurate [app/Http/Controllers/Admin/RentalController.php:24]().

For details, see [Admin Rental Management](#5.3).

## Administrative Flow Logic

The following diagram illustrates how administrative requests are routed through the security layer into the management controllers.

### Admin Request Pipeline
```mermaid
graph TD
    subgraph "Request Layer"
        A["HTTP Request /admin/*"] --> B["IsAdmin Middleware"]
    end

    subgraph "Security Check"
        B -- "User->role === 'admin'" --> C["Route Dispatcher"]
        B -- "User->role !== 'admin'" --> D["403 Forbidden"]
    end

    subgraph "Controller Layer"
        C --> E["Admin\MovieController"]
        C --> F["Admin\RentalController"]
        C --> G["Admin\UserController"]
    end

    subgraph "View Layer"
        E --> H["x-admin-layout"]
        F --> H
        G --> H
    end
```

**Sources:**
- [app/Http/Middleware/IsAdmin.php:25-27]()
- [app/Http/Controllers/Admin/RentalController.php:17-26]()
- [resources/views/layouts/admin.blade.php:19-66]()
- [resources/views/admin/rentals/index.blade.php:1]()
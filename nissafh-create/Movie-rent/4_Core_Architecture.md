# Core Architecture

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/Auth/RegisteredUserController.php](app/Http/Controllers/Auth/RegisteredUserController.php)
- [app/Http/Controllers/Controller.php](app/Http/Controllers/Controller.php)
- [app/Http/Middleware/IsAdmin.php](app/Http/Middleware/IsAdmin.php)
- [app/Providers/AppServiceProvider.php](app/Providers/AppServiceProvider.php)
- [app/View/Components/AdminLayout.php](app/View/Components/AdminLayout.php)
- [app/View/Components/AppLayout.php](app/View/Components/AppLayout.php)
- [app/View/Components/GuestLayout.php](app/View/Components/GuestLayout.php)
- [bootstrap/app.php](bootstrap/app.php)
- [bootstrap/providers.php](bootstrap/providers.php)
- [resources/views/layouts/admin.blade.php](resources/views/layouts/admin.blade.php)
- [resources/views/layouts/app.blade.php](resources/views/layouts/app.blade.php)
- [resources/views/layouts/guest.blade.php](resources/views/layouts/guest.blade.php)
- [routes/auth.php](routes/auth.php)
- [routes/web.php](routes/web.php)

</details>



The Movie-Rent application is built on the **Laravel** framework, adhering to the **Model-View-Controller (MVC)** architectural pattern. The system is divided into two primary portals: a public-facing movie catalog for customers and a restricted administrative dashboard for catalog and user management.

## System Overview

The application utilizes a centralized routing system that leverages middleware to enforce role-based access control. The data layer is managed by **Eloquent ORM**, providing an expressive interface for database interactions, while the frontend is powered by the **Blade** templating engine and **Tailwind CSS**.

### Code-to-Entity Mapping: Request Lifecycle
The following diagram illustrates how a web request moves from the routing layer through middleware into the Controller and Model layers.

Title: Request Flow Architecture
```mermaid
graph TD
    subgraph "Routing & Middleware"
        A["routes/web.php"] --> B["bootstrap/app.php (Middleware Aliases)"]
        B --> C["IsAdmin Middleware"]
    end

    subgraph "Controller Layer"
        C --> D["Admin\MovieController"]
        A --> E["MovieController (Public)"]
    end

    subgraph "Data Layer (Eloquent)"
        D --> F["Movie Model"]
        E --> F
        F --> G[("Database")]
    end

    subgraph "View Layer (Blade)"
        D --> H["AdminLayout"]
        E --> I["AppLayout"]
    end
```
Sources: [routes/web.php:1-20](), [bootstrap/app.php:14-18](), [app/Http/Middleware/IsAdmin.php:1-20]()

## Routing & Middleware

The application defines its URL structure in `routes/web.php` and `routes/auth.php`. It employs a "Two-Portal" design where routes are partitioned by authentication status and user roles.

*   **Public Routes**: Accessible to all visitors, covering movie browsing, actor profiles, and genre listings [routes/web.php:37-51]().
*   **Authenticated Routes**: Protected by the `auth` middleware, including rental actions, wallet management, and profile settings [routes/web.php:76-96]().
*   **Admin Routes**: Prefixed with `/admin` and protected by the `admin` alias (pointing to `IsAdmin` middleware), providing full CRUD access to system resources [routes/web.php:108-160]().

The `dashboard` route serves as a logic gate, redirecting users to either the Admin Dashboard or the "My Rentals" page based on the `role` attribute of the `User` model [routes/web.php:62-67]().

For details, see [Routing & Middleware](#2.1).

Sources: [routes/web.php:62-67](), [routes/web.php:108-108](), [bootstrap/app.php:15-17]()

## Eloquent Data Models

The application uses Eloquent models to represent business entities and their relationships. Key models include:

| Model | Primary Responsibility |
| :--- | :--- |
| `User` | Manages authentication, roles (`admin`/`user`), and `wallet_balance`. |
| `Movie` | Stores film metadata, pricing, and links to genres and actors. |
| `Rental` | Tracks the lifecycle of a transaction (ongoing, returned, late). |
| `Genre` | Categorizes movies and provides UI iconography. |

Models are located in `app/Models/` and utilize features like **SoftDeletes** for movies and rentals to preserve historical transaction data even if a catalog item is removed.

For details, see [Eloquent Data Models](#2.2).

Sources: [app/Models/User.php:1-50](), [app/Models/Movie.php:1-30](), [routes/web.php:113-120]()

## Blade Layout System & UI Components

The UI is structured using **Blade Components**, specifically "Layout" components that wrap page content. This ensures a consistent look and feel across different application sections.

Title: UI Layout Hierarchy
```mermaid
graph TD
    subgraph "Layout Components"
        GL["GuestLayout (layouts.guest)"]
        AL["AppLayout (layouts.app)"]
        ADL["AdminLayout (layouts.admin)"]
    end

    subgraph "View Composition"
        GL --> V1["Login / Register Views"]
        AL --> V2["Movie Catalog / My Rentals"]
        ADL --> V3["Admin Dashboard / CRUD Tables"]
    end

    subgraph "Navigation"
        AL --> N1["layouts.navigation"]
        ADL --> N2["Admin Sidebar (aside)"]
    end
```

The system uses three primary layouts:
1.  **GuestLayout**: For unauthenticated pages like login and registration [app/View/Components/GuestLayout.php:8-17]().
2.  **AppLayout**: The standard wrapper for authenticated users, including the main navigation bar [app/View/Components/AppLayout.php:8-17]().
3.  **AdminLayout**: A specialized sidebar-based layout for the administrative portal [app/View/Components/AdminLayout.php:7-13]().

For details, see [Blade Layout System & UI Components](#2.3).

Sources: [resources/views/layouts/admin.blade.php:18-66](), [resources/views/layouts/app.blade.php:18-34](), [resources/views/layouts/guest.blade.php:18-29]()
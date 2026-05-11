# Routing & Middleware

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/Auth/RegisteredUserController.php](app/Http/Controllers/Auth/RegisteredUserController.php)
- [app/Http/Middleware/IsAdmin.php](app/Http/Middleware/IsAdmin.php)
- [bootstrap/app.php](bootstrap/app.php)
- [routes/auth.php](routes/auth.php)
- [routes/console.php](routes/console.php)
- [routes/web.php](routes/web.php)

</details>



This section details the request handling architecture of the Movie Rent application. The system utilizes Laravel's routing engine to separate public access from authenticated actions and administrative management. Access control is enforced through a combination of standard Laravel middleware and custom role-based logic.

## Routing Structure

The application defines its web interface routes across two primary files: `routes/web.php` and `routes/auth.php`. These are registered within the application bootstrap process [bootstrap/app.php:8-13]().

### Public Routes
Public routes are accessible to any visitor without authentication. These primarily handle the browsing of the movie catalog, actors, and genres.

| URL Pattern | Controller Method | Purpose |
|:---|:---|:---|
| `/` | `MovieController@index` | Homepage (Movie catalog) [routes/web.php:37]() |
| `/movies` | `MovieController@index` | List all movies [routes/web.php:40]() |
| `/movies/{movie}` | `MovieController@show` | View specific movie details [routes/web.php:42]() |
| `/actors` | `ActorController@index` | List all actors [routes/web.php:45]() |
| `/actors/{actor}` | `ActorController@show` | View actor profile [routes/web.php:46]() |
| `/genres` | `GenreController@index` | List all genres [routes/web.php:50]() |

**Sources:** [routes/web.php:32-52]()

### Authentication Routes
The application includes `routes/auth.php` to handle Breeze-based authentication flows [routes/web.php:28]().

*   **Guest Middleware Group:** Handles `register`, `login`, `forgot-password`, and `verify-code` [routes/auth.php:16-44]().
*   **Auth Middleware Group:** Handles `logout`, `password-update`, and `confirm-password` [routes/auth.php:46-67]().

**Sources:** [routes/auth.php:1-68]()

---

## Middleware & Access Control

The application uses middleware to intercept requests and verify permissions before they reach the controller logic.

### IsAdmin Middleware
The custom `IsAdmin` middleware is the primary security gate for the administrative portal. It checks the `role` attribute of the authenticated `User` model [app/Http/Middleware/IsAdmin.php:25]().

*   **Logic:** If the user's role is not `'admin'`, the request is terminated with a `403 Forbidden` response [app/Http/Middleware/IsAdmin.php:26]().
*   **Registration:** The middleware is aliased as `'admin'` in the application configuration [bootstrap/app.php:15-17]().

### Role-Based Dashboard Redirection
The `/dashboard` route serves as a traffic controller. Instead of a static view, it uses a closure to redirect users based on their role [routes/web.php:62-67]().

**Redirection Flow:**
1.  **Admin User:** Redirected to `/admin/dashboard` [routes/web.php:64]().
2.  **Standard User:** Redirected to `/my-rentals` [routes/web.php:66]().

### Request Lifecycle Diagram
This diagram maps the flow of a request from the browser through the middleware stack to the specific route groups.

```mermaid
graph TD
    subgraph "Natural Language Space"
        User["User Browser"]
        Guest["Unauthenticated Visitor"]
        AdminUser["System Administrator"]
    end

    subgraph "Code Entity Space"
        WebPHP["routes/web.php"]
        AuthMid["'auth' Middleware"]
        AdminMid["IsAdmin.php ('admin')"]
        
        Dashboard["Route::get('/dashboard')"]
        AdminGroup["Route::prefix('admin')"]
        UserGroup["Authenticated Group"]
    end

    User --> WebPHP
    WebPHP --> Dashboard
    Dashboard -- "Auth::user()->role === 'admin'" --> AdminGroup
    Dashboard -- "Default" --> UserGroup

    AdminGroup --> AdminMid
    AdminMid -- "Pass" --> AdminController["Admin\MovieController"]
    AdminMid -- "Fail" --> Abort403["abort(403)"]

    Guest --> WebPHP
    WebPHP -- "Public Routes" --> MovieController["MovieController@index"]
```
**Sources:** [routes/web.php:58-67](), [app/Http/Middleware/IsAdmin.php:18-31](), [bootstrap/app.php:14-18]()

---

## Admin Route Grouping

Administrative routes are organized using a prefix and a middleware stack to ensure consistent security and URL structure.

*   **Prefix:** All routes are nested under `/admin` [routes/web.php:108]().
*   **Middleware:** Both `auth` and `admin` (IsAdmin) are required [routes/web.php:76](), [routes/web.php:108]().
*   **Named Routes:** Admin routes use the `admin.` prefix (e.g., `admin.movies.index`) to facilitate easy URL generation in Blade templates [routes/web.php:131-136]().

### Admin Dashboard Data Flow
The admin dashboard route [routes/web.php:111-129]() aggregates system-wide statistics before rendering the view.

```mermaid
graph LR
    subgraph "Code Entity Space"
        Route["Route::get('/admin/dashboard')"]
        MovieModel["App\Models\Movie"]
        RentalModel["App\Models\Rental"]
        AdminView["admin.dashboard.blade.php"]
    end

    Route --> MovieModel
    Route --> RentalModel
    MovieModel -- "count()" --> StatsArray["$stats"]
    RentalModel -- "where('status', 'ongoing')->count()" --> StatsArray
    StatsArray --> AdminView
```
**Sources:** [routes/web.php:111-129]()

---

## Summary of Protected Route Groups

| Group | Middleware | Prefix | Example URL |
|:---|:---|:---|:---|
| **Public** | None | None | `/movies` |
| **User API** | `auth` | None | `/rentals` [routes/web.php:79]() |
| **Profile** | `auth` | `/profile` | `/profile/edit` [routes/web.php:91]() |
| **Admin** | `auth`, `admin` | `/admin` | `/admin/movies` [routes/web.php:136]() |

**Sources:** [routes/web.php:76-108]()
# Project Overview

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [README.md](README.md)
- [artisan](artisan)
- [composer.json](composer.json)
- [composer.lock](composer.lock)
- [public/index.php](public/index.php)
- [resources/views/welcome.blade.php](resources/views/welcome.blade.php)
- [routes/web.php](routes/web.php)

</details>



The **Movie Rent** application is a comprehensive movie rental platform built with Laravel. It provides a dual-portal experience: a public-facing catalog where users can browse movies, actors, and genres, and an administrative backend for managing the entire system's inventory and users. The application features a virtual wallet system, rental lifecycle management (renting, extending, and returning), and a rating system.

### Core Capabilities
*   **Movie Catalog:** Searchable and filterable database of movies with detailed actor and genre associations.
*   **Rental Management:** Users can rent movies using a virtual balance, with enforcement of a 3-rental limit.
*   **Wallet System:** Integrated user balance management for processing rental transactions.
*   **Administrative Suite:** Full CRUD capabilities for movies, actors, genres, and user accounts, including financial adjustments.
*   **Authentication:** Robust registration flow featuring 6-digit email verification codes.

### Tech Stack
The project is built on a modern PHP stack:
*   **Framework:** [Laravel 12.0](composer.json:11-11)()
*   **Frontend:** Blade templates with Tailwind CSS (via Vite) and [Blade Heroicons](composer.json:10-10)()
*   **Authentication:** [Laravel Breeze](composer.json:16-16)()
*   **Database:** SQLite (default for local development) with Eloquent ORM.

---

### High-Level System Architecture

The application follows the standard Model-View-Controller (MVC) pattern, partitioned into public and administrative namespaces.

#### System Context Diagram
This diagram illustrates how external users and administrators interact with the primary code entry points.

Title: User and Admin Entry Points
```mermaid
graph TD
    subgraph "Public_Space"
        "Guest_User" --> "MovieController::index()"
        "Guest_User" --> "ActorController::show()"
    end

    subgraph "Authenticated_Space"
        "Registered_User" --> "RentalController::store()"
        "Registered_User" --> "WalletController::deposit()"
    end

    subgraph "Admin_Space"
        "Admin_User" --> "Admin/MovieController"
        "Admin_User" --> "Admin/UserController"
        "Admin_User" --> "Admin/RentalController"
    end

    "MovieController::index()" --- "routes/web.php"
    "Admin/MovieController" --- "routes/web.php"
    "RentalController::store()" --- "routes/web.php"
```
**Sources:** [routes/web.php:37-51](), [routes/web.php:79-88](), [routes/web.php:136-153]()

---

### Subsystem Relationships

The application is divided into several major subsystems that interact through the database and shared service logic.

#### Entity Relationship and Code Mapping
This diagram bridges the conceptual "Natural Language" entities to their specific Eloquent Model implementations and database interactions.

Title: Entity to Code Mapping
```mermaid
erDiagram
    "User_Model" ||--o{ "Rental_Model" : "places"
    "User_Model" {
        string role
        decimal wallet_balance
    }
    "Movie_Model" ||--o{ "Rental_Model" : "is_rented"
    "Movie_Model" }|--|| "Genre_Model" : "belongs_to"
    "Movie_Model" {
        string title
        decimal price_per_day
    }
    "Movie_Model" }|--|{ "Actor_Model" : "actor_movie_pivot"
    "Rental_Model" {
        string status
        datetime due_date
    }
```
**Sources:** [routes/web.php:15-18](), [routes/web.php:62-67](), [routes/web.php:113-120]()

---

### Child Pages

For detailed technical documentation on specific areas of the codebase, refer to the following pages:

*   **[Getting Started & Local Setup](#1.1)**
    Provides instructions on environment prerequisites, using the `setup` script defined in [composer.json:37-44](), and initializing the [database.sqlite](composer.json:65-65)() file.
*   **[Application Configuration](#1.2)**
    Explains how the application utilizes `.env` variables and the `config/` directory to manage environment-specific behavior, such as database connections and mail providers.

---
**Sources:**
* [composer.json:1-88]()
* [routes/web.php:1-153]()
* [artisan:1-19]()
* [public/index.php:1-21]()
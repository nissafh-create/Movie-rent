# Getting Started & Local Setup

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [.env.example](.env.example)
- [app/Http/Middleware/IsAdmin.php](app/Http/Middleware/IsAdmin.php)
- [app/Models/Genre.php](app/Models/Genre.php)
- [artisan](artisan)
- [bootstrap/app.php](bootstrap/app.php)
- [composer.json](composer.json)
- [config/app.php](config/app.php)
- [database/seeders/AdminUserSeeder.php](database/seeders/AdminUserSeeder.php)
- [database/seeders/DatabaseSeeder.php](database/seeders/DatabaseSeeder.php)
- [database/seeders/GenreSeeder.php](database/seeders/GenreSeeder.php)
- [package.json](package.json)
- [postcss.config.js](postcss.config.js)
- [public/index.php](public/index.php)
- [resources/css/app.css](resources/css/app.css)
- [tailwind.config.js](tailwind.config.js)
- [vite.config.js](vite.config.js)

</details>



This page provides a comprehensive technical guide for setting up the **Movie Rent** development environment. The application is built on the Laravel 12 framework, utilizing a TALL-adjacent stack (Tailwind CSS, Alpine.js, Laravel, and Blade) with Vite for asset bundling.

## Prerequisites

Before beginning, ensure your local machine has the following installed:
*   **PHP ^8.2** [composer.json:9-9]()
*   **Composer** (Dependency Manager for PHP)
*   **Node.js & NPM** (For frontend asset compilation)
*   **SQLite** (Default database driver for local development) [ .env.example:23-23]()

## Setup Workflow

The project includes a custom `setup` script within `composer.json` to automate the initial environment configuration.

### 1. Environment Configuration
The application relies on a `.env` file for environment-specific variables. The `setup` script automatically copies `.env.example` to `.env` if it does not exist [composer.json:39-39]().

**Key Configuration Keys:**
*   `APP_KEY`: Used for encryption. Generated via `php artisan key:generate` [composer.json:40-40]().
*   `DB_CONNECTION`: Set to `sqlite` by default [ .env.example:23-23]().
*   `MAIL_MAILER`: Set to `log` to capture outgoing verification emails in `storage/logs/laravel.log` [ .env.example:50-50]().

### 2. Dependency Installation
The project requires both PHP and JavaScript dependencies:
*   **PHP:** Installed via `composer install` [composer.json:38-38]().
*   **JS:** Installed via `npm install` [composer.json:42-42]().

### 3. Database Initialization
By default, the application uses a SQLite database located at `database/database.sqlite` [composer.json:65-65](). 
The migration process creates the schema for users, movies, genres, and rentals [composer.json:41-41]().

### 4. Seeding Data
To populate the application with initial data, run the seeders. This is critical for the `Genre` system which uses specific icons [database/seeders/GenreSeeder.php:15-28]().

```bash
php artisan db:seed
```

**System Bootstrapping Diagram**

The following diagram illustrates the relationship between the setup commands and the resulting code entities/files.

```mermaid
graph TD
    subgraph "CLI Commands"
        A["composer setup"] -- "calls" --> B["artisan key:generate"]
        A -- "calls" --> C["artisan migrate"]
        A -- "calls" --> D["npm run build"]
    end

    subgraph "Code Entity Space"
        B -- "Updates" --> E[".env -> APP_KEY"]
        C -- "Creates Tables" --> F["database.sqlite"]
        D -- "Compiles" --> G["public/build/assets"]
    end

    subgraph "Configuration Space"
        E -- "Used by" --> H["config/app.php"]
        F -- "Configured in" --> I["config/database.php"]
    end
```
**Sources:** [composer.json:36-44](), [config/app.php:100-100](), [ .env.example:23-23]()

---

## Local Development Execution

The project utilizes `npx concurrently` to run multiple processes required for a full development experience [composer.json:47-47]().

### The `npm run dev` Command
Running `npm run dev` initiates four parallel services:
1.  **PHP Server:** Runs `php artisan serve` for the backend.
2.  **Vite:** Compiles `resources/css/app.css` and `resources/js/app.js` in real-time [vite.config.js:7-7]().
3.  **Queue Worker:** Runs `php artisan queue:listen` to process background tasks (like email verification).
4.  **Pail:** Runs `php artisan pail` for real-time log tailing.

### Asset Pipeline
The frontend uses Tailwind CSS, which is processed through PostCSS [postcss.config.js:1-6](). The `tailwind.config.js` is configured to scan Blade templates and vendor views for utility classes [tailwind.config.js:6-10]().

**Data Flow: Asset Compilation**

```mermaid
graph LR
    subgraph "Source Space"
        CSS["resources/css/app.css"]
        JS["resources/js/app.js"]
        Blade["resources/views/**/*.blade.php"]
    end

    subgraph "Processing Space (Vite)"
        Vite["vite.config.js"]
        Tailwind["tailwind.config.js"]
    end

    subgraph "Runtime Space"
        Index["public/index.php"]
        Layout["app.blade.php"]
    end

    CSS & JS --> Vite
    Blade -- "Class Scanning" --> Tailwind
    Tailwind -- "Directives" --> Vite
    Vite -- "Manifest/Inject" --> Layout
    Layout -- "Rendered by" --> Index
```
**Sources:** [vite.config.js:1-11](), [tailwind.config.js:1-21](), [resources/css/app.css:1-4](), [public/index.php:1-21]()

---

## Initial User Access

After seeding, the application contains a default test user:
*   **Email:** `test@example.com` [database/seeders/DatabaseSeeder.php:22-22]()
*   **Password:** `password` (default for `User::factory()`)

For administrative access, the `AdminUserSeeder` (if executed) creates an account with elevated privileges, bypassing the `IsAdmin` middleware checks [app/Http/Middleware/IsAdmin.php:15-25]().

### Summary Table of Setup Commands

| Task | Command | Impact |
| :--- | :--- | :--- |
| **Full Setup** | `composer run setup` | Installs deps, generates keys, migrates DB, builds assets. |
| **Start Dev** | `npm run dev` | Starts server, Vite, queue, and logs. |
| **Migrate DB** | `php artisan migrate` | Updates SQLite schema. |
| **Seed DB** | `php artisan db:seed` | Populates genres and test users. |
| **Run Tests** | `php artisan test` | Executes PHPUnit feature and unit tests. |

**Sources:** [composer.json:36-52](), [database/seeders/DatabaseSeeder.php:20-24](), [database/seeders/GenreSeeder.php:30-36]()
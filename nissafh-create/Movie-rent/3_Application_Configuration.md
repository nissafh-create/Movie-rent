# Application Configuration

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [.env.example](.env.example)
- [config/app.php](config/app.php)
- [config/auth.php](config/auth.php)
- [config/cache.php](config/cache.php)
- [config/database.php](config/database.php)
- [config/filesystems.php](config/filesystems.php)
- [config/logging.php](config/logging.php)
- [config/mail.php](config/mail.php)
- [config/queue.php](config/queue.php)
- [config/services.php](config/services.php)
- [config/session.php](config/session.php)

</details>



This page provides a technical reference for the Movie-rent application's configuration system. The application utilizes Laravel's configuration architecture, where settings are defined in PHP files within the `config/` directory and values are dynamically injected from the `.env` file using the `env()` helper function.

## Configuration Data Flow

The application centralizes environment-specific variables in the `.env` file, which are then mapped to internal configuration keys. This allows the codebase to remain portable across local, staging, and production environments.

### Environment to Config Mapping
The following diagram illustrates how specific environment variables flow into the application's configuration subsystems.

**Configuration Mapping Diagram**
```mermaid
graph TD
    subgraph ".env File"
        E1["DB_CONNECTION"]
        E2["SESSION_DRIVER"]
        E3["MAIL_MAILER"]
        E4["CACHE_STORE"]
        E5["APP_KEY"]
    end

    subgraph "Config Entity Space"
        C1["config/database.php"]
        C2["config/session.php"]
        C3["config/mail.php"]
        C4["config/cache.php"]
        C5["config/app.php"]
    end

    E1 -->|maps to 'default'| C1
    E2 -->|maps to 'driver'| C2
    E4 -->|maps to 'default'| C4
    E3 -->|maps to 'default'| C3
    E5 -->|maps to 'key'| C5

    subgraph "Laravel Framework"
        L1["DatabaseManager"]
        L2["SessionManager"]
        L3["MailManager"]
    end

    C1 --> L1
    C2 --> L2
    C3 --> L3
```
**Sources:** [.env.example:1-66](), [config/database.php:20-20](), [config/session.php:21-21](), [config/mail.php:17-17](), [config/cache.php:18-18]()

---

## Core Configuration Modules

### 1. Application (`config/app.php`)
Defines high-level application settings including the encryption cipher and locale.
*   **Key Settings:**
    *   `name`: Application name, defaults to "Laravel" if `APP_NAME` is unset [config/app.php:16-16]().
    *   `env`: Environment state (local/production) [config/app.php:29-29]().
    *   `key`: The `APP_KEY` used for encrypting cookies and session data [config/app.php:100-100]().
    *   `cipher`: Set to `AES-256-CBC` [config/app.php:98-98]().

### 2. Database (`config/database.php`)
Manages connections for the movie catalog and user data. The default connection is set via `DB_CONNECTION`, which defaults to `sqlite` [config/database.php:20-20]().
*   **SQLite:** Uses the database path defined in `DB_DATABASE` or `database/database.sqlite` [config/database.php:38-38]().
*   **MySQL/MariaDB:** Configured with standard host, port, and credential mapping [config/database.php:47-85]().
*   **Redis:** Configures the `phpredis` client for high-performance key-value storage [config/database.php:146-182]().

### 3. Authentication (`config/auth.php`)
Configures user access control and password reset logic.
*   **Guards:** The `web` guard uses the `session` driver [config/auth.php:41-44]().
*   **Providers:** The `users` provider uses the `Eloquent` driver and targets the `App\Models\User` class [config/auth.php:65-68]().
*   **Password Resets:** Tokens are stored in the `password_reset_tokens` table and expire after 60 minutes [config/auth.php:96-101]().

**Auth Configuration Architecture**
```mermaid
graph LR
    subgraph "Auth Subsystem"
        Guard["'web' (Session)"]
        Provider["'users' (Eloquent)"]
        Model["App\Models\User"]
    end

    subgraph "Database Tables"
        T1["users"]
        T2["password_reset_tokens"]
    end

    Guard --> Provider
    Provider --> Model
    Model --> T1
    Provider -.-> T2
```
**Sources:** [config/auth.php:3-3](), [config/auth.php:41-45](), [config/auth.php:65-68](), [config/auth.php:98-98]()

---

## Storage and Infrastructure

### 4. Cache (`config/cache.php`)
Controls temporary data storage. The default store is `database` [config/cache.php:18-18](), which utilizes the `cache` table [config/cache.php:45-45](). This is critical for performance in movie listing queries.

### 5. Session (`config/session.php`)
Defines how user sessions (including rental carts and admin auth) are persisted.
*   **Driver:** Defaults to `database` [config/session.php:21-21]().
*   **Lifetime:** 120 minutes by default [config/session.php:35-35]().
*   **Cookie Security:** `http_only` is set to true to prevent XSS access to session cookies [config/session.php:185-185]().

### 6. Filesystems (`config/filesystems.php`)
Manages movie posters and actor photos.
*   **Local Disk:** Private storage at `storage/app/private` [config/filesystems.php:33-39]().
*   **Public Disk:** Publicly accessible storage at `storage/app/public` [config/filesystems.php:41-48]().
*   **Links:** A symbolic link maps `public/storage` to `storage/app/public` for web access [config/filesystems.php:76-78]().

### 7. Mail (`config/mail.php`)
Configures the delivery of verification codes and notifications.
*   **Default Mailer:** Set by `MAIL_MAILER`, defaulting to `log` for local development [config/mail.php:17-17]().
*   **Global From:** Configures the `address` and `name` for all outgoing application emails [config/mail.php:113-116]().

---

## Background Services

### 8. Queue (`config/queue.php`)
Handles asynchronous tasks like sending verification emails.
*   **Connection:** Defaults to `database` [config/queue.php:16-16]().
*   **Failed Jobs:** Logged in the `failed_jobs` table using the `database-uuids` driver [config/queue.php:124-127]().

### 9. Logging (`config/logging.php`)
Aggregates application errors and system events.
*   **Channels:** Uses a `stack` driver [config/logging.php:55-59]() that typically outputs to a `single` file at `storage/logs/laravel.log` [config/logging.php:61-66]().

### 10. Services (`config/services.php`)
Centralizes credentials for third-party integrations such as AWS (for S3/SES), Postmark, and Slack [config/services.php:17-37]().

**Sources:**
*   **App:** [config/app.php:1-127]()
*   **Auth:** [config/auth.php:1-118]()
*   **Cache:** [config/cache.php:1-118]()
*   **Database:** [config/database.php:1-185]()
*   **Filesystems:** [config/filesystems.php:1-81]()
*   **Logging:** [config/logging.php:1-133]()
*   **Mail:** [config/mail.php:1-119]()
*   **Queue:** [config/queue.php:1-130]()
*   **Services:** [config/services.php:1-39]()
*   **Session:** [config/session.php:1-185]()
*   **Env:** [.env.example:1-66]()
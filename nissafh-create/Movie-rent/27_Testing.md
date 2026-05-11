# Testing

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/Auth/NewPasswordController.php](app/Http/Controllers/Auth/NewPasswordController.php)
- [app/Http/Controllers/Auth/PasswordResetLinkController.php](app/Http/Controllers/Auth/PasswordResetLinkController.php)
- [phpunit.xml](phpunit.xml)
- [tests/Feature/Auth/AuthenticationTest.php](tests/Feature/Auth/AuthenticationTest.php)
- [tests/Feature/Auth/PasswordConfirmationTest.php](tests/Feature/Auth/PasswordConfirmationTest.php)
- [tests/Feature/Auth/PasswordResetTest.php](tests/Feature/Auth/PasswordResetTest.php)
- [tests/Feature/Auth/PasswordUpdateTest.php](tests/Feature/Auth/PasswordUpdateTest.php)
- [tests/Feature/Auth/RegistrationTest.php](tests/Feature/Auth/RegistrationTest.php)
- [tests/Feature/ExampleTest.php](tests/Feature/ExampleTest.php)
- [tests/Feature/ProfileTest.php](tests/Feature/ProfileTest.php)
- [tests/TestCase.php](tests/TestCase.php)
- [tests/Unit/ExampleTest.php](tests/Unit/ExampleTest.php)

</details>



The Movie-rent test suite provides comprehensive coverage for the application's core logic, focusing heavily on user lifecycle events such as authentication, registration, and profile management. The suite is built using PHPUnit and leverages Laravel's built-in testing utilities to perform feature-level assertions against a simulated environment.

### Test Configuration and Environment
The testing environment is configured via `phpunit.xml` to ensure tests are isolated and fast. It uses an in-memory SQLite database and array-based drivers for sessions and mail to avoid external dependencies.

| Setting | Value | Purpose |
|:---|:---|:---|
| `DB_CONNECTION` | `sqlite` [phpunit.xml:26]() | Uses SQLite for testing. |
| `DB_DATABASE` | `:memory:` [phpunit.xml:27]() | Runs migrations in RAM for speed. |
| `BCRYPT_ROUNDS` | `4` [phpunit.xml:23]() | Speeds up user creation by reducing hashing work. |
| `MAIL_MAILER` | `array` [phpunit.xml:29]() | Intercepts emails in memory. |

All feature tests extend the base `Tests\TestCase` [tests/TestCase.php:7](), which inherits from `Illuminate\Foundation\Testing\TestCase`. Most tests utilize the `RefreshDatabase` trait [tests/Feature/ProfileTest.php:11]() to reset the database state between each test method.

**Sources:**
- [phpunit.xml:1-37]()
- [tests/TestCase.php:1-11]()

---

### Test Suite Structure

The test suite is divided into two main directories as defined in the PHPUnit configuration [phpunit.xml:7-14]():

1.  **Unit Tests (`tests/Unit`)**: Contains low-level tests for isolated components.
2.  **Feature Tests (`tests/Feature`)**: Contains high-level tests that verify HTTP requests, controller logic, and database side effects.

#### Code to Entity Mapping: Test Organization
The following diagram illustrates how the test suite targets specific application controllers and models.

```mermaid
graph TD
    subgraph "Test Suite"
        A["AuthenticationTest"]
        B["RegistrationTest"]
        C["ProfileTest"]
        D["PasswordResetTest"]
    end

    subgraph "Application Logic"
        E["AuthenticatedSessionController"]
        F["RegisteredUserController"]
        G["ProfileController"]
        H["NewPasswordController"]
        I["User Model"]
    end

    A -- "tests login/logout" --> E
    B -- "tests signup" --> F
    C -- "tests updates/deletion" --> G
    D -- "tests reset logic" --> H
    E & F & G & H -- "persists to" --> I
```
**Sources:**
- [tests/Feature/Auth/AuthenticationTest.php:9]()
- [tests/Feature/Auth/RegistrationTest.php:8]()
- [tests/Feature/ProfileTest.php:9]()
- [tests/Feature/Auth/PasswordResetTest.php:11]()

---

### Feature Test Areas

The application's testing efforts are concentrated on the following critical paths:

#### Authentication and Registration
These tests ensure that users can securely access the system and that the custom registration flow (including email verification) functions correctly.
*   **Key Areas**: Login throttling, session persistence, and logout redirects.
*   **Verification**: Uses `Notification::fake()` [tests/Feature/Auth/PasswordResetTest.php:24]() to intercept password reset tokens and verify they are sent to the correct user.
*   For details, see [Authentication Feature Tests](#8.1).

#### Profile Management
Profile tests verify that users can manage their own identity and account security settings.
*   **Key Areas**: Updating name/email, changing passwords, and account deletion.
*   **Logic Verification**: Ensures that changing an email address nullifies the `email_verified_at` timestamp [tests/Feature/ProfileTest.php:43](), forcing re-verification.
*   For details, see [Profile Feature Tests](#8.2).

#### Request and Response Flow
The following diagram demonstrates the typical lifecycle of a Feature Test within the Movie-rent system, specifically for a profile update.

```mermaid
sequenceDiagram
    participant T as ProfileTest
    participant C as ProfileController
    participant M as User Model
    participant D as SQLite (Memory)

    T->>T: User::factory()->create()
    T->>C: patch('/profile', data)
    C->>M: update(data)
    M->>D: UPDATE users SET ...
    D-->>M: Success
    C-->>T: assertRedirect('/profile')
    T->>M: refresh()
    T->>T: assertSame('New Name', $user->name)
```
**Sources:**
- [tests/Feature/ProfileTest.php:24-44]()
- [app/Http/Controllers/Auth/NewPasswordController.php:32-62]()

---

### Child Pages
- [Authentication Feature Tests](#8.1): Detailed breakdown of login, registration, and password recovery test cases.
- [Profile Feature Tests](#8.2): Detailed coverage of profile updates, account security, and deletion logic.
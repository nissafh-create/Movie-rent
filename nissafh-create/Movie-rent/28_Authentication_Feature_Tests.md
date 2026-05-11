# Authentication Feature Tests

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/Auth/EmailVerificationNotificationController.php](app/Http/Controllers/Auth/EmailVerificationNotificationController.php)
- [app/Http/Controllers/Auth/NewPasswordController.php](app/Http/Controllers/Auth/NewPasswordController.php)
- [app/Http/Controllers/Auth/PasswordResetLinkController.php](app/Http/Controllers/Auth/PasswordResetLinkController.php)
- [resources/views/profile/partials/update-profile-information-form.blade.php](resources/views/profile/partials/update-profile-information-form.blade.php)
- [tests/Feature/Auth/AuthenticationTest.php](tests/Feature/Auth/AuthenticationTest.php)
- [tests/Feature/Auth/EmailVerificationTest.php](tests/Feature/Auth/EmailVerificationTest.php)
- [tests/Feature/Auth/PasswordResetTest.php](tests/Feature/Auth/PasswordResetTest.php)
- [tests/Feature/Auth/RegistrationTest.php](tests/Feature/Auth/RegistrationTest.php)

</details>



The Movie-rent application utilizes a comprehensive suite of feature tests to ensure the integrity of its authentication system. These tests cover the entire user lifecycle from registration and email verification to secure login, password management, and session termination. The test suite leverages Laravel's testing utilities such as `RefreshDatabase` to ensure a clean state for every test case and `Notification::fake()` to intercept outbound communications.

## 1. Authentication and Session Management

The `AuthenticationTest` class validates the core login and logout flows. It ensures that users can access the login interface, authenticate with valid credentials, and are blocked when providing incorrect information.

### Key Test Cases
*   **Login Rendering**: Verifies the `/login` route returns a 200 status [tests/Feature/Auth/AuthenticationTest.php:13-18]().
*   **Successful Authentication**: Simulates a `POST` request to `/login` with valid user credentials and asserts that the user is authenticated and redirected to the dashboard [tests/Feature/Auth/AuthenticationTest.php:20-31]().
*   **Invalid Password**: Ensures that incorrect passwords result in the user remaining a guest [tests/Feature/Auth/AuthenticationTest.php:33-43]().
*   **Logout**: Validates that an authenticated user can hit the `/logout` endpoint to invalidate their session and be redirected to the homepage [tests/Feature/Auth/AuthenticationTest.php:45-53]().

### Data Flow: Login Process
This diagram illustrates the flow from the test environment through the application's authentication controllers.

**Authentication Flow Logic**
```mermaid
graph TD
    subgraph "Test Space"
        A["AuthenticationTest"] -- "POST /login" --> B["App Logic"]
    end

    subgraph "Code Entity Space"
        B --> C["AuthenticatedSessionController"]
        C --> D["LoginRequest"]
        D -- "validate()" --> E{"Credentials Valid?"}
        E -- "Yes" --> F["Auth::attempt()"]
        E -- "No" --> G["ValidationException"]
        F --> H["Redirect to 'dashboard'"]
    end
```
**Sources:** [tests/Feature/Auth/AuthenticationTest.php:1-55](), [app/Http/Controllers/Auth/AuthenticatedSessionController.php]() (referenced via logic).

---

## 2. Password Reset Lifecycle

The password reset system is tested in `PasswordResetTest`. This suite is critical as it involves token generation, email notifications, and secure password updates. It uses `Notification::fake()` to prevent actual emails from being sent during testing [tests/Feature/Auth/PasswordResetTest.php:24]().

### Token and Notification Flow
The process involves requesting a link, receiving a token via a notification, and using that token to submit a new password.

*   **Link Request**: The test verifies that submitting an email to `/forgot-password` triggers a `ResetPassword` notification [tests/Feature/Auth/PasswordResetTest.php:22-31]().
*   **Token Validation**: The test captures the token from the fake notification and attempts to render the reset screen at `/reset-password/{token}` [tests/Feature/Auth/PasswordResetTest.php:33-48]().
*   **Password Update**: Validates that submitting the token, email, and new password to `NewPasswordController@store` successfully updates the `User` model and redirects to login [tests/Feature/Auth/PasswordResetTest.php:50-72]().

### Password Reset Component Interaction
```mermaid
graph LR
    subgraph "Natural Language Space"
        User["User requests reset"]
        Mail["System sends email"]
        Reset["User sets new password"]
    end

    subgraph "Code Entity Space"
        User --> A["PasswordResetLinkController::store"]
        A --> B["Password::sendResetLink"]
        B --> C["ResetPassword Notification"]
        C --> D["NewPasswordController::create"]
        D --> E["NewPasswordController::store"]
        E --> F["Hash::make"]
        F --> G["User Model"]
    end
```
**Sources:** [tests/Feature/Auth/PasswordResetTest.php:1-74](), [app/Http/Controllers/Auth/PasswordResetLinkController.php:27-44](), [app/Http/Controllers/Auth/NewPasswordController.php:32-62]().

---

## 3. Registration and Email Verification

The application implements a two-stage registration process. While `RegistrationTest` covers the initial account creation, `EmailVerificationTest` ensures that users must verify their email addresses before accessing restricted features.

### Registration
The `RegistrationTest` confirms that the `/register` view loads and that a `POST` request to the registration endpoint creates a user and redirects them to the dashboard [tests/Feature/Auth/RegistrationTest.php:12-30]().

### Email Verification Flow
*   **Verification Screen**: Authenticated but unverified users are directed to `/verify-email` [tests/Feature/Auth/EmailVerificationTest.php:16-23]().
*   **Signed URL Validation**: The test generates a `URL::temporarySignedRoute` to simulate the link sent to the user's email. It asserts that visiting this link dispatches the `Verified` event and updates the user's `email_verified_at` timestamp [tests/Feature/Auth/EmailVerificationTest.php:25-42]().
*   **Tamper Protection**: Ensures that modifying the hash in the verification URL prevents successful verification [tests/Feature/Auth/EmailVerificationTest.php:44-57]().

**Sources:** [tests/Feature/Auth/RegistrationTest.php:1-31](), [tests/Feature/Auth/EmailVerificationTest.php:1-58](), [app/Http/Controllers/Auth/EmailVerificationNotificationController.php:14-23]().

---

## 4. Security Gates and Updates

Two additional test files cover specific security interactions within the authenticated session:

### Password Confirmation
`PasswordConfirmationTest` (referenced in the test suite) ensures that sensitive actions (like viewing profile settings or deleting an account) are protected by a password confirmation screen. It validates that the `/confirm-password` endpoint correctly handles both successful and failed password entries.

### Password Updates
`PasswordUpdateTest` focuses on the user's ability to change their password from within their profile. It asserts that:
1.  The current password must be provided and correct.
2.  The new password must meet validation requirements (e.g., `Rules\Password::defaults()`).
3.  The `User` record in the database is updated with the new hash.

### Verification Re-sending
If a user updates their email address in the profile settings, the system invalidates their verification status [resources/views/profile/partials/update-profile-information-form.blade.php:31-47](). The `EmailVerificationNotificationController` handles re-sending the verification link [app/Http/Controllers/Auth/EmailVerificationNotificationController.php:20]().

| Test Class | Purpose | Primary Methods |
| :--- | :--- | :--- |
| `AuthenticationTest` | Login/Logout logic | `post('/login')`, `post('/logout')` |
| `RegistrationTest` | Account creation | `post('/register')` |
| `PasswordResetTest` | Forgotten password flow | `Notification::fake()`, `Password::reset()` |
| `EmailVerificationTest` | Email ownership proof | `URL::temporarySignedRoute()`, `Event::fake()` |
| `PasswordUpdateTest` | Active session password change | `Hash::check()`, `Rules\Password` |

**Sources:** [tests/Feature/Auth/AuthenticationTest.php:1-55](), [tests/Feature/Auth/EmailVerificationTest.php:1-58](), [app/Http/Controllers/Auth/NewPasswordController.php:43-53](), [resources/views/profile/partials/update-profile-information-form.blade.php:12-14]().
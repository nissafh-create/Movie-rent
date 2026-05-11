# Login, Logout & Password Reset

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/Auth/AuthenticatedSessionController.php](app/Http/Controllers/Auth/AuthenticatedSessionController.php)
- [app/Http/Controllers/Auth/ConfirmablePasswordController.php](app/Http/Controllers/Auth/ConfirmablePasswordController.php)
- [app/Http/Controllers/Auth/NewPasswordController.php](app/Http/Controllers/Auth/NewPasswordController.php)
- [app/Http/Controllers/Auth/PasswordController.php](app/Http/Controllers/Auth/PasswordController.php)
- [app/Http/Controllers/Auth/PasswordResetLinkController.php](app/Http/Controllers/Auth/PasswordResetLinkController.php)
- [app/Http/Controllers/ProfileController.php](app/Http/Controllers/ProfileController.php)
- [app/Http/Requests/Auth/LoginRequest.php](app/Http/Requests/Auth/LoginRequest.php)
- [app/Http/Requests/ProfileUpdateRequest.php](app/Http/Requests/ProfileUpdateRequest.php)
- [resources/views/auth/confirm-password.blade.php](resources/views/auth/confirm-password.blade.php)
- [resources/views/auth/forgot-password.blade.php](resources/views/auth/forgot-password.blade.php)
- [resources/views/auth/login.blade.php](resources/views/auth/login.blade.php)
- [resources/views/auth/register.blade.php](resources/views/auth/register.blade.php)
- [resources/views/auth/reset-password.blade.php](resources/views/auth/reset-password.blade.php)
- [resources/views/profile/partials/update-password-form.blade.php](resources/views/profile/partials/update-password-form.blade.php)
- [tests/Feature/Auth/PasswordResetTest.php](tests/Feature/Auth/PasswordResetTest.php)

</details>



This section covers the authentication lifecycle for existing users in the Movie Rent application. It details the mechanisms for session management, brute-force protection through request throttling, and the multi-step password recovery flow utilizing Laravel's Password broker.

## Session Management (Login & Logout)

The `AuthenticatedSessionController` handles the creation and destruction of authenticated sessions. The login process is protected by a specialized form request that implements rate limiting.

### Login Flow and Throttling
Authentication attempts are processed via `LoginRequest`. This class ensures that the user is not exceeding the allowed threshold of 5 attempts per minute [app/Http/Requests/Auth/LoginRequest.php:63-65]().

1.  **Validation**: The request validates that `email` and `password` are present [app/Http/Requests/Auth/LoginRequest.php:28-34]().
2.  **Throttling Check**: Before attempting authentication, `ensureIsNotRateLimited()` is called [app/Http/Requests/Auth/LoginRequest.php:43]().
3.  **Authentication**: `Auth::attempt` is called with the provided credentials and the "remember me" boolean [app/Http/Requests/Auth/LoginRequest.php:45]().
4.  **Failure**: If authentication fails, the `RateLimiter` increments the hit count for the throttle key (a combination of email and IP) [app/Http/Requests/Auth/LoginRequest.php:46, 82-85](). A `ValidationException` is thrown with the `auth.failed` message [app/Http/Requests/Auth/LoginRequest.php:48-50]().
5.  **Success**: Upon successful login, the rate limiter is cleared [app/Http/Requests/Auth/LoginRequest.php:53]().

### Logout
The `destroy` method in `AuthenticatedSessionController` handles session termination. It guards against session fixation by invalidating the current session and regenerating the CSRF token.

**Login and Session Flow Diagram**

```mermaid
sequenceDiagram
    participant U as User (Browser)
    participant LR as LoginRequest
    participant ASC as AuthenticatedSessionController
    participant RL as RateLimiter
    participant A as Auth Guard

    U->>ASC: POST /login (email, password)
    ASC->>LR: authenticate()
    LR->>RL: tooManyAttempts(throttleKey, 5)
    RL-->>LR: false (Not Limited)
    LR->>A: attempt(credentials, remember)
    A-->>LR: true (Success)
    LR->>RL: clear(throttleKey)
    ASC->>U: Redirect to Dashboard
```
Sources: [app/Http/Requests/Auth/LoginRequest.php:41-54](), [app/Http/Requests/Auth/LoginRequest.php:61-77](), [resources/views/auth/login.blade.php:5-52]()

## Password Recovery Flow

The password reset system uses a token-based approach managed by the `Password` facade (Password Broker).

### 1. Requesting a Reset Link
The `PasswordResetLinkController` handles the initial request.
*   **View**: `auth.forgot-password` [app/Http/Controllers/Auth/PasswordResetLinkController.php:19]().
*   **Action**: The `store` method validates the email and calls `Password::sendResetLink()` [app/Http/Controllers/Auth/PasswordResetLinkController.php:36-38](). This generates a unique token and sends a `ResetPassword` notification to the user [tests/Feature/Auth/PasswordResetTest.php:30-31]().

### 2. Resetting the Password
When the user clicks the link in their email, they are directed to `NewPasswordController`.
*   **Token Verification**: The `create` method receives the token via the URL and renders the `auth.reset-password` view [app/Http/Controllers/Auth/NewPasswordController.php:22-25]().
*   **Update**: The `store` method validates the token, email, and the new password (which must be confirmed) [app/Http/Controllers/Auth/NewPasswordController.php:34-38]().
*   **Persistence**: `Password::reset()` is called. If the token is valid, the user's password is updated using `Hash::make()` and the `remember_token` is rotated [app/Http/Controllers/Auth/NewPasswordController.php:43-53]().

**Password Reset Entity Mapping**

```mermaid
graph TD
    subgraph "Web Interface"
        FPV["auth.forgot-password.blade.php"]
        RPV["auth.reset-password.blade.php"]
    end

    subgraph "Controllers (Code Entity Space)"
        PRLC["PasswordResetLinkController"]
        NPC["NewPasswordController"]
    end

    subgraph "Laravel Core & Database"
        PB["Password Broker"]
        UT["users table"]
        NT["Notifications"]
    end

    FPV -- "POST /forgot-password" --> PRLC
    PRLC -- "Password::sendResetLink()" --> PB
    PB -- "Sends ResetPassword" --> NT
    NT -- "Contains {token}" --> RPV
    RPV -- "POST /reset-password" --> NPC
    NPC -- "Password::reset()" --> PB
    PB -- "Update password field" --> UT
```
Sources: [app/Http/Controllers/Auth/PasswordResetLinkController.php:27-44](), [app/Http/Controllers/Auth/NewPasswordController.php:32-62](), [resources/views/auth/reset-password.blade.php:2-38]()

## Security Gates & Password Confirmation

For sensitive actions (such as accessing the profile or modifying security settings), the application implements a password confirmation gate via `ConfirmablePasswordController`.

### Confirm Password Logic
*   **Trigger**: Middleware redirects users to `password.confirm` if their last confirmation has expired [app/Http/Controllers/Auth/ConfirmablePasswordController.php:17-20]().
*   **Validation**: The `store` method validates the provided password against the currently authenticated user's hashed password using `Auth::guard('web')->validate()` [app/Http/Controllers/Auth/ConfirmablePasswordController.php:27-30]().
*   **Session Storage**: On success, the timestamp is stored in the session at the key `auth.password_confirmed_at` [app/Http/Controllers/Auth/ConfirmablePasswordController.php:36]().
*   **Redirection**: The user is sent to their `intended` destination [app/Http/Controllers/Auth/ConfirmablePasswordController.php:38]().

### In-Profile Password Updates
Users can change their password while logged in via the `PasswordController`.
*   **Validation Bag**: This controller uses `validateWithBag('updatePassword', ...)` to ensure error messages are scoped correctly for the UI [app/Http/Controllers/Auth/PasswordController.php:18-21]().
*   **Requirement**: The request must include the `current_password` to verify identity before updating to the new `password` [app/Http/Controllers/Auth/PasswordController.php:19-20]().

| Feature | Controller | Route Name | View |
| :--- | :--- | :--- | :--- |
| Login | `AuthenticatedSessionController` | `login` | `auth.login` |
| Password Request | `PasswordResetLinkController` | `password.email` | `auth.forgot-password` |
| Password Reset | `NewPasswordController` | `password.store` | `auth.reset-password` |
| Confirm Gate | `ConfirmablePasswordController` | `password.confirm` | `auth.confirm-password` |
| Update Password | `PasswordController` | `password.update` | `profile.partials.update-password-form` |

Sources: [app/Http/Controllers/Auth/ConfirmablePasswordController.php:25-40](), [app/Http/Controllers/Auth/PasswordController.php:16-28](), [resources/views/auth/confirm-password.blade.php:6-26](), [resources/views/profile/partials/update-password-form.blade.php:12-47]()
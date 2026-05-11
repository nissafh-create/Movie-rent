# Authentication System

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/Auth/AuthenticatedSessionController.php](app/Http/Controllers/Auth/AuthenticatedSessionController.php)
- [app/Http/Controllers/Auth/RegisteredUserController.php](app/Http/Controllers/Auth/RegisteredUserController.php)
- [app/Http/Controllers/ProfileController.php](app/Http/Controllers/ProfileController.php)
- [app/Http/Requests/Auth/LoginRequest.php](app/Http/Requests/Auth/LoginRequest.php)
- [app/Http/Requests/ProfileUpdateRequest.php](app/Http/Requests/ProfileUpdateRequest.php)
- [resources/views/auth/login.blade.php](resources/views/auth/login.blade.php)
- [resources/views/auth/register.blade.php](resources/views/auth/register.blade.php)
- [routes/auth.php](routes/auth.php)

</details>



The Movie-rent authentication system is built on **Laravel Breeze**, providing a robust foundation for secure user access. It extends the default Breeze functionality with a custom two-stage registration process involving 6-digit email verification codes before a user account is formally created in the database.

The system handles guest access (registration, login, password recovery) and authenticated session management (profile updates, password changes, and account deletion).

### System Overview Diagram

This diagram maps the high-level authentication flows to their corresponding controller entities.

**Authentication Flow Mapping**
```mermaid
graph TD
    subgraph "Guest Access"
        A["/register"] --> RUC["RegisteredUserController"]
        B["/login"] --> ASC["AuthenticatedSessionController"]
        C["/forgot-password"] --> PRLC["PasswordResetLinkController"]
    end

    subgraph "Verification Logic"
        RUC --> EVC["EmailVerificationController"]
        EVC --> U["User Model Creation"]
    end

    subgraph "Authenticated Session"
        ASC --> PC["ProfileController"]
        ASC --> PWD["PasswordController"]
        ASC --> LG["Logout (destroy)"]
    end

    U --> ASC
```
**Sources:** [routes/auth.php:1-67](), [app/Http/Controllers/Auth/RegisteredUserController.php:16-59]()

---

### Registration & Email Verification
Unlike standard Laravel applications where a user is created immediately and then verified, this system uses a pre-registration staging area. When a guest submits the registration form, data is temporarily stored in the `email_verifications` table [app/Http/Controllers/Auth/RegisteredUserController.php:43-51](). A 6-digit code is generated and dispatched via `VerificationCodeMail` [app/Http/Controllers/Auth/RegisteredUserController.php:40-54](). The actual `User` record is only inserted into the `users` table after the code is successfully validated.

For details on the two-stage registration logic, expiry windows, and the verification controller, see **[Registration & Email Verification](#6.1)**.

**Sources:** [app/Http/Controllers/Auth/RegisteredUserController.php:31-58](), [resources/views/auth/register.blade.php:1-52]()

---

### Login, Logout & Password Reset
The login process is managed by the `AuthenticatedSessionController` [app/Http/Controllers/Auth/AuthenticatedSessionController.php:12-47](). It utilizes a dedicated `LoginRequest` class to handle validation and provide built-in rate limiting (throttling) to prevent brute-force attacks [app/Http/Requests/Auth/LoginRequest.php:61-77]().

Password recovery follows the standard Laravel broker pattern, allowing users to request a reset link via email, which grants access to a secure token-based password update form.

For details on session lifecycle, throttling keys, and the password reset flow, see **[Login, Logout & Password Reset](#6.2)**.

**Sources:** [app/Http/Requests/Auth/LoginRequest.php:41-54](), [routes/auth.php:28-44](), [resources/views/auth/login.blade.php:1-53]()

---

### User Profile Management
Once authenticated, users can manage their identity through the `ProfileController` [app/Http/Controllers/ProfileController.php:12-60](). This includes:
*   **Information Updates:** Changing name or email. If the email is changed, the `email_verified_at` timestamp is nullified [app/Http/Controllers/ProfileController.php:31-33]().
*   **Security:** Updating the account password via the `PasswordController` [routes/auth.php:63]().
*   **Account Deletion:** Users can permanently delete their account, which requires password confirmation and triggers a full session invalidation [app/Http/Controllers/ProfileController.php:43-59]().

For details on profile validation rules and the account deletion process, see **[User Profile Management](#6.3)**.

**Sources:** [app/Http/Controllers/ProfileController.php:27-38](), [app/Http/Requests/ProfileUpdateRequest.php:17-30]()

---

### Code Entity Association

The following diagram bridges the functional requirements to the specific classes and methods responsible for their execution.

**Authentication Logic to Code Entities**
```mermaid
classDiagram
    class "Guest Routes" {
        +register() : RegisteredUserController@store
        +login() : AuthenticatedSessionController@store
        +verifyCode() : EmailVerificationController@verify
    }
    class "Auth Routes" {
        +updateProfile() : ProfileController@update
        +changePassword() : PasswordController@update
        +logout() : AuthenticatedSessionController@destroy
    }
    class "Security Logic" {
        +authenticate() : LoginRequest@authenticate
        +ensureIsNotRateLimited() : LoginRequest@ensureIsNotRateLimited
        +validateDeletion() : ProfileController@destroy
    }

    "Guest Routes" ..> "Security Logic" : Uses
    "Auth Routes" ..> "Security Logic" : Uses
```
**Sources:** [routes/auth.php:16-67](), [app/Http/Requests/Auth/LoginRequest.php:13-86](), [app/Http/Controllers/ProfileController.php:43-59]()
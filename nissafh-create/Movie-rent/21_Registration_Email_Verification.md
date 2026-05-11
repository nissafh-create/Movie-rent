# Registration & Email Verification

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/Auth/EmailVerificationController.php](app/Http/Controllers/Auth/EmailVerificationController.php)
- [app/Http/Controllers/Auth/EmailVerificationNotificationController.php](app/Http/Controllers/Auth/EmailVerificationNotificationController.php)
- [app/Http/Controllers/Auth/EmailVerificationPromptController.php](app/Http/Controllers/Auth/EmailVerificationPromptController.php)
- [app/Http/Controllers/Auth/RegisteredUserController.php](app/Http/Controllers/Auth/RegisteredUserController.php)
- [app/Http/Controllers/Auth/VerifyEmailController.php](app/Http/Controllers/Auth/VerifyEmailController.php)
- [app/Mail/VerificationCodeMail.php](app/Mail/VerificationCodeMail.php)
- [app/Models/EmailVerification.php](app/Models/EmailVerification.php)
- [app/Models/User.php](app/Models/User.php)
- [database/factories/UserFactory.php](database/factories/UserFactory.php)
- [resources/views/auth/verify-code.blade.php](resources/views/auth/verify-code.blade.php)
- [resources/views/auth/verify-email.blade.php](resources/views/auth/verify-email.blade.php)
- [resources/views/emails/verification-code.blade.php](resources/views/emails/verification-code.blade.php)
- [resources/views/profile/partials/update-profile-information-form.blade.php](resources/views/profile/partials/update-profile-information-form.blade.php)
- [routes/auth.php](routes/auth.php)
- [tests/Feature/Auth/EmailVerificationTest.php](tests/Feature/Auth/EmailVerificationTest.php)

</details>



The Movie Rent application implements a custom two-stage registration flow. Unlike the standard Laravel Breeze flow where a user record is created immediately and then verified, this system prevents the creation of a `User` record until the email address is confirmed via a 6-digit code. Pending registration data is temporarily stored in a dedicated table.

## Registration Lifecycle

The registration process is split into two distinct phases: **Submission** and **Verification**.

### Phase 1: Registration Submission
When a guest submits the registration form, the `RegisteredUserController` validates the input. Instead of calling `User::create()`, it generates a random 6-digit code and persists the user's details (including the hashed password) into the `email_verifications` table [app/Http/Controllers/Auth/RegisteredUserController.php:31-51]().

1.  **Validation**: Ensures name, email (unique in `users` table), and password meet requirements [app/Http/Controllers/Auth/RegisteredUserController.php:33-37]().
2.  **Code Generation**: A 6-digit string is generated using `random_int` [app/Http/Controllers/Auth/RegisteredUserController.php:40-40]().
3.  **Staging**: Data is saved to the `EmailVerification` model with a 15-minute expiry [app/Http/Controllers/Auth/RegisteredUserController.php:43-51]().
4.  **Notification**: The code is dispatched via `VerificationCodeMail` [app/Http/Controllers/Auth/RegisteredUserController.php:54-54]().
5.  **Redirect**: The user is sent to the code entry view [app/Http/Controllers/Auth/RegisteredUserController.php:57-57]().

### Phase 2: Code Verification
The user arrives at the `verification.code.view` where they must provide the code sent to their email [resources/views/auth/verify-code.blade.php:12-28]().

1.  **Lookup**: The system searches for a record in `email_verifications` matching the email, code, and a valid `expires_at` timestamp [app/Http/Controllers/Auth/EmailVerificationController.php:33-36]().
2.  **User Creation**: If valid, a new `User` record is finally created using the staged data [app/Http/Controllers/Auth/EmailVerificationController.php:43-48]().
3.  **Cleanup**: The temporary `EmailVerification` record is deleted to prevent reuse [app/Http/Controllers/Auth/EmailVerificationController.php:51-51]().
4.  **Authentication**: The user is logged into the session and redirected to the dashboard [app/Http/Controllers/Auth/EmailVerificationController.php:55-57]().

**Sources:**
- [app/Http/Controllers/Auth/RegisteredUserController.php]()
- [app/Http/Controllers/Auth/EmailVerificationController.php]()
- [resources/views/auth/verify-code.blade.php]()

---

## Data Flow & Entity Mapping

The following diagram illustrates how data moves from the initial request through temporary storage into the final User entity.

### Registration Data Flow
```mermaid
sequenceDiagram
    participant G as Guest (Browser)
    participant RUC as "RegisteredUserController"
    participant EVM as "EmailVerification (Model)"
    participant Mail as "VerificationCodeMail"
    participant EVC as "EmailVerificationController"
    participant UM as "User (Model)"

    G->>RUC: POST /register (name, email, password)
    RUC->>EVM: updateOrCreate() staged data + 6-digit code
    RUC->>Mail: send(code)
    RUC-->>G: Redirect to /verify-code
    G->>EVC: POST /verify-code (email, code)
    EVC->>EVM: find where email=X and code=Y and expires_at > now()
    EVM-->>EVC: return staged data
    EVC->>UM: create(name, email, password)
    EVC->>EVM: delete()
    EVC-->>G: Redirect to /dashboard
```
**Sources:**
- [app/Http/Controllers/Auth/RegisteredUserController.php:31-58]()
- [app/Http/Controllers/Auth/EmailVerificationController.php:26-58]()

---

## Technical Implementation Details

### The EmailVerification Model
This model acts as a temporary "holding area" for users who have not yet proven ownership of their email address.

| Field | Type | Description |
| :--- | :--- | :--- |
| `email` | String | Primary identifier for the verification attempt. |
| `name` | String | The name the user intends to register with. |
| `password` | String | The pre-hashed password string [app/Http/Controllers/Auth/RegisteredUserController.php:47-47](). |
| `code` | String | The 6-digit verification code. |
| `expires_at` | DateTime | Timestamp after which the code is invalid (15 mins) [app/Models/EmailVerification.php:21-21](). |

### Route Definitions
The registration flow uses a mix of standard Breeze routes and custom verification routes defined in `routes/auth.php`.

```mermaid
graph TD
    subgraph "Guest Routes (middleware: guest)"
        R_GET["GET /register"] --> R_POST["POST /register"]
        R_POST --> VC_GET["GET /verify-code"]
        VC_GET --> VC_POST["POST /verify-code"]
    end

    subgraph "Auth Routes (middleware: auth)"
        VE_GET["GET /verify-email"]
        VE_SEND["POST /email/verification-notification"]
    end

    R_POST -.->|"RegisteredUserController@store"| VC_GET
    VC_POST -.->|"EmailVerificationController@verify"| Dashboard["/dashboard"]
```
**Sources:**
- [routes/auth.php:16-26]()
- [routes/auth.php:46-56]()

### Re-verification on Profile Update
If an authenticated user changes their email address in the profile settings, the system may require re-verification depending on the `MustVerifyEmail` implementation. The profile update form includes logic to detect unverified states and provides a "Resend" trigger [resources/views/profile/partials/update-profile-information-form.blade.php:31-47]().

**Key Components:**
- **EmailVerificationPromptController**: Redirects users to the verification notice if their `email_verified_at` is null [app/Http/Controllers/Auth/EmailVerificationPromptController.php:15-20]().
- **VerifyEmailController**: Handles the standard Laravel signed-URL verification if the legacy link-based method is triggered [app/Http/Controllers/Auth/VerifyEmailController.php:15-26]().

**Sources:**
- [app/Http/Controllers/Auth/EmailVerificationPromptController.php]()
- [app/Http/Controllers/Auth/VerifyEmailController.php]()
- [resources/views/profile/partials/update-profile-information-form.blade.php]()

---

## Security & Expiry

1.  **Code Expiry**: Codes are valid for exactly 15 minutes [app/Http/Controllers/Auth/RegisteredUserController.php:49-49](). Any attempt to verify after this window results in an "Invalid or expired" error [app/Http/Controllers/Auth/EmailVerificationController.php:38-40]().
2.  **Password Security**: Passwords are hashed *before* being stored in the `email_verifications` table [app/Http/Controllers/Auth/RegisteredUserController.php:47-47](). This ensures that even if the temporary table is compromised, user passwords remain protected.
3.  **Atomic Creation**: The `User` record is only created inside the `verify` method after the code is successfully matched [app/Http/Controllers/Auth/EmailVerificationController.php:43-48]().
4.  **Throttling**: The `verification.verify` and `verification.send` routes are protected by Laravel's `throttle:6,1` middleware to prevent brute-force attempts on codes or email spamming [routes/auth.php:51-55]().

**Sources:**
- [app/Http/Controllers/Auth/EmailVerificationController.php:33-40]()
- [app/Http/Controllers/Auth/RegisteredUserController.php:47-49]()
- [routes/auth.php:51-55]()
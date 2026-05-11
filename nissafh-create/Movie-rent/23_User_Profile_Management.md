# User Profile Management

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/Auth/AuthenticatedSessionController.php](app/Http/Controllers/Auth/AuthenticatedSessionController.php)
- [app/Http/Controllers/Auth/EmailVerificationNotificationController.php](app/Http/Controllers/Auth/EmailVerificationNotificationController.php)
- [app/Http/Controllers/ProfileController.php](app/Http/Controllers/ProfileController.php)
- [app/Http/Requests/Auth/LoginRequest.php](app/Http/Requests/Auth/LoginRequest.php)
- [app/Http/Requests/ProfileUpdateRequest.php](app/Http/Requests/ProfileUpdateRequest.php)
- [resources/views/auth/confirm-password.blade.php](resources/views/auth/confirm-password.blade.php)
- [resources/views/auth/forgot-password.blade.php](resources/views/auth/forgot-password.blade.php)
- [resources/views/auth/reset-password.blade.php](resources/views/auth/reset-password.blade.php)
- [resources/views/dashboard.blade.php](resources/views/dashboard.blade.php)
- [resources/views/layouts/navigation.blade.php](resources/views/layouts/navigation.blade.php)
- [resources/views/profile/edit.blade.php](resources/views/profile/edit.blade.php)
- [resources/views/profile/partials/delete-user-form.blade.php](resources/views/profile/partials/delete-user-form.blade.php)
- [resources/views/profile/partials/update-password-form.blade.php](resources/views/profile/partials/update-password-form.blade.php)
- [resources/views/profile/partials/update-profile-information-form.blade.php](resources/views/profile/partials/update-profile-information-form.blade.php)
- [tests/Feature/Auth/EmailVerificationTest.php](tests/Feature/Auth/EmailVerificationTest.php)

</details>



The User Profile Management system provides authenticated users with the ability to manage their personal information, security credentials, and account lifecycle. It is primarily handled by the `ProfileController` and supported by a modular Blade view system.

## Overview

The profile management interface is accessible via the `profile.edit` route [resources/views/layouts/navigation.blade.php:38-38](). It centralizes four main functional areas:
1.  **Wallet Management**: Viewing and depositing funds into the virtual wallet.
2.  **Profile Information**: Updating name and email (triggering re-verification if the email changes).
3.  **Security**: Updating the account password.
4.  **Account Deletion**: Permanent removal of the user account with mandatory password confirmation.

### Profile Management Flow

The following diagram illustrates the interaction between the user, the `ProfileController`, and the underlying data persistence layer.

**Profile Update and Deletion Logic**
```mermaid
sequenceDiagram
    participant U as User
    participant PC as ProfileController
    participant PUR as ProfileUpdateRequest
    participant DB as Database (users table)
    participant S as Session

    U->>PC: GET /profile (edit)
    PC->>U: Render profile.edit view

    rect rgb(240, 240, 240)
    Note over U, DB: Update Information
    U->>PC: PATCH /profile (update)
    PC->>PUR: Validate Input
    PUR-->>PC: Validated Data
    PC->>DB: fill() & save()
    Note right of PC: If email changed, set email_verified_at = null
    PC-->>U: Redirect profile.edit with status
    end

    rect rgb(240, 240, 240)
    Note over U, DB: Account Deletion
    U->>PC: DELETE /profile (destroy)
    PC->>PC: validateWithBag('userDeletion')
    PC->>DB: delete()
    PC->>S: invalidate() & regenerateToken()
    PC-->>U: Redirect to '/'
    end
```
**Sources:** [app/Http/Controllers/ProfileController.php:12-60](), [resources/views/profile/edit.blade.php:1-64]()

---

## Core Controller Logic

The `ProfileController` manages the lifecycle of a user's profile data through three primary methods.

### Profile Retrieval
The `edit` method returns the `profile.edit` view, passing the currently authenticated `User` object retrieved from the request [app/Http/Controllers/ProfileController.php:17-22]().

### Information Updates
The `update` method utilizes the `ProfileUpdateRequest` for validation [app/Http/Controllers/ProfileController.php:27-27](). 
- **Email Re-verification**: If the `email` field is modified, the system detects it via `isDirty('email')` and resets `email_verified_at` to `null` [app/Http/Controllers/ProfileController.php:31-33]().
- **Persistence**: Validated data is applied via `fill()` and persisted to the database [app/Http/Controllers/ProfileController.php:29-35]().

### Account Deletion
The `destroy` method handles permanent account removal [app/Http/Controllers/ProfileController.php:43-59]().
- **Security Gate**: It requires the user's current password, validated using the `userDeletion` error bag to avoid interference with other forms on the page [app/Http/Controllers/ProfileController.php:45-47]().
- **Session Cleanup**: Upon deletion, the user is logged out, the session is invalidated, and the CSRF token is regenerated to prevent session fixation or reuse [app/Http/Controllers/ProfileController.php:51-56]().

**Sources:** [app/Http/Controllers/ProfileController.php:1-61](), [app/Http/Requests/ProfileUpdateRequest.php:1-20]()

---

## View Architecture

The profile page is composed of a main view and several partials to maintain clean separation of concerns.

| View Component | File Path | Purpose |
| :--- | :--- | :--- |
| **Main Edit View** | `resources/views/profile/edit.blade.php` | Layout container for all profile sections. |
| **Wallet Card** | `resources/views/profile/edit.blade.php` | Inline section for wallet balance and deposits [21-43](). |
| **Info Form** | `resources/views/profile/partials/update-profile-information-form.blade.php` | Form for Name and Email updates. |
| **Password Form** | `resources/views/profile/partials/update-password-form.blade.php` | Form for changing the user password. |
| **Delete Form** | `resources/views/profile/partials/delete-user-form.blade.php` | Modal-based account deletion interface. |

### Entity Mapping: UI to Controller

This diagram maps specific UI components in the Blade templates to their corresponding backend routes and controller actions.

**UI to Code Entity Mapping**
```mermaid
graph TD
    subgraph "Blade View: profile.edit"
        W["Wallet Section"]
        PI["Profile Info Form"]
        UP["Update Password Form"]
        DA["Delete Account Section"]
    end

    subgraph "Controller Actions"
        WD["WalletController@deposit"]
        PU["ProfileController@update"]
        PS["PasswordController@update"]
        PD["ProfileController@destroy"]
    end

    W -- "POST: route('wallet.deposit')" --> WD
    PI -- "PATCH: route('profile.update')" --> PU
    UP -- "PUT: route('password.update')" --> PS
    DA -- "DELETE: route('profile.destroy')" --> PD

    style WD stroke-dasharray: 5 5
    style PS stroke-dasharray: 5 5
```
**Sources:** [resources/views/profile/edit.blade.php:28-61](), [resources/views/profile/partials/update-profile-information-form.blade.php:16-16](), [resources/views/profile/partials/update-password-form.blade.php:12-12]()

---

## Security and Verification

### Email Verification State
The profile information form includes conditional logic to handle unverified emails. If a user changes their email or is currently unverified, a notification is displayed [resources/views/profile/partials/update-profile-information-form.blade.php:31-47]().
- **Re-send Verification**: A secondary form `send-verification` triggers `EmailVerificationNotificationController@store` to dispatch a new verification link [resources/views/profile/partials/update-profile-information-form.blade.php:12-14]().

### Password Management
Password updates are handled in a dedicated section using the `updatePassword` error bag to isolate validation errors [resources/views/profile/partials/update-password-form.blade.php:19-31](). The form requires the `current_password` to authorize the change [resources/views/profile/partials/update-password-form.blade.php:17-20]().

**Sources:** [resources/views/profile/partials/update-profile-information-form.blade.php:1-64](), [resources/views/profile/partials/update-password-form.blade.php:1-49](), [app/Http/Controllers/Auth/EmailVerificationNotificationController.php:14-23]()
# Profile Feature Tests

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [phpunit.xml](phpunit.xml)
- [tests/Feature/Auth/PasswordConfirmationTest.php](tests/Feature/Auth/PasswordConfirmationTest.php)
- [tests/Feature/Auth/PasswordUpdateTest.php](tests/Feature/Auth/PasswordUpdateTest.php)
- [tests/Feature/ExampleTest.php](tests/Feature/ExampleTest.php)
- [tests/Feature/ProfileTest.php](tests/Feature/ProfileTest.php)
- [tests/TestCase.php](tests/TestCase.php)
- [tests/Unit/ExampleTest.php](tests/Unit/ExampleTest.php)

</details>



This section details the feature tests for user profile management, including profile information updates, password changes, and account deletion. These tests ensure that the `ProfileController` and related authentication logic correctly handle user data persistence, security validations, and session states.

## Overview
The profile feature tests are primarily located in `tests/Feature/ProfileTest.php` and `tests/Feature/Auth/PasswordUpdateTest.php`. They utilize Laravel's `RefreshDatabase` trait to ensure a clean state for every test run [tests/Feature/ProfileTest.php:11]().

### Core Test Coverage
*   **Rendering**: Verifying the profile edit page is accessible to authenticated users.
*   **Information Updates**: Validating name and email changes, specifically handling the invalidation of email verification when an email address is modified.
*   **Security**: Testing password update requirements and account deletion protection via password confirmation.
*   **Session Management**: Ensuring users are logged out (guest state) after account deletion.

## Profile Information Management

The application allows users to update their basic information. A critical business rule implemented here is that changing the email address resets the `email_verified_at` timestamp, requiring the user to re-verify their new address.

### Information Update Flow
When a user submits a `PATCH` request to `/profile`, the system updates the `User` model. If the `email` field differs from the existing record, the `email_verified_at` field is set to `null` [tests/Feature/ProfileTest.php:30-43]().

**Data Flow: Profile Update**
```mermaid
graph TD
    subgraph "Request Space"
        A["PATCH /profile"] --> B["ProfileController@update"]
    end

    subgraph "Code Entity Space"
        B --> C["Validate Request"]
        C --> D["Update User Model"]
        D --> E{"Email Changed?"}
        E -- "Yes" --> F["Set email_verified_at = null"]
        E -- "No" --> G["Keep email_verified_at"]
    end

    subgraph "Database Space"
        F --> H[("users table")]
        G --> H
    end
```
**Sources:** [tests/Feature/ProfileTest.php:24-62]()

## Password Security Tests

Password updates are handled via `PUT /password`. The test suite ensures that the `updatePassword` error bag is used for validation failures, allowing the frontend to display errors in the correct modal or section of the profile page.

### Password Update Logic
The system requires the `current_password` to match the authenticated user's password before allowing a change to the `password` field [tests/Feature/Auth/PasswordUpdateTest.php:21-25]().

| Test Case | Method | Endpoint | Expected Result |
| :--- | :--- | :--- | :--- |
| Successful Update | `PUT` | `/password` | Redirect to `/profile`, Password Hashed in DB [tests/Feature/Auth/PasswordUpdateTest.php:14-32]() |
| Invalid Current Password | `PUT` | `/password` | Error in `updatePassword` bag, Redirect to `/profile` [tests/Feature/Auth/PasswordUpdateTest.php:34-50]() |

**Sources:** [tests/Feature/Auth/PasswordUpdateTest.php:1-51]()

## Account Deletion

Account deletion is a destructive action that requires the user's current password for confirmation. Upon successful deletion, the user's session is invalidated, and they are redirected to the homepage as a guest.

### Deletion Lifecycle
1.  **Request**: User sends `DELETE /profile` with `password` [tests/Feature/ProfileTest.php:70-72]().
2.  **Validation**: If the password is incorrect, errors are returned in the `userDeletion` named error bag [tests/Feature/ProfileTest.php:94]().
3.  **Persistence**: The user record is removed from the database [tests/Feature/ProfileTest.php:79]().
4.  **Session**: The user is logged out, and the test asserts `assertGuest()` [tests/Feature/ProfileTest.php:78]().

**Entity Mapping: Account Deletion**
```mermaid
sequenceDiagram
    participant U as User (Authenticated)
    participant C as ProfileController
    participant DB as SQLite (:memory:)
    participant S as Session

    U->>C: DELETE /profile (password)
    alt Correct Password
        C->>DB: delete() User Record
        C->>S: invalidate() & logout()
        S-->>U: Redirect / (Guest)
    else Incorrect Password
        C-->>U: Redirect /profile (ErrorBag: userDeletion)
    end
```
**Sources:** [tests/Feature/ProfileTest.php:64-98](), [phpunit.xml:26-27]()

## Named Error Bags
The application uses specific named error bags to differentiate between multiple forms on the same profile page. This prevents validation errors for the "Update Password" form from appearing in the "Delete Account" form.

*   **`updatePassword`**: Used during password change failures [tests/Feature/Auth/PasswordUpdateTest.php:48]().
*   **`userDeletion`**: Used during account deletion failures [tests/Feature/ProfileTest.php:94]().

**Sources:** [tests/Feature/ProfileTest.php:94](), [tests/Feature/Auth/PasswordUpdateTest.php:48]()
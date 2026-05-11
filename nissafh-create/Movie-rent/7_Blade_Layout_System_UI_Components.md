# Blade Layout System & UI Components

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/View/Components/AdminLayout.php](app/View/Components/AdminLayout.php)
- [app/View/Components/AppLayout.php](app/View/Components/AppLayout.php)
- [app/View/Components/GuestLayout.php](app/View/Components/GuestLayout.php)
- [config/blade-heroicons.php](config/blade-heroicons.php)
- [resources/views/components/application-logo.blade.php](resources/views/components/application-logo.blade.php)
- [resources/views/components/auth-session-status.blade.php](resources/views/components/auth-session-status.blade.php)
- [resources/views/components/danger-button.blade.php](resources/views/components/danger-button.blade.php)
- [resources/views/components/dropdown-link.blade.php](resources/views/components/dropdown-link.blade.php)
- [resources/views/components/dropdown.blade.php](resources/views/components/dropdown.blade.php)
- [resources/views/components/genre-icon.blade.php](resources/views/components/genre-icon.blade.php)
- [resources/views/components/input-error.blade.php](resources/views/components/input-error.blade.php)
- [resources/views/components/input-label.blade.php](resources/views/components/input-label.blade.php)
- [resources/views/components/modal.blade.php](resources/views/components/modal.blade.php)
- [resources/views/components/nav-link.blade.php](resources/views/components/nav-link.blade.php)
- [resources/views/components/primary-button.blade.php](resources/views/components/primary-button.blade.php)
- [resources/views/components/responsive-nav-link.blade.php](resources/views/components/responsive-nav-link.blade.php)
- [resources/views/components/secondary-button.blade.php](resources/views/components/secondary-button.blade.php)
- [resources/views/components/text-input.blade.php](resources/views/components/text-input.blade.php)
- [resources/views/dashboard.blade.php](resources/views/dashboard.blade.php)
- [resources/views/layouts/admin.blade.php](resources/views/layouts/admin.blade.php)
- [resources/views/layouts/app.blade.php](resources/views/layouts/app.blade.php)
- [resources/views/layouts/guest.blade.php](resources/views/layouts/guest.blade.php)
- [resources/views/layouts/navigation.blade.php](resources/views/layouts/navigation.blade.php)
- [resources/views/profile/edit.blade.php](resources/views/profile/edit.blade.php)

</details>



This page details the Blade-based UI architecture of the Movie Rent application. The system utilizes a tiered layout approach (App, Admin, Guest) and a library of reusable components to ensure consistency across the public storefront and the administrative backend.

## Layout Architecture

The application defines three primary layouts to handle different user contexts. These layouts use Blade slots to inject content from specific views.

### 1. App Layout (`x-app-layout`)
Used for authenticated user views, such as the dashboard, profile management, and movie browsing [resources/views/layouts/app.blade.php:1-37]().
- **Navigation**: Includes the `layouts.navigation` partial [resources/views/layouts/app.blade.php:19]().
- **Header Slot**: Provides an optional `$header` slot for page titles [resources/views/layouts/app.blade.php:22-28]().
- **Content**: Uses the default `$slot` for the main body [resources/views/layouts/app.blade.php:32]().

### 2. Admin Layout (`x-admin-layout`)
Used exclusively for the administrative portal. It features a persistent sidebar for resource management [resources/views/layouts/admin.blade.php:20-58]().
- **Sidebar Links**: Contains hardcoded routes for `admin.dashboard`, `admin.movies.*`, `admin.actors.*`, `admin.genres.*`, `admin.rentals.*`, and `admin.users.*` [resources/views/layouts/admin.blade.php:27-44]().
- **Contextual Styling**: Highlights active links using `request()->routeIs()` [resources/views/layouts/admin.blade.php:27-42]().

### 3. Guest Layout (`x-guest-layout`)
Used for unauthenticated views, primarily login, registration, and password reset flows [resources/views/layouts/guest.blade.php:1-30]().
- **Styling**: Centers content vertically and horizontally with a maximum width of `sm:max-w-md` [resources/views/layouts/guest.blade.php:18-25]().

### View Composition Diagram
This diagram illustrates how specific views (e.g., Profile Edit) are composed using the Layout and Component system.

Title: View Composition Flow
```mermaid
graph TD
    subgraph "Layout Layer"
        AL["AdminLayout (x-admin-layout)"]
        APL["AppLayout (x-app-layout)"]
        GL["GuestLayout (x-guest-layout)"]
    end

    subgraph "View Layer"
        PEV["profile.edit.blade.php"]
        MDV["movies.show.blade.php"]
        ALV["auth.login.blade.php"]
    end

    subgraph "Component Layer"
        PB["x-primary-button"]
        MOD["x-modal"]
        GI["x-genre-icon"]
    end

    PEV -- "wraps in" --> APL
    MDV -- "wraps in" --> APL
    ALV -- "wraps in" --> GL
    
    PEV -- "uses" --> PB
    PEV -- "uses" --> MOD
    MDV -- "uses" --> GI
```
**Sources:** [resources/views/layouts/app.blade.php:1-37](), [resources/views/layouts/admin.blade.php:1-68](), [resources/views/layouts/guest.blade.php:1-30](), [resources/views/profile/edit.blade.php:1-64]()

---

## Core UI Components

The application leverages Blade components for atomic UI elements. These are located in `resources/views/components/`.

### Buttons
| Component | Purpose | Implementation Detail |
| :--- | :--- | :--- |
| `x-primary-button` | Main actions (Save, Submit) | Dark gray background (`bg-gray-800`) [resources/views/components/primary-button.blade.php:1]() |
| `x-secondary-button` | Neutral actions (Cancel) | White background with border (`bg-white border-gray-300`) [resources/views/components/secondary-button.blade.php:1]() |
| `x-danger-button` | Destructive actions (Delete) | Red background for warnings. |

### Navigation Components
The system distinguishes between desktop and mobile navigation via specialized link components that handle active states.
- **`x-nav-link`**: Used in the main header. It applies `border-indigo-400` when the `active` prop is true [resources/views/components/nav-link.blade.php:1-12]().
- **`x-responsive-nav-link`**: Used for mobile menus, providing a larger touch target and vertical orientation [resources/views/components/responsive-nav-link.blade.php:1-12]().
- **`x-dropdown`**: A wrapper component using Alpine.js for toggle logic (`x-data="{ open: false }"`) [resources/views/components/dropdown.blade.php:16-35]().

### Form Elements
- **`x-text-input`**: Standardized styling for `<input>` fields.
- **`x-input-label`**: Consistent typography for field labels [resources/views/components/input-label.blade.php:1-6]().
- **`x-input-error`**: Displays validation messages from the Laravel `$errors` bag.

### Specialized Components
- **`x-modal`**: A complex component utilizing Alpine.js for focus trapping and visibility transitions. It supports various `maxWidth` configurations (`sm` to `2xl`) [resources/views/components/modal.blade.php:8-15]().
- **`x-genre-icon`**: A utility component used to render specific icons or emojis associated with movie genres.

---

## Data Flow & UI Interaction

UI components interact with the backend primarily through standard HTML forms and session-based flash messages.

### Component-to-Backend Mapping
Title: UI to Controller Interaction
```mermaid
graph LR
    subgraph "Frontend (Blade Components)"
        WD["Wallet Deposit Form"]
        PB["x-primary-button"]
        TI["x-text-input"]
    end

    subgraph "Backend (Controllers)"
        WC["WalletController@deposit"]
        PC["ProfileController@update"]
    end

    WD -- "POST /wallet/deposit" --> WC
    TI -- "name='amount'" --> WC
    PB -- "type='submit'" --> WC
    
    WC -- "session('success')" --> WD
```
**Sources:** [resources/views/profile/edit.blade.php:28-42](), [resources/views/components/primary-button.blade.php:1-3]()

### Implementation Details
1. **Attribute Merging**: Components use `$attributes->merge()` to allow parent views to pass custom CSS classes or HTML attributes (like `wire:model` or `onclick`) without breaking default styles [resources/views/components/primary-button.blade.php:1]().
2. **Alpine.js Integration**: Components like `x-modal` and `x-dropdown` use Alpine.js for client-side interactivity, such as listening for the Escape key to close a modal (`x-on:keydown.escape.window="show = false"`) [resources/views/components/modal.blade.php:45]().
3. **Flash Messaging**: Layouts and views check for session keys (e.g., `@if(session('success'))`) to display temporary status alerts to the user [resources/views/profile/edit.blade.php:12-16]().

**Sources:**
- [resources/views/layouts/app.blade.php]()
- [resources/views/layouts/admin.blade.php]()
- [resources/views/layouts/guest.blade.php]()
- [resources/views/components/modal.blade.php]()
- [resources/views/components/dropdown.blade.php]()
- [resources/views/components/nav-link.blade.php]()
- [resources/views/profile/edit.blade.php]()
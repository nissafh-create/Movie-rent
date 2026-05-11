# Ratings & Reviews

<details>
<summary>Relevant source files</summary>

The following files were used as context for generating this wiki page:

- [app/Http/Controllers/RatingController.php](app/Http/Controllers/RatingController.php)
- [app/Http/Controllers/RentalController.php](app/Http/Controllers/RentalController.php)
- [app/Models/Actor.php](app/Models/Actor.php)
- [app/Models/Movie.php](app/Models/Movie.php)
- [app/Models/Rating.php](app/Models/Rating.php)
- [app/Models/Rental.php](app/Models/Rental.php)
- [database/migrations/2026_04_18_144708_create_ratings_table.php](database/migrations/2026_04_18_144708_create_ratings_table.php)
- [database/migrations/2026_04_25_210940_change_movie_id_foreign_on_rentals_table.php](database/migrations/2026_04_25_210940_change_movie_id_foreign_on_rentals_table.php)
- [resources/views/movies/index.blade.php](resources/views/movies/index.blade.php)
- [resources/views/movies/show.blade.php](resources/views/movies/show.blade.php)

</details>



The ratings and reviews system allows authenticated users to provide feedback on movies through a 1-5 star scoring system and optional text reviews. The implementation utilizes an "upsert" pattern to ensure each user maintains exactly one rating per movie while providing a seamless interface for both submission and modification.

## Data Model & Schema

The `Rating` model [app/Models/Rating.php:14-14]() serves as the junction between `User` and `Movie`. The database schema enforces data integrity through a unique composite index and cascading deletes.

### Database Constraints
- **Unique Constraint**: A unique index on `['user_id', 'movie_id']` [database/migrations/2026_04_18_144708_create_ratings_table.php:39-39]() prevents duplicate entries for the same user-movie pair.
- **Star Rating**: Stored as an `unsignedTinyInteger` [database/migrations/2026_04_18_144708_create_ratings_table.php:32-32](), restricted to values between 1 and 5.
- **Cascading Deletes**: If a `User` or `Movie` is deleted, associated ratings are automatically removed [database/migrations/2026_04_18_144708_create_ratings_table.php:20-25]().

### Relationships
| Method | Type | Description |
| :--- | :--- | :--- |
| `user()` | `BelongsTo` | The author of the rating [app/Models/Rating.php:27-30](). |
| `movie()` | `BelongsTo` | The movie being rated [app/Models/Rating.php:35-38](). |

**Sources:** [app/Models/Rating.php:1-39](), [database/migrations/2026_04_18_144708_create_ratings_table.php:1-51]()

## Submission Logic (Upsert Pattern)

The `RatingController@store` method handles both the creation of new ratings and the updating of existing ones. This logic is encapsulated in a single endpoint to simplify the frontend implementation on the movie detail page.

### Submission Flow
1. **Validation**: The system validates that `movie_id` exists, `rating` is an integer (1-5), and `review` is a string [app/Http/Controllers/RatingController.php:24-28]().
2. **Lookup**: It checks for an existing record matching the current `Auth::id()` and the provided `movie_id` [app/Http/Controllers/RatingController.php:34-36]().
3. **Branching**:
    - **Update**: If a record exists, it updates the `rating` and `review` fields [app/Http/Controllers/RatingController.php:40-43]().
    - **Create**: If no record exists, it creates a new `Rating` entry [app/Http/Controllers/RatingController.php:49-54]().

### Rating Upsert Sequence
The following diagram illustrates the data flow from the `movies.show` view through the `RatingController`.

Title: Rating Submission Logic
```mermaid
sequenceDiagram
    participant U as "User (Browser)"
    participant C as "RatingController@store"
    participant M as "Rating Model"
    participant DB as "ratings Table"

    U->>C: POST /ratings (movie_id, rating, review)
    C->>M: Rating::where('user_id', Auth::id())->where('movie_id', $movieId)->first()
    M->>DB: SELECT * FROM ratings WHERE ...
    alt Rating Exists
        C->>M: $rating->update([...])
        M->>DB: UPDATE ratings SET rating = ?, review = ?
    else Rating New
        C->>M: Rating::create([...])
        M->>DB: INSERT INTO ratings (user_id, movie_id, rating, review)
    end
    C-->>U: back() with success message
```
**Sources:** [app/Http/Controllers/RatingController.php:16-57]()

## Ownership & Deletion

Deletion is restricted to the owner of the rating. The `destroy` method uses a scoped query to ensure security, preventing users from deleting reviews belonging to others.

### Security Implementation
The controller uses `where('user_id', Auth::id())->firstOrFail()` [app/Http/Controllers/RatingController.php:65-67](). If a user attempts to delete an ID they do not own, the system returns a 404 error instead of proceeding with the deletion.

Title: Rating Deletion Security Scoping
```mermaid
graph TD
    A["RatingController@destroy($id)"] --> B["Auth::id() check"]
    B --> C["Rating::where('id', $id)->where('user_id', Auth::id())"]
    C --> D{"Record Found?"}
    D -- "Yes" --> E["$rating->delete()"]
    D -- "No" --> F["404 Not Found"]
    E --> G["Redirect Back"]
```
**Sources:** [app/Http/Controllers/RatingController.php:62-72]()

## Display on Movie Detail Page

The movie detail page (`movies/show.blade.php`) aggregates rating data to provide both a summary and a list of individual reviews.

### Aggregate Statistics
The `Movie` model provides access to average ratings and review counts. In the view, these are rendered as follows:
- **Star Display**: A loop iterates from 1 to 5, applying a yellow color to stars less than or equal to the rounded average [resources/views/movies/show.blade.php:44-46]().
- **Numeric Average**: Displays the average score rounded to one decimal place (e.g., "4.5/5") [resources/views/movies/show.blade.php:48-48]().
- **Review Count**: Uses `Str::plural` to display the total number of reviews [resources/views/movies/show.blade.php:50-51]().

### UI Implementation
The movie detail page includes:
1. **Average Header**: Positioned near the movie title [resources/views/movies/show.blade.php:43-53]().
2. **Review Form**: Visible only to authenticated users, allowing them to submit or edit their rating [app/Http/Controllers/RatingController.php:19-20]().
3. **Rating Cards**: Individual user reviews showing the score, text, and author (implemented in the `ratings` relationship on the `Movie` model [app/Models/Movie.php:67-70]()).

**Sources:** [resources/views/movies/show.blade.php:38-53](), [app/Models/Movie.php:63-70](), [resources/views/movies/index.blade.php:130-135]()
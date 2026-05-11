<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <h1 class="text-2xl font-bold text-gray-900 mb-6">
            Movies
        </h1>

        {{-- ============================================ --}}
        {{-- SEARCH & FILTER BAR --}}
        {{-- ============================================ --}}
        <form method="GET" action="{{ url('/movies') }}" class="bg-white shadow rounded-lg p-6 mb-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">

                {{-- Search by title --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Movie title..."
                           class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                {{-- Filter by genre --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Genre</label>
                    <select name="genre" class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">All Genres</option>
                        @foreach($genres as $genre)
                            <option value="{{ $genre->id }}" {{ request('genre') == $genre->id ? 'selected' : '' }}>
                                {{ $genre->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Year Filter --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Release Year (From)</label>
                    <input type="number" name="year_from" value="{{ request('year_from') }}" placeholder="1900" min="1900" max="{{ date('Y') }}"
                           class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                {{-- Duration preset --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Duration</label>
                    <select name="duration" class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Any Length</option>
                        <option value="short" {{ request('duration') == 'short' ? 'selected' : '' }}>Short (< 90 min)</option>
                        <option value="medium" {{ request('duration') == 'medium' ? 'selected' : '' }}>Medium (90–150 min)</option>
                        <option value="long" {{ request('duration') == 'long' ? 'selected' : '' }}>Long (> 150 min)</option>
                    </select>
                </div>
            </div>

            {{-- Sort + buttons --}}
            <div class="flex flex-col sm:flex-row items-start sm:items-end gap-4 mt-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Sort By</label>
                    <select name="sort" class="border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="newest" {{ request('sort') == 'newest' ? 'selected' : '' }}>Newest First</option>
                        <option value="title_asc" {{ request('sort') == 'title_asc' ? 'selected' : '' }}>Title A–Z</option>
                        <option value="title_desc" {{ request('sort') == 'title_desc' ? 'selected' : '' }}>Title Z–A</option>
                        <option value="year_desc" {{ request('sort') == 'year_desc' ? 'selected' : '' }}>Year (Newest)</option>
                        <option value="year_asc" {{ request('sort') == 'year_asc' ? 'selected' : '' }}>Year (Oldest)</option>
                        <option value="rating_desc" {{ request('sort') == 'rating_desc' ? 'selected' : '' }}>Highest Rated</option>
                        <option value="price_asc" {{ request('sort') == 'price_asc' ? 'selected' : '' }}>Price (Low–High)</option>
                        <option value="price_desc" {{ request('sort') == 'price_desc' ? 'selected' : '' }}>Price (High–Low)</option>
                    </select>
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="bg-black text-white px-6 py-2 rounded hover:bg-gray-800">
                        Apply Filters
                    </button>
                    <a href="{{ url('/movies') }}" class="border border-gray-300 text-gray-700 px-4 py-2 rounded hover:bg-gray-50">
                        Clear
                    </a>
                </div>
            </div>
        </form>

        {{-- Results count --}}
        <p class="text-sm text-gray-500 mb-4">
            Showing {{ $movies->firstItem() ?? 0 }}–{{ $movies->lastItem() ?? 0 }} of {{ $movies->total() }} movies
        </p>

        @if($movies->isEmpty())
            <p class="text-gray-600">No movies match your filters.</p>
        @endif

        {{-- ============================================ --}}
        {{-- MOVIE CARDS GRID --}}
        {{-- ============================================ --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">

            @foreach($movies as $movie)

                <div class="bg-white shadow rounded-lg overflow-hidden flex flex-col">

                    {{-- Poster --}}
                    <div class="h-64 bg-gray-100">
                        @if($movie->poster)
                            <img src="{{ Str::startsWith($movie->poster, ['http://', 'https://']) ? $movie->poster : asset('storage/' . $movie->poster) }}"
                                 alt="{{ $movie->title }}"
                                 class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-gray-400">
                                No Image
                            </div>
                        @endif
                    </div>

                    {{-- Content --}}
                    <div class="p-4 flex flex-col flex-1">

                        <h2 class="text-lg font-semibold text-gray-900">
                            {{ $movie->title }}
                        </h2>

                        <div class="text-sm text-gray-500 mt-1 flex items-center gap-1">
                            @if($movie->genre)
                                <x-genre-icon :icon="$movie->genre->icon" class="w-4 h-4 text-blue-500" />
                            @endif
                            <span>{{ $movie->genre->name ?? 'No genre' }}</span>
                        </div>

                        <p class="text-sm text-gray-500 mt-1">
                            {{ $movie->release_year }} • {{ $movie->duration }} min
                        </p>

                        {{-- Average Rating --}}
                        <div class="flex items-center gap-1 mt-2">
                            @php
                                $avg = round($movie->ratings_avg_rating ?? 0, 1);
                                $fullStars = floor($avg);
                                $halfStar = ($avg - $fullStars) >= 0.5;
                            @endphp
                            @for($i = 0; $i < $fullStars; $i++)
                                <span class="text-yellow-500 text-sm">★</span>
                            @endfor
                            @if($halfStar)
                                <span class="text-yellow-500 text-sm">★</span>
                            @endif
                            @for($i = $fullStars + ($halfStar ? 1 : 0); $i < 5; $i++)
                                <span class="text-gray-300 text-sm">★</span>
                            @endfor
                            <span class="text-xs text-gray-500 ml-1">
                                {{ $avg > 0 ? $avg : 'N/A' }}
                                ({{ $movie->ratings_count }})
                            </span>
                        </div>

                        {{-- Price --}}
                        <p class="text-sm font-semibold text-green-700 mt-2">
                            ${{ number_format($movie->price_per_day, 2) }}/day
                        </p>

                        <p class="text-sm text-gray-600 mt-2 line-clamp-3">
                            {{ $movie->description }}
                        </p>

                        <div class="mt-auto pt-4">

                            <a href="{{ url('/movies/' . $movie->id) }}"
                               class="inline-block w-full text-center bg-black text-white py-2 rounded hover:bg-gray-800">
                                View Details
                            </a>

                        </div>

                    </div>
                </div>

            @endforeach

        </div>

        {{-- ============================================ --}}
        {{-- PAGINATION --}}
        {{-- ============================================ --}}
        <div class="mt-8">
            {{ $movies->links() }}
        </div>

    </div>
</x-app-layout>
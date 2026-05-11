<x-app-layout>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <a href="{{ url('/actors') }}" class="text-gray-600 hover:text-gray-900 text-sm">← All Actors</a>

        {{-- Actor Header --}}
        <div class="flex flex-col md:flex-row gap-6 mt-4">

            {{-- Photo --}}
            <div class="w-full md:w-1/4">
                @if($actor->photo)
                    <img src="{{ Str::startsWith($actor->photo, ['http://', 'https://']) ? $actor->photo : asset('storage/' . $actor->photo) }}" 
                         alt="{{ $actor->first_name }} {{ $actor->last_name }}"
                         class="w-full h-64 object-cover rounded-lg">
                @else
                    <div class="w-full h-64 bg-gray-100 rounded-lg flex items-center justify-center text-gray-400 text-lg">
                        No Photo
                    </div>
                @endif
            </div>

            {{-- Info --}}
            <div class="flex-1">
                <h1 class="text-3xl font-bold text-gray-900">
                    {{ $actor->first_name }} {{ $actor->last_name }}
                </h1>

                @if($actor->birth_date)
                    <p class="text-gray-500 mt-1">
                        Born: {{ \Carbon\Carbon::parse($actor->birth_date)->format('F d, Y') }}
                    </p>
                @endif

                @if($actor->description)
                    <p class="text-gray-700 mt-4 leading-relaxed">
                        {{ $actor->description }}
                    </p>
                @endif

                {{-- Stats Cards --}}
                <div class="grid grid-cols-2 gap-4 mt-6">
                    {{-- Movie Count --}}
                    <div class="bg-white shadow rounded-lg p-4">
                        <p class="text-sm text-gray-500">Movies</p>
                        <p class="text-2xl font-bold text-gray-900">{{ $movieCount }}</p>
                    </div>

                    {{-- Top Genres --}}
                    <div class="bg-white shadow rounded-lg p-4">
                        <p class="text-sm text-gray-500 mb-1">Popular For</p>
                        @if($topGenres->count())
                            <div class="flex flex-wrap gap-1">
                                @foreach($topGenres as $genreName => $count)
                                    <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">
                                        {{ $genreName }} ({{ $count }})
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <p class="text-gray-400 text-sm">No genres</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Recent Movies — Horizontal Scroll --}}
        <div class="mt-10">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Recent Movies</h2>

            @if($recentMovies->count())
                <div class="flex gap-4 overflow-x-auto pb-4" style="scroll-behavior: smooth;">
                    @foreach($recentMovies as $movie)
                        <a href="{{ url('/movies/' . $movie->id) }}" class="flex-shrink-0 w-48">
                            <div class="bg-white shadow rounded-lg overflow-hidden hover:shadow-lg transition-shadow">
                                <div class="h-56 bg-gray-100">
                                    @if($movie->poster)
                                        <img src="{{ Str::startsWith($movie->poster, ['http://', 'https://']) ? $movie->poster : asset('storage/' . $movie->poster) }}"
                                             alt="{{ $movie->title }}"
                                             class="w-full h-full object-cover">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-gray-400 text-sm">
                                            No Image
                                        </div>
                                    @endif
                                </div>
                                <div class="p-3">
                                    <h3 class="text-sm font-semibold text-gray-900 truncate">{{ $movie->title }}</h3>
                                    <p class="text-xs text-gray-500 mt-1">{{ $movie->release_year }} • {{ $movie->genre->name ?? 'N/A' }}</p>
                                    <p class="text-xs font-semibold text-green-700 mt-1">${{ number_format($movie->price_per_day, 2) }}/day</p>
                                </div>
                            </div>
                        </a>
                    @endforeach

                    {{-- "More" Button --}}
                    @if($movieCount > 5)
                        <a href="{{ route('actors.movies', $actor) }}" class="flex-shrink-0 w-48 flex items-center justify-center">
                            <div class="bg-gray-100 rounded-lg w-full h-full min-h-[280px] flex flex-col items-center justify-center hover:bg-gray-200 transition-colors">
                                <span class="text-3xl text-gray-400 mb-2">→</span>
                                <span class="text-gray-600 font-semibold">View All</span>
                                <span class="text-sm text-gray-400">{{ $movieCount }} movies</span>
                            </div>
                        </a>
                    @endif
                </div>
            @else
                <p class="text-gray-500">No movies yet.</p>
            @endif
        </div>

    </div>
</x-app-layout>

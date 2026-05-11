<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        {{-- Genre header --}}
        <div class="mb-8">
            <a href="{{ url('/genres') }}" class="text-gray-600 hover:text-gray-900 text-sm">← All Genres</a>

            <div class="flex items-center gap-3 mt-2">
                @if($genre->icon)
                    <x-genre-icon :icon="$genre->icon" class="w-12 h-12 text-blue-600" />
                @endif
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">{{ $genre->name }}</h1>
                    @if($genre->description)
                        <p class="text-gray-600 mt-1">{{ $genre->description }}</p>
                    @endif
                </div>
            </div>

            <p class="text-sm text-gray-500 mt-2">
                {{ $movies->total() }} {{ Str::plural('movie', $movies->total()) }}
            </p>
        </div>

        {{-- Movies Grid --}}
        @if($movies->isEmpty())
            <p class="text-gray-500">No movies in this genre yet.</p>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                @foreach($movies as $movie)
                    <a href="{{ url('/movies/' . $movie->id) }}" class="block">
                        <div class="bg-white shadow rounded-lg overflow-hidden hover:shadow-lg transition-shadow">
                            <div class="h-64 bg-gray-100">
                                @if($movie->poster)
                                    <img src="{{ Str::startsWith($movie->poster, ['http://', 'https://']) ? $movie->poster : asset('storage/' . $movie->poster) }}"
                                         alt="{{ $movie->title }}"
                                         class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-gray-400">No Image</div>
                                @endif
                            </div>
                            <div class="p-4">
                                <h3 class="text-lg font-semibold text-gray-900">{{ $movie->title }}</h3>
                                <p class="text-sm text-gray-500 mt-1">{{ $movie->release_year ?? 'N/A' }} • {{ $movie->duration ?? 'N/A' }} min</p>

                                {{-- Rating --}}
                                @php $avg = round($movie->ratings_avg_rating ?? 0, 1); @endphp
                                <div class="flex items-center gap-1 mt-1">
                                    @for($i = 1; $i <= 5; $i++)
                                        <span class="{{ $i <= round($avg) ? 'text-yellow-500' : 'text-gray-300' }} text-xs">★</span>
                                    @endfor
                                    <span class="text-xs text-gray-500 ml-1">{{ $avg > 0 ? $avg : 'N/A' }}</span>
                                </div>

                                <p class="text-sm font-semibold text-green-700 mt-1">${{ number_format($movie->price_per_day, 2) }}/day</p>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="mt-8">
                {{ $movies->links() }}
            </div>
        @endif
    </div>
</x-app-layout>

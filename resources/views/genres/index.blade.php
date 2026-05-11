<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <h1 class="text-2xl font-bold text-gray-900 mb-6">
            Genres
        </h1>

        @if($genres->isEmpty())
            <p class="text-gray-600">No genres available.</p>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">

                @foreach($genres as $genre)
                    <a href="{{ url('/genres/' . $genre->id) }}" class="block">
                        <div class="bg-white shadow rounded-lg p-6 hover:shadow-lg transition-shadow">

                            <div class="flex items-center gap-3 mb-3 text-blue-600">
                                <x-genre-icon :icon="$genre->icon" class="w-10 h-10" />
                                <h2 class="text-xl font-semibold text-gray-900">
                                    {{ $genre->name }}
                                </h2>
                            </div>

                            @if($genre->description)
                                <p class="text-sm text-gray-600 mt-2 line-clamp-2">
                                    {{ $genre->description }}
                                </p>
                            @endif

                            <p class="text-sm text-gray-500 mt-3">
                                {{ $genre->movies_count }} {{ Str::plural('movie', $genre->movies_count) }}
                            </p>

                        </div>
                    </a>
                @endforeach

            </div>

            <div class="mt-8">
                {{ $genres->links() }}
            </div>
        @endif

    </div>
</x-app-layout>

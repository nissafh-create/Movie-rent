<x-admin-layout>
    <div>
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-gray-900">Manage Movies</h1>
            <a href="{{ route('admin.movies.create') }}" class="bg-black text-white px-4 py-2 rounded hover:bg-gray-800">
                Add Movie
            </a>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if($movies->isEmpty())
            <p class="text-gray-600">No movies available.</p>
        @else
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Poster</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Genre</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Year</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Price/Day</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($movies as $movie)
                            <tr>
                                <td class="px-6 py-4">
                                    @if($movie->poster)
                                        <img src="{{ Str::startsWith($movie->poster, ['http://', 'https://']) ? $movie->poster : asset('storage/' . $movie->poster) }}" alt="{{ $movie->title }}" class="w-12 h-16 object-cover rounded">
                                    @else
                                        <div class="w-12 h-16 bg-gray-100 rounded flex items-center justify-center text-gray-400 text-xs">No Image</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $movie->title }}</td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ $movie->genre->name ?? 'N/A' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ $movie->release_year }}</td>
                                <td class="px-6 py-4 text-sm font-semibold text-green-700">${{ number_format($movie->price_per_day, 2) }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex gap-2">
                                        <a href="{{ route('admin.movies.edit', $movie) }}" class="text-blue-600 hover:text-blue-800 text-sm">Edit</a>
                                        <form method="POST" action="{{ route('admin.movies.destroy', $movie) }}" class="inline" onsubmit="return confirm('Are you sure?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-800 text-sm">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="mt-6">
                {{ $movies->links() }}
            </div>
        @endif
    </div>
</x-admin-layout>

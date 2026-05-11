<x-admin-layout>
    <div>
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-gray-900">Manage Genres</h1>
            <a href="{{ route('admin.genres.create') }}" class="bg-black text-white px-4 py-2 rounded hover:bg-gray-800">
                Add Genre
            </a>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if($genres->isEmpty())
            <p class="text-gray-600">No genres available.</p>
        @else
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Icon</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Movies</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($genres as $genre)
                            <tr>
                                <td class="px-6 py-4">
                                    <x-genre-icon :icon="$genre->icon" class="w-6 h-6 text-gray-500" />
                                </td>
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $genre->name }}</td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ Str::limit($genre->description, 50) ?? 'N/A' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ $genre->movies->count() }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex gap-2">
                                        <a href="{{ route('admin.genres.edit', $genre) }}" class="text-blue-600 hover:text-blue-800 text-sm">Edit</a>
                                        <form method="POST" action="{{ route('admin.genres.destroy', $genre) }}" class="inline" onsubmit="return confirm('Are you sure?')">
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
                {{ $genres->links() }}
            </div>
        @endif
    </div>
</x-admin-layout>

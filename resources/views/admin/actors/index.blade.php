<x-admin-layout>
    <div>
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-gray-900">Manage Actors</h1>
            <a href="{{ route('admin.actors.create') }}" class="bg-black text-white px-4 py-2 rounded hover:bg-gray-800">
                Add Actor
            </a>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if($actors->isEmpty())
            <p class="text-gray-600">No actors available.</p>
        @else
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Photo</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Birth Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Movies</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($actors as $actor)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($actor->photo)
                                        <img src="{{ $actor->photo }}" class="h-10 w-10 rounded object-cover" alt="">
                                    @else
                                        <div class="h-10 w-10 rounded bg-gray-200 flex items-center justify-center text-gray-500 text-xs">N/A</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $actor->first_name }} {{ $actor->last_name }}</td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ $actor->birth_date ?? 'N/A' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ $actor->movies->count() }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex gap-2">
                                        <a href="{{ route('admin.actors.edit', $actor) }}" class="text-blue-600 hover:text-blue-800 text-sm">Edit</a>
                                        <form method="POST" action="{{ route('admin.actors.destroy', $actor) }}" class="inline" onsubmit="return confirm('Are you sure?')">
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
                {{ $actors->links() }}
            </div>
        @endif
    </div>
</x-admin-layout>

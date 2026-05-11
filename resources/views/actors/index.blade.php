<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <h1 class="text-2xl font-bold text-gray-900 mb-6">Actors</h1>

        {{-- Search Bar --}}
        <form method="GET" action="{{ url('/actors') }}" class="bg-white shadow rounded-lg p-4 mb-6">
            <div class="flex gap-3 items-end">
                <div class="flex-1">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search Actors</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name..."
                           class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <button type="submit" class="bg-black text-white px-6 py-2 rounded hover:bg-gray-800">
                    Search
                </button>
                @if(request('search'))
                    <a href="{{ url('/actors') }}" class="border border-gray-300 text-gray-700 px-4 py-2 rounded hover:bg-gray-50">
                        Clear
                    </a>
                @endif
            </div>
        </form>

        {{-- Results count --}}
        <p class="text-sm text-gray-500 mb-4">
            Showing {{ $actors->firstItem() ?? 0 }}–{{ $actors->lastItem() ?? 0 }} of {{ $actors->total() }} actors
        </p>

        @if($actors->isEmpty())
            <p class="text-gray-600">No actors found.</p>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">

                @foreach($actors as $actor)
                    <a href="{{ route('actors.show', $actor) }}" class="block">
                        <div class="bg-white shadow rounded-lg overflow-hidden hover:shadow-lg transition-shadow">

                            {{-- Photo --}}
                            <div class="h-64 bg-gray-100">
                                @if($actor->photo)
                                    <img src="{{ Str::startsWith($actor->photo, ['http://', 'https://']) ? $actor->photo : asset('storage/' . $actor->photo) }}"
                                         alt="{{ $actor->first_name }} {{ $actor->last_name }}"
                                         class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-gray-400 text-6xl font-bold">
                                        {{ strtoupper(substr($actor->first_name, 0, 1)) }}
                                    </div>
                                @endif
                            </div>

                            {{-- Content --}}
                            <div class="p-4">
                                <h2 class="text-lg font-semibold text-gray-900">
                                    {{ $actor->first_name }} {{ $actor->last_name }}
                                </h2>

                                @if($actor->birth_date)
                                    <p class="text-sm text-gray-500 mt-1">
                                        Born: {{ \Carbon\Carbon::parse($actor->birth_date)->format('M d, Y') }}
                                    </p>
                                @endif

                                <p class="text-sm text-gray-500 mt-1">
                                    {{ $actor->movies_count }} {{ Str::plural('movie', $actor->movies_count) }}
                                </p>

                                @if($actor->description)
                                    <p class="text-sm text-gray-600 mt-2 line-clamp-2">
                                        {{ $actor->description }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    </a>
                @endforeach

            </div>

            <div class="mt-8">
                {{ $actors->links() }}
            </div>
        @endif

    </div>
</x-app-layout>

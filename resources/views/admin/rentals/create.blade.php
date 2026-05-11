<x-admin-layout>
    <div>
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-gray-900">Add Rental</h1>
            <a href="{{ route('admin.rentals.index') }}" class="text-gray-600 hover:text-gray-900">← Back to Rentals</a>
        </div>

        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                {{ session('error') }}
            </div>
        @endif

        <div class="bg-white rounded-lg shadow p-6 max-w-2xl">
            <form method="POST" action="{{ route('admin.rentals.store') }}">
                @csrf

                <div class="space-y-4">
                    {{-- User --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">User</label>
                        <select name="user_id" required class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Select User</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" {{ old('user_id') == $user->id ? 'selected' : '' }}>
                                    {{ $user->name }} ({{ $user->email }})
                                </option>
                            @endforeach
                        </select>
                        @error('user_id')
                            <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Movie --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Movie</label>
                        <select name="movie_id" required class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Select Movie</option>
                            @foreach($movies as $movie)
                                <option value="{{ $movie->id }}" {{ old('movie_id') == $movie->id ? 'selected' : '' }}>
                                    {{ $movie->title }} (${{ number_format($movie->price_per_day, 2) }}/day)
                                </option>
                            @endforeach
                        </select>
                        @error('movie_id')
                            <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Rental Date & Days --}}
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Rental Date</label>
                            <input type="date" name="rental_date" value="{{ old('rental_date', date('Y-m-d')) }}" required
                                   class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            @error('rental_date')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Rental Days</label>
                            <input type="number" name="rental_days" value="{{ old('rental_days', 1) }}" required min="1" max="30"
                                   class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            @error('rental_days')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Status --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                        <select name="status" required class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="ongoing" {{ old('status') == 'ongoing' ? 'selected' : '' }}>Ongoing</option>
                            <option value="returned" {{ old('status') == 'returned' ? 'selected' : '' }}>Returned</option>
                        </select>
                        @error('status')
                            <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Return Date --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Return Date (Optional)</label>
                        <input type="date" name="return_date" value="{{ old('return_date') }}"
                               class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="text-xs text-gray-500 mt-1">Only needed if marking as returned.</p>
                        @error('return_date')
                            <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <p class="text-sm text-gray-500 bg-gray-50 p-3 rounded">
                        💡 Price is auto-calculated as <strong>rental_days × movie price/day</strong>. Admin rentals bypass wallet deduction.
                    </p>

                    {{-- Submit --}}
                    <div class="pt-4">
                        <button type="submit" class="bg-black text-white px-6 py-2 rounded hover:bg-gray-800">
                            Create Rental
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-admin-layout>

<x-app-layout>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        {{-- Flash Messages --}}
        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                {{ session('error') }}
            </div>
        @endif

        {{-- Movie header --}}
        <div class="flex flex-col md:flex-row gap-6">

            {{-- Poster --}}
            <div class="w-full md:w-1/3">
                <div class="bg-gray-100 rounded-lg overflow-hidden h-96">
                    @if($movie->poster)
                        <img src="{{ Str::startsWith($movie->poster, ['http://', 'https://']) ? $movie->poster : asset('storage/' . $movie->poster) }}"
                             class="w-full h-full object-cover"
                             alt="{{ $movie->title }}">
                    @else
                        <div class="w-full h-full flex items-center justify-center text-gray-400">
                            No Image
                        </div>
                    @endif
                </div>
            </div>

            {{-- Info --}}
            <div class="flex-1">

                <h1 class="text-3xl font-bold text-gray-900">
                    {{ $movie->title }}
                </h1>

                {{-- Average Rating --}}
                <div class="flex items-center gap-1 mt-2">
                    @for($i = 1; $i <= 5; $i++)
                        <span class="{{ $i <= round($movie->ratings_avg_rating) ? 'text-yellow-500' : 'text-gray-300' }} text-lg">★</span>
                    @endfor
                    <span class="text-gray-600 ml-2">
                        {{ $movie->ratings_avg_rating > 0 ? round($movie->ratings_avg_rating, 1) . '/5' : 'No ratings' }}
                        @if($movie->ratings_count > 0)
                            ({{ $movie->ratings_count }} {{ Str::plural('review', $movie->ratings_count) }})
                        @endif
                    </span>
                </div>

                <div class="text-gray-500 mt-2 flex items-center gap-2 text-lg">
                    @if($movie->genre)
                        <x-genre-icon :icon="$movie->genre->icon" class="w-6 h-6 text-blue-500" />
                    @endif
                    <span>{{ $movie->genre->name ?? 'No genre' }}</span>
                </div>

                <p class="text-gray-500 mt-1">
                    {{ $movie->release_year }} • {{ $movie->duration }} min
                </p>

                {{-- Price per day --}}
                <p class="text-lg font-semibold text-green-700 mt-2">
                    ${{ number_format($movie->price_per_day, 2) }}/day
                </p>

                <p class="mt-4 text-gray-700 leading-relaxed">
                    {{ $movie->description }}
                </p>

                {{-- Actors --}}
                <div class="mt-6">
                    <h2 class="text-lg font-semibold text-gray-900 mb-2">Actors</h2>
                    @if($movie->actors->count())
                        <div class="flex flex-wrap gap-2">
                            @foreach($movie->actors as $actor)
                                <a href="{{ route('actors.show', $actor) }}" class="px-3 py-1 bg-gray-200 rounded-full text-sm hover:bg-gray-300 transition">
                                    {{ $actor->first_name }} {{ $actor->last_name }}
                                </a>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-gray-500">No actors listed.</p>
                    @endif
                </div>

                {{-- Rent Form with Day Selection --}}
                @auth
                    @php
                        $hasOngoingRental = auth()->user()->rentals()
                            ->where('movie_id', $movie->id)
                            ->where('status', 'ongoing')
                            ->exists();

                        $ongoingRentalCount = auth()->user()->rentals()
                            ->where('status', 'ongoing')
                            ->count();

                        $atRentalLimit = $ongoingRentalCount >= 3;
                    @endphp

                    <div class="mt-6 bg-gray-50 rounded-lg p-4">
                        @if($hasOngoingRental)
                            <p class="text-gray-600 font-medium">You already have this movie rented.</p>
                        @elseif($atRentalLimit)
                            <p class="text-red-600 font-medium">Rental limit reached (3/3). Return a movie before renting another.</p>
                        @else
                            <h3 class="font-semibold text-gray-900 mb-3">Rent this Movie</h3>
                            <form method="POST" action="{{ route('rentals.store') }}" class="flex flex-col sm:flex-row gap-3 items-start sm:items-end">
                                @csrf
                                <input type="hidden" name="movie_id" value="{{ $movie->id }}">

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Rental Days</label>
                                    <select name="rental_days" id="rental-days-select"
                                            class="border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            onchange="document.getElementById('price-preview').textContent = '$' + (this.value * {{ $movie->price_per_day }}).toFixed(2)">
                                        @for($d = 1; $d <= 14; $d++)
                                            <option value="{{ $d }}">{{ $d }} {{ Str::plural('day', $d) }}</option>
                                        @endfor
                                        <option value="21">21 days (3 weeks)</option>
                                        <option value="30">30 days (1 month)</option>
                                    </select>
                                </div>

                                <div>
                                    <p class="text-sm text-gray-500 mb-1">Total Price</p>
                                    <p id="price-preview" class="text-lg font-bold text-green-700">${{ number_format($movie->price_per_day, 2) }}</p>
                                </div>

                                <div>
                                    <p class="text-sm text-gray-500 mb-1">Wallet</p>
                                    <p class="text-lg font-semibold text-gray-700">${{ number_format(auth()->user()->wallet_balance, 2) }}</p>
                                </div>

                                <button type="submit" class="bg-black text-white px-6 py-2 rounded hover:bg-gray-800"
                                        onclick="return confirm('Rent for ' + document.getElementById('rental-days-select').value + ' day(s) at ' + document.getElementById('price-preview').textContent + '?')">
                                    Rent & Pay
                                </button>
                            </form>

                            @if(auth()->user()->wallet_balance < $movie->price_per_day)
                                <p class="text-sm text-red-500 mt-2">⚠ Your wallet balance may be insufficient. <a href="{{ route('profile.edit') }}" class="underline">Deposit funds</a>.</p>
                            @endif
                        @endif
                    </div>
                @else
                    <div class="mt-6">
                        <a href="{{ route('login') }}" class="bg-black text-white px-4 py-2 rounded hover:bg-gray-800">Login to Rent</a>
                    </div>
                @endauth
            </div>
        </div>

        {{-- Ratings Section --}}
        <div class="mt-10">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Ratings</h2>

            @auth
                <form method="POST" action="{{ url('/ratings') }}" class="mb-6">
                    @csrf
                    <input type="hidden" name="movie_id" value="{{ $movie->id }}">
                    <div class="flex gap-2 items-center">
                        <select name="rating" class="border rounded p-2">
                            <option value="1">1</option>
                            <option value="2">2</option>
                            <option value="3">3</option>
                            <option value="4">4</option>
                            <option value="5">5</option>
                        </select>
                        <input type="text" name="review" placeholder="Write a review (optional)"
                               class="border rounded p-2 w-full">
                        <button class="bg-black text-white px-4 py-2 rounded">Submit</button>
                    </div>
                </form>
            @endauth

            <div class="space-y-4">
                @forelse($movie->ratings as $rating)
                    <div class="border rounded p-4">
                        <div class="flex justify-between">
                            <div class="font-semibold">{{ $rating->user->name ?? 'Anonymous' }}</div>
                            <div class="flex items-center gap-2">
                                <div>
                                    @for($i = 1; $i <= 5; $i++)
                                        <span class="{{ $i <= $rating->rating ? 'text-yellow-500' : 'text-gray-300' }}">★</span>
                                    @endfor
                                </div>
                                @auth
                                    @if(auth()->id() === $rating->user_id)
                                        <form method="POST" action="{{ url('/ratings/' . $rating->id) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-500 text-sm hover:text-red-700" onclick="return confirm('Remove your rating?')">Remove</button>
                                        </form>
                                    @endif
                                @endauth
                            </div>
                        </div>
                        @if($rating->review)
                            <p class="text-gray-700 mt-2">{{ $rating->review }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-gray-500">No ratings yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
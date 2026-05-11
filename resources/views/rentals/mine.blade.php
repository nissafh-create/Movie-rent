<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <h1 class="text-2xl font-bold text-gray-900 mb-6">My Rentals</h1>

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

        {{-- Wallet Balance Card --}}
        <div class="bg-white shadow rounded-lg p-6 mb-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <p class="text-sm text-gray-600">Wallet Balance</p>
                    <p class="text-3xl font-bold text-gray-900">${{ number_format(auth()->user()->wallet_balance, 2) }}</p>
                </div>
                <form method="POST" action="{{ route('wallet.deposit') }}" class="flex gap-2 items-center">
                    @csrf
                    <input type="number" name="amount" step="0.01" min="1" max="500" placeholder="Amount"
                           class="border border-gray-300 rounded px-3 py-2 w-32 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                        Deposit Funds
                    </button>
                </form>
            </div>
        </div>

        @if($rentals->isEmpty())
            <p class="text-gray-600">You haven't rented any movies yet.</p>
            <a href="{{ url('/movies') }}" class="inline-block mt-4 bg-black text-white px-4 py-2 rounded hover:bg-gray-800">
                Browse Movies
            </a>
        @else
            <div class="space-y-4">
                @foreach($rentals as $rental)
                    <div class="bg-white shadow rounded-lg p-6">
                        <div class="flex flex-col md:flex-row gap-4">

                            {{-- Movie Info --}}
                            <div class="flex gap-4 flex-1">
                                @if($rental->movie->poster)
                                    <img src="{{ Str::startsWith($rental->movie->poster, ['http://', 'https://']) ? $rental->movie->poster : asset('storage/' . $rental->movie->poster) }}"
                                         alt="{{ $rental->movie->title }}"
                                         class="w-24 h-36 object-cover rounded">
                                @else
                                    <div class="w-24 h-36 bg-gray-100 rounded flex items-center justify-center text-gray-400 text-xs">
                                        No Image
                                    </div>
                                @endif

                                <div class="flex-1">
                                    <h3 class="text-lg font-semibold text-gray-900">
                                        <a href="{{ url('/movies/' . $rental->movie->id) }}" class="hover:underline">
                                            {{ $rental->movie->title }}
                                        </a>
                                    </h3>

                                    <p class="text-sm text-gray-500 mt-1">
                                        {{ $rental->movie->genre->name ?? 'No genre' }} • {{ $rental->movie->release_year ?? 'N/A' }}
                                    </p>

                                    <p class="text-sm text-gray-500 mt-1">
                                        Rented: {{ $rental->rental_date->format('M d, Y') }}
                                        • {{ $rental->rental_days }} {{ Str::plural('day', $rental->rental_days) }}
                                    </p>

                                    @if($rental->due_date)
                                        <p class="text-sm {{ $rental->status === 'ongoing' && $rental->due_date->isPast() ? 'text-red-600 font-semibold' : 'text-gray-500' }} mt-1">
                                            Due: {{ $rental->due_date->format('M d, Y') }}
                                            @if($rental->status === 'ongoing' && $rental->due_date->isPast())
                                                (OVERDUE)
                                            @endif
                                        </p>
                                    @endif

                                    @if($rental->return_date)
                                        <p class="text-sm text-gray-500 mt-1">
                                            Returned: {{ $rental->return_date->format('M d, Y') }}
                                        </p>
                                    @endif

                                    <p class="text-sm font-semibold text-gray-700 mt-2">
                                        Paid: ${{ number_format($rental->total_price, 2) }}
                                        <span class="text-xs text-gray-400">(${{ number_format($rental->movie->price_per_day, 2) }}/day)</span>
                                    </p>
                                </div>
                            </div>

                            {{-- Status & Actions --}}
                            <div class="flex flex-col items-end justify-center gap-2">
                                @if($rental->status === 'ongoing')
                                    <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm font-semibold">
                                        Ongoing
                                    </span>

                                    {{-- Return Button --}}
                                    <form method="POST" action="{{ route('rentals.return', $rental->id) }}">
                                        @csrf
                                        <button type="submit" class="bg-black text-white px-4 py-2 rounded hover:bg-gray-800 text-sm"
                                                onclick="return confirm('Return this movie?')">
                                            Return Movie
                                        </button>
                                    </form>

                                    {{-- Extend Form --}}
                                    <form method="POST" action="{{ route('rentals.extend', $rental->id) }}" class="flex gap-1 items-center mt-1">
                                        @csrf
                                        <select name="extra_days" class="border border-gray-300 rounded px-2 py-1 text-sm">
                                            @for($d = 1; $d <= 14; $d++)
                                                <option value="{{ $d }}">+{{ $d }}d (${{ number_format($d * $rental->movie->price_per_day, 2) }})</option>
                                            @endfor
                                        </select>
                                        <button type="submit" class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700"
                                                onclick="return confirm('Extend rental?')">
                                            Extend
                                        </button>
                                    </form>
                                @elseif($rental->status === 'cancelled')
                                    <span class="px-3 py-1 bg-red-100 text-red-800 rounded-full text-sm font-semibold">
                                        Cancelled & Refunded
                                    </span>
                                @else
                                    <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-semibold">
                                        Returned
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>

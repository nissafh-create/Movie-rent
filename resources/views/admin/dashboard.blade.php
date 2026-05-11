<x-admin-layout>
    <div>
        <h1 class="text-3xl font-bold text-gray-900 mb-6">
            Admin Dashboard
        </h1>

        {{-- Stats Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm text-gray-600 mb-1">Total Movies</div>
                <div class="text-3xl font-bold text-gray-900">{{ $stats['movies'] }}</div>
                <a href="{{ route('admin.movies.index') }}" class="text-sm text-blue-600 hover:text-blue-800 mt-2 inline-block">Manage →</a>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm text-gray-600 mb-1">Total Actors</div>
                <div class="text-3xl font-bold text-gray-900">{{ $stats['actors'] }}</div>
                <a href="{{ route('admin.actors.index') }}" class="text-sm text-blue-600 hover:text-blue-800 mt-2 inline-block">Manage →</a>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm text-gray-600 mb-1">Total Genres</div>
                <div class="text-3xl font-bold text-gray-900">{{ $stats['genres'] }}</div>
                <a href="{{ route('admin.genres.index') }}" class="text-sm text-blue-600 hover:text-blue-800 mt-2 inline-block">Manage →</a>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm text-gray-600 mb-1">Active Rentals</div>
                <div class="text-3xl font-bold text-gray-900">{{ $stats['rentals'] }}</div>
                <a href="{{ route('admin.rentals.index') }}" class="text-sm text-blue-600 hover:text-blue-800 mt-2 inline-block">View →</a>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm text-gray-600 mb-1">Total Revenue</div>
                <div class="text-3xl font-bold text-green-700">${{ number_format($stats['revenue'], 2) }}</div>
                <p class="text-xs text-gray-500 mt-1">From paid rentals</p>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="text-sm text-gray-600 mb-1">Currently Rented Out</div>
                <div class="text-3xl font-bold text-blue-600">${{ number_format($stats['pending_returns'], 2) }}</div>
                <p class="text-xs text-gray-500 mt-1">Value of ongoing rentals</p>
            </div>
        </div>

        {{-- Recent Rentals --}}
        <div class="bg-white rounded-lg shadow">
            <div class="p-6 border-b">
                <h2 class="text-xl font-semibold text-gray-900">Recent Rentals</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Movie</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Price</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payment</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($recentRentals as $rental)
                            <tr>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $rental->user->name ?? 'Deleted' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $rental->movie->title ?? 'Deleted' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ $rental->rental_date->format('M d, Y') }}</td>
                                <td class="px-6 py-4">
                                    @if($rental->status === 'ongoing')
                                        <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">Ongoing</span>
                                    @else
                                        <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">Returned</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    {{ $rental->total_price !== null ? '$' . number_format($rental->total_price, 2) : '—' }}
                                </td>
                                <td class="px-6 py-4">
                                    @if($rental->total_price !== null)
                                        @if($rental->payment_status === 'paid')
                                            <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">Paid</span>
                                        @else
                                            <span class="px-2 py-1 bg-red-100 text-red-800 rounded-full text-xs font-semibold">Unpaid</span>
                                        @endif
                                    @else
                                        <span class="text-gray-400 text-sm">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-sm text-gray-500 text-center">No rentals yet</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-admin-layout>

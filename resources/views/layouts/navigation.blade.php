{{-- 
    This is a "Blade Component". It is inserted globally across the application.
    Notice the use of the '@auth' directive below to conditionally render UI to 
    only logged in active users.
--}}
<nav class="bg-white border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16 items-center">

            {{-- Logo / Brand --}}
            <div class="flex-shrink-0">
                <a href="{{ url('/') }}" class="text-xl font-bold text-gray-900">
                    Movie Rental
                </a>
            </div>

            {{-- Navigation Links --}}
            <div class="flex space-x-6 items-center">
                <a href="{{ url('/movies') }}" class="text-gray-700 hover:text-gray-900">Movies</a>
                <a href="{{ url('/actors') }}" class="text-gray-700 hover:text-gray-900">Actors</a>
                <a href="{{ url('/genres') }}" class="text-gray-700 hover:text-gray-900">Genres</a>

                @auth
                    <a href="{{ url('/my-rentals') }}" class="text-gray-700 hover:text-gray-900">My Rentals</a>

                    {{-- Wallet Balance --}}
                    <span class="text-sm font-semibold text-green-700 bg-green-50 px-2 py-1 rounded">
                        ${{ number_format(Auth::user()->wallet_balance, 2) }}
                    </span>

                    {{-- User Dropdown --}}
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" class="text-gray-700 hover:text-gray-900 focus:outline-none">
                            {{ Auth::user()->name }}
                        </button>

                        <div x-show="open" @click.away="open = false" class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-50" style="display: none;">
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Profile</a>
                            @if(Auth::user()->role === 'admin')
                                <a href="{{ url('/dashboard') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Dashboard</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Logout</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="text-gray-700 hover:text-gray-900">Login</a>
                    <a href="{{ route('register') }}" class="bg-black text-white px-4 py-2 rounded hover:bg-gray-800">Register</a>
                @endauth
            </div>

        </div>
    </div>
</nav>
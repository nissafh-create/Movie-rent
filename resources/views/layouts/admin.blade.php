<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }} - Admin</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100 flex">
            {{-- Sidebar --}}
            <aside class="w-64 bg-gray-800 text-white">
                <div class="p-6">
                    <h1 class="text-2xl font-bold">Admin Panel</h1>
                    <p class="text-sm text-gray-400 mt-1">{{ Auth::user()->name }}</p>
                </div>

                <nav class="mt-4">
                    <a href="{{ route('admin.dashboard') }}" class="block px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('admin.dashboard') ? 'bg-gray-700 border-l-4 border-blue-500' : '' }}">
                        Dashboard
                    </a>
                    <a href="{{ route('admin.movies.index') }}" class="block px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('admin.movies.*') ? 'bg-gray-700 border-l-4 border-blue-500' : '' }}">
                        Movies
                    </a>
                    <a href="{{ route('admin.actors.index') }}" class="block px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('admin.actors.*') ? 'bg-gray-700 border-l-4 border-blue-500' : '' }}">
                        Actors
                    </a>
                    <a href="{{ route('admin.genres.index') }}" class="block px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('admin.genres.*') ? 'bg-gray-700 border-l-4 border-blue-500' : '' }}">
                        Genres
                    </a>
                    <a href="{{ route('admin.rentals.index') }}" class="block px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('admin.rentals.*') ? 'bg-gray-700 border-l-4 border-blue-500' : '' }}">
                        Rentals
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="block px-6 py-3 hover:bg-gray-700 {{ request()->routeIs('admin.users.*') ? 'bg-gray-700 border-l-4 border-blue-500' : '' }}">
                        Users
                    </a>

                    <div class="border-t border-gray-700 my-4"></div>

                    <a href="{{ url('/') }}" class="block px-6 py-3 hover:bg-gray-700">
                        Back to Site
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="block w-full text-left px-6 py-3 hover:bg-gray-700">
                            Logout
                        </button>
                    </form>
                </nav>
            </aside>

            {{-- Main Content --}}
            <main class="flex-1 overflow-y-auto">
                <div class="p-8">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </body>
</html>

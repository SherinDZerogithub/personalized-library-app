<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Leaf') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900 antialiased">
    <div class="min-h-screen">
        <header class="border-b border-gray-200 bg-white/90 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-6 py-4">
                <a href="{{ route('library.index') }}" class="text-xl font-semibold tracking-wide text-gray-900">Leaf</a>
                <nav class="flex items-center gap-4 text-sm font-medium text-gray-600">
                    <a href="{{ route('library.index') }}" class="hover:text-gray-900">Library</a>
                    <a href="{{ route('dashboard') }}" class="hover:text-gray-900">Dashboard</a>
                    <a href="{{ route('profile.show', auth()->user()) }}" class="hover:text-gray-900">Profile</a>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="hover:text-gray-900">Logout</button>
                    </form>
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-6 py-8">
            {{ $slot }}
        </main>
    </div>

    @stack('scripts')
</body>
</html>

@props(['title' => null])
@php($user = auth('web')->user())
<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ tenant('name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased">
<div class="flex min-h-full">
    <aside class="flex w-64 flex-shrink-0 flex-col border-r border-gray-200 bg-white">
        <div class="flex h-16 items-center gap-2 px-6">
            <span class="text-base font-semibold text-gray-900">{{ tenant('name') }}</span>
        </div>
        <nav class="flex-1 space-y-1 px-3 py-4 text-sm">
            <a href="{{ route('tenant.dashboard') }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium text-gray-700 hover:bg-gray-100">
                <x-icon name="home" /> Dashboard
            </a>
        </nav>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex h-16 items-center justify-end gap-4 border-b border-gray-200 bg-white px-8">
            @if ($user)
                <div class="text-right">
                    <p class="text-sm font-medium text-gray-900">{{ $user->name }}</p>
                    <p class="text-xs text-gray-500">{{ $user->role->label() }}</p>
                </div>
                <form method="POST" action="{{ route('tenant.logout') }}">
                    @csrf
                    <button type="submit" class="btn-secondary btn-sm">Log out</button>
                </form>
            @endif
        </header>

        <main class="flex-1 px-8 py-8">
            @include('partials.flash')
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>

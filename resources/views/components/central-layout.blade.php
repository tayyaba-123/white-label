@props(['title' => null])
@php($admin = auth('central')->user())
<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }} Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased">
<div class="flex min-h-full">
    <aside class="flex w-64 flex-shrink-0 flex-col bg-gray-900 text-gray-300">
        <div class="flex h-16 items-center gap-2 px-6">
            <span class="flex h-8 w-8 items-center justify-center rounded-md bg-primary font-bold text-white">P</span>
            <div>
                <p class="text-sm font-semibold text-white">{{ config('app.name') }}</p>
                <p class="text-xs text-gray-400">Central admin</p>
            </div>
        </div>
        <nav class="flex-1 space-y-1 px-3 py-4 text-sm">
            @php($nav = [
                ['central.dashboard', 'Dashboard', 'central.dashboard', 'home'],
                ['central.tenants.index', 'Tenants', 'central.tenants.*', 'building'],
                ['central.impersonation-logs.index', 'Audit log', 'central.impersonation-logs.*', 'shield'],
                ['central.admins.index', 'Central team', 'central.admins.*', 'users'],
            ])
            @foreach ($nav as [$route, $label, $pattern, $icon])
                @continue(! Route::has($route))
                @if ($route === 'central.admins.index')
                    @cannot('viewAny', \App\Models\CentralAdmin::class)
                        @continue
                    @endcannot
                @endif
                <a href="{{ route($route) }}"
                   @class([
                       'flex items-center gap-3 rounded-md px-3 py-2 font-medium',
                       'bg-gray-800 text-white' => request()->routeIs($pattern),
                       'hover:bg-gray-800 hover:text-white' => ! request()->routeIs($pattern),
                   ])>
                    <x-icon :name="$icon" class="h-5 w-5" />
                    {{ $label }}
                </a>
            @endforeach
        </nav>
        <div class="border-t border-gray-800 p-4 text-xs text-gray-500">
            Signed in on {{ request()->getHost() }}
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex h-16 items-center justify-end gap-4 border-b border-gray-200 bg-white px-8">
            @if ($admin)
                <div class="text-right">
                    <p class="text-sm font-medium text-gray-900">{{ $admin->name }}</p>
                    <p class="text-xs text-gray-500">{{ $admin->role->label() }}</p>
                </div>
                <form method="POST" action="{{ route('central.logout') }}">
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

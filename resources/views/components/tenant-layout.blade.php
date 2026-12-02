@props(['title' => null])
@php
    /** @var \App\Support\BrandingData $branding */
    $user = auth('web')->user();
    $nav = [
        ['tenant.dashboard', 'Dashboard', 'tenant.dashboard', 'home', null],
        ['tenant.contacts.index', 'Contacts', 'tenant.contacts.*', 'contacts', null],
        ['tenant.tags.index', 'Tags', 'tenant.tags.*', 'tag', null],
        ['tenant.imports.index', 'CSV imports', 'tenant.imports.*', 'upload', null],
        ['tenant.users.index', 'Users', 'tenant.users.*', 'users', ['viewAny', \App\Models\User::class]],
        ['tenant.audit.index', 'Audit log', 'tenant.audit.*', 'shield', ['viewTenantLog', \App\Models\ImpersonationLog::class]],
    ];
@endphp
<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ $branding->appName }}</title>
    @if ($branding->faviconUrl)
        <link rel="icon" href="{{ $branding->faviconUrl }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>:root { {{ $branding->cssVariables() }} }</style>
</head>
<body class="flex h-full flex-col font-sans antialiased">
@includeIf('tenant.partials.impersonation-banner')

<div class="flex min-h-0 flex-1">
    <aside class="flex w-64 flex-shrink-0 flex-col border-r border-gray-200 bg-white">
        <a href="{{ route('tenant.dashboard') }}" class="flex h-16 items-center gap-3 border-b border-gray-100 px-6">
            @if ($branding->logoUrl)
                <img src="{{ $branding->logoUrl }}" alt="{{ $branding->appName }}" class="h-8 w-auto max-w-[10rem] object-contain">
            @else
                <span class="flex h-8 w-8 items-center justify-center rounded-md bg-primary font-bold text-white">
                    {{ mb_strtoupper(mb_substr($branding->appName, 0, 1)) }}
                </span>
                <span class="truncate text-base font-semibold text-gray-900">{{ $branding->appName }}</span>
            @endif
        </a>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm">
            @foreach ($nav as [$route, $label, $pattern, $icon, $ability])
                @continue(! Route::has($route))
                @continue($ability && auth()->user()?->cannot(...$ability))
                <a href="{{ route($route) }}"
                   @class([
                       'flex items-center gap-3 rounded-md px-3 py-2 font-medium',
                       'bg-primary/10 text-primary' => request()->routeIs($pattern),
                       'text-gray-700 hover:bg-gray-100' => ! request()->routeIs($pattern),
                   ])>
                    <x-icon :name="$icon" />
                    {{ $label }}
                </a>
            @endforeach

            @if ($branding->sidebarLinks)
                <p class="px-3 pb-1 pt-5 text-xs font-semibold uppercase tracking-wide text-gray-400">Links</p>
                @foreach ($branding->sidebarLinks as $link)
                    <a href="{{ $link['url'] }}" @if ($link['external']) target="_blank" rel="noopener noreferrer" @endif
                       class="flex items-center gap-3 rounded-md px-3 py-2 font-medium text-gray-700 hover:bg-gray-100">
                        <x-icon :name="$link['icon'] ?? 'link'" class="h-5 w-5 text-accent" />
                        {{ $link['label'] }}
                    </a>
                @endforeach
            @endif
        </nav>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex h-16 flex-shrink-0 items-center justify-end gap-4 border-b border-gray-200 bg-white px-8">
            @if ($user)
                @if (Route::has('tenant.profile.edit'))
                    <a href="{{ route('tenant.profile.edit') }}" class="text-right hover:opacity-80">
                        <p class="text-sm font-medium text-gray-900">{{ $user->name }}</p>
                        <p class="text-xs text-gray-500">{{ $user->role->label() }}</p>
                    </a>
                @else
                    <div class="text-right">
                        <p class="text-sm font-medium text-gray-900">{{ $user->name }}</p>
                        <p class="text-xs text-gray-500">{{ $user->role->label() }}</p>
                    </div>
                @endif
                <form method="POST" action="{{ route('tenant.logout') }}">
                    @csrf
                    <button type="submit" class="btn-secondary btn-sm">Log out</button>
                </form>
            @endif
        </header>

        <main class="flex-1 overflow-y-auto px-8 py-8">
            @include('partials.flash')
            {{ $slot }}
        </main>

        @include('tenant.partials.footer')
    </div>
</div>
</body>
</html>

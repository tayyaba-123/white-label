@props([
    'title' => 'Sign in',
    'appName' => config('app.name'),
    'subtitle' => null,
    'logoUrl' => null,
    'faviconUrl' => null,
    'cssVars' => null,
])
<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ $appName }}</title>
    @if ($faviconUrl)
        <link rel="icon" href="{{ $faviconUrl }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($cssVars)
        <style>:root { {{ $cssVars }} }</style>
    @endif
</head>
<body class="flex h-full flex-col font-sans antialiased">
<div class="flex flex-1 flex-col items-center justify-center px-6 py-12">
    <div class="w-full max-w-sm">
        <div class="mb-8 flex flex-col items-center text-center">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $appName }}" class="mb-4 h-12 w-auto">
            @else
                <span class="mb-4 flex h-12 w-12 items-center justify-center rounded-lg bg-primary text-xl font-bold text-white">
                    {{ mb_strtoupper(mb_substr($appName, 0, 1)) }}
                </span>
            @endif
            <h1 class="text-2xl font-bold tracking-tight text-gray-900">{{ $appName }}</h1>
            @if ($subtitle)
                <p class="mt-1 text-sm text-gray-500">{{ $subtitle }}</p>
            @endif
        </div>

        <div class="card card-body">
            @include('partials.flash', ['hideErrorSummary' => true])
            {{ $slot }}
        </div>
    </div>
</div>
{{ $footer ?? '' }}
</body>
</html>

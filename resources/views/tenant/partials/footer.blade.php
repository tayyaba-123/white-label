@php /** @var \App\Support\BrandingData $branding */ @endphp
<footer class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 bg-white px-8 py-4 text-xs text-gray-500">
    <span>&copy; {{ now()->year }} {{ $branding->appName }}</span>
    <nav class="flex flex-wrap items-center gap-4">
        @foreach ($branding->footerLinks as $link)
            <a href="{{ $link['url'] }}" @if ($link['external']) target="_blank" rel="noopener noreferrer" @endif class="hover:text-gray-900 hover:underline">
                {{ $link['label'] }}
            </a>
        @endforeach
        @if ($branding->supportEmail)
            <a href="mailto:{{ $branding->supportEmail }}" class="hover:text-gray-900 hover:underline">{{ $branding->supportEmail }}</a>
        @endif
    </nav>
</footer>

<x-auth-layout title="Account suspended"
               :app-name="$branding->appName"
               :logo-url="$branding->logoUrl"
               :favicon-url="$branding->faviconUrl"
               :css-vars="$branding->cssVariables()"
               subtitle="This account is currently suspended">
    <div class="space-y-3 text-center text-sm text-gray-600">
        <p>Access to <strong>{{ $branding->appName }}</strong> has been temporarily suspended.</p>
        <p>Signing in is disabled until the account is reactivated.</p>
        @if ($branding->supportEmail)
            <p>Questions? Contact <a href="mailto:{{ $branding->supportEmail }}" class="link">{{ $branding->supportEmail }}</a>.</p>
        @endif
    </div>
</x-auth-layout>

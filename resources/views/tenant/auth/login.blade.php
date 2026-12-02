<x-auth-layout title="Sign in"
               :app-name="$branding->appName"
               :logo-url="$branding->logoUrl"
               :favicon-url="$branding->faviconUrl"
               :css-vars="$branding->cssVariables()"
               subtitle="Sign in to your account">
    @include('partials.login-form', ['action' => route('tenant.login.store')])

    <x-slot:footer>
        <div class="bg-white">@include('tenant.partials.footer')</div>
    </x-slot:footer>
</x-auth-layout>

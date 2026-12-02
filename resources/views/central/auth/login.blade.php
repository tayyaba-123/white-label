<x-auth-layout title="Central login" subtitle="Central team sign in">
    @include('partials.login-form', ['action' => route('central.login.store')])
    <p class="mt-6 text-center text-xs text-gray-500">
        This login is for the central platform team only. Tenant users sign in on their own domain.
    </p>
</x-auth-layout>

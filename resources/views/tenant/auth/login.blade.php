<x-auth-layout title="Sign in" :app-name="tenant('name')" subtitle="Sign in to your account">
    @include('partials.login-form', ['action' => route('tenant.login.store')])
</x-auth-layout>

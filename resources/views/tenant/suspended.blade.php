<x-auth-layout title="Account suspended" :app-name="$tenant->name" subtitle="This account is currently suspended">
    <div class="space-y-3 text-center text-sm text-gray-600">
        <p>Access to <strong>{{ $tenant->name }}</strong> has been temporarily suspended.</p>
        <p>Signing in is disabled until the account is reactivated. Please contact your administrator for help.</p>
    </div>
</x-auth-layout>

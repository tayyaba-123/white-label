<x-tenant-layout title="Audit log">
    <h1 class="page-title">Impersonation audit log</h1>
    <p class="mt-1 text-sm text-gray-500">
        Every time someone logged in as a user of {{ $branding->appName }} — tenant admins, or the platform's support team.
    </p>

    <div class="mt-6">
        @include('partials.impersonation-log-table', ['showTenant' => false])
    </div>
</x-tenant-layout>

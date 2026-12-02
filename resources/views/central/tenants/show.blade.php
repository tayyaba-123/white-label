<x-central-layout :title="$tenant->name">
    @include('central.tenants._header')

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card card-body">
            <p class="text-sm text-gray-500">Status</p>
            <p class="mt-2">@include('central.tenants._status')</p>
            @if ($tenant->suspended_at)
                <p class="mt-1 text-xs text-gray-500">since {{ $tenant->suspended_at->toDayDateTimeString() }}</p>
            @endif
        </div>
        <div class="card card-body">
            <p class="text-sm text-gray-500">Users</p>
            <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $userCount ?? '—' }}</p>
        </div>
        <div class="card card-body">
            <p class="text-sm text-gray-500">Domains</p>
            <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $tenant->domains->count() }}</p>
        </div>
        <div class="card card-body">
            <p class="text-sm text-gray-500">Created</p>
            <p class="mt-1 text-base font-semibold text-gray-900">{{ $tenant->created_at->toFormattedDateString() }}</p>
        </div>
    </div>

    <div class="card mt-6">
        <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
            <h2 class="font-semibold text-gray-900">Domains</h2>
            <a href="{{ route('central.tenants.domains.index', $tenant) }}" class="link text-sm">Manage domains</a>
        </div>
        <ul class="divide-y divide-gray-100">
            @foreach ($tenant->sortedDomains() as $domain)
                <li class="flex items-center justify-between px-6 py-3 text-sm">
                    <a href="{{ \App\Support\TenantUrl::forDomain($domain, '/login') }}" target="_blank" class="font-medium text-gray-900 hover:underline">{{ $domain->domain }}</a>
                    @if ($domain->is_primary)
                        <span class="badge bg-primary/10 text-primary">Primary</span>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</x-central-layout>

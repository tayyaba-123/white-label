<x-central-layout title="Dashboard">
    <h1 class="page-title">Dashboard</h1>
    <p class="mt-1 text-sm text-gray-500">Overview of the platform.</p>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($stats as $label => $value)
            <div class="card card-body">
                <p class="text-sm text-gray-500">{{ $label }}</p>
                <p class="mt-1 text-3xl font-semibold text-gray-900">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="card">
            <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                <h2 class="font-semibold text-gray-900">Recent tenants</h2>
                <a href="{{ route('central.tenants.index') }}" class="link text-sm">View all</a>
            </div>
            <ul class="divide-y divide-gray-100">
                @forelse ($recentTenants as $tenant)
                    <li class="flex items-center justify-between px-6 py-3 text-sm">
                        <a href="{{ route('central.tenants.show', $tenant) }}" class="font-medium text-gray-900 hover:underline">{{ $tenant->name }}</a>
                        <span class="flex items-center gap-3 text-gray-500">
                            {{ $tenant->primaryDomain()?->domain }}
                            @include('central.tenants._status')
                        </span>
                    </li>
                @empty
                    <li class="px-6 py-6 text-sm text-gray-500">No tenants yet.</li>
                @endforelse
            </ul>
        </div>

        @isset($recentImpersonations)
            @include('central.impersonation-logs._recent')
        @endisset
    </div>
</x-central-layout>

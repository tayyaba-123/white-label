<x-central-layout title="Dashboard">
    <h1 class="page-title">Dashboard</h1>
    <p class="mt-1 text-sm text-gray-500">Overview of the platform.</p>

    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        <div class="card card-body">
            <p class="text-sm text-gray-500">Tenants</p>
            <p class="mt-1 text-3xl font-semibold text-gray-900">{{ $tenantCount }}</p>
        </div>
    </div>

    <div class="card mt-6">
        <div class="border-b border-gray-200 px-6 py-4">
            <h2 class="font-semibold text-gray-900">Recent tenants</h2>
        </div>
        <ul class="divide-y divide-gray-100">
            @forelse ($recentTenants as $tenant)
                <li class="flex items-center justify-between px-6 py-3 text-sm">
                    <span class="font-medium text-gray-900">{{ $tenant->name }}</span>
                    <span class="text-gray-500">{{ $tenant->primaryDomain()?->domain }}</span>
                </li>
            @empty
                <li class="px-6 py-6 text-sm text-gray-500">No tenants yet.</li>
            @endforelse
        </ul>
    </div>
</x-central-layout>

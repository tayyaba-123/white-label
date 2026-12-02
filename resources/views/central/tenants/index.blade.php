<x-central-layout title="Tenants">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="page-title">Tenants</h1>
            <p class="mt-1 text-sm text-gray-500">White-label partners on the platform.</p>
        </div>
        @can('create', \App\Models\Tenant::class)
            <a href="{{ route('central.tenants.create') }}" class="btn-primary">New tenant</a>
        @endcan
    </div>

    <form method="GET" class="card mt-6 flex flex-wrap items-end gap-4 p-4">
        <div class="min-w-[16rem] flex-1">
            <label for="search" class="label">Search</label>
            <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" class="input" placeholder="Name, ID or domain">
        </div>
        <div>
            <label for="status" class="label">Status</label>
            <select id="status" name="status" class="input">
                <option value="">All statuses</option>
                @foreach (\App\Enums\TenantStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="sort" class="label">Sort</label>
            <select id="sort" name="sort" class="input">
                <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>Newest first</option>
                <option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>Oldest first</option>
                <option value="name" @selected(($filters['sort'] ?? '') === 'name')>Name</option>
            </select>
        </div>
        <button class="btn-secondary">Filter</button>
        @if (array_filter($filters))
            <a href="{{ route('central.tenants.index') }}" class="text-sm text-gray-500 hover:underline">Reset</a>
        @endif
    </form>

    <div class="card mt-6 overflow-x-auto">
        <table class="table">
            <thead>
            <tr>
                <th>Tenant</th>
                <th>Status</th>
                <th>Domains</th>
                <th class="text-right">Users</th>
                <th>Created</th>
                <th></th>
            </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
            @forelse ($tenants as $tenant)
                <tr>
                    <td>
                        <a href="{{ route('central.tenants.show', $tenant) }}" class="font-medium text-gray-900 hover:underline">{{ $tenant->name }}</a>
                        <p class="text-xs text-gray-500">{{ $tenant->id }}</p>
                    </td>
                    <td>@include('central.tenants._status')</td>
                    <td class="!whitespace-normal">
                        <div class="flex flex-wrap gap-1">
                            @foreach ($tenant->sortedDomains() as $domain)
                                <span @class(['badge', 'bg-primary/10 text-primary' => $domain->is_primary, 'bg-gray-100 text-gray-700' => ! $domain->is_primary])>
                                    {{ $domain->domain }}
                                </span>
                            @endforeach
                        </div>
                    </td>
                    <td class="text-right">{{ $userCounts[$tenant->id] ?? '—' }}</td>
                    <td>{{ $tenant->created_at->toFormattedDateString() }}</td>
                    <td class="text-right">
                        <a href="{{ route('central.tenants.show', $tenant) }}" class="link">Manage</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="py-10 text-center text-gray-500">No tenants match your filters.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $tenants->links() }}</div>
</x-central-layout>

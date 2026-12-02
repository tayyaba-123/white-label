<x-central-layout title="Audit log">
    <h1 class="page-title">Impersonation audit log</h1>
    <p class="mt-1 text-sm text-gray-500">Who impersonated whom, when, from which context, and when it ended.</p>

    <form method="GET" class="card mt-6 flex flex-wrap items-end gap-4 p-4">
        <div class="min-w-[14rem] flex-1">
            <label for="search" class="label">Search</label>
            <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" class="input" placeholder="Name or email">
        </div>
        <div>
            <label for="tenant" class="label">Tenant</label>
            <select id="tenant" name="tenant" class="input">
                <option value="">All tenants</option>
                @foreach ($tenants as $tenant)
                    <option value="{{ $tenant->id }}" @selected(($filters['tenant'] ?? '') === $tenant->id)>{{ $tenant->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="context" class="label">Context</label>
            <select id="context" name="context" class="input">
                <option value="">All</option>
                <option value="central" @selected(($filters['context'] ?? '') === 'central')>Central → tenant</option>
                <option value="tenant" @selected(($filters['context'] ?? '') === 'tenant')>Within tenant</option>
            </select>
        </div>
        <label class="flex items-center gap-2 pb-2 text-sm text-gray-700">
            <input type="checkbox" name="active" value="1" @checked($filters['active'] ?? false) class="rounded border-gray-300 text-primary focus:ring-primary">
            Active only
        </label>
        <button class="btn-secondary">Filter</button>
    </form>

    <div class="mt-6">
        @include('partials.impersonation-log-table')
    </div>
</x-central-layout>

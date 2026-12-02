@php
    $tabs = [
        ['central.tenants.show', 'Overview'],
        ['central.tenants.domains.index', 'Domains'],
        ['central.tenants.branding.edit', 'Branding'],
        ['central.tenants.links.index', 'Links'],
        ['central.tenants.users.index', 'Users'],
        ['central.tenants.audit', 'Audit log'],
    ];
@endphp
<div class="mb-6">
    <a href="{{ route('central.tenants.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; All tenants</a>
    <div class="mt-2 flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="page-title">{{ $tenant->name }}</h1>
                @include('central.tenants._status', ['tenant' => $tenant])
            </div>
            <p class="mt-1 text-sm text-gray-500">
                ID <code class="rounded bg-gray-100 px-1">{{ $tenant->id }}</code>
                &middot; created {{ $tenant->created_at->toFormattedDateString() }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @can('update', $tenant)
                <a href="{{ route('central.tenants.edit', $tenant) }}" class="btn-secondary">Edit details</a>
            @endcan
            @can('suspend', $tenant)
                <form method="POST" action="{{ route('central.tenants.suspend', $tenant) }}"
                      data-confirm="Suspend {{ $tenant->name }}? Its users will be logged out and unable to sign in.">
                    @csrf
                    <button class="btn-secondary text-amber-700">Suspend</button>
                </form>
            @endcan
            @can('reactivate', $tenant)
                <form method="POST" action="{{ route('central.tenants.reactivate', $tenant) }}">
                    @csrf
                    <button class="btn-primary">Reactivate</button>
                </form>
            @endcan
            @can('delete', $tenant)
                <a href="{{ route('central.tenants.delete', $tenant) }}" class="btn-danger">Delete</a>
            @endcan
        </div>
    </div>

    <nav class="mt-6 flex gap-6 border-b border-gray-200">
        @foreach ($tabs as [$route, $label])
            @continue(! Route::has($route))
            <a href="{{ route($route, $tenant) }}" @class(['tab', 'tab-active' => request()->routeIs($route)])>{{ $label }}</a>
        @endforeach
    </nav>
</div>

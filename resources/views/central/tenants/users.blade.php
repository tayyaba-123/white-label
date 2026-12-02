<x-central-layout title="{{ $tenant->name }} users">
    @include('central.tenants._header')

    @php($canImpersonate = auth()->user()->can('impersonate', $tenant))

    <form method="GET" class="mb-4 flex max-w-md gap-2">
        <input name="search" type="search" value="{{ $search }}" class="input" placeholder="Search name or email">
        <button class="btn-secondary">Search</button>
    </form>

    @if ($tenant->isSuspended())
        <div class="mb-4 rounded-md bg-amber-50 p-3 text-sm text-amber-800 ring-1 ring-amber-200">
            This tenant is suspended, so impersonation is disabled.
        </div>
    @endif

    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Joined</th><th></th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($users as $user)
                <tr>
                    <td class="font-medium text-gray-900">{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>
                        <span @class(['badge', 'bg-primary/10 text-primary' => $user->role === \App\Enums\TenantRole::Admin, 'bg-gray-100 text-gray-700' => $user->role !== \App\Enums\TenantRole::Admin])>
                            {{ $user->role->label() }}
                        </span>
                    </td>
                    <td>{{ $user->created_at->toFormattedDateString() }}</td>
                    <td class="text-right">
                        @if ($canImpersonate)
                            <form method="POST" action="{{ route('central.tenants.users.impersonate', [$tenant, $user->id]) }}" target="_blank">
                                @csrf
                                <button class="btn-secondary btn-sm">Log in as</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-10 text-center text-gray-500">No users.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <p class="mt-3 text-xs text-gray-500">
        "Log in as" opens the tenant's dashboard in a new tab using a single-use link that expires after {{ \Stancl\Tenancy\Features\UserImpersonation::$ttl }} seconds.
        Every impersonation is recorded in the audit log.
    </p>
</x-central-layout>

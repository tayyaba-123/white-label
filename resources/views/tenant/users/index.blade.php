<x-tenant-layout title="Users">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="page-title">Users</h1>
            <p class="mt-1 text-sm text-gray-500">Tenant admins manage users and see all contacts. Tenant users see their own and shared contacts.</p>
        </div>
        @can('create', \App\Models\User::class)
            <a href="{{ route('tenant.users.create') }}" class="btn-primary">Add user</a>
        @endcan
    </div>

    <form method="GET" class="card mt-6 flex flex-wrap items-end gap-4 p-4">
        <div class="min-w-[16rem] flex-1">
            <label for="search" class="label">Search</label>
            <input id="search" name="search" type="search" value="{{ $search }}" class="input" placeholder="Name or email">
        </div>
        <div>
            <label for="role" class="label">Role</label>
            <select id="role" name="role" class="input">
                <option value="">All roles</option>
                @foreach (\App\Enums\TenantRole::cases() as $role)
                    <option value="{{ $role->value }}" @selected(request('role') === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn-secondary">Filter</button>
    </form>

    <div class="card mt-6 overflow-x-auto">
        <table class="table">
            <thead>
            <tr><th>Name</th><th>Email</th><th>Role</th><th>Added</th><th></th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($users as $member)
                <tr>
                    <td class="font-medium text-gray-900">
                        {{ $member->name }}
                        @if ($member->is(auth()->user())) <span class="text-xs text-gray-400">(you)</span> @endif
                    </td>
                    <td>{{ $member->email }}</td>
                    <td>
                        <span @class(['badge', 'bg-primary/10 text-primary' => $member->isAdmin(), 'bg-gray-100 text-gray-700' => ! $member->isAdmin()])>
                            {{ $member->role->label() }}
                        </span>
                    </td>
                    <td>{{ $member->created_at->toFormattedDateString() }}</td>
                    <td>
                        <div class="flex justify-end gap-2">
                            @if (Route::has('tenant.users.impersonate'))
                                @can('impersonate', $member)
                                    <form method="POST" action="{{ route('tenant.users.impersonate', $member) }}">
                                        @csrf
                                        <button class="btn-secondary btn-sm">Log in as</button>
                                    </form>
                                @endcan
                            @endif
                            @can('update', $member)
                                <a href="{{ route('tenant.users.edit', $member) }}" class="btn-secondary btn-sm">Edit</a>
                            @endcan
                            @can('delete', $member)
                                <form method="POST" action="{{ route('tenant.users.destroy', $member) }}" data-confirm="Remove {{ $member->name }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn-secondary btn-sm text-red-600">Remove</button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-10 text-center text-gray-500">No users found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</x-tenant-layout>

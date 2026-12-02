<x-central-layout title="Central team">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-title">Central team</h1>
            <p class="mt-1 text-sm text-gray-500">Super admins have full access. Support can view and impersonate, but can't edit or delete tenants.</p>
        </div>
        @can('create', \App\Models\CentralAdmin::class)
            <a href="{{ route('central.admins.create') }}" class="btn-primary">Add member</a>
        @endcan
    </div>

    <div class="card mt-6 overflow-x-auto">
        <table class="table">
            <thead>
            <tr><th>Name</th><th>Email</th><th>Role</th><th>Added</th><th></th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
            @foreach ($admins as $member)
                <tr>
                    <td class="font-medium text-gray-900">
                        {{ $member->name }}
                        @if ($member->is(auth()->user())) <span class="text-xs text-gray-400">(you)</span> @endif
                    </td>
                    <td>{{ $member->email }}</td>
                    <td>
                        <span @class(['badge', 'bg-purple-100 text-purple-800' => $member->isSuperAdmin(), 'bg-sky-100 text-sky-800' => $member->isSupport()])>
                            {{ $member->role->label() }}
                        </span>
                    </td>
                    <td>{{ $member->created_at->toFormattedDateString() }}</td>
                    <td class="text-right">
                        <div class="flex justify-end gap-2">
                            @can('update', $member)
                                <a href="{{ route('central.admins.edit', $member) }}" class="btn-secondary btn-sm">Edit</a>
                            @endcan
                            @can('delete', $member)
                                <form method="POST" action="{{ route('central.admins.destroy', $member) }}" data-confirm="Remove {{ $member->name }} from the central team?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn-secondary btn-sm text-red-600">Remove</button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $admins->links() }}</div>
</x-central-layout>

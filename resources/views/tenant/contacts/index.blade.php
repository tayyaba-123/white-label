<x-tenant-layout title="Contacts">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="page-title">Contacts</h1>
            <p class="mt-1 text-sm text-gray-500">
                @if (auth()->user()->isAdmin())
                    As a tenant admin you see every contact in {{ $branding->appName }}.
                @else
                    Your own contacts and contacts shared with the team.
                @endif
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('tenant.imports.index') }}" class="btn-secondary">Import CSV</a>
            @can('create', \App\Models\Contact::class)
                <a href="{{ route('tenant.contacts.create') }}" class="btn-primary">New contact</a>
            @endcan
        </div>
    </div>

    <form method="GET" class="card mt-6 flex flex-wrap items-end gap-4 p-4">
        <div class="min-w-[16rem] flex-1">
            <label for="search" class="label">Search</label>
            <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" class="input" placeholder="Name, email, company or phone">
        </div>
        <div>
            <label for="tag" class="label">Tag</label>
            <select id="tag" name="tag" class="input">
                <option value="">All tags</option>
                @foreach ($tags as $tag)
                    <option value="{{ $tag->id }}" @selected((string) ($filters['tag'] ?? '') === (string) $tag->id)>{{ $tag->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="scope" class="label">Show</label>
            <select id="scope" name="scope" class="input">
                <option value="">{{ auth()->user()->isAdmin() ? 'All contacts' : 'Mine + shared' }}</option>
                <option value="mine" @selected(($filters['scope'] ?? '') === 'mine')>Only mine</option>
                <option value="shared" @selected(($filters['scope'] ?? '') === 'shared')>Only shared</option>
            </select>
        </div>
        <button class="btn-secondary">Filter</button>
        @if (array_filter($filters))
            <a href="{{ route('tenant.contacts.index') }}" class="text-sm text-gray-500 hover:underline">Reset</a>
        @endif
    </form>

    <div class="card mt-6 overflow-x-auto">
        <table class="table">
            <thead>
            <tr><th>Name</th><th>Email</th><th>Phone</th><th>Company</th><th>Tags</th><th>Owner</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
            @forelse ($contacts as $contact)
                <tr>
                    <td>
                        <a href="{{ route('tenant.contacts.show', $contact) }}" class="font-medium text-gray-900 hover:underline">{{ $contact->name }}</a>
                        @if ($contact->is_shared) <span class="badge ml-1 bg-accent/10 text-accent">Shared</span> @endif
                    </td>
                    <td>{{ $contact->email }}</td>
                    <td>{{ $contact->phone }}</td>
                    <td>{{ $contact->company }}</td>
                    <td class="!whitespace-normal">
                        <div class="flex flex-wrap gap-1">
                            @foreach ($contact->tags as $tag)
                                <a href="{{ route('tenant.contacts.index', ['tag' => $tag->id]) }}" class="badge bg-primary/10 text-primary hover:bg-primary/20">{{ $tag->name }}</a>
                            @endforeach
                        </div>
                    </td>
                    <td class="text-gray-500">{{ $contact->owner?->is(auth()->user()) ? 'You' : ($contact->owner?->name ?? '—') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center text-gray-500">No contacts found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $contacts->links() }}</div>
</x-tenant-layout>

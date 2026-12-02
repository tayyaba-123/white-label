<x-tenant-layout :title="$contact->name">
    <a href="{{ route('tenant.contacts.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Contacts</a>

    <div class="mt-2 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="page-title">{{ $contact->name }}</h1>
            <p class="mt-1 text-sm text-gray-500">
                Owned by {{ $contact->owner?->is(auth()->user()) ? 'you' : ($contact->owner?->name ?? 'nobody') }}
                @if ($contact->is_shared) &middot; <span class="text-accent">shared with the team</span> @endif
            </p>
        </div>
        <div class="flex gap-2">
            @can('update', $contact)
                <a href="{{ route('tenant.contacts.edit', $contact) }}" class="btn-secondary">Edit</a>
            @endcan
            @can('delete', $contact)
                <form method="POST" action="{{ route('tenant.contacts.destroy', $contact) }}" data-confirm="Delete {{ $contact->name }}?">
                    @csrf
                    @method('DELETE')
                    <button class="btn-danger">Delete</button>
                </form>
            @endcan
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="card card-body h-fit">
            <dl class="space-y-4 text-sm">
                @foreach (['Email' => $contact->email, 'Phone' => $contact->phone, 'Company' => $contact->company] as $label => $value)
                    <div>
                        <dt class="text-gray-500">{{ $label }}</dt>
                        <dd class="mt-0.5 font-medium text-gray-900">
                            @if ($label === 'Email' && $value)
                                <a href="mailto:{{ $value }}" class="link">{{ $value }}</a>
                            @else
                                {{ $value ?: '—' }}
                            @endif
                        </dd>
                    </div>
                @endforeach
                <div>
                    <dt class="text-gray-500">Tags</dt>
                    <dd class="mt-1 flex flex-wrap gap-1">
                        @forelse ($contact->tags as $tag)
                            <a href="{{ route('tenant.contacts.index', ['tag' => $tag->id]) }}" class="badge bg-primary/10 text-primary">{{ $tag->name }}</a>
                        @empty
                            <span class="text-gray-400">No tags</span>
                        @endforelse
                    </dd>
                </div>
            </dl>
        </div>

        <div class="card lg:col-span-2">
            <div class="border-b border-gray-200 px-6 py-4">
                <h2 class="font-semibold text-gray-900">Notes</h2>
            </div>
            @can('create', [\App\Models\Note::class, $contact])
                <form method="POST" action="{{ route('tenant.contacts.notes.store', $contact) }}" class="space-y-3 border-b border-gray-100 p-6">
                    @csrf
                    <textarea name="body" rows="3" required class="input" placeholder="Add a note...">{{ old('body') }}</textarea>
                    @error('body') <p class="error">{{ $message }}</p> @enderror
                    <div class="flex justify-end"><button class="btn-primary btn-sm">Add note</button></div>
                </form>
            @endcan
            <ul class="divide-y divide-gray-100">
                @forelse ($contact->notes as $note)
                    <li class="px-6 py-4">
                        <div class="flex items-center justify-between text-xs text-gray-500">
                            <span><strong class="text-gray-700">{{ $note->author?->name ?? 'Deleted user' }}</strong> &middot; {{ $note->created_at->diffForHumans() }}</span>
                            @can('delete', $note)
                                <form method="POST" action="{{ route('tenant.contacts.notes.destroy', [$contact, $note]) }}" data-confirm="Delete this note?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-red-600 hover:underline">Delete</button>
                                </form>
                            @endcan
                        </div>
                        <p class="mt-1 whitespace-pre-line text-sm text-gray-800">{{ $note->body }}</p>
                    </li>
                @empty
                    <li class="px-6 py-6 text-sm text-gray-500">No notes yet.</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-tenant-layout>

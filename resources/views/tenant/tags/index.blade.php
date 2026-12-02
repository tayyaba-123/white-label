<x-tenant-layout title="Tags">
    <h1 class="page-title">Tags</h1>
    <p class="mt-1 text-sm text-gray-500">Tags are shared by everyone in {{ $branding->appName }}. Counts include only contacts you can see ({{ $visibleContacts }}).</p>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <ul class="divide-y divide-gray-100">
                @forelse ($tags as $tag)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-6 py-3 text-sm">
                        @can('update', $tag)
                            <form method="POST" action="{{ route('tenant.tags.update', $tag) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PUT')
                                <input name="name" value="{{ $tag->name }}" class="input w-48" aria-label="Tag name" required>
                                <button class="btn-secondary btn-sm">Rename</button>
                            </form>
                        @else
                            <span class="badge bg-primary/10 text-primary">{{ $tag->name }}</span>
                        @endcan
                        <div class="flex items-center gap-3">
                            <a href="{{ route('tenant.contacts.index', ['tag' => $tag->id]) }}" class="link">{{ $tag->contacts_count }} {{ Str::plural('contact', $tag->contacts_count) }}</a>
                            @can('delete', $tag)
                                <form method="POST" action="{{ route('tenant.tags.destroy', $tag) }}" data-confirm="Delete the tag {{ $tag->name }}? Contacts are kept.">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-xs text-red-600 hover:underline">Delete</button>
                                </form>
                            @endcan
                        </div>
                    </li>
                @empty
                    <li class="px-6 py-6 text-sm text-gray-500">No tags yet.</li>
                @endforelse
            </ul>
        </div>

        @can('create', \App\Models\Tag::class)
            <form method="POST" action="{{ route('tenant.tags.store') }}" class="card card-body h-fit space-y-4">
                @csrf
                <h2 class="font-semibold text-gray-900">New tag</h2>
                <div>
                    <label for="name" class="label">Name</label>
                    <input id="name" name="name" value="{{ old('name') }}" required maxlength="50" class="input">
                    @error('name') <p class="error">{{ $message }}</p> @enderror
                </div>
                <button class="btn-primary w-full">Create tag</button>
            </form>
        @endcan
    </div>
</x-tenant-layout>

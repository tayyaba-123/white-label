<x-central-layout title="Delete {{ $tenant->name }}">
    <a href="{{ route('central.tenants.show', $tenant) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Back to {{ $tenant->name }}</a>

    <div class="card mt-4 max-w-xl border-t-4 border-red-500">
        <div class="card-body space-y-4">
            <h1 class="text-xl font-bold text-gray-900">Delete {{ $tenant->name }}?</h1>
            <p class="text-sm text-gray-600">This permanently deletes:</p>
            <ul class="list-inside list-disc text-sm text-gray-600">
                <li>the tenant's database (all users, contacts, notes and imports)</li>
                <li>{{ $tenant->domains->count() }} domain(s): {{ $tenant->domains->pluck('domain')->join(', ') }}</li>
                <li>its branding, links and uploaded files</li>
            </ul>
            <p class="text-sm font-medium text-red-700">This can't be undone.</p>

            <form method="POST" action="{{ route('central.tenants.destroy', $tenant) }}" class="space-y-4">
                @csrf
                @method('DELETE')
                <div>
                    <label for="confirmation" class="label">Type <code class="rounded bg-gray-100 px-1">{{ $tenant->id }}</code> to confirm</label>
                    <input id="confirmation" name="confirmation" autocomplete="off" required class="input">
                    @error('confirmation') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div class="flex justify-end gap-2">
                    <a href="{{ route('central.tenants.show', $tenant) }}" class="btn-secondary">Cancel</a>
                    <button class="btn-danger">Delete tenant permanently</button>
                </div>
            </form>
        </div>
    </div>
</x-central-layout>

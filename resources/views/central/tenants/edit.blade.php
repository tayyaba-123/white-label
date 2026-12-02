<x-central-layout title="Edit {{ $tenant->name }}">
    @include('central.tenants._header')

    <form method="POST" action="{{ route('central.tenants.update', $tenant) }}" class="card card-body max-w-xl space-y-5">
        @csrf
        @method('PUT')
        <div>
            <label for="name" class="label">Tenant name</label>
            <input id="name" name="name" value="{{ old('name', $tenant->name) }}" required class="input">
            @error('name') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">Tenant ID</label>
            <input value="{{ $tenant->id }}" disabled class="input bg-gray-50 text-gray-500">
            <p class="hint">The ID names the tenant's database and can't be changed.</p>
        </div>
        <div class="flex justify-end gap-2">
            <a href="{{ route('central.tenants.show', $tenant) }}" class="btn-secondary">Cancel</a>
            <button class="btn-primary">Save</button>
        </div>
    </form>
</x-central-layout>

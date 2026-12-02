<x-central-layout title="New tenant">
    @include('central.tenants.wizard._layout')

    <form method="POST" action="{{ route('central.tenants.wizard.store', 'details') }}" class="card card-body mt-6 max-w-2xl space-y-5">
        @csrf
        <div>
            <label for="name" class="label">Tenant name</label>
            <input id="name" name="name" value="{{ old('name', $wizard['details']['name'] ?? '') }}" required autofocus class="input" placeholder="Acme Inc.">
            @error('name') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="id" class="label">Tenant ID</label>
            <input id="id" name="id" value="{{ old('id', $wizard['details']['id'] ?? '') }}" required class="input font-mono" placeholder="acme">
            @error('id') <p class="error">{{ $message }}</p> @enderror
            <p class="hint">Lowercase letters, numbers and dashes. Used for the database name and default subdomain. Can't be changed later.</p>
        </div>
        @include('central.tenants.wizard._actions')
    </form>
</x-central-layout>

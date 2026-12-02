<x-central-layout title="New tenant">
    @include('central.tenants.wizard._layout')

    <form method="POST" action="{{ route('central.tenants.wizard.store', 'admin') }}" class="card card-body mt-6 max-w-2xl space-y-5">
        @csrf
        <p class="text-sm text-gray-600">
            This person becomes the first <strong>tenant admin</strong> of {{ $wizard['details']['name'] }} and can invite everyone else.
        </p>
        <div>
            <label for="name" class="label">Name</label>
            <input id="name" name="name" value="{{ old('name', $wizard['admin']['name'] ?? '') }}" required class="input">
            @error('name') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $wizard['admin']['email'] ?? '') }}" required class="input">
            @error('email') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="label">Password</label>
                <input id="password" name="password" type="password" required autocomplete="new-password" class="input">
                @error('password') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password_confirmation" class="label">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
            </div>
        </div>

        <div class="rounded-md bg-gray-50 p-4 text-sm text-gray-600">
            <p class="font-medium text-gray-900">Summary</p>
            <dl class="mt-2 grid grid-cols-3 gap-1">
                <dt class="text-gray-500">Tenant</dt><dd class="col-span-2">{{ $wizard['details']['name'] }} ({{ $wizard['details']['id'] }})</dd>
                <dt class="text-gray-500">Domains</dt><dd class="col-span-2">{{ implode(', ', $wizard['domains']['domains']) }}</dd>
                <dt class="text-gray-500">Primary</dt><dd class="col-span-2">{{ $wizard['domains']['primary'] }}</dd>
                @isset($wizard['branding'])
                    <dt class="text-gray-500">App name</dt><dd class="col-span-2">{{ $wizard['branding']['app_name'] }}</dd>
                @endisset
            </dl>
        </div>
        @include('central.tenants.wizard._actions')
    </form>
</x-central-layout>

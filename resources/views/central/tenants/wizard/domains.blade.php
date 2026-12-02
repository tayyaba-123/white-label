<x-central-layout title="New tenant">
    @include('central.tenants.wizard._layout')

    <form method="POST" action="{{ route('central.tenants.wizard.store', 'domains') }}" class="card card-body mt-6 max-w-2xl space-y-5">
        @csrf
        <div>
            <label for="subdomain" class="label">Subdomain</label>
            <div class="flex rounded-md shadow-sm">
                <input id="subdomain" name="subdomain" required
                       value="{{ old('subdomain', $wizard['domains']['subdomain'] ?? $wizard['details']['id']) }}"
                       class="input rounded-r-none font-mono">
                <span class="inline-flex items-center rounded-r-md border border-l-0 border-gray-300 bg-gray-50 px-3 text-sm text-gray-500">
                    .{{ config('tenancy.tenant_base_domain') }}
                </span>
            </div>
            @error('subdomain') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="custom_domains" class="label">Custom domains <span class="font-normal text-gray-400">(optional)</span></label>
            <textarea id="custom_domains" name="custom_domains" rows="3" class="input font-mono"
                      placeholder="app.{{ $wizard['details']['id'] }}.test">{{ old('custom_domains', $wizard['domains']['custom_domains'] ?? '') }}</textarea>
            <p class="hint">One per line, e.g. <code>app.{{ $wizard['details']['id'] }}.test</code>. Point their DNS at the platform.</p>
        </div>
        <div>
            <label for="primary_domain" class="label">Primary domain <span class="font-normal text-gray-400">(optional)</span></label>
            <input id="primary_domain" name="primary_domain" value="{{ old('primary_domain', $wizard['domains']['primary'] ?? '') }}" class="input font-mono"
                   placeholder="Defaults to the subdomain">
            @error('primary') <p class="error">{{ $message }}</p> @enderror
        </div>
        @include('central.tenants.wizard._actions')
    </form>
</x-central-layout>

<x-central-layout title="{{ $tenant->name }} domains">
    @include('central.tenants._header')

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="border-b border-gray-200 px-6 py-4">
                <h2 class="font-semibold text-gray-900">Domains</h2>
                <p class="text-sm text-gray-500">The primary domain is used for links and impersonation. A tenant always keeps at least one domain.</p>
            </div>
            <ul class="divide-y divide-gray-100">
                @foreach ($tenant->sortedDomains() as $domain)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-6 py-3 text-sm">
                        <div class="flex items-center gap-2">
                            <a href="{{ \App\Support\TenantUrl::forDomain($domain, '/login') }}" target="_blank" class="font-medium text-gray-900 hover:underline">{{ $domain->domain }}</a>
                            @if ($domain->is_primary)
                                <span class="badge bg-primary/10 text-primary">Primary</span>
                            @endif
                            @if (str_ends_with($domain->domain, '.'.$baseDomain))
                                <span class="badge bg-gray-100 text-gray-600">Subdomain</span>
                            @else
                                <span class="badge bg-gray-100 text-gray-600">Custom</span>
                            @endif
                        </div>
                        @can('manageDomains', $tenant)
                            <div class="flex items-center gap-2">
                                @unless ($domain->is_primary)
                                    <form method="POST" action="{{ route('central.tenants.domains.primary', [$tenant, $domain]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn-secondary btn-sm">Make primary</button>
                                    </form>
                                    <form method="POST" action="{{ route('central.tenants.domains.destroy', [$tenant, $domain]) }}"
                                          data-confirm="Remove {{ $domain->domain }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn-secondary btn-sm text-red-600" @disabled($tenant->domains->count() <= 1)>Remove</button>
                                    </form>
                                @endunless
                            </div>
                        @endcan
                    </li>
                @endforeach
            </ul>
        </div>

        @can('manageDomains', $tenant)
            <form method="POST" action="{{ route('central.tenants.domains.store', $tenant) }}" class="card card-body h-fit space-y-4">
                @csrf
                <h2 class="font-semibold text-gray-900">Add a domain</h2>
                <div>
                    <label for="domain" class="label">Domain</label>
                    <input id="domain" name="domain" value="{{ old('domain') }}" required class="input" placeholder="crm.{{ $tenant->id }}.test">
                    @error('domain') <p class="error">{{ $message }}</p> @enderror
                    <p class="hint">A subdomain like <code>{{ $tenant->id }}2.{{ $baseDomain }}</code> or a custom domain like <code>app.{{ $tenant->id }}.test</code>.</p>
                </div>
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="is_primary" value="1" class="rounded border-gray-300 text-primary focus:ring-primary">
                    Make this the primary domain
                </label>
                <button class="btn-primary w-full">Add domain</button>
            </form>
        @endcan
    </div>
</x-central-layout>

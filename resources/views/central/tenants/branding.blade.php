<x-central-layout title="{{ $tenant->name }} branding">
    @include('central.tenants._header')

    @php($canEdit = auth()->user()->can('update', $tenant))

    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('central.tenants.branding.update', $tenant) }}" enctype="multipart/form-data" class="card card-body space-y-6 lg:col-span-2">
            @csrf
            @method('PUT')
            <div>
                <h2 class="font-semibold text-gray-900">White-label settings</h2>
                <p class="text-sm text-gray-500">Applied everywhere {{ $tenant->name }}'s pages render, including its login page.</p>
            </div>

            @include('central.tenants._branding-fields', [
                'values' => $branding->only(['app_name', 'primary_color', 'accent_color', 'support_email']),
                'placeholderName' => $tenant->name,
                'logoUrl' => $resolved->logoUrl,
                'faviconUrl' => $resolved->faviconUrl,
                'disabled' => ! $canEdit,
            ])

            @if ($canEdit)
                <div class="flex justify-end border-t border-gray-100 pt-5">
                    <button class="btn-primary">Save branding</button>
                </div>
            @else
                <p class="rounded-md bg-gray-50 p-3 text-sm text-gray-500">Support can view branding but only super admins can change it.</p>
            @endif
        </form>

        <div class="space-y-4">
            <h2 class="text-sm font-semibold text-gray-900">Live preview</h2>
            <div class="card overflow-hidden" style="{{ $resolved->cssVariables() }}">
                <div class="flex items-center gap-2 border-b border-gray-100 px-4 py-3">
                    @if ($resolved->logoUrl)
                        <img src="{{ $resolved->logoUrl }}" alt="" class="h-6 w-auto">
                    @else
                        <span class="flex h-6 w-6 items-center justify-center rounded bg-primary text-xs font-bold text-white">{{ mb_substr($resolved->appName, 0, 1) }}</span>
                    @endif
                    <span class="text-sm font-semibold">{{ $resolved->appName }}</span>
                </div>
                <div class="space-y-3 p-4">
                    <div class="rounded-md bg-primary/10 px-3 py-2 text-sm font-medium text-primary">Active menu item</div>
                    <div class="flex gap-2">
                        <span class="btn-primary btn-sm">Primary</span>
                        <span class="btn-accent btn-sm">Accent</span>
                    </div>
                    @if ($resolved->supportEmail)
                        <p class="text-xs text-gray-500">Support: {{ $resolved->supportEmail }}</p>
                    @endif
                </div>
            </div>
            <p class="text-xs text-gray-500">Settings are cached per tenant; saving clears that tenant's cache immediately.</p>
        </div>
    </div>
</x-central-layout>

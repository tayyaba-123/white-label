<x-central-layout title="New tenant">
    @include('central.tenants.wizard._layout')

    <form method="POST" action="{{ route('central.tenants.wizard.store', 'branding') }}" enctype="multipart/form-data" class="card card-body mt-6 max-w-2xl space-y-5">
        @csrf
        <p class="text-sm text-gray-600">You can change all of this later. Sidebar and footer links can be added once the tenant exists.</p>
        @include('central.tenants._branding-fields', [
            'values' => array_merge(
                ['primary_color' => \App\Models\Branding::DEFAULT_PRIMARY, 'accent_color' => \App\Models\Branding::DEFAULT_ACCENT, 'app_name' => $wizard['details']['name']],
                $wizard['branding'] ?? [],
            ),
            'placeholderName' => $wizard['details']['name'],
            'logoUrl' => \App\Support\BrandingRepository::publicUrl($wizard['branding']['logo_path'] ?? null),
            'faviconUrl' => \App\Support\BrandingRepository::publicUrl($wizard['branding']['favicon_path'] ?? null),
        ])
        @include('central.tenants.wizard._actions')
    </form>
</x-central-layout>

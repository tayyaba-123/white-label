<?php

namespace App\Support;

use App\Enums\LinkLocation;
use App\Models\Branding;
use App\Models\Tenant;
use App\Models\TenantLink;
use Illuminate\Support\Facades\Cache;

/**
 * Loads a tenant's white-label settings from the central database and caches
 * them per tenant. The cache entry is cleared whenever the tenant, its
 * branding or its links are saved (see the model `booted()` hooks).
 */
class BrandingRepository
{
    public const TTL = 86400;

    public static function cacheKey(string $tenantId): string
    {
        return "tenant:{$tenantId}:branding";
    }

    public static function forget(string $tenantId): void
    {
        Cache::forget(static::cacheKey($tenantId));
    }

    public function for(Tenant|string $tenant): BrandingData
    {
        $tenantId = $tenant instanceof Tenant ? $tenant->getTenantKey() : $tenant;

        $data = Cache::remember(static::cacheKey($tenantId), static::TTL, fn () => $this->load($tenantId));

        return BrandingData::fromArray($data);
    }

    public function current(): ?BrandingData
    {
        return tenancy()->initialized ? $this->for(tenant()) : null;
    }

    protected function load(string $tenantId): array
    {
        $tenant = Tenant::findOrFail($tenantId);
        $branding = Branding::find($tenantId) ?? new Branding;
        $links = TenantLink::where('tenant_id', $tenantId)->orderBy('position')->orderBy('id')->get();

        return (new BrandingData(
            tenantId: $tenantId,
            appName: $branding->app_name ?: $tenant->name,
            logoUrl: static::publicUrl($branding->logo_path),
            faviconUrl: static::publicUrl($branding->favicon_path),
            primaryColor: $branding->primary_color ?: Branding::DEFAULT_PRIMARY,
            accentColor: $branding->accent_color ?: Branding::DEFAULT_ACCENT,
            supportEmail: $branding->support_email,
            sidebarLinks: $links->where('location', LinkLocation::Sidebar)->map(fn (TenantLink $link) => [
                'label' => $link->label,
                'url' => $link->url,
                'icon' => $link->icon,
                'external' => $link->isExternal(),
            ])->values()->all(),
            footerLinks: $links->where('location', LinkLocation::Footer)->map(fn (TenantLink $link) => [
                'label' => $link->label,
                'url' => $link->url,
                'external' => $link->isExternal(),
            ])->values()->all(),
        ))->toArray();
    }

    /**
     * Host-relative URL so the asset works on every tenant domain and port.
     */
    public static function publicUrl(?string $path): ?string
    {
        return $path ? '/storage/'.ltrim($path, '/') : null;
    }
}

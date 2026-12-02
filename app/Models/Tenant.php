<?php

namespace App\Models;

use App\Enums\TenantStatus;
use App\Support\BrandingRepository;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

/**
 * @property string $id
 * @property string $name
 * @property TenantStatus $status
 * @property Carbon|null $suspended_at
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;

    protected $casts = [
        'status' => TenantStatus::class,
        'suspended_at' => 'datetime',
    ];

    public static function getCustomColumns(): array
    {
        return ['id', 'name', 'status', 'suspended_at', 'created_at', 'updated_at'];
    }

    protected static function booted(): void
    {
        // The tenant name is the default app name, so it is part of the branding cache.
        static::saved(fn (Tenant $tenant) => BrandingRepository::forget($tenant->getTenantKey()));
        static::deleted(fn (Tenant $tenant) => BrandingRepository::forget($tenant->getTenantKey()));
    }

    public function branding(): HasOne
    {
        return $this->hasOne(Branding::class, 'tenant_id');
    }

    public function links(): HasMany
    {
        return $this->hasMany(TenantLink::class, 'tenant_id')->orderBy('position')->orderBy('id');
    }

    /**
     * Domains with the primary one first.
     *
     * @return Collection<int, Domain>
     */
    public function sortedDomains()
    {
        return $this->domains->sortBy([['is_primary', 'desc'], ['domain', 'asc']])->values();
    }

    public function primaryDomain(): ?Domain
    {
        return $this->domains->firstWhere('is_primary', true) ?? $this->domains->first();
    }

    public function isSuspended(): bool
    {
        return $this->status === TenantStatus::Suspended;
    }
}

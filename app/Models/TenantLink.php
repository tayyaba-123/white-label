<?php

namespace App\Models;

use App\Enums\LinkLocation;
use App\Support\BrandingRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A custom sidebar or footer link shown on a tenant's pages.
 *
 * @property int $id
 * @property string $tenant_id
 * @property LinkLocation $location
 * @property string $label
 * @property string $url
 * @property string|null $icon
 * @property int $position
 */
class TenantLink extends Model
{
    use CentralConnection;

    public const ICONS = [
        'link', 'home', 'book', 'document', 'chart', 'calendar', 'chat', 'question', 'globe', 'star', 'mail', 'phone', 'cog', 'briefcase',
    ];

    protected $fillable = ['tenant_id', 'location', 'label', 'url', 'icon', 'position'];

    protected function casts(): array
    {
        return [
            'location' => LinkLocation::class,
            'position' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn (TenantLink $link) => BrandingRepository::forget($link->tenant_id));
        static::deleted(fn (TenantLink $link) => BrandingRepository::forget($link->tenant_id));
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function isExternal(): bool
    {
        return (bool) preg_match('#^https?://#i', $this->url);
    }
}

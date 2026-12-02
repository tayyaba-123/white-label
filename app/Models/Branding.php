<?php

namespace App\Models;

use App\Support\BrandingRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * @property string $tenant_id
 * @property string|null $app_name
 * @property string|null $logo_path
 * @property string|null $favicon_path
 * @property string|null $primary_color
 * @property string|null $accent_color
 * @property string|null $support_email
 */
class Branding extends Model
{
    use CentralConnection;

    public const DEFAULT_PRIMARY = '#4F46E5';

    public const DEFAULT_ACCENT = '#0EA5E9';

    protected $table = 'tenant_brandings';

    protected $primaryKey = 'tenant_id';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['tenant_id', 'app_name', 'logo_path', 'favicon_path', 'primary_color', 'accent_color', 'support_email'];

    protected static function booted(): void
    {
        static::saved(fn (Branding $branding) => BrandingRepository::forget($branding->tenant_id));
        static::deleted(fn (Branding $branding) => BrandingRepository::forget($branding->tenant_id));
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}

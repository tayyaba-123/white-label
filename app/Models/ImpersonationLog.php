<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Stancl\Tenancy\Database\Concerns\CentralConnection;
use Stancl\Tenancy\Features\UserImpersonation;

/**
 * @property int $id
 * @property string $context central|tenant
 * @property string $tenant_id
 * @property string $impersonator_type central_admin|tenant_user
 * @property int $impersonator_id
 * @property string $impersonator_name
 * @property string $impersonator_email
 * @property string|null $impersonator_role
 * @property int $impersonated_user_id
 * @property string $impersonated_name
 * @property string $impersonated_email
 * @property string|null $impersonated_role
 * @property string|null $token_hash
 * @property string|null $return_url
 * @property Carbon|null $started_at
 * @property Carbon|null $ended_at
 * @property string|null $end_reason
 */
class ImpersonationLog extends Model
{
    use CentralConnection;

    public const CONTEXT_CENTRAL = 'central';

    public const CONTEXT_TENANT = 'tenant';

    protected $guarded = ['id'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public function scopeForTenant(Builder $query, string $tenantId): Builder
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function status(): string
    {
        return match (true) {
            $this->ended_at !== null => 'ended',
            $this->started_at !== null => 'active',
            $this->created_at?->lt(now()->subSeconds(UserImpersonation::$ttl)) => 'expired',
            default => 'link issued',
        };
    }

    public function duration(): ?string
    {
        if (! $this->started_at) {
            return null;
        }

        return $this->started_at->diffForHumans($this->ended_at ?? now(), ['syntax' => CarbonInterface::DIFF_ABSOLUTE, 'parts' => 2]);
    }
}

<?php

namespace App\Support;

use Illuminate\Contracts\Session\Session;

/**
 * Binds a tenant login to the tenant it was created on.
 *
 * Sessions are already separated per host (host-only cookies), but tenant
 * user IDs overlap between tenant databases (every tenant has a user #1),
 * so we also stamp the tenant id into the session and reject a session
 * that was created for a different tenant.
 */
class TenantSession
{
    public const KEY = 'auth_tenant_id';

    public static function bind(Session $session, string $tenantId): void
    {
        $session->put(self::KEY, $tenantId);
    }

    public static function belongsTo(Session $session, string $tenantId): bool
    {
        return $session->get(self::KEY) === $tenantId;
    }

    public static function forget(Session $session): void
    {
        $session->forget(self::KEY);
    }
}

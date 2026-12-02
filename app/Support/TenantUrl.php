<?php

namespace App\Support;

use App\Models\Domain;
use App\Models\Tenant;

/**
 * Builds absolute URLs to a tenant's domains from the central app, keeping the
 * current scheme and port (useful with `php artisan serve` on :8000).
 */
class TenantUrl
{
    public static function to(Tenant $tenant, string $path = '/'): string
    {
        return static::forDomain(static::preferredDomain($tenant), $path);
    }

    public static function forDomain(Domain|string $domain, string $path = '/'): string
    {
        $host = $domain instanceof Domain ? $domain->domain : $domain;
        $request = request();
        $port = $request->getPort();
        $portSuffix = in_array($port, [80, 443, null], true) ? '' : ':'.$port;

        return $request->getScheme().'://'.$host.$portSuffix.'/'.ltrim($path, '/');
    }

    /**
     * The primary domain, unless another domain lives under the host the
     * central admin is currently using (e.g. acme.localhost when on localhost).
     */
    public static function preferredDomain(Tenant $tenant): string
    {
        $currentHost = request()->getHost();
        $primary = $tenant->primaryDomain()?->domain;

        if ($primary && str_ends_with($primary, '.'.$currentHost)) {
            return $primary;
        }

        $sameBase = $tenant->domains->first(fn (Domain $domain) => str_ends_with($domain->domain, '.'.$currentHost));

        return $sameBase?->domain ?? $primary;
    }
}

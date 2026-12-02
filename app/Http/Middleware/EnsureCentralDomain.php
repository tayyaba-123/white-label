<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Central admin routes are only reachable on the central domains.
 */
class EnsureCentralDomain
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->getHost(), config('tenancy.central_domains'), true)) {
            abort(404);
        }

        // Long-running processes (tests, Octane, queue workers) may still have
        // a tenant initialized from a previous request.
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        return $next($request);
    }
}

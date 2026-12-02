<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * A suspended tenant's domains only show a "suspended" page and nobody can
 * log in (existing sessions are ended).
 */
class EnsureTenantIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = tenant();

        if ($tenant && $tenant->isSuspended()) {
            if (Auth::guard('web')->check()) {
                Auth::guard('web')->logout();
                $request->session()->forget('impersonation');
            }

            return response()->view('tenant.suspended', ['tenant' => $tenant], 403);
        }

        return $next($request);
    }
}

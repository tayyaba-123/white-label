<?php

namespace App\Http\Middleware;

use App\Support\TenantSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only users of the *current* tenant (the "web" guard) may pass. A central
 * session, or a session created on another tenant, is never accepted here.
 */
class AuthenticateTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');

        if ($guard->check() && ! TenantSession::belongsTo($request->session(), tenant()->getTenantKey())) {
            $guard->logout();
            $request->session()->forget('impersonation');
        }

        if (! $guard->check()) {
            return $request->expectsJson()
                ? abort(401)
                : redirect()->guest(route('tenant.login'));
        }

        Auth::shouldUse('web');

        return $next($request);
    }
}

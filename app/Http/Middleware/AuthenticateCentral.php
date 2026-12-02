<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only central admins (the "central" guard) may pass. A tenant session is
 * never accepted here.
 */
class AuthenticateCentral
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::guard('central')->check()) {
            return $request->expectsJson()
                ? abort(401)
                : redirect()->guest(route('central.login'));
        }

        Auth::shouldUse('central');

        return $next($request);
    }
}

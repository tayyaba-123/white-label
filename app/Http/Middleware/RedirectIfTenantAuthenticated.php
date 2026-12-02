<?php

namespace App\Http\Middleware;

use App\Support\TenantSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfTenantAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('web')->check()
            && TenantSession::belongsTo($request->session(), tenant()->getTenantKey())) {
            return redirect()->route('tenant.dashboard');
        }

        return $next($request);
    }
}

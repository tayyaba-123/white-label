<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfCentralAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('central')->check()) {
            return redirect()->route('central.dashboard');
        }

        return $next($request);
    }
}

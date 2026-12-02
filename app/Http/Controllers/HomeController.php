<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "/" is shared by every host: send central domains to the admin area and
 * tenant domains to the tenant dashboard.
 */
class HomeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        if (in_array($request->getHost(), config('tenancy.central_domains'), true)) {
            return redirect()->route('central.dashboard');
        }

        return redirect()->route('tenant.dashboard');
    }
}

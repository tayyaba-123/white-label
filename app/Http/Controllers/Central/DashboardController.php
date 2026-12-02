<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('central.dashboard', [
            'tenantCount' => Tenant::count(),
            'recentTenants' => Tenant::with('domains')->latest()->limit(5)->get(),
        ]);
    }
}

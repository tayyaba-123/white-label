<?php

namespace App\Http\Controllers\Central;

use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Models\Domain;
use App\Models\ImpersonationLog;
use App\Models\Tenant;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('central.dashboard', [
            'stats' => [
                'Tenants' => Tenant::count(),
                'Active' => Tenant::where('status', TenantStatus::Active)->count(),
                'Suspended' => Tenant::where('status', TenantStatus::Suspended)->count(),
                'Domains' => Domain::count(),
                'Active impersonations' => ImpersonationLog::whereNotNull('started_at')->whereNull('ended_at')->count(),
            ],
            'recentTenants' => Tenant::with('domains')->latest()->limit(5)->get(),
            'recentImpersonations' => ImpersonationLog::with('tenant')->latest('id')->limit(5)->get(),
        ]);
    }
}

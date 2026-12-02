<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ImpersonationLog;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewTenantLog', ImpersonationLog::class);

        return view('tenant.audit.index', [
            'logs' => ImpersonationLog::forTenant(tenant()->getTenantKey())->latest('id')->paginate(25),
        ]);
    }
}

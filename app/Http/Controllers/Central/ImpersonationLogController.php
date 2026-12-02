<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\ImpersonationLog;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ImpersonationLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', ImpersonationLog::class);

        $filters = $request->validate([
            'tenant' => ['nullable', 'string', 'max:30'],
            'context' => ['nullable', Rule::in([ImpersonationLog::CONTEXT_CENTRAL, ImpersonationLog::CONTEXT_TENANT])],
            'active' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        return view('central.impersonation-logs.index', [
            'logs' => $this->query($filters)->paginate(25)->withQueryString(),
            'tenants' => Tenant::orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    public function tenant(Tenant $tenant): View
    {
        $this->authorize('view', $tenant);
        $this->authorize('viewAny', ImpersonationLog::class);

        return view('central.tenants.audit', [
            'tenant' => $tenant,
            'logs' => $this->query(['tenant' => $tenant->getTenantKey()])->paginate(25),
        ]);
    }

    protected function query(array $filters): Builder
    {
        $search = $filters['search'] ?? null;

        return ImpersonationLog::query()
            ->with('tenant')
            ->when($filters['tenant'] ?? null, fn (Builder $q, $tenant) => $q->where('tenant_id', $tenant))
            ->when($filters['context'] ?? null, fn (Builder $q, $context) => $q->where('context', $context))
            ->when($filters['active'] ?? false, fn (Builder $q) => $q->whereNotNull('started_at')->whereNull('ended_at'))
            ->when($search, fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('impersonator_name', 'like', "%{$search}%")
                ->orWhere('impersonator_email', 'like', "%{$search}%")
                ->orWhere('impersonated_name', 'like', "%{$search}%")
                ->orWhere('impersonated_email', 'like', "%{$search}%")))
            ->latest('id');
    }
}

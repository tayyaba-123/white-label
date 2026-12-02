<?php

namespace App\Http\Controllers\Central;

use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\TenantProvisioner;
use App\Services\TenantStats;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function index(Request $request, TenantStats $stats): View
    {
        $this->authorize('viewAny', Tenant::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(TenantStatus::class)],
            'sort' => ['nullable', Rule::in(['newest', 'oldest', 'name'])],
        ]);

        $search = $filters['search'] ?? null;

        $tenants = Tenant::query()
            ->with('domains')
            ->when($search, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('id', 'like', "%{$search}%")
                        ->orWhereHas('domains', fn (Builder $q) => $q->where('domain', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when(
                $filters['sort'] ?? 'newest',
                fn (Builder $query, string $sort) => match ($sort) {
                    'oldest' => $query->oldest(),
                    'name' => $query->orderBy('name'),
                    default => $query->latest(),
                },
            )
            ->paginate(10)
            ->withQueryString();

        return view('central.tenants.index', [
            'tenants' => $tenants,
            'userCounts' => $stats->userCounts($tenants),
            'filters' => $filters,
        ]);
    }

    public function show(Tenant $tenant, TenantStats $stats): View
    {
        $this->authorize('view', $tenant);

        $tenant->load('domains');

        return view('central.tenants.show', [
            'tenant' => $tenant,
            'userCount' => $stats->userCount($tenant),
        ]);
    }

    public function edit(Tenant $tenant): View
    {
        $this->authorize('update', $tenant);

        return view('central.tenants.edit', ['tenant' => $tenant]);
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $this->authorize('update', $tenant);

        $tenant->update($request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]));

        return redirect()->route('central.tenants.show', $tenant)->with('status', 'Tenant details updated.');
    }

    public function suspend(Tenant $tenant): RedirectResponse
    {
        $this->authorize('suspend', $tenant);

        $tenant->update(['status' => TenantStatus::Suspended, 'suspended_at' => now()]);

        return back()->with('status', "{$tenant->name} is now suspended. Its users can no longer log in.");
    }

    public function reactivate(Tenant $tenant): RedirectResponse
    {
        $this->authorize('reactivate', $tenant);

        $tenant->update(['status' => TenantStatus::Active, 'suspended_at' => null]);

        return back()->with('status', "{$tenant->name} has been reactivated.");
    }

    public function confirmDelete(Tenant $tenant): View
    {
        $this->authorize('delete', $tenant);

        return view('central.tenants.delete', ['tenant' => $tenant->load('domains')]);
    }

    public function destroy(Request $request, Tenant $tenant, TenantProvisioner $provisioner): RedirectResponse
    {
        $this->authorize('delete', $tenant);

        $request->validate([
            'confirmation' => ['required', 'string', Rule::in([$tenant->getTenantKey()])],
        ], [
            'confirmation.in' => 'Type the tenant ID exactly to confirm the deletion.',
        ]);

        $name = $tenant->name;
        $provisioner->delete($tenant);

        return redirect()->route('central.tenants.index')
            ->with('status', "Tenant \"{$name}\" and its database were deleted.");
    }
}

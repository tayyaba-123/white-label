<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Domain;
use App\Models\Tenant;
use App\Support\Domains;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DomainController extends Controller
{
    public function index(Tenant $tenant): View
    {
        $this->authorize('view', $tenant);

        return view('central.tenants.domains', [
            'tenant' => $tenant->load('domains'),
            'baseDomain' => config('tenancy.tenant_base_domain'),
        ]);
    }

    public function store(Request $request, Tenant $tenant): RedirectResponse
    {
        $this->authorize('manageDomains', $tenant);

        $request->merge(['domain' => Domains::normalize($request->input('domain'))]);

        $data = $request->validate([
            'domain' => Domains::rules(),
            'is_primary' => ['nullable', 'boolean'],
        ], [
            'domain.unique' => 'This domain is already in use.',
        ]);

        DB::connection($tenant->getConnectionName())->transaction(function () use ($tenant, $data) {
            $domain = $tenant->domains()->create(['domain' => $data['domain'], 'is_primary' => false]);

            if (! empty($data['is_primary'])) {
                $this->makePrimary($tenant, $domain);
            }
        });

        return back()->with('status', "Domain {$data['domain']} added.");
    }

    public function primary(Tenant $tenant, Domain $domain): RedirectResponse
    {
        $this->authorize('manageDomains', $tenant);

        $this->makePrimary($tenant, $domain);

        return back()->with('status', "{$domain->domain} is now the primary domain.");
    }

    public function destroy(Tenant $tenant, Domain $domain): RedirectResponse
    {
        $this->authorize('manageDomains', $tenant);

        if ($tenant->domains()->count() <= 1) {
            return back()->with('error', "You can't remove a tenant's last domain.");
        }

        if ($domain->is_primary) {
            return back()->with('error', 'Make another domain primary before removing this one.');
        }

        $domain->delete();

        return back()->with('status', "Domain {$domain->domain} removed.");
    }

    protected function makePrimary(Tenant $tenant, Domain $domain): void
    {
        DB::connection($tenant->getConnectionName())->transaction(function () use ($tenant, $domain) {
            $tenant->domains()->whereKeyNot($domain->getKey())->update(['is_primary' => false]);
            $domain->update(['is_primary' => true]);
        });
    }
}

<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Branding;
use App\Models\Tenant;
use App\Services\BrandingManager;
use App\Support\BrandingRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BrandingController extends Controller
{
    public function edit(Tenant $tenant, BrandingRepository $repository): View
    {
        $this->authorize('view', $tenant);

        return view('central.tenants.branding', [
            'tenant' => $tenant,
            'branding' => Branding::find($tenant->getTenantKey()) ?? new Branding([
                'primary_color' => Branding::DEFAULT_PRIMARY,
                'accent_color' => Branding::DEFAULT_ACCENT,
            ]),
            'resolved' => $repository->for($tenant),
        ]);
    }

    public function update(Request $request, Tenant $tenant, BrandingManager $manager): RedirectResponse
    {
        $this->authorize('update', $tenant);

        $data = $request->validate(BrandingManager::rules(), BrandingManager::messages());

        $manager->update(
            $tenant,
            $data,
            $request->file('logo'),
            $request->file('favicon'),
            $request->boolean('remove_logo'),
            $request->boolean('remove_favicon'),
        );

        return back()->with('status', 'Branding saved. It is live on all of the tenant\'s domains.');
    }
}

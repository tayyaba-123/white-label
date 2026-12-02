<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Impersonation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The central team's view of a tenant's users, with "log in as".
 */
class TenantUserController extends Controller
{
    public function index(Request $request, Tenant $tenant): View
    {
        $this->authorize('view', $tenant);

        $search = $request->string('search')->trim()->value();

        $users = $tenant->run(fn () => User::query()
            ->when($search, fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->orderByRaw("case when role = 'admin' then 0 else 1 end")
            ->orderBy('name')
            ->get()
            // Plain objects: the models' "tenant" connection is gone once run() returns.
            ->map(fn (User $user) => (object) [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'created_at' => $user->created_at,
            ]));

        return view('central.tenants.users', [
            'tenant' => $tenant,
            'users' => $users,
            'search' => $search,
        ]);
    }

    public function impersonate(Request $request, Tenant $tenant, int $user, Impersonation $impersonation): RedirectResponse
    {
        $this->authorize('impersonate', $tenant);

        $target = $tenant->run(fn () => User::find($user));
        abort_unless($target, 404);

        $url = $impersonation->issueCentralLink(
            $request->user(),
            $tenant,
            $target,
            route('central.tenants.users.index', $tenant),
        );

        return redirect()->away($url);
    }
}

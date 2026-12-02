<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ImpersonationLog;
use App\Models\User;
use App\Services\Impersonation;
use App\Support\TenantSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    /**
     * Entry point of a central "log in as" link (stancl impersonation token).
     */
    public function consume(string $token, Impersonation $impersonation): RedirectResponse
    {
        return $impersonation->consumeCentralToken($token);
    }

    /**
     * A tenant admin logs in as one of their own users.
     */
    public function start(Request $request, User $user, Impersonation $impersonation): RedirectResponse
    {
        $this->authorize('impersonate', $user);

        $impersonation->startInTenant($request->user(), $user, route('tenant.users.index'));

        return redirect()->route('tenant.dashboard')->with('status', "You are now logged in as {$user->name}.");
    }

    /**
     * The banner's Stop button: go back to where the impersonation started.
     */
    public function stop(Request $request, Impersonation $impersonation): RedirectResponse
    {
        $state = $impersonation->stop();

        if (! $state) {
            return redirect()->route('tenant.dashboard');
        }

        if ($state['context'] === ImpersonationLog::CONTEXT_CENTRAL) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // The central session lives on the central domain and is untouched.
            return redirect()->away($state['return_url']);
        }

        Auth::guard('web')->loginUsingId($state['impersonator_id']);
        $request->session()->regenerate();
        TenantSession::bind($request->session(), tenant()->getTenantKey());

        return redirect($state['return_url']);
    }
}

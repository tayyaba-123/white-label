<?php

namespace App\Services;

use App\Models\CentralAdmin;
use App\Models\ImpersonationLog;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantSession;
use App\Support\TenantUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Stancl\Tenancy\Database\Models\ImpersonationToken;
use Stancl\Tenancy\Features\UserImpersonation;

/**
 * "Log in as" for both flows:
 *
 *  - central -> tenant: uses stancl/tenancy's built-in impersonation
 *    (short-lived, single-use token consumed on the tenant's domain)
 *  - inside a tenant: a tenant admin switches to one of their users
 *
 * The active impersonation lives in the tenant session under SESSION_KEY and
 * every impersonation is written to the central audit log.
 */
class Impersonation
{
    public const SESSION_KEY = 'impersonation';

    public function active(): bool
    {
        return session()->has(self::SESSION_KEY);
    }

    /**
     * @return array{log_id: ?int, context: string, impersonator_id: int, impersonator_name: string, impersonated_name: string, return_url: string}|null
     */
    public function state(): ?array
    {
        return session(self::SESSION_KEY);
    }

    /**
     * Central side: create a stancl impersonation token and return the URL
     * on the tenant's domain that consumes it.
     */
    public function issueCentralLink(CentralAdmin $admin, Tenant $tenant, User $user, string $returnUrl): string
    {
        ImpersonationToken::where('created_at', '<', now()->subSeconds(UserImpersonation::$ttl))->delete();

        $token = tenancy()->impersonate($tenant, (string) $user->getKey(), TenantUrl::to($tenant, '/dashboard'), 'web');

        ImpersonationLog::create([
            'context' => ImpersonationLog::CONTEXT_CENTRAL,
            'tenant_id' => $tenant->getTenantKey(),
            'impersonator_type' => 'central_admin',
            'impersonator_id' => $admin->getKey(),
            'impersonator_name' => $admin->name,
            'impersonator_email' => $admin->email,
            'impersonator_role' => $admin->role->value,
            'impersonated_user_id' => $user->getKey(),
            'impersonated_name' => $user->name,
            'impersonated_email' => $user->email,
            'impersonated_role' => $user->role->value,
            'token_hash' => ImpersonationLog::hashToken($token->token),
            'return_url' => $returnUrl,
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 500, ''),
        ]);

        return TenantUrl::to($tenant, '/impersonate/'.$token->token);
    }

    /**
     * Tenant side: consume a central impersonation token.
     */
    public function consumeCentralToken(string $token): RedirectResponse
    {
        abort_if($this->active(), 403, 'You are already impersonating someone. Stop that session first.');

        $record = ImpersonationToken::find($token);
        abort_unless($record, 403, 'This impersonation link is invalid or has already been used.');

        // Validates tenant + TTL, logs the user in on the "web" guard and deletes the token.
        $response = UserImpersonation::makeResponse($record);

        $user = Auth::guard('web')->user();
        abort_unless($user, 404, 'That user no longer exists.');

        $log = ImpersonationLog::where('token_hash', ImpersonationLog::hashToken($token))->first();
        $log?->update(['started_at' => now()]);

        TenantSession::bind(session()->driver(), tenant()->getTenantKey());

        session()->put(self::SESSION_KEY, [
            'log_id' => $log?->getKey(),
            'context' => ImpersonationLog::CONTEXT_CENTRAL,
            'impersonator_id' => $log?->impersonator_id,
            'impersonator_name' => $log?->impersonator_name ?? 'Central admin',
            'impersonated_name' => $user->name,
            'return_url' => $log?->return_url ?? TenantUrl::to(tenant(), '/login'),
        ]);

        return $response;
    }

    /**
     * Inside a tenant: a tenant admin switches to one of their users.
     * Authorization happens in UserPolicy::impersonate().
     */
    public function startInTenant(User $impersonator, User $target, string $returnUrl): void
    {
        $log = ImpersonationLog::create([
            'context' => ImpersonationLog::CONTEXT_TENANT,
            'tenant_id' => tenant()->getTenantKey(),
            'impersonator_type' => 'tenant_user',
            'impersonator_id' => $impersonator->getKey(),
            'impersonator_name' => $impersonator->name,
            'impersonator_email' => $impersonator->email,
            'impersonator_role' => $impersonator->role->value,
            'impersonated_user_id' => $target->getKey(),
            'impersonated_name' => $target->name,
            'impersonated_email' => $target->email,
            'impersonated_role' => $target->role->value,
            'return_url' => $returnUrl,
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 500, ''),
            'started_at' => now(),
        ]);

        Auth::guard('web')->login($target);
        session()->regenerate();
        TenantSession::bind(session()->driver(), tenant()->getTenantKey());

        session()->put(self::SESSION_KEY, [
            'log_id' => $log->getKey(),
            'context' => ImpersonationLog::CONTEXT_TENANT,
            'impersonator_id' => $impersonator->getKey(),
            'impersonator_name' => $impersonator->name,
            'impersonated_name' => $target->name,
            'return_url' => $returnUrl,
        ]);
    }

    /**
     * Stop impersonating and return the saved state (where to go back to).
     */
    public function stop(string $reason = 'stopped'): ?array
    {
        $state = $this->state();

        if (! $state) {
            return null;
        }

        if ($state['log_id']) {
            ImpersonationLog::whereKey($state['log_id'])->whereNull('ended_at')->update([
                'ended_at' => now(),
                'end_reason' => $reason,
            ]);
        }

        session()->forget(self::SESSION_KEY);

        return $state;
    }
}

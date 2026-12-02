<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\BrandingManager;
use App\Services\TenantProvisioner;
use App\Support\Domains;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

/**
 * Guided tenant creation: details -> domains -> branding -> first tenant admin.
 *
 * Each step is validated and kept in the session; the tenant is only
 * provisioned once the last step is submitted.
 */
class TenantWizardController extends Controller
{
    public const SESSION_KEY = 'tenant_wizard';

    public const RESERVED_IDS = ['admin', 'api', 'app', 'assets', 'central', 'create', 'mail', 'platform', 'static', 'www'];

    /**
     * @return array<string, string>
     */
    public static function steps(): array
    {
        return [
            'details' => 'Details',
            'domains' => 'Domains',
            'branding' => 'Branding',
            'admin' => 'First tenant admin',
        ];
    }

    public function start(Request $request): RedirectResponse
    {
        $this->authorize('create', Tenant::class);

        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('central.tenants.wizard.show', 'details');
    }

    public function show(Request $request, string $step): View|RedirectResponse
    {
        $this->authorize('create', Tenant::class);

        if ($redirect = $this->guardStep($request, $step)) {
            return $redirect;
        }

        return view("central.tenants.wizard.{$step}", [
            'steps' => static::steps(),
            'current' => $step,
            'wizard' => $request->session()->get(self::SESSION_KEY, []),
        ]);
    }

    public function store(Request $request, string $step, TenantProvisioner $provisioner, BrandingManager $branding): RedirectResponse
    {
        $this->authorize('create', Tenant::class);

        if ($redirect = $this->guardStep($request, $step)) {
            return $redirect;
        }

        $data = match ($step) {
            'details' => $this->validateDetails($request),
            'domains' => $this->validateDomains($request),
            'branding' => $this->validateBranding($request, $branding),
            'admin' => $this->validateAdmin($request),
        };

        $request->session()->put(self::SESSION_KEY.'.'.$step, $data);

        $next = $this->nextStep($step);

        if ($next) {
            return redirect()->route('central.tenants.wizard.show', $next);
        }

        return $this->finish($request, $provisioner, $branding);
    }

    protected function finish(Request $request, TenantProvisioner $provisioner, BrandingManager $branding): RedirectResponse
    {
        $wizard = $request->session()->get(self::SESSION_KEY);

        try {
            $tenant = $provisioner->create(
                $wizard['details'],
                $wizard['domains']['domains'],
                $wizard['domains']['primary'],
                $wizard['admin'],
            );
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('central.tenants.wizard.show', 'details')
                ->with('error', 'The tenant could not be created: '.$e->getMessage());
        }

        $this->applyBranding($tenant, $wizard['branding'], $branding);

        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('central.tenants.show', $tenant)
            ->with('status', "Tenant \"{$tenant->name}\" was created.");
    }

    protected function applyBranding(Tenant $tenant, array $data, BrandingManager $branding): void
    {
        $branding->update($tenant, $data, $data['logo_path'] ?? null, $data['favicon_path'] ?? null);
    }

    protected function validateDetails(Request $request): array
    {
        $request->merge(['id' => strtolower(trim((string) $request->input('id')))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'id' => [
                'required', 'string', 'min:2', 'max:30',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::notIn(self::RESERVED_IDS),
                Rule::unique(Tenant::class, 'id'),
            ],
        ], [
            'id.regex' => 'The tenant ID may only contain lowercase letters, numbers and dashes.',
        ], [
            'id' => 'tenant ID',
        ]);
    }

    protected function validateDomains(Request $request): array
    {
        $request->validate([
            'subdomain' => ['required', 'string', 'max:63', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'custom_domains' => ['nullable', 'string', 'max:2000'],
            'primary_domain' => ['nullable', 'string', 'max:253'],
        ]);

        $domains = collect(preg_split('/[\s,]+/', (string) $request->input('custom_domains')))
            ->map(fn ($domain) => Domains::normalize($domain))
            ->filter()
            ->prepend(Domains::subdomain($request->input('subdomain')))
            ->values()
            ->all();

        $primary = Domains::normalize($request->input('primary_domain')) ?: $domains[0];

        Validator::make(
            ['domains' => $domains, 'primary' => $primary],
            [
                'domains' => ['required', 'array', 'max:10'],
                'domains.*' => array_merge(Domains::rules(), ['distinct']),
                'primary' => ['required', Rule::in($domains)],
            ],
            [
                'domains.*.distinct' => 'The domain ":input" is listed twice.',
                'domains.*.unique' => 'The domain ":input" is already used by another tenant.',
                'primary.in' => 'The primary domain must be one of the domains above.',
            ],
        )->validate();

        return [
            'subdomain' => $request->input('subdomain'),
            'custom_domains' => $request->input('custom_domains'),
            'domains' => $domains,
            'primary' => $primary,
        ];
    }

    protected function validateBranding(Request $request, BrandingManager $branding): array
    {
        $data = $request->validate(BrandingManager::rules(), BrandingManager::messages());
        $previous = $request->session()->get(self::SESSION_KEY.'.branding', []);

        foreach (['logo', 'favicon'] as $kind) {
            unset($data[$kind], $data["remove_{$kind}"]);

            $data["{$kind}_path"] = $request->hasFile($kind)
                ? $branding->storeTemporary($request->file($kind))
                : ($request->boolean("remove_{$kind}") ? null : ($previous["{$kind}_path"] ?? null));
        }

        return $data;
    }

    protected function validateAdmin(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        // Never keep the plain password in the session.
        $data['password'] = Hash::make($data['password']);

        return $data;
    }

    /**
     * Redirect to the first incomplete step if an earlier step was skipped.
     */
    protected function guardStep(Request $request, string $step): ?RedirectResponse
    {
        abort_unless(array_key_exists($step, static::steps()), 404);

        $wizard = $request->session()->get(self::SESSION_KEY, []);

        foreach (array_keys(static::steps()) as $key) {
            if ($key === $step) {
                return null;
            }

            if (! isset($wizard[$key])) {
                return redirect()->route('central.tenants.wizard.show', $key);
            }
        }

        return null;
    }

    protected function nextStep(string $step): ?string
    {
        $keys = array_keys(static::steps());
        $index = array_search($step, $keys, true);

        return $keys[$index + 1] ?? null;
    }
}

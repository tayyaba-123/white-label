<?php

namespace App\Http\Controllers\Central;

use App\Enums\LinkLocation;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Custom sidebar and footer links of a tenant.
 */
class TenantLinkController extends Controller
{
    public function index(Tenant $tenant): View
    {
        $this->authorize('view', $tenant);

        $links = $tenant->links()->get()->groupBy(fn (TenantLink $link) => $link->location->value);

        return view('central.tenants.links', [
            'tenant' => $tenant,
            'sidebarLinks' => $links->get(LinkLocation::Sidebar->value, collect()),
            'footerLinks' => $links->get(LinkLocation::Footer->value, collect()),
            'icons' => TenantLink::ICONS,
        ]);
    }

    public function store(Request $request, Tenant $tenant): RedirectResponse
    {
        $this->authorize('update', $tenant);

        $data = $this->validated($request);
        $data['position'] ??= (int) $tenant->links()->where('location', $data['location'])->max('position') + 1;

        $tenant->links()->create($data);

        return back()->with('status', "Link \"{$data['label']}\" added.");
    }

    public function update(Request $request, Tenant $tenant, TenantLink $link): RedirectResponse
    {
        $this->authorize('update', $tenant);

        $link->update($this->validated($request));

        return back()->with('status', "Link \"{$link->label}\" updated.");
    }

    public function move(Request $request, Tenant $tenant, TenantLink $link): RedirectResponse
    {
        $this->authorize('update', $tenant);

        $direction = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]])['direction'];

        $siblings = $tenant->links()->where('location', $link->location)->get()->values();
        $index = $siblings->search(fn (TenantLink $sibling) => $sibling->is($link));
        $swapWith = $siblings->get($direction === 'up' ? $index - 1 : $index + 1);

        if ($swapWith) {
            $ordered = $siblings->all();
            $ordered[$index] = $swapWith;
            $ordered[$direction === 'up' ? $index - 1 : $index + 1] = $link;

            DB::connection($link->getConnectionName())->transaction(function () use ($ordered) {
                foreach (array_values($ordered) as $position => $item) {
                    $item->update(['position' => $position + 1]);
                }
            });
        }

        return back();
    }

    public function destroy(Tenant $tenant, TenantLink $link): RedirectResponse
    {
        $this->authorize('update', $tenant);

        $link->delete();

        return back()->with('status', "Link \"{$link->label}\" removed.");
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'location' => ['required', Rule::enum(LinkLocation::class)],
            'label' => ['required', 'string', 'max:40'],
            // Absolute http(s) URLs, or paths on the tenant's own domain.
            'url' => ['required', 'string', 'max:2048', 'regex:#^(https?://[^\s]+|/[^\s]*|mailto:[^\s]+)$#i'],
            'icon' => ['nullable', Rule::in(TenantLink::ICONS)],
            'position' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ], [
            'url.regex' => 'Use a full URL (https://...), a path starting with / or a mailto: link.',
        ]);

        if ($data['location'] === LinkLocation::Footer->value) {
            $data['icon'] = null;
        }

        return array_filter($data, fn ($value, $key) => $key !== 'position' || $value !== null, ARRAY_FILTER_USE_BOTH);
    }
}

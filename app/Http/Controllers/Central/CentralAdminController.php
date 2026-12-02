<?php

namespace App\Http\Controllers\Central;

use App\Enums\CentralRole;
use App\Http\Controllers\Controller;
use App\Models\CentralAdmin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class CentralAdminController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', CentralAdmin::class);

        return view('central.admins.index', [
            'admins' => CentralAdmin::orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', CentralAdmin::class);

        return view('central.admins.create', ['admin' => new CentralAdmin(['role' => CentralRole::Support])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', CentralAdmin::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique(CentralAdmin::class)],
            'role' => ['required', Rule::enum(CentralRole::class)],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        CentralAdmin::create($data);

        return redirect()->route('central.admins.index')->with('status', "{$data['name']} was added to the central team.");
    }

    public function edit(CentralAdmin $admin): View
    {
        $this->authorize('update', $admin);

        return view('central.admins.edit', ['admin' => $admin]);
    }

    public function update(Request $request, CentralAdmin $admin): RedirectResponse
    {
        $this->authorize('update', $admin);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique(CentralAdmin::class)->ignore($admin)],
            'role' => ['required', Rule::enum(CentralRole::class)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        if ($request->user()->cannot('changeRole', $admin)) {
            $data['role'] = $admin->role;
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $admin->update($data);

        return redirect()->route('central.admins.index')->with('status', "{$admin->name} was updated.");
    }

    public function destroy(CentralAdmin $admin): RedirectResponse
    {
        $this->authorize('delete', $admin);

        $admin->delete();

        return redirect()->route('central.admins.index')->with('status', "{$admin->name} was removed from the central team.");
    }
}

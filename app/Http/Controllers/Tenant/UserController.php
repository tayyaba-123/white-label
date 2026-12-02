<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\TenantRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $search = $request->string('search')->trim()->value();

        $users = User::query()
            ->when($search, fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when(
                TenantRole::tryFrom((string) $request->input('role')),
                fn (Builder $query, TenantRole $role) => $query->where('role', $role),
            )
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('tenant.users.index', ['users' => $users, 'search' => $search]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('tenant.users.create', ['user' => new User(['role' => TenantRole::User])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)],
            'role' => ['required', Rule::enum(TenantRole::class)],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        User::create($data);

        return redirect()->route('tenant.users.index')->with('status', "{$data['name']} was added.");
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('tenant.users.edit', ['user' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)->ignore($user)],
            'role' => ['nullable', Rule::enum(TenantRole::class)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        $credentialsChanged = $data['email'] !== $user->email || filled($data['password'] ?? null);

        if ($credentialsChanged) {
            $this->authorize('updateCredentials', $user);
        }

        if (empty($data['role']) || $request->user()->cannot('changeRole', $user)) {
            $data['role'] = $user->role;
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('tenant.users.index')->with('status', "{$user->name} was updated.");
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $user->delete();

        return redirect()->route('tenant.users.index')->with('status', "{$user->name} was removed.");
    }
}

<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('tenant.profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        $user->update($data);

        return back()->with('status', 'Profile updated.');
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorize('updateCredentials', $user);

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)->ignore($user)],
            'current_password' => ['required', 'current_password:web'],
        ]);

        $user->update(['email' => $data['email']]);

        return back()->with('status', 'Email address updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorize('updateCredentials', $user);

        $data = $request->validate([
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user->update(['password' => $data['password']]);

        return back()->with('status', 'Password updated.');
    }
}

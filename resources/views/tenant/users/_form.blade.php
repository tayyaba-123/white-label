@csrf
@php
    $canChangeCredentials = ! $user->exists || auth()->user()->can('updateCredentials', $user);
    $canChangeRole = ! $user->exists || auth()->user()->can('changeRole', $user);
@endphp
<div>
    <label for="name" class="label">Name</label>
    <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="input">
    @error('name') <p class="error">{{ $message }}</p> @enderror
</div>
<div>
    <label for="email" class="label">Email</label>
    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="input" @readonly(! $canChangeCredentials)>
    @error('email') <p class="error">{{ $message }}</p> @enderror
</div>
<div>
    <label for="role" class="label">Role</label>
    <select id="role" name="role" class="input" @disabled(! $canChangeRole)>
        @foreach (\App\Enums\TenantRole::cases() as $role)
            <option value="{{ $role->value }}" @selected(old('role', $user->role?->value) === $role->value)>{{ $role->label() }}</option>
        @endforeach
    </select>
    @unless ($canChangeRole)
        <p class="hint">You can't change your own role.</p>
    @endunless
    @error('role') <p class="error">{{ $message }}</p> @enderror
</div>
@if ($canChangeCredentials)
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="password" class="label">Password @if ($user->exists)<span class="font-normal text-gray-400">(leave blank to keep)</span>@endif</label>
            <input id="password" name="password" type="password" autocomplete="new-password" class="input" @required(! $user->exists)>
            @error('password') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation" class="label">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="input">
        </div>
    </div>
@else
    <p class="rounded-md bg-amber-50 p-3 text-sm text-amber-800">The email and password of this account can't be changed right now.</p>
@endif
<div class="flex justify-end gap-2">
    <a href="{{ route('tenant.users.index') }}" class="btn-secondary">Cancel</a>
    <button class="btn-primary">Save</button>
</div>

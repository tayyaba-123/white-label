@csrf
<div>
    <label for="name" class="label">Name</label>
    <input id="name" name="name" value="{{ old('name', $admin->name) }}" required class="input">
    @error('name') <p class="error">{{ $message }}</p> @enderror
</div>
<div>
    <label for="email" class="label">Email</label>
    <input id="email" name="email" type="email" value="{{ old('email', $admin->email) }}" required class="input">
    @error('email') <p class="error">{{ $message }}</p> @enderror
</div>
<div>
    <label for="role" class="label">Role</label>
    @php($lockedRole = $admin->exists && auth()->user()->cannot('changeRole', $admin))
    <select id="role" name="role" class="input" @disabled($lockedRole)>
        @foreach (\App\Enums\CentralRole::cases() as $role)
            <option value="{{ $role->value }}" @selected(old('role', $admin->role?->value) === $role->value)>{{ $role->label() }}</option>
        @endforeach
    </select>
    @if ($lockedRole)
        <input type="hidden" name="role" value="{{ $admin->role->value }}">
        <p class="hint">You can't change your own role.</p>
    @endif
    @error('role') <p class="error">{{ $message }}</p> @enderror
</div>
<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="password" class="label">Password @if ($admin->exists)<span class="font-normal text-gray-400">(leave blank to keep)</span>@endif</label>
        <input id="password" name="password" type="password" autocomplete="new-password" class="input" @required(! $admin->exists)>
        @error('password') <p class="error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="password_confirmation" class="label">Confirm password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="input">
    </div>
</div>
<div class="flex justify-end gap-2">
    <a href="{{ route('central.admins.index') }}" class="btn-secondary">Cancel</a>
    <button class="btn-primary">Save</button>
</div>

<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    <div>
        <label for="email" class="label">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="input">
        @error('email') <p class="error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="password" class="label">Password</label>
        <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
        @error('password') <p class="error">{{ $message }}</p> @enderror
    </div>
    <label class="flex items-center gap-2 text-sm text-gray-600">
        <input type="checkbox" name="remember" value="1" class="rounded border-gray-300 text-primary focus:ring-primary">
        Remember me
    </label>
    <button type="submit" class="btn-primary w-full">Sign in</button>
</form>

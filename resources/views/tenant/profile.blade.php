<x-tenant-layout title="Your profile">
    <h1 class="page-title">Your profile</h1>
    <p class="mt-1 text-sm text-gray-500">{{ $user->role->label() }}</p>

    <div class="mt-6 grid max-w-4xl gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('tenant.profile.update') }}" class="card card-body space-y-4">
            @csrf
            @method('PUT')
            <h2 class="font-semibold text-gray-900">Details</h2>
            <div>
                <label for="name" class="label">Name</label>
                <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="input">
                @error('name') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div class="flex justify-end"><button class="btn-primary">Save</button></div>
        </form>

        @can('updateCredentials', $user)
            <form method="POST" action="{{ route('tenant.profile.email') }}" class="card card-body space-y-4">
                @csrf
                @method('PUT')
                <h2 class="font-semibold text-gray-900">Email address</h2>
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="input">
                    @error('email') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email_current_password" class="label">Current password</label>
                    <input id="email_current_password" name="current_password" type="password" required class="input">
                </div>
                <div class="flex justify-end"><button class="btn-primary">Update email</button></div>
            </form>

            <form method="POST" action="{{ route('tenant.profile.password') }}" class="card card-body space-y-4 lg:col-span-2">
                @csrf
                @method('PUT')
                <h2 class="font-semibold text-gray-900">Password</h2>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="current_password" class="label">Current password</label>
                        <input id="current_password" name="current_password" type="password" required class="input">
                        @error('current_password') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password" class="label">New password</label>
                        <input id="password" name="password" type="password" required autocomplete="new-password" class="input">
                        @error('password') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="label">Confirm</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
                    </div>
                </div>
                <div class="flex justify-end"><button class="btn-primary">Update password</button></div>
            </form>
        @else
            <div class="card card-body text-sm text-amber-800">
                <h2 class="font-semibold text-gray-900">Email &amp; password</h2>
                <p class="mt-2">You're impersonating this user, so their email and password can't be changed.</p>
            </div>
        @endcan
    </div>
</x-tenant-layout>

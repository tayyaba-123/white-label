<x-tenant-layout title="Edit {{ $user->name }}">
    <h1 class="page-title">Edit {{ $user->name }}</h1>
    <form method="POST" action="{{ route('tenant.users.update', $user) }}" class="card card-body mt-6 max-w-xl space-y-5">
        @method('PUT')
        @include('tenant.users._form')
    </form>
</x-tenant-layout>

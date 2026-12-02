<x-tenant-layout title="Add user">
    <h1 class="page-title">Add user</h1>
    <form method="POST" action="{{ route('tenant.users.store') }}" class="card card-body mt-6 max-w-xl space-y-5">
        @include('tenant.users._form')
    </form>
</x-tenant-layout>

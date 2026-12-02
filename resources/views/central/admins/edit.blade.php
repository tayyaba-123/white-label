<x-central-layout title="Edit {{ $admin->name }}">
    <h1 class="page-title">Edit {{ $admin->name }}</h1>
    <form method="POST" action="{{ route('central.admins.update', $admin) }}" class="card card-body mt-6 max-w-xl space-y-5">
        @method('PUT')
        @include('central.admins._form')
    </form>
</x-central-layout>

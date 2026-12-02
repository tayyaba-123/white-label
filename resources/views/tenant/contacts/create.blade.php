<x-tenant-layout title="New contact">
    <a href="{{ route('tenant.contacts.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Contacts</a>
    <h1 class="page-title mt-2">New contact</h1>
    <form method="POST" action="{{ route('tenant.contacts.store') }}" class="card card-body mt-6 max-w-2xl space-y-5">
        @include('tenant.contacts._form')
    </form>
</x-tenant-layout>

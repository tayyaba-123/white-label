<x-tenant-layout title="Edit {{ $contact->name }}">
    <a href="{{ route('tenant.contacts.show', $contact) }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; {{ $contact->name }}</a>
    <h1 class="page-title mt-2">Edit contact</h1>
    <form method="POST" action="{{ route('tenant.contacts.update', $contact) }}" class="card card-body mt-6 max-w-2xl space-y-5">
        @method('PUT')
        @include('tenant.contacts._form')
    </form>
</x-tenant-layout>

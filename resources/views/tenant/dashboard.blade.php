<x-tenant-layout title="Dashboard">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="page-title">Welcome, {{ auth()->user()->name }}</h1>
            <p class="mt-1 text-sm text-gray-500">Here's what's happening in your CRM.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('tenant.imports.index') }}" class="btn-secondary">Import CSV</a>
            <a href="{{ route('tenant.contacts.create') }}" class="btn-primary">New contact</a>
        </div>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        @foreach ($stats as $label => $value)
            <div class="card card-body">
                <p class="text-sm text-gray-500">{{ $label }}</p>
                <p class="mt-1 text-3xl font-semibold text-gray-900">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="card">
            <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                <h2 class="font-semibold text-gray-900">Recent contacts</h2>
                <a href="{{ route('tenant.contacts.index') }}" class="link text-sm">View all</a>
            </div>
            <ul class="divide-y divide-gray-100">
                @forelse ($recentContacts as $contact)
                    <li class="flex items-center justify-between px-6 py-3 text-sm">
                        <a href="{{ route('tenant.contacts.show', $contact) }}" class="font-medium text-gray-900 hover:underline">{{ $contact->name }}</a>
                        <span class="text-gray-500">{{ $contact->company }}</span>
                    </li>
                @empty
                    <li class="px-6 py-6 text-sm text-gray-500">No contacts yet.</li>
                @endforelse
            </ul>
        </div>
        <div class="card">
            <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                <h2 class="font-semibold text-gray-900">Recent imports</h2>
                <a href="{{ route('tenant.imports.index') }}" class="link text-sm">View all</a>
            </div>
            <ul class="divide-y divide-gray-100">
                @forelse ($recentImports as $import)
                    <li class="flex items-center justify-between px-6 py-3 text-sm">
                        <a href="{{ route('tenant.imports.show', $import) }}" class="font-medium text-gray-900 hover:underline">{{ $import->original_name }}</a>
                        <span class="badge {{ $import->status->badgeClasses() }}">{{ $import->status->label() }}</span>
                    </li>
                @empty
                    <li class="px-6 py-6 text-sm text-gray-500">No imports yet.</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-tenant-layout>

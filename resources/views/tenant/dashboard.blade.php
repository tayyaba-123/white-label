<x-tenant-layout title="Dashboard">
    <h1 class="page-title">Welcome, {{ auth()->user()->name }}</h1>
    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        <div class="card card-body">
            <p class="text-sm text-gray-500">Users</p>
            <p class="mt-1 text-3xl font-semibold text-gray-900">{{ $userCount }}</p>
        </div>
    </div>
</x-tenant-layout>

<x-central-layout title="{{ $tenant->name }} audit log">
    @include('central.tenants._header')

    @include('partials.impersonation-log-table', ['showTenant' => false])
</x-central-layout>

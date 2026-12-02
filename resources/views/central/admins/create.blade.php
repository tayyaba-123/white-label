<x-central-layout title="Add team member">
    <h1 class="page-title">Add team member</h1>
    <form method="POST" action="{{ route('central.admins.store') }}" class="card card-body mt-6 max-w-xl space-y-5">
        @include('central.admins._form')
    </form>
</x-central-layout>

<x-tenant-layout title="CSV imports">
    <h1 class="page-title">CSV imports</h1>
    <p class="mt-1 text-sm text-gray-500">Each row is validated; invalid rows are skipped and reported. Imports run in the background.</p>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="card overflow-x-auto lg:col-span-2">
            <table class="table">
                <thead>
                <tr><th>File</th><th>Status</th><th class="text-right">Imported</th><th class="text-right">Skipped</th><th>Uploaded</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                @forelse ($imports as $import)
                    <tr>
                        <td>
                            <a href="{{ route('tenant.imports.show', $import) }}" class="font-medium text-gray-900 hover:underline">{{ $import->original_name }}</a>
                            @if (auth()->user()->isAdmin())
                                <p class="text-xs text-gray-500">by {{ $import->user?->name ?? 'deleted user' }}</p>
                            @endif
                        </td>
                        <td><span class="badge {{ $import->status->badgeClasses() }}">{{ $import->status->label() }}</span></td>
                        <td class="text-right">{{ $import->imported_rows }}</td>
                        <td class="text-right">{{ $import->skipped_rows }}</td>
                        <td>{{ $import->created_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-10 text-center text-gray-500">No imports yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @can('create', \App\Models\ContactImport::class)
            <form method="POST" action="{{ route('tenant.imports.store') }}" enctype="multipart/form-data" class="card card-body h-fit space-y-4">
                @csrf
                <h2 class="font-semibold text-gray-900">Upload a CSV</h2>
                <div>
                    <input id="file" name="file" type="file" accept=".csv,text/csv" required
                           class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium">
                    @error('file') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div class="rounded-md bg-gray-50 p-3 text-xs text-gray-600">
                    <p>Columns: <code>name</code> (required), <code>email</code>, <code>phone</code>, <code>company</code>, <code>tags</code> (separated by <code>;</code>).</p>
                    <p class="mt-1">Imported contacts belong to you. Max 5 MB / 5,000 rows.</p>
                </div>
                <a href="{{ route('tenant.imports.template') }}" class="link text-sm">Download template</a>
                <button class="btn-primary w-full">Start import</button>
            </form>
        @endcan
    </div>
    <div class="mt-4">{{ $imports->links() }}</div>
</x-tenant-layout>

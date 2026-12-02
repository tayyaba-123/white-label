<x-tenant-layout title="Import {{ $import->original_name }}">
    @unless ($import->status->isFinished())
        {{-- Poll until the queued job has finished. --}}
        <meta http-equiv="refresh" content="3">
    @endunless

    <a href="{{ route('tenant.imports.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; CSV imports</a>
    <div class="mt-2 flex items-center gap-3">
        <h1 class="page-title">{{ $import->original_name }}</h1>
        <span class="badge {{ $import->status->badgeClasses() }}">{{ $import->status->label() }}</span>
    </div>
    <p class="mt-1 text-sm text-gray-500">
        Uploaded {{ $import->created_at->toDayDateTimeString() }}
        @if ($import->finished_at) &middot; finished {{ $import->finished_at->diffForHumans() }} @endif
    </p>

    @unless ($import->status->isFinished())
        <div class="mt-6 rounded-md bg-sky-50 p-4 text-sm text-sky-800 ring-1 ring-sky-200">
            The import is queued and runs in the background. This page refreshes automatically.
            Make sure a queue worker is running (<code>php artisan queue:work</code>).
        </div>
    @endunless

    @if ($import->failure_reason)
        <div class="mt-6 rounded-md bg-red-50 p-4 text-sm text-red-800 ring-1 ring-red-200">
            <strong>The import failed:</strong> {{ $import->failure_reason }}
        </div>
    @endif

    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        @foreach (['Rows' => $import->total_rows, 'Imported' => $import->imported_rows, 'Skipped' => $import->skipped_rows] as $label => $value)
            <div class="card card-body">
                <p class="text-sm text-gray-500">{{ $label }}</p>
                <p class="mt-1 text-3xl font-semibold text-gray-900">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    @if ($import->errors)
        <div class="card mt-6 overflow-x-auto">
            <div class="border-b border-gray-200 px-6 py-4">
                <h2 class="font-semibold text-gray-900">Skipped rows</h2>
                @if (count($import->errors) < $import->skipped_rows)
                    <p class="text-xs text-gray-500">Showing the first {{ count($import->errors) }} of {{ $import->skipped_rows }}.</p>
                @endif
            </div>
            <table class="table">
                <thead><tr><th>Row</th><th>Reason</th><th>Data</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                @foreach ($import->errors as $error)
                    <tr>
                        <td class="font-mono">{{ $error['row'] }}</td>
                        <td class="!whitespace-normal text-red-700">{{ $error['reason'] }}</td>
                        <td class="!whitespace-normal font-mono text-xs text-gray-500">{{ collect($error['data'])->filter()->map(fn ($v, $k) => "$k: $v")->join(' | ') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-tenant-layout>

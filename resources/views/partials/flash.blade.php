@if (session('status'))
    <div class="mb-6 rounded-md bg-green-50 p-4 text-sm text-green-800 ring-1 ring-green-200" role="status">
        {{ session('status') }}
    </div>
@endif

@if (session('error'))
    <div class="mb-6 rounded-md bg-red-50 p-4 text-sm text-red-800 ring-1 ring-red-200" role="alert">
        {{ session('error') }}
    </div>
@endif

@if ($errors->any() && ! ($hideErrorSummary ?? false))
    <div class="mb-6 rounded-md bg-red-50 p-4 text-sm text-red-800 ring-1 ring-red-200" role="alert">
        <p class="font-semibold">Please fix the following:</p>
        <ul class="mt-1 list-inside list-disc">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

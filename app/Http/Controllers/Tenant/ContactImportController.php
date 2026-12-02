<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\ImportStatus;
use App\Http\Controllers\Controller;
use App\Jobs\ImportContacts;
use App\Models\ContactImport;
use App\Services\ContactCsvImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactImportController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', ContactImport::class);

        $user = $request->user();

        return view('tenant.imports.index', [
            'imports' => ContactImport::query()
                ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
                ->with('user')
                ->latest()
                ->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', ContactImport::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $file = $request->file('file');

        // The "local" disk is scoped to the current tenant's storage folder.
        $path = $file->storeAs('imports', now()->format('Ymd-His').'-'.Str::random(8).'.csv', 'local');

        $import = ContactImport::create([
            'user_id' => $request->user()->id,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'path' => $path,
            'status' => ImportStatus::Pending,
        ]);

        ImportContacts::dispatch($import->id);

        return redirect()->route('tenant.imports.show', $import)
            ->with('status', 'Your file was uploaded and is being imported in the background.');
    }

    public function show(ContactImport $import): View
    {
        $this->authorize('view', $import);

        return view('tenant.imports.show', ['import' => $import]);
    }

    public function template(): StreamedResponse
    {
        $this->authorize('create', ContactImport::class);

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ContactCsvImporter::COLUMNS);
            fputcsv($out, ['Jane Doe', 'jane@example.com', '+1 555-0100', 'Example Inc', 'lead; vip']);
            fputcsv($out, ['John Smith', 'john@example.com', '', 'Smith & Co', 'partner']);
            fclose($out);
        }, 'contacts-template.csv', ['Content-Type' => 'text/csv']);
    }
}

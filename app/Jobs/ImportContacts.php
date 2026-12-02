<?php

namespace App\Jobs;

use App\Enums\ImportStatus;
use App\Models\ContactImport;
use App\Services\ContactCsvImporter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Dispatched from a tenant request; stancl's QueueTenancyBootstrapper adds
 * the tenant id to the payload and re-initializes that tenant (database and
 * storage) before handle() runs on the worker.
 */
class ImportContacts implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public int $importId) {}

    public function handle(ContactCsvImporter $importer): void
    {
        $import = ContactImport::findOrFail($this->importId);

        $import->update(['status' => ImportStatus::Processing, 'started_at' => now()]);

        try {
            $importer->import($import, Storage::disk('local')->path($import->path));

            $import->update(['status' => ImportStatus::Completed, 'finished_at' => now()]);
        } catch (Throwable $e) {
            $import->update([
                'status' => ImportStatus::Failed,
                'failure_reason' => $e->getMessage(),
                'finished_at' => now(),
            ]);

            report($e);
        }
    }

    public function failed(?Throwable $e): void
    {
        ContactImport::whereKey($this->importId)->update([
            'status' => ImportStatus::Failed,
            'failure_reason' => $e?->getMessage() ?? 'The import job failed.',
            'finished_at' => now(),
        ]);
    }
}

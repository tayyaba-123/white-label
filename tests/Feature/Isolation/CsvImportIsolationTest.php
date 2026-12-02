<?php

namespace Tests\Feature\Isolation;

use App\Enums\ImportStatus;
use App\Enums\TenantRole;
use App\Jobs\ImportContacts;
use App\Models\Contact;
use App\Models\ContactImport;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CsvImportIsolationTest extends TestCase
{
    protected Tenant $acme;

    protected Tenant $globex;

    protected User $acmeUser;

    protected User $globexUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->acme = $this->createTenant('acme');
        $this->globex = $this->createTenant('globex');
        $this->acmeUser = $this->createTenantUser($this->acme, TenantRole::User);
        $this->globexUser = $this->createTenantUser($this->globex, TenantRole::User);
    }

    public function test_uploaded_files_are_stored_in_the_tenants_own_storage(): void
    {
        $this->loginTenantUser($this->acme, $this->acmeUser);
        $this->post($this->tenantUrl($this->acme, '/imports'), [
            'file' => UploadedFile::fake()->createWithContent('a.csv', "name\nAda\n"),
        ]);

        $path = $this->acme->run(fn () => ContactImport::first()->path);

        $this->assertFileExists(storage_path("../testing_tenant_acme/app/{$path}"));
        $this->assertTrue($this->acme->run(fn () => Storage::disk('local')->exists($path)));
        $this->assertFalse($this->globex->run(fn () => Storage::disk('local')->exists($path)));
    }

    public function test_queued_imports_run_in_the_tenant_that_dispatched_them(): void
    {
        config(['queue.default' => 'database']);

        // Queue one import per tenant, then process them with a real worker
        // running in the central context.
        $acmeImport = $this->queueImport($this->acme, $this->acmeUser, "name,email\nAcme Lead,lead@acme.test\n");
        $globexImport = $this->queueImport($this->globex, $this->globexUser, "name,email\nGlobex Lead,lead@globex.test\nSecond,second@globex.test\n");

        $this->assertSame(2, DB::connection('central')->table('jobs')->count());
        $this->assertFalse(tenancy()->initialized);

        Artisan::call('queue:work', ['connection' => 'database', '--stop-when-empty' => true, '--tries' => 1]);

        $this->assertSame(0, DB::connection('central')->table('jobs')->count());
        $this->assertSame(0, DB::connection('central')->table('failed_jobs')->count());

        $this->acme->run(function () use ($acmeImport) {
            $this->assertSame(ImportStatus::Completed, ContactImport::find($acmeImport)->status);
            $this->assertSame(['Acme Lead'], Contact::pluck('name')->all());
        });

        $this->globex->run(function () use ($globexImport) {
            $this->assertSame(ImportStatus::Completed, ContactImport::find($globexImport)->status);
            $this->assertEqualsCanonicalizing(['Globex Lead', 'Second'], Contact::pluck('name')->all());
        });
    }

    protected function queueImport(Tenant $tenant, User $user, string $csv): int
    {
        return $tenant->run(function () use ($user, $csv) {
            Storage::disk('local')->put('imports/test.csv', $csv);

            $import = ContactImport::create([
                'user_id' => $user->id,
                'original_name' => 'test.csv',
                'path' => 'imports/test.csv',
                'status' => ImportStatus::Pending,
            ]);

            ImportContacts::dispatch($import->id);

            return $import->id;
        });
    }
}

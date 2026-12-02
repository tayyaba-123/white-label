<?php

namespace Tests\Feature\Tenant;

use App\Enums\ImportStatus;
use App\Enums\TenantRole;
use App\Jobs\ImportContacts;
use App\Models\Contact;
use App\Models\ContactImport;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CsvImportTest extends TestCase
{
    protected Tenant $tenant;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = $this->createTenant('acme');
        $this->user = $this->createTenantUser($this->tenant, TenantRole::User);
    }

    protected function csv(string $contents): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('contacts.csv', $contents);
    }

    public function test_upload_is_queued_as_a_job(): void
    {
        Queue::fake();
        $this->loginTenantUser($this->tenant, $this->user);

        $this->post($this->tenantUrl($this->tenant, '/imports'), ['file' => $this->csv("name,email\nAda,ada@test.dev\n")])
            ->assertRedirect();

        $import = $this->tenant->run(fn () => ContactImport::first());
        $this->assertSame(ImportStatus::Pending, $import->status);
        Queue::assertPushed(ImportContacts::class, fn (ImportContacts $job) => $job->importId === $import->id);
    }

    public function test_rows_are_validated_and_skipped_rows_are_reported(): void
    {
        $this->tenant->run(fn () => Contact::factory()->create(['user_id' => $this->user->id, 'email' => 'existing@test.dev']));
        $this->loginTenantUser($this->tenant, $this->user);

        $csv = "\xEF\xBB\xBFName,Email,Phone,Company,Tags\n"
            ."Ada Lovelace,ada@test.dev,+44 20 7946 0000,Analytical Engines,vip; math\n"
            .",nobody@test.dev,,,\n"
            ."Bad Email,not-an-email,,,\n"
            ."Dup In File,ada@test.dev,,,\n"
            ."Existing,EXISTING@test.dev,,,\n"
            ."Bad Phone,phone@test.dev,call me maybe,,\n"
            ."\n"
            ."Alan Turing,,,Bletchley,math\n";

        $this->post($this->tenantUrl($this->tenant, '/imports'), ['file' => $this->csv($csv)])->assertRedirect();

        $import = $this->tenant->run(fn () => ContactImport::first());
        $this->assertSame(ImportStatus::Completed, $import->status);
        $this->assertSame(7, $import->total_rows);
        $this->assertSame(2, $import->imported_rows);
        $this->assertSame(5, $import->skipped_rows);
        $this->assertSame([3, 4, 5, 6, 7], array_column($import->errors, 'row'));
        $this->assertStringContainsString('name field is required', $import->errors[0]['reason']);
        $this->assertStringContainsString('Duplicate email', $import->errors[2]['reason']);
        $this->assertStringContainsString('already have a contact', $import->errors[3]['reason']);

        $ada = $this->tenant->run(fn () => Contact::with('tags')->where('email', 'ada@test.dev')->first());
        $this->assertSame($this->user->id, $ada->user_id);
        $this->assertEqualsCanonicalizing(['vip', 'math'], $ada->tags->pluck('name')->all());

        $this->get($this->tenantUrl($this->tenant, "/imports/{$import->id}"))
            ->assertOk()
            ->assertSee('Skipped rows')
            ->assertSee('not-an-email');
    }

    public function test_file_without_name_column_fails_with_a_reason(): void
    {
        $this->loginTenantUser($this->tenant, $this->user);

        $this->post($this->tenantUrl($this->tenant, '/imports'), ['file' => $this->csv("email\nada@test.dev\n")]);

        $import = $this->tenant->run(fn () => ContactImport::first());
        $this->assertSame(ImportStatus::Failed, $import->status);
        $this->assertStringContainsString('"name" column', $import->failure_reason);
    }

    public function test_non_csv_uploads_are_rejected(): void
    {
        $this->loginTenantUser($this->tenant, $this->user);

        $this->post($this->tenantUrl($this->tenant, '/imports'), ['file' => UploadedFile::fake()->image('photo.png')])
            ->assertSessionHasErrors('file');
    }

    public function test_users_only_see_their_own_imports(): void
    {
        $other = $this->createTenantUser($this->tenant, TenantRole::User);
        $import = $this->tenant->run(fn () => ContactImport::create([
            'user_id' => $other->id, 'original_name' => 'theirs.csv', 'path' => 'imports/x.csv', 'status' => ImportStatus::Completed,
        ]));

        $this->loginTenantUser($this->tenant, $this->user);

        $this->get($this->tenantUrl($this->tenant, '/imports'))->assertOk()->assertDontSee('theirs.csv');
        $this->get($this->tenantUrl($this->tenant, "/imports/{$import->id}"))->assertForbidden();
    }
}

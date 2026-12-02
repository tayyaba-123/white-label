<?php

namespace Tests\Feature;

use App\Enums\CentralRole;
use App\Models\Branding;
use App\Models\CentralAdmin;
use App\Models\Contact;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeederTest extends TestCase
{
    public function test_demo_data_is_seeded_and_usable(): void
    {
        Storage::fake('public');

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(CentralRole::SuperAdmin, CentralAdmin::where('email', 'superadmin@platform.test')->sole()->role);
        $this->assertSame(CentralRole::Support, CentralAdmin::where('email', 'support@platform.test')->sole()->role);

        $this->assertEqualsCanonicalizing(['acme', 'globex'], Tenant::pluck('id')->all());

        foreach (Tenant::all() as $tenant) {
            $this->assertCount(3, $tenant->domains);
            $this->assertSame("{$tenant->id}.platform.test", $tenant->primaryDomain()->domain);

            $branding = Branding::find($tenant->id);
            $this->assertNotNull($branding->app_name);
            Storage::disk('public')->assertExists([$branding->logo_path, $branding->favicon_path]);
            $this->assertTrue($tenant->links()->exists());

            $tenant->run(function () {
                $this->assertSame(1, User::where('role', 'admin')->count());
                $this->assertGreaterThanOrEqual(2, User::where('role', 'user')->count());
                $this->assertGreaterThan(5, Contact::count());
            });
        }

        $this->loginCentral(CentralAdmin::where('email', 'superadmin@platform.test')->sole());
        $acme = Tenant::find('acme');
        $admin = $acme->run(fn () => User::where('email', 'admin@acme.test')->sole());
        $this->loginTenantUser($acme, $admin);
        $this->get($this->tenantUrl($acme, '/dashboard'))->assertOk()->assertSee('Acme CRM');
    }
}

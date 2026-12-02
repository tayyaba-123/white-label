<?php

namespace Database\Seeders;

use App\Enums\LinkLocation;
use App\Enums\TenantRole;
use App\Models\Contact;
use App\Models\Note;
use App\Models\Tag;
use App\Models\Tenant;
use App\Models\TenantLink;
use App\Models\User;
use App\Services\BrandingManager;
use App\Services\TenantProvisioner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Two fully branded demo tenants, each with an admin, users and contacts.
 * Every account uses the password "password".
 */
class DemoTenantSeeder extends Seeder
{
    public function __construct(
        protected TenantProvisioner $provisioner,
        protected BrandingManager $branding,
    ) {}

    public function run(): void
    {
        foreach ($this->tenants() as $config) {
            $this->seedTenant($config);
        }
    }

    protected function seedTenant(array $config): void
    {
        $base = config('tenancy.tenant_base_domain');

        if ($existing = Tenant::find($config['id'])) {
            $this->provisioner->delete($existing);
        }

        // Leftovers from a previous `migrate:fresh` (the central rows are gone,
        // the tenant's database file and storage folder are not).
        File::delete(database_path(config('tenancy.database.prefix').$config['id'].config('tenancy.database.suffix')));
        File::deleteDirectory(base_path('storage/'.config('tenancy.filesystem.suffix_base').$config['id']));
        Storage::disk('public')->deleteDirectory('branding/'.$config['id']);

        $primary = "{$config['id']}.{$base}";

        $tenant = $this->provisioner->create(
            ['id' => $config['id'], 'name' => $config['name']],
            [$primary, $config['custom_domain'], "{$config['id']}.localhost"],
            $primary,
            ['name' => $config['admin']['name'], 'email' => $config['admin']['email'], 'password' => 'password'],
        );

        $this->branding->update(
            $tenant,
            [
                'app_name' => $config['app_name'],
                'primary_color' => $config['primary'],
                'accent_color' => $config['accent'],
                'support_email' => $config['support_email'],
            ],
            $this->makeLogo($config, 'logo', 160),
            $this->makeLogo($config, 'favicon', 64),
        );

        foreach ($config['links'] as $location => $links) {
            foreach ($links as $position => [$label, $url, $icon]) {
                TenantLink::create([
                    'tenant_id' => $tenant->id,
                    'location' => LinkLocation::from($location),
                    'label' => $label,
                    'url' => $url,
                    'icon' => $icon,
                    'position' => $position + 1,
                ]);
            }
        }

        $tenant->run(fn () => $this->seedTenantData($config));

        $this->command?->info("Seeded tenant {$config['name']} → http://{$primary}");
    }

    protected function seedTenantData(array $config): void
    {
        $admin = User::where('email', $config['admin']['email'])->firstOrFail();

        $users = collect($config['users'])->map(fn (array $user) => User::create([
            'name' => $user['name'],
            'email' => $user['email'],
            'password' => 'password',
            'role' => TenantRole::User,
        ]));

        $owners = collect([$admin])->merge($users)->values();
        $tags = collect($config['tags'])->mapWithKeys(fn (string $name) => [$name => Tag::create(['name' => $name])]);

        foreach ($config['contacts'] as $index => [$name, $company, $contactTags, $shared]) {
            $owner = $owners[$index % $owners->count()];
            $slug = strtolower(str_replace(' ', '.', $name));

            $contact = Contact::create([
                'user_id' => $owner->id,
                'name' => $name,
                'email' => "{$slug}@".strtolower(preg_replace('/[^a-z]/i', '', $company)).'.example',
                'phone' => sprintf('+1 555-%04d', 100 + $index * 37),
                'company' => $company,
                'is_shared' => $shared,
            ]);

            $contact->tags()->sync($tags->only($contactTags)->pluck('id'));

            if ($index % 2 === 0) {
                Note::create([
                    'contact_id' => $contact->id,
                    'user_id' => $owner->id,
                    'body' => "Intro call with {$name}. Interested in a demo next week.",
                ]);
            }

            if ($index % 3 === 0) {
                Note::create([
                    'contact_id' => $contact->id,
                    'user_id' => $admin->id,
                    'body' => 'Sent pricing and follow-up email.',
                ]);
            }
        }
    }

    /**
     * Draw a simple geometric logo in the tenant's colors and put it in the
     * branding temp folder, where BrandingManager picks it up.
     */
    protected function makeLogo(array $config, string $kind, int $size): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }

        $image = imagecreatetruecolor($size, $size);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));

        [$r, $g, $b] = sscanf($config['primary'], '#%02x%02x%02x');
        [$ar, $ag, $ab] = sscanf($config['accent'], '#%02x%02x%02x');
        $primary = imagecolorallocate($image, $r, $g, $b);
        $accent = imagecolorallocatealpha($image, $ar, $ag, $ab, 30);
        $white = imagecolorallocate($image, 255, 255, 255);

        $unit = $size / 8;

        if ($config['shape'] === 'circle') {
            imagefilledellipse($image, (int) ($size / 2), (int) ($size / 2), $size - 2, $size - 2, $primary);
            imagefilledellipse($image, (int) ($unit * 5.5), (int) ($unit * 2.5), (int) ($unit * 3), (int) ($unit * 3), $accent);
            imagefilledellipse($image, (int) ($size / 2), (int) ($size / 2), (int) ($unit * 2.5), (int) ($unit * 2.5), $white);
        } else {
            imagefilledrectangle($image, 0, 0, $size - 1, $size - 1, $primary);
            imagefilledpolygon($image, [0, $size, $size, 0, $size, $size], $accent);
            imagefilledrectangle($image, (int) ($unit * 3), (int) ($unit * 3), (int) ($unit * 5), (int) ($unit * 5), $white);
        }

        $path = "branding/tmp/{$config['id']}-{$kind}.png";
        Storage::disk('public')->makeDirectory('branding/tmp');
        imagepng($image, Storage::disk('public')->path($path));
        imagedestroy($image);

        return $path;
    }

    protected function tenants(): array
    {
        return [
            [
                'id' => 'acme',
                'name' => 'Acme Corporation',
                'app_name' => 'Acme CRM',
                'custom_domain' => 'acme-crm.test',
                'primary' => '#DC2626',
                'accent' => '#F59E0B',
                'shape' => 'square',
                'support_email' => 'help@acme.test',
                'admin' => ['name' => 'Alice Admin', 'email' => 'admin@acme.test'],
                'users' => [
                    ['name' => 'Bob Builder', 'email' => 'bob@acme.test'],
                    ['name' => 'Carol Chen', 'email' => 'carol@acme.test'],
                ],
                'tags' => ['lead', 'customer', 'vip', 'partner'],
                'links' => [
                    'sidebar' => [
                        ['Knowledge base', 'https://example.com/acme/kb', 'book'],
                        ['Pipeline', '/contacts', 'chart'],
                    ],
                    'footer' => [
                        ['Privacy', 'https://example.com/acme/privacy', null],
                        ['Terms', 'https://example.com/acme/terms', null],
                        ['Contact support', 'mailto:help@acme.test', null],
                    ],
                ],
                'contacts' => [
                    ['Wile Coyote', 'Desert Traps', ['lead'], false],
                    ['Road Runner', 'Speed Inc', ['customer', 'vip'], true],
                    ['Marvin Martian', 'Mars Ventures', ['lead'], false],
                    ['Daffy Duck', 'Duck Media', ['customer'], false],
                    ['Elmer Fudd', 'Fudd Outdoors', ['partner'], true],
                    ['Porky Pig', 'Pig Pictures', ['customer'], false],
                    ['Tweety Bird', 'Cage Free', ['lead', 'vip'], false],
                    ['Sylvester Cat', 'Feline Foods', ['partner'], false],
                    ['Yosemite Sam', 'Wild West Co', ['lead'], true],
                ],
            ],
            [
                'id' => 'globex',
                'name' => 'Globex Industries',
                'app_name' => 'Globex Hub',
                'custom_domain' => 'globex-hub.test',
                'primary' => '#059669',
                'accent' => '#2563EB',
                'shape' => 'circle',
                'support_email' => 'support@globex.test',
                'admin' => ['name' => 'Hank Scorpio', 'email' => 'admin@globex.test'],
                'users' => [
                    ['name' => 'Homer Simpson', 'email' => 'homer@globex.test'],
                    ['name' => 'Frank Grimes', 'email' => 'frank@globex.test'],
                ],
                'tags' => ['prospect', 'enterprise', 'renewal'],
                'links' => [
                    'sidebar' => [
                        ['Company wiki', 'https://example.com/globex/wiki', 'globe'],
                        ['Support portal', 'mailto:support@globex.test', 'chat'],
                    ],
                    'footer' => [
                        ['Security', 'https://example.com/globex/security', null],
                        ['Status', 'https://example.com/globex/status', null],
                    ],
                ],
                'contacts' => [
                    ['Lisa Simpson', 'Springfield Elementary', ['prospect'], false],
                    ['Montgomery Burns', 'Springfield Nuclear', ['enterprise', 'renewal'], true],
                    ['Ned Flanders', 'Leftorium', ['prospect'], false],
                    ['Moe Szyslak', 'Moes Tavern', ['renewal'], false],
                    ['Apu Nahasapeemapetilon', 'Kwik-E-Mart', ['enterprise'], true],
                    ['Edna Krabappel', 'Springfield Elementary', ['prospect'], false],
                    ['Kent Brockman', 'Channel 6', ['enterprise'], false],
                ],
            ],
        ];
    }
}

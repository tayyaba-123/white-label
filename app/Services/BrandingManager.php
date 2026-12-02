<?php

namespace App\Services;

use App\Models\Branding;
use App\Models\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Saves white-label settings and their uploaded assets (central "public" disk).
 */
class BrandingManager
{
    public static function rules(): array
    {
        return [
            'app_name' => ['nullable', 'string', 'max:60'],
            'primary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'support_email' => ['nullable', 'email', 'max:255'],
            // SVG is excluded on purpose: it can carry scripts and is served from tenant origins.
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,gif', 'max:1024'],
            'favicon' => ['nullable', 'file', 'mimes:png,ico', 'max:512'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_favicon' => ['nullable', 'boolean'],
        ];
    }

    public static function messages(): array
    {
        return [
            'primary_color.regex' => 'Colors must be hex values like #4F46E5.',
            'accent_color.regex' => 'Colors must be hex values like #4F46E5.',
        ];
    }

    /**
     * @param  array{app_name?: ?string, primary_color: string, accent_color: string, support_email?: ?string}  $data
     * @param  UploadedFile|string|null  $logo  an upload, or a path on the public disk (wizard temp file)
     */
    public function update(
        Tenant $tenant,
        array $data,
        UploadedFile|string|null $logo = null,
        UploadedFile|string|null $favicon = null,
        bool $removeLogo = false,
        bool $removeFavicon = false,
    ): Branding {
        $branding = Branding::firstOrNew(['tenant_id' => $tenant->getTenantKey()]);

        $branding->fill([
            'app_name' => $data['app_name'] ?? null,
            'primary_color' => strtoupper($data['primary_color']),
            'accent_color' => strtoupper($data['accent_color']),
            'support_email' => $data['support_email'] ?? null,
        ]);

        foreach (['logo' => [$logo, $removeLogo], 'favicon' => [$favicon, $removeFavicon]] as $kind => [$file, $remove]) {
            $column = "{$kind}_path";

            if (is_string($file) && ! Storage::disk('public')->exists($file)) {
                $file = null;
            }

            if ($file || $remove) {
                $this->deleteFile($branding->{$column});
                $branding->{$column} = null;
            }

            if ($file) {
                $branding->{$column} = $this->storeFile($tenant, $kind, $file);
            }
        }

        $branding->save();

        return $branding;
    }

    /**
     * Temporary storage for uploads made during the tenant creation wizard.
     */
    public function storeTemporary(UploadedFile $file): string
    {
        return $file->storeAs('branding/tmp', Str::random(24).'.'.$file->guessExtension(), 'public');
    }

    public function deleteAll(Tenant $tenant): void
    {
        Storage::disk('public')->deleteDirectory('branding/'.$tenant->getTenantKey());
    }

    protected function storeFile(Tenant $tenant, string $kind, UploadedFile|string $file): string
    {
        $directory = 'branding/'.$tenant->getTenantKey();
        $disk = Storage::disk('public');

        if (is_string($file)) {
            $target = $directory.'/'.$kind.'-'.Str::random(8).'.'.pathinfo($file, PATHINFO_EXTENSION);
            $disk->move($file, $target);

            return $target;
        }

        return $file->storeAs($directory, $kind.'-'.Str::random(8).'.'.$file->guessExtension(), 'public');
    }

    protected function deleteFile(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}

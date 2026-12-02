<?php

namespace App\Support;

use App\Models\Branding;

/**
 * Resolved white-label settings for one tenant (plain data, safe to cache).
 */
final class BrandingData
{
    /**
     * @param  list<array{label: string, url: string, icon: string|null, external: bool}>  $sidebarLinks
     * @param  list<array{label: string, url: string, external: bool}>  $footerLinks
     */
    public function __construct(
        public readonly string $tenantId,
        public readonly string $appName,
        public readonly ?string $logoUrl,
        public readonly ?string $faviconUrl,
        public readonly string $primaryColor,
        public readonly string $accentColor,
        public readonly ?string $supportEmail,
        public readonly array $sidebarLinks = [],
        public readonly array $footerLinks = [],
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(...$data);
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /**
     * CSS custom properties consumed by the Tailwind theme (see tailwind.config.js).
     */
    public function cssVariables(): string
    {
        return sprintf(
            '--brand-primary: %s; --brand-accent: %s;',
            self::hexToRgb($this->primaryColor, Branding::DEFAULT_PRIMARY),
            self::hexToRgb($this->accentColor, Branding::DEFAULT_ACCENT),
        );
    }

    public static function hexToRgb(string $hex, string $fallback): string
    {
        if (! preg_match('/^#([0-9a-f]{6})$/i', $hex, $matches)) {
            return self::hexToRgb($fallback, '#000000');
        }

        [$r, $g, $b] = sscanf($matches[1], '%02x%02x%02x');

        return "{$r} {$g} {$b}";
    }
}

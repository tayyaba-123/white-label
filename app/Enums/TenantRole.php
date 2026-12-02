<?php

namespace App\Enums;

enum TenantRole: string
{
    case Admin = 'admin';
    case User = 'user';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Tenant admin',
            self::User => 'Tenant user',
        };
    }

    /**
     * Privilege rank used to prevent impersonating someone with more power.
     */
    public function rank(): int
    {
        return match ($this) {
            self::Admin => 20,
            self::User => 10,
        };
    }
}

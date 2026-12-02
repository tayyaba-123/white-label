<?php

namespace App\Models;

use Stancl\Tenancy\Database\Models\Domain as BaseDomain;

/**
 * @property int $id
 * @property string $domain
 * @property string $tenant_id
 * @property bool $is_primary
 */
class Domain extends BaseDomain
{
    protected $casts = [
        'is_primary' => 'boolean',
    ];
}

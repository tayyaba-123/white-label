<?php

namespace App\Support;

use App\Models\Domain;
use App\Rules\DomainName;
use Illuminate\Validation\Rule;

class Domains
{
    /**
     * Lowercase and strip scheme, path and port from user input.
     */
    public static function normalize(?string $value): string
    {
        $value = strtolower(trim((string) $value));
        $value = preg_replace('#^[a-z]+://#', '', $value);

        return rtrim(explode(':', explode('/', $value)[0])[0], '.');
    }

    public static function subdomain(string $label): string
    {
        return static::normalize($label).'.'.config('tenancy.tenant_base_domain');
    }

    /**
     * Validation rules for a single domain that must be free.
     */
    public static function rules(): array
    {
        return [
            'required',
            'string',
            'max:253',
            new DomainName,
            Rule::unique(Domain::class, 'domain'),
        ];
    }
}

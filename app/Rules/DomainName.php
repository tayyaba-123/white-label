<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A valid, fully qualified host name (e.g. acme.platform.test or app.acme.test)
 * that is not one of the central domains.
 */
class DomainName implements ValidationRule
{
    public const PATTERN = '/^(?=.{1,253}$)(?:(?!-)[a-z0-9-]{1,63}(?<!-)\.)+[a-z][a-z0-9-]{0,62}(?<!-)$/';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match(self::PATTERN, $value)) {
            $fail("\"{$this->display($value)}\" is not a valid domain name (e.g. app.acme.test).");

            return;
        }

        if (in_array($value, config('tenancy.central_domains'), true)) {
            $fail("\"{$value}\" is reserved for the central admin.");
        }
    }

    private function display(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}

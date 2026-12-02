<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Ulid Rule - Cost: 15
 *
 * @api
 */
class Ulid extends AbstractStringPatternRule
{
    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be a valid ULID.";
    }

    #[\Override]
    protected function pattern(): string
    {
        return '/^[0-7][0-9A-HJKMNP-TV-Z]{25}$/D';
    }
}

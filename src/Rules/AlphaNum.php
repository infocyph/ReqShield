<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * AlphaNum Rule - Cost: 15
 * Validates that a value contains only alphanumeric characters.
 *
 * @api
 */
class AlphaNum extends AbstractStringPatternRule
{
    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} may only contain letters and numbers.";
    }

    #[\Override]
    protected function pattern(): string
    {
        return '/^[a-zA-Z0-9]+$/D';
    }
}

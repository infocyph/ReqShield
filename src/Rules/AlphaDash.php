<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * AlphaDash Rule - Cost: 15
 * Validates that a value contains only alphanumeric characters, dashes, and
 * underscores.
 *
 * @api
 */
class AlphaDash extends AbstractStringPatternRule
{
    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} may only contain letters, numbers, dashes, and underscores.";
    }

    #[\Override]
    protected function pattern(): string
    {
        return '/^[a-zA-Z0-9_-]+$/D';
    }
}

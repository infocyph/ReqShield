<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Email Rule - Cost: 10
 * Validates that a value is a valid email address.
 *
 * @api
 */
class Email extends AbstractFilterVarRule
{
    #[\Override]
    public function cost(): int
    {
        return 10;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be a valid email address.";
    }

    #[\Override]
    protected function filterType(): int
    {
        return FILTER_VALIDATE_EMAIL;
    }
}

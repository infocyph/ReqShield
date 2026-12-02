<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Uppercase Rule - Cost: 5
 * String must be uppercase
 *
 * @api
 */
class Uppercase extends AbstractCaseTransformRule
{
    #[\Override]
    public function cost(): int
    {
        return 5;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be uppercase.";
    }

    #[\Override]
    protected function transform(string $value): string
    {
        return mb_strtoupper($value);
    }
}

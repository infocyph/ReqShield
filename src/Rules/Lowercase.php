<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Lowercase Rule - Cost: 5
 * String must be lowercase
 *
 * @api
 */
class Lowercase extends AbstractCaseTransformRule
{
    #[\Override]
    public function cost(): int
    {
        return 5;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be lowercase.";
    }

    #[\Override]
    protected function transform(string $value): string
    {
        return mb_strtolower($value);
    }
}

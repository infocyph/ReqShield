<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Numeric Rule - Cost: 1
 * Validates that a value is numeric.
 *
 * @api
 */
class Numeric extends BaseRule
{
    #[\Override]
    public function cost(): int
    {
        return 1;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be a number.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return is_numeric($value);
    }
}

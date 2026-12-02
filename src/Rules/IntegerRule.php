<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Integer Rule - Cost: 1
 * Validates that a value is an integer.
 *
 * @api
 */
class IntegerRule extends BaseRule
{
    #[\Override]
    public function cost(): int
    {
        return 1;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be an integer.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return filter_var($value, FILTER_VALIDATE_INT) !== false;
    }
}

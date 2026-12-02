<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Array Rule - Cost: 1
 * Validates that a value is an array.
 *
 * @api
 */
class ArrayRule extends BaseRule
{
    #[\Override]
    public function cost(): int
    {
        return 1;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be an array.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return is_array($value);
    }
}

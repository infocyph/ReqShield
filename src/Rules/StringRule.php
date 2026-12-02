<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * String Rule - Cost: 1
 * Validates that a value is a string.
 *
 * @api
 */
class StringRule extends BaseRule
{
    #[\Override]
    public function cost(): int
    {
        return 1;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be a string.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return is_string($value);
    }
}

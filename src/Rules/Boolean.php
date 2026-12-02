<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Boolean Rule - Cost: 1
 * Validates that a value is a boolean.
 *
 * @api
 */
class Boolean extends BaseRule
{
    #[\Override]
    public function cost(): int
    {
        return 1;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be true or false.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return in_array($value, [true, false, 0, 1, '0', '1'], true);
    }
}

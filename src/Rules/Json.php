<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Json Rule - Cost: 15
 * Validates that a value is valid JSON.
 *
 * @api
 */
class Json extends BaseRule
{
    #[\Override]
    public function cost(): int
    {
        return 15;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be a valid JSON string.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return is_string($value) && json_validate($value);
    }
}

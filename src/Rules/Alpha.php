<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Alpha Rule - Cost: 15
 * Validates that a value contains only alphabetic characters.
 *
 * @api
 */
class Alpha extends BaseRule
{
    #[\Override]
    public function cost(): int
    {
        return 15;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} may only contain letters.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return is_string($value) && preg_match('/^[a-zA-Z]+$/D', $value) === 1;
    }
}

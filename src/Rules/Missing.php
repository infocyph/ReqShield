<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Missing Rule - Cost: 1
 *
 * @api
 */
class Missing extends BaseRule
{
    #[\Override]
    public function cost(): int
    {
        return 1;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must not be present.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return !array_key_exists($field, $data);
    }
}

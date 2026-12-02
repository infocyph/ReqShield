<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Filled Rule - Cost: 1
 *
 * @api
 */
class Filled extends BaseRule
{
    #[\Override]
    public function cost(): int
    {
        return 1;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be filled when present.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return !$this->isEmpty($value);
    }
}

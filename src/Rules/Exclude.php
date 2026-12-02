<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Exclude Rule - Cost: 1
 *
 * @api
 */
class Exclude extends BaseRule
{
    #[\Override]
    public function cost(): int
    {
        return 1;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} will be excluded from validated data.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return false; // This rule always fails and excludes the field
    }
}

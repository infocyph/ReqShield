<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Nullable Rule - Cost: 1
 * Allows null values (stops validation chain if null)
 *
 * @api
 */
class Nullable extends BaseRule
{
    #[\Override]
    public function cost(): int
    {
        return 1;
    }

    #[\Override]
    public function message(string $field): string
    {
        $this->consumeRuleContext($field);

        return '';
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        // Always passes
        return true;
    }
}

<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Bail Rule - Cost: 1
 *
 * @api
 */
class Bail extends BaseRule
{
    #[\Override]
    public function cost(): int
    {
        return 1;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} stops validation on first failure.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return true; // Always passes, used as marker for stopping validation
    }
}

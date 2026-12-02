<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Prohibited Rule - Cost: 1
 * Field must not be present
 *
 * @api
 */
class Prohibited extends BaseRule
{
    #[\Override]
    public function cost(): int
    {
        return 1;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} field is prohibited.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return $this->isEmpty($value);
    }
}

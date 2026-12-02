<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * IsList Rule - Cost: 5
 *
 * @api
 */
class IsList extends BaseRule
{
    #[\Override]
    public function cost(): int
    {
        return 5;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be a list (sequential array).";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return is_array($value) && array_is_list($value);
    }
}

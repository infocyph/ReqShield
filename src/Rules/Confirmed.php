<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Confirmed Rule - Cost: 2
 * Field must have a matching confirmation field (field_confirmation)
 *
 * @api
 */
class Confirmed extends BaseRule
{
    #[\Override]
    public function cost(): int
    {
        return 2;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} confirmation does not match.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);
        $confirmationField = $field . '_confirmation';

        return array_key_exists(
            $confirmationField,
            $data,
        ) && $value === $data[$confirmationField];
    }
}

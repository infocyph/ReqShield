<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Date Rule - Cost: 20
 * Validates that a value is a valid date.
 *
 * @api
 */
class Date extends BaseRule
{
    #[\Override]
    public function cost(): int
    {
        return 20;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} is not a valid date.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);
        if ($value instanceof \DateTimeInterface) {
            return true;
        }

        if (!is_string($value)) {
            return false;
        }

        try {
            new \DateTime($value);

            return true;
        } catch (\Exception) {
            return false;
        }
    }
}

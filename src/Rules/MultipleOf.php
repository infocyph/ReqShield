<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * MultipleOf Rule - Cost: 5
 *
 * @api
 */
class MultipleOf extends BaseRule
{
    public function __construct(protected int|float $divisor) {}

    #[\Override]
    public function cost(): int
    {
        return 5;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be a multiple of {$this->divisor}.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);
        if (!is_numeric($value)) {
            return false;
        }

        return fmod((float) $value, (float) $this->divisor) === 0.0;
    }
}

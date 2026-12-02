<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * DigitsBetween Rule - Cost: 5
 *
 * @api
 */
class DigitsBetween extends BaseRule
{
    public function __construct(protected int $min, protected int $max) {}

    #[\Override]
    public function cost(): int
    {
        return 5;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be between {$this->min} and {$this->max} digits.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);
        if ((!is_string($value) && !is_int($value)) || preg_match('/^[0-9]+$/D', (string) $value) !== 1) {
            return false;
        }
        $length = strlen((string) $value);

        return $length >= $this->min && $length <= $this->max;
    }
}

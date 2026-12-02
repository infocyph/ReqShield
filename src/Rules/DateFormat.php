<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * DateFormat Rule - Cost: 25
 * Validates that a value matches a specific date format.
 *
 * @api
 */
class DateFormat extends BaseRule
{
    public function __construct(protected string $format) {}

    #[\Override]
    public function cost(): int
    {
        return 25;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} does not match the format $this->format.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);
        if (!is_string($value) || str_contains($value, "\0")) {
            return false;
        }

        $date = \DateTime::createFromFormat($this->format, $value);

        return $date && $date->format($this->format) === $value;
    }
}

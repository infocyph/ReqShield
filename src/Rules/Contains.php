<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Contains Rule - Cost: 5
 *
 * @api
 */
class Contains extends BaseRule
{
    public function __construct(protected mixed $needle) {}

    #[\Override]
    public function cost(): int
    {
        return 5;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must contain the specified value.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);
        if (is_string($value)) {
            return str_contains($value, $this->stringifyValue($this->needle));
        }

        if (is_array($value)) {
            return in_array($this->needle, $value, true);
        }

        return false;
    }
}

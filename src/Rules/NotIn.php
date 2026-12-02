<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/** @api */
class NotIn extends BaseRule
{
    /** @param array<int, mixed> $values */
    public function __construct(protected array $values) {}

    #[\Override]
    public function cost(): int
    {
        return 5;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The selected {$field} is invalid.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return !in_array($value, $this->values, true);
    }
}

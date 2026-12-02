<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Different Rule - Cost: 2
 * Validates that a field is different from another field.
 *
 * @api
 */
class Different extends BaseRule
{
    public function __construct(protected string $otherField) {}

    #[\Override]
    public function cost(): int
    {
        return 2;
    }

    public function getOtherField(): string
    {
        return $this->otherField;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be different from $this->otherField.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return !array_key_exists(
            $this->otherField,
            $data,
        ) || $value !== $data[$this->otherField];
    }
}

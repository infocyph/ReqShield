<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

final class EnumRule extends BaseRule
{
    public function __construct(
        private readonly string $enumClass,
    ) {}

    #[\Override]
    public function cost(): int
    {
        return 20;
    }

    public function getEnumClass(): string
    {
        return $this->enumClass;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be a valid enum value.";
    }

    /** @param array<int|string,mixed> $data */
    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        if ($value === null || !enum_exists($this->enumClass)) {
            return false;
        }

        if ($value instanceof $this->enumClass) {
            return true;
        }

        if ($this->matchesBackedValue($value)) {
            return true;
        }

        if (!is_string($value)) {
            return false;
        }

        $case = $this->enumClass . '::' . $value;

        return defined($case) && constant($case) instanceof $this->enumClass;
    }

    private function matchesBackedValue(mixed $value): bool
    {
        if ((!is_int($value) && !is_string($value)) || !is_subclass_of($this->enumClass, \BackedEnum::class)) {
            return false;
        }

        try {
            return $this->enumClass::tryFrom($value) instanceof \BackedEnum;
        } catch (\TypeError) {
            return false;
        }
    }
}

<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

use Infocyph\ReqShield\Support\InputCaster;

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

        return $value !== null && is_a($this->enumClass, \UnitEnum::class, true)
            && InputCaster::tryEnum($value, $this->enumClass) !== null;
    }
}

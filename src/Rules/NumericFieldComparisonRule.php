<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

abstract class NumericFieldComparisonRule extends BaseRule
{
    public function __construct(protected string $otherField) {}

    abstract protected function compareValues(mixed $value, mixed $other): bool;

    #[\Override]
    public function cost(): int
    {
        return 3;
    }

    public function getOtherField(): string
    {
        return $this->otherField;
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);
        if (!is_numeric($value) || !is_numeric($data[$this->otherField] ?? null)) {
            return false;
        }

        return $this->compareValues($value, $data[$this->otherField]);
    }
}

<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * GreaterThan Rule - Cost: 3
 *
 * @api
 */
class GreaterThan extends NumericFieldComparisonRule
{
    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be greater than {$this->otherField}.";
    }

    #[\Override]
    protected function compareValues(mixed $value, mixed $other): bool
    {
        return $value > $other;
    }
}

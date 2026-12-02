<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * LessThan Rule - Cost: 3
 *
 * @api
 */
class LessThan extends NumericFieldComparisonRule
{
    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be less than {$this->otherField}.";
    }

    #[\Override]
    protected function compareValues(mixed $value, mixed $other): bool
    {
        return $value < $other;
    }
}

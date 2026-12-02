<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * After Rule - Cost: 25
 * Validates that a date is after another date.
 *
 * @api
 */
class After extends DateComparisonRule
{
    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be a date after {$this->date}.";
    }

    #[\Override]
    protected function compareDates(
        \DateTimeImmutable $valueDate,
        \DateTimeImmutable $referenceDate,
    ): bool {
        return $valueDate > $referenceDate;
    }
}

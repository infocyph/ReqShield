<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * DoesntStartWith Rule - Cost: 5
 *
 * @api
 */
class DoesntStartWith extends AbstractAffixValuesRule
{
    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must not start with: {$this->joinedValues()}.";
    }

    #[\Override]
    protected function matchesAffix(string $value, string $affix): bool
    {
        return !str_starts_with($value, $affix);
    }

    #[\Override]
    protected function useAnyMatch(): bool
    {
        return false;
    }
}

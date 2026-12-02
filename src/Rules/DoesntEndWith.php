<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * DoesntEndWith Rule - Cost: 5
 *
 * @api
 */
class DoesntEndWith extends AbstractAffixValuesRule
{
    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must not end with: {$this->joinedValues()}.";
    }

    #[\Override]
    protected function matchesAffix(string $value, string $affix): bool
    {
        return !str_ends_with($value, $affix);
    }

    #[\Override]
    protected function useAnyMatch(): bool
    {
        return false;
    }
}

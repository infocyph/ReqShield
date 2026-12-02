<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * StartsWith Rule - Cost: 5
 * String must start with one of the given values
 *
 * @api
 */
class StartsWith extends AbstractAffixValuesRule
{
    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must start with one of: {$this->joinedValues()}.";
    }

    #[\Override]
    protected function matchesAffix(string $value, string $affix): bool
    {
        return str_starts_with($value, $affix);
    }

    #[\Override]
    protected function useAnyMatch(): bool
    {
        return true;
    }
}

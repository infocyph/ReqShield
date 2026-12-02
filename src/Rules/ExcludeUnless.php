<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * ExcludeUnless Rule - Cost: 2
 *
 * @api
 */
class ExcludeUnless extends AbstractComparisonConditionRule
{
    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} will be excluded unless {$this->otherField} is "
            . $this->stringifyValue($this->value) . '.';
    }

    /** @param array<array-key, mixed> $data */
    #[\Override]
    protected function passesWhenConditionApplies(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return false;
    }

    #[\Override]
    protected function shouldEvaluateOnMatch(): bool
    {
        return false;
    }
}

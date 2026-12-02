<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * MissingIf Rule - Cost: 2
 *
 * @api
 */
class MissingIf extends AbstractComparisonConditionRule
{
    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must not be present when {$this->otherField} is "
            . $this->stringifyValue($this->value) . '.';
    }

    /** @param array<array-key, mixed> $data */
    #[\Override]
    protected function passesWhenConditionApplies(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return !array_key_exists($field, $data);
    }
}

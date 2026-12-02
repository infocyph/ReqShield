<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * ExcludeWithout Rule - Cost: 2
 *
 * @api
 */
class ExcludeWithout extends AbstractOtherFieldRule
{
    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} will be excluded when {$this->otherField} is not present.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return array_key_exists($this->otherField, $data); // Exclude field

    }
}

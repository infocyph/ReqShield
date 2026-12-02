<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Timezone Rule - Cost: 12
 *
 * @api
 */
class Timezone extends BaseRule
{
    /** @var array<string,bool>|null */
    protected static ?array $timezoneLookup = null;

    #[\Override]
    public function cost(): int
    {
        return 12;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be a valid timezone.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);
        if (!is_string($value)) {
            return false;
        }

        self::$timezoneLookup ??= array_fill_keys(
            \DateTimeZone::listIdentifiers(),
            true,
        );

        return isset(self::$timezoneLookup[$value]);
    }
}

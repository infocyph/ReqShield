<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Ascii Rule - Cost: 15
 *
 * @api
 */
class Ascii extends BaseRule
{
    #[\Override]
    public function cost(): int
    {
        return 15;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must only contain ASCII characters.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return is_string($value) && mb_check_encoding($value, 'ASCII');
    }
}

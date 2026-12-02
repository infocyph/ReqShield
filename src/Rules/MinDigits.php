<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * MinDigits Rule - Cost: 5
 *
 * @api
 */
class MinDigits extends AbstractDigitCountRule
{
    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be at least {$this->digits} digits.";
    }

    #[\Override]
    protected function passesForDigitCount(int $count): bool
    {
        return $count >= $this->digits;
    }
}

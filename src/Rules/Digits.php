<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Digits Rule - Cost: 5
 *
 * @api
 */
class Digits extends AbstractDigitCountRule
{
    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be {$this->digits} digits.";
    }

    #[\Override]
    protected function passesForDigitCount(int $count): bool
    {
        return $count === $this->digits;
    }
}

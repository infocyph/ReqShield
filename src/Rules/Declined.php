<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Declined Rule - Cost: 1
 * Field must be "no", "off", 0, or false
 *
 * @api
 */
class Declined extends AbstractAllowedStateRule
{
    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be declined.";
    }

    #[\Override]
    protected function allowedStates(): array
    {
        return ['no', 'off', '0', 0, false, 'false'];
    }
}

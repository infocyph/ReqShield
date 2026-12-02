<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * HexColor Rule - Cost: 15
 *
 * @api
 */
class HexColor extends AbstractStringPatternRule
{
    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be a valid hex color.";
    }

    #[\Override]
    protected function pattern(): string
    {
        return '/^#?([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/D';
    }
}

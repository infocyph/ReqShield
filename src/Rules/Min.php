<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Min Rule - Cost: 2
 * Validates minimum value/length.
 *
 * @api
 */
class Min extends AbstractSizeRule
{
    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be at least {$this->target}.";
    }

    #[\Override]
    protected function passesForSize(int|float|string $size): bool
    {
        return $size >= $this->target;
    }
}

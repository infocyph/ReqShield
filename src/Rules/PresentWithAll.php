<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * PresentWithAll Rule - Cost: 2
 *
 * @api
 */
class PresentWithAll extends AbstractPresentWithRule
{
    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be present when all of {$this->joinedFields()} are present.";
    }

    #[\Override]
    protected function requiresAllFields(): bool
    {
        return true;
    }
}

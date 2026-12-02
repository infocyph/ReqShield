<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * SafeFilename Rule - Cost: 8
 * Validates a client-supplied filename for path traversal and control characters.
 *
 * @api
 */
class SafeFilename extends AbstractTrimmedStringRule
{
    #[\Override]
    public function cost(): int
    {
        return 8;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be a safe file name.";
    }

    #[\Override]
    protected function passesNormalized(string $value): bool
    {
        return $this->isSafeFilenameString($value);
    }
}

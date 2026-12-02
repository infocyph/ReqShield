<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Path Rule - Cost: 5
 * Validates filesystem-like path strings.
 *
 * @api
 */
class Path extends AbstractTrimmedStringRule
{
    public function __construct(
        protected ?string $mode = null, // absolute|relative|null
    ) {}

    #[\Override]
    public function cost(): int
    {
        return 5;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be a valid path.";
    }

    protected function isAbsolutePath(string $path): bool
    {
        return preg_match('/^[A-Za-z]:[\/\\\\]/', $path) === 1
            || str_starts_with($path, '/')
            || str_starts_with($path, '\\\\');
    }

    #[\Override]
    protected function passesNormalized(string $value): bool
    {
        $isAbsolute = $this->isAbsolutePath($value);

        return match ($this->mode) {
            'absolute' => $isAbsolute,
            'relative' => !$isAbsolute,
            default => true,
        };
    }
}

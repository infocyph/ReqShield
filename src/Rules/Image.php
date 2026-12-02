<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Image Rule - Cost: 25
 *
 * @api
 */
class Image extends AbstractImageFileRule
{
    #[\Override]
    public function cost(): int
    {
        return 60;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must be an image.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return $this->getImageInfo($value) !== false;
    }
}

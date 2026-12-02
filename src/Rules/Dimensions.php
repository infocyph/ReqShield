<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * Dimensions Rule - Cost: 35
 *
 * @api
 */
class Dimensions extends AbstractImageFileRule
{
    public function __construct(
        protected string|int|null $minWidth = 0,
        protected string|int|null $minHeight = 0,
        protected string|int|null $maxWidth = 0,
        protected string|int|null $maxHeight = 0,
    ) {}

    #[\Override]
    public function cost(): int
    {
        return 65;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} must meet dimension requirements.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);
        $imageInfo = $this->getImageInfo($value);
        if ($imageInfo === false) {
            return false;
        }

        [$width, $height] = $imageInfo;
        if ($this->minWidth !== null && $this->minWidth !== 0 && $this->minWidth !== '' && $this->minWidth !== '0' && $width < $this->minWidth) {
            return false;
        }
        if ($this->minHeight !== null && $this->minHeight !== 0 && $this->minHeight !== '' && $this->minHeight !== '0' && $height < $this->minHeight) {
            return false;
        }
        if ($this->maxWidth !== null && $this->maxWidth !== 0 && $this->maxWidth !== '' && $this->maxWidth !== '0' && $width > $this->maxWidth) {
            return false;
        }
        if ($this->maxHeight !== null && $this->maxHeight !== 0 && $this->maxHeight !== '' && $this->maxHeight !== '0' && $height > $this->maxHeight) {
            return false;
        }

        return true;
    }
}

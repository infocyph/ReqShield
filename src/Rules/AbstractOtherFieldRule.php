<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

abstract class AbstractOtherFieldRule extends BaseRule
{
    public function __construct(protected string $otherField) {}

    #[\Override]
    public function cost(): int
    {
        return $this->ruleCost();
    }

    public function getOtherField(): string
    {
        return $this->otherField;
    }

    protected function ruleCost(): int
    {
        return 2;
    }
}

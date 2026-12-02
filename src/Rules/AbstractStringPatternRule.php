<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

abstract class AbstractStringPatternRule extends BaseRule
{
    abstract protected function pattern(): string;

    #[\Override]
    public function cost(): int
    {
        return 15;
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        if (!is_string($value)) {
            return false;
        }

        $pattern = $this->pattern();

        return $pattern !== '' && preg_match($pattern, $value) === 1;
    }
}

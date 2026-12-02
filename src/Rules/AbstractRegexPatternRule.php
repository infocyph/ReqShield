<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

abstract class AbstractRegexPatternRule extends BaseRule
{
    /**
     * @throws \InvalidArgumentException
     */
    public function __construct(protected string $pattern)
    {
        if ($this->pattern === '') {
            throw new \InvalidArgumentException('The regular expression is invalid.');
        }

        set_error_handler(static fn(): bool => true);

        try {
            $result = preg_match($this->pattern, '');
        } finally {
            restore_error_handler();
        }

        if ($result === false) {
            throw new \InvalidArgumentException('The regular expression is invalid.');
        }
    }

    abstract protected function isPatternResultValid(int|false $result): bool;

    #[\Override]
    public function cost(): int
    {
        return 20;
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);
        if (!is_string($value) && !is_numeric($value)) {
            return false;
        }

        return $this->pattern !== '' && $this->isPatternResultValid(preg_match($this->pattern, (string) $value));
    }
}

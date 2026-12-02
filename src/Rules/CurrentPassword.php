<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Rules;

/**
 * CurrentPassword Rule - Cost: 150
 *
 * @api
 */
class CurrentPassword extends BaseRule
{
    /** @var callable(mixed,string,array<int|string,mixed>):bool */
    protected $callback;

    public function __construct(callable $callback)
    {
        $this->callback = $callback;
    }

    #[\Override]
    public function cost(): int
    {
        return 150;
    }

    #[\Override]
    public function message(string $field): string
    {
        return "The {$field} does not match current password.";
    }

    #[\Override]
    public function passes(mixed $value, string $field, array $data): bool
    {
        $this->consumeRuleContext($value, $field, $data);

        return call_user_func($this->callback, $value, $field, $data);
    }
}

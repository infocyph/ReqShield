<?php

declare(strict_types=1);

namespace Infocyph\ReqShield;

use Infocyph\ReqShield\Contracts\DatabaseProvider;

if (!function_exists(__NAMESPACE__ . '\\validator')) {
    /**
     * Create a new validator instance.
     *
     * @param array<string,string|array<int,mixed>> $rules Validation rules
     * @param DatabaseProvider|null $db Optional database provider
     *
     * @example validator(['email' => 'required|email'])->validate($data);
     * @throws \Infocyph\ReqShield\Exceptions\InvalidSchemaException
     * @throws \Infocyph\ReqShield\Exceptions\DatabaseProviderRequiredException
     * @throws \Infocyph\ReqShield\Exceptions\CastException
     * @throws \InvalidArgumentException
     * @throws \RuntimeException
     */
    function validator(array $rules, ?DatabaseProvider $db = null): Validator
    {
        return Validator::make($rules, $db);
    }
}

if (!function_exists(__NAMESPACE__ . '\\validate')) {
    /**
     * Create and immediately validate data.
     *
     * This is a convenience function that creates a validator and validates in one call.
     * For more control, use validator() instead.
     *
     * @param array<string,string|array<int,mixed>> $rules Validation rules
     * @param array<string,mixed> $data Data to validate
     * @param DatabaseProvider|null $db Optional database provider
     *
     * @throws \Infocyph\ReqShield\Exceptions\ValidationException
     *
     * @example
     * $result = validate(['email' => 'required|email'], $_POST);
     * if ($result->passes()) { ... }
     * @throws \Infocyph\ReqShield\Exceptions\InvalidSchemaException
     * @throws \Infocyph\ReqShield\Exceptions\DatabaseProviderRequiredException
     * @throws \Infocyph\ReqShield\Exceptions\InputLimitException
     * @throws \Infocyph\Runwire\Exception\CancelledException
     * @throws \LogicException
     * @throws \Throwable
     */
    function validate(
        array $rules,
        array $data,
        ?DatabaseProvider $db = null,
    ): mixed {
        return Validator::make($rules, $db)->validate($data);
    }
}

if (!function_exists(__NAMESPACE__ . '\\sanitize')) {
    /**
     * Sanitize a value using specified sanitizers.
     *
     * @param mixed $value Value to sanitize
     * @param string|array<int,string|callable> $sanitizers Sanitizer name(s)
     *
     * @return mixed Sanitized value
     *
     * @example sanitize($input, 'email'); // or sanitize($input, ['trim', 'lowercase']);
     * @throws \InvalidArgumentException
     */
    function sanitize(mixed $value, string|array $sanitizers): mixed
    {
        if (is_string($sanitizers)) {
            return Sanitizer::$sanitizers($value);
        }

        return Sanitizer::apply($value, $sanitizers);
    }
}

if (!function_exists(__NAMESPACE__ . '\\passes')) {
    /**
     * Quick validation check - returns true if validation passes.
     *
     * @param array<string,string|array<int,mixed>> $rules Validation rules
     * @param array<string,mixed> $data Data to validate
     * @param DatabaseProvider|null $db Optional database provider
     *
     * @throws \Infocyph\ReqShield\Exceptions\ValidationException
     *
     * @example if (passes(['email' => 'required|email'], $_POST)) { ... }
     * @throws \Infocyph\ReqShield\Exceptions\InvalidSchemaException
     * @throws \Infocyph\ReqShield\Exceptions\DatabaseProviderRequiredException
     * @throws \Infocyph\ReqShield\Exceptions\InputLimitException
     * @throws \Infocyph\Runwire\Exception\CancelledException
     * @throws \LogicException
     * @throws \Throwable
     */
    function passes(
        array $rules,
        array $data,
        ?DatabaseProvider $db = null,
    ): bool {
        return Validator::make($rules, $db)->validate($data)->passes();
    }
}

if (!function_exists(__NAMESPACE__ . '\\fails')) {
    /**
     * Quick validation check - returns true if validation fails.
     *
     * @param array<string,string|array<int,mixed>> $rules Validation rules
     * @param array<string,mixed> $data Data to validate
     * @param DatabaseProvider|null $db Optional database provider
     *
     * @throws \Infocyph\ReqShield\Exceptions\ValidationException
     *
     * @example if (fails(['email' => 'required|email'], $_POST)) { ... }
     * @throws \Infocyph\ReqShield\Exceptions\InvalidSchemaException
     * @throws \Infocyph\ReqShield\Exceptions\DatabaseProviderRequiredException
     * @throws \Infocyph\ReqShield\Exceptions\InputLimitException
     * @throws \Infocyph\Runwire\Exception\CancelledException
     * @throws \LogicException
     * @throws \Throwable
     */
    function fails(
        array $rules,
        array $data,
        ?DatabaseProvider $db = null,
    ): bool {
        return Validator::make($rules, $db)->validate($data)->fails();
    }
}

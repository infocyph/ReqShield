<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Support;

use Infocyph\ReqShield\Exceptions\CastException;

final class InputCaster
{
    /**
     * @throws \Infocyph\ReqShield\Exceptions\CastException
     */
    public static function toBoolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if ($value === 1 || $value === 1.0) {
            return true;
        }

        if ($value === 0 || $value === 0.0) {
            return false;
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));

            if (in_array($normalized, ['1', 'true', 'yes', 'on'], true)) {
                return true;
            }

            if (in_array($normalized, ['0', 'false', 'no', 'off', ''], true)) {
                return false;
            }
        }

        throw new CastException('Value cannot be cast to boolean.');
    }

    public static function tryBoolean(mixed $value): ?bool
    {
        try {
            return self::toBoolean($value);
        } catch (CastException) {
            return null;
        }
    }

    public static function tryDateTimeImmutable(mixed $value): ?\DateTimeImmutable
    {
        if ($value instanceof \DateTimeImmutable) {
            return $value;
        }

        if ($value instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($value);
        }

        if (!is_scalar($value) || $value === '') {
            return null;
        }

        try {
            return new \DateTimeImmutable((string) $value);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @internal
     * @template T of \UnitEnum
     * @param class-string<T> $enumClass
     * @return T|null
     */
    public static function tryEnum(mixed $value, string $enumClass): ?\UnitEnum
    {
        if ($value instanceof $enumClass) {
            return $value;
        }

        if (is_subclass_of($enumClass, \BackedEnum::class) && (is_int($value) || is_string($value))) {
            try {
                $case = $enumClass::tryFrom($value);
                if ($case instanceof $enumClass) {
                    return $case;
                }
            } catch (\TypeError) {
                // The backing type can differ from the type of a case name.
            }
        }

        if (!is_string($value)) {
            return null;
        }

        $constant = $enumClass . '::' . $value;

        return defined($constant) ? self::enumInstance(constant($constant), $enumClass) : null;
    }

    public static function tryFloat(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return is_finite((float) $value) ? (float) $value : null;
        }

        if (is_string($value) && is_numeric($value)) {
            $float = (float) $value;

            return is_finite($float) ? $float : null;
        }

        return null;
    }

    public static function tryInteger(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_float($value)) {
            return is_finite($value) && floor($value) === $value
                && $value >= (float) PHP_INT_MIN
                && $value < (float) PHP_INT_MAX + 1.0
                ? (int) $value
                : null;
        }

        if (is_string($value) && preg_match('/^[+-]?\d+$/D', $value) === 1) {
            $filtered = filter_var($value, FILTER_VALIDATE_INT);

            return $filtered === false ? null : $filtered;
        }

        return null;
    }

    /**
     * @template T of \UnitEnum
     * @param class-string<T> $enumClass
     * @return T|null
     */
    private static function enumInstance(mixed $value, string $enumClass): ?\UnitEnum
    {
        return $value instanceof $enumClass ? $value : null;
    }
}

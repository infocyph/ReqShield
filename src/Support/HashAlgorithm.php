<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Support;

final class HashAlgorithm
{
    /**
     * @var array<string,bool>
     */
    protected static array $checked = [];

    /**
     * @throws \RuntimeException
     */
    public static function require(string $algorithm): string
    {
        if (isset(self::$checked[$algorithm])) {
            return $algorithm;
        }

        if (!in_array($algorithm, hash_algos(), true)) {
            throw new \RuntimeException(
                sprintf(
                    'Hash algorithm "%s" is required but not available.',
                    $algorithm,
                ),
            );
        }

        self::$checked[$algorithm] = true;

        return $algorithm;
    }

    /**
     * Returns a byte-exact structural cache key for small inputs. Large inputs
     * use bounded, cryptographically hashed shape encoding.
     *
     * @param array<int|string,mixed> $data
     */
    public static function shapeCacheKey(array $data): string
    {
        $context = null;
        $buffer = '';
        static::updateShapeHash($context, $data, $buffer);

        if ($context === null) {
            return 'raw:' . $buffer;
        }

        if ($buffer !== '') {
            hash_update($context, $buffer);
        }

        return 'sha256:' . hash_final($context);
    }

    /** @param array<int|string,mixed> $data */
    public static function shapeSignature(array $data): string
    {
        $context = null;
        $buffer = '';
        static::updateShapeHash($context, $data, $buffer);

        if ($context === null) {
            return hash('sha256', $buffer);
        }

        if ($buffer !== '') {
            hash_update($context, $buffer);
        }

        return hash_final($context);
    }

    /** @param array<int|string,mixed> $data */
    protected static function updateShapeHash(?\HashContext &$context, array $data, string &$buffer): void
    {
        $buffer .= '{';

        foreach ($data as $key => $value) {
            $keyBytes = (string) $key;
            $buffer .= (is_int($key) ? 'i' : 's') . strlen($keyBytes) . ':' . $keyBytes;

            if (strlen($buffer) >= 8_192) {
                $context ??= hash_init('sha256');
                hash_update($context, $buffer);
                $buffer = '';
            }

            if (is_array($value)) {
                static::updateShapeHash($context, $value, $buffer);
            } else {
                $buffer .= 's;';
            }
        }

        $buffer .= '}';
    }
}

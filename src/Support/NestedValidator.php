<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Support;

use Infocyph\ReqShield\Exceptions\InputLimitException;

final class NestedValidator
{
    /**
     * @param array<int|string,mixed> $data
     * @throws \InvalidArgumentException
     * @throws InputLimitException
     */
    public static function assertNoConflictingPaths(array $data, ?int $maxDepth = null): void
    {
        $stack = [[$data, '']];
        $seen = [];

        while ($stack !== []) {
            [$current, $prefix] = array_pop($stack);

            foreach ($current as $key => $value) {
                $path = $prefix === '' ? (string) $key : $prefix . '.' . $key;
                static::rememberInputPath($seen, $path, $value, $maxDepth);
                if (is_array($value)) {
                    $stack[] = [$value, $path];
                }
            }
        }

        self::assertNoScalarAncestors($seen);
    }

    /**
     * @template TRule
     * @param array<int|string,mixed> $data
     * @param array<string,array{path:string,segments:list<string>,rule:TRule,is_wildcard:bool}> $parsedRules
     *
     * @return array<string,TRule|string|list<mixed>>
     * @throws \Infocyph\ReqShield\Exceptions\InputLimitException
     * @throws \InvalidArgumentException
     */
    public static function expandWildcards(
        array $data,
        array $parsedRules,
        int $maxExpansions = 10_000,
    ): array {
        $expanded = [];
        $remaining = $maxExpansions;

        foreach ($parsedRules as $key => $ruleData) {
            if (!$ruleData['is_wildcard']) {
                $expanded[$key] = $ruleData['rule'];

                continue;
            }

            /** @var array<string,TRule|string|list<mixed>> $generated */
            $generated = [];

            try {
                WildcardPath::expandWildcardSegments(
                    $generated,
                    $data,
                    $ruleData['segments'],
                    [],
                    $ruleData['segments'],
                    $ruleData['rule'],
                    $remaining,
                );
            } catch (InputLimitException $error) {
                throw new InputLimitException("Maximum wildcard expansion limit of {$maxExpansions} exceeded.", previous: $error);
            }

            $remaining -= count($generated);
            foreach ($generated as $field => $definition) {
                $concrete = $parsedRules[$field] ?? null;
                $expanded[$field] = $concrete !== null && !$concrete['is_wildcard']
                    ? $concrete['rule']
                    : $definition;
            }
        }

        return $expanded;
    }

    /**
     * @param array<int|string,mixed> $data
     */
    public static function extractValue(array $data, string $path): mixed
    {
        return static::findValue($data, explode('.', $path))[1];
    }

    /**
     * @param array<int|string,mixed> $data
     *
     * @return array<string,mixed>
     */
    public static function flattenData(array $data, string $prefix = ''): array
    {
        $flattened = [];

        foreach ($data as $key => $value) {
            $newKey = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

            if (is_array($value)) {
                // Keep the original key so array-level rules still work.
                $flattened[$newKey] = $value;

                if (!empty($value)) {
                    // Also flatten nested keys (including indexed arrays) for dot/wildcard rules.
                    $nested = static::flattenData($value, $newKey);
                    foreach ($nested as $nestedKey => $nestedValue) {
                        $flattened[$nestedKey] = $nestedValue;
                    }
                }

                continue;
            }

            $flattened[$newKey] = $value;
        }

        return $flattened;
    }

    /**
     * @param array<int|string,mixed> $data
     * @param array<int,string> $paths
     * @param array<string,list<string>>|null $pathSegments
     *
     * @return array<string,mixed>
     */
    public static function flattenForPaths(array $data, array $paths, ?array $pathSegments = null): array
    {
        $flattened = [];

        foreach ($paths as $path) {
            if ($path === '') {
                continue;
            }

            // Fast path for already-flattened payloads.
            if (array_key_exists($path, $data)) {
                $flattened[$path] = $data[$path];

                continue;
            }

            [$found, $value] = static::findValue($data, $pathSegments[$path] ?? explode('.', $path));
            if (!$found) {
                continue;
            }

            $flattened[$path] = $value;
        }

        return $flattened;
    }

    /**
     * @param array<int|string,mixed> $data
     */
    public static function getNestedValue(
        array $data,
        string $key,
        mixed $default = null,
    ): mixed {
        // First try direct key access (for flattened arrays)
        if (array_key_exists($key, $data)) {
            return $data[$key];
        }

        // Then try nested access (for non-flattened arrays)
        $value = static::extractValue($data, $key);

        return $value ?? $default;
    }

    /**
     * @param array<int|string,mixed> $data
     *
     * @return array<int,string>
     */
    public static function getPaths(array $data, string $prefix = ''): array
    {
        $paths = [];

        foreach ($data as $key => $value) {
            $newKey = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

            if (is_array(
                $value,
            ) && !empty($value) && static::isAssociativeArray($value)) {
                // Add all nested paths
                $nestedPaths = static::getPaths($value, $newKey);
                foreach ($nestedPaths as $path) {
                    $paths[] = $path;
                }
            } else {
                // Add this path
                $paths[] = $newKey;
            }
        }

        return $paths;
    }

    /**
     * @param array<int|string,mixed> $data
     */
    public static function has(array $data, string $path): bool
    {
        return static::findValue($data, explode('.', $path))[0];
    }

    /**
     * @template TRule
     * @param array<int|string,TRule> $rules
     *
     * @return array<string,array{path:string,segments:list<string>,rule:TRule,is_wildcard:bool}>
     */
    public static function parseRules(array $rules): array
    {
        $parsed = [];

        foreach ($rules as $key => $rule) {
            if (!is_string($key)) {
                continue;
            }

            $hasWildcard = str_contains($key, '*');
            $hasDot = str_contains($key, '.');

            $parsed[$key] = [
                'path' => $key,
                'segments' => $hasDot ? explode('.', $key) : [$key],
                'rule' => $rule,
                'is_wildcard' => $hasWildcard,
            ];
        }

        return $parsed;
    }

    /** @param array<int|string,mixed> $data */
    public static function setValue(
        array &$data,
        string $path,
        mixed $value,
    ): void {
        $segments = explode('.', $path);
        $current = &$data;

        foreach ($segments as $i => $segment) {
            $isLast = $i === count($segments) - 1;

            if ($isLast) {
                $current[$segment] = $value;
            } else {
                if (!isset($current[$segment]) || !is_array(
                    $current[$segment],
                )) {
                    $current[$segment] = [];
                }
                $current = &$current[$segment];
            }
        }
    }

    /** @param array<int|string,mixed> $data */
    public static function shapeSignature(array $data): string
    {
        return HashAlgorithm::shapeSignature($data);
    }

    /**
     * @param array<int|string,mixed> $data
     *
     * @return array<int|string,mixed>
     */
    public static function unflattenData(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            static::setValue($result, (string) $key, $value);
        }

        return $result;
    }

    /** @param array<int|string,mixed> $array */
    protected static function isAssociativeArray(array $array): bool
    {
        return !array_is_list($array);
    }

    /**
     * @param array<string,mixed> $seen
     * @throws \InvalidArgumentException
     * @throws InputLimitException
     */
    protected static function rememberInputPath(array &$seen, string $path, mixed $value, ?int $maxDepth = null): void
    {
        if ($maxDepth !== null && substr_count($path, '.') >= $maxDepth) {
            throw new InputLimitException("Maximum input depth of {$maxDepth} exceeded.");
        }

        if (array_key_exists($path, $seen) && $seen[$path] !== $value) {
            throw new \InvalidArgumentException('Conflicting dotted and nested input representations.');
        }

        $seen[$path] = $value;
    }

    /**
     * @param array<string,mixed> $seen
     * @throws \InvalidArgumentException
     */
    private static function assertNoScalarAncestors(array $seen): void
    {
        foreach (array_keys($seen) as $path) {
            $offset = 0;
            while (($offset = strpos($path, '.', $offset)) !== false) {
                $ancestor = substr($path, 0, $offset);
                if (array_key_exists($ancestor, $seen) && !is_array($seen[$ancestor])) {
                    throw new \InvalidArgumentException('Conflicting dotted and nested input representations.');
                }
                ++$offset;
            }
        }
    }

    /**
     * @param array<int|string,mixed> $data
     * @param list<string> $segments
     * @return array{0:bool,1:mixed}
     */
    private static function findValue(array $data, array $segments): array
    {
        $value = $data;

        foreach ($segments as $segment) {
            if ($segment === '*' || !is_array($value) || !array_key_exists($segment, $value)) {
                return [false, null];
            }

            $value = $value[$segment];
        }

        return [true, $value];
    }
}

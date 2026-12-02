<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Support;

final class RuleExpressionParser
{
    protected const int MAX_PARSED_RULE_CACHE = 1024;

    /** @var array<string,array{0:string,1:array<int,string>}> */
    protected static array $parseCache = [];

    /** @var array<string,array<int,string>> */
    protected static array $splitCache = [];

    public static function clearCache(): void
    {
        self::$parseCache = [];
        self::$splitCache = [];
    }

    /** @return array{0:string,1:array<int,string>} */
    public static function parse(string $rule): array
    {
        $cached = LruCache::touch(self::$parseCache, $rule);
        if (is_array($cached)) {
            return $cached;
        }

        $parts = explode(':', $rule, 2);
        $name = $parts[0];
        $rawParams = $parts[1] ?? '';

        if ($rawParams === '') {
            $parsed = [$name, []];
            self::rememberParseCache($rule, $parsed);

            return $parsed;
        }

        if (in_array($name, ['regex', 'not_regex'], true)) {
            $parsed = [$name, [$rawParams]];
            self::rememberParseCache($rule, $parsed);

            return $parsed;
        }

        $params = explode(',', $rawParams);

        if ($name !== 'unique') {
            $params = array_values(array_filter(
                $params,
                static fn(string $value): bool => $value !== '',
            ));
        }

        $parsed = [$name, $params];
        self::rememberParseCache($rule, $parsed);

        return $parsed;
    }

    /**
     * Extract the native delimited pattern body for schema exporters.
     *
     * @internal
     */
    public static function regexBody(string $pattern): ?string
    {
        $length = strlen($pattern);
        $opening = strspn($pattern, " \t\n\r\v\f");
        if ($opening >= $length || !self::isRegexDelimiter($pattern[$opening])) {
            return null;
        }

        $end = self::regexEnd($pattern, $opening, $length);

        return $end === null ? null : substr($pattern, $opening + 1, $end - $opening - 2);
    }

    /** @return array<int,string> */
    public static function splitRules(string $rules): array
    {
        $cached = LruCache::touch(self::$splitCache, $rules);
        if (is_array($cached)) {
            return $cached;
        }

        if ($rules === '') {
            return [];
        }

        $tokens = [];
        $length = strlen($rules);
        $offset = 0;

        while ($offset < $length) {
            $end = self::ruleEnd($rules, $offset, $length);
            self::appendToken($tokens, substr($rules, $offset, $end - $offset));
            $offset = $end + 1;
        }

        self::rememberSplitCache($rules, $tokens);

        return $tokens;
    }

    /** @param array<int,string> $tokens */
    protected static function appendToken(array &$tokens, string $current): void
    {
        $trimmed = trim($current);
        if ($trimmed !== '') {
            $tokens[] = $trimmed;
        }
    }

    /** @param array{0:string,1:array<int,string>} $parsed */
    protected static function rememberParseCache(string $rule, array $parsed): void
    {
        LruCache::remember(
            self::$parseCache,
            self::MAX_PARSED_RULE_CACHE,
            $rule,
            $parsed,
        );
    }

    /** @param array<int,string> $tokens */
    protected static function rememberSplitCache(string $rules, array $tokens): void
    {
        LruCache::remember(
            self::$splitCache,
            self::MAX_PARSED_RULE_CACHE,
            $rules,
            $tokens,
        );
    }

    private static function isRegexDelimiter(string $delimiter): bool
    {
        return !ctype_alnum($delimiter) && !ctype_space($delimiter)
            && $delimiter !== '\\' && $delimiter !== "\0";
    }

    private static function regexEnd(string $rules, int $opening, int $length): ?int
    {
        $open = $rules[$opening];
        $close = match ($open) {
            '{' => '}',
            '(' => ')',
            '[' => ']',
            '<' => '>',
            default => $open,
        };
        $depth = 1;

        // PHP locates delimiters before PCRE interprets character classes.
        for ($index = $opening + 1; $index < $length; ++$index) {
            $char = $rules[$index];
            if ($char === '\\') {
                ++$index;

                continue;
            }

            if ($char === $close && --$depth === 0) {
                return $index + 1;
            }

            if ($char === $open && $open !== $close) {
                ++$depth;
            }
        }

        return null;
    }

    private static function ruleEnd(string $rules, int $offset, int $length): int
    {
        $start = $offset + strspn($rules, " \t\n\r\v", $offset);
        $prefix = substr($rules, $start, 10);
        $parameter = match (true) {
            str_starts_with($prefix, 'regex:') => $start + 6,
            str_starts_with($prefix, 'not_regex:') => $start + 10,
            default => null,
        };

        if ($parameter !== null) {
            $opening = $parameter + strspn($rules, " \t\n\r\v\f", $parameter);
            if ($opening < $length && self::isRegexDelimiter($rules[$opening])) {
                $offset = self::regexEnd($rules, $opening, $length) ?? $length;
            }
        }

        $end = strpos($rules, '|', $offset);

        return $end === false ? $length : $end;
    }
}

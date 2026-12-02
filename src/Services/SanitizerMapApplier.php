<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Services;

use Infocyph\ReqShield\Support\NestedValidator;

final class SanitizerMapApplier
{
    /**
     * @param array<int|string, mixed> $data
     * @param array<string,list<callable(mixed):mixed>> $sanitizerMap
     * @param callable(mixed,list<callable(mixed):mixed>):mixed $applyPipeline
     * @param callable(string): string $wildcardPatternToRegex
     * @param (callable(array<int|string,mixed>):void)|null $assertBounds
     * @return array<int|string, mixed>
     */
    public function apply(
        array $data,
        array $sanitizerMap,
        callable $applyPipeline,
        callable $wildcardPatternToRegex,
        ?callable $assertBounds = null,
    ): array {
        if ($sanitizerMap === []) {
            return $data;
        }

        $data = $this->applyDirectFieldSanitizers(
            $data,
            $sanitizerMap,
            $applyPipeline,
        );

        return $this->applyWildcardFieldSanitizers(
            $data,
            $sanitizerMap,
            $applyPipeline,
            $wildcardPatternToRegex,
            $assertBounds,
        );
    }

    /**
     * @param array<int|string, mixed> $data
     * @param array<string,list<callable(mixed):mixed>> $sanitizerMap
     * @param callable(mixed,list<callable(mixed):mixed>):mixed $applyPipeline
     * @return array<int|string, mixed>
     */
    protected function applyDirectFieldSanitizers(
        array $data,
        array $sanitizerMap,
        callable $applyPipeline,
    ): array {
        foreach ($sanitizerMap as $field => $pipeline) {
            if (str_contains($field, '*')) {
                continue;
            }

            if ($pipeline === []) {
                continue;
            }

            $this->applyFieldSanitizer(
                $data,
                $field,
                $pipeline,
                $applyPipeline,
            );
        }

        return $data;
    }

    /**
     * @param array<int|string, mixed> $data
     * @param list<callable(mixed):mixed> $pipeline
     * @param callable(mixed,list<callable(mixed):mixed>):mixed $applyPipeline
     */
    protected function applyFieldSanitizer(
        array &$data,
        string $field,
        array $pipeline,
        callable $applyPipeline,
    ): void {
        if (str_contains($field, '.')) {
            if (array_key_exists($field, $data)) {
                $data[$field] = $applyPipeline($data[$field], $pipeline);

                return;
            }

            if (!NestedValidator::has($data, $field)) {
                return;
            }

            $current = NestedValidator::extractValue($data, $field);
            NestedValidator::setValue($data, $field, $applyPipeline($current, $pipeline));

            return;
        }

        if (!array_key_exists($field, $data)) {
            return;
        }

        $data[$field] = $applyPipeline($data[$field], $pipeline);
    }

    /**
     * @param array<int|string, mixed> $data
     * @param array<string,list<callable(mixed):mixed>> $sanitizerMap
     * @param callable(mixed,list<callable(mixed):mixed>):mixed $applyPipeline
     * @param callable(string): string $wildcardPatternToRegex
     * @param (callable(array<int|string,mixed>):void)|null $assertBounds
     * @return array<int|string, mixed>
     */
    protected function applyWildcardFieldSanitizers(
        array $data,
        array $sanitizerMap,
        callable $applyPipeline,
        callable $wildcardPatternToRegex,
        ?callable $assertBounds,
    ): array {
        if (!$this->hasWildcardSanitizers($sanitizerMap)) {
            return $data;
        }

        $data = $this->normalizeWildcardInput($data, $assertBounds);

        foreach ($sanitizerMap as $field => $pipeline) {
            if (!str_contains($field, '*')) {
                continue;
            }

            if ($pipeline === []) {
                continue;
            }

            $regex = $wildcardPatternToRegex($field);
            if ($regex === '') {
                continue;
            }

            $this->applyWildcardPipeline($data, $regex, $pipeline, $applyPipeline);
            if ($assertBounds !== null) {
                $assertBounds($data);
            }
        }

        return $data;
    }

    /** @param array<string,list<callable(mixed):mixed>> $sanitizerMap */
    protected function hasWildcardSanitizers(array $sanitizerMap): bool
    {
        return array_any(
            array_keys($sanitizerMap),
            static fn(string $field): bool => str_contains($field, '*'),
        );
    }

    /**
     * @param array<int|string,mixed> $data
     * @param non-empty-string $regex
     * @param list<callable(mixed):mixed> $pipeline
     * @param callable(mixed,list<callable(mixed):mixed>):mixed $applyPipeline
     */
    private function applyWildcardPipeline(
        array &$data,
        string $regex,
        array $pipeline,
        callable $applyPipeline,
        string $prefix = '',
    ): void {
        foreach ($data as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix . '.' . $key;
            if (preg_match($regex, $path) === 1) {
                $data[$key] = $applyPipeline($value, $pipeline);
            } elseif (is_array($value) && $value !== []) {
                $this->applyWildcardPipeline($value, $regex, $pipeline, $applyPipeline, $path);
                $data[$key] = $value;
            }
        }
    }

    /** @param array<int|string,mixed> $data */
    private function hasDottedKeys(array $data): bool
    {
        return array_any($data, fn(mixed $value, int|string $key): bool => (is_string($key) && str_contains($key, '.'))
            || (is_array($value) && $value !== [] && $this->hasDottedKeys($value)));
    }

    /**
     * @param array<int|string,mixed> $data
     * @param (callable(array<int|string,mixed>):void)|null $assertBounds
     * @return array<int|string,mixed>
     */
    private function normalizeWildcardInput(array $data, ?callable $assertBounds): array
    {
        if ($assertBounds !== null) {
            $assertBounds($data);
        }

        // Retain support for already-flattened input without copying ordinary trees.
        if ($this->hasDottedKeys($data)) {
            $data = NestedValidator::unflattenData(NestedValidator::flattenData($data));
            if ($assertBounds !== null) {
                $assertBounds($data);
            }
        }

        return $data;
    }
}

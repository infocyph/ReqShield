<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Executors;

use Infocyph\ReqShield\Bridge\DBLayerDatabaseProvider;
use Infocyph\ReqShield\Contracts\DatabaseBatchRule;
use Infocyph\ReqShield\Contracts\DatabaseProvider;
use Infocyph\ReqShield\Contracts\Rule;
use Infocyph\ReqShield\Exceptions\DatabaseProviderRequiredException;
use Infocyph\ReqShield\Exceptions\DatabaseValidationException;
use Infocyph\ReqShield\Support\RunwireExecution;

/**
 * @phpstan-type BatchItem array{
 *   rule:Rule,value:mixed,field:string,rule_name?:string,field_label?:string,
 *   message?:string,message_resolver?:callable():string,field_fail_fast?:bool
 * }
 * @phpstan-type Failure array{field:string,rule:string,message:string,value:mixed}
 * @phpstan-type ProviderCheck array{
 *   id:int,field:string,column:string,value:mixed,ignore?:mixed,id_column?:string,
 *   include_trashed?:bool,soft_delete_column?:string|null
 * }
 * @phpstan-type Prepared array{id:int,item:BatchItem,rule:DatabaseBatchRule,payload:ProviderCheck}
 */
final class BatchExecutor
{
    public function __construct(private ?DatabaseProvider $db = null) {}

    /**
     * @param array<int,BatchItem> $batch
     * @param array<string,array<int,string>> $errors
     * @param-out array<string,array<int,string>> $errors
     * @param array<int,Failure> $failures
     * @param-out array<int,Failure> $failures
     * @throws \Infocyph\ReqShield\Exceptions\DatabaseProviderRequiredException
     * @throws \Infocyph\ReqShield\Exceptions\DatabaseValidationException
     * @throws \Infocyph\Runwire\Exception\CancelledException
     */
    public function executeBatch(
        array $batch,
        array &$errors,
        array &$failures = [],
        bool $stopOnFirstError = false,
        ?RunwireExecution $execution = null,
    ): void {
        if ($batch === []) {
            return;
        }

        if ($this->db === null) {
            throw DatabaseProviderRequiredException::forRule($batch[0]['rule_name'] ?? 'database');
        }

        $prepared = $this->prepare($batch);
        $execution?->checkpoint();
        $failed = $this->runGroups($prepared, $this->db, $execution);
        $execution?->checkpoint();
        $failedFields = [];

        foreach ($prepared as $check) {
            if (!isset($failed[$check['id']])) {
                continue;
            }

            $item = $check['item'];
            $field = $item['field'];
            if (($item['field_fail_fast'] ?? false) && isset($failedFields[$field])) {
                continue;
            }

            $message = $this->resolveFailureMessage($item, $check['rule']);
            $errors[$field][] = $message;
            $failures[] = [
                'field' => $field,
                'rule' => $item['rule_name'] ?? $check['rule']->operation(),
                'message' => $message,
                'value' => $item['value'],
            ];
            $failedFields[$field] = true;

            if ($stopOnFirstError) {
                break;
            }
        }
    }

    public function hasProvider(): bool
    {
        return $this->db !== null;
    }

    public function setDatabaseProvider(DatabaseProvider $db): void
    {
        $this->db = $db;
    }

    /**
     * @param list<ProviderCheck> $payload
     * @return list<int>
     * @throws \Infocyph\ReqShield\Exceptions\DatabaseValidationException
     * @throws \Infocyph\Runwire\Exception\CancelledException
     */
    private function executeGroup(
        DatabaseProvider $db,
        DatabaseBatchRule $rule,
        array $payload,
        ?RunwireExecution $execution,
    ): array {
        try {
            $execution?->checkpoint();
            $result = $execution !== null && $db instanceof DBLayerDatabaseProvider
                ? $db->batchWithRunwire($rule->operation(), $rule->table(), $payload, $execution)
                : ($rule->operation() === 'unique'
                    ? $db->batchUnique($rule->table(), $payload)
                    : $db->batchExists($rule->table(), $payload));
            $execution?->checkpoint();

            return $result;
        } catch (\Infocyph\Runwire\Exception\CancelledException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            $execution?->checkpoint();

            throw new DatabaseValidationException(
                "Database validation failed for table '{$rule->table()}'.",
                previous: $exception,
            );
        }
    }

    /**
     * @param array<int,BatchItem> $batch
     * @return list<Prepared>
     * @throws \Infocyph\ReqShield\Exceptions\DatabaseValidationException
     */
    private function prepare(array $batch): array
    {
        $prepared = [];
        foreach (array_values($batch) as $id => $item) {
            $rule = $item['rule'];
            if (!$rule instanceof DatabaseBatchRule) {
                throw new DatabaseValidationException('Unsupported database batch rule: ' . $rule::class);
            }

            $prepared[] = [
                'id' => $id,
                'item' => $item,
                'rule' => $rule,
                'payload' => $this->providerPayload($id, $rule, $item['value'], $item['field']),
            ];
        }

        return $prepared;
    }

    /**
     * @return ProviderCheck
     * @throws \Infocyph\ReqShield\Exceptions\DatabaseValidationException
     */
    private function providerPayload(
        int $id,
        DatabaseBatchRule $rule,
        mixed $value,
        string $field,
    ): array {
        $payload = $rule->databasePayload($value, $field);
        $column = $payload['column'] ?? null;
        if (!is_string($column) || $column === '') {
            throw new DatabaseValidationException('Database rule payload requires a non-empty column.');
        }

        $check = [
            'id' => $id,
            'field' => $field,
            'column' => $column,
            'value' => $payload['value'] ?? $value,
        ];

        $operation = $rule->operation();
        if ($operation === 'exists') {
            return $check;
        }
        if ($operation !== 'unique') {
            throw new DatabaseValidationException("Unsupported database operation: {$operation}.");
        }

        $idColumn = $payload['id_column'] ?? 'id';
        $includeTrashed = $payload['include_trashed'] ?? true;
        $softDeleteColumn = $payload['soft_delete_column'] ?? null;
        if (!is_string($idColumn) || $idColumn === '') {
            throw new DatabaseValidationException('Unique database rule requires a non-empty id column.');
        }
        if (!is_bool($includeTrashed)) {
            throw new DatabaseValidationException('Unique database rule include_trashed must be boolean.');
        }
        if ($softDeleteColumn !== null && !is_string($softDeleteColumn)) {
            throw new DatabaseValidationException('Unique database rule soft-delete column must be null or string.');
        }

        return $check + [
            'ignore' => $payload['ignore'] ?? null,
            'id_column' => $idColumn,
            'include_trashed' => $includeTrashed,
            'soft_delete_column' => $softDeleteColumn,
        ];
    }

    /** @param BatchItem $item */
    private function resolveFailureMessage(array $item, Rule $rule): string
    {
        if (isset($item['message'])) {
            return $item['message'];
        }

        if (isset($item['message_resolver'])) {
            try {
                $resolved = ($item['message_resolver'])();
                if ($resolved !== '') {
                    return $resolved;
                }
            } catch (\Throwable) {
            }
        }

        return $rule->message($item['field_label'] ?? $item['field']);
    }

    /**
     * @param list<Prepared> $prepared
     * @return array<int,true>
     * @throws \Infocyph\ReqShield\Exceptions\DatabaseValidationException
     * @throws \Infocyph\Runwire\Exception\CancelledException
     */
    private function runGroups(array $prepared, DatabaseProvider $db, ?RunwireExecution $execution = null): array
    {
        $groups = [];
        foreach ($prepared as $check) {
            $key = $check['rule']->operation() . "\0" . $check['rule']->table();
            $groups[$key][] = $check;
        }

        $failed = [];
        foreach ($groups as $checks) {
            $rule = $checks[0]['rule'];
            $payload = array_column($checks, 'payload');

            $returned = $this->executeGroup($db, $rule, $payload, $execution);

            $known = array_fill_keys(array_column($checks, 'id'), true);
            $seen = [];
            foreach ($returned as $returnedId) {
                $id = $this->validatedReturnedId($returnedId, $known, $seen);
                $seen[$id] = true;
                $failed[$id] = true;
            }
        }

        return $failed;
    }

    /**
     * @param array<int,true> $known
     * @param array<int,true> $seen
     * @throws \Infocyph\ReqShield\Exceptions\DatabaseValidationException
     */
    private function validatedReturnedId(mixed $id, array $known, array $seen): int
    {
        if (!is_int($id) || !isset($known[$id])) {
            throw new DatabaseValidationException('Database provider returned an unknown or malformed check ID.');
        }
        if (isset($seen[$id])) {
            throw new DatabaseValidationException('Database provider returned a duplicate check ID.');
        }

        return $id;
    }
}

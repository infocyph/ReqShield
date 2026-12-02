<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Benchmarks;

use Infocyph\DBLayer\Connection\Connection;
use Infocyph\DBLayer\DB;
use Infocyph\ReqShield\Bridge\DBLayerDatabaseProvider;
use Infocyph\ReqShield\Rule;
use Infocyph\ReqShield\Validator;
use PhpBench\Attributes as Bench;

/**
 * PhpBench discovers this entry point from the benchmark directory.
 *
 * @api
 */
#[Bench\Revs(50)]
#[Bench\Iterations(5)]
final class DatabaseBench
{
    private Connection $connection;

    private Validator $constrainedValidator;

    private DBLayerDatabaseProvider $directProvider;

    private Validator $existsValidator;

    private DBLayerDatabaseProvider $resolverProvider;

    private int $safeBatchSize;

    private Validator $uniqueValidator;

    /**
     * @throws \Infocyph\DBLayer\Exceptions\ConnectionException
     * @throws \Infocyph\DBLayer\Exceptions\QueryException
     * @throws \Infocyph\DBLayer\Exceptions\SecurityException
     * @throws \InvalidArgumentException
     * @throws \Throwable
     */
    public function __construct()
    {
        DB::resetRuntimeState();
        $connection = DB::addConnection(['driver' => 'sqlite', 'database' => ':memory:'], 'benchmark');
        $this->connection = $connection;
        $connection->statement('CREATE TABLE teams (id INTEGER PRIMARY KEY, code TEXT)');
        $connection->statement('CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT)');
        $connection->insert('INSERT INTO teams (id, code) VALUES (?, ?)', [1, 'core']);
        $connection->insert('INSERT INTO users (id, email) VALUES (?, ?)', [1, 'existing@example.com']);
        $this->safeBatchSize = $connection->safeBatchSize(requested: 128);

        $provider = DBLayerDatabaseProvider::fromConnection($connection);
        $this->directProvider = $provider;
        $this->resolverProvider = new DBLayerDatabaseProvider(
            fn(): Connection => $this->connection,
        );
        $this->existsValidator = Validator::make([
            'contacts.*.team_id' => 'required|exists:teams,id',
        ], $provider);
        $this->uniqueValidator = Validator::make([
            'contacts.*.email' => 'required|email|unique:users,email',
        ], $provider);

        $constrained = DB::addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
            'security' => ['max_params' => 32],
        ], 'benchmark-constrained');
        $constrained->statement('CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT)');
        $constrained->insert('INSERT INTO users (id, email) VALUES (?, ?)', [1, 'existing@example.com']);
        $this->constrainedValidator = Validator::make([
            'contacts.*.email' => Rule::unique('users', 'email')->ignore(1),
        ], DBLayerDatabaseProvider::fromConnection($constrained));
    }

    /**
     * @throws \RuntimeException
     * @throws \LogicException
     * @throws \Throwable
     */
    #[Bench\Groups(['database', 'dblayer-sqlite-constrained-bind-limit'])]
    public function benchConstrainedDatabaseBatch(): void
    {
        $result = $this->constrainedValidator->validate([
            'contacts' => $this->uniqueContacts(1_000),
        ]);
        if ($result->fails()) {
            throw new \RuntimeException('Constrained benchmark produced an invalid result.');
        }
    }

    /**
     * @param array{size:int} $params
     * @throws \RuntimeException
     * @throws \LogicException
     * @throws \Throwable
     */
    #[Bench\ParamProviders(['provideBatchSizes'])]
    public function benchDatabaseBatch(array $params): void
    {
        $result = $this->existsValidator->validate([
            'contacts' => array_fill(0, $params['size'], ['team_id' => 1]),
        ]);
        if ($result->fails()) {
            throw new \RuntimeException('Exists benchmark produced an invalid result.');
        }
    }

    /**
     * @param array{size:int} $params
     * @throws \RuntimeException
     * @throws \LogicException
     * @throws \Throwable
     */
    #[Bench\ParamProviders(['provideBatchSizes'])]
    public function benchDatabaseUniqueBatch(array $params): void
    {
        $result = $this->uniqueValidator->validate([
            'contacts' => $this->uniqueContacts($params['size']),
        ]);
        if ($result->fails()) {
            throw new \RuntimeException('Unique benchmark produced an invalid result.');
        }
    }

    /**
     * @throws \Infocyph\CacheLayer\Exceptions\CacheInvalidArgumentException
     * @throws \Infocyph\DBLayer\Exceptions\ConnectionException
     * @throws \Infocyph\DBLayer\Exceptions\QueryException
     * @throws \Infocyph\DBLayer\Exceptions\SecurityException
     * @throws \Infocyph\Runwire\Exception\CancelledException
     * @throws \LogicException
     * @throws \RuntimeException
     * @throws \Throwable
     */
    #[Bench\Groups(['database', 'dblayer-direct-baseline'])]
    public function benchDirectDBLayerExistsBaseline(): void
    {
        $rows = $this->connection
            ->table('teams')
            ->select(['id'])
            ->whereIn('id', [1])
            ->get();

        if ($rows === []) {
            throw new \RuntimeException('Direct DBLayer benchmark produced no rows.');
        }
    }

    /**
     * @throws \RuntimeException
     * @throws \InvalidArgumentException
     * @throws \LogicException
     * @throws \Throwable
     */
    #[Bench\Groups(['database', 'dblayer-native-provider-direct'])]
    public function benchNativeProviderDirectConnection(): void
    {
        $failed = $this->directProvider->batchExists('teams', [
            [
                'id' => 0,
                'field' => 'team_id',
                'column' => 'id',
                'value' => 1,
            ],
        ]);

        if ($failed !== []) {
            throw new \RuntimeException('Direct provider benchmark produced an invalid result.');
        }
    }

    /**
     * @throws \RuntimeException
     * @throws \InvalidArgumentException
     * @throws \LogicException
     * @throws \Throwable
     */
    #[Bench\Groups(['database', 'dblayer-native-provider-resolver'])]
    public function benchNativeProviderResolver(): void
    {
        $failed = $this->resolverProvider->batchExists('teams', [
            [
                'id' => 0,
                'field' => 'team_id',
                'column' => 'id',
                'value' => 1,
            ],
        ]);

        if ($failed !== []) {
            throw new \RuntimeException('Resolver benchmark produced an invalid result.');
        }
    }

    /** @return iterable<string,array{size:int}> */
    public function provideBatchSizes(): iterable
    {
        $sizes = array_unique([
            1,
            10,
            100,
            $this->safeBatchSize - 1,
            $this->safeBatchSize,
            $this->safeBatchSize + 1,
            1_000,
        ]);
        foreach ($sizes as $size) {
            yield (string) $size => ['size' => $size];
        }
    }

    /** @return list<array{email:string}> */
    private function uniqueContacts(int $size): array
    {
        $contacts = [];
        foreach (range(1, $size) as $index) {
            $contacts[] = ['email' => "new-{$index}@example.com"];
        }

        return $contacts;
    }
}

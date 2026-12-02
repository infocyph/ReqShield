<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Benchmarks;

use Infocyph\ReqShield\Validator;
use PhpBench\Attributes as Bench;

/**
 * PhpBench discovers this entry point from the benchmark directory.
 *
 * @api
 */
#[Bench\Revs(1000)]
#[Bench\Iterations(5)]
final class CastingBench
{
    private Validator $validator;

    /**
     * @throws \Infocyph\ReqShield\Exceptions\InvalidSchemaException
     * @throws \Infocyph\ReqShield\Exceptions\DatabaseProviderRequiredException
     * @throws \Infocyph\ReqShield\Exceptions\CastException
     * @throws \InvalidArgumentException
     * @throws \RuntimeException
     */
    public function __construct()
    {
        $this->validator = Validator::make([
            'age' => ['rules' => 'required|numeric', 'cast' => 'integer'],
            'enabled' => ['rules' => 'required', 'cast' => 'boolean'],
            'settings' => ['rules' => 'required|json', 'cast' => 'json'],
        ]);
    }

    /**
     * @throws \RuntimeException
     * @throws \LogicException
     * @throws \Throwable
     */
    #[Bench\Groups(['casting', 'compiled-pipeline'])]
    public function benchCompiledCasts(): void
    {
        $typed = $this->validator->validate([
            'age' => '42',
            'enabled' => 'true',
            'settings' => '{"theme":"dark"}',
        ])->typed();

        if ($typed !== ['age' => 42, 'enabled' => true, 'settings' => ['theme' => 'dark']]) {
            throw new \RuntimeException('Casting benchmark produced an invalid result.');
        }
    }
}

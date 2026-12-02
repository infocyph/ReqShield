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
final class SanitizerBench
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
            'email' => [
                'rules' => 'required|email',
                'sanitize' => ['trim', 'lowercase'],
            ],
        ]);
    }

    /**
     * @throws \Infocyph\ReqShield\Exceptions\InputLimitException
     * @throws \Infocyph\ReqShield\Exceptions\ValidationException
     * @throws \Infocyph\Runwire\Exception\CancelledException
     * @throws \LogicException
     * @throws \Throwable
     */
    #[Bench\Groups(['sanitizer', 'compiled-pipeline'])]
    public function benchCompiledPipeline(): void
    {
        $this->validator->validate(['email' => '  BENCH@example.com  ']);
    }
}

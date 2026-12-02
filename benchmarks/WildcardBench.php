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
#[Bench\Revs(200)]
#[Bench\Iterations(5)]
final class WildcardBench
{
    private Validator $validator;

    /**
     * @throws \InvalidArgumentException
     * @throws \Infocyph\ReqShield\Exceptions\FrozenValidatorException
     * @throws \Infocyph\ReqShield\Exceptions\InvalidSchemaException
     * @throws \Infocyph\ReqShield\Exceptions\DatabaseProviderRequiredException
     * @throws \Infocyph\ReqShield\Exceptions\CastException
     * @throws \RuntimeException
     */
    public function __construct()
    {
        $this->validator = Validator::make([
            'groups.*.members.*.email' => 'required|email',
        ])->limits(
            maxFields: 50_000,
            maxWildcardExpansions: 50_000,
            maxFlattenedPaths: 50_000,
        );
    }

    /**
     * @param array{size:int} $params
     * @throws \Infocyph\ReqShield\Exceptions\InputLimitException
     * @throws \Infocyph\ReqShield\Exceptions\ValidationException
     * @throws \Infocyph\Runwire\Exception\CancelledException
     * @throws \LogicException
     * @throws \Throwable
     */
    #[Bench\Groups(['wildcard', 'multi-wildcard'])]
    #[Bench\ParamProviders(['provideExpansionSizes'])]
    public function benchMultipleWildcardExpansion(array $params): void
    {
        $this->validator->validate([
            'groups' => [[
                'members' => array_fill(0, $params['size'], ['email' => 'bench@example.com']),
            ]],
        ]);
    }

    /** @return iterable<string,array{size:int}> */
    public function provideExpansionSizes(): iterable
    {
        foreach ([10, 100, 1000, 10000] as $size) {
            yield (string) $size => ['size' => $size];
        }
    }
}

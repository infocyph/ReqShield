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
#[Bench\Revs(500)]
#[Bench\Iterations(5)]
final class NestedBench
{
    /** @var array<string,mixed> */
    private array $data = [
        'profile' => [
            'contact' => ['email' => 'bench@example.com', 'phone' => '+8801700000000'],
            'address' => ['city' => 'Dhaka', 'postal_code' => '1207'],
        ],
    ];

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
            'profile.contact.email' => 'required|email',
            'profile.contact.phone' => 'required|string',
            'profile.address.city' => 'required|string',
            'profile.address.postal_code' => 'required|string',
        ]);
    }

    /**
     * @throws \Infocyph\ReqShield\Exceptions\InputLimitException
     * @throws \Infocyph\ReqShield\Exceptions\ValidationException
     * @throws \Infocyph\Runwire\Exception\CancelledException
     * @throws \LogicException
     * @throws \Throwable
     */
    #[Bench\Groups(['nested', 'targeted-paths'])]
    public function benchTargetedPathTraversal(): void
    {
        $this->validator->validate($this->data);
    }
}

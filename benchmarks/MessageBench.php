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
final class MessageBench
{
    private Validator $validator;

    /**
     * @throws \Infocyph\ReqShield\Exceptions\FrozenValidatorException
     * @throws \Infocyph\ReqShield\Exceptions\InvalidSchemaException
     */
    public function __construct()
    {
        $this->validator = Validator::make([
            'contacts.*.email' => 'required|email|max:255',
        ])->setCustomMessages([
            'contacts.*.email.email' => 'Each :attribute must be a valid email address.',
        ])->setFieldAliases([
            'contacts.*.email' => 'contact email',
        ]);
    }

    #[Bench\Groups(['messages', 'wildcard-failure'])]
    public function benchWildcardFailureMessage(): void
    {
        $this->validator->validate(['contacts' => [['email' => 'invalid']]]);
    }
}

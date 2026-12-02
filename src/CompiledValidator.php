<?php

declare(strict_types=1);

namespace Infocyph\ReqShield;

use Infocyph\ReqShield\Support\ValidationResult;

final readonly class CompiledValidator
{
    private Validator $validator;

    public function __construct(Validator $validator)
    {
        $this->validator = clone $validator;
        $this->validator->freeze();
    }

    /**
     * @param array<int|string,mixed> $data
     * @throws \Infocyph\ReqShield\Exceptions\InputLimitException
     * @throws \Infocyph\ReqShield\Exceptions\ValidationException
     * @throws \Infocyph\Runwire\Exception\CancelledException
     * @throws \LogicException
     * @throws \Throwable
     */
    public function validate(array $data): ValidationResult
    {
        return $this->validator->validate($data);
    }

    /**
     * @param array<int|string,mixed> $data
     * @throws \Infocyph\ReqShield\Exceptions\InputLimitException
     * @throws \Infocyph\ReqShield\Exceptions\ValidationException
     * @throws \Infocyph\Runwire\Exception\CancelledException
     * @throws \LogicException
     * @throws \Throwable
     */
    public function validateWithRunwire(
        array $data,
        \Infocyph\Runwire\RuntimeContext $runtime,
        ?\Infocyph\Runwire\RequestContext $request = null,
        ?\Infocyph\Runwire\Coroutine\CoroutineScope $scope = null,
    ): ValidationResult {
        return $this->validator->validateWithRunwire($data, $runtime, $request, $scope);
    }
}

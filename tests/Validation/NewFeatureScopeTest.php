<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Tests\Validation;

use Infocyph\ReqShield\CompiledValidator;
use Infocyph\ReqShield\Exceptions\CastException;
use Infocyph\ReqShield\Rule;
use Infocyph\ReqShield\Support\ValidatedInput;
use Infocyph\ReqShield\Validator;
use Infocyph\ReqShield\Exceptions\UnsupportedRequestObjectException;
use Infocyph\ReqShield\Support\ValidationContext;
use Infocyph\ReqShield\Tests\Fixtures\ReqShieldPriority;
use Infocyph\ReqShield\Tests\Fixtures\ReqShieldState;
use Infocyph\ReqShield\Tests\Fixtures\ReqShieldStatus;
use PHPUnit\Framework\Assert;

test('request helper static constructors validate arrays', function () {
    $schema = ['email' => 'required|email'];
    $data = ['email' => 'tester@example.com'];

    expect(Validator::fromArray($schema, $data)->passes())->toBeTrue();
    expect(Validator::fromQuery($schema, $data)->passes())->toBeTrue();
    expect(Validator::fromBody($schema, $data)->passes())->toBeTrue();
    expect(Validator::fromFiles($schema, $data)->passes())->toBeTrue();
});

test('server request helper resolves psr style accessors', function () {
    $request = new class {
        /** @return array{status:string} */
        public function getQueryParams(): array
        {
            return ['status' => 'draft'];
        }

        /** @return array{name:string} */
        public function getParsedBody(): array
        {
            return ['name' => 'Article'];
        }

        /** @return array<never,never> */
        public function getUploadedFiles(): array
        {
            return [];
        }

        /** @return array{author_id:int} */
        public function getAttributes(): array
        {
            return ['author_id' => 10];
        }
    };

    $result = Validator::fromServerRequest([
        'status' => 'required|enum:' . ReqShieldStatus::class,
        'name' => 'required|string',
        'author_id' => 'required|integer',
    ], $request);

    expect($result->passes())->toBeTrue();
});

test('server request helper rejects unsupported objects', function () {
    Validator::fromServerRequest(['email' => 'required|email'], new \stdClass());
})->throws(UnsupportedRequestObjectException::class);

test('strict unknown mode rejects non schema fields', function () {
    $result = Validator::make([
        'email' => 'required|email',
    ])->strict()->validate([
        'email' => 'demo@example.com',
        'unexpected' => 'value',
    ]);

    expect($result->fails())->toBeTrue();
    expect($result->errors())->toHaveKey('unexpected');
    $failure = $result->failures()[0];
    Assert::assertIsArray($failure);
    expect($failure['rule'])->toBe('unknown');
});

test('allow unknown false behaves like strict mode', function () {
    $result = Validator::make([
        'email' => 'required|email',
    ])->allowUnknown(false)->validate([
        'email' => 'demo@example.com',
        'unexpected' => 'value',
    ]);

    expect($result->fails())->toBeTrue();
    expect($result->errors())->toHaveKey('unexpected');
    $failure = $result->failures()[0];
    Assert::assertIsArray($failure);
    expect($failure['rule'])->toBe('unknown');
});

test('strip unknown mode removes non schema fields without failing', function () {
    $result = Validator::make([
        'email' => 'required|email',
    ])->stripUnknown()->validate([
        'email' => 'demo@example.com',
        'unexpected' => 'value',
    ]);

    expect($result->passes())->toBeTrue();
    expect($result->validated())->toHaveKey('email');
});

test('enum rules support backed and unit enums', function () {
    $backed = Validator::make([
        'status' => 'required|enum:' . ReqShieldStatus::class,
    ])->validate(['status' => 'published']);

    $unit = Validator::make([
        'state' => ['required', Rule::enum(ReqShieldState::class)],
    ])->validate(['state' => 'Approved']);

    expect($backed->passes())->toBeTrue();
    expect($unit->passes())->toBeTrue();
});

test('enum casts resolve to enum instances when possible', function () {
    $result = Validator::make([
        'status' => [
            'rules' => 'required|enum:' . ReqShieldStatus::class,
            'cast' => ReqShieldStatus::class,
        ],
    ])->validate([
        'status' => 'draft',
    ]);

    expect($result->passes())->toBeTrue();
    expect($result->typed()['status'])->toBeInstanceOf(ReqShieldStatus::class);
});

test('enum rules are exported as json schema enum values', function () {
    $schema = Validator::make([
        'status' => 'required|enum:' . ReqShieldStatus::class,
    ])->exportSchema('json_schema');

    $properties = $schema['properties'];
    Assert::assertIsArray($properties);
    $status = $properties['status'];
    Assert::assertIsArray($status);
    expect($status['enum'])->toEqual(['draft', 'published']);
});

test('after validation callback can append cross field failures', function () {
    $result = Validator::make([
        'start_date' => 'required|date',
        'end_date' => 'required|date',
    ])->after(function (ValidationContext $ctx): void {
        $start = $ctx->get('start_date', '');
        $end = $ctx->get('end_date', '');
        Assert::assertIsString($start);
        Assert::assertIsString($end);
        if ($start !== '' && $end !== '' && $start > $end) {
            $ctx->addFailure('end_date', 'after', 'End date must be after start date.', $end);
        }
    })->validate([
        'start_date' => '2025-12-31',
        'end_date' => '2025-01-01',
    ]);

    expect($result->fails())->toBeTrue();
    expect($result->errors()['end_date'][0])->toBe('End date must be after start date.');
});

test('validation result exposes formatter outputs and immutable input', function () {
    $result = Validator::make([
        'email' => 'required|email',
        'age' => 'required|integer',
        'status' => [
            'rules' => 'required|enum:' . ReqShieldStatus::class,
            'cast' => ReqShieldStatus::class,
        ],
    ])->validate([
        'email' => 'demo@example.com',
        'age' => '21',
        'status' => 'draft',
    ]);

    $input = $result->input();
    $problem = $result->toProblemJson();
    $jsonApi = $result->toJsonApiErrors();
    $apiErrors = $result->toApiErrors();

    expect($input->string('email'))->toBe('demo@example.com');
    expect($input->int('age'))->toBe(21);
    expect($input->enum('status', ReqShieldStatus::class))->toBe(ReqShieldStatus::Draft);
    expect($input->only(['email']))->toEqual(['email' => 'demo@example.com']);
    expect($input->except(['age']))->toHaveKeys(['email', 'status']);
    expect($problem['status'])->toBe(422);
    expect($jsonApi)->toHaveKey('errors');
    expect($apiErrors)->toHaveKeys(['ok', 'message', 'errors', 'failures']);
});

test('formatter outputs include expected failure metadata', function () {
    $result = Validator::make([
        'email' => 'required|email',
    ])->validate([
        'email' => 'bad-email',
    ]);

    $flat = $result->toFlatErrors();
    $problem = $result->toProblemJson();
    $jsonApi = $result->toJsonApiErrors();

    expect($result->fails())->toBeTrue();
    expect($flat)->toHaveCount(1);
    expect($flat[0])->toHaveKeys(['field', 'rule', 'message', 'value']);
    expect($problem)->toHaveKeys(['type', 'title', 'status', 'detail', 'errors', 'failures']);
    expect($jsonApi)->toHaveKey('errors');
    expect($jsonApi['errors'][0])->toHaveKeys(['status', 'source', 'title', 'detail', 'meta']);
});

test('compiled validator reuses schema for repeated payloads', function () {
    $compiled = Validator::compile([
        'email' => 'required|email',
        'age' => 'required|integer|min:18',
    ]);

    $pass = $compiled->validate([
        'email' => 'demo@example.com',
        'age' => 22,
    ]);
    $fail = $compiled->validate([
        'email' => 'bad-email',
        'age' => 10,
    ]);

    expect($pass->passes())->toBeTrue();
    expect($fail->fails())->toBeTrue();
});

test('schema exports remove native paired and pipe delimiters without changing the pattern body', function (string $pattern, string $expected) {
    $validator = Validator::make(['value' => 'required|regex:' . $pattern]);
    foreach (['json_schema', 'openapi'] as $format) {
        $document = $validator->exportSchema($format);
        $properties = $document['properties'];
        Assert::assertIsArray($properties);
        $value = $properties['value'];
        Assert::assertIsArray($value);
        expect($value['pattern'])->toBe($expected);
    }
})->with([
    'nested paired delimiter' => ['{^(?:ab{2}|c)$}D', '^(?:ab{2}|c)$'],
    'pipe delimiter' => ['|^a+$|D', '^a+$'],
    'escaped delimiter' => ['/^a\/b$/D', '^a\/b$'],
]);

test('enum validation rejects incompatible backing values and non-case constants', function () {
    $class = ReqShieldStatus::class;
    $builder = Validator::make(['value' => 'required|enum:' . $class]);
    expect(ReqShieldStatus::LABEL)->toBe('draft');

    foreach ([$builder, new \Infocyph\ReqShield\CompiledValidator($builder)] as $validator) {
        expect($validator->validate(['value' => 'draft'])->passes())->toBeTrue()
            ->and($validator->validate(['value' => 'Draft'])->passes())->toBeTrue()
            ->and($validator->validate(['value' => 'LABEL'])->hasError('value'))->toBeTrue()
            ->and($validator->validate(['value' => 1])->hasError('value'))->toBeTrue();
    }
});

test('enum validation, casts and accessors resolve the same integer-backed cases', function () {
    $class = ReqShieldPriority::class;
    $builder = Validator::make(['value' => ['rules' => [Rule::enum($class)], 'cast' => $class]]);

    foreach ([$builder, new CompiledValidator($builder)] as $validator) {
        foreach (['High', 2, ReqShieldPriority::High] as $input) {
            $result = $validator->validate(['value' => $input]);
            expect($result->passes())->toBeTrue()
                ->and($result->typed()['value'])->toBe(ReqShieldPriority::High)
                ->and($result->input(typed: false)->enum('value', $class))->toBe(ReqShieldPriority::High);
        }
    }
});

test('enum accessors return the default and casts throw CastException for invalid enum values', function (string $input) {
    $class = ReqShieldPriority::class;
    $builder = Validator::make(['value' => ['rules' => 'present', 'cast' => $class]]);

    expect(new ValidatedInput(['value' => $input])->enum('value', $class, ReqShieldPriority::Low))
        ->toBe(ReqShieldPriority::Low)
        ->and(fn() => $builder->validate(['value' => $input]))->toThrow(CastException::class);
})->with(['wrong backing type' => ['2'], 'unknown name' => ['Unknown'], 'non-case constant' => ['LABEL']]);

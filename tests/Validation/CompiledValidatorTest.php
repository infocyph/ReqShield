<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Tests\Validation;

use Infocyph\ReqShield\CompiledValidator;
use Infocyph\ReqShield\Exceptions\FrozenValidatorException;
use Infocyph\ReqShield\Support\ValidationContext;
use Infocyph\ReqShield\Tests\Fixtures\Validation\MutableAuditRule;
use Infocyph\ReqShield\Validator;
use PHPUnit\Framework\Assert;
use Infocyph\ReqShield\Support\FieldPlan;
use Infocyph\ReqShield\Support\ValidationResult;

test('compiled validator snapshots mutable builder configuration once', function () {
    $builder = Validator::make([
        'name' => 'required|string',
    ])->setCustomMessages([
        'name.required' => 'Original message.',
    ]);

    $compiled = new CompiledValidator($builder);

    $builder->setCustomMessages([
        'name.required' => 'Changed builder message.',
    ])->stripUnknown();

    expect($compiled->validate([])->first('name'))->toBe('Original message.');
});

test('compiled validator snapshots mutable compiled rule objects', function () {
    $builder = Validator::make([
        'value' => [new MutableAuditRule()],
    ]);
    $compiled = new CompiledValidator($builder);

    $schemaProperty = new \ReflectionProperty(Validator::class, 'schema');
    $schema = $schemaProperty->getValue($builder);
    Assert::assertIsArray($schema);
    $fieldPlan = $schema['value'];
    Assert::assertInstanceOf(FieldPlan::class, $fieldPlan);
    $builderRule = $fieldPlan->getAllRules()[0];
    Assert::assertInstanceOf(MutableAuditRule::class, $builderRule);
    $builderRule->passes = false;

    expect($builder->validate(['value' => 'ok'])->fails())->toBeTrue()
        ->and($compiled->validate(['value' => 'ok'])->passes())->toBeTrue();
});

test('compiled validator rejects topology mutation reached through callbacks', function () {
    $compiled = new CompiledValidator(
        Validator::make([
            'name' => 'required|string',
        ])->when(
            true,
            static function (array $data, array $rules, Validator $validator): ?array {
                unset($data, $rules);
                $validator->setFailFast(false);

                return null;
            },
        ),
    );

    expect(fn() => $compiled->validate(['name' => 'Ada']))
        ->toThrow(FrozenValidatorException::class);
});

test('compiled validator supports sequential reuse without request leakage', function () {
    $compiled = Validator::compile([
        'email' => 'required|email',
    ]);

    expect($compiled->validate(['email' => 'first@example.com'])->passes())->toBeTrue()
        ->and($compiled->validate(['email' => 'invalid'])->fails())->toBeTrue()
        ->and($compiled->validate(['email' => 'second@example.com'])->passes())->toBeTrue();
});

test('same compiled validator remains isolated across interleaved Fibers', function () {
    $compiled = new CompiledValidator(
        Validator::make([
            'token' => 'required|string',
        ])->after(static function (ValidationContext $context): void {
            expect(\Fiber::suspend($context->get('token')))->toBeNull();
        }),
    );

    $first = new \Fiber(static fn() => $compiled->validate(['token' => 'first']));
    $second = new \Fiber(static fn() => $compiled->validate(['token' => 'second']));

    expect($first->start())->toBe('first')
        ->and($second->start())->toBe('second');

    $second->resume();
    $first->resume();

    $firstResult = $first->getReturn();
    $secondResult = $second->getReturn();
    Assert::assertInstanceOf(ValidationResult::class, $firstResult);
    Assert::assertInstanceOf(ValidationResult::class, $secondResult);
    expect($firstResult->validated())->toBe(['token' => 'first'])
        ->and($secondResult->validated())->toBe(['token' => 'second']);
});

test('compiled validator wildcard reuse does not retain prior request values', function () {
    $compiled = Validator::compile([
        'contacts.*.email' => 'required|email',
    ]);

    $first = $compiled->validate([
        'contacts' => [
            ['email' => 'bad'],
        ],
    ]);
    $second = $compiled->validate([
        'contacts' => [
            ['email' => 'valid@example.com'],
        ],
    ]);

    expect($first->errors())->toHaveKey('contacts.0.email')
        ->and($second->passes())->toBeTrue()
        ->and($second->validated())->toHaveKey('contacts.0.email');
});

test('compiled validator keeps conditional and wildcard plan caches bounded', function () {
    $conditional = new CompiledValidator(
        Validator::make([
            'value' => 'required|string',
        ])->when(
            true,
            static function (array $data): array {
                $limit = $data['limit'] ?? 1;
                Assert::assertIsInt($limit);
                return ['value' => 'max:' . max(1, $limit)];
            },
        ),
    );

    foreach (range(1, 100) as $limit) {
        $conditional->validate([
            'value' => 'x',
            'limit' => $limit,
        ]);
    }

    $wildcard = Validator::compile([
        'rows.*.value' => 'required|string',
    ]);
    foreach (range(1, 100) as $count) {
        $rows = array_fill(0, $count, ['value' => 'ok']);
        $wildcard->validate(['rows' => $rows]);
    }

    $compiledProperty = new \ReflectionProperty(CompiledValidator::class, 'validator');
    $conditionalValidator = $compiledProperty->getValue($conditional);
    $wildcardValidator = $compiledProperty->getValue($wildcard);
    Assert::assertInstanceOf(Validator::class, $conditionalValidator);
    Assert::assertInstanceOf(Validator::class, $wildcardValidator);

    $compiledCache = new \ReflectionProperty(Validator::class, 'compiledSchemaCache');
    $wildcardCache = new \ReflectionProperty(Validator::class, 'wildcardSchemaCache');

    expect($compiledCache->getValue($conditionalValidator))->toHaveCount(64)
        ->and($wildcardCache->getValue($wildcardValidator))->toHaveCount(64);
});

test('compiled construction rejects shallow custom rule snapshots', function () {
    $rule = new \Infocyph\ReqShield\Tests\Fixtures\Validation\NestedStateRule(detach: false);

    expect(fn() => Validator::compile(['value' => [$rule]]))
        ->toThrow(\Infocyph\ReqShield\Exceptions\InvalidSchemaException::class);
});

test('validation plans preserve stable dependency and ancestor ordering', function () {
    $schema = (new \Infocyph\ReqShield\Support\SchemaCompiler())->compile([
        'rows' => 'array',
        'rows.*.value' => 'required_if:rows.*.active,1|same:rows.*.expected',
        'rows.*.other' => 'same:rows.*.expected',
        'meta.id' => 'required|integer',
    ]);
    $plan = new \Infocyph\ReqShield\Support\ValidationPlan($schema);

    expect($plan->fields)->toBe(['rows', 'rows.*.value', 'rows.*.other', 'meta.id'])
        ->and($plan->dependencyPaths)->toBe(['rows.*.active', 'rows.*.expected'])
        ->and($plan->inputPaths)->toBe(['rows', 'rows.*.value', 'rows.*.other', 'meta.id', 'rows.*.active', 'rows.*.expected'])
        ->and(array_keys($plan->allowedFieldLookup))->toBe($plan->inputPaths)
        ->and($plan->allowedPrefixLookup)->toBe(['rows' => true, 'meta' => true])
        ->and($plan->wildcardPrefixRegexes)->toBe([\Infocyph\ReqShield\Support\WildcardPath::toRegex('rows.*')])
        ->and($plan->hasExplicitAncestorFields)->toBeTrue();
});

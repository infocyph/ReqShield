<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Tests\Schema;

use Infocyph\ReqShield\Exceptions\FrozenSchemaRegistryException;
use Infocyph\ReqShield\Exceptions\InvalidSchemaException;
use Infocyph\ReqShield\Schema\SchemaRegistry;
use PHPUnit\Framework\Assert;
use Infocyph\ReqShield\Tests\Fixtures\Validation\MutableAuditRule;
use Infocyph\ReqShield\Tests\Fixtures\Validation\NestedStateRule;

test('schema registry defines reads and lists named schemas', function () {
    $registry = new SchemaRegistry();
    $registry->define('users.store', [
        'email' => 'required|email',
    ]);

    expect($registry->has('users.store'))->toBeTrue()
        ->and($registry->get('users.store'))->toBe([
            'email' => 'required|email',
        ])
        ->and($registry->schema('missing'))->toBeNull()
        ->and($registry->all())->toHaveKey('users.store');
});

test('schema registry rejects duplicate definitions and requires explicit replacement', function () {
    $registry = new SchemaRegistry([
        'users.store' => ['email' => 'required|email'],
    ]);

    expect(fn() => $registry->define('users.store', ['name' => 'required']))
        ->toThrow(InvalidSchemaException::class);

    $registry->replace('users.store', ['name' => 'required|string']);

    expect($registry->get('users.store'))->toBe([
        'name' => 'required|string',
    ]);
});

test('schema registry extends schemas with ReqShield composition semantics', function () {
    $registry = new SchemaRegistry([
        'users.store' => [
            'email' => 'required|email',
        ],
    ]);

    $registry->extend('users.store', [
        'email' => 'max:255',
        'name' => 'required|string',
    ])->extend('users.create', [
        'id' => 'required|integer',
    ]);

    expect($registry->get('users.store'))->toBe([
        'email' => ['required', 'email', 'max:255'],
        'name' => 'required|string',
    ])->and($registry->get('users.create'))->toBe([
        'id' => 'required|integer',
    ]);
});

test('schema registry supports explicit removal before freeze', function () {
    $registry = new SchemaRegistry([
        'users.store' => ['email' => 'required|email'],
    ]);

    $registry->remove('users.store');

    expect($registry->has('users.store'))->toBeFalse()
        ->and(fn() => $registry->remove('users.store'))
        ->toThrow(InvalidSchemaException::class);
});

test('schema registry freeze is idempotent and rejects every topology mutation', function () {
    $registry = new SchemaRegistry([
        'users.store' => ['email' => 'required|email'],
    ]);

    expect($registry->freeze()->freeze()->isFrozen())->toBeTrue();

    foreach ([
        static fn(): SchemaRegistry => $registry->define('users.create', ['email' => 'required']),
        static fn(): SchemaRegistry => $registry->extend('users.store', ['name' => 'string']),
        static fn(): SchemaRegistry => $registry->replace('users.store', ['name' => 'string']),
        static fn(): SchemaRegistry => $registry->remove('users.store'),
    ] as $mutation) {
        expect($mutation)->toThrow(FrozenSchemaRegistryException::class);
    }
});

test('schema registry returns value copies that cannot mutate frozen topology', function () {
    $registry = (new SchemaRegistry([
        'users.store' => ['email' => 'required|email'],
    ]))->freeze();

    $schema = $registry->get('users.store');
    $all = $registry->all();
    $schema['email'] = 'string';
    $all['users.store']['email'] = 'nullable';
    expect($schema['email'])->toBe('string')
        ->and($all['users.store']['email'])->toBe('nullable');

    expect($registry->get('users.store'))->toBe([
        'email' => 'required|email',
    ]);
});

test('schema registry instances and interleaved Fiber reads remain isolated', function () {
    $first = (new SchemaRegistry([
        'shared' => ['value' => 'required|string'],
    ]))->freeze();
    $second = (new SchemaRegistry([
        'shared' => ['value' => 'required|integer'],
    ]))->freeze();

    $fiberA = new \Fiber(static function () use ($first): array {
        expect(\Fiber::suspend('a'))->toBeNull();

        return $first->get('shared');
    });
    $fiberB = new \Fiber(static function () use ($second): array {
        expect(\Fiber::suspend('b'))->toBeNull();

        return $second->get('shared');
    });

    expect($fiberA->start())->toBe('a')
        ->and($fiberB->start())->toBe('b');

    $fiberB->resume();
    $fiberA->resume();

    expect($fiberA->getReturn())->toBe(['value' => 'required|string'])
        ->and($fiberB->getReturn())->toBe(['value' => 'required|integer']);
});

test('schema registry rejects empty names and invalid field keys', function () {
    expect(fn() => new SchemaRegistry([
        '' => ['value' => 'required'],
    ]))->toThrow(InvalidSchemaException::class)
        ->and(fn() => new SchemaRegistry([
            'invalid' => [0 => 'required'],
        ]))->toThrow(InvalidSchemaException::class);
});

test('schema registry snapshots mutable rule objects on write and read', function () {
    $rule = new MutableAuditRule();

    $registry = (new SchemaRegistry([
        'mutable' => ['value' => [$rule]],
    ]))->freeze();
    $rule->passes = false;

    $first = $registry->get('mutable');
    Assert::assertIsArray($first['value']);
    $storedRule = $first['value'][0];
    Assert::assertInstanceOf(MutableAuditRule::class, $storedRule);
    expect($storedRule->passes(null, 'value', ['value' => null]))->toBeTrue();

    $storedRule->passes = false;
    $second = $registry->get('mutable');
    Assert::assertIsArray($second['value']);
    $freshRule = $second['value'][0];
    Assert::assertInstanceOf(MutableAuditRule::class, $freshRule);

    expect($freshRule->passes(null, 'value', ['value' => null]))->toBeTrue();
});

test('schema registry rejects rules whose clone shares nested mutable state', function () {
    $rule = new \Infocyph\ReqShield\Tests\Fixtures\Validation\NestedStateRule(detach: false);

    expect(fn() => new SchemaRegistry(['shared' => ['value' => [$rule]]]))
        ->toThrow(InvalidSchemaException::class, 'Rule __clone() must detach all nested mutable objects.');
});

test('frozen registry and compiled snapshots isolate custom cloned nested rule state', function () {
    $rule = new \Infocyph\ReqShield\Tests\Fixtures\Validation\NestedStateRule();
    $registry = (new SchemaRegistry(['isolated' => ['value' => [$rule]]]))->freeze();
    $compiled = \Infocyph\ReqShield\Validator::compile($registry->get('isolated'));
    $rule->config->allow = false;

    foreach ([$registry->get('isolated'), $registry->schema('isolated'), $registry->all()['isolated']] as $schema) {
        Assert::assertIsArray($schema);
        Assert::assertIsArray($schema['value']);
        Assert::assertInstanceOf(NestedStateRule::class, $schema['value'][0]);
        $snapshot = $schema['value'][0];
        expect($snapshot->config->allow)->toBeTrue();
        $snapshot->config->allow = false;
    }

    $fresh = $registry->get('isolated');
    Assert::assertIsArray($fresh['value']);
    Assert::assertInstanceOf(NestedStateRule::class, $fresh['value'][0]);
    $snapshot = $fresh['value'][0];
    expect($snapshot->config->allow)->toBeTrue()
        ->and($compiled->validate(['value' => 'first'])->passes())->toBeTrue()
        ->and($compiled->validate(['value' => 'second'])->passes())->toBeTrue();
});

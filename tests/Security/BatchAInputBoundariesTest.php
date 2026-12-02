<?php

declare(strict_types=1);

use Infocyph\ReqShield\CompiledValidator;
use Infocyph\ReqShield\Exceptions\InputLimitException;
use Infocyph\ReqShield\Support\HashAlgorithm;
use Infocyph\ReqShield\Support\NestedValidator;
use Infocyph\ReqShield\Validator;

test('wildcard shape cache does not reuse a different canonical shape', function () {
    $validator = Validator::make([
        'items' => 'required|array',
        'items.*' => 'integer',
    ]);
    $first = ['items' => ['a' => 1, 'b' => 2]];
    $second = ['items' => ['a;s;k:b' => 'INVALID']];

    expect(NestedValidator::shapeSignature($first))
        ->not->toBe(NestedValidator::shapeSignature($second));
    expect($validator->validate($first)->passes())->toBeTrue();
    expect($validator->validate($second)->fails())->toBeTrue();
    expect(Validator::make(['items' => 'required|array', 'items.*' => 'integer'])
        ->validate($second)->fails())->toBeTrue();
});

test('conflicting dotted and nested payload representations fail closed', function () {
    $validator = Validator::make([
        'user' => 'array',
        'user.age' => 'integer',
    ]);

    expect(fn() => $validator->validate([
        'user' => ['age' => 'INVALID'],
        'user.age' => 1,
    ]))->toThrow(InvalidArgumentException::class);
});

test('associative wildcard conditional rules bind dependency names', function () {
    $rules = ['items.*.value' => 'required_if:items.*.enabled,1'];
    $input = ['items' => ['alice' => ['enabled' => '1']]];

    expect(Validator::make($rules)->validate($input)->fails())->toBeTrue();
});

test('associative wildcard distinct accepts unique values', function () {
    $result = Validator::make(['items.*.code' => 'distinct'])->validate([
        'items' => [
            'alice' => ['code' => 'alpha'],
            'bob' => ['code' => 'beta'],
        ],
    ]);

    expect($result->passes())->toBeTrue();
});

test('sanitizer expansion remains within configured maximum fields', function () {
    $validator = Validator::make(['payload.*' => 'integer'])
        ->limits(maxFields: 3)
        ->setSanitizers(['payload' => ['jsonDecode']]);

    expect(fn() => $validator->validate([
        'payload' => json_encode(range(1, 20), JSON_THROW_ON_ERROR),
    ]))->toThrow(InputLimitException::class);
});

test('strict policy checks integer root keys', function () {
    expect(Validator::make(['name' => 'required|string'])
        ->strict()
        ->validate(['name' => 'ok', 0 => 'unregistered'])
        ->fails())->toBeTrue();
});

test('nested dotted collisions are rejected at any depth', function () {
    $validator = Validator::make(['user.profile.age' => 'integer']);

    expect(fn() => $validator->validate([
        'user' => [
            'profile.age' => 2,
            'profile' => ['age' => 'INVALID'],
        ],
    ]))->toThrow(InvalidArgumentException::class);
});

test('identical duplicate input representations remain valid', function () {
    $validator = Validator::make(['user.age' => 'integer']);

    expect($validator->validate([
        'user' => ['age' => 2],
        'user.age' => 2,
    ])->passes())->toBeTrue();
});

test('distinct rejects duplicate associative wildcard members', function () {
    $validator = Validator::make(['items.*.code' => 'distinct']);

    expect($validator->validate([
        'items' => [
            'alice' => ['code' => 'same'],
            'bob' => ['code' => 'same'],
        ],
    ])->fails())->toBeTrue();
});

test('distinct scopes multiple wildcard levels to the inner collection', function () {
    $validator = Validator::make(['groups.*.items.*.code' => 'distinct']);

    expect($validator->validate([
        'groups' => [
            'first' => ['items' => ['one' => ['code' => 'abc'], 'two' => ['code' => 'xyz']]],
            'second' => ['items' => ['one' => ['code' => 'abc']]],
        ],
    ])->passes())->toBeTrue();
});

test('wildcard members containing literal dots are rejected rather than silently skipped', function () {
    $validator = Validator::make(['items.*.code' => 'required|integer']);

    expect(fn() => $validator->validate([
        'items' => ['alice.smith' => ['code' => 'INVALID']],
    ]))->toThrow(InvalidArgumentException::class);
});

test('distinct works with an object rule definition', function () {
    $validator = Validator::make(['items.*.code' => [new \Infocyph\ReqShield\Rules\Distinct()]]);

    expect($validator->validate([
        'items' => [
            'alice' => ['code' => 'one'],
            'bob' => ['code' => 'two'],
        ],
    ])->passes())->toBeTrue();
});


test('canonical shape digest remains byte-identical across bounded hash buffer flushes', function () {
    $payload = [];
    for ($index = 0; $index < 1_200; ++$index) {
        $payload['element_' . $index] = ['value' => $index];
    }

    $encode = static function (array $data) use (&$encode): string {
        $bytes = '{';
        foreach ($data as $key => $value) {
            $keyString = (string) $key;
            $bytes .= (is_int($key) ? 'i' : 's') . strlen($keyString) . ':' . $keyString;
            $bytes .= is_array($value) ? $encode($value) : 's;';
        }

        return $bytes . '}';
    };

    expect(NestedValidator::shapeSignature($payload))
        ->toBe(hash('sha256', $encode($payload)));
});

test('wildcard cache shape keys preserve byte-exact key types and large inputs', function () {
    $left = ['items' => ['k;{s:' => 7]];
    $right = ['items' => ['k' => ['s:' => 7]]];

    expect(HashAlgorithm::shapeCacheKey($left))
        ->toStartWith('raw:')
        ->not->toBe(HashAlgorithm::shapeCacheKey($right));

    $large = ['items' => []];
    for ($index = 0; $index < 1_500; ++$index) {
        $large['items']['key_' . $index] = $index;
    }

    expect(HashAlgorithm::shapeCacheKey($large))
        ->toBe('sha256:' . HashAlgorithm::shapeSignature($large));
});

test('wildcard captures cannot inject rule delimiters into dependency expressions', function (string $key, bool $compiled, bool $arrayRules) {
    $definition = 'required_if:items.*.enabled,1|integer';
    $rules = ['items.*.value' => $arrayRules ? explode('|', $definition) : $definition];
    $validator = $compiled ? Validator::compile($rules) : Validator::make($rules);

    expect($validator->validate(['items' => ['alice' => ['enabled' => '1', 'value' => 1]]])->passes())->toBeTrue();
    expect(fn() => $validator->validate(['items' => [$key => ['enabled' => '1']]]))
        ->toThrow(InvalidArgumentException::class);
    expect(fn() => $validator->validate(['items' => [$key => ['enabled' => '1', 'value' => 'INVALID']]]))
        ->toThrow(InvalidArgumentException::class);
})->with(['comma' => 'alice,1', 'pipe injection' => 'alice,1|exclude|same:ignored'])
    ->with([false, true])->with([false, true]);

test('wildcard sanitizers use the transformed parent rather than stale descendants', function () {
    $builder = Validator::make([
        'rows' => 'array',
        'rows.*' => 'array',
        'rows.*.label' => 'required|string',
    ])->setSanitizers([
        'rows.*' => [static fn(mixed $row): array => is_array($row) ? ['label' => ' NEW '] : []],
        'rows.*.label' => ['trim', 'lowercase'],
    ]);
    $input = ['rows' => [2 => ['label' => ' OLD ', 'private' => true]]];

    foreach ([$builder, new CompiledValidator($builder)] as $validator) {
        $result = $validator->validate($input);

        expect($result->passes())->toBeTrue()
            ->and($result->safe()['rows'])->toBe([2 => ['label' => 'new']])
            ->and($result->safe()['rows.2'])->toBe(['label' => 'new'])
            ->and($result->safe()['rows.2.label'])->toBe('new');
    }
    expect($input)->toBe(['rows' => [2 => ['label' => ' OLD ', 'private' => true]]]);
});

test('wildcard sanitizers preserve scalar replacement and flat input normalization', function () {
    $builder = Validator::make(['rows.*' => 'required|string'])
        ->setSanitizers(['rows.*' => ['jsonEncode']]);

    foreach ([$builder, new CompiledValidator($builder)] as $validator) {
        expect($validator->validate(['rows' => [3 => ['value' => 1]]])->safe())
            ->toBe(['rows.3' => '{"value":1}']);
    }

    $flat = Validator::make(['rows.*.label' => 'required|string'])
        ->setSanitizers(['rows.*.label' => ['trim', 'lowercase']]);
    foreach ([$flat, new CompiledValidator($flat)] as $validator) {
        expect($validator->validate(['rows.2.label' => ' A '])->safe())
            ->toBe(['rows.2.label' => 'a']);
    }
});

test('wildcard sanitizer expansion is bounded before a subsequent pipeline', function () {
    $calls = 0;
    $builder = Validator::make(['rows.*.*' => 'integer'])
        ->limits(maxFields: 6)
        ->setSanitizers([
            'rows.*' => [static fn(mixed $row): array => is_array($row) ? range(1, 20) : []],
            'rows.*.*' => [static function (mixed $value) use (&$calls): mixed {
                ++$calls;

                return $value;
            }],
        ]);

    foreach ([$builder, new CompiledValidator($builder)] as $validator) {
        expect(fn() => $validator->validate(['rows' => [[1]]]))->toThrow(InputLimitException::class);
    }
    expect($calls)->toBe(0);
});

test('dotted input paths obey logical depth limits before sanitizer callbacks', function () {
    $calls = 0;
    $builder = Validator::make(['a.b.c' => 'required|integer'])
        ->limits(maxDepth: 3)
        ->setSanitizers(['a.b.c' => [static function (mixed $value) use (&$calls): mixed {
            ++$calls;

            return $value;
        }]]);

    foreach ([$builder, new CompiledValidator($builder)] as $validator) {
        expect($validator->validate(['a.b.c' => 1])->passes())->toBeTrue()
            ->and(fn() => $validator->validate(['a.b.c.d' => 1]))->toThrow(InputLimitException::class)
            ->and(fn() => $validator->validate(['a.b' => ['c.d' => 1]]))->toThrow(InputLimitException::class);
    }
    expect($calls)->toBe(2);
});

test('wildcard budget counts generated targets independent of direct field order', function () {
    $input = ['tenant' => 'a', 'rows' => [1, 2]];
    foreach ([
        ['tenant' => 'required|string', 'rows.*' => 'required|integer'],
        ['rows.*' => 'required|integer', 'tenant' => 'required|string'],
    ] as $rules) {
        $builder = Validator::make($rules)->limits(maxWildcardExpansions: 2);
        foreach ([$builder, new CompiledValidator($builder)] as $validator) {
            expect($validator->validate($input)->passes())->toBeTrue()
                ->and(fn() => $validator->validate(['tenant' => 'a', 'rows' => [1, 2, 3]]))
                ->toThrow(InputLimitException::class);
        }
    }
});

test('wildcard budgets count overlapping patterns and isolate cached plans by limit', function () {
    $rules = ['rows.*.value' => 'integer', 'rows.0.*' => 'integer'];
    $input = ['rows' => [['value' => 1]]];
    $builder = Validator::make($rules)->limits(maxWildcardExpansions: 2);

    expect($builder->validate($input)->passes())->toBeTrue();
    $strict = $builder->limits(maxWildcardExpansions: 1);
    foreach ([$strict, new CompiledValidator($strict), Validator::make($rules)->limits(maxWildcardExpansions: 1)] as $validator) {
        expect(fn() => $validator->validate($input))->toThrow(InputLimitException::class);
    }
    expect($builder->limits(maxWildcardExpansions: 2)->validate($input)->passes())->toBeTrue();
});

test('concrete field rules take precedence over wildcard defaults in either schema order', function () {
    $concrete = ['rows.0.qty' => 'required|integer'];
    $wildcard = ['rows.*.qty' => 'required|string'];

    foreach ([$concrete + $wildcard, $wildcard + $concrete] as $rules) {
        $builder = Validator::make($rules)->strict()->limits(maxWildcardExpansions: 2);
        foreach ([$builder, new CompiledValidator($builder)] as $validator) {
            expect($validator->validate(['rows' => [['qty' => 2], ['qty' => 'other']]])->passes())->toBeTrue()
                ->and($validator->validate(['rows' => [['qty' => 'wrong'], ['qty' => 'other']]])->errors())
                ->toHaveKeys(['rows.0.qty'])
                ->and($validator->validate(['rows.0.qty' => 2, 'rows.1.qty' => 2])->errors())
                ->toHaveKeys(['rows.1.qty']);
        }
    }
});

test('wildcard member names cannot be empty or masquerade as schema wildcards', function (string $key) {
    $builder = Validator::make(['rows.*.value' => 'required|integer']);
    foreach ([$builder, new CompiledValidator($builder)] as $validator) {
        expect(fn() => $validator->validate(['rows' => [$key => ['value' => 1]]]))
            ->toThrow(InvalidArgumentException::class);
    }
})->with(['', '*', 'a*b']);

test('shared nested lookup preserves missing null false and zero distinctions', function () {
    $data = ['parent' => ['null' => null, 'false' => false, 'zero' => 0]];

    expect(NestedValidator::has($data, 'parent.null'))->toBeTrue()
        ->and(NestedValidator::extractValue($data, 'parent.null'))->toBeNull()
        ->and(NestedValidator::has($data, 'parent.missing'))->toBeFalse()
        ->and(NestedValidator::has($data, 'parent.*'))->toBeFalse()
        ->and(NestedValidator::extractValue($data, 'parent.false'))->toBeFalse()
        ->and(NestedValidator::extractValue($data, 'parent.zero'))->toBe(0)
        ->and(NestedValidator::flattenForPaths($data, ['parent.null', 'parent.zero', 'parent.missing']))
        ->toBe(['parent.null' => null, 'parent.zero' => 0]);
});

test('direct then wildcard sanitizers preserve leaf-only dotted projection on reuse', function () {
    $builder = Validator::make(['groups.*.members.*.code' => 'required|string'])
        ->setSanitizers([
            'groups.0.members.0.code' => [static fn(string $value): string => $value . '-direct'],
            'groups.*.members.*.code' => ['trim', 'lowercase'],
        ]);
    $data = ['groups' => [
        ['members' => [['code' => ' A'], ['code' => ' B ']]],
        ['members' => [['code' => ' C ']]],
    ]];
    $expected = [
        'groups.0.members.0.code' => 'a-direct',
        'groups.0.members.1.code' => 'b',
        'groups.1.members.0.code' => 'c',
    ];

    foreach ([$builder, new CompiledValidator($builder)] as $validator) {
        $result = $validator->validate($data);
        expect($result->passes())->toBeTrue()
            ->and($result->safe())->toBe($expected)
            ->and($validator->validate($data)->safe())->toBe($expected);
    }
    expect($data['groups'][0]['members'][0]['code'])->toBe(' A');
});

test('flat dotted wildcard inputs cannot skip expansion or validation', function () {
    $builder = Validator::make([
        'items' => 'required|array',
        'items.*.id' => 'required|integer',
    ])->stripUnknown();

    foreach ([$builder, new CompiledValidator($builder)] as $validator) {
        $valid = $validator->validate(['items.2.id' => 7, 'items.2.private' => true]);
        expect($valid->passes())->toBeTrue()
            ->and($valid->validated()['items'])->toBe([2 => ['id' => 7]])
            ->and($valid->validated()['items.2.id'])->toBe(7)
            ->and($validator->validate(['items.2.id' => 'invalid'])->hasError('items.2.id'))->toBeTrue();

        expect($validator->validate(['items.2.id' => 7, 'items' => [2 => ['id' => 7]]])->passes())->toBeTrue();
    }
});

test('scalar ancestors cannot conflict with dotted paths in either insertion order', function () {
    $builder = Validator::make(['items.*.id' => 'required|integer']);
    foreach ([$builder, new CompiledValidator($builder)] as $validator) {
        foreach ([
            ['items' => false, 'items.0.id' => 7],
            ['items.0.id' => 7, 'items' => null],
            ['items' => ['0' => 1, '0.id' => 7]],
        ] as $input) {
            expect(fn() => $validator->validate($input))->toThrow(InvalidArgumentException::class);
        }
    }
});

test('wildcard sanitizers do not canonicalize literal dotted member keys', function () {
    $builder = Validator::make(['items.*.id' => 'required|integer'])
        ->setSanitizers(['items.*.id' => ['trim']]);

    foreach ([$builder, new CompiledValidator($builder)] as $validator) {
        expect(fn() => $validator->validate(['items' => ['alice.smith' => ['id' => '7']]]))
            ->toThrow(InvalidArgumentException::class);
    }
});

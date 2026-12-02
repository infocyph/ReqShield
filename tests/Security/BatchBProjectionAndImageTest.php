<?php

declare(strict_types=1);

use Infocyph\ReqShield\CompiledValidator;
use Infocyph\ReqShield\Support\ValidationContext;
use Infocyph\ReqShield\Validator;
use PHPUnit\Framework\Assert;

test('stripped unknown descendants cannot survive in validated parent output', function () {
    $result = Validator::make([
        'user' => 'array',
        'user.name' => 'required|string',
    ])->stripUnknown()->validate([
        'user' => ['name' => 'ok', 'is_admin' => true],
    ]);

    expect($result->passes())->toBeTrue()
        ->and($result->validated()['user'])->toBe(['name' => 'ok'])
        ->and($result->typed()['user'])->toBe(['name' => 'ok'])
        ->and($result->safe()['user'])->toBe(['name' => 'ok'])
        ->and($result->input(false)->arrayValue('user'))->toBe(['name' => 'ok']);
});

test('excluded and invalid descendants never survive in a validated parent', function () {
    $result = Validator::make([
        'user' => 'array',
        'user.name' => 'required|string',
        'user.age' => 'integer',
        'user.secret' => 'exclude',
    ])->validate(['user' => [
        'name' => 'ok',
        'age' => 'INVALID',
        'secret' => 'sensitive',
    ]]);

    expect($result->fails())->toBeTrue()
        ->and($result->validated()['user'])->toBe(['name' => 'ok'])
        ->and($result->safe()['user'])->toBe(['name' => 'ok'])
        ->and($result->typed()['user'])->toBe(['name' => 'ok']);
});

test('after callback failure prunes a previously validated nested member', function () {
    $result = Validator::make([
        'user' => 'array',
        'user.name' => 'string',
        'user.age' => 'integer',
    ])->after(static function (ValidationContext $context): void {
        $context->addError('user.age', 'Rejected after validation');
    })->validate(['user' => ['name' => 'ok', 'age' => 42]]);

    expect($result->fails())->toBeTrue()
        ->and($result->validated()['user'])->toBe(['name' => 'ok'])
        ->and($result->validated())->not->toHaveKey('user.age');
});

test('image and dimensions reject every unsafe upload path', function (mixed $path, int $error) {
    foreach (['image', 'dimensions'] as $rule) {
        $result = Validator::make(['upload' => $rule])->validate([
            'upload' => ['tmp_name' => $path, 'error' => $error],
        ]);
        expect($result->fails())->toBeTrue();
    }
})->with([
    'remote HTTP URI' => ['http://127.0.0.1:65530/private-image', UPLOAD_ERR_OK],
    'remote HTTPS URI' => ['https://example.invalid/private-image', UPLOAD_ERR_OK],
    'PHP stream wrapper' => ['php://memory', UPLOAD_ERR_OK],
    'empty path' => ['', UPLOAD_ERR_OK],
    'NUL path' => ["bad\0path", UPLOAD_ERR_OK],
    'upload error' => [__FILE__, UPLOAD_ERR_PARTIAL],
]);

test('MIME rules reject unsafe paths before invoking stream wrappers', function (string $rule) {
    $wrapper = new class {
        public mixed $context = null;

        /** @throws \RuntimeException */
        public function url_stat(string $path, int $flags): never
        {
            throw new RuntimeException(sprintf('MIME validation must not stat %s (flags %d).', $path, $flags));
        }
    };

    expect(stream_wrapper_register('reqshieldmimeaudit', $wrapper::class))->toBeTrue();

    try {
        foreach (['reqshieldmimeaudit://payload', 'php://memory', '', "invalid\0path"] as $path) {
            $result = Validator::make(['upload' => $rule])->validate([
                'upload' => ['tmp_name' => $path, 'error' => UPLOAD_ERR_OK],
            ]);
            expect($result->fails())->toBeTrue();
        }
    } finally {
        stream_wrapper_unregister('reqshieldmimeaudit');
    }
})->with(['mimes:txt', 'mimetypes:text/plain']);

test('MIME rules still detect local upload content', function (string $rule) {
    $path = tempnam(sys_get_temp_dir(), 'reqshield-mime-');
    if ($path === false) {
        throw new RuntimeException('Cannot create MIME fixture.');
    }
    file_put_contents($path, "A plain text upload fixture.\n");

    try {
        $result = Validator::make(['upload' => $rule])->validate([
            'upload' => ['tmp_name' => $path, 'error' => UPLOAD_ERR_OK],
        ]);
        expect($result->passes())->toBeTrue();
    } finally {
        unlink($path);
    }
})->with(['mimes:txt', 'mimetypes:text/plain']);

test('local uploaded image still passes image and dimension validation', function () {
    $path = tempnam(sys_get_temp_dir(), 'reqshield-image-');
    if ($path === false) {
        throw new RuntimeException('Cannot create test image');
    }

    $bytes = pack('H*', '89504e470d0a1a0a0000000d4948445200000001000000010804000000b51c0c020000000b4944415478da63fcff1f0003030200efa307790000000049454e44ae426082');
    expect(substr($bytes, 0, 8))->toBe("\x89PNG\r\n\x1a\n");
    file_put_contents($path, $bytes);

    try {
        foreach (['image', 'dimensions'] as $rule) {
            $result = Validator::make(['upload' => $rule])->validate([
                'upload' => ['tmp_name' => $path, 'error' => UPLOAD_ERR_OK],
            ]);
            expect($result->passes())->toBeTrue();
        }
    } finally {
        unlink($path);
    }
});


test('uploaded seekable memory stream preserves cursor and ignores remote metadata URI', function () {
    $bytes = pack('H*', '89504e470d0a1a0a0000000d4948445200000001000000010804000000b51c0c020000000b4944415478da63fcff1f0003030200efa307790000000049454e44ae426082');
    expect(substr($bytes, 0, 8))->toBe("\x89PNG\r\n\x1a\n");

    $handle = fopen('php://temp', 'w+b');
    if ($handle === false) {
        throw new RuntimeException('Unable to create memory stream');
    }

    fwrite($handle, $bytes);
    fseek($handle, 5);

    $stream = new class($handle) {
        /** @param resource $handle */
        public function __construct(private mixed $handle) {}

        public function eof(): bool { return feof($this->handle); }

        public function getMetadata(?string $key = null): mixed { return $key === 'uri' ? 'http://127.0.0.1:65530/should-not-fetch' : null; }

        public function isSeekable(): bool { return true; }

        /** @throws \RuntimeException */
        public function read(int $length): string
        {
            if ($length < 1) {
                throw new RuntimeException('Invalid stream read length.');
            }

            $data = fread($this->handle, $length);
            Assert::assertIsString($data);

            return $data;
        }

        public function seek(int $offset): void { fseek($this->handle, $offset); }

        public function tell(): int
        {
            $position = ftell($this->handle);
            Assert::assertIsInt($position);

            return $position;
        }
    };

    $upload = new class($stream) {
        public function __construct(private object $stream) {}

        public function getError(): int { return UPLOAD_ERR_OK; }

        public function getSize(): int { return 67; }

        public function getStream(): object { return $this->stream; }
    };

    try {
        foreach (['image', 'dimensions'] as $rule) {
            $result = Validator::make(['upload' => $rule])->validate(['upload' => $upload]);
            expect($result->passes())->toBeTrue()
                ->and($stream->tell())->toBe(5);
        }
    } finally {
        fclose($handle);
    }
});


test('strict unknown nested errors are absent from parent safe results', function () {
    $result = Validator::make([
        'user' => 'array',
        'user.name' => 'required|string',
    ])->strict()->validate([
        'user' => ['name' => 'ok', 'is_admin' => true],
    ]);

    expect($result->fails())->toBeTrue()
        ->and($result->validated()['user'])->toBe(['name' => 'ok']);
});

test('unknown-field policies apply to decoded input before safe parent projection', function (string $policy, string $mode) {
    $validator = Validator::make(['user' => 'array', 'user.name' => 'required|string'])
        ->setNestedFlattenMode($mode)->setSanitizers(['user' => ['jsonDecode']]);
    $validator->$policy();
    $result = $validator->validate(['user' => '{"name":"ok","is_admin":true}']);

    expect($result->passes())->toBe($policy === 'stripUnknown')
        ->and($result->validated()['user'])->toBe(['name' => 'ok'])
        ->and($result->typed()['user'])->toBe(['name' => 'ok'])
        ->and($result->safe()['user'])->toBe(['name' => 'ok']);
})->with(['stripUnknown', 'strict'])->with(['targeted', 'all']);

test('strict policy detects decoded unknowns even without a declared parent rule', function () {
    $result = Validator::make(['user.name' => 'required|string'])->strict()
        ->setSanitizers(['user' => ['jsonDecode']])
        ->validate(['user' => '{"name":"ok","is_admin":true}']);

    expect($result->fails())->toBeTrue()->and($result->errors())->toHaveKey('user.is_admin');
});

test('cast descendants agree with validated ancestors without restoring stripped data', function () {
    $builder = Validator::make([
        'rows' => 'array',
        'rows.*' => 'array',
        'rows.*.quantity' => 'required|integer',
        'rows.*.enabled' => 'required|boolean',
    ])->stripUnknown()->setCasts([
        'rows.2.quantity' => ['integer', static fn(int $quantity): int => $quantity + 1],
        'rows.*.quantity' => ['integer', static fn(int $quantity): int => $quantity * 2],
        'rows.*.enabled' => 'boolean',
    ]);
    $input = ['rows' => [
        2 => ['quantity' => '2', 'enabled' => '0', 'private' => true],
        'named' => ['quantity' => '4', 'enabled' => '1'],
    ]];
    $expectedRaw = [
        2 => ['quantity' => '2', 'enabled' => '0'],
        'named' => ['quantity' => '4', 'enabled' => '1'],
    ];
    $expectedTyped = [
        2 => ['quantity' => 6, 'enabled' => false],
        'named' => ['quantity' => 8, 'enabled' => true],
    ];

    foreach ([$builder, new CompiledValidator($builder)] as $validator) {
        $result = $validator->validate($input);

        expect($result->passes())->toBeTrue()
            ->and($result->validated()['rows'])->toBe($expectedRaw)
            ->and($result->safe()['rows'])->toBe($expectedRaw)
            ->and($result->validated()['rows.2'])->toBe($expectedRaw[2])
            ->and($result->safe()['rows.2'])->toBe($expectedRaw[2])
            ->and($result->typed()['rows'])->toBe($expectedTyped)
            ->and($result->typed()['rows.2'])->toBe($expectedTyped[2])
            ->and($result->typed()['rows.named'])->toBe($expectedTyped['named'])
            ->and($result->typed()['rows.2.quantity'])->toBe(6)
            ->and($result->typed()['rows.2.enabled'])->toBeFalse()
            ->and($result->typed())->not->toHaveKey('rows.2.private');
    }
});

test('wildcard casts keep leaf-only result projections flat', function () {
    $builder = Validator::make(['rows.*.quantity' => 'required|integer'])
        ->stripUnknown()
        ->setCasts(['rows.*.quantity' => 'integer']);
    foreach ([$builder, new CompiledValidator($builder)] as $validator) {
        $result = $validator->validate(['rows' => [2 => ['quantity' => '0', 'private' => true]]]);

        expect($result->passes())->toBeTrue()
            ->and($result->validated())->toBe(['rows.2.quantity' => '0'])
            ->and($result->typed())->toBe(['rows.2.quantity' => 0]);
    }
});

test('strict nested validation removes unknown descendants from unrelated array fields', function () {
    $builder = Validator::make([
        'user' => 'array',
        'meta.id' => 'integer',
    ])->strict()->setFailFast(false);
    $input = ['user' => ['private' => true], 'meta' => ['id' => 1]];

    foreach ([$builder, new CompiledValidator($builder)] as $validator) {
        $result = $validator->validate($input);

        expect($result->fails())->toBeTrue()
            ->and($result->hasError('user.private'))->toBeTrue()
            ->and($result->validated()['user'])->toBe([])
            ->and($result->safe()['user'])->toBe([])
            ->and($result->typed()['user'])->toBe([]);
    }
});

test('import-style parent array casts are consistent across reused validators', function () {
    $builder = Validator::make([
        'items' => 'required|array',
        'items.*.sku' => 'required|string',
        'items.*.quantity' => 'required|integer|min:1|max:20',
    ])->setCasts(['items.*.quantity' => 'integer'])->stripUnknown();
    $input = ['items' => [
        ['sku' => 'A', 'quantity' => '2', 'internal_price' => 0],
        ['sku' => 'B', 'quantity' => '3'],
    ], 'is_admin' => true];
    $expected = [
        ['sku' => 'A', 'quantity' => 2],
        ['sku' => 'B', 'quantity' => 3],
    ];
    $invalid = $input;
    $invalid['items'][1]['quantity'] = 0;

    foreach ([$builder, new CompiledValidator($builder)] as $validator) {
        $result = $validator->validate($input);
        expect($result->passes())->toBeTrue()
            ->and($result->typed()['items'])->toBe($expected)
            ->and($result->typed()['items.0.quantity'])->toBe(2)
            ->and($result->typed())->not->toHaveKey('is_admin')
            ->and($validator->validate($invalid)->fails())->toBeTrue()
            ->and($validator->validate($input)->typed()['items'])->toBe($expected);
    }
});

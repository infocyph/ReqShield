<?php

declare(strict_types=1);

use Infocyph\DBLayer\Connection\Connection;
use PHPUnit\Framework\Assert;

test('native DBLayer bridge targets the released 6.0 API', function () {
    expect((new ReflectionClass(Connection::class))->hasMethod('withRunwire'))->toBeTrue();
});

test('composer keeps native integrations optional and leaves ArrayKit constraints to DBLayer', function () {
    $composerFile = dirname(__DIR__, 3) . '/composer.json';
    $source = file_get_contents($composerFile);

    if ($source === false) {
        throw new RuntimeException('Unable to read the root Composer manifest.');
    }

    $manifest = json_decode($source, true, 512, JSON_THROW_ON_ERROR);

    Assert::assertIsArray($manifest);
    $development = $manifest['require-dev'];
    $conflict = $manifest['conflict'];
    $required = $manifest['require'];
    Assert::assertIsArray($development);
    Assert::assertIsArray($conflict);
    Assert::assertIsArray($required);

    expect($development['infocyph/dblayer'])->toBe('^6.2')
        ->and($development['infocyph/runwire'])->toBe('^4.0.1')
        ->and($conflict['infocyph/dblayer'])->toBe('<6.0')
        ->and($conflict)->not->toHaveKey('infocyph/arraykit')
        ->and($required['ext-ctype'])->toBe('*')
        ->and($required)->not->toHaveKey('infocyph/dblayer')
        ->and($required)->not->toHaveKey('infocyph/runwire')
        ->and($required)->not->toHaveKey('infocyph/arraykit');
});

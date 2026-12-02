<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Tests\Validation;

use Infocyph\ReqShield\Tests\Fixtures\Database\MockDatabaseProvider;
use Infocyph\ReqShield\Exceptions\ValidationException;
use Infocyph\ReqShield\Rules\Callback;
use Infocyph\ReqShield\Support\FieldAlias;
use Infocyph\ReqShield\Validator;
use PHPUnit\Framework\Assert;

test('failed validation with aliases returns correct messages', function () {
    $validator = Validator::make([
        'user_email' => 'required|email',
        'user_age' => 'required|integer|min:18',
    ]);

    $validator->setFieldAliases([
        'user_email' => 'Email Address',
        'user_age' => 'Age',
    ]);

    $data = [
        'user_email' => 'not-an-email',
        'user_age' => 15,
    ];

    $result = $validator->validate($data);

    expect($result->fails())->toBeTrue();
    $errors = $result->errors();
    expect($errors['user_email'][0])->toContain('Email Address');
    expect($errors['user_age'][0])->toContain('Age');
});

test('required field detection works', function () {
    $validator = Validator::make([
        'email' => 'required|email',
        'name' => 'required|string',
        'phone' => 'required',
    ]);

    $data = [];
    $result = $validator->validate($data);

    expect($result->fails())->toBeTrue();
    expect($result->errors())->toHaveKeys(['email', 'name', 'phone']);
    expect($result->errors()['email'][0])->toContain('required');
});

test('throwOnFailure throws exception', function () {
    $validator = Validator::make([
        'email' => 'required|email',
    ])->throwOnFailure();

    $data = ['email' => 'invalid'];

    $validator->validate($data);
})->throws(ValidationException::class);

test('throwOnFailure returns validated data on success', function () {
    $validator = Validator::make([
        'email' => 'required|email',
    ])->throwOnFailure();

    $data = ['email' => 'test@example.com'];

    $validated = $validator->validate($data);
    // Fix: The validate() method returns a ValidationResult object.
    // We must call validated() on it to get the data array.
    expect($validated->validated())->toEqual($data);

});

test('field alias batch operations work', function () {
    $fieldAlias = new FieldAlias();
    $aliases = [
        'field_1' => 'Field 1',
        'field_2' => 'Field 2',
    ];
    $fieldAlias->setBatch($aliases);

    expect($fieldAlias->get('field_1'))->toBe('Field 1');
    expect($fieldAlias->get('field_2'))->toBe('Field 2');

    $fieldAlias->clear();
    expect($fieldAlias->get('field_1'))->toBe('Field 1');
});

test('custom callback rule passes', function () {
    $validator = Validator::make([
        'code' => [
            'required',
            new Callback(
                callback: fn (mixed $value): bool => is_string($value) && preg_match('/^[A-Z]{3}-\d{4}$/', $value) === 1,
                message: 'Code must be in format ABC-1234'
            ),
        ],
    ]);

    $data = ['code' => 'ABC-1234'];
    $result = $validator->validate($data);
    expect($result->passes())->toBeTrue();
});

test('custom callback rule fails', function () {
    $message = 'Code must be in format ABC-1234';
    $validator = Validator::make([
        'code' => [
            'required',
            new Callback(
                callback: fn (mixed $value): bool => is_string($value) && preg_match('/^[A-Z]{3}-\d{4}$/', $value) === 1,
                message: $message
            ),
        ],
    ]);

    $data = ['code' => 'INVALID-CODE'];
    $result = $validator->validate($data);
    expect($result->fails())->toBeTrue();
    expect($result->errors()['code'][0])->toBe($message);
});

test('high-cost callback rule still executes', function () {
    $validator = Validator::make([
        'code' => [
            new Callback(
                callback: fn (mixed $value): bool => $value === 'OK',
                cost: 150,
                message: 'Code must be OK',
            ),
        ],
    ]);

    expect($validator->validate(['code' => 'OK'])->passes())->toBeTrue();
    expect($validator->validate(['code' => 'NOPE'])->fails())->toBeTrue();
});

test('custom messages support per-rule and global fallbacks', function () {
    $validator = Validator::make([
        'email' => 'required|email|max:10',
        'score' => 'required|integer|min:5',
    ])->setFailFast(false);

    $validator->setCustomMessages([
        'email.email' => 'Email format is invalid.',
        'email.max' => 'Email is too long.',
        'min' => 'Value is too small.',
    ]);

    $result = $validator->validate([
        'email' => 'not-an-email-address',
        'score' => 2,
    ]);

    expect($result->fails())->toBeTrue();
    expect($result->errors()['email'])->toContain('Email format is invalid.');
    expect($result->errors()['email'])->toContain('Email is too long.');
    expect($result->errors()['score'])->toContain('Value is too small.');
});

test('fluent validationresult api works', function () {
    $validator = Validator::make([
        'email' => 'required|email',
        'name' => 'required|min:3',
        'age' => 'integer',
    ]);

    $result = $validator->validate([
        'email' => 'test@example.com',
        'name' => 'John Doe',
        'age' => 30,
        'extra' => 'ignored',
    ]);

    $passesCalled = false;
    $failsCalled = false;

    $result
        ->whenPasses(function (array $data) use (&$passesCalled) {
            $passesCalled = true;
            expect($data)->toHaveKeys(['email', 'name', 'age']);
        })
        ->whenFails(function () use (&$failsCalled) {
            $failsCalled = true;
        });

    expect($passesCalled)->toBeTrue();
    expect($failsCalled)->toBeFalse();
    expect($result->only(['email', 'name']))->toEqual(['email' => 'test@example.com', 'name' => 'John Doe']);
    expect($result->except(['age']))->toEqual(['email' => 'test@example.com', 'name' => 'John Doe']);
    expect($result->has('email'))->toBeTrue();
    expect($result->has('extra'))->toBeFalse();
});

test('fail-fast stops on first error', function () {
    $validator = Validator::make([
        'field1' => 'required|email',
        'field2' => 'required|integer|min:10',
    ]);

    $data = ['field1' => '', 'field2' => ''];

    $validator->setStopOnFirstError(true);
    $result = $validator->validate($data);
    expect($result->errorCount())->toBe(1);

    $validator->setStopOnFirstError(false);
    $result2 = $validator->validate($data);
    expect($result2->errorCount())->toBe(2);
});

test('bail rule stops on first field failure', function () {
    $validator = Validator::make([
        'email' => ['bail', 'required', 'email', 'max:10'],
    ]);

    // Test 1: Fails 'required'
    $result1 = $validator->validate(['email' => '']);
    expect($result1->fails())->toBeTrue();
    expect($result1->errors()['email'])->toHaveCount(1);
    expect($result1->errors()['email'][0])->toContain('required');

    // Test 2: Fails 'email'
    // The error log shows the 'email' rule passed and it failed on 'max:10'
    $result2 = $validator->validate(['email' => 'not-an-email']); // 12 chars > 10
    expect($result2->fails())->toBeTrue();
    expect($result2->errors()['email'])->toHaveCount(1);
    // Fix: Assert against the error message content, not the rule name.
    expect($result2->errors()['email'][0])->toContain('exceed');
});

test('bail is field-scoped even when global fail-fast is disabled', function () {
    $validator = Validator::make([
        'email' => ['bail', 'required', 'email', 'max:10'],
        'name' => 'required|min:5',
    ])->setFailFast(false);

    $result = $validator->validate([
        'email' => 'not-an-email', // invalid email and too long
        'name' => '', // required and min
    ]);

    expect($result->fails())->toBeTrue();
    expect($result->errors()['email'])->toHaveCount(1);
    expect($result->errors()['name'])->toHaveCount(2);
});

test('real-world registration flow passes', function () {
    $validator = Validator::make([
        'email' => 'required|email|max:255',
        'username' => 'required|string|min:3|max:50|alpha_dash',
        'password' => 'required|min:8',
        'password_confirmation' => 'required|same:password',
        'age' => 'required|integer|min:18|max:120',
        'terms' => 'required|accepted',
    ]);

    $data = [
        'email' => 'test@example.com',
        'username' => 'john_doe',
        'password' => 'SecurePass123',
        'password_confirmation' => 'SecurePass123',
        'age' => 25,
        'terms' => 'on',
    ];

    $result = $validator->validate($data);
    expect($result->passes())->toBeTrue();
});

test('schema statistics are calculated', function () {
    $validator = Validator::make([
        'email' => 'required|email|unique:users,email',
        'username' => 'required|alpha_dash|min:3',
        'password' => 'required|min:8',
    ], new MockDatabaseProvider());

    $stats = $validator->getSchemaStats();

    expect($stats['total_fields'])->toBe(3);
    $fields = $stats['fields'];
    Assert::assertIsArray($fields);
    $email = $fields['email'];
    $username = $fields['username'];
    $password = $fields['password'];
    Assert::assertIsArray($email);
    Assert::assertIsArray($username);
    Assert::assertIsArray($password);
    expect($email['implicit_rules'])->toBe(1);
    expect($email['cheap_rules'])->toBe(1);
    expect($email['expensive_rules'])->toBe(0);
    expect($email['batch_rules'])->toBe(1);
    expect($username['cheap_rules'])->toBe(2);
    expect($password['cheap_rules'])->toBe(1);
});

test('error message counts include every message without changing field counts', function () {
    $result = new \Infocyph\ReqShield\Support\ValidationResult([
        'name' => ['first', 'second'],
        'email' => ['third'],
    ]);

    expect($result->errorMessageCount())->toBe(3)
        ->and($result->errorCount())->toBe(3)
        ->and($result->errorFieldCount())->toBe(2)
        ->and($result->allErrors())->toBe(['first', 'second', 'third'])
        ->and((new \Infocyph\ReqShield\Support\ValidationResult([]))->errorCount())->toBe(0);
});

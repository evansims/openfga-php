<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Models;

use OpenFGA\Models\JsonObject;

describe('JsonObject', function (): void {
    test('an empty array is written as an empty object', function (): void {
        expect(json_encode(JsonObject::from([])))->toBe('{}');
    });

    test('an array with string keys is returned unchanged', function (): void {
        $value = ['a' => 1];

        expect(JsonObject::from($value))->toBe($value);
    });

    test('a list is written as an object keyed by position', function (): void {
        expect(json_encode(JsonObject::from([0 => 'a', 1 => 'b'])))->toBe('{"0":"a","1":"b"}');
    });

    test('an array with integer keys that is not a list is returned unchanged', function (): void {
        $value = [1 => 'a'];

        expect(JsonObject::from($value))->toBe($value);
    });
});

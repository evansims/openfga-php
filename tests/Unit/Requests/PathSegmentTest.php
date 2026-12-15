<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Requests;

use OpenFGA\Exceptions\ClientException;
use OpenFGA\Requests\PathSegment;

describe('PathSegment', function (): void {
    test('encodes an ID as a single path segment', function (string $id, string $expected): void {
        expect(PathSegment::encode($id))->toBe($expected);
    })->with([
        'plain ULID' => ['01JABCDEF', '01JABCDEF'],
        'slash' => ['a/b', 'a%2Fb'],
        'percent' => ['50%', '50%25'],
        'space' => ['a b', 'a%20b'],
        'query and fragment' => ['a?b#c', 'a%3Fb%23c'],
        'non-ASCII' => ['é', '%C3%A9'],
    ]);

    test('rejects a store ID that is a dot segment', function (string $store): void {
        PathSegment::assertStore($store);
    })->with(['.', '..'])->throws(ClientException::class, 'Store ID cannot be "." or ".."');

    test('rejects a model ID that is a dot segment', function (string $model): void {
        PathSegment::assertModel($model);
    })->with(['.', '..'])->throws(ClientException::class, 'Authorization Model ID cannot be "." or ".."');

    test('accepts IDs that only contain dots alongside other characters', function (string $id): void {
        expect(static fn () => PathSegment::assertStore($id))->not->toThrow(ClientException::class);
        expect(static fn () => PathSegment::assertModel($id))->not->toThrow(ClientException::class);
    })->with(['...', 'a.b', '.a']);
});

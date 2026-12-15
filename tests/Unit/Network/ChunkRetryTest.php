<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use Nyholm\Psr7\Response;
use OpenFGA\Exceptions\{AuthenticationError, ClientError, NetworkError};
use OpenFGA\Network\ChunkRetry;
use RuntimeException;
use Throwable;

describe('ChunkRetry', function (): void {
    test('limits retries to 0 through 10', function (int $requested, int $expected): void {
        expect(ChunkRetry::retries($requested))->toBe($expected);
    })->with([[-1, 0], [0, 0], [3, 3], [10, 10], [11, 10], [50, 10]]);

    test('doubles the delay each attempt and caps it at 30 seconds', function (
        float $baseSeconds,
        int $attempt,
        int $expected,
    ): void {
        expect(ChunkRetry::delayMicroseconds($baseSeconds, $attempt))->toBe($expected);
    })->with([
        [1.0, 0, 1_000_000],
        [1.0, 3, 8_000_000],
        [1.0, 10, 30_000_000],
        [120.0, 0, 30_000_000],
        [0.0, 5, 0],
        [-1.0, 2, 0],
        [NAN, 0, 0],
    ]);

    test('retries only a 409, 429 or 5xx answer', function (int $status, bool $expected): void {
        $error = NetworkError::Unexpected->exception(response: new Response($status));

        expect(ChunkRetry::shouldRetry($error))->toBe($expected);
    })->with([
        [400, false],
        [401, false],
        [403, false],
        [404, false],
        [422, false],
        [409, true],
        [429, true],
        [500, true],
        [503, true],
        [599, true],
        [600, false],
    ]);

    test('does not retry an error that carries no server answer', function (Throwable $error): void {
        expect(ChunkRetry::shouldRetry($error))->toBeFalse();
    })->with([
        'a network exception without a response' => [
            fn () => NetworkError::Request->exception(context: ['message' => 'connection reset']),
        ],
        'an authentication exception' => [
            fn () => AuthenticationError::TokenInvalid->exception(response: new Response(503)),
        ],
        'a client exception' => [fn () => ClientError::Validation->exception(response: new Response(503))],
        'a runtime exception' => [fn () => new RuntimeException('unexpected')],
    ]);

    test('the limits are 10 retries and 30 seconds', function (): void {
        expect(ChunkRetry::MAX_RETRIES)->toBe(10);
        expect(ChunkRetry::MAX_DELAY_SECONDS)->toBe(30.0);
    });
});

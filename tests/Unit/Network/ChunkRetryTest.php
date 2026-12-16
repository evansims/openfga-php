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

    test('waits as long as Retry-After asks, up to 30 seconds', function (
        float $baseSeconds,
        int $attempt,
        array $headers,
        int $expected,
    ): void {
        $response = new Response(429, $headers);

        expect(ChunkRetry::delayMicroseconds($baseSeconds, $attempt, $response))->toBe($expected);
    })->with([
        'a delay of 3 seconds' => [1.0, 0, ['Retry-After' => '3'], 3_000_000],
        'a delay of 0' => [1.0, 3, ['Retry-After' => '0'], 0],
        'a delay shorter than the backoff' => [10.0, 2, ['Retry-After' => '1'], 1_000_000],
        'a huge delay' => [1.0, 0, ['Retry-After' => '99999'], 30_000_000],
        'a date far in the future' => [1.0, 0, ['Retry-After' => 'Wed, 16 Dec 2099 10:00:05 GMT'], 30_000_000],
        'a date in the past' => [1.0, 0, ['Retry-After' => 'Sun, 06 Nov 1994 08:49:37 GMT'], 0],
        'no header' => [1.0, 0, [], 1_000_000],
        'an unreadable header' => [1.0, 2, ['Retry-After' => 'soon'], 4_000_000],
    ]);

    test('backs off as before without a response', function (): void {
        expect(ChunkRetry::delayMicroseconds(1.0, 0, null))->toBe(1_000_000);
        expect(ChunkRetry::delayMicroseconds(1.0, 0))->toBe(1_000_000);
    });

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

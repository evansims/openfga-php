<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use const PHP_INT_MAX;
use const PHP_INT_MIN;

use DateTimeImmutable;
use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Network\RetryAfter;
use Psr\Http\Message\ResponseInterface;

describe('RetryAfter', function (): void {
    beforeEach(function (): void {
        $this->now = new DateTimeImmutable('2026-12-16T10:00:00Z');

        $this->response = static function (array $headers = []): ResponseInterface {
            $response = (new Psr17Factory)->createResponse(429);

            foreach ($headers as $name => $value) {
                $response = $response->withHeader($name, $value);
            }

            return $response;
        };
    });

    test('reads delta seconds', function (string $header, int $expected): void {
        expect(RetryAfter::milliseconds(($this->response)(['Retry-After' => $header]), $this->now))->toBe($expected);
    })->with([['2', 2000], ['0', 0], ['30', 30_000], ['007', 7000]]);

    test('caps a large delta at thirty seconds', function (string $header): void {
        expect(RetryAfter::milliseconds(($this->response)(['Retry-After' => $header]), $this->now))->toBe(30_000);
    })->with(['31', '99999', '999999999']);

    test('reads an HTTP date relative to now', function (string $header, int $expected): void {
        expect(RetryAfter::milliseconds(($this->response)(['Retry-After' => $header]), $this->now))->toBe($expected);
    })->with([
        'five seconds ahead' => ['Wed, 16 Dec 2026 10:00:05 GMT', 5000],
        'now' => ['Wed, 16 Dec 2026 10:00:00 GMT', 0],
        'far in the future' => ['Wed, 16 Dec 2099 10:00:05 GMT', 30_000],
        'in the past' => ['Wed, 16 Dec 2026 09:59:55 GMT', 0],
        'long ago' => ['Sun, 06 Nov 1994 08:49:37 GMT', 0],
    ]);

    test('reads an HTTP date relative to the current time when no time is given', function (): void {
        expect(RetryAfter::milliseconds(($this->response)(['Retry-After' => 'Wed, 16 Dec 2099 10:00:05 GMT'])))
            ->toBe(30_000);
        expect(RetryAfter::milliseconds(($this->response)(['Retry-After' => 'Sun, 06 Nov 1994 08:49:37 GMT'])))
            ->toBe(0);
    });

    test('treats an unreadable header as absent', function (string $header): void {
        expect(RetryAfter::milliseconds(($this->response)(['Retry-After' => $header]), $this->now))->toBeNull();
    })->with([
        'empty' => [''],
        'negative' => ['-1'],
        'a fraction' => ['1.5'],
        'an exponent' => ['1e3'],
        'a plus sign' => ['+5'],
        'a word' => ['soon'],
        'more than nine digits' => ['1000000000'],
        'twenty digits' => ['99999999999999999999'],
        'an RFC 850 date' => ['Sunday, 06-Nov-94 08:49:37 GMT'],
        'an asctime date' => ['Sun Nov  6 08:49:37 1994'],
        'a date that does not exist' => ['Fri, 30 Feb 2027 10:00:00 GMT'],
        'a date with the wrong weekday' => ['Thu, 16 Dec 2026 10:00:05 GMT'],
        'a date in another zone' => ['Wed, 16 Dec 2026 10:00:05 UTC'],
    ]);

    test('treats a value with surrounding whitespace or a null byte as absent', function (string $header): void {
        $response = test()->createMock(ResponseInterface::class);
        $response->method('getHeaders')->willReturn(['Retry-After' => [$header]]);

        expect(RetryAfter::milliseconds($response, $this->now))->toBeNull();
    })->with(['2 ', ' 2', "2\t", "5\0", "a\0b"]);

    test('treats a missing header as absent', function (): void {
        expect(RetryAfter::milliseconds(($this->response)(), $this->now))->toBeNull();
    });

    test('reads the header whatever the case of its name', function (string $name): void {
        expect(RetryAfter::milliseconds(($this->response)([$name => '3']), $this->now))->toBe(3000);
    })->with(['retry-after', 'RETRY-AFTER', 'Retry-After']);

    test('reads only the first value of the header', function (array $values, ?int $expected): void {
        expect(RetryAfter::milliseconds(($this->response)(['Retry-After' => $values]), $this->now))->toBe($expected);
    })->with([
        'two delays' => [['4', '9'], 4000],
        'an unreadable first value' => [['soon', '9'], null],
    ]);

    test('caps any wait to 0 through 30 seconds', function (int $milliseconds, int $expected): void {
        expect(RetryAfter::cap($milliseconds))->toBe($expected);
    })->with([
        [PHP_INT_MIN, 0],
        [-1, 0],
        [0, 0],
        [1500, 1500],
        [30_000, 30_000],
        [30_001, 30_000],
        [PHP_INT_MAX, 30_000],
    ]);

    test('the longest wait is 30 seconds', function (): void {
        expect(RetryAfter::MAX_DELAY_MS)->toBe(30_000);
    });
});

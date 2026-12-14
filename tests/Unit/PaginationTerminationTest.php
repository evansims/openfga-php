<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use RuntimeException;

use function OpenFGA\{changes, models, read};

function paginationResponder(callable $page): RecordingHttpClient
{
    return new RecordingHttpClient(static function (RequestInterface $request, int $n) use ($page): ResponseInterface {
        if (5 < $n) {
            throw new RuntimeException('runaway');
        }

        return RecordingHttpClient::json(200, $page($n));
    });
}

test('changes() returns when the final page is empty and repeats the token', function (): void {
    $http = paginationResponder(static fn (int $n): string => 1 === $n
        ? '{"changes":[{"tuple_key":{"user":"user:anne","relation":"viewer","object":"document:1"},"operation":"TUPLE_OPERATION_WRITE","timestamp":"2026-01-01T00:00:00Z"}],"continuation_token":"T1"}'
        : '{"changes":[],"continuation_token":"T1"}');

    expect(changes($http->client(), 'store-id'))->toHaveCount(1);
    expect($http->requests)->toHaveCount(2);
});

test('changes() returns after one request when the first page is empty', function (): void {
    $http = paginationResponder(static fn (): string => '{"changes":[],"continuation_token":"T1"}');

    expect(changes($http->client(), 'store-id'))->toBe([]);
    expect($http->requests)->toHaveCount(1);
});

test('read() stops when the server repeats the token', function (): void {
    $http = paginationResponder(static fn (): string => '{"tuples":[{"key":{"user":"user:a","relation":"viewer","object":"doc:1"},"timestamp":"2026-01-01T00:00:00Z"}],"continuation_token":"same-token"}');

    read($http->client(), 'store-id');
    expect($http->requests)->toHaveCount(2);
});

test('models() stops when the server repeats the token', function (): void {
    $http = paginationResponder(static fn (): string => '{"authorization_models":[],"continuation_token":"same-token"}');

    models($http->client(), 'store-id');
    expect($http->requests)->toHaveCount(2);
});

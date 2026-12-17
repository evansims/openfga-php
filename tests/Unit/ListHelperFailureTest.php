<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use OpenFGA\Exceptions\{ClientException, NetworkException};
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use Psr\Http\Message\ResponseInterface;

use function OpenFGA\{allowed, filter, objects, users};

test('objects() throws when the stream fails part-way', function (): void {
    $http = new RecordingHttpClient(static fn (): ResponseInterface => RecordingHttpClient::json(
        200,
        '{"result":{"object":"document:1"}}' . "\n" . '{"error":{"code":"internal_error","message":"deadline exceeded"}}' . "\n",
    ));

    expect(static fn (): array => objects('document', 'viewer', 'user:anne', $http->client(), 'store-id', 'model-id'))
        ->toThrow(NetworkException::class);
});

test('objects() throws when the request fails', function (): void {
    $http = new RecordingHttpClient(
        static fn (): ResponseInterface => RecordingHttpClient::json(500, '{"code":"internal_error","message":"boom"}'),
    );

    expect(static fn (): array => objects('document', 'viewer', 'user:anne', $http->client(), 'store-id', 'model-id'))
        ->toThrow(NetworkException::class);
});

test('users() throws when the request fails', function (): void {
    $http = new RecordingHttpClient(
        static fn (): ResponseInterface => RecordingHttpClient::json(500, '{"code":"internal_error","message":"boom"}'),
    );

    expect(
        static fn (): array => users('document:1', 'viewer', filter('user'), $http->client(), 'store-id', 'model-id'),
    )
        ->toThrow(NetworkException::class);
});

test('objects() and users() throw ClientException without a client', function (): void {
    expect(static fn (): array => objects('document', 'viewer', 'user:anne'))
        ->toThrow(ClientException::class);

    expect(static fn (): array => users('document:1', 'viewer', filter('user')))
        ->toThrow(ClientException::class);
});

test('allowed() still returns false when the request fails', function (): void {
    $http = new RecordingHttpClient(
        static fn (): ResponseInterface => RecordingHttpClient::json(500, '{"code":"internal_error","message":"boom"}'),
    );

    expect(
        allowed(
            user: 'user:anne',
            relation: 'viewer',
            object: 'document:1',
            client: $http->client(),
            store: 'store-id',
            model: 'model-id',
        ),
    )
        ->toBeFalse();
});

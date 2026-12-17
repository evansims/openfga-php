<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use OpenFGA\Exceptions\{NetworkError, NetworkException};
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use RuntimeException;

use function array_key_exists;
use function array_map;
use function is_array;
use function is_string;
use function json_decode;
use function json_encode;
use function OpenFGA\{changes, models, read};
use function parse_str;

function paginationResponder(callable $page): RecordingHttpClient
{
    return new RecordingHttpClient(static function (RequestInterface $request, int $n) use ($page): ResponseInterface {
        if (5 < $n) {
            throw new RuntimeException('runaway');
        }

        return RecordingHttpClient::json(200, $page($n));
    });
}

function pagesWithTokens(array $tokens, string $listing = 'tuples'): RecordingHttpClient
{
    $items = [
        'tuples' => ['key' => ['user' => 'user:a', 'relation' => 'viewer', 'object' => 'doc:1'],
            'timestamp' => '2026-01-01T00:00:00Z'],
        'changes' => ['tuple_key' => ['user' => 'user:a', 'relation' => 'viewer', 'object' => 'doc:1'],
            'operation' => 'TUPLE_OPERATION_WRITE', 'timestamp' => '2026-01-01T00:00:00Z'],
        'authorization_models' => ['id' => 'model-1', 'schema_version' => '1.1',
            'type_definitions' => [['type' => 'user']]],
    ];

    return paginationResponder(static function (int $n) use ($tokens, $listing, $items): string {
        $page = [$listing => [$items[$listing]]];

        if (array_key_exists($n - 1, $tokens) && null !== $tokens[$n - 1]) {
            $page['continuation_token'] = $tokens[$n - 1];
        }

        return (string) json_encode($page);
    });
}

function sentToken(RequestInterface $request): ?string
{
    parse_str($request->getUri()->getQuery(), $query);
    $body = json_decode((string) $request->getBody(), true);
    $token = $query['continuation_token'] ?? (is_array($body) ? $body['continuation_token'] ?? null : null);

    return is_string($token) ? $token : null;
}

dataset('listings', [
    'read()' => ['tuples', static fn ($client) => read(client: $client, store: 'store-1')],
    'changes()' => ['changes', static fn ($client) => changes(client: $client, store: 'store-1')],
    'models()' => ['authorization_models', static fn ($client) => models(client: $client, store: 'store-1')],
]);

dataset('repeated tokens', [
    'the same token twice' => [['a', 'a'], 2],
    'a cycle of two' => [['a', 'b', 'a'], 3],
    'a cycle after progress' => [['a', 'b', 'c', 'b'], 4],
]);

test('read() fails when an earlier token comes back', function (array $tokens, int $requests): void {
    $http = pagesWithTokens($tokens);

    expect(fn () => read(client: $http->client(), store: 'store-1'))
        ->toThrow(NetworkException::class, 'already returned');
    expect($http->requests)->toHaveCount($requests);
})->with('repeated tokens');

test('models() fails when an earlier token comes back', function (array $tokens, int $requests): void {
    $http = pagesWithTokens($tokens, 'authorization_models');

    expect(fn () => models(client: $http->client(), store: 'store-1'))
        ->toThrow(NetworkException::class, 'already returned');
    expect($http->requests)->toHaveCount($requests);
})->with('repeated tokens');

test('changes() fails when an earlier token comes back on a page of changes', function (
    array $tokens,
    int $requests,
): void {
    $http = pagesWithTokens($tokens, 'changes');

    expect(fn () => changes(client: $http->client(), store: 'store-1'))
        ->toThrow(NetworkException::class, 'already returned');
    expect($http->requests)->toHaveCount($requests);
})->with('repeated tokens');

test('a repeated token fails as an unexpected network error that does not carry the token', function (
    string $listing,
    callable $list,
): void {
    $http = pagesWithTokens(['tok-7f3a', 'tok-7f3a'], $listing);

    try {
        $list($http->client());
        $exception = null;
    } catch (NetworkException $caught) {
        $exception = $caught;
    }

    expect($exception)->toBeInstanceOf(NetworkException::class);
    expect($exception->kind())->toBe(NetworkError::Unexpected);
    expect($exception->getMessage())->not->toContain('tok-7f3a');
    expect((string) json_encode($exception->context()))->not->toContain('tok-7f3a');
})->with('listings');

test('each page asks for the token the page before it returned', function (string $listing, callable $list): void {
    $http = pagesWithTokens(['a', 'b', null], $listing);

    expect($list($http->client()))->toHaveCount(3);
    expect(array_map(sentToken(...), $http->requests))->toBe([null, 'a', 'b']);
})->with('listings');

test('a listing whose tokens never repeat finishes', function (array $tokens): void {
    $http = pagesWithTokens($tokens);

    expect(read(client: $http->client(), store: 'store-1'))->toHaveCount(3);
    expect($http->requests)->toHaveCount(3);
})->with([
    'ending on an empty token' => [['a', 'b', '']],
    'ending on a missing token' => [['a', 'b', null]],
]);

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

test('read() fails when the server repeats the token', function (): void {
    $http = paginationResponder(static fn (): string => '{"tuples":[{"key":{"user":"user:a","relation":"viewer",'
        . '"object":"doc:1"},"timestamp":"2026-01-01T00:00:00Z"}],"continuation_token":"same-token"}');

    expect(fn () => read($http->client(), 'store-id'))->toThrow(NetworkException::class, 'already returned');
    expect($http->requests)->toHaveCount(2);
});

test('models() fails when the server repeats the token', function (): void {
    $http = paginationResponder(
        static fn (): string => '{"authorization_models":[],"continuation_token":"same-token"}',
    );

    expect(fn () => models($http->client(), 'store-id'))->toThrow(NetworkException::class, 'already returned');
    expect($http->requests)->toHaveCount(2);
});

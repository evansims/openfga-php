<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Requests;

use Closure;
use DateTimeImmutable;
use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Exceptions\ClientException;
use OpenFGA\Models\{BatchCheckItem, TupleKey};
use OpenFGA\Models\Collections\{Assertions, BatchCheckItems, TypeDefinitions, UserTypeFilters};
use OpenFGA\Requests\{BatchCheckRequest, CheckRequest, CreateAuthorizationModelRequest, DeleteStoreRequest, ExpandRequest, GetAuthorizationModelRequest, GetStoreRequest, ListAuthorizationModelsRequest, ListObjectsRequest, ListTupleChangesRequest, ListUsersRequest, ReadAssertionsRequest, ReadTuplesRequest, RequestInterface, StreamedListObjectsRequest, WriteAssertionsRequest, WriteTuplesRequest};

dataset('requests with IDs in the path', [
    'BatchCheckRequest' => [static fn (string $store, string $model): RequestInterface => new BatchCheckRequest(
        store: $store,
        model: 'model-1',
        checks: new BatchCheckItems([new BatchCheckItem(
            tupleKey: new TupleKey('user:anne', 'reader', 'document:budget'),
            correlationId: 'check-1',
        )]),
    ), false],
    'CheckRequest' => [static fn (string $store, string $model): RequestInterface => new CheckRequest(
        store: $store,
        model: 'model-1',
        tupleKey: new TupleKey('user:anne', 'reader', 'document:budget'),
    ), false],
    'CreateAuthorizationModelRequest' => [static fn (
        string $store,
        string $model,
    ): RequestInterface => new CreateAuthorizationModelRequest(
        store: $store,
        typeDefinitions: new TypeDefinitions,
    ), false],
    'DeleteStoreRequest' => [static fn (string $store, string $model): RequestInterface => new DeleteStoreRequest(
        store: $store,
    ), false],
    'ExpandRequest' => [static fn (string $store, string $model): RequestInterface => new ExpandRequest(
        store: $store,
        tupleKey: new TupleKey('user:anne', 'reader', 'document:budget'),
        model: 'model-1',
    ), false],
    'GetAuthorizationModelRequest' => [static fn (
        string $store,
        string $model,
    ): RequestInterface => new GetAuthorizationModelRequest(
        store: $store,
        model: $model,
    ), true],
    'GetStoreRequest' => [static fn (string $store, string $model): RequestInterface => new GetStoreRequest(
        store: $store,
    ), false],
    'ListAuthorizationModelsRequest' => [static fn (
        string $store,
        string $model,
    ): RequestInterface => new ListAuthorizationModelsRequest(
        store: $store,
        pageSize: 10,
    ), false],
    'ListObjectsRequest' => [static fn (string $store, string $model): RequestInterface => new ListObjectsRequest(
        store: $store,
        type: 'document',
        relation: 'reader',
        user: 'user:anne',
        model: 'model-1',
    ), false],
    'ListTupleChangesRequest' => [static fn (
        string $store,
        string $model,
    ): RequestInterface => new ListTupleChangesRequest(
        store: $store,
        pageSize: 10,
        startTime: new DateTimeImmutable('2026-01-01T00:00:00Z'),
    ), false],
    'ListUsersRequest' => [static fn (string $store, string $model): RequestInterface => new ListUsersRequest(
        store: $store,
        model: 'model-1',
        object: 'document:budget',
        relation: 'reader',
        userFilters: new UserTypeFilters,
    ), false],
    'ReadAssertionsRequest' => [static fn (string $store, string $model): RequestInterface => new ReadAssertionsRequest(
        store: $store,
        model: $model,
    ), true],
    'ReadTuplesRequest' => [static fn (string $store, string $model): RequestInterface => new ReadTuplesRequest(
        store: $store,
        tupleKey: new TupleKey('user:anne', 'reader', 'document:budget'),
    ), false],
    'StreamedListObjectsRequest' => [static fn (
        string $store,
        string $model,
    ): RequestInterface => new StreamedListObjectsRequest(
        store: $store,
        type: 'document',
        relation: 'reader',
        user: 'user:anne',
        model: 'model-1',
    ), false],
    'WriteAssertionsRequest' => [static fn (
        string $store,
        string $model,
    ): RequestInterface => new WriteAssertionsRequest(
        assertions: new Assertions,
        store: $store,
        model: $model,
    ), true],
    'WriteTuplesRequest' => [static fn (string $store, string $model): RequestInterface => new WriteTuplesRequest(
        store: $store,
        model: 'model-1',
    ), false],
]);

describe('Request path encoding', function (): void {
    test('encodes the store ID, and the model ID where the path has one, as single path segments', function (Closure $build, bool $modelInPath): void {
        $url = $build('a/b?c', 'm/n')->getRequest(new Psr17Factory)->getUrl();

        expect($url)->toContain('/stores/a%2Fb%3Fc');
        expect($url)->not->toContain('a/b');

        if ($modelInPath) {
            expect($url)->toContain('/m%2Fn');
            expect($url)->not->toContain('m/n');
        }
    })->with('requests with IDs in the path');

    test('rejects a store ID of ".."', function (Closure $build): void {
        $build('..', 'model-1');
    })->with('requests with IDs in the path')->throws(ClientException::class);

    test('rejects a model ID of ".." where the path has one', function (Closure $build): void {
        $build('store-1', '..');
    })->with([
        'GetAuthorizationModelRequest' => [
            static fn (string $store, string $model): GetAuthorizationModelRequest => new GetAuthorizationModelRequest(
                store: $store,
                model: $model,
            ),
        ],
        'ReadAssertionsRequest' => [
            static fn (string $store, string $model): ReadAssertionsRequest => new ReadAssertionsRequest(
                store: $store,
                model: $model,
            ),
        ],
        'WriteAssertionsRequest' => [
            static fn (string $store, string $model): WriteAssertionsRequest => new WriteAssertionsRequest(
                assertions: new Assertions,
                store: $store,
                model: $model,
            ),
        ],
    ])->throws(ClientException::class);
});

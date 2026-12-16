<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use OpenFGA\Exceptions\{ClientError, ClientException, NetworkException};
use OpenFGA\Messages;
use OpenFGA\Models\RelationshipCondition;
use OpenFGA\Results\FailureInterface;
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use RuntimeException;

use function OpenFGA\{trans, tuple, tuples, writes};

test('a rejected transactional write is a Failure', function (int $status): void {
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json($status, '{"code":"error","message":"rejected"}'));
    $result = $http->client()->writeTuples(store: 'store-id', model: 'model-id', writes: tuples(tuple('user:anne', 'viewer', 'document:1')));

    expect($result)->toBeInstanceOf(FailureInterface::class);
})->with([400, 401, 403, 500]);

test('a transactional write that never reaches the server is a Failure', function (): void {
    $http = new RecordingHttpClient(fn () => throw new RuntimeException('connection reset'));
    $result = $http->client()->writeTuples(store: 'store-id', model: 'model-id', deletes: tuples(tuple('user:anne', 'viewer', 'document:1')));

    expect($result)->toBeInstanceOf(FailureInterface::class);
});

test('grant(), revoke(), write() and delete() throw when the server rejects the write', function (string $helper): void {
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(500, '{"code":"internal_error","message":"boom"}'));

    expect(fn () => ('OpenFGA\\' . $helper)(tuple('user:anne', 'viewer', 'document:1'), $http->client(), 'store-id', 'model-id'))->toThrow(NetworkException::class);
})->with(['grant', 'revoke', 'write', 'delete']);

test('a non-transactional write with no confirmed chunk is a Failure', function (bool $stopOnFirstError): void {
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(500, '{"code":"internal_error","message":"boom"}'));
    $result = $http->client()->writeTuples(store: 'store-id', model: 'model-id', writes: tuples(tuple('user:a', 'viewer', 'document:1'), tuple('user:b', 'viewer', 'document:1')), transactional: false, maxTuplesPerChunk: 1, stopOnFirstError: $stopOnFirstError);

    expect($result)->toBeInstanceOf(FailureInterface::class);
})->with([false, true]);

test('a non-transactional write with one confirmed chunk is a Success that lists the failure', function (): void {
    $http = new RecordingHttpClient(fn ($r, int $n) => 1 === $n ? RecordingHttpClient::json(200, '{}') : RecordingHttpClient::json(500, '{"code":"internal_error","message":"boom"}'));
    $response = $http->client()->writeTuples(store: 'store-id', model: 'model-id', writes: tuples(tuple('user:a', 'viewer', 'document:1'), tuple('user:b', 'viewer', 'document:1')), transactional: false, maxTuplesPerChunk: 1)->unwrap();

    expect($response->getSuccessfulChunks())->toBe(1);
    expect($response->getFailedChunks())->toBe(1);
});

test('writes() throws when the batch fails completely', function (): void {
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(500, '{"code":"internal_error","message":"boom"}'));

    expect(fn () => writes($http->client(), 'store-id', 'model-id', writes: tuples(tuple('user:a', 'viewer', 'document:1'), tuple('user:b', 'viewer', 'document:1')), maxTuplesPerChunk: 1))->toThrow(NetworkException::class);
});

test('writing and deleting one tuple with different conditions is a Failure that sends nothing', function (): void {
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{}'));

    $result = $http->client()->writeTuples(
        store: 'store-id',
        model: 'model-id',
        writes: tuples(tuple('user:anne', 'viewer', 'document:1', new RelationshipCondition('in_region', [
            'allowed' => ['fr'],
        ]))),
        deletes: tuples(tuple('user:anne', 'viewer', 'document:1', new RelationshipCondition('in_region', [
            'allowed' => ['us', 'ca'],
        ]))),
    );

    expect($result)->toBeInstanceOf(FailureInterface::class);
    expect($result->err())->toBeInstanceOf(ClientException::class);
    expect($result->err()->kind())->toBe(ClientError::Validation);
    expect($result->err()->getMessage())->toBe(trans(Messages::TUPLE_WRITE_DELETE_CONFLICT, [
        'user' => 'user:anne',
        'relation' => 'viewer',
        'object' => 'document:1',
    ]));
    expect($http->requests)->toBe([]);
});

test('writing one tuple twice with different conditions is a Failure that sends nothing', function (): void {
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{}'));

    $result = $http->client()->writeTuples(
        store: 'store-id',
        model: 'model-id',
        writes: tuples(
            tuple('user:anne', 'viewer', 'document:1', new RelationshipCondition('in_region', ['allowed' => ['fr']])),
            tuple('user:anne', 'viewer', 'document:1', new RelationshipCondition('in_region', ['allowed' => ['us']])),
        ),
    );

    expect($result)->toBeInstanceOf(FailureInterface::class);
    expect($result->err())->toBeInstanceOf(ClientException::class);
    expect($result->err()->kind())->toBe(ClientError::Validation);
    expect($result->err()->getMessage())->toBe(trans(Messages::TUPLE_WRITTEN_TWICE, [
        'user' => 'user:anne',
        'relation' => 'viewer',
        'object' => 'document:1',
    ]));
    expect($http->requests)->toBe([]);
});

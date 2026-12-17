<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use Exception;
use OpenFGA\Exceptions\{ClientError, NetworkError, NetworkException};
use OpenFGA\Messages;
use OpenFGA\Repositories\StoreRepositoryInterface;
use OpenFGA\Results\Failure;
use OpenFGA\Services\StoreService;
use OpenFGA\Tests\Support\Http\RecordingHttpClient;

use function OpenFGA\trans;
use function sprintf;

function storeNotFoundServer(): RecordingHttpClient
{
    return new RecordingHttpClient(static fn () => RecordingHttpClient::json(
        404,
        '{"code":"store_id_not_found","message":"Store ID not found"}',
    ));
}

function expectStoreNotFound(mixed $result): void
{
    expect($result)->toBeInstanceOf(Failure::class);

    $error = $result->err();

    expect($error)->toBeInstanceOf(NetworkException::class);
    expect($error->kind())->toBe(NetworkError::UndefinedEndpoint);
    expect($error->getMessage())->toBe(sprintf(trans(Messages::STORE_NOT_FOUND), '01ARZ3NDEKTSV4RRFFQ69G5FAV'));
    expect($error->request())->not->toBeNull();
    expect($error->request()->getMethod())->toBe('GET');
    expect($error->response()?->getStatusCode())->toBe(404);
    expect($error->context()['error'] ?? null)->toBe('Store ID not found');
    expect($error->context()['code'] ?? null)->toBe('store_id_not_found');
    expect($error->getPrevious())->toBeInstanceOf(NetworkException::class);
    expect($error->previous())->toBe($error->getPrevious());
    expect($error->getPrevious()->kind())->toBe(NetworkError::UndefinedEndpoint);
    expect($error->getPrevious()->response())->toBe($error->response());
}

test('getStore() for a missing store keeps the request, response, and server error', function (): void {
    $http = storeNotFoundServer();

    expectStoreNotFound($http->client()->getStore(store: '01ARZ3NDEKTSV4RRFFQ69G5FAV'));
    expect($http->requests)->toHaveCount(1);
});

test('deleteStore() for a missing store keeps the server error and sends no delete', function (): void {
    $http = storeNotFoundServer();

    expectStoreNotFound($http->client()->deleteStore(store: '01ARZ3NDEKTSV4RRFFQ69G5FAV'));
    expect($http->requests)->toHaveCount(1);
    expect($http->requests[0]->getMethod())->toBe('GET');
});

test('getStore() keeps a failure that is not a 404 even when it says not found', function (): void {
    $http = new RecordingHttpClient(static fn () => RecordingHttpClient::json(
        400,
        '{"code":"authorization_model_not_found","message":"Authorization Model \'x\' not found"}',
    ));

    $error = $http->client()->getStore(store: '01ARZ3NDEKTSV4RRFFQ69G5FAV')->err();

    expect($error)->toBeInstanceOf(NetworkException::class);
    expect($error->kind())->toBe(NetworkError::Invalid);
    expect($error->context()['error'] ?? null)->toBe("Authorization Model 'x' not found");
    expect($error->context()['code'] ?? null)->toBe('authorization_model_not_found');
    expect($error->response()?->getStatusCode())->toBe(400);
    expect($error->getPrevious())->toBeNull();
});

test('getStore() keeps a 404 that is not the server\'s store-not-found answer', function (): void {
    $http = new RecordingHttpClient(static fn () => RecordingHttpClient::json(
        404,
        '{"code":"undefined_endpoint","message":"Not Found"}',
    ));

    $error = $http->client()->getStore(store: '01ARZ3NDEKTSV4RRFFQ69G5FAV')->err();

    expect($error)->toBeInstanceOf(NetworkException::class);
    expect($error->kind())->toBe(NetworkError::UndefinedEndpoint);
    expect($error->getMessage())->not->toContain('01ARZ3NDEKTSV4RRFFQ69G5FAV');
    expect($error->context()['code'] ?? null)->toBe('undefined_endpoint');
    expect($error->getPrevious())->toBeNull();
});

test('findStore() passes through any failure but the store-not-found code', function (Exception $original): void {
    $repository = $this->createStub(StoreRepositoryInterface::class);
    $repository->method('get')->willReturn(new Failure($original));

    expect((new StoreService($repository))->findStore('store-123')->err())->toBe($original);
})->with([
    'an exception that mentions 404' => [new Exception('Error: 404 Not Found')],
    'an exception that says not found' => [new Exception('authorization model not found')],
    'a client error that says not found' => [
        ClientError::Validation->exception(context: ['message' => 'model not found']),
    ],
    'a 403 that says not found' => [NetworkError::Forbidden->exception(context: ['message' => 'store not found'])],
    'a 404 with another code' => [
        NetworkError::UndefinedEndpoint->exception(context: ['error' => 'Not Found', 'code' => 'undefined_endpoint']),
    ],
    'a 404 with no code' => [NetworkError::UndefinedEndpoint->exception(context: ['error' => 'Not Found'])],
]);

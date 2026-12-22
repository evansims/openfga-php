<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Services;

use Closure;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use OpenFGA\AuthZen\Models\{Action, Resource, ResourceFilter, Subject, SubjectFilter};
use OpenFGA\AuthZen\Models\Collections\EvaluationItems;
use OpenFGA\AuthZen\Requests\{
    ActionSearchRequest,
    ConfigurationRequest,
    EvaluationRequest,
    EvaluationsRequest,
    ResourceSearchRequest,
    SubjectSearchRequest,
};
use OpenFGA\Exceptions\{NetworkError, NetworkException};
use OpenFGA\Models\BatchCheckItem;
use OpenFGA\Models\Collections\{Assertions, BatchCheckItems, TypeDefinitions, UserTypeFilters};
use OpenFGA\Models\{TypeDefinition, UserTypeFilter};
use OpenFGA\Network\{RequestContext, RequestManager, RequestMethod};
use OpenFGA\Requests\{
    BatchCheckRequest,
    CheckRequest,
    CreateAuthorizationModelRequest,
    CreateStoreRequest,
    DeleteStoreRequest,
    ExpandRequest,
    GetAuthorizationModelRequest,
    GetStoreRequest,
    ListAuthorizationModelsRequest,
    ListObjectsRequest,
    ListStoresRequest,
    ListTupleChangesRequest,
    ListUsersRequest,
    ReadAssertionsRequest,
    ReadTuplesRequest,
    RequestInterface as ClientRequestInterface,
    StreamedListObjectsRequest,
    WriteAssertionsRequest,
    WriteTuplesRequest,
};
use OpenFGA\Services\HttpService;
use OpenFGA\Tests\Support\Http\{AsyncHttpClient, RecordingHttpClient};
use Psr\Http\Message\{ResponseInterface, StreamFactoryInterface, StreamInterface};
use RuntimeException;

use function OpenFGA\{tuple, tuples};
use function str_pad;
use function strlen;

/**
 * Pad a JSON body with spaces to an exact size.
 *
 * @param string $json  The body (for example '{"allowed":true}')
 * @param int    $bytes The size to pad it to
 */
function paddedJson(string $json, int $bytes): string
{
    return str_pad($json, $bytes);
}

/**
 * Build a service over an SDK request manager that sends through the given HTTP client.
 *
 * @param RecordingHttpClient $http The recorder
 */
function limitedService(RecordingHttpClient $http): HttpService
{
    $factory = new Psr17Factory;

    return new HttpService(new RequestManager(
        url: 'https://fga.example.test',
        maxRetries: 0,
        httpClient: $http,
        httpResponseFactory: $factory,
        httpStreamFactory: $factory,
        httpRequestFactory: $factory,
    ));
}

/**
 * Build a request of the application's own.
 *
 * @param int|null $ceiling The ceiling its context sets, or null for a context built without one
 */
function ownRequest(?int $ceiling): ClientRequestInterface
{
    return new class($ceiling) implements ClientRequestInterface {
        public function __construct(private readonly ?int $ceiling)
        {
        }

        public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
        {
            return null === $this->ceiling
                ? new RequestContext(RequestMethod::GET, '/stores/store-id/check')
                : new RequestContext(RequestMethod::GET, '/stores/store-id/check', maxResponseBytes: $this->ceiling);
        }
    };
}

const OPERATION_LIMIT_MESSAGE = 'The response is larger than 1048576 bytes, the limit for this operation, which '
    . "httpMaxResponseBytes cannot raise. Check that the client's URL points to your OpenFGA server";

test('a check answered with more than 1 MiB fails although the client allows 16 MiB', function (int $status): void {
    $http = new RecordingHttpClient(
        static fn (): ResponseInterface => RecordingHttpClient::json($status, paddedJson('{"allowed":true}', 1_048_577)),
    );

    $error = $http->client(options: ['httpMaxResponseBytes' => 16_777_216])
        ->check('store-id', 'model-id', tuple('user:anne', 'viewer', 'document:roadmap'))
        ->err();

    expect($error)->toBeInstanceOf(NetworkException::class);
    expect($error->kind())->toBe(NetworkError::Unexpected);
    expect($error->context()['message'])->toBe(OPERATION_LIMIT_MESSAGE);
    expect($error->response()->getStatusCode())->toBe($status);
})->with(['an answer' => [200], 'an error response' => [400]]);

test('a check answered with exactly 1 MiB succeeds', function (): void {
    $http = new RecordingHttpClient(
        static fn (): ResponseInterface => RecordingHttpClient::json(200, paddedJson('{"allowed":true}', 1_048_576)),
    );

    $result = $http->client()->check('store-id', 'model-id', tuple('user:anne', 'viewer', 'document:roadmap'));

    expect($result->unwrap()->getAllowed())->toBeTrue();
});

test('a client limit at or below 1 MiB applies to a check and is the one named', function (int $limit): void {
    $http = new RecordingHttpClient(
        static fn (): ResponseInterface => RecordingHttpClient::json(200, paddedJson('{"allowed":true}', $limit + 1)),
    );

    $error = $http->client(options: ['httpMaxResponseBytes' => $limit])
        ->check('store-id', 'model-id', tuple('user:anne', 'viewer', 'document:roadmap'))
        ->err();

    expect($error->context()['message'])->toBe("The response is larger than the limit of {$limit} bytes");
})->with([1024, 1_048_576]);

test('a page of tuples of 2 MiB succeeds', function (): void {
    $body = paddedJson('{"tuples":[],"continuation_token":""}', 2_097_152);
    $http = new RecordingHttpClient(static fn (): ResponseInterface => RecordingHttpClient::json(200, $body));

    $result = $http->client()->readTuples('store-id', tuple('user:anne', 'viewer', 'document:roadmap'));

    expect(strlen($body))->toBe(2_097_152);
    expect($result->succeeded())->toBeTrue();
});

test('a check whose declared length is over 1 MiB fails without reading the body', function (): void {
    $body = $this->createStub(StreamInterface::class);

    foreach (['read', 'getContents', '__toString', 'rewind'] as $method) {
        $body->method($method)->willThrowException(new RuntimeException('the body was read'));
    }

    $http = new RecordingHttpClient(
        static fn (): ResponseInterface => new Response(200, ['Content-Length' => '1048577'], $body),
    );

    $error = $http->client()
        ->check('store-id', 'model-id', tuple('user:anne', 'viewer', 'document:roadmap'))
        ->err();

    expect($error->kind())->toBe(NetworkError::Unexpected);
    expect($error->context()['message'])->toBe(OPERATION_LIMIT_MESSAGE);
});

test('each chunk of a write sent concurrently is held to 1 MiB', function (): void {
    $http = new AsyncHttpClient(
        static fn (): ResponseInterface => RecordingHttpClient::json(200, paddedJson('{}', 1_048_577)),
    );
    $factory = new Psr17Factory;
    $service = new HttpService(new RequestManager(
        url: 'https://fga.example.test',
        maxRetries: 0,
        httpClient: $http,
        httpResponseFactory: $factory,
        httpStreamFactory: $factory,
        httpRequestFactory: $factory,
    ));
    $write = new WriteTuplesRequest('store-id', 'model-id', tuples(
        tuple('user:anne', 'viewer', 'document:roadmap'),
        tuple('user:beth', 'viewer', 'document:roadmap'),
    ));

    $results = $service->sendAll($write->chunk(1));

    expect($results)->toHaveCount(2);

    foreach ($results as [, $outcome]) {
        expect($outcome)->toBeInstanceOf(NetworkException::class);
        expect($outcome->context()['message'])->toBe(OPERATION_LIMIT_MESSAGE);
    }
});

test('a request of your own without a ceiling gets the client limit', function (): void {
    $http = new RecordingHttpClient(
        static fn (): ResponseInterface => RecordingHttpClient::json(200, paddedJson('{}', 2_097_152)),
    );

    expect(limitedService($http)->send(ownRequest(null))->getStatusCode())->toBe(200);
});

test('a ceiling below one byte counts as one byte', function (int $ceiling): void {
    $http = new RecordingHttpClient(static fn (): ResponseInterface => RecordingHttpClient::json(200, '{}'));

    expect(static fn () => limitedService($http)->send(ownRequest($ceiling)))
        ->toThrow(NetworkException::class, 'larger than 1 bytes');
})->with([0, -1]);

test('an operation whose answers are always small has a ceiling of 1 MiB', function (Closure $request): void {
    expect($request()->getRequest(new Psr17Factory)->maxResponseBytes())->toBe(1_048_576);
})->with([
    'check' => [static fn () => new CheckRequest('store-id', 'model-id', tuple('user:anne', 'viewer', 'document:roadmap'))],
    'transactional write' => [static fn () => new WriteTuplesRequest('store-id', 'model-id', tuples(tuple('user:anne', 'viewer', 'document:roadmap')))],
    'non-transactional write' => [static fn () => new WriteTuplesRequest(
        store: 'store-id',
        model: 'model-id',
        writes: tuples(tuple('user:anne', 'viewer', 'document:roadmap')),
        transactional: false,
    )],
    'create store' => [static fn () => new CreateStoreRequest('documents')],
    'get store' => [static fn () => new GetStoreRequest('store-id')],
    'delete store' => [static fn () => new DeleteStoreRequest('store-id')],
    'create authorization model' => [static fn () => new CreateAuthorizationModelRequest(
        'store-id',
        new TypeDefinitions([new TypeDefinition('user')]),
    )],
    'write assertions' => [static fn () => new WriteAssertionsRequest(new Assertions, 'store-id', 'model-id')],
    'AuthZEN evaluation' => [static fn () => new EvaluationRequest(
        'store-id',
        new Subject('user', 'anne'),
        new Action('viewer'),
        new Resource('document', 'roadmap'),
    )],
]);

test('an operation whose answers can be large has no ceiling', function (Closure $request): void {
    expect($request()->getRequest(new Psr17Factory)->maxResponseBytes())->toBeNull();
})->with([
    'batch check' => [static fn () => new BatchCheckRequest('store-id', 'model-id', new BatchCheckItems([
        new BatchCheckItem(tuple('user:anne', 'viewer', 'document:roadmap'), 'anne-roadmap'),
    ]))],
    'expand' => [static fn () => new ExpandRequest('store-id', tuple('', 'viewer', 'document:roadmap'))],
    'get authorization model' => [static fn () => new GetAuthorizationModelRequest('store-id', 'model-id')],
    'list authorization models' => [static fn () => new ListAuthorizationModelsRequest('store-id')],
    'list objects' => [static fn () => new ListObjectsRequest('store-id', 'document', 'viewer', 'user:anne')],
    'streamed list objects' => [static fn () => new StreamedListObjectsRequest('store-id', 'document', 'viewer', 'user:anne')],
    'list stores' => [static fn () => new ListStoresRequest],
    'list tuple changes' => [static fn () => new ListTupleChangesRequest('store-id')],
    'list users' => [static fn () => new ListUsersRequest(
        'store-id',
        'model-id',
        'document:roadmap',
        'viewer',
        new UserTypeFilters([new UserTypeFilter('user')]),
    )],
    'read assertions' => [static fn () => new ReadAssertionsRequest('store-id', 'model-id')],
    'read tuples' => [static fn () => new ReadTuplesRequest('store-id', tuple('user:anne', 'viewer', 'document:roadmap'))],
    'AuthZEN configuration' => [static fn () => new ConfigurationRequest('store-id')],
    'AuthZEN evaluations' => [static fn () => new EvaluationsRequest('store-id', new EvaluationItems)],
    'AuthZEN action search' => [static fn () => new ActionSearchRequest(
        'store-id',
        new Subject('user', 'anne'),
        new Resource('document', 'roadmap'),
    )],
    'AuthZEN resource search' => [static fn () => new ResourceSearchRequest(
        'store-id',
        new Subject('user', 'anne'),
        new Action('viewer'),
        new ResourceFilter('document'),
    )],
    'AuthZEN subject search' => [static fn () => new SubjectSearchRequest(
        'store-id',
        new Resource('document', 'roadmap'),
        new Action('viewer'),
        new SubjectFilter('user'),
    )],
]);

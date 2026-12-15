<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use Closure;
use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Authentication\AuthenticationInterface;
use OpenFGA\Client;
use OpenFGA\Exceptions\NetworkException;
use OpenFGA\Models\{Assertion, AssertionTupleKey, BatchCheckItem, TupleKey, TypeDefinition};
use OpenFGA\Models\Collections\{Assertions, BatchCheckItems, TypeDefinitions, UserTypeFilters};
use OpenFGA\Network\{ExponentialBackoffRetryStrategy, RequestContext, RequestManager, RequestMethod};
use OpenFGA\Requests\RequestInterface as ClientRequestInterface;
use OpenFGA\Services\HttpService;
use OpenFGA\Tests\Support\Http\{RecordingHttpClient, TransportException};
use OpenFGA\Tests\Support\Network\RecordingRetryStrategy;
use Psr\Http\Message\{RequestInterface, ResponseInterface, StreamFactoryInterface};

use function OpenFGA\{tuple, tuples};

dataset('calls that must not be resent', [
    'createStore' => [fn (Client $client) => $client->createStore(name: 'documents')],
    'createAuthorizationModel' => [fn (Client $client) => $client->createAuthorizationModel(
        store: 'store-id',
        typeDefinitions: new TypeDefinitions([new TypeDefinition(type: 'user')]),
    )],
    'writeTuples (transactional)' => [fn (Client $client) => $client->writeTuples(
        store: 'store-id',
        model: 'model-id',
        writes: tuples(tuple('user:anne', 'viewer', 'document:1')),
    )],
    'writeTuples (non-transactional)' => [fn (Client $client) => $client->writeTuples(
        store: 'store-id',
        model: 'model-id',
        writes: tuples(tuple('user:anne', 'viewer', 'document:1')),
        transactional: false,
    )],
]);

dataset('calls that may be resent', [
    'batchCheck' => [fn (Client $client) => $client->batchCheck(
        store: 'store-id',
        model: 'model-id',
        checks: new BatchCheckItems([
            new BatchCheckItem(
                tupleKey: new TupleKey('user:anne', 'viewer', 'document:1'),
                correlationId: 'check-1',
            ),
        ]),
    )],
    'check' => [fn (Client $client) => $client->check(
        store: 'store-id',
        model: 'model-id',
        tuple: new TupleKey('user:anne', 'viewer', 'document:1'),
    )],
    'deleteStore' => [fn (Client $client) => $client->deleteStore(store: 'store-id')],
    'expand' => [fn (Client $client) => $client->expand(
        store: 'store-id',
        tuple: new TupleKey('', 'viewer', 'document:1'),
    )],
    'getAuthorizationModel' => [fn (Client $client) => $client->getAuthorizationModel(
        store: 'store-id',
        model: 'model-id',
    )],
    'getStore' => [fn (Client $client) => $client->getStore(store: 'store-id')],
    'listAuthorizationModels' => [fn (Client $client) => $client->listAuthorizationModels(store: 'store-id')],
    'listObjects' => [fn (Client $client) => $client->listObjects(
        store: 'store-id',
        model: 'model-id',
        type: 'document',
        relation: 'viewer',
        user: 'user:anne',
    )],
    'listStores' => [fn (Client $client) => $client->listStores()],
    'listTupleChanges' => [fn (Client $client) => $client->listTupleChanges(store: 'store-id')],
    'listUsers' => [fn (Client $client) => $client->listUsers(
        store: 'store-id',
        model: 'model-id',
        object: 'document:1',
        relation: 'viewer',
        userFilters: new UserTypeFilters([]),
    )],
    'readAssertions' => [fn (Client $client) => $client->readAssertions(store: 'store-id', model: 'model-id')],
    'readTuples' => [fn (Client $client) => $client->readTuples(store: 'store-id')],
    'streamedListObjects' => [fn (Client $client) => $client->streamedListObjects(
        store: 'store-id',
        model: 'model-id',
        type: 'document',
        relation: 'viewer',
        user: 'user:anne',
    )],
    'writeAssertions' => [fn (Client $client) => $client->writeAssertions(
        store: 'store-id',
        model: 'model-id',
        assertions: new Assertions([
            new Assertion(new AssertionTupleKey('user:anne', 'viewer', 'document:1'), true),
        ]),
    )],
]);

function resendHttp(): RecordingHttpClient
{
    return new RecordingHttpClient(
        fn (RequestInterface $request) => throw new TransportException($request, 'connection reset'),
    );
}

function resendFlakyHttp(): RecordingHttpClient
{
    return new RecordingHttpClient(
        function (RequestInterface $request, int $n): ResponseInterface {
            if (1 === $n) {
                throw new TransportException($request, 'connection reset');
            }

            return RecordingHttpClient::json(200, '{"stores":[]}');
        },
    );
}

function resendDefaultStrategy(): ExponentialBackoffRetryStrategy
{
    return new ExponentialBackoffRetryStrategy(maxRetries: 1, initialDelayMs: 0, maxDelayMs: 0);
}

function resendTokenStrategy(bool $resendable): AuthenticationInterface
{
    return new readonly class($resendable) implements AuthenticationInterface {
        public function __construct(private bool $resendable)
        {
        }

        public function getAuthenticationRequest(StreamFactoryInterface $streamFactory): RequestContext
        {
            return new RequestContext(
                method: RequestMethod::POST,
                url: 'https://issuer.example.test/oauth/token',
                useApiUrl: false,
                resendable: $this->resendable,
            );
        }

        public function getAuthorizationHeader(): ?string
        {
            return null;
        }

        public function handleAuthenticationResponse(ResponseInterface $response): void
        {
        }

        public function requiresAuthentication(): bool
        {
            return true;
        }
    };
}

function resendableListing(): ClientRequestInterface
{
    return new class implements ClientRequestInterface {
        public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
        {
            return new RequestContext(RequestMethod::GET, '/stores', resendable: true);
        }
    };
}

function resendManager(RecordingHttpClient $http, RecordingRetryStrategy $strategy): RequestManager
{
    $factory = new Psr17Factory;

    return new RequestManager(
        url: 'https://fga.example.test',
        maxRetries: 3,
        httpClient: $http,
        httpResponseFactory: $factory,
        httpStreamFactory: $factory,
        httpRequestFactory: $factory,
        retryStrategy: $strategy,
    );
}

test('a transport error on a write is reported after one attempt', function (Closure $call): void {
    $http = resendHttp();
    $strategy = new RecordingRetryStrategy;

    $result = $call($http->client(options: ['httpMaxRetries' => 3, 'retryStrategy' => $strategy]));

    expect($result->failed())->toBeTrue();
    expect($result->err())->toBeInstanceOf(NetworkException::class);
    expect($http->requests)->toHaveCount(1);
    expect($strategy->configs)->toBe([]);
})->with('calls that must not be resent');

test('a transport error on a read goes to the retry strategy', function (Closure $call): void {
    $http = resendHttp();
    $strategy = new RecordingRetryStrategy;

    $call($http->client(options: ['httpMaxRetries' => 3, 'retryStrategy' => $strategy]));

    expect($strategy->configs)->toHaveCount(1);
})->with('calls that may be resent');

test('the default strategy resends a read', function (): void {
    $http = resendFlakyHttp();

    $result = $http->client(options: ['httpMaxRetries' => 1, 'retryStrategy' => resendDefaultStrategy()])
        ->listStores();

    expect($result->succeeded())->toBeTrue();
    expect($http->requests)->toHaveCount(2);
});

test('the default strategy does not resend a write', function (): void {
    $http = resendFlakyHttp();

    $result = $http->client(options: ['httpMaxRetries' => 1, 'retryStrategy' => resendDefaultStrategy()])
        ->createStore(name: 'documents');

    expect($result->failed())->toBeTrue();
    expect($http->requests)->toHaveCount(1);
});

test('a request class that declares nothing is sent once', function (): void {
    $http = resendHttp();
    $strategy = new RecordingRetryStrategy;
    $service = new HttpService(resendManager($http, $strategy));
    $request = new class implements ClientRequestInterface {
        public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
        {
            return new RequestContext(RequestMethod::GET, '/stores');
        }
    };

    expect(fn () => $service->send($request))->toThrow(NetworkException::class);
    expect($http->requests)->toHaveCount(1);
    expect($strategy->configs)->toBe([]);
});

test('a request handed straight to RequestManager::send() is sent once', function (): void {
    $http = resendHttp();
    $strategy = new RecordingRetryStrategy;
    $manager = resendManager($http, $strategy);
    $request = (new Psr17Factory)->createRequest('GET', 'https://fga.example.test/stores');

    expect(fn () => $manager->send($request))->toThrow(NetworkException::class);
    expect($http->requests)->toHaveCount(1);
    expect($strategy->configs)->toBe([]);
});

test('a token request from a custom strategy is sent once unless it says it is resendable', function (): void {
    $http = resendHttp();
    $strategy = new RecordingRetryStrategy;
    $client = $http->client(resendTokenStrategy(false), ['httpMaxRetries' => 3, 'retryStrategy' => $strategy]);

    $result = $client->listStores();

    expect($result->failed())->toBeTrue();
    expect($http->requests)->toHaveCount(1);
    expect((string) $http->requests[0]->getUri())->toBe('https://issuer.example.test/oauth/token');
    expect($strategy->configs)->toBe([]);
});

test('a token request from a custom strategy that says it is resendable goes to the retry strategy', function (): void {
    $http = resendHttp();
    $strategy = new RecordingRetryStrategy;
    $client = $http->client(resendTokenStrategy(true), ['httpMaxRetries' => 3, 'retryStrategy' => $strategy]);

    $result = $client->listStores();

    expect($result->failed())->toBeTrue();
    expect($http->requests)->toHaveCount(1);
    expect((string) $http->requests[0]->getUri())->toBe('https://issuer.example.test/oauth/token');
    expect($strategy->configs)->toHaveCount(1);
});

test('a resendable request altered after request() built it is sent once', function (): void {
    $http = resendHttp();
    $strategy = new RecordingRetryStrategy;
    $manager = resendManager($http, $strategy);
    $request = $manager->request(resendableListing())->withHeader('X-Trace-Id', 'trace-1');

    expect(fn () => $manager->send($request))->toThrow(NetworkException::class);
    expect($http->requests)->toHaveCount(1);
    expect($strategy->configs)->toBe([]);
});

test('a resendable request sent straight from request() goes to the retry strategy', function (): void {
    $http = resendHttp();
    $strategy = new RecordingRetryStrategy;
    $manager = resendManager($http, $strategy);
    $request = $manager->request(resendableListing());

    expect(fn () => $manager->send($request))->toThrow(NetworkException::class);
    expect($http->requests)->toHaveCount(1);
    expect($strategy->configs)->toHaveCount(1);
});

test('RequestContext is not resendable unless it says so', function (): void {
    expect((new RequestContext(RequestMethod::GET, '/x'))->isResendable())->toBeFalse();
    expect((new RequestContext(RequestMethod::GET, '/x', resendable: true))->isResendable())->toBeTrue();
});

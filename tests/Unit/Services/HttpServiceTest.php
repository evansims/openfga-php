<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Services;

use Closure;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use OpenFGA\Authentication\AuthenticationInterface;
use OpenFGA\AuthZen\Models\{Action, EvaluationItem, Resource, ResourceFilter, Subject, SubjectFilter};
use OpenFGA\AuthZen\Models\Collections\EvaluationItems;
use OpenFGA\AuthZen\Requests\{ActionSearchRequest, ConfigurationRequest, EvaluationRequest, EvaluationsRequest, ResourceSearchRequest, SubjectSearchRequest};
use OpenFGA\Client;
use OpenFGA\Events\{EventDispatcher, HttpRequestSentEvent, HttpResponseReceivedEvent};
use OpenFGA\Exceptions\NetworkException;
use OpenFGA\Models\{BatchCheckItem, TupleKey, TupleKeyInterface, TypeDefinition, UserTypeFilter};
use OpenFGA\Models\Collections\{Assertions, BatchCheckItems, TypeDefinitions, UserTypeFilters};
use OpenFGA\Network\{RequestContext, RequestManager, RequestManagerInterface, RequestMethod};
use OpenFGA\Requests\{BatchCheckRequest, CheckRequest, CreateAuthorizationModelRequest, CreateStoreRequest, DeleteStoreRequest, ExpandRequest, GetAuthorizationModelRequest, GetStoreRequest, ListAuthorizationModelsRequest, ListObjectsRequest, ListStoresRequest, ListTupleChangesRequest, ListUsersRequest, ReadAssertionsRequest, ReadTuplesRequest, RequestInterface, StreamedListObjectsRequest, WriteAssertionsRequest, WriteTuplesRequest};
use OpenFGA\Services\HttpService;
use OpenFGA\Tests\Support\Http\{RecordingHttpClient, TransportException};
use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface, StreamFactoryInterface};
use RuntimeException;

use function OpenFGA\{tuple, tuples};

describe('HttpService', function (): void {
    beforeEach(function (): void {
        $this->mockRequestManager = $this->createStub(RequestManagerInterface::class);
        $this->mockHttpRequest = $this->createStub(HttpRequestInterface::class);
        $this->mockHttpResponse = new Response(200);

        $this->service = new HttpService($this->mockRequestManager);
    });

    describe('send()', function (): void {
        test('converts OpenFGA request to HTTP request and sends it', function (): void {
            $requestManager = $this->createMock(RequestManagerInterface::class);
            $service = new HttpService($requestManager);

            $checkRequest = new CheckRequest(
                store: 'store-123',
                model: 'model-456',
                tupleKey: $this->createStub(TupleKeyInterface::class),
            );

            $requestManager
                ->expects(test()->once())
                ->method('request')
                ->with($checkRequest)
                ->willReturn($this->mockHttpRequest);

            $requestManager
                ->expects(test()->once())
                ->method('send')
                ->with($this->mockHttpRequest)
                ->willReturn($this->mockHttpResponse);

            $response = $service->send($checkRequest);

            expect($response)->toBe($this->mockHttpResponse);
        });

        test('tracks last request and response', function (): void {
            $checkRequest = new CheckRequest(
                store: 'store-123',
                model: 'model-456',
                tupleKey: $this->createStub(TupleKeyInterface::class),
            );

            $this->mockRequestManager
                ->method('request')
                ->willReturn($this->mockHttpRequest);

            $this->mockRequestManager
                ->method('send')
                ->willReturn($this->mockHttpResponse);

            // Initially null
            expect($this->service->getLastRequest())->toBeNull();
            expect($this->service->getLastResponse())->toBeNull();

            // Send request
            $this->service->send($checkRequest);

            // Now populated
            expect($this->service->getLastRequest())->toBe($this->mockHttpRequest);
            expect($this->service->getLastResponse())->toBe($this->mockHttpResponse);
        });

        test('updates last request/response on each send', function (): void {
            $checkRequest1 = new CheckRequest(
                store: 'store-1',
                model: 'model-1',
                tupleKey: $this->createStub(TupleKeyInterface::class),
            );

            $checkRequest2 = new CheckRequest(
                store: 'store-2',
                model: 'model-2',
                tupleKey: $this->createStub(TupleKeyInterface::class),
            );

            $mockHttpRequest1 = $this->createStub(HttpRequestInterface::class);
            $mockHttpResponse1 = new Response(200);
            $mockHttpRequest2 = $this->createStub(HttpRequestInterface::class);
            $mockHttpResponse2 = new Response(200);

            $this->mockRequestManager
                ->method('request')
                ->willReturnOnConsecutiveCalls($mockHttpRequest1, $mockHttpRequest2);

            $this->mockRequestManager
                ->method('send')
                ->willReturnOnConsecutiveCalls($mockHttpResponse1, $mockHttpResponse2);

            // First request
            $this->service->send($checkRequest1);
            expect($this->service->getLastRequest())->toBe($mockHttpRequest1);
            expect($this->service->getLastResponse())->toBe($mockHttpResponse1);

            // Second request
            $this->service->send($checkRequest2);
            expect($this->service->getLastRequest())->toBe($mockHttpRequest2);
            expect($this->service->getLastResponse())->toBe($mockHttpResponse2);
        });

        test('reports the raw IDs in events when they were encoded in the path', function (
            RequestInterface $request,
            string $storeId,
            ?string $modelId,
        ): void {
            $factory = new Psr17Factory;
            $httpRequest = $factory->createRequest(
                'POST',
                'https://api.example.com' . $request->getRequest($factory)->getUrl(),
            );

            $this->mockRequestManager->method('request')->willReturn($httpRequest);
            $this->mockRequestManager->method('send')->willReturn($this->mockHttpResponse);

            $events = [];
            $dispatcher = new EventDispatcher;
            $dispatcher->addListener(
                HttpRequestSentEvent::class,
                static function (HttpRequestSentEvent $event) use (&$events): void {
                    $events[] = $event;
                },
            );

            (new HttpService($this->mockRequestManager, $dispatcher))->send($request);

            expect($events)->toHaveCount(1);
            expect($events[0]->getStoreId())->toBe($storeId);
            expect($events[0]->getModelId())->toBe($modelId);
        })->with([
            'store ID with a space' => [
                new CheckRequest(
                    store: 'a b',
                    model: 'model-456',
                    tupleKey: new TupleKey('user:anne', 'reader', 'document:budget'),
                ),
                'a b',
                null,
            ],
            'store and model IDs with reserved characters' => [
                new GetAuthorizationModelRequest(store: 'a/b?c', model: '50% é'),
                'a/b?c',
                '50% é',
            ],
        ]);
    });

    describe('operation names', function (): void {
        test('names each AuthZEN operation in its events, even for a store ID that names another operation', function (
            RequestInterface $request,
            string $operation,
        ): void {
            $factory = new Psr17Factory;
            $context = $request->getRequest($factory);
            $httpRequest = $factory->createRequest(
                $context->getMethod()->value,
                'https://api.example.com' . $context->getUrl(),
            );

            $this->mockRequestManager->method('request')->willReturn($httpRequest);
            $this->mockRequestManager->method('send')->willReturn($this->mockHttpResponse);

            $sent = [];
            $received = [];
            $dispatcher = new EventDispatcher;
            $dispatcher->addListener(
                HttpRequestSentEvent::class,
                static function (HttpRequestSentEvent $event) use (&$sent): void {
                    $sent[] = $event->getOperation();
                },
            );
            $dispatcher->addListener(
                HttpResponseReceivedEvent::class,
                static function (HttpResponseReceivedEvent $event) use (&$received): void {
                    $received[] = $event->getOperation();
                },
            );

            (new HttpService($this->mockRequestManager, $dispatcher))->send($request);

            expect($sent)->toBe([$operation]);
            expect($received)->toBe([$operation]);
        })->with([
            'evaluation' => [
                new EvaluationRequest(
                    'check',
                    new Subject('user', 'anne'),
                    new Action('viewer'),
                    new Resource('document', 'roadmap'),
                ),
                'authZenEvaluation',
            ],
            'evaluations' => [
                new EvaluationsRequest(
                    'check',
                    new EvaluationItems([new EvaluationItem(action: new Action('viewer'))]),
                ),
                'authZenEvaluations',
            ],
            'subject search' => [
                new SubjectSearchRequest(
                    'check',
                    new Resource('document', 'roadmap'),
                    new Action('viewer'),
                    new SubjectFilter('user'),
                ),
                'authZenSearchSubjects',
            ],
            'resource search' => [
                new ResourceSearchRequest(
                    'check',
                    new Subject('user', 'anne'),
                    new Action('viewer'),
                    new ResourceFilter('document'),
                ),
                'authZenSearchResources',
            ],
            'action search' => [
                new ActionSearchRequest('check', new Subject('user', 'anne'), new Resource('document', 'roadmap')),
                'authZenSearchActions',
            ],
            'configuration' => [new ConfigurationRequest('check'), 'authZenConfiguration'],
        ]);
    });

    describe('after a failed call', function (): void {
        test('getLastResponse() is null after a call that got no response', function (): void {
            $events = [];
            $dispatcher = new EventDispatcher;
            $dispatcher->addListener(
                HttpResponseReceivedEvent::class,
                static function (HttpResponseReceivedEvent $event) use (&$events): void {
                    $events[] = $event;
                },
            );
            $http = new RecordingHttpClient(
                static fn (HttpRequestInterface $request, int $n): ResponseInterface => 1 === $n
                    ? RecordingHttpClient::json(200, '{"stores":[]}')
                    : throw new TransportException($request, 'connection reset'),
            );
            $client = $http->client(options: ['eventDispatcher' => $dispatcher]);

            expect($client->listStores()->succeeded())->toBeTrue();
            expect($client->getLastResponse())->not->toBeNull();

            $firstRequest = $client->getLastRequest();
            $error = $client->listStores()->err();

            expect($client->getLastRequest())->not->toBeNull()->not->toBe($firstRequest);
            expect($client->getLastResponse())->toBeNull();
            expect($events)->toHaveCount(2);
            expect($events[1]->getResponse())->toBeNull();
            expect($events[1]->getException())->toBeInstanceOf(NetworkException::class);
            expect($events[1]->getException())->toBe($error);
        });

        test('both getters are null after a call whose authentication failed', function (): void {
            $authentication = new class implements AuthenticationInterface {
                private int $calls = 0;

                public function getAuthenticationRequest(StreamFactoryInterface $streamFactory): ?RequestContext
                {
                    return null;
                }

                public function getAuthorizationHeader(): ?string
                {
                    if (1 < ++$this->calls) {
                        throw new RuntimeException('the credential store is unavailable');
                    }

                    return 'Bearer key1';
                }

                public function handleAuthenticationResponse(ResponseInterface $response): void
                {
                }

                public function requiresAuthentication(): bool
                {
                    return true;
                }
            };
            $http = new RecordingHttpClient(
                static fn (): ResponseInterface => RecordingHttpClient::json(200, '{"stores":[]}'),
            );
            $client = $http->client($authentication);

            expect($client->listStores()->succeeded())->toBeTrue();

            $request = $client->getLastRequest();
            $response = $client->getLastResponse();

            expect($request)->not->toBeNull();
            expect($response)->not->toBeNull();
            expect($client->listStores()->err())->toBeInstanceOf(RuntimeException::class);
            expect($http->requests)->toHaveCount(1);
            expect($client->getLastRequest())->toBeNull();
            expect($client->getLastResponse())->toBeNull();
        });

        test('both getters are null after a call with rejected arguments', function (): void {
            $http = new RecordingHttpClient(
                static fn (): ResponseInterface => RecordingHttpClient::json(200, '{"stores":[]}'),
            );
            $client = $http->client();

            expect($client->listStores()->succeeded())->toBeTrue();

            $request = $client->getLastRequest();
            $response = $client->getLastResponse();

            expect($request)->not->toBeNull();
            expect($response)->not->toBeNull();
            expect($client->getStore('')->failed())->toBeTrue();
            expect($http->requests)->toHaveCount(1);
            expect($client->getLastRequest())->toBeNull();
            expect($client->getLastResponse())->toBeNull();
        });

        test('both getters are null after dsl()', function (): void {
            $http = new RecordingHttpClient(
                static fn (): ResponseInterface => RecordingHttpClient::json(200, '{"stores":[]}'),
            );
            $client = $http->client();

            expect($client->listStores()->succeeded())->toBeTrue();
            expect($client->getLastRequest())->not->toBeNull();

            $model = <<<'DSL'
                model
                  schema 1.1

                type user

                type document
                  relations
                    define viewer: [user]
                DSL;

            expect($client->dsl($model)->succeeded())->toBeTrue();
            expect($http->requests)->toHaveCount(1);
            expect($client->getLastRequest())->toBeNull();
            expect($client->getLastResponse())->toBeNull();
        });

        test('both getters describe the next call that sends a request', function (): void {
            $http = new RecordingHttpClient(
                static fn (HttpRequestInterface $request, int $n): ResponseInterface => RecordingHttpClient::json(
                    200,
                    '{"stores":[]}',
                )->withHeader('X-Call', (string) $n),
            );
            $client = $http->client();

            expect($client->listStores()->succeeded())->toBeTrue();

            $firstRequest = $client->getLastRequest();

            expect($client->getLastResponse()?->getHeaderLine('X-Call'))->toBe('1');
            expect($client->getStore('')->failed())->toBeTrue();
            expect($client->listStores()->succeeded())->toBeTrue();
            expect($http->requests)->toHaveCount(2);
            expect($client->getLastRequest())->not->toBeNull()->not->toBe($firstRequest);
            expect($client->getLastResponse()?->getStatusCode())->toBe(200);
            expect($client->getLastResponse()?->getHeaderLine('X-Call'))->toBe('2');
        });

        test('a call that sends several requests leaves the last of them', function (): void {
            $http = new RecordingHttpClient(
                static fn (HttpRequestInterface $request, int $n): ResponseInterface => RecordingHttpClient::json(
                    200,
                    '{}',
                )->withHeader('X-Chunk', (string) $n),
            );
            $client = $http->client();

            $result = $client->writeTuples(
                store: 'store-id',
                model: 'model-id',
                writes: tuples(tuple('user:anne', 'viewer', 'document:1'), tuple('user:bob', 'viewer', 'document:2')),
                transactional: false,
                maxTuplesPerChunk: 1,
            );

            expect($result->succeeded())->toBeTrue();
            expect($http->requests)->toHaveCount(2);

            $body = (string) $client->getLastRequest()?->getBody();

            expect($body)->toContain('user:bob')->not->toContain('user:anne');
            expect($client->getLastResponse()?->getHeaderLine('X-Chunk'))->toBe('2');
        });

        test('an error status is still the last response', function (): void {
            $http = new RecordingHttpClient(
                static fn (HttpRequestInterface $request, int $n): ResponseInterface => 1 === $n
                    ? RecordingHttpClient::json(200, '{"stores":[]}')
                    : RecordingHttpClient::json(500, '{"code":"internal_error","message":"boom"}'),
            );
            $client = $http->client();

            expect($client->listStores()->succeeded())->toBeTrue();
            expect($client->listStores()->failed())->toBeTrue();
            expect($client->getLastResponse()?->getStatusCode())->toBe(500);
        });
    });

    describe('getLastRequest()', function (): void {
        test('returns null when no requests have been sent', function (): void {
            expect($this->service->getLastRequest())->toBeNull();
        });

        test('asking twice returns the same request', function (): void {
            $http = new RecordingHttpClient(
                static fn (): ResponseInterface => RecordingHttpClient::json(200, '{"stores":[]}'),
            );
            $client = $http->client();

            expect($client->listStores()->succeeded())->toBeTrue();
            expect($client->getLastRequest())->not->toBeNull()->toBe($client->getLastRequest());
            expect($client->getLastResponse())->not->toBeNull()->toBe($client->getLastResponse());
        });

        test('a client that has made no call returns what its HTTP service holds', function (): void {
            $this->mockRequestManager->method('request')->willReturn($this->mockHttpRequest);
            $this->mockRequestManager->method('send')->willReturn($this->mockHttpResponse);
            $this->service->send(new GetAuthorizationModelRequest(store: 'store-123', model: 'model-456'));

            $client = new Client(url: 'https://fga.example.test', httpService: $this->service);

            expect($client->getLastRequest())->toBe($this->mockHttpRequest);
            expect($client->getLastResponse())->toBe($this->mockHttpResponse);
        });

        test('a client whose first call sends nothing returns null from both getters', function (
            Closure $call,
        ): void {
            $requestManager = $this->createMock(RequestManagerInterface::class);
            $service = new HttpService($requestManager);

            $requestManager->method('request')->willReturn($this->mockHttpRequest);
            $requestManager->method('send')->willReturn($this->mockHttpResponse);
            $service->send(new GetAuthorizationModelRequest(store: 'store-123', model: 'model-456'));
            $requestManager->expects($this->never())->method('send');

            $client = new Client(url: 'https://fga.example.test', httpService: $service);

            expect($call($client))->toBeTrue();
            expect($client->getLastRequest())->toBeNull();
            expect($client->getLastResponse())->toBeNull();
        })->with([
            'writeTuples() with no writes and no deletes' => [
                static fn (Client $client): bool => $client->writeTuples(store: 'store-id', model: 'model-id')
                    ->succeeded(),
            ],
            'a call with a rejected argument' => [
                static fn (Client $client): bool => $client->getStore('')->failed(),
            ],
        ]);
    });

    describe('getLastResponse()', function (): void {
        test('returns null when no responses have been received', function (): void {
            expect($this->service->getLastResponse())->toBeNull();
        });
    });
});

describe('HttpService event operation names', function (): void {
    beforeEach(function (): void {
        $this->named = function (
            RequestInterface $request,
            string $baseUrl = 'https://api.example.com',
            bool $customRequestManager = false,
        ): array {
            $factory = new Psr17Factory;
            $requestManager = new RequestManager(
                url: $baseUrl,
                maxRetries: 0,
                httpClient: new RecordingHttpClient(static fn (): ResponseInterface => new Response(200)),
                httpResponseFactory: $factory,
                httpStreamFactory: $factory,
                httpRequestFactory: $factory,
            );

            if ($customRequestManager) {
                $context = $request->getRequest($factory);
                $requestManager = $this->createStub(RequestManagerInterface::class);
                $requestManager->method('request')->willReturn(
                    $factory->createRequest($context->getMethod()->value, $baseUrl . $context->getUrl()),
                );
                $requestManager->method('send')->willReturn(new Response(200));
            }

            $named = [];
            $dispatcher = new EventDispatcher;
            $dispatcher->addListener(
                HttpRequestSentEvent::class,
                static function (HttpRequestSentEvent $event) use (&$named): void {
                    $named[] = [$event->getOperation(), $event->getStoreId(), $event->getModelId()];
                },
            );
            $dispatcher->addListener(
                HttpResponseReceivedEvent::class,
                static function (HttpResponseReceivedEvent $event) use (&$named): void {
                    $named[] = [$event->getOperation(), $event->getStoreId(), $event->getModelId()];
                },
            );

            (new HttpService($requestManager, $dispatcher))->send($request);

            return $named;
        };

        $this->routed = static fn (
            string $url,
            bool $useApiUrl = true,
        ): RequestInterface => new class($url, $useApiUrl) implements RequestInterface {
            public function __construct(private readonly string $url, private readonly bool $useApiUrl)
            {
            }

            public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
            {
                return new RequestContext(RequestMethod::POST, $this->url, useApiUrl: $this->useApiUrl);
            }
        };
    });

    test('names every route after its operation and reads its IDs from the path, whatever the base URL holds', function (
        string $baseUrl,
        RequestInterface $request,
        string $operation,
        ?string $storeId,
        ?string $modelId,
    ): void {
        $named = [$operation, $storeId, $modelId];

        expect(($this->named)($request, $baseUrl))->toBe([$named, $named]);
    })->with([
        'a plain host' => 'https://api.example.com',
        'a host named after an operation' => 'https://changes.example.com',
        'a base path named after an operation' => 'https://gw.example.com/check-proxy',
        'a base path prefix' => 'https://gw.example.com/fga/v1',
        'a base path shaped like a route' => 'https://gw.example.com/stores/other-store/authorization-models/other-model',
        'a base path shaped like an AuthZEN route' => 'https://gw.example.com/stores/other-store/access/v1/evaluations',
        'a base path with a trailing slash' => 'https://gw.example.com/fga/',
        'a root path' => 'https://api.example.com/',
    ])->with([
        'create store' => [new CreateStoreRequest(name: 'documents'), 'stores', null, null],
        'list stores' => [new ListStoresRequest(continuationToken: 'token', pageSize: 10), 'stores', null, null],
        'get store' => [new GetStoreRequest(store: 'store-id'), 'stores', 'store-id', null],
        'delete store' => [new DeleteStoreRequest(store: 'store-id'), 'stores', 'store-id', null],
        'create authorization model' => [
            new CreateAuthorizationModelRequest(
                store: 'store-id',
                typeDefinitions: new TypeDefinitions([new TypeDefinition(type: 'user')]),
            ),
            'authorizationModels',
            'store-id',
            null,
        ],
        'list authorization models' => [
            new ListAuthorizationModelsRequest(store: 'store-id', pageSize: 10),
            'authorizationModels',
            'store-id',
            null,
        ],
        'get authorization model' => [
            new GetAuthorizationModelRequest(store: 'store-id', model: 'model-id'),
            'authorizationModels',
            'store-id',
            'model-id',
        ],
        'read assertions' => [
            new ReadAssertionsRequest(store: 'store-id', model: 'model-id'),
            'assertions',
            'store-id',
            'model-id',
        ],
        'write assertions' => [
            new WriteAssertionsRequest(assertions: new Assertions([]), store: 'store-id', model: 'model-id'),
            'assertions',
            'store-id',
            'model-id',
        ],
        'check' => [
            new CheckRequest(
                store: 'store-id',
                model: 'model-id',
                tupleKey: tuple('user:anne', 'viewer', 'document:roadmap'),
            ),
            'check',
            'store-id',
            null,
        ],
        'batch check' => [
            new BatchCheckRequest(
                store: 'store-id',
                model: 'model-id',
                checks: new BatchCheckItems([
                    new BatchCheckItem(
                        tupleKey: tuple('user:anne', 'viewer', 'document:roadmap'),
                        correlationId: 'anne',
                    ),
                ]),
            ),
            'batchCheck',
            'store-id',
            null,
        ],
        'expand' => [
            new ExpandRequest(store: 'store-id', tupleKey: tuple('user:anne', 'viewer', 'document:roadmap')),
            'expand',
            'store-id',
            null,
        ],
        'list objects' => [
            new ListObjectsRequest(store: 'store-id', type: 'document', relation: 'viewer', user: 'user:anne'),
            'listObjects',
            'store-id',
            null,
        ],
        'streamed list objects' => [
            new StreamedListObjectsRequest(store: 'store-id', type: 'document', relation: 'viewer', user: 'user:anne'),
            'streamedListObjects',
            'store-id',
            null,
        ],
        'list users' => [
            new ListUsersRequest(
                store: 'store-id',
                model: 'model-id',
                object: 'document:roadmap',
                relation: 'viewer',
                userFilters: new UserTypeFilters([new UserTypeFilter(type: 'user')]),
            ),
            'listUsers',
            'store-id',
            null,
        ],
        'read tuples' => [
            new ReadTuplesRequest(store: 'store-id', tupleKey: tuple('user:anne', 'viewer', 'document:roadmap')),
            'readTuples',
            'store-id',
            null,
        ],
        'write tuples' => [
            new WriteTuplesRequest(
                store: 'store-id',
                model: 'model-id',
                writes: tuples(tuple('user:anne', 'viewer', 'document:roadmap')),
            ),
            'writeTuples',
            'store-id',
            null,
        ],
        'list tuple changes' => [
            new ListTupleChangesRequest(store: 'store-id', type: 'document'),
            'listTupleChanges',
            'store-id',
            null,
        ],
        'AuthZEN evaluation' => [
            new EvaluationRequest(
                'store-id',
                new Subject('user', 'anne'),
                new Action('viewer'),
                new Resource('document', 'roadmap'),
            ),
            'authZenEvaluation',
            'store-id',
            null,
        ],
        'AuthZEN evaluations' => [
            new EvaluationsRequest('store-id', new EvaluationItems([new EvaluationItem(action: new Action('viewer'))])),
            'authZenEvaluations',
            'store-id',
            null,
        ],
        'AuthZEN subject search' => [
            new SubjectSearchRequest(
                'store-id',
                new Resource('document', 'roadmap'),
                new Action('viewer'),
                new SubjectFilter('user'),
            ),
            'authZenSearchSubjects',
            'store-id',
            null,
        ],
        'AuthZEN resource search' => [
            new ResourceSearchRequest(
                'store-id',
                new Subject('user', 'anne'),
                new Action('viewer'),
                new ResourceFilter('document'),
            ),
            'authZenSearchResources',
            'store-id',
            null,
        ],
        'AuthZEN action search' => [
            new ActionSearchRequest('store-id', new Subject('user', 'anne'), new Resource('document', 'roadmap')),
            'authZenSearchActions',
            'store-id',
            null,
        ],
        'AuthZEN configuration' => [new ConfigurationRequest('store-id'), 'authZenConfiguration', 'store-id', null],
    ]);

    test('names a call with an empty store ID after its endpoint and reports no store', function (
        string $url,
        string $operation,
        ?string $modelId,
    ): void {
        $named = [$operation, null, $modelId];

        expect(($this->named)(($this->routed)($url), 'https://gw.example.com/fga'))->toBe([$named, $named]);
    })->with([
        'check' => ['/stores//check', 'check', null],
        'read tuples' => ['/stores//read', 'readTuples', null],
        'write tuples' => ['/stores//write', 'writeTuples', null],
        'list authorization models' => ['/stores//authorization-models', 'authorizationModels', null],
        'get authorization model' => ['/stores//authorization-models/model-id', 'authorizationModels', 'model-id'],
        'read assertions' => ['/stores//assertions/model-id', 'assertions', 'model-id'],
        'AuthZEN evaluation' => ['/stores//access/v1/evaluation', 'authZenEvaluation', null],
    ]);

    test('names a path that is no OpenFGA route unknown, with no IDs', function (string $url, bool $useApiUrl): void {
        $named = ['unknown', null, null];

        expect(($this->named)(($this->routed)($url, $useApiUrl), 'https://gw.example.com/fga'))
            ->toBe([$named, $named]);
    })->with([
        'an endpoint OpenFGA does not have' => ['/stores/store-id/check/extra', true],
        'a path with no route' => ['/healthz', true],
        'a route name without its store' => ['/check', true],
        'a route outside the base path' => ['https://gw.example.com/other/stores/store-id/check', false],
    ]);

    test('names a route sent through your own request manager, with or without a base path', function (
        string $baseUrl,
        RequestInterface $request,
        string $operation,
        ?string $storeId,
        ?string $modelId,
    ): void {
        $named = [$operation, $storeId, $modelId];

        expect(($this->named)($request, $baseUrl, true))->toBe([$named, $named]);
    })->with([
        'no base path' => 'https://api.example.com',
        'a base path prefix' => 'https://gw.example.com/fga/v1',
        'a base path named after an operation' => 'https://gw.example.com/check-proxy',
        'a base path shaped like a route' => 'https://gw.example.com/stores/other-store/authorization-models/other-model',
    ])->with([
        'list stores' => [new ListStoresRequest, 'stores', null, null],
        'get store' => [new GetStoreRequest(store: 'store-id'), 'stores', 'store-id', null],
        'get authorization model' => [
            new GetAuthorizationModelRequest(store: 'store-id', model: 'model-id'),
            'authorizationModels',
            'store-id',
            'model-id',
        ],
        'read assertions' => [
            new ReadAssertionsRequest(store: 'store-id', model: 'model-id'),
            'assertions',
            'store-id',
            'model-id',
        ],
        'check' => [
            new CheckRequest(
                store: 'store-id',
                model: 'model-id',
                tupleKey: tuple('user:anne', 'viewer', 'document:roadmap'),
            ),
            'check',
            'store-id',
            null,
        ],
        'AuthZEN evaluation' => [
            new EvaluationRequest(
                'store-id',
                new Subject('user', 'anne'),
                new Action('viewer'),
                new Resource('document', 'roadmap'),
            ),
            'authZenEvaluation',
            'store-id',
            null,
        ],
        'AuthZEN configuration' => [new ConfigurationRequest('store-id'), 'authZenConfiguration', 'store-id', null],
    ]);

    test('names a path through your own request manager that ends in stores after the stores route, with no store', function (): void {
        $named = ['stores', null, null];

        expect(($this->named)(new ListStoresRequest, 'https://gw.example.com/fga/stores', true))->toBe(
            [$named, $named],
        );
    });

    test('names a route with an empty last ID unknown', function (string $url): void {
        $named = ['unknown', null, null];

        expect(($this->named)(($this->routed)($url)))->toBe([$named, $named]);
    })->with([
        'assertions with an empty model' => ['/stores/store-id/assertions/'],
        'AuthZEN configuration with an empty store' => ['/.well-known/authzen-configuration/'],
    ]);

    test('names a path through your own request manager unknown when no suffix of it is a route', function (): void {
        $named = ['unknown', null, null];

        expect(($this->named)(($this->routed)('/stores/store-id/check/extra'), 'https://gw.example.com/fga', true))
            ->toBe([$named, $named]);
    });
});

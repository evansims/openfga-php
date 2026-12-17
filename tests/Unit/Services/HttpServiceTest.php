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
use OpenFGA\Models\Collections\Assertions;
use OpenFGA\Models\{TupleKey, TupleKeyInterface};
use OpenFGA\Network\{RequestContext, RequestManagerInterface};
use OpenFGA\Requests\{CheckRequest, GetAuthorizationModelRequest, GetStoreRequest, ListObjectsRequest, ListTupleChangesRequest, ReadAssertionsRequest, ReadTuplesRequest, RequestInterface, StreamedListObjectsRequest, WriteAssertionsRequest};
use OpenFGA\Services\HttpService;
use OpenFGA\Tests\Support\Http\{RecordingHttpClient, TransportException};
use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface, StreamFactoryInterface};
use RuntimeException;

use function OpenFGA\{tuple, tuples};

describe('HttpService', function (): void {
    beforeEach(function (): void {
        $this->mockRequestManager = test()->createMock(RequestManagerInterface::class);
        $this->mockHttpRequest = test()->createMock(HttpRequestInterface::class);
        $this->mockHttpResponse = new Response(200);

        $this->service = new HttpService($this->mockRequestManager);
    });

    describe('send()', function (): void {
        test('converts OpenFGA request to HTTP request and sends it', function (): void {
            $checkRequest = new CheckRequest(
                store: 'store-123',
                model: 'model-456',
                tupleKey: test()->createMock(TupleKeyInterface::class),
            );

            $this->mockRequestManager
                ->expects(test()->once())
                ->method('request')
                ->with($checkRequest)
                ->willReturn($this->mockHttpRequest);

            $this->mockRequestManager
                ->expects(test()->once())
                ->method('send')
                ->with($this->mockHttpRequest)
                ->willReturn($this->mockHttpResponse);

            $response = $this->service->send($checkRequest);

            expect($response)->toBe($this->mockHttpResponse);
        });

        test('tracks last request and response', function (): void {
            $checkRequest = new CheckRequest(
                store: 'store-123',
                model: 'model-456',
                tupleKey: test()->createMock(TupleKeyInterface::class),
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
                tupleKey: test()->createMock(TupleKeyInterface::class),
            );

            $checkRequest2 = new CheckRequest(
                store: 'store-2',
                model: 'model-2',
                tupleKey: test()->createMock(TupleKeyInterface::class),
            );

            $mockHttpRequest1 = test()->createMock(HttpRequestInterface::class);
            $mockHttpResponse1 = new Response(200);
            $mockHttpRequest2 = test()->createMock(HttpRequestInterface::class);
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
            $httpRequest = $factory->createRequest($context->getMethod()->value, 'https://api.example.com' . $context->getUrl());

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
                new EvaluationRequest('check', new Subject('user', 'anne'), new Action('viewer'), new Resource('document', 'roadmap')),
                'authZenEvaluation',
            ],
            'evaluations' => [
                new EvaluationsRequest('check', new EvaluationItems([new EvaluationItem(action: new Action('viewer'))])),
                'authZenEvaluations',
            ],
            'subject search' => [
                new SubjectSearchRequest('check', new Resource('document', 'roadmap'), new Action('viewer'), new SubjectFilter('user')),
                'authZenSearchSubjects',
            ],
            'resource search' => [
                new ResourceSearchRequest('check', new Subject('user', 'anne'), new Action('viewer'), new ResourceFilter('document')),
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
            $this->mockRequestManager->method('request')->willReturn($this->mockHttpRequest);
            $this->mockRequestManager->method('send')->willReturn($this->mockHttpResponse);
            $this->service->send(new GetAuthorizationModelRequest(store: 'store-123', model: 'model-456'));
            $this->mockRequestManager->expects($this->never())->method('send');

            $client = new Client(url: 'https://fga.example.test', httpService: $this->service);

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
        $this->named = function (RequestInterface $request, string $baseUrl = 'https://api.example.com'): array {
            $factory = new Psr17Factory;
            $context = $request->getRequest($factory);
            $httpRequest = $factory->createRequest($context->getMethod()->value, $baseUrl . $context->getUrl());
            $requestManager = $this->createStub(RequestManagerInterface::class);
            $requestManager->method('request')->willReturn($httpRequest);
            $requestManager->method('send')->willReturn(new Response(200));

            $named = [];
            $dispatcher = new EventDispatcher;
            $dispatcher->addListener(
                HttpRequestSentEvent::class,
                static function (HttpRequestSentEvent $event) use (&$named): void {
                    $named[] = $event->getOperation();
                },
            );
            $dispatcher->addListener(
                HttpResponseReceivedEvent::class,
                static function (HttpResponseReceivedEvent $event) use (&$named): void {
                    $named[] = $event->getOperation();
                },
            );

            (new HttpService($requestManager, $dispatcher))->send($request);

            return $named;
        };
    });

    test('names streamed list objects, tuple changes and assertions after the client method', function (
        RequestInterface $request,
        string $operation,
    ): void {
        expect(($this->named)($request))->toBe([$operation, $operation]);
    })->with([
        'streamed list objects' => [
            new StreamedListObjectsRequest(
                store: 'store-id',
                type: 'document',
                relation: 'viewer',
                user: 'user:anne',
                model: 'model-id',
            ),
            'streamedListObjects',
        ],
        'list objects' => [
            new ListObjectsRequest(
                store: 'store-id',
                type: 'document',
                relation: 'viewer',
                user: 'user:anne',
                model: 'model-id',
            ),
            'listObjects',
        ],
        'tuple changes' => [new ListTupleChangesRequest(store: 'store-id'), 'listTupleChanges'],
        'read assertions' => [new ReadAssertionsRequest(store: 'store-id', model: 'model-id'), 'assertions'],
        'write assertions' => [
            new WriteAssertionsRequest(assertions: new Assertions([]), store: 'store-id', model: 'model-id'),
            'assertions',
        ],
    ]);

    test('names an operation from the request path, whatever the host or base path holds', function (
        string $baseUrl,
        RequestInterface $request,
        string $operation,
    ): void {
        expect(($this->named)($request, $baseUrl))->toBe([$operation, $operation]);
    })->with([
        'a host named after an operation' => [
            'https://changes.example.com',
            new ReadTuplesRequest(store: 'store-id', tupleKey: tuple('user:anne', 'viewer', 'document:roadmap')),
            'readTuples',
        ],
        'a base path named after an operation' => [
            'https://gw.example.com/check-proxy',
            new ReadTuplesRequest(store: 'store-id', tupleKey: tuple('user:anne', 'viewer', 'document:roadmap')),
            'readTuples',
        ],
        'a base path named after another operation' => [
            'https://gw.example.com/read-proxy',
            new ListTupleChangesRequest(store: 'store-id'),
            'listTupleChanges',
        ],
        'a store read under a base path named after an operation' => [
            'https://gw.example.com/write-proxy',
            new GetStoreRequest(store: 'store-id'),
            'stores',
        ],
    ]);
});

<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Services;

use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use OpenFGA\Authentication\AuthenticationInterface;
use OpenFGA\Events\{EventDispatcher, HttpRequestSentEvent, HttpResponseReceivedEvent};
use OpenFGA\Exceptions\NetworkException;
use OpenFGA\Models\{TupleKey, TupleKeyInterface};
use OpenFGA\Network\{RequestContext, RequestManagerInterface};
use OpenFGA\Requests\{CheckRequest, GetAuthorizationModelRequest, RequestInterface};
use OpenFGA\Services\HttpService;
use OpenFGA\Tests\Support\Http\{RecordingHttpClient, TransportException};
use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface, StreamFactoryInterface};
use RuntimeException;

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

        test('an authentication failure while building leaves both getters as they were', function (): void {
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
            expect($client->getLastRequest())->toBe($request);
            expect($client->getLastResponse())->toBe($response);
        });

        test('a call with rejected arguments leaves both getters as they were', function (): void {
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
            expect($client->getLastRequest())->toBe($request);
            expect($client->getLastResponse())->toBe($response);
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
    });

    describe('getLastResponse()', function (): void {
        test('returns null when no responses have been received', function (): void {
            expect($this->service->getLastResponse())->toBeNull();
        });
    });
});

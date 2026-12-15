<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Services;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Events\{EventDispatcher, HttpRequestSentEvent};
use OpenFGA\Models\{TupleKey, TupleKeyInterface};
use OpenFGA\Network\RequestManagerInterface;
use OpenFGA\Requests\{CheckRequest, GetAuthorizationModelRequest, RequestInterface};
use OpenFGA\Services\HttpService;
use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};

describe('HttpService', function (): void {
    beforeEach(function (): void {
        $this->mockRequestManager = test()->createMock(RequestManagerInterface::class);
        $this->mockHttpRequest = test()->createMock(HttpRequestInterface::class);
        $this->mockHttpResponse = test()->createMock(HttpResponseInterface::class);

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
            $mockHttpResponse1 = test()->createMock(HttpResponseInterface::class);
            $mockHttpRequest2 = test()->createMock(HttpRequestInterface::class);
            $mockHttpResponse2 = test()->createMock(HttpResponseInterface::class);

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

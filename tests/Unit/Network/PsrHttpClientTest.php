<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use Exception;
use Http\Client\Exception\NetworkException as HttplugNetworkException;
use Http\Client\HttpAsyncClient;
use Http\Promise\FulfilledPromise;
use LogicException;
use Nyholm\Psr7\{Request, Response};
use OpenFGA\Network\PsrHttpClient;
use OpenFGA\Tests\Support\Http\{AsyncHttpClient, TransportException};
use Psr\Http\Client\{ClientExceptionInterface, ClientInterface};
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use PsrMock\Psr18\Client as MockClient;
use RuntimeException;
use UnexpectedValueException;

describe('PsrHttpClient', function (): void {
    beforeEach(function (): void {
        $this->mockPsrClient = $this->createStub(ClientInterface::class);
        $this->mockRequest = $this->createStub(RequestInterface::class);
        $this->mockResponse = $this->createStub(ResponseInterface::class);
    });

    describe('constructor', function (): void {
        test('accepts a PSR-18 client', function (): void {
            $client = new PsrHttpClient($this->mockPsrClient);

            expect($client)->toBeInstanceOf(PsrHttpClient::class);
        });

        test('uses discovery when no client provided', function (): void {
            // This test will use the actual discovery mechanism
            // It should find a client if one is installed (like Guzzle or Symfony HttpClient)
            try {
                $client = new PsrHttpClient;
                expect($client)->toBeInstanceOf(PsrHttpClient::class);
            } catch (RuntimeException $e) {
                // If no client is available, that's expected in some environments
                expect($e->getMessage())->toContain('No PSR-18 HTTP client found');
            }
        });
    });

    describe('send()', function (): void {
        test('delegates to the underlying PSR-18 client', function (): void {
            $psrClient = $this->createMock(ClientInterface::class);

            $psrClient
                ->expects(test()->once())
                ->method('sendRequest')
                ->with($this->mockRequest)
                ->willReturn($this->mockResponse);

            $client = new PsrHttpClient($psrClient);
            $response = $client->send($this->mockRequest);

            expect($response)->toBe($this->mockResponse);
        });

        test('propagates client exceptions', function (): void {
            $psrClient = $this->createMock(ClientInterface::class);

            $exception = new class('Test exception') extends Exception implements ClientExceptionInterface {};

            $psrClient
                ->expects(test()->once())
                ->method('sendRequest')
                ->with($this->mockRequest)
                ->willThrowException($exception);

            $client = new PsrHttpClient($psrClient);

            $client->send($this->mockRequest);
        })->throws(Exception::class, 'Test exception');

        test('handles multiple requests', function (): void {
            $psrClient = $this->createMock(ClientInterface::class);

            $mockRequest2 = $this->createStub(RequestInterface::class);
            $mockResponse2 = $this->createStub(ResponseInterface::class);

            $psrClient
                ->expects(test()->exactly(2))
                ->method('sendRequest')
                ->willReturnOnConsecutiveCalls($this->mockResponse, $mockResponse2);

            $client = new PsrHttpClient($psrClient);

            $response1 = $client->send($this->mockRequest);
            $response2 = $client->send($mockRequest2);

            expect($response1)->toBe($this->mockResponse);
            expect($response2)->toBe($mockResponse2);
        });
    });

    describe('sendAll()', function (): void {
        beforeEach(function (): void {
            $this->requests = [
                new Request('POST', 'https://fga.example.test/write/1'),
                new Request('POST', 'https://fga.example.test/write/2'),
                new Request('POST', 'https://fga.example.test/write/3'),
            ];
        });

        test('a PSR-18 client without HTTPlug async does not send concurrently', function (): void {
            expect((new PsrHttpClient(new MockClient))->sendsConcurrently())->toBeFalse();
        });

        test('a PSR-18 client with HTTPlug async sends concurrently', function (): void {
            $async = new AsyncHttpClient(
                fn (RequestInterface $request, int $number): ResponseInterface => new Response(200),
            );

            expect((new PsrHttpClient($async))->sendsConcurrently())->toBeTrue();
        });

        test('an async client sends every request before waiting for any', function (): void {
            $async = new AsyncHttpClient(
                fn (RequestInterface $request, int $number): ResponseInterface => new Response(200),
            );

            (new PsrHttpClient($async))->sendAll($this->requests);

            expect($async->requests)->toBe($this->requests);
            expect($async->log->getArrayCopy())->toBe([
                'send 1', 'send 2', 'send 3',
                'wait 1', 'settle 1',
                'wait 2', 'settle 2',
                'wait 3', 'settle 3',
            ]);
        });

        test('results come back in request order', function (): void {
            $async = new AsyncHttpClient(
                fn (RequestInterface $request, int $number): ResponseInterface => new Response(200 + $number),
                settleFirst: [3, 2],
            );

            $results = (new PsrHttpClient($async))->sendAll($this->requests);

            expect($async->log->getArrayCopy())->toBe([
                'send 1', 'send 2', 'send 3',
                'wait 1', 'settle 3', 'settle 2', 'settle 1',
                'wait 2',
                'wait 3',
            ]);
            expect(array_map(static fn (ResponseInterface $response): int => $response->getStatusCode(), $results))
                ->toBe([201, 202, 203]);
        });

        test('a rejected promise is that request\'s result and the others still succeed', function (string $class): void {
            $thrown = null;
            $async = new AsyncHttpClient(function (RequestInterface $request, int $number) use (
                $class,
                &$thrown,
            ): ResponseInterface {
                if (2 !== $number) {
                    return new Response(200);
                }

                throw $thrown = TransportException::class === $class ? new TransportException($request, 'connection refused') : new HttplugNetworkException('connection refused', $request);
            });

            $results = (new PsrHttpClient($async))->sendAll($this->requests);

            expect($results)->toHaveCount(3);
            expect($results[0])->toBeInstanceOf(ResponseInterface::class);
            expect($results[1])->toBe($thrown);
            expect($results[2])->toBeInstanceOf(ResponseInterface::class);
        })->with([
            'a PSR-18 network exception' => [TransportException::class],
            'an HTTPlug network exception' => [HttplugNetworkException::class],
        ]);

        test('a throw from sendAsyncRequest is that request\'s result and the others are still sent', function (): void {
            $thrown = null;
            $async = new AsyncHttpClient(
                function (RequestInterface $request, int $number) use (&$thrown): ResponseInterface {
                    if (2 === $number) {
                        throw $thrown = new RuntimeException('client misconfigured');
                    }

                    return new Response(200);
                },
                throwOnSend: [2],
            );

            $results = (new PsrHttpClient($async))->sendAll($this->requests);

            expect($results[0])->toBeInstanceOf(ResponseInterface::class);
            expect($results[1])->toBe($thrown);
            expect($results[2])->toBeInstanceOf(ResponseInterface::class);
            expect($async->log->getArrayCopy())->toBe([
                'send 1', 'send 2', 'send 3',
                'wait 1', 'settle 1',
                'wait 3', 'settle 3',
            ]);
        });

        test('a request the client cannot send asynchronously goes through sendRequest and the others stay async', function (): void {
            $async = new AsyncHttpClient(
                function (RequestInterface $request, int $number): ResponseInterface {
                    if (2 === $number) {
                        throw new LogicException('You cannot use sendAsyncRequest() as the "guzzlehttp/promises" package is not installed.');
                    }

                    return new Response(200 + $number);
                },
                throwOnSend: [2],
            );

            $results = (new PsrHttpClient($async))->sendAll($this->requests);

            expect($async->log->getArrayCopy())->toBe([
                'send 1', 'send 2', 'sync 3', 'send 4',
                'wait 1', 'settle 1',
                'wait 4', 'settle 4',
            ]);
            expect($async->requests)->toBe([
                $this->requests[0], $this->requests[1], $this->requests[1], $this->requests[2],
            ]);
            expect(array_map(static fn (ResponseInterface $response): int => $response->getStatusCode(), $results))
                ->toBe([201, 203, 204]);
        });

        test('what sendRequest throws after a refused async send is that request\'s result', function (): void {
            $thrown = null;
            $async = new AsyncHttpClient(
                function (RequestInterface $request, int $number) use (&$thrown): ResponseInterface {
                    if (1 === $number) {
                        throw new LogicException('cannot send asynchronously');
                    }

                    if (2 === $number) {
                        throw $thrown = new TransportException($request, 'connection refused');
                    }

                    return new Response(200);
                },
                throwOnSend: [1],
            );

            $results = (new PsrHttpClient($async))->sendAll([$this->requests[0], $this->requests[1]]);

            expect($results[0])->toBe($thrown);
            expect($results[1])->toBeInstanceOf(ResponseInterface::class);
            expect($async->log->getArrayCopy())->toBe(['send 1', 'sync 2', 'send 3', 'wait 3', 'settle 3']);
        });

        test('a promise that resolves to something other than a response fails that request', function (): void {
            $async = new class implements ClientInterface, HttpAsyncClient {
                public function sendAsyncRequest(RequestInterface $request): FulfilledPromise
                {
                    return new FulfilledPromise('not a response');
                }

                public function sendRequest(RequestInterface $request): ResponseInterface
                {
                    return new Response(200);
                }
            };

            $results = (new PsrHttpClient($async))->sendAll([$this->requests[0]]);

            expect($results)->toHaveCount(1);
            expect($results[0])->toBeInstanceOf(UnexpectedValueException::class);
        });

        test('an empty list sends nothing', function (): void {
            $async = new AsyncHttpClient(
                fn (RequestInterface $request, int $number): ResponseInterface => new Response(200),
            );

            expect((new PsrHttpClient($async))->sendAll([]))->toBe([]);
            expect($async->log->getArrayCopy())->toBe([]);
        });

        test('sendAll on a client that cannot send concurrently is a logic error', function (): void {
            (new PsrHttpClient(new MockClient))->sendAll($this->requests);
        })->throws(LogicException::class);
    });
});

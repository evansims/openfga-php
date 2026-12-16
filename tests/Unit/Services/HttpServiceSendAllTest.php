<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Services;

use LogicException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use OpenFGA\Events\{EventDispatcher, HttpRequestSentEvent, HttpResponseReceivedEvent};
use OpenFGA\Exceptions\{NetworkError, NetworkException};
use OpenFGA\Network\{RequestManager, RequestManagerInterface};
use OpenFGA\Requests\ListStoresRequest;
use OpenFGA\Services\{AuthenticationServiceInterface, HttpService};
use OpenFGA\Tests\Support\Http\{AsyncHttpClient, TransportException};
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use PsrDiscovery\Collections\CandidatesCollection;
use PsrDiscovery\Implementations\Psr18\Clients;
use PsrMock\Psr18\Client as MockClient;
use RuntimeException;

use function array_slice;
use function strlen;

describe('HttpService::sendAll()', function (): void {
    beforeEach(function (): void {
        $this->manager = static function (
            ?ClientInterface $httpClient,
            ?AuthenticationServiceInterface $authentication = null,
        ): RequestManager {
            $factory = new Psr17Factory;

            return new RequestManager(
                url: 'https://fga.example.test',
                maxRetries: 3,
                authorizationHeader: 'Bearer SECRET-VALUE',
                httpClient: $httpClient,
                httpResponseFactory: $factory,
                httpStreamFactory: $factory,
                httpRequestFactory: $factory,
                authenticationService: $authentication,
            );
        };

        $this->requests = static fn (int $count): array => array_map(
            static fn (int $page): ListStoresRequest => new ListStoresRequest(pageSize: $page),
            range(1, $count),
        );

        $this->page = static function (RequestInterface $request): int {
            parse_str($request->getUri()->getQuery(), $query);

            return (int) $query['page_size'];
        };
    });

    test('sendAll returns each chunk\'s redacted request and response in order', function (): void {
        $async = new AsyncHttpClient(
            fn (RequestInterface $request, int $number): ResponseInterface => new Response(200 + $number),
            settleFirst: [3, 1],
        );
        $service = new HttpService(($this->manager)($async));

        $results = $service->sendAll(($this->requests)(3));

        expect($results)->toHaveCount(3);
        expect(array_slice($async->log->getArrayCopy(), 0, 3))->toBe(['send 1', 'send 2', 'send 3']);
        expect($async->requests[0]->getHeaderLine('Authorization'))->toBe('Bearer SECRET-VALUE');

        foreach ($results as $index => [$request, $response]) {
            expect(($this->page)($request))->toBe($index + 1);
            expect($request->getHeaderLine('Authorization'))->toBe('[redacted]');
            expect($response)->toBeInstanceOf(ResponseInterface::class);
            expect($response->getStatusCode())->toBe(201 + $index);
        }
    });

    test('an oversized response fails its chunk only', function (): void {
        $async = new AsyncHttpClient(
            fn (RequestInterface $request, int $number): ResponseInterface => new Response(
                200,
                [],
                str_repeat('a', 2 === $number ? 65 : 64),
            ),
        );
        $service = new HttpService(($this->manager)($async), maxResponseBytes: 64);

        $results = $service->sendAll(($this->requests)(3));
        $error = $results[1][1];

        expect($async->requests)->toHaveCount(3);
        expect($error)->toBeInstanceOf(NetworkException::class);
        expect($error->kind())->toBe(NetworkError::Unexpected);
        expect($error->context()['message'])->toBe('The response is larger than the limit of 64 bytes');
        expect($error->request()->getHeaderLine('Authorization'))->toBe('[redacted]');

        foreach ([$results[0][1], $results[2][1]] as $response) {
            expect($response)->toBeInstanceOf(ResponseInterface::class);
            expect(strlen((string) $response->getBody()))->toBe(64);
        }
    });

    test('the last request and response are the last chunk\'s', function (): void {
        $async = new AsyncHttpClient(
            fn (RequestInterface $request, int $number): ResponseInterface => new Response(200 + $number),
            settleFirst: [3, 2, 1],
        );
        $service = new HttpService(($this->manager)($async));

        $results = $service->sendAll(($this->requests)(3));

        expect($service->getLastRequest())->toBe($results[2][0]);
        expect(($this->page)($service->getLastRequest()))->toBe(3);
        expect($service->getLastResponse())->toBe($results[2][1]);
        expect($service->getLastResponse()->getStatusCode())->toBe(203);
    });

    test('a failed last chunk leaves the response its failure carries', function (): void {
        $oversized = new AsyncHttpClient(
            fn (RequestInterface $request, int $number): ResponseInterface => new Response(
                200,
                [],
                str_repeat('a', 3 === $number ? 65 : 1),
            ),
        );
        $refused = new AsyncHttpClient(function (RequestInterface $request, int $number): ResponseInterface {
            if (3 === $number) {
                throw new TransportException($request, 'connection refused');
            }

            return new Response(200);
        });
        $tooLarge = new HttpService(($this->manager)($oversized), maxResponseBytes: 64);
        $unreachable = new HttpService(($this->manager)($refused));

        $tooLargeResults = $tooLarge->sendAll(($this->requests)(3));
        $unreachableResults = $unreachable->sendAll(($this->requests)(3));

        expect($tooLarge->getLastRequest())->toBe($tooLargeResults[2][0]);
        expect($tooLarge->getLastResponse())->toBe($tooLargeResults[2][1]->response());
        expect(strlen((string) $tooLarge->getLastResponse()->getBody()))->toBe(65);
        expect($unreachable->getLastRequest())->toBe($unreachableResults[2][0]);
        expect($unreachableResults[2][1]->kind())->toBe(NetworkError::Request);
        expect($unreachable->getLastResponse())->toBeNull();
    });

    test('events fire for every chunk in order', function (): void {
        $async = new AsyncHttpClient(
            function (RequestInterface $request, int $number): ResponseInterface {
                if (2 === $number) {
                    throw new TransportException($request, 'connection refused');
                }

                return new Response(200);
            },
            settleFirst: [3],
        );
        $received = [];
        $dispatcher = new EventDispatcher;
        $dispatcher->addListener(
            HttpRequestSentEvent::class,
            function (HttpRequestSentEvent $event) use ($async): void {
                $async->log[] = 'sent ' . ($this->page)($event->getRequest());
            },
        );
        $dispatcher->addListener(
            HttpResponseReceivedEvent::class,
            function (HttpResponseReceivedEvent $event) use ($async, &$received): void {
                $page = ($this->page)($event->getRequest());
                $async->log[] = 'received ' . $page;
                $received[$page] = $event;
            },
        );
        $service = new HttpService(($this->manager)($async), $dispatcher);

        $results = $service->sendAll(($this->requests)(3));

        expect($async->log->getArrayCopy())->toBe([
            'sent 1', 'sent 2', 'sent 3',
            'send 1', 'send 2', 'send 3',
            'wait 1', 'settle 3', 'settle 1',
            'wait 2', 'settle 2',
            'wait 3',
            'received 1', 'received 2', 'received 3',
        ]);
        expect($received[1]->getResponse())->toBe($results[0][1]);
        expect($received[1]->getException())->toBeNull();
        expect($received[2]->getResponse())->toBeNull();
        expect($received[2]->getException())->toBe($results[1][1]);
        expect($received[3]->getResponse())->toBe($results[2][1]);
        expect($received[2]->getRequest()->getHeaderLine('Authorization'))->toBe('[redacted]');
    });

    test('a failure while building sends nothing', function (): void {
        $calls = 0;
        $authentication = test()->createMock(AuthenticationServiceInterface::class);
        $authentication->method('getAuthorizationHeader')->willReturnCallback(
            static function () use (&$calls): string {
                if (2 === ++$calls) {
                    throw new RuntimeException('the credential store is unavailable');
                }

                return 'Bearer SECRET-VALUE';
            },
        );
        $async = new AsyncHttpClient(
            fn (RequestInterface $request, int $number): ResponseInterface => new Response(200),
        );
        $sent = 0;
        $dispatcher = new EventDispatcher;
        $dispatcher->addListener(
            HttpRequestSentEvent::class,
            static function () use (&$sent): void {
                ++$sent;
            },
        );
        $service = new HttpService(($this->manager)($async, $authentication), $dispatcher);

        expect(fn () => $service->sendAll(($this->requests)(3)))
            ->toThrow(RuntimeException::class, 'the credential store is unavailable');
        expect($async->log->getArrayCopy())->toBe([]);
        expect($sent)->toBe(0);
        expect($service->getLastRequest())->toBeNull();
    });

    test('a service over a user-supplied request manager does not send concurrently', function (): void {
        $service = new HttpService(test()->createMock(RequestManagerInterface::class));

        expect($service->sendsConcurrently())->toBeFalse();
        expect(fn () => $service->sendAll(($this->requests)(2)))->toThrow(LogicException::class);
    });

    test('a service over a synchronous client does not send concurrently', function (): void {
        $client = new MockClient;
        $service = new HttpService(($this->manager)($client));

        expect($service->sendsConcurrently())->toBeFalse();
        expect(fn () => $service->sendAll(($this->requests)(2)))->toThrow(LogicException::class);
        expect($client->getTimeline())->toBe([]);
    });

    test('a service over an async client sends concurrently', function (): void {
        $async = new AsyncHttpClient(
            fn (RequestInterface $request, int $number): ResponseInterface => new Response(200),
        );

        expect((new HttpService(($this->manager)($async)))->sendsConcurrently())->toBeTrue();
    });

    test('a service whose HTTP client cannot be discovered does not send concurrently', function (): void {
        $candidates = CandidatesCollection::create(Clients::candidates()->all());
        $using = Clients::using();
        Clients::use(null);
        Clients::set(CandidatesCollection::create());

        try {
            expect((new HttpService(($this->manager)(null)))->sendsConcurrently())->toBeFalse();
        } finally {
            Clients::set($candidates);
            Clients::use($using);
        }
    });

    test('an empty list sends nothing and leaves the last request alone', function (): void {
        $async = new AsyncHttpClient(
            fn (RequestInterface $request, int $number): ResponseInterface => new Response(200),
        );
        $service = new HttpService(($this->manager)($async));

        expect($service->sendAll([]))->toBe([]);
        expect($async->log->getArrayCopy())->toBe([]);
        expect($service->getLastRequest())->toBeNull();
        expect($service->getLastResponse())->toBeNull();
    });
});

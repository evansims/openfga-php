<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Repositories;

use DateTimeImmutable;
use Http\Client\HttpAsyncClient;
use Http\Promise\Promise;
use LogicException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use OpenFGA\Events\{EventDispatcher, HttpResponseReceivedEvent};
use OpenFGA\Exceptions\{AuthenticationError, NetworkError, NetworkException};
use OpenFGA\Models\Collections\TupleKeys;
use OpenFGA\Models\{Store, TupleKey};
use OpenFGA\Network\RequestManager;
use OpenFGA\Repositories\HttpTupleRepository;
use OpenFGA\Schemas\SchemaValidator;
use OpenFGA\Services\{AuthenticationServiceInterface, HttpService, TupleFilterService};
use OpenFGA\Tests\Support\Http\{AsyncHttpClient, RecordingHttpClient, TransportException};
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use RuntimeException;

use function array_filter;
use function array_map;
use function array_values;
use function json_decode;
use function range;
use function str_starts_with;

describe('HttpTupleRepository concurrent chunk writes', function (): void {
    beforeEach(function (): void {
        $this->service = static function (
            ClientInterface $httpClient,
            ?AuthenticationServiceInterface $authentication = null,
            ?EventDispatcher $dispatcher = null,
        ): HttpService {
            $factory = new Psr17Factory;

            return new HttpService(new RequestManager(
                url: 'https://fga.example.test',
                maxRetries: 3,
                authorizationHeader: 'Bearer SECRET-VALUE',
                httpClient: $httpClient,
                httpResponseFactory: $factory,
                httpStreamFactory: $factory,
                httpRequestFactory: $factory,
                authenticationService: $authentication,
            ), $dispatcher);
        };

        $this->write = static function (HttpService $service, int $chunks, array $options): mixed {
            $repository = new HttpTupleRepository($service, new TupleFilterService, new SchemaValidator);

            return $repository->write(
                new Store('store-1', 'Documents', new DateTimeImmutable, new DateTimeImmutable),
                null,
                new TupleKeys(array_map(
                    static fn (int $number): TupleKey => new TupleKey('user:anne', 'viewer', 'document:' . $number),
                    range(1, $chunks),
                )),
                transactional: false,
                options: [...['maxTuplesPerChunk' => 1, 'retryDelaySeconds' => 0.0], ...$options],
            );
        };

        $this->chunk = static function (RequestInterface $request): int {
            $body = json_decode((string) $request->getBody(), true);

            return (int) substr($body['writes']['tuple_keys'][0]['object'], 9);
        };

        $this->traffic = static fn (AsyncHttpClient $client): array => array_values(array_filter(
            $client->log->getArrayCopy(),
            static fn (string $entry): bool => str_starts_with(
                $entry,
                'send',
            ) || str_starts_with($entry, 'wait') || str_starts_with($entry, 'sync'),
        ));
    });

    test('chunks are sent in groups of maxParallelRequests', function (): void {
        $async = new AsyncHttpClient(static fn (): ResponseInterface => new Response(200, [], '{}'));

        $result = ($this->write)(($this->service)($async), 5, ['maxParallelRequests' => 2]);

        expect(($this->traffic)($async))->toBe([
            'send 1', 'send 2', 'wait 1', 'wait 2',
            'send 3', 'send 4', 'wait 3', 'wait 4',
            'send 5', 'wait 5',
        ]);
        expect(array_map($this->chunk, $async->requests))->toBe([1, 2, 3, 4, 5]);
        expect($result->succeeded())->toBeTrue();
        expect($result->unwrap()->getTotalChunks())->toBe(5);
        expect($result->unwrap()->getSuccessfulChunks())->toBe(5);
        expect($result->unwrap()->getFailedChunks())->toBe(0);
    });

    test('maxParallelRequests 1 sends sequentially without the async API', function (): void {
        $async = new AsyncHttpClient(static fn (): ResponseInterface => new Response(200, [], '{}'));

        $result = ($this->write)(($this->service)($async), 3, ['maxParallelRequests' => 1]);

        expect(($this->traffic)($async))->toBe(['sync 1', 'sync 2', 'sync 3']);
        expect($result->unwrap()->getSuccessfulChunks())->toBe(3);
    });

    test('a single chunk is sent without the async API', function (): void {
        $async = new AsyncHttpClient(static fn (): ResponseInterface => new Response(200, [], '{}'));

        $result = ($this->write)(($this->service)($async), 1, ['maxParallelRequests' => 4]);

        expect(($this->traffic)($async))->toBe(['sync 1']);
        expect($result->unwrap()->getSuccessfulChunks())->toBe(1);
    });

    test('a client without async support writes sequentially', function (): void {
        $http = new RecordingHttpClient(static fn (): ResponseInterface => new Response(200, [], '{}'));

        $result = ($this->write)(($this->service)($http), 3, ['maxParallelRequests' => 4]);

        expect(array_map($this->chunk, $http->requests))->toBe([1, 2, 3]);
        expect($result->unwrap()->getSuccessfulChunks())->toBe(3);
    });

    test('a client that cannot send asynchronously writes every chunk through sendRequest', function (): void {
        $http = new class implements ClientInterface, HttpAsyncClient {
            /**
             * @var list<RequestInterface>
             */
            public array $requests = [];

            public function sendAsyncRequest(RequestInterface $request): Promise
            {
                throw new LogicException('You cannot use sendAsyncRequest() as the "guzzlehttp/promises" package is not installed.');
            }

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->requests[] = $request;

                return new Response(200, [], '{}');
            }
        };

        $result = ($this->write)(($this->service)($http), 5, ['maxParallelRequests' => 3]);

        expect(array_map($this->chunk, $http->requests))->toBe([1, 2, 3, 4, 5]);
        expect($result->succeeded())->toBeTrue();
        expect($result->unwrap()->getTotalChunks())->toBe(5);
        expect($result->unwrap()->getSuccessfulChunks())->toBe(5);
        expect($result->unwrap()->getFailedChunks())->toBe(0);
    });

    test('results are in chunk order when responses arrive out of order', function (): void {
        $async = new AsyncHttpClient(
            fn (RequestInterface $request): ResponseInterface => match (($this->chunk)($request)) {
                2 => new Response(400, [], '{"code":"validation_error","message":"chunk two"}'),
                4 => new Response(409, [], '{"code":"conflict","message":"chunk four"}'),
                default => new Response(200, [], '{}'),
            },
            settleFirst: [4, 3, 2, 1],
        );
        $service = ($this->service)($async);

        $result = ($this->write)($service, 4, ['maxParallelRequests' => 4]);
        $response = $result->unwrap();

        expect(($this->traffic)($async))->toBe([
            'send 1', 'send 2', 'send 3', 'send 4', 'wait 1', 'wait 2', 'wait 3', 'wait 4',
        ]);

        expect($response->getTotalChunks())->toBe(4);
        expect($response->getSuccessfulChunks())->toBe(2);
        expect($response->getFailedChunks())->toBe(2);
        expect(
            array_map(fn (NetworkException $error): int => ($this->chunk)($error->request()), $response->getErrors()),
        )
            ->toBe([2, 4]);
        expect($response->getErrors()[0]->kind())->toBe(NetworkError::Invalid);
        expect($response->getErrors()[1]->kind())->toBe(NetworkError::Conflict);
        expect(($this->chunk)($service->getLastRequest()))->toBe(4);
        expect($service->getLastResponse()->getStatusCode())->toBe(409);
    });

    test('a refused chunk is retried in a later group and the others are not resent', function (): void {
        $async = new AsyncHttpClient(
            fn (RequestInterface $request, int $number): ResponseInterface => 2 === $number
                ? new Response(429, ['Retry-After' => '0'], '{"code":"rate_limited","message":"slow down"}')
                : new Response(200, [], '{}'),
        );

        $result = ($this->write)(($this->service)($async), 4, ['maxParallelRequests' => 2, 'maxRetries' => 1]);

        expect(array_map($this->chunk, $async->requests))->toBe([1, 2, 2, 3, 4]);
        expect(($this->traffic)($async))->toBe([
            'send 1', 'send 2', 'wait 1', 'wait 2',
            'send 3', 'send 4', 'wait 3', 'wait 4',
            'send 5', 'wait 5',
        ]);
        expect($result->unwrap()->getTotalChunks())->toBe(4);
        expect($result->unwrap()->getSuccessfulChunks())->toBe(4);
        expect($result->unwrap()->getFailedChunks())->toBe(0);
    });

    test('a chunk refused on every attempt fails once its retries are spent', function (): void {
        $async = new AsyncHttpClient(
            fn (RequestInterface $request): ResponseInterface => 1 === ($this->chunk)($request)
                ? new Response(503, ['Retry-After' => '0'], '{"code":"unavailable","message":"busy"}')
                : new Response(200, [], '{}'),
        );

        $result = ($this->write)(($this->service)($async), 3, ['maxParallelRequests' => 3, 'maxRetries' => 2]);
        $response = $result->unwrap();

        expect(array_map($this->chunk, $async->requests))->toBe([1, 2, 3, 1, 1]);
        expect($response->getSuccessfulChunks())->toBe(2);
        expect($response->getFailedChunks())->toBe(1);
        expect($response->getErrors()[0]->response()->getStatusCode())->toBe(503);
    });

    test('stopOnFirstError starts no new group after a failure', function (): void {
        $async = new AsyncHttpClient(
            fn (RequestInterface $request): ResponseInterface => 1 === ($this->chunk)($request)
                ? new Response(400, [], '{"code":"validation_error","message":"bad tuple"}')
                : new Response(200, [], '{}'),
        );

        $result = ($this->write)(($this->service)($async), 4, ['maxParallelRequests' => 2, 'stopOnFirstError' => true]);
        $response = $result->unwrap();

        expect(array_map($this->chunk, $async->requests))->toBe([1, 2]);
        expect($response->getTotalChunks())->toBe(4);
        expect($response->getSuccessfulChunks())->toBe(1);
        expect($response->getFailedChunks())->toBe(1);
        expect($response->getErrors()[0]->kind())->toBe(NetworkError::Invalid);
    });

    test('a transport failure is not retried', function (): void {
        $async = new AsyncHttpClient(
            function (RequestInterface $request): ResponseInterface {
                if (1 === ($this->chunk)($request)) {
                    throw new TransportException($request, 'connection reset');
                }

                return new Response(200, [], '{}');
            },
        );

        $result = ($this->write)(($this->service)($async), 2, ['maxParallelRequests' => 2, 'maxRetries' => 2]);
        $error = $result->unwrap()->getFirstError();

        expect(($this->traffic)($async))->toBe(['send 1', 'send 2', 'wait 1', 'wait 2']);
        expect($error)->toBeInstanceOf(NetworkException::class);
        expect($error->kind())->toBe(NetworkError::Request);
        expect($error->request()->getHeaderLine('Authorization'))->toBe('[redacted]');
        expect($result->unwrap()->getSuccessfulChunks())->toBe(1);
        expect($result->unwrap()->getFailedChunks())->toBe(1);
    });

    test('a chunk that fails with something other than a network error is not retried', function (): void {
        $async = new AsyncHttpClient(
            static fn (): ResponseInterface => new Response(
                429,
                ['Retry-After' => '0'],
                '{"code":"rate_limited","message":"slow down"}',
            ),
        );
        $listenerError = new RuntimeException('the audit log is full');
        $dispatcher = new EventDispatcher;
        $dispatcher->addListener(
            HttpResponseReceivedEvent::class,
            function (HttpResponseReceivedEvent $event) use ($listenerError): void {
                if (1 === ($this->chunk)($event->getRequest())) {
                    throw $listenerError;
                }
            },
        );

        $result = ($this->write)(
            ($this->service)($async, dispatcher: $dispatcher),
            2,
            ['maxParallelRequests' => 2, 'maxRetries' => 1],
        );

        expect(array_map($this->chunk, $async->requests))->toBe([1, 2, 2]);
        expect(($this->traffic)($async))->toBe(['send 1', 'send 2', 'wait 1', 'wait 2', 'send 3', 'wait 3']);
        expect($result->failed())->toBeTrue();
        expect($result->err())->toBe($listenerError);
    });

    test('an authentication failure fails the write', function (): void {
        $calls = 0;
        $expired = AuthenticationError::TokenExpired->exception();
        $authentication = $this->createStub(AuthenticationServiceInterface::class);
        $authentication->method('getAuthorizationHeader')->willReturnCallback(
            static function () use (&$calls, $expired): string {
                if (3 === ++$calls) {
                    throw $expired;
                }

                return 'Bearer SECRET-VALUE';
            },
        );
        $async = new AsyncHttpClient(static fn (): ResponseInterface => new Response(200, [], '{}'));

        $result = ($this->write)(($this->service)($async, $authentication), 4, ['maxParallelRequests' => 2]);

        expect(($this->traffic)($async))->toBe(['send 1', 'send 2', 'wait 1', 'wait 2']);
        expect(array_map($this->chunk, $async->requests))->toBe([1, 2]);
        expect($result->failed())->toBeTrue();
        expect($result->err())->toBe($expired);
    });

    test('a group that cannot be built fails its chunks and the write goes on', function (bool $stopOnFirstError, array $sent, int $successful): void {
        $calls = 0;
        $unavailable = new RuntimeException('the credential store is unavailable');
        $authentication = $this->createStub(AuthenticationServiceInterface::class);
        $authentication->method('getAuthorizationHeader')->willReturnCallback(
            static function () use (&$calls, $unavailable): string {
                if (3 === ++$calls) {
                    throw $unavailable;
                }

                return 'Bearer SECRET-VALUE';
            },
        );
        $async = new AsyncHttpClient(static fn (): ResponseInterface => new Response(200, [], '{}'));

        $result = ($this->write)(
            ($this->service)($async, $authentication),
            6,
            ['maxParallelRequests' => 2, 'maxRetries' => 2, 'stopOnFirstError' => $stopOnFirstError],
        );
        $response = $result->unwrap();

        expect(array_map($this->chunk, $async->requests))->toBe($sent);
        expect($response->getTotalChunks())->toBe(6);
        expect($response->getSuccessfulChunks())->toBe($successful);
        expect($response->getFailedChunks())->toBe(2);
        expect($response->getErrors())->toBe([$unavailable, $unavailable]);
    })->with([
        'without stopOnFirstError' => [false, [1, 2, 5, 6], 4],
        'with stopOnFirstError' => [true, [1, 2], 2],
    ]);

    test('stopOnFirstError reports a sent chunk still waiting to retry as failed', function (): void {
        $async = new AsyncHttpClient(
            fn (RequestInterface $request): ResponseInterface => match (($this->chunk)($request)) {
                1 => new Response(400, [], '{"code":"validation_error","message":"bad tuple"}'),
                2 => new Response(429, ['Retry-After' => '0'], '{"code":"rate_limited","message":"slow down"}'),
                default => new Response(200, [], '{}'),
            },
        );

        $result = ($this->write)(
            ($this->service)($async),
            3,
            ['maxParallelRequests' => 3, 'maxRetries' => 1, 'stopOnFirstError' => true],
        );
        $response = $result->unwrap();

        expect(array_map($this->chunk, $async->requests))->toBe([1, 2, 3]);
        expect($response->getSuccessfulChunks())->toBe(1);
        expect($response->getFailedChunks())->toBe(2);
        expect(
            array_map(fn (NetworkException $error): int => ($this->chunk)($error->request()), $response->getErrors()),
        )
            ->toBe([1, 2]);
        expect($response->getErrors()[1]->response()->getStatusCode())->toBe(429);
    });

    test('a write with no successful chunk fails with the first error in chunk order', function (): void {
        $async = new AsyncHttpClient(
            fn (RequestInterface $request): ResponseInterface => new Response(
                400,
                [],
                '{"code":"validation_error","message":"chunk ' . ($this->chunk)($request) . '"}',
            ),
            settleFirst: [3, 2, 1],
        );

        $result = ($this->write)(($this->service)($async), 3, ['maxParallelRequests' => 3]);

        expect(($this->traffic)($async))->toBe(['send 1', 'send 2', 'send 3', 'wait 1', 'wait 2', 'wait 3']);
        expect($result->failed())->toBeTrue();
        expect($result->err())->toBeInstanceOf(NetworkException::class);
        expect(($this->chunk)($result->err()->request()))->toBe(1);
    });
});

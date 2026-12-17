<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use LogicException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use OpenFGA\Exceptions\{NetworkError, NetworkException};
use OpenFGA\Network\{HttpClientInterface, RequestManager};
use OpenFGA\Requests\ListStoresRequest;
use OpenFGA\Tests\Support\Http\{AsyncHttpClient, TransportException};
use OpenFGA\Tests\Support\Observability\SpanRecordingTelemetry;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use PsrMock\Psr18\Client as MockClient;
use RuntimeException;

describe('RequestManager::sendAll()', function (): void {
    beforeEach(function (): void {
        $this->manager = static function (
            ClientInterface $httpClient,
            ?SpanRecordingTelemetry $telemetry = null,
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
                telemetry: $telemetry,
            );
        };

        $this->requests = static fn (RequestManager $manager, int $count): array => array_map(
            static fn (int $page): RequestInterface => $manager->request(new ListStoresRequest(pageSize: $page)),
            range(1, $count),
        );
    });

    test('the request manager sends concurrently only through an async PSR-18 client', function (): void {
        $async = new AsyncHttpClient(
            fn (RequestInterface $request, int $number): ResponseInterface => new Response(200),
        );
        $wrapper = $this->createStub(HttpClientInterface::class);

        expect(($this->manager)($async)->sendsConcurrently())->toBeTrue();
        expect(($this->manager)(new MockClient)->sendsConcurrently())->toBeFalse();
        expect(
            (new RequestManager(
                url: 'https://fga.example.test',
                maxRetries: 0,
                httpClient: $async,
                httpClientWrapper: $wrapper,
            ))->sendsConcurrently(),
        )
            ->toBeFalse();
    });

    test('sendAll sends every request before waiting for any and returns the results in request order', function (): void {
        $async = new AsyncHttpClient(
            fn (RequestInterface $request, int $number): ResponseInterface => new Response(200 + $number),
            settleFirst: [3, 1],
        );
        $manager = ($this->manager)($async);
        $requests = ($this->requests)($manager, 3);

        $results = $manager->sendAll($requests);

        expect($async->requests)->toBe($requests);
        expect($async->log->getArrayCopy())->toBe([
            'send 1', 'send 2', 'send 3',
            'wait 1', 'settle 3', 'settle 1',
            'wait 2', 'settle 2',
            'wait 3',
        ]);
        expect(array_map(static fn (ResponseInterface $response): int => $response->getStatusCode(), $results))
            ->toBe([201, 202, 203]);
        expect($async->requests[0]->getHeaderLine('Authorization'))->toBe('Bearer SECRET-VALUE');
    });

    test('sendAll sends each request once even when refused', function (int $status): void {
        $async = new AsyncHttpClient(fn (RequestInterface $request, int $number): ResponseInterface => 1 === $number
            ? new Response($status, ['Retry-After' => '0'])
            : new Response(200));
        $manager = ($this->manager)($async);

        $results = $manager->sendAll(($this->requests)($manager, 2));

        expect($async->requests)->toHaveCount(2);
        expect($results[0]->getStatusCode())->toBe($status);
        expect($results[1]->getStatusCode())->toBe(200);
    })->with([429, 503]);

    test('a transport failure becomes a redacted Request failure', function (): void {
        $async = new AsyncHttpClient(function (RequestInterface $request, int $number): ResponseInterface {
            if (2 === $number) {
                throw new TransportException($request, 'connection refused');
            }

            return new Response(200);
        });
        $manager = ($this->manager)($async);

        $results = $manager->sendAll(($this->requests)($manager, 3));
        $error = $results[1];

        expect($async->requests)->toHaveCount(3);
        expect($results[0]->getStatusCode())->toBe(200);
        expect($results[2]->getStatusCode())->toBe(200);
        expect($error)->toBeInstanceOf(NetworkException::class);
        expect($error->kind())->toBe(NetworkError::Request);
        expect($error->getPrevious())->toBeNull();
        expect($error->context()['exception'])->toBe(TransportException::class);
        expect($error->context()['message'])->toContain('connection refused');
        expect($error->request()->getHeaderLine('Authorization'))->toBe('[redacted]');
        expect($error->getMessage())->not->toContain('SECRET-VALUE');
        expect(leakingDumpers([
            'print_r' => print_r($error, true),
            'trace' => (string) json_encode($error->getTrace(), JSON_PARTIAL_OUTPUT_ON_ERROR),
        ]))->toBe([]);
    });

    test('each request gets its own telemetry span', function (): void {
        $telemetry = new SpanRecordingTelemetry;
        $async = new AsyncHttpClient(
            function (RequestInterface $request, int $number): ResponseInterface {
                if (2 === $number) {
                    throw new TransportException($request, 'connection refused');
                }

                return new Response(200 + $number);
            },
            log: $telemetry->log,
        );
        $manager = ($this->manager)($async, $telemetry);

        $results = $manager->sendAll(($this->requests)($manager, 3));

        expect($telemetry->log->getArrayCopy())->toBe([
            'start 1', 'start 2', 'start 3',
            'send 1', 'send 2', 'send 3',
            'wait 1', 'settle 1',
            'wait 2', 'settle 2',
            'wait 3', 'settle 3',
            'end 1', 'end 2', 'end 3',
        ]);
        expect($telemetry->ended[1])->toBe(['response' => $results[0], 'exception' => null]);
        expect($telemetry->ended[2])->toBe(['response' => null, 'exception' => $results[1]]);
        expect($telemetry->ended[3])->toBe(['response' => $results[2], 'exception' => null]);

        foreach ($telemetry->started as $started) {
            expect($started->getHeaderLine('Authorization'))->toBe('[redacted]');
        }
    });

    test('a telemetry provider that throws fails only its own request', function (): void {
        $telemetry = new SpanRecordingTelemetry(throwOn: ['start 2', 'end 3']);
        $async = new AsyncHttpClient(
            fn (RequestInterface $request, int $number): ResponseInterface => new Response(200),
        );
        $manager = ($this->manager)($async, $telemetry);

        $results = $manager->sendAll(($this->requests)($manager, 3));

        expect($async->requests)->toHaveCount(2);
        expect($async->requests[0]->getUri()->getQuery())->toContain('page_size=1');
        expect($async->requests[1]->getUri()->getQuery())->toContain('page_size=3');
        expect($results)->toHaveCount(3);
        expect($results[0]->getStatusCode())->toBe(200);

        foreach ([$results[1], $results[2]] as $failure) {
            expect($failure)->toBeInstanceOf(NetworkException::class);
            expect($failure->kind())->toBe(NetworkError::Request);
            expect($failure->context()['exception'])->toBe(RuntimeException::class);
            expect($failure->request()->getHeaderLine('Authorization'))->toBe('[redacted]');
        }
    });

    test('an empty list sends nothing', function (): void {
        $async = new AsyncHttpClient(
            fn (RequestInterface $request, int $number): ResponseInterface => new Response(200),
        );

        expect(($this->manager)($async)->sendAll([]))->toBe([]);
        expect($async->log->getArrayCopy())->toBe([]);
    });

    test('sendAll on a manager that cannot send concurrently is a logic error', function (): void {
        $manager = ($this->manager)(new MockClient);

        $manager->sendAll(($this->requests)($manager, 2));
    })->throws(LogicException::class);
});

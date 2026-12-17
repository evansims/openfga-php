<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use OpenFGA\Client;
use OpenFGA\Exceptions\NetworkException;
use OpenFGA\Models\Collections\TupleKeys;
use OpenFGA\Observability\TelemetryInterface;
use OpenFGA\Responses\WriteTuplesResponse;
use OpenFGA\Results\{Failure, Success};
use OpenFGA\Tests\Support\Http\{RecordingHttpClient, TransportException};
use Psr\Http\Client\ClientInterface as HttpClientInterface;
use Psr\Http\Message\{RequestFactoryInterface, RequestInterface, ResponseFactoryInterface, ResponseInterface, StreamFactoryInterface, StreamInterface, UriInterface};
use RuntimeException;

use function OpenFGA\{tuple, tuples};

describe('Client writeTuples Non-Transactional Unit Tests', function (): void {
    beforeEach(function (): void {
        $this->mockHttpClient = $this->createMock(HttpClientInterface::class);
        $this->mockResponseFactory = $this->createStub(ResponseFactoryInterface::class);
        $this->mockStreamFactory = $this->createStub(StreamFactoryInterface::class);
        $this->mockRequestFactory = $this->createStub(RequestFactoryInterface::class);
        $this->mockTelemetry = $this->createStub(TelemetryInterface::class);
        $this->mockResponse = $this->createStub(ResponseInterface::class);
        $this->mockRequest = $this->createStub(RequestInterface::class);
        $this->mockStream = $this->createStub(StreamInterface::class);
        $this->mockUri = $this->createStub(UriInterface::class);

        // Setup basic factory mocks
        $this->mockRequestFactory
            ->method('createRequest')
            ->willReturn($this->mockRequest);

        $this->mockStreamFactory
            ->method('createStream')
            ->willReturn($this->mockStream);

        $this->mockStream
            ->method('getSize')
            ->willReturn(100);

        $this->mockRequest
            ->method('withHeader')
            ->willReturnSelf();

        $this->mockRequest
            ->method('withBody')
            ->willReturnSelf();

        $this->mockRequest
            ->method('getBody')
            ->willReturn($this->mockStream);

        $this->mockRequest
            ->method('getUri')
            ->willReturn($this->mockUri);

        $this->mockUri
            ->method('__toString')
            ->willReturn('https://api.openfga.dev/stores/store-id/write');

        $this->mockResponse
            ->method('getStatusCode')
            ->willReturn(200);

        $this->mockResponse
            ->method('getBody')
            ->willReturn($this->mockStream);

        $this->mockStream
            ->method('isSeekable')
            ->willReturn(true);

        $this->mockStream
            ->method('eof')
            ->willReturn(true);

        $this->clientWith = fn (TelemetryInterface $telemetry): Client => new Client(
            url: 'https://api.openfga.dev',
            httpClient: $this->mockHttpClient,
            httpResponseFactory: $this->mockResponseFactory,
            httpStreamFactory: $this->mockStreamFactory,
            httpRequestFactory: $this->mockRequestFactory,
            telemetry: $telemetry,
            httpMaxRetries: 3, // Use default HTTP-level retries like the working test
        );
        $this->client = ($this->clientWith)($this->mockTelemetry);
    });

    test('returns success for empty operation', function (): void {
        $this->mockHttpClient->expects($this->never())->method($this->anything());

        $writes = new TupleKeys([]);

        $result = $this->client->writeTuples(
            store: 'store-id',
            model: 'model-id',
            writes: $writes,
            transactional: false,
        );

        expect($result)->toBeInstanceOf(Success::class);

        /** @var WriteTuplesResponse $response */
        $response = $result->unwrap();
        expect($response->getTotalOperations())->toBe(0);
        expect($response->getTotalChunks())->toBe(0);
        expect($response->getSuccessfulChunks())->toBe(0);
        expect($response->getFailedChunks())->toBe(0);
    });

    test('processes single chunk sequentially', function (): void {
        $writes = tuples(
            tuple('user:alice', 'reader', 'document:1'),
            tuple('user:bob', 'reader', 'document:2'),
        );

        $this->mockHttpClient
            ->expects($this->once())
            ->method('sendRequest')
            ->willReturn($this->mockResponse);

        $result = $this->client->writeTuples(
            store: 'store-id',
            model: 'model-id',
            writes: $writes,
            transactional: false,
            maxParallelRequests: 1,
            maxTuplesPerChunk: 10,
        );

        expect($result)->toBeInstanceOf(Success::class);

        /** @var WriteTuplesResponse $response */
        $response = $result->unwrap();
        expect($response->isTransactional())->toBe(false);
        expect($response->getTotalOperations())->toBe(2);
        expect($response->getTotalChunks())->toBe(1);
        expect($response->getSuccessfulChunks())->toBe(1);
        expect($response->getFailedChunks())->toBe(0);
    });

    test('processes multiple chunks sequentially', function (): void {
        $writes = tuples(
            tuple('user:alice', 'reader', 'document:1'),
            tuple('user:bob', 'reader', 'document:2'),
            tuple('user:charlie', 'reader', 'document:3'),
        );

        $this->mockHttpClient
            ->expects($this->exactly(2)) // 3 tuples split into 2 chunks (size 2)
            ->method('sendRequest')
            ->willReturn($this->mockResponse);

        $result = $this->client->writeTuples(
            store: 'store-id',
            model: 'model-id',
            writes: $writes,
            transactional: false,
            maxParallelRequests: 1,
            maxTuplesPerChunk: 2, // Force chunking
        );

        expect($result)->toBeInstanceOf(Success::class);

        /** @var WriteTuplesResponse $response */
        $response = $result->unwrap();
        expect($response->isTransactional())->toBe(false);
        expect($response->getTotalOperations())->toBe(3);
        expect($response->getTotalChunks())->toBe(2);
        expect($response->getSuccessfulChunks())->toBe(2);
        expect($response->getFailedChunks())->toBe(0);
    });

    test('validates and normalizes parameters', function (): void {
        $writes = tuples(
            tuple('user:alice', 'reader', 'document:1'),
        );

        $this->mockHttpClient
            ->expects($this->once())
            ->method('sendRequest')
            ->willReturn($this->mockResponse);

        $result = $this->client->writeTuples(
            store: 'store-id',
            model: 'model-id',
            writes: $writes,
            transactional: false,
            maxParallelRequests: -1,     // Should be normalized to 1
            maxTuplesPerChunk: 200,      // Should be normalized to 100
            maxRetries: -1,              // Should be normalized to 0
            retryDelaySeconds: -5.0,     // Should be normalized to 0.0
        );

        expect($result)->toBeInstanceOf(Success::class);
    });

    test('handles chunk processing failure in sequential mode', function (): void {
        $writes = tuples(
            tuple('user:alice', 'reader', 'document:1'),
        );

        $failureResponse = $this->createStub(ResponseInterface::class);
        $failureResponse->method('getStatusCode')->willReturn(500);
        $failureResponse->method('getBody')->willReturn($this->mockStream);
        $this->mockStream->method('getContents')->willReturn('{"error": "Internal Server Error"}');

        $this->mockHttpClient
            ->expects($this->exactly(2)) // Will try twice with maxRetries: 1
            ->method('sendRequest')
            ->willReturn($failureResponse);

        $result = $this->client->writeTuples(
            store: 'store-id',
            model: 'model-id',
            writes: $writes,
            transactional: false,
            maxRetries: 1, // Allow one retry to see if behavior changes
            retryDelaySeconds: 0.0,
        );

        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->err())->toBeInstanceOf(NetworkException::class);
    });

    test('implements retry logic for failed chunks', function (): void {
        $writes = tuples(
            tuple('user:alice', 'reader', 'document:1'),
        );

        $failureResponse = $this->createStub(ResponseInterface::class);
        $failureResponse->method('getStatusCode')->willReturn(429); // Rate limited
        $failureResponse->method('getBody')->willReturn($this->mockStream);
        $this->mockStream->method('getContents')->willReturn('{"error": "Rate limited"}');

        $successResponse = $this->createStub(ResponseInterface::class);
        $successResponse->method('getStatusCode')->willReturn(200);
        $successResponse->method('getBody')->willReturn($this->mockStream);

        $this->mockHttpClient
            ->expects($this->exactly(2)) // 1 initial + 1 retry
            ->method('sendRequest')
            ->willReturnOnConsecutiveCalls($failureResponse, $successResponse);

        $result = $this->client->writeTuples(
            store: 'store-id',
            model: 'model-id',
            writes: $writes,
            transactional: false,
            maxRetries: 1,
            retryDelaySeconds: 0.0,
        );

        expect($result)->toBeInstanceOf(Success::class);

        /** @var WriteTuplesResponse $response */
        $response = $result->unwrap();
        expect($response->getTotalChunks())->toBe(1);
        expect($response->getSuccessfulChunks())->toBe(1);
        expect($response->getFailedChunks())->toBe(0);
    });

    test('stops on first error when configured', function (): void {
        $writes = tuples(
            tuple('user:alice', 'reader', 'document:1'),
            tuple('user:bob', 'reader', 'document:2'),
            tuple('user:charlie', 'reader', 'document:3'),
        );

        $failureResponse = $this->createStub(ResponseInterface::class);
        $failureResponse->method('getStatusCode')->willReturn(500);
        $failureResponse->method('getBody')->willReturn($this->mockStream);
        $this->mockStream->method('getContents')->willReturn('{"error": "Internal Server Error"}');

        $this->mockHttpClient
            ->expects($this->once()) // Should stop after first failure
            ->method('sendRequest')
            ->willReturn($failureResponse);

        $result = $this->client->writeTuples(
            store: 'store-id',
            model: 'model-id',
            writes: $writes,
            transactional: false,
            maxParallelRequests: 1,
            maxTuplesPerChunk: 1, // 3 chunks
            stopOnFirstError: true,
        );

        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->err())->toBeInstanceOf(NetworkException::class);
    });

    test('continues processing when stopOnFirstError is false', function (): void {
        $writes = tuples(
            tuple('user:alice', 'reader', 'document:1'),
            tuple('user:bob', 'reader', 'document:2'),
        );

        $failureResponse = $this->createStub(ResponseInterface::class);
        $failureResponse->method('getStatusCode')->willReturn(500);
        $failureResponse->method('getBody')->willReturn($this->mockStream);

        $successResponse = $this->createStub(ResponseInterface::class);
        $successResponse->method('getStatusCode')->willReturn(200);
        $successResponse->method('getBody')->willReturn($this->mockStream);

        $this->mockHttpClient
            ->expects($this->exactly(2)) // Should process both chunks
            ->method('sendRequest')
            ->willReturnOnConsecutiveCalls($failureResponse, $successResponse);

        $result = $this->client->writeTuples(
            store: 'store-id',
            model: 'model-id',
            writes: $writes,
            transactional: false,
            maxParallelRequests: 1,
            maxTuplesPerChunk: 1, // 2 chunks
            stopOnFirstError: false,
        );

        expect($result)->toBeInstanceOf(Success::class);

        /** @var WriteTuplesResponse $response */
        $response = $result->unwrap();
        expect($response->getTotalChunks())->toBe(2);
        expect($response->getSuccessfulChunks())->toBe(1);
        expect($response->getFailedChunks())->toBe(1);
    });

    test('handles exceptions in sequential processing', function (): void {
        $writes = tuples(
            tuple('user:alice', 'reader', 'document:1'),
        );

        $this->mockHttpClient
            ->expects($this->once())
            ->method('sendRequest')
            ->willThrowException(new RuntimeException('Connection failed'));

        $result = $this->client->writeTuples(
            store: 'store-id',
            model: 'model-id',
            writes: $writes,
            transactional: false,
            maxRetries: 0,
        );

        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->err())->toBeInstanceOf(NetworkException::class);
        expect($result->err()->getPrevious())->toBeNull();
        expect($result->err()->context()['exception'])->toBe(RuntimeException::class);
    });

    test('a non-transactional write is recorded as one writeTuples operation', function (): void {
        $writes = tuples(
            tuple('user:alice', 'reader', 'document:1'),
        );

        $this->mockHttpClient
            ->expects($this->once())
            ->method('sendRequest')
            ->willReturn($this->mockResponse);

        $telemetry = $this->createMock(TelemetryInterface::class);

        $telemetry
            ->expects($this->once())
            ->method('startOperation')
            ->with('writeTuples', 'store-id', 'model-id');

        $telemetry
            ->expects($this->once())
            ->method('endOperation')
            ->with($this->anything(), true);

        $result = ($this->clientWith)($telemetry)->writeTuples('store-id', 'model-id', $writes, transactional: false);

        expect($result)->toBeInstanceOf(Success::class);
    });

    test('uses parallel processing when maxParallelRequests > 1', function (): void {
        $writes = tuples(
            tuple('user:alice', 'reader', 'document:1'),
            tuple('user:bob', 'reader', 'document:2'),
            tuple('user:charlie', 'reader', 'document:3'),
            tuple('user:david', 'reader', 'document:4'),
        );

        $this->mockHttpClient
            ->expects($this->exactly(2)) // 4 tuples split into 2 chunks
            ->method('sendRequest')
            ->willReturn($this->mockResponse);

        $result = $this->client->writeTuples(
            store: 'store-id',
            model: 'model-id',
            writes: $writes,
            transactional: false,
            maxParallelRequests: 2,  // Should trigger parallel processing
            maxTuplesPerChunk: 2,
        );

        expect($result)->toBeInstanceOf(Success::class);

        /** @var WriteTuplesResponse $response */
        $response = $result->unwrap();
        expect($response->getTotalOperations())->toBe(4);
        expect($response->getTotalChunks())->toBe(2);
        expect($response->getSuccessfulChunks())->toBe(2);
        expect($response->getFailedChunks())->toBe(0);
    });

    test('handles mixed writes and deletes correctly', function (): void {
        $writes = tuples(
            tuple('user:alice', 'reader', 'document:1'),
        );

        $deletes = tuples(
            tuple('user:bob', 'reader', 'document:2'),
            tuple('user:charlie', 'reader', 'document:3'),
        );

        $this->mockHttpClient
            ->expects($this->once()) // All 3 operations fit in one chunk
            ->method('sendRequest')
            ->willReturn($this->mockResponse);

        $result = $this->client->writeTuples(
            store: 'store-id',
            model: 'model-id',
            writes: $writes,
            deletes: $deletes,
            transactional: false,
            maxTuplesPerChunk: 10,
        );

        expect($result)->toBeInstanceOf(Success::class);

        /** @var WriteTuplesResponse $response */
        $response = $result->unwrap();
        expect($response->getTotalOperations())->toBe(3);
        expect($response->getTotalChunks())->toBe(1);
        expect($response->getSuccessfulChunks())->toBe(1);
        expect($response->getFailedChunks())->toBe(0);
    });
});

describe('writeTuples chunk retries', function (): void {
    test('a chunk is retried only after a 409, 429 or 5xx answer', function (int $status, int $posts): void {
        $http = new RecordingHttpClient(
            fn () => RecordingHttpClient::json($status, '{"code":"internal_error","message":"no"}'),
        );

        $result = $http->client()->writeTuples(
            store: 'store-1',
            model: 'model-1',
            writes: tuples(tuple('user:anne', 'viewer', 'document:1')),
            transactional: false,
            maxRetries: 2,
            retryDelaySeconds: 0.0,
        );

        expect($result->failed())->toBeTrue();
        expect($http->requests)->toHaveCount($posts);
    })->with([[400, 1], [401, 1], [403, 1], [404, 1], [422, 1], [409, 3], [429, 3], [500, 3], [503, 3]]);

    test('a chunk is not retried after a transport error', function (): void {
        $http = new RecordingHttpClient(
            fn (RequestInterface $request) => throw new TransportException($request, 'connection reset'),
        );

        $result = $http->client(options: ['httpMaxRetries' => 3])->writeTuples(
            store: 'store-1',
            model: 'model-1',
            writes: tuples(tuple('user:anne', 'viewer', 'document:1')),
            transactional: false,
            maxRetries: 2,
            retryDelaySeconds: 0.0,
        );

        expect($result->failed())->toBeTrue();
        expect($result->err())->toBeInstanceOf(NetworkException::class);
        expect($http->requests)->toHaveCount(1);
    });

    test('one chunk attempt is one POST', function (): void {
        $http = new RecordingHttpClient(
            fn () => RecordingHttpClient::json(503, '{"code":"unavailable","message":"try again"}'),
        );

        $result = $http->client(options: ['httpMaxRetries' => 3])->writeTuples(
            store: 'store-1',
            model: 'model-1',
            writes: tuples(tuple('user:anne', 'viewer', 'document:1')),
            transactional: false,
            maxRetries: 3,
            retryDelaySeconds: 0.0,
        );

        expect($result->failed())->toBeTrue();
        expect($http->requests)->toHaveCount(4);
    });

    test('a chunk the server applied but answered 503 for is counted failed', function (): void {
        $http = new RecordingHttpClient(fn (RequestInterface $request, int $n): ResponseInterface => match ($n) {
            1 => RecordingHttpClient::json(503, '{"code":"unavailable","message":"try again"}'),
            2 => RecordingHttpClient::json(
                400,
                '{"code":"write_failed_due_to_invalid_input","message":"cannot write a tuple which already exists"}',
            ),
            default => RecordingHttpClient::json(200, '{}'),
        });

        $result = $http->client()->writeTuples(
            store: 'store-1',
            model: 'model-1',
            writes: tuples(
                tuple('user:anne', 'viewer', 'document:1'),
                tuple('user:bob', 'viewer', 'document:2'),
            ),
            transactional: false,
            maxTuplesPerChunk: 1,
            maxRetries: 2,
            retryDelaySeconds: 0.0,
        );

        expect($result)->toBeInstanceOf(Success::class);

        /** @var WriteTuplesResponse $response */
        $response = $result->unwrap();
        expect($response->getSuccessfulChunks())->toBe(1);
        expect($response->getFailedChunks())->toBe(1);

        $error = $response->getFirstError();
        expect($error)->toBeInstanceOf(NetworkException::class);
        expect($error->response()?->getStatusCode())->toBe(400);

        expect($http->requests)->toHaveCount(3);
        expect((string) $http->requests[0]->getBody())->toContain('user:anne');
        expect((string) $http->requests[1]->getBody())->toContain('user:anne');
        expect((string) $http->requests[2]->getBody())->toContain('user:bob');
    });
});

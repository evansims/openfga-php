<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use Closure;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use OpenFGA\Exceptions\{AuthenticationError, NetworkError, NetworkException};
use OpenFGA\Models\Collections\TupleKeys;
use OpenFGA\Models\TupleKey;
use OpenFGA\Network\{BatchRequestProcessor, ConcurrentExecutorInterface, RequestManagerFactory};
use OpenFGA\Requests\WriteTuplesRequest;
use OpenFGA\Responses\{WriteTuplesResponse, WriteTuplesResponseInterface};
use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
use OpenFGA\Schemas\SchemaValidator;
use OpenFGA\Tests\Support\Http\{RecordingHttpClient, TransportException};
use Psr\Http\Message\{RequestInterface, ResponseInterface};

function batchProcessor(
    RecordingHttpClient $http,
    ?string $authorizationHeader = null,
    ?ConcurrentExecutorInterface $concurrentExecutor = null,
): BatchRequestProcessor {
    $psr17 = new Psr17Factory;

    return new BatchRequestProcessor(new RequestManagerFactory(
        url: 'https://test.example.com',
        authorizationHeader: $authorizationHeader,
        httpClient: $http,
        httpStreamFactory: $psr17,
        httpRequestFactory: $psr17,
        httpResponseFactory: $psr17,
        telemetry: null,
        concurrentExecutor: $concurrentExecutor,
    ));
}

function batchAnswers(ResponseInterface ...$responses): RecordingHttpClient
{
    return new RecordingHttpClient(
        fn (RequestInterface $request, int $n): ResponseInterface => $responses[$n - 1] ?? end($responses),
    );
}

function batchOk(): ResponseInterface
{
    return RecordingHttpClient::json(200, '{}');
}

function batchRejected(int $status = 400): ResponseInterface
{
    return RecordingHttpClient::json($status, '{"code":"validation_error","message":"no"}');
}

function batchExecutor(?Closure $results = null): ConcurrentExecutorInterface
{
    return new class($results) implements ConcurrentExecutorInterface {
        /**
         * @var array<int, mixed>
         */
        public array $results = [];

        public function __construct(private readonly ?Closure $fixed)
        {
        }

        public function executeParallel(array $tasks, int $maxConcurrent = 10, bool $stopOnFirstError = false): array
        {
            $this->results = null === $this->fixed
                ? array_map(static fn (callable $task): mixed => $task(), $tasks)
                : ($this->fixed)();

            return $this->results;
        }

        public function getMaxRecommendedConcurrency(): int
        {
            return 10;
        }

        public function supportsConcurrency(): bool
        {
            return true;
        }
    };
}

beforeEach(function (): void {
    $this->processor = batchProcessor(batchAnswers(batchOk()));

    $this->tupleKeys = new TupleKeys([
        new TupleKey('user:alice', 'reader', 'document:doc1'),
        new TupleKey('user:bob', 'writer', 'document:doc2'),
        new TupleKey('user:charlie', 'admin', 'document:doc3'),
    ]);
});

it('constructs with request manager factory', function (): void {
    expect($this->processor)->toBeInstanceOf(BatchRequestProcessor::class);
});

it('returns null for last request and response initially', function (): void {
    expect($this->processor->getLastRequest())->toBeNull();
    expect($this->processor->getLastResponse())->toBeNull();
});

it('processes empty request successfully', function (): void {
    $emptyRequest = new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
    );

    $result = $this->processor->process($emptyRequest);

    expect($result)->toBeInstanceOf(SuccessInterface::class);

    $response = $result->unwrap();
    expect($response)->toBeInstanceOf(WriteTuplesResponse::class);
    expect($response->getTotalOperations())->toBe(0);
    expect($response->getTotalChunks())->toBe(0);
    expect($response->getSuccessfulChunks())->toBe(0);
    expect($response->getFailedChunks())->toBe(0);
});

it('processes empty transactional request successfully', function (): void {
    $emptyRequest = new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        transactional: true,
    );

    $result = $this->processor->process($emptyRequest);

    expect($result)->toBeInstanceOf(SuccessInterface::class);

    $response = $result->unwrap();
    expect($response->isTransactional())->toBeTrue();
    expect($response->getTotalOperations())->toBe(0);
    expect($response->getTotalChunks())->toBe(0);
});

it('sends a confirmed transactional write once', function (): void {
    $http = batchAnswers(batchOk());

    $result = batchProcessor($http)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: $this->tupleKeys,
        transactional: true,
    ));

    expect($result)->toBeInstanceOf(SuccessInterface::class);
    expect($result->unwrap())->toBeInstanceOf(WriteTuplesResponseInterface::class);
    expect($result->unwrap()->isTransactional())->toBeTrue();
    expect($http->requests)->toHaveCount(1);
});

it('handles non-transactional request with writes', function (): void {
    $http = batchAnswers(batchOk());

    $result = batchProcessor($http)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: $this->tupleKeys,
        transactional: false,
        maxTuplesPerChunk: 2,
    ));

    expect($result)->toBeInstanceOf(SuccessInterface::class);

    $response = $result->unwrap();
    expect($response->isTransactional())->toBeFalse();
    expect($response->getTotalOperations())->toBe(3);
    expect($response->getTotalChunks())->toBe(2);
    expect($response->getSuccessfulChunks())->toBe(2);
    expect($http->requests)->toHaveCount(2);
});

it('handles non-transactional request with deletes', function (): void {
    $http = batchAnswers(batchOk());

    $result = batchProcessor($http)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        deletes: $this->tupleKeys,
        transactional: false,
        maxTuplesPerChunk: 1,
    ));

    expect($result)->toBeInstanceOf(SuccessInterface::class);

    $response = $result->unwrap();
    expect($response->isTransactional())->toBeFalse();
    expect($response->getTotalOperations())->toBe(3);
    expect($response->getSuccessfulChunks())->toBe(3);
    expect($http->requests)->toHaveCount(3);
});

it('handles non-transactional request with both writes and deletes', function (): void {
    $http = batchAnswers(batchOk());

    $result = batchProcessor($http)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: new TupleKeys([new TupleKey('user:alice', 'reader', 'document:doc1')]),
        deletes: new TupleKeys([new TupleKey('user:bob', 'writer', 'document:doc2')]),
        transactional: false,
        maxTuplesPerChunk: 1,
    ));

    expect($result)->toBeInstanceOf(SuccessInterface::class);

    $response = $result->unwrap();
    expect($response->isTransactional())->toBeFalse();
    expect($response->getTotalOperations())->toBe(2);
    expect($response->getTotalChunks())->toBe(2);
});

it('handles requests with different chunk sizes', function (): void {
    $http = batchAnswers(batchOk());

    $result = batchProcessor($http)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: new TupleKeys([
            new TupleKey('user:alice', 'reader', 'document:doc1'),
            new TupleKey('user:bob', 'writer', 'document:doc2'),
            new TupleKey('user:charlie', 'admin', 'document:doc3'),
            new TupleKey('user:dave', 'reader', 'document:doc4'),
            new TupleKey('user:eve', 'writer', 'document:doc5'),
        ]),
        transactional: false,
        maxTuplesPerChunk: 2,
    ));

    expect($result)->toBeInstanceOf(SuccessInterface::class);

    $response = $result->unwrap();
    expect($response->getTotalOperations())->toBe(5);
    expect($response->getTotalChunks())->toBe(3);
    expect($response->isTransactional())->toBeFalse();
});

it('handles requests with retry configuration', function (): void {
    $http = batchAnswers(batchOk());

    $result = batchProcessor($http)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: $this->tupleKeys,
        transactional: false,
        maxTuplesPerChunk: 1,
        maxRetries: 3,
        retryDelaySeconds: 0.0,
    ));

    expect($result)->toBeInstanceOf(SuccessInterface::class);
    expect($result->unwrap()->getTotalOperations())->toBe(3);
    expect($http->requests)->toHaveCount(3);
});

it('handles requests with parallel processing configuration', function (): void {
    $http = batchAnswers(batchOk());

    $result = batchProcessor($http)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: $this->tupleKeys,
        transactional: false,
        maxParallelRequests: 2,
        maxTuplesPerChunk: 1,
    ));

    expect($result)->toBeInstanceOf(SuccessInterface::class);
    expect($result->unwrap()->getTotalOperations())->toBe(3);
    expect($result->unwrap()->getSuccessfulChunks())->toBe(3);
});

it('stops after the first failed chunk when asked to', function (): void {
    $http = batchAnswers(batchRejected());

    $result = batchProcessor($http)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: $this->tupleKeys,
        transactional: false,
        maxTuplesPerChunk: 1,
        stopOnFirstError: true,
    ));

    expect($result)->toBeInstanceOf(FailureInterface::class);
    expect($http->requests)->toHaveCount(1);
});

it('can be constructed with different factory configurations', function (): void {
    $factory = new RequestManagerFactory(
        url: 'https://different.example.com',
        authorizationHeader: 'Bearer test-token',
        httpClient: null,
        httpStreamFactory: null,
        httpRequestFactory: null,
        httpResponseFactory: null,
        telemetry: null,
        defaultMaxRetries: 5,
    );

    $processor = new BatchRequestProcessor($factory);

    expect($processor)->toBeInstanceOf(BatchRequestProcessor::class);
    expect($processor->getLastRequest())->toBeNull();
    expect($processor->getLastResponse())->toBeNull();
});

it('processes large batches with appropriate chunking', function (): void {
    $largeBatch = [];

    for ($i = 0; 250 > $i; $i++) {
        $largeBatch[] = new TupleKey("user:user{$i}", 'reader', "document:doc{$i}");
    }

    $http = batchAnswers(batchOk());

    $result = batchProcessor($http)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: new TupleKeys($largeBatch),
        transactional: false,
        maxTuplesPerChunk: 100,
    ));

    expect($result)->toBeInstanceOf(SuccessInterface::class);

    $response = $result->unwrap();
    expect($response->getTotalOperations())->toBe(250);
    expect($response->getTotalChunks())->toBe(3);
    expect($response->isTransactional())->toBeFalse();
});

it('handles edge case with single tuple operation', function (): void {
    $http = batchAnswers(batchOk());

    $result = batchProcessor($http)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: new TupleKeys([new TupleKey('user:single', 'reader', 'document:single')]),
        transactional: false,
        maxTuplesPerChunk: 100,
    ));

    expect($result)->toBeInstanceOf(SuccessInterface::class);
    expect($result->unwrap()->getTotalOperations())->toBe(1);
});

it('treats a 207 answer as an unexpected failure', function (): void {
    $http = batchAnswers(new Response(207));

    $result = batchProcessor($http)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: new TupleKeys([new TupleKey('user:anne', 'reader', 'document:one')]),
        transactional: false,
        maxTuplesPerChunk: 1,
    ));

    expect($result)->toBeInstanceOf(FailureInterface::class);
    expect($result->err())->toBeInstanceOf(NetworkException::class);
    expect($result->err()->kind())->toBe(NetworkError::Unexpected);
    expect($http->requests)->toHaveCount(1);
});

test('no confirmed chunk is a Failure', function (): void {
    $http = batchAnswers(batchRejected(), batchRejected());

    $result = batchProcessor($http)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: new TupleKeys([
            new TupleKey('user:anne', 'reader', 'document:one'),
            new TupleKey('user:bob', 'reader', 'document:two'),
        ]),
        transactional: false,
        maxTuplesPerChunk: 1,
    ));

    expect($result)->toBeInstanceOf(FailureInterface::class);
    expect($result->err())->toBeInstanceOf(NetworkException::class);
    expect($result->err()->kind())->toBe(NetworkError::Invalid);
    expect($http->requests)->toHaveCount(2);
});

test('some confirmed chunks are a Success that counts the failures', function (): void {
    $http = batchAnswers(batchOk(), batchRejected());

    $result = batchProcessor($http)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: new TupleKeys([
            new TupleKey('user:anne', 'reader', 'document:one'),
            new TupleKey('user:bob', 'reader', 'document:two'),
        ]),
        transactional: false,
        maxTuplesPerChunk: 1,
    ));

    expect($result)->toBeInstanceOf(SuccessInterface::class);

    $response = $result->unwrap();
    expect($response->getTotalChunks())->toBe(2);
    expect($response->getSuccessfulChunks())->toBe(1);
    expect($response->getFailedChunks())->toBe(1);
    expect($response->getErrors())->toHaveCount(1);
    expect($response->getFirstError())->toBeInstanceOf(NetworkException::class);
    expect($response->getFirstError()->kind())->toBe(NetworkError::Invalid);
});

test('a failed transactional write is a Failure', function (): void {
    $http = batchAnswers(batchRejected());

    $result = batchProcessor($http)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: $this->tupleKeys,
        transactional: true,
    ));

    expect($result)->toBeInstanceOf(FailureInterface::class);
    expect($result->err())->toBeInstanceOf(NetworkException::class);
    expect($result->err()->kind())->toBe(NetworkError::Invalid);
    expect($http->requests)->toHaveCount(1);
});

test('a transport error is a Failure after one request', function (bool $transactional): void {
    $http = new RecordingHttpClient(
        fn (RequestInterface $request) => throw new TransportException($request, 'connection reset'),
    );

    $result = batchProcessor($http)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: new TupleKeys([new TupleKey('user:anne', 'reader', 'document:one')]),
        transactional: $transactional,
        maxRetries: 3,
        retryDelaySeconds: 0.0,
    ));

    expect($result)->toBeInstanceOf(FailureInterface::class);
    expect($result->err())->toBeInstanceOf(NetworkException::class);
    expect($result->err()->kind())->toBe(NetworkError::Request);
    expect($http->requests)->toHaveCount(1);
})->with(['transactional' => [true], 'non-transactional' => [false]]);

test('a transport error after a success leaves no response behind', function (): void {
    $http = new RecordingHttpClient(fn (RequestInterface $request, int $n): ResponseInterface => match ($n) {
        1 => batchOk(),
        default => throw new TransportException($request, 'connection reset'),
    });
    $processor = batchProcessor($http, 'Bearer SECRET-VALUE');
    $tuples = new TupleKeys([new TupleKey('user:anne', 'reader', 'document:one')]);

    $first = $processor->process(
        new WriteTuplesRequest(store: 'test-store', model: 'test-model', writes: $tuples, transactional: false),
    );
    $firstRequest = $processor->getLastRequest();

    expect($first)->toBeInstanceOf(SuccessInterface::class);
    expect($firstRequest->getUri()->getPath())->toBe('/stores/test-store/write');
    expect($processor->getLastResponse())->toBeInstanceOf(ResponseInterface::class);

    $second = $processor->process(
        new WriteTuplesRequest(store: 'other-store', model: 'test-model', writes: $tuples, transactional: false),
    );

    expect($second)->toBeInstanceOf(FailureInterface::class);
    expect($http->requests)->toHaveCount(2);
    expect($processor->getLastRequest())->not->toBe($firstRequest);
    expect($processor->getLastRequest())->not->toBe($http->requests[1]);
    expect($processor->getLastRequest()->getUri()->getPath())->toBe('/stores/other-store/write');
    expect($processor->getLastResponse())->toBeNull();
    expect($processor->getLastRequest()->getHeaderLine('Authorization'))->toBe('[redacted]');
    expect($http->requests[1]->getHeaderLine('Authorization'))->toBe('Bearer SECRET-VALUE');
});

test('a chunk that succeeds on its retry is a Success', function (): void {
    $http = batchAnswers(batchRejected(503), batchOk());

    $result = batchProcessor($http)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: new TupleKeys([new TupleKey('user:anne', 'reader', 'document:one')]),
        transactional: false,
        maxRetries: 1,
        retryDelaySeconds: 0.0,
    ));

    expect($result)->toBeInstanceOf(SuccessInterface::class);
    expect($http->requests)->toHaveCount(2);

    $response = $result->unwrap();
    expect($response->getSuccessfulChunks())->toBe(1);
    expect($response->getFailedChunks())->toBe(0);
    expect($response->getErrors())->toBe([]);
});

test('a chunk the server applied but answered 5xx is counted failed with the later error', function (): void {
    $http = batchAnswers(batchRejected(503), batchRejected(400));

    $result = batchProcessor($http)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: new TupleKeys([new TupleKey('user:anne', 'reader', 'document:one')]),
        transactional: false,
        maxRetries: 1,
        retryDelaySeconds: 0.0,
    ));

    expect($http->requests)->toHaveCount(2);
    expect($result)->toBeInstanceOf(FailureInterface::class);
    expect($result->err())->toBeInstanceOf(NetworkException::class);
    expect($result->err()->kind())->toBe(NetworkError::Invalid);
    expect($result->err()->response()->getStatusCode())->toBe(400);
});

test('a chunk waits as long as Retry-After asks before its retry', function (): void {
    $http = batchAnswers(batchRejected(429)->withHeader('Retry-After', '0'), batchOk());
    $started = hrtime(true);

    $result = batchProcessor($http)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: new TupleKeys([new TupleKey('user:anne', 'reader', 'document:one')]),
        transactional: false,
        maxRetries: 1,
        retryDelaySeconds: 5.0,
    ));

    expect(hrtime(true) - $started)->toBeLessThan(2_000_000_000);
    expect($result)->toBeInstanceOf(SuccessInterface::class);
    expect($http->requests)->toHaveCount(2);
});

test('a chunk is retried only after 409, 429 or 5xx', function (int $status, int $posts): void {
    $http = batchAnswers(batchRejected($status));

    $result = batchProcessor($http)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: new TupleKeys([new TupleKey('user:anne', 'reader', 'document:one')]),
        transactional: false,
        maxRetries: 2,
        retryDelaySeconds: 0.0,
    ));

    expect($result)->toBeInstanceOf(FailureInterface::class);
    expect($http->requests)->toHaveCount($posts);
})->with([[400, 1], [401, 1], [403, 1], [404, 1], [422, 1], [409, 3], [429, 3], [500, 3], [503, 3]]);

test('getLastRequest() never shows the credential', function (bool $transactional): void {
    $write = new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: new TupleKeys([new TupleKey('user:anne', 'reader', 'document:one')]),
        transactional: $transactional,
    );
    $http = batchAnswers(batchOk(), batchRejected());
    $processor = batchProcessor($http, 'Bearer SECRET-VALUE');

    $success = $processor->process($write);

    expect($success)->toBeInstanceOf(SuccessInterface::class);
    expect($http->requests[0]->getHeaderLine('Authorization'))->toBe('Bearer SECRET-VALUE');
    expect($processor->getLastRequest()->getHeaderLine('Authorization'))->toBe('[redacted]');

    $failure = $processor->process($write);

    expect($failure)->toBeInstanceOf(FailureInterface::class);
    expect($processor->getLastRequest()->getHeaderLine('Authorization'))->toBe('[redacted]');
    expect($failure->err()->request()->getHeaderLine('Authorization'))->toBe('[redacted]');
    expect($processor->getLastResponse()->getStatusCode())->toBe(400);
})->with(['transactional' => [true], 'non-transactional' => [false]]);

test('a declared length over the limit fails the chunk', function (): void {
    $http = batchAnswers(
        new Response(200, ['Content-Type' => 'application/json', 'Content-Length' => '99999999'], '{}'),
    );

    $result = batchProcessor($http)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: new TupleKeys([new TupleKey('user:anne', 'reader', 'document:one')]),
        transactional: false,
    ));

    expect($result)->toBeInstanceOf(FailureInterface::class);
    expect($result->err())->toBeInstanceOf(NetworkException::class);
    expect($result->err()->kind())->toBe(NetworkError::Unexpected);
    expect($result->err()->context()['message'])->toBe(
        'The response is larger than 1048576 bytes, the limit for this operation, which httpMaxResponseBytes cannot '
        . "raise. Check that the client's URL points to your OpenFGA server",
    );
});

test('a successful chunk response is validated', function (): void {
    $executor = batchExecutor();
    $http = batchAnswers(batchOk(), new Response(207));

    batchProcessor($http, concurrentExecutor: $executor)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: new TupleKeys([
            new TupleKey('user:anne', 'reader', 'document:one'),
            new TupleKey('user:bob', 'reader', 'document:two'),
        ]),
        transactional: false,
        maxParallelRequests: 2,
        maxTuplesPerChunk: 1,
    ));

    expect($executor->results)->toHaveCount(2);
    expect($executor->results[0])->toBeInstanceOf(SuccessInterface::class);
    expect($executor->results[0]->unwrap())->toEqual(WriteTuplesResponse::fromResponse(
        batchOk(),
        $http->requests[0],
        new SchemaValidator,
    ));
    expect($executor->results[1])->toBeInstanceOf(FailureInterface::class);
    expect($executor->results[1]->err()->kind())->toBe(NetworkError::Unexpected);
});

test('an authentication failure in any chunk is a Failure', function (): void {
    $error = AuthenticationError::TokenInvalid->exception();
    $executor = batchExecutor(fn (): array => [new Success(new WriteTuplesResponse), new Failure($error)]);
    $http = batchAnswers(batchOk());

    $result = batchProcessor($http, concurrentExecutor: $executor)->process(new WriteTuplesRequest(
        store: 'test-store',
        model: 'test-model',
        writes: new TupleKeys([
            new TupleKey('user:anne', 'reader', 'document:one'),
            new TupleKey('user:bob', 'reader', 'document:two'),
        ]),
        transactional: false,
        maxParallelRequests: 2,
        maxTuplesPerChunk: 1,
    ));

    expect($result)->toBeInstanceOf(FailureInterface::class);
    expect($result->err())->toBe($error);
});

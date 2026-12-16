<?php

declare(strict_types=1);

namespace OpenFGA\Repositories;

use DateTimeImmutable;
use InvalidArgumentException;
use OpenFGA\Exceptions\{AuthenticationException, ClientError, ClientThrowable, NetworkException};
use OpenFGA\Messages;
use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface, TupleKeyInterface};
use OpenFGA\Models\Collections\TupleKeysInterface;
use OpenFGA\Models\Enums\{Consistency, OnDuplicateWrites, OnMissingDeletes};
use OpenFGA\Network\ChunkRetry;
use OpenFGA\Requests\{ListTupleChangesRequest, ReadTuplesRequest, WriteTuplesRequest};
use OpenFGA\Responses\{ListTupleChangesResponse, ReadTuplesResponse, WriteTuplesResponse};
use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
use OpenFGA\Schemas\SchemaValidatorInterface;
use OpenFGA\Services\{HttpService, HttpServiceInterface, TupleFilterServiceInterface};
use OpenFGA\Translation\Translator;
use Override;
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use ReflectionException;
use RuntimeException;
use Throwable;

use function array_fill;
use function array_keys;
use function array_map;
use function array_splice;
use function array_values;
use function count;
use function ksort;
use function max;
use function min;
use function usleep;

/**
 * HTTP implementation of the tuple repository.
 *
 * This repository handles tuple operations via HTTP requests to the OpenFGA API.
 * It converts domain objects to API requests, sends them via the HTTP service,
 * and transforms responses back to domain objects. Supports both transactional
 * and non-transactional tuple operations with proper error handling.
 *
 * @see TupleRepositoryInterface For the domain contract
 * @see https://openfga.dev/docs/api#/Relationship%20Tuples Tuple operations documentation
 */
final readonly class HttpTupleRepository implements TupleRepositoryInterface
{
    private const int MAX_PAGE_SIZE = 100;

    private const int MAX_TRANSACTIONAL_OPERATIONS = 100;

    /**
     * @param HttpServiceInterface        $httpService        Service for making HTTP requests
     * @param TupleFilterServiceInterface $tupleFilterService Service for filtering duplicate tuples
     * @param SchemaValidatorInterface    $validator          Validator for API responses
     */
    public function __construct(
        private HttpServiceInterface $httpService,
        private TupleFilterServiceInterface $tupleFilterService,
        private SchemaValidatorInterface $validator,
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function delete(
        StoreInterface $store,
        ?AuthorizationModelInterface $model,
        TupleKeysInterface $tuples,
        bool $transactional = true,
        array $options = [],
        ?OnMissingDeletes $onMissingDeletes = null,
    ): FailureInterface | SuccessInterface {
        /** @var array{maxParallelRequests?: int, maxTuplesPerChunk?: int, maxRetries?: int, retryDelaySeconds?: float, stopOnFirstError?: bool} $options */
        try {
            // Filter duplicates before deletion
            [, $filteredDeletes] = $this->tupleFilterService->filterDuplicates(null, $tuples);

            // Check if we have any tuples to delete
            if (! $filteredDeletes instanceof TupleKeysInterface || 0 === $filteredDeletes->count()) {
                return new Success(new WriteTuplesResponse(
                    transactional: $transactional,
                    totalOperations: 0,
                    totalChunks: 0,
                    successfulChunks: 0,
                    failedChunks: 0,
                ));
            }

            // Validate transactional limit
            if ($transactional && self::MAX_TRANSACTIONAL_OPERATIONS < $filteredDeletes->count()) {
                throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED, ['count' => $filteredDeletes->count()], )], );
            }

            // Create write request with deletes only
            $request = new WriteTuplesRequest(
                store: $store->getId(),
                model: $model?->getId(),
                writes: null,
                deletes: $filteredDeletes,
                transactional: $transactional,
                maxParallelRequests: $options['maxParallelRequests'] ?? 1,
                maxTuplesPerChunk: $options['maxTuplesPerChunk'] ?? 100,
                maxRetries: $options['maxRetries'] ?? 0,
                retryDelaySeconds: $options['retryDelaySeconds'] ?? 1.0,
                stopOnFirstError: $options['stopOnFirstError'] ?? false,
                onMissingDeletes: $onMissingDeletes,
            );

            // Process the request
            return $this->processWriteRequest($request);
        } catch (Throwable $throwable) {
            return new Failure($throwable);
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function listChanges(
        StoreInterface $store,
        ?string $type = null,
        ?DateTimeImmutable $startTime = null,
        ?string $continuationToken = null,
        ?int $pageSize = null,
    ): FailureInterface | SuccessInterface {
        try {
            // Normalize page size
            $pageSize = null !== $pageSize ? max(1, min($pageSize, self::MAX_PAGE_SIZE)) : null;

            $request = new ListTupleChangesRequest(
                store: $store->getId(),
                continuationToken: $continuationToken,
                pageSize: $pageSize,
                type: $type,
                startTime: $startTime,
            );

            $response = $this->httpService->send($request);

            $lastRequest = $this->httpService->getLastRequest();

            if (! $lastRequest instanceof RequestInterface) {
                throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request'], );
            }

            return new Success(ListTupleChangesResponse::fromResponse(
                $response,
                $lastRequest,
                $this->validator,
            ));
        } catch (Throwable $throwable) {
            return new Failure($throwable);
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function read(
        StoreInterface $store,
        TupleKeyInterface $filter,
        ?string $continuationToken = null,
        ?int $pageSize = null,
        ?Consistency $consistency = null,
    ): FailureInterface | SuccessInterface {
        try {
            // Normalize page size
            $pageSize = null !== $pageSize ? max(1, min($pageSize, self::MAX_PAGE_SIZE)) : null;

            $request = new ReadTuplesRequest(
                tupleKey: $filter,
                store: $store->getId(),
                continuationToken: $continuationToken,
                pageSize: $pageSize,
                consistency: $consistency,
            );

            $response = $this->httpService->send($request);

            $lastRequest = $this->httpService->getLastRequest();

            if (! $lastRequest instanceof RequestInterface) {
                throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request'], );
            }

            return new Success(ReadTuplesResponse::fromResponse(
                $response,
                $lastRequest,
                $this->validator,
            ));
        } catch (Throwable $throwable) {
            return new Failure($throwable);
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function write(
        StoreInterface $store,
        ?AuthorizationModelInterface $model,
        TupleKeysInterface $tuples,
        bool $transactional = true,
        array $options = [],
        ?OnDuplicateWrites $onDuplicateWrites = null,
    ): FailureInterface | SuccessInterface {
        /** @var array{maxParallelRequests?: int, maxTuplesPerChunk?: int, maxRetries?: int, retryDelaySeconds?: float, stopOnFirstError?: bool} $options */
        try {
            // Filter duplicates before writing
            [$filteredWrites, ] = $this->tupleFilterService->filterDuplicates($tuples, null);

            // Check if we have any tuples to write
            if (! $filteredWrites instanceof TupleKeysInterface || 0 === $filteredWrites->count()) {
                return new Success(new WriteTuplesResponse(
                    transactional: $transactional,
                    totalOperations: 0,
                    totalChunks: 0,
                    successfulChunks: 0,
                    failedChunks: 0,
                ));
            }

            // Validate transactional limit
            if ($transactional && self::MAX_TRANSACTIONAL_OPERATIONS < $filteredWrites->count()) {
                throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED, ['count' => $filteredWrites->count()], )], );
            }

            // Create write request with writes only
            $request = new WriteTuplesRequest(
                store: $store->getId(),
                model: $model?->getId(),
                writes: $filteredWrites,
                deletes: null,
                transactional: $transactional,
                maxParallelRequests: $options['maxParallelRequests'] ?? 1,
                maxTuplesPerChunk: $options['maxTuplesPerChunk'] ?? 100,
                maxRetries: $options['maxRetries'] ?? 0,
                retryDelaySeconds: $options['retryDelaySeconds'] ?? 1.0,
                stopOnFirstError: $options['stopOnFirstError'] ?? false,
                onDuplicateWrites: $onDuplicateWrites,
            );

            // Process the request
            return $this->processWriteRequest($request);
        } catch (Throwable $throwable) {
            return new Failure($throwable);
        }
    }

    /**
     * Write and delete tuples in a single operation.
     *
     * @param  StoreInterface                    $store             The store to operate on
     * @param  AuthorizationModelInterface|null  $model             The authorization model to validate against, or null
     *                                                              for the store's latest model
     * @param  TupleKeysInterface|null           $writes            Tuples to write (optional)
     * @param  TupleKeysInterface|null           $deletes           Tuples to delete (optional)
     * @param  bool                              $transactional     Whether to use transactional mode
     * @param  array<string, mixed>              $options           Additional options for non-transactional mode
     * @param  OnDuplicateWrites|null            $onDuplicateWrites How the server treats a write of a tuple already
     *                                                              stored; null or Error fails, Ignore skips it only
     *                                                              when its condition matches
     * @param  OnMissingDeletes|null             $onMissingDeletes  How the server treats a delete of a tuple that
     *                                                              does not exist; null or Error fails, Ignore skips it
     * @return FailureInterface|SuccessInterface Result of the operation
     */
    #[Override]
    public function writeAndDelete(
        StoreInterface $store,
        ?AuthorizationModelInterface $model,
        ?TupleKeysInterface $writes = null,
        ?TupleKeysInterface $deletes = null,
        bool $transactional = true,
        array $options = [],
        ?OnDuplicateWrites $onDuplicateWrites = null,
        ?OnMissingDeletes $onMissingDeletes = null,
    ): FailureInterface | SuccessInterface {
        /** @var array{maxParallelRequests?: int, maxTuplesPerChunk?: int, maxRetries?: int, retryDelaySeconds?: float, stopOnFirstError?: bool} $options */
        try {
            // Filter duplicates
            [$filteredWrites, $filteredDeletes] = $this->tupleFilterService->filterDuplicates($writes, $deletes);

            // Check if we have any operations
            $writeCount = $filteredWrites?->count() ?? 0;
            $deleteCount = $filteredDeletes?->count() ?? 0;
            $totalOperations = $writeCount + $deleteCount;

            if (0 === $totalOperations) {
                return new Success(new WriteTuplesResponse(
                    transactional: $transactional,
                    totalOperations: 0,
                    totalChunks: 0,
                    successfulChunks: 0,
                    failedChunks: 0,
                ));
            }

            // Validate transactional limit
            if ($transactional && self::MAX_TRANSACTIONAL_OPERATIONS < $totalOperations) {
                throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED, ['count' => $totalOperations], ), ]);
            }

            // Create write request with both writes and deletes
            $request = new WriteTuplesRequest(
                store: $store->getId(),
                model: $model?->getId(),
                writes: $filteredWrites,
                deletes: $filteredDeletes,
                transactional: $transactional,
                maxParallelRequests: $options['maxParallelRequests'] ?? 1,
                maxTuplesPerChunk: $options['maxTuplesPerChunk'] ?? 100,
                maxRetries: $options['maxRetries'] ?? 0,
                retryDelaySeconds: $options['retryDelaySeconds'] ?? 1.0,
                stopOnFirstError: $options['stopOnFirstError'] ?? false,
                onDuplicateWrites: $onDuplicateWrites,
                onMissingDeletes: $onMissingDeletes,
            );

            // Process the request
            return $this->processWriteRequest($request);
        } catch (Throwable $throwable) {
            return new Failure($throwable);
        }
    }

    /**
     * Judge what came back for one chunk sent in a concurrent group.
     *
     * @param  RequestInterface            $request The chunk's request with its credentials redacted
     * @param  ResponseInterface|Throwable $outcome The chunk's response, or what it failed with
     * @return Throwable|null              Null when the server confirmed the chunk, or else what it failed with
     */
    private function chunkError(RequestInterface $request, ResponseInterface | Throwable $outcome): ?Throwable
    {
        if ($outcome instanceof Throwable) {
            return $outcome;
        }

        try {
            WriteTuplesResponse::fromResponse($outcome, $request, $this->validator);
        } catch (Throwable $throwable) {
            return $throwable;
        }

        return null;
    }

    /**
     * Return the HTTP service when the chunks of a write may be sent concurrently.
     *
     * They may when more than one chunk may be in flight at once, there is more than
     * one chunk, and the service is the SDK's own HttpService over an HTTP client that
     * sends asynchronously.
     *
     * @param  WriteTuplesRequest $request    The non-transactional write
     * @param  int                $chunkCount The number of chunks the write was split into
     * @return HttpService|null   The service to send groups through, or null to send the chunks one at a time
     */
    private function concurrentService(WriteTuplesRequest $request, int $chunkCount): ?HttpService
    {
        if (1 >= $request->getMaxParallelRequests() || 1 >= $chunkCount) {
            return null;
        }

        if (! $this->httpService instanceof HttpService || ! $this->httpService->sendsConcurrently()) {
            return null;
        }

        return $this->httpService;
    }

    /**
     * Process a single chunk with retry logic.
     *
     * The chunk is sent again, after a growing wait, only when the server
     * answered 409, 429, or 5xx and retries remain. Any other failure is
     * returned at once: a transport error leaves the outcome unknown, since
     * the server may have applied the chunk, and any other answer would not
     * change on a second try.
     *
     * @param WriteTuplesRequest $chunk           The chunk to process
     * @param WriteTuplesRequest $originalRequest The original request for retry settings
     *
     * @throws RuntimeException If retry logic fails unexpectedly
     *
     * @return FailureInterface|SuccessInterface Result of the chunk processing
     */
    private function processChunkWithRetries(
        WriteTuplesRequest $chunk,
        WriteTuplesRequest $originalRequest,
    ): FailureInterface | SuccessInterface {
        $attempt = 0;
        $maxRetries = $originalRequest->getMaxRetries();
        $retryDelaySeconds = $originalRequest->getRetryDelaySeconds();

        while ($attempt <= $maxRetries) {
            try {
                $response = $this->httpService->send($chunk);

                $lastRequest = $this->httpService->getLastRequest();

                if (! $lastRequest instanceof RequestInterface) {
                    // For successful responses, we can create a basic WriteTuplesResponse
                    // even if we couldn't capture the request (for example in test scenarios)
                    if (200 <= $response->getStatusCode() && 300 > $response->getStatusCode()) {
                        return new Success(new WriteTuplesResponse(
                            transactional: $originalRequest->isTransactional(),
                            totalOperations: $chunk->getTotalOperations(),
                            totalChunks: 1,
                            successfulChunks: 1,
                            failedChunks: 0,
                        ));
                    }

                    throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request'], );
                }

                return new Success(WriteTuplesResponse::fromResponse(
                    $response,
                    $lastRequest,
                    $this->validator,
                ));
            } catch (Throwable $throwable) {
                if ($attempt === $maxRetries || ! ChunkRetry::shouldRetry($throwable)) {
                    return new Failure($throwable);
                }

                usleep(ChunkRetry::delayMicroseconds(
                    $retryDelaySeconds,
                    $attempt,
                    $throwable instanceof NetworkException ? $throwable->response() : null,
                ));

                ++$attempt;
            }
        }

        // This should never be reached, but satisfy static analysis
        throw new RuntimeException('Unexpected error in retry logic');
    }

    /**
     * Send the chunks of a non-transactional write in concurrent groups.
     *
     * Each group holds up to maxParallelRequests chunks and is sent at once through
     * HttpService::sendAll(), each chunk exactly once. A chunk the server refused with
     * 409, 429 or 5xx while retries remain goes back to the front of the queue, after
     * the longest wait any refused chunk of the group asks for, so it is sent again in
     * a later group; chunks that succeeded are never resent. Any other failure is final
     * for its chunk. With stopOnFirstError, no new group starts once a chunk has failed
     * for good, and every chunk already sent that was waiting for a retry is reported
     * as failed with its last error. When a group's requests cannot be built, nothing in
     * that group is sent and every chunk in it fails with that error; an authentication
     * failure fails the write. Results are counted and errors listed in chunk order, as
     * the sequential path reports them.
     *
     * @param  HttpService                       $httpService The service that sends each group
     * @param  WriteTuplesRequest                $request     The non-transactional write
     * @param  array<WriteTuplesRequest>         $chunks      The write split into chunks, in order
     * @return FailureInterface|SuccessInterface Success with the per-chunk WriteTuplesResponse, or Failure with the first error
     */
    private function processConcurrently(
        HttpService $httpService,
        WriteTuplesRequest $request,
        array $chunks,
    ): FailureInterface | SuccessInterface {
        $chunks = array_values($chunks);
        $maxRetries = $request->getMaxRetries();
        $queue = array_map(static fn (int $index): array => [$index, 0], array_keys($chunks));
        $successfulChunks = 0;

        /** @var array<int, Throwable> $errors */
        $errors = [];

        while ([] !== $queue) {
            $group = array_splice($queue, 0, $request->getMaxParallelRequests());

            $groupErrors = $this->sendGroup($httpService, array_map(
                static fn (array $item): WriteTuplesRequest => $chunks[$item[0]],
                $group,
            ));
            $retry = [];
            $waiting = [];
            $delay = 0;
            $failed = false;

            foreach ($group as $position => [$index, $attempt]) {
                $error = $groupErrors[$position];

                if (! $error instanceof Throwable) {
                    ++$successfulChunks;

                    continue;
                }

                if ($error instanceof AuthenticationException) {
                    return new Failure($error);
                }

                if ($attempt < $maxRetries && ChunkRetry::shouldRetry($error)) {
                    $retry[] = [$index, $attempt + 1];
                    $waiting[$index] = $error;
                    $delay = max($delay, ChunkRetry::delayMicroseconds(
                        $request->getRetryDelaySeconds(),
                        $attempt,
                        $error instanceof NetworkException ? $error->response() : null,
                    ));

                    continue;
                }

                $errors[$index] = $error;
                $failed = true;
            }

            if ($failed && $request->getStopOnFirstError()) {
                $errors += $waiting;

                break;
            }

            if ([] !== $retry) {
                usleep($delay);
                $queue = [...$retry, ...$queue];
            }
        }

        ksort($errors);
        $errors = array_values($errors);

        if (0 === $successfulChunks && [] !== $errors) {
            return new Failure($errors[0]);
        }

        return new Success(new WriteTuplesResponse(
            transactional: false,
            totalOperations: $request->getTotalOperations(),
            totalChunks: count($chunks),
            successfulChunks: $successfulChunks,
            failedChunks: count($errors),
            errors: $errors,
        ));
    }

    /**
     * Process a non-transactional write request in chunks.
     *
     * The write succeeds when the server confirmed at least one chunk; the
     * response then lists every chunk that failed. When no chunk was confirmed,
     * or any chunk failed authentication, the write fails with that error and
     * no further chunks are sent after an authentication failure. Chunks are
     * sent in concurrent groups when concurrentService() allows it, and one at
     * a time otherwise.
     *
     * @param WriteTuplesRequest $request The request to process
     *
     * @throws ClientThrowable          If a chunk cannot be built or a failed chunk error cannot be retrieved
     * @throws InvalidArgumentException If chunk size is invalid
     * @throws ReflectionException      If exception location capture fails
     * @throws RuntimeException         If retry logic fails unexpectedly
     *
     * @return FailureInterface|SuccessInterface Success with the per-chunk WriteTuplesResponse, or Failure with the first error
     */
    private function processNonTransactional(WriteTuplesRequest $request): FailureInterface | SuccessInterface
    {
        $chunks = $request->chunk($request->getMaxTuplesPerChunk());
        $concurrentService = $this->concurrentService($request, count($chunks));

        if ($concurrentService instanceof HttpService) {
            return $this->processConcurrently($concurrentService, $request, $chunks);
        }

        $totalChunks = count($chunks);
        $successfulChunks = 0;
        $failedChunks = 0;

        /** @var list<Throwable> $errors */
        $errors = [];

        foreach ($chunks as $chunk) {
            $result = $this->processChunkWithRetries($chunk, $request);

            if ($result instanceof SuccessInterface) {
                ++$successfulChunks;

                continue;
            }

            $error = $result->err();

            if ($error instanceof AuthenticationException) {
                return new Failure($error);
            }

            ++$failedChunks;
            $errors[] = $error;

            if ($request->getStopOnFirstError()) {
                break;
            }
        }

        if (0 === $successfulChunks && [] !== $errors) {
            return new Failure($errors[0]);
        }

        return new Success(new WriteTuplesResponse(
            transactional: false,
            totalOperations: $request->getTotalOperations(),
            totalChunks: $totalChunks,
            successfulChunks: $successfulChunks,
            failedChunks: $failedChunks,
            errors: $errors,
        ));
    }

    /**
     * Process a write request in either transactional or non-transactional mode.
     *
     * @param WriteTuplesRequest $request The request to process
     *
     * @throws ClientThrowable          If request processing fails
     * @throws InvalidArgumentException If request validation fails
     * @throws ReflectionException      If exception location capture fails
     * @throws RuntimeException         If retry logic fails unexpectedly
     *
     * @return FailureInterface|SuccessInterface Success with WriteTuplesResponse when the server confirmed the write, or Failure with the error
     */
    private function processWriteRequest(WriteTuplesRequest $request): FailureInterface | SuccessInterface
    {
        // Handle empty requests
        if ($request->isEmpty()) {
            return new Success(new WriteTuplesResponse(
                transactional: $request->isTransactional(),
                totalOperations: 0,
                totalChunks: 0,
                successfulChunks: 0,
                failedChunks: 0,
            ));
        }

        // Transactional mode - single request
        if ($request->isTransactional()) {
            try {
                $response = $this->httpService->send($request);

                $lastRequest = $this->httpService->getLastRequest();

                if (! $lastRequest instanceof RequestInterface) {
                    throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request'], );
                }

                return new Success(WriteTuplesResponse::fromResponse(
                    $response,
                    $lastRequest,
                    $this->validator,
                ));
            } catch (Throwable $throwable) {
                return new Failure($throwable);
            }
        }

        // Non-transactional mode - process in chunks
        return $this->processNonTransactional($request);
    }

    /**
     * Send one concurrent group of chunks and judge what came back for each.
     *
     * When the group's requests cannot be built, nothing in it is sent and every
     * chunk fails with what building threw.
     *
     * @param  HttpService              $httpService The service that sends the group
     * @param  list<WriteTuplesRequest> $chunks      The chunks of the group, in chunk order
     * @return list<Throwable|null>     For each chunk, null when the server confirmed it, or else what it failed with
     */
    private function sendGroup(HttpService $httpService, array $chunks): array
    {
        try {
            $results = $httpService->sendAll($chunks);
        } catch (Throwable $throwable) {
            return array_fill(0, count($chunks), $throwable);
        }

        return array_map(
            fn (array $result): ?Throwable => $this->chunkError($result[0], $result[1]),
            $results,
        );
    }
}

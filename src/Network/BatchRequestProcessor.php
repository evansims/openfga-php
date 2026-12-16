<?php

declare(strict_types=1);

namespace OpenFGA\Network;

use InvalidArgumentException;
use JsonException;
use OpenFGA\Exceptions\{
    AuthenticationException,
    ClientError,
    ClientThrowable,
    NetworkException,
    SerializationException,
};
use OpenFGA\Requests\WriteTuplesRequest;
use OpenFGA\Responses\{WriteTuplesResponse, WriteTuplesResponseInterface};
use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
use OpenFGA\Schemas\SchemaValidator;
use OpenFGA\Services\HttpService;
use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
use ReflectionException;
use Throwable;

use function count;
use function usleep;

/**
 * Handles batch processing of write tuple requests.
 *
 * This class encapsulates the logic for processing write tuple requests
 * in both transactional and non-transactional modes. It handles chunking,
 * parallel execution, retries, and error aggregation, and follows the same
 * contract as Client::writeTuples(): a write the server did not confirm is a
 * Failure, a chunk is sent again only when the server asks for it, and the
 * request it keeps has its credentials redacted.
 */
final class BatchRequestProcessor
{
    private ?HttpRequestInterface $lastRequest = null;

    private ?HttpResponseInterface $lastResponse = null;

    public function __construct(
        private readonly RequestManagerFactory $requestManagerFactory,
    ) {
    }

    /**
     * Get the last HTTP request made, with its credential headers redacted.
     */
    public function getLastRequest(): ?HttpRequestInterface
    {
        return $this->lastRequest;
    }

    /**
     * Get the last HTTP response received.
     */
    public function getLastResponse(): ?HttpResponseInterface
    {
        return $this->lastResponse;
    }

    /**
     * Process a write tuples request.
     *
     * An empty request is a Success with zero counts and sends nothing. A
     * transactional write is sent again only when the server refuses it with
     * 429, and is a Failure unless the server confirms it. A non-transactional write is sent in chunks, and a chunk is
     * sent again only after a 409, 429, or 5xx answer. It is a Failure with the
     * first error when no chunk was confirmed, a Failure with the authentication
     * error when any chunk failed authentication, and otherwise a Success that
     * counts the chunks and lists the errors of those that failed.
     *
     * @param  WriteTuplesRequest                $request The request to process
     * @return FailureInterface|SuccessInterface Success with a WriteTuplesResponse when the server confirmed the
     *                                           write, or Failure with the error
     */
    public function process(WriteTuplesRequest $request): FailureInterface | SuccessInterface
    {
        if ($request->isEmpty()) {
            return new Success(new WriteTuplesResponse(
                transactional: $request->isTransactional(),
                totalOperations: 0,
                totalChunks: 0,
                successfulChunks: 0,
                failedChunks: 0,
            ));
        }

        try {
            if ($request->isTransactional()) {
                return new Success($this->send($this->requestManagerFactory->create(), $request));
            }

            return $this->processNonTransactional($request);
        } catch (Throwable $throwable) {
            return new Failure($throwable);
        }
    }

    /**
     * Create a task for processing a single chunk.
     *
     * Each attempt is one request through a request manager built for batches.
     * The chunk is sent again, after a growing wait, only when the server
     * answered 409, 429, or 5xx and retries remain. Any other failure is
     * returned at once: a transport error leaves the outcome unknown, since the
     * server may have applied the chunk, and any other answer would not change
     * on a second try.
     *
     * @param  WriteTuplesRequest                              $chunk           The chunk to send
     * @param  WriteTuplesRequest                              $originalRequest The original request for retry settings
     * @return callable(): (FailureInterface|SuccessInterface) A task that sends the chunk and reports its outcome
     */
    private function createChunkTask(WriteTuplesRequest $chunk, WriteTuplesRequest $originalRequest): callable
    {
        return function () use ($chunk, $originalRequest): FailureInterface | SuccessInterface {
            $maxRetries = $originalRequest->getMaxRetries();
            $attempt = 0;

            while (true) {
                try {
                    return new Success($this->send($this->requestManagerFactory->createForBatch(), $chunk));
                } catch (Throwable $throwable) {
                    if ($attempt >= $maxRetries || ! ChunkRetry::shouldRetry($throwable)) {
                        return new Failure($throwable);
                    }

                    usleep(ChunkRetry::delayMicroseconds(
                        $originalRequest->getRetryDelaySeconds(),
                        $attempt,
                        $throwable instanceof NetworkException ? $throwable->response() : null,
                    ));
                }

                ++$attempt;
            }
        };
    }

    /**
     * Process a non-transactional write request in chunks.
     *
     * The write succeeds when the server confirmed at least one chunk; the
     * response then lists every chunk that failed. When no chunk was confirmed,
     * the write fails with the first error, and when any chunk failed
     * authentication it fails with that error, whatever the other chunks did.
     *
     * @param WriteTuplesRequest $request The request to process
     *
     * @throws InvalidArgumentException If chunk size is invalid
     * @throws Throwable                If task execution fails
     *
     * @return FailureInterface|SuccessInterface Success with the per-chunk counts, or Failure with the error
     */
    private function processNonTransactional(WriteTuplesRequest $request): FailureInterface | SuccessInterface
    {
        $chunks = $request->chunk($request->getMaxTuplesPerChunk());
        $tasks = [];

        foreach ($chunks as $chunk) {
            $tasks[] = $this->createChunkTask($chunk, $request);
        }

        $executor = new ParallelTaskExecutor($this->requestManagerFactory);
        $results = $executor->execute(
            $tasks,
            $request->getMaxParallelRequests(),
            $request->getStopOnFirstError(),
        );

        $successfulChunks = 0;

        /** @var list<Throwable> $errors */
        $errors = [];

        foreach ($results as $result) {
            if ($result instanceof SuccessInterface) {
                ++$successfulChunks;

                continue;
            }

            $error = $result->err();

            if ($error instanceof AuthenticationException) {
                return new Failure($error);
            }

            $errors[] = $error;
        }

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
     * Send one write and check that the server confirmed it.
     *
     * The write goes through an HttpService, so the request kept here and the
     * one any exception carries have their credentials redacted, and the
     * response body is read only up to the size limit.
     *
     * @param RequestManagerInterface $requestManager The request manager from the factory
     * @param WriteTuplesRequest      $request        The transactional write, or one chunk of a non-transactional one
     *
     * @throws ClientThrowable          If the request cannot be built or the redacted request was not kept
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws JsonException            If request serialization fails
     * @throws NetworkException         If the request fails, the body is too large, or the server rejects the write
     * @throws ReflectionException      If exception location capture fails
     * @throws SerializationException   If the response cannot be parsed
     * @throws Throwable                If an unexpected error occurs
     *
     * @return WriteTuplesResponseInterface The confirmed write
     */
    private function send(
        RequestManagerInterface $requestManager,
        WriteTuplesRequest $request,
    ): WriteTuplesResponseInterface {
        $service = new HttpService($requestManager);

        try {
            $response = $service->send($request);
        } finally {
            $this->lastRequest = $service->getLastRequest();
            $this->lastResponse = $service->getLastResponse();
        }

        $sent = $service->getLastRequest();

        if (! $sent instanceof HttpRequestInterface) {
            throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request']);
        }

        return WriteTuplesResponse::fromResponse($response, $sent, new SchemaValidator);
    }
}

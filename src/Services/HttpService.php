<?php

declare(strict_types=1);

namespace OpenFGA\Services;

use InvalidArgumentException;
use JsonException;
use OpenFGA\Events\{EventDispatcherInterface, HttpRequestSentEvent, HttpResponseReceivedEvent};
use OpenFGA\Exceptions\{ClientThrowable, NetworkError, NetworkException};
use OpenFGA\Messages;
use OpenFGA\Network\{ErrorText, RequestManager, RequestManagerInterface, RequestRedactor};
use OpenFGA\Requests\{RequestInterface, StreamedListObjectsRequestInterface};
use OpenFGA\Translation\Translator;
use Override;
use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
use ReflectionException;
use RuntimeException;
use Throwable;

use function min;
use function preg_match;
use function strcmp;
use function strlen;

/**
 * Default implementation of HttpServiceInterface.
 *
 * This implementation delegates to RequestManager for actual HTTP operations,
 * providing a clean abstraction layer between the Client and network concerns.
 * It emits events for telemetry and observability without direct coupling.
 */
final class HttpService implements HttpServiceInterface
{
    /**
     * The last HTTP request sent, with its credential headers redacted.
     */
    private ?HttpRequestInterface $lastRequest = null;

    /**
     * The response to the last request sent, or null when that request got no response.
     */
    private ?HttpResponseInterface $lastResponse = null;

    /**
     * Create a new HttpService instance.
     *
     * @param RequestManagerInterface       $requestManager   The request manager for handling HTTP operations
     * @param EventDispatcherInterface|null $eventDispatcher  Optional event dispatcher for telemetry events
     * @param positive-int                  $maxResponseBytes Largest body to read, in bytes (for example 1048576);
     *                                                        a streamed list of objects answered with 200 is exempt
     */
    public function __construct(
        private readonly RequestManagerInterface $requestManager,
        private readonly ?EventDispatcherInterface $eventDispatcher = null,
        private readonly int $maxResponseBytes = 16_777_216,
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getLastRequest(): ?HttpRequestInterface
    {
        return $this->lastRequest;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getLastResponse(): ?HttpResponseInterface
    {
        return $this->lastResponse;
    }

    /**
     * @inheritDoc
     *
     * @throws ClientThrowable          If request processing fails
     * @throws InvalidArgumentException If request parameters are invalid
     * @throws JsonException            If request serialization fails
     * @throws Throwable                If an unexpected error occurs
     */
    #[Override]
    public function send(RequestInterface $request): HttpResponseInterface
    {
        // Convert OpenFGA request to HTTP request
        $httpRequest = $this->requestManager->request($request);
        $safeRequest = RequestRedactor::request($httpRequest);
        $this->lastRequest = $safeRequest;
        $this->lastResponse = null;

        // Extract operation context from HTTP request
        $operation = $this->extractOperation($safeRequest);
        $storeId = $this->extractStoreId($safeRequest);
        $modelId = $this->extractModelId($safeRequest);

        // Emit request sent event
        if ($this->eventDispatcher instanceof EventDispatcherInterface) {
            $this->eventDispatcher->dispatch(new HttpRequestSentEvent(
                request: $safeRequest,
                operation: $operation,
                storeId: $storeId,
                modelId: $modelId,
            ));
        }

        try {
            // Send the request and get response
            $httpResponse = $this->requestManager->send($httpRequest);
            $this->lastResponse = $httpResponse;

            if (! $request instanceof StreamedListObjectsRequestInterface || 200 !== $httpResponse->getStatusCode()) {
                $httpResponse = $this->limitedResponse($httpResponse, $safeRequest);
                $this->lastResponse = $httpResponse;
            }

            // Emit successful response event
            if ($this->eventDispatcher instanceof EventDispatcherInterface) {
                $this->eventDispatcher->dispatch(new HttpResponseReceivedEvent(
                    request: $safeRequest,
                    response: $httpResponse,
                    operation: $operation,
                    storeId: $storeId,
                    modelId: $modelId,
                ));
            }

            return $httpResponse;
        } catch (Throwable $throwable) {
            // Capture the response from NetworkException if available
            if ($throwable instanceof NetworkException && $throwable->response() instanceof HttpResponseInterface) {
                $this->lastResponse = $throwable->response();
            }

            // Emit failed response event
            if ($this->eventDispatcher instanceof EventDispatcherInterface) {
                $this->eventDispatcher->dispatch(new HttpResponseReceivedEvent(
                    request: $safeRequest,
                    response: $this->lastResponse,
                    exception: $throwable,
                    operation: $operation,
                    storeId: $storeId,
                    modelId: $modelId,
                ));
            }

            throw $throwable;
        }
    }

    /**
     * Tell whether a Content-Length header declares a body larger than the limit.
     *
     * Only a value made of digits counts; anything else, including an empty header,
     * declares nothing. The comparison is done on the digits, so a value too large
     * for an integer still counts as over the limit.
     *
     * @param string $contentLength The Content-Length header line (for example '2048')
     */
    private function declaresMoreThanLimit(string $contentLength): bool
    {
        if (1 !== preg_match('/\A[0-9]+\z/', $contentLength)) {
            return false;
        }

        $declared = ltrim($contentLength, '0');
        $limit = (string) $this->maxResponseBytes;

        if (strlen($declared) !== strlen($limit)) {
            return strlen($declared) > strlen($limit);
        }

        return 0 < strcmp($declared, $limit);
    }

    /**
     * Extract model ID from request URL.
     *
     * @param HttpRequestInterface $request
     */
    private function extractModelId(HttpRequestInterface $request): ?string
    {
        $path = (string) $request->getUri();

        // Extract model ID from URL pattern .../authorization-models/{model_id}/...
        $result = preg_match('/\/authorization-models\/([^\/]+)/', $path, $matches);

        if (1 === $result && isset($matches[1])) {
            return rawurldecode($matches[1]);
        }

        return null;
    }

    /**
     * Extract operation name from request URL.
     *
     * @param HttpRequestInterface $request
     */
    private function extractOperation(HttpRequestInterface $request): string
    {
        $path = (string) $request->getUri();

        // Extract operation from URL path
        if (str_contains($path, '/check')) {
            return 'check';
        }

        if (str_contains($path, '/batch-check')) {
            return 'batchCheck';
        }

        if (str_contains($path, '/expand')) {
            return 'expand';
        }

        if (str_contains($path, '/list-objects')) {
            return 'listObjects';
        }

        if (str_contains($path, '/list-users')) {
            return 'listUsers';
        }

        if (str_contains($path, '/read')) {
            return 'readTuples';
        }

        if (str_contains($path, '/write')) {
            return 'writeTuples';
        }

        if (str_contains($path, '/stores')) {
            if (str_contains($path, '/authorization-models')) {
                return str_contains($path, '/assertions') ? 'assertions' : 'authorizationModels';
            }

            return 'stores';
        }

        return 'unknown';
    }

    /**
     * Extract store ID from request URL.
     *
     * @param HttpRequestInterface $request
     */
    private function extractStoreId(HttpRequestInterface $request): ?string
    {
        $path = (string) $request->getUri();

        // Extract store ID from URL pattern /stores/{store_id}/...
        $result = preg_match('/\/stores\/([^\/]+)/', $path, $matches);

        if (1 === $result && isset($matches[1])) {
            return rawurldecode($matches[1]);
        }

        return null;
    }

    /**
     * Check a response body against the limit before anything parses it.
     *
     * A Content-Length over the limit fails the call without reading the body. Otherwise
     * at most one byte more than the limit is read, so a missing or false Content-Length
     * cannot lift the limit. The response passed on reads the same bytes from the start:
     * its own body rewound when the body is seekable and was read to its end, or else a new
     * stream of what was read, so a read that comes back empty before the end cannot hand
     * the parser more than was counted.
     *
     * When the body throws while it is rewound or read, the call fails with a Request
     * failure that carries this response, the stream exception's class name and its
     * message cut to 8 KiB, and not the stream exception itself.
     *
     * @param HttpResponseInterface $response The response as the HTTP client returned it
     * @param HttpRequestInterface  $request  The request with its credentials redacted, for the exception
     *
     * @throws ClientThrowable          If no PSR-17 stream factory is available for a body that cannot be rewound
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws NetworkException         If the body is larger than the limit, or fails while it is rewound or read
     * @throws ReflectionException      If exception location capture fails
     *
     * @return HttpResponseInterface A response whose body reads from its first byte
     */
    private function limitedResponse(
        HttpResponseInterface $response,
        HttpRequestInterface $request,
    ): HttpResponseInterface {
        if ($this->declaresMoreThanLimit($response->getHeaderLine('Content-Length'))) {
            throw $this->responseTooLarge($request, $response);
        }

        try {
            [$content, $rewound] = $this->readBody($response);
        } catch (Throwable $throwable) {
            throw $this->unreadableBody($request, $response, $throwable::class, $throwable->getMessage());
        }

        if (strlen($content) > $this->maxResponseBytes) {
            throw $this->responseTooLarge($request, $response);
        }

        if ($rewound) {
            return $response;
        }

        return $response->withBody($this->requestManager->getHttpStreamFactory()->createStream($content));
    }

    /**
     * Read a body from its start up to one byte more than the limit.
     *
     * A seekable body is rewound first. When what was read fits the limit and the body is
     * seekable and at its end, it is rewound again, so the response can be passed on as it is.
     *
     * @param HttpResponseInterface $response The response whose body is read
     *
     * @throws RuntimeException If the body cannot be read or rewound
     *
     * @return array{string, bool} What was read, and whether the body was rewound after it
     */
    private function readBody(HttpResponseInterface $response): array
    {
        $body = $response->getBody();

        if ($body->isSeekable()) {
            $body->rewind();
        }

        $content = '';

        while (! $body->eof() && strlen($content) <= $this->maxResponseBytes) {
            $chunk = $body->read(min(8192, $this->maxResponseBytes + 1 - strlen($content)));

            if ('' === $chunk) {
                break;
            }

            $content .= $chunk;
        }

        if (strlen($content) <= $this->maxResponseBytes && $body->isSeekable() && $body->eof()) {
            $body->rewind();

            return [$content, true];
        }

        return [$content, false];
    }

    /**
     * Build the failure for a response body larger than the limit.
     *
     * @param HttpRequestInterface  $request  The request with its credentials redacted
     * @param HttpResponseInterface $response The response whose body is too large
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return NetworkException An Unexpected failure whose context message names the limit
     */
    private function responseTooLarge(HttpRequestInterface $request, HttpResponseInterface $response): NetworkException
    {
        return NetworkError::Unexpected->exception(request: $request, response: $response, context: [
            'message' => Translator::trans(Messages::NETWORK_RESPONSE_TOO_LARGE, ['limit' => $this->maxResponseBytes]),
        ]);
    }

    /**
     * Build the failure for a response body that threw while it was rewound or read.
     *
     * @param HttpRequestInterface  $request  The request with its credentials redacted
     * @param HttpResponseInterface $response The response whose body failed
     * @param string                $class    The class of what the body threw (for example 'RuntimeException')
     * @param string                $message  The message of what the body threw (for example 'Connection reset')
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return NetworkException A Request failure whose context holds `message` and `exception`
     */
    private function unreadableBody(
        HttpRequestInterface $request,
        HttpResponseInterface $response,
        string $class,
        string $message,
    ): NetworkException {
        return NetworkError::Request->exception(request: $request, response: $response, context: [
            'message' => ErrorText::cut($message),
            'exception' => $class,
        ]);
    }
}

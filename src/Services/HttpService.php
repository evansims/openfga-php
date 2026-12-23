<?php

declare(strict_types=1);

namespace OpenFGA\Services;

use InvalidArgumentException;
use JsonException;
use LogicException;
use OpenFGA\Events\{EventDispatcherInterface, HttpRequestSentEvent, HttpResponseReceivedEvent};
use OpenFGA\Exceptions\{ClientThrowable, NetworkError, NetworkException};
use OpenFGA\Messages;
use OpenFGA\Network\{RequestManager, RequestManagerInterface, RequestRedactor};
use OpenFGA\Requests\{RequestInterface, StreamedListObjectsRequestInterface};
use OpenFGA\Translation\Translator;
use Override;
use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
use ReflectionException;
use RuntimeException;
use SensitiveParameter;
use Throwable;

use function array_key_last;
use function array_keys;
use function array_map;
use function array_slice;
use function count;
use function explode;
use function implode;
use function ltrim;
use function max;
use function min;
use function preg_match;
use function rawurldecode;
use function rtrim;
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
     * The OpenFGA routes, each a pattern for the request path under the base URL with its operation name.
     *
     * The store and model IDs are the `store` and `model` groups, each exactly one path segment.
     */
    private const array ROUTES = [
        '#\Astores\z#' => 'stores',
        '#\Astores/(?<store>[^/]*)\z#' => 'stores',
        '#\Astores/(?<store>[^/]*)/authorization-models(?:/(?<model>[^/]*))?\z#' => 'authorizationModels',
        '#\Astores/(?<store>[^/]*)/assertions/(?<model>[^/]*)\z#' => 'assertions',
        '#\Astores/(?<store>[^/]*)/batch-check\z#' => 'batchCheck',
        '#\Astores/(?<store>[^/]*)/changes\z#' => 'listTupleChanges',
        '#\Astores/(?<store>[^/]*)/check\z#' => 'check',
        '#\Astores/(?<store>[^/]*)/expand\z#' => 'expand',
        '#\Astores/(?<store>[^/]*)/list-objects\z#' => 'listObjects',
        '#\Astores/(?<store>[^/]*)/list-users\z#' => 'listUsers',
        '#\Astores/(?<store>[^/]*)/read\z#' => 'readTuples',
        '#\Astores/(?<store>[^/]*)/streamed-list-objects\z#' => 'streamedListObjects',
        '#\Astores/(?<store>[^/]*)/write\z#' => 'writeTuples',
        '#\Astores/(?<store>[^/]*)/access/v1/evaluation\z#' => 'authZenEvaluation',
        '#\Astores/(?<store>[^/]*)/access/v1/evaluations\z#' => 'authZenEvaluations',
        '#\Astores/(?<store>[^/]*)/access/v1/search/action\z#' => 'authZenSearchActions',
        '#\Astores/(?<store>[^/]*)/access/v1/search/resource\z#' => 'authZenSearchResources',
        '#\Astores/(?<store>[^/]*)/access/v1/search/subject\z#' => 'authZenSearchSubjects',
        '#\A\.well-known/authzen-configuration/(?<store>[^/]*)\z#' => 'authZenConfiguration',
    ];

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
     *                                                        an operation whose answers are always small has a lower
     *                                                        ceiling of its own, and a streamed list of objects
     *                                                        answered with 200 is exempt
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
        $httpRequest = $this->requestManager->request($request);
        $safeRequest = $this->redacted($httpRequest);
        $this->requestSent($safeRequest);

        try {
            $outcome = $this->requestManager->send($httpRequest);
        } catch (Throwable $throwable) {
            $outcome = $throwable;
        }

        $outcome = $this->responseReceived($request, $safeRequest, $outcome, $this->responseLimit($httpRequest));

        if ($outcome instanceof Throwable) {
            throw $outcome;
        }

        return $outcome;
    }

    /**
     * Send a group of requests at once, such as the chunks of a non-transactional write.
     *
     * Every request is built first, in order, so its Authorization header is fetched or
     * refreshed before anything in the group goes out; a throw while building propagates
     * and sends nothing. A request sent event fires for each, then all are sent through
     * the request manager concurrently, each exactly once and never retried. Each result is
     * then handled as send() handles one: its body is held to the response size limit and
     * a response received event fires, with the failure for a request that failed. A
     * failure belongs to its own request only and is returned, not thrown. Afterwards
     * getLastRequest() and getLastResponse() describe the last request in the list.
     * Check sendsConcurrently() first.
     *
     * @internal Only the tuple repository calls this, to send the chunks of a write concurrently
     *
     * @param list<RequestInterface> $requests The requests to send, in chunk order
     *
     * @throws ClientThrowable          If a request cannot be built, for example when authentication fails
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws JsonException            If a request body cannot be serialized
     * @throws LogicException           If the request manager cannot send concurrently; check sendsConcurrently()
     * @throws ReflectionException      If exception location capture fails
     * @throws Throwable                If authentication fails unexpectedly while a request is built
     *
     * @return list<array{HttpRequestInterface, HttpResponseInterface|Throwable}> Each request with its credentials
     *                                                                            redacted, paired with its response
     *                                                                            or its failure, in request order
     */
    public function sendAll(array $requests): array
    {
        $manager = $this->requestManager;

        if (! $manager instanceof RequestManager || ! $this->sendsConcurrently()) {
            throw new LogicException('sendAll() needs a request manager that sends concurrently.');
        }

        $httpRequests = [];

        foreach ($requests as $request) {
            $httpRequests[] = $manager->request($request);
        }

        $safeRequests = array_map($this->redacted(...), $httpRequests);

        foreach ($safeRequests as $safeRequest) {
            $this->requestSent($safeRequest);
        }

        $results = [];

        foreach ($manager->sendAll($httpRequests) as $index => $outcome) {
            $results[] = [
                $safeRequests[$index],
                $this->responseReceived(
                    $requests[$index],
                    $safeRequests[$index],
                    $outcome,
                    $this->responseLimit($httpRequests[$index]),
                ),
            ];
        }

        return $results;
    }

    /**
     * Tell whether sendAll() can send requests concurrently.
     *
     * True when the request manager is the SDK's own and its HTTP client implements
     * HTTPlug's HttpAsyncClient. A request manager you supply never sends concurrently,
     * and neither does one whose HTTP client cannot be discovered.
     *
     * @internal Only the tuple repository calls this, to choose between send() and sendAll()
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws LogicException           If the request manager holds an HTTP client or wrapper of the wrong type
     * @throws ReflectionException      If exception location capture fails
     *
     * @return bool True when sendAll() may be called
     */
    public function sendsConcurrently(): bool
    {
        if (! $this->requestManager instanceof RequestManager) {
            return false;
        }

        try {
            return $this->requestManager->sendsConcurrently();
        } catch (ClientThrowable) {
            return false;
        }
    }

    /**
     * Decode an ID read from one path segment.
     *
     * @param  string      $segment The encoded segment (for example 'a%2Fb')
     * @return string|null The ID (for example 'a/b'), or null for an empty segment
     */
    private static function pathId(string $segment): ?string
    {
        return '' === $segment ? null : rawurldecode($segment);
    }

    /**
     * Accept a response: hold its body to the limit, record it and fire the response received event.
     *
     * A streamed list of objects answered with 200 is exempt from the limit.
     *
     * @param RequestInterface      $request     The SDK request the response answers
     * @param HttpRequestInterface  $safeRequest The request with its credentials redacted
     * @param HttpResponseInterface $response    The response as the request manager returned it
     * @param int                   $limit       The most bytes to read of the body (for example 1048576)
     *
     * @throws ClientThrowable          If no PSR-17 stream factory is available for a body that cannot be rewound
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws NetworkException         If the body is larger than the limit, or fails while it is rewound or read
     * @throws ReflectionException      If exception location capture fails
     * @throws Throwable                If an event listener throws
     *
     * @return HttpResponseInterface The response, whose body reads from its first byte
     */
    private function accepted(
        RequestInterface $request,
        HttpRequestInterface $safeRequest,
        HttpResponseInterface $response,
        int $limit,
    ): HttpResponseInterface {
        $this->lastResponse = $response;

        if (! $request instanceof StreamedListObjectsRequestInterface || 200 !== $response->getStatusCode()) {
            $response = $this->limitedResponse($response, $safeRequest, $limit);
            $this->lastResponse = $response;
        }

        if ($this->eventDispatcher instanceof EventDispatcherInterface) {
            [$operation, $storeId, $modelId] = $this->route($safeRequest);

            $this->eventDispatcher->dispatch(new HttpResponseReceivedEvent(
                request: $safeRequest,
                response: $response,
                operation: $operation,
                storeId: $storeId,
                modelId: $modelId,
            ));
        }

        return $response;
    }

    /**
     * Read the path of the base URL the request manager sends requests under.
     *
     * Only the SDK's own request manager tells its base URL; for any other the path is unknown.
     *
     * @return string|null The base URL's path (for example '/fga'), '' when it has none, or null when unknown
     */
    private function basePath(): ?string
    {
        return $this->requestManager instanceof RequestManager ? $this->requestManager->basePath() : null;
    }

    /**
     * Tell whether a Content-Length header declares a body larger than the limit.
     *
     * Only a value made of digits counts; anything else, including an empty header,
     * declares nothing. The comparison is done on the digits, so a value too large
     * for an integer still counts as over the limit.
     *
     * @param string $contentLength The Content-Length header line (for example '2048')
     * @param int    $limit         The most bytes to read of the body (for example 1048576)
     */
    private function declaresMoreThanLimit(string $contentLength, int $limit): bool
    {
        if (1 !== preg_match('/\A[0-9]+\z/', $contentLength)) {
            return false;
        }

        $declared = ltrim($contentLength, '0');
        $allowed = (string) $limit;

        if (strlen($declared) !== strlen($allowed)) {
            return strlen($declared) > strlen($allowed);
        }

        return 0 < strcmp($declared, $allowed);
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
     * @param int                   $limit    The most bytes to read of the body (for example 1048576)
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
        int $limit,
    ): HttpResponseInterface {
        if ($this->declaresMoreThanLimit($response->getHeaderLine('Content-Length'), $limit)) {
            throw $this->responseTooLarge($request, $response, $limit);
        }

        try {
            [$content, $rewound] = $this->readBody($response, $limit);
        } catch (Throwable $throwable) {
            throw $this->unreadableBody($request, $response, $throwable::class, $throwable->getMessage());
        }

        if (strlen($content) > $limit) {
            throw $this->responseTooLarge($request, $response, $limit);
        }

        if ($rewound) {
            return $response;
        }

        return (clone $response)->withBody($this->requestManager->getHttpStreamFactory()->createStream($content));
    }

    /**
     * Read a body from its start up to one byte more than the limit.
     *
     * A seekable body is rewound first. When what was read fits the limit and the body is
     * seekable and at its end, it is rewound again, so the response can be passed on as it is.
     *
     * @param HttpResponseInterface $response The response whose body is read
     * @param int                   $limit    The most bytes to read of the body (for example 1048576)
     *
     * @throws RuntimeException If the body cannot be read or rewound
     *
     * @return array{string, bool} What was read, and whether the body was rewound after it
     */
    private function readBody(HttpResponseInterface $response, int $limit): array
    {
        $body = $response->getBody();

        if ($body->isSeekable()) {
            $body->rewind();
        }

        $content = '';

        while (! $body->eof() && strlen($content) <= $limit) {
            $chunk = $body->read(min(8192, $limit + 1 - strlen($content)));

            if ('' === $chunk) {
                break;
            }

            $content .= $chunk;
        }

        if (strlen($content) <= $limit && $body->isSeekable() && $body->eof()) {
            $body->rewind();

            return [$content, true];
        }

        return [$content, false];
    }

    /**
     * Copy a request that is still to be sent, with its credentials redacted.
     *
     * With the SDK's own request manager the copy is a new request, so nothing an application does to it
     * reaches the request that is sent. A request manager you supply may have no working PSR-17
     * factories, so the request is cloned instead, or passed on as it is when it holds no credentials.
     *
     * @param HttpRequestInterface $request The request as it is sent on the wire
     *
     * @throws ClientThrowable          If no PSR-17 factory is available
     * @throws InvalidArgumentException If the PSR-7 implementation rejects a header it returned itself
     * @throws ReflectionException      If exception location capture fails
     * @throws RuntimeException         If the request's body cannot be read
     *
     * @return HttpRequestInterface The request with its credentials redacted
     */
    private function redacted(#[SensitiveParameter] HttpRequestInterface $request): HttpRequestInterface
    {
        $manager = $this->requestManager;

        return $manager instanceof RequestManager
            ? RequestRedactor::copy($request, $manager->getHttpRequestFactory(), $manager->getHttpStreamFactory())
            : RequestRedactor::request($request);
    }

    /**
     * Record a request as the last one sent and fire its request sent event.
     *
     * @param HttpRequestInterface $safeRequest The request with its credentials redacted
     *
     * @throws Throwable If an event listener throws
     */
    private function requestSent(HttpRequestInterface $safeRequest): void
    {
        $this->lastRequest = $safeRequest;
        $this->lastResponse = null;

        if (! $this->eventDispatcher instanceof EventDispatcherInterface) {
            return;
        }

        [$operation, $storeId, $modelId] = $this->route($safeRequest);

        $this->eventDispatcher->dispatch(new HttpRequestSentEvent(
            request: $safeRequest,
            operation: $operation,
            storeId: $storeId,
            modelId: $modelId,
        ));
    }

    /**
     * Work out how much of the response to a request may be read.
     *
     * An operation whose valid answers are always small has a ceiling of its own, which applies
     * when it is below the client's limit. Only the SDK's own request manager knows the ceiling.
     *
     * @param HttpRequestInterface $request The request as the request manager built it
     *
     * @throws LogicException If the request manager holds the ceilings in the wrong type
     *
     * @return int The most bytes to read of the body (for example 1048576)
     */
    private function responseLimit(#[SensitiveParameter] HttpRequestInterface $request): int
    {
        $ceiling = $this->requestManager instanceof RequestManager
            ? $this->requestManager->responseCeiling($request)
            : null;

        return null === $ceiling ? $this->maxResponseBytes : max(1, min($this->maxResponseBytes, $ceiling));
    }

    /**
     * Handle what came back for a request as send() does, returning a failure instead of throwing it.
     *
     * The request becomes the last one. A response is accepted: its body is held to the limit
     * and the response received event fires. A failure, including one raised while the response
     * was accepted, fires the response received event with that failure; the last response is
     * then the one a NetworkException carries, if any.
     *
     * @param  RequestInterface                $request     The SDK request that was sent
     * @param  HttpRequestInterface            $safeRequest The request with its credentials redacted
     * @param  HttpResponseInterface|Throwable $outcome     The response, or what sending the request threw
     * @param  int                             $limit       The most bytes to read of the body (for example 1048576)
     * @return HttpResponseInterface|Throwable The response to pass on, or the failure to report
     */
    private function responseReceived(
        RequestInterface $request,
        HttpRequestInterface $safeRequest,
        HttpResponseInterface | Throwable $outcome,
        int $limit,
    ): HttpResponseInterface | Throwable {
        $this->lastRequest = $safeRequest;
        $this->lastResponse = null;

        if ($outcome instanceof HttpResponseInterface) {
            try {
                return $this->accepted($request, $safeRequest, $outcome, $limit);
            } catch (Throwable $throwable) {
                $outcome = $throwable;
            }
        }

        if ($outcome instanceof NetworkException && $outcome->response() instanceof HttpResponseInterface) {
            $this->lastResponse = $outcome->response();
        }

        if (! $this->eventDispatcher instanceof EventDispatcherInterface) {
            return $outcome;
        }

        [$operation, $storeId, $modelId] = $this->route($safeRequest);

        try {
            $this->eventDispatcher->dispatch(new HttpResponseReceivedEvent(
                request: $safeRequest,
                response: $this->lastResponse,
                exception: $outcome,
                operation: $operation,
                storeId: $storeId,
                modelId: $modelId,
            ));
        } catch (Throwable $throwable) {
            return $throwable;
        }

        return $outcome;
    }

    /**
     * Build the failure for a response body larger than the limit.
     *
     * When the operation's own ceiling applied, the message says that httpMaxResponseBytes cannot raise it.
     *
     * @param HttpRequestInterface  $request  The request with its credentials redacted
     * @param HttpResponseInterface $response The response whose body is too large
     * @param int                   $limit    The limit that applied, in bytes (for example 1048576)
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return NetworkException An Unexpected failure whose context message names the limit
     */
    private function responseTooLarge(
        HttpRequestInterface $request,
        HttpResponseInterface $response,
        int $limit,
    ): NetworkException {
        $message = $limit < $this->maxResponseBytes
            ? Messages::NETWORK_OPERATION_RESPONSE_TOO_LARGE
            : Messages::NETWORK_RESPONSE_TOO_LARGE;

        return NetworkError::Unexpected->exception(request: $request, response: $response, context: [
            'message' => Translator::trans($message, ['limit' => $limit]),
        ]);
    }

    /**
     * Name the operation a request addresses, with the store and model IDs its path holds.
     *
     * Only the request path under the base URL's path is matched, and it must match an OpenFGA
     * route exactly, so neither the host nor the base path can rename the operation or supply
     * an ID. When the base URL's path is unknown, the longest suffix of the path that matches a
     * route exactly names it. An empty ID is reported as null.
     *
     * @param  HttpRequestInterface                    $request The request with its credentials redacted
     * @return array{string, string|null, string|null} The operation name (for example 'readTuples', or 'unknown'),
     *                                                 the store ID and the model ID, decoded
     */
    private function route(HttpRequestInterface $request): array
    {
        foreach ($this->routeCandidates($request->getUri()->getPath()) as $path) {
            foreach (self::ROUTES as $pattern => $operation) {
                if (1 === preg_match($pattern, $path, $matches)) {
                    return [$operation, self::pathId($matches['store'] ?? ''), self::pathId($matches['model'] ?? '')];
                }
            }
        }

        return ['unknown', null, null];
    }

    /**
     * List the parts of a request path that may be its route, in the order they are tried.
     *
     * With the base URL's path known, the only candidate is the path under it: the request
     * manager sends each request to the base URL followed by its route, so the path starts
     * with the segments of the base URL's path, compared decoded, and a path that does not
     * has no candidate. With it unknown, as for a request manager you supply, every suffix
     * that starts at a segment boundary is a candidate, longest first, so a route under a
     * prefix still resolves; a path that ends in `stores` is the stores route alone, because
     * a prefix such as '/fga/stores' cannot be told from a store ID. Empty segments at the
     * start of a candidate are dropped.
     *
     * @param  string       $path The request path (for example '/fga/stores/01J/check' under 'https://gw.example/fga')
     * @return list<string> The candidate routes (for example ['stores/01J/check'])
     */
    private function routeCandidates(string $path): array
    {
        $segments = explode('/', $path);
        $basePath = $this->basePath();

        if (null === $basePath) {
            if ('stores' === $segments[array_key_last($segments)]) {
                return ['stores'];
            }

            $candidates = [];

            foreach (array_keys($segments) as $start) {
                $candidates[] = ltrim(implode('/', array_slice($segments, $start)), '/');
            }

            return $candidates;
        }

        $base = explode('/', rtrim($basePath, '/'));
        $prefix = array_slice($segments, 0, count($base));

        if (array_map(rawurldecode(...), $prefix) !== array_map(rawurldecode(...), $base)) {
            return [];
        }

        return [ltrim(implode('/', array_slice($segments, count($base))), '/')];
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
        #[SensitiveParameter]
        string $message,
    ): NetworkException {
        return NetworkError::Request->exception(request: $request, response: $response, context: [
            'message' => RequestRedactor::failureText($message, (string) $request->getUri()),
            'exception' => $class,
        ]);
    }
}

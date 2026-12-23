<?php

declare(strict_types=1);

namespace OpenFGA\Network;

use const JSON_ERROR_UTF8;
use const JSON_THROW_ON_ERROR;
use const PHP_URL_PATH;

use InvalidArgumentException;
use JsonException;
use LogicException;
use OpenFGA\{Client, Messages};
use OpenFGA\Exceptions\{
    AuthenticationError,
    AuthenticationException,
    ClientError,
    ConfigurationError,
    ConfigurationException,
    ErrorText,
    NetworkError,
    NetworkException,
};
use OpenFGA\Exceptions\ClientThrowable;
use OpenFGA\Observability\TelemetryInterface;
use OpenFGA\Requests\RequestInterface as ClientRequestInterface;
use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
use OpenFGA\Services\{AuthenticationServiceInterface, RenewingAuthenticationServiceInterface};
use OpenFGA\Translation\Translator;
use Override;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\{RequestFactoryInterface, RequestInterface, ResponseFactoryInterface, ResponseInterface, StreamFactoryInterface, StreamInterface};
use PsrDiscovery\Discover;
use ReflectionException;
use RuntimeException;
use SensitiveParameter;
use SensitiveParameterValue;
use Throwable;
use WeakMap;

use function array_key_exists;
use function count;
use function hrtime;
use function in_array;
use function is_array;
use function is_int;
use function is_nan;
use function is_string;
use function parse_url;
use function sprintf;
use function strcasecmp;

/**
 * Concrete implementation of HTTP request management for OpenFGA API communication.
 *
 * This class provides the core HTTP communication layer for the OpenFGA SDK,
 * handling all aspects of request construction, execution, and response processing.
 * It integrates with PSR-7 HTTP message interfaces and PSR-18 HTTP clients to
 * provide a flexible, testable HTTP transport layer.
 *
 * The RequestManager manages:
 * - PSR-17 factory auto-discovery and configuration
 * - HTTP client configuration and request execution
 * - Authentication header management
 * - Request URL construction and routing
 * - Error response parsing and exception handling
 * - User-Agent header management for SDK identification
 *
 * The implementation uses lazy initialization for PSR components, automatically
 * discovering suitable implementations when not explicitly provided. This ensures
 * compatibility with a wide range of HTTP libraries while maintaining optimal
 * performance.
 *
 * @see RequestManagerInterface Request manager interface
 * @see ClientInterface PSR-18 HTTP client
 */
final class RequestManager implements RequestManagerInterface
{
    /**
     * The statuses that send a resendable request again, beside the 429 that sends any request again.
     */
    private const array RESENDABLE_RETRY_STATUSES = [408, 422, 502, 503, 504];

    /**
     * The static Authorization header value, held so that only the request it is sent with reveals it, or null.
     *
     * @var SensitiveParameterValue<mixed>|null
     */
    private readonly ?SensitiveParameterValue $authorizationHeader;

    /**
     * Concurrent executor for parallel task execution.
     */
    private readonly ConcurrentExecutorInterface $concurrentExecutor;

    /**
     * The most milliseconds one API request may wait in all before resending refused requests, or null for no limit.
     */
    private readonly ?float $maxRetryAfterWaitMs;

    /**
     * A WeakMap of the PSR-7 requests built by request() that may be sent again after a transport error.
     *
     * Each request carries its real headers, Authorization included, so the map is held where dumps cannot read it.
     *
     * @var SensitiveParameterValue<mixed>
     */
    private readonly SensitiveParameterValue $resendable;

    /**
     * A WeakMap of the PSR-7 requests built by request() whose answers have a size ceiling, each mapped to it in bytes.
     *
     * It is held like the resendable requests, for the same reason.
     *
     * @var SensitiveParameterValue<mixed>
     */
    private readonly SensitiveParameterValue $responseCeilings;

    /**
     * A WeakMap of the PSR-7 requests built by request() whose refused responses are returned without a retry.
     *
     * It is held like the resendable requests, for the same reason.
     *
     * @var SensitiveParameterValue<mixed>
     */
    private readonly SensitiveParameterValue $responsesNotRetried;

    /**
     * Retry strategy for handling failures.
     */
    private readonly RetryStrategyInterface $retryStrategy;

    /**
     * A WeakMap of the PSR-7 requests built by request() with the authentication service's Authorization header.
     *
     * Each is mapped to the RetryWait its token request drew on, so sending it goes on from the same budget.
     * Only these are given a fresh header when sent again, so the SDK's token never goes on a request
     * it did not build. It is held like the resendable requests, for the same reason.
     *
     * @var SensitiveParameterValue<mixed>
     */
    private readonly SensitiveParameterValue $serviceAuthorized;

    /**
     * The PSR-18 client, given or discovered on first use, held so that only the wrapper receives it, or null.
     *
     * @var SensitiveParameterValue<mixed>|null
     */
    private ?SensitiveParameterValue $httpClient;

    /**
     * HTTP client wrapper for making requests, given or built on first use, held like the PSR-18 client, or null.
     *
     * @var SensitiveParameterValue<mixed>|null
     */
    private ?SensitiveParameterValue $httpClientWrapper;

    /**
     * Create a new RequestManager for OpenFGA API communication.
     *
     * Constructs a request manager with the specified configuration for communicating
     * with the OpenFGA API. PSR components can be explicitly provided for testing
     * or specific HTTP client requirements, or left null for automatic discovery.
     *
     * @param string                              $url                   The base URL for the OpenFGA API endpoint
     * @param int                                 $maxRetries            Maximum number of retry attempts for failed requests
     * @param string|null                         $authorizationHeader   Optional Authorization header value for API authentication (deprecated - use authenticationService)
     * @param ClientInterface|null                $httpClient            Optional PSR-18 HTTP client, auto-discovered if not provided
     * @param ResponseFactoryInterface|null       $httpResponseFactory   Optional PSR-17 response factory, auto-discovered if not provided
     * @param StreamFactoryInterface|null         $httpStreamFactory     Optional PSR-17 stream factory, auto-discovered if not provided
     * @param RequestFactoryInterface|null        $httpRequestFactory    Optional PSR-17 request factory, auto-discovered if not provided
     * @param TelemetryInterface|null             $telemetry             Optional telemetry provider that records requests and retries; null records nothing
     * @param HttpClientInterface|null            $httpClientWrapper     Optional HTTP client wrapper
     * @param RetryStrategyInterface|null         $retryStrategy         Optional retry strategy
     * @param ConcurrentExecutorInterface|null    $concurrentExecutor    Optional concurrent executor
     * @param AuthenticationServiceInterface|null $authenticationService Optional authentication service for dynamic header resolution
     * @param float|null                          $maxRetryAfterWait     The most seconds one API request may wait in all before resending refused responses (for example 2.0), counting the waits of any token request made for it; 90 seconds by default, null for no limit, and a negative or NaN value is treated as 0, which turns response retries off
     */
    public function __construct(
        private readonly string $url,
        private readonly int $maxRetries,
        #[SensitiveParameter]
        ?string $authorizationHeader = null,
        #[SensitiveParameter]
        ?ClientInterface $httpClient = null,
        private ?ResponseFactoryInterface $httpResponseFactory = null,
        private ?StreamFactoryInterface $httpStreamFactory = null,
        private ?RequestFactoryInterface $httpRequestFactory = null,
        private readonly ?TelemetryInterface $telemetry = null,
        #[SensitiveParameter]
        ?HttpClientInterface $httpClientWrapper = null,
        ?RetryStrategyInterface $retryStrategy = null,
        ?ConcurrentExecutorInterface $concurrentExecutor = null,
        private readonly ?AuthenticationServiceInterface $authenticationService = null,
        ?float $maxRetryAfterWait = 90.0,
    ) {
        $this->authorizationHeader = null === $authorizationHeader
            ? null
            : new SensitiveParameterValue($authorizationHeader);
        $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
        $this->httpClientWrapper = null === $httpClientWrapper ? null : new SensitiveParameterValue($httpClientWrapper);
        $this->retryStrategy = $retryStrategy ?? new ExponentialBackoffRetryStrategy($this->maxRetries);
        $this->concurrentExecutor = $concurrentExecutor ?? new FiberConcurrentExecutor;
        $this->resendable = new SensitiveParameterValue(new WeakMap);
        $this->responseCeilings = new SensitiveParameterValue(new WeakMap);
        $this->responsesNotRetried = new SensitiveParameterValue(new WeakMap);
        $this->serviceAuthorized = new SensitiveParameterValue(new WeakMap);
        $this->maxRetryAfterWaitMs = match (true) {
            null === $maxRetryAfterWait => null,
            is_nan($maxRetryAfterWait), 0.0 > $maxRetryAfterWait => 0.0,
            default => $maxRetryAfterWait * 1000.0,
        };
    }

    /**
     * Describe the request manager for var_dump() and print_r() without revealing credentials.
     *
     * Only the base URL, the retry limit and whether a static Authorization header is
     * configured are shown. The header value, the HTTP client and the authentication
     * service are left out. dump(), var_export() and an (array) cast read the properties
     * directly: they see a SensitiveParameterValue in place of the header value, the
     * PSR-18 client, its wrapper and the requests kept for resending, and the other
     * collaborators as they are. serialize() of a request manager throws, because a
     * SensitiveParameterValue cannot be serialized.
     *
     * @return array{url: string, maxRetries: int, authorizationHeader: string|null} The base URL, the retry limit,
     *                                                                               and '[redacted]' or null for the
     *                                                                               static header
     */
    public function __debugInfo(): array
    {
        return [
            'url' => $this->url,
            'maxRetries' => $this->maxRetries,
            'authorizationHeader' => null === $this->authorizationHeader ? null : RequestRedactor::PLACEHOLDER,
        ];
    }

    /**
     * @inheritDoc
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public static function handleResponseException(
        ResponseInterface $response,
        ?RequestInterface $request = null,
    ): never {
        $handles = [
            400 => NetworkError::Invalid,
            401 => NetworkError::Unauthenticated,
            403 => NetworkError::Forbidden,
            404 => NetworkError::UndefinedEndpoint,
            409 => NetworkError::Conflict,
            422 => NetworkError::Timeout,
            500 => NetworkError::Server,
        ];

        $status = $response->getStatusCode();
        $kind = $handles[$status] ?? NetworkError::Unexpected;
        $fallback = isset($handles[$status])
            ? 'Unknown error'
            : Translator::trans(Messages::NETWORK_UNEXPECTED_STATUS, ['status_code' => $status]);

        throw $kind->exception(request: $request, response: $response, context: self::parseError($response, $fallback));
    }

    /**
     * Read the path of the base URL every API request is sent under.
     *
     * @internal Only HttpService calls this, to name the operation a request path addresses
     *
     * @return string The base URL's path (for example '/fga' for 'https://gw.example/fga'), or '' when it has none
     */
    public function basePath(): string
    {
        $path = parse_url($this->url, PHP_URL_PATH);

        return is_string($path) ? $path : '';
    }

    /**
     * Execute multiple tasks concurrently using Fibers.
     *
     * This method creates and manages Fibers for concurrent execution of the
     * provided tasks. It respects the maximum parallelism limit and efficiently
     * schedules fiber execution to maximize throughput.
     *
     * @param array<callable(): (FailureInterface|SuccessInterface)> $tasks               Array of tasks to execute concurrently
     * @param int                                                    $maxParallelRequests Maximum concurrent requests
     * @param bool                                                   $stopOnFirstError    Whether to stop on first error
     *
     * @throws Throwable If task execution fails
     *
     * @return array<FailureInterface|SuccessInterface> Results from all tasks in the same order as input
     */
    public function executeParallel(array $tasks, int $maxParallelRequests, bool $stopOnFirstError): array
    {
        if ([] === $tasks) {
            return [];
        }

        // If no parallelism requested or only one task, execute sequentially
        if (1 >= $maxParallelRequests || 1 === count($tasks) || ! $this->concurrentExecutor->supportsConcurrency()) {
            return $this->executeSequential($tasks, $stopOnFirstError);
        }

        // Use the concurrent executor for parallel execution
        /** @var array<int, callable(): (FailureInterface|SuccessInterface)> $tasks */
        $results = $this->concurrentExecutor->executeParallel($tasks, $maxParallelRequests, $stopOnFirstError);

        // Convert any Throwables to Failure results
        return array_map(static function ($result): FailureInterface | SuccessInterface {
            if ($result instanceof Throwable) {
                return new Failure($result);
            }

            return $result;
        }, $results);
    }

    /**
     * @inheritDoc
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws LogicException           If the held HTTP client is not a PSR-18 client
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function getHttpClient(): ClientInterface
    {
        $httpClient = $this->httpClient();

        if (! $httpClient instanceof ClientInterface) {
            $httpClient = DiscoveredHttpClient::find();

            if (null === $httpClient) {
                throw ConfigurationError::HttpClientMissing->exception();
            }

            $this->httpClient = new SensitiveParameterValue($httpClient);
        }

        return $httpClient;
    }

    /**
     * @inheritDoc
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function getHttpRequestFactory(): RequestFactoryInterface
    {
        if (! $this->httpRequestFactory instanceof RequestFactoryInterface) {
            $httpRequestFactory = Discover::httpRequestFactory();

            if (null === $httpRequestFactory) {
                throw ConfigurationError::HttpRequestFactoryMissing->exception();
            }

            $this->httpRequestFactory = $httpRequestFactory;
        }

        return $this->httpRequestFactory;
    }

    /**
     * @inheritDoc
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function getHttpResponseFactory(): ResponseFactoryInterface
    {
        if (! $this->httpResponseFactory instanceof ResponseFactoryInterface) {
            $httpResponseFactory = Discover::httpResponseFactory();

            if (null === $httpResponseFactory) {
                throw ConfigurationError::HttpResponseFactoryMissing->exception();
            }

            $this->httpResponseFactory = $httpResponseFactory;
        }

        return $this->httpResponseFactory;
    }

    /**
     * @inheritDoc
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function getHttpStreamFactory(): StreamFactoryInterface
    {
        if (! $this->httpStreamFactory instanceof StreamFactoryInterface) {
            $httpStreamFactory = Discover::httpStreamFactory();

            if (null === $httpStreamFactory) {
                throw ConfigurationError::HttpStreamFactoryMissing->exception();
            }

            $this->httpStreamFactory = $httpStreamFactory;
        }

        return $this->httpStreamFactory;
    }

    /**
     * @inheritDoc
     *
     * @throws AuthenticationException  If the PSR-7 library rejects the Authorization header value: the SDK's, or
     *                                  the request context's own when the SDK has none
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     * @throws Throwable                If authentication header retrieval fails
     */
    #[Override]
    public function request(ClientRequestInterface $request): RequestInterface
    {
        try {
            $context = $request->getRequest($this->getHttpStreamFactory());
        } catch (JsonException $jsonException) {
            if (JSON_ERROR_UTF8 !== $jsonException->getCode()) {
                throw $jsonException;
            }

            $message = Translator::trans(Messages::REQUEST_INVALID_ENCODING);

            throw ClientError::Validation->exception(context: ['message' => $message]);
        }

        $method = $context->getMethod();
        $uri = $context->getUrl();
        $headers = $context->getHeaders();
        $body = $context->getBody();

        if ($context->useApiUrl()) {
            $uri = $this->url . '/' . trim($uri, '/');
        }

        $headers['User-Agent'] = sprintf('openfga-sdk php/%s', Client::VERSION);
        $headers['Content-Type'] ??= 'application/json';

        // Try to get authorization header from authentication service first, then fall back to static header
        $retryWait = new RetryWait($this->maxRetryAfterWaitMs);
        $authHeader = $this->serviceAuthorization($retryWait);
        $fromService = null !== $authHeader;
        $authHeader ??= $this->authorizationHeader();

        $built = $this->getHttpRequestFactory()->createRequest(
            method: $method->value,
            uri: $uri,
        );

        foreach ($headers as $name => $value) {
            if (0 === strcasecmp($name, 'Authorization')) {
                $authHeader ??= $value;

                continue;
            }

            $built = $built->withHeader($name, $value);
        }

        if (null !== $authHeader) {
            $built = self::withAuthorization($built, $authHeader);
        }

        if ($body instanceof StreamInterface) {
            $built = $built->withBody($body);
        }

        if ($context->isResendable()) {
            $resendable = $this->resendable();
            $resendable[$built] = true;
        }

        if (! $context->retriesResponses()) {
            $responsesNotRetried = $this->responsesNotRetried();
            $responsesNotRetried[$built] = true;
        }

        if ($fromService) {
            $serviceAuthorized = $this->serviceAuthorized();
            $serviceAuthorized[$built] = $retryWait;
        }

        $ceiling = $context->maxResponseBytes();

        if (null !== $ceiling) {
            $responseCeilings = $this->responseCeilings();
            $responseCeilings[$built] = $ceiling;
        }

        return $built;
    }

    /**
     * Read the size ceiling of the answer to a request built by request().
     *
     * @internal Only HttpService calls this, to limit how much of the response it reads
     *
     * @param RequestInterface $request The request as request() built it
     *
     * @throws LogicException If the held ceilings are not in a WeakMap
     *
     * @return int|null The most bytes a valid answer takes (for example 1048576), or null when only the client's
     *                  limit applies
     */
    public function responseCeiling(#[SensitiveParameter] RequestInterface $request): ?int
    {
        /** @var mixed $ceiling */
        $ceiling = $this->responseCeilings()[$request] ?? null;

        return is_int($ceiling) ? $ceiling : null;
    }

    /**
     * @inheritDoc
     *
     * @throws ConfigurationException   If no PSR-18 HTTP client was given and none can be discovered
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     * @throws Throwable                If the request fails and cannot be recovered
     */
    #[Override]
    public function send(#[SensitiveParameter] RequestInterface $request): ResponseInterface
    {
        /** @var mixed $tokenWait */
        $tokenWait = $this->serviceAuthorized()[$request] ?? null;

        return $this->sendPrepared(
            RequestRedactor::copy($request, $this->getHttpRequestFactory(), $this->getHttpStreamFactory()),
            new SensitiveParameterValue($request),
            $this->resendable()->offsetExists($request),
            ! $this->responsesNotRetried()->offsetExists($request),
            $tokenWait instanceof RetryWait,
            $tokenWait instanceof RetryWait ? clone $tokenWait : new RetryWait($this->maxRetryAfterWaitMs),
        );
    }

    /**
     * Send requests built by request() at once, each exactly once.
     *
     * Use it to send a group of independent requests, such as the chunks of a
     * non-transactional write, concurrently through an HTTPlug async client. Check
     * sendsConcurrently() first. A telemetry span is opened for every request, with
     * its redacted copy, before any is sent, and each is closed with its result once
     * all of them have settled. Nothing is retried, neither after a transport failure
     * nor after a refused response such as a 429: each response comes back as it
     * arrived, whatever its status, for the caller to judge. Whatever the HTTP client
     * throws for a request becomes the same Request failure send() builds, carrying
     * the redacted request, the class name and cut message of what was thrown, and
     * never the throwable itself. A telemetry provider that throws fails only that
     * request in the same way; if it throws while opening a span, that request is
     * not sent.
     *
     * @internal Only HttpService calls this, to send the chunks of a write concurrently
     *
     * @param list<RequestInterface> $requests The requests to send, each as request() built it
     *
     * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws LogicException           If the HTTP client cannot send asynchronously; check sendsConcurrently() first
     * @throws ReflectionException      If exception location capture fails
     * @throws RuntimeException         If a request's body cannot be read
     *
     * @return list<NetworkException|ResponseInterface> Each request's response, or its Request failure, in request order
     */
    public function sendAll(#[SensitiveParameter] array $requests): array
    {
        $wrapper = $this->asyncWrapper();

        if (! $wrapper instanceof PsrHttpClient) {
            throw new LogicException("sendAll() needs an HTTP client that implements HTTPlug's HttpAsyncClient; check sendsConcurrently() first.");
        }

        $results = [];
        $opened = [];
        $sending = [];

        foreach ($requests as $index => $request) {
            $safe = RequestRedactor::copy($request, $this->getHttpRequestFactory(), $this->getHttpStreamFactory());

            try {
                $opened[] = [$index, $safe, $this->telemetry?->startHttpRequest($safe)];
                $sending[] = $request;
            } catch (Throwable $throwable) {
                $results[$index] = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
            }
        }

        foreach ($wrapper->sendAll($sending) as $position => $outcome) {
            [$index, $safe, $span] = $opened[$position];
            $results[$index] = $this->closeSpan($safe, $span, $outcome);
        }

        ksort($results);

        return array_values($results);
    }

    /**
     * Tell whether sendAll() can send requests concurrently.
     *
     * True when the HTTP client wrapper is the SDK's own PsrHttpClient and the PSR-18
     * client it holds also implements HTTPlug's HttpAsyncClient. A custom wrapper never
     * sends concurrently.
     *
     * @internal Only HttpService calls this, to choose between send() and sendAll()
     *
     * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws LogicException           If a held HTTP client or wrapper has the wrong type
     * @throws ReflectionException      If exception location capture fails
     *
     * @return bool True when sendAll() may be called
     */
    public function sendsConcurrently(): bool
    {
        return $this->asyncWrapper() instanceof PsrHttpClient;
    }

    /**
     * Tell whether a response refuses a request that may be sent again.
     *
     * @param  ResponseInterface $response   The response to the request (for example a 429)
     * @param  bool              $resendable Whether the request is safe to repeat
     * @return bool              True for a 429, or for a 408, 422, 502, 503 or 504 to a resendable request
     */
    private static function isRefused(ResponseInterface $response, bool $resendable): bool
    {
        $status = $response->getStatusCode();

        return 429 === $status || ($resendable && in_array($status, self::RESENDABLE_RETRY_STATUSES, true));
    }

    /**
     * Read the server's error message and error code from an HTTP error response.
     *
     * OpenFGA answers an error with a JSON object such as
     * {"code":"validation_error","message":"invalid relation: nope"}. The message goes under
     * `error` and the code under `code`, the code only when it is a string. When the message is
     * missing, blank or not a string, `error` holds the code instead, or else the response's
     * reason phrase (for example 'Bad Request'), or else the fallback. A body that is a JSON
     * string gives that string, and any other body, including a JSON object with neither a
     * message nor a code, gives itself as it is under `error`, with no `code`. An empty body
     * gives the fallback. Control characters in the text are escaped, such as a line break as
     * %0A, and text longer than 8 KiB is cut to 8 KiB.
     *
     * @param  ResponseInterface                   $response The HTTP error response to read
     * @param  string                              $fallback The text for an empty body, or for an error with no
     *                                                       message, no code and no reason phrase (for example
     *                                                       'Unknown error')
     * @return array{error: string, code?: string} The server's message under error, and its code under code
     */
    private static function parseError(ResponseInterface $response, string $fallback): array
    {
        $body = trim((string) $response->getBody());

        if ('' === $body) {
            return ['error' => $fallback];
        }

        try {
            /** @var mixed $decoded */
            $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return ['error' => ErrorText::cut($body)];
        }

        if (is_string($decoded)) {
            return ['error' => ErrorText::cut($decoded)];
        }

        if (! is_array($decoded) || (! array_key_exists('message', $decoded) && ! array_key_exists('code', $decoded))) {
            return ['error' => ErrorText::cut($body)];
        }

        $message = isset($decoded['message']) && is_string($decoded['message']) ? $decoded['message'] : '';
        $code = isset($decoded['code']) && is_string($decoded['code']) ? $decoded['code'] : null;
        $reason = $response->getReasonPhrase();

        $error = ['error' => ErrorText::cut(match (true) {
            '' !== trim($message) => $message,
            null !== $code && '' !== trim($code) => $code,
            '' !== $reason => $reason,
            default => $fallback,
        })];

        if (null !== $code) {
            $error['code'] = ErrorText::cut($code);
        }

        return $error;
    }

    /**
     * Put an Authorization header on a request.
     *
     * @param RequestInterface $request The request to carry the header
     * @param string           $header  The header value (for example 'Bearer abc')
     *
     * @throws AuthenticationException  If the PSR-7 library rejects the value, such as a token with a line break
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return RequestInterface The request with the header set
     */
    private static function withAuthorization(
        #[SensitiveParameter]
        RequestInterface $request,
        #[SensitiveParameter]
        string $header,
    ): RequestInterface {
        try {
            return $request->withHeader('Authorization', $header);
        } catch (Throwable $thrown) {
            throw AuthenticationError::TokenInvalid->exception(context: ['exception' => $thrown::class]);
        }
    }

    /**
     * Read the HTTP client wrapper when it can send concurrently.
     *
     * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws LogicException           If a held HTTP client or wrapper has the wrong type
     * @throws ReflectionException      If exception location capture fails
     *
     * @return PsrHttpClient|null The wrapper when it is a PsrHttpClient that sends concurrently, or null
     */
    private function asyncWrapper(): ?PsrHttpClient
    {
        $wrapper = $this->getHttpClientWrapper();

        return $wrapper instanceof PsrHttpClient && $wrapper->sendsConcurrently() ? $wrapper : null;
    }

    /**
     * Read the static Authorization header value out of its SensitiveParameterValue.
     *
     * @throws LogicException If the held value is not a string
     *
     * @return string|null The header value given to the constructor (for example 'Bearer abc'), or null for none
     */
    private function authorizationHeader(): ?string
    {
        return null === $this->authorizationHeader ? null : HeldValue::string($this->authorizationHeader);
    }

    /**
     * Close a request's telemetry span with what came back for it, and turn a throw into a Request failure.
     *
     * @param RequestInterface            $safe    The request with its credentials redacted
     * @param object|null                 $span    The span startHttpRequest() opened for the request
     * @param ResponseInterface|Throwable $outcome The response, or what the HTTP client threw for the request, which
     *                                             may hold the real request
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return NetworkException|ResponseInterface The response, or the Request failure the span was closed with
     */
    private function closeSpan(
        RequestInterface $safe,
        ?object $span,
        #[SensitiveParameter]
        ResponseInterface | Throwable $outcome,
    ): NetworkException | ResponseInterface {
        if ($outcome instanceof Throwable) {
            $outcome = $this->requestFailure($safe, $outcome::class, $outcome->getMessage());
        }

        try {
            $this->telemetry?->endHttpRequest(
                $span,
                $outcome instanceof ResponseInterface ? $outcome : null,
                $outcome instanceof NetworkException ? $outcome : null,
            );
        } catch (Throwable $throwable) {
            return $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
        }

        return $outcome;
    }

    /**
     * Execute a single HTTP request without retry logic.
     *
     * Performs the actual HTTP request using the configured PSR-18 client. This
     * method is called once without a retry strategy, or by the retry strategy for
     * each attempt. Whatever the HTTP client throws may hold the real request, in a
     * property or in its trace, so every throwable is replaced by a Request failure
     * carrying the redacted copy, the original class name and its cut message before
     * telemetry or the retry strategy sees it.
     *
     * @param RequestInterface               $safe The request with its credentials redacted, given to telemetry
     * @param SensitiveParameterValue<mixed> $real The request as it is sent on the wire
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws NetworkException         When the HTTP client throws anything at all
     * @throws ReflectionException      If exception location capture fails
     *
     * @return ResponseInterface The HTTP response
     */
    private function executeRequest(RequestInterface $safe, SensitiveParameterValue $real): ResponseInterface
    {
        $span = $this->telemetry?->startHttpRequest($safe);

        try {
            $response = $this->getHttpClientWrapper()->send(HeldValue::request($real));
            $this->telemetry?->endHttpRequest($span, $response);

            return $response;
        } catch (Throwable $throwable) {
            $failure = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());

            $this->telemetry?->endHttpRequest($span, null, $failure);

            throw $failure;
        }
    }

    /**
     * Execute tasks sequentially without Fibers.
     *
     * @param  array<callable(): (FailureInterface|SuccessInterface)> $tasks            Array of tasks to execute
     * @param  bool                                                   $stopOnFirstError Whether to stop on first error
     * @return array<FailureInterface|SuccessInterface>
     */
    private function executeSequential(array $tasks, bool $stopOnFirstError): array
    {
        $results = [];

        foreach ($tasks as $task) {
            try {
                $result = $task();
                $results[] = $result;

                // Stop if we encounter an error and stopOnFirstError is enabled
                if ($stopOnFirstError && $result instanceof FailureInterface) {
                    break;
                }
            } catch (Throwable $throwable) {
                $results[] = new Failure($throwable);

                if ($stopOnFirstError) {
                    break;
                }
            }
        }

        return $results;
    }

    /**
     * Execute a single HTTP request with retry logic.
     *
     * Handles the execution of a single HTTP request, applying retry logic
     * based on the configured maxRetries setting. A request that is not
     * resendable is attempted once after a transport error and never reaches
     * the retry strategy's execute(), because the server may already have
     * applied it. This method provides a unified execution path for both
     * single and concurrent requests.
     *
     * A response the server refused is answered by sending the request again: a
     * 429 for any request that retries responses, and a 408, 422, 502, 503 or 504
     * for one that is also resendable. Before each retry the refused response's body
     * is closed without being read, and the wait is what its `Retry-After` header
     * asks, or else the retry strategy's getRetryDelay() for the number of sends so
     * far, never more than 30 seconds. Each retry after a refused response is reported
     * to telemetry with that wait before the wait begins, and anything telemetry throws
     * while it records the retry is dropped. Transport retries and response retries share
     * one budget, so the request is sent at most maxRetries + 1 times in all, not
     * counting the resend after a 401 described below. The last response is returned as
     * it arrived. Since the waits can outlast a token, a request that request() built
     * with the authentication service's Authorization header carries the header the
     * service gives at that moment when it is sent again after a refused response. Any other request is sent again as it is.
     *
     * A 401 to a request that carries the authentication service's Authorization header
     * is reported to that service when it implements RenewingAuthenticationServiceInterface.
     * If the service renews its token, the request is sent once more with the new header,
     * also when it is a write, does not retry responses or has no retries left, because
     * the server refused it before acting on it. That happens once per request, without a
     * wait, is reported to telemetry as a retry, and leaves the retry budget as it was.
     *
     * When a limit on waiting is set, the refused response is returned instead of
     * waiting once the next wait would take the API request's total wait past it,
     * counting the waits of the token requests made for it. A limit of 0 returns
     * the first refused response. Transport retries are not counted against the limit.
     *
     * A NetworkException, including one a retry strategy throws, and an
     * AuthenticationException from fetching that header, are rethrown as they are;
     * anything else the retry strategy, or telemetry while it records an HTTP span,
     * throws becomes a Request failure that names its class and cut message but does
     * not chain it.
     *
     * @param RequestInterface               $safe                 The request with its credentials redacted, given to
     *                                                             telemetry, the retry strategy and exceptions
     * @param SensitiveParameterValue<mixed> $real                 The request as it is sent on the wire
     * @param bool                           $resendable           Whether the request may be sent again after a transport
     *                                                             error or a 408, 422, 502, 503 or 504
     * @param bool                           $retryResponses       Whether the request may be sent again after a refused
     *                                                             response
     * @param bool                           $refreshAuthorization Whether a retry after a refused response carries a fresh
     *                                                             Authorization header, and the first 401 may renew it
     *                                                             (true only for a request request() built with the
     *                                                             authentication service's header)
     * @param RetryWait                      $retryWait            The waiting left to the API request and its token
     *                                                             requests
     *
     * @throws ClientThrowable
     * @throws InvalidArgumentException
     * @throws NetworkException         If the request fails after all retries
     * @throws ReflectionException
     *
     * @return ResponseInterface The HTTP response
     */
    private function executeSingleRequest(
        RequestInterface $safe,
        SensitiveParameterValue $real,
        bool $resendable,
        bool $retryResponses,
        bool $refreshAuthorization,
        RetryWait $retryWait,
    ): ResponseInterface {
        $sends = 0;
        $maxRetries = $this->maxRetries;
        $mayRenew = $refreshAuthorization;

        try {
            while (true) {
                $response = $this->transmit($safe, $real, $resendable, $maxRetries, $sends);

                if ($mayRenew && $this->renewsAuthorization($response, $real)) {
                    $mayRenew = false;
                    $response->getBody()->close();
                    $real = $this->withCurrentAuthorization($real, $retryWait);
                    $this->recordRetry($safe, $sends + 1, static fn (): int => 0, null);
                    ++$maxRetries;

                    continue;
                }

                if ($sends > $maxRetries || ! $retryResponses || ! self::isRefused($response, $resendable)) {
                    return $response;
                }

                $wait = RetryAfter::milliseconds($response)
                    ?? RetryAfter::cap($this->retryStrategy->getRetryDelay($sends));

                if (! $retryWait->take($wait)) {
                    return $response;
                }

                $this->recordRetry($safe, $sends + 1, static fn (): int => $wait, null);
                $response->getBody()->close();
                usleep($wait * 1000);

                if ($refreshAuthorization) {
                    $real = $this->withCurrentAuthorization($real, $retryWait);
                }
            }
        } catch (AuthenticationException | NetworkException $exception) {
            throw $exception;
        } catch (Throwable $throwable) {
            throw $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
        }
    }

    /**
     * Get the HTTP client wrapper, creating it lazily if needed.
     *
     * @throws ClientThrowable
     * @throws InvalidArgumentException
     * @throws LogicException
     * @throws ReflectionException
     *
     * @return HttpClientInterface The HTTP client wrapper
     */
    private function getHttpClientWrapper(): HttpClientInterface
    {
        $wrapper = $this->httpClientWrapper();

        if (! $wrapper instanceof HttpClientInterface) {
            $wrapper = new PsrHttpClient($this->getHttpClient());
            $this->httpClientWrapper = new SensitiveParameterValue($wrapper);
        }

        return $wrapper;
    }

    /**
     * Read the PSR-18 client out of its SensitiveParameterValue.
     *
     * @throws LogicException If the held value is not a PSR-18 client
     *
     * @return ClientInterface|null The client given to the constructor or discovered, or null before discovery
     */
    private function httpClient(): ?ClientInterface
    {
        return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
    }

    /**
     * Read the HTTP client wrapper out of its SensitiveParameterValue.
     *
     * @throws LogicException If the held value is not an HttpClientInterface
     *
     * @return HttpClientInterface|null The wrapper given to the constructor or built, or null before it is built
     */
    private function httpClientWrapper(): ?HttpClientInterface
    {
        return null === $this->httpClientWrapper ? null : HeldValue::httpClient($this->httpClientWrapper);
    }

    /**
     * Report a retry to telemetry before the request is sent again.
     *
     * The retry is recorded with the outcome 'retry'. The delay is worked out only when there
     * is telemetry to record it, and anything that throws while it is worked out or recorded is
     * dropped, so recording a retry never changes what the request returns.
     *
     * @param RequestInterface $safe      The request with its credentials redacted; its path is the endpoint
     *                                    (for example '/stores')
     * @param int              $attempt   The 1-based number of the send about to happen (the first retry is 2)
     * @param callable(): int  $delayMs   Gives the milliseconds waited before this send: the wait after a
     *                                    refused response, or the time since a failed send ended
     * @param ?Throwable       $exception What the failed send threw, or null after a refused response
     */
    private function recordRetry(RequestInterface $safe, int $attempt, callable $delayMs, ?Throwable $exception): void
    {
        try {
            $this->telemetry?->recordRetryAttempt(
                $safe->getUri()->getPath(),
                $attempt,
                $delayMs(),
                'retry',
                $exception,
            );
        } catch (Throwable) {
        }
    }

    /**
     * Report a 401 to the authentication service, when it can replace the token behind it.
     *
     * @param ResponseInterface              $response The response to the request
     * @param SensitiveParameterValue<mixed> $real     The request as it was sent on the wire
     *
     * @throws LogicException If the held value is not a PSR-7 request
     *
     * @return bool True when the request should be sent again with the header the service gives next
     */
    private function renewsAuthorization(ResponseInterface $response, SensitiveParameterValue $real): bool
    {
        return 401 === $response->getStatusCode()
            && $this->authenticationService instanceof RenewingAuthenticationServiceInterface
            && $this->authenticationService->renew(HeldValue::request($real)->getHeaderLine('Authorization'));
    }

    /**
     * Build the exception for a request the HTTP client could not send.
     *
     * The exception carries the redacted request, the failure's message and the class name
     * of what was thrown. The message is shown as RequestRedactor::failureText() shows it: without
     * the request URL's user info, query or fragment, its control characters escaped, and cut to
     * 8 KiB. It takes them as strings and never the throwable itself, so its own trace cannot hold
     * the HTTP client's exception, which may hold the real request, credentials included.
     *
     * @param RequestInterface $safe    The request with its credentials redacted
     * @param string           $class   The class of what was thrown
     *                                  (for example 'GuzzleHttp\Exception\ConnectException')
     * @param string           $message The message of what was thrown (for example 'Connection refused')
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return NetworkException A Request failure whose context holds `message` and `exception`
     */
    private function requestFailure(
        RequestInterface $safe,
        string $class,
        #[SensitiveParameter]
        string $message,
    ): NetworkException {
        $shown = RequestRedactor::failureText($message, (string) $safe->getUri());

        return NetworkError::Request->exception(request: $safe, context: [
            'message' => Translator::trans(Messages::NETWORK_ERROR, ['message' => $shown]),
            'exception' => $class,
        ]);
    }

    /**
     * Read the map of resendable requests out of its SensitiveParameterValue.
     *
     * @throws LogicException If the held value is not a WeakMap
     *
     * @return WeakMap<object, mixed> The requests built by request() that may be sent again, each mapped to true
     */
    private function resendable(): WeakMap
    {
        if ($this->resendable->getValue() instanceof WeakMap) {
            return $this->resendable->getValue();
        }

        throw new LogicException('The resendable requests must be held in a WeakMap.');
    }

    /**
     * Read the map of requests whose answers have a size ceiling out of its SensitiveParameterValue.
     *
     * @throws LogicException If the held value is not a WeakMap
     *
     * @return WeakMap<object, mixed> The requests built by request() from a context with a ceiling, each mapped to
     *                                the ceiling in bytes
     */
    private function responseCeilings(): WeakMap
    {
        if ($this->responseCeilings->getValue() instanceof WeakMap) {
            return $this->responseCeilings->getValue();
        }

        throw new LogicException('The response ceilings must be held in a WeakMap.');
    }

    /**
     * Read the map of requests whose refused responses are not retried out of its SensitiveParameterValue.
     *
     * @throws LogicException If the held value is not a WeakMap
     *
     * @return WeakMap<object, mixed> The requests built by request() from a context that does not retry responses,
     *                                each mapped to true
     */
    private function responsesNotRetried(): WeakMap
    {
        if ($this->responsesNotRetried->getValue() instanceof WeakMap) {
            return $this->responsesNotRetried->getValue();
        }

        throw new LogicException('The requests whose responses are not retried must be held in a WeakMap.');
    }

    /**
     * Send a token request built by an authentication strategy.
     *
     * The request is built from the context exactly as given (method, URL, headers
     * and body) and sent through the HTTP client, with the usual retry policy when
     * the context says it may be resent. It bypasses HttpService, so it never
     * reaches the request events or getLastRequest(), and it never carries the
     * Authorization header. The retry strategy, telemetry and any exception
     * receive a copy without its body, which holds the client secret.
     *
     * @param RequestContext $context   The token request built by the authentication strategy
     * @param RetryWait      $retryWait The waiting left to the API request the token is for, which this request's
     *                                  retries draw on
     *
     * @throws ClientThrowable          If a PSR-17 factory or the HTTP client is not available
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     * @throws Throwable                If the request fails and cannot be recovered
     *
     * @return ResponseInterface The issuer's response, whatever its status
     */
    private function sendAuthenticationRequest(
        #[SensitiveParameter]
        RequestContext $context,
        RetryWait $retryWait,
    ): ResponseInterface {
        $request = $this->getHttpRequestFactory()->createRequest(
            method: $context->getMethod()->value,
            uri: $context->getUrl(),
        );

        foreach ($context->getHeaders() as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        $body = $context->getBody();

        if ($body instanceof StreamInterface) {
            $request = $request->withBody($body);
        }

        return $this->sendPrepared(
            RequestRedactor::withoutBody($request, $this->getHttpRequestFactory(), $this->getHttpStreamFactory()),
            new SensitiveParameterValue($request),
            $context->isResendable(),
            $context->retriesResponses(),
            false,
            $retryWait,
        );
    }

    /**
     * Send a request whose real copy is hidden from traces and dumps.
     *
     * Every frame and closure below this point receives the redacted copy for
     * telemetry, the retry strategy and exceptions, and the real request only
     * wrapped in a SensitiveParameterValue, which is unwrapped solely for the
     * PSR-18 client.
     *
     * @param RequestInterface               $safe                 The request with its credentials redacted
     * @param SensitiveParameterValue<mixed> $real                 The request as it is sent on the wire
     * @param bool                           $resendable           Whether the request may be sent again after a transport
     *                                                             error or a 408, 422, 502, 503 or 504
     * @param bool                           $retryResponses       Whether the request may be sent again after a refused
     *                                                             response
     * @param bool                           $refreshAuthorization Whether a retry after a refused response carries a fresh
     *                                                             Authorization header (true only for a request request()
     *                                                             built with the authentication service's header)
     * @param RetryWait                      $retryWait            The waiting left to the API request and its token
     *                                                             requests
     *
     * @throws ConfigurationException   If no PSR-18 HTTP client was given and none can be discovered
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     * @throws Throwable                If the request fails and cannot be recovered
     *
     * @return ResponseInterface The HTTP response
     */
    private function sendPrepared(
        RequestInterface $safe,
        SensitiveParameterValue $real,
        bool $resendable,
        bool $retryResponses,
        bool $refreshAuthorization,
        RetryWait $retryWait,
    ): ResponseInterface {
        $this->getHttpClientWrapper();

        $task = function () use (
            $safe,
            $real,
            $resendable,
            $retryResponses,
            $refreshAuthorization,
            $retryWait,
        ): FailureInterface | SuccessInterface {
            try {
                $response = $this->executeSingleRequest(
                    $safe,
                    $real,
                    $resendable,
                    $retryResponses,
                    $refreshAuthorization,
                    $retryWait,
                );

                return new Success($response);
            } catch (Throwable $throwable) {
                return new Failure($throwable);
            }
        };

        $results = $this->executeParallel([$task], 1, true);

        if (! isset($results[0])) {
            $context = ['message' => 'No result returned from request execution'];

            throw new NetworkException(kind: NetworkError::Unexpected, context: $context);
        }

        $result = $results[0];

        if ($result instanceof FailureInterface) {
            throw $result->err();
        }

        /** @var ResponseInterface */
        return $result->unwrap();
    }

    /**
     * Ask the authentication service for the Authorization header to send now.
     *
     * A token request the service makes for it waits on the budget of the API request the header is for.
     *
     * @param RetryWait $retryWait The waiting left to the API request
     *
     * @throws AuthenticationException  If no usable header can be produced
     * @throws ClientThrowable          If a PSR-17 factory is not available
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     * @throws Throwable                If the token request fails
     *
     * @return string|null The header value (for example 'Bearer abc'), or null without a service or when it gives none
     */
    private function serviceAuthorization(RetryWait $retryWait): ?string
    {
        return $this->authenticationService?->getAuthorizationHeader(
            $this->getHttpStreamFactory(),
            fn (#[SensitiveParameter] RequestContext $context): ResponseInterface => $this->sendAuthenticationRequest(
                $context,
                $retryWait,
            ),
        );
    }

    /**
     * Read the map of requests that carry the authentication service's header out of its SensitiveParameterValue.
     *
     * @throws LogicException If the held value is not a WeakMap
     *
     * @return WeakMap<object, mixed> The requests built by request() with the authentication service's
     *                                Authorization header, each mapped to the RetryWait its token request drew on
     */
    private function serviceAuthorized(): WeakMap
    {
        if ($this->serviceAuthorized->getValue() instanceof WeakMap) {
            return $this->serviceAuthorized->getValue();
        }

        throw new LogicException('The requests that carry the service header must be held in a WeakMap.');
    }

    /**
     * Send a request once, or through the retry strategy when it may be resent after a transport error.
     *
     * The retry strategy is given only the retries left of the request's budget, as
     * `max_retries` in its config, and every send it makes is counted against that
     * budget. Each send the retry strategy makes after the first is a retry after a
     * transport error, and is reported to telemetry before it is sent, with the time
     * since the failed send ended and what that send threw. Anything telemetry throws
     * while it records the retry is dropped.
     *
     * @param RequestInterface               $safe       The request with its credentials redacted, given to telemetry
     *                                                   and the retry strategy
     * @param SensitiveParameterValue<mixed> $real       The request as it is sent on the wire
     * @param bool                           $resendable Whether the retry strategy may send the request again
     * @param int                            $maxRetries The number of times the request may be sent again in all
     * @param int                            $sends      The number of times the request has been sent so far, raised by
     *                                                   one for each send made here
     *
     * @throws Throwable If the request fails and the retry strategy does not recover it
     *
     * @return ResponseInterface The HTTP response, whatever its status
     */
    private function transmit(
        RequestInterface $safe,
        SensitiveParameterValue $real,
        bool $resendable,
        int $maxRetries,
        int &$sends,
    ): ResponseInterface {
        $retriesLeft = $maxRetries - $sends;

        if (0 >= $retriesLeft || ! $resendable) {
            ++$sends;

            return $this->executeRequest($safe, $real);
        }

        $calls = 0;
        $endedAt = 0;
        $failure = null;

        return $this->retryStrategy->execute(
            function () use ($safe, $real, &$sends, &$calls, &$endedAt, &$failure): ResponseInterface {
                if (0 < $calls) {
                    $this->recordRetry(
                        $safe,
                        $sends + 1,
                        static fn (): int => (int) ((hrtime(true) - $endedAt) / 1_000_000),
                        $failure,
                    );
                }

                ++$calls;
                ++$sends;

                try {
                    return $this->executeRequest($safe, $real);
                } catch (Throwable $throwable) {
                    $failure = $throwable;

                    throw $throwable;
                } finally {
                    $endedAt = hrtime(true);
                }
            },
            ['request' => $safe, 'max_retries' => $retriesLeft],
        );
    }

    /**
     * Give a request the Authorization header the authentication service gives now.
     *
     * A token can expire while a refused request waits to be sent again, so the
     * header is asked for again, which refreshes the token when it is due. Without
     * an authentication service, or when it gives no header, the request is kept
     * as it is, with the header it was built with.
     *
     * @param SensitiveParameterValue<mixed> $real      The request as it is sent on the wire
     * @param RetryWait                      $retryWait The waiting left to the API request and its token requests
     *
     * @throws AuthenticationException  If no usable header can be produced, or the PSR-7 library rejects it
     * @throws ClientThrowable          If a PSR-17 factory is not available
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     * @throws Throwable                If the token request fails
     *
     * @return SensitiveParameterValue<mixed> The request to send next, held like the one given
     */
    private function withCurrentAuthorization(
        SensitiveParameterValue $real,
        RetryWait $retryWait,
    ): SensitiveParameterValue {
        $header = $this->serviceAuthorization($retryWait);

        if (null === $header) {
            return $real;
        }

        return new SensitiveParameterValue(self::withAuthorization(HeldValue::request($real), $header));
    }
}

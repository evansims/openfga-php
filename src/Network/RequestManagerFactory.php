<?php

declare(strict_types=1);

namespace OpenFGA\Network;

use LogicException;
use OpenFGA\Observability\TelemetryInterface;
use Psr\Http\Client\ClientInterface as PsrHttpClientInterface;
use Psr\Http\Message\{RequestFactoryInterface, ResponseFactoryInterface, StreamFactoryInterface};
use SensitiveParameter;
use SensitiveParameterValue;

use function is_string;

/**
 * Factory for creating RequestManager instances.
 *
 * This factory encapsulates the creation of RequestManager instances with
 * the appropriate configuration for different use cases (normal requests
 * vs batch operations).
 *
 * The static Authorization header, the PSR-18 client and the HTTP client wrapper are
 * held inside a SensitiveParameterValue, so dump(), var_export() and an (array) cast
 * of the factory never show them, and serialize() of a factory that holds one throws.
 */
final readonly class RequestManagerFactory
{
    /**
     * The static Authorization header value, held so that dumps never show it, or null.
     */
    private ?SensitiveParameterValue $authorizationHeader;

    /**
     * The PSR-18 client, held so that dumps never show it, or null to let each manager discover one.
     */
    private ?SensitiveParameterValue $httpClient;

    /**
     * The HTTP client wrapper, held like the PSR-18 client, or null to let each manager build one.
     */
    private ?SensitiveParameterValue $httpClientWrapper;

    /**
     * Create a new RequestManagerFactory instance.
     *
     * @param string                           $url                 The base URL for API requests
     * @param string|null                      $authorizationHeader Optional authorization header value
     * @param PsrHttpClientInterface|null      $httpClient          PSR-18 HTTP client implementation
     * @param StreamFactoryInterface|null      $httpStreamFactory   PSR-17 stream factory
     * @param RequestFactoryInterface|null     $httpRequestFactory  PSR-17 request factory
     * @param ResponseFactoryInterface|null    $httpResponseFactory PSR-17 response factory
     * @param TelemetryInterface|null          $telemetry           Telemetry provider for observability
     * @param int                              $defaultMaxRetries   Default number of retry attempts
     * @param HttpClientInterface|null         $httpClientWrapper   Custom HTTP client wrapper
     * @param RetryStrategyInterface|null      $retryStrategy       Custom retry strategy implementation
     * @param ConcurrentExecutorInterface|null $concurrentExecutor  Executor for concurrent operations
     */
    public function __construct(
        private string $url,
        #[SensitiveParameter]
        ?string $authorizationHeader,
        #[SensitiveParameter]
        ?PsrHttpClientInterface $httpClient,
        private ?StreamFactoryInterface $httpStreamFactory,
        private ?RequestFactoryInterface $httpRequestFactory,
        private ?ResponseFactoryInterface $httpResponseFactory,
        private ?TelemetryInterface $telemetry,
        private int $defaultMaxRetries = 3,
        #[SensitiveParameter]
        ?HttpClientInterface $httpClientWrapper = null,
        private ?RetryStrategyInterface $retryStrategy = null,
        private ?ConcurrentExecutorInterface $concurrentExecutor = null,
    ) {
        $this->authorizationHeader = null === $authorizationHeader
            ? null
            : new SensitiveParameterValue($authorizationHeader);
        $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
        $this->httpClientWrapper = null === $httpClientWrapper ? null : new SensitiveParameterValue($httpClientWrapper);
    }

    /**
     * Create a RequestManager for normal operations.
     *
     * @throws LogicException If a held header, client or wrapper has the wrong type
     *
     * @return RequestManager A RequestManager configured with default retry settings
     */
    public function create(): RequestManager
    {
        return new RequestManager(
            url: $this->url,
            maxRetries: $this->defaultMaxRetries,
            authorizationHeader: $this->authorizationHeader(),
            httpClient: $this->httpClient(),
            httpStreamFactory: $this->httpStreamFactory,
            httpRequestFactory: $this->httpRequestFactory,
            httpResponseFactory: $this->httpResponseFactory,
            telemetry: $this->telemetry,
            httpClientWrapper: $this->httpClientWrapper(),
            retryStrategy: $this->retryStrategy,
            concurrentExecutor: $this->concurrentExecutor,
        );
    }

    /**
     * Create a RequestManager for batch operations (no HTTP retries).
     *
     * @throws LogicException If a held header, client or wrapper has the wrong type
     *
     * @return RequestManager A RequestManager configured with retries disabled
     */
    public function createForBatch(): RequestManager
    {
        return new RequestManager(
            url: $this->url,
            maxRetries: 0, // Disable HTTP retries for batch operations
            authorizationHeader: $this->authorizationHeader(),
            httpClient: $this->httpClient(),
            httpStreamFactory: $this->httpStreamFactory,
            httpRequestFactory: $this->httpRequestFactory,
            httpResponseFactory: $this->httpResponseFactory,
            telemetry: $this->telemetry,
            httpClientWrapper: $this->httpClientWrapper(),
            retryStrategy: $this->retryStrategy ?? new ExponentialBackoffRetryStrategy(0),
            concurrentExecutor: $this->concurrentExecutor,
        );
    }

    /**
     * Create a RequestManager with custom retry configuration.
     *
     * @param int $maxRetries Maximum number of retry attempts
     *
     * @throws LogicException If a held header, client or wrapper has the wrong type
     *
     * @return RequestManager A RequestManager configured with the specified retry limit
     */
    public function createWithRetries(int $maxRetries): RequestManager
    {
        return new RequestManager(
            url: $this->url,
            maxRetries: $maxRetries,
            authorizationHeader: $this->authorizationHeader(),
            httpClient: $this->httpClient(),
            httpStreamFactory: $this->httpStreamFactory,
            httpRequestFactory: $this->httpRequestFactory,
            httpResponseFactory: $this->httpResponseFactory,
            telemetry: $this->telemetry,
            httpClientWrapper: $this->httpClientWrapper(),
            retryStrategy: $this->retryStrategy ?? new ExponentialBackoffRetryStrategy($maxRetries),
            concurrentExecutor: $this->concurrentExecutor,
        );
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
        if (null === $this->authorizationHeader) {
            return null;
        }

        if (is_string($this->authorizationHeader->getValue())) {
            return $this->authorizationHeader->getValue();
        }

        throw new LogicException('The Authorization header must be a string.');
    }

    /**
     * Read the PSR-18 client out of its SensitiveParameterValue.
     *
     * @throws LogicException If the held value is not a PSR-18 client
     *
     * @return PsrHttpClientInterface|null The client given to the constructor, or null for none
     */
    private function httpClient(): ?PsrHttpClientInterface
    {
        if (null === $this->httpClient) {
            return null;
        }

        if ($this->httpClient->getValue() instanceof PsrHttpClientInterface) {
            return $this->httpClient->getValue();
        }

        throw new LogicException('The HTTP client must be a PSR-18 client.');
    }

    /**
     * Read the HTTP client wrapper out of its SensitiveParameterValue.
     *
     * @throws LogicException If the held value is not an HttpClientInterface
     *
     * @return HttpClientInterface|null The wrapper given to the constructor, or null for none
     */
    private function httpClientWrapper(): ?HttpClientInterface
    {
        if (null === $this->httpClientWrapper) {
            return null;
        }

        if ($this->httpClientWrapper->getValue() instanceof HttpClientInterface) {
            return $this->httpClientWrapper->getValue();
        }

        throw new LogicException('The HTTP client wrapper must be an HttpClientInterface.');
    }
}

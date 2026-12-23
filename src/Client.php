<?php

declare(strict_types=1);

namespace OpenFGA;

use DateTimeImmutable;
use InvalidArgumentException;
use LogicException;
use OpenFGA\Authentication\AuthenticationInterface;
use OpenFGA\AuthZen\{AuthZen, AuthZenInterface};
use OpenFGA\Events\{EventDispatcher, EventDispatcherInterface};
use OpenFGA\Exceptions\{ClientThrowable, ConfigurationError, ConfigurationException};
use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface, TupleKeyInterface};
use OpenFGA\Models\Collections\{AssertionsInterface, BatchCheckItemsInterface, ConditionsInterface, TupleKeysInterface, TypeDefinitionsInterface, UserTypeFiltersInterface};
use OpenFGA\Models\Enums\{Consistency, OnDuplicateWrites, OnMissingDeletes, SchemaVersion};
use OpenFGA\Network\{HeldValue, HttpUrl, RequestManager, RetryStrategyInterface};
use OpenFGA\Observability\{OperationRecorder, TelemetryEventDispatcher, TelemetryEventListener, TelemetryEventListenerInterface, TelemetryInterface};
use OpenFGA\Repositories\{HttpAssertionRepository, HttpModelRepository, HttpStoreRepository, HttpTupleRepository, StoreRepositoryInterface, TupleRepositoryInterface};
use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
use OpenFGA\Schemas\{AuthorizationModelSchemas, SchemaValidator, SchemaValidatorInterface};
use OpenFGA\Services\{
    AssertionService,
    AssertionServiceInterface,
    AuthenticationService,
    AuthenticationServiceInterface,
    AuthorizationService,
    AuthorizationServiceInterface,
    EventAwareTelemetryService,
    HttpService,
    HttpServiceInterface,
    ModelService,
    ModelServiceInterface,
    StoreService,
    StoreServiceInterface,
    TelemetryServiceInterface,
    TupleFilterService,
    TupleFilterServiceInterface,
    TupleService,
};
use OpenFGA\Translation\Translator;
use Override;
use Psr\Http\Client\ClientInterface as HttpClientInterface;
use Psr\Http\Message\{RequestFactoryInterface, RequestInterface as HttpRequestInterface, ResponseFactoryInterface, ResponseInterface as HttpResponseInterface, StreamFactoryInterface};
use ReflectionException;
use SensitiveParameter;
use SensitiveParameterValue;
use Throwable;

/**
 * OpenFGA Client implementation for relationship-based access control operations.
 *
 * This client provides a complete implementation of the OpenFGA API, supporting
 * all core operations including store management, authorization model configuration,
 * relationship tuple operations, and authorization checks. The client uses PSR-7,
 * PSR-17 and PSR-18 HTTP standards and implements the Result pattern for error handling.
 *
 * The client supports multiple authentication methods including OAuth 2.0 Client
 * Credentials flow and pre-shared key authentication, with automatic token management
 * and retry capabilities for reliable operation.
 *
 * A client cannot be serialized or unserialized: both always throw a LogicException, so
 * its credentials never end up in a queue, a cache or a session. Build it where you use it.
 *
 * @see ClientInterface For the complete API specification
 * @see https://openfga.dev/docs/getting-started/setup-sdk-client Setting up the client
 */
final class Client implements ClientInterface
{
    /**
     * The version of the OpenFGA PHP SDK.
     */
    public const string VERSION = '1.9.0';

    /**
     * The message for any attempt to serialize or unserialize a client.
     */
    private const string SERIALIZATION_ERROR = 'An OpenFGA\\Client cannot be serialized or unserialized. '
        . 'Build the client where it is used, for example inside the queued job, from your configuration.';

    /**
     * The PSR-18 client given to the constructor, held so that only the HTTP service receives it, or null.
     *
     * @var SensitiveParameterValue<mixed>|null
     */
    private readonly ?SensitiveParameterValue $httpClient;

    /**
     * The request the HTTP service held as its last when the most recent call began, or null.
     *
     * An HTTP service of your own may report the request with its real headers, so it is
     * held where dumps cannot read it.
     *
     * @var SensitiveParameterValue<mixed>|null
     */
    private ?SensitiveParameterValue $requestBeforeCall = null;

    /**
     * The dispatcher the client dispatches its own events through, created on first use.
     */
    private ?TelemetryEventDispatcher $telemetryEventDispatcher = null;

    /**
     * The tuple service, created on first use and shared by every store.
     */
    private ?TupleService $tupleService = null;

    /**
     * Create a new OpenFGA client instance.
     *
     * Only the URL is required. Most applications also set the authentication, and leave the
     * services, repositories and validator null, so the client creates its own on first use.
     *
     * @param string                               $url                   The base URL of the OpenFGA API, for example
     *                                                                    'http://localhost:8080'
     * @param AuthenticationInterface|null         $authentication        How to sign in to the API, for example with a
     *                                                                    TokenAuthentication; null, the default, sends no
     *                                                                    credentials
     * @param Language                             $language              The language of the SDK's own messages, such as
     *                                                                    those of exceptions; defaults to English
     * @param int<0, max>|null                     $httpMaxRetries        Number of times one request may be sent again
     *                                                                    before giving up, from 0 to 15; defaults to 3
     *                                                                    (even when null is passed), and 0 turns every
     *                                                                    retry off, except the one resend after a 401
     *                                                                    with a new client credentials token, which is
     *                                                                    not counted here. A request refused with 429
     *                                                                    is sent again, and one that is safe to repeat, such
     *                                                                    as a check or a listing, also after 408, 422,
     *                                                                    502, 503 or 504 and after a transport error.
     *                                                                    Transport and response retries share this
     *                                                                    budget. Each response retry waits as long as
     *                                                                    a readable Retry-After asks, or else as the
     *                                                                    retry strategy's getRetryDelay() says, up to
     *                                                                    30 seconds. createStore(),
     *                                                                    createAuthorizationModel() and a transactional
     *                                                                    writeTuples() are sent again only after a 429,
     *                                                                    because the server may already have applied
     *                                                                    them. A non-transactional writeTuples() sends
     *                                                                    each chunk once here and retries it itself
     *                                                                    after a 409, 429 or 5xx, up to its own
     *                                                                    maxRetries.
     * @param HttpClientInterface|null             $httpClient            The PSR-18 HTTP client that sends requests; null,
     *                                                                    the default, uses the first one discovery finds
     *                                                                    among your installed packages
     * @param ResponseFactoryInterface|null        $httpResponseFactory   The PSR-17 factory for responses, which only code
     *                                                                    that asks the request manager for it uses: the
     *                                                                    client creates no response itself; null, the
     *                                                                    default, uses the first one discovery finds
     * @param StreamFactoryInterface|null          $httpStreamFactory     The PSR-17 factory for request and response bodies;
     *                                                                    null, the default, uses the first one discovery
     *                                                                    finds
     * @param RequestFactoryInterface|null         $httpRequestFactory    The PSR-17 factory for requests; null, the default,
     *                                                                    uses the first one discovery finds
     * @param TelemetryInterface|null              $telemetry             The provider that records operations, requests and
     *                                                                    retries, for example an OpenTelemetryProvider; null,
     *                                                                    the default, records nothing
     * @param RetryStrategyInterface|null          $retryStrategy         Runs a request again after a transport error, and
     *                                                                    says how long to wait before a retry when the server
     *                                                                    names no time; defaults to exponential backoff
     * @param EventDispatcherInterface|null        $eventDispatcher       The dispatcher your listeners are registered on,
     *                                                                    which receives the client's request and operation
     *                                                                    events; defaults to a new one with no listeners
     * @param AuthenticationServiceInterface|null  $authenticationService Replaces the service that authorizes requests, and
     *                                                                    with it the authentication option
     * @param AuthorizationServiceInterface|null   $authorizationService  Replaces the service behind checks, expansions and
     *                                                                    the listing of objects and users
     * @param HttpServiceInterface|null            $httpService           Replaces the service that sends requests, and with
     *                                                                    it the authentication, retry strategy,
     *                                                                    authentication service and every option whose name
     *                                                                    starts with http; the URL is still validated, but
     *                                                                    your service decides where requests go
     * @param SchemaValidatorInterface|null        $schemaValidator       Replaces the validator that reads stores, models,
     *                                                                    tuples, assertions and AuthZEN answers from
     *                                                                    responses, and models from dsl(); checks, expansions
     *                                                                    and the listing of objects and users use one of
     *                                                                    their own
     * @param StoreRepositoryInterface|null        $storeRepository       Replaces the repository the default store service
     *                                                                    reads and writes stores with
     * @param StoreServiceInterface|null           $storeService          Replaces the service behind the store calls, and
     *                                                                    with it the store repository
     * @param TelemetryEventListenerInterface|null $telemetryListener     Replaces the listener that turns the client's events
     *                                                                    into telemetry; the default one records them with
     *                                                                    the telemetry provider
     * @param TelemetryServiceInterface|null       $telemetryService      Replaces the service that records each call as an
     *                                                                    operation and dispatches its events
     * @param TupleFilterServiceInterface|null     $tupleFilterService    Replaces the filter that drops duplicate writes and
     *                                                                    deletes before they are sent
     * @param TupleRepositoryInterface|null        $tupleRepository       Replaces the repository that reads and writes
     *                                                                    tuples, and with it the tuple filter service
     * @param int                                  $httpMaxResponseBytes  Largest response body to read, in bytes (for
     *                                                                    example 4_194_304); a larger body fails the
     *                                                                    call (default 16 MiB). A value below 1 is
     *                                                                    treated as 1. Operations whose answers are
     *                                                                    always small (check(), writeTuples(),
     *                                                                    writeAssertions(), createStore(), getStore(),
     *                                                                    deleteStore(), createAuthorizationModel() and
     *                                                                    a single AuthZEN evaluation) read at most
     *                                                                    1 MiB, or this limit when it is lower. A
     *                                                                    streamed list of objects is
     *                                                                    read line by line instead, each line up to
     *                                                                    1 MiB.
     * @param float|null                           $httpMaxRetryAfterWait The most seconds one request may spend waiting
     *                                                                    on Retry-After or backoff before resending a
     *                                                                    refused response (429, or 408, 422, 502, 503
     *                                                                    or 504 for one that is safe to repeat), for
     *                                                                    example 2.0. A wait that would go past it ends
     *                                                                    retrying and returns the refused response's
     *                                                                    failure. An API request and the token requests
     *                                                                    made for it share the limit; each further API
     *                                                                    request of an SDK call has its own. The default
     *                                                                    is 90 seconds. Null sets no limit beyond
     *                                                                    httpMaxRetries and the 30-second cap on each
     *                                                                    wait; 0 turns off response retries.
     *
     * @throws ConfigurationException   If the URL is empty, is not an http or https URL with a host, or it carries
     *                                  user info, a query, a fragment, whitespace or a control character
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @see https://openfga.dev/docs/getting-started/setup-sdk-client Client configuration guide
     */
    public function __construct(
        #[SensitiveParameter]
        private readonly string $url,
        private readonly ?AuthenticationInterface $authentication = null,
        private readonly Language $language = Language::English,
        private readonly ?int $httpMaxRetries = 3,
        #[SensitiveParameter]
        ?HttpClientInterface $httpClient = null,
        private readonly ?ResponseFactoryInterface $httpResponseFactory = null,
        private readonly ?StreamFactoryInterface $httpStreamFactory = null,
        private readonly ?RequestFactoryInterface $httpRequestFactory = null,
        private readonly ?TelemetryInterface $telemetry = null,
        private readonly ?RetryStrategyInterface $retryStrategy = null,
        private readonly ?EventDispatcherInterface $eventDispatcher = null,
        private ?AuthenticationServiceInterface $authenticationService = null,
        private ?AuthorizationServiceInterface $authorizationService = null,
        private ?HttpServiceInterface $httpService = null,
        private ?SchemaValidatorInterface $schemaValidator = null,
        private ?StoreRepositoryInterface $storeRepository = null,
        private ?StoreServiceInterface $storeService = null,
        private ?TelemetryEventListenerInterface $telemetryListener = null,
        private ?TelemetryServiceInterface $telemetryService = null,
        private ?TupleFilterServiceInterface $tupleFilterService = null,
        private ?TupleRepositoryInterface $tupleRepository = null,
        private readonly int $httpMaxResponseBytes = 16_777_216,
        private readonly ?float $httpMaxRetryAfterWait = 90.0,
    ) {
        if ('' === $url) {
            throw ConfigurationError::InvalidUrl->exception(context: ['message' => Translator::trans(Messages::CLIENT_URL_REQUIRED)]);
        }

        if (! self::isValidUrl($url)) {
            throw ConfigurationError::InvalidUrl->exception(context: ['url' => HttpUrl::shown($url)]);
        }

        $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
    }

    /**
     * Show the client's settings, not the objects it holds, when it is dumped.
     *
     * print_r() and var_dump() call this, also when they print an exception trace that holds the client. A dump
     * shows the URL, the language, httpMaxRetries, httpMaxRetryAfterWait, httpMaxResponseBytes, and the type of the
     * authentication, HTTP client, retry strategy, and telemetry provider you supplied, or null for one you did not.
     * An anonymous class shows as its fully qualified parent class or first interface followed by @anonymous, for
     * example OpenFGA\Observability\TelemetryInterface@anonymous. Everything else the client holds is left out,
     * including the PSR-17 factories, the event dispatcher, and any service or repository you passed in, so nothing
     * your HTTP client keeps, such as the requests it recorded, appears. httpMaxRetries, httpMaxRetryAfterWait, and
     * httpMaxResponseBytes are shown as given to the constructor, not as clamped for use; a null httpMaxRetries means
     * the default of 3 applies.
     * var_export(), an (array) cast, and the dump() and dd() functions of symfony/var-dumper read the object's
     * properties directly, and dump() adds this array on top. They see the settings, the services and
     * collaborators the client holds, and a SensitiveParameterValue in place of the HTTP client you supplied, so
     * neither that client nor the requests it kept appear. The SDK's request manager hides the HTTP client the same
     * way, and the SDK's authentication strategies hide their credentials; an authentication object of your own is
     * shown as it presents itself. serialize() of a client always throws.
     *
     * @throws LogicException If the held HTTP client is not a PSR-18 client
     *
     * @return array{
     *     url: string,
     *     language: string,
     *     httpMaxRetries: int|null,
     *     httpMaxRetryAfterWait: float|null,
     *     httpMaxResponseBytes: int,
     *     authentication: string|null,
     *     httpClient: string|null,
     *     retryStrategy: string|null,
     *     telemetry: string|null,
     * } The settings (for example 'httpMaxRetries' => 3) and collaborator types, or null for one not given
     */
    public function __debugInfo(): array
    {
        return [
            'url' => $this->url,
            'language' => $this->language->value,
            'httpMaxRetries' => $this->httpMaxRetries,
            'httpMaxRetryAfterWait' => $this->httpMaxRetryAfterWait,
            'httpMaxResponseBytes' => $this->httpMaxResponseBytes,
            'authentication' => null === $this->authentication ? null : get_debug_type($this->authentication),
            'httpClient' => null === $this->httpClient ? null : get_debug_type($this->httpClient()),
            'retryStrategy' => null === $this->retryStrategy ? null : get_debug_type($this->retryStrategy),
            'telemetry' => null === $this->telemetry ? null : get_debug_type($this->telemetry),
        ];
    }

    /**
     * Refuse to serialize the client, whatever it holds.
     *
     * A serialized client would carry its credentials in plain text into a queue, a cache or a
     * session. Pass your configuration around instead, and build the client where it is used, for
     * example inside the queued job.
     *
     * @throws LogicException Always
     *
     * @return never Nothing is written
     */
    public function __serialize(): never
    {
        throw new LogicException(self::SERIALIZATION_ERROR);
    }

    /**
     * Refuse to restore a client from a serialized payload, whatever the payload holds.
     *
     * @param array<mixed> $data The serialized fields, which are not read
     *
     * @throws LogicException Always
     *
     * @return never No client is restored
     */
    public function __unserialize(#[SensitiveParameter] array $data): never
    {
        throw new LogicException(self::SERIALIZATION_ERROR);
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function authZen(): AuthZenInterface
    {
        return new AuthZen(
            getHttpService: $this->getHttpService(...),
            getSchemaValidator: $this->getSchemaValidator(...),
            runCall: $this->runCall(...),
        );
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function batchCheck(
        StoreInterface | string $store,
        AuthorizationModelInterface | string | null $model,
        BatchCheckItemsInterface $checks,
        ?Consistency $consistency = null,
    ): FailureInterface | SuccessInterface {
        return $this->runCall('batchCheck', $store, $model, function () use ($store, $model, $checks, $consistency) {
            $authorizationService = $this->getAuthorizationService();

            return $authorizationService->batchCheck(
                store: $store,
                model: $model,
                checks: $checks,
                consistency: $consistency,
            );
        });
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function check(
        StoreInterface | string $store,
        AuthorizationModelInterface | string | null $model,
        TupleKeyInterface $tuple,
        ?bool $trace = null,
        ?object $context = null,
        ?TupleKeysInterface $contextualTuples = null,
        ?Consistency $consistency = null,
    ): FailureInterface | SuccessInterface {
        return $this->runCall('check', $store, $model, function () use (
            $store,
            $model,
            $tuple,
            $trace,
            $context,
            $contextualTuples,
            $consistency,
        ) {
            $authorizationService = $this->getAuthorizationService();

            return $authorizationService->check(
                store: $store,
                model: $model,
                tupleKey: $tuple,
                trace: $trace,
                context: $context,
                contextualTuples: $contextualTuples,
                consistency: $consistency,
            );
        });
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function createAuthorizationModel(
        StoreInterface | string $store,
        TypeDefinitionsInterface $typeDefinitions,
        ?ConditionsInterface $conditions = null,
        SchemaVersion $schemaVersion = SchemaVersion::V1_1,
    ): FailureInterface | SuccessInterface {
        return $this->withModelService(
            'createAuthorizationModel',
            $store,
            null,
            static fn (ModelServiceInterface $service): FailureInterface | SuccessInterface => $service
                ->createModel(
                    typeDefinitions: $typeDefinitions,
                    conditions: $conditions,
                    schemaVersion: $schemaVersion,
                ),
        );
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function createStore(
        string $name,
    ): FailureInterface | SuccessInterface {
        return $this->runCall('createStore', '', null, function () use ($name) {
            $storeService = $this->getStoreService();

            return $storeService->createStore(
                name: $name,
            );
        });
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function deleteStore(
        StoreInterface | string $store,
    ): FailureInterface | SuccessInterface {
        return $this->runCall('deleteStore', $store, null, function () use ($store) {
            $storeService = $this->getStoreService();
            $storeId = self::getStoreId($store);

            return $storeService->deleteStore(
                storeId: $storeId,
            );
        });
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function dsl(string $dsl): FailureInterface | SuccessInterface
    {
        return $this->inClientLanguage(function () use ($dsl) {
            try {
                $validator = $this->getSchemaValidator();

                return new Success(value: Transformer::fromDsl(
                    dsl: $dsl,
                    validator: $validator,
                ));
            } catch (Throwable $throwable) {
                return new Failure(error: $throwable);
            }
        });
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function executeAssertions(
        StoreInterface | string $store,
        AuthorizationModelInterface | string $model,
        ?AssertionsInterface $assertions = null,
    ): FailureInterface | SuccessInterface {
        return $this->withAssertionService(
            'executeAssertions',
            $store,
            $model,
            static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
                ->executeAssertions(
                    authorizationModelId: self::getModelId($model),
                    assertions: $assertions,
                ),
        );
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function expand(
        StoreInterface | string $store,
        TupleKeyInterface $tuple,
        AuthorizationModelInterface | string | null $model = null,
        ?TupleKeysInterface $contextualTuples = null,
        ?Consistency $consistency = null,
    ): FailureInterface | SuccessInterface {
        return $this->runCall('expand', $store, $model, function () use (
            $store,
            $tuple,
            $model,
            $contextualTuples,
            $consistency,
        ) {
            $authorizationService = $this->getAuthorizationService();

            return $authorizationService->expand(
                store: $store,
                tupleKey: $tuple,
                model: $model,
                contextualTuples: $contextualTuples,
                consistency: $consistency,
            );
        });
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function getAssertionStatistics(
        StoreInterface | string $store,
        AuthorizationModelInterface | string $model,
    ): FailureInterface | SuccessInterface {
        return $this->withAssertionService(
            'getAssertionStatistics',
            $store,
            $model,
            static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
                ->getAssertionStatistics(
                    store: $store,
                    authorizationModelId: self::getModelId($model),
                ),
        );
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function getAuthorizationModel(
        StoreInterface | string $store,
        AuthorizationModelInterface | string $model,
    ): FailureInterface | SuccessInterface {
        return $this->withModelService(
            'getAuthorizationModel',
            $store,
            $model,
            static fn (ModelServiceInterface $service): FailureInterface | SuccessInterface => $service
                ->findModel(
                    modelId: self::getModelId($model),
                ),
        );
    }

    /**
     * Get the configured language for i18n translations.
     *
     * @return string The configured language code
     */
    public function getLanguage(): string
    {
        return $this->language->locale();
    }

    /**
     * Get the configured language enum for type-safe access.
     *
     * Returns the Language enum representing the currently configured
     * language, providing access to language metadata and type-safe operations.
     *
     * @return Language The configured language enum
     */
    public function getLanguageEnum(): Language
    {
        return $this->language;
    }

    /**
     * @inheritDoc
     *
     * @throws LogicException If HTTP service is not available
     */
    #[Override]
    public function getLastRequest(): ?HttpRequestInterface
    {
        $request = $this->getHttpService()->getLastRequest();

        return $request === $this->requestBeforeCall() ? null : $request;
    }

    /**
     * @inheritDoc
     *
     * @throws LogicException If HTTP service is not available
     */
    #[Override]
    public function getLastResponse(): ?HttpResponseInterface
    {
        if (null === $this->getLastRequest()) {
            return null;
        }

        return $this->getHttpService()->getLastResponse();
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function getStore(
        StoreInterface | string $store,
    ): FailureInterface | SuccessInterface {
        return $this->runCall('getStore', $store, null, function () use ($store) {
            $storeService = $this->getStoreService();
            $storeId = self::getStoreId($store);

            return $storeService->findStore(
                storeId: $storeId,
            );
        });
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function getTupleStatistics(
        StoreInterface | string $store,
        ?int $maxItems = null,
    ): FailureInterface | SuccessInterface {
        return $this->runCall('getTupleStatistics', $store, null, function () use ($store, $maxItems) {
            $tupleService = $this->getTupleService();

            return $tupleService->getStatistics(
                store: $store,
                maxItems: $maxItems,
            );
        });
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function listAuthorizationModels(
        StoreInterface | string $store,
        ?string $continuationToken = null,
        ?int $pageSize = null,
    ): FailureInterface | SuccessInterface {
        return $this->withModelService(
            'listAuthorizationModels',
            $store,
            null,
            static fn (ModelServiceInterface $service): FailureInterface | SuccessInterface => $service
                ->listModels(
                    continuationToken: $continuationToken,
                    pageSize: $pageSize,
                ),
        );
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function listObjects(
        StoreInterface | string $store,
        AuthorizationModelInterface | string | null $model,
        string $type,
        string $relation,
        string $user,
        ?object $context = null,
        ?TupleKeysInterface $contextualTuples = null,
        ?Consistency $consistency = null,
    ): FailureInterface | SuccessInterface {
        return $this->runCall('listObjects', $store, $model, function () use (
            $store,
            $model,
            $type,
            $relation,
            $user,
            $context,
            $contextualTuples,
            $consistency,
        ) {
            $authorizationService = $this->getAuthorizationService();

            return $authorizationService->listObjects(
                store: $store,
                model: $model,
                type: $type,
                relation: $relation,
                user: $user,
                context: $context,
                contextualTuples: $contextualTuples,
                consistency: $consistency,
            );
        });
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function listStores(
        ?string $continuationToken = null,
        ?int $pageSize = null,
        ?string $name = null,
    ): FailureInterface | SuccessInterface {
        return $this->runCall('listStores', '', null, function () use ($continuationToken, $pageSize, $name) {
            $storeService = $this->getStoreService();

            // Always use the pagination-aware method that returns ListStoresResponse
            return $storeService->listStores(
                continuationToken: $continuationToken,
                pageSize: $pageSize,
                name: $name,
            );
        });
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function listTupleChanges(
        StoreInterface | string $store,
        ?string $continuationToken = null,
        ?int $pageSize = null,
        ?string $type = null,
        ?DateTimeImmutable $startTime = null,
    ): FailureInterface | SuccessInterface {
        return $this->runCall('listTupleChanges', $store, null, function () use (
            $store,
            $continuationToken,
            $pageSize,
            $type,
            $startTime,
        ) {
            $tupleService = $this->getTupleService();

            return $tupleService->listChanges(
                store: $store,
                type: $type,
                startTime: $startTime,
                continuationToken: $continuationToken,
                pageSize: $pageSize,
            );
        });
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function listUsers(
        StoreInterface | string $store,
        AuthorizationModelInterface | string | null $model,
        string $object,
        string $relation,
        UserTypeFiltersInterface $userFilters,
        ?object $context = null,
        ?TupleKeysInterface $contextualTuples = null,
        ?Consistency $consistency = null,
    ): FailureInterface | SuccessInterface {
        return $this->runCall('listUsers', $store, $model, function () use (
            $store,
            $model,
            $object,
            $relation,
            $userFilters,
            $context,
            $contextualTuples,
            $consistency,
        ) {
            $authorizationService = $this->getAuthorizationService();

            return $authorizationService->listUsers(
                store: $store,
                model: $model,
                object: $object,
                relation: $relation,
                userFilters: $userFilters,
                context: $context,
                contextualTuples: $contextualTuples,
                consistency: $consistency,
            );
        });
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function readAssertions(
        StoreInterface | string $store,
        AuthorizationModelInterface | string $model,
    ): FailureInterface | SuccessInterface {
        return $this->withAssertionService(
            'readAssertions',
            $store,
            $model,
            static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
                ->readAssertions(
                    authorizationModelId: self::getModelId($model),
                ),
        );
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function readTuples(
        StoreInterface | string $store,
        ?TupleKeyInterface $tuple = null,
        ?string $continuationToken = null,
        ?int $pageSize = null,
        ?Consistency $consistency = null,
    ): FailureInterface | SuccessInterface {
        return $this->runCall('readTuples', $store, null, function () use (
            $store,
            $tuple,
            $continuationToken,
            $pageSize,
            $consistency,
        ) {
            $tupleService = $this->getTupleService();

            return $tupleService->read(
                store: $store,
                tupleKey: $tuple,
                continuationToken: $continuationToken,
                pageSize: $pageSize,
                consistency: $consistency,
            );
        });
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable If request processing fails
     */
    #[Override]
    public function streamedListObjects(
        StoreInterface | string $store,
        AuthorizationModelInterface | string | null $model,
        string $type,
        string $relation,
        string $user,
        ?object $context = null,
        ?TupleKeysInterface $contextualTuples = null,
        ?Consistency $consistency = null,
    ): FailureInterface | SuccessInterface {
        return $this->runCall('streamedListObjects', $store, $model, function () use (
            $store,
            $model,
            $type,
            $relation,
            $user,
            $context,
            $contextualTuples,
            $consistency,
        ) {
            $authorizationService = $this->getAuthorizationService();

            return $authorizationService->streamedListObjects(
                store: $store,
                model: $model,
                type: $type,
                relation: $relation,
                user: $user,
                context: $context,
                contextualTuples: $contextualTuples,
                consistency: $consistency,
            );
        });
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function tupleExists(
        StoreInterface | string $store,
        TupleKeyInterface $tuple,
    ): FailureInterface | SuccessInterface {
        return $this->runCall('tupleExists', $store, null, function () use ($store, $tuple) {
            $tupleService = $this->getTupleService();

            return $tupleService->exists(
                store: $store,
                user: $tuple->getUser(),
                relation: $tuple->getRelation(),
                object: $tuple->getObject(),
            );
        });
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function writeAssertions(
        StoreInterface | string $store,
        AuthorizationModelInterface | string $model,
        AssertionsInterface $assertions,
    ): FailureInterface | SuccessInterface {
        return $this->withAssertionService(
            'writeAssertions',
            $store,
            $model,
            static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
                ->writeAssertions(
                    authorizationModelId: self::getModelId($model),
                    assertions: $assertions,
                ),
        );
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable
     */
    #[Override]
    public function writeTuples(
        StoreInterface | string $store,
        AuthorizationModelInterface | string | null $model = null,
        ?TupleKeysInterface $writes = null,
        ?TupleKeysInterface $deletes = null,
        bool $transactional = true,
        int $maxParallelRequests = 1,
        int $maxTuplesPerChunk = 100,
        int $maxRetries = 0,
        float $retryDelaySeconds = 1.0,
        bool $stopOnFirstError = false,
        ?OnDuplicateWrites $onDuplicateWrites = null,
        ?OnMissingDeletes $onMissingDeletes = null,
    ): FailureInterface | SuccessInterface {
        return $this->runCall('writeTuples', $store, $model, function () use (
            $store,
            $model,
            $writes,
            $deletes,
            $transactional,
            $maxParallelRequests,
            $maxTuplesPerChunk,
            $maxRetries,
            $retryDelaySeconds,
            $stopOnFirstError,
            $onDuplicateWrites,
            $onMissingDeletes,
        ) {
            $tupleService = $this->getTupleService();

            return $tupleService->writeBatch(
                store: $store,
                model: $model,
                writes: $writes,
                deletes: $deletes,
                transactional: $transactional,
                maxParallelRequests: $maxParallelRequests,
                maxTuplesPerChunk: $maxTuplesPerChunk,
                maxRetries: $maxRetries,
                retryDelaySeconds: $retryDelaySeconds,
                stopOnFirstError: $stopOnFirstError,
                onDuplicateWrites: $onDuplicateWrites,
                onMissingDeletes: $onMissingDeletes,
            );
        });
    }

    /**
     * Get the authorization model ID from a given authorization model.
     *
     * If an instance of AuthorizationModelInterface is provided, the ID will be
     * retrieved from the object using the getId() method. Otherwise, the value
     * will be used as the authorization model ID.
     *
     * @param  AuthorizationModelInterface|string $model the authorization model to get the ID from
     * @return string                             the authorization model ID
     */
    private static function getModelId(AuthorizationModelInterface | string $model): string
    {
        if ($model instanceof AuthorizationModelInterface) {
            return $model->getId();
        }

        return $model;
    }

    /**
     * Get the store ID from the given store.
     *
     * If the given store is an instance of StoreInterface, the ID will be retrieved
     * from the object using the getId() method. Otherwise, the given value will be
     * used as the store ID.
     *
     * @param  StoreInterface|string $store the store to get the ID from
     * @return string                the store ID
     */
    private static function getStoreId(StoreInterface | string $store): string
    {
        if ($store instanceof StoreInterface) {
            return $store->getId();
        }

        return $store;
    }

    /**
     * Check that a base URL is a plain http or https URL.
     *
     * The URL is valid when HttpUrl accepts it (no whitespace or control character, an http
     * or https scheme and a non-empty host) and it carries no user info, query string or fragment.
     *
     * @param  string $url The configured base URL (for example 'https://api.fga.example/fga')
     * @return bool   True when the client can use the URL as its base
     */
    private static function isValidUrl(#[SensitiveParameter] string $url): bool
    {
        $parts = HttpUrl::parse($url);

        return null !== $parts
            && ! isset($parts['user'])
            && ! isset($parts['pass'])
            && ! isset($parts['query'])
            && ! isset($parts['fragment']);
    }

    /**
     * Create authentication service.
     *
     * @throws LogicException If required services are not available
     */
    private function createAuthenticationService(): AuthenticationServiceInterface
    {
        $telemetryService = $this->getTelemetryService();

        return new AuthenticationService(
            $this->authentication,
            $telemetryService,
        );
    }

    /**
     * Create authorization service.
     *
     * @throws LogicException If required services are not available
     */
    private function createAuthorizationService(): AuthorizationService
    {
        $httpService = $this->getHttpService();

        return new AuthorizationService($httpService);
    }

    /**
     * Create HTTP service.
     *
     * @throws LogicException If required services are not available
     */
    private function createHttpService(): HttpService
    {
        $eventDispatcher = $this->getEventDispatcher();
        $authenticationService = $this->getAuthenticationService();

        $requestManager = new RequestManager(
            url: $this->url,
            maxRetries: max(0, min($this->httpMaxRetries ?? 3, 15)),
            authorizationHeader: null, // Authorization header will be resolved dynamically via authenticationService
            httpClient: $this->httpClient(),
            httpResponseFactory: $this->httpResponseFactory,
            httpStreamFactory: $this->httpStreamFactory,
            httpRequestFactory: $this->httpRequestFactory,
            telemetry: $this->telemetry,
            retryStrategy: $this->retryStrategy,
            authenticationService: $authenticationService,
            maxRetryAfterWait: $this->httpMaxRetryAfterWait,
        );

        return new HttpService(
            requestManager: $requestManager,
            eventDispatcher: $eventDispatcher,
            maxResponseBytes: max(1, $this->httpMaxResponseBytes),
        );
    }

    /**
     * Create store repository.
     *
     * @throws ClientThrowable
     * @throws LogicException      If required services are not available
     * @throws ReflectionException
     */
    private function createStoreRepository(): HttpStoreRepository
    {
        $httpService = $this->getHttpService();
        $validator = $this->getSchemaValidator();

        return new HttpStoreRepository($httpService, $validator);
    }

    /**
     * Create store service.
     *
     * @throws LogicException If required services are not available
     */
    private function createStoreService(): StoreService
    {
        $storeRepository = $this->getStoreRepository();

        return new StoreService($storeRepository);
    }

    /**
     * Create the telemetry service.
     *
     * The service dispatches operation events through the client's event dispatcher, so the
     * client's telemetry listener hears them. Nothing is registered on the dispatcher you pass.
     *
     * @throws LogicException If required services are not available
     */
    private function createTelemetryService(): TelemetryServiceInterface
    {
        return new EventAwareTelemetryService(
            $this->telemetry,
            $this->getEventDispatcher(),
        );
    }

    /**
     * Create tuple repository.
     *
     * @throws ClientThrowable
     * @throws LogicException      If required services are not available
     * @throws ReflectionException
     */
    private function createTupleRepository(): HttpTupleRepository
    {
        $httpService = $this->getHttpService();
        $tupleFilterService = $this->getTupleFilterService();
        $validator = $this->getSchemaValidator();

        return new HttpTupleRepository($httpService, $tupleFilterService, $validator);
    }

    /**
     * Build an assertion service for the specified store.
     *
     * @param StoreInterface|string $store The store to build the service for
     *
     * @throws ClientThrowable
     * @throws LogicException      If the service is not available
     * @throws ReflectionException
     */
    private function getAssertionServiceForStore(StoreInterface | string $store): AssertionService
    {
        return new AssertionService(
            assertionRepository: new HttpAssertionRepository(
                httpService: $this->getHttpService(),
                validator: $this->getSchemaValidator(),
                storeId: self::getStoreId($store),
            ),
            language: $this->language,
            authorizationService: $this->getAuthorizationService(),
            storeId: self::getStoreId($store),
            modelRepository: $this->getModelRepositoryForStore($store),
        );
    }

    /**
     * Get the authentication service instance.
     *
     * @throws LogicException If required services are not available
     */
    private function getAuthenticationService(): AuthenticationServiceInterface
    {
        return $this->authenticationService ??= $this->createAuthenticationService();
    }

    /**
     * Get the authorization service instance.
     *
     * @throws LogicException If the service is not available
     */
    private function getAuthorizationService(): AuthorizationServiceInterface
    {
        return $this->authorizationService ??= $this->createAuthorizationService();
    }

    /**
     * Get the event dispatcher the client dispatches its own events through.
     *
     * It hands each of the client's HTTP and operation events to the client's telemetry
     * listener, then to the dispatcher you passed (or a new one). The client's telemetry
     * listener therefore hears this client's events only, and nothing is added to your
     * dispatcher, so clients that share one dispatcher do not record each other's events.
     */
    private function getEventDispatcher(): EventDispatcherInterface
    {
        return $this->telemetryEventDispatcher ??= new TelemetryEventDispatcher(
            $this->eventDispatcher ?? new EventDispatcher,
            $this->getTelemetryListener(),
        );
    }

    /**
     * Get the HTTP service instance.
     *
     * @throws LogicException If the service is not available
     */
    private function getHttpService(): HttpServiceInterface
    {
        return $this->httpService ??= $this->createHttpService();
    }

    /**
     * Build a model repository for the specified store.
     *
     * @param StoreInterface|string $store The store the repository reads and writes models in
     *
     * @throws ClientThrowable     If repository creation fails
     * @throws LogicException      If the service is not available
     * @throws ReflectionException If repository creation fails
     */
    private function getModelRepositoryForStore(StoreInterface | string $store): HttpModelRepository
    {
        return new HttpModelRepository(
            httpService: $this->getHttpService(),
            validator: $this->getSchemaValidator(),
            storeId: self::getStoreId($store),
        );
    }

    /**
     * Build a model service for the specified store.
     *
     * @param StoreInterface|string $store The store to build the service for
     *
     * @throws ClientThrowable     If repository creation fails
     * @throws LogicException      If the service is not available
     * @throws ReflectionException If repository creation fails
     */
    private function getModelServiceForStore(StoreInterface | string $store): ModelService
    {
        return new ModelService(
            modelRepository: $this->getModelRepositoryForStore($store),
            language: $this->language,
        );
    }

    /**
     * Get the schema validator instance.
     *
     * @throws ClientThrowable
     * @throws InvalidArgumentException
     * @throws ReflectionException
     */
    private function getSchemaValidator(): SchemaValidatorInterface
    {
        if (! $this->schemaValidator instanceof SchemaValidatorInterface) {
            $this->schemaValidator = AuthorizationModelSchemas::register(new SchemaValidator);
        }

        return $this->schemaValidator;
    }

    /**
     * Get the store repository instance.
     *
     * @throws LogicException If required services are not available
     */
    private function getStoreRepository(): StoreRepositoryInterface
    {
        return $this->storeRepository ??= $this->createStoreRepository();
    }

    /**
     * Get the store service instance.
     *
     * @throws LogicException If the service is not available
     */
    private function getStoreService(): StoreServiceInterface
    {
        return $this->storeService ??= $this->createStoreService();
    }

    /**
     * Get the telemetry listener instance.
     */
    private function getTelemetryListener(): TelemetryEventListenerInterface
    {
        return $this->telemetryListener ??= new TelemetryEventListener($this->telemetry);
    }

    /**
     * Get the telemetry service instance.
     *
     * @throws LogicException If required services are not available
     */
    private function getTelemetryService(): TelemetryServiceInterface
    {
        return $this->telemetryService ??= $this->createTelemetryService();
    }

    /**
     * Get the tuple filter service instance.
     */
    private function getTupleFilterService(): TupleFilterServiceInterface
    {
        return $this->tupleFilterService ??= new TupleFilterService;
    }

    /**
     * Get the tuple repository instance.
     *
     * @throws LogicException If required services are not available
     */
    private function getTupleRepository(): TupleRepositoryInterface
    {
        return $this->tupleRepository ??= $this->createTupleRepository();
    }

    /**
     * Get the tuple service instance, which every store shares.
     *
     * @throws LogicException If the service is not available
     */
    private function getTupleService(): TupleService
    {
        return $this->tupleService ??= new TupleService(
            tupleRepository: $this->getTupleRepository(),
            language: $this->language,
        );
    }

    /**
     * Read the PSR-18 client given to the constructor out of its SensitiveParameterValue.
     *
     * @throws LogicException If the held value is not a PSR-18 client
     *
     * @return HttpClientInterface|null The HTTP client you supplied, or null when the client discovers one
     */
    private function httpClient(): ?HttpClientInterface
    {
        return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
    }

    /**
     * Mark where a call of the client begins, and run it in the client's language.
     *
     * It records the request the HTTP service holds as its last, without building the
     * service, so getLastRequest() and getLastResponse() report null until the call sends a
     * request. It then sets the Translator's default locale to the client's configured
     * language, runs the callback, and restores the original default locale, so any
     * translation made during the call uses the client's language.
     *
     * @template T
     *
     * @param callable(): T $callback The work of the call, run with the client's language as the default locale
     *
     * @throws Throwable Any exception thrown by the callback is re-thrown after cleanup
     *
     * @return T The result of the callback
     */
    private function inClientLanguage(callable $callback): mixed
    {
        $requestBeforeCall = $this->httpService?->getLastRequest();
        $this->requestBeforeCall = null === $requestBeforeCall ? null : new SensitiveParameterValue($requestBeforeCall);
        $originalLocale = Translator::getDefaultLocale();

        try {
            $this->language->apply();

            return $callback();
        } finally {
            Translator::setDefaultLocale(locale: $originalLocale);
        }
    }

    /**
     * Read the request the HTTP service held as its last when the most recent call began.
     *
     * @throws LogicException If the held value is not a PSR-7 request
     *
     * @return HttpRequestInterface|null The request, or null when no call has begun or none had been sent before it
     */
    private function requestBeforeCall(): ?HttpRequestInterface
    {
        return null === $this->requestBeforeCall ? null : HeldValue::request($this->requestBeforeCall);
    }

    /**
     * Run one API call of the client as a recorded telemetry operation, in the client's language.
     *
     * Every API method of the client except dsl() runs through here, so this is where a call
     * begins and where it is recorded as an operation: the telemetry service starts the
     * operation before the work and ends it once with the call's outcome, and a streamed
     * result ends its operation when the stream ends. Telemetry never changes the result. The
     * call is marked and run in the client's language as inClientLanguage() describes.
     *
     * @param string                                          $operation The operation name (for example 'check')
     * @param StoreInterface|string                           $store     The store the call targets, or '' for none
     * @param AuthorizationModelInterface|string|null         $model     The model the call targets, if any
     * @param callable(): (FailureInterface|SuccessInterface) $callback  The work of the call
     *
     * @throws Throwable Any exception thrown by the callback is re-thrown after the operation is recorded
     *
     * @return FailureInterface|SuccessInterface The result of the callback
     */
    private function runCall(
        string $operation,
        StoreInterface | string $store,
        AuthorizationModelInterface | string | null $model,
        callable $callback,
    ): FailureInterface | SuccessInterface {
        return $this->inClientLanguage(fn (): FailureInterface | SuccessInterface => OperationRecorder::record(
            $this->getTelemetryService(...),
            $this->telemetry,
            $operation,
            $store,
            $model,
            $callback,
        ));
    }

    /**
     * Run a call on the assertion service for a store as a recorded operation, in the client's language.
     *
     * The service is built for the store inside runCall(). When it cannot be built, for
     * example because the store ID is empty, the call does not run and nothing is sent.
     *
     * @param string                                                                   $operation The operation name
     * @param StoreInterface|string                                                    $store     The store, or its ID
     * @param AuthorizationModelInterface|string                                       $model     The model, or its ID
     * @param callable(AssertionServiceInterface): (FailureInterface|SuccessInterface) $call      The call to make on
     *                                                                                            the service
     *
     * @throws Throwable Anything the call throws, after the language context is restored
     *
     * @return FailureInterface|SuccessInterface The call's result, or a Failure with the ClientThrowable that
     *                                           kept the service from being built
     */
    private function withAssertionService(
        string $operation,
        StoreInterface | string $store,
        AuthorizationModelInterface | string $model,
        callable $call,
    ): FailureInterface | SuccessInterface {
        return $this->runCall(
            $operation,
            $store,
            $model,
            function () use ($store, $call): FailureInterface | SuccessInterface {
                try {
                    $assertionService = $this->getAssertionServiceForStore($store);
                } catch (ClientThrowable $clientThrowable) {
                    return new Failure($clientThrowable);
                }

                return $call($assertionService);
            },
        );
    }

    /**
     * Run a call on the model service for a store as a recorded operation, in the client's language.
     *
     * The service is built for the store inside runCall(). When it cannot be built, for
     * example because the store ID is empty, the call does not run and nothing is sent.
     *
     * @param string                                                               $operation The operation name
     * @param StoreInterface|string                                                $store     The store, or its ID
     * @param AuthorizationModelInterface|string|null                              $model     The model the call
     *                                                                                        targets, if any
     * @param callable(ModelServiceInterface): (FailureInterface|SuccessInterface) $call      The call to make on
     *                                                                                        the service
     *
     * @throws Throwable Anything the call throws, after the language context is restored
     *
     * @return FailureInterface|SuccessInterface The call's result, or a Failure with the ClientThrowable that
     *                                           kept the service from being built
     */
    private function withModelService(
        string $operation,
        StoreInterface | string $store,
        AuthorizationModelInterface | string | null $model,
        callable $call,
    ): FailureInterface | SuccessInterface {
        return $this->runCall(
            $operation,
            $store,
            $model,
            function () use ($store, $call): FailureInterface | SuccessInterface {
                try {
                    $modelService = $this->getModelServiceForStore($store);
                } catch (ClientThrowable $clientThrowable) {
                    return new Failure($clientThrowable);
                }

                return $call($modelService);
            },
        );
    }
}

[evansims/openfga-php](../../README.md) / [src](README.md) / `Client.php`

# `src/Client.php`

**100.0%** of lines covered: 427 of 427.

[View on GitHub](https://github.com/evansims/openfga-php/blob/6b05b0c9bc98adc36c0397a55ae741ee5c1a706e/src/Client.php) at `6b05b0c`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | no change | 100.0% | [#162 feat: add an experimental AuthZEN client](https://github.com/evansims/openfga-php/pull/162) |
| 2026-12-16 | no change | 100.0% | [#159 feat: request parity with OpenFGA v1.23.1](https://github.com/evansims/openfga-php/pull/159) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA;
      6
      7         use DateTimeImmutable;
      8         use InvalidArgumentException;
      9         use LogicException;
     10         use OpenFGA\Authentication\AuthenticationInterface;
     11         use OpenFGA\AuthZen\{AuthZen, AuthZenInterface};
     12         use OpenFGA\Events\{EventDispatcher, EventDispatcherInterface, HttpRequestSentEvent, HttpResponseReceivedEvent, OperationCompletedEvent, OperationStartedEvent};
     13         use OpenFGA\Exceptions\{ClientError, ClientThrowable, ConfigurationError, ConfigurationException};
     14         use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface, TupleKeyInterface};
     15         use OpenFGA\Models\Collections\{AssertionsInterface, BatchCheckItemsInterface, ConditionsInterface, TupleKeysInterface, TypeDefinitionsInterface, UserTypeFiltersInterface};
     16         use OpenFGA\Models\Enums\{Consistency, OnDuplicateWrites, OnMissingDeletes, SchemaVersion};
     17         use OpenFGA\Network\{HeldValue, HttpUrl, RequestManager, RequestRedactor, RetryStrategyInterface};
     18         use OpenFGA\Observability\{TelemetryEventListener, TelemetryEventListenerInterface, TelemetryInterface};
     19         use OpenFGA\Repositories\{HttpAssertionRepository, HttpModelRepository, HttpStoreRepository, HttpTupleRepository, StoreRepositoryInterface, TupleRepositoryInterface};
     20         use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
     21         use OpenFGA\Schemas\{AuthorizationModelSchemas, SchemaValidator, SchemaValidatorInterface};
     22         use OpenFGA\Services\{
     23             AssertionService,
     24             AssertionServiceInterface,
     25             AuthenticationService,
     26             AuthenticationServiceInterface,
     27             AuthorizationService,
     28             AuthorizationServiceInterface,
     29             EventAwareTelemetryService,
     30             HttpService,
     31             HttpServiceInterface,
     32             ModelService,
     33             StoreService,
     34             StoreServiceInterface,
     35             TelemetryServiceInterface,
     36             TupleFilterService,
     37             TupleFilterServiceInterface,
     38             TupleService,
     39         };
     40         use OpenFGA\Translation\Translator;
     41         use Override;
     42         use Psr\Http\Client\ClientInterface as HttpClientInterface;
     43         use Psr\Http\Message\{RequestFactoryInterface, RequestInterface as HttpRequestInterface, ResponseFactoryInterface, ResponseInterface as HttpResponseInterface, StreamFactoryInterface};
     44         use ReflectionException;
     45         use SensitiveParameter;
     46         use SensitiveParameterValue;
     47         use Throwable;
     48
     49         use function ord;
     50
     51         /**
     52          * OpenFGA Client implementation for relationship-based access control operations.
     53          *
     54          * This client provides a complete implementation of the OpenFGA API, supporting
     55          * all core operations including store management, authorization model configuration,
     56          * relationship tuple operations, and authorization checks. The client uses PSR-7,
     57          * PSR-17 and PSR-18 HTTP standards and implements the Result pattern for error handling.
     58          *
     59          * The client supports multiple authentication methods including OAuth 2.0 Client
     60          * Credentials flow and pre-shared key authentication, with automatic token management
     61          * and retry capabilities for reliable operation.
     62          *
     63          * @see ClientInterface For the complete API specification
     64          * @see https://openfga.dev/docs/getting-started/setup-sdk-client Setting up the client
     65          */
     66         final class Client implements ClientInterface
     67         {
     68             /**
     69              * The version of the OpenFGA PHP SDK.
     70              */
     71             public const string VERSION = '1.6.1';
     72
     73             /**
     74              * The PSR-18 client given to the constructor, held so that only the HTTP service receives it, or null.
     75              */
     76             private readonly ?SensitiveParameterValue $httpClient;
     77
     78             /**
     79              * The request the HTTP service held as its last when the most recent call began, or null.
     80              *
     81              * An HTTP service of your own may report the request with its real headers, so it is
     82              * held where dumps cannot read it.
     83              */
     84             private ?SensitiveParameterValue $requestBeforeCall = null;
     85
     86             /**
     87              * The tuple service, created on first use and shared by every store.
     88              */
     89             private ?TupleService $tupleService = null;
     90
     91             /**
     92              * Create a new OpenFGA client instance.
     93              *
     94              * This constructor supports comprehensive dependency injection for advanced use cases
     95              * while maintaining simple configuration for typical usage. All service dependencies
     96              * are optional and will be automatically created with sensible defaults if not provided.
     97              *
     98              * @param string                               $url                   The OpenFGA API URL to connect to
     99              * @param AuthenticationInterface|null         $authentication        The authentication strategy to use for API requests
    100              * @param Language                             $language              The language for i18n translations; defaults to English
    101              * @param int<0, max>|null                     $httpMaxRetries        Number of times one request may be sent again
    102              *                                                                    before giving up, from 0 to 15; defaults to 3
    103              *                                                                    (even when null is passed), and 0 turns every
    104              *                                                                    retry off. A request refused with 429 is sent
    105              *                                                                    again, and one that is safe to repeat, such
    106              *                                                                    as a check or a listing, also after 408, 422,
    107              *                                                                    502, 503 or 504 and after a transport error.
    108              *                                                                    Transport and response retries share this
    109              *                                                                    budget. Each response retry waits as long as
    110              *                                                                    a readable Retry-After asks, or else as the
    111              *                                                                    retry strategy's getRetryDelay() says, up to
    112              *                                                                    30 seconds. createStore(),
    113              *                                                                    createAuthorizationModel() and a transactional
    114              *                                                                    writeTuples() are sent again only after a 429,
    115              *                                                                    because the server may already have applied
    116              *                                                                    them. A non-transactional writeTuples() sends
    117              *                                                                    each chunk once here and retries it itself
    118              *                                                                    after a 409, 429 or 5xx, up to its own
    119              *                                                                    maxRetries.
    120              * @param HttpClientInterface|null             $httpClient            Optional PSR-18 HTTP client to use for requests; will use autodiscovery and use the first available if not specified
    121              * @param ResponseFactoryInterface|null        $httpResponseFactory   Optional PSR-17 HTTP response factory to use for requests; will use autodiscovery and use the first available if not specified
    122              * @param StreamFactoryInterface|null          $httpStreamFactory     Optional PSR-17 HTTP stream factory to use for requests; will use autodiscovery and use the first available if not specified
    123              * @param RequestFactoryInterface|null         $httpRequestFactory    Optional PSR-17 HTTP request factory to use for requests; will use autodiscovery and use the first available if not specified
    124              * @param TelemetryInterface|null              $telemetry             Optional telemetry provider for observability; pass null to disable telemetry
    125              * @param RetryStrategyInterface|null          $retryStrategy         Optional retry strategy for handling failed requests; defaults to exponential backoff
    126              * @param EventDispatcherInterface|null        $eventDispatcher       Optional event dispatcher for handling client events; defaults to a new EventDispatcher instance
    127              * @param AuthenticationServiceInterface|null  $authenticationService Optional authentication service instance; will be created automatically if not provided
    128              * @param AuthorizationServiceInterface|null   $authorizationService  Optional authorization service instance; will be created automatically if not provided
    129              * @param HttpServiceInterface|null            $httpService           Optional HTTP service instance; will be created automatically if not provided
    130              * @param SchemaValidatorInterface|null        $schemaValidator       Optional schema validator instance; will be created automatically if not provided
    131              * @param StoreRepositoryInterface|null        $storeRepository       Optional store repository instance; will be created automatically if not provided
    132              * @param StoreServiceInterface|null           $storeService          Optional store service instance; will be created automatically if not provided
    133              * @param TelemetryEventListenerInterface|null $telemetryListener     Optional telemetry event listener instance; will be created automatically if not provided
    134              * @param TelemetryServiceInterface|null       $telemetryService      Optional telemetry service instance; will be created automatically if not provided
    135              * @param TupleFilterServiceInterface|null     $tupleFilterService    Optional tuple filter service instance; will be created automatically if not provided
    136              * @param TupleRepositoryInterface|null        $tupleRepository       Optional tuple repository instance; will be created automatically if not provided
    137              * @param int                                  $httpMaxResponseBytes  Largest response body to read, in bytes (for
    138              *                                                                    example 4_194_304); a larger body fails the
    139              *                                                                    call (default 16 MiB). A value below 1 is
    140              *                                                                    treated as 1. A streamed list of objects is
    141              *                                                                    read line by line instead, each line up to
    142              *                                                                    1 MiB.
    143              *
    144              * @throws ConfigurationException   If the URL is not an http or https URL with a host, or it carries user info,
    145              *                                  a query, a fragment, whitespace or a control character
    146              * @throws InvalidArgumentException If the URL or language parameter is empty
    147              * @throws ReflectionException      If exception location capture fails
    148              *
    149              * @see https://openfga.dev/docs/getting-started/setup-sdk-client Client configuration guide
    150              */
    151             public function __construct(
    152                 #[SensitiveParameter]
    153                 private readonly string $url,
    154                 private readonly ?AuthenticationInterface $authentication = null,
    155                 private readonly Language $language = Language::English,
    156                 private readonly ?int $httpMaxRetries = 3,
    157                 #[SensitiveParameter]
    158                 ?HttpClientInterface $httpClient = null,
    159                 private readonly ?ResponseFactoryInterface $httpResponseFactory = null,
    160                 private readonly ?StreamFactoryInterface $httpStreamFactory = null,
    161                 private readonly ?RequestFactoryInterface $httpRequestFactory = null,
    162                 private readonly ?TelemetryInterface $telemetry = null,
    163                 private readonly ?RetryStrategyInterface $retryStrategy = null,
    164                 private ?EventDispatcherInterface $eventDispatcher = null,
    165                 private ?AuthenticationServiceInterface $authenticationService = null,
    166                 private ?AuthorizationServiceInterface $authorizationService = null,
    167                 private ?HttpServiceInterface $httpService = null,
    168                 private ?SchemaValidatorInterface $schemaValidator = null,
    169                 private ?StoreRepositoryInterface $storeRepository = null,
    170                 private ?StoreServiceInterface $storeService = null,
    171                 private ?TelemetryEventListenerInterface $telemetryListener = null,
    172                 private ?TelemetryServiceInterface $telemetryService = null,
    173                 private ?TupleFilterServiceInterface $tupleFilterService = null,
    174                 private ?TupleRepositoryInterface $tupleRepository = null,
    175                 private readonly int $httpMaxResponseBytes = 16_777_216,
    176             ) {
+   177   522x          if ('' === $url) {
+   178     1x              throw new InvalidArgumentException('URL is required and cannot be empty');
    179                 }
    180
+   181   521x          if (! self::isValidUrl($url)) {
+   182    32x              throw ConfigurationError::InvalidUrl->exception(context: ['url' => self::shownUrl($url)]);
    183                 }
    184
+   185   489x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
    186             }
    187
    188             /**
    189              * Show the client's settings, not the objects it holds, when it is dumped.
    190              *
    191              * print_r() and var_dump() call this, also when they print an exception trace that holds the client. A dump
    192              * shows the URL, the language, httpMaxRetries, httpMaxResponseBytes, and the type of the authentication, HTTP
    193              * client, retry strategy, and telemetry provider you supplied, or null for one you did not. An anonymous class
    194              * shows as its fully qualified parent class or first interface followed by @anonymous, for example
    195              * OpenFGA\Observability\TelemetryInterface@anonymous. Everything else the client holds is left out, including
    196              * the PSR-17 factories, the event dispatcher, and any service or repository you passed in, so nothing your HTTP
    197              * client keeps, such as the requests it recorded, appears. httpMaxRetries and httpMaxResponseBytes are shown as
    198              * given to the constructor, not as clamped for use; a null httpMaxRetries means the default of 3 applies.
    199              * var_export(), an (array) cast, and the dump() and dd() functions of symfony/var-dumper read the object's
    200              * properties directly, and dump() adds this array on top. They see the settings, the services and
    201              * collaborators the client holds, and a SensitiveParameterValue in place of the HTTP client you supplied, so
    202              * neither that client nor the requests it kept appear. The SDK's request manager hides the HTTP client the same
    203              * way, and the SDK's authentication strategies hide their credentials; an authentication object of your own is
    204              * shown as it presents itself. serialize() of a client that was given an HTTP client throws, because a
    205              * SensitiveParameterValue cannot be serialized.
    206              *
    207              * @throws LogicException If the held HTTP client is not a PSR-18 client
    208              *
    209              * @return array{
    210              *     url: string,
    211              *     language: string,
    212              *     httpMaxRetries: int|null,
    213              *     httpMaxResponseBytes: int,
    214              *     authentication: string|null,
    215              *     httpClient: string|null,
    216              *     retryStrategy: string|null,
    217              *     telemetry: string|null,
    218              * } The settings (for example 'httpMaxRetries' => 3) and collaborator types, or null for one not given
    219              */
    220             public function __debugInfo(): array
    221             {
+   222    46x          return [
+   223    46x              'url' => $this->url,
+   224    46x              'language' => $this->language->value,
+   225    46x              'httpMaxRetries' => $this->httpMaxRetries,
+   226    46x              'httpMaxResponseBytes' => $this->httpMaxResponseBytes,
+   227    46x              'authentication' => null === $this->authentication ? null : get_debug_type($this->authentication),
+   228    46x              'httpClient' => null === $this->httpClient ? null : get_debug_type($this->httpClient()),
+   229    46x              'retryStrategy' => null === $this->retryStrategy ? null : get_debug_type($this->retryStrategy),
+   230    46x              'telemetry' => null === $this->telemetry ? null : get_debug_type($this->telemetry),
+   231    46x          ];
    232             }
    233
    234             /**
    235              * @inheritDoc
    236              *
    237              * @experimental Experimental in OpenFGA; may change in a minor release.
    238              */
    239             #[Override]
    240             public function authZen(): AuthZenInterface
    241             {
+   242    73x          return new AuthZen(
+   243    73x              getHttpService: $this->getHttpService(...),
+   244    73x              getSchemaValidator: $this->getSchemaValidator(...),
+   245    73x              runCall: $this->runCall(...),
+   246    73x          );
    247             }
    248
    249             /**
    250              * @inheritDoc
    251              *
    252              * @throws Throwable
    253              */
    254             #[Override]
    255             public function batchCheck(
    256                 StoreInterface | string $store,
    257                 AuthorizationModelInterface | string | null $model,
    258                 BatchCheckItemsInterface $checks,
    259                 ?Consistency $consistency = null,
    260             ): FailureInterface | SuccessInterface {
+   261     8x          return $this->runCall(function () use ($store, $model, $checks, $consistency) {
+   262     8x              $authorizationService = $this->getAuthorizationService();
    263
+   264     8x              return $authorizationService->batchCheck(
+   265     8x                  store: $store,
+   266     8x                  model: $model,
+   267     8x                  checks: $checks,
+   268     8x                  consistency: $consistency,
+   269     8x              );
+   270     8x          });
    271             }
    272
    273             /**
    274              * @inheritDoc
    275              *
    276              * @throws Throwable
    277              */
    278             #[Override]
    279             public function check(
    280                 StoreInterface | string $store,
    281                 AuthorizationModelInterface | string | null $model,
    282                 TupleKeyInterface $tuple,
    283                 ?bool $trace = null,
    284                 ?object $context = null,
    285                 ?TupleKeysInterface $contextualTuples = null,
    286                 ?Consistency $consistency = null,
    287             ): FailureInterface | SuccessInterface {
+   288     8x          return $this->runCall(function () use (
+   289     8x              $store,
+   290     8x              $model,
+   291     8x              $tuple,
+   292     8x              $trace,
+   293     8x              $context,
+   294     8x              $contextualTuples,
+   295     8x              $consistency,
+   296     8x          ) {
+   297     8x              $authorizationService = $this->getAuthorizationService();
    298
+   299     8x              return $authorizationService->check(
+   300     8x                  store: $store,
+   301     8x                  model: $model,
+   302     8x                  tupleKey: $tuple,
+   303     8x                  trace: $trace,
+   304     8x                  context: $context,
+   305     8x                  contextualTuples: $contextualTuples,
+   306     8x                  consistency: $consistency,
+   307     8x              );
+   308     8x          });
    309             }
    310
    311             /**
    312              * @inheritDoc
    313              *
    314              * @throws Throwable
    315              */
    316             #[Override]
    317             public function createAuthorizationModel(
    318                 StoreInterface | string $store,
    319                 TypeDefinitionsInterface $typeDefinitions,
    320                 ?ConditionsInterface $conditions = null,
    321                 SchemaVersion $schemaVersion = SchemaVersion::V1_1,
    322             ): FailureInterface | SuccessInterface {
+   323     4x          return $this->runCall(function () use ($store, $typeDefinitions, $conditions, $schemaVersion) {
+   324     4x              $modelService = $this->getModelServiceForStore($store);
    325
+   326     4x              return $modelService->createModel(
+   327     4x                  typeDefinitions: $typeDefinitions,
+   328     4x                  conditions: $conditions,
+   329     4x                  schemaVersion: $schemaVersion,
+   330     4x              );
+   331     4x          });
    332             }
    333
    334             /**
    335              * @inheritDoc
    336              *
    337              * @throws Throwable
    338              */
    339             #[Override]
    340             public function createStore(
    341                 string $name,
    342             ): FailureInterface | SuccessInterface {
+   343     5x          return $this->runCall(function () use ($name) {
+   344     5x              $storeService = $this->getStoreService();
    345
+   346     5x              return $storeService->createStore(
+   347     5x                  name: $name,
+   348     5x              );
+   349     5x          });
    350             }
    351
    352             /**
    353              * @inheritDoc
    354              *
    355              * @throws Throwable
    356              */
    357             #[Override]
    358             public function deleteStore(
    359                 StoreInterface | string $store,
    360             ): FailureInterface | SuccessInterface {
+   361     3x          return $this->runCall(function () use ($store) {
+   362     3x              $storeService = $this->getStoreService();
+   363     3x              $storeId = self::getStoreId($store);
    364
+   365     3x              return $storeService->deleteStore(
+   366     3x                  storeId: $storeId,
+   367     3x              );
+   368     3x          });
    369             }
    370
    371             /**
    372              * @inheritDoc
    373              *
    374              * @throws Throwable
    375              */
    376             #[Override]
    377             public function dsl(string $dsl): FailureInterface | SuccessInterface
    378             {
+   379    16x          return $this->runCall(function () use ($dsl) {
    380                     try {
+   381    16x                  $validator = $this->getSchemaValidator();
    382
+   383    16x                  return new Success(value: Transformer::fromDsl(
+   384    16x                      dsl: $dsl,
+   385    16x                      validator: $validator,
+   386    16x                  ));
+   387     6x              } catch (Throwable $throwable) {
+   388     6x                  return new Failure(error: $throwable);
    389                     }
+   390    16x          });
    391             }
    392
    393             /**
    394              * @inheritDoc
    395              *
    396              * @throws Throwable
    397              */
    398             #[Override]
    399             public function executeAssertions(
    400                 StoreInterface | string $store,
    401                 AuthorizationModelInterface | string $model,
    402                 ?AssertionsInterface $assertions = null,
    403             ): FailureInterface | SuccessInterface {
+   404     9x          return $this->withAssertionService(
+   405     9x              $store,
+   406     9x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   407     9x                  ->executeAssertions(
+   408     9x                      authorizationModelId: self::getModelId($model),
+   409     9x                      assertions: $assertions,
+   410     9x                  ),
+   411     9x          );
    412             }
    413
    414             /**
    415              * @inheritDoc
    416              *
    417              * @throws Throwable
    418              */
    419             #[Override]
    420             public function expand(
    421                 StoreInterface | string $store,
    422                 TupleKeyInterface $tuple,
    423                 AuthorizationModelInterface | string | null $model = null,
    424                 ?TupleKeysInterface $contextualTuples = null,
    425                 ?Consistency $consistency = null,
    426             ): FailureInterface | SuccessInterface {
+   427     4x          return $this->runCall(function () use ($store, $tuple, $model, $contextualTuples, $consistency) {
+   428     4x              $authorizationService = $this->getAuthorizationService();
    429
+   430     4x              return $authorizationService->expand(
+   431     4x                  store: $store,
+   432     4x                  tupleKey: $tuple,
+   433     4x                  model: $model,
+   434     4x                  contextualTuples: $contextualTuples,
+   435     4x                  consistency: $consistency,
+   436     4x              );
+   437     4x          });
    438             }
    439
    440             /**
    441              * @inheritDoc
    442              *
    443              * @throws Throwable
    444              */
    445             #[Override]
    446             public function getAssertionStatistics(
    447                 StoreInterface | string $store,
    448                 AuthorizationModelInterface | string $model,
    449             ): FailureInterface | SuccessInterface {
+   450     3x          return $this->withAssertionService(
+   451     3x              $store,
+   452     3x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   453     3x                  ->getAssertionStatistics(
+   454     3x                      store: $store,
+   455     3x                      authorizationModelId: self::getModelId($model),
+   456     3x                  ),
+   457     3x          );
    458             }
    459
    460             /**
    461              * @inheritDoc
    462              *
    463              * @throws Throwable
    464              */
    465             #[Override]
    466             public function getAuthorizationModel(
    467                 StoreInterface | string $store,
    468                 AuthorizationModelInterface | string $model,
    469             ): FailureInterface | SuccessInterface {
+   470     4x          return $this->runCall(function () use ($store, $model) {
+   471     4x              $modelService = $this->getModelServiceForStore($store);
+   472     4x              $modelId = self::getModelId($model);
    473
+   474     4x              return $modelService->findModel(
+   475     4x                  modelId: $modelId,
+   476     4x              );
+   477     4x          });
    478             }
    479
    480             /**
    481              * Get the configured language for i18n translations.
    482              *
    483              * @return string The configured language code
    484              */
    485             public function getLanguage(): string
    486             {
+   487     3x          return $this->language->locale();
    488             }
    489
    490             /**
    491              * Get the configured language enum for type-safe access.
    492              *
    493              * Returns the Language enum representing the currently configured
    494              * language, providing access to language metadata and type-safe operations.
    495              *
    496              * @return Language The configured language enum
    497              */
    498             public function getLanguageEnum(): Language
    499             {
+   500     1x          return $this->language;
    501             }
    502
    503             /**
    504              * @inheritDoc
    505              *
    506              * @throws LogicException If HTTP service is not available
    507              */
    508             #[Override]
    509             public function getLastRequest(): ?HttpRequestInterface
    510             {
+   511    27x          $request = $this->getHttpService()->getLastRequest();
    512
+   513    27x          return $request === $this->requestBeforeCall() ? null : $request;
    514             }
    515
    516             /**
    517              * @inheritDoc
    518              *
    519              * @throws LogicException If HTTP service is not available
    520              */
    521             #[Override]
    522             public function getLastResponse(): ?HttpResponseInterface
    523             {
+   524    16x          if (null === $this->getLastRequest()) {
+   525     6x              return null;
    526                 }
    527
+   528    12x          return $this->getHttpService()->getLastResponse();
    529             }
    530
    531             /**
    532              * @inheritDoc
    533              *
    534              * @throws Throwable
    535              */
    536             #[Override]
    537             public function getStore(
    538                 StoreInterface | string $store,
    539             ): FailureInterface | SuccessInterface {
+   540    14x          return $this->runCall(function () use ($store) {
+   541    14x              $storeService = $this->getStoreService();
+   542    14x              $storeId = self::getStoreId($store);
    543
+   544    14x              return $storeService->findStore(
+   545    14x                  storeId: $storeId,
+   546    14x              );
+   547    14x          });
    548             }
    549
    550             /**
    551              * @inheritDoc
    552              *
    553              * @throws Throwable
    554              */
    555             #[Override]
    556             public function getTupleStatistics(
    557                 StoreInterface | string $store,
    558                 ?int $maxItems = null,
    559             ): FailureInterface | SuccessInterface {
+   560     8x          return $this->runCall(function () use ($store, $maxItems) {
+   561     8x              $tupleService = $this->getTupleService();
    562
+   563     8x              return $tupleService->getStatistics(
+   564     8x                  store: $store,
+   565     8x                  maxItems: $maxItems,
+   566     8x              );
+   567     8x          });
    568             }
    569
    570             /**
    571              * @inheritDoc
    572              *
    573              * @throws Throwable
    574              */
    575             #[Override]
    576             public function listAuthorizationModels(
    577                 StoreInterface | string $store,
    578                 ?string $continuationToken = null,
    579                 ?int $pageSize = null,
    580             ): FailureInterface | SuccessInterface {
+   581    13x          return $this->runCall(function () use ($store, $continuationToken, $pageSize) {
+   582    13x              if (null !== $pageSize && 0 >= $pageSize) {
+   583     1x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_PAGE_SIZE_INVALID, ['className' => 'Client::listAuthorizationModels'])]);
    584                     }
    585
+   586    13x              $modelService = $this->getModelServiceForStore($store);
    587
+   588    13x              return $modelService->listAllModels(
+   589    13x                  continuationToken: $continuationToken,
+   590    13x                  pageSize: $pageSize,
+   591    13x              );
+   592    13x          });
    593             }
    594
    595             /**
    596              * @inheritDoc
    597              *
    598              * @throws Throwable
    599              */
    600             #[Override]
    601             public function listObjects(
    602                 StoreInterface | string $store,
    603                 AuthorizationModelInterface | string | null $model,
    604                 string $type,
    605                 string $relation,
    606                 string $user,
    607                 ?object $context = null,
    608                 ?TupleKeysInterface $contextualTuples = null,
    609                 ?Consistency $consistency = null,
    610             ): FailureInterface | SuccessInterface {
+   611     4x          return $this->runCall(function () use (
+   612     4x              $store,
+   613     4x              $model,
+   614     4x              $type,
+   615     4x              $relation,
+   616     4x              $user,
+   617     4x              $context,
+   618     4x              $contextualTuples,
+   619     4x              $consistency,
+   620     4x          ) {
+   621     4x              $authorizationService = $this->getAuthorizationService();
    622
+   623     4x              return $authorizationService->listObjects(
+   624     4x                  store: $store,
+   625     4x                  model: $model,
+   626     4x                  type: $type,
+   627     4x                  relation: $relation,
+   628     4x                  user: $user,
+   629     4x                  context: $context,
+   630     4x                  contextualTuples: $contextualTuples,
+   631     4x                  consistency: $consistency,
+   632     4x              );
+   633     4x          });
    634             }
    635
    636             /**
    637              * @inheritDoc
    638              *
    639              * @throws Throwable
    640              */
    641             #[Override]
    642             public function listStores(
    643                 ?string $continuationToken = null,
    644                 ?int $pageSize = null,
    645                 ?string $name = null,
    646             ): FailureInterface | SuccessInterface {
+   647   170x          return $this->runCall(function () use ($continuationToken, $pageSize, $name) {
+   648   170x              $storeService = $this->getStoreService();
    649
    650                     // Always use the pagination-aware method that returns ListStoresResponse
+   651   170x              return $storeService->listStores(
+   652   170x                  continuationToken: $continuationToken,
+   653   170x                  pageSize: $pageSize,
+   654   170x                  name: $name,
+   655   170x              );
+   656   170x          });
    657             }
    658
    659             /**
    660              * @inheritDoc
    661              *
    662              * @throws Throwable
    663              */
    664             #[Override]
    665             public function listTupleChanges(
    666                 StoreInterface | string $store,
    667                 ?string $continuationToken = null,
    668                 ?int $pageSize = null,
    669                 ?string $type = null,
    670                 ?DateTimeImmutable $startTime = null,
    671             ): FailureInterface | SuccessInterface {
+   672    12x          return $this->runCall(function () use ($store, $continuationToken, $pageSize, $type, $startTime) {
+   673    12x              $tupleService = $this->getTupleService();
    674
+   675    12x              return $tupleService->listChanges(
+   676    12x                  store: $store,
+   677    12x                  type: $type,
+   678    12x                  startTime: $startTime,
+   679    12x                  continuationToken: $continuationToken,
+   680    12x                  pageSize: $pageSize,
+   681    12x              );
+   682    12x          });
    683             }
    684
    685             /**
    686              * @inheritDoc
    687              *
    688              * @throws Throwable
    689              */
    690             #[Override]
    691             public function listUsers(
    692                 StoreInterface | string $store,
    693                 AuthorizationModelInterface | string | null $model,
    694                 string $object,
    695                 string $relation,
    696                 UserTypeFiltersInterface $userFilters,
    697                 ?object $context = null,
    698                 ?TupleKeysInterface $contextualTuples = null,
    699                 ?Consistency $consistency = null,
    700             ): FailureInterface | SuccessInterface {
+   701     5x          return $this->runCall(function () use (
+   702     5x              $store,
+   703     5x              $model,
+   704     5x              $object,
+   705     5x              $relation,
+   706     5x              $userFilters,
+   707     5x              $context,
+   708     5x              $contextualTuples,
+   709     5x              $consistency,
+   710     5x          ) {
+   711     5x              $authorizationService = $this->getAuthorizationService();
    712
+   713     5x              return $authorizationService->listUsers(
+   714     5x                  store: $store,
+   715     5x                  model: $model,
+   716     5x                  object: $object,
+   717     5x                  relation: $relation,
+   718     5x                  userFilters: $userFilters,
+   719     5x                  context: $context,
+   720     5x                  contextualTuples: $contextualTuples,
+   721     5x                  consistency: $consistency,
+   722     5x              );
+   723     5x          });
    724             }
    725
    726             /**
    727              * @inheritDoc
    728              *
    729              * @throws Throwable
    730              */
    731             #[Override]
    732             public function readAssertions(
    733                 StoreInterface | string $store,
    734                 AuthorizationModelInterface | string $model,
    735             ): FailureInterface | SuccessInterface {
+   736     5x          return $this->withAssertionService(
+   737     5x              $store,
+   738     5x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   739     5x                  ->readAssertions(
+   740     5x                      authorizationModelId: self::getModelId($model),
+   741     5x                  ),
+   742     5x          );
    743             }
    744
    745             /**
    746              * @inheritDoc
    747              *
    748              * @throws Throwable
    749              */
    750             #[Override]
    751             public function readTuples(
    752                 StoreInterface | string $store,
    753                 ?TupleKeyInterface $tuple = null,
    754                 ?string $continuationToken = null,
    755                 ?int $pageSize = null,
    756                 ?Consistency $consistency = null,
    757             ): FailureInterface | SuccessInterface {
+   758    15x          return $this->runCall(function () use ($store, $tuple, $continuationToken, $pageSize, $consistency) {
+   759    15x              $tupleService = $this->getTupleService();
    760
+   761    15x              return $tupleService->read(
+   762    15x                  store: $store,
+   763    15x                  tupleKey: $tuple,
+   764    15x                  continuationToken: $continuationToken,
+   765    15x                  pageSize: $pageSize,
+   766    15x                  consistency: $consistency,
+   767    15x              );
+   768    15x          });
    769             }
    770
    771             /**
    772              * @inheritDoc
    773              *
    774              * @throws Throwable If request processing fails
    775              */
    776             #[Override]
    777             public function streamedListObjects(
    778                 StoreInterface | string $store,
    779                 AuthorizationModelInterface | string | null $model,
    780                 string $type,
    781                 string $relation,
    782                 string $user,
    783                 ?object $context = null,
    784                 ?TupleKeysInterface $contextualTuples = null,
    785                 ?Consistency $consistency = null,
    786             ): FailureInterface | SuccessInterface {
+   787    11x          return $this->runCall(function () use (
+   788    11x              $store,
+   789    11x              $model,
+   790    11x              $type,
+   791    11x              $relation,
+   792    11x              $user,
+   793    11x              $context,
+   794    11x              $contextualTuples,
+   795    11x              $consistency,
+   796    11x          ) {
+   797    11x              $authorizationService = $this->getAuthorizationService();
    798
+   799    11x              return $authorizationService->streamedListObjects(
+   800    11x                  store: $store,
+   801    11x                  model: $model,
+   802    11x                  type: $type,
+   803    11x                  relation: $relation,
+   804    11x                  user: $user,
+   805    11x                  context: $context,
+   806    11x                  contextualTuples: $contextualTuples,
+   807    11x                  consistency: $consistency,
+   808    11x              );
+   809    11x          });
    810             }
    811
    812             /**
    813              * @inheritDoc
    814              *
    815              * @throws Throwable
    816              */
    817             #[Override]
    818             public function tupleExists(
    819                 StoreInterface | string $store,
    820                 TupleKeyInterface $tuple,
    821             ): FailureInterface | SuccessInterface {
+   822    10x          return $this->runCall(function () use ($store, $tuple) {
+   823    10x              $tupleService = $this->getTupleService();
    824
+   825    10x              return $tupleService->exists(
+   826    10x                  store: $store,
+   827    10x                  user: $tuple->getUser(),
+   828    10x                  relation: $tuple->getRelation(),
+   829    10x                  object: $tuple->getObject(),
+   830    10x              );
+   831    10x          });
    832             }
    833
    834             /**
    835              * @inheritDoc
    836              *
    837              * @throws Throwable
    838              */
    839             #[Override]
    840             public function writeAssertions(
    841                 StoreInterface | string $store,
    842                 AuthorizationModelInterface | string $model,
    843                 AssertionsInterface $assertions,
    844             ): FailureInterface | SuccessInterface {
+   845     4x          return $this->withAssertionService(
+   846     4x              $store,
+   847     4x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   848     4x                  ->writeAssertions(
+   849     4x                      authorizationModelId: self::getModelId($model),
+   850     4x                      assertions: $assertions,
+   851     4x                  ),
+   852     4x          );
    853             }
    854
    855             /**
    856              * @inheritDoc
    857              *
    858              * @throws Throwable
    859              */
    860             #[Override]
    861             public function writeTuples(
    862                 StoreInterface | string $store,
    863                 AuthorizationModelInterface | string | null $model = null,
    864                 ?TupleKeysInterface $writes = null,
    865                 ?TupleKeysInterface $deletes = null,
    866                 bool $transactional = true,
    867                 int $maxParallelRequests = 1,
    868                 int $maxTuplesPerChunk = 100,
    869                 int $maxRetries = 0,
    870                 float $retryDelaySeconds = 1.0,
    871                 bool $stopOnFirstError = false,
    872                 ?OnDuplicateWrites $onDuplicateWrites = null,
    873                 ?OnMissingDeletes $onMissingDeletes = null,
    874             ): FailureInterface | SuccessInterface {
+   875    70x          return $this->runCall(function () use (
+   876    70x              $store,
+   877    70x              $model,
+   878    70x              $writes,
+   879    70x              $deletes,
+   880    70x              $transactional,
+   881    70x              $maxParallelRequests,
+   882    70x              $maxTuplesPerChunk,
+   883    70x              $maxRetries,
+   884    70x              $retryDelaySeconds,
+   885    70x              $stopOnFirstError,
+   886    70x              $onDuplicateWrites,
+   887    70x              $onMissingDeletes,
+   888    70x          ) {
+   889    70x              $tupleService = $this->getTupleService();
    890
+   891    70x              return $tupleService->writeBatch(
+   892    70x                  store: $store,
+   893    70x                  model: $model,
+   894    70x                  writes: $writes,
+   895    70x                  deletes: $deletes,
+   896    70x                  transactional: $transactional,
+   897    70x                  maxParallelRequests: $maxParallelRequests,
+   898    70x                  maxTuplesPerChunk: $maxTuplesPerChunk,
+   899    70x                  maxRetries: $maxRetries,
+   900    70x                  retryDelaySeconds: $retryDelaySeconds,
+   901    70x                  stopOnFirstError: $stopOnFirstError,
+   902    70x                  onDuplicateWrites: $onDuplicateWrites,
+   903    70x                  onMissingDeletes: $onMissingDeletes,
+   904    70x              );
+   905    70x          });
    906             }
    907
    908             /**
    909              * Get the authorization model ID from a given authorization model.
    910              *
    911              * If an instance of AuthorizationModelInterface is provided, the ID will be
    912              * retrieved from the object using the getId() method. Otherwise, the value
    913              * will be used as the authorization model ID.
    914              *
    915              * @param  AuthorizationModelInterface|string $model the authorization model to get the ID from
    916              * @return string                             the authorization model ID
    917              */
    918             private static function getModelId(AuthorizationModelInterface | string $model): string
    919             {
+   920    20x          if ($model instanceof AuthorizationModelInterface) {
+   921     3x              return $model->getId();
    922                 }
    923
+   924    17x          return $model;
    925             }
    926
    927             /**
    928              * Get the store ID from the given store.
    929              *
    930              * If the given store is an instance of StoreInterface, the ID will be retrieved
    931              * from the object using the getId() method. Otherwise, the given value will be
    932              * used as the store ID.
    933              *
    934              * @param  StoreInterface|string $store the store to get the ID from
    935              * @return string                the store ID
    936              */
    937             private static function getStoreId(StoreInterface | string $store): string
    938             {
+   939    58x          if ($store instanceof StoreInterface) {
+   940     3x              return $store->getId();
    941                 }
    942
+   943    55x          return $store;
    944             }
    945
    946             /**
    947              * Check that a base URL is a plain http or https URL.
    948              *
    949              * The URL is valid when HttpUrl accepts it (no whitespace or control character, an http
    950              * or https scheme and a non-empty host) and it carries no user info, query string or fragment.
    951              *
    952              * @param  string $url The configured base URL (for example 'https://api.fga.example/fga')
    953              * @return bool   True when the client can use the URL as its base
    954              */
    955             private static function isValidUrl(#[SensitiveParameter] string $url): bool
    956             {
+   957   521x          $parts = HttpUrl::parse($url);
    958
+   959   521x          return null !== $parts
+   960   521x              && ! isset($parts['user'])
+   961   521x              && ! isset($parts['pass'])
+   962   521x              && ! isset($parts['query'])
+   963   521x              && ! isset($parts['fragment']);
    964             }
    965
    966             /**
    967              * Show a rejected base URL without anything secret or unprintable in it.
    968              *
    969              * When an @ follows the first ? or #, user info holding a raw ? or # cannot be told apart
    970              * from a query holding an @, so only the scheme:// prefix and [redacted] are shown.
    971              * Otherwise the URL is cut at its first ? or #, every whitespace or control byte is
    972              * percent-encoded, and any user info is replaced with [redacted]. A URL that leaves
    973              * nothing to show is shown as [redacted].
    974              *
    975              * @param  string $url The rejected base URL (for example 'https://user:pass@api.fga.example?api_key=abc')
    976              * @return string The URL to show (for example 'https://[redacted]@api.fga.example')
    977              */
    978             private static function shownUrl(#[SensitiveParameter] string $url): string
    979             {
+   980    32x          $length = strcspn($url, '?#');
    981
+   982    32x          if (str_contains(substr($url, $length), '@')) {
+   983     7x              return HttpUrl::schemePrefix($url) . RequestRedactor::PLACEHOLDER;
    984                 }
    985
+   986    25x          $encoded = implode('', array_map(
+   987    25x              static fn (string $byte): string => 0x20 >= ord($byte) || 0x7F === ord($byte) ? rawurlencode($byte) : $byte,
+   988    25x              str_split(substr($url, 0, $length)),
+   989    25x          ));
+   990    25x          $shown = HttpUrl::withoutUserInfo($encoded);
    991
+   992    25x          return '' === $shown ? RequestRedactor::PLACEHOLDER : $shown;
    993             }
    994
    995             /**
    996              * Create authentication service.
    997              *
    998              * @throws LogicException If required services are not available
    999              */
   1000             private function createAuthenticationService(): AuthenticationService
   1001             {
+  1002   423x          $telemetryService = $this->getTelemetryService();
   1003
+  1004   423x          return new AuthenticationService(
+  1005   423x              $this->authentication,
+  1006   423x              $telemetryService,
+  1007   423x          );
   1008             }
   1009
   1010             /**
   1011              * Create authorization service.
   1012              *
   1013              * @throws LogicException If required services are not available
   1014              */
   1015             private function createAuthorizationService(): AuthorizationService
   1016             {
+  1017    61x          $httpService = $this->getHttpService();
   1018
+  1019    61x          return new AuthorizationService($httpService);
   1020             }
   1021
   1022             /**
   1023              * Create HTTP service.
   1024              *
   1025              * @throws LogicException If required services are not available
   1026              */
   1027             private function createHttpService(): HttpService
   1028             {
+  1029   423x          $eventDispatcher = $this->getEventDispatcher();
+  1030   423x          $authenticationService = $this->getAuthenticationService();
   1031
+  1032   423x          $requestManager = new RequestManager(
+  1033   423x              url: $this->url,
+  1034   423x              maxRetries: max(0, min($this->httpMaxRetries ?? 3, 15)),
+  1035   423x              authorizationHeader: null, // Authorization header will be resolved dynamically via authenticationService
+  1036   423x              httpClient: $this->httpClient(),
+  1037   423x              httpResponseFactory: $this->httpResponseFactory,
+  1038   423x              httpStreamFactory: $this->httpStreamFactory,
+  1039   423x              httpRequestFactory: $this->httpRequestFactory,
+  1040   423x              telemetry: $this->telemetry,
+  1041   423x              retryStrategy: $this->retryStrategy,
+  1042   423x              authenticationService: $authenticationService,
+  1043   423x          );
   1044
+  1045   423x          return new HttpService(
+  1046   423x              requestManager: $requestManager,
+  1047   423x              eventDispatcher: $eventDispatcher,
+  1048   423x              maxResponseBytes: max(1, $this->httpMaxResponseBytes),
+  1049   423x          );
   1050             }
   1051
   1052             /**
   1053              * Create store repository.
   1054              *
   1055              * @throws ClientThrowable
   1056              * @throws LogicException      If required services are not available
   1057              * @throws ReflectionException
   1058              */
   1059             private function createStoreRepository(): HttpStoreRepository
   1060             {
+  1061   190x          $httpService = $this->getHttpService();
+  1062   190x          $validator = $this->getSchemaValidator();
   1063
+  1064   190x          return new HttpStoreRepository($httpService, $validator);
   1065             }
   1066
   1067             /**
   1068              * Create store service.
   1069              *
   1070              * @throws LogicException If required services are not available
   1071              */
   1072             private function createStoreService(): StoreService
   1073             {
+  1074   190x          $storeRepository = $this->getStoreRepository();
   1075
+  1076   190x          return new StoreService($storeRepository);
   1077             }
   1078
   1079             /**
   1080              * Create telemetry service with event listeners.
   1081              *
   1082              * @throws LogicException If required services are not available
   1083              */
   1084             private function createTelemetryService(): TelemetryServiceInterface
   1085             {
+  1086   423x          $eventDispatcher = $this->getEventDispatcher();
+  1087   423x          $telemetryListener = $this->getTelemetryListener();
   1088
   1089                 // Register telemetry event listeners
+  1090   423x          $eventDispatcher->addListener(
+  1091   423x              'OpenFGA\\Events\\HttpRequestSentEvent',
+  1092   423x              static function (object $event) use ($telemetryListener): void {
+  1093   333x                  if ($event instanceof HttpRequestSentEvent) {
+  1094   333x                      $telemetryListener->onHttpRequestSent($event);
   1095                         }
+  1096   423x              },
+  1097   423x          );
+  1098   423x          $eventDispatcher->addListener(
+  1099   423x              'OpenFGA\\Events\\HttpResponseReceivedEvent',
+  1100   423x              static function (object $event) use ($telemetryListener): void {
+  1101   333x                  if ($event instanceof HttpResponseReceivedEvent) {
+  1102   333x                      $telemetryListener->onHttpResponseReceived($event);
   1103                         }
+  1104   423x              },
+  1105   423x          );
+  1106   423x          $eventDispatcher->addListener(
+  1107   423x              'OpenFGA\\Events\\OperationStartedEvent',
+  1108   423x              static function (object $event) use ($telemetryListener): void {
   1109                         if ($event instanceof OperationStartedEvent) {
   1110                             $telemetryListener->onOperationStarted($event);
   1111                         }
+  1112   423x              },
+  1113   423x          );
+  1114   423x          $eventDispatcher->addListener(
+  1115   423x              'OpenFGA\\Events\\OperationCompletedEvent',
+  1116   423x              static function (object $event) use ($telemetryListener): void {
   1117                         if ($event instanceof OperationCompletedEvent) {
   1118                             $telemetryListener->onOperationCompleted($event);
   1119                         }
+  1120   423x              },
+  1121   423x          );
   1122
+  1123   423x          return new EventAwareTelemetryService(
+  1124   423x              $this->telemetry,
+  1125   423x              $eventDispatcher,
+  1126   423x          );
   1127             }
   1128
   1129             /**
   1130              * Create tuple repository.
   1131              *
   1132              * @throws ClientThrowable
   1133              * @throws LogicException      If required services are not available
   1134              * @throws ReflectionException
   1135              */
   1136             private function createTupleRepository(): HttpTupleRepository
   1137             {
+  1138   115x          $httpService = $this->getHttpService();
+  1139   115x          $tupleFilterService = $this->getTupleFilterService();
+  1140   115x          $validator = $this->getSchemaValidator();
   1141
+  1142   115x          return new HttpTupleRepository($httpService, $tupleFilterService, $validator);
   1143             }
   1144
   1145             /**
   1146              * Build an assertion service for the specified store.
   1147              *
   1148              * @param StoreInterface|string $store The store to build the service for
   1149              *
   1150              * @throws ClientThrowable
   1151              * @throws LogicException      If the service is not available
   1152              * @throws ReflectionException
   1153              */
   1154             private function getAssertionServiceForStore(StoreInterface | string $store): AssertionService
   1155             {
+  1156    21x          return new AssertionService(
+  1157    21x              assertionRepository: new HttpAssertionRepository(
+  1158    21x                  httpService: $this->getHttpService(),
+  1159    21x                  validator: $this->getSchemaValidator(),
+  1160    21x                  storeId: self::getStoreId($store),
+  1161    21x              ),
+  1162    21x              language: $this->language,
+  1163    21x              authorizationService: $this->getAuthorizationService(),
+  1164    21x              storeId: self::getStoreId($store),
+  1165    21x              modelRepository: $this->getModelRepositoryForStore($store),
+  1166    21x          );
   1167             }
   1168
   1169             /**
   1170              * Get the authentication service instance.
   1171              *
   1172              * @throws LogicException If required services are not available
   1173              */
   1174             private function getAuthenticationService(): AuthenticationServiceInterface
   1175             {
+  1176   423x          return $this->authenticationService ??= $this->createAuthenticationService();
   1177             }
   1178
   1179             /**
   1180              * Get the authorization service instance.
   1181              *
   1182              * @throws LogicException If the service is not available
   1183              */
   1184             private function getAuthorizationService(): AuthorizationServiceInterface
   1185             {
+  1186    61x          return $this->authorizationService ??= $this->createAuthorizationService();
   1187             }
   1188
   1189             /**
   1190              * Get the event dispatcher instance.
   1191              */
   1192             private function getEventDispatcher(): EventDispatcherInterface
   1193             {
+  1194   423x          return $this->eventDispatcher ??= new EventDispatcher;
   1195             }
   1196
   1197             /**
   1198              * Get the HTTP service instance.
   1199              *
   1200              * @throws LogicException If the service is not available
   1201              */
   1202             private function getHttpService(): HttpServiceInterface
   1203             {
+  1204   427x          return $this->httpService ??= $this->createHttpService();
   1205             }
   1206
   1207             /**
   1208              * Build a model repository for the specified store.
   1209              *
   1210              * @param StoreInterface|string $store The store the repository reads and writes models in
   1211              *
   1212              * @throws ClientThrowable     If repository creation fails
   1213              * @throws LogicException      If the service is not available
   1214              * @throws ReflectionException If repository creation fails
   1215              */
   1216             private function getModelRepositoryForStore(StoreInterface | string $store): HttpModelRepository
   1217             {
+  1218    41x          return new HttpModelRepository(
+  1219    41x              httpService: $this->getHttpService(),
+  1220    41x              validator: $this->getSchemaValidator(),
+  1221    41x              storeId: self::getStoreId($store),
+  1222    41x          );
   1223             }
   1224
   1225             /**
   1226              * Build a model service for the specified store.
   1227              *
   1228              * @param StoreInterface|string $store The store to build the service for
   1229              *
   1230              * @throws ClientThrowable     If repository creation fails
   1231              * @throws LogicException      If the service is not available
   1232              * @throws ReflectionException If repository creation fails
   1233              */
   1234             private function getModelServiceForStore(StoreInterface | string $store): ModelService
   1235             {
+  1236    21x          return new ModelService(
+  1237    21x              modelRepository: $this->getModelRepositoryForStore($store),
+  1238    21x              language: $this->language,
+  1239    21x          );
   1240             }
   1241
   1242             /**
   1243              * Get the schema validator instance.
   1244              *
   1245              * @throws ClientThrowable
   1246              * @throws InvalidArgumentException
   1247              * @throws ReflectionException
   1248              */
   1249             private function getSchemaValidator(): SchemaValidatorInterface
   1250             {
+  1251   401x          if (! $this->schemaValidator instanceof SchemaValidatorInterface) {
+  1252   400x              $this->schemaValidator = AuthorizationModelSchemas::register(new SchemaValidator);
   1253                 }
   1254
+  1255   401x          return $this->schemaValidator;
   1256             }
   1257
   1258             /**
   1259              * Get the store repository instance.
   1260              *
   1261              * @throws LogicException If required services are not available
   1262              */
   1263             private function getStoreRepository(): StoreRepositoryInterface
   1264             {
+  1265   190x          return $this->storeRepository ??= $this->createStoreRepository();
   1266             }
   1267
   1268             /**
   1269              * Get the store service instance.
   1270              *
   1271              * @throws LogicException If the service is not available
   1272              */
   1273             private function getStoreService(): StoreServiceInterface
   1274             {
+  1275   190x          return $this->storeService ??= $this->createStoreService();
   1276             }
   1277
   1278             /**
   1279              * Get the telemetry listener instance.
   1280              */
   1281             private function getTelemetryListener(): TelemetryEventListenerInterface
   1282             {
+  1283   423x          return $this->telemetryListener ??= new TelemetryEventListener($this->telemetry);
   1284             }
   1285
   1286             /**
   1287              * Get the telemetry service instance.
   1288              *
   1289              * @throws LogicException If required services are not available
   1290              */
   1291             private function getTelemetryService(): TelemetryServiceInterface
   1292             {
+  1293   423x          return $this->telemetryService ??= $this->createTelemetryService();
   1294             }
   1295
   1296             /**
   1297              * Get the tuple filter service instance.
   1298              */
   1299             private function getTupleFilterService(): TupleFilterServiceInterface
   1300             {
+  1301   115x          return $this->tupleFilterService ??= new TupleFilterService;
   1302             }
   1303
   1304             /**
   1305              * Get the tuple repository instance.
   1306              *
   1307              * @throws LogicException If required services are not available
   1308              */
   1309             private function getTupleRepository(): TupleRepositoryInterface
   1310             {
+  1311   115x          return $this->tupleRepository ??= $this->createTupleRepository();
   1312             }
   1313
   1314             /**
   1315              * Get the tuple service instance, which every store shares.
   1316              *
   1317              * @throws LogicException If the service is not available
   1318              */
   1319             private function getTupleService(): TupleService
   1320             {
+  1321   115x          return $this->tupleService ??= new TupleService(
+  1322   115x              tupleRepository: $this->getTupleRepository(),
+  1323   115x              language: $this->language,
+  1324   115x          );
   1325             }
   1326
   1327             /**
   1328              * Read the PSR-18 client given to the constructor out of its SensitiveParameterValue.
   1329              *
   1330              * @throws LogicException If the held value is not a PSR-18 client
   1331              *
   1332              * @return HttpClientInterface|null The HTTP client you supplied, or null when the client discovers one
   1333              */
   1334             private function httpClient(): ?HttpClientInterface
   1335             {
+  1336   426x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
   1337             }
   1338
   1339             /**
   1340              * Read the request the HTTP service held as its last when the most recent call began.
   1341              *
   1342              * @throws LogicException If the held value is not a PSR-7 request
   1343              *
   1344              * @return HttpRequestInterface|null The request, or null when no call has begun or none had been sent before it
   1345              */
   1346             private function requestBeforeCall(): ?HttpRequestInterface
   1347             {
+  1348    27x          return null === $this->requestBeforeCall ? null : HeldValue::request($this->requestBeforeCall);
   1349             }
   1350
   1351             /**
   1352              * Run one API call of the client: mark where it begins, and run it in the client's language.
   1353              *
   1354              * Every API method of the client runs through here, so this is where a call begins. It
   1355              * records the request the HTTP service holds as its last, without building the service,
   1356              * so getLastRequest() and getLastResponse() report null until the call sends a request.
   1357              * It then sets the Translator's default locale to the client's configured language, runs
   1358              * the callback, and restores the original default locale, so any translation made during
   1359              * the call uses the client's language.
   1360              *
   1361              * @template T
   1362              *
   1363              * @param callable(): T $callback The work of the call, run with the client's language as the default locale
   1364              *
   1365              * @throws Throwable Any exception thrown by the callback is re-thrown after cleanup
   1366              *
   1367              * @return T The result of the callback
   1368              */
   1369             private function runCall(callable $callback)
   1370             {
+  1371   461x          $requestBeforeCall = $this->httpService?->getLastRequest();
+  1372   461x          $this->requestBeforeCall = null === $requestBeforeCall ? null : new SensitiveParameterValue($requestBeforeCall);
+  1373   461x          $originalLocale = Translator::getDefaultLocale();
   1374
   1375                 try {
+  1376   461x              $this->language->apply();
   1377
+  1378   461x              return $callback();
   1379                 } finally {
+  1380   461x              Translator::setDefaultLocale(locale: $originalLocale);
   1381                 }
   1382             }
   1383
   1384             /**
   1385              * Run an operation on the assertion service for a store, in the client's language.
   1386              *
   1387              * The service is built for the store inside runCall(). When it cannot be built, for
   1388              * example because the store ID is empty, the operation does not run and nothing is sent.
   1389              *
   1390              * @param StoreInterface|string                                                    $store     The store, or its ID
   1391              * @param callable(AssertionServiceInterface): (FailureInterface|SuccessInterface) $operation The call to make on
   1392              *                                                                                            the service
   1393              *
   1394              * @throws Throwable Anything the operation throws, after the language context is restored
   1395              *
   1396              * @return FailureInterface|SuccessInterface The operation's result, or a Failure with the ClientThrowable that
   1397              *                                           kept the service from being built
   1398              */
   1399             private function withAssertionService(
   1400                 StoreInterface | string $store,
   1401                 callable $operation,
   1402             ): FailureInterface | SuccessInterface {
+  1403    21x          return $this->runCall(function () use ($store, $operation): FailureInterface | SuccessInterface {
   1404                     try {
+  1405    21x                  $assertionService = $this->getAssertionServiceForStore($store);
+  1406     5x              } catch (ClientThrowable $clientThrowable) {
+  1407     5x                  return new Failure($clientThrowable);
   1408                     }
   1409
+  1410    16x              return $operation($assertionService);
+  1411    21x          });
   1412             }
   1413         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

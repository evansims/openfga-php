[evansims/openfga-php](../../README.md) / [src](README.md) / `Client.php`

# `src/Client.php`

**100.0%** of lines covered: 422 of 422.

[View on GitHub](https://github.com/evansims/openfga-php/blob/c30c84f82bbd555639931078447b1c9bb1fbf7d9/src/Client.php) at `c30c84f`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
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
     11         use OpenFGA\Events\{EventDispatcher, EventDispatcherInterface, HttpRequestSentEvent, HttpResponseReceivedEvent, OperationCompletedEvent, OperationStartedEvent};
     12         use OpenFGA\Exceptions\{ClientError, ClientThrowable, ConfigurationError, ConfigurationException};
     13         use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface, TupleKeyInterface};
     14         use OpenFGA\Models\Collections\{AssertionsInterface, BatchCheckItemsInterface, ConditionsInterface, TupleKeysInterface, TypeDefinitionsInterface, UserTypeFiltersInterface};
     15         use OpenFGA\Models\Enums\{Consistency, OnDuplicateWrites, OnMissingDeletes, SchemaVersion};
     16         use OpenFGA\Network\{HeldValue, HttpUrl, RequestManager, RequestRedactor, RetryStrategyInterface};
     17         use OpenFGA\Observability\{TelemetryEventListener, TelemetryEventListenerInterface, TelemetryInterface};
     18         use OpenFGA\Repositories\{HttpAssertionRepository, HttpModelRepository, HttpStoreRepository, HttpTupleRepository, StoreRepositoryInterface, TupleRepositoryInterface};
     19         use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
     20         use OpenFGA\Schemas\{AuthorizationModelSchemas, SchemaValidator, SchemaValidatorInterface};
     21         use OpenFGA\Services\{
     22             AssertionService,
     23             AssertionServiceInterface,
     24             AuthenticationService,
     25             AuthenticationServiceInterface,
     26             AuthorizationService,
     27             AuthorizationServiceInterface,
     28             EventAwareTelemetryService,
     29             HttpService,
     30             HttpServiceInterface,
     31             ModelService,
     32             StoreService,
     33             StoreServiceInterface,
     34             TelemetryServiceInterface,
     35             TupleFilterService,
     36             TupleFilterServiceInterface,
     37             TupleService,
     38         };
     39         use OpenFGA\Translation\Translator;
     40         use Override;
     41         use Psr\Http\Client\ClientInterface as HttpClientInterface;
     42         use Psr\Http\Message\{RequestFactoryInterface, RequestInterface as HttpRequestInterface, ResponseFactoryInterface, ResponseInterface as HttpResponseInterface, StreamFactoryInterface};
     43         use ReflectionException;
     44         use SensitiveParameter;
     45         use SensitiveParameterValue;
     46         use Throwable;
     47
     48         use function ord;
     49
     50         /**
     51          * OpenFGA Client implementation for relationship-based access control operations.
     52          *
     53          * This client provides a complete implementation of the OpenFGA API, supporting
     54          * all core operations including store management, authorization model configuration,
     55          * relationship tuple operations, and authorization checks. The client uses PSR-7,
     56          * PSR-17 and PSR-18 HTTP standards and implements the Result pattern for error handling.
     57          *
     58          * The client supports multiple authentication methods including OAuth 2.0 Client
     59          * Credentials flow and pre-shared key authentication, with automatic token management
     60          * and retry capabilities for reliable operation.
     61          *
     62          * @see ClientInterface For the complete API specification
     63          * @see https://openfga.dev/docs/getting-started/setup-sdk-client Setting up the client
     64          */
     65         final class Client implements ClientInterface
     66         {
     67             /**
     68              * The version of the OpenFGA PHP SDK.
     69              */
     70             public const string VERSION = '1.6.1';
     71
     72             /**
     73              * The PSR-18 client given to the constructor, held so that only the HTTP service receives it, or null.
     74              */
     75             private readonly ?SensitiveParameterValue $httpClient;
     76
     77             /**
     78              * The request the HTTP service held as its last when the most recent call began, or null.
     79              *
     80              * An HTTP service of your own may report the request with its real headers, so it is
     81              * held where dumps cannot read it.
     82              */
     83             private ?SensitiveParameterValue $requestBeforeCall = null;
     84
     85             /**
     86              * The tuple service, created on first use and shared by every store.
     87              */
     88             private ?TupleService $tupleService = null;
     89
     90             /**
     91              * Create a new OpenFGA client instance.
     92              *
     93              * This constructor supports comprehensive dependency injection for advanced use cases
     94              * while maintaining simple configuration for typical usage. All service dependencies
     95              * are optional and will be automatically created with sensible defaults if not provided.
     96              *
     97              * @param string                               $url                   The OpenFGA API URL to connect to
     98              * @param AuthenticationInterface|null         $authentication        The authentication strategy to use for API requests
     99              * @param Language                             $language              The language for i18n translations; defaults to English
    100              * @param int<0, max>|null                     $httpMaxRetries        Number of times one request may be sent again
    101              *                                                                    before giving up, from 0 to 15; defaults to 3
    102              *                                                                    (even when null is passed), and 0 turns every
    103              *                                                                    retry off. A request refused with 429 is sent
    104              *                                                                    again, and one that is safe to repeat, such
    105              *                                                                    as a check or a listing, also after 408, 422,
    106              *                                                                    502, 503 or 504 and after a transport error.
    107              *                                                                    Transport and response retries share this
    108              *                                                                    budget. Each response retry waits as long as
    109              *                                                                    a readable Retry-After asks, or else as the
    110              *                                                                    retry strategy's getRetryDelay() says, up to
    111              *                                                                    30 seconds. createStore(),
    112              *                                                                    createAuthorizationModel() and a transactional
    113              *                                                                    writeTuples() are sent again only after a 429,
    114              *                                                                    because the server may already have applied
    115              *                                                                    them. A non-transactional writeTuples() sends
    116              *                                                                    each chunk once here and retries it itself
    117              *                                                                    after a 409, 429 or 5xx, up to its own
    118              *                                                                    maxRetries.
    119              * @param HttpClientInterface|null             $httpClient            Optional PSR-18 HTTP client to use for requests; will use autodiscovery and use the first available if not specified
    120              * @param ResponseFactoryInterface|null        $httpResponseFactory   Optional PSR-17 HTTP response factory to use for requests; will use autodiscovery and use the first available if not specified
    121              * @param StreamFactoryInterface|null          $httpStreamFactory     Optional PSR-17 HTTP stream factory to use for requests; will use autodiscovery and use the first available if not specified
    122              * @param RequestFactoryInterface|null         $httpRequestFactory    Optional PSR-17 HTTP request factory to use for requests; will use autodiscovery and use the first available if not specified
    123              * @param TelemetryInterface|null              $telemetry             Optional telemetry provider for observability; pass null to disable telemetry
    124              * @param RetryStrategyInterface|null          $retryStrategy         Optional retry strategy for handling failed requests; defaults to exponential backoff
    125              * @param EventDispatcherInterface|null        $eventDispatcher       Optional event dispatcher for handling client events; defaults to a new EventDispatcher instance
    126              * @param AuthenticationServiceInterface|null  $authenticationService Optional authentication service instance; will be created automatically if not provided
    127              * @param AuthorizationServiceInterface|null   $authorizationService  Optional authorization service instance; will be created automatically if not provided
    128              * @param HttpServiceInterface|null            $httpService           Optional HTTP service instance; will be created automatically if not provided
    129              * @param SchemaValidatorInterface|null        $schemaValidator       Optional schema validator instance; will be created automatically if not provided
    130              * @param StoreRepositoryInterface|null        $storeRepository       Optional store repository instance; will be created automatically if not provided
    131              * @param StoreServiceInterface|null           $storeService          Optional store service instance; will be created automatically if not provided
    132              * @param TelemetryEventListenerInterface|null $telemetryListener     Optional telemetry event listener instance; will be created automatically if not provided
    133              * @param TelemetryServiceInterface|null       $telemetryService      Optional telemetry service instance; will be created automatically if not provided
    134              * @param TupleFilterServiceInterface|null     $tupleFilterService    Optional tuple filter service instance; will be created automatically if not provided
    135              * @param TupleRepositoryInterface|null        $tupleRepository       Optional tuple repository instance; will be created automatically if not provided
    136              * @param int                                  $httpMaxResponseBytes  Largest response body to read, in bytes (for
    137              *                                                                    example 4_194_304); a larger body fails the
    138              *                                                                    call (default 16 MiB). A value below 1 is
    139              *                                                                    treated as 1. A streamed list of objects is
    140              *                                                                    read line by line instead, each line up to
    141              *                                                                    1 MiB.
    142              *
    143              * @throws ConfigurationException   If the URL is not an http or https URL with a host, or it carries user info,
    144              *                                  a query, a fragment, whitespace or a control character
    145              * @throws InvalidArgumentException If the URL or language parameter is empty
    146              * @throws ReflectionException      If exception location capture fails
    147              *
    148              * @see https://openfga.dev/docs/getting-started/setup-sdk-client Client configuration guide
    149              */
    150             public function __construct(
    151                 #[SensitiveParameter]
    152                 private readonly string $url,
    153                 private readonly ?AuthenticationInterface $authentication = null,
    154                 private readonly Language $language = Language::English,
    155                 private readonly ?int $httpMaxRetries = 3,
    156                 #[SensitiveParameter]
    157                 ?HttpClientInterface $httpClient = null,
    158                 private readonly ?ResponseFactoryInterface $httpResponseFactory = null,
    159                 private readonly ?StreamFactoryInterface $httpStreamFactory = null,
    160                 private readonly ?RequestFactoryInterface $httpRequestFactory = null,
    161                 private readonly ?TelemetryInterface $telemetry = null,
    162                 private readonly ?RetryStrategyInterface $retryStrategy = null,
    163                 private ?EventDispatcherInterface $eventDispatcher = null,
    164                 private ?AuthenticationServiceInterface $authenticationService = null,
    165                 private ?AuthorizationServiceInterface $authorizationService = null,
    166                 private ?HttpServiceInterface $httpService = null,
    167                 private ?SchemaValidatorInterface $schemaValidator = null,
    168                 private ?StoreRepositoryInterface $storeRepository = null,
    169                 private ?StoreServiceInterface $storeService = null,
    170                 private ?TelemetryEventListenerInterface $telemetryListener = null,
    171                 private ?TelemetryServiceInterface $telemetryService = null,
    172                 private ?TupleFilterServiceInterface $tupleFilterService = null,
    173                 private ?TupleRepositoryInterface $tupleRepository = null,
    174                 private readonly int $httpMaxResponseBytes = 16_777_216,
    175             ) {
+   176   449x          if ('' === $url) {
+   177     1x              throw new InvalidArgumentException('URL is required and cannot be empty');
    178                 }
    179
+   180   448x          if (! self::isValidUrl($url)) {
+   181    32x              throw ConfigurationError::InvalidUrl->exception(context: ['url' => self::shownUrl($url)]);
    182                 }
    183
+   184   416x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
    185             }
    186
    187             /**
    188              * Show the client's settings, not the objects it holds, when it is dumped.
    189              *
    190              * print_r() and var_dump() call this, also when they print an exception trace that holds the client. A dump
    191              * shows the URL, the language, httpMaxRetries, httpMaxResponseBytes, and the type of the authentication, HTTP
    192              * client, retry strategy, and telemetry provider you supplied, or null for one you did not. An anonymous class
    193              * shows as its fully qualified parent class or first interface followed by @anonymous, for example
    194              * OpenFGA\Observability\TelemetryInterface@anonymous. Everything else the client holds is left out, including
    195              * the PSR-17 factories, the event dispatcher, and any service or repository you passed in, so nothing your HTTP
    196              * client keeps, such as the requests it recorded, appears. httpMaxRetries and httpMaxResponseBytes are shown as
    197              * given to the constructor, not as clamped for use; a null httpMaxRetries means the default of 3 applies.
    198              * var_export(), an (array) cast, and the dump() and dd() functions of symfony/var-dumper read the object's
    199              * properties directly, and dump() adds this array on top. They see the settings, the services and
    200              * collaborators the client holds, and a SensitiveParameterValue in place of the HTTP client you supplied, so
    201              * neither that client nor the requests it kept appear. The SDK's request manager hides the HTTP client the same
    202              * way, and the SDK's authentication strategies hide their credentials; an authentication object of your own is
    203              * shown as it presents itself. serialize() of a client that was given an HTTP client throws, because a
    204              * SensitiveParameterValue cannot be serialized.
    205              *
    206              * @throws LogicException If the held HTTP client is not a PSR-18 client
    207              *
    208              * @return array{
    209              *     url: string,
    210              *     language: string,
    211              *     httpMaxRetries: int|null,
    212              *     httpMaxResponseBytes: int,
    213              *     authentication: string|null,
    214              *     httpClient: string|null,
    215              *     retryStrategy: string|null,
    216              *     telemetry: string|null,
    217              * } The settings (for example 'httpMaxRetries' => 3) and collaborator types, or null for one not given
    218              */
    219             public function __debugInfo(): array
    220             {
+   221    46x          return [
+   222    46x              'url' => $this->url,
+   223    46x              'language' => $this->language->value,
+   224    46x              'httpMaxRetries' => $this->httpMaxRetries,
+   225    46x              'httpMaxResponseBytes' => $this->httpMaxResponseBytes,
+   226    46x              'authentication' => null === $this->authentication ? null : get_debug_type($this->authentication),
+   227    46x              'httpClient' => null === $this->httpClient ? null : get_debug_type($this->httpClient()),
+   228    46x              'retryStrategy' => null === $this->retryStrategy ? null : get_debug_type($this->retryStrategy),
+   229    46x              'telemetry' => null === $this->telemetry ? null : get_debug_type($this->telemetry),
+   230    46x          ];
    231             }
    232
    233             /**
    234              * @inheritDoc
    235              *
    236              * @throws Throwable
    237              */
    238             #[Override]
    239             public function batchCheck(
    240                 StoreInterface | string $store,
    241                 AuthorizationModelInterface | string | null $model,
    242                 BatchCheckItemsInterface $checks,
    243                 ?Consistency $consistency = null,
    244             ): FailureInterface | SuccessInterface {
+   245     8x          return $this->runCall(function () use ($store, $model, $checks, $consistency) {
+   246     8x              $authorizationService = $this->getAuthorizationService();
    247
+   248     8x              return $authorizationService->batchCheck(
+   249     8x                  store: $store,
+   250     8x                  model: $model,
+   251     8x                  checks: $checks,
+   252     8x                  consistency: $consistency,
+   253     8x              );
+   254     8x          });
    255             }
    256
    257             /**
    258              * @inheritDoc
    259              *
    260              * @throws Throwable
    261              */
    262             #[Override]
    263             public function check(
    264                 StoreInterface | string $store,
    265                 AuthorizationModelInterface | string | null $model,
    266                 TupleKeyInterface $tuple,
    267                 ?bool $trace = null,
    268                 ?object $context = null,
    269                 ?TupleKeysInterface $contextualTuples = null,
    270                 ?Consistency $consistency = null,
    271             ): FailureInterface | SuccessInterface {
+   272     7x          return $this->runCall(function () use (
+   273     7x              $store,
+   274     7x              $model,
+   275     7x              $tuple,
+   276     7x              $trace,
+   277     7x              $context,
+   278     7x              $contextualTuples,
+   279     7x              $consistency,
+   280     7x          ) {
+   281     7x              $authorizationService = $this->getAuthorizationService();
    282
+   283     7x              return $authorizationService->check(
+   284     7x                  store: $store,
+   285     7x                  model: $model,
+   286     7x                  tupleKey: $tuple,
+   287     7x                  trace: $trace,
+   288     7x                  context: $context,
+   289     7x                  contextualTuples: $contextualTuples,
+   290     7x                  consistency: $consistency,
+   291     7x              );
+   292     7x          });
    293             }
    294
    295             /**
    296              * @inheritDoc
    297              *
    298              * @throws Throwable
    299              */
    300             #[Override]
    301             public function createAuthorizationModel(
    302                 StoreInterface | string $store,
    303                 TypeDefinitionsInterface $typeDefinitions,
    304                 ?ConditionsInterface $conditions = null,
    305                 SchemaVersion $schemaVersion = SchemaVersion::V1_1,
    306             ): FailureInterface | SuccessInterface {
+   307     4x          return $this->runCall(function () use ($store, $typeDefinitions, $conditions, $schemaVersion) {
+   308     4x              $modelService = $this->getModelServiceForStore($store);
    309
+   310     4x              return $modelService->createModel(
+   311     4x                  typeDefinitions: $typeDefinitions,
+   312     4x                  conditions: $conditions,
+   313     4x                  schemaVersion: $schemaVersion,
+   314     4x              );
+   315     4x          });
    316             }
    317
    318             /**
    319              * @inheritDoc
    320              *
    321              * @throws Throwable
    322              */
    323             #[Override]
    324             public function createStore(
    325                 string $name,
    326             ): FailureInterface | SuccessInterface {
+   327     5x          return $this->runCall(function () use ($name) {
+   328     5x              $storeService = $this->getStoreService();
    329
+   330     5x              return $storeService->createStore(
+   331     5x                  name: $name,
+   332     5x              );
+   333     5x          });
    334             }
    335
    336             /**
    337              * @inheritDoc
    338              *
    339              * @throws Throwable
    340              */
    341             #[Override]
    342             public function deleteStore(
    343                 StoreInterface | string $store,
    344             ): FailureInterface | SuccessInterface {
+   345     3x          return $this->runCall(function () use ($store) {
+   346     3x              $storeService = $this->getStoreService();
+   347     3x              $storeId = self::getStoreId($store);
    348
+   349     3x              return $storeService->deleteStore(
+   350     3x                  storeId: $storeId,
+   351     3x              );
+   352     3x          });
    353             }
    354
    355             /**
    356              * @inheritDoc
    357              *
    358              * @throws Throwable
    359              */
    360             #[Override]
    361             public function dsl(string $dsl): FailureInterface | SuccessInterface
    362             {
+   363    16x          return $this->runCall(function () use ($dsl) {
    364                     try {
+   365    16x                  $validator = $this->getSchemaValidator();
    366
+   367    16x                  return new Success(value: Transformer::fromDsl(
+   368    16x                      dsl: $dsl,
+   369    16x                      validator: $validator,
+   370    16x                  ));
+   371     6x              } catch (Throwable $throwable) {
+   372     6x                  return new Failure(error: $throwable);
    373                     }
+   374    16x          });
    375             }
    376
    377             /**
    378              * @inheritDoc
    379              *
    380              * @throws Throwable
    381              */
    382             #[Override]
    383             public function executeAssertions(
    384                 StoreInterface | string $store,
    385                 AuthorizationModelInterface | string $model,
    386                 ?AssertionsInterface $assertions = null,
    387             ): FailureInterface | SuccessInterface {
+   388     9x          return $this->withAssertionService(
+   389     9x              $store,
+   390     9x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   391     9x                  ->executeAssertions(
+   392     9x                      authorizationModelId: self::getModelId($model),
+   393     9x                      assertions: $assertions,
+   394     9x                  ),
+   395     9x          );
    396             }
    397
    398             /**
    399              * @inheritDoc
    400              *
    401              * @throws Throwable
    402              */
    403             #[Override]
    404             public function expand(
    405                 StoreInterface | string $store,
    406                 TupleKeyInterface $tuple,
    407                 AuthorizationModelInterface | string | null $model = null,
    408                 ?TupleKeysInterface $contextualTuples = null,
    409                 ?Consistency $consistency = null,
    410             ): FailureInterface | SuccessInterface {
+   411     4x          return $this->runCall(function () use ($store, $tuple, $model, $contextualTuples, $consistency) {
+   412     4x              $authorizationService = $this->getAuthorizationService();
    413
+   414     4x              return $authorizationService->expand(
+   415     4x                  store: $store,
+   416     4x                  tupleKey: $tuple,
+   417     4x                  model: $model,
+   418     4x                  contextualTuples: $contextualTuples,
+   419     4x                  consistency: $consistency,
+   420     4x              );
+   421     4x          });
    422             }
    423
    424             /**
    425              * @inheritDoc
    426              *
    427              * @throws Throwable
    428              */
    429             #[Override]
    430             public function getAssertionStatistics(
    431                 StoreInterface | string $store,
    432                 AuthorizationModelInterface | string $model,
    433             ): FailureInterface | SuccessInterface {
+   434     3x          return $this->withAssertionService(
+   435     3x              $store,
+   436     3x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   437     3x                  ->getAssertionStatistics(
+   438     3x                      store: $store,
+   439     3x                      authorizationModelId: self::getModelId($model),
+   440     3x                  ),
+   441     3x          );
    442             }
    443
    444             /**
    445              * @inheritDoc
    446              *
    447              * @throws Throwable
    448              */
    449             #[Override]
    450             public function getAuthorizationModel(
    451                 StoreInterface | string $store,
    452                 AuthorizationModelInterface | string $model,
    453             ): FailureInterface | SuccessInterface {
+   454     4x          return $this->runCall(function () use ($store, $model) {
+   455     4x              $modelService = $this->getModelServiceForStore($store);
+   456     4x              $modelId = self::getModelId($model);
    457
+   458     4x              return $modelService->findModel(
+   459     4x                  modelId: $modelId,
+   460     4x              );
+   461     4x          });
    462             }
    463
    464             /**
    465              * Get the configured language for i18n translations.
    466              *
    467              * @return string The configured language code
    468              */
    469             public function getLanguage(): string
    470             {
+   471     3x          return $this->language->locale();
    472             }
    473
    474             /**
    475              * Get the configured language enum for type-safe access.
    476              *
    477              * Returns the Language enum representing the currently configured
    478              * language, providing access to language metadata and type-safe operations.
    479              *
    480              * @return Language The configured language enum
    481              */
    482             public function getLanguageEnum(): Language
    483             {
+   484     1x          return $this->language;
    485             }
    486
    487             /**
    488              * @inheritDoc
    489              *
    490              * @throws LogicException If HTTP service is not available
    491              */
    492             #[Override]
    493             public function getLastRequest(): ?HttpRequestInterface
    494             {
+   495    20x          $request = $this->getHttpService()->getLastRequest();
    496
+   497    20x          return $request === $this->requestBeforeCall() ? null : $request;
    498             }
    499
    500             /**
    501              * @inheritDoc
    502              *
    503              * @throws LogicException If HTTP service is not available
    504              */
    505             #[Override]
    506             public function getLastResponse(): ?HttpResponseInterface
    507             {
+   508    16x          if (null === $this->getLastRequest()) {
+   509     6x              return null;
    510                 }
    511
+   512    12x          return $this->getHttpService()->getLastResponse();
    513             }
    514
    515             /**
    516              * @inheritDoc
    517              *
    518              * @throws Throwable
    519              */
    520             #[Override]
    521             public function getStore(
    522                 StoreInterface | string $store,
    523             ): FailureInterface | SuccessInterface {
+   524     7x          return $this->runCall(function () use ($store) {
+   525     7x              $storeService = $this->getStoreService();
+   526     7x              $storeId = self::getStoreId($store);
    527
+   528     7x              return $storeService->findStore(
+   529     7x                  storeId: $storeId,
+   530     7x              );
+   531     7x          });
    532             }
    533
    534             /**
    535              * @inheritDoc
    536              *
    537              * @throws Throwable
    538              */
    539             #[Override]
    540             public function getTupleStatistics(
    541                 StoreInterface | string $store,
    542                 ?int $maxItems = null,
    543             ): FailureInterface | SuccessInterface {
+   544     8x          return $this->runCall(function () use ($store, $maxItems) {
+   545     8x              $tupleService = $this->getTupleService();
    546
+   547     8x              return $tupleService->getStatistics(
+   548     8x                  store: $store,
+   549     8x                  maxItems: $maxItems,
+   550     8x              );
+   551     8x          });
    552             }
    553
    554             /**
    555              * @inheritDoc
    556              *
    557              * @throws Throwable
    558              */
    559             #[Override]
    560             public function listAuthorizationModels(
    561                 StoreInterface | string $store,
    562                 ?string $continuationToken = null,
    563                 ?int $pageSize = null,
    564             ): FailureInterface | SuccessInterface {
+   565    13x          return $this->runCall(function () use ($store, $continuationToken, $pageSize) {
+   566    13x              if (null !== $pageSize && 0 >= $pageSize) {
+   567     1x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_PAGE_SIZE_INVALID, ['className' => 'Client::listAuthorizationModels'])]);
    568                     }
    569
+   570    13x              $modelService = $this->getModelServiceForStore($store);
    571
+   572    13x              return $modelService->listAllModels(
+   573    13x                  continuationToken: $continuationToken,
+   574    13x                  pageSize: $pageSize,
+   575    13x              );
+   576    13x          });
    577             }
    578
    579             /**
    580              * @inheritDoc
    581              *
    582              * @throws Throwable
    583              */
    584             #[Override]
    585             public function listObjects(
    586                 StoreInterface | string $store,
    587                 AuthorizationModelInterface | string | null $model,
    588                 string $type,
    589                 string $relation,
    590                 string $user,
    591                 ?object $context = null,
    592                 ?TupleKeysInterface $contextualTuples = null,
    593                 ?Consistency $consistency = null,
    594             ): FailureInterface | SuccessInterface {
+   595     4x          return $this->runCall(function () use (
+   596     4x              $store,
+   597     4x              $model,
+   598     4x              $type,
+   599     4x              $relation,
+   600     4x              $user,
+   601     4x              $context,
+   602     4x              $contextualTuples,
+   603     4x              $consistency,
+   604     4x          ) {
+   605     4x              $authorizationService = $this->getAuthorizationService();
    606
+   607     4x              return $authorizationService->listObjects(
+   608     4x                  store: $store,
+   609     4x                  model: $model,
+   610     4x                  type: $type,
+   611     4x                  relation: $relation,
+   612     4x                  user: $user,
+   613     4x                  context: $context,
+   614     4x                  contextualTuples: $contextualTuples,
+   615     4x                  consistency: $consistency,
+   616     4x              );
+   617     4x          });
    618             }
    619
    620             /**
    621              * @inheritDoc
    622              *
    623              * @throws Throwable
    624              */
    625             #[Override]
    626             public function listStores(
    627                 ?string $continuationToken = null,
    628                 ?int $pageSize = null,
    629                 ?string $name = null,
    630             ): FailureInterface | SuccessInterface {
+   631   170x          return $this->runCall(function () use ($continuationToken, $pageSize, $name) {
+   632   170x              $storeService = $this->getStoreService();
    633
    634                     // Always use the pagination-aware method that returns ListStoresResponse
+   635   170x              return $storeService->listStores(
+   636   170x                  continuationToken: $continuationToken,
+   637   170x                  pageSize: $pageSize,
+   638   170x                  name: $name,
+   639   170x              );
+   640   170x          });
    641             }
    642
    643             /**
    644              * @inheritDoc
    645              *
    646              * @throws Throwable
    647              */
    648             #[Override]
    649             public function listTupleChanges(
    650                 StoreInterface | string $store,
    651                 ?string $continuationToken = null,
    652                 ?int $pageSize = null,
    653                 ?string $type = null,
    654                 ?DateTimeImmutable $startTime = null,
    655             ): FailureInterface | SuccessInterface {
+   656    12x          return $this->runCall(function () use ($store, $continuationToken, $pageSize, $type, $startTime) {
+   657    12x              $tupleService = $this->getTupleService();
    658
+   659    12x              return $tupleService->listChanges(
+   660    12x                  store: $store,
+   661    12x                  type: $type,
+   662    12x                  startTime: $startTime,
+   663    12x                  continuationToken: $continuationToken,
+   664    12x                  pageSize: $pageSize,
+   665    12x              );
+   666    12x          });
    667             }
    668
    669             /**
    670              * @inheritDoc
    671              *
    672              * @throws Throwable
    673              */
    674             #[Override]
    675             public function listUsers(
    676                 StoreInterface | string $store,
    677                 AuthorizationModelInterface | string | null $model,
    678                 string $object,
    679                 string $relation,
    680                 UserTypeFiltersInterface $userFilters,
    681                 ?object $context = null,
    682                 ?TupleKeysInterface $contextualTuples = null,
    683                 ?Consistency $consistency = null,
    684             ): FailureInterface | SuccessInterface {
+   685     5x          return $this->runCall(function () use (
+   686     5x              $store,
+   687     5x              $model,
+   688     5x              $object,
+   689     5x              $relation,
+   690     5x              $userFilters,
+   691     5x              $context,
+   692     5x              $contextualTuples,
+   693     5x              $consistency,
+   694     5x          ) {
+   695     5x              $authorizationService = $this->getAuthorizationService();
    696
+   697     5x              return $authorizationService->listUsers(
+   698     5x                  store: $store,
+   699     5x                  model: $model,
+   700     5x                  object: $object,
+   701     5x                  relation: $relation,
+   702     5x                  userFilters: $userFilters,
+   703     5x                  context: $context,
+   704     5x                  contextualTuples: $contextualTuples,
+   705     5x                  consistency: $consistency,
+   706     5x              );
+   707     5x          });
    708             }
    709
    710             /**
    711              * @inheritDoc
    712              *
    713              * @throws Throwable
    714              */
    715             #[Override]
    716             public function readAssertions(
    717                 StoreInterface | string $store,
    718                 AuthorizationModelInterface | string $model,
    719             ): FailureInterface | SuccessInterface {
+   720     5x          return $this->withAssertionService(
+   721     5x              $store,
+   722     5x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   723     5x                  ->readAssertions(
+   724     5x                      authorizationModelId: self::getModelId($model),
+   725     5x                  ),
+   726     5x          );
    727             }
    728
    729             /**
    730              * @inheritDoc
    731              *
    732              * @throws Throwable
    733              */
    734             #[Override]
    735             public function readTuples(
    736                 StoreInterface | string $store,
    737                 ?TupleKeyInterface $tuple = null,
    738                 ?string $continuationToken = null,
    739                 ?int $pageSize = null,
    740                 ?Consistency $consistency = null,
    741             ): FailureInterface | SuccessInterface {
+   742    15x          return $this->runCall(function () use ($store, $tuple, $continuationToken, $pageSize, $consistency) {
+   743    15x              $tupleService = $this->getTupleService();
    744
+   745    15x              return $tupleService->read(
+   746    15x                  store: $store,
+   747    15x                  tupleKey: $tuple,
+   748    15x                  continuationToken: $continuationToken,
+   749    15x                  pageSize: $pageSize,
+   750    15x                  consistency: $consistency,
+   751    15x              );
+   752    15x          });
    753             }
    754
    755             /**
    756              * @inheritDoc
    757              *
    758              * @throws Throwable If request processing fails
    759              */
    760             #[Override]
    761             public function streamedListObjects(
    762                 StoreInterface | string $store,
    763                 AuthorizationModelInterface | string | null $model,
    764                 string $type,
    765                 string $relation,
    766                 string $user,
    767                 ?object $context = null,
    768                 ?TupleKeysInterface $contextualTuples = null,
    769                 ?Consistency $consistency = null,
    770             ): FailureInterface | SuccessInterface {
+   771    11x          return $this->runCall(function () use (
+   772    11x              $store,
+   773    11x              $model,
+   774    11x              $type,
+   775    11x              $relation,
+   776    11x              $user,
+   777    11x              $context,
+   778    11x              $contextualTuples,
+   779    11x              $consistency,
+   780    11x          ) {
+   781    11x              $authorizationService = $this->getAuthorizationService();
    782
+   783    11x              return $authorizationService->streamedListObjects(
+   784    11x                  store: $store,
+   785    11x                  model: $model,
+   786    11x                  type: $type,
+   787    11x                  relation: $relation,
+   788    11x                  user: $user,
+   789    11x                  context: $context,
+   790    11x                  contextualTuples: $contextualTuples,
+   791    11x                  consistency: $consistency,
+   792    11x              );
+   793    11x          });
    794             }
    795
    796             /**
    797              * @inheritDoc
    798              *
    799              * @throws Throwable
    800              */
    801             #[Override]
    802             public function tupleExists(
    803                 StoreInterface | string $store,
    804                 TupleKeyInterface $tuple,
    805             ): FailureInterface | SuccessInterface {
+   806    10x          return $this->runCall(function () use ($store, $tuple) {
+   807    10x              $tupleService = $this->getTupleService();
    808
+   809    10x              return $tupleService->exists(
+   810    10x                  store: $store,
+   811    10x                  user: $tuple->getUser(),
+   812    10x                  relation: $tuple->getRelation(),
+   813    10x                  object: $tuple->getObject(),
+   814    10x              );
+   815    10x          });
    816             }
    817
    818             /**
    819              * @inheritDoc
    820              *
    821              * @throws Throwable
    822              */
    823             #[Override]
    824             public function writeAssertions(
    825                 StoreInterface | string $store,
    826                 AuthorizationModelInterface | string $model,
    827                 AssertionsInterface $assertions,
    828             ): FailureInterface | SuccessInterface {
+   829     4x          return $this->withAssertionService(
+   830     4x              $store,
+   831     4x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   832     4x                  ->writeAssertions(
+   833     4x                      authorizationModelId: self::getModelId($model),
+   834     4x                      assertions: $assertions,
+   835     4x                  ),
+   836     4x          );
    837             }
    838
    839             /**
    840              * @inheritDoc
    841              *
    842              * @throws Throwable
    843              */
    844             #[Override]
    845             public function writeTuples(
    846                 StoreInterface | string $store,
    847                 AuthorizationModelInterface | string | null $model = null,
    848                 ?TupleKeysInterface $writes = null,
    849                 ?TupleKeysInterface $deletes = null,
    850                 bool $transactional = true,
    851                 int $maxParallelRequests = 1,
    852                 int $maxTuplesPerChunk = 100,
    853                 int $maxRetries = 0,
    854                 float $retryDelaySeconds = 1.0,
    855                 bool $stopOnFirstError = false,
    856                 ?OnDuplicateWrites $onDuplicateWrites = null,
    857                 ?OnMissingDeletes $onMissingDeletes = null,
    858             ): FailureInterface | SuccessInterface {
+   859    70x          return $this->runCall(function () use (
+   860    70x              $store,
+   861    70x              $model,
+   862    70x              $writes,
+   863    70x              $deletes,
+   864    70x              $transactional,
+   865    70x              $maxParallelRequests,
+   866    70x              $maxTuplesPerChunk,
+   867    70x              $maxRetries,
+   868    70x              $retryDelaySeconds,
+   869    70x              $stopOnFirstError,
+   870    70x              $onDuplicateWrites,
+   871    70x              $onMissingDeletes,
+   872    70x          ) {
+   873    70x              $tupleService = $this->getTupleService();
    874
+   875    70x              return $tupleService->writeBatch(
+   876    70x                  store: $store,
+   877    70x                  model: $model,
+   878    70x                  writes: $writes,
+   879    70x                  deletes: $deletes,
+   880    70x                  transactional: $transactional,
+   881    70x                  maxParallelRequests: $maxParallelRequests,
+   882    70x                  maxTuplesPerChunk: $maxTuplesPerChunk,
+   883    70x                  maxRetries: $maxRetries,
+   884    70x                  retryDelaySeconds: $retryDelaySeconds,
+   885    70x                  stopOnFirstError: $stopOnFirstError,
+   886    70x                  onDuplicateWrites: $onDuplicateWrites,
+   887    70x                  onMissingDeletes: $onMissingDeletes,
+   888    70x              );
+   889    70x          });
    890             }
    891
    892             /**
    893              * Get the authorization model ID from a given authorization model.
    894              *
    895              * If an instance of AuthorizationModelInterface is provided, the ID will be
    896              * retrieved from the object using the getId() method. Otherwise, the value
    897              * will be used as the authorization model ID.
    898              *
    899              * @param  AuthorizationModelInterface|string $model the authorization model to get the ID from
    900              * @return string                             the authorization model ID
    901              */
    902             private static function getModelId(AuthorizationModelInterface | string $model): string
    903             {
+   904    20x          if ($model instanceof AuthorizationModelInterface) {
+   905     3x              return $model->getId();
    906                 }
    907
+   908    17x          return $model;
    909             }
    910
    911             /**
    912              * Get the store ID from the given store.
    913              *
    914              * If the given store is an instance of StoreInterface, the ID will be retrieved
    915              * from the object using the getId() method. Otherwise, the given value will be
    916              * used as the store ID.
    917              *
    918              * @param  StoreInterface|string $store the store to get the ID from
    919              * @return string                the store ID
    920              */
    921             private static function getStoreId(StoreInterface | string $store): string
    922             {
+   923    51x          if ($store instanceof StoreInterface) {
+   924     3x              return $store->getId();
    925                 }
    926
+   927    48x          return $store;
    928             }
    929
    930             /**
    931              * Check that a base URL is a plain http or https URL.
    932              *
    933              * The URL is valid when HttpUrl accepts it (no whitespace or control character, an http
    934              * or https scheme and a non-empty host) and it carries no user info, query string or fragment.
    935              *
    936              * @param  string $url The configured base URL (for example 'https://api.fga.example/fga')
    937              * @return bool   True when the client can use the URL as its base
    938              */
    939             private static function isValidUrl(#[SensitiveParameter] string $url): bool
    940             {
+   941   448x          $parts = HttpUrl::parse($url);
    942
+   943   448x          return null !== $parts
+   944   448x              && ! isset($parts['user'])
+   945   448x              && ! isset($parts['pass'])
+   946   448x              && ! isset($parts['query'])
+   947   448x              && ! isset($parts['fragment']);
    948             }
    949
    950             /**
    951              * Show a rejected base URL without anything secret or unprintable in it.
    952              *
    953              * When an @ follows the first ? or #, user info holding a raw ? or # cannot be told apart
    954              * from a query holding an @, so only the scheme:// prefix and [redacted] are shown.
    955              * Otherwise the URL is cut at its first ? or #, every whitespace or control byte is
    956              * percent-encoded, and any user info is replaced with [redacted]. A URL that leaves
    957              * nothing to show is shown as [redacted].
    958              *
    959              * @param  string $url The rejected base URL (for example 'https://user:pass@api.fga.example?api_key=abc')
    960              * @return string The URL to show (for example 'https://[redacted]@api.fga.example')
    961              */
    962             private static function shownUrl(#[SensitiveParameter] string $url): string
    963             {
+   964    32x          $length = strcspn($url, '?#');
    965
+   966    32x          if (str_contains(substr($url, $length), '@')) {
+   967     7x              return HttpUrl::schemePrefix($url) . RequestRedactor::PLACEHOLDER;
    968                 }
    969
+   970    25x          $encoded = implode('', array_map(
+   971    25x              static fn (string $byte): string => 0x20 >= ord($byte) || 0x7F === ord($byte) ? rawurlencode($byte) : $byte,
+   972    25x              str_split(substr($url, 0, $length)),
+   973    25x          ));
+   974    25x          $shown = HttpUrl::withoutUserInfo($encoded);
    975
+   976    25x          return '' === $shown ? RequestRedactor::PLACEHOLDER : $shown;
    977             }
    978
    979             /**
    980              * Create authentication service.
    981              *
    982              * @throws LogicException If required services are not available
    983              */
    984             private function createAuthenticationService(): AuthenticationService
    985             {
+   986   375x          $telemetryService = $this->getTelemetryService();
    987
+   988   375x          return new AuthenticationService(
+   989   375x              $this->authentication,
+   990   375x              $telemetryService,
+   991   375x          );
    992             }
    993
    994             /**
    995              * Create authorization service.
    996              *
    997              * @throws LogicException If required services are not available
    998              */
    999             private function createAuthorizationService(): AuthorizationService
   1000             {
+  1001    60x          $httpService = $this->getHttpService();
   1002
+  1003    60x          return new AuthorizationService($httpService);
   1004             }
   1005
   1006             /**
   1007              * Create HTTP service.
   1008              *
   1009              * @throws LogicException If required services are not available
   1010              */
   1011             private function createHttpService(): HttpService
   1012             {
+  1013   375x          $eventDispatcher = $this->getEventDispatcher();
+  1014   375x          $authenticationService = $this->getAuthenticationService();
   1015
+  1016   375x          $requestManager = new RequestManager(
+  1017   375x              url: $this->url,
+  1018   375x              maxRetries: max(0, min($this->httpMaxRetries ?? 3, 15)),
+  1019   375x              authorizationHeader: null, // Authorization header will be resolved dynamically via authenticationService
+  1020   375x              httpClient: $this->httpClient(),
+  1021   375x              httpResponseFactory: $this->httpResponseFactory,
+  1022   375x              httpStreamFactory: $this->httpStreamFactory,
+  1023   375x              httpRequestFactory: $this->httpRequestFactory,
+  1024   375x              telemetry: $this->telemetry,
+  1025   375x              retryStrategy: $this->retryStrategy,
+  1026   375x              authenticationService: $authenticationService,
+  1027   375x          );
   1028
+  1029   375x          return new HttpService(
+  1030   375x              requestManager: $requestManager,
+  1031   375x              eventDispatcher: $eventDispatcher,
+  1032   375x              maxResponseBytes: max(1, $this->httpMaxResponseBytes),
+  1033   375x          );
   1034             }
   1035
   1036             /**
   1037              * Create store repository.
   1038              *
   1039              * @throws ClientThrowable
   1040              * @throws LogicException      If required services are not available
   1041              * @throws ReflectionException
   1042              */
   1043             private function createStoreRepository(): HttpStoreRepository
   1044             {
+  1045   183x          $httpService = $this->getHttpService();
+  1046   183x          $validator = $this->getSchemaValidator();
   1047
+  1048   183x          return new HttpStoreRepository($httpService, $validator);
   1049             }
   1050
   1051             /**
   1052              * Create store service.
   1053              *
   1054              * @throws LogicException If required services are not available
   1055              */
   1056             private function createStoreService(): StoreService
   1057             {
+  1058   183x          $storeRepository = $this->getStoreRepository();
   1059
+  1060   183x          return new StoreService($storeRepository);
   1061             }
   1062
   1063             /**
   1064              * Create telemetry service with event listeners.
   1065              *
   1066              * @throws LogicException If required services are not available
   1067              */
   1068             private function createTelemetryService(): TelemetryServiceInterface
   1069             {
+  1070   375x          $eventDispatcher = $this->getEventDispatcher();
+  1071   375x          $telemetryListener = $this->getTelemetryListener();
   1072
   1073                 // Register telemetry event listeners
+  1074   375x          $eventDispatcher->addListener(
+  1075   375x              'OpenFGA\\Events\\HttpRequestSentEvent',
+  1076   375x              static function (object $event) use ($telemetryListener): void {
+  1077   285x                  if ($event instanceof HttpRequestSentEvent) {
+  1078   285x                      $telemetryListener->onHttpRequestSent($event);
   1079                         }
+  1080   375x              },
+  1081   375x          );
+  1082   375x          $eventDispatcher->addListener(
+  1083   375x              'OpenFGA\\Events\\HttpResponseReceivedEvent',
+  1084   375x              static function (object $event) use ($telemetryListener): void {
+  1085   285x                  if ($event instanceof HttpResponseReceivedEvent) {
+  1086   285x                      $telemetryListener->onHttpResponseReceived($event);
   1087                         }
+  1088   375x              },
+  1089   375x          );
+  1090   375x          $eventDispatcher->addListener(
+  1091   375x              'OpenFGA\\Events\\OperationStartedEvent',
+  1092   375x              static function (object $event) use ($telemetryListener): void {
   1093                         if ($event instanceof OperationStartedEvent) {
   1094                             $telemetryListener->onOperationStarted($event);
   1095                         }
+  1096   375x              },
+  1097   375x          );
+  1098   375x          $eventDispatcher->addListener(
+  1099   375x              'OpenFGA\\Events\\OperationCompletedEvent',
+  1100   375x              static function (object $event) use ($telemetryListener): void {
   1101                         if ($event instanceof OperationCompletedEvent) {
   1102                             $telemetryListener->onOperationCompleted($event);
   1103                         }
+  1104   375x              },
+  1105   375x          );
   1106
+  1107   375x          return new EventAwareTelemetryService(
+  1108   375x              $this->telemetry,
+  1109   375x              $eventDispatcher,
+  1110   375x          );
   1111             }
   1112
   1113             /**
   1114              * Create tuple repository.
   1115              *
   1116              * @throws ClientThrowable
   1117              * @throws LogicException      If required services are not available
   1118              * @throws ReflectionException
   1119              */
   1120             private function createTupleRepository(): HttpTupleRepository
   1121             {
+  1122   115x          $httpService = $this->getHttpService();
+  1123   115x          $tupleFilterService = $this->getTupleFilterService();
+  1124   115x          $validator = $this->getSchemaValidator();
   1125
+  1126   115x          return new HttpTupleRepository($httpService, $tupleFilterService, $validator);
   1127             }
   1128
   1129             /**
   1130              * Build an assertion service for the specified store.
   1131              *
   1132              * @param StoreInterface|string $store The store to build the service for
   1133              *
   1134              * @throws ClientThrowable
   1135              * @throws LogicException      If the service is not available
   1136              * @throws ReflectionException
   1137              */
   1138             private function getAssertionServiceForStore(StoreInterface | string $store): AssertionService
   1139             {
+  1140    21x          return new AssertionService(
+  1141    21x              assertionRepository: new HttpAssertionRepository(
+  1142    21x                  httpService: $this->getHttpService(),
+  1143    21x                  validator: $this->getSchemaValidator(),
+  1144    21x                  storeId: self::getStoreId($store),
+  1145    21x              ),
+  1146    21x              language: $this->language,
+  1147    21x              authorizationService: $this->getAuthorizationService(),
+  1148    21x              storeId: self::getStoreId($store),
+  1149    21x              modelRepository: $this->getModelRepositoryForStore($store),
+  1150    21x          );
   1151             }
   1152
   1153             /**
   1154              * Get the authentication service instance.
   1155              *
   1156              * @throws LogicException If required services are not available
   1157              */
   1158             private function getAuthenticationService(): AuthenticationServiceInterface
   1159             {
+  1160   375x          return $this->authenticationService ??= $this->createAuthenticationService();
   1161             }
   1162
   1163             /**
   1164              * Get the authorization service instance.
   1165              *
   1166              * @throws LogicException If the service is not available
   1167              */
   1168             private function getAuthorizationService(): AuthorizationServiceInterface
   1169             {
+  1170    60x          return $this->authorizationService ??= $this->createAuthorizationService();
   1171             }
   1172
   1173             /**
   1174              * Get the event dispatcher instance.
   1175              */
   1176             private function getEventDispatcher(): EventDispatcherInterface
   1177             {
+  1178   375x          return $this->eventDispatcher ??= new EventDispatcher;
   1179             }
   1180
   1181             /**
   1182              * Get the HTTP service instance.
   1183              *
   1184              * @throws LogicException If the service is not available
   1185              */
   1186             private function getHttpService(): HttpServiceInterface
   1187             {
+  1188   379x          return $this->httpService ??= $this->createHttpService();
   1189             }
   1190
   1191             /**
   1192              * Build a model repository for the specified store.
   1193              *
   1194              * @param StoreInterface|string $store The store the repository reads and writes models in
   1195              *
   1196              * @throws ClientThrowable     If repository creation fails
   1197              * @throws LogicException      If the service is not available
   1198              * @throws ReflectionException If repository creation fails
   1199              */
   1200             private function getModelRepositoryForStore(StoreInterface | string $store): HttpModelRepository
   1201             {
+  1202    41x          return new HttpModelRepository(
+  1203    41x              httpService: $this->getHttpService(),
+  1204    41x              validator: $this->getSchemaValidator(),
+  1205    41x              storeId: self::getStoreId($store),
+  1206    41x          );
   1207             }
   1208
   1209             /**
   1210              * Build a model service for the specified store.
   1211              *
   1212              * @param StoreInterface|string $store The store to build the service for
   1213              *
   1214              * @throws ClientThrowable     If repository creation fails
   1215              * @throws LogicException      If the service is not available
   1216              * @throws ReflectionException If repository creation fails
   1217              */
   1218             private function getModelServiceForStore(StoreInterface | string $store): ModelService
   1219             {
+  1220    21x          return new ModelService(
+  1221    21x              modelRepository: $this->getModelRepositoryForStore($store),
+  1222    21x              language: $this->language,
+  1223    21x          );
   1224             }
   1225
   1226             /**
   1227              * Get the schema validator instance.
   1228              *
   1229              * @throws ClientThrowable
   1230              * @throws InvalidArgumentException
   1231              * @throws ReflectionException
   1232              */
   1233             private function getSchemaValidator(): SchemaValidatorInterface
   1234             {
+  1235   353x          if (! $this->schemaValidator instanceof SchemaValidatorInterface) {
+  1236   352x              $this->schemaValidator = AuthorizationModelSchemas::register(new SchemaValidator);
   1237                 }
   1238
+  1239   353x          return $this->schemaValidator;
   1240             }
   1241
   1242             /**
   1243              * Get the store repository instance.
   1244              *
   1245              * @throws LogicException If required services are not available
   1246              */
   1247             private function getStoreRepository(): StoreRepositoryInterface
   1248             {
+  1249   183x          return $this->storeRepository ??= $this->createStoreRepository();
   1250             }
   1251
   1252             /**
   1253              * Get the store service instance.
   1254              *
   1255              * @throws LogicException If the service is not available
   1256              */
   1257             private function getStoreService(): StoreServiceInterface
   1258             {
+  1259   183x          return $this->storeService ??= $this->createStoreService();
   1260             }
   1261
   1262             /**
   1263              * Get the telemetry listener instance.
   1264              */
   1265             private function getTelemetryListener(): TelemetryEventListenerInterface
   1266             {
+  1267   375x          return $this->telemetryListener ??= new TelemetryEventListener($this->telemetry);
   1268             }
   1269
   1270             /**
   1271              * Get the telemetry service instance.
   1272              *
   1273              * @throws LogicException If required services are not available
   1274              */
   1275             private function getTelemetryService(): TelemetryServiceInterface
   1276             {
+  1277   375x          return $this->telemetryService ??= $this->createTelemetryService();
   1278             }
   1279
   1280             /**
   1281              * Get the tuple filter service instance.
   1282              */
   1283             private function getTupleFilterService(): TupleFilterServiceInterface
   1284             {
+  1285   115x          return $this->tupleFilterService ??= new TupleFilterService;
   1286             }
   1287
   1288             /**
   1289              * Get the tuple repository instance.
   1290              *
   1291              * @throws LogicException If required services are not available
   1292              */
   1293             private function getTupleRepository(): TupleRepositoryInterface
   1294             {
+  1295   115x          return $this->tupleRepository ??= $this->createTupleRepository();
   1296             }
   1297
   1298             /**
   1299              * Get the tuple service instance, which every store shares.
   1300              *
   1301              * @throws LogicException If the service is not available
   1302              */
   1303             private function getTupleService(): TupleService
   1304             {
+  1305   115x          return $this->tupleService ??= new TupleService(
+  1306   115x              tupleRepository: $this->getTupleRepository(),
+  1307   115x              language: $this->language,
+  1308   115x          );
   1309             }
   1310
   1311             /**
   1312              * Read the PSR-18 client given to the constructor out of its SensitiveParameterValue.
   1313              *
   1314              * @throws LogicException If the held value is not a PSR-18 client
   1315              *
   1316              * @return HttpClientInterface|null The HTTP client you supplied, or null when the client discovers one
   1317              */
   1318             private function httpClient(): ?HttpClientInterface
   1319             {
+  1320   378x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
   1321             }
   1322
   1323             /**
   1324              * Read the request the HTTP service held as its last when the most recent call began.
   1325              *
   1326              * @throws LogicException If the held value is not a PSR-7 request
   1327              *
   1328              * @return HttpRequestInterface|null The request, or null when no call has begun or none had been sent before it
   1329              */
   1330             private function requestBeforeCall(): ?HttpRequestInterface
   1331             {
+  1332    20x          return null === $this->requestBeforeCall ? null : HeldValue::request($this->requestBeforeCall);
   1333             }
   1334
   1335             /**
   1336              * Run one API call of the client: mark where it begins, and run it in the client's language.
   1337              *
   1338              * Every API method of the client runs through here, so this is where a call begins. It
   1339              * records the request the HTTP service holds as its last, without building the service,
   1340              * so getLastRequest() and getLastResponse() report null until the call sends a request.
   1341              * It then sets the Translator's default locale to the client's configured language, runs
   1342              * the callback, and restores the original default locale, so any translation made during
   1343              * the call uses the client's language.
   1344              *
   1345              * @template T
   1346              *
   1347              * @param callable(): T $callback The work of the call, run with the client's language as the default locale
   1348              *
   1349              * @throws Throwable Any exception thrown by the callback is re-thrown after cleanup
   1350              *
   1351              * @return T The result of the callback
   1352              */
   1353             private function runCall(callable $callback)
   1354             {
+  1355   392x          $requestBeforeCall = $this->httpService?->getLastRequest();
+  1356   392x          $this->requestBeforeCall = null === $requestBeforeCall ? null : new SensitiveParameterValue($requestBeforeCall);
+  1357   392x          $originalLocale = Translator::getDefaultLocale();
   1358
   1359                 try {
+  1360   392x              $this->language->apply();
   1361
+  1362   392x              return $callback();
   1363                 } finally {
+  1364   392x              Translator::setDefaultLocale(locale: $originalLocale);
   1365                 }
   1366             }
   1367
   1368             /**
   1369              * Run an operation on the assertion service for a store, in the client's language.
   1370              *
   1371              * The service is built for the store inside runCall(). When it cannot be built, for
   1372              * example because the store ID is empty, the operation does not run and nothing is sent.
   1373              *
   1374              * @param StoreInterface|string                                                    $store     The store, or its ID
   1375              * @param callable(AssertionServiceInterface): (FailureInterface|SuccessInterface) $operation The call to make on
   1376              *                                                                                            the service
   1377              *
   1378              * @throws Throwable Anything the operation throws, after the language context is restored
   1379              *
   1380              * @return FailureInterface|SuccessInterface The operation's result, or a Failure with the ClientThrowable that
   1381              *                                           kept the service from being built
   1382              */
   1383             private function withAssertionService(
   1384                 StoreInterface | string $store,
   1385                 callable $operation,
   1386             ): FailureInterface | SuccessInterface {
+  1387    21x          return $this->runCall(function () use ($store, $operation): FailureInterface | SuccessInterface {
   1388                     try {
+  1389    21x                  $assertionService = $this->getAssertionServiceForStore($store);
+  1390     5x              } catch (ClientThrowable $clientThrowable) {
+  1391     5x                  return new Failure($clientThrowable);
   1392                     }
   1393
+  1394    16x              return $operation($assertionService);
+  1395    21x          });
   1396             }
   1397         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

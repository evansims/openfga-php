[evansims/openfga-php](../../README.md) / [src](README.md) / `Client.php`

# `src/Client.php`

**100.0%** of lines covered: 429 of 429.

[View on GitHub](https://github.com/evansims/openfga-php/blob/23954728a8bdd4d60fa11e75cd64014fbaca01a0/src/Client.php) at `2395472`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | no change | 100.0% | [#164 feat: cap maxParallelRequests and add httpMaxRetryAfterWait](https://github.com/evansims/openfga-php/pull/164) |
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
    143              * @param float|null                           $httpMaxRetryAfterWait The most seconds one request may spend waiting
    144              *                                                                    on Retry-After or backoff before resending a
    145              *                                                                    refused response (429, or 408, 422, 502, 503
    146              *                                                                    or 504 for one that is safe to repeat), for
    147              *                                                                    example 2.0. A wait that would go past it ends
    148              *                                                                    retrying and returns the refused response's
    149              *                                                                    failure. The limit applies to each HTTP
    150              *                                                                    request on its own, a token request included,
    151              *                                                                    not to a whole SDK call. Null sets no limit
    152              *                                                                    beyond httpMaxRetries and the 30-second cap on
    153              *                                                                    each wait; 0 turns off response retries.
    154              *
    155              * @throws ConfigurationException   If the URL is not an http or https URL with a host, or it carries user info,
    156              *                                  a query, a fragment, whitespace or a control character
    157              * @throws InvalidArgumentException If the URL or language parameter is empty
    158              * @throws ReflectionException      If exception location capture fails
    159              *
    160              * @see https://openfga.dev/docs/getting-started/setup-sdk-client Client configuration guide
    161              */
    162             public function __construct(
    163                 #[SensitiveParameter]
    164                 private readonly string $url,
    165                 private readonly ?AuthenticationInterface $authentication = null,
    166                 private readonly Language $language = Language::English,
    167                 private readonly ?int $httpMaxRetries = 3,
    168                 #[SensitiveParameter]
    169                 ?HttpClientInterface $httpClient = null,
    170                 private readonly ?ResponseFactoryInterface $httpResponseFactory = null,
    171                 private readonly ?StreamFactoryInterface $httpStreamFactory = null,
    172                 private readonly ?RequestFactoryInterface $httpRequestFactory = null,
    173                 private readonly ?TelemetryInterface $telemetry = null,
    174                 private readonly ?RetryStrategyInterface $retryStrategy = null,
    175                 private ?EventDispatcherInterface $eventDispatcher = null,
    176                 private ?AuthenticationServiceInterface $authenticationService = null,
    177                 private ?AuthorizationServiceInterface $authorizationService = null,
    178                 private ?HttpServiceInterface $httpService = null,
    179                 private ?SchemaValidatorInterface $schemaValidator = null,
    180                 private ?StoreRepositoryInterface $storeRepository = null,
    181                 private ?StoreServiceInterface $storeService = null,
    182                 private ?TelemetryEventListenerInterface $telemetryListener = null,
    183                 private ?TelemetryServiceInterface $telemetryService = null,
    184                 private ?TupleFilterServiceInterface $tupleFilterService = null,
    185                 private ?TupleRepositoryInterface $tupleRepository = null,
    186                 private readonly int $httpMaxResponseBytes = 16_777_216,
    187                 private readonly ?float $httpMaxRetryAfterWait = null,
    188             ) {
+   189   539x          if ('' === $url) {
+   190     1x              throw new InvalidArgumentException('URL is required and cannot be empty');
    191                 }
    192
+   193   538x          if (! self::isValidUrl($url)) {
+   194    32x              throw ConfigurationError::InvalidUrl->exception(context: ['url' => self::shownUrl($url)]);
    195                 }
    196
+   197   506x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
    198             }
    199
    200             /**
    201              * Show the client's settings, not the objects it holds, when it is dumped.
    202              *
    203              * print_r() and var_dump() call this, also when they print an exception trace that holds the client. A dump
    204              * shows the URL, the language, httpMaxRetries, httpMaxRetryAfterWait, httpMaxResponseBytes, and the type of the
    205              * authentication, HTTP client, retry strategy, and telemetry provider you supplied, or null for one you did not.
    206              * An anonymous class shows as its fully qualified parent class or first interface followed by @anonymous, for
    207              * example OpenFGA\Observability\TelemetryInterface@anonymous. Everything else the client holds is left out,
    208              * including the PSR-17 factories, the event dispatcher, and any service or repository you passed in, so nothing
    209              * your HTTP client keeps, such as the requests it recorded, appears. httpMaxRetries, httpMaxRetryAfterWait, and
    210              * httpMaxResponseBytes are shown as given to the constructor, not as clamped for use; a null httpMaxRetries means
    211              * the default of 3 applies.
    212              * var_export(), an (array) cast, and the dump() and dd() functions of symfony/var-dumper read the object's
    213              * properties directly, and dump() adds this array on top. They see the settings, the services and
    214              * collaborators the client holds, and a SensitiveParameterValue in place of the HTTP client you supplied, so
    215              * neither that client nor the requests it kept appear. The SDK's request manager hides the HTTP client the same
    216              * way, and the SDK's authentication strategies hide their credentials; an authentication object of your own is
    217              * shown as it presents itself. serialize() of a client that was given an HTTP client throws, because a
    218              * SensitiveParameterValue cannot be serialized.
    219              *
    220              * @throws LogicException If the held HTTP client is not a PSR-18 client
    221              *
    222              * @return array{
    223              *     url: string,
    224              *     language: string,
    225              *     httpMaxRetries: int|null,
    226              *     httpMaxRetryAfterWait: float|null,
    227              *     httpMaxResponseBytes: int,
    228              *     authentication: string|null,
    229              *     httpClient: string|null,
    230              *     retryStrategy: string|null,
    231              *     telemetry: string|null,
    232              * } The settings (for example 'httpMaxRetries' => 3) and collaborator types, or null for one not given
    233              */
    234             public function __debugInfo(): array
    235             {
+   236    50x          return [
+   237    50x              'url' => $this->url,
+   238    50x              'language' => $this->language->value,
+   239    50x              'httpMaxRetries' => $this->httpMaxRetries,
+   240    50x              'httpMaxRetryAfterWait' => $this->httpMaxRetryAfterWait,
+   241    50x              'httpMaxResponseBytes' => $this->httpMaxResponseBytes,
+   242    50x              'authentication' => null === $this->authentication ? null : get_debug_type($this->authentication),
+   243    50x              'httpClient' => null === $this->httpClient ? null : get_debug_type($this->httpClient()),
+   244    50x              'retryStrategy' => null === $this->retryStrategy ? null : get_debug_type($this->retryStrategy),
+   245    50x              'telemetry' => null === $this->telemetry ? null : get_debug_type($this->telemetry),
+   246    50x          ];
    247             }
    248
    249             /**
    250              * @inheritDoc
    251              *
    252              * @experimental Experimental in OpenFGA; may change in a minor release.
    253              */
    254             #[Override]
    255             public function authZen(): AuthZenInterface
    256             {
+   257    73x          return new AuthZen(
+   258    73x              getHttpService: $this->getHttpService(...),
+   259    73x              getSchemaValidator: $this->getSchemaValidator(...),
+   260    73x              runCall: $this->runCall(...),
+   261    73x          );
    262             }
    263
    264             /**
    265              * @inheritDoc
    266              *
    267              * @throws Throwable
    268              */
    269             #[Override]
    270             public function batchCheck(
    271                 StoreInterface | string $store,
    272                 AuthorizationModelInterface | string | null $model,
    273                 BatchCheckItemsInterface $checks,
    274                 ?Consistency $consistency = null,
    275             ): FailureInterface | SuccessInterface {
+   276     8x          return $this->runCall(function () use ($store, $model, $checks, $consistency) {
+   277     8x              $authorizationService = $this->getAuthorizationService();
    278
+   279     8x              return $authorizationService->batchCheck(
+   280     8x                  store: $store,
+   281     8x                  model: $model,
+   282     8x                  checks: $checks,
+   283     8x                  consistency: $consistency,
+   284     8x              );
+   285     8x          });
    286             }
    287
    288             /**
    289              * @inheritDoc
    290              *
    291              * @throws Throwable
    292              */
    293             #[Override]
    294             public function check(
    295                 StoreInterface | string $store,
    296                 AuthorizationModelInterface | string | null $model,
    297                 TupleKeyInterface $tuple,
    298                 ?bool $trace = null,
    299                 ?object $context = null,
    300                 ?TupleKeysInterface $contextualTuples = null,
    301                 ?Consistency $consistency = null,
    302             ): FailureInterface | SuccessInterface {
+   303     8x          return $this->runCall(function () use (
+   304     8x              $store,
+   305     8x              $model,
+   306     8x              $tuple,
+   307     8x              $trace,
+   308     8x              $context,
+   309     8x              $contextualTuples,
+   310     8x              $consistency,
+   311     8x          ) {
+   312     8x              $authorizationService = $this->getAuthorizationService();
    313
+   314     8x              return $authorizationService->check(
+   315     8x                  store: $store,
+   316     8x                  model: $model,
+   317     8x                  tupleKey: $tuple,
+   318     8x                  trace: $trace,
+   319     8x                  context: $context,
+   320     8x                  contextualTuples: $contextualTuples,
+   321     8x                  consistency: $consistency,
+   322     8x              );
+   323     8x          });
    324             }
    325
    326             /**
    327              * @inheritDoc
    328              *
    329              * @throws Throwable
    330              */
    331             #[Override]
    332             public function createAuthorizationModel(
    333                 StoreInterface | string $store,
    334                 TypeDefinitionsInterface $typeDefinitions,
    335                 ?ConditionsInterface $conditions = null,
    336                 SchemaVersion $schemaVersion = SchemaVersion::V1_1,
    337             ): FailureInterface | SuccessInterface {
+   338     4x          return $this->runCall(function () use ($store, $typeDefinitions, $conditions, $schemaVersion) {
+   339     4x              $modelService = $this->getModelServiceForStore($store);
    340
+   341     4x              return $modelService->createModel(
+   342     4x                  typeDefinitions: $typeDefinitions,
+   343     4x                  conditions: $conditions,
+   344     4x                  schemaVersion: $schemaVersion,
+   345     4x              );
+   346     4x          });
    347             }
    348
    349             /**
    350              * @inheritDoc
    351              *
    352              * @throws Throwable
    353              */
    354             #[Override]
    355             public function createStore(
    356                 string $name,
    357             ): FailureInterface | SuccessInterface {
+   358     5x          return $this->runCall(function () use ($name) {
+   359     5x              $storeService = $this->getStoreService();
    360
+   361     5x              return $storeService->createStore(
+   362     5x                  name: $name,
+   363     5x              );
+   364     5x          });
    365             }
    366
    367             /**
    368              * @inheritDoc
    369              *
    370              * @throws Throwable
    371              */
    372             #[Override]
    373             public function deleteStore(
    374                 StoreInterface | string $store,
    375             ): FailureInterface | SuccessInterface {
+   376     3x          return $this->runCall(function () use ($store) {
+   377     3x              $storeService = $this->getStoreService();
+   378     3x              $storeId = self::getStoreId($store);
    379
+   380     3x              return $storeService->deleteStore(
+   381     3x                  storeId: $storeId,
+   382     3x              );
+   383     3x          });
    384             }
    385
    386             /**
    387              * @inheritDoc
    388              *
    389              * @throws Throwable
    390              */
    391             #[Override]
    392             public function dsl(string $dsl): FailureInterface | SuccessInterface
    393             {
+   394    16x          return $this->runCall(function () use ($dsl) {
    395                     try {
+   396    16x                  $validator = $this->getSchemaValidator();
    397
+   398    16x                  return new Success(value: Transformer::fromDsl(
+   399    16x                      dsl: $dsl,
+   400    16x                      validator: $validator,
+   401    16x                  ));
+   402     6x              } catch (Throwable $throwable) {
+   403     6x                  return new Failure(error: $throwable);
    404                     }
+   405    16x          });
    406             }
    407
    408             /**
    409              * @inheritDoc
    410              *
    411              * @throws Throwable
    412              */
    413             #[Override]
    414             public function executeAssertions(
    415                 StoreInterface | string $store,
    416                 AuthorizationModelInterface | string $model,
    417                 ?AssertionsInterface $assertions = null,
    418             ): FailureInterface | SuccessInterface {
+   419     9x          return $this->withAssertionService(
+   420     9x              $store,
+   421     9x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   422     9x                  ->executeAssertions(
+   423     9x                      authorizationModelId: self::getModelId($model),
+   424     9x                      assertions: $assertions,
+   425     9x                  ),
+   426     9x          );
    427             }
    428
    429             /**
    430              * @inheritDoc
    431              *
    432              * @throws Throwable
    433              */
    434             #[Override]
    435             public function expand(
    436                 StoreInterface | string $store,
    437                 TupleKeyInterface $tuple,
    438                 AuthorizationModelInterface | string | null $model = null,
    439                 ?TupleKeysInterface $contextualTuples = null,
    440                 ?Consistency $consistency = null,
    441             ): FailureInterface | SuccessInterface {
+   442     4x          return $this->runCall(function () use ($store, $tuple, $model, $contextualTuples, $consistency) {
+   443     4x              $authorizationService = $this->getAuthorizationService();
    444
+   445     4x              return $authorizationService->expand(
+   446     4x                  store: $store,
+   447     4x                  tupleKey: $tuple,
+   448     4x                  model: $model,
+   449     4x                  contextualTuples: $contextualTuples,
+   450     4x                  consistency: $consistency,
+   451     4x              );
+   452     4x          });
    453             }
    454
    455             /**
    456              * @inheritDoc
    457              *
    458              * @throws Throwable
    459              */
    460             #[Override]
    461             public function getAssertionStatistics(
    462                 StoreInterface | string $store,
    463                 AuthorizationModelInterface | string $model,
    464             ): FailureInterface | SuccessInterface {
+   465     3x          return $this->withAssertionService(
+   466     3x              $store,
+   467     3x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   468     3x                  ->getAssertionStatistics(
+   469     3x                      store: $store,
+   470     3x                      authorizationModelId: self::getModelId($model),
+   471     3x                  ),
+   472     3x          );
    473             }
    474
    475             /**
    476              * @inheritDoc
    477              *
    478              * @throws Throwable
    479              */
    480             #[Override]
    481             public function getAuthorizationModel(
    482                 StoreInterface | string $store,
    483                 AuthorizationModelInterface | string $model,
    484             ): FailureInterface | SuccessInterface {
+   485     4x          return $this->runCall(function () use ($store, $model) {
+   486     4x              $modelService = $this->getModelServiceForStore($store);
+   487     4x              $modelId = self::getModelId($model);
    488
+   489     4x              return $modelService->findModel(
+   490     4x                  modelId: $modelId,
+   491     4x              );
+   492     4x          });
    493             }
    494
    495             /**
    496              * Get the configured language for i18n translations.
    497              *
    498              * @return string The configured language code
    499              */
    500             public function getLanguage(): string
    501             {
+   502     3x          return $this->language->locale();
    503             }
    504
    505             /**
    506              * Get the configured language enum for type-safe access.
    507              *
    508              * Returns the Language enum representing the currently configured
    509              * language, providing access to language metadata and type-safe operations.
    510              *
    511              * @return Language The configured language enum
    512              */
    513             public function getLanguageEnum(): Language
    514             {
+   515     1x          return $this->language;
    516             }
    517
    518             /**
    519              * @inheritDoc
    520              *
    521              * @throws LogicException If HTTP service is not available
    522              */
    523             #[Override]
    524             public function getLastRequest(): ?HttpRequestInterface
    525             {
+   526    27x          $request = $this->getHttpService()->getLastRequest();
    527
+   528    27x          return $request === $this->requestBeforeCall() ? null : $request;
    529             }
    530
    531             /**
    532              * @inheritDoc
    533              *
    534              * @throws LogicException If HTTP service is not available
    535              */
    536             #[Override]
    537             public function getLastResponse(): ?HttpResponseInterface
    538             {
+   539    16x          if (null === $this->getLastRequest()) {
+   540     6x              return null;
    541                 }
    542
+   543    12x          return $this->getHttpService()->getLastResponse();
    544             }
    545
    546             /**
    547              * @inheritDoc
    548              *
    549              * @throws Throwable
    550              */
    551             #[Override]
    552             public function getStore(
    553                 StoreInterface | string $store,
    554             ): FailureInterface | SuccessInterface {
+   555    14x          return $this->runCall(function () use ($store) {
+   556    14x              $storeService = $this->getStoreService();
+   557    14x              $storeId = self::getStoreId($store);
    558
+   559    14x              return $storeService->findStore(
+   560    14x                  storeId: $storeId,
+   561    14x              );
+   562    14x          });
    563             }
    564
    565             /**
    566              * @inheritDoc
    567              *
    568              * @throws Throwable
    569              */
    570             #[Override]
    571             public function getTupleStatistics(
    572                 StoreInterface | string $store,
    573                 ?int $maxItems = null,
    574             ): FailureInterface | SuccessInterface {
+   575     8x          return $this->runCall(function () use ($store, $maxItems) {
+   576     8x              $tupleService = $this->getTupleService();
    577
+   578     8x              return $tupleService->getStatistics(
+   579     8x                  store: $store,
+   580     8x                  maxItems: $maxItems,
+   581     8x              );
+   582     8x          });
    583             }
    584
    585             /**
    586              * @inheritDoc
    587              *
    588              * @throws Throwable
    589              */
    590             #[Override]
    591             public function listAuthorizationModels(
    592                 StoreInterface | string $store,
    593                 ?string $continuationToken = null,
    594                 ?int $pageSize = null,
    595             ): FailureInterface | SuccessInterface {
+   596    13x          return $this->runCall(function () use ($store, $continuationToken, $pageSize) {
+   597    13x              if (null !== $pageSize && 0 >= $pageSize) {
+   598     1x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_PAGE_SIZE_INVALID, ['className' => 'Client::listAuthorizationModels'])]);
    599                     }
    600
+   601    13x              $modelService = $this->getModelServiceForStore($store);
    602
+   603    13x              return $modelService->listAllModels(
+   604    13x                  continuationToken: $continuationToken,
+   605    13x                  pageSize: $pageSize,
+   606    13x              );
+   607    13x          });
    608             }
    609
    610             /**
    611              * @inheritDoc
    612              *
    613              * @throws Throwable
    614              */
    615             #[Override]
    616             public function listObjects(
    617                 StoreInterface | string $store,
    618                 AuthorizationModelInterface | string | null $model,
    619                 string $type,
    620                 string $relation,
    621                 string $user,
    622                 ?object $context = null,
    623                 ?TupleKeysInterface $contextualTuples = null,
    624                 ?Consistency $consistency = null,
    625             ): FailureInterface | SuccessInterface {
+   626     4x          return $this->runCall(function () use (
+   627     4x              $store,
+   628     4x              $model,
+   629     4x              $type,
+   630     4x              $relation,
+   631     4x              $user,
+   632     4x              $context,
+   633     4x              $contextualTuples,
+   634     4x              $consistency,
+   635     4x          ) {
+   636     4x              $authorizationService = $this->getAuthorizationService();
    637
+   638     4x              return $authorizationService->listObjects(
+   639     4x                  store: $store,
+   640     4x                  model: $model,
+   641     4x                  type: $type,
+   642     4x                  relation: $relation,
+   643     4x                  user: $user,
+   644     4x                  context: $context,
+   645     4x                  contextualTuples: $contextualTuples,
+   646     4x                  consistency: $consistency,
+   647     4x              );
+   648     4x          });
    649             }
    650
    651             /**
    652              * @inheritDoc
    653              *
    654              * @throws Throwable
    655              */
    656             #[Override]
    657             public function listStores(
    658                 ?string $continuationToken = null,
    659                 ?int $pageSize = null,
    660                 ?string $name = null,
    661             ): FailureInterface | SuccessInterface {
+   662   182x          return $this->runCall(function () use ($continuationToken, $pageSize, $name) {
+   663   182x              $storeService = $this->getStoreService();
    664
    665                     // Always use the pagination-aware method that returns ListStoresResponse
+   666   182x              return $storeService->listStores(
+   667   182x                  continuationToken: $continuationToken,
+   668   182x                  pageSize: $pageSize,
+   669   182x                  name: $name,
+   670   182x              );
+   671   182x          });
    672             }
    673
    674             /**
    675              * @inheritDoc
    676              *
    677              * @throws Throwable
    678              */
    679             #[Override]
    680             public function listTupleChanges(
    681                 StoreInterface | string $store,
    682                 ?string $continuationToken = null,
    683                 ?int $pageSize = null,
    684                 ?string $type = null,
    685                 ?DateTimeImmutable $startTime = null,
    686             ): FailureInterface | SuccessInterface {
+   687    12x          return $this->runCall(function () use ($store, $continuationToken, $pageSize, $type, $startTime) {
+   688    12x              $tupleService = $this->getTupleService();
    689
+   690    12x              return $tupleService->listChanges(
+   691    12x                  store: $store,
+   692    12x                  type: $type,
+   693    12x                  startTime: $startTime,
+   694    12x                  continuationToken: $continuationToken,
+   695    12x                  pageSize: $pageSize,
+   696    12x              );
+   697    12x          });
    698             }
    699
    700             /**
    701              * @inheritDoc
    702              *
    703              * @throws Throwable
    704              */
    705             #[Override]
    706             public function listUsers(
    707                 StoreInterface | string $store,
    708                 AuthorizationModelInterface | string | null $model,
    709                 string $object,
    710                 string $relation,
    711                 UserTypeFiltersInterface $userFilters,
    712                 ?object $context = null,
    713                 ?TupleKeysInterface $contextualTuples = null,
    714                 ?Consistency $consistency = null,
    715             ): FailureInterface | SuccessInterface {
+   716     5x          return $this->runCall(function () use (
+   717     5x              $store,
+   718     5x              $model,
+   719     5x              $object,
+   720     5x              $relation,
+   721     5x              $userFilters,
+   722     5x              $context,
+   723     5x              $contextualTuples,
+   724     5x              $consistency,
+   725     5x          ) {
+   726     5x              $authorizationService = $this->getAuthorizationService();
    727
+   728     5x              return $authorizationService->listUsers(
+   729     5x                  store: $store,
+   730     5x                  model: $model,
+   731     5x                  object: $object,
+   732     5x                  relation: $relation,
+   733     5x                  userFilters: $userFilters,
+   734     5x                  context: $context,
+   735     5x                  contextualTuples: $contextualTuples,
+   736     5x                  consistency: $consistency,
+   737     5x              );
+   738     5x          });
    739             }
    740
    741             /**
    742              * @inheritDoc
    743              *
    744              * @throws Throwable
    745              */
    746             #[Override]
    747             public function readAssertions(
    748                 StoreInterface | string $store,
    749                 AuthorizationModelInterface | string $model,
    750             ): FailureInterface | SuccessInterface {
+   751     5x          return $this->withAssertionService(
+   752     5x              $store,
+   753     5x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   754     5x                  ->readAssertions(
+   755     5x                      authorizationModelId: self::getModelId($model),
+   756     5x                  ),
+   757     5x          );
    758             }
    759
    760             /**
    761              * @inheritDoc
    762              *
    763              * @throws Throwable
    764              */
    765             #[Override]
    766             public function readTuples(
    767                 StoreInterface | string $store,
    768                 ?TupleKeyInterface $tuple = null,
    769                 ?string $continuationToken = null,
    770                 ?int $pageSize = null,
    771                 ?Consistency $consistency = null,
    772             ): FailureInterface | SuccessInterface {
+   773    15x          return $this->runCall(function () use ($store, $tuple, $continuationToken, $pageSize, $consistency) {
+   774    15x              $tupleService = $this->getTupleService();
    775
+   776    15x              return $tupleService->read(
+   777    15x                  store: $store,
+   778    15x                  tupleKey: $tuple,
+   779    15x                  continuationToken: $continuationToken,
+   780    15x                  pageSize: $pageSize,
+   781    15x                  consistency: $consistency,
+   782    15x              );
+   783    15x          });
    784             }
    785
    786             /**
    787              * @inheritDoc
    788              *
    789              * @throws Throwable If request processing fails
    790              */
    791             #[Override]
    792             public function streamedListObjects(
    793                 StoreInterface | string $store,
    794                 AuthorizationModelInterface | string | null $model,
    795                 string $type,
    796                 string $relation,
    797                 string $user,
    798                 ?object $context = null,
    799                 ?TupleKeysInterface $contextualTuples = null,
    800                 ?Consistency $consistency = null,
    801             ): FailureInterface | SuccessInterface {
+   802    11x          return $this->runCall(function () use (
+   803    11x              $store,
+   804    11x              $model,
+   805    11x              $type,
+   806    11x              $relation,
+   807    11x              $user,
+   808    11x              $context,
+   809    11x              $contextualTuples,
+   810    11x              $consistency,
+   811    11x          ) {
+   812    11x              $authorizationService = $this->getAuthorizationService();
    813
+   814    11x              return $authorizationService->streamedListObjects(
+   815    11x                  store: $store,
+   816    11x                  model: $model,
+   817    11x                  type: $type,
+   818    11x                  relation: $relation,
+   819    11x                  user: $user,
+   820    11x                  context: $context,
+   821    11x                  contextualTuples: $contextualTuples,
+   822    11x                  consistency: $consistency,
+   823    11x              );
+   824    11x          });
    825             }
    826
    827             /**
    828              * @inheritDoc
    829              *
    830              * @throws Throwable
    831              */
    832             #[Override]
    833             public function tupleExists(
    834                 StoreInterface | string $store,
    835                 TupleKeyInterface $tuple,
    836             ): FailureInterface | SuccessInterface {
+   837    10x          return $this->runCall(function () use ($store, $tuple) {
+   838    10x              $tupleService = $this->getTupleService();
    839
+   840    10x              return $tupleService->exists(
+   841    10x                  store: $store,
+   842    10x                  user: $tuple->getUser(),
+   843    10x                  relation: $tuple->getRelation(),
+   844    10x                  object: $tuple->getObject(),
+   845    10x              );
+   846    10x          });
    847             }
    848
    849             /**
    850              * @inheritDoc
    851              *
    852              * @throws Throwable
    853              */
    854             #[Override]
    855             public function writeAssertions(
    856                 StoreInterface | string $store,
    857                 AuthorizationModelInterface | string $model,
    858                 AssertionsInterface $assertions,
    859             ): FailureInterface | SuccessInterface {
+   860     4x          return $this->withAssertionService(
+   861     4x              $store,
+   862     4x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   863     4x                  ->writeAssertions(
+   864     4x                      authorizationModelId: self::getModelId($model),
+   865     4x                      assertions: $assertions,
+   866     4x                  ),
+   867     4x          );
    868             }
    869
    870             /**
    871              * @inheritDoc
    872              *
    873              * @throws Throwable
    874              */
    875             #[Override]
    876             public function writeTuples(
    877                 StoreInterface | string $store,
    878                 AuthorizationModelInterface | string | null $model = null,
    879                 ?TupleKeysInterface $writes = null,
    880                 ?TupleKeysInterface $deletes = null,
    881                 bool $transactional = true,
    882                 int $maxParallelRequests = 1,
    883                 int $maxTuplesPerChunk = 100,
    884                 int $maxRetries = 0,
    885                 float $retryDelaySeconds = 1.0,
    886                 bool $stopOnFirstError = false,
    887                 ?OnDuplicateWrites $onDuplicateWrites = null,
    888                 ?OnMissingDeletes $onMissingDeletes = null,
    889             ): FailureInterface | SuccessInterface {
+   890    71x          return $this->runCall(function () use (
+   891    71x              $store,
+   892    71x              $model,
+   893    71x              $writes,
+   894    71x              $deletes,
+   895    71x              $transactional,
+   896    71x              $maxParallelRequests,
+   897    71x              $maxTuplesPerChunk,
+   898    71x              $maxRetries,
+   899    71x              $retryDelaySeconds,
+   900    71x              $stopOnFirstError,
+   901    71x              $onDuplicateWrites,
+   902    71x              $onMissingDeletes,
+   903    71x          ) {
+   904    71x              $tupleService = $this->getTupleService();
    905
+   906    71x              return $tupleService->writeBatch(
+   907    71x                  store: $store,
+   908    71x                  model: $model,
+   909    71x                  writes: $writes,
+   910    71x                  deletes: $deletes,
+   911    71x                  transactional: $transactional,
+   912    71x                  maxParallelRequests: $maxParallelRequests,
+   913    71x                  maxTuplesPerChunk: $maxTuplesPerChunk,
+   914    71x                  maxRetries: $maxRetries,
+   915    71x                  retryDelaySeconds: $retryDelaySeconds,
+   916    71x                  stopOnFirstError: $stopOnFirstError,
+   917    71x                  onDuplicateWrites: $onDuplicateWrites,
+   918    71x                  onMissingDeletes: $onMissingDeletes,
+   919    71x              );
+   920    71x          });
    921             }
    922
    923             /**
    924              * Get the authorization model ID from a given authorization model.
    925              *
    926              * If an instance of AuthorizationModelInterface is provided, the ID will be
    927              * retrieved from the object using the getId() method. Otherwise, the value
    928              * will be used as the authorization model ID.
    929              *
    930              * @param  AuthorizationModelInterface|string $model the authorization model to get the ID from
    931              * @return string                             the authorization model ID
    932              */
    933             private static function getModelId(AuthorizationModelInterface | string $model): string
    934             {
+   935    20x          if ($model instanceof AuthorizationModelInterface) {
+   936     3x              return $model->getId();
    937                 }
    938
+   939    17x          return $model;
    940             }
    941
    942             /**
    943              * Get the store ID from the given store.
    944              *
    945              * If the given store is an instance of StoreInterface, the ID will be retrieved
    946              * from the object using the getId() method. Otherwise, the given value will be
    947              * used as the store ID.
    948              *
    949              * @param  StoreInterface|string $store the store to get the ID from
    950              * @return string                the store ID
    951              */
    952             private static function getStoreId(StoreInterface | string $store): string
    953             {
+   954    58x          if ($store instanceof StoreInterface) {
+   955     3x              return $store->getId();
    956                 }
    957
+   958    55x          return $store;
    959             }
    960
    961             /**
    962              * Check that a base URL is a plain http or https URL.
    963              *
    964              * The URL is valid when HttpUrl accepts it (no whitespace or control character, an http
    965              * or https scheme and a non-empty host) and it carries no user info, query string or fragment.
    966              *
    967              * @param  string $url The configured base URL (for example 'https://api.fga.example/fga')
    968              * @return bool   True when the client can use the URL as its base
    969              */
    970             private static function isValidUrl(#[SensitiveParameter] string $url): bool
    971             {
+   972   538x          $parts = HttpUrl::parse($url);
    973
+   974   538x          return null !== $parts
+   975   538x              && ! isset($parts['user'])
+   976   538x              && ! isset($parts['pass'])
+   977   538x              && ! isset($parts['query'])
+   978   538x              && ! isset($parts['fragment']);
    979             }
    980
    981             /**
    982              * Show a rejected base URL without anything secret or unprintable in it.
    983              *
    984              * When an @ follows the first ? or #, user info holding a raw ? or # cannot be told apart
    985              * from a query holding an @, so only the scheme:// prefix and [redacted] are shown.
    986              * Otherwise the URL is cut at its first ? or #, every whitespace or control byte is
    987              * percent-encoded, and any user info is replaced with [redacted]. A URL that leaves
    988              * nothing to show is shown as [redacted].
    989              *
    990              * @param  string $url The rejected base URL (for example 'https://user:pass@api.fga.example?api_key=abc')
    991              * @return string The URL to show (for example 'https://[redacted]@api.fga.example')
    992              */
    993             private static function shownUrl(#[SensitiveParameter] string $url): string
    994             {
+   995    32x          $length = strcspn($url, '?#');
    996
+   997    32x          if (str_contains(substr($url, $length), '@')) {
+   998     7x              return HttpUrl::schemePrefix($url) . RequestRedactor::PLACEHOLDER;
    999                 }
   1000
+  1001    25x          $encoded = implode('', array_map(
+  1002    25x              static fn (string $byte): string => 0x20 >= ord($byte) || 0x7F === ord($byte) ? rawurlencode($byte) : $byte,
+  1003    25x              str_split(substr($url, 0, $length)),
+  1004    25x          ));
+  1005    25x          $shown = HttpUrl::withoutUserInfo($encoded);
   1006
+  1007    25x          return '' === $shown ? RequestRedactor::PLACEHOLDER : $shown;
   1008             }
   1009
   1010             /**
   1011              * Create authentication service.
   1012              *
   1013              * @throws LogicException If required services are not available
   1014              */
   1015             private function createAuthenticationService(): AuthenticationService
   1016             {
+  1017   436x          $telemetryService = $this->getTelemetryService();
   1018
+  1019   436x          return new AuthenticationService(
+  1020   436x              $this->authentication,
+  1021   436x              $telemetryService,
+  1022   436x          );
   1023             }
   1024
   1025             /**
   1026              * Create authorization service.
   1027              *
   1028              * @throws LogicException If required services are not available
   1029              */
   1030             private function createAuthorizationService(): AuthorizationService
   1031             {
+  1032    61x          $httpService = $this->getHttpService();
   1033
+  1034    61x          return new AuthorizationService($httpService);
   1035             }
   1036
   1037             /**
   1038              * Create HTTP service.
   1039              *
   1040              * @throws LogicException If required services are not available
   1041              */
   1042             private function createHttpService(): HttpService
   1043             {
+  1044   436x          $eventDispatcher = $this->getEventDispatcher();
+  1045   436x          $authenticationService = $this->getAuthenticationService();
   1046
+  1047   436x          $requestManager = new RequestManager(
+  1048   436x              url: $this->url,
+  1049   436x              maxRetries: max(0, min($this->httpMaxRetries ?? 3, 15)),
+  1050   436x              authorizationHeader: null, // Authorization header will be resolved dynamically via authenticationService
+  1051   436x              httpClient: $this->httpClient(),
+  1052   436x              httpResponseFactory: $this->httpResponseFactory,
+  1053   436x              httpStreamFactory: $this->httpStreamFactory,
+  1054   436x              httpRequestFactory: $this->httpRequestFactory,
+  1055   436x              telemetry: $this->telemetry,
+  1056   436x              retryStrategy: $this->retryStrategy,
+  1057   436x              authenticationService: $authenticationService,
+  1058   436x              maxRetryAfterWait: $this->httpMaxRetryAfterWait,
+  1059   436x          );
   1060
+  1061   436x          return new HttpService(
+  1062   436x              requestManager: $requestManager,
+  1063   436x              eventDispatcher: $eventDispatcher,
+  1064   436x              maxResponseBytes: max(1, $this->httpMaxResponseBytes),
+  1065   436x          );
   1066             }
   1067
   1068             /**
   1069              * Create store repository.
   1070              *
   1071              * @throws ClientThrowable
   1072              * @throws LogicException      If required services are not available
   1073              * @throws ReflectionException
   1074              */
   1075             private function createStoreRepository(): HttpStoreRepository
   1076             {
+  1077   202x          $httpService = $this->getHttpService();
+  1078   202x          $validator = $this->getSchemaValidator();
   1079
+  1080   202x          return new HttpStoreRepository($httpService, $validator);
   1081             }
   1082
   1083             /**
   1084              * Create store service.
   1085              *
   1086              * @throws LogicException If required services are not available
   1087              */
   1088             private function createStoreService(): StoreService
   1089             {
+  1090   202x          $storeRepository = $this->getStoreRepository();
   1091
+  1092   202x          return new StoreService($storeRepository);
   1093             }
   1094
   1095             /**
   1096              * Create telemetry service with event listeners.
   1097              *
   1098              * @throws LogicException If required services are not available
   1099              */
   1100             private function createTelemetryService(): TelemetryServiceInterface
   1101             {
+  1102   436x          $eventDispatcher = $this->getEventDispatcher();
+  1103   436x          $telemetryListener = $this->getTelemetryListener();
   1104
   1105                 // Register telemetry event listeners
+  1106   436x          $eventDispatcher->addListener(
+  1107   436x              'OpenFGA\\Events\\HttpRequestSentEvent',
+  1108   436x              static function (object $event) use ($telemetryListener): void {
+  1109   346x                  if ($event instanceof HttpRequestSentEvent) {
+  1110   346x                      $telemetryListener->onHttpRequestSent($event);
   1111                         }
+  1112   436x              },
+  1113   436x          );
+  1114   436x          $eventDispatcher->addListener(
+  1115   436x              'OpenFGA\\Events\\HttpResponseReceivedEvent',
+  1116   436x              static function (object $event) use ($telemetryListener): void {
+  1117   346x                  if ($event instanceof HttpResponseReceivedEvent) {
+  1118   346x                      $telemetryListener->onHttpResponseReceived($event);
   1119                         }
+  1120   436x              },
+  1121   436x          );
+  1122   436x          $eventDispatcher->addListener(
+  1123   436x              'OpenFGA\\Events\\OperationStartedEvent',
+  1124   436x              static function (object $event) use ($telemetryListener): void {
   1125                         if ($event instanceof OperationStartedEvent) {
   1126                             $telemetryListener->onOperationStarted($event);
   1127                         }
+  1128   436x              },
+  1129   436x          );
+  1130   436x          $eventDispatcher->addListener(
+  1131   436x              'OpenFGA\\Events\\OperationCompletedEvent',
+  1132   436x              static function (object $event) use ($telemetryListener): void {
   1133                         if ($event instanceof OperationCompletedEvent) {
   1134                             $telemetryListener->onOperationCompleted($event);
   1135                         }
+  1136   436x              },
+  1137   436x          );
   1138
+  1139   436x          return new EventAwareTelemetryService(
+  1140   436x              $this->telemetry,
+  1141   436x              $eventDispatcher,
+  1142   436x          );
   1143             }
   1144
   1145             /**
   1146              * Create tuple repository.
   1147              *
   1148              * @throws ClientThrowable
   1149              * @throws LogicException      If required services are not available
   1150              * @throws ReflectionException
   1151              */
   1152             private function createTupleRepository(): HttpTupleRepository
   1153             {
+  1154   116x          $httpService = $this->getHttpService();
+  1155   116x          $tupleFilterService = $this->getTupleFilterService();
+  1156   116x          $validator = $this->getSchemaValidator();
   1157
+  1158   116x          return new HttpTupleRepository($httpService, $tupleFilterService, $validator);
   1159             }
   1160
   1161             /**
   1162              * Build an assertion service for the specified store.
   1163              *
   1164              * @param StoreInterface|string $store The store to build the service for
   1165              *
   1166              * @throws ClientThrowable
   1167              * @throws LogicException      If the service is not available
   1168              * @throws ReflectionException
   1169              */
   1170             private function getAssertionServiceForStore(StoreInterface | string $store): AssertionService
   1171             {
+  1172    21x          return new AssertionService(
+  1173    21x              assertionRepository: new HttpAssertionRepository(
+  1174    21x                  httpService: $this->getHttpService(),
+  1175    21x                  validator: $this->getSchemaValidator(),
+  1176    21x                  storeId: self::getStoreId($store),
+  1177    21x              ),
+  1178    21x              language: $this->language,
+  1179    21x              authorizationService: $this->getAuthorizationService(),
+  1180    21x              storeId: self::getStoreId($store),
+  1181    21x              modelRepository: $this->getModelRepositoryForStore($store),
+  1182    21x          );
   1183             }
   1184
   1185             /**
   1186              * Get the authentication service instance.
   1187              *
   1188              * @throws LogicException If required services are not available
   1189              */
   1190             private function getAuthenticationService(): AuthenticationServiceInterface
   1191             {
+  1192   436x          return $this->authenticationService ??= $this->createAuthenticationService();
   1193             }
   1194
   1195             /**
   1196              * Get the authorization service instance.
   1197              *
   1198              * @throws LogicException If the service is not available
   1199              */
   1200             private function getAuthorizationService(): AuthorizationServiceInterface
   1201             {
+  1202    61x          return $this->authorizationService ??= $this->createAuthorizationService();
   1203             }
   1204
   1205             /**
   1206              * Get the event dispatcher instance.
   1207              */
   1208             private function getEventDispatcher(): EventDispatcherInterface
   1209             {
+  1210   436x          return $this->eventDispatcher ??= new EventDispatcher;
   1211             }
   1212
   1213             /**
   1214              * Get the HTTP service instance.
   1215              *
   1216              * @throws LogicException If the service is not available
   1217              */
   1218             private function getHttpService(): HttpServiceInterface
   1219             {
+  1220   440x          return $this->httpService ??= $this->createHttpService();
   1221             }
   1222
   1223             /**
   1224              * Build a model repository for the specified store.
   1225              *
   1226              * @param StoreInterface|string $store The store the repository reads and writes models in
   1227              *
   1228              * @throws ClientThrowable     If repository creation fails
   1229              * @throws LogicException      If the service is not available
   1230              * @throws ReflectionException If repository creation fails
   1231              */
   1232             private function getModelRepositoryForStore(StoreInterface | string $store): HttpModelRepository
   1233             {
+  1234    41x          return new HttpModelRepository(
+  1235    41x              httpService: $this->getHttpService(),
+  1236    41x              validator: $this->getSchemaValidator(),
+  1237    41x              storeId: self::getStoreId($store),
+  1238    41x          );
   1239             }
   1240
   1241             /**
   1242              * Build a model service for the specified store.
   1243              *
   1244              * @param StoreInterface|string $store The store to build the service for
   1245              *
   1246              * @throws ClientThrowable     If repository creation fails
   1247              * @throws LogicException      If the service is not available
   1248              * @throws ReflectionException If repository creation fails
   1249              */
   1250             private function getModelServiceForStore(StoreInterface | string $store): ModelService
   1251             {
+  1252    21x          return new ModelService(
+  1253    21x              modelRepository: $this->getModelRepositoryForStore($store),
+  1254    21x              language: $this->language,
+  1255    21x          );
   1256             }
   1257
   1258             /**
   1259              * Get the schema validator instance.
   1260              *
   1261              * @throws ClientThrowable
   1262              * @throws InvalidArgumentException
   1263              * @throws ReflectionException
   1264              */
   1265             private function getSchemaValidator(): SchemaValidatorInterface
   1266             {
+  1267   414x          if (! $this->schemaValidator instanceof SchemaValidatorInterface) {
+  1268   413x              $this->schemaValidator = AuthorizationModelSchemas::register(new SchemaValidator);
   1269                 }
   1270
+  1271   414x          return $this->schemaValidator;
   1272             }
   1273
   1274             /**
   1275              * Get the store repository instance.
   1276              *
   1277              * @throws LogicException If required services are not available
   1278              */
   1279             private function getStoreRepository(): StoreRepositoryInterface
   1280             {
+  1281   202x          return $this->storeRepository ??= $this->createStoreRepository();
   1282             }
   1283
   1284             /**
   1285              * Get the store service instance.
   1286              *
   1287              * @throws LogicException If the service is not available
   1288              */
   1289             private function getStoreService(): StoreServiceInterface
   1290             {
+  1291   202x          return $this->storeService ??= $this->createStoreService();
   1292             }
   1293
   1294             /**
   1295              * Get the telemetry listener instance.
   1296              */
   1297             private function getTelemetryListener(): TelemetryEventListenerInterface
   1298             {
+  1299   436x          return $this->telemetryListener ??= new TelemetryEventListener($this->telemetry);
   1300             }
   1301
   1302             /**
   1303              * Get the telemetry service instance.
   1304              *
   1305              * @throws LogicException If required services are not available
   1306              */
   1307             private function getTelemetryService(): TelemetryServiceInterface
   1308             {
+  1309   436x          return $this->telemetryService ??= $this->createTelemetryService();
   1310             }
   1311
   1312             /**
   1313              * Get the tuple filter service instance.
   1314              */
   1315             private function getTupleFilterService(): TupleFilterServiceInterface
   1316             {
+  1317   116x          return $this->tupleFilterService ??= new TupleFilterService;
   1318             }
   1319
   1320             /**
   1321              * Get the tuple repository instance.
   1322              *
   1323              * @throws LogicException If required services are not available
   1324              */
   1325             private function getTupleRepository(): TupleRepositoryInterface
   1326             {
+  1327   116x          return $this->tupleRepository ??= $this->createTupleRepository();
   1328             }
   1329
   1330             /**
   1331              * Get the tuple service instance, which every store shares.
   1332              *
   1333              * @throws LogicException If the service is not available
   1334              */
   1335             private function getTupleService(): TupleService
   1336             {
+  1337   116x          return $this->tupleService ??= new TupleService(
+  1338   116x              tupleRepository: $this->getTupleRepository(),
+  1339   116x              language: $this->language,
+  1340   116x          );
   1341             }
   1342
   1343             /**
   1344              * Read the PSR-18 client given to the constructor out of its SensitiveParameterValue.
   1345              *
   1346              * @throws LogicException If the held value is not a PSR-18 client
   1347              *
   1348              * @return HttpClientInterface|null The HTTP client you supplied, or null when the client discovers one
   1349              */
   1350             private function httpClient(): ?HttpClientInterface
   1351             {
+  1352   443x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
   1353             }
   1354
   1355             /**
   1356              * Read the request the HTTP service held as its last when the most recent call began.
   1357              *
   1358              * @throws LogicException If the held value is not a PSR-7 request
   1359              *
   1360              * @return HttpRequestInterface|null The request, or null when no call has begun or none had been sent before it
   1361              */
   1362             private function requestBeforeCall(): ?HttpRequestInterface
   1363             {
+  1364    27x          return null === $this->requestBeforeCall ? null : HeldValue::request($this->requestBeforeCall);
   1365             }
   1366
   1367             /**
   1368              * Run one API call of the client: mark where it begins, and run it in the client's language.
   1369              *
   1370              * Every API method of the client runs through here, so this is where a call begins. It
   1371              * records the request the HTTP service holds as its last, without building the service,
   1372              * so getLastRequest() and getLastResponse() report null until the call sends a request.
   1373              * It then sets the Translator's default locale to the client's configured language, runs
   1374              * the callback, and restores the original default locale, so any translation made during
   1375              * the call uses the client's language.
   1376              *
   1377              * @template T
   1378              *
   1379              * @param callable(): T $callback The work of the call, run with the client's language as the default locale
   1380              *
   1381              * @throws Throwable Any exception thrown by the callback is re-thrown after cleanup
   1382              *
   1383              * @return T The result of the callback
   1384              */
   1385             private function runCall(callable $callback)
   1386             {
+  1387   474x          $requestBeforeCall = $this->httpService?->getLastRequest();
+  1388   474x          $this->requestBeforeCall = null === $requestBeforeCall ? null : new SensitiveParameterValue($requestBeforeCall);
+  1389   474x          $originalLocale = Translator::getDefaultLocale();
   1390
   1391                 try {
+  1392   474x              $this->language->apply();
   1393
+  1394   474x              return $callback();
   1395                 } finally {
+  1396   474x              Translator::setDefaultLocale(locale: $originalLocale);
   1397                 }
   1398             }
   1399
   1400             /**
   1401              * Run an operation on the assertion service for a store, in the client's language.
   1402              *
   1403              * The service is built for the store inside runCall(). When it cannot be built, for
   1404              * example because the store ID is empty, the operation does not run and nothing is sent.
   1405              *
   1406              * @param StoreInterface|string                                                    $store     The store, or its ID
   1407              * @param callable(AssertionServiceInterface): (FailureInterface|SuccessInterface) $operation The call to make on
   1408              *                                                                                            the service
   1409              *
   1410              * @throws Throwable Anything the operation throws, after the language context is restored
   1411              *
   1412              * @return FailureInterface|SuccessInterface The operation's result, or a Failure with the ClientThrowable that
   1413              *                                           kept the service from being built
   1414              */
   1415             private function withAssertionService(
   1416                 StoreInterface | string $store,
   1417                 callable $operation,
   1418             ): FailureInterface | SuccessInterface {
+  1419    21x          return $this->runCall(function () use ($store, $operation): FailureInterface | SuccessInterface {
   1420                     try {
+  1421    21x                  $assertionService = $this->getAssertionServiceForStore($store);
+  1422     5x              } catch (ClientThrowable $clientThrowable) {
+  1423     5x                  return new Failure($clientThrowable);
   1424                     }
   1425
+  1426    16x              return $operation($assertionService);
+  1427    21x          });
   1428             }
   1429         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

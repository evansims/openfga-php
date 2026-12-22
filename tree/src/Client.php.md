[evansims/openfga-php](../../README.md) / [src](README.md) / `Client.php`

# `src/Client.php`

**100.0%** of lines covered: 454 of 454.

[View on GitHub](https://github.com/evansims/openfga-php/blob/48f7d283f929d0806b5f6c46375c9b056793007f/src/Client.php) at `48f7d28`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | no change | 100.0% | [#166 fix: record operation telemetry and export correct span status](https://github.com/evansims/openfga-php/pull/166) |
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
     12         use OpenFGA\Events\{EventDispatcher, EventDispatcherInterface};
     13         use OpenFGA\Exceptions\{ClientError, ClientThrowable, ConfigurationError, ConfigurationException};
     14         use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface, TupleKeyInterface};
     15         use OpenFGA\Models\Collections\{AssertionsInterface, BatchCheckItemsInterface, ConditionsInterface, TupleKeysInterface, TypeDefinitionsInterface, UserTypeFiltersInterface};
     16         use OpenFGA\Models\Enums\{Consistency, OnDuplicateWrites, OnMissingDeletes, SchemaVersion};
     17         use OpenFGA\Network\{HeldValue, HttpUrl, RequestManager, RequestRedactor, RetryStrategyInterface};
     18         use OpenFGA\Observability\{OperationRecorder, TelemetryEventDispatcher, TelemetryEventListener, TelemetryEventListenerInterface, TelemetryInterface};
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
     71             public const string VERSION = '1.7.2';
     72
     73             /**
     74              * The PSR-18 client given to the constructor, held so that only the HTTP service receives it, or null.
     75              *
     76              * @var SensitiveParameterValue<mixed>|null
     77              */
     78             private readonly ?SensitiveParameterValue $httpClient;
     79
     80             /**
     81              * The request the HTTP service held as its last when the most recent call began, or null.
     82              *
     83              * An HTTP service of your own may report the request with its real headers, so it is
     84              * held where dumps cannot read it.
     85              *
     86              * @var SensitiveParameterValue<mixed>|null
     87              */
     88             private ?SensitiveParameterValue $requestBeforeCall = null;
     89
     90             /**
     91              * The dispatcher the client dispatches its own events through, created on first use.
     92              */
     93             private ?TelemetryEventDispatcher $telemetryEventDispatcher = null;
     94
     95             /**
     96              * The tuple service, created on first use and shared by every store.
     97              */
     98             private ?TupleService $tupleService = null;
     99
    100             /**
    101              * Create a new OpenFGA client instance.
    102              *
    103              * This constructor supports comprehensive dependency injection for advanced use cases
    104              * while maintaining simple configuration for typical usage. All service dependencies
    105              * are optional and will be automatically created with sensible defaults if not provided.
    106              *
    107              * @param string                               $url                   The OpenFGA API URL to connect to
    108              * @param AuthenticationInterface|null         $authentication        The authentication strategy to use for API requests
    109              * @param Language                             $language              The language for i18n translations; defaults to English
    110              * @param int<0, max>|null                     $httpMaxRetries        Number of times one request may be sent again
    111              *                                                                    before giving up, from 0 to 15; defaults to 3
    112              *                                                                    (even when null is passed), and 0 turns every
    113              *                                                                    retry off. A request refused with 429 is sent
    114              *                                                                    again, and one that is safe to repeat, such
    115              *                                                                    as a check or a listing, also after 408, 422,
    116              *                                                                    502, 503 or 504 and after a transport error.
    117              *                                                                    Transport and response retries share this
    118              *                                                                    budget. Each response retry waits as long as
    119              *                                                                    a readable Retry-After asks, or else as the
    120              *                                                                    retry strategy's getRetryDelay() says, up to
    121              *                                                                    30 seconds. createStore(),
    122              *                                                                    createAuthorizationModel() and a transactional
    123              *                                                                    writeTuples() are sent again only after a 429,
    124              *                                                                    because the server may already have applied
    125              *                                                                    them. A non-transactional writeTuples() sends
    126              *                                                                    each chunk once here and retries it itself
    127              *                                                                    after a 409, 429 or 5xx, up to its own
    128              *                                                                    maxRetries.
    129              * @param HttpClientInterface|null             $httpClient            Optional PSR-18 HTTP client to use for requests; will use autodiscovery and use the first available if not specified
    130              * @param ResponseFactoryInterface|null        $httpResponseFactory   Optional PSR-17 HTTP response factory to use for requests; will use autodiscovery and use the first available if not specified
    131              * @param StreamFactoryInterface|null          $httpStreamFactory     Optional PSR-17 HTTP stream factory to use for requests; will use autodiscovery and use the first available if not specified
    132              * @param RequestFactoryInterface|null         $httpRequestFactory    Optional PSR-17 HTTP request factory to use for requests; will use autodiscovery and use the first available if not specified
    133              * @param TelemetryInterface|null              $telemetry             Optional telemetry provider for observability; pass null to disable telemetry
    134              * @param RetryStrategyInterface|null          $retryStrategy         Optional retry strategy for handling failed requests; defaults to exponential backoff
    135              * @param EventDispatcherInterface|null        $eventDispatcher       Optional event dispatcher for handling client events; defaults to a new EventDispatcher instance
    136              * @param AuthenticationServiceInterface|null  $authenticationService Optional authentication service instance; will be created automatically if not provided
    137              * @param AuthorizationServiceInterface|null   $authorizationService  Optional authorization service instance; will be created automatically if not provided
    138              * @param HttpServiceInterface|null            $httpService           Optional HTTP service instance; will be created automatically if not provided
    139              * @param SchemaValidatorInterface|null        $schemaValidator       Optional schema validator instance; will be created automatically if not provided
    140              * @param StoreRepositoryInterface|null        $storeRepository       Optional store repository instance; will be created automatically if not provided
    141              * @param StoreServiceInterface|null           $storeService          Optional store service instance; will be created automatically if not provided
    142              * @param TelemetryEventListenerInterface|null $telemetryListener     Optional telemetry event listener instance; will be created automatically if not provided
    143              * @param TelemetryServiceInterface|null       $telemetryService      Optional telemetry service instance; will be created automatically if not provided
    144              * @param TupleFilterServiceInterface|null     $tupleFilterService    Optional tuple filter service instance; will be created automatically if not provided
    145              * @param TupleRepositoryInterface|null        $tupleRepository       Optional tuple repository instance; will be created automatically if not provided
    146              * @param int                                  $httpMaxResponseBytes  Largest response body to read, in bytes (for
    147              *                                                                    example 4_194_304); a larger body fails the
    148              *                                                                    call (default 16 MiB). A value below 1 is
    149              *                                                                    treated as 1. A streamed list of objects is
    150              *                                                                    read line by line instead, each line up to
    151              *                                                                    1 MiB.
    152              * @param float|null                           $httpMaxRetryAfterWait The most seconds one request may spend waiting
    153              *                                                                    on Retry-After or backoff before resending a
    154              *                                                                    refused response (429, or 408, 422, 502, 503
    155              *                                                                    or 504 for one that is safe to repeat), for
    156              *                                                                    example 2.0. A wait that would go past it ends
    157              *                                                                    retrying and returns the refused response's
    158              *                                                                    failure. The limit applies to each HTTP
    159              *                                                                    request on its own, a token request included,
    160              *                                                                    not to a whole SDK call. Null sets no limit
    161              *                                                                    beyond httpMaxRetries and the 30-second cap on
    162              *                                                                    each wait; 0 turns off response retries.
    163              *
    164              * @throws ConfigurationException   If the URL is empty, is not an http or https URL with a host, or it carries
    165              *                                  user info, a query, a fragment, whitespace or a control character
    166              * @throws InvalidArgumentException If message translation parameters are invalid
    167              * @throws ReflectionException      If exception location capture fails
    168              *
    169              * @see https://openfga.dev/docs/getting-started/setup-sdk-client Client configuration guide
    170              */
    171             public function __construct(
    172                 #[SensitiveParameter]
    173                 private readonly string $url,
    174                 private readonly ?AuthenticationInterface $authentication = null,
    175                 private readonly Language $language = Language::English,
    176                 private readonly ?int $httpMaxRetries = 3,
    177                 #[SensitiveParameter]
    178                 ?HttpClientInterface $httpClient = null,
    179                 private readonly ?ResponseFactoryInterface $httpResponseFactory = null,
    180                 private readonly ?StreamFactoryInterface $httpStreamFactory = null,
    181                 private readonly ?RequestFactoryInterface $httpRequestFactory = null,
    182                 private readonly ?TelemetryInterface $telemetry = null,
    183                 private readonly ?RetryStrategyInterface $retryStrategy = null,
    184                 private readonly ?EventDispatcherInterface $eventDispatcher = null,
    185                 private ?AuthenticationServiceInterface $authenticationService = null,
    186                 private ?AuthorizationServiceInterface $authorizationService = null,
    187                 private ?HttpServiceInterface $httpService = null,
    188                 private ?SchemaValidatorInterface $schemaValidator = null,
    189                 private ?StoreRepositoryInterface $storeRepository = null,
    190                 private ?StoreServiceInterface $storeService = null,
    191                 private ?TelemetryEventListenerInterface $telemetryListener = null,
    192                 private ?TelemetryServiceInterface $telemetryService = null,
    193                 private ?TupleFilterServiceInterface $tupleFilterService = null,
    194                 private ?TupleRepositoryInterface $tupleRepository = null,
    195                 private readonly int $httpMaxResponseBytes = 16_777_216,
    196                 private readonly ?float $httpMaxRetryAfterWait = null,
    197             ) {
+   198   597x          if ('' === $url) {
+   199     1x              throw ConfigurationError::InvalidUrl->exception(context: ['message' => Translator::trans(Messages::CLIENT_URL_REQUIRED)]);
    200                 }
    201
+   202   596x          if (! self::isValidUrl($url)) {
+   203    32x              throw ConfigurationError::InvalidUrl->exception(context: ['url' => self::shownUrl($url)]);
    204                 }
    205
+   206   564x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
    207             }
    208
    209             /**
    210              * Show the client's settings, not the objects it holds, when it is dumped.
    211              *
    212              * print_r() and var_dump() call this, also when they print an exception trace that holds the client. A dump
    213              * shows the URL, the language, httpMaxRetries, httpMaxRetryAfterWait, httpMaxResponseBytes, and the type of the
    214              * authentication, HTTP client, retry strategy, and telemetry provider you supplied, or null for one you did not.
    215              * An anonymous class shows as its fully qualified parent class or first interface followed by @anonymous, for
    216              * example OpenFGA\Observability\TelemetryInterface@anonymous. Everything else the client holds is left out,
    217              * including the PSR-17 factories, the event dispatcher, and any service or repository you passed in, so nothing
    218              * your HTTP client keeps, such as the requests it recorded, appears. httpMaxRetries, httpMaxRetryAfterWait, and
    219              * httpMaxResponseBytes are shown as given to the constructor, not as clamped for use; a null httpMaxRetries means
    220              * the default of 3 applies.
    221              * var_export(), an (array) cast, and the dump() and dd() functions of symfony/var-dumper read the object's
    222              * properties directly, and dump() adds this array on top. They see the settings, the services and
    223              * collaborators the client holds, and a SensitiveParameterValue in place of the HTTP client you supplied, so
    224              * neither that client nor the requests it kept appear. The SDK's request manager hides the HTTP client the same
    225              * way, and the SDK's authentication strategies hide their credentials; an authentication object of your own is
    226              * shown as it presents itself. serialize() of a client that was given an HTTP client throws, because a
    227              * SensitiveParameterValue cannot be serialized.
    228              *
    229              * @throws LogicException If the held HTTP client is not a PSR-18 client
    230              *
    231              * @return array{
    232              *     url: string,
    233              *     language: string,
    234              *     httpMaxRetries: int|null,
    235              *     httpMaxRetryAfterWait: float|null,
    236              *     httpMaxResponseBytes: int,
    237              *     authentication: string|null,
    238              *     httpClient: string|null,
    239              *     retryStrategy: string|null,
    240              *     telemetry: string|null,
    241              * } The settings (for example 'httpMaxRetries' => 3) and collaborator types, or null for one not given
    242              */
    243             public function __debugInfo(): array
    244             {
+   245    50x          return [
+   246    50x              'url' => $this->url,
+   247    50x              'language' => $this->language->value,
+   248    50x              'httpMaxRetries' => $this->httpMaxRetries,
+   249    50x              'httpMaxRetryAfterWait' => $this->httpMaxRetryAfterWait,
+   250    50x              'httpMaxResponseBytes' => $this->httpMaxResponseBytes,
+   251    50x              'authentication' => null === $this->authentication ? null : get_debug_type($this->authentication),
+   252    50x              'httpClient' => null === $this->httpClient ? null : get_debug_type($this->httpClient()),
+   253    50x              'retryStrategy' => null === $this->retryStrategy ? null : get_debug_type($this->retryStrategy),
+   254    50x              'telemetry' => null === $this->telemetry ? null : get_debug_type($this->telemetry),
+   255    50x          ];
    256             }
    257
    258             /**
    259              * @inheritDoc
    260              *
    261              * @experimental Experimental in OpenFGA; may change in a minor release.
    262              */
    263             #[Override]
    264             public function authZen(): AuthZenInterface
    265             {
+   266    79x          return new AuthZen(
+   267    79x              getHttpService: $this->getHttpService(...),
+   268    79x              getSchemaValidator: $this->getSchemaValidator(...),
+   269    79x              runCall: $this->runCall(...),
+   270    79x          );
    271             }
    272
    273             /**
    274              * @inheritDoc
    275              *
    276              * @throws Throwable
    277              */
    278             #[Override]
    279             public function batchCheck(
    280                 StoreInterface | string $store,
    281                 AuthorizationModelInterface | string | null $model,
    282                 BatchCheckItemsInterface $checks,
    283                 ?Consistency $consistency = null,
    284             ): FailureInterface | SuccessInterface {
+   285     9x          return $this->runCall('batchCheck', $store, $model, function () use ($store, $model, $checks, $consistency) {
+   286     9x              $authorizationService = $this->getAuthorizationService();
    287
+   288     9x              return $authorizationService->batchCheck(
+   289     9x                  store: $store,
+   290     9x                  model: $model,
+   291     9x                  checks: $checks,
+   292     9x                  consistency: $consistency,
+   293     9x              );
+   294     9x          });
    295             }
    296
    297             /**
    298              * @inheritDoc
    299              *
    300              * @throws Throwable
    301              */
    302             #[Override]
    303             public function check(
    304                 StoreInterface | string $store,
    305                 AuthorizationModelInterface | string | null $model,
    306                 TupleKeyInterface $tuple,
    307                 ?bool $trace = null,
    308                 ?object $context = null,
    309                 ?TupleKeysInterface $contextualTuples = null,
    310                 ?Consistency $consistency = null,
    311             ): FailureInterface | SuccessInterface {
+   312    11x          return $this->runCall('check', $store, $model, function () use (
+   313    11x              $store,
+   314    11x              $model,
+   315    11x              $tuple,
+   316    11x              $trace,
+   317    11x              $context,
+   318    11x              $contextualTuples,
+   319    11x              $consistency,
+   320    11x          ) {
+   321    11x              $authorizationService = $this->getAuthorizationService();
    322
+   323    11x              return $authorizationService->check(
+   324    11x                  store: $store,
+   325    11x                  model: $model,
+   326    11x                  tupleKey: $tuple,
+   327    11x                  trace: $trace,
+   328    11x                  context: $context,
+   329    11x                  contextualTuples: $contextualTuples,
+   330    11x                  consistency: $consistency,
+   331    11x              );
+   332    11x          });
    333             }
    334
    335             /**
    336              * @inheritDoc
    337              *
    338              * @throws Throwable
    339              */
    340             #[Override]
    341             public function createAuthorizationModel(
    342                 StoreInterface | string $store,
    343                 TypeDefinitionsInterface $typeDefinitions,
    344                 ?ConditionsInterface $conditions = null,
    345                 SchemaVersion $schemaVersion = SchemaVersion::V1_1,
    346             ): FailureInterface | SuccessInterface {
+   347     5x          return $this->runCall('createAuthorizationModel', $store, null, function () use (
+   348     5x              $store,
+   349     5x              $typeDefinitions,
+   350     5x              $conditions,
+   351     5x              $schemaVersion,
+   352     5x          ) {
+   353     5x              $modelService = $this->getModelServiceForStore($store);
    354
+   355     5x              return $modelService->createModel(
+   356     5x                  typeDefinitions: $typeDefinitions,
+   357     5x                  conditions: $conditions,
+   358     5x                  schemaVersion: $schemaVersion,
+   359     5x              );
+   360     5x          });
    361             }
    362
    363             /**
    364              * @inheritDoc
    365              *
    366              * @throws Throwable
    367              */
    368             #[Override]
    369             public function createStore(
    370                 string $name,
    371             ): FailureInterface | SuccessInterface {
+   372     6x          return $this->runCall('createStore', '', null, function () use ($name) {
+   373     6x              $storeService = $this->getStoreService();
    374
+   375     6x              return $storeService->createStore(
+   376     6x                  name: $name,
+   377     6x              );
+   378     6x          });
    379             }
    380
    381             /**
    382              * @inheritDoc
    383              *
    384              * @throws Throwable
    385              */
    386             #[Override]
    387             public function deleteStore(
    388                 StoreInterface | string $store,
    389             ): FailureInterface | SuccessInterface {
+   390     5x          return $this->runCall('deleteStore', $store, null, function () use ($store) {
+   391     5x              $storeService = $this->getStoreService();
+   392     5x              $storeId = self::getStoreId($store);
    393
+   394     5x              return $storeService->deleteStore(
+   395     5x                  storeId: $storeId,
+   396     5x              );
+   397     5x          });
    398             }
    399
    400             /**
    401              * @inheritDoc
    402              *
    403              * @throws Throwable
    404              */
    405             #[Override]
    406             public function dsl(string $dsl): FailureInterface | SuccessInterface
    407             {
+   408    17x          return $this->inClientLanguage(function () use ($dsl) {
    409                     try {
+   410    17x                  $validator = $this->getSchemaValidator();
    411
+   412    17x                  return new Success(value: Transformer::fromDsl(
+   413    17x                      dsl: $dsl,
+   414    17x                      validator: $validator,
+   415    17x                  ));
+   416     6x              } catch (Throwable $throwable) {
+   417     6x                  return new Failure(error: $throwable);
    418                     }
+   419    17x          });
    420             }
    421
    422             /**
    423              * @inheritDoc
    424              *
    425              * @throws Throwable
    426              */
    427             #[Override]
    428             public function executeAssertions(
    429                 StoreInterface | string $store,
    430                 AuthorizationModelInterface | string $model,
    431                 ?AssertionsInterface $assertions = null,
    432             ): FailureInterface | SuccessInterface {
+   433    10x          return $this->withAssertionService(
+   434    10x              'executeAssertions',
+   435    10x              $store,
+   436    10x              $model,
+   437    10x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   438    10x                  ->executeAssertions(
+   439    10x                      authorizationModelId: self::getModelId($model),
+   440    10x                      assertions: $assertions,
+   441    10x                  ),
+   442    10x          );
    443             }
    444
    445             /**
    446              * @inheritDoc
    447              *
    448              * @throws Throwable
    449              */
    450             #[Override]
    451             public function expand(
    452                 StoreInterface | string $store,
    453                 TupleKeyInterface $tuple,
    454                 AuthorizationModelInterface | string | null $model = null,
    455                 ?TupleKeysInterface $contextualTuples = null,
    456                 ?Consistency $consistency = null,
    457             ): FailureInterface | SuccessInterface {
+   458     5x          return $this->runCall('expand', $store, $model, function () use (
+   459     5x              $store,
+   460     5x              $tuple,
+   461     5x              $model,
+   462     5x              $contextualTuples,
+   463     5x              $consistency,
+   464     5x          ) {
+   465     5x              $authorizationService = $this->getAuthorizationService();
    466
+   467     5x              return $authorizationService->expand(
+   468     5x                  store: $store,
+   469     5x                  tupleKey: $tuple,
+   470     5x                  model: $model,
+   471     5x                  contextualTuples: $contextualTuples,
+   472     5x                  consistency: $consistency,
+   473     5x              );
+   474     5x          });
    475             }
    476
    477             /**
    478              * @inheritDoc
    479              *
    480              * @throws Throwable
    481              */
    482             #[Override]
    483             public function getAssertionStatistics(
    484                 StoreInterface | string $store,
    485                 AuthorizationModelInterface | string $model,
    486             ): FailureInterface | SuccessInterface {
+   487     4x          return $this->withAssertionService(
+   488     4x              'getAssertionStatistics',
+   489     4x              $store,
+   490     4x              $model,
+   491     4x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   492     4x                  ->getAssertionStatistics(
+   493     4x                      store: $store,
+   494     4x                      authorizationModelId: self::getModelId($model),
+   495     4x                  ),
+   496     4x          );
    497             }
    498
    499             /**
    500              * @inheritDoc
    501              *
    502              * @throws Throwable
    503              */
    504             #[Override]
    505             public function getAuthorizationModel(
    506                 StoreInterface | string $store,
    507                 AuthorizationModelInterface | string $model,
    508             ): FailureInterface | SuccessInterface {
+   509     5x          return $this->runCall('getAuthorizationModel', $store, $model, function () use ($store, $model) {
+   510     5x              $modelService = $this->getModelServiceForStore($store);
+   511     5x              $modelId = self::getModelId($model);
    512
+   513     5x              return $modelService->findModel(
+   514     5x                  modelId: $modelId,
+   515     5x              );
+   516     5x          });
    517             }
    518
    519             /**
    520              * Get the configured language for i18n translations.
    521              *
    522              * @return string The configured language code
    523              */
    524             public function getLanguage(): string
    525             {
+   526     3x          return $this->language->locale();
    527             }
    528
    529             /**
    530              * Get the configured language enum for type-safe access.
    531              *
    532              * Returns the Language enum representing the currently configured
    533              * language, providing access to language metadata and type-safe operations.
    534              *
    535              * @return Language The configured language enum
    536              */
    537             public function getLanguageEnum(): Language
    538             {
+   539     1x          return $this->language;
    540             }
    541
    542             /**
    543              * @inheritDoc
    544              *
    545              * @throws LogicException If HTTP service is not available
    546              */
    547             #[Override]
    548             public function getLastRequest(): ?HttpRequestInterface
    549             {
+   550    27x          $request = $this->getHttpService()->getLastRequest();
    551
+   552    27x          return $request === $this->requestBeforeCall() ? null : $request;
    553             }
    554
    555             /**
    556              * @inheritDoc
    557              *
    558              * @throws LogicException If HTTP service is not available
    559              */
    560             #[Override]
    561             public function getLastResponse(): ?HttpResponseInterface
    562             {
+   563    16x          if (null === $this->getLastRequest()) {
+   564     6x              return null;
    565                 }
    566
+   567    12x          return $this->getHttpService()->getLastResponse();
    568             }
    569
    570             /**
    571              * @inheritDoc
    572              *
    573              * @throws Throwable
    574              */
    575             #[Override]
    576             public function getStore(
    577                 StoreInterface | string $store,
    578             ): FailureInterface | SuccessInterface {
+   579    18x          return $this->runCall('getStore', $store, null, function () use ($store) {
+   580    18x              $storeService = $this->getStoreService();
+   581    18x              $storeId = self::getStoreId($store);
    582
+   583    18x              return $storeService->findStore(
+   584    18x                  storeId: $storeId,
+   585    18x              );
+   586    18x          });
    587             }
    588
    589             /**
    590              * @inheritDoc
    591              *
    592              * @throws Throwable
    593              */
    594             #[Override]
    595             public function getTupleStatistics(
    596                 StoreInterface | string $store,
    597                 ?int $maxItems = null,
    598             ): FailureInterface | SuccessInterface {
+   599     9x          return $this->runCall('getTupleStatistics', $store, null, function () use ($store, $maxItems) {
+   600     9x              $tupleService = $this->getTupleService();
    601
+   602     9x              return $tupleService->getStatistics(
+   603     9x                  store: $store,
+   604     9x                  maxItems: $maxItems,
+   605     9x              );
+   606     9x          });
    607             }
    608
    609             /**
    610              * @inheritDoc
    611              *
    612              * @throws Throwable
    613              */
    614             #[Override]
    615             public function listAuthorizationModels(
    616                 StoreInterface | string $store,
    617                 ?string $continuationToken = null,
    618                 ?int $pageSize = null,
    619             ): FailureInterface | SuccessInterface {
+   620    16x          return $this->runCall('listAuthorizationModels', $store, null, function () use (
+   621    16x              $store,
+   622    16x              $continuationToken,
+   623    16x              $pageSize,
+   624    16x          ) {
+   625    16x              if (null !== $pageSize && 0 >= $pageSize) {
+   626     2x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_PAGE_SIZE_INVALID, ['className' => 'Client::listAuthorizationModels'])]);
    627                     }
    628
+   629    15x              $modelService = $this->getModelServiceForStore($store);
    630
+   631    15x              return $modelService->listAllModels(
+   632    15x                  continuationToken: $continuationToken,
+   633    15x                  pageSize: $pageSize,
+   634    15x              );
+   635    16x          });
    636             }
    637
    638             /**
    639              * @inheritDoc
    640              *
    641              * @throws Throwable
    642              */
    643             #[Override]
    644             public function listObjects(
    645                 StoreInterface | string $store,
    646                 AuthorizationModelInterface | string | null $model,
    647                 string $type,
    648                 string $relation,
    649                 string $user,
    650                 ?object $context = null,
    651                 ?TupleKeysInterface $contextualTuples = null,
    652                 ?Consistency $consistency = null,
    653             ): FailureInterface | SuccessInterface {
+   654     5x          return $this->runCall('listObjects', $store, $model, function () use (
+   655     5x              $store,
+   656     5x              $model,
+   657     5x              $type,
+   658     5x              $relation,
+   659     5x              $user,
+   660     5x              $context,
+   661     5x              $contextualTuples,
+   662     5x              $consistency,
+   663     5x          ) {
+   664     5x              $authorizationService = $this->getAuthorizationService();
    665
+   666     5x              return $authorizationService->listObjects(
+   667     5x                  store: $store,
+   668     5x                  model: $model,
+   669     5x                  type: $type,
+   670     5x                  relation: $relation,
+   671     5x                  user: $user,
+   672     5x                  context: $context,
+   673     5x                  contextualTuples: $contextualTuples,
+   674     5x                  consistency: $consistency,
+   675     5x              );
+   676     5x          });
    677             }
    678
    679             /**
    680              * @inheritDoc
    681              *
    682              * @throws Throwable
    683              */
    684             #[Override]
    685             public function listStores(
    686                 ?string $continuationToken = null,
    687                 ?int $pageSize = null,
    688                 ?string $name = null,
    689             ): FailureInterface | SuccessInterface {
+   690   204x          return $this->runCall('listStores', '', null, function () use ($continuationToken, $pageSize, $name) {
+   691   204x              $storeService = $this->getStoreService();
    692
    693                     // Always use the pagination-aware method that returns ListStoresResponse
+   694   204x              return $storeService->listStores(
+   695   204x                  continuationToken: $continuationToken,
+   696   204x                  pageSize: $pageSize,
+   697   204x                  name: $name,
+   698   204x              );
+   699   204x          });
    700             }
    701
    702             /**
    703              * @inheritDoc
    704              *
    705              * @throws Throwable
    706              */
    707             #[Override]
    708             public function listTupleChanges(
    709                 StoreInterface | string $store,
    710                 ?string $continuationToken = null,
    711                 ?int $pageSize = null,
    712                 ?string $type = null,
    713                 ?DateTimeImmutable $startTime = null,
    714             ): FailureInterface | SuccessInterface {
+   715    13x          return $this->runCall('listTupleChanges', $store, null, function () use (
+   716    13x              $store,
+   717    13x              $continuationToken,
+   718    13x              $pageSize,
+   719    13x              $type,
+   720    13x              $startTime,
+   721    13x          ) {
+   722    13x              $tupleService = $this->getTupleService();
    723
+   724    13x              return $tupleService->listChanges(
+   725    13x                  store: $store,
+   726    13x                  type: $type,
+   727    13x                  startTime: $startTime,
+   728    13x                  continuationToken: $continuationToken,
+   729    13x                  pageSize: $pageSize,
+   730    13x              );
+   731    13x          });
    732             }
    733
    734             /**
    735              * @inheritDoc
    736              *
    737              * @throws Throwable
    738              */
    739             #[Override]
    740             public function listUsers(
    741                 StoreInterface | string $store,
    742                 AuthorizationModelInterface | string | null $model,
    743                 string $object,
    744                 string $relation,
    745                 UserTypeFiltersInterface $userFilters,
    746                 ?object $context = null,
    747                 ?TupleKeysInterface $contextualTuples = null,
    748                 ?Consistency $consistency = null,
    749             ): FailureInterface | SuccessInterface {
+   750     6x          return $this->runCall('listUsers', $store, $model, function () use (
+   751     6x              $store,
+   752     6x              $model,
+   753     6x              $object,
+   754     6x              $relation,
+   755     6x              $userFilters,
+   756     6x              $context,
+   757     6x              $contextualTuples,
+   758     6x              $consistency,
+   759     6x          ) {
+   760     6x              $authorizationService = $this->getAuthorizationService();
    761
+   762     6x              return $authorizationService->listUsers(
+   763     6x                  store: $store,
+   764     6x                  model: $model,
+   765     6x                  object: $object,
+   766     6x                  relation: $relation,
+   767     6x                  userFilters: $userFilters,
+   768     6x                  context: $context,
+   769     6x                  contextualTuples: $contextualTuples,
+   770     6x                  consistency: $consistency,
+   771     6x              );
+   772     6x          });
    773             }
    774
    775             /**
    776              * @inheritDoc
    777              *
    778              * @throws Throwable
    779              */
    780             #[Override]
    781             public function readAssertions(
    782                 StoreInterface | string $store,
    783                 AuthorizationModelInterface | string $model,
    784             ): FailureInterface | SuccessInterface {
+   785     6x          return $this->withAssertionService(
+   786     6x              'readAssertions',
+   787     6x              $store,
+   788     6x              $model,
+   789     6x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   790     6x                  ->readAssertions(
+   791     6x                      authorizationModelId: self::getModelId($model),
+   792     6x                  ),
+   793     6x          );
    794             }
    795
    796             /**
    797              * @inheritDoc
    798              *
    799              * @throws Throwable
    800              */
    801             #[Override]
    802             public function readTuples(
    803                 StoreInterface | string $store,
    804                 ?TupleKeyInterface $tuple = null,
    805                 ?string $continuationToken = null,
    806                 ?int $pageSize = null,
    807                 ?Consistency $consistency = null,
    808             ): FailureInterface | SuccessInterface {
+   809    16x          return $this->runCall('readTuples', $store, null, function () use (
+   810    16x              $store,
+   811    16x              $tuple,
+   812    16x              $continuationToken,
+   813    16x              $pageSize,
+   814    16x              $consistency,
+   815    16x          ) {
+   816    16x              $tupleService = $this->getTupleService();
    817
+   818    16x              return $tupleService->read(
+   819    16x                  store: $store,
+   820    16x                  tupleKey: $tuple,
+   821    16x                  continuationToken: $continuationToken,
+   822    16x                  pageSize: $pageSize,
+   823    16x                  consistency: $consistency,
+   824    16x              );
+   825    16x          });
    826             }
    827
    828             /**
    829              * @inheritDoc
    830              *
    831              * @throws Throwable If request processing fails
    832              */
    833             #[Override]
    834             public function streamedListObjects(
    835                 StoreInterface | string $store,
    836                 AuthorizationModelInterface | string | null $model,
    837                 string $type,
    838                 string $relation,
    839                 string $user,
    840                 ?object $context = null,
    841                 ?TupleKeysInterface $contextualTuples = null,
    842                 ?Consistency $consistency = null,
    843             ): FailureInterface | SuccessInterface {
+   844    14x          return $this->runCall('streamedListObjects', $store, $model, function () use (
+   845    14x              $store,
+   846    14x              $model,
+   847    14x              $type,
+   848    14x              $relation,
+   849    14x              $user,
+   850    14x              $context,
+   851    14x              $contextualTuples,
+   852    14x              $consistency,
+   853    14x          ) {
+   854    14x              $authorizationService = $this->getAuthorizationService();
    855
+   856    14x              return $authorizationService->streamedListObjects(
+   857    14x                  store: $store,
+   858    14x                  model: $model,
+   859    14x                  type: $type,
+   860    14x                  relation: $relation,
+   861    14x                  user: $user,
+   862    14x                  context: $context,
+   863    14x                  contextualTuples: $contextualTuples,
+   864    14x                  consistency: $consistency,
+   865    14x              );
+   866    14x          });
    867             }
    868
    869             /**
    870              * @inheritDoc
    871              *
    872              * @throws Throwable
    873              */
    874             #[Override]
    875             public function tupleExists(
    876                 StoreInterface | string $store,
    877                 TupleKeyInterface $tuple,
    878             ): FailureInterface | SuccessInterface {
+   879    11x          return $this->runCall('tupleExists', $store, null, function () use ($store, $tuple) {
+   880    11x              $tupleService = $this->getTupleService();
    881
+   882    11x              return $tupleService->exists(
+   883    11x                  store: $store,
+   884    11x                  user: $tuple->getUser(),
+   885    11x                  relation: $tuple->getRelation(),
+   886    11x                  object: $tuple->getObject(),
+   887    11x              );
+   888    11x          });
    889             }
    890
    891             /**
    892              * @inheritDoc
    893              *
    894              * @throws Throwable
    895              */
    896             #[Override]
    897             public function writeAssertions(
    898                 StoreInterface | string $store,
    899                 AuthorizationModelInterface | string $model,
    900                 AssertionsInterface $assertions,
    901             ): FailureInterface | SuccessInterface {
+   902     5x          return $this->withAssertionService(
+   903     5x              'writeAssertions',
+   904     5x              $store,
+   905     5x              $model,
+   906     5x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   907     5x                  ->writeAssertions(
+   908     5x                      authorizationModelId: self::getModelId($model),
+   909     5x                      assertions: $assertions,
+   910     5x                  ),
+   911     5x          );
    912             }
    913
    914             /**
    915              * @inheritDoc
    916              *
    917              * @throws Throwable
    918              */
    919             #[Override]
    920             public function writeTuples(
    921                 StoreInterface | string $store,
    922                 AuthorizationModelInterface | string | null $model = null,
    923                 ?TupleKeysInterface $writes = null,
    924                 ?TupleKeysInterface $deletes = null,
    925                 bool $transactional = true,
    926                 int $maxParallelRequests = 1,
    927                 int $maxTuplesPerChunk = 100,
    928                 int $maxRetries = 0,
    929                 float $retryDelaySeconds = 1.0,
    930                 bool $stopOnFirstError = false,
    931                 ?OnDuplicateWrites $onDuplicateWrites = null,
    932                 ?OnMissingDeletes $onMissingDeletes = null,
    933             ): FailureInterface | SuccessInterface {
+   934    72x          return $this->runCall('writeTuples', $store, $model, function () use (
+   935    72x              $store,
+   936    72x              $model,
+   937    72x              $writes,
+   938    72x              $deletes,
+   939    72x              $transactional,
+   940    72x              $maxParallelRequests,
+   941    72x              $maxTuplesPerChunk,
+   942    72x              $maxRetries,
+   943    72x              $retryDelaySeconds,
+   944    72x              $stopOnFirstError,
+   945    72x              $onDuplicateWrites,
+   946    72x              $onMissingDeletes,
+   947    72x          ) {
+   948    72x              $tupleService = $this->getTupleService();
    949
+   950    72x              return $tupleService->writeBatch(
+   951    72x                  store: $store,
+   952    72x                  model: $model,
+   953    72x                  writes: $writes,
+   954    72x                  deletes: $deletes,
+   955    72x                  transactional: $transactional,
+   956    72x                  maxParallelRequests: $maxParallelRequests,
+   957    72x                  maxTuplesPerChunk: $maxTuplesPerChunk,
+   958    72x                  maxRetries: $maxRetries,
+   959    72x                  retryDelaySeconds: $retryDelaySeconds,
+   960    72x                  stopOnFirstError: $stopOnFirstError,
+   961    72x                  onDuplicateWrites: $onDuplicateWrites,
+   962    72x                  onMissingDeletes: $onMissingDeletes,
+   963    72x              );
+   964    72x          });
    965             }
    966
    967             /**
    968              * Get the authorization model ID from a given authorization model.
    969              *
    970              * If an instance of AuthorizationModelInterface is provided, the ID will be
    971              * retrieved from the object using the getId() method. Otherwise, the value
    972              * will be used as the authorization model ID.
    973              *
    974              * @param  AuthorizationModelInterface|string $model the authorization model to get the ID from
    975              * @return string                             the authorization model ID
    976              */
    977             private static function getModelId(AuthorizationModelInterface | string $model): string
    978             {
+   979    25x          if ($model instanceof AuthorizationModelInterface) {
+   980     3x              return $model->getId();
    981                 }
    982
+   983    22x          return $model;
    984             }
    985
    986             /**
    987              * Get the store ID from the given store.
    988              *
    989              * If the given store is an instance of StoreInterface, the ID will be retrieved
    990              * from the object using the getId() method. Otherwise, the given value will be
    991              * used as the store ID.
    992              *
    993              * @param  StoreInterface|string $store the store to get the ID from
    994              * @return string                the store ID
    995              */
    996             private static function getStoreId(StoreInterface | string $store): string
    997             {
+   998    72x          if ($store instanceof StoreInterface) {
+   999     3x              return $store->getId();
   1000                 }
   1001
+  1002    69x          return $store;
   1003             }
   1004
   1005             /**
   1006              * Check that a base URL is a plain http or https URL.
   1007              *
   1008              * The URL is valid when HttpUrl accepts it (no whitespace or control character, an http
   1009              * or https scheme and a non-empty host) and it carries no user info, query string or fragment.
   1010              *
   1011              * @param  string $url The configured base URL (for example 'https://api.fga.example/fga')
   1012              * @return bool   True when the client can use the URL as its base
   1013              */
   1014             private static function isValidUrl(#[SensitiveParameter] string $url): bool
   1015             {
+  1016   596x          $parts = HttpUrl::parse($url);
   1017
+  1018   596x          return null !== $parts
+  1019   596x              && ! isset($parts['user'])
+  1020   596x              && ! isset($parts['pass'])
+  1021   596x              && ! isset($parts['query'])
+  1022   596x              && ! isset($parts['fragment']);
   1023             }
   1024
   1025             /**
   1026              * Show a rejected base URL without anything secret or unprintable in it.
   1027              *
   1028              * When an @ follows the first ? or #, user info holding a raw ? or # cannot be told apart
   1029              * from a query holding an @, so only the scheme:// prefix and [redacted] are shown.
   1030              * Otherwise the URL is cut at its first ? or #, every whitespace or control byte is
   1031              * percent-encoded, and any user info is replaced with [redacted]. A URL that leaves
   1032              * nothing to show is shown as [redacted].
   1033              *
   1034              * @param  string $url The rejected base URL (for example 'https://user:pass@api.fga.example?api_key=abc')
   1035              * @return string The URL to show (for example 'https://[redacted]@api.fga.example')
   1036              */
   1037             private static function shownUrl(#[SensitiveParameter] string $url): string
   1038             {
+  1039    32x          $length = strcspn($url, '?#');
   1040
+  1041    32x          if (str_contains(substr($url, $length), '@')) {
+  1042     7x              return HttpUrl::schemePrefix($url) . RequestRedactor::PLACEHOLDER;
   1043                 }
   1044
+  1045    25x          $encoded = implode('', array_map(
+  1046    25x              static fn (string $byte): string => 0x20 >= ord($byte) || 0x7F === ord($byte) ? rawurlencode($byte) : $byte,
+  1047    25x              str_split(substr($url, 0, $length)),
+  1048    25x          ));
+  1049    25x          $shown = HttpUrl::withoutUserInfo($encoded);
   1050
+  1051    25x          return '' === $shown ? RequestRedactor::PLACEHOLDER : $shown;
   1052             }
   1053
   1054             /**
   1055              * Create authentication service.
   1056              *
   1057              * @throws LogicException If required services are not available
   1058              */
   1059             private function createAuthenticationService(): AuthenticationService
   1060             {
+  1061   490x          $telemetryService = $this->getTelemetryService();
   1062
+  1063   490x          return new AuthenticationService(
+  1064   490x              $this->authentication,
+  1065   490x              $telemetryService,
+  1066   490x          );
   1067             }
   1068
   1069             /**
   1070              * Create authorization service.
   1071              *
   1072              * @throws LogicException If required services are not available
   1073              */
   1074             private function createAuthorizationService(): AuthorizationService
   1075             {
+  1076    74x          $httpService = $this->getHttpService();
   1077
+  1078    74x          return new AuthorizationService($httpService);
   1079             }
   1080
   1081             /**
   1082              * Create HTTP service.
   1083              *
   1084              * @throws LogicException If required services are not available
   1085              */
   1086             private function createHttpService(): HttpService
   1087             {
+  1088   491x          $eventDispatcher = $this->getEventDispatcher();
+  1089   491x          $authenticationService = $this->getAuthenticationService();
   1090
+  1091   491x          $requestManager = new RequestManager(
+  1092   491x              url: $this->url,
+  1093   491x              maxRetries: max(0, min($this->httpMaxRetries ?? 3, 15)),
+  1094   491x              authorizationHeader: null, // Authorization header will be resolved dynamically via authenticationService
+  1095   491x              httpClient: $this->httpClient(),
+  1096   491x              httpResponseFactory: $this->httpResponseFactory,
+  1097   491x              httpStreamFactory: $this->httpStreamFactory,
+  1098   491x              httpRequestFactory: $this->httpRequestFactory,
+  1099   491x              telemetry: $this->telemetry,
+  1100   491x              retryStrategy: $this->retryStrategy,
+  1101   491x              authenticationService: $authenticationService,
+  1102   491x              maxRetryAfterWait: $this->httpMaxRetryAfterWait,
+  1103   491x          );
   1104
+  1105   491x          return new HttpService(
+  1106   491x              requestManager: $requestManager,
+  1107   491x              eventDispatcher: $eventDispatcher,
+  1108   491x              maxResponseBytes: max(1, $this->httpMaxResponseBytes),
+  1109   491x          );
   1110             }
   1111
   1112             /**
   1113              * Create store repository.
   1114              *
   1115              * @throws ClientThrowable
   1116              * @throws LogicException      If required services are not available
   1117              * @throws ReflectionException
   1118              */
   1119             private function createStoreRepository(): HttpStoreRepository
   1120             {
+  1121   231x          $httpService = $this->getHttpService();
+  1122   231x          $validator = $this->getSchemaValidator();
   1123
+  1124   231x          return new HttpStoreRepository($httpService, $validator);
   1125             }
   1126
   1127             /**
   1128              * Create store service.
   1129              *
   1130              * @throws LogicException If required services are not available
   1131              */
   1132             private function createStoreService(): StoreService
   1133             {
+  1134   231x          $storeRepository = $this->getStoreRepository();
   1135
+  1136   231x          return new StoreService($storeRepository);
   1137             }
   1138
   1139             /**
   1140              * Create the telemetry service.
   1141              *
   1142              * The service dispatches operation events through the client's event dispatcher, so the
   1143              * client's telemetry listener hears them. Nothing is registered on the dispatcher you pass.
   1144              *
   1145              * @throws LogicException If required services are not available
   1146              */
   1147             private function createTelemetryService(): TelemetryServiceInterface
   1148             {
+  1149   516x          return new EventAwareTelemetryService(
+  1150   516x              $this->telemetry,
+  1151   516x              $this->getEventDispatcher(),
+  1152   516x          );
   1153             }
   1154
   1155             /**
   1156              * Create tuple repository.
   1157              *
   1158              * @throws ClientThrowable
   1159              * @throws LogicException      If required services are not available
   1160              * @throws ReflectionException
   1161              */
   1162             private function createTupleRepository(): HttpTupleRepository
   1163             {
+  1164   121x          $httpService = $this->getHttpService();
+  1165   121x          $tupleFilterService = $this->getTupleFilterService();
+  1166   121x          $validator = $this->getSchemaValidator();
   1167
+  1168   121x          return new HttpTupleRepository($httpService, $tupleFilterService, $validator);
   1169             }
   1170
   1171             /**
   1172              * Build an assertion service for the specified store.
   1173              *
   1174              * @param StoreInterface|string $store The store to build the service for
   1175              *
   1176              * @throws ClientThrowable
   1177              * @throws LogicException      If the service is not available
   1178              * @throws ReflectionException
   1179              */
   1180             private function getAssertionServiceForStore(StoreInterface | string $store): AssertionService
   1181             {
+  1182    25x          return new AssertionService(
+  1183    25x              assertionRepository: new HttpAssertionRepository(
+  1184    25x                  httpService: $this->getHttpService(),
+  1185    25x                  validator: $this->getSchemaValidator(),
+  1186    25x                  storeId: self::getStoreId($store),
+  1187    25x              ),
+  1188    25x              language: $this->language,
+  1189    25x              authorizationService: $this->getAuthorizationService(),
+  1190    25x              storeId: self::getStoreId($store),
+  1191    25x              modelRepository: $this->getModelRepositoryForStore($store),
+  1192    25x          );
   1193             }
   1194
   1195             /**
   1196              * Get the authentication service instance.
   1197              *
   1198              * @throws LogicException If required services are not available
   1199              */
   1200             private function getAuthenticationService(): AuthenticationServiceInterface
   1201             {
+  1202   491x          return $this->authenticationService ??= $this->createAuthenticationService();
   1203             }
   1204
   1205             /**
   1206              * Get the authorization service instance.
   1207              *
   1208              * @throws LogicException If the service is not available
   1209              */
   1210             private function getAuthorizationService(): AuthorizationServiceInterface
   1211             {
+  1212    74x          return $this->authorizationService ??= $this->createAuthorizationService();
   1213             }
   1214
   1215             /**
   1216              * Get the event dispatcher the client dispatches its own events through.
   1217              *
   1218              * It hands each of the client's HTTP and operation events to the client's telemetry
   1219              * listener, then to the dispatcher you passed (or a new one). The client's telemetry
   1220              * listener therefore hears this client's events only, and nothing is added to your
   1221              * dispatcher, so clients that share one dispatcher do not record each other's events.
   1222              */
   1223             private function getEventDispatcher(): EventDispatcherInterface
   1224             {
+  1225   517x          return $this->telemetryEventDispatcher ??= new TelemetryEventDispatcher(
+  1226   517x              $this->eventDispatcher ?? new EventDispatcher,
+  1227   517x              $this->getTelemetryListener(),
+  1228   517x          );
   1229             }
   1230
   1231             /**
   1232              * Get the HTTP service instance.
   1233              *
   1234              * @throws LogicException If the service is not available
   1235              */
   1236             private function getHttpService(): HttpServiceInterface
   1237             {
+  1238   496x          return $this->httpService ??= $this->createHttpService();
   1239             }
   1240
   1241             /**
   1242              * Build a model repository for the specified store.
   1243              *
   1244              * @param StoreInterface|string $store The store the repository reads and writes models in
   1245              *
   1246              * @throws ClientThrowable     If repository creation fails
   1247              * @throws LogicException      If the service is not available
   1248              * @throws ReflectionException If repository creation fails
   1249              */
   1250             private function getModelRepositoryForStore(StoreInterface | string $store): HttpModelRepository
   1251             {
+  1252    49x          return new HttpModelRepository(
+  1253    49x              httpService: $this->getHttpService(),
+  1254    49x              validator: $this->getSchemaValidator(),
+  1255    49x              storeId: self::getStoreId($store),
+  1256    49x          );
   1257             }
   1258
   1259             /**
   1260              * Build a model service for the specified store.
   1261              *
   1262              * @param StoreInterface|string $store The store to build the service for
   1263              *
   1264              * @throws ClientThrowable     If repository creation fails
   1265              * @throws LogicException      If the service is not available
   1266              * @throws ReflectionException If repository creation fails
   1267              */
   1268             private function getModelServiceForStore(StoreInterface | string $store): ModelService
   1269             {
+  1270    25x          return new ModelService(
+  1271    25x              modelRepository: $this->getModelRepositoryForStore($store),
+  1272    25x              language: $this->language,
+  1273    25x          );
   1274             }
   1275
   1276             /**
   1277              * Get the schema validator instance.
   1278              *
   1279              * @throws ClientThrowable
   1280              * @throws InvalidArgumentException
   1281              * @throws ReflectionException
   1282              */
   1283             private function getSchemaValidator(): SchemaValidatorInterface
   1284             {
+  1285   463x          if (! $this->schemaValidator instanceof SchemaValidatorInterface) {
+  1286   462x              $this->schemaValidator = AuthorizationModelSchemas::register(new SchemaValidator);
   1287                 }
   1288
+  1289   463x          return $this->schemaValidator;
   1290             }
   1291
   1292             /**
   1293              * Get the store repository instance.
   1294              *
   1295              * @throws LogicException If required services are not available
   1296              */
   1297             private function getStoreRepository(): StoreRepositoryInterface
   1298             {
+  1299   231x          return $this->storeRepository ??= $this->createStoreRepository();
   1300             }
   1301
   1302             /**
   1303              * Get the store service instance.
   1304              *
   1305              * @throws LogicException If the service is not available
   1306              */
   1307             private function getStoreService(): StoreServiceInterface
   1308             {
+  1309   231x          return $this->storeService ??= $this->createStoreService();
   1310             }
   1311
   1312             /**
   1313              * Get the telemetry listener instance.
   1314              */
   1315             private function getTelemetryListener(): TelemetryEventListenerInterface
   1316             {
+  1317   517x          return $this->telemetryListener ??= new TelemetryEventListener($this->telemetry);
   1318             }
   1319
   1320             /**
   1321              * Get the telemetry service instance.
   1322              *
   1323              * @throws LogicException If required services are not available
   1324              */
   1325             private function getTelemetryService(): TelemetryServiceInterface
   1326             {
+  1327   517x          return $this->telemetryService ??= $this->createTelemetryService();
   1328             }
   1329
   1330             /**
   1331              * Get the tuple filter service instance.
   1332              */
   1333             private function getTupleFilterService(): TupleFilterServiceInterface
   1334             {
+  1335   121x          return $this->tupleFilterService ??= new TupleFilterService;
   1336             }
   1337
   1338             /**
   1339              * Get the tuple repository instance.
   1340              *
   1341              * @throws LogicException If required services are not available
   1342              */
   1343             private function getTupleRepository(): TupleRepositoryInterface
   1344             {
+  1345   121x          return $this->tupleRepository ??= $this->createTupleRepository();
   1346             }
   1347
   1348             /**
   1349              * Get the tuple service instance, which every store shares.
   1350              *
   1351              * @throws LogicException If the service is not available
   1352              */
   1353             private function getTupleService(): TupleService
   1354             {
+  1355   121x          return $this->tupleService ??= new TupleService(
+  1356   121x              tupleRepository: $this->getTupleRepository(),
+  1357   121x              language: $this->language,
+  1358   121x          );
   1359             }
   1360
   1361             /**
   1362              * Read the PSR-18 client given to the constructor out of its SensitiveParameterValue.
   1363              *
   1364              * @throws LogicException If the held value is not a PSR-18 client
   1365              *
   1366              * @return HttpClientInterface|null The HTTP client you supplied, or null when the client discovers one
   1367              */
   1368             private function httpClient(): ?HttpClientInterface
   1369             {
+  1370   498x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
   1371             }
   1372
   1373             /**
   1374              * Mark where a call of the client begins, and run it in the client's language.
   1375              *
   1376              * It records the request the HTTP service holds as its last, without building the
   1377              * service, so getLastRequest() and getLastResponse() report null until the call sends a
   1378              * request. It then sets the Translator's default locale to the client's configured
   1379              * language, runs the callback, and restores the original default locale, so any
   1380              * translation made during the call uses the client's language.
   1381              *
   1382              * @template T
   1383              *
   1384              * @param callable(): T $callback The work of the call, run with the client's language as the default locale
   1385              *
   1386              * @throws Throwable Any exception thrown by the callback is re-thrown after cleanup
   1387              *
   1388              * @return T The result of the callback
   1389              */
   1390             private function inClientLanguage(callable $callback): mixed
   1391             {
+  1392   532x          $requestBeforeCall = $this->httpService?->getLastRequest();
+  1393   532x          $this->requestBeforeCall = null === $requestBeforeCall ? null : new SensitiveParameterValue($requestBeforeCall);
+  1394   532x          $originalLocale = Translator::getDefaultLocale();
   1395
   1396                 try {
+  1397   532x              $this->language->apply();
   1398
+  1399   532x              return $callback();
   1400                 } finally {
+  1401   532x              Translator::setDefaultLocale(locale: $originalLocale);
   1402                 }
   1403             }
   1404
   1405             /**
   1406              * Read the request the HTTP service held as its last when the most recent call began.
   1407              *
   1408              * @throws LogicException If the held value is not a PSR-7 request
   1409              *
   1410              * @return HttpRequestInterface|null The request, or null when no call has begun or none had been sent before it
   1411              */
   1412             private function requestBeforeCall(): ?HttpRequestInterface
   1413             {
+  1414    27x          return null === $this->requestBeforeCall ? null : HeldValue::request($this->requestBeforeCall);
   1415             }
   1416
   1417             /**
   1418              * Run one API call of the client as a recorded telemetry operation, in the client's language.
   1419              *
   1420              * Every API method of the client except dsl() runs through here, so this is where a call
   1421              * begins and where it is recorded as an operation: the telemetry service starts the
   1422              * operation before the work and ends it once with the call's outcome, and a streamed
   1423              * result ends its operation when the stream ends. Telemetry never changes the result. The
   1424              * call is marked and run in the client's language as inClientLanguage() describes.
   1425              *
   1426              * @param string                                          $operation The operation name (for example 'check')
   1427              * @param StoreInterface|string                           $store     The store the call targets, or '' for none
   1428              * @param AuthorizationModelInterface|string|null         $model     The model the call targets, if any
   1429              * @param callable(): (FailureInterface|SuccessInterface) $callback  The work of the call
   1430              *
   1431              * @throws Throwable Any exception thrown by the callback is re-thrown after the operation is recorded
   1432              *
   1433              * @return FailureInterface|SuccessInterface The result of the callback
   1434              */
   1435             private function runCall(
   1436                 string $operation,
   1437                 StoreInterface | string $store,
   1438                 AuthorizationModelInterface | string | null $model,
   1439                 callable $callback,
   1440             ): FailureInterface | SuccessInterface {
+  1441   516x          return $this->inClientLanguage(fn (): FailureInterface | SuccessInterface => OperationRecorder::record(
+  1442   516x              $this->getTelemetryService(...),
+  1443   516x              $this->telemetry,
+  1444   516x              $operation,
+  1445   516x              $store,
+  1446   516x              $model,
+  1447   516x              $callback,
+  1448   516x          ));
   1449             }
   1450
   1451             /**
   1452              * Run a call on the assertion service for a store as a recorded operation, in the client's language.
   1453              *
   1454              * The service is built for the store inside runCall(). When it cannot be built, for
   1455              * example because the store ID is empty, the call does not run and nothing is sent.
   1456              *
   1457              * @param string                                                                   $operation The operation name
   1458              * @param StoreInterface|string                                                    $store     The store, or its ID
   1459              * @param AuthorizationModelInterface|string                                       $model     The model, or its ID
   1460              * @param callable(AssertionServiceInterface): (FailureInterface|SuccessInterface) $call      The call to make on
   1461              *                                                                                            the service
   1462              *
   1463              * @throws Throwable Anything the call throws, after the language context is restored
   1464              *
   1465              * @return FailureInterface|SuccessInterface The call's result, or a Failure with the ClientThrowable that
   1466              *                                           kept the service from being built
   1467              */
   1468             private function withAssertionService(
   1469                 string $operation,
   1470                 StoreInterface | string $store,
   1471                 AuthorizationModelInterface | string $model,
   1472                 callable $call,
   1473             ): FailureInterface | SuccessInterface {
+  1474    25x          return $this->runCall(
+  1475    25x              $operation,
+  1476    25x              $store,
+  1477    25x              $model,
+  1478    25x              function () use ($store, $call): FailureInterface | SuccessInterface {
   1479                         try {
+  1480    25x                      $assertionService = $this->getAssertionServiceForStore($store);
+  1481     5x                  } catch (ClientThrowable $clientThrowable) {
+  1482     5x                      return new Failure($clientThrowable);
   1483                         }
   1484
+  1485    20x                  return $call($assertionService);
+  1486    25x              },
+  1487    25x          );
   1488             }
   1489         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

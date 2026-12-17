[evansims/openfga-php](../../README.md) / [src](README.md) / `Client.php`

# `src/Client.php`

**100.0%** of lines covered: 454 of 454.

[View on GitHub](https://github.com/evansims/openfga-php/blob/36b41588429b6af8d07943855eab7631f2f965bc/src/Client.php) at `36b4158`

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
     87              * The dispatcher the client dispatches its own events through, created on first use.
     88              */
     89             private ?TelemetryEventDispatcher $telemetryEventDispatcher = null;
     90
     91             /**
     92              * The tuple service, created on first use and shared by every store.
     93              */
     94             private ?TupleService $tupleService = null;
     95
     96             /**
     97              * Create a new OpenFGA client instance.
     98              *
     99              * This constructor supports comprehensive dependency injection for advanced use cases
    100              * while maintaining simple configuration for typical usage. All service dependencies
    101              * are optional and will be automatically created with sensible defaults if not provided.
    102              *
    103              * @param string                               $url                   The OpenFGA API URL to connect to
    104              * @param AuthenticationInterface|null         $authentication        The authentication strategy to use for API requests
    105              * @param Language                             $language              The language for i18n translations; defaults to English
    106              * @param int<0, max>|null                     $httpMaxRetries        Number of times one request may be sent again
    107              *                                                                    before giving up, from 0 to 15; defaults to 3
    108              *                                                                    (even when null is passed), and 0 turns every
    109              *                                                                    retry off. A request refused with 429 is sent
    110              *                                                                    again, and one that is safe to repeat, such
    111              *                                                                    as a check or a listing, also after 408, 422,
    112              *                                                                    502, 503 or 504 and after a transport error.
    113              *                                                                    Transport and response retries share this
    114              *                                                                    budget. Each response retry waits as long as
    115              *                                                                    a readable Retry-After asks, or else as the
    116              *                                                                    retry strategy's getRetryDelay() says, up to
    117              *                                                                    30 seconds. createStore(),
    118              *                                                                    createAuthorizationModel() and a transactional
    119              *                                                                    writeTuples() are sent again only after a 429,
    120              *                                                                    because the server may already have applied
    121              *                                                                    them. A non-transactional writeTuples() sends
    122              *                                                                    each chunk once here and retries it itself
    123              *                                                                    after a 409, 429 or 5xx, up to its own
    124              *                                                                    maxRetries.
    125              * @param HttpClientInterface|null             $httpClient            Optional PSR-18 HTTP client to use for requests; will use autodiscovery and use the first available if not specified
    126              * @param ResponseFactoryInterface|null        $httpResponseFactory   Optional PSR-17 HTTP response factory to use for requests; will use autodiscovery and use the first available if not specified
    127              * @param StreamFactoryInterface|null          $httpStreamFactory     Optional PSR-17 HTTP stream factory to use for requests; will use autodiscovery and use the first available if not specified
    128              * @param RequestFactoryInterface|null         $httpRequestFactory    Optional PSR-17 HTTP request factory to use for requests; will use autodiscovery and use the first available if not specified
    129              * @param TelemetryInterface|null              $telemetry             Optional telemetry provider for observability; pass null to disable telemetry
    130              * @param RetryStrategyInterface|null          $retryStrategy         Optional retry strategy for handling failed requests; defaults to exponential backoff
    131              * @param EventDispatcherInterface|null        $eventDispatcher       Optional event dispatcher for handling client events; defaults to a new EventDispatcher instance
    132              * @param AuthenticationServiceInterface|null  $authenticationService Optional authentication service instance; will be created automatically if not provided
    133              * @param AuthorizationServiceInterface|null   $authorizationService  Optional authorization service instance; will be created automatically if not provided
    134              * @param HttpServiceInterface|null            $httpService           Optional HTTP service instance; will be created automatically if not provided
    135              * @param SchemaValidatorInterface|null        $schemaValidator       Optional schema validator instance; will be created automatically if not provided
    136              * @param StoreRepositoryInterface|null        $storeRepository       Optional store repository instance; will be created automatically if not provided
    137              * @param StoreServiceInterface|null           $storeService          Optional store service instance; will be created automatically if not provided
    138              * @param TelemetryEventListenerInterface|null $telemetryListener     Optional telemetry event listener instance; will be created automatically if not provided
    139              * @param TelemetryServiceInterface|null       $telemetryService      Optional telemetry service instance; will be created automatically if not provided
    140              * @param TupleFilterServiceInterface|null     $tupleFilterService    Optional tuple filter service instance; will be created automatically if not provided
    141              * @param TupleRepositoryInterface|null        $tupleRepository       Optional tuple repository instance; will be created automatically if not provided
    142              * @param int                                  $httpMaxResponseBytes  Largest response body to read, in bytes (for
    143              *                                                                    example 4_194_304); a larger body fails the
    144              *                                                                    call (default 16 MiB). A value below 1 is
    145              *                                                                    treated as 1. A streamed list of objects is
    146              *                                                                    read line by line instead, each line up to
    147              *                                                                    1 MiB.
    148              * @param float|null                           $httpMaxRetryAfterWait The most seconds one request may spend waiting
    149              *                                                                    on Retry-After or backoff before resending a
    150              *                                                                    refused response (429, or 408, 422, 502, 503
    151              *                                                                    or 504 for one that is safe to repeat), for
    152              *                                                                    example 2.0. A wait that would go past it ends
    153              *                                                                    retrying and returns the refused response's
    154              *                                                                    failure. The limit applies to each HTTP
    155              *                                                                    request on its own, a token request included,
    156              *                                                                    not to a whole SDK call. Null sets no limit
    157              *                                                                    beyond httpMaxRetries and the 30-second cap on
    158              *                                                                    each wait; 0 turns off response retries.
    159              *
    160              * @throws ConfigurationException   If the URL is empty, is not an http or https URL with a host, or it carries
    161              *                                  user info, a query, a fragment, whitespace or a control character
    162              * @throws InvalidArgumentException If message translation parameters are invalid
    163              * @throws ReflectionException      If exception location capture fails
    164              *
    165              * @see https://openfga.dev/docs/getting-started/setup-sdk-client Client configuration guide
    166              */
    167             public function __construct(
    168                 #[SensitiveParameter]
    169                 private readonly string $url,
    170                 private readonly ?AuthenticationInterface $authentication = null,
    171                 private readonly Language $language = Language::English,
    172                 private readonly ?int $httpMaxRetries = 3,
    173                 #[SensitiveParameter]
    174                 ?HttpClientInterface $httpClient = null,
    175                 private readonly ?ResponseFactoryInterface $httpResponseFactory = null,
    176                 private readonly ?StreamFactoryInterface $httpStreamFactory = null,
    177                 private readonly ?RequestFactoryInterface $httpRequestFactory = null,
    178                 private readonly ?TelemetryInterface $telemetry = null,
    179                 private readonly ?RetryStrategyInterface $retryStrategy = null,
    180                 private readonly ?EventDispatcherInterface $eventDispatcher = null,
    181                 private ?AuthenticationServiceInterface $authenticationService = null,
    182                 private ?AuthorizationServiceInterface $authorizationService = null,
    183                 private ?HttpServiceInterface $httpService = null,
    184                 private ?SchemaValidatorInterface $schemaValidator = null,
    185                 private ?StoreRepositoryInterface $storeRepository = null,
    186                 private ?StoreServiceInterface $storeService = null,
    187                 private ?TelemetryEventListenerInterface $telemetryListener = null,
    188                 private ?TelemetryServiceInterface $telemetryService = null,
    189                 private ?TupleFilterServiceInterface $tupleFilterService = null,
    190                 private ?TupleRepositoryInterface $tupleRepository = null,
    191                 private readonly int $httpMaxResponseBytes = 16_777_216,
    192                 private readonly ?float $httpMaxRetryAfterWait = null,
    193             ) {
+   194   597x          if ('' === $url) {
+   195     1x              throw ConfigurationError::InvalidUrl->exception(context: ['message' => Translator::trans(Messages::CLIENT_URL_REQUIRED)]);
    196                 }
    197
+   198   596x          if (! self::isValidUrl($url)) {
+   199    32x              throw ConfigurationError::InvalidUrl->exception(context: ['url' => self::shownUrl($url)]);
    200                 }
    201
+   202   564x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
    203             }
    204
    205             /**
    206              * Show the client's settings, not the objects it holds, when it is dumped.
    207              *
    208              * print_r() and var_dump() call this, also when they print an exception trace that holds the client. A dump
    209              * shows the URL, the language, httpMaxRetries, httpMaxRetryAfterWait, httpMaxResponseBytes, and the type of the
    210              * authentication, HTTP client, retry strategy, and telemetry provider you supplied, or null for one you did not.
    211              * An anonymous class shows as its fully qualified parent class or first interface followed by @anonymous, for
    212              * example OpenFGA\Observability\TelemetryInterface@anonymous. Everything else the client holds is left out,
    213              * including the PSR-17 factories, the event dispatcher, and any service or repository you passed in, so nothing
    214              * your HTTP client keeps, such as the requests it recorded, appears. httpMaxRetries, httpMaxRetryAfterWait, and
    215              * httpMaxResponseBytes are shown as given to the constructor, not as clamped for use; a null httpMaxRetries means
    216              * the default of 3 applies.
    217              * var_export(), an (array) cast, and the dump() and dd() functions of symfony/var-dumper read the object's
    218              * properties directly, and dump() adds this array on top. They see the settings, the services and
    219              * collaborators the client holds, and a SensitiveParameterValue in place of the HTTP client you supplied, so
    220              * neither that client nor the requests it kept appear. The SDK's request manager hides the HTTP client the same
    221              * way, and the SDK's authentication strategies hide their credentials; an authentication object of your own is
    222              * shown as it presents itself. serialize() of a client that was given an HTTP client throws, because a
    223              * SensitiveParameterValue cannot be serialized.
    224              *
    225              * @throws LogicException If the held HTTP client is not a PSR-18 client
    226              *
    227              * @return array{
    228              *     url: string,
    229              *     language: string,
    230              *     httpMaxRetries: int|null,
    231              *     httpMaxRetryAfterWait: float|null,
    232              *     httpMaxResponseBytes: int,
    233              *     authentication: string|null,
    234              *     httpClient: string|null,
    235              *     retryStrategy: string|null,
    236              *     telemetry: string|null,
    237              * } The settings (for example 'httpMaxRetries' => 3) and collaborator types, or null for one not given
    238              */
    239             public function __debugInfo(): array
    240             {
+   241    50x          return [
+   242    50x              'url' => $this->url,
+   243    50x              'language' => $this->language->value,
+   244    50x              'httpMaxRetries' => $this->httpMaxRetries,
+   245    50x              'httpMaxRetryAfterWait' => $this->httpMaxRetryAfterWait,
+   246    50x              'httpMaxResponseBytes' => $this->httpMaxResponseBytes,
+   247    50x              'authentication' => null === $this->authentication ? null : get_debug_type($this->authentication),
+   248    50x              'httpClient' => null === $this->httpClient ? null : get_debug_type($this->httpClient()),
+   249    50x              'retryStrategy' => null === $this->retryStrategy ? null : get_debug_type($this->retryStrategy),
+   250    50x              'telemetry' => null === $this->telemetry ? null : get_debug_type($this->telemetry),
+   251    50x          ];
    252             }
    253
    254             /**
    255              * @inheritDoc
    256              *
    257              * @experimental Experimental in OpenFGA; may change in a minor release.
    258              */
    259             #[Override]
    260             public function authZen(): AuthZenInterface
    261             {
+   262    79x          return new AuthZen(
+   263    79x              getHttpService: $this->getHttpService(...),
+   264    79x              getSchemaValidator: $this->getSchemaValidator(...),
+   265    79x              runCall: $this->runCall(...),
+   266    79x          );
    267             }
    268
    269             /**
    270              * @inheritDoc
    271              *
    272              * @throws Throwable
    273              */
    274             #[Override]
    275             public function batchCheck(
    276                 StoreInterface | string $store,
    277                 AuthorizationModelInterface | string | null $model,
    278                 BatchCheckItemsInterface $checks,
    279                 ?Consistency $consistency = null,
    280             ): FailureInterface | SuccessInterface {
+   281     9x          return $this->runCall('batchCheck', $store, $model, function () use ($store, $model, $checks, $consistency) {
+   282     9x              $authorizationService = $this->getAuthorizationService();
    283
+   284     9x              return $authorizationService->batchCheck(
+   285     9x                  store: $store,
+   286     9x                  model: $model,
+   287     9x                  checks: $checks,
+   288     9x                  consistency: $consistency,
+   289     9x              );
+   290     9x          });
    291             }
    292
    293             /**
    294              * @inheritDoc
    295              *
    296              * @throws Throwable
    297              */
    298             #[Override]
    299             public function check(
    300                 StoreInterface | string $store,
    301                 AuthorizationModelInterface | string | null $model,
    302                 TupleKeyInterface $tuple,
    303                 ?bool $trace = null,
    304                 ?object $context = null,
    305                 ?TupleKeysInterface $contextualTuples = null,
    306                 ?Consistency $consistency = null,
    307             ): FailureInterface | SuccessInterface {
+   308    11x          return $this->runCall('check', $store, $model, function () use (
+   309    11x              $store,
+   310    11x              $model,
+   311    11x              $tuple,
+   312    11x              $trace,
+   313    11x              $context,
+   314    11x              $contextualTuples,
+   315    11x              $consistency,
+   316    11x          ) {
+   317    11x              $authorizationService = $this->getAuthorizationService();
    318
+   319    11x              return $authorizationService->check(
+   320    11x                  store: $store,
+   321    11x                  model: $model,
+   322    11x                  tupleKey: $tuple,
+   323    11x                  trace: $trace,
+   324    11x                  context: $context,
+   325    11x                  contextualTuples: $contextualTuples,
+   326    11x                  consistency: $consistency,
+   327    11x              );
+   328    11x          });
    329             }
    330
    331             /**
    332              * @inheritDoc
    333              *
    334              * @throws Throwable
    335              */
    336             #[Override]
    337             public function createAuthorizationModel(
    338                 StoreInterface | string $store,
    339                 TypeDefinitionsInterface $typeDefinitions,
    340                 ?ConditionsInterface $conditions = null,
    341                 SchemaVersion $schemaVersion = SchemaVersion::V1_1,
    342             ): FailureInterface | SuccessInterface {
+   343     5x          return $this->runCall('createAuthorizationModel', $store, null, function () use (
+   344     5x              $store,
+   345     5x              $typeDefinitions,
+   346     5x              $conditions,
+   347     5x              $schemaVersion,
+   348     5x          ) {
+   349     5x              $modelService = $this->getModelServiceForStore($store);
    350
+   351     5x              return $modelService->createModel(
+   352     5x                  typeDefinitions: $typeDefinitions,
+   353     5x                  conditions: $conditions,
+   354     5x                  schemaVersion: $schemaVersion,
+   355     5x              );
+   356     5x          });
    357             }
    358
    359             /**
    360              * @inheritDoc
    361              *
    362              * @throws Throwable
    363              */
    364             #[Override]
    365             public function createStore(
    366                 string $name,
    367             ): FailureInterface | SuccessInterface {
+   368     6x          return $this->runCall('createStore', '', null, function () use ($name) {
+   369     6x              $storeService = $this->getStoreService();
    370
+   371     6x              return $storeService->createStore(
+   372     6x                  name: $name,
+   373     6x              );
+   374     6x          });
    375             }
    376
    377             /**
    378              * @inheritDoc
    379              *
    380              * @throws Throwable
    381              */
    382             #[Override]
    383             public function deleteStore(
    384                 StoreInterface | string $store,
    385             ): FailureInterface | SuccessInterface {
+   386     5x          return $this->runCall('deleteStore', $store, null, function () use ($store) {
+   387     5x              $storeService = $this->getStoreService();
+   388     5x              $storeId = self::getStoreId($store);
    389
+   390     5x              return $storeService->deleteStore(
+   391     5x                  storeId: $storeId,
+   392     5x              );
+   393     5x          });
    394             }
    395
    396             /**
    397              * @inheritDoc
    398              *
    399              * @throws Throwable
    400              */
    401             #[Override]
    402             public function dsl(string $dsl): FailureInterface | SuccessInterface
    403             {
+   404    17x          return $this->inClientLanguage(function () use ($dsl) {
    405                     try {
+   406    17x                  $validator = $this->getSchemaValidator();
    407
+   408    17x                  return new Success(value: Transformer::fromDsl(
+   409    17x                      dsl: $dsl,
+   410    17x                      validator: $validator,
+   411    17x                  ));
+   412     6x              } catch (Throwable $throwable) {
+   413     6x                  return new Failure(error: $throwable);
    414                     }
+   415    17x          });
    416             }
    417
    418             /**
    419              * @inheritDoc
    420              *
    421              * @throws Throwable
    422              */
    423             #[Override]
    424             public function executeAssertions(
    425                 StoreInterface | string $store,
    426                 AuthorizationModelInterface | string $model,
    427                 ?AssertionsInterface $assertions = null,
    428             ): FailureInterface | SuccessInterface {
+   429    10x          return $this->withAssertionService(
+   430    10x              'executeAssertions',
+   431    10x              $store,
+   432    10x              $model,
+   433    10x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   434    10x                  ->executeAssertions(
+   435    10x                      authorizationModelId: self::getModelId($model),
+   436    10x                      assertions: $assertions,
+   437    10x                  ),
+   438    10x          );
    439             }
    440
    441             /**
    442              * @inheritDoc
    443              *
    444              * @throws Throwable
    445              */
    446             #[Override]
    447             public function expand(
    448                 StoreInterface | string $store,
    449                 TupleKeyInterface $tuple,
    450                 AuthorizationModelInterface | string | null $model = null,
    451                 ?TupleKeysInterface $contextualTuples = null,
    452                 ?Consistency $consistency = null,
    453             ): FailureInterface | SuccessInterface {
+   454     5x          return $this->runCall('expand', $store, $model, function () use (
+   455     5x              $store,
+   456     5x              $tuple,
+   457     5x              $model,
+   458     5x              $contextualTuples,
+   459     5x              $consistency,
+   460     5x          ) {
+   461     5x              $authorizationService = $this->getAuthorizationService();
    462
+   463     5x              return $authorizationService->expand(
+   464     5x                  store: $store,
+   465     5x                  tupleKey: $tuple,
+   466     5x                  model: $model,
+   467     5x                  contextualTuples: $contextualTuples,
+   468     5x                  consistency: $consistency,
+   469     5x              );
+   470     5x          });
    471             }
    472
    473             /**
    474              * @inheritDoc
    475              *
    476              * @throws Throwable
    477              */
    478             #[Override]
    479             public function getAssertionStatistics(
    480                 StoreInterface | string $store,
    481                 AuthorizationModelInterface | string $model,
    482             ): FailureInterface | SuccessInterface {
+   483     4x          return $this->withAssertionService(
+   484     4x              'getAssertionStatistics',
+   485     4x              $store,
+   486     4x              $model,
+   487     4x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   488     4x                  ->getAssertionStatistics(
+   489     4x                      store: $store,
+   490     4x                      authorizationModelId: self::getModelId($model),
+   491     4x                  ),
+   492     4x          );
    493             }
    494
    495             /**
    496              * @inheritDoc
    497              *
    498              * @throws Throwable
    499              */
    500             #[Override]
    501             public function getAuthorizationModel(
    502                 StoreInterface | string $store,
    503                 AuthorizationModelInterface | string $model,
    504             ): FailureInterface | SuccessInterface {
+   505     5x          return $this->runCall('getAuthorizationModel', $store, $model, function () use ($store, $model) {
+   506     5x              $modelService = $this->getModelServiceForStore($store);
+   507     5x              $modelId = self::getModelId($model);
    508
+   509     5x              return $modelService->findModel(
+   510     5x                  modelId: $modelId,
+   511     5x              );
+   512     5x          });
    513             }
    514
    515             /**
    516              * Get the configured language for i18n translations.
    517              *
    518              * @return string The configured language code
    519              */
    520             public function getLanguage(): string
    521             {
+   522     3x          return $this->language->locale();
    523             }
    524
    525             /**
    526              * Get the configured language enum for type-safe access.
    527              *
    528              * Returns the Language enum representing the currently configured
    529              * language, providing access to language metadata and type-safe operations.
    530              *
    531              * @return Language The configured language enum
    532              */
    533             public function getLanguageEnum(): Language
    534             {
+   535     1x          return $this->language;
    536             }
    537
    538             /**
    539              * @inheritDoc
    540              *
    541              * @throws LogicException If HTTP service is not available
    542              */
    543             #[Override]
    544             public function getLastRequest(): ?HttpRequestInterface
    545             {
+   546    27x          $request = $this->getHttpService()->getLastRequest();
    547
+   548    27x          return $request === $this->requestBeforeCall() ? null : $request;
    549             }
    550
    551             /**
    552              * @inheritDoc
    553              *
    554              * @throws LogicException If HTTP service is not available
    555              */
    556             #[Override]
    557             public function getLastResponse(): ?HttpResponseInterface
    558             {
+   559    16x          if (null === $this->getLastRequest()) {
+   560     6x              return null;
    561                 }
    562
+   563    12x          return $this->getHttpService()->getLastResponse();
    564             }
    565
    566             /**
    567              * @inheritDoc
    568              *
    569              * @throws Throwable
    570              */
    571             #[Override]
    572             public function getStore(
    573                 StoreInterface | string $store,
    574             ): FailureInterface | SuccessInterface {
+   575    18x          return $this->runCall('getStore', $store, null, function () use ($store) {
+   576    18x              $storeService = $this->getStoreService();
+   577    18x              $storeId = self::getStoreId($store);
    578
+   579    18x              return $storeService->findStore(
+   580    18x                  storeId: $storeId,
+   581    18x              );
+   582    18x          });
    583             }
    584
    585             /**
    586              * @inheritDoc
    587              *
    588              * @throws Throwable
    589              */
    590             #[Override]
    591             public function getTupleStatistics(
    592                 StoreInterface | string $store,
    593                 ?int $maxItems = null,
    594             ): FailureInterface | SuccessInterface {
+   595     9x          return $this->runCall('getTupleStatistics', $store, null, function () use ($store, $maxItems) {
+   596     9x              $tupleService = $this->getTupleService();
    597
+   598     9x              return $tupleService->getStatistics(
+   599     9x                  store: $store,
+   600     9x                  maxItems: $maxItems,
+   601     9x              );
+   602     9x          });
    603             }
    604
    605             /**
    606              * @inheritDoc
    607              *
    608              * @throws Throwable
    609              */
    610             #[Override]
    611             public function listAuthorizationModels(
    612                 StoreInterface | string $store,
    613                 ?string $continuationToken = null,
    614                 ?int $pageSize = null,
    615             ): FailureInterface | SuccessInterface {
+   616    16x          return $this->runCall('listAuthorizationModels', $store, null, function () use (
+   617    16x              $store,
+   618    16x              $continuationToken,
+   619    16x              $pageSize,
+   620    16x          ) {
+   621    16x              if (null !== $pageSize && 0 >= $pageSize) {
+   622     2x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_PAGE_SIZE_INVALID, ['className' => 'Client::listAuthorizationModels'])]);
    623                     }
    624
+   625    15x              $modelService = $this->getModelServiceForStore($store);
    626
+   627    15x              return $modelService->listAllModels(
+   628    15x                  continuationToken: $continuationToken,
+   629    15x                  pageSize: $pageSize,
+   630    15x              );
+   631    16x          });
    632             }
    633
    634             /**
    635              * @inheritDoc
    636              *
    637              * @throws Throwable
    638              */
    639             #[Override]
    640             public function listObjects(
    641                 StoreInterface | string $store,
    642                 AuthorizationModelInterface | string | null $model,
    643                 string $type,
    644                 string $relation,
    645                 string $user,
    646                 ?object $context = null,
    647                 ?TupleKeysInterface $contextualTuples = null,
    648                 ?Consistency $consistency = null,
    649             ): FailureInterface | SuccessInterface {
+   650     5x          return $this->runCall('listObjects', $store, $model, function () use (
+   651     5x              $store,
+   652     5x              $model,
+   653     5x              $type,
+   654     5x              $relation,
+   655     5x              $user,
+   656     5x              $context,
+   657     5x              $contextualTuples,
+   658     5x              $consistency,
+   659     5x          ) {
+   660     5x              $authorizationService = $this->getAuthorizationService();
    661
+   662     5x              return $authorizationService->listObjects(
+   663     5x                  store: $store,
+   664     5x                  model: $model,
+   665     5x                  type: $type,
+   666     5x                  relation: $relation,
+   667     5x                  user: $user,
+   668     5x                  context: $context,
+   669     5x                  contextualTuples: $contextualTuples,
+   670     5x                  consistency: $consistency,
+   671     5x              );
+   672     5x          });
    673             }
    674
    675             /**
    676              * @inheritDoc
    677              *
    678              * @throws Throwable
    679              */
    680             #[Override]
    681             public function listStores(
    682                 ?string $continuationToken = null,
    683                 ?int $pageSize = null,
    684                 ?string $name = null,
    685             ): FailureInterface | SuccessInterface {
+   686   204x          return $this->runCall('listStores', '', null, function () use ($continuationToken, $pageSize, $name) {
+   687   204x              $storeService = $this->getStoreService();
    688
    689                     // Always use the pagination-aware method that returns ListStoresResponse
+   690   204x              return $storeService->listStores(
+   691   204x                  continuationToken: $continuationToken,
+   692   204x                  pageSize: $pageSize,
+   693   204x                  name: $name,
+   694   204x              );
+   695   204x          });
    696             }
    697
    698             /**
    699              * @inheritDoc
    700              *
    701              * @throws Throwable
    702              */
    703             #[Override]
    704             public function listTupleChanges(
    705                 StoreInterface | string $store,
    706                 ?string $continuationToken = null,
    707                 ?int $pageSize = null,
    708                 ?string $type = null,
    709                 ?DateTimeImmutable $startTime = null,
    710             ): FailureInterface | SuccessInterface {
+   711    13x          return $this->runCall('listTupleChanges', $store, null, function () use (
+   712    13x              $store,
+   713    13x              $continuationToken,
+   714    13x              $pageSize,
+   715    13x              $type,
+   716    13x              $startTime,
+   717    13x          ) {
+   718    13x              $tupleService = $this->getTupleService();
    719
+   720    13x              return $tupleService->listChanges(
+   721    13x                  store: $store,
+   722    13x                  type: $type,
+   723    13x                  startTime: $startTime,
+   724    13x                  continuationToken: $continuationToken,
+   725    13x                  pageSize: $pageSize,
+   726    13x              );
+   727    13x          });
    728             }
    729
    730             /**
    731              * @inheritDoc
    732              *
    733              * @throws Throwable
    734              */
    735             #[Override]
    736             public function listUsers(
    737                 StoreInterface | string $store,
    738                 AuthorizationModelInterface | string | null $model,
    739                 string $object,
    740                 string $relation,
    741                 UserTypeFiltersInterface $userFilters,
    742                 ?object $context = null,
    743                 ?TupleKeysInterface $contextualTuples = null,
    744                 ?Consistency $consistency = null,
    745             ): FailureInterface | SuccessInterface {
+   746     6x          return $this->runCall('listUsers', $store, $model, function () use (
+   747     6x              $store,
+   748     6x              $model,
+   749     6x              $object,
+   750     6x              $relation,
+   751     6x              $userFilters,
+   752     6x              $context,
+   753     6x              $contextualTuples,
+   754     6x              $consistency,
+   755     6x          ) {
+   756     6x              $authorizationService = $this->getAuthorizationService();
    757
+   758     6x              return $authorizationService->listUsers(
+   759     6x                  store: $store,
+   760     6x                  model: $model,
+   761     6x                  object: $object,
+   762     6x                  relation: $relation,
+   763     6x                  userFilters: $userFilters,
+   764     6x                  context: $context,
+   765     6x                  contextualTuples: $contextualTuples,
+   766     6x                  consistency: $consistency,
+   767     6x              );
+   768     6x          });
    769             }
    770
    771             /**
    772              * @inheritDoc
    773              *
    774              * @throws Throwable
    775              */
    776             #[Override]
    777             public function readAssertions(
    778                 StoreInterface | string $store,
    779                 AuthorizationModelInterface | string $model,
    780             ): FailureInterface | SuccessInterface {
+   781     6x          return $this->withAssertionService(
+   782     6x              'readAssertions',
+   783     6x              $store,
+   784     6x              $model,
+   785     6x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   786     6x                  ->readAssertions(
+   787     6x                      authorizationModelId: self::getModelId($model),
+   788     6x                  ),
+   789     6x          );
    790             }
    791
    792             /**
    793              * @inheritDoc
    794              *
    795              * @throws Throwable
    796              */
    797             #[Override]
    798             public function readTuples(
    799                 StoreInterface | string $store,
    800                 ?TupleKeyInterface $tuple = null,
    801                 ?string $continuationToken = null,
    802                 ?int $pageSize = null,
    803                 ?Consistency $consistency = null,
    804             ): FailureInterface | SuccessInterface {
+   805    16x          return $this->runCall('readTuples', $store, null, function () use (
+   806    16x              $store,
+   807    16x              $tuple,
+   808    16x              $continuationToken,
+   809    16x              $pageSize,
+   810    16x              $consistency,
+   811    16x          ) {
+   812    16x              $tupleService = $this->getTupleService();
    813
+   814    16x              return $tupleService->read(
+   815    16x                  store: $store,
+   816    16x                  tupleKey: $tuple,
+   817    16x                  continuationToken: $continuationToken,
+   818    16x                  pageSize: $pageSize,
+   819    16x                  consistency: $consistency,
+   820    16x              );
+   821    16x          });
    822             }
    823
    824             /**
    825              * @inheritDoc
    826              *
    827              * @throws Throwable If request processing fails
    828              */
    829             #[Override]
    830             public function streamedListObjects(
    831                 StoreInterface | string $store,
    832                 AuthorizationModelInterface | string | null $model,
    833                 string $type,
    834                 string $relation,
    835                 string $user,
    836                 ?object $context = null,
    837                 ?TupleKeysInterface $contextualTuples = null,
    838                 ?Consistency $consistency = null,
    839             ): FailureInterface | SuccessInterface {
+   840    14x          return $this->runCall('streamedListObjects', $store, $model, function () use (
+   841    14x              $store,
+   842    14x              $model,
+   843    14x              $type,
+   844    14x              $relation,
+   845    14x              $user,
+   846    14x              $context,
+   847    14x              $contextualTuples,
+   848    14x              $consistency,
+   849    14x          ) {
+   850    14x              $authorizationService = $this->getAuthorizationService();
    851
+   852    14x              return $authorizationService->streamedListObjects(
+   853    14x                  store: $store,
+   854    14x                  model: $model,
+   855    14x                  type: $type,
+   856    14x                  relation: $relation,
+   857    14x                  user: $user,
+   858    14x                  context: $context,
+   859    14x                  contextualTuples: $contextualTuples,
+   860    14x                  consistency: $consistency,
+   861    14x              );
+   862    14x          });
    863             }
    864
    865             /**
    866              * @inheritDoc
    867              *
    868              * @throws Throwable
    869              */
    870             #[Override]
    871             public function tupleExists(
    872                 StoreInterface | string $store,
    873                 TupleKeyInterface $tuple,
    874             ): FailureInterface | SuccessInterface {
+   875    11x          return $this->runCall('tupleExists', $store, null, function () use ($store, $tuple) {
+   876    11x              $tupleService = $this->getTupleService();
    877
+   878    11x              return $tupleService->exists(
+   879    11x                  store: $store,
+   880    11x                  user: $tuple->getUser(),
+   881    11x                  relation: $tuple->getRelation(),
+   882    11x                  object: $tuple->getObject(),
+   883    11x              );
+   884    11x          });
    885             }
    886
    887             /**
    888              * @inheritDoc
    889              *
    890              * @throws Throwable
    891              */
    892             #[Override]
    893             public function writeAssertions(
    894                 StoreInterface | string $store,
    895                 AuthorizationModelInterface | string $model,
    896                 AssertionsInterface $assertions,
    897             ): FailureInterface | SuccessInterface {
+   898     5x          return $this->withAssertionService(
+   899     5x              'writeAssertions',
+   900     5x              $store,
+   901     5x              $model,
+   902     5x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   903     5x                  ->writeAssertions(
+   904     5x                      authorizationModelId: self::getModelId($model),
+   905     5x                      assertions: $assertions,
+   906     5x                  ),
+   907     5x          );
    908             }
    909
    910             /**
    911              * @inheritDoc
    912              *
    913              * @throws Throwable
    914              */
    915             #[Override]
    916             public function writeTuples(
    917                 StoreInterface | string $store,
    918                 AuthorizationModelInterface | string | null $model = null,
    919                 ?TupleKeysInterface $writes = null,
    920                 ?TupleKeysInterface $deletes = null,
    921                 bool $transactional = true,
    922                 int $maxParallelRequests = 1,
    923                 int $maxTuplesPerChunk = 100,
    924                 int $maxRetries = 0,
    925                 float $retryDelaySeconds = 1.0,
    926                 bool $stopOnFirstError = false,
    927                 ?OnDuplicateWrites $onDuplicateWrites = null,
    928                 ?OnMissingDeletes $onMissingDeletes = null,
    929             ): FailureInterface | SuccessInterface {
+   930    72x          return $this->runCall('writeTuples', $store, $model, function () use (
+   931    72x              $store,
+   932    72x              $model,
+   933    72x              $writes,
+   934    72x              $deletes,
+   935    72x              $transactional,
+   936    72x              $maxParallelRequests,
+   937    72x              $maxTuplesPerChunk,
+   938    72x              $maxRetries,
+   939    72x              $retryDelaySeconds,
+   940    72x              $stopOnFirstError,
+   941    72x              $onDuplicateWrites,
+   942    72x              $onMissingDeletes,
+   943    72x          ) {
+   944    72x              $tupleService = $this->getTupleService();
    945
+   946    72x              return $tupleService->writeBatch(
+   947    72x                  store: $store,
+   948    72x                  model: $model,
+   949    72x                  writes: $writes,
+   950    72x                  deletes: $deletes,
+   951    72x                  transactional: $transactional,
+   952    72x                  maxParallelRequests: $maxParallelRequests,
+   953    72x                  maxTuplesPerChunk: $maxTuplesPerChunk,
+   954    72x                  maxRetries: $maxRetries,
+   955    72x                  retryDelaySeconds: $retryDelaySeconds,
+   956    72x                  stopOnFirstError: $stopOnFirstError,
+   957    72x                  onDuplicateWrites: $onDuplicateWrites,
+   958    72x                  onMissingDeletes: $onMissingDeletes,
+   959    72x              );
+   960    72x          });
    961             }
    962
    963             /**
    964              * Get the authorization model ID from a given authorization model.
    965              *
    966              * If an instance of AuthorizationModelInterface is provided, the ID will be
    967              * retrieved from the object using the getId() method. Otherwise, the value
    968              * will be used as the authorization model ID.
    969              *
    970              * @param  AuthorizationModelInterface|string $model the authorization model to get the ID from
    971              * @return string                             the authorization model ID
    972              */
    973             private static function getModelId(AuthorizationModelInterface | string $model): string
    974             {
+   975    25x          if ($model instanceof AuthorizationModelInterface) {
+   976     3x              return $model->getId();
    977                 }
    978
+   979    22x          return $model;
    980             }
    981
    982             /**
    983              * Get the store ID from the given store.
    984              *
    985              * If the given store is an instance of StoreInterface, the ID will be retrieved
    986              * from the object using the getId() method. Otherwise, the given value will be
    987              * used as the store ID.
    988              *
    989              * @param  StoreInterface|string $store the store to get the ID from
    990              * @return string                the store ID
    991              */
    992             private static function getStoreId(StoreInterface | string $store): string
    993             {
+   994    72x          if ($store instanceof StoreInterface) {
+   995     3x              return $store->getId();
    996                 }
    997
+   998    69x          return $store;
    999             }
   1000
   1001             /**
   1002              * Check that a base URL is a plain http or https URL.
   1003              *
   1004              * The URL is valid when HttpUrl accepts it (no whitespace or control character, an http
   1005              * or https scheme and a non-empty host) and it carries no user info, query string or fragment.
   1006              *
   1007              * @param  string $url The configured base URL (for example 'https://api.fga.example/fga')
   1008              * @return bool   True when the client can use the URL as its base
   1009              */
   1010             private static function isValidUrl(#[SensitiveParameter] string $url): bool
   1011             {
+  1012   596x          $parts = HttpUrl::parse($url);
   1013
+  1014   596x          return null !== $parts
+  1015   596x              && ! isset($parts['user'])
+  1016   596x              && ! isset($parts['pass'])
+  1017   596x              && ! isset($parts['query'])
+  1018   596x              && ! isset($parts['fragment']);
   1019             }
   1020
   1021             /**
   1022              * Show a rejected base URL without anything secret or unprintable in it.
   1023              *
   1024              * When an @ follows the first ? or #, user info holding a raw ? or # cannot be told apart
   1025              * from a query holding an @, so only the scheme:// prefix and [redacted] are shown.
   1026              * Otherwise the URL is cut at its first ? or #, every whitespace or control byte is
   1027              * percent-encoded, and any user info is replaced with [redacted]. A URL that leaves
   1028              * nothing to show is shown as [redacted].
   1029              *
   1030              * @param  string $url The rejected base URL (for example 'https://user:pass@api.fga.example?api_key=abc')
   1031              * @return string The URL to show (for example 'https://[redacted]@api.fga.example')
   1032              */
   1033             private static function shownUrl(#[SensitiveParameter] string $url): string
   1034             {
+  1035    32x          $length = strcspn($url, '?#');
   1036
+  1037    32x          if (str_contains(substr($url, $length), '@')) {
+  1038     7x              return HttpUrl::schemePrefix($url) . RequestRedactor::PLACEHOLDER;
   1039                 }
   1040
+  1041    25x          $encoded = implode('', array_map(
+  1042    25x              static fn (string $byte): string => 0x20 >= ord($byte) || 0x7F === ord($byte) ? rawurlencode($byte) : $byte,
+  1043    25x              str_split(substr($url, 0, $length)),
+  1044    25x          ));
+  1045    25x          $shown = HttpUrl::withoutUserInfo($encoded);
   1046
+  1047    25x          return '' === $shown ? RequestRedactor::PLACEHOLDER : $shown;
   1048             }
   1049
   1050             /**
   1051              * Create authentication service.
   1052              *
   1053              * @throws LogicException If required services are not available
   1054              */
   1055             private function createAuthenticationService(): AuthenticationService
   1056             {
+  1057   490x          $telemetryService = $this->getTelemetryService();
   1058
+  1059   490x          return new AuthenticationService(
+  1060   490x              $this->authentication,
+  1061   490x              $telemetryService,
+  1062   490x          );
   1063             }
   1064
   1065             /**
   1066              * Create authorization service.
   1067              *
   1068              * @throws LogicException If required services are not available
   1069              */
   1070             private function createAuthorizationService(): AuthorizationService
   1071             {
+  1072    74x          $httpService = $this->getHttpService();
   1073
+  1074    74x          return new AuthorizationService($httpService);
   1075             }
   1076
   1077             /**
   1078              * Create HTTP service.
   1079              *
   1080              * @throws LogicException If required services are not available
   1081              */
   1082             private function createHttpService(): HttpService
   1083             {
+  1084   491x          $eventDispatcher = $this->getEventDispatcher();
+  1085   491x          $authenticationService = $this->getAuthenticationService();
   1086
+  1087   491x          $requestManager = new RequestManager(
+  1088   491x              url: $this->url,
+  1089   491x              maxRetries: max(0, min($this->httpMaxRetries ?? 3, 15)),
+  1090   491x              authorizationHeader: null, // Authorization header will be resolved dynamically via authenticationService
+  1091   491x              httpClient: $this->httpClient(),
+  1092   491x              httpResponseFactory: $this->httpResponseFactory,
+  1093   491x              httpStreamFactory: $this->httpStreamFactory,
+  1094   491x              httpRequestFactory: $this->httpRequestFactory,
+  1095   491x              telemetry: $this->telemetry,
+  1096   491x              retryStrategy: $this->retryStrategy,
+  1097   491x              authenticationService: $authenticationService,
+  1098   491x              maxRetryAfterWait: $this->httpMaxRetryAfterWait,
+  1099   491x          );
   1100
+  1101   491x          return new HttpService(
+  1102   491x              requestManager: $requestManager,
+  1103   491x              eventDispatcher: $eventDispatcher,
+  1104   491x              maxResponseBytes: max(1, $this->httpMaxResponseBytes),
+  1105   491x          );
   1106             }
   1107
   1108             /**
   1109              * Create store repository.
   1110              *
   1111              * @throws ClientThrowable
   1112              * @throws LogicException      If required services are not available
   1113              * @throws ReflectionException
   1114              */
   1115             private function createStoreRepository(): HttpStoreRepository
   1116             {
+  1117   231x          $httpService = $this->getHttpService();
+  1118   231x          $validator = $this->getSchemaValidator();
   1119
+  1120   231x          return new HttpStoreRepository($httpService, $validator);
   1121             }
   1122
   1123             /**
   1124              * Create store service.
   1125              *
   1126              * @throws LogicException If required services are not available
   1127              */
   1128             private function createStoreService(): StoreService
   1129             {
+  1130   231x          $storeRepository = $this->getStoreRepository();
   1131
+  1132   231x          return new StoreService($storeRepository);
   1133             }
   1134
   1135             /**
   1136              * Create the telemetry service.
   1137              *
   1138              * The service dispatches operation events through the client's event dispatcher, so the
   1139              * client's telemetry listener hears them. Nothing is registered on the dispatcher you pass.
   1140              *
   1141              * @throws LogicException If required services are not available
   1142              */
   1143             private function createTelemetryService(): TelemetryServiceInterface
   1144             {
+  1145   516x          return new EventAwareTelemetryService(
+  1146   516x              $this->telemetry,
+  1147   516x              $this->getEventDispatcher(),
+  1148   516x          );
   1149             }
   1150
   1151             /**
   1152              * Create tuple repository.
   1153              *
   1154              * @throws ClientThrowable
   1155              * @throws LogicException      If required services are not available
   1156              * @throws ReflectionException
   1157              */
   1158             private function createTupleRepository(): HttpTupleRepository
   1159             {
+  1160   121x          $httpService = $this->getHttpService();
+  1161   121x          $tupleFilterService = $this->getTupleFilterService();
+  1162   121x          $validator = $this->getSchemaValidator();
   1163
+  1164   121x          return new HttpTupleRepository($httpService, $tupleFilterService, $validator);
   1165             }
   1166
   1167             /**
   1168              * Build an assertion service for the specified store.
   1169              *
   1170              * @param StoreInterface|string $store The store to build the service for
   1171              *
   1172              * @throws ClientThrowable
   1173              * @throws LogicException      If the service is not available
   1174              * @throws ReflectionException
   1175              */
   1176             private function getAssertionServiceForStore(StoreInterface | string $store): AssertionService
   1177             {
+  1178    25x          return new AssertionService(
+  1179    25x              assertionRepository: new HttpAssertionRepository(
+  1180    25x                  httpService: $this->getHttpService(),
+  1181    25x                  validator: $this->getSchemaValidator(),
+  1182    25x                  storeId: self::getStoreId($store),
+  1183    25x              ),
+  1184    25x              language: $this->language,
+  1185    25x              authorizationService: $this->getAuthorizationService(),
+  1186    25x              storeId: self::getStoreId($store),
+  1187    25x              modelRepository: $this->getModelRepositoryForStore($store),
+  1188    25x          );
   1189             }
   1190
   1191             /**
   1192              * Get the authentication service instance.
   1193              *
   1194              * @throws LogicException If required services are not available
   1195              */
   1196             private function getAuthenticationService(): AuthenticationServiceInterface
   1197             {
+  1198   491x          return $this->authenticationService ??= $this->createAuthenticationService();
   1199             }
   1200
   1201             /**
   1202              * Get the authorization service instance.
   1203              *
   1204              * @throws LogicException If the service is not available
   1205              */
   1206             private function getAuthorizationService(): AuthorizationServiceInterface
   1207             {
+  1208    74x          return $this->authorizationService ??= $this->createAuthorizationService();
   1209             }
   1210
   1211             /**
   1212              * Get the event dispatcher the client dispatches its own events through.
   1213              *
   1214              * It hands each of the client's HTTP and operation events to the client's telemetry
   1215              * listener, then to the dispatcher you passed (or a new one). The client's telemetry
   1216              * listener therefore hears this client's events only, and nothing is added to your
   1217              * dispatcher, so clients that share one dispatcher do not record each other's events.
   1218              */
   1219             private function getEventDispatcher(): EventDispatcherInterface
   1220             {
+  1221   517x          return $this->telemetryEventDispatcher ??= new TelemetryEventDispatcher(
+  1222   517x              $this->eventDispatcher ?? new EventDispatcher,
+  1223   517x              $this->getTelemetryListener(),
+  1224   517x          );
   1225             }
   1226
   1227             /**
   1228              * Get the HTTP service instance.
   1229              *
   1230              * @throws LogicException If the service is not available
   1231              */
   1232             private function getHttpService(): HttpServiceInterface
   1233             {
+  1234   496x          return $this->httpService ??= $this->createHttpService();
   1235             }
   1236
   1237             /**
   1238              * Build a model repository for the specified store.
   1239              *
   1240              * @param StoreInterface|string $store The store the repository reads and writes models in
   1241              *
   1242              * @throws ClientThrowable     If repository creation fails
   1243              * @throws LogicException      If the service is not available
   1244              * @throws ReflectionException If repository creation fails
   1245              */
   1246             private function getModelRepositoryForStore(StoreInterface | string $store): HttpModelRepository
   1247             {
+  1248    49x          return new HttpModelRepository(
+  1249    49x              httpService: $this->getHttpService(),
+  1250    49x              validator: $this->getSchemaValidator(),
+  1251    49x              storeId: self::getStoreId($store),
+  1252    49x          );
   1253             }
   1254
   1255             /**
   1256              * Build a model service for the specified store.
   1257              *
   1258              * @param StoreInterface|string $store The store to build the service for
   1259              *
   1260              * @throws ClientThrowable     If repository creation fails
   1261              * @throws LogicException      If the service is not available
   1262              * @throws ReflectionException If repository creation fails
   1263              */
   1264             private function getModelServiceForStore(StoreInterface | string $store): ModelService
   1265             {
+  1266    25x          return new ModelService(
+  1267    25x              modelRepository: $this->getModelRepositoryForStore($store),
+  1268    25x              language: $this->language,
+  1269    25x          );
   1270             }
   1271
   1272             /**
   1273              * Get the schema validator instance.
   1274              *
   1275              * @throws ClientThrowable
   1276              * @throws InvalidArgumentException
   1277              * @throws ReflectionException
   1278              */
   1279             private function getSchemaValidator(): SchemaValidatorInterface
   1280             {
+  1281   463x          if (! $this->schemaValidator instanceof SchemaValidatorInterface) {
+  1282   462x              $this->schemaValidator = AuthorizationModelSchemas::register(new SchemaValidator);
   1283                 }
   1284
+  1285   463x          return $this->schemaValidator;
   1286             }
   1287
   1288             /**
   1289              * Get the store repository instance.
   1290              *
   1291              * @throws LogicException If required services are not available
   1292              */
   1293             private function getStoreRepository(): StoreRepositoryInterface
   1294             {
+  1295   231x          return $this->storeRepository ??= $this->createStoreRepository();
   1296             }
   1297
   1298             /**
   1299              * Get the store service instance.
   1300              *
   1301              * @throws LogicException If the service is not available
   1302              */
   1303             private function getStoreService(): StoreServiceInterface
   1304             {
+  1305   231x          return $this->storeService ??= $this->createStoreService();
   1306             }
   1307
   1308             /**
   1309              * Get the telemetry listener instance.
   1310              */
   1311             private function getTelemetryListener(): TelemetryEventListenerInterface
   1312             {
+  1313   517x          return $this->telemetryListener ??= new TelemetryEventListener($this->telemetry);
   1314             }
   1315
   1316             /**
   1317              * Get the telemetry service instance.
   1318              *
   1319              * @throws LogicException If required services are not available
   1320              */
   1321             private function getTelemetryService(): TelemetryServiceInterface
   1322             {
+  1323   517x          return $this->telemetryService ??= $this->createTelemetryService();
   1324             }
   1325
   1326             /**
   1327              * Get the tuple filter service instance.
   1328              */
   1329             private function getTupleFilterService(): TupleFilterServiceInterface
   1330             {
+  1331   121x          return $this->tupleFilterService ??= new TupleFilterService;
   1332             }
   1333
   1334             /**
   1335              * Get the tuple repository instance.
   1336              *
   1337              * @throws LogicException If required services are not available
   1338              */
   1339             private function getTupleRepository(): TupleRepositoryInterface
   1340             {
+  1341   121x          return $this->tupleRepository ??= $this->createTupleRepository();
   1342             }
   1343
   1344             /**
   1345              * Get the tuple service instance, which every store shares.
   1346              *
   1347              * @throws LogicException If the service is not available
   1348              */
   1349             private function getTupleService(): TupleService
   1350             {
+  1351   121x          return $this->tupleService ??= new TupleService(
+  1352   121x              tupleRepository: $this->getTupleRepository(),
+  1353   121x              language: $this->language,
+  1354   121x          );
   1355             }
   1356
   1357             /**
   1358              * Read the PSR-18 client given to the constructor out of its SensitiveParameterValue.
   1359              *
   1360              * @throws LogicException If the held value is not a PSR-18 client
   1361              *
   1362              * @return HttpClientInterface|null The HTTP client you supplied, or null when the client discovers one
   1363              */
   1364             private function httpClient(): ?HttpClientInterface
   1365             {
+  1366   498x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
   1367             }
   1368
   1369             /**
   1370              * Mark where a call of the client begins, and run it in the client's language.
   1371              *
   1372              * It records the request the HTTP service holds as its last, without building the
   1373              * service, so getLastRequest() and getLastResponse() report null until the call sends a
   1374              * request. It then sets the Translator's default locale to the client's configured
   1375              * language, runs the callback, and restores the original default locale, so any
   1376              * translation made during the call uses the client's language.
   1377              *
   1378              * @template T
   1379              *
   1380              * @param callable(): T $callback The work of the call, run with the client's language as the default locale
   1381              *
   1382              * @throws Throwable Any exception thrown by the callback is re-thrown after cleanup
   1383              *
   1384              * @return T The result of the callback
   1385              */
   1386             private function inClientLanguage(callable $callback): mixed
   1387             {
+  1388   532x          $requestBeforeCall = $this->httpService?->getLastRequest();
+  1389   532x          $this->requestBeforeCall = null === $requestBeforeCall ? null : new SensitiveParameterValue($requestBeforeCall);
+  1390   532x          $originalLocale = Translator::getDefaultLocale();
   1391
   1392                 try {
+  1393   532x              $this->language->apply();
   1394
+  1395   532x              return $callback();
   1396                 } finally {
+  1397   532x              Translator::setDefaultLocale(locale: $originalLocale);
   1398                 }
   1399             }
   1400
   1401             /**
   1402              * Read the request the HTTP service held as its last when the most recent call began.
   1403              *
   1404              * @throws LogicException If the held value is not a PSR-7 request
   1405              *
   1406              * @return HttpRequestInterface|null The request, or null when no call has begun or none had been sent before it
   1407              */
   1408             private function requestBeforeCall(): ?HttpRequestInterface
   1409             {
+  1410    27x          return null === $this->requestBeforeCall ? null : HeldValue::request($this->requestBeforeCall);
   1411             }
   1412
   1413             /**
   1414              * Run one API call of the client as a recorded telemetry operation, in the client's language.
   1415              *
   1416              * Every API method of the client except dsl() runs through here, so this is where a call
   1417              * begins and where it is recorded as an operation: the telemetry service starts the
   1418              * operation before the work and ends it once with the call's outcome, and a streamed
   1419              * result ends its operation when the stream ends. Telemetry never changes the result. The
   1420              * call is marked and run in the client's language as inClientLanguage() describes.
   1421              *
   1422              * @param string                                          $operation The operation name (for example 'check')
   1423              * @param StoreInterface|string                           $store     The store the call targets, or '' for none
   1424              * @param AuthorizationModelInterface|string|null         $model     The model the call targets, if any
   1425              * @param callable(): (FailureInterface|SuccessInterface) $callback  The work of the call
   1426              *
   1427              * @throws Throwable Any exception thrown by the callback is re-thrown after the operation is recorded
   1428              *
   1429              * @return FailureInterface|SuccessInterface The result of the callback
   1430              */
   1431             private function runCall(
   1432                 string $operation,
   1433                 StoreInterface | string $store,
   1434                 AuthorizationModelInterface | string | null $model,
   1435                 callable $callback,
   1436             ): FailureInterface | SuccessInterface {
+  1437   516x          return $this->inClientLanguage(fn (): FailureInterface | SuccessInterface => OperationRecorder::record(
+  1438   516x              $this->getTelemetryService(...),
+  1439   516x              $this->telemetry,
+  1440   516x              $operation,
+  1441   516x              $store,
+  1442   516x              $model,
+  1443   516x              $callback,
+  1444   516x          ));
   1445             }
   1446
   1447             /**
   1448              * Run a call on the assertion service for a store as a recorded operation, in the client's language.
   1449              *
   1450              * The service is built for the store inside runCall(). When it cannot be built, for
   1451              * example because the store ID is empty, the call does not run and nothing is sent.
   1452              *
   1453              * @param string                                                                   $operation The operation name
   1454              * @param StoreInterface|string                                                    $store     The store, or its ID
   1455              * @param AuthorizationModelInterface|string                                       $model     The model, or its ID
   1456              * @param callable(AssertionServiceInterface): (FailureInterface|SuccessInterface) $call      The call to make on
   1457              *                                                                                            the service
   1458              *
   1459              * @throws Throwable Anything the call throws, after the language context is restored
   1460              *
   1461              * @return FailureInterface|SuccessInterface The call's result, or a Failure with the ClientThrowable that
   1462              *                                           kept the service from being built
   1463              */
   1464             private function withAssertionService(
   1465                 string $operation,
   1466                 StoreInterface | string $store,
   1467                 AuthorizationModelInterface | string $model,
   1468                 callable $call,
   1469             ): FailureInterface | SuccessInterface {
+  1470    25x          return $this->runCall(
+  1471    25x              $operation,
+  1472    25x              $store,
+  1473    25x              $model,
+  1474    25x              function () use ($store, $call): FailureInterface | SuccessInterface {
   1475                         try {
+  1476    25x                      $assertionService = $this->getAssertionServiceForStore($store);
+  1477     5x                  } catch (ClientThrowable $clientThrowable) {
+  1478     5x                      return new Failure($clientThrowable);
   1479                         }
   1480
+  1481    20x                  return $call($assertionService);
+  1482    25x              },
+  1483    25x          );
   1484             }
   1485         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

[evansims/openfga-php](../../README.md) / [src](README.md) / `Client.php`

# `src/Client.php`

**100.0%** of lines covered: 416 of 416.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Client.php) at `47f6198`

## Uncovered lines

None.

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
     15         use OpenFGA\Models\Enums\{Consistency, SchemaVersion};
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
    100              * @param positive-int|null                    $httpMaxRetries        Number of times to retry a request that is
    101              *                                                                    safe to send again, such as a check or a
    102              *                                                                    listing, after a transport error before giving
    103              *                                                                    up; defaults to 3 (even when null is passed).
    104              *                                                                    createStore(), createAuthorizationModel() and
    105              *                                                                    writeTuples() are not resent after a transport
    106              *                                                                    error or by the retry strategy, because the
    107              *                                                                    server may already have applied them.
    108              * @param HttpClientInterface|null             $httpClient            Optional PSR-18 HTTP client to use for requests; will use autodiscovery and use the first available if not specified
    109              * @param ResponseFactoryInterface|null        $httpResponseFactory   Optional PSR-17 HTTP response factory to use for requests; will use autodiscovery and use the first available if not specified
    110              * @param StreamFactoryInterface|null          $httpStreamFactory     Optional PSR-17 HTTP stream factory to use for requests; will use autodiscovery and use the first available if not specified
    111              * @param RequestFactoryInterface|null         $httpRequestFactory    Optional PSR-17 HTTP request factory to use for requests; will use autodiscovery and use the first available if not specified
    112              * @param TelemetryInterface|null              $telemetry             Optional telemetry provider for observability; pass null to disable telemetry
    113              * @param RetryStrategyInterface|null          $retryStrategy         Optional retry strategy for handling failed requests; defaults to exponential backoff
    114              * @param EventDispatcherInterface|null        $eventDispatcher       Optional event dispatcher for handling client events; defaults to a new EventDispatcher instance
    115              * @param AuthenticationServiceInterface|null  $authenticationService Optional authentication service instance; will be created automatically if not provided
    116              * @param AuthorizationServiceInterface|null   $authorizationService  Optional authorization service instance; will be created automatically if not provided
    117              * @param HttpServiceInterface|null            $httpService           Optional HTTP service instance; will be created automatically if not provided
    118              * @param SchemaValidatorInterface|null        $schemaValidator       Optional schema validator instance; will be created automatically if not provided
    119              * @param StoreRepositoryInterface|null        $storeRepository       Optional store repository instance; will be created automatically if not provided
    120              * @param StoreServiceInterface|null           $storeService          Optional store service instance; will be created automatically if not provided
    121              * @param TelemetryEventListenerInterface|null $telemetryListener     Optional telemetry event listener instance; will be created automatically if not provided
    122              * @param TelemetryServiceInterface|null       $telemetryService      Optional telemetry service instance; will be created automatically if not provided
    123              * @param TupleFilterServiceInterface|null     $tupleFilterService    Optional tuple filter service instance; will be created automatically if not provided
    124              * @param TupleRepositoryInterface|null        $tupleRepository       Optional tuple repository instance; will be created automatically if not provided
    125              * @param int                                  $httpMaxResponseBytes  Largest response body to read, in bytes (for
    126              *                                                                    example 4_194_304); a larger body fails the
    127              *                                                                    call (default 16 MiB). A value below 1 is
    128              *                                                                    treated as 1. A streamed list of objects is
    129              *                                                                    read line by line instead, each line up to
    130              *                                                                    1 MiB.
    131              *
    132              * @throws ConfigurationException   If the URL is not an http or https URL with a host, or it carries user info,
    133              *                                  a query, a fragment, whitespace or a control character
    134              * @throws InvalidArgumentException If the URL or language parameter is empty
    135              * @throws ReflectionException      If exception location capture fails
    136              *
    137              * @see https://openfga.dev/docs/getting-started/setup-sdk-client Client configuration guide
    138              */
    139             public function __construct(
    140                 #[SensitiveParameter]
    141                 private readonly string $url,
    142                 private readonly ?AuthenticationInterface $authentication = null,
    143                 private readonly Language $language = Language::English,
    144                 private readonly ?int $httpMaxRetries = 3,
    145                 #[SensitiveParameter]
    146                 ?HttpClientInterface $httpClient = null,
    147                 private readonly ?ResponseFactoryInterface $httpResponseFactory = null,
    148                 private readonly ?StreamFactoryInterface $httpStreamFactory = null,
    149                 private readonly ?RequestFactoryInterface $httpRequestFactory = null,
    150                 private readonly ?TelemetryInterface $telemetry = null,
    151                 private readonly ?RetryStrategyInterface $retryStrategy = null,
    152                 private ?EventDispatcherInterface $eventDispatcher = null,
    153                 private ?AuthenticationServiceInterface $authenticationService = null,
    154                 private ?AuthorizationServiceInterface $authorizationService = null,
    155                 private ?HttpServiceInterface $httpService = null,
    156                 private ?SchemaValidatorInterface $schemaValidator = null,
    157                 private ?StoreRepositoryInterface $storeRepository = null,
    158                 private ?StoreServiceInterface $storeService = null,
    159                 private ?TelemetryEventListenerInterface $telemetryListener = null,
    160                 private ?TelemetryServiceInterface $telemetryService = null,
    161                 private ?TupleFilterServiceInterface $tupleFilterService = null,
    162                 private ?TupleRepositoryInterface $tupleRepository = null,
    163                 private readonly int $httpMaxResponseBytes = 16_777_216,
    164             ) {
+   165   420x          if ('' === $url) {
+   166     1x              throw new InvalidArgumentException('URL is required and cannot be empty');
    167                 }
    168
+   169   419x          if (! self::isValidUrl($url)) {
+   170    32x              throw ConfigurationError::InvalidUrl->exception(context: ['url' => self::shownUrl($url)]);
    171                 }
    172
+   173   387x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
    174             }
    175
    176             /**
    177              * Show the client's settings, not the objects it holds, when it is dumped.
    178              *
    179              * print_r() and var_dump() call this, also when they print an exception trace that holds the client. A dump
    180              * shows the URL, the language, httpMaxRetries, httpMaxResponseBytes, and the type of the authentication, HTTP
    181              * client, retry strategy, and telemetry provider you supplied, or null for one you did not. An anonymous class
    182              * shows as its fully qualified parent class or first interface followed by @anonymous, for example
    183              * OpenFGA\Observability\TelemetryInterface@anonymous. Everything else the client holds is left out, including
    184              * the PSR-17 factories, the event dispatcher, and any service or repository you passed in, so nothing your HTTP
    185              * client keeps, such as the requests it recorded, appears. httpMaxRetries and httpMaxResponseBytes are shown as
    186              * given to the constructor, not as clamped for use; a null httpMaxRetries means the default of 3 applies.
    187              * var_export(), an (array) cast, and the dump() and dd() functions of symfony/var-dumper read the object's
    188              * properties directly, and dump() adds this array on top. They see the settings, the services and
    189              * collaborators the client holds, and a SensitiveParameterValue in place of the HTTP client you supplied, so
    190              * neither that client nor the requests it kept appear. The SDK's request manager hides the HTTP client the same
    191              * way, and the SDK's authentication strategies hide their credentials; an authentication object of your own is
    192              * shown as it presents itself. serialize() of a client that was given an HTTP client throws, because a
    193              * SensitiveParameterValue cannot be serialized.
    194              *
    195              * @throws LogicException If the held HTTP client is not a PSR-18 client
    196              *
    197              * @return array{
    198              *     url: string,
    199              *     language: string,
    200              *     httpMaxRetries: int|null,
    201              *     httpMaxResponseBytes: int,
    202              *     authentication: string|null,
    203              *     httpClient: string|null,
    204              *     retryStrategy: string|null,
    205              *     telemetry: string|null,
    206              * } The settings (for example 'httpMaxRetries' => 3) and collaborator types, or null for one not given
    207              */
    208             public function __debugInfo(): array
    209             {
+   210    46x          return [
+   211    46x              'url' => $this->url,
+   212    46x              'language' => $this->language->value,
+   213    46x              'httpMaxRetries' => $this->httpMaxRetries,
+   214    46x              'httpMaxResponseBytes' => $this->httpMaxResponseBytes,
+   215    46x              'authentication' => null === $this->authentication ? null : get_debug_type($this->authentication),
+   216    46x              'httpClient' => null === $this->httpClient ? null : get_debug_type($this->httpClient()),
+   217    46x              'retryStrategy' => null === $this->retryStrategy ? null : get_debug_type($this->retryStrategy),
+   218    46x              'telemetry' => null === $this->telemetry ? null : get_debug_type($this->telemetry),
+   219    46x          ];
    220             }
    221
    222             /**
    223              * @inheritDoc
    224              *
    225              * @throws Throwable
    226              */
    227             #[Override]
    228             public function batchCheck(
    229                 StoreInterface | string $store,
    230                 AuthorizationModelInterface | string $model,
    231                 BatchCheckItemsInterface $checks,
    232             ): FailureInterface | SuccessInterface {
+   233     6x          return $this->runCall(function () use ($store, $model, $checks) {
+   234     6x              $authorizationService = $this->getAuthorizationService();
    235
+   236     6x              return $authorizationService->batchCheck(
+   237     6x                  store: $store,
+   238     6x                  model: $model,
+   239     6x                  checks: $checks,
+   240     6x              );
+   241     6x          });
    242             }
    243
    244             /**
    245              * @inheritDoc
    246              *
    247              * @throws Throwable
    248              */
    249             #[Override]
    250             public function check(
    251                 StoreInterface | string $store,
    252                 AuthorizationModelInterface | string $model,
    253                 TupleKeyInterface $tuple,
    254                 ?bool $trace = null,
    255                 ?object $context = null,
    256                 ?TupleKeysInterface $contextualTuples = null,
    257                 ?Consistency $consistency = null,
    258             ): FailureInterface | SuccessInterface {
+   259     5x          return $this->runCall(function () use (
+   260     5x              $store,
+   261     5x              $model,
+   262     5x              $tuple,
+   263     5x              $trace,
+   264     5x              $context,
+   265     5x              $contextualTuples,
+   266     5x              $consistency,
+   267     5x          ) {
+   268     5x              $authorizationService = $this->getAuthorizationService();
    269
+   270     5x              return $authorizationService->check(
+   271     5x                  store: $store,
+   272     5x                  model: $model,
+   273     5x                  tupleKey: $tuple,
+   274     5x                  trace: $trace,
+   275     5x                  context: $context,
+   276     5x                  contextualTuples: $contextualTuples,
+   277     5x                  consistency: $consistency,
+   278     5x              );
+   279     5x          });
    280             }
    281
    282             /**
    283              * @inheritDoc
    284              *
    285              * @throws Throwable
    286              */
    287             #[Override]
    288             public function createAuthorizationModel(
    289                 StoreInterface | string $store,
    290                 TypeDefinitionsInterface $typeDefinitions,
    291                 ?ConditionsInterface $conditions = null,
    292                 SchemaVersion $schemaVersion = SchemaVersion::V1_1,
    293             ): FailureInterface | SuccessInterface {
+   294     3x          return $this->runCall(function () use ($store, $typeDefinitions, $conditions, $schemaVersion) {
+   295     3x              $modelService = $this->getModelServiceForStore($store);
    296
+   297     3x              return $modelService->createModel(
+   298     3x                  typeDefinitions: $typeDefinitions,
+   299     3x                  conditions: $conditions,
+   300     3x                  schemaVersion: $schemaVersion,
+   301     3x              );
+   302     3x          });
    303             }
    304
    305             /**
    306              * @inheritDoc
    307              *
    308              * @throws Throwable
    309              */
    310             #[Override]
    311             public function createStore(
    312                 string $name,
    313             ): FailureInterface | SuccessInterface {
+   314     4x          return $this->runCall(function () use ($name) {
+   315     4x              $storeService = $this->getStoreService();
    316
+   317     4x              return $storeService->createStore(
+   318     4x                  name: $name,
+   319     4x              );
+   320     4x          });
    321             }
    322
    323             /**
    324              * @inheritDoc
    325              *
    326              * @throws Throwable
    327              */
    328             #[Override]
    329             public function deleteStore(
    330                 StoreInterface | string $store,
    331             ): FailureInterface | SuccessInterface {
+   332     2x          return $this->runCall(function () use ($store) {
+   333     2x              $storeService = $this->getStoreService();
+   334     2x              $storeId = self::getStoreId($store);
    335
+   336     2x              return $storeService->deleteStore(
+   337     2x                  storeId: $storeId,
+   338     2x              );
+   339     2x          });
    340             }
    341
    342             /**
    343              * @inheritDoc
    344              *
    345              * @throws Throwable
    346              */
    347             #[Override]
    348             public function dsl(string $dsl): FailureInterface | SuccessInterface
    349             {
+   350    16x          return $this->runCall(function () use ($dsl) {
    351                     try {
+   352    16x                  $validator = $this->getSchemaValidator();
    353
+   354    16x                  return new Success(value: Transformer::fromDsl(
+   355    16x                      dsl: $dsl,
+   356    16x                      validator: $validator,
+   357    16x                  ));
+   358     6x              } catch (Throwable $throwable) {
+   359     6x                  return new Failure(error: $throwable);
    360                     }
+   361    16x          });
    362             }
    363
    364             /**
    365              * @inheritDoc
    366              *
    367              * @throws Throwable
    368              */
    369             #[Override]
    370             public function executeAssertions(
    371                 StoreInterface | string $store,
    372                 AuthorizationModelInterface | string $model,
    373                 ?AssertionsInterface $assertions = null,
    374             ): FailureInterface | SuccessInterface {
+   375     9x          return $this->withAssertionService(
+   376     9x              $store,
+   377     9x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   378     9x                  ->executeAssertions(
+   379     9x                      authorizationModelId: self::getModelId($model),
+   380     9x                      assertions: $assertions,
+   381     9x                  ),
+   382     9x          );
    383             }
    384
    385             /**
    386              * @inheritDoc
    387              *
    388              * @throws Throwable
    389              */
    390             #[Override]
    391             public function expand(
    392                 StoreInterface | string $store,
    393                 TupleKeyInterface $tuple,
    394                 AuthorizationModelInterface | string | null $model = null,
    395                 ?TupleKeysInterface $contextualTuples = null,
    396                 ?Consistency $consistency = null,
    397             ): FailureInterface | SuccessInterface {
+   398     3x          return $this->runCall(function () use ($store, $tuple, $model, $contextualTuples, $consistency) {
+   399     3x              $authorizationService = $this->getAuthorizationService();
    400
+   401     3x              return $authorizationService->expand(
+   402     3x                  store: $store,
+   403     3x                  tupleKey: $tuple,
+   404     3x                  model: $model,
+   405     3x                  contextualTuples: $contextualTuples,
+   406     3x                  consistency: $consistency,
+   407     3x              );
+   408     3x          });
    409             }
    410
    411             /**
    412              * @inheritDoc
    413              *
    414              * @throws Throwable
    415              */
    416             #[Override]
    417             public function getAssertionStatistics(
    418                 StoreInterface | string $store,
    419                 AuthorizationModelInterface | string $model,
    420             ): FailureInterface | SuccessInterface {
+   421     3x          return $this->withAssertionService(
+   422     3x              $store,
+   423     3x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   424     3x                  ->getAssertionStatistics(
+   425     3x                      store: $store,
+   426     3x                      authorizationModelId: self::getModelId($model),
+   427     3x                  ),
+   428     3x          );
    429             }
    430
    431             /**
    432              * @inheritDoc
    433              *
    434              * @throws Throwable
    435              */
    436             #[Override]
    437             public function getAuthorizationModel(
    438                 StoreInterface | string $store,
    439                 AuthorizationModelInterface | string $model,
    440             ): FailureInterface | SuccessInterface {
+   441     3x          return $this->runCall(function () use ($store, $model) {
+   442     3x              $modelService = $this->getModelServiceForStore($store);
+   443     3x              $modelId = self::getModelId($model);
    444
+   445     3x              return $modelService->findModel(
+   446     3x                  modelId: $modelId,
+   447     3x              );
+   448     3x          });
    449             }
    450
    451             /**
    452              * Get the configured language for i18n translations.
    453              *
    454              * @return string The configured language code
    455              */
    456             public function getLanguage(): string
    457             {
+   458     3x          return $this->language->locale();
    459             }
    460
    461             /**
    462              * Get the configured language enum for type-safe access.
    463              *
    464              * Returns the Language enum representing the currently configured
    465              * language, providing access to language metadata and type-safe operations.
    466              *
    467              * @return Language The configured language enum
    468              */
    469             public function getLanguageEnum(): Language
    470             {
+   471     1x          return $this->language;
    472             }
    473
    474             /**
    475              * @inheritDoc
    476              *
    477              * @throws LogicException If HTTP service is not available
    478              */
    479             #[Override]
    480             public function getLastRequest(): ?HttpRequestInterface
    481             {
+   482    20x          $request = $this->getHttpService()->getLastRequest();
    483
+   484    20x          return $request === $this->requestBeforeCall() ? null : $request;
    485             }
    486
    487             /**
    488              * @inheritDoc
    489              *
    490              * @throws LogicException If HTTP service is not available
    491              */
    492             #[Override]
    493             public function getLastResponse(): ?HttpResponseInterface
    494             {
+   495    16x          if (null === $this->getLastRequest()) {
+   496     6x              return null;
    497                 }
    498
+   499    12x          return $this->getHttpService()->getLastResponse();
    500             }
    501
    502             /**
    503              * @inheritDoc
    504              *
    505              * @throws Throwable
    506              */
    507             #[Override]
    508             public function getStore(
    509                 StoreInterface | string $store,
    510             ): FailureInterface | SuccessInterface {
+   511     6x          return $this->runCall(function () use ($store) {
+   512     6x              $storeService = $this->getStoreService();
+   513     6x              $storeId = self::getStoreId($store);
    514
+   515     6x              return $storeService->findStore(
+   516     6x                  storeId: $storeId,
+   517     6x              );
+   518     6x          });
    519             }
    520
    521             /**
    522              * @inheritDoc
    523              *
    524              * @throws Throwable
    525              */
    526             #[Override]
    527             public function getTupleStatistics(
    528                 StoreInterface | string $store,
    529                 ?int $maxItems = null,
    530             ): FailureInterface | SuccessInterface {
+   531     8x          return $this->runCall(function () use ($store, $maxItems) {
+   532     8x              $tupleService = $this->getTupleService();
    533
+   534     8x              return $tupleService->getStatistics(
+   535     8x                  store: $store,
+   536     8x                  maxItems: $maxItems,
+   537     8x              );
+   538     8x          });
    539             }
    540
    541             /**
    542              * @inheritDoc
    543              *
    544              * @throws Throwable
    545              */
    546             #[Override]
    547             public function listAuthorizationModels(
    548                 StoreInterface | string $store,
    549                 ?string $continuationToken = null,
    550                 ?int $pageSize = null,
    551             ): FailureInterface | SuccessInterface {
+   552    12x          return $this->runCall(function () use ($store, $continuationToken, $pageSize) {
+   553    12x              if (null !== $pageSize && 0 >= $pageSize) {
+   554     1x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_PAGE_SIZE_INVALID, ['className' => 'Client::listAuthorizationModels'])]);
    555                     }
    556
+   557    12x              $modelService = $this->getModelServiceForStore($store);
    558
+   559    12x              return $modelService->listAllModels(
+   560    12x                  continuationToken: $continuationToken,
+   561    12x                  pageSize: $pageSize,
+   562    12x              );
+   563    12x          });
    564             }
    565
    566             /**
    567              * @inheritDoc
    568              *
    569              * @throws Throwable
    570              */
    571             #[Override]
    572             public function listObjects(
    573                 StoreInterface | string $store,
    574                 AuthorizationModelInterface | string $model,
    575                 string $type,
    576                 string $relation,
    577                 string $user,
    578                 ?object $context = null,
    579                 ?TupleKeysInterface $contextualTuples = null,
    580                 ?Consistency $consistency = null,
    581             ): FailureInterface | SuccessInterface {
+   582     3x          return $this->runCall(function () use (
+   583     3x              $store,
+   584     3x              $model,
+   585     3x              $type,
+   586     3x              $relation,
+   587     3x              $user,
+   588     3x              $context,
+   589     3x              $contextualTuples,
+   590     3x              $consistency,
+   591     3x          ) {
+   592     3x              $authorizationService = $this->getAuthorizationService();
    593
+   594     3x              return $authorizationService->listObjects(
+   595     3x                  store: $store,
+   596     3x                  model: $model,
+   597     3x                  type: $type,
+   598     3x                  relation: $relation,
+   599     3x                  user: $user,
+   600     3x                  context: $context,
+   601     3x                  contextualTuples: $contextualTuples,
+   602     3x                  consistency: $consistency,
+   603     3x              );
+   604     3x          });
    605             }
    606
    607             /**
    608              * @inheritDoc
    609              *
    610              * @throws Throwable
    611              */
    612             #[Override]
    613             public function listStores(
    614                 ?string $continuationToken = null,
    615                 ?int $pageSize = null,
    616             ): FailureInterface | SuccessInterface {
+   617   167x          return $this->runCall(function () use ($continuationToken, $pageSize) {
+   618   167x              $storeService = $this->getStoreService();
    619
    620                     // Always use the pagination-aware method that returns ListStoresResponse
+   621   167x              return $storeService->listStores(
+   622   167x                  continuationToken: $continuationToken,
+   623   167x                  pageSize: $pageSize,
+   624   167x              );
+   625   167x          });
    626             }
    627
    628             /**
    629              * @inheritDoc
    630              *
    631              * @throws Throwable
    632              */
    633             #[Override]
    634             public function listTupleChanges(
    635                 StoreInterface | string $store,
    636                 ?string $continuationToken = null,
    637                 ?int $pageSize = null,
    638                 ?string $type = null,
    639                 ?DateTimeImmutable $startTime = null,
    640             ): FailureInterface | SuccessInterface {
+   641    11x          return $this->runCall(function () use ($store, $continuationToken, $pageSize, $type, $startTime) {
+   642    11x              $tupleService = $this->getTupleService();
    643
+   644    11x              return $tupleService->listChanges(
+   645    11x                  store: $store,
+   646    11x                  type: $type,
+   647    11x                  startTime: $startTime,
+   648    11x                  continuationToken: $continuationToken,
+   649    11x                  pageSize: $pageSize,
+   650    11x              );
+   651    11x          });
    652             }
    653
    654             /**
    655              * @inheritDoc
    656              *
    657              * @throws Throwable
    658              */
    659             #[Override]
    660             public function listUsers(
    661                 StoreInterface | string $store,
    662                 AuthorizationModelInterface | string $model,
    663                 string $object,
    664                 string $relation,
    665                 UserTypeFiltersInterface $userFilters,
    666                 ?object $context = null,
    667                 ?TupleKeysInterface $contextualTuples = null,
    668                 ?Consistency $consistency = null,
    669             ): FailureInterface | SuccessInterface {
+   670     4x          return $this->runCall(function () use (
+   671     4x              $store,
+   672     4x              $model,
+   673     4x              $object,
+   674     4x              $relation,
+   675     4x              $userFilters,
+   676     4x              $context,
+   677     4x              $contextualTuples,
+   678     4x              $consistency,
+   679     4x          ) {
+   680     4x              $authorizationService = $this->getAuthorizationService();
    681
+   682     4x              return $authorizationService->listUsers(
+   683     4x                  store: $store,
+   684     4x                  model: $model,
+   685     4x                  object: $object,
+   686     4x                  relation: $relation,
+   687     4x                  userFilters: $userFilters,
+   688     4x                  context: $context,
+   689     4x                  contextualTuples: $contextualTuples,
+   690     4x                  consistency: $consistency,
+   691     4x              );
+   692     4x          });
    693             }
    694
    695             /**
    696              * @inheritDoc
    697              *
    698              * @throws Throwable
    699              */
    700             #[Override]
    701             public function readAssertions(
    702                 StoreInterface | string $store,
    703                 AuthorizationModelInterface | string $model,
    704             ): FailureInterface | SuccessInterface {
+   705     4x          return $this->withAssertionService(
+   706     4x              $store,
+   707     4x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   708     4x                  ->readAssertions(
+   709     4x                      authorizationModelId: self::getModelId($model),
+   710     4x                  ),
+   711     4x          );
    712             }
    713
    714             /**
    715              * @inheritDoc
    716              *
    717              * @throws Throwable
    718              */
    719             #[Override]
    720             public function readTuples(
    721                 StoreInterface | string $store,
    722                 ?TupleKeyInterface $tuple = null,
    723                 ?string $continuationToken = null,
    724                 ?int $pageSize = null,
    725                 ?Consistency $consistency = null,
    726             ): FailureInterface | SuccessInterface {
+   727    13x          return $this->runCall(function () use ($store, $tuple, $continuationToken, $pageSize, $consistency) {
+   728    13x              $tupleService = $this->getTupleService();
    729
+   730    13x              return $tupleService->read(
+   731    13x                  store: $store,
+   732    13x                  tupleKey: $tuple,
+   733    13x                  continuationToken: $continuationToken,
+   734    13x                  pageSize: $pageSize,
+   735    13x                  consistency: $consistency,
+   736    13x              );
+   737    13x          });
    738             }
    739
    740             /**
    741              * @inheritDoc
    742              *
    743              * @throws Throwable If request processing fails
    744              */
    745             #[Override]
    746             public function streamedListObjects(
    747                 StoreInterface | string $store,
    748                 AuthorizationModelInterface | string $model,
    749                 string $type,
    750                 string $relation,
    751                 string $user,
    752                 ?object $context = null,
    753                 ?TupleKeysInterface $contextualTuples = null,
    754                 ?Consistency $consistency = null,
    755             ): FailureInterface | SuccessInterface {
+   756    10x          return $this->runCall(function () use (
+   757    10x              $store,
+   758    10x              $model,
+   759    10x              $type,
+   760    10x              $relation,
+   761    10x              $user,
+   762    10x              $context,
+   763    10x              $contextualTuples,
+   764    10x              $consistency,
+   765    10x          ) {
+   766    10x              $authorizationService = $this->getAuthorizationService();
    767
+   768    10x              return $authorizationService->streamedListObjects(
+   769    10x                  store: $store,
+   770    10x                  model: $model,
+   771    10x                  type: $type,
+   772    10x                  relation: $relation,
+   773    10x                  user: $user,
+   774    10x                  context: $context,
+   775    10x                  contextualTuples: $contextualTuples,
+   776    10x                  consistency: $consistency,
+   777    10x              );
+   778    10x          });
    779             }
    780
    781             /**
    782              * @inheritDoc
    783              *
    784              * @throws Throwable
    785              */
    786             #[Override]
    787             public function tupleExists(
    788                 StoreInterface | string $store,
    789                 TupleKeyInterface $tuple,
    790             ): FailureInterface | SuccessInterface {
+   791    10x          return $this->runCall(function () use ($store, $tuple) {
+   792    10x              $tupleService = $this->getTupleService();
    793
+   794    10x              return $tupleService->exists(
+   795    10x                  store: $store,
+   796    10x                  user: $tuple->getUser(),
+   797    10x                  relation: $tuple->getRelation(),
+   798    10x                  object: $tuple->getObject(),
+   799    10x              );
+   800    10x          });
    801             }
    802
    803             /**
    804              * @inheritDoc
    805              *
    806              * @throws Throwable
    807              */
    808             #[Override]
    809             public function writeAssertions(
    810                 StoreInterface | string $store,
    811                 AuthorizationModelInterface | string $model,
    812                 AssertionsInterface $assertions,
    813             ): FailureInterface | SuccessInterface {
+   814     3x          return $this->withAssertionService(
+   815     3x              $store,
+   816     3x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   817     3x                  ->writeAssertions(
+   818     3x                      authorizationModelId: self::getModelId($model),
+   819     3x                      assertions: $assertions,
+   820     3x                  ),
+   821     3x          );
    822             }
    823
    824             /**
    825              * @inheritDoc
    826              *
    827              * @throws Throwable
    828              */
    829             #[Override]
    830             public function writeTuples(
    831                 StoreInterface | string $store,
    832                 AuthorizationModelInterface | string $model,
    833                 ?TupleKeysInterface $writes = null,
    834                 ?TupleKeysInterface $deletes = null,
    835                 bool $transactional = true,
    836                 int $maxParallelRequests = 1,
    837                 int $maxTuplesPerChunk = 100,
    838                 int $maxRetries = 0,
    839                 float $retryDelaySeconds = 1.0,
    840                 bool $stopOnFirstError = false,
    841             ): FailureInterface | SuccessInterface {
+   842    63x          return $this->runCall(function () use (
+   843    63x              $store,
+   844    63x              $model,
+   845    63x              $writes,
+   846    63x              $deletes,
+   847    63x              $transactional,
+   848    63x              $maxParallelRequests,
+   849    63x              $maxTuplesPerChunk,
+   850    63x              $maxRetries,
+   851    63x              $retryDelaySeconds,
+   852    63x              $stopOnFirstError,
+   853    63x          ) {
+   854    63x              $tupleService = $this->getTupleService();
    855
+   856    63x              return $tupleService->writeBatch(
+   857    63x                  store: $store,
+   858    63x                  model: $model,
+   859    63x                  writes: $writes,
+   860    63x                  deletes: $deletes,
+   861    63x                  transactional: $transactional,
+   862    63x                  maxParallelRequests: $maxParallelRequests,
+   863    63x                  maxTuplesPerChunk: $maxTuplesPerChunk,
+   864    63x                  maxRetries: $maxRetries,
+   865    63x                  retryDelaySeconds: $retryDelaySeconds,
+   866    63x                  stopOnFirstError: $stopOnFirstError,
+   867    63x              );
+   868    63x          });
    869             }
    870
    871             /**
    872              * Get the authorization model ID from a given authorization model.
    873              *
    874              * If an instance of AuthorizationModelInterface is provided, the ID will be
    875              * retrieved from the object using the getId() method. Otherwise, the value
    876              * will be used as the authorization model ID.
    877              *
    878              * @param  AuthorizationModelInterface|string $model the authorization model to get the ID from
    879              * @return string                             the authorization model ID
    880              */
    881             private static function getModelId(AuthorizationModelInterface | string $model): string
    882             {
+   883    17x          if ($model instanceof AuthorizationModelInterface) {
+   884     3x              return $model->getId();
    885                 }
    886
+   887    14x          return $model;
    888             }
    889
    890             /**
    891              * Get the store ID from the given store.
    892              *
    893              * If the given store is an instance of StoreInterface, the ID will be retrieved
    894              * from the object using the getId() method. Otherwise, the given value will be
    895              * used as the store ID.
    896              *
    897              * @param  StoreInterface|string $store the store to get the ID from
    898              * @return string                the store ID
    899              */
    900             private static function getStoreId(StoreInterface | string $store): string
    901             {
+   902    44x          if ($store instanceof StoreInterface) {
+   903     3x              return $store->getId();
    904                 }
    905
+   906    41x          return $store;
    907             }
    908
    909             /**
    910              * Check that a base URL is a plain http or https URL.
    911              *
    912              * The URL is valid when HttpUrl accepts it (no whitespace or control character, an http
    913              * or https scheme and a non-empty host) and it carries no user info, query string or fragment.
    914              *
    915              * @param  string $url The configured base URL (for example 'https://api.fga.example/fga')
    916              * @return bool   True when the client can use the URL as its base
    917              */
    918             private static function isValidUrl(#[SensitiveParameter] string $url): bool
    919             {
+   920   419x          $parts = HttpUrl::parse($url);
    921
+   922   419x          return null !== $parts
+   923   419x              && ! isset($parts['user'])
+   924   419x              && ! isset($parts['pass'])
+   925   419x              && ! isset($parts['query'])
+   926   419x              && ! isset($parts['fragment']);
    927             }
    928
    929             /**
    930              * Show a rejected base URL without anything secret or unprintable in it.
    931              *
    932              * When an @ follows the first ? or #, user info holding a raw ? or # cannot be told apart
    933              * from a query holding an @, so only the scheme:// prefix and [redacted] are shown.
    934              * Otherwise the URL is cut at its first ? or #, every whitespace or control byte is
    935              * percent-encoded, and any user info is replaced with [redacted]. A URL that leaves
    936              * nothing to show is shown as [redacted].
    937              *
    938              * @param  string $url The rejected base URL (for example 'https://user:pass@api.fga.example?api_key=abc')
    939              * @return string The URL to show (for example 'https://[redacted]@api.fga.example')
    940              */
    941             private static function shownUrl(#[SensitiveParameter] string $url): string
    942             {
+   943    32x          $length = strcspn($url, '?#');
    944
+   945    32x          if (str_contains(substr($url, $length), '@')) {
+   946     7x              return HttpUrl::schemePrefix($url) . RequestRedactor::PLACEHOLDER;
    947                 }
    948
+   949    25x          $encoded = implode('', array_map(
+   950    25x              static fn (string $byte): string => 0x20 >= ord($byte) || 0x7F === ord($byte) ? rawurlencode($byte) : $byte,
+   951    25x              str_split(substr($url, 0, $length)),
+   952    25x          ));
+   953    25x          $shown = HttpUrl::withoutUserInfo($encoded);
    954
+   955    25x          return '' === $shown ? RequestRedactor::PLACEHOLDER : $shown;
    956             }
    957
    958             /**
    959              * Create authentication service.
    960              *
    961              * @throws LogicException If required services are not available
    962              */
    963             private function createAuthenticationService(): AuthenticationService
    964             {
+   965   346x          $telemetryService = $this->getTelemetryService();
    966
+   967   346x          return new AuthenticationService(
+   968   346x              $this->authentication,
+   969   346x              $telemetryService,
+   970   346x          );
    971             }
    972
    973             /**
    974              * Create authorization service.
    975              *
    976              * @throws LogicException If required services are not available
    977              */
    978             private function createAuthorizationService(): AuthorizationService
    979             {
+   980    50x          $httpService = $this->getHttpService();
    981
+   982    50x          return new AuthorizationService($httpService);
    983             }
    984
    985             /**
    986              * Create HTTP service.
    987              *
    988              * @throws LogicException If required services are not available
    989              */
    990             private function createHttpService(): HttpService
    991             {
+   992   346x          $eventDispatcher = $this->getEventDispatcher();
+   993   346x          $authenticationService = $this->getAuthenticationService();
    994
+   995   346x          $requestManager = new RequestManager(
+   996   346x              url: $this->url,
+   997   346x              maxRetries: max(0, min($this->httpMaxRetries ?? 3, 15)),
+   998   346x              authorizationHeader: null, // Authorization header will be resolved dynamically via authenticationService
+   999   346x              httpClient: $this->httpClient(),
+  1000   346x              httpResponseFactory: $this->httpResponseFactory,
+  1001   346x              httpStreamFactory: $this->httpStreamFactory,
+  1002   346x              httpRequestFactory: $this->httpRequestFactory,
+  1003   346x              telemetry: $this->telemetry,
+  1004   346x              retryStrategy: $this->retryStrategy,
+  1005   346x              authenticationService: $authenticationService,
+  1006   346x          );
   1007
+  1008   346x          return new HttpService(
+  1009   346x              requestManager: $requestManager,
+  1010   346x              eventDispatcher: $eventDispatcher,
+  1011   346x              maxResponseBytes: max(1, $this->httpMaxResponseBytes),
+  1012   346x          );
   1013             }
   1014
   1015             /**
   1016              * Create store repository.
   1017              *
   1018              * @throws ClientThrowable
   1019              * @throws LogicException      If required services are not available
   1020              * @throws ReflectionException
   1021              */
   1022             private function createStoreRepository(): HttpStoreRepository
   1023             {
+  1024   177x          $httpService = $this->getHttpService();
+  1025   177x          $validator = $this->getSchemaValidator();
   1026
+  1027   177x          return new HttpStoreRepository($httpService, $validator);
   1028             }
   1029
   1030             /**
   1031              * Create store service.
   1032              *
   1033              * @throws LogicException If required services are not available
   1034              */
   1035             private function createStoreService(): StoreService
   1036             {
+  1037   177x          $storeRepository = $this->getStoreRepository();
   1038
+  1039   177x          return new StoreService($storeRepository);
   1040             }
   1041
   1042             /**
   1043              * Create telemetry service with event listeners.
   1044              *
   1045              * @throws LogicException If required services are not available
   1046              */
   1047             private function createTelemetryService(): TelemetryServiceInterface
   1048             {
+  1049   346x          $eventDispatcher = $this->getEventDispatcher();
+  1050   346x          $telemetryListener = $this->getTelemetryListener();
   1051
   1052                 // Register telemetry event listeners
+  1053   346x          $eventDispatcher->addListener(
+  1054   346x              'OpenFGA\\Events\\HttpRequestSentEvent',
+  1055   346x              static function (object $event) use ($telemetryListener): void {
+  1056   254x                  if ($event instanceof HttpRequestSentEvent) {
+  1057   254x                      $telemetryListener->onHttpRequestSent($event);
   1058                         }
+  1059   346x              },
+  1060   346x          );
+  1061   346x          $eventDispatcher->addListener(
+  1062   346x              'OpenFGA\\Events\\HttpResponseReceivedEvent',
+  1063   346x              static function (object $event) use ($telemetryListener): void {
+  1064   254x                  if ($event instanceof HttpResponseReceivedEvent) {
+  1065   254x                      $telemetryListener->onHttpResponseReceived($event);
   1066                         }
+  1067   346x              },
+  1068   346x          );
+  1069   346x          $eventDispatcher->addListener(
+  1070   346x              'OpenFGA\\Events\\OperationStartedEvent',
+  1071   346x              static function (object $event) use ($telemetryListener): void {
   1072                         if ($event instanceof OperationStartedEvent) {
   1073                             $telemetryListener->onOperationStarted($event);
   1074                         }
+  1075   346x              },
+  1076   346x          );
+  1077   346x          $eventDispatcher->addListener(
+  1078   346x              'OpenFGA\\Events\\OperationCompletedEvent',
+  1079   346x              static function (object $event) use ($telemetryListener): void {
   1080                         if ($event instanceof OperationCompletedEvent) {
   1081                             $telemetryListener->onOperationCompleted($event);
   1082                         }
+  1083   346x              },
+  1084   346x          );
   1085
+  1086   346x          return new EventAwareTelemetryService(
+  1087   346x              $this->telemetry,
+  1088   346x              $eventDispatcher,
+  1089   346x          );
   1090             }
   1091
   1092             /**
   1093              * Create tuple repository.
   1094              *
   1095              * @throws ClientThrowable
   1096              * @throws LogicException      If required services are not available
   1097              * @throws ReflectionException
   1098              */
   1099             private function createTupleRepository(): HttpTupleRepository
   1100             {
+  1101   105x          $httpService = $this->getHttpService();
+  1102   105x          $tupleFilterService = $this->getTupleFilterService();
+  1103   105x          $validator = $this->getSchemaValidator();
   1104
+  1105   105x          return new HttpTupleRepository($httpService, $tupleFilterService, $validator);
   1106             }
   1107
   1108             /**
   1109              * Build an assertion service for the specified store.
   1110              *
   1111              * @param StoreInterface|string $store The store to build the service for
   1112              *
   1113              * @throws ClientThrowable
   1114              * @throws LogicException      If the service is not available
   1115              * @throws ReflectionException
   1116              */
   1117             private function getAssertionServiceForStore(StoreInterface | string $store): AssertionService
   1118             {
+  1119    19x          return new AssertionService(
+  1120    19x              assertionRepository: new HttpAssertionRepository(
+  1121    19x                  httpService: $this->getHttpService(),
+  1122    19x                  validator: $this->getSchemaValidator(),
+  1123    19x                  storeId: self::getStoreId($store),
+  1124    19x              ),
+  1125    19x              language: $this->language,
+  1126    19x              authorizationService: $this->getAuthorizationService(),
+  1127    19x              storeId: self::getStoreId($store),
+  1128    19x              modelRepository: $this->getModelRepositoryForStore($store),
+  1129    19x          );
   1130             }
   1131
   1132             /**
   1133              * Get the authentication service instance.
   1134              *
   1135              * @throws LogicException If required services are not available
   1136              */
   1137             private function getAuthenticationService(): AuthenticationServiceInterface
   1138             {
+  1139   346x          return $this->authenticationService ??= $this->createAuthenticationService();
   1140             }
   1141
   1142             /**
   1143              * Get the authorization service instance.
   1144              *
   1145              * @throws LogicException If the service is not available
   1146              */
   1147             private function getAuthorizationService(): AuthorizationServiceInterface
   1148             {
+  1149    50x          return $this->authorizationService ??= $this->createAuthorizationService();
   1150             }
   1151
   1152             /**
   1153              * Get the event dispatcher instance.
   1154              */
   1155             private function getEventDispatcher(): EventDispatcherInterface
   1156             {
+  1157   346x          return $this->eventDispatcher ??= new EventDispatcher;
   1158             }
   1159
   1160             /**
   1161              * Get the HTTP service instance.
   1162              *
   1163              * @throws LogicException If the service is not available
   1164              */
   1165             private function getHttpService(): HttpServiceInterface
   1166             {
+  1167   350x          return $this->httpService ??= $this->createHttpService();
   1168             }
   1169
   1170             /**
   1171              * Build a model repository for the specified store.
   1172              *
   1173              * @param StoreInterface|string $store The store the repository reads and writes models in
   1174              *
   1175              * @throws ClientThrowable     If repository creation fails
   1176              * @throws LogicException      If the service is not available
   1177              * @throws ReflectionException If repository creation fails
   1178              */
   1179             private function getModelRepositoryForStore(StoreInterface | string $store): HttpModelRepository
   1180             {
+  1181    36x          return new HttpModelRepository(
+  1182    36x              httpService: $this->getHttpService(),
+  1183    36x              validator: $this->getSchemaValidator(),
+  1184    36x              storeId: self::getStoreId($store),
+  1185    36x          );
   1186             }
   1187
   1188             /**
   1189              * Build a model service for the specified store.
   1190              *
   1191              * @param StoreInterface|string $store The store to build the service for
   1192              *
   1193              * @throws ClientThrowable     If repository creation fails
   1194              * @throws LogicException      If the service is not available
   1195              * @throws ReflectionException If repository creation fails
   1196              */
   1197             private function getModelServiceForStore(StoreInterface | string $store): ModelService
   1198             {
+  1199    18x          return new ModelService(
+  1200    18x              modelRepository: $this->getModelRepositoryForStore($store),
+  1201    18x              language: $this->language,
+  1202    18x          );
   1203             }
   1204
   1205             /**
   1206              * Get the schema validator instance.
   1207              *
   1208              * @throws ClientThrowable
   1209              * @throws InvalidArgumentException
   1210              * @throws ReflectionException
   1211              */
   1212             private function getSchemaValidator(): SchemaValidatorInterface
   1213             {
+  1214   332x          if (! $this->schemaValidator instanceof SchemaValidatorInterface) {
+  1215   331x              $this->schemaValidator = AuthorizationModelSchemas::register(new SchemaValidator);
   1216                 }
   1217
+  1218   332x          return $this->schemaValidator;
   1219             }
   1220
   1221             /**
   1222              * Get the store repository instance.
   1223              *
   1224              * @throws LogicException If required services are not available
   1225              */
   1226             private function getStoreRepository(): StoreRepositoryInterface
   1227             {
+  1228   177x          return $this->storeRepository ??= $this->createStoreRepository();
   1229             }
   1230
   1231             /**
   1232              * Get the store service instance.
   1233              *
   1234              * @throws LogicException If the service is not available
   1235              */
   1236             private function getStoreService(): StoreServiceInterface
   1237             {
+  1238   177x          return $this->storeService ??= $this->createStoreService();
   1239             }
   1240
   1241             /**
   1242              * Get the telemetry listener instance.
   1243              */
   1244             private function getTelemetryListener(): TelemetryEventListenerInterface
   1245             {
+  1246   346x          return $this->telemetryListener ??= new TelemetryEventListener($this->telemetry);
   1247             }
   1248
   1249             /**
   1250              * Get the telemetry service instance.
   1251              *
   1252              * @throws LogicException If required services are not available
   1253              */
   1254             private function getTelemetryService(): TelemetryServiceInterface
   1255             {
+  1256   346x          return $this->telemetryService ??= $this->createTelemetryService();
   1257             }
   1258
   1259             /**
   1260              * Get the tuple filter service instance.
   1261              */
   1262             private function getTupleFilterService(): TupleFilterServiceInterface
   1263             {
+  1264   105x          return $this->tupleFilterService ??= new TupleFilterService;
   1265             }
   1266
   1267             /**
   1268              * Get the tuple repository instance.
   1269              *
   1270              * @throws LogicException If required services are not available
   1271              */
   1272             private function getTupleRepository(): TupleRepositoryInterface
   1273             {
+  1274   105x          return $this->tupleRepository ??= $this->createTupleRepository();
   1275             }
   1276
   1277             /**
   1278              * Get the tuple service instance, which every store shares.
   1279              *
   1280              * @throws LogicException If the service is not available
   1281              */
   1282             private function getTupleService(): TupleService
   1283             {
+  1284   105x          return $this->tupleService ??= new TupleService(
+  1285   105x              tupleRepository: $this->getTupleRepository(),
+  1286   105x              language: $this->language,
+  1287   105x          );
   1288             }
   1289
   1290             /**
   1291              * Read the PSR-18 client given to the constructor out of its SensitiveParameterValue.
   1292              *
   1293              * @throws LogicException If the held value is not a PSR-18 client
   1294              *
   1295              * @return HttpClientInterface|null The HTTP client you supplied, or null when the client discovers one
   1296              */
   1297             private function httpClient(): ?HttpClientInterface
   1298             {
+  1299   349x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
   1300             }
   1301
   1302             /**
   1303              * Read the request the HTTP service held as its last when the most recent call began.
   1304              *
   1305              * @throws LogicException If the held value is not a PSR-7 request
   1306              *
   1307              * @return HttpRequestInterface|null The request, or null when no call has begun or none had been sent before it
   1308              */
   1309             private function requestBeforeCall(): ?HttpRequestInterface
   1310             {
+  1311    20x          return null === $this->requestBeforeCall ? null : HeldValue::request($this->requestBeforeCall);
   1312             }
   1313
   1314             /**
   1315              * Run one API call of the client: mark where it begins, and run it in the client's language.
   1316              *
   1317              * Every API method of the client runs through here, so this is where a call begins. It
   1318              * records the request the HTTP service holds as its last, without building the service,
   1319              * so getLastRequest() and getLastResponse() report null until the call sends a request.
   1320              * It then sets the Translator's default locale to the client's configured language, runs
   1321              * the callback, and restores the original default locale, so any translation made during
   1322              * the call uses the client's language.
   1323              *
   1324              * @template T
   1325              *
   1326              * @param callable(): T $callback The work of the call, run with the client's language as the default locale
   1327              *
   1328              * @throws Throwable Any exception thrown by the callback is re-thrown after cleanup
   1329              *
   1330              * @return T The result of the callback
   1331              */
   1332             private function runCall(callable $callback)
   1333             {
+  1334   363x          $requestBeforeCall = $this->httpService?->getLastRequest();
+  1335   363x          $this->requestBeforeCall = null === $requestBeforeCall ? null : new SensitiveParameterValue($requestBeforeCall);
+  1336   363x          $originalLocale = Translator::getDefaultLocale();
   1337
   1338                 try {
+  1339   363x              $this->language->apply();
   1340
+  1341   363x              return $callback();
   1342                 } finally {
+  1343   363x              Translator::setDefaultLocale(locale: $originalLocale);
   1344                 }
   1345             }
   1346
   1347             /**
   1348              * Run an operation on the assertion service for a store, in the client's language.
   1349              *
   1350              * The service is built for the store inside runCall(). When it cannot be built, for
   1351              * example because the store ID is empty, the operation does not run and nothing is sent.
   1352              *
   1353              * @param StoreInterface|string                                                    $store     The store, or its ID
   1354              * @param callable(AssertionServiceInterface): (FailureInterface|SuccessInterface) $operation The call to make on
   1355              *                                                                                            the service
   1356              *
   1357              * @throws Throwable Anything the operation throws, after the language context is restored
   1358              *
   1359              * @return FailureInterface|SuccessInterface The operation's result, or a Failure with the ClientThrowable that
   1360              *                                           kept the service from being built
   1361              */
   1362             private function withAssertionService(
   1363                 StoreInterface | string $store,
   1364                 callable $operation,
   1365             ): FailureInterface | SuccessInterface {
+  1366    19x          return $this->runCall(function () use ($store, $operation): FailureInterface | SuccessInterface {
   1367                     try {
+  1368    19x                  $assertionService = $this->getAssertionServiceForStore($store);
+  1369     5x              } catch (ClientThrowable $clientThrowable) {
+  1370     5x                  return new Failure($clientThrowable);
   1371                     }
   1372
+  1373    14x              return $operation($assertionService);
+  1374    19x          });
   1375             }
   1376         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

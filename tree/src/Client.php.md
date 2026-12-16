[evansims/openfga-php](../../README.md) / [src](README.md) / `Client.php`

# `src/Client.php`

**100.0%** of lines covered: 422 of 422.

[View on GitHub](https://github.com/evansims/openfga-php/blob/471fa586f6f3ec67442b803b95db5960ee285ec2/src/Client.php) at `471fa58`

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
+   165   425x          if ('' === $url) {
+   166     1x              throw new InvalidArgumentException('URL is required and cannot be empty');
    167                 }
    168
+   169   424x          if (! self::isValidUrl($url)) {
+   170    32x              throw ConfigurationError::InvalidUrl->exception(context: ['url' => self::shownUrl($url)]);
    171                 }
    172
+   173   392x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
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
    230                 AuthorizationModelInterface | string | null $model,
    231                 BatchCheckItemsInterface $checks,
    232                 ?Consistency $consistency = null,
    233             ): FailureInterface | SuccessInterface {
+   234     7x          return $this->runCall(function () use ($store, $model, $checks, $consistency) {
+   235     7x              $authorizationService = $this->getAuthorizationService();
    236
+   237     7x              return $authorizationService->batchCheck(
+   238     7x                  store: $store,
+   239     7x                  model: $model,
+   240     7x                  checks: $checks,
+   241     7x                  consistency: $consistency,
+   242     7x              );
+   243     7x          });
    244             }
    245
    246             /**
    247              * @inheritDoc
    248              *
    249              * @throws Throwable
    250              */
    251             #[Override]
    252             public function check(
    253                 StoreInterface | string $store,
    254                 AuthorizationModelInterface | string | null $model,
    255                 TupleKeyInterface $tuple,
    256                 ?bool $trace = null,
    257                 ?object $context = null,
    258                 ?TupleKeysInterface $contextualTuples = null,
    259                 ?Consistency $consistency = null,
    260             ): FailureInterface | SuccessInterface {
+   261     5x          return $this->runCall(function () use (
+   262     5x              $store,
+   263     5x              $model,
+   264     5x              $tuple,
+   265     5x              $trace,
+   266     5x              $context,
+   267     5x              $contextualTuples,
+   268     5x              $consistency,
+   269     5x          ) {
+   270     5x              $authorizationService = $this->getAuthorizationService();
    271
+   272     5x              return $authorizationService->check(
+   273     5x                  store: $store,
+   274     5x                  model: $model,
+   275     5x                  tupleKey: $tuple,
+   276     5x                  trace: $trace,
+   277     5x                  context: $context,
+   278     5x                  contextualTuples: $contextualTuples,
+   279     5x                  consistency: $consistency,
+   280     5x              );
+   281     5x          });
    282             }
    283
    284             /**
    285              * @inheritDoc
    286              *
    287              * @throws Throwable
    288              */
    289             #[Override]
    290             public function createAuthorizationModel(
    291                 StoreInterface | string $store,
    292                 TypeDefinitionsInterface $typeDefinitions,
    293                 ?ConditionsInterface $conditions = null,
    294                 SchemaVersion $schemaVersion = SchemaVersion::V1_1,
    295             ): FailureInterface | SuccessInterface {
+   296     3x          return $this->runCall(function () use ($store, $typeDefinitions, $conditions, $schemaVersion) {
+   297     3x              $modelService = $this->getModelServiceForStore($store);
    298
+   299     3x              return $modelService->createModel(
+   300     3x                  typeDefinitions: $typeDefinitions,
+   301     3x                  conditions: $conditions,
+   302     3x                  schemaVersion: $schemaVersion,
+   303     3x              );
+   304     3x          });
    305             }
    306
    307             /**
    308              * @inheritDoc
    309              *
    310              * @throws Throwable
    311              */
    312             #[Override]
    313             public function createStore(
    314                 string $name,
    315             ): FailureInterface | SuccessInterface {
+   316     4x          return $this->runCall(function () use ($name) {
+   317     4x              $storeService = $this->getStoreService();
    318
+   319     4x              return $storeService->createStore(
+   320     4x                  name: $name,
+   321     4x              );
+   322     4x          });
    323             }
    324
    325             /**
    326              * @inheritDoc
    327              *
    328              * @throws Throwable
    329              */
    330             #[Override]
    331             public function deleteStore(
    332                 StoreInterface | string $store,
    333             ): FailureInterface | SuccessInterface {
+   334     2x          return $this->runCall(function () use ($store) {
+   335     2x              $storeService = $this->getStoreService();
+   336     2x              $storeId = self::getStoreId($store);
    337
+   338     2x              return $storeService->deleteStore(
+   339     2x                  storeId: $storeId,
+   340     2x              );
+   341     2x          });
    342             }
    343
    344             /**
    345              * @inheritDoc
    346              *
    347              * @throws Throwable
    348              */
    349             #[Override]
    350             public function dsl(string $dsl): FailureInterface | SuccessInterface
    351             {
+   352    16x          return $this->runCall(function () use ($dsl) {
    353                     try {
+   354    16x                  $validator = $this->getSchemaValidator();
    355
+   356    16x                  return new Success(value: Transformer::fromDsl(
+   357    16x                      dsl: $dsl,
+   358    16x                      validator: $validator,
+   359    16x                  ));
+   360     6x              } catch (Throwable $throwable) {
+   361     6x                  return new Failure(error: $throwable);
    362                     }
+   363    16x          });
    364             }
    365
    366             /**
    367              * @inheritDoc
    368              *
    369              * @throws Throwable
    370              */
    371             #[Override]
    372             public function executeAssertions(
    373                 StoreInterface | string $store,
    374                 AuthorizationModelInterface | string $model,
    375                 ?AssertionsInterface $assertions = null,
    376             ): FailureInterface | SuccessInterface {
+   377     9x          return $this->withAssertionService(
+   378     9x              $store,
+   379     9x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   380     9x                  ->executeAssertions(
+   381     9x                      authorizationModelId: self::getModelId($model),
+   382     9x                      assertions: $assertions,
+   383     9x                  ),
+   384     9x          );
    385             }
    386
    387             /**
    388              * @inheritDoc
    389              *
    390              * @throws Throwable
    391              */
    392             #[Override]
    393             public function expand(
    394                 StoreInterface | string $store,
    395                 TupleKeyInterface $tuple,
    396                 AuthorizationModelInterface | string | null $model = null,
    397                 ?TupleKeysInterface $contextualTuples = null,
    398                 ?Consistency $consistency = null,
    399             ): FailureInterface | SuccessInterface {
+   400     3x          return $this->runCall(function () use ($store, $tuple, $model, $contextualTuples, $consistency) {
+   401     3x              $authorizationService = $this->getAuthorizationService();
    402
+   403     3x              return $authorizationService->expand(
+   404     3x                  store: $store,
+   405     3x                  tupleKey: $tuple,
+   406     3x                  model: $model,
+   407     3x                  contextualTuples: $contextualTuples,
+   408     3x                  consistency: $consistency,
+   409     3x              );
+   410     3x          });
    411             }
    412
    413             /**
    414              * @inheritDoc
    415              *
    416              * @throws Throwable
    417              */
    418             #[Override]
    419             public function getAssertionStatistics(
    420                 StoreInterface | string $store,
    421                 AuthorizationModelInterface | string $model,
    422             ): FailureInterface | SuccessInterface {
+   423     3x          return $this->withAssertionService(
+   424     3x              $store,
+   425     3x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   426     3x                  ->getAssertionStatistics(
+   427     3x                      store: $store,
+   428     3x                      authorizationModelId: self::getModelId($model),
+   429     3x                  ),
+   430     3x          );
    431             }
    432
    433             /**
    434              * @inheritDoc
    435              *
    436              * @throws Throwable
    437              */
    438             #[Override]
    439             public function getAuthorizationModel(
    440                 StoreInterface | string $store,
    441                 AuthorizationModelInterface | string $model,
    442             ): FailureInterface | SuccessInterface {
+   443     3x          return $this->runCall(function () use ($store, $model) {
+   444     3x              $modelService = $this->getModelServiceForStore($store);
+   445     3x              $modelId = self::getModelId($model);
    446
+   447     3x              return $modelService->findModel(
+   448     3x                  modelId: $modelId,
+   449     3x              );
+   450     3x          });
    451             }
    452
    453             /**
    454              * Get the configured language for i18n translations.
    455              *
    456              * @return string The configured language code
    457              */
    458             public function getLanguage(): string
    459             {
+   460     3x          return $this->language->locale();
    461             }
    462
    463             /**
    464              * Get the configured language enum for type-safe access.
    465              *
    466              * Returns the Language enum representing the currently configured
    467              * language, providing access to language metadata and type-safe operations.
    468              *
    469              * @return Language The configured language enum
    470              */
    471             public function getLanguageEnum(): Language
    472             {
+   473     1x          return $this->language;
    474             }
    475
    476             /**
    477              * @inheritDoc
    478              *
    479              * @throws LogicException If HTTP service is not available
    480              */
    481             #[Override]
    482             public function getLastRequest(): ?HttpRequestInterface
    483             {
+   484    20x          $request = $this->getHttpService()->getLastRequest();
    485
+   486    20x          return $request === $this->requestBeforeCall() ? null : $request;
    487             }
    488
    489             /**
    490              * @inheritDoc
    491              *
    492              * @throws LogicException If HTTP service is not available
    493              */
    494             #[Override]
    495             public function getLastResponse(): ?HttpResponseInterface
    496             {
+   497    16x          if (null === $this->getLastRequest()) {
+   498     6x              return null;
    499                 }
    500
+   501    12x          return $this->getHttpService()->getLastResponse();
    502             }
    503
    504             /**
    505              * @inheritDoc
    506              *
    507              * @throws Throwable
    508              */
    509             #[Override]
    510             public function getStore(
    511                 StoreInterface | string $store,
    512             ): FailureInterface | SuccessInterface {
+   513     6x          return $this->runCall(function () use ($store) {
+   514     6x              $storeService = $this->getStoreService();
+   515     6x              $storeId = self::getStoreId($store);
    516
+   517     6x              return $storeService->findStore(
+   518     6x                  storeId: $storeId,
+   519     6x              );
+   520     6x          });
    521             }
    522
    523             /**
    524              * @inheritDoc
    525              *
    526              * @throws Throwable
    527              */
    528             #[Override]
    529             public function getTupleStatistics(
    530                 StoreInterface | string $store,
    531                 ?int $maxItems = null,
    532             ): FailureInterface | SuccessInterface {
+   533     8x          return $this->runCall(function () use ($store, $maxItems) {
+   534     8x              $tupleService = $this->getTupleService();
    535
+   536     8x              return $tupleService->getStatistics(
+   537     8x                  store: $store,
+   538     8x                  maxItems: $maxItems,
+   539     8x              );
+   540     8x          });
    541             }
    542
    543             /**
    544              * @inheritDoc
    545              *
    546              * @throws Throwable
    547              */
    548             #[Override]
    549             public function listAuthorizationModels(
    550                 StoreInterface | string $store,
    551                 ?string $continuationToken = null,
    552                 ?int $pageSize = null,
    553             ): FailureInterface | SuccessInterface {
+   554    12x          return $this->runCall(function () use ($store, $continuationToken, $pageSize) {
+   555    12x              if (null !== $pageSize && 0 >= $pageSize) {
+   556     1x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_PAGE_SIZE_INVALID, ['className' => 'Client::listAuthorizationModels'])]);
    557                     }
    558
+   559    12x              $modelService = $this->getModelServiceForStore($store);
    560
+   561    12x              return $modelService->listAllModels(
+   562    12x                  continuationToken: $continuationToken,
+   563    12x                  pageSize: $pageSize,
+   564    12x              );
+   565    12x          });
    566             }
    567
    568             /**
    569              * @inheritDoc
    570              *
    571              * @throws Throwable
    572              */
    573             #[Override]
    574             public function listObjects(
    575                 StoreInterface | string $store,
    576                 AuthorizationModelInterface | string | null $model,
    577                 string $type,
    578                 string $relation,
    579                 string $user,
    580                 ?object $context = null,
    581                 ?TupleKeysInterface $contextualTuples = null,
    582                 ?Consistency $consistency = null,
    583             ): FailureInterface | SuccessInterface {
+   584     3x          return $this->runCall(function () use (
+   585     3x              $store,
+   586     3x              $model,
+   587     3x              $type,
+   588     3x              $relation,
+   589     3x              $user,
+   590     3x              $context,
+   591     3x              $contextualTuples,
+   592     3x              $consistency,
+   593     3x          ) {
+   594     3x              $authorizationService = $this->getAuthorizationService();
    595
+   596     3x              return $authorizationService->listObjects(
+   597     3x                  store: $store,
+   598     3x                  model: $model,
+   599     3x                  type: $type,
+   600     3x                  relation: $relation,
+   601     3x                  user: $user,
+   602     3x                  context: $context,
+   603     3x                  contextualTuples: $contextualTuples,
+   604     3x                  consistency: $consistency,
+   605     3x              );
+   606     3x          });
    607             }
    608
    609             /**
    610              * @inheritDoc
    611              *
    612              * @throws Throwable
    613              */
    614             #[Override]
    615             public function listStores(
    616                 ?string $continuationToken = null,
    617                 ?int $pageSize = null,
    618                 ?string $name = null,
    619             ): FailureInterface | SuccessInterface {
+   620   168x          return $this->runCall(function () use ($continuationToken, $pageSize, $name) {
+   621   168x              $storeService = $this->getStoreService();
    622
    623                     // Always use the pagination-aware method that returns ListStoresResponse
+   624   168x              return $storeService->listStores(
+   625   168x                  continuationToken: $continuationToken,
+   626   168x                  pageSize: $pageSize,
+   627   168x                  name: $name,
+   628   168x              );
+   629   168x          });
    630             }
    631
    632             /**
    633              * @inheritDoc
    634              *
    635              * @throws Throwable
    636              */
    637             #[Override]
    638             public function listTupleChanges(
    639                 StoreInterface | string $store,
    640                 ?string $continuationToken = null,
    641                 ?int $pageSize = null,
    642                 ?string $type = null,
    643                 ?DateTimeImmutable $startTime = null,
    644             ): FailureInterface | SuccessInterface {
+   645    11x          return $this->runCall(function () use ($store, $continuationToken, $pageSize, $type, $startTime) {
+   646    11x              $tupleService = $this->getTupleService();
    647
+   648    11x              return $tupleService->listChanges(
+   649    11x                  store: $store,
+   650    11x                  type: $type,
+   651    11x                  startTime: $startTime,
+   652    11x                  continuationToken: $continuationToken,
+   653    11x                  pageSize: $pageSize,
+   654    11x              );
+   655    11x          });
    656             }
    657
    658             /**
    659              * @inheritDoc
    660              *
    661              * @throws Throwable
    662              */
    663             #[Override]
    664             public function listUsers(
    665                 StoreInterface | string $store,
    666                 AuthorizationModelInterface | string | null $model,
    667                 string $object,
    668                 string $relation,
    669                 UserTypeFiltersInterface $userFilters,
    670                 ?object $context = null,
    671                 ?TupleKeysInterface $contextualTuples = null,
    672                 ?Consistency $consistency = null,
    673             ): FailureInterface | SuccessInterface {
+   674     4x          return $this->runCall(function () use (
+   675     4x              $store,
+   676     4x              $model,
+   677     4x              $object,
+   678     4x              $relation,
+   679     4x              $userFilters,
+   680     4x              $context,
+   681     4x              $contextualTuples,
+   682     4x              $consistency,
+   683     4x          ) {
+   684     4x              $authorizationService = $this->getAuthorizationService();
    685
+   686     4x              return $authorizationService->listUsers(
+   687     4x                  store: $store,
+   688     4x                  model: $model,
+   689     4x                  object: $object,
+   690     4x                  relation: $relation,
+   691     4x                  userFilters: $userFilters,
+   692     4x                  context: $context,
+   693     4x                  contextualTuples: $contextualTuples,
+   694     4x                  consistency: $consistency,
+   695     4x              );
+   696     4x          });
    697             }
    698
    699             /**
    700              * @inheritDoc
    701              *
    702              * @throws Throwable
    703              */
    704             #[Override]
    705             public function readAssertions(
    706                 StoreInterface | string $store,
    707                 AuthorizationModelInterface | string $model,
    708             ): FailureInterface | SuccessInterface {
+   709     4x          return $this->withAssertionService(
+   710     4x              $store,
+   711     4x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   712     4x                  ->readAssertions(
+   713     4x                      authorizationModelId: self::getModelId($model),
+   714     4x                  ),
+   715     4x          );
    716             }
    717
    718             /**
    719              * @inheritDoc
    720              *
    721              * @throws Throwable
    722              */
    723             #[Override]
    724             public function readTuples(
    725                 StoreInterface | string $store,
    726                 ?TupleKeyInterface $tuple = null,
    727                 ?string $continuationToken = null,
    728                 ?int $pageSize = null,
    729                 ?Consistency $consistency = null,
    730             ): FailureInterface | SuccessInterface {
+   731    14x          return $this->runCall(function () use ($store, $tuple, $continuationToken, $pageSize, $consistency) {
+   732    14x              $tupleService = $this->getTupleService();
    733
+   734    14x              return $tupleService->read(
+   735    14x                  store: $store,
+   736    14x                  tupleKey: $tuple,
+   737    14x                  continuationToken: $continuationToken,
+   738    14x                  pageSize: $pageSize,
+   739    14x                  consistency: $consistency,
+   740    14x              );
+   741    14x          });
    742             }
    743
    744             /**
    745              * @inheritDoc
    746              *
    747              * @throws Throwable If request processing fails
    748              */
    749             #[Override]
    750             public function streamedListObjects(
    751                 StoreInterface | string $store,
    752                 AuthorizationModelInterface | string | null $model,
    753                 string $type,
    754                 string $relation,
    755                 string $user,
    756                 ?object $context = null,
    757                 ?TupleKeysInterface $contextualTuples = null,
    758                 ?Consistency $consistency = null,
    759             ): FailureInterface | SuccessInterface {
+   760    10x          return $this->runCall(function () use (
+   761    10x              $store,
+   762    10x              $model,
+   763    10x              $type,
+   764    10x              $relation,
+   765    10x              $user,
+   766    10x              $context,
+   767    10x              $contextualTuples,
+   768    10x              $consistency,
+   769    10x          ) {
+   770    10x              $authorizationService = $this->getAuthorizationService();
    771
+   772    10x              return $authorizationService->streamedListObjects(
+   773    10x                  store: $store,
+   774    10x                  model: $model,
+   775    10x                  type: $type,
+   776    10x                  relation: $relation,
+   777    10x                  user: $user,
+   778    10x                  context: $context,
+   779    10x                  contextualTuples: $contextualTuples,
+   780    10x                  consistency: $consistency,
+   781    10x              );
+   782    10x          });
    783             }
    784
    785             /**
    786              * @inheritDoc
    787              *
    788              * @throws Throwable
    789              */
    790             #[Override]
    791             public function tupleExists(
    792                 StoreInterface | string $store,
    793                 TupleKeyInterface $tuple,
    794             ): FailureInterface | SuccessInterface {
+   795    10x          return $this->runCall(function () use ($store, $tuple) {
+   796    10x              $tupleService = $this->getTupleService();
    797
+   798    10x              return $tupleService->exists(
+   799    10x                  store: $store,
+   800    10x                  user: $tuple->getUser(),
+   801    10x                  relation: $tuple->getRelation(),
+   802    10x                  object: $tuple->getObject(),
+   803    10x              );
+   804    10x          });
    805             }
    806
    807             /**
    808              * @inheritDoc
    809              *
    810              * @throws Throwable
    811              */
    812             #[Override]
    813             public function writeAssertions(
    814                 StoreInterface | string $store,
    815                 AuthorizationModelInterface | string $model,
    816                 AssertionsInterface $assertions,
    817             ): FailureInterface | SuccessInterface {
+   818     3x          return $this->withAssertionService(
+   819     3x              $store,
+   820     3x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   821     3x                  ->writeAssertions(
+   822     3x                      authorizationModelId: self::getModelId($model),
+   823     3x                      assertions: $assertions,
+   824     3x                  ),
+   825     3x          );
    826             }
    827
    828             /**
    829              * @inheritDoc
    830              *
    831              * @throws Throwable
    832              */
    833             #[Override]
    834             public function writeTuples(
    835                 StoreInterface | string $store,
    836                 AuthorizationModelInterface | string | null $model = null,
    837                 ?TupleKeysInterface $writes = null,
    838                 ?TupleKeysInterface $deletes = null,
    839                 bool $transactional = true,
    840                 int $maxParallelRequests = 1,
    841                 int $maxTuplesPerChunk = 100,
    842                 int $maxRetries = 0,
    843                 float $retryDelaySeconds = 1.0,
    844                 bool $stopOnFirstError = false,
    845                 ?OnDuplicateWrites $onDuplicateWrites = null,
    846                 ?OnMissingDeletes $onMissingDeletes = null,
    847             ): FailureInterface | SuccessInterface {
+   848    65x          return $this->runCall(function () use (
+   849    65x              $store,
+   850    65x              $model,
+   851    65x              $writes,
+   852    65x              $deletes,
+   853    65x              $transactional,
+   854    65x              $maxParallelRequests,
+   855    65x              $maxTuplesPerChunk,
+   856    65x              $maxRetries,
+   857    65x              $retryDelaySeconds,
+   858    65x              $stopOnFirstError,
+   859    65x              $onDuplicateWrites,
+   860    65x              $onMissingDeletes,
+   861    65x          ) {
+   862    65x              $tupleService = $this->getTupleService();
    863
+   864    65x              return $tupleService->writeBatch(
+   865    65x                  store: $store,
+   866    65x                  model: $model,
+   867    65x                  writes: $writes,
+   868    65x                  deletes: $deletes,
+   869    65x                  transactional: $transactional,
+   870    65x                  maxParallelRequests: $maxParallelRequests,
+   871    65x                  maxTuplesPerChunk: $maxTuplesPerChunk,
+   872    65x                  maxRetries: $maxRetries,
+   873    65x                  retryDelaySeconds: $retryDelaySeconds,
+   874    65x                  stopOnFirstError: $stopOnFirstError,
+   875    65x                  onDuplicateWrites: $onDuplicateWrites,
+   876    65x                  onMissingDeletes: $onMissingDeletes,
+   877    65x              );
+   878    65x          });
    879             }
    880
    881             /**
    882              * Get the authorization model ID from a given authorization model.
    883              *
    884              * If an instance of AuthorizationModelInterface is provided, the ID will be
    885              * retrieved from the object using the getId() method. Otherwise, the value
    886              * will be used as the authorization model ID.
    887              *
    888              * @param  AuthorizationModelInterface|string $model the authorization model to get the ID from
    889              * @return string                             the authorization model ID
    890              */
    891             private static function getModelId(AuthorizationModelInterface | string $model): string
    892             {
+   893    17x          if ($model instanceof AuthorizationModelInterface) {
+   894     3x              return $model->getId();
    895                 }
    896
+   897    14x          return $model;
    898             }
    899
    900             /**
    901              * Get the store ID from the given store.
    902              *
    903              * If the given store is an instance of StoreInterface, the ID will be retrieved
    904              * from the object using the getId() method. Otherwise, the given value will be
    905              * used as the store ID.
    906              *
    907              * @param  StoreInterface|string $store the store to get the ID from
    908              * @return string                the store ID
    909              */
    910             private static function getStoreId(StoreInterface | string $store): string
    911             {
+   912    44x          if ($store instanceof StoreInterface) {
+   913     3x              return $store->getId();
    914                 }
    915
+   916    41x          return $store;
    917             }
    918
    919             /**
    920              * Check that a base URL is a plain http or https URL.
    921              *
    922              * The URL is valid when HttpUrl accepts it (no whitespace or control character, an http
    923              * or https scheme and a non-empty host) and it carries no user info, query string or fragment.
    924              *
    925              * @param  string $url The configured base URL (for example 'https://api.fga.example/fga')
    926              * @return bool   True when the client can use the URL as its base
    927              */
    928             private static function isValidUrl(#[SensitiveParameter] string $url): bool
    929             {
+   930   424x          $parts = HttpUrl::parse($url);
    931
+   932   424x          return null !== $parts
+   933   424x              && ! isset($parts['user'])
+   934   424x              && ! isset($parts['pass'])
+   935   424x              && ! isset($parts['query'])
+   936   424x              && ! isset($parts['fragment']);
    937             }
    938
    939             /**
    940              * Show a rejected base URL without anything secret or unprintable in it.
    941              *
    942              * When an @ follows the first ? or #, user info holding a raw ? or # cannot be told apart
    943              * from a query holding an @, so only the scheme:// prefix and [redacted] are shown.
    944              * Otherwise the URL is cut at its first ? or #, every whitespace or control byte is
    945              * percent-encoded, and any user info is replaced with [redacted]. A URL that leaves
    946              * nothing to show is shown as [redacted].
    947              *
    948              * @param  string $url The rejected base URL (for example 'https://user:pass@api.fga.example?api_key=abc')
    949              * @return string The URL to show (for example 'https://[redacted]@api.fga.example')
    950              */
    951             private static function shownUrl(#[SensitiveParameter] string $url): string
    952             {
+   953    32x          $length = strcspn($url, '?#');
    954
+   955    32x          if (str_contains(substr($url, $length), '@')) {
+   956     7x              return HttpUrl::schemePrefix($url) . RequestRedactor::PLACEHOLDER;
    957                 }
    958
+   959    25x          $encoded = implode('', array_map(
+   960    25x              static fn (string $byte): string => 0x20 >= ord($byte) || 0x7F === ord($byte) ? rawurlencode($byte) : $byte,
+   961    25x              str_split(substr($url, 0, $length)),
+   962    25x          ));
+   963    25x          $shown = HttpUrl::withoutUserInfo($encoded);
    964
+   965    25x          return '' === $shown ? RequestRedactor::PLACEHOLDER : $shown;
    966             }
    967
    968             /**
    969              * Create authentication service.
    970              *
    971              * @throws LogicException If required services are not available
    972              */
    973             private function createAuthenticationService(): AuthenticationService
    974             {
+   975   351x          $telemetryService = $this->getTelemetryService();
    976
+   977   351x          return new AuthenticationService(
+   978   351x              $this->authentication,
+   979   351x              $telemetryService,
+   980   351x          );
    981             }
    982
    983             /**
    984              * Create authorization service.
    985              *
    986              * @throws LogicException If required services are not available
    987              */
    988             private function createAuthorizationService(): AuthorizationService
    989             {
+   990    51x          $httpService = $this->getHttpService();
    991
+   992    51x          return new AuthorizationService($httpService);
    993             }
    994
    995             /**
    996              * Create HTTP service.
    997              *
    998              * @throws LogicException If required services are not available
    999              */
   1000             private function createHttpService(): HttpService
   1001             {
+  1002   351x          $eventDispatcher = $this->getEventDispatcher();
+  1003   351x          $authenticationService = $this->getAuthenticationService();
   1004
+  1005   351x          $requestManager = new RequestManager(
+  1006   351x              url: $this->url,
+  1007   351x              maxRetries: max(0, min($this->httpMaxRetries ?? 3, 15)),
+  1008   351x              authorizationHeader: null, // Authorization header will be resolved dynamically via authenticationService
+  1009   351x              httpClient: $this->httpClient(),
+  1010   351x              httpResponseFactory: $this->httpResponseFactory,
+  1011   351x              httpStreamFactory: $this->httpStreamFactory,
+  1012   351x              httpRequestFactory: $this->httpRequestFactory,
+  1013   351x              telemetry: $this->telemetry,
+  1014   351x              retryStrategy: $this->retryStrategy,
+  1015   351x              authenticationService: $authenticationService,
+  1016   351x          );
   1017
+  1018   351x          return new HttpService(
+  1019   351x              requestManager: $requestManager,
+  1020   351x              eventDispatcher: $eventDispatcher,
+  1021   351x              maxResponseBytes: max(1, $this->httpMaxResponseBytes),
+  1022   351x          );
   1023             }
   1024
   1025             /**
   1026              * Create store repository.
   1027              *
   1028              * @throws ClientThrowable
   1029              * @throws LogicException      If required services are not available
   1030              * @throws ReflectionException
   1031              */
   1032             private function createStoreRepository(): HttpStoreRepository
   1033             {
+  1034   178x          $httpService = $this->getHttpService();
+  1035   178x          $validator = $this->getSchemaValidator();
   1036
+  1037   178x          return new HttpStoreRepository($httpService, $validator);
   1038             }
   1039
   1040             /**
   1041              * Create store service.
   1042              *
   1043              * @throws LogicException If required services are not available
   1044              */
   1045             private function createStoreService(): StoreService
   1046             {
+  1047   178x          $storeRepository = $this->getStoreRepository();
   1048
+  1049   178x          return new StoreService($storeRepository);
   1050             }
   1051
   1052             /**
   1053              * Create telemetry service with event listeners.
   1054              *
   1055              * @throws LogicException If required services are not available
   1056              */
   1057             private function createTelemetryService(): TelemetryServiceInterface
   1058             {
+  1059   351x          $eventDispatcher = $this->getEventDispatcher();
+  1060   351x          $telemetryListener = $this->getTelemetryListener();
   1061
   1062                 // Register telemetry event listeners
+  1063   351x          $eventDispatcher->addListener(
+  1064   351x              'OpenFGA\\Events\\HttpRequestSentEvent',
+  1065   351x              static function (object $event) use ($telemetryListener): void {
+  1066   261x                  if ($event instanceof HttpRequestSentEvent) {
+  1067   261x                      $telemetryListener->onHttpRequestSent($event);
   1068                         }
+  1069   351x              },
+  1070   351x          );
+  1071   351x          $eventDispatcher->addListener(
+  1072   351x              'OpenFGA\\Events\\HttpResponseReceivedEvent',
+  1073   351x              static function (object $event) use ($telemetryListener): void {
+  1074   261x                  if ($event instanceof HttpResponseReceivedEvent) {
+  1075   261x                      $telemetryListener->onHttpResponseReceived($event);
   1076                         }
+  1077   351x              },
+  1078   351x          );
+  1079   351x          $eventDispatcher->addListener(
+  1080   351x              'OpenFGA\\Events\\OperationStartedEvent',
+  1081   351x              static function (object $event) use ($telemetryListener): void {
   1082                         if ($event instanceof OperationStartedEvent) {
   1083                             $telemetryListener->onOperationStarted($event);
   1084                         }
+  1085   351x              },
+  1086   351x          );
+  1087   351x          $eventDispatcher->addListener(
+  1088   351x              'OpenFGA\\Events\\OperationCompletedEvent',
+  1089   351x              static function (object $event) use ($telemetryListener): void {
   1090                         if ($event instanceof OperationCompletedEvent) {
   1091                             $telemetryListener->onOperationCompleted($event);
   1092                         }
+  1093   351x              },
+  1094   351x          );
   1095
+  1096   351x          return new EventAwareTelemetryService(
+  1097   351x              $this->telemetry,
+  1098   351x              $eventDispatcher,
+  1099   351x          );
   1100             }
   1101
   1102             /**
   1103              * Create tuple repository.
   1104              *
   1105              * @throws ClientThrowable
   1106              * @throws LogicException      If required services are not available
   1107              * @throws ReflectionException
   1108              */
   1109             private function createTupleRepository(): HttpTupleRepository
   1110             {
+  1111   108x          $httpService = $this->getHttpService();
+  1112   108x          $tupleFilterService = $this->getTupleFilterService();
+  1113   108x          $validator = $this->getSchemaValidator();
   1114
+  1115   108x          return new HttpTupleRepository($httpService, $tupleFilterService, $validator);
   1116             }
   1117
   1118             /**
   1119              * Build an assertion service for the specified store.
   1120              *
   1121              * @param StoreInterface|string $store The store to build the service for
   1122              *
   1123              * @throws ClientThrowable
   1124              * @throws LogicException      If the service is not available
   1125              * @throws ReflectionException
   1126              */
   1127             private function getAssertionServiceForStore(StoreInterface | string $store): AssertionService
   1128             {
+  1129    19x          return new AssertionService(
+  1130    19x              assertionRepository: new HttpAssertionRepository(
+  1131    19x                  httpService: $this->getHttpService(),
+  1132    19x                  validator: $this->getSchemaValidator(),
+  1133    19x                  storeId: self::getStoreId($store),
+  1134    19x              ),
+  1135    19x              language: $this->language,
+  1136    19x              authorizationService: $this->getAuthorizationService(),
+  1137    19x              storeId: self::getStoreId($store),
+  1138    19x              modelRepository: $this->getModelRepositoryForStore($store),
+  1139    19x          );
   1140             }
   1141
   1142             /**
   1143              * Get the authentication service instance.
   1144              *
   1145              * @throws LogicException If required services are not available
   1146              */
   1147             private function getAuthenticationService(): AuthenticationServiceInterface
   1148             {
+  1149   351x          return $this->authenticationService ??= $this->createAuthenticationService();
   1150             }
   1151
   1152             /**
   1153              * Get the authorization service instance.
   1154              *
   1155              * @throws LogicException If the service is not available
   1156              */
   1157             private function getAuthorizationService(): AuthorizationServiceInterface
   1158             {
+  1159    51x          return $this->authorizationService ??= $this->createAuthorizationService();
   1160             }
   1161
   1162             /**
   1163              * Get the event dispatcher instance.
   1164              */
   1165             private function getEventDispatcher(): EventDispatcherInterface
   1166             {
+  1167   351x          return $this->eventDispatcher ??= new EventDispatcher;
   1168             }
   1169
   1170             /**
   1171              * Get the HTTP service instance.
   1172              *
   1173              * @throws LogicException If the service is not available
   1174              */
   1175             private function getHttpService(): HttpServiceInterface
   1176             {
+  1177   355x          return $this->httpService ??= $this->createHttpService();
   1178             }
   1179
   1180             /**
   1181              * Build a model repository for the specified store.
   1182              *
   1183              * @param StoreInterface|string $store The store the repository reads and writes models in
   1184              *
   1185              * @throws ClientThrowable     If repository creation fails
   1186              * @throws LogicException      If the service is not available
   1187              * @throws ReflectionException If repository creation fails
   1188              */
   1189             private function getModelRepositoryForStore(StoreInterface | string $store): HttpModelRepository
   1190             {
+  1191    36x          return new HttpModelRepository(
+  1192    36x              httpService: $this->getHttpService(),
+  1193    36x              validator: $this->getSchemaValidator(),
+  1194    36x              storeId: self::getStoreId($store),
+  1195    36x          );
   1196             }
   1197
   1198             /**
   1199              * Build a model service for the specified store.
   1200              *
   1201              * @param StoreInterface|string $store The store to build the service for
   1202              *
   1203              * @throws ClientThrowable     If repository creation fails
   1204              * @throws LogicException      If the service is not available
   1205              * @throws ReflectionException If repository creation fails
   1206              */
   1207             private function getModelServiceForStore(StoreInterface | string $store): ModelService
   1208             {
+  1209    18x          return new ModelService(
+  1210    18x              modelRepository: $this->getModelRepositoryForStore($store),
+  1211    18x              language: $this->language,
+  1212    18x          );
   1213             }
   1214
   1215             /**
   1216              * Get the schema validator instance.
   1217              *
   1218              * @throws ClientThrowable
   1219              * @throws InvalidArgumentException
   1220              * @throws ReflectionException
   1221              */
   1222             private function getSchemaValidator(): SchemaValidatorInterface
   1223             {
+  1224   336x          if (! $this->schemaValidator instanceof SchemaValidatorInterface) {
+  1225   335x              $this->schemaValidator = AuthorizationModelSchemas::register(new SchemaValidator);
   1226                 }
   1227
+  1228   336x          return $this->schemaValidator;
   1229             }
   1230
   1231             /**
   1232              * Get the store repository instance.
   1233              *
   1234              * @throws LogicException If required services are not available
   1235              */
   1236             private function getStoreRepository(): StoreRepositoryInterface
   1237             {
+  1238   178x          return $this->storeRepository ??= $this->createStoreRepository();
   1239             }
   1240
   1241             /**
   1242              * Get the store service instance.
   1243              *
   1244              * @throws LogicException If the service is not available
   1245              */
   1246             private function getStoreService(): StoreServiceInterface
   1247             {
+  1248   178x          return $this->storeService ??= $this->createStoreService();
   1249             }
   1250
   1251             /**
   1252              * Get the telemetry listener instance.
   1253              */
   1254             private function getTelemetryListener(): TelemetryEventListenerInterface
   1255             {
+  1256   351x          return $this->telemetryListener ??= new TelemetryEventListener($this->telemetry);
   1257             }
   1258
   1259             /**
   1260              * Get the telemetry service instance.
   1261              *
   1262              * @throws LogicException If required services are not available
   1263              */
   1264             private function getTelemetryService(): TelemetryServiceInterface
   1265             {
+  1266   351x          return $this->telemetryService ??= $this->createTelemetryService();
   1267             }
   1268
   1269             /**
   1270              * Get the tuple filter service instance.
   1271              */
   1272             private function getTupleFilterService(): TupleFilterServiceInterface
   1273             {
+  1274   108x          return $this->tupleFilterService ??= new TupleFilterService;
   1275             }
   1276
   1277             /**
   1278              * Get the tuple repository instance.
   1279              *
   1280              * @throws LogicException If required services are not available
   1281              */
   1282             private function getTupleRepository(): TupleRepositoryInterface
   1283             {
+  1284   108x          return $this->tupleRepository ??= $this->createTupleRepository();
   1285             }
   1286
   1287             /**
   1288              * Get the tuple service instance, which every store shares.
   1289              *
   1290              * @throws LogicException If the service is not available
   1291              */
   1292             private function getTupleService(): TupleService
   1293             {
+  1294   108x          return $this->tupleService ??= new TupleService(
+  1295   108x              tupleRepository: $this->getTupleRepository(),
+  1296   108x              language: $this->language,
+  1297   108x          );
   1298             }
   1299
   1300             /**
   1301              * Read the PSR-18 client given to the constructor out of its SensitiveParameterValue.
   1302              *
   1303              * @throws LogicException If the held value is not a PSR-18 client
   1304              *
   1305              * @return HttpClientInterface|null The HTTP client you supplied, or null when the client discovers one
   1306              */
   1307             private function httpClient(): ?HttpClientInterface
   1308             {
+  1309   354x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
   1310             }
   1311
   1312             /**
   1313              * Read the request the HTTP service held as its last when the most recent call began.
   1314              *
   1315              * @throws LogicException If the held value is not a PSR-7 request
   1316              *
   1317              * @return HttpRequestInterface|null The request, or null when no call has begun or none had been sent before it
   1318              */
   1319             private function requestBeforeCall(): ?HttpRequestInterface
   1320             {
+  1321    20x          return null === $this->requestBeforeCall ? null : HeldValue::request($this->requestBeforeCall);
   1322             }
   1323
   1324             /**
   1325              * Run one API call of the client: mark where it begins, and run it in the client's language.
   1326              *
   1327              * Every API method of the client runs through here, so this is where a call begins. It
   1328              * records the request the HTTP service holds as its last, without building the service,
   1329              * so getLastRequest() and getLastResponse() report null until the call sends a request.
   1330              * It then sets the Translator's default locale to the client's configured language, runs
   1331              * the callback, and restores the original default locale, so any translation made during
   1332              * the call uses the client's language.
   1333              *
   1334              * @template T
   1335              *
   1336              * @param callable(): T $callback The work of the call, run with the client's language as the default locale
   1337              *
   1338              * @throws Throwable Any exception thrown by the callback is re-thrown after cleanup
   1339              *
   1340              * @return T The result of the callback
   1341              */
   1342             private function runCall(callable $callback)
   1343             {
+  1344   368x          $requestBeforeCall = $this->httpService?->getLastRequest();
+  1345   368x          $this->requestBeforeCall = null === $requestBeforeCall ? null : new SensitiveParameterValue($requestBeforeCall);
+  1346   368x          $originalLocale = Translator::getDefaultLocale();
   1347
   1348                 try {
+  1349   368x              $this->language->apply();
   1350
+  1351   368x              return $callback();
   1352                 } finally {
+  1353   368x              Translator::setDefaultLocale(locale: $originalLocale);
   1354                 }
   1355             }
   1356
   1357             /**
   1358              * Run an operation on the assertion service for a store, in the client's language.
   1359              *
   1360              * The service is built for the store inside runCall(). When it cannot be built, for
   1361              * example because the store ID is empty, the operation does not run and nothing is sent.
   1362              *
   1363              * @param StoreInterface|string                                                    $store     The store, or its ID
   1364              * @param callable(AssertionServiceInterface): (FailureInterface|SuccessInterface) $operation The call to make on
   1365              *                                                                                            the service
   1366              *
   1367              * @throws Throwable Anything the operation throws, after the language context is restored
   1368              *
   1369              * @return FailureInterface|SuccessInterface The operation's result, or a Failure with the ClientThrowable that
   1370              *                                           kept the service from being built
   1371              */
   1372             private function withAssertionService(
   1373                 StoreInterface | string $store,
   1374                 callable $operation,
   1375             ): FailureInterface | SuccessInterface {
+  1376    19x          return $this->runCall(function () use ($store, $operation): FailureInterface | SuccessInterface {
   1377                     try {
+  1378    19x                  $assertionService = $this->getAssertionServiceForStore($store);
+  1379     5x              } catch (ClientThrowable $clientThrowable) {
+  1380     5x                  return new Failure($clientThrowable);
   1381                     }
   1382
+  1383    14x              return $operation($assertionService);
+  1384    19x          });
   1385             }
   1386         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

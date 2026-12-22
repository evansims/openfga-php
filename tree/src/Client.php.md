[evansims/openfga-php](../../README.md) / [src](README.md) / `Client.php`

# `src/Client.php`

**100.0%** of lines covered: 454 of 454.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/Client.php) at `15127cd`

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
     10         use OpenFGA\Authentication\{AuthenticationInterface, ClientCredentialAuthentication};
     11         use OpenFGA\AuthZen\{AuthZen, AuthZenInterface};
     12         use OpenFGA\Events\{EventDispatcher, EventDispatcherInterface};
     13         use OpenFGA\Exceptions\{ClientError, ClientThrowable, ConfigurationError, ConfigurationException};
     14         use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface, TupleKeyInterface};
     15         use OpenFGA\Models\Collections\{AssertionsInterface, BatchCheckItemsInterface, ConditionsInterface, TupleKeysInterface, TypeDefinitionsInterface, UserTypeFiltersInterface};
     16         use OpenFGA\Models\Enums\{Consistency, OnDuplicateWrites, OnMissingDeletes, SchemaVersion};
     17         use OpenFGA\Network\{HeldValue, HttpUrl, RequestManager, RetryStrategyInterface};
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
     33             RenewingAuthenticationService,
     34             StoreService,
     35             StoreServiceInterface,
     36             TelemetryServiceInterface,
     37             TupleFilterService,
     38             TupleFilterServiceInterface,
     39             TupleService,
     40         };
     41         use OpenFGA\Translation\Translator;
     42         use Override;
     43         use Psr\Http\Client\ClientInterface as HttpClientInterface;
     44         use Psr\Http\Message\{RequestFactoryInterface, RequestInterface as HttpRequestInterface, ResponseFactoryInterface, ResponseInterface as HttpResponseInterface, StreamFactoryInterface};
     45         use ReflectionException;
     46         use SensitiveParameter;
     47         use SensitiveParameterValue;
     48         use Throwable;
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
     62          * A client cannot be serialized or unserialized: both always throw a LogicException, so
     63          * its credentials never end up in a queue, a cache or a session. Build it where you use it.
     64          *
     65          * @see ClientInterface For the complete API specification
     66          * @see https://openfga.dev/docs/getting-started/setup-sdk-client Setting up the client
     67          */
     68         final class Client implements ClientInterface
     69         {
     70             /**
     71              * The version of the OpenFGA PHP SDK.
     72              */
     73             public const string VERSION = '1.7.3';
     74
     75             /**
     76              * The message for any attempt to serialize or unserialize a client.
     77              */
     78             private const string SERIALIZATION_ERROR = 'An OpenFGA\\Client cannot be serialized or unserialized. '
     79                 . 'Build the client where it is used, for example inside the queued job, from your configuration.';
     80
     81             /**
     82              * The PSR-18 client given to the constructor, held so that only the HTTP service receives it, or null.
     83              *
     84              * @var SensitiveParameterValue<mixed>|null
     85              */
     86             private readonly ?SensitiveParameterValue $httpClient;
     87
     88             /**
     89              * The request the HTTP service held as its last when the most recent call began, or null.
     90              *
     91              * An HTTP service of your own may report the request with its real headers, so it is
     92              * held where dumps cannot read it.
     93              *
     94              * @var SensitiveParameterValue<mixed>|null
     95              */
     96             private ?SensitiveParameterValue $requestBeforeCall = null;
     97
     98             /**
     99              * The dispatcher the client dispatches its own events through, created on first use.
    100              */
    101             private ?TelemetryEventDispatcher $telemetryEventDispatcher = null;
    102
    103             /**
    104              * The tuple service, created on first use and shared by every store.
    105              */
    106             private ?TupleService $tupleService = null;
    107
    108             /**
    109              * Create a new OpenFGA client instance.
    110              *
    111              * This constructor supports comprehensive dependency injection for advanced use cases
    112              * while maintaining simple configuration for typical usage. All service dependencies
    113              * are optional and will be automatically created with sensible defaults if not provided.
    114              *
    115              * @param string                               $url                   The OpenFGA API URL to connect to
    116              * @param AuthenticationInterface|null         $authentication        The authentication strategy to use for API requests
    117              * @param Language                             $language              The language for i18n translations; defaults to English
    118              * @param int<0, max>|null                     $httpMaxRetries        Number of times one request may be sent again
    119              *                                                                    before giving up, from 0 to 15; defaults to 3
    120              *                                                                    (even when null is passed), and 0 turns every
    121              *                                                                    retry off, except the one resend after a 401
    122              *                                                                    with a new client credentials token, which is
    123              *                                                                    not counted here. A request refused with 429
    124              *                                                                    is sent again, and one that is safe to repeat, such
    125              *                                                                    as a check or a listing, also after 408, 422,
    126              *                                                                    502, 503 or 504 and after a transport error.
    127              *                                                                    Transport and response retries share this
    128              *                                                                    budget. Each response retry waits as long as
    129              *                                                                    a readable Retry-After asks, or else as the
    130              *                                                                    retry strategy's getRetryDelay() says, up to
    131              *                                                                    30 seconds. createStore(),
    132              *                                                                    createAuthorizationModel() and a transactional
    133              *                                                                    writeTuples() are sent again only after a 429,
    134              *                                                                    because the server may already have applied
    135              *                                                                    them. A non-transactional writeTuples() sends
    136              *                                                                    each chunk once here and retries it itself
    137              *                                                                    after a 409, 429 or 5xx, up to its own
    138              *                                                                    maxRetries.
    139              * @param HttpClientInterface|null             $httpClient            Optional PSR-18 HTTP client to use for requests; will use autodiscovery and use the first available if not specified
    140              * @param ResponseFactoryInterface|null        $httpResponseFactory   Optional PSR-17 HTTP response factory to use for requests; will use autodiscovery and use the first available if not specified
    141              * @param StreamFactoryInterface|null          $httpStreamFactory     Optional PSR-17 HTTP stream factory to use for requests; will use autodiscovery and use the first available if not specified
    142              * @param RequestFactoryInterface|null         $httpRequestFactory    Optional PSR-17 HTTP request factory to use for requests; will use autodiscovery and use the first available if not specified
    143              * @param TelemetryInterface|null              $telemetry             Optional telemetry provider for observability; pass null to disable telemetry
    144              * @param RetryStrategyInterface|null          $retryStrategy         Optional retry strategy for handling failed requests; defaults to exponential backoff
    145              * @param EventDispatcherInterface|null        $eventDispatcher       Optional event dispatcher for handling client events; defaults to a new EventDispatcher instance
    146              * @param AuthenticationServiceInterface|null  $authenticationService Optional authentication service instance; will be created automatically if not provided
    147              * @param AuthorizationServiceInterface|null   $authorizationService  Optional authorization service instance; will be created automatically if not provided
    148              * @param HttpServiceInterface|null            $httpService           Optional HTTP service instance; will be created automatically if not provided
    149              * @param SchemaValidatorInterface|null        $schemaValidator       Optional schema validator instance; will be created automatically if not provided
    150              * @param StoreRepositoryInterface|null        $storeRepository       Optional store repository instance; will be created automatically if not provided
    151              * @param StoreServiceInterface|null           $storeService          Optional store service instance; will be created automatically if not provided
    152              * @param TelemetryEventListenerInterface|null $telemetryListener     Optional telemetry event listener instance; will be created automatically if not provided
    153              * @param TelemetryServiceInterface|null       $telemetryService      Optional telemetry service instance; will be created automatically if not provided
    154              * @param TupleFilterServiceInterface|null     $tupleFilterService    Optional tuple filter service instance; will be created automatically if not provided
    155              * @param TupleRepositoryInterface|null        $tupleRepository       Optional tuple repository instance; will be created automatically if not provided
    156              * @param int                                  $httpMaxResponseBytes  Largest response body to read, in bytes (for
    157              *                                                                    example 4_194_304); a larger body fails the
    158              *                                                                    call (default 16 MiB). A value below 1 is
    159              *                                                                    treated as 1. Operations whose answers are
    160              *                                                                    always small (check(), writeTuples(),
    161              *                                                                    writeAssertions(), createStore(), getStore(),
    162              *                                                                    deleteStore(), createAuthorizationModel() and
    163              *                                                                    a single AuthZEN evaluation) read at most
    164              *                                                                    1 MiB, or this limit when it is lower. A
    165              *                                                                    streamed list of objects is
    166              *                                                                    read line by line instead, each line up to
    167              *                                                                    1 MiB.
    168              * @param float|null                           $httpMaxRetryAfterWait The most seconds one request may spend waiting
    169              *                                                                    on Retry-After or backoff before resending a
    170              *                                                                    refused response (429, or 408, 422, 502, 503
    171              *                                                                    or 504 for one that is safe to repeat), for
    172              *                                                                    example 2.0. A wait that would go past it ends
    173              *                                                                    retrying and returns the refused response's
    174              *                                                                    failure. An API request and the token requests
    175              *                                                                    made for it share the limit; each further API
    176              *                                                                    request of an SDK call has its own. The default
    177              *                                                                    is 90 seconds. Null sets no limit beyond
    178              *                                                                    httpMaxRetries and the 30-second cap on each
    179              *                                                                    wait; 0 turns off response retries.
    180              *
    181              * @throws ConfigurationException   If the URL is empty, is not an http or https URL with a host, or it carries
    182              *                                  user info, a query, a fragment, whitespace or a control character
    183              * @throws InvalidArgumentException If message translation parameters are invalid
    184              * @throws ReflectionException      If exception location capture fails
    185              *
    186              * @see https://openfga.dev/docs/getting-started/setup-sdk-client Client configuration guide
    187              */
    188             public function __construct(
    189                 #[SensitiveParameter]
    190                 private readonly string $url,
    191                 private readonly ?AuthenticationInterface $authentication = null,
    192                 private readonly Language $language = Language::English,
    193                 private readonly ?int $httpMaxRetries = 3,
    194                 #[SensitiveParameter]
    195                 ?HttpClientInterface $httpClient = null,
    196                 private readonly ?ResponseFactoryInterface $httpResponseFactory = null,
    197                 private readonly ?StreamFactoryInterface $httpStreamFactory = null,
    198                 private readonly ?RequestFactoryInterface $httpRequestFactory = null,
    199                 private readonly ?TelemetryInterface $telemetry = null,
    200                 private readonly ?RetryStrategyInterface $retryStrategy = null,
    201                 private readonly ?EventDispatcherInterface $eventDispatcher = null,
    202                 private ?AuthenticationServiceInterface $authenticationService = null,
    203                 private ?AuthorizationServiceInterface $authorizationService = null,
    204                 private ?HttpServiceInterface $httpService = null,
    205                 private ?SchemaValidatorInterface $schemaValidator = null,
    206                 private ?StoreRepositoryInterface $storeRepository = null,
    207                 private ?StoreServiceInterface $storeService = null,
    208                 private ?TelemetryEventListenerInterface $telemetryListener = null,
    209                 private ?TelemetryServiceInterface $telemetryService = null,
    210                 private ?TupleFilterServiceInterface $tupleFilterService = null,
    211                 private ?TupleRepositoryInterface $tupleRepository = null,
    212                 private readonly int $httpMaxResponseBytes = 16_777_216,
    213                 private readonly ?float $httpMaxRetryAfterWait = 90.0,
    214             ) {
+   215   688x          if ('' === $url) {
+   216     1x              throw ConfigurationError::InvalidUrl->exception(context: ['message' => Translator::trans(Messages::CLIENT_URL_REQUIRED)]);
    217                 }
    218
+   219   687x          if (! self::isValidUrl($url)) {
+   220    32x              throw ConfigurationError::InvalidUrl->exception(context: ['url' => HttpUrl::shown($url)]);
    221                 }
    222
+   223   655x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
    224             }
    225
    226             /**
    227              * Show the client's settings, not the objects it holds, when it is dumped.
    228              *
    229              * print_r() and var_dump() call this, also when they print an exception trace that holds the client. A dump
    230              * shows the URL, the language, httpMaxRetries, httpMaxRetryAfterWait, httpMaxResponseBytes, and the type of the
    231              * authentication, HTTP client, retry strategy, and telemetry provider you supplied, or null for one you did not.
    232              * An anonymous class shows as its fully qualified parent class or first interface followed by @anonymous, for
    233              * example OpenFGA\Observability\TelemetryInterface@anonymous. Everything else the client holds is left out,
    234              * including the PSR-17 factories, the event dispatcher, and any service or repository you passed in, so nothing
    235              * your HTTP client keeps, such as the requests it recorded, appears. httpMaxRetries, httpMaxRetryAfterWait, and
    236              * httpMaxResponseBytes are shown as given to the constructor, not as clamped for use; a null httpMaxRetries means
    237              * the default of 3 applies.
    238              * var_export(), an (array) cast, and the dump() and dd() functions of symfony/var-dumper read the object's
    239              * properties directly, and dump() adds this array on top. They see the settings, the services and
    240              * collaborators the client holds, and a SensitiveParameterValue in place of the HTTP client you supplied, so
    241              * neither that client nor the requests it kept appear. The SDK's request manager hides the HTTP client the same
    242              * way, and the SDK's authentication strategies hide their credentials; an authentication object of your own is
    243              * shown as it presents itself. serialize() of a client always throws.
    244              *
    245              * @throws LogicException If the held HTTP client is not a PSR-18 client
    246              *
    247              * @return array{
    248              *     url: string,
    249              *     language: string,
    250              *     httpMaxRetries: int|null,
    251              *     httpMaxRetryAfterWait: float|null,
    252              *     httpMaxResponseBytes: int,
    253              *     authentication: string|null,
    254              *     httpClient: string|null,
    255              *     retryStrategy: string|null,
    256              *     telemetry: string|null,
    257              * } The settings (for example 'httpMaxRetries' => 3) and collaborator types, or null for one not given
    258              */
    259             public function __debugInfo(): array
    260             {
+   261    51x          return [
+   262    51x              'url' => $this->url,
+   263    51x              'language' => $this->language->value,
+   264    51x              'httpMaxRetries' => $this->httpMaxRetries,
+   265    51x              'httpMaxRetryAfterWait' => $this->httpMaxRetryAfterWait,
+   266    51x              'httpMaxResponseBytes' => $this->httpMaxResponseBytes,
+   267    51x              'authentication' => null === $this->authentication ? null : get_debug_type($this->authentication),
+   268    51x              'httpClient' => null === $this->httpClient ? null : get_debug_type($this->httpClient()),
+   269    51x              'retryStrategy' => null === $this->retryStrategy ? null : get_debug_type($this->retryStrategy),
+   270    51x              'telemetry' => null === $this->telemetry ? null : get_debug_type($this->telemetry),
+   271    51x          ];
    272             }
    273
    274             /**
    275              * Refuse to serialize the client, whatever it holds.
    276              *
    277              * A serialized client would carry its credentials in plain text into a queue, a cache or a
    278              * session. Pass your configuration around instead, and build the client where it is used, for
    279              * example inside the queued job.
    280              *
    281              * @throws LogicException Always
    282              *
    283              * @return never Nothing is written
    284              */
    285             public function __serialize(): never
    286             {
+   287    10x          throw new LogicException(self::SERIALIZATION_ERROR);
    288             }
    289
    290             /**
    291              * Refuse to restore a client from a serialized payload, whatever the payload holds.
    292              *
    293              * @param array<mixed> $data The serialized fields, which are not read
    294              *
    295              * @throws LogicException Always
    296              *
    297              * @return never No client is restored
    298              */
    299             public function __unserialize(#[SensitiveParameter] array $data): never
    300             {
+   301     3x          throw new LogicException(self::SERIALIZATION_ERROR);
    302             }
    303
    304             /**
    305              * @inheritDoc
    306              *
    307              * @experimental Experimental in OpenFGA; may change in a minor release.
    308              */
    309             #[Override]
    310             public function authZen(): AuthZenInterface
    311             {
+   312    80x          return new AuthZen(
+   313    80x              getHttpService: $this->getHttpService(...),
+   314    80x              getSchemaValidator: $this->getSchemaValidator(...),
+   315    80x              runCall: $this->runCall(...),
+   316    80x          );
    317             }
    318
    319             /**
    320              * @inheritDoc
    321              *
    322              * @throws Throwable
    323              */
    324             #[Override]
    325             public function batchCheck(
    326                 StoreInterface | string $store,
    327                 AuthorizationModelInterface | string | null $model,
    328                 BatchCheckItemsInterface $checks,
    329                 ?Consistency $consistency = null,
    330             ): FailureInterface | SuccessInterface {
+   331    10x          return $this->runCall('batchCheck', $store, $model, function () use ($store, $model, $checks, $consistency) {
+   332    10x              $authorizationService = $this->getAuthorizationService();
    333
+   334    10x              return $authorizationService->batchCheck(
+   335    10x                  store: $store,
+   336    10x                  model: $model,
+   337    10x                  checks: $checks,
+   338    10x                  consistency: $consistency,
+   339    10x              );
+   340    10x          });
    341             }
    342
    343             /**
    344              * @inheritDoc
    345              *
    346              * @throws Throwable
    347              */
    348             #[Override]
    349             public function check(
    350                 StoreInterface | string $store,
    351                 AuthorizationModelInterface | string | null $model,
    352                 TupleKeyInterface $tuple,
    353                 ?bool $trace = null,
    354                 ?object $context = null,
    355                 ?TupleKeysInterface $contextualTuples = null,
    356                 ?Consistency $consistency = null,
    357             ): FailureInterface | SuccessInterface {
+   358    21x          return $this->runCall('check', $store, $model, function () use (
+   359    21x              $store,
+   360    21x              $model,
+   361    21x              $tuple,
+   362    21x              $trace,
+   363    21x              $context,
+   364    21x              $contextualTuples,
+   365    21x              $consistency,
+   366    21x          ) {
+   367    21x              $authorizationService = $this->getAuthorizationService();
    368
+   369    21x              return $authorizationService->check(
+   370    21x                  store: $store,
+   371    21x                  model: $model,
+   372    21x                  tupleKey: $tuple,
+   373    21x                  trace: $trace,
+   374    21x                  context: $context,
+   375    21x                  contextualTuples: $contextualTuples,
+   376    21x                  consistency: $consistency,
+   377    21x              );
+   378    21x          });
    379             }
    380
    381             /**
    382              * @inheritDoc
    383              *
    384              * @throws Throwable
    385              */
    386             #[Override]
    387             public function createAuthorizationModel(
    388                 StoreInterface | string $store,
    389                 TypeDefinitionsInterface $typeDefinitions,
    390                 ?ConditionsInterface $conditions = null,
    391                 SchemaVersion $schemaVersion = SchemaVersion::V1_1,
    392             ): FailureInterface | SuccessInterface {
+   393     5x          return $this->runCall('createAuthorizationModel', $store, null, function () use (
+   394     5x              $store,
+   395     5x              $typeDefinitions,
+   396     5x              $conditions,
+   397     5x              $schemaVersion,
+   398     5x          ) {
+   399     5x              $modelService = $this->getModelServiceForStore($store);
    400
+   401     5x              return $modelService->createModel(
+   402     5x                  typeDefinitions: $typeDefinitions,
+   403     5x                  conditions: $conditions,
+   404     5x                  schemaVersion: $schemaVersion,
+   405     5x              );
+   406     5x          });
    407             }
    408
    409             /**
    410              * @inheritDoc
    411              *
    412              * @throws Throwable
    413              */
    414             #[Override]
    415             public function createStore(
    416                 string $name,
    417             ): FailureInterface | SuccessInterface {
+   418     7x          return $this->runCall('createStore', '', null, function () use ($name) {
+   419     7x              $storeService = $this->getStoreService();
    420
+   421     7x              return $storeService->createStore(
+   422     7x                  name: $name,
+   423     7x              );
+   424     7x          });
    425             }
    426
    427             /**
    428              * @inheritDoc
    429              *
    430              * @throws Throwable
    431              */
    432             #[Override]
    433             public function deleteStore(
    434                 StoreInterface | string $store,
    435             ): FailureInterface | SuccessInterface {
+   436     5x          return $this->runCall('deleteStore', $store, null, function () use ($store) {
+   437     5x              $storeService = $this->getStoreService();
+   438     5x              $storeId = self::getStoreId($store);
    439
+   440     5x              return $storeService->deleteStore(
+   441     5x                  storeId: $storeId,
+   442     5x              );
+   443     5x          });
    444             }
    445
    446             /**
    447              * @inheritDoc
    448              *
    449              * @throws Throwable
    450              */
    451             #[Override]
    452             public function dsl(string $dsl): FailureInterface | SuccessInterface
    453             {
+   454    17x          return $this->inClientLanguage(function () use ($dsl) {
    455                     try {
+   456    17x                  $validator = $this->getSchemaValidator();
    457
+   458    17x                  return new Success(value: Transformer::fromDsl(
+   459    17x                      dsl: $dsl,
+   460    17x                      validator: $validator,
+   461    17x                  ));
+   462     6x              } catch (Throwable $throwable) {
+   463     6x                  return new Failure(error: $throwable);
    464                     }
+   465    17x          });
    466             }
    467
    468             /**
    469              * @inheritDoc
    470              *
    471              * @throws Throwable
    472              */
    473             #[Override]
    474             public function executeAssertions(
    475                 StoreInterface | string $store,
    476                 AuthorizationModelInterface | string $model,
    477                 ?AssertionsInterface $assertions = null,
    478             ): FailureInterface | SuccessInterface {
+   479    10x          return $this->withAssertionService(
+   480    10x              'executeAssertions',
+   481    10x              $store,
+   482    10x              $model,
+   483    10x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   484    10x                  ->executeAssertions(
+   485    10x                      authorizationModelId: self::getModelId($model),
+   486    10x                      assertions: $assertions,
+   487    10x                  ),
+   488    10x          );
    489             }
    490
    491             /**
    492              * @inheritDoc
    493              *
    494              * @throws Throwable
    495              */
    496             #[Override]
    497             public function expand(
    498                 StoreInterface | string $store,
    499                 TupleKeyInterface $tuple,
    500                 AuthorizationModelInterface | string | null $model = null,
    501                 ?TupleKeysInterface $contextualTuples = null,
    502                 ?Consistency $consistency = null,
    503             ): FailureInterface | SuccessInterface {
+   504     5x          return $this->runCall('expand', $store, $model, function () use (
+   505     5x              $store,
+   506     5x              $tuple,
+   507     5x              $model,
+   508     5x              $contextualTuples,
+   509     5x              $consistency,
+   510     5x          ) {
+   511     5x              $authorizationService = $this->getAuthorizationService();
    512
+   513     5x              return $authorizationService->expand(
+   514     5x                  store: $store,
+   515     5x                  tupleKey: $tuple,
+   516     5x                  model: $model,
+   517     5x                  contextualTuples: $contextualTuples,
+   518     5x                  consistency: $consistency,
+   519     5x              );
+   520     5x          });
    521             }
    522
    523             /**
    524              * @inheritDoc
    525              *
    526              * @throws Throwable
    527              */
    528             #[Override]
    529             public function getAssertionStatistics(
    530                 StoreInterface | string $store,
    531                 AuthorizationModelInterface | string $model,
    532             ): FailureInterface | SuccessInterface {
+   533     4x          return $this->withAssertionService(
+   534     4x              'getAssertionStatistics',
+   535     4x              $store,
+   536     4x              $model,
+   537     4x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   538     4x                  ->getAssertionStatistics(
+   539     4x                      store: $store,
+   540     4x                      authorizationModelId: self::getModelId($model),
+   541     4x                  ),
+   542     4x          );
    543             }
    544
    545             /**
    546              * @inheritDoc
    547              *
    548              * @throws Throwable
    549              */
    550             #[Override]
    551             public function getAuthorizationModel(
    552                 StoreInterface | string $store,
    553                 AuthorizationModelInterface | string $model,
    554             ): FailureInterface | SuccessInterface {
+   555     9x          return $this->runCall('getAuthorizationModel', $store, $model, function () use ($store, $model) {
+   556     9x              $modelService = $this->getModelServiceForStore($store);
+   557     9x              $modelId = self::getModelId($model);
    558
+   559     9x              return $modelService->findModel(
+   560     9x                  modelId: $modelId,
+   561     9x              );
+   562     9x          });
    563             }
    564
    565             /**
    566              * Get the configured language for i18n translations.
    567              *
    568              * @return string The configured language code
    569              */
    570             public function getLanguage(): string
    571             {
+   572     3x          return $this->language->locale();
    573             }
    574
    575             /**
    576              * Get the configured language enum for type-safe access.
    577              *
    578              * Returns the Language enum representing the currently configured
    579              * language, providing access to language metadata and type-safe operations.
    580              *
    581              * @return Language The configured language enum
    582              */
    583             public function getLanguageEnum(): Language
    584             {
+   585     1x          return $this->language;
    586             }
    587
    588             /**
    589              * @inheritDoc
    590              *
    591              * @throws LogicException If HTTP service is not available
    592              */
    593             #[Override]
    594             public function getLastRequest(): ?HttpRequestInterface
    595             {
+   596    28x          $request = $this->getHttpService()->getLastRequest();
    597
+   598    28x          return $request === $this->requestBeforeCall() ? null : $request;
    599             }
    600
    601             /**
    602              * @inheritDoc
    603              *
    604              * @throws LogicException If HTTP service is not available
    605              */
    606             #[Override]
    607             public function getLastResponse(): ?HttpResponseInterface
    608             {
+   609    17x          if (null === $this->getLastRequest()) {
+   610     6x              return null;
    611                 }
    612
+   613    13x          return $this->getHttpService()->getLastResponse();
    614             }
    615
    616             /**
    617              * @inheritDoc
    618              *
    619              * @throws Throwable
    620              */
    621             #[Override]
    622             public function getStore(
    623                 StoreInterface | string $store,
    624             ): FailureInterface | SuccessInterface {
+   625    18x          return $this->runCall('getStore', $store, null, function () use ($store) {
+   626    18x              $storeService = $this->getStoreService();
+   627    18x              $storeId = self::getStoreId($store);
    628
+   629    18x              return $storeService->findStore(
+   630    18x                  storeId: $storeId,
+   631    18x              );
+   632    18x          });
    633             }
    634
    635             /**
    636              * @inheritDoc
    637              *
    638              * @throws Throwable
    639              */
    640             #[Override]
    641             public function getTupleStatistics(
    642                 StoreInterface | string $store,
    643                 ?int $maxItems = null,
    644             ): FailureInterface | SuccessInterface {
+   645     9x          return $this->runCall('getTupleStatistics', $store, null, function () use ($store, $maxItems) {
+   646     9x              $tupleService = $this->getTupleService();
    647
+   648     9x              return $tupleService->getStatistics(
+   649     9x                  store: $store,
+   650     9x                  maxItems: $maxItems,
+   651     9x              );
+   652     9x          });
    653             }
    654
    655             /**
    656              * @inheritDoc
    657              *
    658              * @throws Throwable
    659              */
    660             #[Override]
    661             public function listAuthorizationModels(
    662                 StoreInterface | string $store,
    663                 ?string $continuationToken = null,
    664                 ?int $pageSize = null,
    665             ): FailureInterface | SuccessInterface {
+   666    19x          return $this->runCall('listAuthorizationModels', $store, null, function () use (
+   667    19x              $store,
+   668    19x              $continuationToken,
+   669    19x              $pageSize,
+   670    19x          ) {
+   671    19x              if (null !== $pageSize && 0 >= $pageSize) {
+   672     2x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_PAGE_SIZE_INVALID, ['className' => 'Client::listAuthorizationModels'])]);
    673                     }
    674
+   675    18x              $modelService = $this->getModelServiceForStore($store);
    676
+   677    18x              return $modelService->listAllModels(
+   678    18x                  continuationToken: $continuationToken,
+   679    18x                  pageSize: $pageSize,
+   680    18x              );
+   681    19x          });
    682             }
    683
    684             /**
    685              * @inheritDoc
    686              *
    687              * @throws Throwable
    688              */
    689             #[Override]
    690             public function listObjects(
    691                 StoreInterface | string $store,
    692                 AuthorizationModelInterface | string | null $model,
    693                 string $type,
    694                 string $relation,
    695                 string $user,
    696                 ?object $context = null,
    697                 ?TupleKeysInterface $contextualTuples = null,
    698                 ?Consistency $consistency = null,
    699             ): FailureInterface | SuccessInterface {
+   700     5x          return $this->runCall('listObjects', $store, $model, function () use (
+   701     5x              $store,
+   702     5x              $model,
+   703     5x              $type,
+   704     5x              $relation,
+   705     5x              $user,
+   706     5x              $context,
+   707     5x              $contextualTuples,
+   708     5x              $consistency,
+   709     5x          ) {
+   710     5x              $authorizationService = $this->getAuthorizationService();
    711
+   712     5x              return $authorizationService->listObjects(
+   713     5x                  store: $store,
+   714     5x                  model: $model,
+   715     5x                  type: $type,
+   716     5x                  relation: $relation,
+   717     5x                  user: $user,
+   718     5x                  context: $context,
+   719     5x                  contextualTuples: $contextualTuples,
+   720     5x                  consistency: $consistency,
+   721     5x              );
+   722     5x          });
    723             }
    724
    725             /**
    726              * @inheritDoc
    727              *
    728              * @throws Throwable
    729              */
    730             #[Override]
    731             public function listStores(
    732                 ?string $continuationToken = null,
    733                 ?int $pageSize = null,
    734                 ?string $name = null,
    735             ): FailureInterface | SuccessInterface {
+   736   251x          return $this->runCall('listStores', '', null, function () use ($continuationToken, $pageSize, $name) {
+   737   251x              $storeService = $this->getStoreService();
    738
    739                     // Always use the pagination-aware method that returns ListStoresResponse
+   740   251x              return $storeService->listStores(
+   741   251x                  continuationToken: $continuationToken,
+   742   251x                  pageSize: $pageSize,
+   743   251x                  name: $name,
+   744   251x              );
+   745   251x          });
    746             }
    747
    748             /**
    749              * @inheritDoc
    750              *
    751              * @throws Throwable
    752              */
    753             #[Override]
    754             public function listTupleChanges(
    755                 StoreInterface | string $store,
    756                 ?string $continuationToken = null,
    757                 ?int $pageSize = null,
    758                 ?string $type = null,
    759                 ?DateTimeImmutable $startTime = null,
    760             ): FailureInterface | SuccessInterface {
+   761    16x          return $this->runCall('listTupleChanges', $store, null, function () use (
+   762    16x              $store,
+   763    16x              $continuationToken,
+   764    16x              $pageSize,
+   765    16x              $type,
+   766    16x              $startTime,
+   767    16x          ) {
+   768    16x              $tupleService = $this->getTupleService();
    769
+   770    16x              return $tupleService->listChanges(
+   771    16x                  store: $store,
+   772    16x                  type: $type,
+   773    16x                  startTime: $startTime,
+   774    16x                  continuationToken: $continuationToken,
+   775    16x                  pageSize: $pageSize,
+   776    16x              );
+   777    16x          });
    778             }
    779
    780             /**
    781              * @inheritDoc
    782              *
    783              * @throws Throwable
    784              */
    785             #[Override]
    786             public function listUsers(
    787                 StoreInterface | string $store,
    788                 AuthorizationModelInterface | string | null $model,
    789                 string $object,
    790                 string $relation,
    791                 UserTypeFiltersInterface $userFilters,
    792                 ?object $context = null,
    793                 ?TupleKeysInterface $contextualTuples = null,
    794                 ?Consistency $consistency = null,
    795             ): FailureInterface | SuccessInterface {
+   796     6x          return $this->runCall('listUsers', $store, $model, function () use (
+   797     6x              $store,
+   798     6x              $model,
+   799     6x              $object,
+   800     6x              $relation,
+   801     6x              $userFilters,
+   802     6x              $context,
+   803     6x              $contextualTuples,
+   804     6x              $consistency,
+   805     6x          ) {
+   806     6x              $authorizationService = $this->getAuthorizationService();
    807
+   808     6x              return $authorizationService->listUsers(
+   809     6x                  store: $store,
+   810     6x                  model: $model,
+   811     6x                  object: $object,
+   812     6x                  relation: $relation,
+   813     6x                  userFilters: $userFilters,
+   814     6x                  context: $context,
+   815     6x                  contextualTuples: $contextualTuples,
+   816     6x                  consistency: $consistency,
+   817     6x              );
+   818     6x          });
    819             }
    820
    821             /**
    822              * @inheritDoc
    823              *
    824              * @throws Throwable
    825              */
    826             #[Override]
    827             public function readAssertions(
    828                 StoreInterface | string $store,
    829                 AuthorizationModelInterface | string $model,
    830             ): FailureInterface | SuccessInterface {
+   831     6x          return $this->withAssertionService(
+   832     6x              'readAssertions',
+   833     6x              $store,
+   834     6x              $model,
+   835     6x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   836     6x                  ->readAssertions(
+   837     6x                      authorizationModelId: self::getModelId($model),
+   838     6x                  ),
+   839     6x          );
    840             }
    841
    842             /**
    843              * @inheritDoc
    844              *
    845              * @throws Throwable
    846              */
    847             #[Override]
    848             public function readTuples(
    849                 StoreInterface | string $store,
    850                 ?TupleKeyInterface $tuple = null,
    851                 ?string $continuationToken = null,
    852                 ?int $pageSize = null,
    853                 ?Consistency $consistency = null,
    854             ): FailureInterface | SuccessInterface {
+   855    20x          return $this->runCall('readTuples', $store, null, function () use (
+   856    20x              $store,
+   857    20x              $tuple,
+   858    20x              $continuationToken,
+   859    20x              $pageSize,
+   860    20x              $consistency,
+   861    20x          ) {
+   862    20x              $tupleService = $this->getTupleService();
    863
+   864    20x              return $tupleService->read(
+   865    20x                  store: $store,
+   866    20x                  tupleKey: $tuple,
+   867    20x                  continuationToken: $continuationToken,
+   868    20x                  pageSize: $pageSize,
+   869    20x                  consistency: $consistency,
+   870    20x              );
+   871    20x          });
    872             }
    873
    874             /**
    875              * @inheritDoc
    876              *
    877              * @throws Throwable If request processing fails
    878              */
    879             #[Override]
    880             public function streamedListObjects(
    881                 StoreInterface | string $store,
    882                 AuthorizationModelInterface | string | null $model,
    883                 string $type,
    884                 string $relation,
    885                 string $user,
    886                 ?object $context = null,
    887                 ?TupleKeysInterface $contextualTuples = null,
    888                 ?Consistency $consistency = null,
    889             ): FailureInterface | SuccessInterface {
+   890    17x          return $this->runCall('streamedListObjects', $store, $model, function () use (
+   891    17x              $store,
+   892    17x              $model,
+   893    17x              $type,
+   894    17x              $relation,
+   895    17x              $user,
+   896    17x              $context,
+   897    17x              $contextualTuples,
+   898    17x              $consistency,
+   899    17x          ) {
+   900    17x              $authorizationService = $this->getAuthorizationService();
    901
+   902    17x              return $authorizationService->streamedListObjects(
+   903    17x                  store: $store,
+   904    17x                  model: $model,
+   905    17x                  type: $type,
+   906    17x                  relation: $relation,
+   907    17x                  user: $user,
+   908    17x                  context: $context,
+   909    17x                  contextualTuples: $contextualTuples,
+   910    17x                  consistency: $consistency,
+   911    17x              );
+   912    17x          });
    913             }
    914
    915             /**
    916              * @inheritDoc
    917              *
    918              * @throws Throwable
    919              */
    920             #[Override]
    921             public function tupleExists(
    922                 StoreInterface | string $store,
    923                 TupleKeyInterface $tuple,
    924             ): FailureInterface | SuccessInterface {
+   925    11x          return $this->runCall('tupleExists', $store, null, function () use ($store, $tuple) {
+   926    11x              $tupleService = $this->getTupleService();
    927
+   928    11x              return $tupleService->exists(
+   929    11x                  store: $store,
+   930    11x                  user: $tuple->getUser(),
+   931    11x                  relation: $tuple->getRelation(),
+   932    11x                  object: $tuple->getObject(),
+   933    11x              );
+   934    11x          });
    935             }
    936
    937             /**
    938              * @inheritDoc
    939              *
    940              * @throws Throwable
    941              */
    942             #[Override]
    943             public function writeAssertions(
    944                 StoreInterface | string $store,
    945                 AuthorizationModelInterface | string $model,
    946                 AssertionsInterface $assertions,
    947             ): FailureInterface | SuccessInterface {
+   948     5x          return $this->withAssertionService(
+   949     5x              'writeAssertions',
+   950     5x              $store,
+   951     5x              $model,
+   952     5x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   953     5x                  ->writeAssertions(
+   954     5x                      authorizationModelId: self::getModelId($model),
+   955     5x                      assertions: $assertions,
+   956     5x                  ),
+   957     5x          );
    958             }
    959
    960             /**
    961              * @inheritDoc
    962              *
    963              * @throws Throwable
    964              */
    965             #[Override]
    966             public function writeTuples(
    967                 StoreInterface | string $store,
    968                 AuthorizationModelInterface | string | null $model = null,
    969                 ?TupleKeysInterface $writes = null,
    970                 ?TupleKeysInterface $deletes = null,
    971                 bool $transactional = true,
    972                 int $maxParallelRequests = 1,
    973                 int $maxTuplesPerChunk = 100,
    974                 int $maxRetries = 0,
    975                 float $retryDelaySeconds = 1.0,
    976                 bool $stopOnFirstError = false,
    977                 ?OnDuplicateWrites $onDuplicateWrites = null,
    978                 ?OnMissingDeletes $onMissingDeletes = null,
    979             ): FailureInterface | SuccessInterface {
+   980    80x          return $this->runCall('writeTuples', $store, $model, function () use (
+   981    80x              $store,
+   982    80x              $model,
+   983    80x              $writes,
+   984    80x              $deletes,
+   985    80x              $transactional,
+   986    80x              $maxParallelRequests,
+   987    80x              $maxTuplesPerChunk,
+   988    80x              $maxRetries,
+   989    80x              $retryDelaySeconds,
+   990    80x              $stopOnFirstError,
+   991    80x              $onDuplicateWrites,
+   992    80x              $onMissingDeletes,
+   993    80x          ) {
+   994    80x              $tupleService = $this->getTupleService();
    995
+   996    80x              return $tupleService->writeBatch(
+   997    80x                  store: $store,
+   998    80x                  model: $model,
+   999    80x                  writes: $writes,
+  1000    80x                  deletes: $deletes,
+  1001    80x                  transactional: $transactional,
+  1002    80x                  maxParallelRequests: $maxParallelRequests,
+  1003    80x                  maxTuplesPerChunk: $maxTuplesPerChunk,
+  1004    80x                  maxRetries: $maxRetries,
+  1005    80x                  retryDelaySeconds: $retryDelaySeconds,
+  1006    80x                  stopOnFirstError: $stopOnFirstError,
+  1007    80x                  onDuplicateWrites: $onDuplicateWrites,
+  1008    80x                  onMissingDeletes: $onMissingDeletes,
+  1009    80x              );
+  1010    80x          });
   1011             }
   1012
   1013             /**
   1014              * Get the authorization model ID from a given authorization model.
   1015              *
   1016              * If an instance of AuthorizationModelInterface is provided, the ID will be
   1017              * retrieved from the object using the getId() method. Otherwise, the value
   1018              * will be used as the authorization model ID.
   1019              *
   1020              * @param  AuthorizationModelInterface|string $model the authorization model to get the ID from
   1021              * @return string                             the authorization model ID
   1022              */
   1023             private static function getModelId(AuthorizationModelInterface | string $model): string
   1024             {
+  1025    29x          if ($model instanceof AuthorizationModelInterface) {
+  1026     3x              return $model->getId();
   1027                 }
   1028
+  1029    26x          return $model;
   1030             }
   1031
   1032             /**
   1033              * Get the store ID from the given store.
   1034              *
   1035              * If the given store is an instance of StoreInterface, the ID will be retrieved
   1036              * from the object using the getId() method. Otherwise, the given value will be
   1037              * used as the store ID.
   1038              *
   1039              * @param  StoreInterface|string $store the store to get the ID from
   1040              * @return string                the store ID
   1041              */
   1042             private static function getStoreId(StoreInterface | string $store): string
   1043             {
+  1044    79x          if ($store instanceof StoreInterface) {
+  1045     3x              return $store->getId();
   1046                 }
   1047
+  1048    76x          return $store;
   1049             }
   1050
   1051             /**
   1052              * Check that a base URL is a plain http or https URL.
   1053              *
   1054              * The URL is valid when HttpUrl accepts it (no whitespace or control character, an http
   1055              * or https scheme and a non-empty host) and it carries no user info, query string or fragment.
   1056              *
   1057              * @param  string $url The configured base URL (for example 'https://api.fga.example/fga')
   1058              * @return bool   True when the client can use the URL as its base
   1059              */
   1060             private static function isValidUrl(#[SensitiveParameter] string $url): bool
   1061             {
+  1062   687x          $parts = HttpUrl::parse($url);
   1063
+  1064   687x          return null !== $parts
+  1065   687x              && ! isset($parts['user'])
+  1066   687x              && ! isset($parts['pass'])
+  1067   687x              && ! isset($parts['query'])
+  1068   687x              && ! isset($parts['fragment']);
   1069             }
   1070
   1071             /**
   1072              * Create authentication service, one that can renew a refused token when the strategy is client credentials.
   1073              *
   1074              * @throws LogicException If required services are not available
   1075              */
   1076             private function createAuthenticationService(): AuthenticationServiceInterface
   1077             {
+  1078   600x          $telemetryService = $this->getTelemetryService();
   1079
+  1080   600x          $service = new AuthenticationService(
+  1081   600x              $this->authentication,
+  1082   600x              $telemetryService,
+  1083   600x          );
   1084
+  1085   600x          return $this->authentication instanceof ClientCredentialAuthentication
+  1086   109x              ? new RenewingAuthenticationService($service, $this->authentication)
+  1087   600x              : $service;
   1088             }
   1089
   1090             /**
   1091              * Create authorization service.
   1092              *
   1093              * @throws LogicException If required services are not available
   1094              */
   1095             private function createAuthorizationService(): AuthorizationService
   1096             {
+  1097    88x          $httpService = $this->getHttpService();
   1098
+  1099    88x          return new AuthorizationService($httpService);
   1100             }
   1101
   1102             /**
   1103              * Create HTTP service.
   1104              *
   1105              * @throws LogicException If required services are not available
   1106              */
   1107             private function createHttpService(): HttpService
   1108             {
+  1109   576x          $eventDispatcher = $this->getEventDispatcher();
+  1110   576x          $authenticationService = $this->getAuthenticationService();
   1111
+  1112   576x          $requestManager = new RequestManager(
+  1113   576x              url: $this->url,
+  1114   576x              maxRetries: max(0, min($this->httpMaxRetries ?? 3, 15)),
+  1115   576x              authorizationHeader: null, // Authorization header will be resolved dynamically via authenticationService
+  1116   576x              httpClient: $this->httpClient(),
+  1117   576x              httpResponseFactory: $this->httpResponseFactory,
+  1118   576x              httpStreamFactory: $this->httpStreamFactory,
+  1119   576x              httpRequestFactory: $this->httpRequestFactory,
+  1120   576x              telemetry: $this->telemetry,
+  1121   576x              retryStrategy: $this->retryStrategy,
+  1122   576x              authenticationService: $authenticationService,
+  1123   576x              maxRetryAfterWait: $this->httpMaxRetryAfterWait,
+  1124   576x          );
   1125
+  1126   576x          return new HttpService(
+  1127   576x              requestManager: $requestManager,
+  1128   576x              eventDispatcher: $eventDispatcher,
+  1129   576x              maxResponseBytes: max(1, $this->httpMaxResponseBytes),
+  1130   576x          );
   1131             }
   1132
   1133             /**
   1134              * Create store repository.
   1135              *
   1136              * @throws ClientThrowable
   1137              * @throws LogicException      If required services are not available
   1138              * @throws ReflectionException
   1139              */
   1140             private function createStoreRepository(): HttpStoreRepository
   1141             {
+  1142   279x          $httpService = $this->getHttpService();
+  1143   279x          $validator = $this->getSchemaValidator();
   1144
+  1145   279x          return new HttpStoreRepository($httpService, $validator);
   1146             }
   1147
   1148             /**
   1149              * Create store service.
   1150              *
   1151              * @throws LogicException If required services are not available
   1152              */
   1153             private function createStoreService(): StoreService
   1154             {
+  1155   279x          $storeRepository = $this->getStoreRepository();
   1156
+  1157   279x          return new StoreService($storeRepository);
   1158             }
   1159
   1160             /**
   1161              * Create the telemetry service.
   1162              *
   1163              * The service dispatches operation events through the client's event dispatcher, so the
   1164              * client's telemetry listener hears them. Nothing is registered on the dispatcher you pass.
   1165              *
   1166              * @throws LogicException If required services are not available
   1167              */
   1168             private function createTelemetryService(): TelemetryServiceInterface
   1169             {
+  1170   601x          return new EventAwareTelemetryService(
+  1171   601x              $this->telemetry,
+  1172   601x              $this->getEventDispatcher(),
+  1173   601x          );
   1174             }
   1175
   1176             /**
   1177              * Create tuple repository.
   1178              *
   1179              * @throws ClientThrowable
   1180              * @throws LogicException      If required services are not available
   1181              * @throws ReflectionException
   1182              */
   1183             private function createTupleRepository(): HttpTupleRepository
   1184             {
+  1185   136x          $httpService = $this->getHttpService();
+  1186   136x          $tupleFilterService = $this->getTupleFilterService();
+  1187   136x          $validator = $this->getSchemaValidator();
   1188
+  1189   136x          return new HttpTupleRepository($httpService, $tupleFilterService, $validator);
   1190             }
   1191
   1192             /**
   1193              * Build an assertion service for the specified store.
   1194              *
   1195              * @param StoreInterface|string $store The store to build the service for
   1196              *
   1197              * @throws ClientThrowable
   1198              * @throws LogicException      If the service is not available
   1199              * @throws ReflectionException
   1200              */
   1201             private function getAssertionServiceForStore(StoreInterface | string $store): AssertionService
   1202             {
+  1203    25x          return new AssertionService(
+  1204    25x              assertionRepository: new HttpAssertionRepository(
+  1205    25x                  httpService: $this->getHttpService(),
+  1206    25x                  validator: $this->getSchemaValidator(),
+  1207    25x                  storeId: self::getStoreId($store),
+  1208    25x              ),
+  1209    25x              language: $this->language,
+  1210    25x              authorizationService: $this->getAuthorizationService(),
+  1211    25x              storeId: self::getStoreId($store),
+  1212    25x              modelRepository: $this->getModelRepositoryForStore($store),
+  1213    25x          );
   1214             }
   1215
   1216             /**
   1217              * Get the authentication service instance.
   1218              *
   1219              * @throws LogicException If required services are not available
   1220              */
   1221             private function getAuthenticationService(): AuthenticationServiceInterface
   1222             {
+  1223   602x          return $this->authenticationService ??= $this->createAuthenticationService();
   1224             }
   1225
   1226             /**
   1227              * Get the authorization service instance.
   1228              *
   1229              * @throws LogicException If the service is not available
   1230              */
   1231             private function getAuthorizationService(): AuthorizationServiceInterface
   1232             {
+  1233    88x          return $this->authorizationService ??= $this->createAuthorizationService();
   1234             }
   1235
   1236             /**
   1237              * Get the event dispatcher the client dispatches its own events through.
   1238              *
   1239              * It hands each of the client's HTTP and operation events to the client's telemetry
   1240              * listener, then to the dispatcher you passed (or a new one). The client's telemetry
   1241              * listener therefore hears this client's events only, and nothing is added to your
   1242              * dispatcher, so clients that share one dispatcher do not record each other's events.
   1243              */
   1244             private function getEventDispatcher(): EventDispatcherInterface
   1245             {
+  1246   602x          return $this->telemetryEventDispatcher ??= new TelemetryEventDispatcher(
+  1247   602x              $this->eventDispatcher ?? new EventDispatcher,
+  1248   602x              $this->getTelemetryListener(),
+  1249   602x          );
   1250             }
   1251
   1252             /**
   1253              * Get the HTTP service instance.
   1254              *
   1255              * @throws LogicException If the service is not available
   1256              */
   1257             private function getHttpService(): HttpServiceInterface
   1258             {
+  1259   581x          return $this->httpService ??= $this->createHttpService();
   1260             }
   1261
   1262             /**
   1263              * Build a model repository for the specified store.
   1264              *
   1265              * @param StoreInterface|string $store The store the repository reads and writes models in
   1266              *
   1267              * @throws ClientThrowable     If repository creation fails
   1268              * @throws LogicException      If the service is not available
   1269              * @throws ReflectionException If repository creation fails
   1270              */
   1271             private function getModelRepositoryForStore(StoreInterface | string $store): HttpModelRepository
   1272             {
+  1273    56x          return new HttpModelRepository(
+  1274    56x              httpService: $this->getHttpService(),
+  1275    56x              validator: $this->getSchemaValidator(),
+  1276    56x              storeId: self::getStoreId($store),
+  1277    56x          );
   1278             }
   1279
   1280             /**
   1281              * Build a model service for the specified store.
   1282              *
   1283              * @param StoreInterface|string $store The store to build the service for
   1284              *
   1285              * @throws ClientThrowable     If repository creation fails
   1286              * @throws LogicException      If the service is not available
   1287              * @throws ReflectionException If repository creation fails
   1288              */
   1289             private function getModelServiceForStore(StoreInterface | string $store): ModelService
   1290             {
+  1291    32x          return new ModelService(
+  1292    32x              modelRepository: $this->getModelRepositoryForStore($store),
+  1293    32x              language: $this->language,
+  1294    32x          );
   1295             }
   1296
   1297             /**
   1298              * Get the schema validator instance.
   1299              *
   1300              * @throws ClientThrowable
   1301              * @throws InvalidArgumentException
   1302              * @throws ReflectionException
   1303              */
   1304             private function getSchemaValidator(): SchemaValidatorInterface
   1305             {
+  1306   534x          if (! $this->schemaValidator instanceof SchemaValidatorInterface) {
+  1307   533x              $this->schemaValidator = AuthorizationModelSchemas::register(new SchemaValidator);
   1308                 }
   1309
+  1310   534x          return $this->schemaValidator;
   1311             }
   1312
   1313             /**
   1314              * Get the store repository instance.
   1315              *
   1316              * @throws LogicException If required services are not available
   1317              */
   1318             private function getStoreRepository(): StoreRepositoryInterface
   1319             {
+  1320   279x          return $this->storeRepository ??= $this->createStoreRepository();
   1321             }
   1322
   1323             /**
   1324              * Get the store service instance.
   1325              *
   1326              * @throws LogicException If the service is not available
   1327              */
   1328             private function getStoreService(): StoreServiceInterface
   1329             {
+  1330   279x          return $this->storeService ??= $this->createStoreService();
   1331             }
   1332
   1333             /**
   1334              * Get the telemetry listener instance.
   1335              */
   1336             private function getTelemetryListener(): TelemetryEventListenerInterface
   1337             {
+  1338   602x          return $this->telemetryListener ??= new TelemetryEventListener($this->telemetry);
   1339             }
   1340
   1341             /**
   1342              * Get the telemetry service instance.
   1343              *
   1344              * @throws LogicException If required services are not available
   1345              */
   1346             private function getTelemetryService(): TelemetryServiceInterface
   1347             {
+  1348   602x          return $this->telemetryService ??= $this->createTelemetryService();
   1349             }
   1350
   1351             /**
   1352              * Get the tuple filter service instance.
   1353              */
   1354             private function getTupleFilterService(): TupleFilterServiceInterface
   1355             {
+  1356   136x          return $this->tupleFilterService ??= new TupleFilterService;
   1357             }
   1358
   1359             /**
   1360              * Get the tuple repository instance.
   1361              *
   1362              * @throws LogicException If required services are not available
   1363              */
   1364             private function getTupleRepository(): TupleRepositoryInterface
   1365             {
+  1366   136x          return $this->tupleRepository ??= $this->createTupleRepository();
   1367             }
   1368
   1369             /**
   1370              * Get the tuple service instance, which every store shares.
   1371              *
   1372              * @throws LogicException If the service is not available
   1373              */
   1374             private function getTupleService(): TupleService
   1375             {
+  1376   136x          return $this->tupleService ??= new TupleService(
+  1377   136x              tupleRepository: $this->getTupleRepository(),
+  1378   136x              language: $this->language,
+  1379   136x          );
   1380             }
   1381
   1382             /**
   1383              * Read the PSR-18 client given to the constructor out of its SensitiveParameterValue.
   1384              *
   1385              * @throws LogicException If the held value is not a PSR-18 client
   1386              *
   1387              * @return HttpClientInterface|null The HTTP client you supplied, or null when the client discovers one
   1388              */
   1389             private function httpClient(): ?HttpClientInterface
   1390             {
+  1391   583x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
   1392             }
   1393
   1394             /**
   1395              * Mark where a call of the client begins, and run it in the client's language.
   1396              *
   1397              * It records the request the HTTP service holds as its last, without building the
   1398              * service, so getLastRequest() and getLastResponse() report null until the call sends a
   1399              * request. It then sets the Translator's default locale to the client's configured
   1400              * language, runs the callback, and restores the original default locale, so any
   1401              * translation made during the call uses the client's language.
   1402              *
   1403              * @template T
   1404              *
   1405              * @param callable(): T $callback The work of the call, run with the client's language as the default locale
   1406              *
   1407              * @throws Throwable Any exception thrown by the callback is re-thrown after cleanup
   1408              *
   1409              * @return T The result of the callback
   1410              */
   1411             private function inClientLanguage(callable $callback): mixed
   1412             {
+  1413   617x          $requestBeforeCall = $this->httpService?->getLastRequest();
+  1414   617x          $this->requestBeforeCall = null === $requestBeforeCall ? null : new SensitiveParameterValue($requestBeforeCall);
+  1415   617x          $originalLocale = Translator::getDefaultLocale();
   1416
   1417                 try {
+  1418   617x              $this->language->apply();
   1419
+  1420   617x              return $callback();
   1421                 } finally {
+  1422   617x              Translator::setDefaultLocale(locale: $originalLocale);
   1423                 }
   1424             }
   1425
   1426             /**
   1427              * Read the request the HTTP service held as its last when the most recent call began.
   1428              *
   1429              * @throws LogicException If the held value is not a PSR-7 request
   1430              *
   1431              * @return HttpRequestInterface|null The request, or null when no call has begun or none had been sent before it
   1432              */
   1433             private function requestBeforeCall(): ?HttpRequestInterface
   1434             {
+  1435    28x          return null === $this->requestBeforeCall ? null : HeldValue::request($this->requestBeforeCall);
   1436             }
   1437
   1438             /**
   1439              * Run one API call of the client as a recorded telemetry operation, in the client's language.
   1440              *
   1441              * Every API method of the client except dsl() runs through here, so this is where a call
   1442              * begins and where it is recorded as an operation: the telemetry service starts the
   1443              * operation before the work and ends it once with the call's outcome, and a streamed
   1444              * result ends its operation when the stream ends. Telemetry never changes the result. The
   1445              * call is marked and run in the client's language as inClientLanguage() describes, and may
   1446              * renew a refused client credentials token once.
   1447              *
   1448              * @param string                                          $operation The operation name (for example 'check')
   1449              * @param StoreInterface|string                           $store     The store the call targets, or '' for none
   1450              * @param AuthorizationModelInterface|string|null         $model     The model the call targets, if any
   1451              * @param callable(): (FailureInterface|SuccessInterface) $callback  The work of the call
   1452              *
   1453              * @throws Throwable Any exception thrown by the callback is re-thrown after the operation is recorded
   1454              *
   1455              * @return FailureInterface|SuccessInterface The result of the callback
   1456              */
   1457             private function runCall(
   1458                 string $operation,
   1459                 StoreInterface | string $store,
   1460                 AuthorizationModelInterface | string | null $model,
   1461                 callable $callback,
   1462             ): FailureInterface | SuccessInterface {
+  1463   601x          return $this->inClientLanguage(fn (): FailureInterface | SuccessInterface => OperationRecorder::record(
+  1464   601x              $this->getTelemetryService(...),
+  1465   601x              $this->telemetry,
+  1466   601x              $operation,
+  1467   601x              $store,
+  1468   601x              $model,
+  1469   601x              fn (): FailureInterface | SuccessInterface => $this->withTokenRenewal($callback),
+  1470   601x          ));
   1471             }
   1472
   1473             /**
   1474              * Run a call on the assertion service for a store as a recorded operation, in the client's language.
   1475              *
   1476              * The service is built for the store inside runCall(). When it cannot be built, for
   1477              * example because the store ID is empty, the call does not run and nothing is sent.
   1478              *
   1479              * @param string                                                                   $operation The operation name
   1480              * @param StoreInterface|string                                                    $store     The store, or its ID
   1481              * @param AuthorizationModelInterface|string                                       $model     The model, or its ID
   1482              * @param callable(AssertionServiceInterface): (FailureInterface|SuccessInterface) $call      The call to make on
   1483              *                                                                                            the service
   1484              *
   1485              * @throws Throwable Anything the call throws, after the language context is restored
   1486              *
   1487              * @return FailureInterface|SuccessInterface The call's result, or a Failure with the ClientThrowable that
   1488              *                                           kept the service from being built
   1489              */
   1490             private function withAssertionService(
   1491                 string $operation,
   1492                 StoreInterface | string $store,
   1493                 AuthorizationModelInterface | string $model,
   1494                 callable $call,
   1495             ): FailureInterface | SuccessInterface {
+  1496    25x          return $this->runCall(
+  1497    25x              $operation,
+  1498    25x              $store,
+  1499    25x              $model,
+  1500    25x              function () use ($store, $call): FailureInterface | SuccessInterface {
   1501                         try {
+  1502    25x                      $assertionService = $this->getAssertionServiceForStore($store);
+  1503     5x                  } catch (ClientThrowable $clientThrowable) {
+  1504     5x                      return new Failure($clientThrowable);
   1505                         }
   1506
+  1507    20x                  return $call($assertionService);
+  1508    25x              },
+  1509    25x          );
   1510             }
   1511
   1512             /**
   1513              * Run the work of a call, letting it renew a refused client credentials token once.
   1514              *
   1515              * With any other authentication, or an authentication service you supplied, the work runs as it is.
   1516              *
   1517              * @param callable(): (FailureInterface|SuccessInterface) $callback The work of the call
   1518              *
   1519              * @throws LogicException If required services are not available
   1520              *
   1521              * @return FailureInterface|SuccessInterface The result of the work
   1522              */
   1523             private function withTokenRenewal(callable $callback): FailureInterface | SuccessInterface
   1524             {
+  1525   601x          $authenticationService = $this->getAuthenticationService();
   1526
+  1527   601x          return $authenticationService instanceof RenewingAuthenticationService
+  1528   109x              ? $authenticationService->duringCall($callback)
+  1529   601x              : $callback();
   1530             }
   1531         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

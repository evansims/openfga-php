[evansims/openfga-php](../../README.md) / [src](README.md) / `Client.php`

# `src/Client.php`

**100.0%** of lines covered: 454 of 454.

[View on GitHub](https://github.com/evansims/openfga-php/blob/239b57f9a8ec87e36c3a0bf6d9c944f4c64c2e67/src/Client.php) at `239b57f`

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
    159              *                                                                    treated as 1. A streamed list of objects is
    160              *                                                                    read line by line instead, each line up to
    161              *                                                                    1 MiB.
    162              * @param float|null                           $httpMaxRetryAfterWait The most seconds one request may spend waiting
    163              *                                                                    on Retry-After or backoff before resending a
    164              *                                                                    refused response (429, or 408, 422, 502, 503
    165              *                                                                    or 504 for one that is safe to repeat), for
    166              *                                                                    example 2.0. A wait that would go past it ends
    167              *                                                                    retrying and returns the refused response's
    168              *                                                                    failure. The limit applies to each HTTP
    169              *                                                                    request on its own, a token request included,
    170              *                                                                    not to a whole SDK call. Null sets no limit
    171              *                                                                    beyond httpMaxRetries and the 30-second cap on
    172              *                                                                    each wait; 0 turns off response retries.
    173              *
    174              * @throws ConfigurationException   If the URL is empty, is not an http or https URL with a host, or it carries
    175              *                                  user info, a query, a fragment, whitespace or a control character
    176              * @throws InvalidArgumentException If message translation parameters are invalid
    177              * @throws ReflectionException      If exception location capture fails
    178              *
    179              * @see https://openfga.dev/docs/getting-started/setup-sdk-client Client configuration guide
    180              */
    181             public function __construct(
    182                 #[SensitiveParameter]
    183                 private readonly string $url,
    184                 private readonly ?AuthenticationInterface $authentication = null,
    185                 private readonly Language $language = Language::English,
    186                 private readonly ?int $httpMaxRetries = 3,
    187                 #[SensitiveParameter]
    188                 ?HttpClientInterface $httpClient = null,
    189                 private readonly ?ResponseFactoryInterface $httpResponseFactory = null,
    190                 private readonly ?StreamFactoryInterface $httpStreamFactory = null,
    191                 private readonly ?RequestFactoryInterface $httpRequestFactory = null,
    192                 private readonly ?TelemetryInterface $telemetry = null,
    193                 private readonly ?RetryStrategyInterface $retryStrategy = null,
    194                 private readonly ?EventDispatcherInterface $eventDispatcher = null,
    195                 private ?AuthenticationServiceInterface $authenticationService = null,
    196                 private ?AuthorizationServiceInterface $authorizationService = null,
    197                 private ?HttpServiceInterface $httpService = null,
    198                 private ?SchemaValidatorInterface $schemaValidator = null,
    199                 private ?StoreRepositoryInterface $storeRepository = null,
    200                 private ?StoreServiceInterface $storeService = null,
    201                 private ?TelemetryEventListenerInterface $telemetryListener = null,
    202                 private ?TelemetryServiceInterface $telemetryService = null,
    203                 private ?TupleFilterServiceInterface $tupleFilterService = null,
    204                 private ?TupleRepositoryInterface $tupleRepository = null,
    205                 private readonly int $httpMaxResponseBytes = 16_777_216,
    206                 private readonly ?float $httpMaxRetryAfterWait = null,
    207             ) {
+   208   673x          if ('' === $url) {
+   209     1x              throw ConfigurationError::InvalidUrl->exception(context: ['message' => Translator::trans(Messages::CLIENT_URL_REQUIRED)]);
    210                 }
    211
+   212   672x          if (! self::isValidUrl($url)) {
+   213    32x              throw ConfigurationError::InvalidUrl->exception(context: ['url' => HttpUrl::shown($url)]);
    214                 }
    215
+   216   640x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
    217             }
    218
    219             /**
    220              * Show the client's settings, not the objects it holds, when it is dumped.
    221              *
    222              * print_r() and var_dump() call this, also when they print an exception trace that holds the client. A dump
    223              * shows the URL, the language, httpMaxRetries, httpMaxRetryAfterWait, httpMaxResponseBytes, and the type of the
    224              * authentication, HTTP client, retry strategy, and telemetry provider you supplied, or null for one you did not.
    225              * An anonymous class shows as its fully qualified parent class or first interface followed by @anonymous, for
    226              * example OpenFGA\Observability\TelemetryInterface@anonymous. Everything else the client holds is left out,
    227              * including the PSR-17 factories, the event dispatcher, and any service or repository you passed in, so nothing
    228              * your HTTP client keeps, such as the requests it recorded, appears. httpMaxRetries, httpMaxRetryAfterWait, and
    229              * httpMaxResponseBytes are shown as given to the constructor, not as clamped for use; a null httpMaxRetries means
    230              * the default of 3 applies.
    231              * var_export(), an (array) cast, and the dump() and dd() functions of symfony/var-dumper read the object's
    232              * properties directly, and dump() adds this array on top. They see the settings, the services and
    233              * collaborators the client holds, and a SensitiveParameterValue in place of the HTTP client you supplied, so
    234              * neither that client nor the requests it kept appear. The SDK's request manager hides the HTTP client the same
    235              * way, and the SDK's authentication strategies hide their credentials; an authentication object of your own is
    236              * shown as it presents itself. serialize() of a client always throws.
    237              *
    238              * @throws LogicException If the held HTTP client is not a PSR-18 client
    239              *
    240              * @return array{
    241              *     url: string,
    242              *     language: string,
    243              *     httpMaxRetries: int|null,
    244              *     httpMaxRetryAfterWait: float|null,
    245              *     httpMaxResponseBytes: int,
    246              *     authentication: string|null,
    247              *     httpClient: string|null,
    248              *     retryStrategy: string|null,
    249              *     telemetry: string|null,
    250              * } The settings (for example 'httpMaxRetries' => 3) and collaborator types, or null for one not given
    251              */
    252             public function __debugInfo(): array
    253             {
+   254    51x          return [
+   255    51x              'url' => $this->url,
+   256    51x              'language' => $this->language->value,
+   257    51x              'httpMaxRetries' => $this->httpMaxRetries,
+   258    51x              'httpMaxRetryAfterWait' => $this->httpMaxRetryAfterWait,
+   259    51x              'httpMaxResponseBytes' => $this->httpMaxResponseBytes,
+   260    51x              'authentication' => null === $this->authentication ? null : get_debug_type($this->authentication),
+   261    51x              'httpClient' => null === $this->httpClient ? null : get_debug_type($this->httpClient()),
+   262    51x              'retryStrategy' => null === $this->retryStrategy ? null : get_debug_type($this->retryStrategy),
+   263    51x              'telemetry' => null === $this->telemetry ? null : get_debug_type($this->telemetry),
+   264    51x          ];
    265             }
    266
    267             /**
    268              * Refuse to serialize the client, whatever it holds.
    269              *
    270              * A serialized client would carry its credentials in plain text into a queue, a cache or a
    271              * session. Pass your configuration around instead, and build the client where it is used, for
    272              * example inside the queued job.
    273              *
    274              * @throws LogicException Always
    275              *
    276              * @return never Nothing is written
    277              */
    278             public function __serialize(): never
    279             {
+   280    10x          throw new LogicException(self::SERIALIZATION_ERROR);
    281             }
    282
    283             /**
    284              * Refuse to restore a client from a serialized payload, whatever the payload holds.
    285              *
    286              * @param array<mixed> $data The serialized fields, which are not read
    287              *
    288              * @throws LogicException Always
    289              *
    290              * @return never No client is restored
    291              */
    292             public function __unserialize(#[SensitiveParameter] array $data): never
    293             {
+   294     3x          throw new LogicException(self::SERIALIZATION_ERROR);
    295             }
    296
    297             /**
    298              * @inheritDoc
    299              *
    300              * @experimental Experimental in OpenFGA; may change in a minor release.
    301              */
    302             #[Override]
    303             public function authZen(): AuthZenInterface
    304             {
+   305    80x          return new AuthZen(
+   306    80x              getHttpService: $this->getHttpService(...),
+   307    80x              getSchemaValidator: $this->getSchemaValidator(...),
+   308    80x              runCall: $this->runCall(...),
+   309    80x          );
    310             }
    311
    312             /**
    313              * @inheritDoc
    314              *
    315              * @throws Throwable
    316              */
    317             #[Override]
    318             public function batchCheck(
    319                 StoreInterface | string $store,
    320                 AuthorizationModelInterface | string | null $model,
    321                 BatchCheckItemsInterface $checks,
    322                 ?Consistency $consistency = null,
    323             ): FailureInterface | SuccessInterface {
+   324    10x          return $this->runCall('batchCheck', $store, $model, function () use ($store, $model, $checks, $consistency) {
+   325    10x              $authorizationService = $this->getAuthorizationService();
    326
+   327    10x              return $authorizationService->batchCheck(
+   328    10x                  store: $store,
+   329    10x                  model: $model,
+   330    10x                  checks: $checks,
+   331    10x                  consistency: $consistency,
+   332    10x              );
+   333    10x          });
    334             }
    335
    336             /**
    337              * @inheritDoc
    338              *
    339              * @throws Throwable
    340              */
    341             #[Override]
    342             public function check(
    343                 StoreInterface | string $store,
    344                 AuthorizationModelInterface | string | null $model,
    345                 TupleKeyInterface $tuple,
    346                 ?bool $trace = null,
    347                 ?object $context = null,
    348                 ?TupleKeysInterface $contextualTuples = null,
    349                 ?Consistency $consistency = null,
    350             ): FailureInterface | SuccessInterface {
+   351    15x          return $this->runCall('check', $store, $model, function () use (
+   352    15x              $store,
+   353    15x              $model,
+   354    15x              $tuple,
+   355    15x              $trace,
+   356    15x              $context,
+   357    15x              $contextualTuples,
+   358    15x              $consistency,
+   359    15x          ) {
+   360    15x              $authorizationService = $this->getAuthorizationService();
    361
+   362    15x              return $authorizationService->check(
+   363    15x                  store: $store,
+   364    15x                  model: $model,
+   365    15x                  tupleKey: $tuple,
+   366    15x                  trace: $trace,
+   367    15x                  context: $context,
+   368    15x                  contextualTuples: $contextualTuples,
+   369    15x                  consistency: $consistency,
+   370    15x              );
+   371    15x          });
    372             }
    373
    374             /**
    375              * @inheritDoc
    376              *
    377              * @throws Throwable
    378              */
    379             #[Override]
    380             public function createAuthorizationModel(
    381                 StoreInterface | string $store,
    382                 TypeDefinitionsInterface $typeDefinitions,
    383                 ?ConditionsInterface $conditions = null,
    384                 SchemaVersion $schemaVersion = SchemaVersion::V1_1,
    385             ): FailureInterface | SuccessInterface {
+   386     5x          return $this->runCall('createAuthorizationModel', $store, null, function () use (
+   387     5x              $store,
+   388     5x              $typeDefinitions,
+   389     5x              $conditions,
+   390     5x              $schemaVersion,
+   391     5x          ) {
+   392     5x              $modelService = $this->getModelServiceForStore($store);
    393
+   394     5x              return $modelService->createModel(
+   395     5x                  typeDefinitions: $typeDefinitions,
+   396     5x                  conditions: $conditions,
+   397     5x                  schemaVersion: $schemaVersion,
+   398     5x              );
+   399     5x          });
    400             }
    401
    402             /**
    403              * @inheritDoc
    404              *
    405              * @throws Throwable
    406              */
    407             #[Override]
    408             public function createStore(
    409                 string $name,
    410             ): FailureInterface | SuccessInterface {
+   411     7x          return $this->runCall('createStore', '', null, function () use ($name) {
+   412     7x              $storeService = $this->getStoreService();
    413
+   414     7x              return $storeService->createStore(
+   415     7x                  name: $name,
+   416     7x              );
+   417     7x          });
    418             }
    419
    420             /**
    421              * @inheritDoc
    422              *
    423              * @throws Throwable
    424              */
    425             #[Override]
    426             public function deleteStore(
    427                 StoreInterface | string $store,
    428             ): FailureInterface | SuccessInterface {
+   429     5x          return $this->runCall('deleteStore', $store, null, function () use ($store) {
+   430     5x              $storeService = $this->getStoreService();
+   431     5x              $storeId = self::getStoreId($store);
    432
+   433     5x              return $storeService->deleteStore(
+   434     5x                  storeId: $storeId,
+   435     5x              );
+   436     5x          });
    437             }
    438
    439             /**
    440              * @inheritDoc
    441              *
    442              * @throws Throwable
    443              */
    444             #[Override]
    445             public function dsl(string $dsl): FailureInterface | SuccessInterface
    446             {
+   447    17x          return $this->inClientLanguage(function () use ($dsl) {
    448                     try {
+   449    17x                  $validator = $this->getSchemaValidator();
    450
+   451    17x                  return new Success(value: Transformer::fromDsl(
+   452    17x                      dsl: $dsl,
+   453    17x                      validator: $validator,
+   454    17x                  ));
+   455     6x              } catch (Throwable $throwable) {
+   456     6x                  return new Failure(error: $throwable);
    457                     }
+   458    17x          });
    459             }
    460
    461             /**
    462              * @inheritDoc
    463              *
    464              * @throws Throwable
    465              */
    466             #[Override]
    467             public function executeAssertions(
    468                 StoreInterface | string $store,
    469                 AuthorizationModelInterface | string $model,
    470                 ?AssertionsInterface $assertions = null,
    471             ): FailureInterface | SuccessInterface {
+   472    10x          return $this->withAssertionService(
+   473    10x              'executeAssertions',
+   474    10x              $store,
+   475    10x              $model,
+   476    10x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   477    10x                  ->executeAssertions(
+   478    10x                      authorizationModelId: self::getModelId($model),
+   479    10x                      assertions: $assertions,
+   480    10x                  ),
+   481    10x          );
    482             }
    483
    484             /**
    485              * @inheritDoc
    486              *
    487              * @throws Throwable
    488              */
    489             #[Override]
    490             public function expand(
    491                 StoreInterface | string $store,
    492                 TupleKeyInterface $tuple,
    493                 AuthorizationModelInterface | string | null $model = null,
    494                 ?TupleKeysInterface $contextualTuples = null,
    495                 ?Consistency $consistency = null,
    496             ): FailureInterface | SuccessInterface {
+   497     5x          return $this->runCall('expand', $store, $model, function () use (
+   498     5x              $store,
+   499     5x              $tuple,
+   500     5x              $model,
+   501     5x              $contextualTuples,
+   502     5x              $consistency,
+   503     5x          ) {
+   504     5x              $authorizationService = $this->getAuthorizationService();
    505
+   506     5x              return $authorizationService->expand(
+   507     5x                  store: $store,
+   508     5x                  tupleKey: $tuple,
+   509     5x                  model: $model,
+   510     5x                  contextualTuples: $contextualTuples,
+   511     5x                  consistency: $consistency,
+   512     5x              );
+   513     5x          });
    514             }
    515
    516             /**
    517              * @inheritDoc
    518              *
    519              * @throws Throwable
    520              */
    521             #[Override]
    522             public function getAssertionStatistics(
    523                 StoreInterface | string $store,
    524                 AuthorizationModelInterface | string $model,
    525             ): FailureInterface | SuccessInterface {
+   526     4x          return $this->withAssertionService(
+   527     4x              'getAssertionStatistics',
+   528     4x              $store,
+   529     4x              $model,
+   530     4x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   531     4x                  ->getAssertionStatistics(
+   532     4x                      store: $store,
+   533     4x                      authorizationModelId: self::getModelId($model),
+   534     4x                  ),
+   535     4x          );
    536             }
    537
    538             /**
    539              * @inheritDoc
    540              *
    541              * @throws Throwable
    542              */
    543             #[Override]
    544             public function getAuthorizationModel(
    545                 StoreInterface | string $store,
    546                 AuthorizationModelInterface | string $model,
    547             ): FailureInterface | SuccessInterface {
+   548     9x          return $this->runCall('getAuthorizationModel', $store, $model, function () use ($store, $model) {
+   549     9x              $modelService = $this->getModelServiceForStore($store);
+   550     9x              $modelId = self::getModelId($model);
    551
+   552     9x              return $modelService->findModel(
+   553     9x                  modelId: $modelId,
+   554     9x              );
+   555     9x          });
    556             }
    557
    558             /**
    559              * Get the configured language for i18n translations.
    560              *
    561              * @return string The configured language code
    562              */
    563             public function getLanguage(): string
    564             {
+   565     3x          return $this->language->locale();
    566             }
    567
    568             /**
    569              * Get the configured language enum for type-safe access.
    570              *
    571              * Returns the Language enum representing the currently configured
    572              * language, providing access to language metadata and type-safe operations.
    573              *
    574              * @return Language The configured language enum
    575              */
    576             public function getLanguageEnum(): Language
    577             {
+   578     1x          return $this->language;
    579             }
    580
    581             /**
    582              * @inheritDoc
    583              *
    584              * @throws LogicException If HTTP service is not available
    585              */
    586             #[Override]
    587             public function getLastRequest(): ?HttpRequestInterface
    588             {
+   589    28x          $request = $this->getHttpService()->getLastRequest();
    590
+   591    28x          return $request === $this->requestBeforeCall() ? null : $request;
    592             }
    593
    594             /**
    595              * @inheritDoc
    596              *
    597              * @throws LogicException If HTTP service is not available
    598              */
    599             #[Override]
    600             public function getLastResponse(): ?HttpResponseInterface
    601             {
+   602    17x          if (null === $this->getLastRequest()) {
+   603     6x              return null;
    604                 }
    605
+   606    13x          return $this->getHttpService()->getLastResponse();
    607             }
    608
    609             /**
    610              * @inheritDoc
    611              *
    612              * @throws Throwable
    613              */
    614             #[Override]
    615             public function getStore(
    616                 StoreInterface | string $store,
    617             ): FailureInterface | SuccessInterface {
+   618    18x          return $this->runCall('getStore', $store, null, function () use ($store) {
+   619    18x              $storeService = $this->getStoreService();
+   620    18x              $storeId = self::getStoreId($store);
    621
+   622    18x              return $storeService->findStore(
+   623    18x                  storeId: $storeId,
+   624    18x              );
+   625    18x          });
    626             }
    627
    628             /**
    629              * @inheritDoc
    630              *
    631              * @throws Throwable
    632              */
    633             #[Override]
    634             public function getTupleStatistics(
    635                 StoreInterface | string $store,
    636                 ?int $maxItems = null,
    637             ): FailureInterface | SuccessInterface {
+   638     9x          return $this->runCall('getTupleStatistics', $store, null, function () use ($store, $maxItems) {
+   639     9x              $tupleService = $this->getTupleService();
    640
+   641     9x              return $tupleService->getStatistics(
+   642     9x                  store: $store,
+   643     9x                  maxItems: $maxItems,
+   644     9x              );
+   645     9x          });
    646             }
    647
    648             /**
    649              * @inheritDoc
    650              *
    651              * @throws Throwable
    652              */
    653             #[Override]
    654             public function listAuthorizationModels(
    655                 StoreInterface | string $store,
    656                 ?string $continuationToken = null,
    657                 ?int $pageSize = null,
    658             ): FailureInterface | SuccessInterface {
+   659    19x          return $this->runCall('listAuthorizationModels', $store, null, function () use (
+   660    19x              $store,
+   661    19x              $continuationToken,
+   662    19x              $pageSize,
+   663    19x          ) {
+   664    19x              if (null !== $pageSize && 0 >= $pageSize) {
+   665     2x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_PAGE_SIZE_INVALID, ['className' => 'Client::listAuthorizationModels'])]);
    666                     }
    667
+   668    18x              $modelService = $this->getModelServiceForStore($store);
    669
+   670    18x              return $modelService->listAllModels(
+   671    18x                  continuationToken: $continuationToken,
+   672    18x                  pageSize: $pageSize,
+   673    18x              );
+   674    19x          });
    675             }
    676
    677             /**
    678              * @inheritDoc
    679              *
    680              * @throws Throwable
    681              */
    682             #[Override]
    683             public function listObjects(
    684                 StoreInterface | string $store,
    685                 AuthorizationModelInterface | string | null $model,
    686                 string $type,
    687                 string $relation,
    688                 string $user,
    689                 ?object $context = null,
    690                 ?TupleKeysInterface $contextualTuples = null,
    691                 ?Consistency $consistency = null,
    692             ): FailureInterface | SuccessInterface {
+   693     5x          return $this->runCall('listObjects', $store, $model, function () use (
+   694     5x              $store,
+   695     5x              $model,
+   696     5x              $type,
+   697     5x              $relation,
+   698     5x              $user,
+   699     5x              $context,
+   700     5x              $contextualTuples,
+   701     5x              $consistency,
+   702     5x          ) {
+   703     5x              $authorizationService = $this->getAuthorizationService();
    704
+   705     5x              return $authorizationService->listObjects(
+   706     5x                  store: $store,
+   707     5x                  model: $model,
+   708     5x                  type: $type,
+   709     5x                  relation: $relation,
+   710     5x                  user: $user,
+   711     5x                  context: $context,
+   712     5x                  contextualTuples: $contextualTuples,
+   713     5x                  consistency: $consistency,
+   714     5x              );
+   715     5x          });
    716             }
    717
    718             /**
    719              * @inheritDoc
    720              *
    721              * @throws Throwable
    722              */
    723             #[Override]
    724             public function listStores(
    725                 ?string $continuationToken = null,
    726                 ?int $pageSize = null,
    727                 ?string $name = null,
    728             ): FailureInterface | SuccessInterface {
+   729   244x          return $this->runCall('listStores', '', null, function () use ($continuationToken, $pageSize, $name) {
+   730   244x              $storeService = $this->getStoreService();
    731
    732                     // Always use the pagination-aware method that returns ListStoresResponse
+   733   244x              return $storeService->listStores(
+   734   244x                  continuationToken: $continuationToken,
+   735   244x                  pageSize: $pageSize,
+   736   244x                  name: $name,
+   737   244x              );
+   738   244x          });
    739             }
    740
    741             /**
    742              * @inheritDoc
    743              *
    744              * @throws Throwable
    745              */
    746             #[Override]
    747             public function listTupleChanges(
    748                 StoreInterface | string $store,
    749                 ?string $continuationToken = null,
    750                 ?int $pageSize = null,
    751                 ?string $type = null,
    752                 ?DateTimeImmutable $startTime = null,
    753             ): FailureInterface | SuccessInterface {
+   754    16x          return $this->runCall('listTupleChanges', $store, null, function () use (
+   755    16x              $store,
+   756    16x              $continuationToken,
+   757    16x              $pageSize,
+   758    16x              $type,
+   759    16x              $startTime,
+   760    16x          ) {
+   761    16x              $tupleService = $this->getTupleService();
    762
+   763    16x              return $tupleService->listChanges(
+   764    16x                  store: $store,
+   765    16x                  type: $type,
+   766    16x                  startTime: $startTime,
+   767    16x                  continuationToken: $continuationToken,
+   768    16x                  pageSize: $pageSize,
+   769    16x              );
+   770    16x          });
    771             }
    772
    773             /**
    774              * @inheritDoc
    775              *
    776              * @throws Throwable
    777              */
    778             #[Override]
    779             public function listUsers(
    780                 StoreInterface | string $store,
    781                 AuthorizationModelInterface | string | null $model,
    782                 string $object,
    783                 string $relation,
    784                 UserTypeFiltersInterface $userFilters,
    785                 ?object $context = null,
    786                 ?TupleKeysInterface $contextualTuples = null,
    787                 ?Consistency $consistency = null,
    788             ): FailureInterface | SuccessInterface {
+   789     6x          return $this->runCall('listUsers', $store, $model, function () use (
+   790     6x              $store,
+   791     6x              $model,
+   792     6x              $object,
+   793     6x              $relation,
+   794     6x              $userFilters,
+   795     6x              $context,
+   796     6x              $contextualTuples,
+   797     6x              $consistency,
+   798     6x          ) {
+   799     6x              $authorizationService = $this->getAuthorizationService();
    800
+   801     6x              return $authorizationService->listUsers(
+   802     6x                  store: $store,
+   803     6x                  model: $model,
+   804     6x                  object: $object,
+   805     6x                  relation: $relation,
+   806     6x                  userFilters: $userFilters,
+   807     6x                  context: $context,
+   808     6x                  contextualTuples: $contextualTuples,
+   809     6x                  consistency: $consistency,
+   810     6x              );
+   811     6x          });
    812             }
    813
    814             /**
    815              * @inheritDoc
    816              *
    817              * @throws Throwable
    818              */
    819             #[Override]
    820             public function readAssertions(
    821                 StoreInterface | string $store,
    822                 AuthorizationModelInterface | string $model,
    823             ): FailureInterface | SuccessInterface {
+   824     6x          return $this->withAssertionService(
+   825     6x              'readAssertions',
+   826     6x              $store,
+   827     6x              $model,
+   828     6x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   829     6x                  ->readAssertions(
+   830     6x                      authorizationModelId: self::getModelId($model),
+   831     6x                  ),
+   832     6x          );
    833             }
    834
    835             /**
    836              * @inheritDoc
    837              *
    838              * @throws Throwable
    839              */
    840             #[Override]
    841             public function readTuples(
    842                 StoreInterface | string $store,
    843                 ?TupleKeyInterface $tuple = null,
    844                 ?string $continuationToken = null,
    845                 ?int $pageSize = null,
    846                 ?Consistency $consistency = null,
    847             ): FailureInterface | SuccessInterface {
+   848    19x          return $this->runCall('readTuples', $store, null, function () use (
+   849    19x              $store,
+   850    19x              $tuple,
+   851    19x              $continuationToken,
+   852    19x              $pageSize,
+   853    19x              $consistency,
+   854    19x          ) {
+   855    19x              $tupleService = $this->getTupleService();
    856
+   857    19x              return $tupleService->read(
+   858    19x                  store: $store,
+   859    19x                  tupleKey: $tuple,
+   860    19x                  continuationToken: $continuationToken,
+   861    19x                  pageSize: $pageSize,
+   862    19x                  consistency: $consistency,
+   863    19x              );
+   864    19x          });
    865             }
    866
    867             /**
    868              * @inheritDoc
    869              *
    870              * @throws Throwable If request processing fails
    871              */
    872             #[Override]
    873             public function streamedListObjects(
    874                 StoreInterface | string $store,
    875                 AuthorizationModelInterface | string | null $model,
    876                 string $type,
    877                 string $relation,
    878                 string $user,
    879                 ?object $context = null,
    880                 ?TupleKeysInterface $contextualTuples = null,
    881                 ?Consistency $consistency = null,
    882             ): FailureInterface | SuccessInterface {
+   883    17x          return $this->runCall('streamedListObjects', $store, $model, function () use (
+   884    17x              $store,
+   885    17x              $model,
+   886    17x              $type,
+   887    17x              $relation,
+   888    17x              $user,
+   889    17x              $context,
+   890    17x              $contextualTuples,
+   891    17x              $consistency,
+   892    17x          ) {
+   893    17x              $authorizationService = $this->getAuthorizationService();
    894
+   895    17x              return $authorizationService->streamedListObjects(
+   896    17x                  store: $store,
+   897    17x                  model: $model,
+   898    17x                  type: $type,
+   899    17x                  relation: $relation,
+   900    17x                  user: $user,
+   901    17x                  context: $context,
+   902    17x                  contextualTuples: $contextualTuples,
+   903    17x                  consistency: $consistency,
+   904    17x              );
+   905    17x          });
    906             }
    907
    908             /**
    909              * @inheritDoc
    910              *
    911              * @throws Throwable
    912              */
    913             #[Override]
    914             public function tupleExists(
    915                 StoreInterface | string $store,
    916                 TupleKeyInterface $tuple,
    917             ): FailureInterface | SuccessInterface {
+   918    11x          return $this->runCall('tupleExists', $store, null, function () use ($store, $tuple) {
+   919    11x              $tupleService = $this->getTupleService();
    920
+   921    11x              return $tupleService->exists(
+   922    11x                  store: $store,
+   923    11x                  user: $tuple->getUser(),
+   924    11x                  relation: $tuple->getRelation(),
+   925    11x                  object: $tuple->getObject(),
+   926    11x              );
+   927    11x          });
    928             }
    929
    930             /**
    931              * @inheritDoc
    932              *
    933              * @throws Throwable
    934              */
    935             #[Override]
    936             public function writeAssertions(
    937                 StoreInterface | string $store,
    938                 AuthorizationModelInterface | string $model,
    939                 AssertionsInterface $assertions,
    940             ): FailureInterface | SuccessInterface {
+   941     5x          return $this->withAssertionService(
+   942     5x              'writeAssertions',
+   943     5x              $store,
+   944     5x              $model,
+   945     5x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   946     5x                  ->writeAssertions(
+   947     5x                      authorizationModelId: self::getModelId($model),
+   948     5x                      assertions: $assertions,
+   949     5x                  ),
+   950     5x          );
    951             }
    952
    953             /**
    954              * @inheritDoc
    955              *
    956              * @throws Throwable
    957              */
    958             #[Override]
    959             public function writeTuples(
    960                 StoreInterface | string $store,
    961                 AuthorizationModelInterface | string | null $model = null,
    962                 ?TupleKeysInterface $writes = null,
    963                 ?TupleKeysInterface $deletes = null,
    964                 bool $transactional = true,
    965                 int $maxParallelRequests = 1,
    966                 int $maxTuplesPerChunk = 100,
    967                 int $maxRetries = 0,
    968                 float $retryDelaySeconds = 1.0,
    969                 bool $stopOnFirstError = false,
    970                 ?OnDuplicateWrites $onDuplicateWrites = null,
    971                 ?OnMissingDeletes $onMissingDeletes = null,
    972             ): FailureInterface | SuccessInterface {
+   973    79x          return $this->runCall('writeTuples', $store, $model, function () use (
+   974    79x              $store,
+   975    79x              $model,
+   976    79x              $writes,
+   977    79x              $deletes,
+   978    79x              $transactional,
+   979    79x              $maxParallelRequests,
+   980    79x              $maxTuplesPerChunk,
+   981    79x              $maxRetries,
+   982    79x              $retryDelaySeconds,
+   983    79x              $stopOnFirstError,
+   984    79x              $onDuplicateWrites,
+   985    79x              $onMissingDeletes,
+   986    79x          ) {
+   987    79x              $tupleService = $this->getTupleService();
    988
+   989    79x              return $tupleService->writeBatch(
+   990    79x                  store: $store,
+   991    79x                  model: $model,
+   992    79x                  writes: $writes,
+   993    79x                  deletes: $deletes,
+   994    79x                  transactional: $transactional,
+   995    79x                  maxParallelRequests: $maxParallelRequests,
+   996    79x                  maxTuplesPerChunk: $maxTuplesPerChunk,
+   997    79x                  maxRetries: $maxRetries,
+   998    79x                  retryDelaySeconds: $retryDelaySeconds,
+   999    79x                  stopOnFirstError: $stopOnFirstError,
+  1000    79x                  onDuplicateWrites: $onDuplicateWrites,
+  1001    79x                  onMissingDeletes: $onMissingDeletes,
+  1002    79x              );
+  1003    79x          });
   1004             }
   1005
   1006             /**
   1007              * Get the authorization model ID from a given authorization model.
   1008              *
   1009              * If an instance of AuthorizationModelInterface is provided, the ID will be
   1010              * retrieved from the object using the getId() method. Otherwise, the value
   1011              * will be used as the authorization model ID.
   1012              *
   1013              * @param  AuthorizationModelInterface|string $model the authorization model to get the ID from
   1014              * @return string                             the authorization model ID
   1015              */
   1016             private static function getModelId(AuthorizationModelInterface | string $model): string
   1017             {
+  1018    29x          if ($model instanceof AuthorizationModelInterface) {
+  1019     3x              return $model->getId();
   1020                 }
   1021
+  1022    26x          return $model;
   1023             }
   1024
   1025             /**
   1026              * Get the store ID from the given store.
   1027              *
   1028              * If the given store is an instance of StoreInterface, the ID will be retrieved
   1029              * from the object using the getId() method. Otherwise, the given value will be
   1030              * used as the store ID.
   1031              *
   1032              * @param  StoreInterface|string $store the store to get the ID from
   1033              * @return string                the store ID
   1034              */
   1035             private static function getStoreId(StoreInterface | string $store): string
   1036             {
+  1037    79x          if ($store instanceof StoreInterface) {
+  1038     3x              return $store->getId();
   1039                 }
   1040
+  1041    76x          return $store;
   1042             }
   1043
   1044             /**
   1045              * Check that a base URL is a plain http or https URL.
   1046              *
   1047              * The URL is valid when HttpUrl accepts it (no whitespace or control character, an http
   1048              * or https scheme and a non-empty host) and it carries no user info, query string or fragment.
   1049              *
   1050              * @param  string $url The configured base URL (for example 'https://api.fga.example/fga')
   1051              * @return bool   True when the client can use the URL as its base
   1052              */
   1053             private static function isValidUrl(#[SensitiveParameter] string $url): bool
   1054             {
+  1055   672x          $parts = HttpUrl::parse($url);
   1056
+  1057   672x          return null !== $parts
+  1058   672x              && ! isset($parts['user'])
+  1059   672x              && ! isset($parts['pass'])
+  1060   672x              && ! isset($parts['query'])
+  1061   672x              && ! isset($parts['fragment']);
   1062             }
   1063
   1064             /**
   1065              * Create authentication service, one that can renew a refused token when the strategy is client credentials.
   1066              *
   1067              * @throws LogicException If required services are not available
   1068              */
   1069             private function createAuthenticationService(): AuthenticationServiceInterface
   1070             {
+  1071   585x          $telemetryService = $this->getTelemetryService();
   1072
+  1073   585x          $service = new AuthenticationService(
+  1074   585x              $this->authentication,
+  1075   585x              $telemetryService,
+  1076   585x          );
   1077
+  1078   585x          return $this->authentication instanceof ClientCredentialAuthentication
+  1079   105x              ? new RenewingAuthenticationService($service, $this->authentication)
+  1080   585x              : $service;
   1081             }
   1082
   1083             /**
   1084              * Create authorization service.
   1085              *
   1086              * @throws LogicException If required services are not available
   1087              */
   1088             private function createAuthorizationService(): AuthorizationService
   1089             {
+  1090    82x          $httpService = $this->getHttpService();
   1091
+  1092    82x          return new AuthorizationService($httpService);
   1093             }
   1094
   1095             /**
   1096              * Create HTTP service.
   1097              *
   1098              * @throws LogicException If required services are not available
   1099              */
   1100             private function createHttpService(): HttpService
   1101             {
+  1102   561x          $eventDispatcher = $this->getEventDispatcher();
+  1103   561x          $authenticationService = $this->getAuthenticationService();
   1104
+  1105   561x          $requestManager = new RequestManager(
+  1106   561x              url: $this->url,
+  1107   561x              maxRetries: max(0, min($this->httpMaxRetries ?? 3, 15)),
+  1108   561x              authorizationHeader: null, // Authorization header will be resolved dynamically via authenticationService
+  1109   561x              httpClient: $this->httpClient(),
+  1110   561x              httpResponseFactory: $this->httpResponseFactory,
+  1111   561x              httpStreamFactory: $this->httpStreamFactory,
+  1112   561x              httpRequestFactory: $this->httpRequestFactory,
+  1113   561x              telemetry: $this->telemetry,
+  1114   561x              retryStrategy: $this->retryStrategy,
+  1115   561x              authenticationService: $authenticationService,
+  1116   561x              maxRetryAfterWait: $this->httpMaxRetryAfterWait,
+  1117   561x          );
   1118
+  1119   561x          return new HttpService(
+  1120   561x              requestManager: $requestManager,
+  1121   561x              eventDispatcher: $eventDispatcher,
+  1122   561x              maxResponseBytes: max(1, $this->httpMaxResponseBytes),
+  1123   561x          );
   1124             }
   1125
   1126             /**
   1127              * Create store repository.
   1128              *
   1129              * @throws ClientThrowable
   1130              * @throws LogicException      If required services are not available
   1131              * @throws ReflectionException
   1132              */
   1133             private function createStoreRepository(): HttpStoreRepository
   1134             {
+  1135   272x          $httpService = $this->getHttpService();
+  1136   272x          $validator = $this->getSchemaValidator();
   1137
+  1138   272x          return new HttpStoreRepository($httpService, $validator);
   1139             }
   1140
   1141             /**
   1142              * Create store service.
   1143              *
   1144              * @throws LogicException If required services are not available
   1145              */
   1146             private function createStoreService(): StoreService
   1147             {
+  1148   272x          $storeRepository = $this->getStoreRepository();
   1149
+  1150   272x          return new StoreService($storeRepository);
   1151             }
   1152
   1153             /**
   1154              * Create the telemetry service.
   1155              *
   1156              * The service dispatches operation events through the client's event dispatcher, so the
   1157              * client's telemetry listener hears them. Nothing is registered on the dispatcher you pass.
   1158              *
   1159              * @throws LogicException If required services are not available
   1160              */
   1161             private function createTelemetryService(): TelemetryServiceInterface
   1162             {
+  1163   586x          return new EventAwareTelemetryService(
+  1164   586x              $this->telemetry,
+  1165   586x              $this->getEventDispatcher(),
+  1166   586x          );
   1167             }
   1168
   1169             /**
   1170              * Create tuple repository.
   1171              *
   1172              * @throws ClientThrowable
   1173              * @throws LogicException      If required services are not available
   1174              * @throws ReflectionException
   1175              */
   1176             private function createTupleRepository(): HttpTupleRepository
   1177             {
+  1178   134x          $httpService = $this->getHttpService();
+  1179   134x          $tupleFilterService = $this->getTupleFilterService();
+  1180   134x          $validator = $this->getSchemaValidator();
   1181
+  1182   134x          return new HttpTupleRepository($httpService, $tupleFilterService, $validator);
   1183             }
   1184
   1185             /**
   1186              * Build an assertion service for the specified store.
   1187              *
   1188              * @param StoreInterface|string $store The store to build the service for
   1189              *
   1190              * @throws ClientThrowable
   1191              * @throws LogicException      If the service is not available
   1192              * @throws ReflectionException
   1193              */
   1194             private function getAssertionServiceForStore(StoreInterface | string $store): AssertionService
   1195             {
+  1196    25x          return new AssertionService(
+  1197    25x              assertionRepository: new HttpAssertionRepository(
+  1198    25x                  httpService: $this->getHttpService(),
+  1199    25x                  validator: $this->getSchemaValidator(),
+  1200    25x                  storeId: self::getStoreId($store),
+  1201    25x              ),
+  1202    25x              language: $this->language,
+  1203    25x              authorizationService: $this->getAuthorizationService(),
+  1204    25x              storeId: self::getStoreId($store),
+  1205    25x              modelRepository: $this->getModelRepositoryForStore($store),
+  1206    25x          );
   1207             }
   1208
   1209             /**
   1210              * Get the authentication service instance.
   1211              *
   1212              * @throws LogicException If required services are not available
   1213              */
   1214             private function getAuthenticationService(): AuthenticationServiceInterface
   1215             {
+  1216   587x          return $this->authenticationService ??= $this->createAuthenticationService();
   1217             }
   1218
   1219             /**
   1220              * Get the authorization service instance.
   1221              *
   1222              * @throws LogicException If the service is not available
   1223              */
   1224             private function getAuthorizationService(): AuthorizationServiceInterface
   1225             {
+  1226    82x          return $this->authorizationService ??= $this->createAuthorizationService();
   1227             }
   1228
   1229             /**
   1230              * Get the event dispatcher the client dispatches its own events through.
   1231              *
   1232              * It hands each of the client's HTTP and operation events to the client's telemetry
   1233              * listener, then to the dispatcher you passed (or a new one). The client's telemetry
   1234              * listener therefore hears this client's events only, and nothing is added to your
   1235              * dispatcher, so clients that share one dispatcher do not record each other's events.
   1236              */
   1237             private function getEventDispatcher(): EventDispatcherInterface
   1238             {
+  1239   587x          return $this->telemetryEventDispatcher ??= new TelemetryEventDispatcher(
+  1240   587x              $this->eventDispatcher ?? new EventDispatcher,
+  1241   587x              $this->getTelemetryListener(),
+  1242   587x          );
   1243             }
   1244
   1245             /**
   1246              * Get the HTTP service instance.
   1247              *
   1248              * @throws LogicException If the service is not available
   1249              */
   1250             private function getHttpService(): HttpServiceInterface
   1251             {
+  1252   566x          return $this->httpService ??= $this->createHttpService();
   1253             }
   1254
   1255             /**
   1256              * Build a model repository for the specified store.
   1257              *
   1258              * @param StoreInterface|string $store The store the repository reads and writes models in
   1259              *
   1260              * @throws ClientThrowable     If repository creation fails
   1261              * @throws LogicException      If the service is not available
   1262              * @throws ReflectionException If repository creation fails
   1263              */
   1264             private function getModelRepositoryForStore(StoreInterface | string $store): HttpModelRepository
   1265             {
+  1266    56x          return new HttpModelRepository(
+  1267    56x              httpService: $this->getHttpService(),
+  1268    56x              validator: $this->getSchemaValidator(),
+  1269    56x              storeId: self::getStoreId($store),
+  1270    56x          );
   1271             }
   1272
   1273             /**
   1274              * Build a model service for the specified store.
   1275              *
   1276              * @param StoreInterface|string $store The store to build the service for
   1277              *
   1278              * @throws ClientThrowable     If repository creation fails
   1279              * @throws LogicException      If the service is not available
   1280              * @throws ReflectionException If repository creation fails
   1281              */
   1282             private function getModelServiceForStore(StoreInterface | string $store): ModelService
   1283             {
+  1284    32x          return new ModelService(
+  1285    32x              modelRepository: $this->getModelRepositoryForStore($store),
+  1286    32x              language: $this->language,
+  1287    32x          );
   1288             }
   1289
   1290             /**
   1291              * Get the schema validator instance.
   1292              *
   1293              * @throws ClientThrowable
   1294              * @throws InvalidArgumentException
   1295              * @throws ReflectionException
   1296              */
   1297             private function getSchemaValidator(): SchemaValidatorInterface
   1298             {
+  1299   525x          if (! $this->schemaValidator instanceof SchemaValidatorInterface) {
+  1300   524x              $this->schemaValidator = AuthorizationModelSchemas::register(new SchemaValidator);
   1301                 }
   1302
+  1303   525x          return $this->schemaValidator;
   1304             }
   1305
   1306             /**
   1307              * Get the store repository instance.
   1308              *
   1309              * @throws LogicException If required services are not available
   1310              */
   1311             private function getStoreRepository(): StoreRepositoryInterface
   1312             {
+  1313   272x          return $this->storeRepository ??= $this->createStoreRepository();
   1314             }
   1315
   1316             /**
   1317              * Get the store service instance.
   1318              *
   1319              * @throws LogicException If the service is not available
   1320              */
   1321             private function getStoreService(): StoreServiceInterface
   1322             {
+  1323   272x          return $this->storeService ??= $this->createStoreService();
   1324             }
   1325
   1326             /**
   1327              * Get the telemetry listener instance.
   1328              */
   1329             private function getTelemetryListener(): TelemetryEventListenerInterface
   1330             {
+  1331   587x          return $this->telemetryListener ??= new TelemetryEventListener($this->telemetry);
   1332             }
   1333
   1334             /**
   1335              * Get the telemetry service instance.
   1336              *
   1337              * @throws LogicException If required services are not available
   1338              */
   1339             private function getTelemetryService(): TelemetryServiceInterface
   1340             {
+  1341   587x          return $this->telemetryService ??= $this->createTelemetryService();
   1342             }
   1343
   1344             /**
   1345              * Get the tuple filter service instance.
   1346              */
   1347             private function getTupleFilterService(): TupleFilterServiceInterface
   1348             {
+  1349   134x          return $this->tupleFilterService ??= new TupleFilterService;
   1350             }
   1351
   1352             /**
   1353              * Get the tuple repository instance.
   1354              *
   1355              * @throws LogicException If required services are not available
   1356              */
   1357             private function getTupleRepository(): TupleRepositoryInterface
   1358             {
+  1359   134x          return $this->tupleRepository ??= $this->createTupleRepository();
   1360             }
   1361
   1362             /**
   1363              * Get the tuple service instance, which every store shares.
   1364              *
   1365              * @throws LogicException If the service is not available
   1366              */
   1367             private function getTupleService(): TupleService
   1368             {
+  1369   134x          return $this->tupleService ??= new TupleService(
+  1370   134x              tupleRepository: $this->getTupleRepository(),
+  1371   134x              language: $this->language,
+  1372   134x          );
   1373             }
   1374
   1375             /**
   1376              * Read the PSR-18 client given to the constructor out of its SensitiveParameterValue.
   1377              *
   1378              * @throws LogicException If the held value is not a PSR-18 client
   1379              *
   1380              * @return HttpClientInterface|null The HTTP client you supplied, or null when the client discovers one
   1381              */
   1382             private function httpClient(): ?HttpClientInterface
   1383             {
+  1384   568x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
   1385             }
   1386
   1387             /**
   1388              * Mark where a call of the client begins, and run it in the client's language.
   1389              *
   1390              * It records the request the HTTP service holds as its last, without building the
   1391              * service, so getLastRequest() and getLastResponse() report null until the call sends a
   1392              * request. It then sets the Translator's default locale to the client's configured
   1393              * language, runs the callback, and restores the original default locale, so any
   1394              * translation made during the call uses the client's language.
   1395              *
   1396              * @template T
   1397              *
   1398              * @param callable(): T $callback The work of the call, run with the client's language as the default locale
   1399              *
   1400              * @throws Throwable Any exception thrown by the callback is re-thrown after cleanup
   1401              *
   1402              * @return T The result of the callback
   1403              */
   1404             private function inClientLanguage(callable $callback): mixed
   1405             {
+  1406   602x          $requestBeforeCall = $this->httpService?->getLastRequest();
+  1407   602x          $this->requestBeforeCall = null === $requestBeforeCall ? null : new SensitiveParameterValue($requestBeforeCall);
+  1408   602x          $originalLocale = Translator::getDefaultLocale();
   1409
   1410                 try {
+  1411   602x              $this->language->apply();
   1412
+  1413   602x              return $callback();
   1414                 } finally {
+  1415   602x              Translator::setDefaultLocale(locale: $originalLocale);
   1416                 }
   1417             }
   1418
   1419             /**
   1420              * Read the request the HTTP service held as its last when the most recent call began.
   1421              *
   1422              * @throws LogicException If the held value is not a PSR-7 request
   1423              *
   1424              * @return HttpRequestInterface|null The request, or null when no call has begun or none had been sent before it
   1425              */
   1426             private function requestBeforeCall(): ?HttpRequestInterface
   1427             {
+  1428    28x          return null === $this->requestBeforeCall ? null : HeldValue::request($this->requestBeforeCall);
   1429             }
   1430
   1431             /**
   1432              * Run one API call of the client as a recorded telemetry operation, in the client's language.
   1433              *
   1434              * Every API method of the client except dsl() runs through here, so this is where a call
   1435              * begins and where it is recorded as an operation: the telemetry service starts the
   1436              * operation before the work and ends it once with the call's outcome, and a streamed
   1437              * result ends its operation when the stream ends. Telemetry never changes the result. The
   1438              * call is marked and run in the client's language as inClientLanguage() describes, and may
   1439              * renew a refused client credentials token once.
   1440              *
   1441              * @param string                                          $operation The operation name (for example 'check')
   1442              * @param StoreInterface|string                           $store     The store the call targets, or '' for none
   1443              * @param AuthorizationModelInterface|string|null         $model     The model the call targets, if any
   1444              * @param callable(): (FailureInterface|SuccessInterface) $callback  The work of the call
   1445              *
   1446              * @throws Throwable Any exception thrown by the callback is re-thrown after the operation is recorded
   1447              *
   1448              * @return FailureInterface|SuccessInterface The result of the callback
   1449              */
   1450             private function runCall(
   1451                 string $operation,
   1452                 StoreInterface | string $store,
   1453                 AuthorizationModelInterface | string | null $model,
   1454                 callable $callback,
   1455             ): FailureInterface | SuccessInterface {
+  1456   586x          return $this->inClientLanguage(fn (): FailureInterface | SuccessInterface => OperationRecorder::record(
+  1457   586x              $this->getTelemetryService(...),
+  1458   586x              $this->telemetry,
+  1459   586x              $operation,
+  1460   586x              $store,
+  1461   586x              $model,
+  1462   586x              fn (): FailureInterface | SuccessInterface => $this->withTokenRenewal($callback),
+  1463   586x          ));
   1464             }
   1465
   1466             /**
   1467              * Run a call on the assertion service for a store as a recorded operation, in the client's language.
   1468              *
   1469              * The service is built for the store inside runCall(). When it cannot be built, for
   1470              * example because the store ID is empty, the call does not run and nothing is sent.
   1471              *
   1472              * @param string                                                                   $operation The operation name
   1473              * @param StoreInterface|string                                                    $store     The store, or its ID
   1474              * @param AuthorizationModelInterface|string                                       $model     The model, or its ID
   1475              * @param callable(AssertionServiceInterface): (FailureInterface|SuccessInterface) $call      The call to make on
   1476              *                                                                                            the service
   1477              *
   1478              * @throws Throwable Anything the call throws, after the language context is restored
   1479              *
   1480              * @return FailureInterface|SuccessInterface The call's result, or a Failure with the ClientThrowable that
   1481              *                                           kept the service from being built
   1482              */
   1483             private function withAssertionService(
   1484                 string $operation,
   1485                 StoreInterface | string $store,
   1486                 AuthorizationModelInterface | string $model,
   1487                 callable $call,
   1488             ): FailureInterface | SuccessInterface {
+  1489    25x          return $this->runCall(
+  1490    25x              $operation,
+  1491    25x              $store,
+  1492    25x              $model,
+  1493    25x              function () use ($store, $call): FailureInterface | SuccessInterface {
   1494                         try {
+  1495    25x                      $assertionService = $this->getAssertionServiceForStore($store);
+  1496     5x                  } catch (ClientThrowable $clientThrowable) {
+  1497     5x                      return new Failure($clientThrowable);
   1498                         }
   1499
+  1500    20x                  return $call($assertionService);
+  1501    25x              },
+  1502    25x          );
   1503             }
   1504
   1505             /**
   1506              * Run the work of a call, letting it renew a refused client credentials token once.
   1507              *
   1508              * With any other authentication, or an authentication service you supplied, the work runs as it is.
   1509              *
   1510              * @param callable(): (FailureInterface|SuccessInterface) $callback The work of the call
   1511              *
   1512              * @throws LogicException If required services are not available
   1513              *
   1514              * @return FailureInterface|SuccessInterface The result of the work
   1515              */
   1516             private function withTokenRenewal(callable $callback): FailureInterface | SuccessInterface
   1517             {
+  1518   586x          $authenticationService = $this->getAuthenticationService();
   1519
+  1520   586x          return $authenticationService instanceof RenewingAuthenticationService
+  1521   105x              ? $authenticationService->duringCall($callback)
+  1522   586x              : $callback();
   1523             }
   1524         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

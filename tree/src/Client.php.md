[evansims/openfga-php](../../README.md) / [src](README.md) / `Client.php`

# `src/Client.php`

**100.0%** of lines covered: 447 of 447.

[View on GitHub](https://github.com/evansims/openfga-php/blob/58d607d424188299c9373ade314102d3b89c2ff0/src/Client.php) at `58d607d`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-22 | no change | 100.0% | [#196 feat: opt-in token renewal interfaces and a client credentials scope](https://github.com/evansims/openfga-php/pull/196) |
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
     49         /**
     50          * OpenFGA Client implementation for relationship-based access control operations.
     51          *
     52          * This client provides a complete implementation of the OpenFGA API, supporting
     53          * all core operations including store management, authorization model configuration,
     54          * relationship tuple operations, and authorization checks. The client uses PSR-7,
     55          * PSR-17 and PSR-18 HTTP standards and implements the Result pattern for error handling.
     56          *
     57          * The client supports multiple authentication methods including OAuth 2.0 Client
     58          * Credentials flow and pre-shared key authentication, with automatic token management
     59          * and retry capabilities for reliable operation.
     60          *
     61          * A client cannot be serialized or unserialized: both always throw a LogicException, so
     62          * its credentials never end up in a queue, a cache or a session. Build it where you use it.
     63          *
     64          * @see ClientInterface For the complete API specification
     65          * @see https://openfga.dev/docs/getting-started/setup-sdk-client Setting up the client
     66          */
     67         final class Client implements ClientInterface
     68         {
     69             /**
     70              * The version of the OpenFGA PHP SDK.
     71              */
     72             public const string VERSION = '1.7.3';
     73
     74             /**
     75              * The message for any attempt to serialize or unserialize a client.
     76              */
     77             private const string SERIALIZATION_ERROR = 'An OpenFGA\\Client cannot be serialized or unserialized. '
     78                 . 'Build the client where it is used, for example inside the queued job, from your configuration.';
     79
     80             /**
     81              * The PSR-18 client given to the constructor, held so that only the HTTP service receives it, or null.
     82              *
     83              * @var SensitiveParameterValue<mixed>|null
     84              */
     85             private readonly ?SensitiveParameterValue $httpClient;
     86
     87             /**
     88              * The request the HTTP service held as its last when the most recent call began, or null.
     89              *
     90              * An HTTP service of your own may report the request with its real headers, so it is
     91              * held where dumps cannot read it.
     92              *
     93              * @var SensitiveParameterValue<mixed>|null
     94              */
     95             private ?SensitiveParameterValue $requestBeforeCall = null;
     96
     97             /**
     98              * The dispatcher the client dispatches its own events through, created on first use.
     99              */
    100             private ?TelemetryEventDispatcher $telemetryEventDispatcher = null;
    101
    102             /**
    103              * The tuple service, created on first use and shared by every store.
    104              */
    105             private ?TupleService $tupleService = null;
    106
    107             /**
    108              * Create a new OpenFGA client instance.
    109              *
    110              * This constructor supports comprehensive dependency injection for advanced use cases
    111              * while maintaining simple configuration for typical usage. All service dependencies
    112              * are optional and will be automatically created with sensible defaults if not provided.
    113              *
    114              * @param string                               $url                   The OpenFGA API URL to connect to
    115              * @param AuthenticationInterface|null         $authentication        The authentication strategy to use for API requests
    116              * @param Language                             $language              The language for i18n translations; defaults to English
    117              * @param int<0, max>|null                     $httpMaxRetries        Number of times one request may be sent again
    118              *                                                                    before giving up, from 0 to 15; defaults to 3
    119              *                                                                    (even when null is passed), and 0 turns every
    120              *                                                                    retry off, except the one resend after a 401
    121              *                                                                    with a new client credentials token, which is
    122              *                                                                    not counted here. A request refused with 429
    123              *                                                                    is sent again, and one that is safe to repeat, such
    124              *                                                                    as a check or a listing, also after 408, 422,
    125              *                                                                    502, 503 or 504 and after a transport error.
    126              *                                                                    Transport and response retries share this
    127              *                                                                    budget. Each response retry waits as long as
    128              *                                                                    a readable Retry-After asks, or else as the
    129              *                                                                    retry strategy's getRetryDelay() says, up to
    130              *                                                                    30 seconds. createStore(),
    131              *                                                                    createAuthorizationModel() and a transactional
    132              *                                                                    writeTuples() are sent again only after a 429,
    133              *                                                                    because the server may already have applied
    134              *                                                                    them. A non-transactional writeTuples() sends
    135              *                                                                    each chunk once here and retries it itself
    136              *                                                                    after a 409, 429 or 5xx, up to its own
    137              *                                                                    maxRetries.
    138              * @param HttpClientInterface|null             $httpClient            Optional PSR-18 HTTP client to use for requests; will use autodiscovery and use the first available if not specified
    139              * @param ResponseFactoryInterface|null        $httpResponseFactory   Optional PSR-17 HTTP response factory to use for requests; will use autodiscovery and use the first available if not specified
    140              * @param StreamFactoryInterface|null          $httpStreamFactory     Optional PSR-17 HTTP stream factory to use for requests; will use autodiscovery and use the first available if not specified
    141              * @param RequestFactoryInterface|null         $httpRequestFactory    Optional PSR-17 HTTP request factory to use for requests; will use autodiscovery and use the first available if not specified
    142              * @param TelemetryInterface|null              $telemetry             Optional telemetry provider for observability; pass null to disable telemetry
    143              * @param RetryStrategyInterface|null          $retryStrategy         Optional retry strategy for handling failed requests; defaults to exponential backoff
    144              * @param EventDispatcherInterface|null        $eventDispatcher       Optional event dispatcher for handling client events; defaults to a new EventDispatcher instance
    145              * @param AuthenticationServiceInterface|null  $authenticationService Optional authentication service instance; will be created automatically if not provided
    146              * @param AuthorizationServiceInterface|null   $authorizationService  Optional authorization service instance; will be created automatically if not provided
    147              * @param HttpServiceInterface|null            $httpService           Optional HTTP service instance; will be created automatically if not provided
    148              * @param SchemaValidatorInterface|null        $schemaValidator       Optional schema validator instance; will be created automatically if not provided
    149              * @param StoreRepositoryInterface|null        $storeRepository       Optional store repository instance; will be created automatically if not provided
    150              * @param StoreServiceInterface|null           $storeService          Optional store service instance; will be created automatically if not provided
    151              * @param TelemetryEventListenerInterface|null $telemetryListener     Optional telemetry event listener instance; will be created automatically if not provided
    152              * @param TelemetryServiceInterface|null       $telemetryService      Optional telemetry service instance; will be created automatically if not provided
    153              * @param TupleFilterServiceInterface|null     $tupleFilterService    Optional tuple filter service instance; will be created automatically if not provided
    154              * @param TupleRepositoryInterface|null        $tupleRepository       Optional tuple repository instance; will be created automatically if not provided
    155              * @param int                                  $httpMaxResponseBytes  Largest response body to read, in bytes (for
    156              *                                                                    example 4_194_304); a larger body fails the
    157              *                                                                    call (default 16 MiB). A value below 1 is
    158              *                                                                    treated as 1. Operations whose answers are
    159              *                                                                    always small (check(), writeTuples(),
    160              *                                                                    writeAssertions(), createStore(), getStore(),
    161              *                                                                    deleteStore(), createAuthorizationModel() and
    162              *                                                                    a single AuthZEN evaluation) read at most
    163              *                                                                    1 MiB, or this limit when it is lower. A
    164              *                                                                    streamed list of objects is
    165              *                                                                    read line by line instead, each line up to
    166              *                                                                    1 MiB.
    167              * @param float|null                           $httpMaxRetryAfterWait The most seconds one request may spend waiting
    168              *                                                                    on Retry-After or backoff before resending a
    169              *                                                                    refused response (429, or 408, 422, 502, 503
    170              *                                                                    or 504 for one that is safe to repeat), for
    171              *                                                                    example 2.0. A wait that would go past it ends
    172              *                                                                    retrying and returns the refused response's
    173              *                                                                    failure. An API request and the token requests
    174              *                                                                    made for it share the limit; each further API
    175              *                                                                    request of an SDK call has its own. The default
    176              *                                                                    is 90 seconds. Null sets no limit beyond
    177              *                                                                    httpMaxRetries and the 30-second cap on each
    178              *                                                                    wait; 0 turns off response retries.
    179              *
    180              * @throws ConfigurationException   If the URL is empty, is not an http or https URL with a host, or it carries
    181              *                                  user info, a query, a fragment, whitespace or a control character
    182              * @throws InvalidArgumentException If message translation parameters are invalid
    183              * @throws ReflectionException      If exception location capture fails
    184              *
    185              * @see https://openfga.dev/docs/getting-started/setup-sdk-client Client configuration guide
    186              */
    187             public function __construct(
    188                 #[SensitiveParameter]
    189                 private readonly string $url,
    190                 private readonly ?AuthenticationInterface $authentication = null,
    191                 private readonly Language $language = Language::English,
    192                 private readonly ?int $httpMaxRetries = 3,
    193                 #[SensitiveParameter]
    194                 ?HttpClientInterface $httpClient = null,
    195                 private readonly ?ResponseFactoryInterface $httpResponseFactory = null,
    196                 private readonly ?StreamFactoryInterface $httpStreamFactory = null,
    197                 private readonly ?RequestFactoryInterface $httpRequestFactory = null,
    198                 private readonly ?TelemetryInterface $telemetry = null,
    199                 private readonly ?RetryStrategyInterface $retryStrategy = null,
    200                 private readonly ?EventDispatcherInterface $eventDispatcher = null,
    201                 private ?AuthenticationServiceInterface $authenticationService = null,
    202                 private ?AuthorizationServiceInterface $authorizationService = null,
    203                 private ?HttpServiceInterface $httpService = null,
    204                 private ?SchemaValidatorInterface $schemaValidator = null,
    205                 private ?StoreRepositoryInterface $storeRepository = null,
    206                 private ?StoreServiceInterface $storeService = null,
    207                 private ?TelemetryEventListenerInterface $telemetryListener = null,
    208                 private ?TelemetryServiceInterface $telemetryService = null,
    209                 private ?TupleFilterServiceInterface $tupleFilterService = null,
    210                 private ?TupleRepositoryInterface $tupleRepository = null,
    211                 private readonly int $httpMaxResponseBytes = 16_777_216,
    212                 private readonly ?float $httpMaxRetryAfterWait = 90.0,
    213             ) {
+   214   703x          if ('' === $url) {
+   215     1x              throw ConfigurationError::InvalidUrl->exception(context: ['message' => Translator::trans(Messages::CLIENT_URL_REQUIRED)]);
    216                 }
    217
+   218   702x          if (! self::isValidUrl($url)) {
+   219    32x              throw ConfigurationError::InvalidUrl->exception(context: ['url' => HttpUrl::shown($url)]);
    220                 }
    221
+   222   670x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
    223             }
    224
    225             /**
    226              * Show the client's settings, not the objects it holds, when it is dumped.
    227              *
    228              * print_r() and var_dump() call this, also when they print an exception trace that holds the client. A dump
    229              * shows the URL, the language, httpMaxRetries, httpMaxRetryAfterWait, httpMaxResponseBytes, and the type of the
    230              * authentication, HTTP client, retry strategy, and telemetry provider you supplied, or null for one you did not.
    231              * An anonymous class shows as its fully qualified parent class or first interface followed by @anonymous, for
    232              * example OpenFGA\Observability\TelemetryInterface@anonymous. Everything else the client holds is left out,
    233              * including the PSR-17 factories, the event dispatcher, and any service or repository you passed in, so nothing
    234              * your HTTP client keeps, such as the requests it recorded, appears. httpMaxRetries, httpMaxRetryAfterWait, and
    235              * httpMaxResponseBytes are shown as given to the constructor, not as clamped for use; a null httpMaxRetries means
    236              * the default of 3 applies.
    237              * var_export(), an (array) cast, and the dump() and dd() functions of symfony/var-dumper read the object's
    238              * properties directly, and dump() adds this array on top. They see the settings, the services and
    239              * collaborators the client holds, and a SensitiveParameterValue in place of the HTTP client you supplied, so
    240              * neither that client nor the requests it kept appear. The SDK's request manager hides the HTTP client the same
    241              * way, and the SDK's authentication strategies hide their credentials; an authentication object of your own is
    242              * shown as it presents itself. serialize() of a client always throws.
    243              *
    244              * @throws LogicException If the held HTTP client is not a PSR-18 client
    245              *
    246              * @return array{
    247              *     url: string,
    248              *     language: string,
    249              *     httpMaxRetries: int|null,
    250              *     httpMaxRetryAfterWait: float|null,
    251              *     httpMaxResponseBytes: int,
    252              *     authentication: string|null,
    253              *     httpClient: string|null,
    254              *     retryStrategy: string|null,
    255              *     telemetry: string|null,
    256              * } The settings (for example 'httpMaxRetries' => 3) and collaborator types, or null for one not given
    257              */
    258             public function __debugInfo(): array
    259             {
+   260    51x          return [
+   261    51x              'url' => $this->url,
+   262    51x              'language' => $this->language->value,
+   263    51x              'httpMaxRetries' => $this->httpMaxRetries,
+   264    51x              'httpMaxRetryAfterWait' => $this->httpMaxRetryAfterWait,
+   265    51x              'httpMaxResponseBytes' => $this->httpMaxResponseBytes,
+   266    51x              'authentication' => null === $this->authentication ? null : get_debug_type($this->authentication),
+   267    51x              'httpClient' => null === $this->httpClient ? null : get_debug_type($this->httpClient()),
+   268    51x              'retryStrategy' => null === $this->retryStrategy ? null : get_debug_type($this->retryStrategy),
+   269    51x              'telemetry' => null === $this->telemetry ? null : get_debug_type($this->telemetry),
+   270    51x          ];
    271             }
    272
    273             /**
    274              * Refuse to serialize the client, whatever it holds.
    275              *
    276              * A serialized client would carry its credentials in plain text into a queue, a cache or a
    277              * session. Pass your configuration around instead, and build the client where it is used, for
    278              * example inside the queued job.
    279              *
    280              * @throws LogicException Always
    281              *
    282              * @return never Nothing is written
    283              */
    284             public function __serialize(): never
    285             {
+   286    10x          throw new LogicException(self::SERIALIZATION_ERROR);
    287             }
    288
    289             /**
    290              * Refuse to restore a client from a serialized payload, whatever the payload holds.
    291              *
    292              * @param array<mixed> $data The serialized fields, which are not read
    293              *
    294              * @throws LogicException Always
    295              *
    296              * @return never No client is restored
    297              */
    298             public function __unserialize(#[SensitiveParameter] array $data): never
    299             {
+   300     3x          throw new LogicException(self::SERIALIZATION_ERROR);
    301             }
    302
    303             /**
    304              * @inheritDoc
    305              *
    306              * @experimental Experimental in OpenFGA; may change in a minor release.
    307              */
    308             #[Override]
    309             public function authZen(): AuthZenInterface
    310             {
+   311    80x          return new AuthZen(
+   312    80x              getHttpService: $this->getHttpService(...),
+   313    80x              getSchemaValidator: $this->getSchemaValidator(...),
+   314    80x              runCall: $this->runCall(...),
+   315    80x          );
    316             }
    317
    318             /**
    319              * @inheritDoc
    320              *
    321              * @throws Throwable
    322              */
    323             #[Override]
    324             public function batchCheck(
    325                 StoreInterface | string $store,
    326                 AuthorizationModelInterface | string | null $model,
    327                 BatchCheckItemsInterface $checks,
    328                 ?Consistency $consistency = null,
    329             ): FailureInterface | SuccessInterface {
+   330    10x          return $this->runCall('batchCheck', $store, $model, function () use ($store, $model, $checks, $consistency) {
+   331    10x              $authorizationService = $this->getAuthorizationService();
    332
+   333    10x              return $authorizationService->batchCheck(
+   334    10x                  store: $store,
+   335    10x                  model: $model,
+   336    10x                  checks: $checks,
+   337    10x                  consistency: $consistency,
+   338    10x              );
+   339    10x          });
    340             }
    341
    342             /**
    343              * @inheritDoc
    344              *
    345              * @throws Throwable
    346              */
    347             #[Override]
    348             public function check(
    349                 StoreInterface | string $store,
    350                 AuthorizationModelInterface | string | null $model,
    351                 TupleKeyInterface $tuple,
    352                 ?bool $trace = null,
    353                 ?object $context = null,
    354                 ?TupleKeysInterface $contextualTuples = null,
    355                 ?Consistency $consistency = null,
    356             ): FailureInterface | SuccessInterface {
+   357    21x          return $this->runCall('check', $store, $model, function () use (
+   358    21x              $store,
+   359    21x              $model,
+   360    21x              $tuple,
+   361    21x              $trace,
+   362    21x              $context,
+   363    21x              $contextualTuples,
+   364    21x              $consistency,
+   365    21x          ) {
+   366    21x              $authorizationService = $this->getAuthorizationService();
    367
+   368    21x              return $authorizationService->check(
+   369    21x                  store: $store,
+   370    21x                  model: $model,
+   371    21x                  tupleKey: $tuple,
+   372    21x                  trace: $trace,
+   373    21x                  context: $context,
+   374    21x                  contextualTuples: $contextualTuples,
+   375    21x                  consistency: $consistency,
+   376    21x              );
+   377    21x          });
    378             }
    379
    380             /**
    381              * @inheritDoc
    382              *
    383              * @throws Throwable
    384              */
    385             #[Override]
    386             public function createAuthorizationModel(
    387                 StoreInterface | string $store,
    388                 TypeDefinitionsInterface $typeDefinitions,
    389                 ?ConditionsInterface $conditions = null,
    390                 SchemaVersion $schemaVersion = SchemaVersion::V1_1,
    391             ): FailureInterface | SuccessInterface {
+   392     5x          return $this->runCall('createAuthorizationModel', $store, null, function () use (
+   393     5x              $store,
+   394     5x              $typeDefinitions,
+   395     5x              $conditions,
+   396     5x              $schemaVersion,
+   397     5x          ) {
+   398     5x              $modelService = $this->getModelServiceForStore($store);
    399
+   400     5x              return $modelService->createModel(
+   401     5x                  typeDefinitions: $typeDefinitions,
+   402     5x                  conditions: $conditions,
+   403     5x                  schemaVersion: $schemaVersion,
+   404     5x              );
+   405     5x          });
    406             }
    407
    408             /**
    409              * @inheritDoc
    410              *
    411              * @throws Throwable
    412              */
    413             #[Override]
    414             public function createStore(
    415                 string $name,
    416             ): FailureInterface | SuccessInterface {
+   417     7x          return $this->runCall('createStore', '', null, function () use ($name) {
+   418     7x              $storeService = $this->getStoreService();
    419
+   420     7x              return $storeService->createStore(
+   421     7x                  name: $name,
+   422     7x              );
+   423     7x          });
    424             }
    425
    426             /**
    427              * @inheritDoc
    428              *
    429              * @throws Throwable
    430              */
    431             #[Override]
    432             public function deleteStore(
    433                 StoreInterface | string $store,
    434             ): FailureInterface | SuccessInterface {
+   435     5x          return $this->runCall('deleteStore', $store, null, function () use ($store) {
+   436     5x              $storeService = $this->getStoreService();
+   437     5x              $storeId = self::getStoreId($store);
    438
+   439     5x              return $storeService->deleteStore(
+   440     5x                  storeId: $storeId,
+   441     5x              );
+   442     5x          });
    443             }
    444
    445             /**
    446              * @inheritDoc
    447              *
    448              * @throws Throwable
    449              */
    450             #[Override]
    451             public function dsl(string $dsl): FailureInterface | SuccessInterface
    452             {
+   453    17x          return $this->inClientLanguage(function () use ($dsl) {
    454                     try {
+   455    17x                  $validator = $this->getSchemaValidator();
    456
+   457    17x                  return new Success(value: Transformer::fromDsl(
+   458    17x                      dsl: $dsl,
+   459    17x                      validator: $validator,
+   460    17x                  ));
+   461     6x              } catch (Throwable $throwable) {
+   462     6x                  return new Failure(error: $throwable);
    463                     }
+   464    17x          });
    465             }
    466
    467             /**
    468              * @inheritDoc
    469              *
    470              * @throws Throwable
    471              */
    472             #[Override]
    473             public function executeAssertions(
    474                 StoreInterface | string $store,
    475                 AuthorizationModelInterface | string $model,
    476                 ?AssertionsInterface $assertions = null,
    477             ): FailureInterface | SuccessInterface {
+   478    10x          return $this->withAssertionService(
+   479    10x              'executeAssertions',
+   480    10x              $store,
+   481    10x              $model,
+   482    10x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   483    10x                  ->executeAssertions(
+   484    10x                      authorizationModelId: self::getModelId($model),
+   485    10x                      assertions: $assertions,
+   486    10x                  ),
+   487    10x          );
    488             }
    489
    490             /**
    491              * @inheritDoc
    492              *
    493              * @throws Throwable
    494              */
    495             #[Override]
    496             public function expand(
    497                 StoreInterface | string $store,
    498                 TupleKeyInterface $tuple,
    499                 AuthorizationModelInterface | string | null $model = null,
    500                 ?TupleKeysInterface $contextualTuples = null,
    501                 ?Consistency $consistency = null,
    502             ): FailureInterface | SuccessInterface {
+   503     5x          return $this->runCall('expand', $store, $model, function () use (
+   504     5x              $store,
+   505     5x              $tuple,
+   506     5x              $model,
+   507     5x              $contextualTuples,
+   508     5x              $consistency,
+   509     5x          ) {
+   510     5x              $authorizationService = $this->getAuthorizationService();
    511
+   512     5x              return $authorizationService->expand(
+   513     5x                  store: $store,
+   514     5x                  tupleKey: $tuple,
+   515     5x                  model: $model,
+   516     5x                  contextualTuples: $contextualTuples,
+   517     5x                  consistency: $consistency,
+   518     5x              );
+   519     5x          });
    520             }
    521
    522             /**
    523              * @inheritDoc
    524              *
    525              * @throws Throwable
    526              */
    527             #[Override]
    528             public function getAssertionStatistics(
    529                 StoreInterface | string $store,
    530                 AuthorizationModelInterface | string $model,
    531             ): FailureInterface | SuccessInterface {
+   532     4x          return $this->withAssertionService(
+   533     4x              'getAssertionStatistics',
+   534     4x              $store,
+   535     4x              $model,
+   536     4x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   537     4x                  ->getAssertionStatistics(
+   538     4x                      store: $store,
+   539     4x                      authorizationModelId: self::getModelId($model),
+   540     4x                  ),
+   541     4x          );
    542             }
    543
    544             /**
    545              * @inheritDoc
    546              *
    547              * @throws Throwable
    548              */
    549             #[Override]
    550             public function getAuthorizationModel(
    551                 StoreInterface | string $store,
    552                 AuthorizationModelInterface | string $model,
    553             ): FailureInterface | SuccessInterface {
+   554     9x          return $this->runCall('getAuthorizationModel', $store, $model, function () use ($store, $model) {
+   555     9x              $modelService = $this->getModelServiceForStore($store);
+   556     9x              $modelId = self::getModelId($model);
    557
+   558     9x              return $modelService->findModel(
+   559     9x                  modelId: $modelId,
+   560     9x              );
+   561     9x          });
    562             }
    563
    564             /**
    565              * Get the configured language for i18n translations.
    566              *
    567              * @return string The configured language code
    568              */
    569             public function getLanguage(): string
    570             {
+   571     3x          return $this->language->locale();
    572             }
    573
    574             /**
    575              * Get the configured language enum for type-safe access.
    576              *
    577              * Returns the Language enum representing the currently configured
    578              * language, providing access to language metadata and type-safe operations.
    579              *
    580              * @return Language The configured language enum
    581              */
    582             public function getLanguageEnum(): Language
    583             {
+   584     1x          return $this->language;
    585             }
    586
    587             /**
    588              * @inheritDoc
    589              *
    590              * @throws LogicException If HTTP service is not available
    591              */
    592             #[Override]
    593             public function getLastRequest(): ?HttpRequestInterface
    594             {
+   595    28x          $request = $this->getHttpService()->getLastRequest();
    596
+   597    28x          return $request === $this->requestBeforeCall() ? null : $request;
    598             }
    599
    600             /**
    601              * @inheritDoc
    602              *
    603              * @throws LogicException If HTTP service is not available
    604              */
    605             #[Override]
    606             public function getLastResponse(): ?HttpResponseInterface
    607             {
+   608    17x          if (null === $this->getLastRequest()) {
+   609     6x              return null;
    610                 }
    611
+   612    13x          return $this->getHttpService()->getLastResponse();
    613             }
    614
    615             /**
    616              * @inheritDoc
    617              *
    618              * @throws Throwable
    619              */
    620             #[Override]
    621             public function getStore(
    622                 StoreInterface | string $store,
    623             ): FailureInterface | SuccessInterface {
+   624    18x          return $this->runCall('getStore', $store, null, function () use ($store) {
+   625    18x              $storeService = $this->getStoreService();
+   626    18x              $storeId = self::getStoreId($store);
    627
+   628    18x              return $storeService->findStore(
+   629    18x                  storeId: $storeId,
+   630    18x              );
+   631    18x          });
    632             }
    633
    634             /**
    635              * @inheritDoc
    636              *
    637              * @throws Throwable
    638              */
    639             #[Override]
    640             public function getTupleStatistics(
    641                 StoreInterface | string $store,
    642                 ?int $maxItems = null,
    643             ): FailureInterface | SuccessInterface {
+   644     9x          return $this->runCall('getTupleStatistics', $store, null, function () use ($store, $maxItems) {
+   645     9x              $tupleService = $this->getTupleService();
    646
+   647     9x              return $tupleService->getStatistics(
+   648     9x                  store: $store,
+   649     9x                  maxItems: $maxItems,
+   650     9x              );
+   651     9x          });
    652             }
    653
    654             /**
    655              * @inheritDoc
    656              *
    657              * @throws Throwable
    658              */
    659             #[Override]
    660             public function listAuthorizationModels(
    661                 StoreInterface | string $store,
    662                 ?string $continuationToken = null,
    663                 ?int $pageSize = null,
    664             ): FailureInterface | SuccessInterface {
+   665    19x          return $this->runCall('listAuthorizationModels', $store, null, function () use (
+   666    19x              $store,
+   667    19x              $continuationToken,
+   668    19x              $pageSize,
+   669    19x          ) {
+   670    19x              if (null !== $pageSize && 0 >= $pageSize) {
+   671     2x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_PAGE_SIZE_INVALID, ['className' => 'Client::listAuthorizationModels'])]);
    672                     }
    673
+   674    18x              $modelService = $this->getModelServiceForStore($store);
    675
+   676    18x              return $modelService->listAllModels(
+   677    18x                  continuationToken: $continuationToken,
+   678    18x                  pageSize: $pageSize,
+   679    18x              );
+   680    19x          });
    681             }
    682
    683             /**
    684              * @inheritDoc
    685              *
    686              * @throws Throwable
    687              */
    688             #[Override]
    689             public function listObjects(
    690                 StoreInterface | string $store,
    691                 AuthorizationModelInterface | string | null $model,
    692                 string $type,
    693                 string $relation,
    694                 string $user,
    695                 ?object $context = null,
    696                 ?TupleKeysInterface $contextualTuples = null,
    697                 ?Consistency $consistency = null,
    698             ): FailureInterface | SuccessInterface {
+   699     5x          return $this->runCall('listObjects', $store, $model, function () use (
+   700     5x              $store,
+   701     5x              $model,
+   702     5x              $type,
+   703     5x              $relation,
+   704     5x              $user,
+   705     5x              $context,
+   706     5x              $contextualTuples,
+   707     5x              $consistency,
+   708     5x          ) {
+   709     5x              $authorizationService = $this->getAuthorizationService();
    710
+   711     5x              return $authorizationService->listObjects(
+   712     5x                  store: $store,
+   713     5x                  model: $model,
+   714     5x                  type: $type,
+   715     5x                  relation: $relation,
+   716     5x                  user: $user,
+   717     5x                  context: $context,
+   718     5x                  contextualTuples: $contextualTuples,
+   719     5x                  consistency: $consistency,
+   720     5x              );
+   721     5x          });
    722             }
    723
    724             /**
    725              * @inheritDoc
    726              *
    727              * @throws Throwable
    728              */
    729             #[Override]
    730             public function listStores(
    731                 ?string $continuationToken = null,
    732                 ?int $pageSize = null,
    733                 ?string $name = null,
    734             ): FailureInterface | SuccessInterface {
+   735   265x          return $this->runCall('listStores', '', null, function () use ($continuationToken, $pageSize, $name) {
+   736   265x              $storeService = $this->getStoreService();
    737
    738                     // Always use the pagination-aware method that returns ListStoresResponse
+   739   265x              return $storeService->listStores(
+   740   265x                  continuationToken: $continuationToken,
+   741   265x                  pageSize: $pageSize,
+   742   265x                  name: $name,
+   743   265x              );
+   744   265x          });
    745             }
    746
    747             /**
    748              * @inheritDoc
    749              *
    750              * @throws Throwable
    751              */
    752             #[Override]
    753             public function listTupleChanges(
    754                 StoreInterface | string $store,
    755                 ?string $continuationToken = null,
    756                 ?int $pageSize = null,
    757                 ?string $type = null,
    758                 ?DateTimeImmutable $startTime = null,
    759             ): FailureInterface | SuccessInterface {
+   760    16x          return $this->runCall('listTupleChanges', $store, null, function () use (
+   761    16x              $store,
+   762    16x              $continuationToken,
+   763    16x              $pageSize,
+   764    16x              $type,
+   765    16x              $startTime,
+   766    16x          ) {
+   767    16x              $tupleService = $this->getTupleService();
    768
+   769    16x              return $tupleService->listChanges(
+   770    16x                  store: $store,
+   771    16x                  type: $type,
+   772    16x                  startTime: $startTime,
+   773    16x                  continuationToken: $continuationToken,
+   774    16x                  pageSize: $pageSize,
+   775    16x              );
+   776    16x          });
    777             }
    778
    779             /**
    780              * @inheritDoc
    781              *
    782              * @throws Throwable
    783              */
    784             #[Override]
    785             public function listUsers(
    786                 StoreInterface | string $store,
    787                 AuthorizationModelInterface | string | null $model,
    788                 string $object,
    789                 string $relation,
    790                 UserTypeFiltersInterface $userFilters,
    791                 ?object $context = null,
    792                 ?TupleKeysInterface $contextualTuples = null,
    793                 ?Consistency $consistency = null,
    794             ): FailureInterface | SuccessInterface {
+   795     6x          return $this->runCall('listUsers', $store, $model, function () use (
+   796     6x              $store,
+   797     6x              $model,
+   798     6x              $object,
+   799     6x              $relation,
+   800     6x              $userFilters,
+   801     6x              $context,
+   802     6x              $contextualTuples,
+   803     6x              $consistency,
+   804     6x          ) {
+   805     6x              $authorizationService = $this->getAuthorizationService();
    806
+   807     6x              return $authorizationService->listUsers(
+   808     6x                  store: $store,
+   809     6x                  model: $model,
+   810     6x                  object: $object,
+   811     6x                  relation: $relation,
+   812     6x                  userFilters: $userFilters,
+   813     6x                  context: $context,
+   814     6x                  contextualTuples: $contextualTuples,
+   815     6x                  consistency: $consistency,
+   816     6x              );
+   817     6x          });
    818             }
    819
    820             /**
    821              * @inheritDoc
    822              *
    823              * @throws Throwable
    824              */
    825             #[Override]
    826             public function readAssertions(
    827                 StoreInterface | string $store,
    828                 AuthorizationModelInterface | string $model,
    829             ): FailureInterface | SuccessInterface {
+   830     6x          return $this->withAssertionService(
+   831     6x              'readAssertions',
+   832     6x              $store,
+   833     6x              $model,
+   834     6x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   835     6x                  ->readAssertions(
+   836     6x                      authorizationModelId: self::getModelId($model),
+   837     6x                  ),
+   838     6x          );
    839             }
    840
    841             /**
    842              * @inheritDoc
    843              *
    844              * @throws Throwable
    845              */
    846             #[Override]
    847             public function readTuples(
    848                 StoreInterface | string $store,
    849                 ?TupleKeyInterface $tuple = null,
    850                 ?string $continuationToken = null,
    851                 ?int $pageSize = null,
    852                 ?Consistency $consistency = null,
    853             ): FailureInterface | SuccessInterface {
+   854    20x          return $this->runCall('readTuples', $store, null, function () use (
+   855    20x              $store,
+   856    20x              $tuple,
+   857    20x              $continuationToken,
+   858    20x              $pageSize,
+   859    20x              $consistency,
+   860    20x          ) {
+   861    20x              $tupleService = $this->getTupleService();
    862
+   863    20x              return $tupleService->read(
+   864    20x                  store: $store,
+   865    20x                  tupleKey: $tuple,
+   866    20x                  continuationToken: $continuationToken,
+   867    20x                  pageSize: $pageSize,
+   868    20x                  consistency: $consistency,
+   869    20x              );
+   870    20x          });
    871             }
    872
    873             /**
    874              * @inheritDoc
    875              *
    876              * @throws Throwable If request processing fails
    877              */
    878             #[Override]
    879             public function streamedListObjects(
    880                 StoreInterface | string $store,
    881                 AuthorizationModelInterface | string | null $model,
    882                 string $type,
    883                 string $relation,
    884                 string $user,
    885                 ?object $context = null,
    886                 ?TupleKeysInterface $contextualTuples = null,
    887                 ?Consistency $consistency = null,
    888             ): FailureInterface | SuccessInterface {
+   889    17x          return $this->runCall('streamedListObjects', $store, $model, function () use (
+   890    17x              $store,
+   891    17x              $model,
+   892    17x              $type,
+   893    17x              $relation,
+   894    17x              $user,
+   895    17x              $context,
+   896    17x              $contextualTuples,
+   897    17x              $consistency,
+   898    17x          ) {
+   899    17x              $authorizationService = $this->getAuthorizationService();
    900
+   901    17x              return $authorizationService->streamedListObjects(
+   902    17x                  store: $store,
+   903    17x                  model: $model,
+   904    17x                  type: $type,
+   905    17x                  relation: $relation,
+   906    17x                  user: $user,
+   907    17x                  context: $context,
+   908    17x                  contextualTuples: $contextualTuples,
+   909    17x                  consistency: $consistency,
+   910    17x              );
+   911    17x          });
    912             }
    913
    914             /**
    915              * @inheritDoc
    916              *
    917              * @throws Throwable
    918              */
    919             #[Override]
    920             public function tupleExists(
    921                 StoreInterface | string $store,
    922                 TupleKeyInterface $tuple,
    923             ): FailureInterface | SuccessInterface {
+   924    11x          return $this->runCall('tupleExists', $store, null, function () use ($store, $tuple) {
+   925    11x              $tupleService = $this->getTupleService();
    926
+   927    11x              return $tupleService->exists(
+   928    11x                  store: $store,
+   929    11x                  user: $tuple->getUser(),
+   930    11x                  relation: $tuple->getRelation(),
+   931    11x                  object: $tuple->getObject(),
+   932    11x              );
+   933    11x          });
    934             }
    935
    936             /**
    937              * @inheritDoc
    938              *
    939              * @throws Throwable
    940              */
    941             #[Override]
    942             public function writeAssertions(
    943                 StoreInterface | string $store,
    944                 AuthorizationModelInterface | string $model,
    945                 AssertionsInterface $assertions,
    946             ): FailureInterface | SuccessInterface {
+   947     5x          return $this->withAssertionService(
+   948     5x              'writeAssertions',
+   949     5x              $store,
+   950     5x              $model,
+   951     5x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   952     5x                  ->writeAssertions(
+   953     5x                      authorizationModelId: self::getModelId($model),
+   954     5x                      assertions: $assertions,
+   955     5x                  ),
+   956     5x          );
    957             }
    958
    959             /**
    960              * @inheritDoc
    961              *
    962              * @throws Throwable
    963              */
    964             #[Override]
    965             public function writeTuples(
    966                 StoreInterface | string $store,
    967                 AuthorizationModelInterface | string | null $model = null,
    968                 ?TupleKeysInterface $writes = null,
    969                 ?TupleKeysInterface $deletes = null,
    970                 bool $transactional = true,
    971                 int $maxParallelRequests = 1,
    972                 int $maxTuplesPerChunk = 100,
    973                 int $maxRetries = 0,
    974                 float $retryDelaySeconds = 1.0,
    975                 bool $stopOnFirstError = false,
    976                 ?OnDuplicateWrites $onDuplicateWrites = null,
    977                 ?OnMissingDeletes $onMissingDeletes = null,
    978             ): FailureInterface | SuccessInterface {
+   979    81x          return $this->runCall('writeTuples', $store, $model, function () use (
+   980    81x              $store,
+   981    81x              $model,
+   982    81x              $writes,
+   983    81x              $deletes,
+   984    81x              $transactional,
+   985    81x              $maxParallelRequests,
+   986    81x              $maxTuplesPerChunk,
+   987    81x              $maxRetries,
+   988    81x              $retryDelaySeconds,
+   989    81x              $stopOnFirstError,
+   990    81x              $onDuplicateWrites,
+   991    81x              $onMissingDeletes,
+   992    81x          ) {
+   993    81x              $tupleService = $this->getTupleService();
    994
+   995    81x              return $tupleService->writeBatch(
+   996    81x                  store: $store,
+   997    81x                  model: $model,
+   998    81x                  writes: $writes,
+   999    81x                  deletes: $deletes,
+  1000    81x                  transactional: $transactional,
+  1001    81x                  maxParallelRequests: $maxParallelRequests,
+  1002    81x                  maxTuplesPerChunk: $maxTuplesPerChunk,
+  1003    81x                  maxRetries: $maxRetries,
+  1004    81x                  retryDelaySeconds: $retryDelaySeconds,
+  1005    81x                  stopOnFirstError: $stopOnFirstError,
+  1006    81x                  onDuplicateWrites: $onDuplicateWrites,
+  1007    81x                  onMissingDeletes: $onMissingDeletes,
+  1008    81x              );
+  1009    81x          });
   1010             }
   1011
   1012             /**
   1013              * Get the authorization model ID from a given authorization model.
   1014              *
   1015              * If an instance of AuthorizationModelInterface is provided, the ID will be
   1016              * retrieved from the object using the getId() method. Otherwise, the value
   1017              * will be used as the authorization model ID.
   1018              *
   1019              * @param  AuthorizationModelInterface|string $model the authorization model to get the ID from
   1020              * @return string                             the authorization model ID
   1021              */
   1022             private static function getModelId(AuthorizationModelInterface | string $model): string
   1023             {
+  1024    29x          if ($model instanceof AuthorizationModelInterface) {
+  1025     3x              return $model->getId();
   1026                 }
   1027
+  1028    26x          return $model;
   1029             }
   1030
   1031             /**
   1032              * Get the store ID from the given store.
   1033              *
   1034              * If the given store is an instance of StoreInterface, the ID will be retrieved
   1035              * from the object using the getId() method. Otherwise, the given value will be
   1036              * used as the store ID.
   1037              *
   1038              * @param  StoreInterface|string $store the store to get the ID from
   1039              * @return string                the store ID
   1040              */
   1041             private static function getStoreId(StoreInterface | string $store): string
   1042             {
+  1043    79x          if ($store instanceof StoreInterface) {
+  1044     3x              return $store->getId();
   1045                 }
   1046
+  1047    76x          return $store;
   1048             }
   1049
   1050             /**
   1051              * Check that a base URL is a plain http or https URL.
   1052              *
   1053              * The URL is valid when HttpUrl accepts it (no whitespace or control character, an http
   1054              * or https scheme and a non-empty host) and it carries no user info, query string or fragment.
   1055              *
   1056              * @param  string $url The configured base URL (for example 'https://api.fga.example/fga')
   1057              * @return bool   True when the client can use the URL as its base
   1058              */
   1059             private static function isValidUrl(#[SensitiveParameter] string $url): bool
   1060             {
+  1061   702x          $parts = HttpUrl::parse($url);
   1062
+  1063   702x          return null !== $parts
+  1064   702x              && ! isset($parts['user'])
+  1065   702x              && ! isset($parts['pass'])
+  1066   702x              && ! isset($parts['query'])
+  1067   702x              && ! isset($parts['fragment']);
   1068             }
   1069
   1070             /**
   1071              * Create authentication service.
   1072              *
   1073              * @throws LogicException If required services are not available
   1074              */
   1075             private function createAuthenticationService(): AuthenticationServiceInterface
   1076             {
+  1077   586x          $telemetryService = $this->getTelemetryService();
   1078
+  1079   586x          return new AuthenticationService(
+  1080   586x              $this->authentication,
+  1081   586x              $telemetryService,
+  1082   586x          );
   1083             }
   1084
   1085             /**
   1086              * Create authorization service.
   1087              *
   1088              * @throws LogicException If required services are not available
   1089              */
   1090             private function createAuthorizationService(): AuthorizationService
   1091             {
+  1092    88x          $httpService = $this->getHttpService();
   1093
+  1094    88x          return new AuthorizationService($httpService);
   1095             }
   1096
   1097             /**
   1098              * Create HTTP service.
   1099              *
   1100              * @throws LogicException If required services are not available
   1101              */
   1102             private function createHttpService(): HttpService
   1103             {
+  1104   591x          $eventDispatcher = $this->getEventDispatcher();
+  1105   591x          $authenticationService = $this->getAuthenticationService();
   1106
+  1107   591x          $requestManager = new RequestManager(
+  1108   591x              url: $this->url,
+  1109   591x              maxRetries: max(0, min($this->httpMaxRetries ?? 3, 15)),
+  1110   591x              authorizationHeader: null, // Authorization header will be resolved dynamically via authenticationService
+  1111   591x              httpClient: $this->httpClient(),
+  1112   591x              httpResponseFactory: $this->httpResponseFactory,
+  1113   591x              httpStreamFactory: $this->httpStreamFactory,
+  1114   591x              httpRequestFactory: $this->httpRequestFactory,
+  1115   591x              telemetry: $this->telemetry,
+  1116   591x              retryStrategy: $this->retryStrategy,
+  1117   591x              authenticationService: $authenticationService,
+  1118   591x              maxRetryAfterWait: $this->httpMaxRetryAfterWait,
+  1119   591x          );
   1120
+  1121   591x          return new HttpService(
+  1122   591x              requestManager: $requestManager,
+  1123   591x              eventDispatcher: $eventDispatcher,
+  1124   591x              maxResponseBytes: max(1, $this->httpMaxResponseBytes),
+  1125   591x          );
   1126             }
   1127
   1128             /**
   1129              * Create store repository.
   1130              *
   1131              * @throws ClientThrowable
   1132              * @throws LogicException      If required services are not available
   1133              * @throws ReflectionException
   1134              */
   1135             private function createStoreRepository(): HttpStoreRepository
   1136             {
+  1137   293x          $httpService = $this->getHttpService();
+  1138   293x          $validator = $this->getSchemaValidator();
   1139
+  1140   293x          return new HttpStoreRepository($httpService, $validator);
   1141             }
   1142
   1143             /**
   1144              * Create store service.
   1145              *
   1146              * @throws LogicException If required services are not available
   1147              */
   1148             private function createStoreService(): StoreService
   1149             {
+  1150   293x          $storeRepository = $this->getStoreRepository();
   1151
+  1152   293x          return new StoreService($storeRepository);
   1153             }
   1154
   1155             /**
   1156              * Create the telemetry service.
   1157              *
   1158              * The service dispatches operation events through the client's event dispatcher, so the
   1159              * client's telemetry listener hears them. Nothing is registered on the dispatcher you pass.
   1160              *
   1161              * @throws LogicException If required services are not available
   1162              */
   1163             private function createTelemetryService(): TelemetryServiceInterface
   1164             {
+  1165   616x          return new EventAwareTelemetryService(
+  1166   616x              $this->telemetry,
+  1167   616x              $this->getEventDispatcher(),
+  1168   616x          );
   1169             }
   1170
   1171             /**
   1172              * Create tuple repository.
   1173              *
   1174              * @throws ClientThrowable
   1175              * @throws LogicException      If required services are not available
   1176              * @throws ReflectionException
   1177              */
   1178             private function createTupleRepository(): HttpTupleRepository
   1179             {
+  1180   137x          $httpService = $this->getHttpService();
+  1181   137x          $tupleFilterService = $this->getTupleFilterService();
+  1182   137x          $validator = $this->getSchemaValidator();
   1183
+  1184   137x          return new HttpTupleRepository($httpService, $tupleFilterService, $validator);
   1185             }
   1186
   1187             /**
   1188              * Build an assertion service for the specified store.
   1189              *
   1190              * @param StoreInterface|string $store The store to build the service for
   1191              *
   1192              * @throws ClientThrowable
   1193              * @throws LogicException      If the service is not available
   1194              * @throws ReflectionException
   1195              */
   1196             private function getAssertionServiceForStore(StoreInterface | string $store): AssertionService
   1197             {
+  1198    25x          return new AssertionService(
+  1199    25x              assertionRepository: new HttpAssertionRepository(
+  1200    25x                  httpService: $this->getHttpService(),
+  1201    25x                  validator: $this->getSchemaValidator(),
+  1202    25x                  storeId: self::getStoreId($store),
+  1203    25x              ),
+  1204    25x              language: $this->language,
+  1205    25x              authorizationService: $this->getAuthorizationService(),
+  1206    25x              storeId: self::getStoreId($store),
+  1207    25x              modelRepository: $this->getModelRepositoryForStore($store),
+  1208    25x          );
   1209             }
   1210
   1211             /**
   1212              * Get the authentication service instance.
   1213              *
   1214              * @throws LogicException If required services are not available
   1215              */
   1216             private function getAuthenticationService(): AuthenticationServiceInterface
   1217             {
+  1218   591x          return $this->authenticationService ??= $this->createAuthenticationService();
   1219             }
   1220
   1221             /**
   1222              * Get the authorization service instance.
   1223              *
   1224              * @throws LogicException If the service is not available
   1225              */
   1226             private function getAuthorizationService(): AuthorizationServiceInterface
   1227             {
+  1228    88x          return $this->authorizationService ??= $this->createAuthorizationService();
   1229             }
   1230
   1231             /**
   1232              * Get the event dispatcher the client dispatches its own events through.
   1233              *
   1234              * It hands each of the client's HTTP and operation events to the client's telemetry
   1235              * listener, then to the dispatcher you passed (or a new one). The client's telemetry
   1236              * listener therefore hears this client's events only, and nothing is added to your
   1237              * dispatcher, so clients that share one dispatcher do not record each other's events.
   1238              */
   1239             private function getEventDispatcher(): EventDispatcherInterface
   1240             {
+  1241   617x          return $this->telemetryEventDispatcher ??= new TelemetryEventDispatcher(
+  1242   617x              $this->eventDispatcher ?? new EventDispatcher,
+  1243   617x              $this->getTelemetryListener(),
+  1244   617x          );
   1245             }
   1246
   1247             /**
   1248              * Get the HTTP service instance.
   1249              *
   1250              * @throws LogicException If the service is not available
   1251              */
   1252             private function getHttpService(): HttpServiceInterface
   1253             {
+  1254   596x          return $this->httpService ??= $this->createHttpService();
   1255             }
   1256
   1257             /**
   1258              * Build a model repository for the specified store.
   1259              *
   1260              * @param StoreInterface|string $store The store the repository reads and writes models in
   1261              *
   1262              * @throws ClientThrowable     If repository creation fails
   1263              * @throws LogicException      If the service is not available
   1264              * @throws ReflectionException If repository creation fails
   1265              */
   1266             private function getModelRepositoryForStore(StoreInterface | string $store): HttpModelRepository
   1267             {
+  1268    56x          return new HttpModelRepository(
+  1269    56x              httpService: $this->getHttpService(),
+  1270    56x              validator: $this->getSchemaValidator(),
+  1271    56x              storeId: self::getStoreId($store),
+  1272    56x          );
   1273             }
   1274
   1275             /**
   1276              * Build a model service for the specified store.
   1277              *
   1278              * @param StoreInterface|string $store The store to build the service for
   1279              *
   1280              * @throws ClientThrowable     If repository creation fails
   1281              * @throws LogicException      If the service is not available
   1282              * @throws ReflectionException If repository creation fails
   1283              */
   1284             private function getModelServiceForStore(StoreInterface | string $store): ModelService
   1285             {
+  1286    32x          return new ModelService(
+  1287    32x              modelRepository: $this->getModelRepositoryForStore($store),
+  1288    32x              language: $this->language,
+  1289    32x          );
   1290             }
   1291
   1292             /**
   1293              * Get the schema validator instance.
   1294              *
   1295              * @throws ClientThrowable
   1296              * @throws InvalidArgumentException
   1297              * @throws ReflectionException
   1298              */
   1299             private function getSchemaValidator(): SchemaValidatorInterface
   1300             {
+  1301   549x          if (! $this->schemaValidator instanceof SchemaValidatorInterface) {
+  1302   548x              $this->schemaValidator = AuthorizationModelSchemas::register(new SchemaValidator);
   1303                 }
   1304
+  1305   549x          return $this->schemaValidator;
   1306             }
   1307
   1308             /**
   1309              * Get the store repository instance.
   1310              *
   1311              * @throws LogicException If required services are not available
   1312              */
   1313             private function getStoreRepository(): StoreRepositoryInterface
   1314             {
+  1315   293x          return $this->storeRepository ??= $this->createStoreRepository();
   1316             }
   1317
   1318             /**
   1319              * Get the store service instance.
   1320              *
   1321              * @throws LogicException If the service is not available
   1322              */
   1323             private function getStoreService(): StoreServiceInterface
   1324             {
+  1325   293x          return $this->storeService ??= $this->createStoreService();
   1326             }
   1327
   1328             /**
   1329              * Get the telemetry listener instance.
   1330              */
   1331             private function getTelemetryListener(): TelemetryEventListenerInterface
   1332             {
+  1333   617x          return $this->telemetryListener ??= new TelemetryEventListener($this->telemetry);
   1334             }
   1335
   1336             /**
   1337              * Get the telemetry service instance.
   1338              *
   1339              * @throws LogicException If required services are not available
   1340              */
   1341             private function getTelemetryService(): TelemetryServiceInterface
   1342             {
+  1343   617x          return $this->telemetryService ??= $this->createTelemetryService();
   1344             }
   1345
   1346             /**
   1347              * Get the tuple filter service instance.
   1348              */
   1349             private function getTupleFilterService(): TupleFilterServiceInterface
   1350             {
+  1351   137x          return $this->tupleFilterService ??= new TupleFilterService;
   1352             }
   1353
   1354             /**
   1355              * Get the tuple repository instance.
   1356              *
   1357              * @throws LogicException If required services are not available
   1358              */
   1359             private function getTupleRepository(): TupleRepositoryInterface
   1360             {
+  1361   137x          return $this->tupleRepository ??= $this->createTupleRepository();
   1362             }
   1363
   1364             /**
   1365              * Get the tuple service instance, which every store shares.
   1366              *
   1367              * @throws LogicException If the service is not available
   1368              */
   1369             private function getTupleService(): TupleService
   1370             {
+  1371   137x          return $this->tupleService ??= new TupleService(
+  1372   137x              tupleRepository: $this->getTupleRepository(),
+  1373   137x              language: $this->language,
+  1374   137x          );
   1375             }
   1376
   1377             /**
   1378              * Read the PSR-18 client given to the constructor out of its SensitiveParameterValue.
   1379              *
   1380              * @throws LogicException If the held value is not a PSR-18 client
   1381              *
   1382              * @return HttpClientInterface|null The HTTP client you supplied, or null when the client discovers one
   1383              */
   1384             private function httpClient(): ?HttpClientInterface
   1385             {
+  1386   598x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
   1387             }
   1388
   1389             /**
   1390              * Mark where a call of the client begins, and run it in the client's language.
   1391              *
   1392              * It records the request the HTTP service holds as its last, without building the
   1393              * service, so getLastRequest() and getLastResponse() report null until the call sends a
   1394              * request. It then sets the Translator's default locale to the client's configured
   1395              * language, runs the callback, and restores the original default locale, so any
   1396              * translation made during the call uses the client's language.
   1397              *
   1398              * @template T
   1399              *
   1400              * @param callable(): T $callback The work of the call, run with the client's language as the default locale
   1401              *
   1402              * @throws Throwable Any exception thrown by the callback is re-thrown after cleanup
   1403              *
   1404              * @return T The result of the callback
   1405              */
   1406             private function inClientLanguage(callable $callback): mixed
   1407             {
+  1408   632x          $requestBeforeCall = $this->httpService?->getLastRequest();
+  1409   632x          $this->requestBeforeCall = null === $requestBeforeCall ? null : new SensitiveParameterValue($requestBeforeCall);
+  1410   632x          $originalLocale = Translator::getDefaultLocale();
   1411
   1412                 try {
+  1413   632x              $this->language->apply();
   1414
+  1415   632x              return $callback();
   1416                 } finally {
+  1417   632x              Translator::setDefaultLocale(locale: $originalLocale);
   1418                 }
   1419             }
   1420
   1421             /**
   1422              * Read the request the HTTP service held as its last when the most recent call began.
   1423              *
   1424              * @throws LogicException If the held value is not a PSR-7 request
   1425              *
   1426              * @return HttpRequestInterface|null The request, or null when no call has begun or none had been sent before it
   1427              */
   1428             private function requestBeforeCall(): ?HttpRequestInterface
   1429             {
+  1430    28x          return null === $this->requestBeforeCall ? null : HeldValue::request($this->requestBeforeCall);
   1431             }
   1432
   1433             /**
   1434              * Run one API call of the client as a recorded telemetry operation, in the client's language.
   1435              *
   1436              * Every API method of the client except dsl() runs through here, so this is where a call
   1437              * begins and where it is recorded as an operation: the telemetry service starts the
   1438              * operation before the work and ends it once with the call's outcome, and a streamed
   1439              * result ends its operation when the stream ends. Telemetry never changes the result. The
   1440              * call is marked and run in the client's language as inClientLanguage() describes.
   1441              *
   1442              * @param string                                          $operation The operation name (for example 'check')
   1443              * @param StoreInterface|string                           $store     The store the call targets, or '' for none
   1444              * @param AuthorizationModelInterface|string|null         $model     The model the call targets, if any
   1445              * @param callable(): (FailureInterface|SuccessInterface) $callback  The work of the call
   1446              *
   1447              * @throws Throwable Any exception thrown by the callback is re-thrown after the operation is recorded
   1448              *
   1449              * @return FailureInterface|SuccessInterface The result of the callback
   1450              */
   1451             private function runCall(
   1452                 string $operation,
   1453                 StoreInterface | string $store,
   1454                 AuthorizationModelInterface | string | null $model,
   1455                 callable $callback,
   1456             ): FailureInterface | SuccessInterface {
+  1457   616x          return $this->inClientLanguage(fn (): FailureInterface | SuccessInterface => OperationRecorder::record(
+  1458   616x              $this->getTelemetryService(...),
+  1459   616x              $this->telemetry,
+  1460   616x              $operation,
+  1461   616x              $store,
+  1462   616x              $model,
+  1463   616x              $callback,
+  1464   616x          ));
   1465             }
   1466
   1467             /**
   1468              * Run a call on the assertion service for a store as a recorded operation, in the client's language.
   1469              *
   1470              * The service is built for the store inside runCall(). When it cannot be built, for
   1471              * example because the store ID is empty, the call does not run and nothing is sent.
   1472              *
   1473              * @param string                                                                   $operation The operation name
   1474              * @param StoreInterface|string                                                    $store     The store, or its ID
   1475              * @param AuthorizationModelInterface|string                                       $model     The model, or its ID
   1476              * @param callable(AssertionServiceInterface): (FailureInterface|SuccessInterface) $call      The call to make on
   1477              *                                                                                            the service
   1478              *
   1479              * @throws Throwable Anything the call throws, after the language context is restored
   1480              *
   1481              * @return FailureInterface|SuccessInterface The call's result, or a Failure with the ClientThrowable that
   1482              *                                           kept the service from being built
   1483              */
   1484             private function withAssertionService(
   1485                 string $operation,
   1486                 StoreInterface | string $store,
   1487                 AuthorizationModelInterface | string $model,
   1488                 callable $call,
   1489             ): FailureInterface | SuccessInterface {
+  1490    25x          return $this->runCall(
+  1491    25x              $operation,
+  1492    25x              $store,
+  1493    25x              $model,
+  1494    25x              function () use ($store, $call): FailureInterface | SuccessInterface {
   1495                         try {
+  1496    25x                      $assertionService = $this->getAssertionServiceForStore($store);
+  1497     5x                  } catch (ClientThrowable $clientThrowable) {
+  1498     5x                      return new Failure($clientThrowable);
   1499                         }
   1500
+  1501    20x                  return $call($assertionService);
+  1502    25x              },
+  1503    25x          );
   1504             }
   1505         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

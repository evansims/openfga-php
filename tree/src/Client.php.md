[evansims/openfga-php](../../README.md) / [src](README.md) / `Client.php`

# `src/Client.php`

**100.0%** of lines covered: 455 of 455.

[View on GitHub](https://github.com/evansims/openfga-php/blob/8352251b8c127e6a5a3ce16f39105a971ec8e7e1/src/Client.php) at `8352251`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-23 | no change | 100.0% | [#201 fix: model calls return a Failure; never redact the live request; correct docblocks](https://github.com/evansims/openfga-php/pull/201) |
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
     13         use OpenFGA\Exceptions\{ClientThrowable, ConfigurationError, ConfigurationException};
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
     33             ModelServiceInterface,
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
     73             public const string VERSION = '1.8.0';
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
+   215   765x          if ('' === $url) {
+   216     1x              throw ConfigurationError::InvalidUrl->exception(context: ['message' => Translator::trans(Messages::CLIENT_URL_REQUIRED)]);
    217                 }
    218
+   219   764x          if (! self::isValidUrl($url)) {
+   220    32x              throw ConfigurationError::InvalidUrl->exception(context: ['url' => HttpUrl::shown($url)]);
    221                 }
    222
+   223   732x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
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
+   393     6x          return $this->withModelService(
+   394     6x              'createAuthorizationModel',
+   395     6x              $store,
+   396     6x              null,
+   397     6x              static fn (ModelServiceInterface $service): FailureInterface | SuccessInterface => $service
+   398     6x                  ->createModel(
+   399     6x                      typeDefinitions: $typeDefinitions,
+   400     6x                      conditions: $conditions,
+   401     6x                      schemaVersion: $schemaVersion,
+   402     6x                  ),
+   403     6x          );
    404             }
    405
    406             /**
    407              * @inheritDoc
    408              *
    409              * @throws Throwable
    410              */
    411             #[Override]
    412             public function createStore(
    413                 string $name,
    414             ): FailureInterface | SuccessInterface {
+   415     7x          return $this->runCall('createStore', '', null, function () use ($name) {
+   416     7x              $storeService = $this->getStoreService();
    417
+   418     7x              return $storeService->createStore(
+   419     7x                  name: $name,
+   420     7x              );
+   421     7x          });
    422             }
    423
    424             /**
    425              * @inheritDoc
    426              *
    427              * @throws Throwable
    428              */
    429             #[Override]
    430             public function deleteStore(
    431                 StoreInterface | string $store,
    432             ): FailureInterface | SuccessInterface {
+   433     5x          return $this->runCall('deleteStore', $store, null, function () use ($store) {
+   434     5x              $storeService = $this->getStoreService();
+   435     5x              $storeId = self::getStoreId($store);
    436
+   437     5x              return $storeService->deleteStore(
+   438     5x                  storeId: $storeId,
+   439     5x              );
+   440     5x          });
    441             }
    442
    443             /**
    444              * @inheritDoc
    445              *
    446              * @throws Throwable
    447              */
    448             #[Override]
    449             public function dsl(string $dsl): FailureInterface | SuccessInterface
    450             {
+   451    17x          return $this->inClientLanguage(function () use ($dsl) {
    452                     try {
+   453    17x                  $validator = $this->getSchemaValidator();
    454
+   455    17x                  return new Success(value: Transformer::fromDsl(
+   456    17x                      dsl: $dsl,
+   457    17x                      validator: $validator,
+   458    17x                  ));
+   459     6x              } catch (Throwable $throwable) {
+   460     6x                  return new Failure(error: $throwable);
    461                     }
+   462    17x          });
    463             }
    464
    465             /**
    466              * @inheritDoc
    467              *
    468              * @throws Throwable
    469              */
    470             #[Override]
    471             public function executeAssertions(
    472                 StoreInterface | string $store,
    473                 AuthorizationModelInterface | string $model,
    474                 ?AssertionsInterface $assertions = null,
    475             ): FailureInterface | SuccessInterface {
+   476    10x          return $this->withAssertionService(
+   477    10x              'executeAssertions',
+   478    10x              $store,
+   479    10x              $model,
+   480    10x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   481    10x                  ->executeAssertions(
+   482    10x                      authorizationModelId: self::getModelId($model),
+   483    10x                      assertions: $assertions,
+   484    10x                  ),
+   485    10x          );
    486             }
    487
    488             /**
    489              * @inheritDoc
    490              *
    491              * @throws Throwable
    492              */
    493             #[Override]
    494             public function expand(
    495                 StoreInterface | string $store,
    496                 TupleKeyInterface $tuple,
    497                 AuthorizationModelInterface | string | null $model = null,
    498                 ?TupleKeysInterface $contextualTuples = null,
    499                 ?Consistency $consistency = null,
    500             ): FailureInterface | SuccessInterface {
+   501     5x          return $this->runCall('expand', $store, $model, function () use (
+   502     5x              $store,
+   503     5x              $tuple,
+   504     5x              $model,
+   505     5x              $contextualTuples,
+   506     5x              $consistency,
+   507     5x          ) {
+   508     5x              $authorizationService = $this->getAuthorizationService();
    509
+   510     5x              return $authorizationService->expand(
+   511     5x                  store: $store,
+   512     5x                  tupleKey: $tuple,
+   513     5x                  model: $model,
+   514     5x                  contextualTuples: $contextualTuples,
+   515     5x                  consistency: $consistency,
+   516     5x              );
+   517     5x          });
    518             }
    519
    520             /**
    521              * @inheritDoc
    522              *
    523              * @throws Throwable
    524              */
    525             #[Override]
    526             public function getAssertionStatistics(
    527                 StoreInterface | string $store,
    528                 AuthorizationModelInterface | string $model,
    529             ): FailureInterface | SuccessInterface {
+   530     4x          return $this->withAssertionService(
+   531     4x              'getAssertionStatistics',
+   532     4x              $store,
+   533     4x              $model,
+   534     4x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   535     4x                  ->getAssertionStatistics(
+   536     4x                      store: $store,
+   537     4x                      authorizationModelId: self::getModelId($model),
+   538     4x                  ),
+   539     4x          );
    540             }
    541
    542             /**
    543              * @inheritDoc
    544              *
    545              * @throws Throwable
    546              */
    547             #[Override]
    548             public function getAuthorizationModel(
    549                 StoreInterface | string $store,
    550                 AuthorizationModelInterface | string $model,
    551             ): FailureInterface | SuccessInterface {
+   552    10x          return $this->withModelService(
+   553    10x              'getAuthorizationModel',
+   554    10x              $store,
+   555    10x              $model,
+   556    10x              static fn (ModelServiceInterface $service): FailureInterface | SuccessInterface => $service
+   557    10x                  ->findModel(
+   558    10x                      modelId: self::getModelId($model),
+   559    10x                  ),
+   560    10x          );
    561             }
    562
    563             /**
    564              * Get the configured language for i18n translations.
    565              *
    566              * @return string The configured language code
    567              */
    568             public function getLanguage(): string
    569             {
+   570     3x          return $this->language->locale();
    571             }
    572
    573             /**
    574              * Get the configured language enum for type-safe access.
    575              *
    576              * Returns the Language enum representing the currently configured
    577              * language, providing access to language metadata and type-safe operations.
    578              *
    579              * @return Language The configured language enum
    580              */
    581             public function getLanguageEnum(): Language
    582             {
+   583     1x          return $this->language;
    584             }
    585
    586             /**
    587              * @inheritDoc
    588              *
    589              * @throws LogicException If HTTP service is not available
    590              */
    591             #[Override]
    592             public function getLastRequest(): ?HttpRequestInterface
    593             {
+   594    34x          $request = $this->getHttpService()->getLastRequest();
    595
+   596    34x          return $request === $this->requestBeforeCall() ? null : $request;
    597             }
    598
    599             /**
    600              * @inheritDoc
    601              *
    602              * @throws LogicException If HTTP service is not available
    603              */
    604             #[Override]
    605             public function getLastResponse(): ?HttpResponseInterface
    606             {
+   607    19x          if (null === $this->getLastRequest()) {
+   608     6x              return null;
    609                 }
    610
+   611    15x          return $this->getHttpService()->getLastResponse();
    612             }
    613
    614             /**
    615              * @inheritDoc
    616              *
    617              * @throws Throwable
    618              */
    619             #[Override]
    620             public function getStore(
    621                 StoreInterface | string $store,
    622             ): FailureInterface | SuccessInterface {
+   623    18x          return $this->runCall('getStore', $store, null, function () use ($store) {
+   624    18x              $storeService = $this->getStoreService();
+   625    18x              $storeId = self::getStoreId($store);
    626
+   627    18x              return $storeService->findStore(
+   628    18x                  storeId: $storeId,
+   629    18x              );
+   630    18x          });
    631             }
    632
    633             /**
    634              * @inheritDoc
    635              *
    636              * @throws Throwable
    637              */
    638             #[Override]
    639             public function getTupleStatistics(
    640                 StoreInterface | string $store,
    641                 ?int $maxItems = null,
    642             ): FailureInterface | SuccessInterface {
+   643     9x          return $this->runCall('getTupleStatistics', $store, null, function () use ($store, $maxItems) {
+   644     9x              $tupleService = $this->getTupleService();
    645
+   646     9x              return $tupleService->getStatistics(
+   647     9x                  store: $store,
+   648     9x                  maxItems: $maxItems,
+   649     9x              );
+   650     9x          });
    651             }
    652
    653             /**
    654              * @inheritDoc
    655              *
    656              * @throws Throwable
    657              */
    658             #[Override]
    659             public function listAuthorizationModels(
    660                 StoreInterface | string $store,
    661                 ?string $continuationToken = null,
    662                 ?int $pageSize = null,
    663             ): FailureInterface | SuccessInterface {
+   664    29x          return $this->withModelService(
+   665    29x              'listAuthorizationModels',
+   666    29x              $store,
+   667    29x              null,
+   668    29x              static fn (ModelServiceInterface $service): FailureInterface | SuccessInterface => $service
+   669    29x                  ->listModels(
+   670    29x                      continuationToken: $continuationToken,
+   671    29x                      pageSize: $pageSize,
+   672    29x                  ),
+   673    29x          );
    674             }
    675
    676             /**
    677              * @inheritDoc
    678              *
    679              * @throws Throwable
    680              */
    681             #[Override]
    682             public function listObjects(
    683                 StoreInterface | string $store,
    684                 AuthorizationModelInterface | string | null $model,
    685                 string $type,
    686                 string $relation,
    687                 string $user,
    688                 ?object $context = null,
    689                 ?TupleKeysInterface $contextualTuples = null,
    690                 ?Consistency $consistency = null,
    691             ): FailureInterface | SuccessInterface {
+   692     5x          return $this->runCall('listObjects', $store, $model, function () use (
+   693     5x              $store,
+   694     5x              $model,
+   695     5x              $type,
+   696     5x              $relation,
+   697     5x              $user,
+   698     5x              $context,
+   699     5x              $contextualTuples,
+   700     5x              $consistency,
+   701     5x          ) {
+   702     5x              $authorizationService = $this->getAuthorizationService();
    703
+   704     5x              return $authorizationService->listObjects(
+   705     5x                  store: $store,
+   706     5x                  model: $model,
+   707     5x                  type: $type,
+   708     5x                  relation: $relation,
+   709     5x                  user: $user,
+   710     5x                  context: $context,
+   711     5x                  contextualTuples: $contextualTuples,
+   712     5x                  consistency: $consistency,
+   713     5x              );
+   714     5x          });
    715             }
    716
    717             /**
    718              * @inheritDoc
    719              *
    720              * @throws Throwable
    721              */
    722             #[Override]
    723             public function listStores(
    724                 ?string $continuationToken = null,
    725                 ?int $pageSize = null,
    726                 ?string $name = null,
    727             ): FailureInterface | SuccessInterface {
+   728   271x          return $this->runCall('listStores', '', null, function () use ($continuationToken, $pageSize, $name) {
+   729   271x              $storeService = $this->getStoreService();
    730
    731                     // Always use the pagination-aware method that returns ListStoresResponse
+   732   271x              return $storeService->listStores(
+   733   271x                  continuationToken: $continuationToken,
+   734   271x                  pageSize: $pageSize,
+   735   271x                  name: $name,
+   736   271x              );
+   737   271x          });
    738             }
    739
    740             /**
    741              * @inheritDoc
    742              *
    743              * @throws Throwable
    744              */
    745             #[Override]
    746             public function listTupleChanges(
    747                 StoreInterface | string $store,
    748                 ?string $continuationToken = null,
    749                 ?int $pageSize = null,
    750                 ?string $type = null,
    751                 ?DateTimeImmutable $startTime = null,
    752             ): FailureInterface | SuccessInterface {
+   753    22x          return $this->runCall('listTupleChanges', $store, null, function () use (
+   754    22x              $store,
+   755    22x              $continuationToken,
+   756    22x              $pageSize,
+   757    22x              $type,
+   758    22x              $startTime,
+   759    22x          ) {
+   760    22x              $tupleService = $this->getTupleService();
    761
+   762    22x              return $tupleService->listChanges(
+   763    22x                  store: $store,
+   764    22x                  type: $type,
+   765    22x                  startTime: $startTime,
+   766    22x                  continuationToken: $continuationToken,
+   767    22x                  pageSize: $pageSize,
+   768    22x              );
+   769    22x          });
    770             }
    771
    772             /**
    773              * @inheritDoc
    774              *
    775              * @throws Throwable
    776              */
    777             #[Override]
    778             public function listUsers(
    779                 StoreInterface | string $store,
    780                 AuthorizationModelInterface | string | null $model,
    781                 string $object,
    782                 string $relation,
    783                 UserTypeFiltersInterface $userFilters,
    784                 ?object $context = null,
    785                 ?TupleKeysInterface $contextualTuples = null,
    786                 ?Consistency $consistency = null,
    787             ): FailureInterface | SuccessInterface {
+   788     6x          return $this->runCall('listUsers', $store, $model, function () use (
+   789     6x              $store,
+   790     6x              $model,
+   791     6x              $object,
+   792     6x              $relation,
+   793     6x              $userFilters,
+   794     6x              $context,
+   795     6x              $contextualTuples,
+   796     6x              $consistency,
+   797     6x          ) {
+   798     6x              $authorizationService = $this->getAuthorizationService();
    799
+   800     6x              return $authorizationService->listUsers(
+   801     6x                  store: $store,
+   802     6x                  model: $model,
+   803     6x                  object: $object,
+   804     6x                  relation: $relation,
+   805     6x                  userFilters: $userFilters,
+   806     6x                  context: $context,
+   807     6x                  contextualTuples: $contextualTuples,
+   808     6x                  consistency: $consistency,
+   809     6x              );
+   810     6x          });
    811             }
    812
    813             /**
    814              * @inheritDoc
    815              *
    816              * @throws Throwable
    817              */
    818             #[Override]
    819             public function readAssertions(
    820                 StoreInterface | string $store,
    821                 AuthorizationModelInterface | string $model,
    822             ): FailureInterface | SuccessInterface {
+   823     6x          return $this->withAssertionService(
+   824     6x              'readAssertions',
+   825     6x              $store,
+   826     6x              $model,
+   827     6x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   828     6x                  ->readAssertions(
+   829     6x                      authorizationModelId: self::getModelId($model),
+   830     6x                  ),
+   831     6x          );
    832             }
    833
    834             /**
    835              * @inheritDoc
    836              *
    837              * @throws Throwable
    838              */
    839             #[Override]
    840             public function readTuples(
    841                 StoreInterface | string $store,
    842                 ?TupleKeyInterface $tuple = null,
    843                 ?string $continuationToken = null,
    844                 ?int $pageSize = null,
    845                 ?Consistency $consistency = null,
    846             ): FailureInterface | SuccessInterface {
+   847    36x          return $this->runCall('readTuples', $store, null, function () use (
+   848    36x              $store,
+   849    36x              $tuple,
+   850    36x              $continuationToken,
+   851    36x              $pageSize,
+   852    36x              $consistency,
+   853    36x          ) {
+   854    36x              $tupleService = $this->getTupleService();
    855
+   856    36x              return $tupleService->read(
+   857    36x                  store: $store,
+   858    36x                  tupleKey: $tuple,
+   859    36x                  continuationToken: $continuationToken,
+   860    36x                  pageSize: $pageSize,
+   861    36x                  consistency: $consistency,
+   862    36x              );
+   863    36x          });
    864             }
    865
    866             /**
    867              * @inheritDoc
    868              *
    869              * @throws Throwable If request processing fails
    870              */
    871             #[Override]
    872             public function streamedListObjects(
    873                 StoreInterface | string $store,
    874                 AuthorizationModelInterface | string | null $model,
    875                 string $type,
    876                 string $relation,
    877                 string $user,
    878                 ?object $context = null,
    879                 ?TupleKeysInterface $contextualTuples = null,
    880                 ?Consistency $consistency = null,
    881             ): FailureInterface | SuccessInterface {
+   882    24x          return $this->runCall('streamedListObjects', $store, $model, function () use (
+   883    24x              $store,
+   884    24x              $model,
+   885    24x              $type,
+   886    24x              $relation,
+   887    24x              $user,
+   888    24x              $context,
+   889    24x              $contextualTuples,
+   890    24x              $consistency,
+   891    24x          ) {
+   892    24x              $authorizationService = $this->getAuthorizationService();
    893
+   894    24x              return $authorizationService->streamedListObjects(
+   895    24x                  store: $store,
+   896    24x                  model: $model,
+   897    24x                  type: $type,
+   898    24x                  relation: $relation,
+   899    24x                  user: $user,
+   900    24x                  context: $context,
+   901    24x                  contextualTuples: $contextualTuples,
+   902    24x                  consistency: $consistency,
+   903    24x              );
+   904    24x          });
    905             }
    906
    907             /**
    908              * @inheritDoc
    909              *
    910              * @throws Throwable
    911              */
    912             #[Override]
    913             public function tupleExists(
    914                 StoreInterface | string $store,
    915                 TupleKeyInterface $tuple,
    916             ): FailureInterface | SuccessInterface {
+   917    11x          return $this->runCall('tupleExists', $store, null, function () use ($store, $tuple) {
+   918    11x              $tupleService = $this->getTupleService();
    919
+   920    11x              return $tupleService->exists(
+   921    11x                  store: $store,
+   922    11x                  user: $tuple->getUser(),
+   923    11x                  relation: $tuple->getRelation(),
+   924    11x                  object: $tuple->getObject(),
+   925    11x              );
+   926    11x          });
    927             }
    928
    929             /**
    930              * @inheritDoc
    931              *
    932              * @throws Throwable
    933              */
    934             #[Override]
    935             public function writeAssertions(
    936                 StoreInterface | string $store,
    937                 AuthorizationModelInterface | string $model,
    938                 AssertionsInterface $assertions,
    939             ): FailureInterface | SuccessInterface {
+   940     5x          return $this->withAssertionService(
+   941     5x              'writeAssertions',
+   942     5x              $store,
+   943     5x              $model,
+   944     5x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   945     5x                  ->writeAssertions(
+   946     5x                      authorizationModelId: self::getModelId($model),
+   947     5x                      assertions: $assertions,
+   948     5x                  ),
+   949     5x          );
    950             }
    951
    952             /**
    953              * @inheritDoc
    954              *
    955              * @throws Throwable
    956              */
    957             #[Override]
    958             public function writeTuples(
    959                 StoreInterface | string $store,
    960                 AuthorizationModelInterface | string | null $model = null,
    961                 ?TupleKeysInterface $writes = null,
    962                 ?TupleKeysInterface $deletes = null,
    963                 bool $transactional = true,
    964                 int $maxParallelRequests = 1,
    965                 int $maxTuplesPerChunk = 100,
    966                 int $maxRetries = 0,
    967                 float $retryDelaySeconds = 1.0,
    968                 bool $stopOnFirstError = false,
    969                 ?OnDuplicateWrites $onDuplicateWrites = null,
    970                 ?OnMissingDeletes $onMissingDeletes = null,
    971             ): FailureInterface | SuccessInterface {
+   972    84x          return $this->runCall('writeTuples', $store, $model, function () use (
+   973    84x              $store,
+   974    84x              $model,
+   975    84x              $writes,
+   976    84x              $deletes,
+   977    84x              $transactional,
+   978    84x              $maxParallelRequests,
+   979    84x              $maxTuplesPerChunk,
+   980    84x              $maxRetries,
+   981    84x              $retryDelaySeconds,
+   982    84x              $stopOnFirstError,
+   983    84x              $onDuplicateWrites,
+   984    84x              $onMissingDeletes,
+   985    84x          ) {
+   986    84x              $tupleService = $this->getTupleService();
    987
+   988    84x              return $tupleService->writeBatch(
+   989    84x                  store: $store,
+   990    84x                  model: $model,
+   991    84x                  writes: $writes,
+   992    84x                  deletes: $deletes,
+   993    84x                  transactional: $transactional,
+   994    84x                  maxParallelRequests: $maxParallelRequests,
+   995    84x                  maxTuplesPerChunk: $maxTuplesPerChunk,
+   996    84x                  maxRetries: $maxRetries,
+   997    84x                  retryDelaySeconds: $retryDelaySeconds,
+   998    84x                  stopOnFirstError: $stopOnFirstError,
+   999    84x                  onDuplicateWrites: $onDuplicateWrites,
+  1000    84x                  onMissingDeletes: $onMissingDeletes,
+  1001    84x              );
+  1002    84x          });
   1003             }
   1004
   1005             /**
   1006              * Get the authorization model ID from a given authorization model.
   1007              *
   1008              * If an instance of AuthorizationModelInterface is provided, the ID will be
   1009              * retrieved from the object using the getId() method. Otherwise, the value
   1010              * will be used as the authorization model ID.
   1011              *
   1012              * @param  AuthorizationModelInterface|string $model the authorization model to get the ID from
   1013              * @return string                             the authorization model ID
   1014              */
   1015             private static function getModelId(AuthorizationModelInterface | string $model): string
   1016             {
+  1017    29x          if ($model instanceof AuthorizationModelInterface) {
+  1018     3x              return $model->getId();
   1019                 }
   1020
+  1021    26x          return $model;
   1022             }
   1023
   1024             /**
   1025              * Get the store ID from the given store.
   1026              *
   1027              * If the given store is an instance of StoreInterface, the ID will be retrieved
   1028              * from the object using the getId() method. Otherwise, the given value will be
   1029              * used as the store ID.
   1030              *
   1031              * @param  StoreInterface|string $store the store to get the ID from
   1032              * @return string                the store ID
   1033              */
   1034             private static function getStoreId(StoreInterface | string $store): string
   1035             {
+  1036    92x          if ($store instanceof StoreInterface) {
+  1037     3x              return $store->getId();
   1038                 }
   1039
+  1040    89x          return $store;
   1041             }
   1042
   1043             /**
   1044              * Check that a base URL is a plain http or https URL.
   1045              *
   1046              * The URL is valid when HttpUrl accepts it (no whitespace or control character, an http
   1047              * or https scheme and a non-empty host) and it carries no user info, query string or fragment.
   1048              *
   1049              * @param  string $url The configured base URL (for example 'https://api.fga.example/fga')
   1050              * @return bool   True when the client can use the URL as its base
   1051              */
   1052             private static function isValidUrl(#[SensitiveParameter] string $url): bool
   1053             {
+  1054   764x          $parts = HttpUrl::parse($url);
   1055
+  1056   764x          return null !== $parts
+  1057   764x              && ! isset($parts['user'])
+  1058   764x              && ! isset($parts['pass'])
+  1059   764x              && ! isset($parts['query'])
+  1060   764x              && ! isset($parts['fragment']);
   1061             }
   1062
   1063             /**
   1064              * Create authentication service.
   1065              *
   1066              * @throws LogicException If required services are not available
   1067              */
   1068             private function createAuthenticationService(): AuthenticationServiceInterface
   1069             {
+  1070   636x          $telemetryService = $this->getTelemetryService();
   1071
+  1072   636x          return new AuthenticationService(
+  1073   636x              $this->authentication,
+  1074   636x              $telemetryService,
+  1075   636x          );
   1076             }
   1077
   1078             /**
   1079              * Create authorization service.
   1080              *
   1081              * @throws LogicException If required services are not available
   1082              */
   1083             private function createAuthorizationService(): AuthorizationService
   1084             {
+  1085    95x          $httpService = $this->getHttpService();
   1086
+  1087    95x          return new AuthorizationService($httpService);
   1088             }
   1089
   1090             /**
   1091              * Create HTTP service.
   1092              *
   1093              * @throws LogicException If required services are not available
   1094              */
   1095             private function createHttpService(): HttpService
   1096             {
+  1097   641x          $eventDispatcher = $this->getEventDispatcher();
+  1098   641x          $authenticationService = $this->getAuthenticationService();
   1099
+  1100   641x          $requestManager = new RequestManager(
+  1101   641x              url: $this->url,
+  1102   641x              maxRetries: max(0, min($this->httpMaxRetries ?? 3, 15)),
+  1103   641x              authorizationHeader: null, // Authorization header will be resolved dynamically via authenticationService
+  1104   641x              httpClient: $this->httpClient(),
+  1105   641x              httpResponseFactory: $this->httpResponseFactory,
+  1106   641x              httpStreamFactory: $this->httpStreamFactory,
+  1107   641x              httpRequestFactory: $this->httpRequestFactory,
+  1108   641x              telemetry: $this->telemetry,
+  1109   641x              retryStrategy: $this->retryStrategy,
+  1110   641x              authenticationService: $authenticationService,
+  1111   641x              maxRetryAfterWait: $this->httpMaxRetryAfterWait,
+  1112   641x          );
   1113
+  1114   641x          return new HttpService(
+  1115   641x              requestManager: $requestManager,
+  1116   641x              eventDispatcher: $eventDispatcher,
+  1117   641x              maxResponseBytes: max(1, $this->httpMaxResponseBytes),
+  1118   641x          );
   1119             }
   1120
   1121             /**
   1122              * Create store repository.
   1123              *
   1124              * @throws ClientThrowable
   1125              * @throws LogicException      If required services are not available
   1126              * @throws ReflectionException
   1127              */
   1128             private function createStoreRepository(): HttpStoreRepository
   1129             {
+  1130   298x          $httpService = $this->getHttpService();
+  1131   298x          $validator = $this->getSchemaValidator();
   1132
+  1133   298x          return new HttpStoreRepository($httpService, $validator);
   1134             }
   1135
   1136             /**
   1137              * Create store service.
   1138              *
   1139              * @throws LogicException If required services are not available
   1140              */
   1141             private function createStoreService(): StoreService
   1142             {
+  1143   298x          $storeRepository = $this->getStoreRepository();
   1144
+  1145   298x          return new StoreService($storeRepository);
   1146             }
   1147
   1148             /**
   1149              * Create the telemetry service.
   1150              *
   1151              * The service dispatches operation events through the client's event dispatcher, so the
   1152              * client's telemetry listener hears them. Nothing is registered on the dispatcher you pass.
   1153              *
   1154              * @throws LogicException If required services are not available
   1155              */
   1156             private function createTelemetryService(): TelemetryServiceInterface
   1157             {
+  1158   666x          return new EventAwareTelemetryService(
+  1159   666x              $this->telemetry,
+  1160   666x              $this->getEventDispatcher(),
+  1161   666x          );
   1162             }
   1163
   1164             /**
   1165              * Create tuple repository.
   1166              *
   1167              * @throws ClientThrowable
   1168              * @throws LogicException      If required services are not available
   1169              * @throws ReflectionException
   1170              */
   1171             private function createTupleRepository(): HttpTupleRepository
   1172             {
+  1173   162x          $httpService = $this->getHttpService();
+  1174   162x          $tupleFilterService = $this->getTupleFilterService();
+  1175   162x          $validator = $this->getSchemaValidator();
   1176
+  1177   162x          return new HttpTupleRepository($httpService, $tupleFilterService, $validator);
   1178             }
   1179
   1180             /**
   1181              * Build an assertion service for the specified store.
   1182              *
   1183              * @param StoreInterface|string $store The store to build the service for
   1184              *
   1185              * @throws ClientThrowable
   1186              * @throws LogicException      If the service is not available
   1187              * @throws ReflectionException
   1188              */
   1189             private function getAssertionServiceForStore(StoreInterface | string $store): AssertionService
   1190             {
+  1191    25x          return new AssertionService(
+  1192    25x              assertionRepository: new HttpAssertionRepository(
+  1193    25x                  httpService: $this->getHttpService(),
+  1194    25x                  validator: $this->getSchemaValidator(),
+  1195    25x                  storeId: self::getStoreId($store),
+  1196    25x              ),
+  1197    25x              language: $this->language,
+  1198    25x              authorizationService: $this->getAuthorizationService(),
+  1199    25x              storeId: self::getStoreId($store),
+  1200    25x              modelRepository: $this->getModelRepositoryForStore($store),
+  1201    25x          );
   1202             }
   1203
   1204             /**
   1205              * Get the authentication service instance.
   1206              *
   1207              * @throws LogicException If required services are not available
   1208              */
   1209             private function getAuthenticationService(): AuthenticationServiceInterface
   1210             {
+  1211   641x          return $this->authenticationService ??= $this->createAuthenticationService();
   1212             }
   1213
   1214             /**
   1215              * Get the authorization service instance.
   1216              *
   1217              * @throws LogicException If the service is not available
   1218              */
   1219             private function getAuthorizationService(): AuthorizationServiceInterface
   1220             {
+  1221    95x          return $this->authorizationService ??= $this->createAuthorizationService();
   1222             }
   1223
   1224             /**
   1225              * Get the event dispatcher the client dispatches its own events through.
   1226              *
   1227              * It hands each of the client's HTTP and operation events to the client's telemetry
   1228              * listener, then to the dispatcher you passed (or a new one). The client's telemetry
   1229              * listener therefore hears this client's events only, and nothing is added to your
   1230              * dispatcher, so clients that share one dispatcher do not record each other's events.
   1231              */
   1232             private function getEventDispatcher(): EventDispatcherInterface
   1233             {
+  1234   667x          return $this->telemetryEventDispatcher ??= new TelemetryEventDispatcher(
+  1235   667x              $this->eventDispatcher ?? new EventDispatcher,
+  1236   667x              $this->getTelemetryListener(),
+  1237   667x          );
   1238             }
   1239
   1240             /**
   1241              * Get the HTTP service instance.
   1242              *
   1243              * @throws LogicException If the service is not available
   1244              */
   1245             private function getHttpService(): HttpServiceInterface
   1246             {
+  1247   646x          return $this->httpService ??= $this->createHttpService();
   1248             }
   1249
   1250             /**
   1251              * Build a model repository for the specified store.
   1252              *
   1253              * @param StoreInterface|string $store The store the repository reads and writes models in
   1254              *
   1255              * @throws ClientThrowable     If repository creation fails
   1256              * @throws LogicException      If the service is not available
   1257              * @throws ReflectionException If repository creation fails
   1258              */
   1259             private function getModelRepositoryForStore(StoreInterface | string $store): HttpModelRepository
   1260             {
+  1261    69x          return new HttpModelRepository(
+  1262    69x              httpService: $this->getHttpService(),
+  1263    69x              validator: $this->getSchemaValidator(),
+  1264    69x              storeId: self::getStoreId($store),
+  1265    69x          );
   1266             }
   1267
   1268             /**
   1269              * Build a model service for the specified store.
   1270              *
   1271              * @param StoreInterface|string $store The store to build the service for
   1272              *
   1273              * @throws ClientThrowable     If repository creation fails
   1274              * @throws LogicException      If the service is not available
   1275              * @throws ReflectionException If repository creation fails
   1276              */
   1277             private function getModelServiceForStore(StoreInterface | string $store): ModelService
   1278             {
+  1279    45x          return new ModelService(
+  1280    45x              modelRepository: $this->getModelRepositoryForStore($store),
+  1281    45x              language: $this->language,
+  1282    45x          );
   1283             }
   1284
   1285             /**
   1286              * Get the schema validator instance.
   1287              *
   1288              * @throws ClientThrowable
   1289              * @throws InvalidArgumentException
   1290              * @throws ReflectionException
   1291              */
   1292             private function getSchemaValidator(): SchemaValidatorInterface
   1293             {
+  1294   592x          if (! $this->schemaValidator instanceof SchemaValidatorInterface) {
+  1295   591x              $this->schemaValidator = AuthorizationModelSchemas::register(new SchemaValidator);
   1296                 }
   1297
+  1298   592x          return $this->schemaValidator;
   1299             }
   1300
   1301             /**
   1302              * Get the store repository instance.
   1303              *
   1304              * @throws LogicException If required services are not available
   1305              */
   1306             private function getStoreRepository(): StoreRepositoryInterface
   1307             {
+  1308   298x          return $this->storeRepository ??= $this->createStoreRepository();
   1309             }
   1310
   1311             /**
   1312              * Get the store service instance.
   1313              *
   1314              * @throws LogicException If the service is not available
   1315              */
   1316             private function getStoreService(): StoreServiceInterface
   1317             {
+  1318   299x          return $this->storeService ??= $this->createStoreService();
   1319             }
   1320
   1321             /**
   1322              * Get the telemetry listener instance.
   1323              */
   1324             private function getTelemetryListener(): TelemetryEventListenerInterface
   1325             {
+  1326   667x          return $this->telemetryListener ??= new TelemetryEventListener($this->telemetry);
   1327             }
   1328
   1329             /**
   1330              * Get the telemetry service instance.
   1331              *
   1332              * @throws LogicException If required services are not available
   1333              */
   1334             private function getTelemetryService(): TelemetryServiceInterface
   1335             {
+  1336   667x          return $this->telemetryService ??= $this->createTelemetryService();
   1337             }
   1338
   1339             /**
   1340              * Get the tuple filter service instance.
   1341              */
   1342             private function getTupleFilterService(): TupleFilterServiceInterface
   1343             {
+  1344   162x          return $this->tupleFilterService ??= new TupleFilterService;
   1345             }
   1346
   1347             /**
   1348              * Get the tuple repository instance.
   1349              *
   1350              * @throws LogicException If required services are not available
   1351              */
   1352             private function getTupleRepository(): TupleRepositoryInterface
   1353             {
+  1354   162x          return $this->tupleRepository ??= $this->createTupleRepository();
   1355             }
   1356
   1357             /**
   1358              * Get the tuple service instance, which every store shares.
   1359              *
   1360              * @throws LogicException If the service is not available
   1361              */
   1362             private function getTupleService(): TupleService
   1363             {
+  1364   162x          return $this->tupleService ??= new TupleService(
+  1365   162x              tupleRepository: $this->getTupleRepository(),
+  1366   162x              language: $this->language,
+  1367   162x          );
   1368             }
   1369
   1370             /**
   1371              * Read the PSR-18 client given to the constructor out of its SensitiveParameterValue.
   1372              *
   1373              * @throws LogicException If the held value is not a PSR-18 client
   1374              *
   1375              * @return HttpClientInterface|null The HTTP client you supplied, or null when the client discovers one
   1376              */
   1377             private function httpClient(): ?HttpClientInterface
   1378             {
+  1379   648x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
   1380             }
   1381
   1382             /**
   1383              * Mark where a call of the client begins, and run it in the client's language.
   1384              *
   1385              * It records the request the HTTP service holds as its last, without building the
   1386              * service, so getLastRequest() and getLastResponse() report null until the call sends a
   1387              * request. It then sets the Translator's default locale to the client's configured
   1388              * language, runs the callback, and restores the original default locale, so any
   1389              * translation made during the call uses the client's language.
   1390              *
   1391              * @template T
   1392              *
   1393              * @param callable(): T $callback The work of the call, run with the client's language as the default locale
   1394              *
   1395              * @throws Throwable Any exception thrown by the callback is re-thrown after cleanup
   1396              *
   1397              * @return T The result of the callback
   1398              */
   1399             private function inClientLanguage(callable $callback): mixed
   1400             {
+  1401   682x          $requestBeforeCall = $this->httpService?->getLastRequest();
+  1402   682x          $this->requestBeforeCall = null === $requestBeforeCall ? null : new SensitiveParameterValue($requestBeforeCall);
+  1403   682x          $originalLocale = Translator::getDefaultLocale();
   1404
   1405                 try {
+  1406   682x              $this->language->apply();
   1407
+  1408   682x              return $callback();
   1409                 } finally {
+  1410   682x              Translator::setDefaultLocale(locale: $originalLocale);
   1411                 }
   1412             }
   1413
   1414             /**
   1415              * Read the request the HTTP service held as its last when the most recent call began.
   1416              *
   1417              * @throws LogicException If the held value is not a PSR-7 request
   1418              *
   1419              * @return HttpRequestInterface|null The request, or null when no call has begun or none had been sent before it
   1420              */
   1421             private function requestBeforeCall(): ?HttpRequestInterface
   1422             {
+  1423    34x          return null === $this->requestBeforeCall ? null : HeldValue::request($this->requestBeforeCall);
   1424             }
   1425
   1426             /**
   1427              * Run one API call of the client as a recorded telemetry operation, in the client's language.
   1428              *
   1429              * Every API method of the client except dsl() runs through here, so this is where a call
   1430              * begins and where it is recorded as an operation: the telemetry service starts the
   1431              * operation before the work and ends it once with the call's outcome, and a streamed
   1432              * result ends its operation when the stream ends. Telemetry never changes the result. The
   1433              * call is marked and run in the client's language as inClientLanguage() describes.
   1434              *
   1435              * @param string                                          $operation The operation name (for example 'check')
   1436              * @param StoreInterface|string                           $store     The store the call targets, or '' for none
   1437              * @param AuthorizationModelInterface|string|null         $model     The model the call targets, if any
   1438              * @param callable(): (FailureInterface|SuccessInterface) $callback  The work of the call
   1439              *
   1440              * @throws Throwable Any exception thrown by the callback is re-thrown after the operation is recorded
   1441              *
   1442              * @return FailureInterface|SuccessInterface The result of the callback
   1443              */
   1444             private function runCall(
   1445                 string $operation,
   1446                 StoreInterface | string $store,
   1447                 AuthorizationModelInterface | string | null $model,
   1448                 callable $callback,
   1449             ): FailureInterface | SuccessInterface {
+  1450   666x          return $this->inClientLanguage(fn (): FailureInterface | SuccessInterface => OperationRecorder::record(
+  1451   666x              $this->getTelemetryService(...),
+  1452   666x              $this->telemetry,
+  1453   666x              $operation,
+  1454   666x              $store,
+  1455   666x              $model,
+  1456   666x              $callback,
+  1457   666x          ));
   1458             }
   1459
   1460             /**
   1461              * Run a call on the assertion service for a store as a recorded operation, in the client's language.
   1462              *
   1463              * The service is built for the store inside runCall(). When it cannot be built, for
   1464              * example because the store ID is empty, the call does not run and nothing is sent.
   1465              *
   1466              * @param string                                                                   $operation The operation name
   1467              * @param StoreInterface|string                                                    $store     The store, or its ID
   1468              * @param AuthorizationModelInterface|string                                       $model     The model, or its ID
   1469              * @param callable(AssertionServiceInterface): (FailureInterface|SuccessInterface) $call      The call to make on
   1470              *                                                                                            the service
   1471              *
   1472              * @throws Throwable Anything the call throws, after the language context is restored
   1473              *
   1474              * @return FailureInterface|SuccessInterface The call's result, or a Failure with the ClientThrowable that
   1475              *                                           kept the service from being built
   1476              */
   1477             private function withAssertionService(
   1478                 string $operation,
   1479                 StoreInterface | string $store,
   1480                 AuthorizationModelInterface | string $model,
   1481                 callable $call,
   1482             ): FailureInterface | SuccessInterface {
+  1483    25x          return $this->runCall(
+  1484    25x              $operation,
+  1485    25x              $store,
+  1486    25x              $model,
+  1487    25x              function () use ($store, $call): FailureInterface | SuccessInterface {
   1488                         try {
+  1489    25x                      $assertionService = $this->getAssertionServiceForStore($store);
+  1490     5x                  } catch (ClientThrowable $clientThrowable) {
+  1491     5x                      return new Failure($clientThrowable);
   1492                         }
   1493
+  1494    20x                  return $call($assertionService);
+  1495    25x              },
+  1496    25x          );
   1497             }
   1498
   1499             /**
   1500              * Run a call on the model service for a store as a recorded operation, in the client's language.
   1501              *
   1502              * The service is built for the store inside runCall(). When it cannot be built, for
   1503              * example because the store ID is empty, the call does not run and nothing is sent.
   1504              *
   1505              * @param string                                                               $operation The operation name
   1506              * @param StoreInterface|string                                                $store     The store, or its ID
   1507              * @param AuthorizationModelInterface|string|null                              $model     The model the call
   1508              *                                                                                        targets, if any
   1509              * @param callable(ModelServiceInterface): (FailureInterface|SuccessInterface) $call      The call to make on
   1510              *                                                                                        the service
   1511              *
   1512              * @throws Throwable Anything the call throws, after the language context is restored
   1513              *
   1514              * @return FailureInterface|SuccessInterface The call's result, or a Failure with the ClientThrowable that
   1515              *                                           kept the service from being built
   1516              */
   1517             private function withModelService(
   1518                 string $operation,
   1519                 StoreInterface | string $store,
   1520                 AuthorizationModelInterface | string | null $model,
   1521                 callable $call,
   1522             ): FailureInterface | SuccessInterface {
+  1523    45x          return $this->runCall(
+  1524    45x              $operation,
+  1525    45x              $store,
+  1526    45x              $model,
+  1527    45x              function () use ($store, $call): FailureInterface | SuccessInterface {
   1528                         try {
+  1529    45x                      $modelService = $this->getModelServiceForStore($store);
+  1530     3x                  } catch (ClientThrowable $clientThrowable) {
+  1531     3x                      return new Failure($clientThrowable);
   1532                         }
   1533
+  1534    42x                  return $call($modelService);
+  1535    45x              },
+  1536    45x          );
   1537             }
   1538         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

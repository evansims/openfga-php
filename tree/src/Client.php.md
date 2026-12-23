[evansims/openfga-php](../../README.md) / [src](README.md) / `Client.php`

# `src/Client.php`

**100.0%** of lines covered: 455 of 455.

[View on GitHub](https://github.com/evansims/openfga-php/blob/30d9d7c7fbfc832435c220d05ad46545c90427a9/src/Client.php) at `30d9d7c`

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
    111              * Only the URL is required. Most applications also set the authentication, and leave the
    112              * services, repositories and validator null, so the client creates its own on first use.
    113              *
    114              * @param string                               $url                   The base URL of the OpenFGA API, for example
    115              *                                                                    'http://localhost:8080'
    116              * @param AuthenticationInterface|null         $authentication        How to sign in to the API, for example with a
    117              *                                                                    TokenAuthentication; null, the default, sends no
    118              *                                                                    credentials
    119              * @param Language                             $language              The language of the SDK's own messages, such as
    120              *                                                                    those of exceptions; defaults to English
    121              * @param int<0, max>|null                     $httpMaxRetries        Number of times one request may be sent again
    122              *                                                                    before giving up, from 0 to 15; defaults to 3
    123              *                                                                    (even when null is passed), and 0 turns every
    124              *                                                                    retry off, except the one resend after a 401
    125              *                                                                    with a new client credentials token, which is
    126              *                                                                    not counted here. A request refused with 429
    127              *                                                                    is sent again, and one that is safe to repeat, such
    128              *                                                                    as a check or a listing, also after 408, 422,
    129              *                                                                    502, 503 or 504 and after a transport error.
    130              *                                                                    Transport and response retries share this
    131              *                                                                    budget. Each response retry waits as long as
    132              *                                                                    a readable Retry-After asks, or else as the
    133              *                                                                    retry strategy's getRetryDelay() says, up to
    134              *                                                                    30 seconds. createStore(),
    135              *                                                                    createAuthorizationModel() and a transactional
    136              *                                                                    writeTuples() are sent again only after a 429,
    137              *                                                                    because the server may already have applied
    138              *                                                                    them. A non-transactional writeTuples() sends
    139              *                                                                    each chunk once here and retries it itself
    140              *                                                                    after a 409, 429 or 5xx, up to its own
    141              *                                                                    maxRetries.
    142              * @param HttpClientInterface|null             $httpClient            The PSR-18 HTTP client that sends requests; null,
    143              *                                                                    the default, uses the first one discovery finds
    144              *                                                                    among your installed packages
    145              * @param ResponseFactoryInterface|null        $httpResponseFactory   The PSR-17 factory for responses, which only code
    146              *                                                                    that asks the request manager for it uses: the
    147              *                                                                    client creates no response itself; null, the
    148              *                                                                    default, uses the first one discovery finds
    149              * @param StreamFactoryInterface|null          $httpStreamFactory     The PSR-17 factory for request and response bodies;
    150              *                                                                    null, the default, uses the first one discovery
    151              *                                                                    finds
    152              * @param RequestFactoryInterface|null         $httpRequestFactory    The PSR-17 factory for requests; null, the default,
    153              *                                                                    uses the first one discovery finds
    154              * @param TelemetryInterface|null              $telemetry             The provider that records operations, requests and
    155              *                                                                    retries, for example an OpenTelemetryProvider; null,
    156              *                                                                    the default, records nothing
    157              * @param RetryStrategyInterface|null          $retryStrategy         Runs a request again after a transport error, and
    158              *                                                                    says how long to wait before a retry when the server
    159              *                                                                    names no time; defaults to exponential backoff
    160              * @param EventDispatcherInterface|null        $eventDispatcher       The dispatcher your listeners are registered on,
    161              *                                                                    which receives the client's request and operation
    162              *                                                                    events; defaults to a new one with no listeners
    163              * @param AuthenticationServiceInterface|null  $authenticationService Replaces the service that authorizes requests, and
    164              *                                                                    with it the authentication option
    165              * @param AuthorizationServiceInterface|null   $authorizationService  Replaces the service behind checks, expansions and
    166              *                                                                    the listing of objects and users
    167              * @param HttpServiceInterface|null            $httpService           Replaces the service that sends requests, and with
    168              *                                                                    it the authentication, retry strategy,
    169              *                                                                    authentication service and every option whose name
    170              *                                                                    starts with http; the URL is still validated, but
    171              *                                                                    your service decides where requests go
    172              * @param SchemaValidatorInterface|null        $schemaValidator       Replaces the validator that reads stores, models,
    173              *                                                                    tuples, assertions and AuthZEN answers from
    174              *                                                                    responses, and models from dsl(); checks, expansions
    175              *                                                                    and the listing of objects and users use one of
    176              *                                                                    their own
    177              * @param StoreRepositoryInterface|null        $storeRepository       Replaces the repository the default store service
    178              *                                                                    reads and writes stores with
    179              * @param StoreServiceInterface|null           $storeService          Replaces the service behind the store calls, and
    180              *                                                                    with it the store repository
    181              * @param TelemetryEventListenerInterface|null $telemetryListener     Replaces the listener that turns the client's events
    182              *                                                                    into telemetry; the default one records them with
    183              *                                                                    the telemetry provider
    184              * @param TelemetryServiceInterface|null       $telemetryService      Replaces the service that records each call as an
    185              *                                                                    operation and dispatches its events
    186              * @param TupleFilterServiceInterface|null     $tupleFilterService    Replaces the filter that drops duplicate writes and
    187              *                                                                    deletes before they are sent
    188              * @param TupleRepositoryInterface|null        $tupleRepository       Replaces the repository that reads and writes
    189              *                                                                    tuples, and with it the tuple filter service
    190              * @param int                                  $httpMaxResponseBytes  Largest response body to read, in bytes (for
    191              *                                                                    example 4_194_304); a larger body fails the
    192              *                                                                    call (default 16 MiB). A value below 1 is
    193              *                                                                    treated as 1. Operations whose answers are
    194              *                                                                    always small (check(), writeTuples(),
    195              *                                                                    writeAssertions(), createStore(), getStore(),
    196              *                                                                    deleteStore(), createAuthorizationModel() and
    197              *                                                                    a single AuthZEN evaluation) read at most
    198              *                                                                    1 MiB, or this limit when it is lower. A
    199              *                                                                    streamed list of objects is
    200              *                                                                    read line by line instead, each line up to
    201              *                                                                    1 MiB.
    202              * @param float|null                           $httpMaxRetryAfterWait The most seconds one request may spend waiting
    203              *                                                                    on Retry-After or backoff before resending a
    204              *                                                                    refused response (429, or 408, 422, 502, 503
    205              *                                                                    or 504 for one that is safe to repeat), for
    206              *                                                                    example 2.0. A wait that would go past it ends
    207              *                                                                    retrying and returns the refused response's
    208              *                                                                    failure. An API request and the token requests
    209              *                                                                    made for it share the limit; each further API
    210              *                                                                    request of an SDK call has its own. The default
    211              *                                                                    is 90 seconds. Null sets no limit beyond
    212              *                                                                    httpMaxRetries and the 30-second cap on each
    213              *                                                                    wait; 0 turns off response retries.
    214              *
    215              * @throws ConfigurationException   If the URL is empty, is not an http or https URL with a host, or it carries
    216              *                                  user info, a query, a fragment, whitespace or a control character
    217              * @throws InvalidArgumentException If message translation parameters are invalid
    218              * @throws ReflectionException      If exception location capture fails
    219              *
    220              * @see https://openfga.dev/docs/getting-started/setup-sdk-client Client configuration guide
    221              */
    222             public function __construct(
    223                 #[SensitiveParameter]
    224                 private readonly string $url,
    225                 private readonly ?AuthenticationInterface $authentication = null,
    226                 private readonly Language $language = Language::English,
    227                 private readonly ?int $httpMaxRetries = 3,
    228                 #[SensitiveParameter]
    229                 ?HttpClientInterface $httpClient = null,
    230                 private readonly ?ResponseFactoryInterface $httpResponseFactory = null,
    231                 private readonly ?StreamFactoryInterface $httpStreamFactory = null,
    232                 private readonly ?RequestFactoryInterface $httpRequestFactory = null,
    233                 private readonly ?TelemetryInterface $telemetry = null,
    234                 private readonly ?RetryStrategyInterface $retryStrategy = null,
    235                 private readonly ?EventDispatcherInterface $eventDispatcher = null,
    236                 private ?AuthenticationServiceInterface $authenticationService = null,
    237                 private ?AuthorizationServiceInterface $authorizationService = null,
    238                 private ?HttpServiceInterface $httpService = null,
    239                 private ?SchemaValidatorInterface $schemaValidator = null,
    240                 private ?StoreRepositoryInterface $storeRepository = null,
    241                 private ?StoreServiceInterface $storeService = null,
    242                 private ?TelemetryEventListenerInterface $telemetryListener = null,
    243                 private ?TelemetryServiceInterface $telemetryService = null,
    244                 private ?TupleFilterServiceInterface $tupleFilterService = null,
    245                 private ?TupleRepositoryInterface $tupleRepository = null,
    246                 private readonly int $httpMaxResponseBytes = 16_777_216,
    247                 private readonly ?float $httpMaxRetryAfterWait = 90.0,
    248             ) {
+   249   765x          if ('' === $url) {
+   250     1x              throw ConfigurationError::InvalidUrl->exception(context: ['message' => Translator::trans(Messages::CLIENT_URL_REQUIRED)]);
    251                 }
    252
+   253   764x          if (! self::isValidUrl($url)) {
+   254    32x              throw ConfigurationError::InvalidUrl->exception(context: ['url' => HttpUrl::shown($url)]);
    255                 }
    256
+   257   732x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
    258             }
    259
    260             /**
    261              * Show the client's settings, not the objects it holds, when it is dumped.
    262              *
    263              * print_r() and var_dump() call this, also when they print an exception trace that holds the client. A dump
    264              * shows the URL, the language, httpMaxRetries, httpMaxRetryAfterWait, httpMaxResponseBytes, and the type of the
    265              * authentication, HTTP client, retry strategy, and telemetry provider you supplied, or null for one you did not.
    266              * An anonymous class shows as its fully qualified parent class or first interface followed by @anonymous, for
    267              * example OpenFGA\Observability\TelemetryInterface@anonymous. Everything else the client holds is left out,
    268              * including the PSR-17 factories, the event dispatcher, and any service or repository you passed in, so nothing
    269              * your HTTP client keeps, such as the requests it recorded, appears. httpMaxRetries, httpMaxRetryAfterWait, and
    270              * httpMaxResponseBytes are shown as given to the constructor, not as clamped for use; a null httpMaxRetries means
    271              * the default of 3 applies.
    272              * var_export(), an (array) cast, and the dump() and dd() functions of symfony/var-dumper read the object's
    273              * properties directly, and dump() adds this array on top. They see the settings, the services and
    274              * collaborators the client holds, and a SensitiveParameterValue in place of the HTTP client you supplied, so
    275              * neither that client nor the requests it kept appear. The SDK's request manager hides the HTTP client the same
    276              * way, and the SDK's authentication strategies hide their credentials; an authentication object of your own is
    277              * shown as it presents itself. serialize() of a client always throws.
    278              *
    279              * @throws LogicException If the held HTTP client is not a PSR-18 client
    280              *
    281              * @return array{
    282              *     url: string,
    283              *     language: string,
    284              *     httpMaxRetries: int|null,
    285              *     httpMaxRetryAfterWait: float|null,
    286              *     httpMaxResponseBytes: int,
    287              *     authentication: string|null,
    288              *     httpClient: string|null,
    289              *     retryStrategy: string|null,
    290              *     telemetry: string|null,
    291              * } The settings (for example 'httpMaxRetries' => 3) and collaborator types, or null for one not given
    292              */
    293             public function __debugInfo(): array
    294             {
+   295    51x          return [
+   296    51x              'url' => $this->url,
+   297    51x              'language' => $this->language->value,
+   298    51x              'httpMaxRetries' => $this->httpMaxRetries,
+   299    51x              'httpMaxRetryAfterWait' => $this->httpMaxRetryAfterWait,
+   300    51x              'httpMaxResponseBytes' => $this->httpMaxResponseBytes,
+   301    51x              'authentication' => null === $this->authentication ? null : get_debug_type($this->authentication),
+   302    51x              'httpClient' => null === $this->httpClient ? null : get_debug_type($this->httpClient()),
+   303    51x              'retryStrategy' => null === $this->retryStrategy ? null : get_debug_type($this->retryStrategy),
+   304    51x              'telemetry' => null === $this->telemetry ? null : get_debug_type($this->telemetry),
+   305    51x          ];
    306             }
    307
    308             /**
    309              * Refuse to serialize the client, whatever it holds.
    310              *
    311              * A serialized client would carry its credentials in plain text into a queue, a cache or a
    312              * session. Pass your configuration around instead, and build the client where it is used, for
    313              * example inside the queued job.
    314              *
    315              * @throws LogicException Always
    316              *
    317              * @return never Nothing is written
    318              */
    319             public function __serialize(): never
    320             {
+   321    10x          throw new LogicException(self::SERIALIZATION_ERROR);
    322             }
    323
    324             /**
    325              * Refuse to restore a client from a serialized payload, whatever the payload holds.
    326              *
    327              * @param array<mixed> $data The serialized fields, which are not read
    328              *
    329              * @throws LogicException Always
    330              *
    331              * @return never No client is restored
    332              */
    333             public function __unserialize(#[SensitiveParameter] array $data): never
    334             {
+   335     3x          throw new LogicException(self::SERIALIZATION_ERROR);
    336             }
    337
    338             /**
    339              * @inheritDoc
    340              *
    341              * @experimental Experimental in OpenFGA; may change in a minor release.
    342              */
    343             #[Override]
    344             public function authZen(): AuthZenInterface
    345             {
+   346    80x          return new AuthZen(
+   347    80x              getHttpService: $this->getHttpService(...),
+   348    80x              getSchemaValidator: $this->getSchemaValidator(...),
+   349    80x              runCall: $this->runCall(...),
+   350    80x          );
    351             }
    352
    353             /**
    354              * @inheritDoc
    355              *
    356              * @throws Throwable
    357              */
    358             #[Override]
    359             public function batchCheck(
    360                 StoreInterface | string $store,
    361                 AuthorizationModelInterface | string | null $model,
    362                 BatchCheckItemsInterface $checks,
    363                 ?Consistency $consistency = null,
    364             ): FailureInterface | SuccessInterface {
+   365    10x          return $this->runCall('batchCheck', $store, $model, function () use ($store, $model, $checks, $consistency) {
+   366    10x              $authorizationService = $this->getAuthorizationService();
    367
+   368    10x              return $authorizationService->batchCheck(
+   369    10x                  store: $store,
+   370    10x                  model: $model,
+   371    10x                  checks: $checks,
+   372    10x                  consistency: $consistency,
+   373    10x              );
+   374    10x          });
    375             }
    376
    377             /**
    378              * @inheritDoc
    379              *
    380              * @throws Throwable
    381              */
    382             #[Override]
    383             public function check(
    384                 StoreInterface | string $store,
    385                 AuthorizationModelInterface | string | null $model,
    386                 TupleKeyInterface $tuple,
    387                 ?bool $trace = null,
    388                 ?object $context = null,
    389                 ?TupleKeysInterface $contextualTuples = null,
    390                 ?Consistency $consistency = null,
    391             ): FailureInterface | SuccessInterface {
+   392    21x          return $this->runCall('check', $store, $model, function () use (
+   393    21x              $store,
+   394    21x              $model,
+   395    21x              $tuple,
+   396    21x              $trace,
+   397    21x              $context,
+   398    21x              $contextualTuples,
+   399    21x              $consistency,
+   400    21x          ) {
+   401    21x              $authorizationService = $this->getAuthorizationService();
    402
+   403    21x              return $authorizationService->check(
+   404    21x                  store: $store,
+   405    21x                  model: $model,
+   406    21x                  tupleKey: $tuple,
+   407    21x                  trace: $trace,
+   408    21x                  context: $context,
+   409    21x                  contextualTuples: $contextualTuples,
+   410    21x                  consistency: $consistency,
+   411    21x              );
+   412    21x          });
    413             }
    414
    415             /**
    416              * @inheritDoc
    417              *
    418              * @throws Throwable
    419              */
    420             #[Override]
    421             public function createAuthorizationModel(
    422                 StoreInterface | string $store,
    423                 TypeDefinitionsInterface $typeDefinitions,
    424                 ?ConditionsInterface $conditions = null,
    425                 SchemaVersion $schemaVersion = SchemaVersion::V1_1,
    426             ): FailureInterface | SuccessInterface {
+   427     6x          return $this->withModelService(
+   428     6x              'createAuthorizationModel',
+   429     6x              $store,
+   430     6x              null,
+   431     6x              static fn (ModelServiceInterface $service): FailureInterface | SuccessInterface => $service
+   432     6x                  ->createModel(
+   433     6x                      typeDefinitions: $typeDefinitions,
+   434     6x                      conditions: $conditions,
+   435     6x                      schemaVersion: $schemaVersion,
+   436     6x                  ),
+   437     6x          );
    438             }
    439
    440             /**
    441              * @inheritDoc
    442              *
    443              * @throws Throwable
    444              */
    445             #[Override]
    446             public function createStore(
    447                 string $name,
    448             ): FailureInterface | SuccessInterface {
+   449     7x          return $this->runCall('createStore', '', null, function () use ($name) {
+   450     7x              $storeService = $this->getStoreService();
    451
+   452     7x              return $storeService->createStore(
+   453     7x                  name: $name,
+   454     7x              );
+   455     7x          });
    456             }
    457
    458             /**
    459              * @inheritDoc
    460              *
    461              * @throws Throwable
    462              */
    463             #[Override]
    464             public function deleteStore(
    465                 StoreInterface | string $store,
    466             ): FailureInterface | SuccessInterface {
+   467     5x          return $this->runCall('deleteStore', $store, null, function () use ($store) {
+   468     5x              $storeService = $this->getStoreService();
+   469     5x              $storeId = self::getStoreId($store);
    470
+   471     5x              return $storeService->deleteStore(
+   472     5x                  storeId: $storeId,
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
    483             public function dsl(string $dsl): FailureInterface | SuccessInterface
    484             {
+   485    17x          return $this->inClientLanguage(function () use ($dsl) {
    486                     try {
+   487    17x                  $validator = $this->getSchemaValidator();
    488
+   489    17x                  return new Success(value: Transformer::fromDsl(
+   490    17x                      dsl: $dsl,
+   491    17x                      validator: $validator,
+   492    17x                  ));
+   493     6x              } catch (Throwable $throwable) {
+   494     6x                  return new Failure(error: $throwable);
    495                     }
+   496    17x          });
    497             }
    498
    499             /**
    500              * @inheritDoc
    501              *
    502              * @throws Throwable
    503              */
    504             #[Override]
    505             public function executeAssertions(
    506                 StoreInterface | string $store,
    507                 AuthorizationModelInterface | string $model,
    508                 ?AssertionsInterface $assertions = null,
    509             ): FailureInterface | SuccessInterface {
+   510    10x          return $this->withAssertionService(
+   511    10x              'executeAssertions',
+   512    10x              $store,
+   513    10x              $model,
+   514    10x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   515    10x                  ->executeAssertions(
+   516    10x                      authorizationModelId: self::getModelId($model),
+   517    10x                      assertions: $assertions,
+   518    10x                  ),
+   519    10x          );
    520             }
    521
    522             /**
    523              * @inheritDoc
    524              *
    525              * @throws Throwable
    526              */
    527             #[Override]
    528             public function expand(
    529                 StoreInterface | string $store,
    530                 TupleKeyInterface $tuple,
    531                 AuthorizationModelInterface | string | null $model = null,
    532                 ?TupleKeysInterface $contextualTuples = null,
    533                 ?Consistency $consistency = null,
    534             ): FailureInterface | SuccessInterface {
+   535     5x          return $this->runCall('expand', $store, $model, function () use (
+   536     5x              $store,
+   537     5x              $tuple,
+   538     5x              $model,
+   539     5x              $contextualTuples,
+   540     5x              $consistency,
+   541     5x          ) {
+   542     5x              $authorizationService = $this->getAuthorizationService();
    543
+   544     5x              return $authorizationService->expand(
+   545     5x                  store: $store,
+   546     5x                  tupleKey: $tuple,
+   547     5x                  model: $model,
+   548     5x                  contextualTuples: $contextualTuples,
+   549     5x                  consistency: $consistency,
+   550     5x              );
+   551     5x          });
    552             }
    553
    554             /**
    555              * @inheritDoc
    556              *
    557              * @throws Throwable
    558              */
    559             #[Override]
    560             public function getAssertionStatistics(
    561                 StoreInterface | string $store,
    562                 AuthorizationModelInterface | string $model,
    563             ): FailureInterface | SuccessInterface {
+   564     4x          return $this->withAssertionService(
+   565     4x              'getAssertionStatistics',
+   566     4x              $store,
+   567     4x              $model,
+   568     4x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   569     4x                  ->getAssertionStatistics(
+   570     4x                      store: $store,
+   571     4x                      authorizationModelId: self::getModelId($model),
+   572     4x                  ),
+   573     4x          );
    574             }
    575
    576             /**
    577              * @inheritDoc
    578              *
    579              * @throws Throwable
    580              */
    581             #[Override]
    582             public function getAuthorizationModel(
    583                 StoreInterface | string $store,
    584                 AuthorizationModelInterface | string $model,
    585             ): FailureInterface | SuccessInterface {
+   586    10x          return $this->withModelService(
+   587    10x              'getAuthorizationModel',
+   588    10x              $store,
+   589    10x              $model,
+   590    10x              static fn (ModelServiceInterface $service): FailureInterface | SuccessInterface => $service
+   591    10x                  ->findModel(
+   592    10x                      modelId: self::getModelId($model),
+   593    10x                  ),
+   594    10x          );
    595             }
    596
    597             /**
    598              * Get the configured language for i18n translations.
    599              *
    600              * @return string The configured language code
    601              */
    602             public function getLanguage(): string
    603             {
+   604     3x          return $this->language->locale();
    605             }
    606
    607             /**
    608              * Get the configured language enum for type-safe access.
    609              *
    610              * Returns the Language enum representing the currently configured
    611              * language, providing access to language metadata and type-safe operations.
    612              *
    613              * @return Language The configured language enum
    614              */
    615             public function getLanguageEnum(): Language
    616             {
+   617     1x          return $this->language;
    618             }
    619
    620             /**
    621              * @inheritDoc
    622              *
    623              * @throws LogicException If HTTP service is not available
    624              */
    625             #[Override]
    626             public function getLastRequest(): ?HttpRequestInterface
    627             {
+   628    34x          $request = $this->getHttpService()->getLastRequest();
    629
+   630    34x          return $request === $this->requestBeforeCall() ? null : $request;
    631             }
    632
    633             /**
    634              * @inheritDoc
    635              *
    636              * @throws LogicException If HTTP service is not available
    637              */
    638             #[Override]
    639             public function getLastResponse(): ?HttpResponseInterface
    640             {
+   641    19x          if (null === $this->getLastRequest()) {
+   642     6x              return null;
    643                 }
    644
+   645    15x          return $this->getHttpService()->getLastResponse();
    646             }
    647
    648             /**
    649              * @inheritDoc
    650              *
    651              * @throws Throwable
    652              */
    653             #[Override]
    654             public function getStore(
    655                 StoreInterface | string $store,
    656             ): FailureInterface | SuccessInterface {
+   657    18x          return $this->runCall('getStore', $store, null, function () use ($store) {
+   658    18x              $storeService = $this->getStoreService();
+   659    18x              $storeId = self::getStoreId($store);
    660
+   661    18x              return $storeService->findStore(
+   662    18x                  storeId: $storeId,
+   663    18x              );
+   664    18x          });
    665             }
    666
    667             /**
    668              * @inheritDoc
    669              *
    670              * @throws Throwable
    671              */
    672             #[Override]
    673             public function getTupleStatistics(
    674                 StoreInterface | string $store,
    675                 ?int $maxItems = null,
    676             ): FailureInterface | SuccessInterface {
+   677     9x          return $this->runCall('getTupleStatistics', $store, null, function () use ($store, $maxItems) {
+   678     9x              $tupleService = $this->getTupleService();
    679
+   680     9x              return $tupleService->getStatistics(
+   681     9x                  store: $store,
+   682     9x                  maxItems: $maxItems,
+   683     9x              );
+   684     9x          });
    685             }
    686
    687             /**
    688              * @inheritDoc
    689              *
    690              * @throws Throwable
    691              */
    692             #[Override]
    693             public function listAuthorizationModels(
    694                 StoreInterface | string $store,
    695                 ?string $continuationToken = null,
    696                 ?int $pageSize = null,
    697             ): FailureInterface | SuccessInterface {
+   698    29x          return $this->withModelService(
+   699    29x              'listAuthorizationModels',
+   700    29x              $store,
+   701    29x              null,
+   702    29x              static fn (ModelServiceInterface $service): FailureInterface | SuccessInterface => $service
+   703    29x                  ->listModels(
+   704    29x                      continuationToken: $continuationToken,
+   705    29x                      pageSize: $pageSize,
+   706    29x                  ),
+   707    29x          );
    708             }
    709
    710             /**
    711              * @inheritDoc
    712              *
    713              * @throws Throwable
    714              */
    715             #[Override]
    716             public function listObjects(
    717                 StoreInterface | string $store,
    718                 AuthorizationModelInterface | string | null $model,
    719                 string $type,
    720                 string $relation,
    721                 string $user,
    722                 ?object $context = null,
    723                 ?TupleKeysInterface $contextualTuples = null,
    724                 ?Consistency $consistency = null,
    725             ): FailureInterface | SuccessInterface {
+   726     5x          return $this->runCall('listObjects', $store, $model, function () use (
+   727     5x              $store,
+   728     5x              $model,
+   729     5x              $type,
+   730     5x              $relation,
+   731     5x              $user,
+   732     5x              $context,
+   733     5x              $contextualTuples,
+   734     5x              $consistency,
+   735     5x          ) {
+   736     5x              $authorizationService = $this->getAuthorizationService();
    737
+   738     5x              return $authorizationService->listObjects(
+   739     5x                  store: $store,
+   740     5x                  model: $model,
+   741     5x                  type: $type,
+   742     5x                  relation: $relation,
+   743     5x                  user: $user,
+   744     5x                  context: $context,
+   745     5x                  contextualTuples: $contextualTuples,
+   746     5x                  consistency: $consistency,
+   747     5x              );
+   748     5x          });
    749             }
    750
    751             /**
    752              * @inheritDoc
    753              *
    754              * @throws Throwable
    755              */
    756             #[Override]
    757             public function listStores(
    758                 ?string $continuationToken = null,
    759                 ?int $pageSize = null,
    760                 ?string $name = null,
    761             ): FailureInterface | SuccessInterface {
+   762   271x          return $this->runCall('listStores', '', null, function () use ($continuationToken, $pageSize, $name) {
+   763   271x              $storeService = $this->getStoreService();
    764
    765                     // Always use the pagination-aware method that returns ListStoresResponse
+   766   271x              return $storeService->listStores(
+   767   271x                  continuationToken: $continuationToken,
+   768   271x                  pageSize: $pageSize,
+   769   271x                  name: $name,
+   770   271x              );
+   771   271x          });
    772             }
    773
    774             /**
    775              * @inheritDoc
    776              *
    777              * @throws Throwable
    778              */
    779             #[Override]
    780             public function listTupleChanges(
    781                 StoreInterface | string $store,
    782                 ?string $continuationToken = null,
    783                 ?int $pageSize = null,
    784                 ?string $type = null,
    785                 ?DateTimeImmutable $startTime = null,
    786             ): FailureInterface | SuccessInterface {
+   787    22x          return $this->runCall('listTupleChanges', $store, null, function () use (
+   788    22x              $store,
+   789    22x              $continuationToken,
+   790    22x              $pageSize,
+   791    22x              $type,
+   792    22x              $startTime,
+   793    22x          ) {
+   794    22x              $tupleService = $this->getTupleService();
    795
+   796    22x              return $tupleService->listChanges(
+   797    22x                  store: $store,
+   798    22x                  type: $type,
+   799    22x                  startTime: $startTime,
+   800    22x                  continuationToken: $continuationToken,
+   801    22x                  pageSize: $pageSize,
+   802    22x              );
+   803    22x          });
    804             }
    805
    806             /**
    807              * @inheritDoc
    808              *
    809              * @throws Throwable
    810              */
    811             #[Override]
    812             public function listUsers(
    813                 StoreInterface | string $store,
    814                 AuthorizationModelInterface | string | null $model,
    815                 string $object,
    816                 string $relation,
    817                 UserTypeFiltersInterface $userFilters,
    818                 ?object $context = null,
    819                 ?TupleKeysInterface $contextualTuples = null,
    820                 ?Consistency $consistency = null,
    821             ): FailureInterface | SuccessInterface {
+   822     6x          return $this->runCall('listUsers', $store, $model, function () use (
+   823     6x              $store,
+   824     6x              $model,
+   825     6x              $object,
+   826     6x              $relation,
+   827     6x              $userFilters,
+   828     6x              $context,
+   829     6x              $contextualTuples,
+   830     6x              $consistency,
+   831     6x          ) {
+   832     6x              $authorizationService = $this->getAuthorizationService();
    833
+   834     6x              return $authorizationService->listUsers(
+   835     6x                  store: $store,
+   836     6x                  model: $model,
+   837     6x                  object: $object,
+   838     6x                  relation: $relation,
+   839     6x                  userFilters: $userFilters,
+   840     6x                  context: $context,
+   841     6x                  contextualTuples: $contextualTuples,
+   842     6x                  consistency: $consistency,
+   843     6x              );
+   844     6x          });
    845             }
    846
    847             /**
    848              * @inheritDoc
    849              *
    850              * @throws Throwable
    851              */
    852             #[Override]
    853             public function readAssertions(
    854                 StoreInterface | string $store,
    855                 AuthorizationModelInterface | string $model,
    856             ): FailureInterface | SuccessInterface {
+   857     6x          return $this->withAssertionService(
+   858     6x              'readAssertions',
+   859     6x              $store,
+   860     6x              $model,
+   861     6x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   862     6x                  ->readAssertions(
+   863     6x                      authorizationModelId: self::getModelId($model),
+   864     6x                  ),
+   865     6x          );
    866             }
    867
    868             /**
    869              * @inheritDoc
    870              *
    871              * @throws Throwable
    872              */
    873             #[Override]
    874             public function readTuples(
    875                 StoreInterface | string $store,
    876                 ?TupleKeyInterface $tuple = null,
    877                 ?string $continuationToken = null,
    878                 ?int $pageSize = null,
    879                 ?Consistency $consistency = null,
    880             ): FailureInterface | SuccessInterface {
+   881    36x          return $this->runCall('readTuples', $store, null, function () use (
+   882    36x              $store,
+   883    36x              $tuple,
+   884    36x              $continuationToken,
+   885    36x              $pageSize,
+   886    36x              $consistency,
+   887    36x          ) {
+   888    36x              $tupleService = $this->getTupleService();
    889
+   890    36x              return $tupleService->read(
+   891    36x                  store: $store,
+   892    36x                  tupleKey: $tuple,
+   893    36x                  continuationToken: $continuationToken,
+   894    36x                  pageSize: $pageSize,
+   895    36x                  consistency: $consistency,
+   896    36x              );
+   897    36x          });
    898             }
    899
    900             /**
    901              * @inheritDoc
    902              *
    903              * @throws Throwable If request processing fails
    904              */
    905             #[Override]
    906             public function streamedListObjects(
    907                 StoreInterface | string $store,
    908                 AuthorizationModelInterface | string | null $model,
    909                 string $type,
    910                 string $relation,
    911                 string $user,
    912                 ?object $context = null,
    913                 ?TupleKeysInterface $contextualTuples = null,
    914                 ?Consistency $consistency = null,
    915             ): FailureInterface | SuccessInterface {
+   916    24x          return $this->runCall('streamedListObjects', $store, $model, function () use (
+   917    24x              $store,
+   918    24x              $model,
+   919    24x              $type,
+   920    24x              $relation,
+   921    24x              $user,
+   922    24x              $context,
+   923    24x              $contextualTuples,
+   924    24x              $consistency,
+   925    24x          ) {
+   926    24x              $authorizationService = $this->getAuthorizationService();
    927
+   928    24x              return $authorizationService->streamedListObjects(
+   929    24x                  store: $store,
+   930    24x                  model: $model,
+   931    24x                  type: $type,
+   932    24x                  relation: $relation,
+   933    24x                  user: $user,
+   934    24x                  context: $context,
+   935    24x                  contextualTuples: $contextualTuples,
+   936    24x                  consistency: $consistency,
+   937    24x              );
+   938    24x          });
    939             }
    940
    941             /**
    942              * @inheritDoc
    943              *
    944              * @throws Throwable
    945              */
    946             #[Override]
    947             public function tupleExists(
    948                 StoreInterface | string $store,
    949                 TupleKeyInterface $tuple,
    950             ): FailureInterface | SuccessInterface {
+   951    11x          return $this->runCall('tupleExists', $store, null, function () use ($store, $tuple) {
+   952    11x              $tupleService = $this->getTupleService();
    953
+   954    11x              return $tupleService->exists(
+   955    11x                  store: $store,
+   956    11x                  user: $tuple->getUser(),
+   957    11x                  relation: $tuple->getRelation(),
+   958    11x                  object: $tuple->getObject(),
+   959    11x              );
+   960    11x          });
    961             }
    962
    963             /**
    964              * @inheritDoc
    965              *
    966              * @throws Throwable
    967              */
    968             #[Override]
    969             public function writeAssertions(
    970                 StoreInterface | string $store,
    971                 AuthorizationModelInterface | string $model,
    972                 AssertionsInterface $assertions,
    973             ): FailureInterface | SuccessInterface {
+   974     5x          return $this->withAssertionService(
+   975     5x              'writeAssertions',
+   976     5x              $store,
+   977     5x              $model,
+   978     5x              static fn (AssertionServiceInterface $service): FailureInterface | SuccessInterface => $service
+   979     5x                  ->writeAssertions(
+   980     5x                      authorizationModelId: self::getModelId($model),
+   981     5x                      assertions: $assertions,
+   982     5x                  ),
+   983     5x          );
    984             }
    985
    986             /**
    987              * @inheritDoc
    988              *
    989              * @throws Throwable
    990              */
    991             #[Override]
    992             public function writeTuples(
    993                 StoreInterface | string $store,
    994                 AuthorizationModelInterface | string | null $model = null,
    995                 ?TupleKeysInterface $writes = null,
    996                 ?TupleKeysInterface $deletes = null,
    997                 bool $transactional = true,
    998                 int $maxParallelRequests = 1,
    999                 int $maxTuplesPerChunk = 100,
   1000                 int $maxRetries = 0,
   1001                 float $retryDelaySeconds = 1.0,
   1002                 bool $stopOnFirstError = false,
   1003                 ?OnDuplicateWrites $onDuplicateWrites = null,
   1004                 ?OnMissingDeletes $onMissingDeletes = null,
   1005             ): FailureInterface | SuccessInterface {
+  1006    84x          return $this->runCall('writeTuples', $store, $model, function () use (
+  1007    84x              $store,
+  1008    84x              $model,
+  1009    84x              $writes,
+  1010    84x              $deletes,
+  1011    84x              $transactional,
+  1012    84x              $maxParallelRequests,
+  1013    84x              $maxTuplesPerChunk,
+  1014    84x              $maxRetries,
+  1015    84x              $retryDelaySeconds,
+  1016    84x              $stopOnFirstError,
+  1017    84x              $onDuplicateWrites,
+  1018    84x              $onMissingDeletes,
+  1019    84x          ) {
+  1020    84x              $tupleService = $this->getTupleService();
   1021
+  1022    84x              return $tupleService->writeBatch(
+  1023    84x                  store: $store,
+  1024    84x                  model: $model,
+  1025    84x                  writes: $writes,
+  1026    84x                  deletes: $deletes,
+  1027    84x                  transactional: $transactional,
+  1028    84x                  maxParallelRequests: $maxParallelRequests,
+  1029    84x                  maxTuplesPerChunk: $maxTuplesPerChunk,
+  1030    84x                  maxRetries: $maxRetries,
+  1031    84x                  retryDelaySeconds: $retryDelaySeconds,
+  1032    84x                  stopOnFirstError: $stopOnFirstError,
+  1033    84x                  onDuplicateWrites: $onDuplicateWrites,
+  1034    84x                  onMissingDeletes: $onMissingDeletes,
+  1035    84x              );
+  1036    84x          });
   1037             }
   1038
   1039             /**
   1040              * Get the authorization model ID from a given authorization model.
   1041              *
   1042              * If an instance of AuthorizationModelInterface is provided, the ID will be
   1043              * retrieved from the object using the getId() method. Otherwise, the value
   1044              * will be used as the authorization model ID.
   1045              *
   1046              * @param  AuthorizationModelInterface|string $model the authorization model to get the ID from
   1047              * @return string                             the authorization model ID
   1048              */
   1049             private static function getModelId(AuthorizationModelInterface | string $model): string
   1050             {
+  1051    29x          if ($model instanceof AuthorizationModelInterface) {
+  1052     3x              return $model->getId();
   1053                 }
   1054
+  1055    26x          return $model;
   1056             }
   1057
   1058             /**
   1059              * Get the store ID from the given store.
   1060              *
   1061              * If the given store is an instance of StoreInterface, the ID will be retrieved
   1062              * from the object using the getId() method. Otherwise, the given value will be
   1063              * used as the store ID.
   1064              *
   1065              * @param  StoreInterface|string $store the store to get the ID from
   1066              * @return string                the store ID
   1067              */
   1068             private static function getStoreId(StoreInterface | string $store): string
   1069             {
+  1070    92x          if ($store instanceof StoreInterface) {
+  1071     3x              return $store->getId();
   1072                 }
   1073
+  1074    89x          return $store;
   1075             }
   1076
   1077             /**
   1078              * Check that a base URL is a plain http or https URL.
   1079              *
   1080              * The URL is valid when HttpUrl accepts it (no whitespace or control character, an http
   1081              * or https scheme and a non-empty host) and it carries no user info, query string or fragment.
   1082              *
   1083              * @param  string $url The configured base URL (for example 'https://api.fga.example/fga')
   1084              * @return bool   True when the client can use the URL as its base
   1085              */
   1086             private static function isValidUrl(#[SensitiveParameter] string $url): bool
   1087             {
+  1088   764x          $parts = HttpUrl::parse($url);
   1089
+  1090   764x          return null !== $parts
+  1091   764x              && ! isset($parts['user'])
+  1092   764x              && ! isset($parts['pass'])
+  1093   764x              && ! isset($parts['query'])
+  1094   764x              && ! isset($parts['fragment']);
   1095             }
   1096
   1097             /**
   1098              * Create authentication service.
   1099              *
   1100              * @throws LogicException If required services are not available
   1101              */
   1102             private function createAuthenticationService(): AuthenticationServiceInterface
   1103             {
+  1104   636x          $telemetryService = $this->getTelemetryService();
   1105
+  1106   636x          return new AuthenticationService(
+  1107   636x              $this->authentication,
+  1108   636x              $telemetryService,
+  1109   636x          );
   1110             }
   1111
   1112             /**
   1113              * Create authorization service.
   1114              *
   1115              * @throws LogicException If required services are not available
   1116              */
   1117             private function createAuthorizationService(): AuthorizationService
   1118             {
+  1119    95x          $httpService = $this->getHttpService();
   1120
+  1121    95x          return new AuthorizationService($httpService);
   1122             }
   1123
   1124             /**
   1125              * Create HTTP service.
   1126              *
   1127              * @throws LogicException If required services are not available
   1128              */
   1129             private function createHttpService(): HttpService
   1130             {
+  1131   641x          $eventDispatcher = $this->getEventDispatcher();
+  1132   641x          $authenticationService = $this->getAuthenticationService();
   1133
+  1134   641x          $requestManager = new RequestManager(
+  1135   641x              url: $this->url,
+  1136   641x              maxRetries: max(0, min($this->httpMaxRetries ?? 3, 15)),
+  1137   641x              authorizationHeader: null, // Authorization header will be resolved dynamically via authenticationService
+  1138   641x              httpClient: $this->httpClient(),
+  1139   641x              httpResponseFactory: $this->httpResponseFactory,
+  1140   641x              httpStreamFactory: $this->httpStreamFactory,
+  1141   641x              httpRequestFactory: $this->httpRequestFactory,
+  1142   641x              telemetry: $this->telemetry,
+  1143   641x              retryStrategy: $this->retryStrategy,
+  1144   641x              authenticationService: $authenticationService,
+  1145   641x              maxRetryAfterWait: $this->httpMaxRetryAfterWait,
+  1146   641x          );
   1147
+  1148   641x          return new HttpService(
+  1149   641x              requestManager: $requestManager,
+  1150   641x              eventDispatcher: $eventDispatcher,
+  1151   641x              maxResponseBytes: max(1, $this->httpMaxResponseBytes),
+  1152   641x          );
   1153             }
   1154
   1155             /**
   1156              * Create store repository.
   1157              *
   1158              * @throws ClientThrowable
   1159              * @throws LogicException      If required services are not available
   1160              * @throws ReflectionException
   1161              */
   1162             private function createStoreRepository(): HttpStoreRepository
   1163             {
+  1164   298x          $httpService = $this->getHttpService();
+  1165   298x          $validator = $this->getSchemaValidator();
   1166
+  1167   298x          return new HttpStoreRepository($httpService, $validator);
   1168             }
   1169
   1170             /**
   1171              * Create store service.
   1172              *
   1173              * @throws LogicException If required services are not available
   1174              */
   1175             private function createStoreService(): StoreService
   1176             {
+  1177   298x          $storeRepository = $this->getStoreRepository();
   1178
+  1179   298x          return new StoreService($storeRepository);
   1180             }
   1181
   1182             /**
   1183              * Create the telemetry service.
   1184              *
   1185              * The service dispatches operation events through the client's event dispatcher, so the
   1186              * client's telemetry listener hears them. Nothing is registered on the dispatcher you pass.
   1187              *
   1188              * @throws LogicException If required services are not available
   1189              */
   1190             private function createTelemetryService(): TelemetryServiceInterface
   1191             {
+  1192   666x          return new EventAwareTelemetryService(
+  1193   666x              $this->telemetry,
+  1194   666x              $this->getEventDispatcher(),
+  1195   666x          );
   1196             }
   1197
   1198             /**
   1199              * Create tuple repository.
   1200              *
   1201              * @throws ClientThrowable
   1202              * @throws LogicException      If required services are not available
   1203              * @throws ReflectionException
   1204              */
   1205             private function createTupleRepository(): HttpTupleRepository
   1206             {
+  1207   162x          $httpService = $this->getHttpService();
+  1208   162x          $tupleFilterService = $this->getTupleFilterService();
+  1209   162x          $validator = $this->getSchemaValidator();
   1210
+  1211   162x          return new HttpTupleRepository($httpService, $tupleFilterService, $validator);
   1212             }
   1213
   1214             /**
   1215              * Build an assertion service for the specified store.
   1216              *
   1217              * @param StoreInterface|string $store The store to build the service for
   1218              *
   1219              * @throws ClientThrowable
   1220              * @throws LogicException      If the service is not available
   1221              * @throws ReflectionException
   1222              */
   1223             private function getAssertionServiceForStore(StoreInterface | string $store): AssertionService
   1224             {
+  1225    25x          return new AssertionService(
+  1226    25x              assertionRepository: new HttpAssertionRepository(
+  1227    25x                  httpService: $this->getHttpService(),
+  1228    25x                  validator: $this->getSchemaValidator(),
+  1229    25x                  storeId: self::getStoreId($store),
+  1230    25x              ),
+  1231    25x              language: $this->language,
+  1232    25x              authorizationService: $this->getAuthorizationService(),
+  1233    25x              storeId: self::getStoreId($store),
+  1234    25x              modelRepository: $this->getModelRepositoryForStore($store),
+  1235    25x          );
   1236             }
   1237
   1238             /**
   1239              * Get the authentication service instance.
   1240              *
   1241              * @throws LogicException If required services are not available
   1242              */
   1243             private function getAuthenticationService(): AuthenticationServiceInterface
   1244             {
+  1245   641x          return $this->authenticationService ??= $this->createAuthenticationService();
   1246             }
   1247
   1248             /**
   1249              * Get the authorization service instance.
   1250              *
   1251              * @throws LogicException If the service is not available
   1252              */
   1253             private function getAuthorizationService(): AuthorizationServiceInterface
   1254             {
+  1255    95x          return $this->authorizationService ??= $this->createAuthorizationService();
   1256             }
   1257
   1258             /**
   1259              * Get the event dispatcher the client dispatches its own events through.
   1260              *
   1261              * It hands each of the client's HTTP and operation events to the client's telemetry
   1262              * listener, then to the dispatcher you passed (or a new one). The client's telemetry
   1263              * listener therefore hears this client's events only, and nothing is added to your
   1264              * dispatcher, so clients that share one dispatcher do not record each other's events.
   1265              */
   1266             private function getEventDispatcher(): EventDispatcherInterface
   1267             {
+  1268   667x          return $this->telemetryEventDispatcher ??= new TelemetryEventDispatcher(
+  1269   667x              $this->eventDispatcher ?? new EventDispatcher,
+  1270   667x              $this->getTelemetryListener(),
+  1271   667x          );
   1272             }
   1273
   1274             /**
   1275              * Get the HTTP service instance.
   1276              *
   1277              * @throws LogicException If the service is not available
   1278              */
   1279             private function getHttpService(): HttpServiceInterface
   1280             {
+  1281   646x          return $this->httpService ??= $this->createHttpService();
   1282             }
   1283
   1284             /**
   1285              * Build a model repository for the specified store.
   1286              *
   1287              * @param StoreInterface|string $store The store the repository reads and writes models in
   1288              *
   1289              * @throws ClientThrowable     If repository creation fails
   1290              * @throws LogicException      If the service is not available
   1291              * @throws ReflectionException If repository creation fails
   1292              */
   1293             private function getModelRepositoryForStore(StoreInterface | string $store): HttpModelRepository
   1294             {
+  1295    69x          return new HttpModelRepository(
+  1296    69x              httpService: $this->getHttpService(),
+  1297    69x              validator: $this->getSchemaValidator(),
+  1298    69x              storeId: self::getStoreId($store),
+  1299    69x          );
   1300             }
   1301
   1302             /**
   1303              * Build a model service for the specified store.
   1304              *
   1305              * @param StoreInterface|string $store The store to build the service for
   1306              *
   1307              * @throws ClientThrowable     If repository creation fails
   1308              * @throws LogicException      If the service is not available
   1309              * @throws ReflectionException If repository creation fails
   1310              */
   1311             private function getModelServiceForStore(StoreInterface | string $store): ModelService
   1312             {
+  1313    45x          return new ModelService(
+  1314    45x              modelRepository: $this->getModelRepositoryForStore($store),
+  1315    45x              language: $this->language,
+  1316    45x          );
   1317             }
   1318
   1319             /**
   1320              * Get the schema validator instance.
   1321              *
   1322              * @throws ClientThrowable
   1323              * @throws InvalidArgumentException
   1324              * @throws ReflectionException
   1325              */
   1326             private function getSchemaValidator(): SchemaValidatorInterface
   1327             {
+  1328   592x          if (! $this->schemaValidator instanceof SchemaValidatorInterface) {
+  1329   591x              $this->schemaValidator = AuthorizationModelSchemas::register(new SchemaValidator);
   1330                 }
   1331
+  1332   592x          return $this->schemaValidator;
   1333             }
   1334
   1335             /**
   1336              * Get the store repository instance.
   1337              *
   1338              * @throws LogicException If required services are not available
   1339              */
   1340             private function getStoreRepository(): StoreRepositoryInterface
   1341             {
+  1342   298x          return $this->storeRepository ??= $this->createStoreRepository();
   1343             }
   1344
   1345             /**
   1346              * Get the store service instance.
   1347              *
   1348              * @throws LogicException If the service is not available
   1349              */
   1350             private function getStoreService(): StoreServiceInterface
   1351             {
+  1352   299x          return $this->storeService ??= $this->createStoreService();
   1353             }
   1354
   1355             /**
   1356              * Get the telemetry listener instance.
   1357              */
   1358             private function getTelemetryListener(): TelemetryEventListenerInterface
   1359             {
+  1360   667x          return $this->telemetryListener ??= new TelemetryEventListener($this->telemetry);
   1361             }
   1362
   1363             /**
   1364              * Get the telemetry service instance.
   1365              *
   1366              * @throws LogicException If required services are not available
   1367              */
   1368             private function getTelemetryService(): TelemetryServiceInterface
   1369             {
+  1370   667x          return $this->telemetryService ??= $this->createTelemetryService();
   1371             }
   1372
   1373             /**
   1374              * Get the tuple filter service instance.
   1375              */
   1376             private function getTupleFilterService(): TupleFilterServiceInterface
   1377             {
+  1378   162x          return $this->tupleFilterService ??= new TupleFilterService;
   1379             }
   1380
   1381             /**
   1382              * Get the tuple repository instance.
   1383              *
   1384              * @throws LogicException If required services are not available
   1385              */
   1386             private function getTupleRepository(): TupleRepositoryInterface
   1387             {
+  1388   162x          return $this->tupleRepository ??= $this->createTupleRepository();
   1389             }
   1390
   1391             /**
   1392              * Get the tuple service instance, which every store shares.
   1393              *
   1394              * @throws LogicException If the service is not available
   1395              */
   1396             private function getTupleService(): TupleService
   1397             {
+  1398   162x          return $this->tupleService ??= new TupleService(
+  1399   162x              tupleRepository: $this->getTupleRepository(),
+  1400   162x              language: $this->language,
+  1401   162x          );
   1402             }
   1403
   1404             /**
   1405              * Read the PSR-18 client given to the constructor out of its SensitiveParameterValue.
   1406              *
   1407              * @throws LogicException If the held value is not a PSR-18 client
   1408              *
   1409              * @return HttpClientInterface|null The HTTP client you supplied, or null when the client discovers one
   1410              */
   1411             private function httpClient(): ?HttpClientInterface
   1412             {
+  1413   648x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
   1414             }
   1415
   1416             /**
   1417              * Mark where a call of the client begins, and run it in the client's language.
   1418              *
   1419              * It records the request the HTTP service holds as its last, without building the
   1420              * service, so getLastRequest() and getLastResponse() report null until the call sends a
   1421              * request. It then sets the Translator's default locale to the client's configured
   1422              * language, runs the callback, and restores the original default locale, so any
   1423              * translation made during the call uses the client's language.
   1424              *
   1425              * @template T
   1426              *
   1427              * @param callable(): T $callback The work of the call, run with the client's language as the default locale
   1428              *
   1429              * @throws Throwable Any exception thrown by the callback is re-thrown after cleanup
   1430              *
   1431              * @return T The result of the callback
   1432              */
   1433             private function inClientLanguage(callable $callback): mixed
   1434             {
+  1435   682x          $requestBeforeCall = $this->httpService?->getLastRequest();
+  1436   682x          $this->requestBeforeCall = null === $requestBeforeCall ? null : new SensitiveParameterValue($requestBeforeCall);
+  1437   682x          $originalLocale = Translator::getDefaultLocale();
   1438
   1439                 try {
+  1440   682x              $this->language->apply();
   1441
+  1442   682x              return $callback();
   1443                 } finally {
+  1444   682x              Translator::setDefaultLocale(locale: $originalLocale);
   1445                 }
   1446             }
   1447
   1448             /**
   1449              * Read the request the HTTP service held as its last when the most recent call began.
   1450              *
   1451              * @throws LogicException If the held value is not a PSR-7 request
   1452              *
   1453              * @return HttpRequestInterface|null The request, or null when no call has begun or none had been sent before it
   1454              */
   1455             private function requestBeforeCall(): ?HttpRequestInterface
   1456             {
+  1457    34x          return null === $this->requestBeforeCall ? null : HeldValue::request($this->requestBeforeCall);
   1458             }
   1459
   1460             /**
   1461              * Run one API call of the client as a recorded telemetry operation, in the client's language.
   1462              *
   1463              * Every API method of the client except dsl() runs through here, so this is where a call
   1464              * begins and where it is recorded as an operation: the telemetry service starts the
   1465              * operation before the work and ends it once with the call's outcome, and a streamed
   1466              * result ends its operation when the stream ends. Telemetry never changes the result. The
   1467              * call is marked and run in the client's language as inClientLanguage() describes.
   1468              *
   1469              * @param string                                          $operation The operation name (for example 'check')
   1470              * @param StoreInterface|string                           $store     The store the call targets, or '' for none
   1471              * @param AuthorizationModelInterface|string|null         $model     The model the call targets, if any
   1472              * @param callable(): (FailureInterface|SuccessInterface) $callback  The work of the call
   1473              *
   1474              * @throws Throwable Any exception thrown by the callback is re-thrown after the operation is recorded
   1475              *
   1476              * @return FailureInterface|SuccessInterface The result of the callback
   1477              */
   1478             private function runCall(
   1479                 string $operation,
   1480                 StoreInterface | string $store,
   1481                 AuthorizationModelInterface | string | null $model,
   1482                 callable $callback,
   1483             ): FailureInterface | SuccessInterface {
+  1484   666x          return $this->inClientLanguage(fn (): FailureInterface | SuccessInterface => OperationRecorder::record(
+  1485   666x              $this->getTelemetryService(...),
+  1486   666x              $this->telemetry,
+  1487   666x              $operation,
+  1488   666x              $store,
+  1489   666x              $model,
+  1490   666x              $callback,
+  1491   666x          ));
   1492             }
   1493
   1494             /**
   1495              * Run a call on the assertion service for a store as a recorded operation, in the client's language.
   1496              *
   1497              * The service is built for the store inside runCall(). When it cannot be built, for
   1498              * example because the store ID is empty, the call does not run and nothing is sent.
   1499              *
   1500              * @param string                                                                   $operation The operation name
   1501              * @param StoreInterface|string                                                    $store     The store, or its ID
   1502              * @param AuthorizationModelInterface|string                                       $model     The model, or its ID
   1503              * @param callable(AssertionServiceInterface): (FailureInterface|SuccessInterface) $call      The call to make on
   1504              *                                                                                            the service
   1505              *
   1506              * @throws Throwable Anything the call throws, after the language context is restored
   1507              *
   1508              * @return FailureInterface|SuccessInterface The call's result, or a Failure with the ClientThrowable that
   1509              *                                           kept the service from being built
   1510              */
   1511             private function withAssertionService(
   1512                 string $operation,
   1513                 StoreInterface | string $store,
   1514                 AuthorizationModelInterface | string $model,
   1515                 callable $call,
   1516             ): FailureInterface | SuccessInterface {
+  1517    25x          return $this->runCall(
+  1518    25x              $operation,
+  1519    25x              $store,
+  1520    25x              $model,
+  1521    25x              function () use ($store, $call): FailureInterface | SuccessInterface {
   1522                         try {
+  1523    25x                      $assertionService = $this->getAssertionServiceForStore($store);
+  1524     5x                  } catch (ClientThrowable $clientThrowable) {
+  1525     5x                      return new Failure($clientThrowable);
   1526                         }
   1527
+  1528    20x                  return $call($assertionService);
+  1529    25x              },
+  1530    25x          );
   1531             }
   1532
   1533             /**
   1534              * Run a call on the model service for a store as a recorded operation, in the client's language.
   1535              *
   1536              * The service is built for the store inside runCall(). When it cannot be built, for
   1537              * example because the store ID is empty, the call does not run and nothing is sent.
   1538              *
   1539              * @param string                                                               $operation The operation name
   1540              * @param StoreInterface|string                                                $store     The store, or its ID
   1541              * @param AuthorizationModelInterface|string|null                              $model     The model the call
   1542              *                                                                                        targets, if any
   1543              * @param callable(ModelServiceInterface): (FailureInterface|SuccessInterface) $call      The call to make on
   1544              *                                                                                        the service
   1545              *
   1546              * @throws Throwable Anything the call throws, after the language context is restored
   1547              *
   1548              * @return FailureInterface|SuccessInterface The call's result, or a Failure with the ClientThrowable that
   1549              *                                           kept the service from being built
   1550              */
   1551             private function withModelService(
   1552                 string $operation,
   1553                 StoreInterface | string $store,
   1554                 AuthorizationModelInterface | string | null $model,
   1555                 callable $call,
   1556             ): FailureInterface | SuccessInterface {
+  1557    45x          return $this->runCall(
+  1558    45x              $operation,
+  1559    45x              $store,
+  1560    45x              $model,
+  1561    45x              function () use ($store, $call): FailureInterface | SuccessInterface {
   1562                         try {
+  1563    45x                      $modelService = $this->getModelServiceForStore($store);
+  1564     3x                  } catch (ClientThrowable $clientThrowable) {
+  1565     3x                      return new Failure($clientThrowable);
   1566                         }
   1567
+  1568    42x                  return $call($modelService);
+  1569    45x              },
+  1570    45x          );
   1571             }
   1572         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestManager.php`

# `src/Network/RequestManager.php`

**100.0%** of lines covered: 331 of 331.

[View on GitHub](https://github.com/evansims/openfga-php/blob/30d9d7c7fbfc832435c220d05ad46545c90427a9/src/Network/RequestManager.php) at `30d9d7c`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-22 | no change | 100.0% | [#196 feat: opt-in token renewal interfaces and a client credentials scope](https://github.com/evansims/openfga-php/pull/196) |
| 2026-12-22 | no change | 100.0% | [#194 feat: bound responses and retry waits; drop unused network classes](https://github.com/evansims/openfga-php/pull/194) |
| 2026-12-22 | no change | 100.0% | [#192 fix: harden the SDK against hostile servers and credential exposure](https://github.com/evansims/openfga-php/pull/192) |
| 2026-12-17 | no change | 100.0% | [#175 fix: name HTTP operations from the route, and describe errors with no message](https://github.com/evansims/openfga-php/pull/175) |
| 2026-12-17 | no change | 100.0% | [#167 fix: correct nine SDK bugs found by the docs pass](https://github.com/evansims/openfga-php/pull/167) |
| 2026-12-17 | no change | 100.0% | [#166 fix: record operation telemetry and export correct span status](https://github.com/evansims/openfga-php/pull/166) |
| 2026-12-17 | no change | 100.0% | [#164 feat: cap maxParallelRequests and add httpMaxRetryAfterWait](https://github.com/evansims/openfga-php/pull/164) |
| 2026-12-16 | no change | 100.0% | [#161 feat: write chunks concurrently through an HTTPlug async client](https://github.com/evansims/openfga-php/pull/161) |
| 2026-12-16 | no change | 100.0% | [#160 fix: retry refused responses, honor Retry-After and bound result-less streams](https://github.com/evansims/openfga-php/pull/160) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Network;
      6
      7         use const JSON_ERROR_UTF8;
      8         use const JSON_THROW_ON_ERROR;
      9         use const PHP_URL_PATH;
     10
     11         use InvalidArgumentException;
     12         use JsonException;
     13         use LogicException;
     14         use OpenFGA\{Client, Messages};
     15         use OpenFGA\Exceptions\{
     16             AuthenticationError,
     17             AuthenticationException,
     18             ClientError,
     19             ConfigurationError,
     20             ConfigurationException,
     21             ErrorText,
     22             NetworkError,
     23             NetworkException,
     24         };
     25         use OpenFGA\Exceptions\ClientThrowable;
     26         use OpenFGA\Observability\TelemetryInterface;
     27         use OpenFGA\Requests\RequestInterface as ClientRequestInterface;
     28         use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
     29         use OpenFGA\Services\{AuthenticationServiceInterface, RenewingAuthenticationServiceInterface};
     30         use OpenFGA\Translation\Translator;
     31         use Override;
     32         use Psr\Http\Client\ClientInterface;
     33         use Psr\Http\Message\{RequestFactoryInterface, RequestInterface, ResponseFactoryInterface, ResponseInterface, StreamFactoryInterface, StreamInterface};
     34         use PsrDiscovery\Discover;
     35         use ReflectionException;
     36         use RuntimeException;
     37         use SensitiveParameter;
     38         use SensitiveParameterValue;
     39         use Throwable;
     40         use WeakMap;
     41
     42         use function array_key_exists;
     43         use function count;
     44         use function hrtime;
     45         use function in_array;
     46         use function is_array;
     47         use function is_int;
     48         use function is_nan;
     49         use function is_string;
     50         use function parse_url;
     51         use function sprintf;
     52         use function strcasecmp;
     53
     54         /**
     55          * Concrete implementation of HTTP request management for OpenFGA API communication.
     56          *
     57          * This class provides the core HTTP communication layer for the OpenFGA SDK,
     58          * handling all aspects of request construction, execution, and response processing.
     59          * It integrates with PSR-7 HTTP message interfaces and PSR-18 HTTP clients to
     60          * provide a flexible, testable HTTP transport layer.
     61          *
     62          * The RequestManager manages:
     63          * - PSR-17 factory auto-discovery and configuration
     64          * - HTTP client configuration and request execution
     65          * - Authentication header management
     66          * - Request URL construction and routing
     67          * - Error response parsing and exception handling
     68          * - User-Agent header management for SDK identification
     69          *
     70          * The implementation uses lazy initialization for PSR components, automatically
     71          * discovering suitable implementations when not explicitly provided. This ensures
     72          * compatibility with a wide range of HTTP libraries while maintaining optimal
     73          * performance.
     74          *
     75          * @see RequestManagerInterface Request manager interface
     76          * @see ClientInterface PSR-18 HTTP client
     77          */
     78         final class RequestManager implements RequestManagerInterface
     79         {
     80             /**
     81              * The statuses that send a resendable request again, beside the 429 that sends any request again.
     82              */
     83             private const array RESENDABLE_RETRY_STATUSES = [408, 422, 502, 503, 504];
     84
     85             /**
     86              * The static Authorization header value, held so that only the request it is sent with reveals it, or null.
     87              *
     88              * @var SensitiveParameterValue<mixed>|null
     89              */
     90             private readonly ?SensitiveParameterValue $authorizationHeader;
     91
     92             /**
     93              * Concurrent executor for parallel task execution.
     94              */
     95             private readonly ConcurrentExecutorInterface $concurrentExecutor;
     96
     97             /**
     98              * The most milliseconds one API request may wait in all before resending refused requests, or null for no limit.
     99              */
    100             private readonly ?float $maxRetryAfterWaitMs;
    101
    102             /**
    103              * A WeakMap of the PSR-7 requests built by request() that may be sent again after a transport error.
    104              *
    105              * Each request carries its real headers, Authorization included, so the map is held where dumps cannot read it.
    106              *
    107              * @var SensitiveParameterValue<mixed>
    108              */
    109             private readonly SensitiveParameterValue $resendable;
    110
    111             /**
    112              * A WeakMap of the PSR-7 requests built by request() whose answers have a size ceiling, each mapped to it in bytes.
    113              *
    114              * It is held like the resendable requests, for the same reason.
    115              *
    116              * @var SensitiveParameterValue<mixed>
    117              */
    118             private readonly SensitiveParameterValue $responseCeilings;
    119
    120             /**
    121              * A WeakMap of the PSR-7 requests built by request() whose refused responses are returned without a retry.
    122              *
    123              * It is held like the resendable requests, for the same reason.
    124              *
    125              * @var SensitiveParameterValue<mixed>
    126              */
    127             private readonly SensitiveParameterValue $responsesNotRetried;
    128
    129             /**
    130              * Retry strategy for handling failures.
    131              */
    132             private readonly RetryStrategyInterface $retryStrategy;
    133
    134             /**
    135              * A WeakMap of the PSR-7 requests built by request() with the authentication service's Authorization header.
    136              *
    137              * Each is mapped to the RetryWait its token request drew on, so sending it goes on from the same budget.
    138              * Only these are given a fresh header when sent again, so the SDK's token never goes on a request
    139              * it did not build. It is held like the resendable requests, for the same reason.
    140              *
    141              * @var SensitiveParameterValue<mixed>
    142              */
    143             private readonly SensitiveParameterValue $serviceAuthorized;
    144
    145             /**
    146              * The PSR-18 client, given or discovered on first use, held so that only the wrapper receives it, or null.
    147              *
    148              * @var SensitiveParameterValue<mixed>|null
    149              */
    150             private ?SensitiveParameterValue $httpClient;
    151
    152             /**
    153              * HTTP client wrapper for making requests, given or built on first use, held like the PSR-18 client, or null.
    154              *
    155              * @var SensitiveParameterValue<mixed>|null
    156              */
    157             private ?SensitiveParameterValue $httpClientWrapper;
    158
    159             /**
    160              * Create a new RequestManager for OpenFGA API communication.
    161              *
    162              * Constructs a request manager with the specified configuration for communicating
    163              * with the OpenFGA API. PSR components can be explicitly provided for testing
    164              * or specific HTTP client requirements, or left null for automatic discovery.
    165              *
    166              * @param string                              $url                   The base URL for the OpenFGA API endpoint
    167              * @param int                                 $maxRetries            Maximum number of retry attempts for failed requests
    168              * @param string|null                         $authorizationHeader   Optional Authorization header value for API authentication (deprecated - use authenticationService)
    169              * @param ClientInterface|null                $httpClient            Optional PSR-18 HTTP client, auto-discovered if not provided
    170              * @param ResponseFactoryInterface|null       $httpResponseFactory   Optional PSR-17 response factory, auto-discovered if not provided
    171              * @param StreamFactoryInterface|null         $httpStreamFactory     Optional PSR-17 stream factory, auto-discovered if not provided
    172              * @param RequestFactoryInterface|null        $httpRequestFactory    Optional PSR-17 request factory, auto-discovered if not provided
    173              * @param TelemetryInterface|null             $telemetry             Optional telemetry provider that records requests and retries; null records nothing
    174              * @param HttpClientInterface|null            $httpClientWrapper     Optional HTTP client wrapper
    175              * @param RetryStrategyInterface|null         $retryStrategy         Optional retry strategy
    176              * @param ConcurrentExecutorInterface|null    $concurrentExecutor    Optional concurrent executor
    177              * @param AuthenticationServiceInterface|null $authenticationService Optional authentication service for dynamic header resolution
    178              * @param float|null                          $maxRetryAfterWait     The most seconds one API request may wait in all before resending refused responses (for example 2.0), counting the waits of any token request made for it; 90 seconds by default, null for no limit, and a negative or NaN value is treated as 0, which turns response retries off
    179              */
    180             public function __construct(
    181                 private readonly string $url,
    182                 private readonly int $maxRetries,
    183                 #[SensitiveParameter]
    184                 ?string $authorizationHeader = null,
    185                 #[SensitiveParameter]
    186                 ?ClientInterface $httpClient = null,
    187                 private ?ResponseFactoryInterface $httpResponseFactory = null,
    188                 private ?StreamFactoryInterface $httpStreamFactory = null,
    189                 private ?RequestFactoryInterface $httpRequestFactory = null,
    190                 private readonly ?TelemetryInterface $telemetry = null,
    191                 #[SensitiveParameter]
    192                 ?HttpClientInterface $httpClientWrapper = null,
    193                 ?RetryStrategyInterface $retryStrategy = null,
    194                 ?ConcurrentExecutorInterface $concurrentExecutor = null,
    195                 private readonly ?AuthenticationServiceInterface $authenticationService = null,
    196                 ?float $maxRetryAfterWait = 90.0,
    197             ) {
+   198   999x          $this->authorizationHeader = null === $authorizationHeader
+   199   958x              ? null
+   200    42x              : new SensitiveParameterValue($authorizationHeader);
+   201   999x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
+   202   999x          $this->httpClientWrapper = null === $httpClientWrapper ? null : new SensitiveParameterValue($httpClientWrapper);
+   203   999x          $this->retryStrategy = $retryStrategy ?? new ExponentialBackoffRetryStrategy($this->maxRetries);
+   204   999x          $this->concurrentExecutor = $concurrentExecutor ?? new FiberConcurrentExecutor;
+   205   999x          $this->resendable = new SensitiveParameterValue(new WeakMap);
+   206   999x          $this->responseCeilings = new SensitiveParameterValue(new WeakMap);
+   207   999x          $this->responsesNotRetried = new SensitiveParameterValue(new WeakMap);
+   208   999x          $this->serviceAuthorized = new SensitiveParameterValue(new WeakMap);
+   209   999x          $this->maxRetryAfterWaitMs = match (true) {
+   210   999x              null === $maxRetryAfterWait => null,
+   211   995x              is_nan($maxRetryAfterWait), 0.0 > $maxRetryAfterWait => 0.0,
+   212   993x              default => $maxRetryAfterWait * 1000.0,
+   213   999x          };
    214             }
    215
    216             /**
    217              * Describe the request manager for var_dump() and print_r() without revealing credentials.
    218              *
    219              * Only the base URL, the retry limit and whether a static Authorization header is
    220              * configured are shown. The header value, the HTTP client and the authentication
    221              * service are left out. dump(), var_export() and an (array) cast read the properties
    222              * directly: they see a SensitiveParameterValue in place of the header value, the
    223              * PSR-18 client, its wrapper and the requests kept for resending, and the other
    224              * collaborators as they are. serialize() of a request manager throws, because a
    225              * SensitiveParameterValue cannot be serialized.
    226              *
    227              * @return array{url: string, maxRetries: int, authorizationHeader: string|null} The base URL, the retry limit,
    228              *                                                                               and '[redacted]' or null for the
    229              *                                                                               static header
    230              */
    231             public function __debugInfo(): array
    232             {
+   233    38x          return [
+   234    38x              'url' => $this->url,
+   235    38x              'maxRetries' => $this->maxRetries,
+   236    38x              'authorizationHeader' => null === $this->authorizationHeader ? null : RequestRedactor::PLACEHOLDER,
+   237    38x          ];
    238             }
    239
    240             /**
    241              * @inheritDoc
    242              *
    243              * @throws InvalidArgumentException If message translation parameters are invalid
    244              * @throws ReflectionException      If exception location capture fails
    245              */
    246             #[Override]
    247             public static function handleResponseException(
    248                 ResponseInterface $response,
    249                 ?RequestInterface $request = null,
    250             ): never {
+   251   245x          $handles = [
+   252   245x              400 => NetworkError::Invalid,
+   253   245x              401 => NetworkError::Unauthenticated,
+   254   245x              403 => NetworkError::Forbidden,
+   255   245x              404 => NetworkError::UndefinedEndpoint,
+   256   245x              409 => NetworkError::Conflict,
+   257   245x              422 => NetworkError::Timeout,
+   258   245x              500 => NetworkError::Server,
+   259   245x          ];
    260
+   261   245x          $status = $response->getStatusCode();
+   262   245x          $kind = $handles[$status] ?? NetworkError::Unexpected;
+   263   245x          $fallback = isset($handles[$status])
+   264   186x              ? 'Unknown error'
+   265    61x              : Translator::trans(Messages::NETWORK_UNEXPECTED_STATUS, ['status_code' => $status]);
    266
+   267   245x          throw $kind->exception(request: $request, response: $response, context: self::parseError($response, $fallback));
    268             }
    269
    270             /**
    271              * Read the path of the base URL every API request is sent under.
    272              *
    273              * @internal Only HttpService calls this, to name the operation a request path addresses
    274              *
    275              * @return string The base URL's path (for example '/fga' for 'https://gw.example/fga'), or '' when it has none
    276              */
    277             public function basePath(): string
    278             {
+   279   733x          $path = parse_url($this->url, PHP_URL_PATH);
    280
+   281   733x          return is_string($path) ? $path : '';
    282             }
    283
    284             /**
    285              * Execute multiple tasks concurrently using Fibers.
    286              *
    287              * This method creates and manages Fibers for concurrent execution of the
    288              * provided tasks. It respects the maximum parallelism limit and efficiently
    289              * schedules fiber execution to maximize throughput.
    290              *
    291              * @param array<callable(): (FailureInterface|SuccessInterface)> $tasks               Array of tasks to execute concurrently
    292              * @param int                                                    $maxParallelRequests Maximum concurrent requests
    293              * @param bool                                                   $stopOnFirstError    Whether to stop on first error
    294              *
    295              * @throws Throwable If task execution fails
    296              *
    297              * @return array<FailureInterface|SuccessInterface> Results from all tasks in the same order as input
    298              */
    299             public function executeParallel(array $tasks, int $maxParallelRequests, bool $stopOnFirstError): array
    300             {
+   301   831x          if ([] === $tasks) {
+   302     1x              return [];
    303                 }
    304
    305                 // If no parallelism requested or only one task, execute sequentially
+   306   830x          if (1 >= $maxParallelRequests || 1 === count($tasks) || ! $this->concurrentExecutor->supportsConcurrency()) {
+   307   822x              return $this->executeSequential($tasks, $stopOnFirstError);
    308                 }
    309
    310                 // Use the concurrent executor for parallel execution
    311                 /** @var array<int, callable(): (FailureInterface|SuccessInterface)> $tasks */
+   312     8x          $results = $this->concurrentExecutor->executeParallel($tasks, $maxParallelRequests, $stopOnFirstError);
    313
    314                 // Convert any Throwables to Failure results
+   315     8x          return array_map(static function ($result): FailureInterface | SuccessInterface {
+   316     8x              if ($result instanceof Throwable) {
+   317     1x                  return new Failure($result);
    318                     }
    319
+   320     8x              return $result;
+   321     8x          }, $results);
    322             }
    323
    324             /**
    325              * @inheritDoc
    326              *
    327              * @throws InvalidArgumentException If message translation parameters are invalid
    328              * @throws LogicException           If the held HTTP client is not a PSR-18 client
    329              * @throws ReflectionException      If exception location capture fails
    330              */
    331             #[Override]
    332             public function getHttpClient(): ClientInterface
    333             {
+   334   862x          $httpClient = $this->httpClient();
    335
+   336   862x          if (! $httpClient instanceof ClientInterface) {
+   337    52x              $httpClient = DiscoveredHttpClient::find();
    338
+   339    52x              if (null === $httpClient) {
+   340     5x                  throw ConfigurationError::HttpClientMissing->exception();
    341                     }
    342
+   343    47x              $this->httpClient = new SensitiveParameterValue($httpClient);
    344                 }
    345
+   346   857x          return $httpClient;
    347             }
    348
    349             /**
    350              * @inheritDoc
    351              *
    352              * @throws InvalidArgumentException If message translation parameters are invalid
    353              * @throws ReflectionException      If exception location capture fails
    354              */
    355             #[Override]
    356             public function getHttpRequestFactory(): RequestFactoryInterface
    357             {
+   358   867x          if (! $this->httpRequestFactory instanceof RequestFactoryInterface) {
+   359    48x              $httpRequestFactory = Discover::httpRequestFactory();
    360
+   361    48x              if (null === $httpRequestFactory) {
    362                         throw ConfigurationError::HttpRequestFactoryMissing->exception();
    363                     }
    364
+   365    48x              $this->httpRequestFactory = $httpRequestFactory;
    366                 }
    367
+   368   867x          return $this->httpRequestFactory;
    369             }
    370
    371             /**
    372              * @inheritDoc
    373              *
    374              * @throws InvalidArgumentException If message translation parameters are invalid
    375              * @throws ReflectionException      If exception location capture fails
    376              */
    377             #[Override]
    378             public function getHttpResponseFactory(): ResponseFactoryInterface
    379             {
+   380     1x          if (! $this->httpResponseFactory instanceof ResponseFactoryInterface) {
    381                     $httpResponseFactory = Discover::httpResponseFactory();
    382
    383                     if (null === $httpResponseFactory) {
    384                         throw ConfigurationError::HttpResponseFactoryMissing->exception();
    385                     }
    386
    387                     $this->httpResponseFactory = $httpResponseFactory;
    388                 }
    389
+   390     1x          return $this->httpResponseFactory;
    391             }
    392
    393             /**
    394              * @inheritDoc
    395              *
    396              * @throws InvalidArgumentException If message translation parameters are invalid
    397              * @throws ReflectionException      If exception location capture fails
    398              */
    399             #[Override]
    400             public function getHttpStreamFactory(): StreamFactoryInterface
    401             {
+   402   906x          if (! $this->httpStreamFactory instanceof StreamFactoryInterface) {
+   403    48x              $httpStreamFactory = Discover::httpStreamFactory();
    404
+   405    48x              if (null === $httpStreamFactory) {
    406                         throw ConfigurationError::HttpStreamFactoryMissing->exception();
    407                     }
    408
+   409    48x              $this->httpStreamFactory = $httpStreamFactory;
    410                 }
    411
+   412   906x          return $this->httpStreamFactory;
    413             }
    414
    415             /**
    416              * @inheritDoc
    417              *
    418              * @throws AuthenticationException  If the PSR-7 library rejects the Authorization header value: the SDK's, or
    419              *                                  the request context's own when the SDK has none
    420              * @throws InvalidArgumentException If message translation parameters are invalid
    421              * @throws ReflectionException      If exception location capture fails
    422              * @throws Throwable                If authentication header retrieval fails
    423              */
    424             #[Override]
    425             public function request(ClientRequestInterface $request): RequestInterface
    426             {
    427                 try {
+   428   898x              $context = $request->getRequest($this->getHttpStreamFactory());
+   429     9x          } catch (JsonException $jsonException) {
+   430     9x              if (JSON_ERROR_UTF8 !== $jsonException->getCode()) {
+   431     1x                  throw $jsonException;
    432                     }
    433
+   434     8x              $message = Translator::trans(Messages::REQUEST_INVALID_ENCODING);
    435
+   436     8x              throw ClientError::Validation->exception(context: ['message' => $message]);
    437                 }
    438
+   439   889x          $method = $context->getMethod();
+   440   889x          $uri = $context->getUrl();
+   441   889x          $headers = $context->getHeaders();
+   442   889x          $body = $context->getBody();
    443
+   444   889x          if ($context->useApiUrl()) {
+   445   887x              $uri = $this->url . '/' . trim($uri, '/');
    446                 }
    447
+   448   889x          $headers['User-Agent'] = sprintf('openfga-sdk php/%s', Client::VERSION);
+   449   889x          $headers['Content-Type'] ??= 'application/json';
    450
    451                 // Try to get authorization header from authentication service first, then fall back to static header
+   452   889x          $retryWait = new RetryWait($this->maxRetryAfterWaitMs);
+   453   889x          $authHeader = $this->serviceAuthorization($retryWait);
+   454   820x          $fromService = null !== $authHeader;
+   455   820x          $authHeader ??= $this->authorizationHeader();
    456
+   457   820x          $built = $this->getHttpRequestFactory()->createRequest(
+   458   820x              method: $method->value,
+   459   820x              uri: $uri,
+   460   820x          );
    461
+   462   820x          foreach ($headers as $name => $value) {
+   463   820x              if (0 === strcasecmp($name, 'Authorization')) {
+   464     6x                  $authHeader ??= $value;
    465
+   466     6x                  continue;
    467                     }
    468
+   469   820x              $built = $built->withHeader($name, $value);
    470                 }
    471
+   472   820x          if (null !== $authHeader) {
+   473   177x              $built = self::withAuthorization($built, $authHeader);
    474                 }
    475
+   476   815x          if ($body instanceof StreamInterface) {
+   477   390x              $built = $built->withBody($body);
    478                 }
    479
+   480   815x          if ($context->isResendable()) {
+   481   665x              $resendable = $this->resendable();
+   482   665x              $resendable[$built] = true;
    483                 }
    484
+   485   815x          if (! $context->retriesResponses()) {
+   486    59x              $responsesNotRetried = $this->responsesNotRetried();
+   487    59x              $responsesNotRetried[$built] = true;
    488                 }
    489
+   490   815x          if ($fromService) {
+   491   140x              $serviceAuthorized = $this->serviceAuthorized();
+   492   140x              $serviceAuthorized[$built] = $retryWait;
    493                 }
    494
+   495   815x          $ceiling = $context->maxResponseBytes();
    496
+   497   815x          if (null !== $ceiling) {
+   498   209x              $responseCeilings = $this->responseCeilings();
+   499   209x              $responseCeilings[$built] = $ceiling;
    500                 }
    501
+   502   815x          return $built;
    503             }
    504
    505             /**
    506              * Read the size ceiling of the answer to a request built by request().
    507              *
    508              * @internal Only HttpService calls this, to limit how much of the response it reads
    509              *
    510              * @param RequestInterface $request The request as request() built it
    511              *
    512              * @throws LogicException If the held ceilings are not in a WeakMap
    513              *
    514              * @return int|null The most bytes a valid answer takes (for example 1048576), or null when only the client's
    515              *                  limit applies
    516              */
    517             public function responseCeiling(#[SensitiveParameter] RequestInterface $request): ?int
    518             {
    519                 /** @var mixed $ceiling */
+   520   759x          $ceiling = $this->responseCeilings()[$request] ?? null;
    521
+   522   759x          return is_int($ceiling) ? $ceiling : null;
    523             }
    524
    525             /**
    526              * @inheritDoc
    527              *
    528              * @throws ConfigurationException   If no PSR-18 HTTP client was given and none can be discovered
    529              * @throws InvalidArgumentException If message translation parameters are invalid
    530              * @throws ReflectionException      If exception location capture fails
    531              * @throws Throwable                If the request fails and cannot be recovered
    532              */
    533             #[Override]
    534             public function send(#[SensitiveParameter] RequestInterface $request): ResponseInterface
    535             {
    536                 /** @var mixed $tokenWait */
+   537   781x          $tokenWait = $this->serviceAuthorized()[$request] ?? null;
    538
+   539   781x          return $this->sendPrepared(
+   540   781x              RequestRedactor::copy($request, $this->getHttpRequestFactory(), $this->getHttpStreamFactory()),
+   541   781x              new SensitiveParameterValue($request),
+   542   781x              $this->resendable()->offsetExists($request),
+   543   781x              ! $this->responsesNotRetried()->offsetExists($request),
+   544   781x              $tokenWait instanceof RetryWait,
+   545   781x              $tokenWait instanceof RetryWait ? clone $tokenWait : new RetryWait($this->maxRetryAfterWaitMs),
+   546   781x          );
    547             }
    548
    549             /**
    550              * Send requests built by request() at once, each exactly once.
    551              *
    552              * Use it to send a group of independent requests, such as the chunks of a
    553              * non-transactional write, concurrently through an HTTPlug async client. Check
    554              * sendsConcurrently() first. A telemetry span is opened for every request, with
    555              * its redacted copy, before any is sent, and each is closed with its result once
    556              * all of them have settled. Nothing is retried, neither after a transport failure
    557              * nor after a refused response such as a 429: each response comes back as it
    558              * arrived, whatever its status, for the caller to judge. Whatever the HTTP client
    559              * throws for a request becomes the same Request failure send() builds, carrying
    560              * the redacted request, the class name and cut message of what was thrown, and
    561              * never the throwable itself. A telemetry provider that throws fails only that
    562              * request in the same way; if it throws while opening a span, that request is
    563              * not sent.
    564              *
    565              * @internal Only HttpService calls this, to send the chunks of a write concurrently
    566              *
    567              * @param list<RequestInterface> $requests The requests to send, each as request() built it
    568              *
    569              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    570              * @throws InvalidArgumentException If message translation parameters are invalid
    571              * @throws LogicException           If the HTTP client cannot send asynchronously; check sendsConcurrently() first
    572              * @throws ReflectionException      If exception location capture fails
    573              * @throws RuntimeException         If a request's body cannot be read
    574              *
    575              * @return list<NetworkException|ResponseInterface> Each request's response, or its Request failure, in request order
    576              */
    577             public function sendAll(#[SensitiveParameter] array $requests): array
    578             {
+   579    33x          $wrapper = $this->asyncWrapper();
    580
+   581    33x          if (! $wrapper instanceof PsrHttpClient) {
+   582     1x              throw new LogicException("sendAll() needs an HTTP client that implements HTTPlug's HttpAsyncClient; check sendsConcurrently() first.");
    583                 }
    584
+   585    32x          $results = [];
+   586    32x          $opened = [];
+   587    32x          $sending = [];
    588
+   589    32x          foreach ($requests as $index => $request) {
+   590    30x              $safe = RequestRedactor::copy($request, $this->getHttpRequestFactory(), $this->getHttpStreamFactory());
    591
    592                     try {
+   593    30x                  $opened[] = [$index, $safe, $this->telemetry?->startHttpRequest($safe)];
+   594    30x                  $sending[] = $request;
+   595     1x              } catch (Throwable $throwable) {
+   596     1x                  $results[$index] = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    597                     }
    598                 }
    599
+   600    32x          foreach ($wrapper->sendAll($sending) as $position => $outcome) {
+   601    30x              [$index, $safe, $span] = $opened[$position];
+   602    30x              $results[$index] = $this->closeSpan($safe, $span, $outcome);
    603                 }
    604
+   605    32x          ksort($results);
    606
+   607    32x          return array_values($results);
    608             }
    609
    610             /**
    611              * Tell whether sendAll() can send requests concurrently.
    612              *
    613              * True when the HTTP client wrapper is the SDK's own PsrHttpClient and the PSR-18
    614              * client it holds also implements HTTPlug's HttpAsyncClient. A custom wrapper never
    615              * sends concurrently.
    616              *
    617              * @internal Only HttpService calls this, to choose between send() and sendAll()
    618              *
    619              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    620              * @throws InvalidArgumentException If message translation parameters are invalid
    621              * @throws LogicException           If a held HTTP client or wrapper has the wrong type
    622              * @throws ReflectionException      If exception location capture fails
    623              *
    624              * @return bool True when sendAll() may be called
    625              */
    626             public function sendsConcurrently(): bool
    627             {
+   628    32x          return $this->asyncWrapper() instanceof PsrHttpClient;
    629             }
    630
    631             /**
    632              * Tell whether a response refuses a request that may be sent again.
    633              *
    634              * @param  ResponseInterface $response   The response to the request (for example a 429)
    635              * @param  bool              $resendable Whether the request is safe to repeat
    636              * @return bool              True for a 429, or for a 408, 422, 502, 503 or 504 to a resendable request
    637              */
    638             private static function isRefused(ResponseInterface $response, bool $resendable): bool
    639             {
+   640   109x          $status = $response->getStatusCode();
    641
+   642   109x          return 429 === $status || ($resendable && in_array($status, self::RESENDABLE_RETRY_STATUSES, true));
    643             }
    644
    645             /**
    646              * Read the server's error message and error code from an HTTP error response.
    647              *
    648              * OpenFGA answers an error with a JSON object such as
    649              * {"code":"validation_error","message":"invalid relation: nope"}. The message goes under
    650              * `error` and the code under `code`, the code only when it is a string. When the message is
    651              * missing, blank or not a string, `error` holds the code instead, or else the response's
    652              * reason phrase (for example 'Bad Request'), or else the fallback. A body that is a JSON
    653              * string gives that string, and any other body, including a JSON object with neither a
    654              * message nor a code, gives itself as it is under `error`, with no `code`. An empty body
    655              * gives the fallback. Control characters in the text are escaped, such as a line break as
    656              * %0A, and text longer than 8 KiB is cut to 8 KiB.
    657              *
    658              * @param  ResponseInterface                   $response The HTTP error response to read
    659              * @param  string                              $fallback The text for an empty body, or for an error with no
    660              *                                                       message, no code and no reason phrase (for example
    661              *                                                       'Unknown error')
    662              * @return array{error: string, code?: string} The server's message under error, and its code under code
    663              */
    664             private static function parseError(ResponseInterface $response, string $fallback): array
    665             {
+   666   245x          $body = trim((string) $response->getBody());
    667
+   668   245x          if ('' === $body) {
+   669    14x              return ['error' => $fallback];
    670                 }
    671
    672                 try {
    673                     /** @var mixed $decoded */
+   674   231x              $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
+   675     6x          } catch (JsonException) {
+   676     6x              return ['error' => ErrorText::cut($body)];
    677                 }
    678
+   679   225x          if (is_string($decoded)) {
+   680     4x              return ['error' => ErrorText::cut($decoded)];
    681                 }
    682
+   683   221x          if (! is_array($decoded) || (! array_key_exists('message', $decoded) && ! array_key_exists('code', $decoded))) {
+   684    46x              return ['error' => ErrorText::cut($body)];
    685                 }
    686
+   687   175x          $message = isset($decoded['message']) && is_string($decoded['message']) ? $decoded['message'] : '';
+   688   175x          $code = isset($decoded['code']) && is_string($decoded['code']) ? $decoded['code'] : null;
+   689   175x          $reason = $response->getReasonPhrase();
    690
+   691   175x          $error = ['error' => ErrorText::cut(match (true) {
+   692   175x              '' !== trim($message) => $message,
+   693     8x              null !== $code && '' !== trim($code) => $code,
+   694     4x              '' !== $reason => $reason,
+   695   175x              default => $fallback,
+   696   175x          })];
    697
+   698   175x          if (null !== $code) {
+   699   171x              $error['code'] = ErrorText::cut($code);
    700                 }
    701
+   702   175x          return $error;
    703             }
    704
    705             /**
    706              * Put an Authorization header on a request.
    707              *
    708              * @param RequestInterface $request The request to carry the header
    709              * @param string           $header  The header value (for example 'Bearer abc')
    710              *
    711              * @throws AuthenticationException  If the PSR-7 library rejects the value, such as a token with a line break
    712              * @throws InvalidArgumentException If message translation parameters are invalid
    713              * @throws ReflectionException      If exception location capture fails
    714              *
    715              * @return RequestInterface The request with the header set
    716              */
    717             private static function withAuthorization(
    718                 #[SensitiveParameter]
    719                 RequestInterface $request,
    720                 #[SensitiveParameter]
    721                 string $header,
    722             ): RequestInterface {
    723                 try {
+   724   177x              return $request->withHeader('Authorization', $header);
+   725     5x          } catch (Throwable $thrown) {
+   726     5x              throw AuthenticationError::TokenInvalid->exception(context: ['exception' => $thrown::class]);
    727                 }
    728             }
    729
    730             /**
    731              * Read the HTTP client wrapper when it can send concurrently.
    732              *
    733              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    734              * @throws InvalidArgumentException If message translation parameters are invalid
    735              * @throws LogicException           If a held HTTP client or wrapper has the wrong type
    736              * @throws ReflectionException      If exception location capture fails
    737              *
    738              * @return PsrHttpClient|null The wrapper when it is a PsrHttpClient that sends concurrently, or null
    739              */
    740             private function asyncWrapper(): ?PsrHttpClient
    741             {
+   742    40x          $wrapper = $this->getHttpClientWrapper();
    743
+   744    39x          return $wrapper instanceof PsrHttpClient && $wrapper->sendsConcurrently() ? $wrapper : null;
    745             }
    746
    747             /**
    748              * Read the static Authorization header value out of its SensitiveParameterValue.
    749              *
    750              * @throws LogicException If the held value is not a string
    751              *
    752              * @return string|null The header value given to the constructor (for example 'Bearer abc'), or null for none
    753              */
    754             private function authorizationHeader(): ?string
    755             {
+   756   678x          return null === $this->authorizationHeader ? null : HeldValue::string($this->authorizationHeader);
    757             }
    758
    759             /**
    760              * Close a request's telemetry span with what came back for it, and turn a throw into a Request failure.
    761              *
    762              * @param RequestInterface            $safe    The request with its credentials redacted
    763              * @param object|null                 $span    The span startHttpRequest() opened for the request
    764              * @param ResponseInterface|Throwable $outcome The response, or what the HTTP client threw for the request, which
    765              *                                             may hold the real request
    766              *
    767              * @throws InvalidArgumentException If message translation parameters are invalid
    768              * @throws ReflectionException      If exception location capture fails
    769              *
    770              * @return NetworkException|ResponseInterface The response, or the Request failure the span was closed with
    771              */
    772             private function closeSpan(
    773                 RequestInterface $safe,
    774                 ?object $span,
    775                 #[SensitiveParameter]
    776                 ResponseInterface | Throwable $outcome,
    777             ): NetworkException | ResponseInterface {
+   778    30x          if ($outcome instanceof Throwable) {
+   779     5x              $outcome = $this->requestFailure($safe, $outcome::class, $outcome->getMessage());
    780                 }
    781
    782                 try {
+   783    30x              $this->telemetry?->endHttpRequest(
+   784    30x                  $span,
+   785    30x                  $outcome instanceof ResponseInterface ? $outcome : null,
+   786    30x                  $outcome instanceof NetworkException ? $outcome : null,
+   787    30x              );
+   788     1x          } catch (Throwable $throwable) {
+   789     1x              return $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    790                 }
    791
+   792    30x          return $outcome;
    793             }
    794
    795             /**
    796              * Execute a single HTTP request without retry logic.
    797              *
    798              * Performs the actual HTTP request using the configured PSR-18 client. This
    799              * method is called once without a retry strategy, or by the retry strategy for
    800              * each attempt. Whatever the HTTP client throws may hold the real request, in a
    801              * property or in its trace, so every throwable is replaced by a Request failure
    802              * carrying the redacted copy, the original class name and its cut message before
    803              * telemetry or the retry strategy sees it.
    804              *
    805              * @param RequestInterface               $safe The request with its credentials redacted, given to telemetry
    806              * @param SensitiveParameterValue<mixed> $real The request as it is sent on the wire
    807              *
    808              * @throws InvalidArgumentException If message translation parameters are invalid
    809              * @throws NetworkException         When the HTTP client throws anything at all
    810              * @throws ReflectionException      If exception location capture fails
    811              *
    812              * @return ResponseInterface The HTTP response
    813              */
    814             private function executeRequest(RequestInterface $safe, SensitiveParameterValue $real): ResponseInterface
    815             {
+   816   818x          $span = $this->telemetry?->startHttpRequest($safe);
    817
    818                 try {
+   819   818x              $response = $this->getHttpClientWrapper()->send(HeldValue::request($real));
+   820   709x              $this->telemetry?->endHttpRequest($span, $response);
    821
+   822   709x              return $response;
+   823   120x          } catch (Throwable $throwable) {
+   824   120x              $failure = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    825
+   826   120x              $this->telemetry?->endHttpRequest($span, null, $failure);
    827
+   828   120x              throw $failure;
    829                 }
    830             }
    831
    832             /**
    833              * Execute tasks sequentially without Fibers.
    834              *
    835              * @param  array<callable(): (FailureInterface|SuccessInterface)> $tasks            Array of tasks to execute
    836              * @param  bool                                                   $stopOnFirstError Whether to stop on first error
    837              * @return array<FailureInterface|SuccessInterface>
    838              */
    839             private function executeSequential(array $tasks, bool $stopOnFirstError): array
    840             {
+   841   822x          $results = [];
    842
+   843   822x          foreach ($tasks as $task) {
    844                     try {
+   845   822x                  $result = $task();
+   846   822x                  $results[] = $result;
    847
    848                         // Stop if we encounter an error and stopOnFirstError is enabled
+   849   822x                  if ($stopOnFirstError && $result instanceof FailureInterface) {
+   850   822x                      break;
    851                         }
    852                     } catch (Throwable $throwable) {
    853                         $results[] = new Failure($throwable);
    854
    855                         if ($stopOnFirstError) {
    856                             break;
    857                         }
    858                     }
    859                 }
    860
+   861   822x          return $results;
    862             }
    863
    864             /**
    865              * Execute a single HTTP request with retry logic.
    866              *
    867              * Handles the execution of a single HTTP request, applying retry logic
    868              * based on the configured maxRetries setting. A request that is not
    869              * resendable is attempted once after a transport error and never reaches
    870              * the retry strategy's execute(), because the server may already have
    871              * applied it. This method provides a unified execution path for both
    872              * single and concurrent requests.
    873              *
    874              * A response the server refused is answered by sending the request again: a
    875              * 429 for any request that retries responses, and a 408, 422, 502, 503 or 504
    876              * for one that is also resendable. Before each retry the refused response's body
    877              * is closed without being read, and the wait is what its `Retry-After` header
    878              * asks, or else the retry strategy's getRetryDelay() for the number of sends so
    879              * far, never more than 30 seconds. Each retry after a refused response is reported
    880              * to telemetry with that wait before the wait begins, and anything telemetry throws
    881              * while it records the retry is dropped. Transport retries and response retries share
    882              * one budget, so the request is sent at most maxRetries + 1 times in all, not
    883              * counting the resend after a 401 described below. The last response is returned as
    884              * it arrived. Since the waits can outlast a token, a request that request() built
    885              * with the authentication service's Authorization header carries the header the
    886              * service gives at that moment when it is sent again after a refused response. Any other request is sent again as it is.
    887              *
    888              * A 401 to a request that carries the authentication service's Authorization header
    889              * is reported to that service when it implements RenewingAuthenticationServiceInterface.
    890              * If the service renews its token, the request is sent once more with the new header,
    891              * also when it is a write, does not retry responses or has no retries left, because
    892              * the server refused it before acting on it. That happens once per request, without a
    893              * wait, is reported to telemetry as a retry, and leaves the retry budget as it was.
    894              *
    895              * When a limit on waiting is set, the refused response is returned instead of
    896              * waiting once the next wait would take the API request's total wait past it,
    897              * counting the waits of the token requests made for it. A limit of 0 returns
    898              * the first refused response. Transport retries are not counted against the limit.
    899              *
    900              * A NetworkException, including one a retry strategy throws, and an
    901              * AuthenticationException from fetching that header, are rethrown as they are;
    902              * anything else the retry strategy, or telemetry while it records an HTTP span,
    903              * throws becomes a Request failure that names its class and cut message but does
    904              * not chain it.
    905              *
    906              * @param RequestInterface               $safe                 The request with its credentials redacted, given to
    907              *                                                             telemetry, the retry strategy and exceptions
    908              * @param SensitiveParameterValue<mixed> $real                 The request as it is sent on the wire
    909              * @param bool                           $resendable           Whether the request may be sent again after a transport
    910              *                                                             error or a 408, 422, 502, 503 or 504
    911              * @param bool                           $retryResponses       Whether the request may be sent again after a refused
    912              *                                                             response
    913              * @param bool                           $refreshAuthorization Whether a retry after a refused response carries a fresh
    914              *                                                             Authorization header, and the first 401 may renew it
    915              *                                                             (true only for a request request() built with the
    916              *                                                             authentication service's header)
    917              * @param RetryWait                      $retryWait            The waiting left to the API request and its token
    918              *                                                             requests
    919              *
    920              * @throws ClientThrowable
    921              * @throws InvalidArgumentException
    922              * @throws NetworkException         If the request fails after all retries
    923              * @throws ReflectionException
    924              *
    925              * @return ResponseInterface The HTTP response
    926              */
    927             private function executeSingleRequest(
    928                 RequestInterface $safe,
    929                 SensitiveParameterValue $real,
    930                 bool $resendable,
    931                 bool $retryResponses,
    932                 bool $refreshAuthorization,
    933                 RetryWait $retryWait,
    934             ): ResponseInterface {
+   935   818x          $sends = 0;
+   936   818x          $maxRetries = $this->maxRetries;
+   937   818x          $mayRenew = $refreshAuthorization;
    938
    939                 try {
+   940   818x              while (true) {
+   941   818x                  $response = $this->transmit($safe, $real, $resendable, $maxRetries, $sends);
    942
+   943   709x                  if ($mayRenew && $this->renewsAuthorization($response, $real)) {
+   944    27x                      $mayRenew = false;
+   945    27x                      $response->getBody()->close();
+   946    27x                      $real = $this->withCurrentAuthorization($real, $retryWait);
+   947    25x                      $this->recordRetry($safe, $sends + 1, static fn (): int => 0, null);
+   948    25x                      ++$maxRetries;
    949
+   950    25x                      continue;
    951                         }
    952
+   953   709x                  if ($sends > $maxRetries || ! $retryResponses || ! self::isRefused($response, $resendable)) {
+   954   698x                      return $response;
    955                         }
    956
+   957    67x                  $wait = RetryAfter::milliseconds($response)
+   958    23x                      ?? RetryAfter::cap($this->retryStrategy->getRetryDelay($sends));
    959
+   960    67x                  if (! $retryWait->take($wait)) {
+   961    15x                      return $response;
    962                         }
    963
+   964    60x                  $this->recordRetry($safe, $sends + 1, static fn (): int => $wait, null);
+   965    60x                  $response->getBody()->close();
+   966    60x                  usleep($wait * 1000);
    967
+   968    60x                  if ($refreshAuthorization) {
+   969     8x                      $real = $this->withCurrentAuthorization($real, $retryWait);
    970                         }
    971                     }
+   972   113x          } catch (AuthenticationException | NetworkException $exception) {
+   973   113x              throw $exception;
    974                 } catch (Throwable $throwable) {
    975                     throw $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    976                 }
    977             }
    978
    979             /**
    980              * Get the HTTP client wrapper, creating it lazily if needed.
    981              *
    982              * @throws ClientThrowable
    983              * @throws InvalidArgumentException
    984              * @throws LogicException
    985              * @throws ReflectionException
    986              *
    987              * @return HttpClientInterface The HTTP client wrapper
    988              */
    989             private function getHttpClientWrapper(): HttpClientInterface
    990             {
+   991   860x          $wrapper = $this->httpClientWrapper();
    992
+   993   860x          if (! $wrapper instanceof HttpClientInterface) {
+   994   860x              $wrapper = new PsrHttpClient($this->getHttpClient());
+   995   855x              $this->httpClientWrapper = new SensitiveParameterValue($wrapper);
    996                 }
    997
+   998   855x          return $wrapper;
    999             }
   1000
   1001             /**
   1002              * Read the PSR-18 client out of its SensitiveParameterValue.
   1003              *
   1004              * @throws LogicException If the held value is not a PSR-18 client
   1005              *
   1006              * @return ClientInterface|null The client given to the constructor or discovered, or null before discovery
   1007              */
   1008             private function httpClient(): ?ClientInterface
   1009             {
+  1010   862x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
   1011             }
   1012
   1013             /**
   1014              * Read the HTTP client wrapper out of its SensitiveParameterValue.
   1015              *
   1016              * @throws LogicException If the held value is not an HttpClientInterface
   1017              *
   1018              * @return HttpClientInterface|null The wrapper given to the constructor or built, or null before it is built
   1019              */
   1020             private function httpClientWrapper(): ?HttpClientInterface
   1021             {
+  1022   860x          return null === $this->httpClientWrapper ? null : HeldValue::httpClient($this->httpClientWrapper);
   1023             }
   1024
   1025             /**
   1026              * Report a retry to telemetry before the request is sent again.
   1027              *
   1028              * The retry is recorded with the outcome 'retry'. The delay is worked out only when there
   1029              * is telemetry to record it, and anything that throws while it is worked out or recorded is
   1030              * dropped, so recording a retry never changes what the request returns.
   1031              *
   1032              * @param RequestInterface $safe      The request with its credentials redacted; its path is the endpoint
   1033              *                                    (for example '/stores')
   1034              * @param int              $attempt   The 1-based number of the send about to happen (the first retry is 2)
   1035              * @param callable(): int  $delayMs   Gives the milliseconds waited before this send: the wait after a
   1036              *                                    refused response, or the time since a failed send ended
   1037              * @param ?Throwable       $exception What the failed send threw, or null after a refused response
   1038              */
   1039             private function recordRetry(RequestInterface $safe, int $attempt, callable $delayMs, ?Throwable $exception): void
   1040             {
   1041                 try {
+  1042    89x              $this->telemetry?->recordRetryAttempt(
+  1043    89x                  $safe->getUri()->getPath(),
+  1044    89x                  $attempt,
+  1045    89x                  $delayMs(),
+  1046    89x                  'retry',
+  1047    89x                  $exception,
+  1048    89x              );
+  1049     2x          } catch (Throwable) {
   1050                 }
   1051             }
   1052
   1053             /**
   1054              * Report a 401 to the authentication service, when it can replace the token behind it.
   1055              *
   1056              * @param ResponseInterface              $response The response to the request
   1057              * @param SensitiveParameterValue<mixed> $real     The request as it was sent on the wire
   1058              *
   1059              * @throws LogicException If the held value is not a PSR-7 request
   1060              *
   1061              * @return bool True when the request should be sent again with the header the service gives next
   1062              */
   1063             private function renewsAuthorization(ResponseInterface $response, SensitiveParameterValue $real): bool
   1064             {
+  1065   109x          return 401 === $response->getStatusCode()
+  1066   109x              && $this->authenticationService instanceof RenewingAuthenticationServiceInterface
+  1067   109x              && $this->authenticationService->renew(HeldValue::request($real)->getHeaderLine('Authorization'));
   1068             }
   1069
   1070             /**
   1071              * Build the exception for a request the HTTP client could not send.
   1072              *
   1073              * The exception carries the redacted request, the failure's message and the class name
   1074              * of what was thrown. The message is shown as RequestRedactor::failureText() shows it: without
   1075              * the request URL's user info, query or fragment, its control characters escaped, and cut to
   1076              * 8 KiB. It takes them as strings and never the throwable itself, so its own trace cannot hold
   1077              * the HTTP client's exception, which may hold the real request, credentials included.
   1078              *
   1079              * @param RequestInterface $safe    The request with its credentials redacted
   1080              * @param string           $class   The class of what was thrown
   1081              *                                  (for example 'GuzzleHttp\Exception\ConnectException')
   1082              * @param string           $message The message of what was thrown (for example 'Connection refused')
   1083              *
   1084              * @throws InvalidArgumentException If message translation parameters are invalid
   1085              * @throws ReflectionException      If exception location capture fails
   1086              *
   1087              * @return NetworkException A Request failure whose context holds `message` and `exception`
   1088              */
   1089             private function requestFailure(
   1090                 RequestInterface $safe,
   1091                 string $class,
   1092                 #[SensitiveParameter]
   1093                 string $message,
   1094             ): NetworkException {
+  1095   126x          $shown = RequestRedactor::failureText($message, (string) $safe->getUri());
   1096
+  1097   126x          return NetworkError::Request->exception(request: $safe, context: [
+  1098   126x              'message' => Translator::trans(Messages::NETWORK_ERROR, ['message' => $shown]),
+  1099   126x              'exception' => $class,
+  1100   126x          ]);
   1101             }
   1102
   1103             /**
   1104              * Read the map of resendable requests out of its SensitiveParameterValue.
   1105              *
   1106              * @throws LogicException If the held value is not a WeakMap
   1107              *
   1108              * @return WeakMap<object, mixed> The requests built by request() that may be sent again, each mapped to true
   1109              */
   1110             private function resendable(): WeakMap
   1111             {
+  1112   795x          if ($this->resendable->getValue() instanceof WeakMap) {
+  1113   795x              return $this->resendable->getValue();
   1114                 }
   1115
   1116                 throw new LogicException('The resendable requests must be held in a WeakMap.');
   1117             }
   1118
   1119             /**
   1120              * Read the map of requests whose answers have a size ceiling out of its SensitiveParameterValue.
   1121              *
   1122              * @throws LogicException If the held value is not a WeakMap
   1123              *
   1124              * @return WeakMap<object, mixed> The requests built by request() from a context with a ceiling, each mapped to
   1125              *                                the ceiling in bytes
   1126              */
   1127             private function responseCeilings(): WeakMap
   1128             {
+  1129   761x          if ($this->responseCeilings->getValue() instanceof WeakMap) {
+  1130   761x              return $this->responseCeilings->getValue();
   1131                 }
   1132
   1133                 throw new LogicException('The response ceilings must be held in a WeakMap.');
   1134             }
   1135
   1136             /**
   1137              * Read the map of requests whose refused responses are not retried out of its SensitiveParameterValue.
   1138              *
   1139              * @throws LogicException If the held value is not a WeakMap
   1140              *
   1141              * @return WeakMap<object, mixed> The requests built by request() from a context that does not retry responses,
   1142              *                                each mapped to true
   1143              */
   1144             private function responsesNotRetried(): WeakMap
   1145             {
+  1146   800x          if ($this->responsesNotRetried->getValue() instanceof WeakMap) {
+  1147   800x              return $this->responsesNotRetried->getValue();
   1148                 }
   1149
   1150                 throw new LogicException('The requests whose responses are not retried must be held in a WeakMap.');
   1151             }
   1152
   1153             /**
   1154              * Send a token request built by an authentication strategy.
   1155              *
   1156              * The request is built from the context exactly as given (method, URL, headers
   1157              * and body) and sent through the HTTP client, with the usual retry policy when
   1158              * the context says it may be resent. It bypasses HttpService, so it never
   1159              * reaches the request events or getLastRequest(), and it never carries the
   1160              * Authorization header. The retry strategy, telemetry and any exception
   1161              * receive a copy without its body, which holds the client secret.
   1162              *
   1163              * @param RequestContext $context   The token request built by the authentication strategy
   1164              * @param RetryWait      $retryWait The waiting left to the API request the token is for, which this request's
   1165              *                                  retries draw on
   1166              *
   1167              * @throws ClientThrowable          If a PSR-17 factory or the HTTP client is not available
   1168              * @throws InvalidArgumentException If message translation parameters are invalid
   1169              * @throws ReflectionException      If exception location capture fails
   1170              * @throws Throwable                If the request fails and cannot be recovered
   1171              *
   1172              * @return ResponseInterface The issuer's response, whatever its status
   1173              */
   1174             private function sendAuthenticationRequest(
   1175                 #[SensitiveParameter]
   1176                 RequestContext $context,
   1177                 RetryWait $retryWait,
   1178             ): ResponseInterface {
+  1179   111x          $request = $this->getHttpRequestFactory()->createRequest(
+  1180   111x              method: $context->getMethod()->value,
+  1181   111x              uri: $context->getUrl(),
+  1182   111x          );
   1183
+  1184   111x          foreach ($context->getHeaders() as $name => $value) {
+  1185   108x              $request = $request->withHeader($name, $value);
   1186                 }
   1187
+  1188   111x          $body = $context->getBody();
   1189
+  1190   111x          if ($body instanceof StreamInterface) {
+  1191   108x              $request = $request->withBody($body);
   1192                 }
   1193
+  1194   111x          return $this->sendPrepared(
+  1195   111x              RequestRedactor::withoutBody($request, $this->getHttpRequestFactory(), $this->getHttpStreamFactory()),
+  1196   111x              new SensitiveParameterValue($request),
+  1197   111x              $context->isResendable(),
+  1198   111x              $context->retriesResponses(),
+  1199   111x              false,
+  1200   111x              $retryWait,
+  1201   111x          );
   1202             }
   1203
   1204             /**
   1205              * Send a request whose real copy is hidden from traces and dumps.
   1206              *
   1207              * Every frame and closure below this point receives the redacted copy for
   1208              * telemetry, the retry strategy and exceptions, and the real request only
   1209              * wrapped in a SensitiveParameterValue, which is unwrapped solely for the
   1210              * PSR-18 client.
   1211              *
   1212              * @param RequestInterface               $safe                 The request with its credentials redacted
   1213              * @param SensitiveParameterValue<mixed> $real                 The request as it is sent on the wire
   1214              * @param bool                           $resendable           Whether the request may be sent again after a transport
   1215              *                                                             error or a 408, 422, 502, 503 or 504
   1216              * @param bool                           $retryResponses       Whether the request may be sent again after a refused
   1217              *                                                             response
   1218              * @param bool                           $refreshAuthorization Whether a retry after a refused response carries a fresh
   1219              *                                                             Authorization header (true only for a request request()
   1220              *                                                             built with the authentication service's header)
   1221              * @param RetryWait                      $retryWait            The waiting left to the API request and its token
   1222              *                                                             requests
   1223              *
   1224              * @throws ConfigurationException   If no PSR-18 HTTP client was given and none can be discovered
   1225              * @throws InvalidArgumentException If message translation parameters are invalid
   1226              * @throws ReflectionException      If exception location capture fails
   1227              * @throws Throwable                If the request fails and cannot be recovered
   1228              *
   1229              * @return ResponseInterface The HTTP response
   1230              */
   1231             private function sendPrepared(
   1232                 RequestInterface $safe,
   1233                 SensitiveParameterValue $real,
   1234                 bool $resendable,
   1235                 bool $retryResponses,
   1236                 bool $refreshAuthorization,
   1237                 RetryWait $retryWait,
   1238             ): ResponseInterface {
+  1239   822x          $this->getHttpClientWrapper();
   1240
+  1241   818x          $task = function () use (
+  1242   818x              $safe,
+  1243   818x              $real,
+  1244   818x              $resendable,
+  1245   818x              $retryResponses,
+  1246   818x              $refreshAuthorization,
+  1247   818x              $retryWait,
+  1248   818x          ): FailureInterface | SuccessInterface {
   1249                     try {
+  1250   818x                  $response = $this->executeSingleRequest(
+  1251   818x                      $safe,
+  1252   818x                      $real,
+  1253   818x                      $resendable,
+  1254   818x                      $retryResponses,
+  1255   818x                      $refreshAuthorization,
+  1256   818x                      $retryWait,
+  1257   818x                  );
   1258
+  1259   709x                  return new Success($response);
+  1260   113x              } catch (Throwable $throwable) {
+  1261   113x                  return new Failure($throwable);
   1262                     }
+  1263   818x          };
   1264
+  1265   818x          $results = $this->executeParallel([$task], 1, true);
   1266
+  1267   818x          if (! isset($results[0])) {
   1268                     $context = ['message' => 'No result returned from request execution'];
   1269
   1270                     throw new NetworkException(kind: NetworkError::Unexpected, context: $context);
   1271                 }
   1272
+  1273   818x          $result = $results[0];
   1274
+  1275   818x          if ($result instanceof FailureInterface) {
+  1276   113x              throw $result->err();
   1277                 }
   1278
   1279                 /** @var ResponseInterface */
+  1280   709x          return $result->unwrap();
   1281             }
   1282
   1283             /**
   1284              * Ask the authentication service for the Authorization header to send now.
   1285              *
   1286              * A token request the service makes for it waits on the budget of the API request the header is for.
   1287              *
   1288              * @param RetryWait $retryWait The waiting left to the API request
   1289              *
   1290              * @throws AuthenticationException  If no usable header can be produced
   1291              * @throws ClientThrowable          If a PSR-17 factory is not available
   1292              * @throws InvalidArgumentException If message translation parameters are invalid
   1293              * @throws ReflectionException      If exception location capture fails
   1294              * @throws Throwable                If the token request fails
   1295              *
   1296              * @return string|null The header value (for example 'Bearer abc'), or null without a service or when it gives none
   1297              */
   1298             private function serviceAuthorization(RetryWait $retryWait): ?string
   1299             {
+  1300   889x          return $this->authenticationService?->getAuthorizationHeader(
+  1301   889x              $this->getHttpStreamFactory(),
   1302                     fn (#[SensitiveParameter] RequestContext $context): ResponseInterface => $this->sendAuthenticationRequest(
+  1303   889x                  $context,
+  1304   889x                  $retryWait,
+  1305   889x              ),
+  1306   889x          );
   1307             }
   1308
   1309             /**
   1310              * Read the map of requests that carry the authentication service's header out of its SensitiveParameterValue.
   1311              *
   1312              * @throws LogicException If the held value is not a WeakMap
   1313              *
   1314              * @return WeakMap<object, mixed> The requests built by request() with the authentication service's
   1315              *                                Authorization header, each mapped to the RetryWait its token request drew on
   1316              */
   1317             private function serviceAuthorized(): WeakMap
   1318             {
+  1319   789x          if ($this->serviceAuthorized->getValue() instanceof WeakMap) {
+  1320   789x              return $this->serviceAuthorized->getValue();
   1321                 }
   1322
   1323                 throw new LogicException('The requests that carry the service header must be held in a WeakMap.');
   1324             }
   1325
   1326             /**
   1327              * Send a request once, or through the retry strategy when it may be resent after a transport error.
   1328              *
   1329              * The retry strategy is given only the retries left of the request's budget, as
   1330              * `max_retries` in its config, and every send it makes is counted against that
   1331              * budget. Each send the retry strategy makes after the first is a retry after a
   1332              * transport error, and is reported to telemetry before it is sent, with the time
   1333              * since the failed send ended and what that send threw. Anything telemetry throws
   1334              * while it records the retry is dropped.
   1335              *
   1336              * @param RequestInterface               $safe       The request with its credentials redacted, given to telemetry
   1337              *                                                   and the retry strategy
   1338              * @param SensitiveParameterValue<mixed> $real       The request as it is sent on the wire
   1339              * @param bool                           $resendable Whether the retry strategy may send the request again
   1340              * @param int                            $maxRetries The number of times the request may be sent again in all
   1341              * @param int                            $sends      The number of times the request has been sent so far, raised by
   1342              *                                                   one for each send made here
   1343              *
   1344              * @throws Throwable If the request fails and the retry strategy does not recover it
   1345              *
   1346              * @return ResponseInterface The HTTP response, whatever its status
   1347              */
   1348             private function transmit(
   1349                 RequestInterface $safe,
   1350                 SensitiveParameterValue $real,
   1351                 bool $resendable,
   1352                 int $maxRetries,
   1353                 int &$sends,
   1354             ): ResponseInterface {
+  1355   818x          $retriesLeft = $maxRetries - $sends;
   1356
+  1357   818x          if (0 >= $retriesLeft || ! $resendable) {
+  1358   687x              ++$sends;
   1359
+  1360   687x              return $this->executeRequest($safe, $real);
   1361                 }
   1362
+  1363   159x          $calls = 0;
+  1364   159x          $endedAt = 0;
+  1365   159x          $failure = null;
   1366
+  1367   159x          return $this->retryStrategy->execute(
+  1368   159x              function () use ($safe, $real, &$sends, &$calls, &$endedAt, &$failure): ResponseInterface {
+  1369   159x                  if (0 < $calls) {
+  1370    13x                      $this->recordRetry(
+  1371    13x                          $safe,
+  1372    13x                          $sends + 1,
+  1373    13x                          static fn (): int => (int) ((hrtime(true) - $endedAt) / 1_000_000),
+  1374    13x                          $failure,
+  1375    13x                      );
   1376                         }
   1377
+  1378   159x                  ++$calls;
+  1379   159x                  ++$sends;
   1380
   1381                         try {
+  1382   159x                      return $this->executeRequest($safe, $real);
+  1383    78x                  } catch (Throwable $throwable) {
+  1384    78x                      $failure = $throwable;
   1385
+  1386    78x                      throw $throwable;
   1387                         } finally {
+  1388   159x                      $endedAt = hrtime(true);
   1389                         }
+  1390   159x              },
+  1391   159x              ['request' => $safe, 'max_retries' => $retriesLeft],
+  1392   159x          );
   1393             }
   1394
   1395             /**
   1396              * Give a request the Authorization header the authentication service gives now.
   1397              *
   1398              * A token can expire while a refused request waits to be sent again, so the
   1399              * header is asked for again, which refreshes the token when it is due. Without
   1400              * an authentication service, or when it gives no header, the request is kept
   1401              * as it is, with the header it was built with.
   1402              *
   1403              * @param SensitiveParameterValue<mixed> $real      The request as it is sent on the wire
   1404              * @param RetryWait                      $retryWait The waiting left to the API request and its token requests
   1405              *
   1406              * @throws AuthenticationException  If no usable header can be produced, or the PSR-7 library rejects it
   1407              * @throws ClientThrowable          If a PSR-17 factory is not available
   1408              * @throws InvalidArgumentException If message translation parameters are invalid
   1409              * @throws ReflectionException      If exception location capture fails
   1410              * @throws Throwable                If the token request fails
   1411              *
   1412              * @return SensitiveParameterValue<mixed> The request to send next, held like the one given
   1413              */
   1414             private function withCurrentAuthorization(
   1415                 SensitiveParameterValue $real,
   1416                 RetryWait $retryWait,
   1417             ): SensitiveParameterValue {
+  1418    30x          $header = $this->serviceAuthorization($retryWait);
   1419
+  1420    29x          if (null === $header) {
   1421                     return $real;
   1422                 }
   1423
+  1424    29x          return new SensitiveParameterValue(self::withAuthorization(HeldValue::request($real), $header));
   1425             }
   1426         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

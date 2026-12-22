[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestManager.php`

# `src/Network/RequestManager.php`

**100.0%** of lines covered: 320 of 320.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Network/RequestManager.php) at `693d5ea`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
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
     21             NetworkError,
     22             NetworkException,
     23         };
     24         use OpenFGA\Exceptions\ClientThrowable;
     25         use OpenFGA\Observability\TelemetryInterface;
     26         use OpenFGA\Requests\RequestInterface as ClientRequestInterface;
     27         use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
     28         use OpenFGA\Services\{AuthenticationServiceInterface, RenewingAuthenticationService};
     29         use OpenFGA\Translation\Translator;
     30         use Override;
     31         use Psr\Http\Client\ClientInterface;
     32         use Psr\Http\Message\{RequestFactoryInterface, RequestInterface, ResponseFactoryInterface, ResponseInterface, StreamFactoryInterface, StreamInterface};
     33         use PsrDiscovery\Discover;
     34         use ReflectionException;
     35         use SensitiveParameter;
     36         use SensitiveParameterValue;
     37         use Throwable;
     38         use WeakMap;
     39
     40         use function array_key_exists;
     41         use function count;
     42         use function hrtime;
     43         use function in_array;
     44         use function is_array;
     45         use function is_nan;
     46         use function is_string;
     47         use function parse_url;
     48         use function sprintf;
     49         use function strcasecmp;
     50
     51         /**
     52          * Concrete implementation of HTTP request management for OpenFGA API communication.
     53          *
     54          * This class provides the core HTTP communication layer for the OpenFGA SDK,
     55          * handling all aspects of request construction, execution, and response processing.
     56          * It integrates with PSR-7 HTTP message interfaces and PSR-18 HTTP clients to
     57          * provide a flexible, testable HTTP transport layer.
     58          *
     59          * The RequestManager manages:
     60          * - PSR-17 factory auto-discovery and configuration
     61          * - HTTP client configuration and request execution
     62          * - Authentication header management
     63          * - Request URL construction and routing
     64          * - Error response parsing and exception handling
     65          * - User-Agent header management for SDK identification
     66          *
     67          * The implementation uses lazy initialization for PSR components, automatically
     68          * discovering suitable implementations when not explicitly provided. This ensures
     69          * compatibility with a wide range of HTTP libraries while maintaining optimal
     70          * performance.
     71          *
     72          * @see RequestManagerInterface Request manager interface
     73          * @see ClientInterface PSR-18 HTTP client
     74          */
     75         final class RequestManager implements RequestManagerInterface
     76         {
     77             /**
     78              * The statuses that send a resendable request again, beside the 429 that sends any request again.
     79              */
     80             private const array RESENDABLE_RETRY_STATUSES = [408, 422, 502, 503, 504];
     81
     82             /**
     83              * The static Authorization header value, held so that only the request it is sent with reveals it, or null.
     84              *
     85              * @var SensitiveParameterValue<mixed>|null
     86              */
     87             private readonly ?SensitiveParameterValue $authorizationHeader;
     88
     89             /**
     90              * Concurrent executor for parallel task execution.
     91              */
     92             private readonly ConcurrentExecutorInterface $concurrentExecutor;
     93
     94             /**
     95              * The most milliseconds one request may wait in all before resending refused responses, or null for no limit.
     96              */
     97             private readonly ?float $maxRetryAfterWaitMs;
     98
     99             /**
    100              * A WeakMap of the PSR-7 requests built by request() that may be sent again after a transport error.
    101              *
    102              * Each request carries its real headers, Authorization included, so the map is held where dumps cannot read it.
    103              *
    104              * @var SensitiveParameterValue<mixed>
    105              */
    106             private readonly SensitiveParameterValue $resendable;
    107
    108             /**
    109              * A WeakMap of the PSR-7 requests built by request() whose refused responses are returned without a retry.
    110              *
    111              * It is held like the resendable requests, for the same reason.
    112              *
    113              * @var SensitiveParameterValue<mixed>
    114              */
    115             private readonly SensitiveParameterValue $responsesNotRetried;
    116
    117             /**
    118              * Retry strategy for handling failures.
    119              */
    120             private readonly RetryStrategyInterface $retryStrategy;
    121
    122             /**
    123              * A WeakMap of the PSR-7 requests built by request() with the authentication service's Authorization header.
    124              *
    125              * Only these are given a fresh header when sent again, so the SDK's token never goes on a request
    126              * it did not build. It is held like the resendable requests, for the same reason.
    127              *
    128              * @var SensitiveParameterValue<mixed>
    129              */
    130             private readonly SensitiveParameterValue $serviceAuthorized;
    131
    132             /**
    133              * The PSR-18 client, given or discovered on first use, held so that only the wrapper receives it, or null.
    134              *
    135              * @var SensitiveParameterValue<mixed>|null
    136              */
    137             private ?SensitiveParameterValue $httpClient;
    138
    139             /**
    140              * HTTP client wrapper for making requests, given or built on first use, held like the PSR-18 client, or null.
    141              *
    142              * @var SensitiveParameterValue<mixed>|null
    143              */
    144             private ?SensitiveParameterValue $httpClientWrapper;
    145
    146             /**
    147              * Create a new RequestManager for OpenFGA API communication.
    148              *
    149              * Constructs a request manager with the specified configuration for communicating
    150              * with the OpenFGA API. PSR components can be explicitly provided for testing
    151              * or specific HTTP client requirements, or left null for automatic discovery.
    152              *
    153              * @param string                              $url                   The base URL for the OpenFGA API endpoint
    154              * @param int                                 $maxRetries            Maximum number of retry attempts for failed requests
    155              * @param string|null                         $authorizationHeader   Optional Authorization header value for API authentication (deprecated - use authenticationService)
    156              * @param ClientInterface|null                $httpClient            Optional PSR-18 HTTP client, auto-discovered if not provided
    157              * @param ResponseFactoryInterface|null       $httpResponseFactory   Optional PSR-17 response factory, auto-discovered if not provided
    158              * @param StreamFactoryInterface|null         $httpStreamFactory     Optional PSR-17 stream factory, auto-discovered if not provided
    159              * @param RequestFactoryInterface|null        $httpRequestFactory    Optional PSR-17 request factory, auto-discovered if not provided
    160              * @param ?TelemetryInterface                 $telemetry
    161              * @param HttpClientInterface|null            $httpClientWrapper     Optional HTTP client wrapper
    162              * @param RetryStrategyInterface|null         $retryStrategy         Optional retry strategy
    163              * @param ConcurrentExecutorInterface|null    $concurrentExecutor    Optional concurrent executor
    164              * @param AuthenticationServiceInterface|null $authenticationService Optional authentication service for dynamic header resolution
    165              * @param float|null                          $maxRetryAfterWait     The most seconds one request may wait in all before resending refused responses (for example 2.0); null for no limit, and a negative or NaN value is treated as 0, which turns response retries off
    166              */
    167             public function __construct(
    168                 private readonly string $url,
    169                 private readonly int $maxRetries,
    170                 #[SensitiveParameter]
    171                 ?string $authorizationHeader = null,
    172                 #[SensitiveParameter]
    173                 ?ClientInterface $httpClient = null,
    174                 private ?ResponseFactoryInterface $httpResponseFactory = null,
    175                 private ?StreamFactoryInterface $httpStreamFactory = null,
    176                 private ?RequestFactoryInterface $httpRequestFactory = null,
    177                 private readonly ?TelemetryInterface $telemetry = null,
    178                 #[SensitiveParameter]
    179                 ?HttpClientInterface $httpClientWrapper = null,
    180                 ?RetryStrategyInterface $retryStrategy = null,
    181                 ?ConcurrentExecutorInterface $concurrentExecutor = null,
    182                 private readonly ?AuthenticationServiceInterface $authenticationService = null,
    183                 ?float $maxRetryAfterWait = null,
    184             ) {
+   185   962x          $this->authorizationHeader = null === $authorizationHeader
+   186   904x              ? null
+   187    59x              : new SensitiveParameterValue($authorizationHeader);
+   188   962x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
+   189   962x          $this->httpClientWrapper = null === $httpClientWrapper ? null : new SensitiveParameterValue($httpClientWrapper);
+   190   962x          $this->retryStrategy = $retryStrategy ?? new ExponentialBackoffRetryStrategy($this->maxRetries);
+   191   962x          $this->concurrentExecutor = $concurrentExecutor ?? new FiberConcurrentExecutor;
+   192   962x          $this->resendable = new SensitiveParameterValue(new WeakMap);
+   193   962x          $this->responsesNotRetried = new SensitiveParameterValue(new WeakMap);
+   194   962x          $this->serviceAuthorized = new SensitiveParameterValue(new WeakMap);
+   195   962x          $this->maxRetryAfterWaitMs = match (true) {
+   196   962x              null === $maxRetryAfterWait => null,
+   197    12x              is_nan($maxRetryAfterWait), 0.0 > $maxRetryAfterWait => 0.0,
+   198    10x              default => $maxRetryAfterWait * 1000.0,
+   199   962x          };
    200             }
    201
    202             /**
    203              * Describe the request manager for var_dump() and print_r() without revealing credentials.
    204              *
    205              * Only the base URL, the retry limit and whether a static Authorization header is
    206              * configured are shown. The header value, the HTTP client and the authentication
    207              * service are left out. dump(), var_export() and an (array) cast read the properties
    208              * directly: they see a SensitiveParameterValue in place of the header value, the
    209              * PSR-18 client, its wrapper and the requests kept for resending, and the other
    210              * collaborators as they are. serialize() of a request manager throws, because a
    211              * SensitiveParameterValue cannot be serialized.
    212              *
    213              * @return array{url: string, maxRetries: int, authorizationHeader: string|null} The base URL, the retry limit,
    214              *                                                                               and '[redacted]' or null for the
    215              *                                                                               static header
    216              */
    217             public function __debugInfo(): array
    218             {
+   219    38x          return [
+   220    38x              'url' => $this->url,
+   221    38x              'maxRetries' => $this->maxRetries,
+   222    38x              'authorizationHeader' => null === $this->authorizationHeader ? null : RequestRedactor::PLACEHOLDER,
+   223    38x          ];
    224             }
    225
    226             /**
    227              * @inheritDoc
    228              *
    229              * @throws InvalidArgumentException If message translation parameters are invalid
    230              * @throws ReflectionException      If exception location capture fails
    231              */
    232             #[Override]
    233             public static function handleResponseException(
    234                 ResponseInterface $response,
    235                 ?RequestInterface $request = null,
    236             ): never {
+   237   255x          $handles = [
+   238   255x              400 => NetworkError::Invalid,
+   239   255x              401 => NetworkError::Unauthenticated,
+   240   255x              403 => NetworkError::Forbidden,
+   241   255x              404 => NetworkError::UndefinedEndpoint,
+   242   255x              409 => NetworkError::Conflict,
+   243   255x              422 => NetworkError::Timeout,
+   244   255x              500 => NetworkError::Server,
+   245   255x          ];
    246
+   247   255x          $status = $response->getStatusCode();
+   248   255x          $kind = $handles[$status] ?? NetworkError::Unexpected;
+   249   255x          $fallback = isset($handles[$status])
+   250   197x              ? 'Unknown error'
+   251    61x              : Translator::trans(Messages::NETWORK_UNEXPECTED_STATUS, ['status_code' => $status]);
    252
+   253   255x          throw $kind->exception(request: $request, response: $response, context: self::parseError($response, $fallback));
    254             }
    255
    256             /**
    257              * Read the path of the base URL every API request is sent under.
    258              *
    259              * @internal Only HttpService calls this, to name the operation a request path addresses
    260              *
    261              * @return string The base URL's path (for example '/fga' for 'https://gw.example/fga'), or '' when it has none
    262              */
    263             public function basePath(): string
    264             {
+   265   659x          $path = parse_url($this->url, PHP_URL_PATH);
    266
+   267   659x          return is_string($path) ? $path : '';
    268             }
    269
    270             /**
    271              * Execute multiple tasks concurrently using Fibers.
    272              *
    273              * This method creates and manages Fibers for concurrent execution of the
    274              * provided tasks. It respects the maximum parallelism limit and efficiently
    275              * schedules fiber execution to maximize throughput.
    276              *
    277              * @param array<callable(): (FailureInterface|SuccessInterface)> $tasks               Array of tasks to execute concurrently
    278              * @param int                                                    $maxParallelRequests Maximum concurrent requests
    279              * @param bool                                                   $stopOnFirstError    Whether to stop on first error
    280              *
    281              * @throws Throwable If task execution fails
    282              *
    283              * @return array<FailureInterface|SuccessInterface> Results from all tasks in the same order as input
    284              */
    285             public function executeParallel(array $tasks, int $maxParallelRequests, bool $stopOnFirstError): array
    286             {
+   287   787x          if ([] === $tasks) {
+   288     1x              return [];
    289                 }
    290
    291                 // If no parallelism requested or only one task, execute sequentially
+   292   786x          if (1 >= $maxParallelRequests || 1 === count($tasks) || ! $this->concurrentExecutor->supportsConcurrency()) {
+   293   778x              return $this->executeSequential($tasks, $stopOnFirstError);
    294                 }
    295
    296                 // Use the concurrent executor for parallel execution
    297                 /** @var array<int, callable(): (FailureInterface|SuccessInterface)> $tasks */
+   298    10x          $results = $this->concurrentExecutor->executeParallel($tasks, $maxParallelRequests, $stopOnFirstError);
    299
    300                 // Convert any Throwables to Failure results
+   301    10x          return array_map(static function ($result): FailureInterface | SuccessInterface {
+   302    10x              if ($result instanceof Throwable) {
    303                         return new Failure($result);
    304                     }
    305
+   306    10x              return $result;
+   307    10x          }, $results);
    308             }
    309
    310             /**
    311              * @inheritDoc
    312              *
    313              * @throws InvalidArgumentException If message translation parameters are invalid
    314              * @throws LogicException           If the held HTTP client is not a PSR-18 client
    315              * @throws ReflectionException      If exception location capture fails
    316              */
    317             #[Override]
    318             public function getHttpClient(): ClientInterface
    319             {
+   320   814x          $httpClient = $this->httpClient();
    321
+   322   814x          if (! $httpClient instanceof ClientInterface) {
+   323    53x              $httpClient = DiscoveredHttpClient::find();
    324
+   325    53x              if (null === $httpClient) {
+   326     5x                  throw ConfigurationError::HttpClientMissing->exception();
    327                     }
    328
+   329    48x              $this->httpClient = new SensitiveParameterValue($httpClient);
    330                 }
    331
+   332   809x          return $httpClient;
    333             }
    334
    335             /**
    336              * @inheritDoc
    337              *
    338              * @throws InvalidArgumentException If message translation parameters are invalid
    339              * @throws ReflectionException      If exception location capture fails
    340              */
    341             #[Override]
    342             public function getHttpRequestFactory(): RequestFactoryInterface
    343             {
+   344   812x          if (! $this->httpRequestFactory instanceof RequestFactoryInterface) {
+   345    44x              $httpRequestFactory = Discover::httpRequestFactory();
    346
+   347    44x              if (null === $httpRequestFactory) {
    348                         throw ConfigurationError::HttpRequestFactoryMissing->exception();
    349                     }
    350
+   351    44x              $this->httpRequestFactory = $httpRequestFactory;
    352                 }
    353
+   354   812x          return $this->httpRequestFactory;
    355             }
    356
    357             /**
    358              * @inheritDoc
    359              *
    360              * @throws InvalidArgumentException If message translation parameters are invalid
    361              * @throws ReflectionException      If exception location capture fails
    362              */
    363             #[Override]
    364             public function getHttpResponseFactory(): ResponseFactoryInterface
    365             {
+   366     1x          if (! $this->httpResponseFactory instanceof ResponseFactoryInterface) {
    367                     $httpResponseFactory = Discover::httpResponseFactory();
    368
    369                     if (null === $httpResponseFactory) {
    370                         throw ConfigurationError::HttpResponseFactoryMissing->exception();
    371                     }
    372
    373                     $this->httpResponseFactory = $httpResponseFactory;
    374                 }
    375
+   376     1x          return $this->httpResponseFactory;
    377             }
    378
    379             /**
    380              * @inheritDoc
    381              *
    382              * @throws InvalidArgumentException If message translation parameters are invalid
    383              * @throws ReflectionException      If exception location capture fails
    384              */
    385             #[Override]
    386             public function getHttpStreamFactory(): StreamFactoryInterface
    387             {
+   388   848x          if (! $this->httpStreamFactory instanceof StreamFactoryInterface) {
+   389    44x              $httpStreamFactory = Discover::httpStreamFactory();
    390
+   391    44x              if (null === $httpStreamFactory) {
    392                         throw ConfigurationError::HttpStreamFactoryMissing->exception();
    393                     }
    394
+   395    44x              $this->httpStreamFactory = $httpStreamFactory;
    396                 }
    397
+   398   848x          return $this->httpStreamFactory;
    399             }
    400
    401             /**
    402              * @inheritDoc
    403              *
    404              * @throws AuthenticationException  If the PSR-7 library rejects the Authorization header value: the SDK's, or
    405              *                                  the request context's own when the SDK has none
    406              * @throws InvalidArgumentException If message translation parameters are invalid
    407              * @throws ReflectionException      If exception location capture fails
    408              * @throws Throwable                If authentication header retrieval fails
    409              */
    410             #[Override]
    411             public function request(ClientRequestInterface $request): RequestInterface
    412             {
    413                 try {
+   414   847x              $context = $request->getRequest($this->getHttpStreamFactory());
+   415     9x          } catch (JsonException $jsonException) {
+   416     9x              if (JSON_ERROR_UTF8 !== $jsonException->getCode()) {
+   417     1x                  throw $jsonException;
    418                     }
    419
+   420     8x              $message = Translator::trans(Messages::REQUEST_INVALID_ENCODING);
    421
+   422     8x              throw ClientError::Validation->exception(context: ['message' => $message]);
    423                 }
    424
+   425   838x          $method = $context->getMethod();
+   426   838x          $uri = $context->getUrl();
+   427   838x          $headers = $context->getHeaders();
+   428   838x          $body = $context->getBody();
    429
+   430   838x          if ($context->useApiUrl()) {
+   431   836x              $uri = $this->url . '/' . trim($uri, '/');
    432                 }
    433
+   434   838x          $headers['User-Agent'] = sprintf('openfga-sdk php/%s', Client::VERSION);
+   435   838x          $headers['Content-Type'] ??= 'application/json';
    436
    437                 // Try to get authorization header from authentication service first, then fall back to static header
+   438   838x          $authHeader = null;
    439
+   440   838x          if ($this->authenticationService instanceof AuthenticationServiceInterface) {
+   441   526x              $authHeader = $this->authenticationService->getAuthorizationHeader(
+   442   526x                  $this->getHttpStreamFactory(),
+   443   526x                  $this->sendAuthenticationRequest(...),
+   444   526x              );
    445                 }
    446
+   447   772x          $fromService = null !== $authHeader;
+   448   772x          $authHeader ??= $this->authorizationHeader();
    449
+   450   772x          $built = $this->getHttpRequestFactory()->createRequest(
+   451   772x              method: $method->value,
+   452   772x              uri: $uri,
+   453   772x          );
    454
+   455   772x          foreach ($headers as $name => $value) {
+   456   772x              if (0 === strcasecmp($name, 'Authorization')) {
+   457     6x                  $authHeader ??= $value;
    458
+   459     6x                  continue;
    460                     }
    461
+   462   772x              $built = $built->withHeader($name, $value);
    463                 }
    464
+   465   772x          if (null !== $authHeader) {
+   466   152x              $built = self::withAuthorization($built, $authHeader);
    467                 }
    468
+   469   767x          if ($body instanceof StreamInterface) {
+   470   387x              $built = $built->withBody($body);
    471                 }
    472
+   473   767x          if ($context->isResendable()) {
+   474   593x              $resendable = $this->resendable();
+   475   593x              $resendable[$built] = true;
    476                 }
    477
+   478   767x          if (! $context->retriesResponses()) {
+   479    82x              $responsesNotRetried = $this->responsesNotRetried();
+   480    82x              $responsesNotRetried[$built] = true;
    481                 }
    482
+   483   767x          if ($fromService) {
+   484   112x              $serviceAuthorized = $this->serviceAuthorized();
+   485   112x              $serviceAuthorized[$built] = true;
    486                 }
    487
+   488   767x          return $built;
    489             }
    490
    491             /**
    492              * @inheritDoc
    493              *
    494              * @throws ConfigurationException   If no PSR-18 HTTP client was given and none can be discovered
    495              * @throws InvalidArgumentException If message translation parameters are invalid
    496              * @throws ReflectionException      If exception location capture fails
    497              * @throws Throwable                If the request fails and cannot be recovered
    498              */
    499             #[Override]
    500             public function send(#[SensitiveParameter] RequestInterface $request): ResponseInterface
    501             {
+   502   737x          return $this->sendPrepared(
+   503   737x              RequestRedactor::request($request),
+   504   737x              new SensitiveParameterValue($request),
+   505   737x              $this->resendable()->offsetExists($request),
+   506   737x              ! $this->responsesNotRetried()->offsetExists($request),
+   507   737x              $this->serviceAuthorized()->offsetExists($request),
+   508   737x          );
    509             }
    510
    511             /**
    512              * Send requests built by request() at once, each exactly once.
    513              *
    514              * Use it to send a group of independent requests, such as the chunks of a
    515              * non-transactional write, concurrently through an HTTPlug async client. Check
    516              * sendsConcurrently() first. A telemetry span is opened for every request, with
    517              * its redacted copy, before any is sent, and each is closed with its result once
    518              * all of them have settled. Nothing is retried, neither after a transport failure
    519              * nor after a refused response such as a 429: each response comes back as it
    520              * arrived, whatever its status, for the caller to judge. Whatever the HTTP client
    521              * throws for a request becomes the same Request failure send() builds, carrying
    522              * the redacted request, the class name and cut message of what was thrown, and
    523              * never the throwable itself. A telemetry provider that throws fails only that
    524              * request in the same way; if it throws while opening a span, that request is
    525              * not sent.
    526              *
    527              * @internal Only HttpService calls this, to send the chunks of a write concurrently
    528              *
    529              * @param list<RequestInterface> $requests The requests to send, each as request() built it
    530              *
    531              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    532              * @throws InvalidArgumentException If message translation parameters are invalid
    533              * @throws LogicException           If the HTTP client cannot send asynchronously; check sendsConcurrently() first
    534              * @throws ReflectionException      If exception location capture fails
    535              *
    536              * @return list<NetworkException|ResponseInterface> Each request's response, or its Request failure, in request order
    537              */
    538             public function sendAll(#[SensitiveParameter] array $requests): array
    539             {
+   540    29x          $wrapper = $this->asyncWrapper();
    541
+   542    29x          if (! $wrapper instanceof PsrHttpClient) {
+   543     1x              throw new LogicException("sendAll() needs an HTTP client that implements HTTPlug's HttpAsyncClient; check sendsConcurrently() first.");
    544                 }
    545
+   546    28x          $results = [];
+   547    28x          $opened = [];
+   548    28x          $sending = [];
    549
+   550    28x          foreach ($requests as $index => $request) {
+   551    26x              $safe = RequestRedactor::request($request);
    552
    553                     try {
+   554    26x                  $opened[] = [$index, $safe, $this->telemetry?->startHttpRequest($safe)];
+   555    26x                  $sending[] = $request;
+   556     1x              } catch (Throwable $throwable) {
+   557     1x                  $results[$index] = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    558                     }
    559                 }
    560
+   561    28x          foreach ($wrapper->sendAll($sending) as $position => $outcome) {
+   562    26x              [$index, $safe, $span] = $opened[$position];
+   563    26x              $results[$index] = $this->closeSpan($safe, $span, $outcome);
    564                 }
    565
+   566    28x          ksort($results);
    567
+   568    28x          return array_values($results);
    569             }
    570
    571             /**
    572              * Tell whether sendAll() can send requests concurrently.
    573              *
    574              * True when the HTTP client wrapper is the SDK's own PsrHttpClient and the PSR-18
    575              * client it holds also implements HTTPlug's HttpAsyncClient. A custom wrapper never
    576              * sends concurrently.
    577              *
    578              * @internal Only HttpService calls this, to choose between send() and sendAll()
    579              *
    580              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    581              * @throws InvalidArgumentException If message translation parameters are invalid
    582              * @throws LogicException           If a held HTTP client or wrapper has the wrong type
    583              * @throws ReflectionException      If exception location capture fails
    584              *
    585              * @return bool True when sendAll() may be called
    586              */
    587             public function sendsConcurrently(): bool
    588             {
+   589    28x          return $this->asyncWrapper() instanceof PsrHttpClient;
    590             }
    591
    592             /**
    593              * Tell whether a response refuses a request that may be sent again.
    594              *
    595              * @param  ResponseInterface $response   The response to the request (for example a 429)
    596              * @param  bool              $resendable Whether the request is safe to repeat
    597              * @return bool              True for a 429, or for a 408, 422, 502, 503 or 504 to a resendable request
    598              */
    599             private static function isRefused(ResponseInterface $response, bool $resendable): bool
    600             {
+   601   102x          $status = $response->getStatusCode();
    602
+   603   102x          return 429 === $status || ($resendable && in_array($status, self::RESENDABLE_RETRY_STATUSES, true));
    604             }
    605
    606             /**
    607              * Read the server's error message and error code from an HTTP error response.
    608              *
    609              * OpenFGA answers an error with a JSON object such as
    610              * {"code":"validation_error","message":"invalid relation: nope"}. The message goes under
    611              * `error` and the code under `code`, the code only when it is a string. When the message is
    612              * missing, blank or not a string, `error` holds the code instead, or else the response's
    613              * reason phrase (for example 'Bad Request'), or else the fallback. A body that is a JSON
    614              * string gives that string, and any other body, including a JSON object with neither a
    615              * message nor a code, gives itself as it is under `error`, with no `code`. An empty body
    616              * gives the fallback. Control characters in the text are escaped, such as a line break as
    617              * %0A, and text longer than 8 KiB is cut to 8 KiB.
    618              *
    619              * @param  ResponseInterface                   $response The HTTP error response to read
    620              * @param  string                              $fallback The text for an empty body, or for an error with no
    621              *                                                       message, no code and no reason phrase (for example
    622              *                                                       'Unknown error')
    623              * @return array{error: string, code?: string} The server's message under error, and its code under code
    624              */
    625             private static function parseError(ResponseInterface $response, string $fallback): array
    626             {
+   627   255x          $body = trim((string) $response->getBody());
    628
+   629   255x          if ('' === $body) {
+   630    15x              return ['error' => $fallback];
    631                 }
    632
    633                 try {
    634                     /** @var mixed $decoded */
+   635   240x              $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
+   636     6x          } catch (JsonException) {
+   637     6x              return ['error' => ErrorText::cut($body)];
    638                 }
    639
+   640   234x          if (is_string($decoded)) {
+   641     4x              return ['error' => ErrorText::cut($decoded)];
    642                 }
    643
+   644   230x          if (! is_array($decoded) || (! array_key_exists('message', $decoded) && ! array_key_exists('code', $decoded))) {
+   645    39x              return ['error' => ErrorText::cut($body)];
    646                 }
    647
+   648   191x          $message = isset($decoded['message']) && is_string($decoded['message']) ? $decoded['message'] : '';
+   649   191x          $code = isset($decoded['code']) && is_string($decoded['code']) ? $decoded['code'] : null;
+   650   191x          $reason = $response->getReasonPhrase();
    651
+   652   191x          $error = ['error' => ErrorText::cut(match (true) {
+   653   191x              '' !== trim($message) => $message,
+   654     8x              null !== $code && '' !== trim($code) => $code,
+   655     4x              '' !== $reason => $reason,
+   656   191x              default => $fallback,
+   657   191x          })];
    658
+   659   191x          if (null !== $code) {
+   660   187x              $error['code'] = ErrorText::cut($code);
    661                 }
    662
+   663   191x          return $error;
    664             }
    665
    666             /**
    667              * Put an Authorization header on a request.
    668              *
    669              * @param RequestInterface $request The request to carry the header
    670              * @param string           $header  The header value (for example 'Bearer abc')
    671              *
    672              * @throws AuthenticationException  If the PSR-7 library rejects the value, such as a token with a line break
    673              * @throws InvalidArgumentException If message translation parameters are invalid
    674              * @throws ReflectionException      If exception location capture fails
    675              *
    676              * @return RequestInterface The request with the header set
    677              */
    678             private static function withAuthorization(
    679                 #[SensitiveParameter]
    680                 RequestInterface $request,
    681                 #[SensitiveParameter]
    682                 string $header,
    683             ): RequestInterface {
    684                 try {
+   685   152x              return $request->withHeader('Authorization', $header);
+   686     5x          } catch (Throwable $thrown) {
+   687     5x              throw AuthenticationError::TokenInvalid->exception(context: ['exception' => $thrown::class]);
    688                 }
    689             }
    690
    691             /**
    692              * Read the HTTP client wrapper when it can send concurrently.
    693              *
    694              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    695              * @throws InvalidArgumentException If message translation parameters are invalid
    696              * @throws LogicException           If a held HTTP client or wrapper has the wrong type
    697              * @throws ReflectionException      If exception location capture fails
    698              *
    699              * @return PsrHttpClient|null The wrapper when it is a PsrHttpClient that sends concurrently, or null
    700              */
    701             private function asyncWrapper(): ?PsrHttpClient
    702             {
+   703    36x          $wrapper = $this->getHttpClientWrapper();
    704
+   705    35x          return $wrapper instanceof PsrHttpClient && $wrapper->sendsConcurrently() ? $wrapper : null;
    706             }
    707
    708             /**
    709              * Read the static Authorization header value out of its SensitiveParameterValue.
    710              *
    711              * @throws LogicException If the held value is not a string
    712              *
    713              * @return string|null The header value given to the constructor (for example 'Bearer abc'), or null for none
    714              */
    715             private function authorizationHeader(): ?string
    716             {
+   717   658x          return null === $this->authorizationHeader ? null : HeldValue::string($this->authorizationHeader);
    718             }
    719
    720             /**
    721              * Close a request's telemetry span with what came back for it, and turn a throw into a Request failure.
    722              *
    723              * @param RequestInterface            $safe    The request with its credentials redacted
    724              * @param object|null                 $span    The span startHttpRequest() opened for the request
    725              * @param ResponseInterface|Throwable $outcome The response, or what the HTTP client threw for the request, which
    726              *                                             may hold the real request
    727              *
    728              * @throws InvalidArgumentException If message translation parameters are invalid
    729              * @throws ReflectionException      If exception location capture fails
    730              *
    731              * @return NetworkException|ResponseInterface The response, or the Request failure the span was closed with
    732              */
    733             private function closeSpan(
    734                 RequestInterface $safe,
    735                 ?object $span,
    736                 #[SensitiveParameter]
    737                 ResponseInterface | Throwable $outcome,
    738             ): NetworkException | ResponseInterface {
+   739    26x          if ($outcome instanceof Throwable) {
+   740     5x              $outcome = $this->requestFailure($safe, $outcome::class, $outcome->getMessage());
    741                 }
    742
    743                 try {
+   744    26x              $this->telemetry?->endHttpRequest(
+   745    26x                  $span,
+   746    26x                  $outcome instanceof ResponseInterface ? $outcome : null,
+   747    26x                  $outcome instanceof NetworkException ? $outcome : null,
+   748    26x              );
+   749     1x          } catch (Throwable $throwable) {
+   750     1x              return $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    751                 }
    752
+   753    26x          return $outcome;
    754             }
    755
    756             /**
    757              * Execute a single HTTP request without retry logic.
    758              *
    759              * Performs the actual HTTP request using the configured PSR-18 client. This
    760              * method is called once without a retry strategy, or by the retry strategy for
    761              * each attempt. Whatever the HTTP client throws may hold the real request, in a
    762              * property or in its trace, so every throwable is replaced by a Request failure
    763              * carrying the redacted copy, the original class name and its cut message before
    764              * telemetry or the retry strategy sees it.
    765              *
    766              * @param RequestInterface               $safe The request with its credentials redacted, given to telemetry
    767              * @param SensitiveParameterValue<mixed> $real The request as it is sent on the wire
    768              *
    769              * @throws InvalidArgumentException If message translation parameters are invalid
    770              * @throws NetworkException         When the HTTP client throws anything at all
    771              * @throws ReflectionException      If exception location capture fails
    772              *
    773              * @return ResponseInterface The HTTP response
    774              */
    775             private function executeRequest(RequestInterface $safe, SensitiveParameterValue $real): ResponseInterface
    776             {
+   777   774x          $span = $this->telemetry?->startHttpRequest($safe);
    778
    779                 try {
+   780   774x              $response = $this->getHttpClientWrapper()->send(HeldValue::request($real));
+   781   662x              $this->telemetry?->endHttpRequest($span, $response);
    782
+   783   662x              return $response;
+   784   124x          } catch (Throwable $throwable) {
+   785   124x              $failure = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    786
+   787   124x              $this->telemetry?->endHttpRequest($span, null, $failure);
    788
+   789   124x              throw $failure;
    790                 }
    791             }
    792
    793             /**
    794              * Execute tasks sequentially without Fibers.
    795              *
    796              * @param  array<callable(): (FailureInterface|SuccessInterface)> $tasks            Array of tasks to execute
    797              * @param  bool                                                   $stopOnFirstError Whether to stop on first error
    798              * @return array<FailureInterface|SuccessInterface>
    799              */
    800             private function executeSequential(array $tasks, bool $stopOnFirstError): array
    801             {
+   802   778x          $results = [];
    803
+   804   778x          foreach ($tasks as $task) {
    805                     try {
+   806   778x                  $result = $task();
+   807   778x                  $results[] = $result;
    808
    809                         // Stop if we encounter an error and stopOnFirstError is enabled
+   810   778x                  if ($stopOnFirstError && $result instanceof FailureInterface) {
+   811   778x                      break;
    812                         }
    813                     } catch (Throwable $throwable) {
    814                         $results[] = new Failure($throwable);
    815
    816                         if ($stopOnFirstError) {
    817                             break;
    818                         }
    819                     }
    820                 }
    821
+   822   778x          return $results;
    823             }
    824
    825             /**
    826              * Execute a single HTTP request with retry logic.
    827              *
    828              * Handles the execution of a single HTTP request, applying retry logic
    829              * based on the configured maxRetries setting. A request that is not
    830              * resendable is attempted once after a transport error and never reaches
    831              * the retry strategy's execute(), because the server may already have
    832              * applied it. This method provides a unified execution path for both
    833              * single and concurrent requests.
    834              *
    835              * A response the server refused is answered by sending the request again: a
    836              * 429 for any request that retries responses, and a 408, 422, 502, 503 or 504
    837              * for one that is also resendable. Before each retry the refused response's body
    838              * is closed without being read, and the wait is what its `Retry-After` header
    839              * asks, or else the retry strategy's getRetryDelay() for the number of sends so
    840              * far, never more than 30 seconds. Each retry after a refused response is reported
    841              * to telemetry with that wait before the wait begins, and anything telemetry throws
    842              * while it records the retry is dropped. Transport retries and response retries share
    843              * one budget, so the request is sent at most maxRetries + 1 times in all, not
    844              * counting the resend after a 401 described below. The last response is returned as
    845              * it arrived. Since the waits can outlast a token, a request that request() built
    846              * with the authentication service's Authorization header carries the header the
    847              * service gives at that moment when it is sent again after a refused response. Any other request is sent again as it is.
    848              *
    849              * A 401 to a request that carries a client credentials token of the client's own
    850              * authentication service is answered by discarding that token and sending the
    851              * request once more with a new one, also when it is a write, does not retry
    852              * responses or has no retries left, because the server refused it before acting on
    853              * it. That happens once per SDK call, without a wait, is reported to telemetry as a
    854              * retry, and leaves the retry budget as it was.
    855              *
    856              * When a limit on waiting is set, the refused response is returned instead of
    857              * waiting once the next wait would take this request's total wait past it. A
    858              * limit of 0 returns the first refused response. Transport retries are not
    859              * counted against the limit.
    860              *
    861              * A NetworkException, including one a retry strategy throws, and an
    862              * AuthenticationException from fetching that header, are rethrown as they are;
    863              * anything else the retry strategy, or telemetry while it records an HTTP span,
    864              * throws becomes a Request failure that names its class and cut message but does
    865              * not chain it.
    866              *
    867              * @param RequestInterface               $safe                 The request with its credentials redacted, given to
    868              *                                                             telemetry, the retry strategy and exceptions
    869              * @param SensitiveParameterValue<mixed> $real                 The request as it is sent on the wire
    870              * @param bool                           $resendable           Whether the request may be sent again after a transport
    871              *                                                             error or a 408, 422, 502, 503 or 504
    872              * @param bool                           $retryResponses       Whether the request may be sent again after a refused
    873              *                                                             response
    874              * @param bool                           $refreshAuthorization Whether a retry after a refused response carries a fresh
    875              *                                                             Authorization header, and a 401 may renew the token
    876              *                                                             (true only for a request request() built with the
    877              *                                                             authentication service's header)
    878              *
    879              * @throws ClientThrowable
    880              * @throws InvalidArgumentException
    881              * @throws NetworkException         If the request fails after all retries
    882              * @throws ReflectionException
    883              *
    884              * @return ResponseInterface The HTTP response
    885              */
    886             private function executeSingleRequest(
    887                 RequestInterface $safe,
    888                 SensitiveParameterValue $real,
    889                 bool $resendable,
    890                 bool $retryResponses,
    891                 bool $refreshAuthorization,
    892             ): ResponseInterface {
+   893   774x          $sends = 0;
+   894   774x          $waited = 0;
+   895   774x          $maxRetries = $this->maxRetries;
    896
    897                 try {
+   898   774x              while (true) {
+   899   774x                  $response = $this->transmit($safe, $real, $resendable, $maxRetries, $sends);
    900
+   901   662x                  if ($refreshAuthorization && $this->renewsAuthorization($response, $real)) {
+   902    18x                      $response->getBody()->close();
+   903    18x                      $real = $this->withCurrentAuthorization($real);
+   904    17x                      $this->recordRetry($safe, $sends + 1, static fn (): int => 0, null);
+   905    17x                      ++$maxRetries;
    906
+   907    17x                      continue;
    908                         }
    909
+   910   662x                  if ($sends > $maxRetries || ! $retryResponses || ! self::isRefused($response, $resendable)) {
+   911   653x                      return $response;
    912                         }
    913
+   914    56x                  $wait = RetryAfter::milliseconds($response)
+   915    22x                      ?? RetryAfter::cap($this->retryStrategy->getRetryDelay($sends));
+   916    56x                  $waited += $wait;
    917
+   918    56x                  if ($this->waitsTooLong($waited)) {
+   919     9x                      return $response;
    920                         }
    921
+   922    49x                  $this->recordRetry($safe, $sends + 1, static fn (): int => $wait, null);
+   923    49x                  $response->getBody()->close();
+   924    49x                  usleep($wait * 1000);
    925
+   926    49x                  if ($refreshAuthorization) {
+   927     3x                      $real = $this->withCurrentAuthorization($real);
    928                         }
    929                     }
+   930   116x          } catch (AuthenticationException | NetworkException $exception) {
+   931   116x              throw $exception;
    932                 } catch (Throwable $throwable) {
    933                     throw $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    934                 }
    935             }
    936
    937             /**
    938              * Get the HTTP client wrapper, creating it lazily if needed.
    939              *
    940              * @throws ClientThrowable
    941              * @throws InvalidArgumentException
    942              * @throws LogicException
    943              * @throws ReflectionException
    944              *
    945              * @return HttpClientInterface The HTTP client wrapper
    946              */
    947             private function getHttpClientWrapper(): HttpClientInterface
    948             {
+   949   812x          $wrapper = $this->httpClientWrapper();
    950
+   951   812x          if (! $wrapper instanceof HttpClientInterface) {
+   952   812x              $wrapper = new PsrHttpClient($this->getHttpClient());
+   953   807x              $this->httpClientWrapper = new SensitiveParameterValue($wrapper);
    954                 }
    955
+   956   807x          return $wrapper;
    957             }
    958
    959             /**
    960              * Read the PSR-18 client out of its SensitiveParameterValue.
    961              *
    962              * @throws LogicException If the held value is not a PSR-18 client
    963              *
    964              * @return ClientInterface|null The client given to the constructor or discovered, or null before discovery
    965              */
    966             private function httpClient(): ?ClientInterface
    967             {
+   968   814x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
    969             }
    970
    971             /**
    972              * Read the HTTP client wrapper out of its SensitiveParameterValue.
    973              *
    974              * @throws LogicException If the held value is not an HttpClientInterface
    975              *
    976              * @return HttpClientInterface|null The wrapper given to the constructor or built, or null before it is built
    977              */
    978             private function httpClientWrapper(): ?HttpClientInterface
    979             {
+   980   812x          return null === $this->httpClientWrapper ? null : HeldValue::httpClient($this->httpClientWrapper);
    981             }
    982
    983             /**
    984              * Report a retry to telemetry before the request is sent again.
    985              *
    986              * The retry is recorded with the outcome 'retry'. The delay is worked out only when there
    987              * is telemetry to record it, and anything that throws while it is worked out or recorded is
    988              * dropped, so recording a retry never changes what the request returns.
    989              *
    990              * @param RequestInterface $safe      The request with its credentials redacted; its path is the endpoint
    991              *                                    (for example '/stores')
    992              * @param int              $attempt   The 1-based number of the send about to happen (the first retry is 2)
    993              * @param callable(): int  $delayMs   Gives the milliseconds waited before this send: the wait after a
    994              *                                    refused response, or the time since a failed send ended
    995              * @param ?Throwable       $exception What the failed send threw, or null after a refused response
    996              */
    997             private function recordRetry(RequestInterface $safe, int $attempt, callable $delayMs, ?Throwable $exception): void
    998             {
    999                 try {
+  1000    72x              $this->telemetry?->recordRetryAttempt(
+  1001    72x                  $safe->getUri()->getPath(),
+  1002    72x                  $attempt,
+  1003    72x                  $delayMs(),
+  1004    72x                  'retry',
+  1005    72x                  $exception,
+  1006    72x              );
+  1007     2x          } catch (Throwable) {
   1008                 }
   1009             }
   1010
   1011             /**
   1012              * Discard the client credentials token behind a 401, when this call may still renew it.
   1013              *
   1014              * @param ResponseInterface              $response The response to the request
   1015              * @param SensitiveParameterValue<mixed> $real     The request as it was sent on the wire
   1016              *
   1017              * @throws LogicException If the held value is not a PSR-7 request, or the held token is not a string
   1018              *
   1019              * @return bool True when the token was discarded and the request should be sent again with a new one
   1020              */
   1021             private function renewsAuthorization(ResponseInterface $response, SensitiveParameterValue $real): bool
   1022             {
+  1023    84x          return 401 === $response->getStatusCode()
+  1024    84x              && $this->authenticationService instanceof RenewingAuthenticationService
+  1025    84x              && $this->authenticationService->renew(HeldValue::request($real)->getHeaderLine('Authorization'));
   1026             }
   1027
   1028             /**
   1029              * Build the exception for a request the HTTP client could not send.
   1030              *
   1031              * The exception carries the redacted request, the failure's message and the class name
   1032              * of what was thrown. The message is shown as RequestRedactor::failureText() shows it: without
   1033              * the request URL's user info, query or fragment, its control characters escaped, and cut to
   1034              * 8 KiB. It takes them as strings and never the throwable itself, so its own trace cannot hold
   1035              * the HTTP client's exception, which may hold the real request, credentials included.
   1036              *
   1037              * @param RequestInterface $safe    The request with its credentials redacted
   1038              * @param string           $class   The class of what was thrown
   1039              *                                  (for example 'GuzzleHttp\Exception\ConnectException')
   1040              * @param string           $message The message of what was thrown (for example 'Connection refused')
   1041              *
   1042              * @throws InvalidArgumentException If message translation parameters are invalid
   1043              * @throws ReflectionException      If exception location capture fails
   1044              *
   1045              * @return NetworkException A Request failure whose context holds `message` and `exception`
   1046              */
   1047             private function requestFailure(
   1048                 RequestInterface $safe,
   1049                 string $class,
   1050                 #[SensitiveParameter]
   1051                 string $message,
   1052             ): NetworkException {
+  1053   130x          $shown = RequestRedactor::failureText($message, (string) $safe->getUri());
   1054
+  1055   130x          return NetworkError::Request->exception(request: $safe, context: [
+  1056   130x              'message' => Translator::trans(Messages::NETWORK_ERROR, ['message' => $shown]),
+  1057   130x              'exception' => $class,
+  1058   130x          ]);
   1059             }
   1060
   1061             /**
   1062              * Read the map of resendable requests out of its SensitiveParameterValue.
   1063              *
   1064              * @throws LogicException If the held value is not a WeakMap
   1065              *
   1066              * @return WeakMap<object, mixed> The requests built by request() that may be sent again, each mapped to true
   1067              */
   1068             private function resendable(): WeakMap
   1069             {
+  1070   751x          if ($this->resendable->getValue() instanceof WeakMap) {
+  1071   751x              return $this->resendable->getValue();
   1072                 }
   1073
   1074                 throw new LogicException('The resendable requests must be held in a WeakMap.');
   1075             }
   1076
   1077             /**
   1078              * Read the map of requests whose refused responses are not retried out of its SensitiveParameterValue.
   1079              *
   1080              * @throws LogicException If the held value is not a WeakMap
   1081              *
   1082              * @return WeakMap<object, mixed> The requests built by request() from a context that does not retry responses,
   1083              *                                each mapped to true
   1084              */
   1085             private function responsesNotRetried(): WeakMap
   1086             {
+  1087   752x          if ($this->responsesNotRetried->getValue() instanceof WeakMap) {
+  1088   752x              return $this->responsesNotRetried->getValue();
   1089                 }
   1090
   1091                 throw new LogicException('The requests whose responses are not retried must be held in a WeakMap.');
   1092             }
   1093
   1094             /**
   1095              * Send a token request built by an authentication strategy.
   1096              *
   1097              * The request is built from the context exactly as given (method, URL, headers
   1098              * and body) and sent through the HTTP client, with the usual retry policy when
   1099              * the context says it may be resent. It bypasses HttpService, so it never
   1100              * reaches the request events or getLastRequest(), and it never carries the
   1101              * Authorization header. The retry strategy, telemetry and any exception
   1102              * receive a copy without its body, which holds the client secret.
   1103              *
   1104              * @param RequestContext $context The token request built by the authentication strategy
   1105              *
   1106              * @throws ClientThrowable          If a PSR-17 factory or the HTTP client is not available
   1107              * @throws InvalidArgumentException If message translation parameters are invalid
   1108              * @throws ReflectionException      If exception location capture fails
   1109              * @throws Throwable                If the request fails and cannot be recovered
   1110              *
   1111              * @return ResponseInterface The issuer's response, whatever its status
   1112              */
   1113             private function sendAuthenticationRequest(#[SensitiveParameter] RequestContext $context): ResponseInterface
   1114             {
+  1115    94x          $request = $this->getHttpRequestFactory()->createRequest(
+  1116    94x              method: $context->getMethod()->value,
+  1117    94x              uri: $context->getUrl(),
+  1118    94x          );
   1119
+  1120    94x          foreach ($context->getHeaders() as $name => $value) {
+  1121    92x              $request = $request->withHeader($name, $value);
   1122                 }
   1123
+  1124    94x          $body = $context->getBody();
   1125
+  1126    94x          if ($body instanceof StreamInterface) {
+  1127    92x              $request = $request->withBody($body);
   1128                 }
   1129
+  1130    94x          return $this->sendPrepared(
+  1131    94x              RequestRedactor::withoutBody($request, $this->getHttpStreamFactory()),
+  1132    94x              new SensitiveParameterValue($request),
+  1133    94x              $context->isResendable(),
+  1134    94x              $context->retriesResponses(),
+  1135    94x              false,
+  1136    94x          );
   1137             }
   1138
   1139             /**
   1140              * Send a request whose real copy is hidden from traces and dumps.
   1141              *
   1142              * Every frame and closure below this point receives the redacted copy for
   1143              * telemetry, the retry strategy and exceptions, and the real request only
   1144              * wrapped in a SensitiveParameterValue, which is unwrapped solely for the
   1145              * PSR-18 client.
   1146              *
   1147              * @param RequestInterface               $safe                 The request with its credentials redacted
   1148              * @param SensitiveParameterValue<mixed> $real                 The request as it is sent on the wire
   1149              * @param bool                           $resendable           Whether the request may be sent again after a transport
   1150              *                                                             error or a 408, 422, 502, 503 or 504
   1151              * @param bool                           $retryResponses       Whether the request may be sent again after a refused
   1152              *                                                             response
   1153              * @param bool                           $refreshAuthorization Whether a retry after a refused response carries a fresh
   1154              *                                                             Authorization header (true only for a request request()
   1155              *                                                             built with the authentication service's header)
   1156              *
   1157              * @throws ConfigurationException   If no PSR-18 HTTP client was given and none can be discovered
   1158              * @throws InvalidArgumentException If message translation parameters are invalid
   1159              * @throws ReflectionException      If exception location capture fails
   1160              * @throws Throwable                If the request fails and cannot be recovered
   1161              *
   1162              * @return ResponseInterface The HTTP response
   1163              */
   1164             private function sendPrepared(
   1165                 RequestInterface $safe,
   1166                 SensitiveParameterValue $real,
   1167                 bool $resendable,
   1168                 bool $retryResponses,
   1169                 bool $refreshAuthorization,
   1170             ): ResponseInterface {
+  1171   778x          $this->getHttpClientWrapper();
   1172
+  1173   774x          $task = function () use (
+  1174   774x              $safe,
+  1175   774x              $real,
+  1176   774x              $resendable,
+  1177   774x              $retryResponses,
+  1178   774x              $refreshAuthorization,
+  1179   774x          ): FailureInterface | SuccessInterface {
   1180                     try {
+  1181   774x                  $response = $this->executeSingleRequest(
+  1182   774x                      $safe,
+  1183   774x                      $real,
+  1184   774x                      $resendable,
+  1185   774x                      $retryResponses,
+  1186   774x                      $refreshAuthorization,
+  1187   774x                  );
   1188
+  1189   662x                  return new Success($response);
+  1190   116x              } catch (Throwable $throwable) {
+  1191   116x                  return new Failure($throwable);
   1192                     }
+  1193   774x          };
   1194
+  1195   774x          $results = $this->executeParallel([$task], 1, true);
   1196
+  1197   774x          if (! isset($results[0])) {
   1198                     $context = ['message' => 'No result returned from request execution'];
   1199
   1200                     throw new NetworkException(kind: NetworkError::Unexpected, context: $context);
   1201                 }
   1202
+  1203   774x          $result = $results[0];
   1204
+  1205   774x          if ($result instanceof FailureInterface) {
+  1206   116x              throw $result->err();
   1207                 }
   1208
   1209                 /** @var ResponseInterface */
+  1210   662x          return $result->unwrap();
   1211             }
   1212
   1213             /**
   1214              * Read the map of requests that carry the authentication service's header out of its SensitiveParameterValue.
   1215              *
   1216              * @throws LogicException If the held value is not a WeakMap
   1217              *
   1218              * @return WeakMap<object, mixed> The requests built by request() with the authentication service's
   1219              *                                Authorization header, each mapped to true
   1220              */
   1221             private function serviceAuthorized(): WeakMap
   1222             {
+  1223   742x          if ($this->serviceAuthorized->getValue() instanceof WeakMap) {
+  1224   742x              return $this->serviceAuthorized->getValue();
   1225                 }
   1226
   1227                 throw new LogicException('The requests that carry the service header must be held in a WeakMap.');
   1228             }
   1229
   1230             /**
   1231              * Send a request once, or through the retry strategy when it may be resent after a transport error.
   1232              *
   1233              * The retry strategy is given only the retries left of the request's budget, as
   1234              * `max_retries` in its config, and every send it makes is counted against that
   1235              * budget. Each send the retry strategy makes after the first is a retry after a
   1236              * transport error, and is reported to telemetry before it is sent, with the time
   1237              * since the failed send ended and what that send threw. Anything telemetry throws
   1238              * while it records the retry is dropped.
   1239              *
   1240              * @param RequestInterface               $safe       The request with its credentials redacted, given to telemetry
   1241              *                                                   and the retry strategy
   1242              * @param SensitiveParameterValue<mixed> $real       The request as it is sent on the wire
   1243              * @param bool                           $resendable Whether the retry strategy may send the request again
   1244              * @param int                            $maxRetries The number of times the request may be sent again in all
   1245              * @param int                            $sends      The number of times the request has been sent so far, raised by
   1246              *                                                   one for each send made here
   1247              *
   1248              * @throws Throwable If the request fails and the retry strategy does not recover it
   1249              *
   1250              * @return ResponseInterface The HTTP response, whatever its status
   1251              */
   1252             private function transmit(
   1253                 RequestInterface $safe,
   1254                 SensitiveParameterValue $real,
   1255                 bool $resendable,
   1256                 int $maxRetries,
   1257                 int &$sends,
   1258             ): ResponseInterface {
+  1259   774x          $retriesLeft = $maxRetries - $sends;
   1260
+  1261   774x          if (0 >= $retriesLeft || ! $resendable) {
+  1262   648x              ++$sends;
   1263
+  1264   648x              return $this->executeRequest($safe, $real);
   1265                 }
   1266
+  1267   149x          $calls = 0;
+  1268   149x          $endedAt = 0;
+  1269   149x          $failure = null;
   1270
+  1271   149x          return $this->retryStrategy->execute(
+  1272   149x              function () use ($safe, $real, &$sends, &$calls, &$endedAt, &$failure): ResponseInterface {
+  1273   149x                  if (0 < $calls) {
+  1274    13x                      $this->recordRetry(
+  1275    13x                          $safe,
+  1276    13x                          $sends + 1,
+  1277    13x                          static fn (): int => (int) ((hrtime(true) - $endedAt) / 1_000_000),
+  1278    13x                          $failure,
+  1279    13x                      );
   1280                         }
   1281
+  1282   149x                  ++$calls;
+  1283   149x                  ++$sends;
   1284
   1285                         try {
+  1286   149x                      return $this->executeRequest($safe, $real);
+  1287    79x                  } catch (Throwable $throwable) {
+  1288    79x                      $failure = $throwable;
   1289
+  1290    79x                      throw $throwable;
   1291                         } finally {
+  1292   149x                      $endedAt = hrtime(true);
   1293                         }
+  1294   149x              },
+  1295   149x              ['request' => $safe, 'max_retries' => $retriesLeft],
+  1296   149x          );
   1297             }
   1298
   1299             /**
   1300              * Whether waiting the given total before the next response retry would pass the limit on waiting.
   1301              *
   1302              * With no limit nothing is too long. A limit of 0 makes every response retry too long, even one
   1303              * that would not wait at all.
   1304              *
   1305              * @param  int  $waited The milliseconds this request will have waited in all once the next wait ends
   1306              * @return bool True when the refused response should be returned instead of waiting and resending
   1307              */
   1308             private function waitsTooLong(int $waited): bool
   1309             {
+  1310    56x          return null !== $this->maxRetryAfterWaitMs
+  1311    56x              && (0.0 === $this->maxRetryAfterWaitMs || $this->maxRetryAfterWaitMs < $waited);
   1312             }
   1313
   1314             /**
   1315              * Give a request the Authorization header the authentication service gives now.
   1316              *
   1317              * A token can expire while a refused request waits to be sent again, so the
   1318              * header is asked for again, which refreshes the token when it is due. Without
   1319              * an authentication service, or when it gives no header, the request is kept
   1320              * as it is, with the header it was built with.
   1321              *
   1322              * @param SensitiveParameterValue<mixed> $real The request as it is sent on the wire
   1323              *
   1324              * @throws AuthenticationException  If no usable header can be produced, or the PSR-7 library rejects it
   1325              * @throws ClientThrowable          If a PSR-17 factory is not available
   1326              * @throws InvalidArgumentException If message translation parameters are invalid
   1327              * @throws ReflectionException      If exception location capture fails
   1328              * @throws Throwable                If the token request fails
   1329              *
   1330              * @return SensitiveParameterValue<mixed> The request to send next, held like the one given
   1331              */
   1332             private function withCurrentAuthorization(SensitiveParameterValue $real): SensitiveParameterValue
   1333             {
+  1334    19x          if (! $this->authenticationService instanceof AuthenticationServiceInterface) {
   1335                     return $real;
   1336                 }
   1337
+  1338    19x          $header = $this->authenticationService->getAuthorizationHeader(
+  1339    19x              $this->getHttpStreamFactory(),
+  1340    19x              $this->sendAuthenticationRequest(...),
+  1341    19x          );
   1342
+  1343    18x          if (null === $header) {
   1344                     return $real;
   1345                 }
   1346
+  1347    18x          return new SensitiveParameterValue(self::withAuthorization(HeldValue::request($real), $header));
   1348             }
   1349         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestManager.php`

# `src/Network/RequestManager.php`

**100.0%** of lines covered: 285 of 285.

[View on GitHub](https://github.com/evansims/openfga-php/blob/3e3e6b4db0466c6a253835d5cd7c16b6f6e3e693/src/Network/RequestManager.php) at `3e3e6b4`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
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
      7         use const JSON_THROW_ON_ERROR;
      8
      9         use Exception;
     10         use InvalidArgumentException;
     11         use LogicException;
     12         use OpenFGA\{Client, Messages};
     13         use OpenFGA\Exceptions\{
     14             AuthenticationError,
     15             AuthenticationException,
     16             ConfigurationError,
     17             NetworkError,
     18             NetworkException,
     19         };
     20         use OpenFGA\Exceptions\ClientThrowable;
     21         use OpenFGA\Observability\TelemetryInterface;
     22         use OpenFGA\Requests\RequestInterface as ClientRequestInterface;
     23         use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
     24         use OpenFGA\Services\AuthenticationServiceInterface;
     25         use OpenFGA\Translation\Translator;
     26         use Override;
     27         use Psr\Http\Client\ClientInterface;
     28         use Psr\Http\Message\{RequestFactoryInterface, RequestInterface, ResponseFactoryInterface, ResponseInterface, StreamFactoryInterface, StreamInterface};
     29         use PsrDiscovery\Discover;
     30         use ReflectionException;
     31         use SensitiveParameter;
     32         use SensitiveParameterValue;
     33         use Throwable;
     34         use WeakMap;
     35
     36         use function count;
     37         use function hrtime;
     38         use function in_array;
     39         use function is_nan;
     40         use function is_string;
     41         use function sprintf;
     42         use function strcasecmp;
     43
     44         /**
     45          * Concrete implementation of HTTP request management for OpenFGA API communication.
     46          *
     47          * This class provides the core HTTP communication layer for the OpenFGA SDK,
     48          * handling all aspects of request construction, execution, and response processing.
     49          * It integrates with PSR-7 HTTP message interfaces and PSR-18 HTTP clients to
     50          * provide a flexible, testable HTTP transport layer.
     51          *
     52          * The RequestManager manages:
     53          * - PSR-17 factory auto-discovery and configuration
     54          * - HTTP client configuration and request execution
     55          * - Authentication header management
     56          * - Request URL construction and routing
     57          * - Error response parsing and exception handling
     58          * - User-Agent header management for SDK identification
     59          *
     60          * The implementation uses lazy initialization for PSR components, automatically
     61          * discovering suitable implementations when not explicitly provided. This ensures
     62          * compatibility with a wide range of HTTP libraries while maintaining optimal
     63          * performance.
     64          *
     65          * @see RequestManagerInterface Request manager interface
     66          * @see ClientInterface PSR-18 HTTP client
     67          */
     68         final class RequestManager implements RequestManagerInterface
     69         {
     70             /**
     71              * The statuses that send a resendable request again, beside the 429 that sends any request again.
     72              */
     73             private const array RESENDABLE_RETRY_STATUSES = [408, 422, 502, 503, 504];
     74
     75             /**
     76              * The static Authorization header value, held so that only the request it is sent with reveals it, or null.
     77              */
     78             private readonly ?SensitiveParameterValue $authorizationHeader;
     79
     80             /**
     81              * Concurrent executor for parallel task execution.
     82              */
     83             private readonly ConcurrentExecutorInterface $concurrentExecutor;
     84
     85             /**
     86              * The most milliseconds one request may wait in all before resending refused responses, or null for no limit.
     87              */
     88             private readonly ?float $maxRetryAfterWaitMs;
     89
     90             /**
     91              * A WeakMap of the PSR-7 requests built by request() that may be sent again after a transport error.
     92              *
     93              * Each request carries its real headers, Authorization included, so the map is held where dumps cannot read it.
     94              */
     95             private readonly SensitiveParameterValue $resendable;
     96
     97             /**
     98              * A WeakMap of the PSR-7 requests built by request() whose refused responses are returned without a retry.
     99              *
    100              * It is held like the resendable requests, for the same reason.
    101              */
    102             private readonly SensitiveParameterValue $responsesNotRetried;
    103
    104             /**
    105              * Retry strategy for handling failures.
    106              */
    107             private readonly RetryStrategyInterface $retryStrategy;
    108
    109             /**
    110              * A WeakMap of the PSR-7 requests built by request() with the authentication service's Authorization header.
    111              *
    112              * Only these are given a fresh header when sent again, so the SDK's token never goes on a request
    113              * it did not build. It is held like the resendable requests, for the same reason.
    114              */
    115             private readonly SensitiveParameterValue $serviceAuthorized;
    116
    117             /**
    118              * The PSR-18 client, given or discovered on first use, held so that only the wrapper receives it, or null.
    119              */
    120             private ?SensitiveParameterValue $httpClient;
    121
    122             /**
    123              * HTTP client wrapper for making requests, given or built on first use, held like the PSR-18 client, or null.
    124              */
    125             private ?SensitiveParameterValue $httpClientWrapper;
    126
    127             /**
    128              * Create a new RequestManager for OpenFGA API communication.
    129              *
    130              * Constructs a request manager with the specified configuration for communicating
    131              * with the OpenFGA API. PSR components can be explicitly provided for testing
    132              * or specific HTTP client requirements, or left null for automatic discovery.
    133              *
    134              * @param string                              $url                   The base URL for the OpenFGA API endpoint
    135              * @param int                                 $maxRetries            Maximum number of retry attempts for failed requests
    136              * @param string|null                         $authorizationHeader   Optional Authorization header value for API authentication (deprecated - use authenticationService)
    137              * @param ClientInterface|null                $httpClient            Optional PSR-18 HTTP client, auto-discovered if not provided
    138              * @param ResponseFactoryInterface|null       $httpResponseFactory   Optional PSR-17 response factory, auto-discovered if not provided
    139              * @param StreamFactoryInterface|null         $httpStreamFactory     Optional PSR-17 stream factory, auto-discovered if not provided
    140              * @param RequestFactoryInterface|null        $httpRequestFactory    Optional PSR-17 request factory, auto-discovered if not provided
    141              * @param ?TelemetryInterface                 $telemetry
    142              * @param HttpClientInterface|null            $httpClientWrapper     Optional HTTP client wrapper
    143              * @param RetryStrategyInterface|null         $retryStrategy         Optional retry strategy
    144              * @param ConcurrentExecutorInterface|null    $concurrentExecutor    Optional concurrent executor
    145              * @param AuthenticationServiceInterface|null $authenticationService Optional authentication service for dynamic header resolution
    146              * @param float|null                          $maxRetryAfterWait     The most seconds one request may wait in all before resending refused responses (for example 2.0); null for no limit, and a negative or NaN value is treated as 0, which turns response retries off
    147              */
    148             public function __construct(
    149                 private readonly string $url,
    150                 private readonly int $maxRetries,
    151                 #[SensitiveParameter]
    152                 ?string $authorizationHeader = null,
    153                 #[SensitiveParameter]
    154                 ?ClientInterface $httpClient = null,
    155                 private ?ResponseFactoryInterface $httpResponseFactory = null,
    156                 private ?StreamFactoryInterface $httpStreamFactory = null,
    157                 private ?RequestFactoryInterface $httpRequestFactory = null,
    158                 private readonly ?TelemetryInterface $telemetry = null,
    159                 #[SensitiveParameter]
    160                 ?HttpClientInterface $httpClientWrapper = null,
    161                 ?RetryStrategyInterface $retryStrategy = null,
    162                 ?ConcurrentExecutorInterface $concurrentExecutor = null,
    163                 private readonly ?AuthenticationServiceInterface $authenticationService = null,
    164                 ?float $maxRetryAfterWait = null,
    165             ) {
+   166   647x          $this->authorizationHeader = null === $authorizationHeader
+   167   589x              ? null
+   168    59x              : new SensitiveParameterValue($authorizationHeader);
+   169   647x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
+   170   647x          $this->httpClientWrapper = null === $httpClientWrapper ? null : new SensitiveParameterValue($httpClientWrapper);
+   171   647x          $this->retryStrategy = $retryStrategy ?? new ExponentialBackoffRetryStrategy($this->maxRetries);
+   172   647x          $this->concurrentExecutor = $concurrentExecutor ?? new FiberConcurrentExecutor;
+   173   647x          $this->resendable = new SensitiveParameterValue(new WeakMap);
+   174   647x          $this->responsesNotRetried = new SensitiveParameterValue(new WeakMap);
+   175   647x          $this->serviceAuthorized = new SensitiveParameterValue(new WeakMap);
+   176   647x          $this->maxRetryAfterWaitMs = match (true) {
+   177   647x              null === $maxRetryAfterWait => null,
+   178    12x              is_nan($maxRetryAfterWait), 0.0 > $maxRetryAfterWait => 0.0,
+   179    10x              default => $maxRetryAfterWait * 1000.0,
+   180   647x          };
    181             }
    182
    183             /**
    184              * Describe the request manager for var_dump() and print_r() without revealing credentials.
    185              *
    186              * Only the base URL, the retry limit and whether a static Authorization header is
    187              * configured are shown. The header value, the HTTP client and the authentication
    188              * service are left out. dump(), var_export() and an (array) cast read the properties
    189              * directly: they see a SensitiveParameterValue in place of the header value, the
    190              * PSR-18 client, its wrapper and the requests kept for resending, and the other
    191              * collaborators as they are. serialize() of a request manager throws, because a
    192              * SensitiveParameterValue cannot be serialized.
    193              *
    194              * @return array{url: string, maxRetries: int, authorizationHeader: string|null} The base URL, the retry limit,
    195              *                                                                               and '[redacted]' or null for the
    196              *                                                                               static header
    197              */
    198             public function __debugInfo(): array
    199             {
+   200    37x          return [
+   201    37x              'url' => $this->url,
+   202    37x              'maxRetries' => $this->maxRetries,
+   203    37x              'authorizationHeader' => null === $this->authorizationHeader ? null : RequestRedactor::PLACEHOLDER,
+   204    37x          ];
    205             }
    206
    207             /**
    208              * @inheritDoc
    209              *
    210              * @throws InvalidArgumentException If message translation parameters are invalid
    211              * @throws ReflectionException      If exception location capture fails
    212              */
    213             #[Override]
    214             public static function handleResponseException(
    215                 ResponseInterface $response,
    216                 ?RequestInterface $request = null,
    217             ): never {
+   218   212x          $handles = [
+   219   212x              400 => NetworkError::Invalid,
+   220   212x              401 => NetworkError::Unauthenticated,
+   221   212x              403 => NetworkError::Forbidden,
+   222   212x              404 => NetworkError::UndefinedEndpoint,
+   223   212x              409 => NetworkError::Conflict,
+   224   212x              422 => NetworkError::Timeout,
+   225   212x              500 => NetworkError::Server,
+   226   212x          ];
    227
+   228   212x          if (isset($handles[$response->getStatusCode()])) {
+   229   162x              $error = self::parseError($response);
    230
+   231   162x              throw $handles[$response->getStatusCode()]->exception(request: $request, response: $response, context: ['%error%' => $error]);
    232                 }
    233
+   234    53x          throw NetworkError::Unexpected->exception(request: $request, response: $response, context: ['%error%' => Translator::trans(Messages::NETWORK_UNEXPECTED_STATUS, ['status_code' => $response->getStatusCode()])]);
    235             }
    236
    237             /**
    238              * Execute multiple tasks concurrently using Fibers.
    239              *
    240              * This method creates and manages Fibers for concurrent execution of the
    241              * provided tasks. It respects the maximum parallelism limit and efficiently
    242              * schedules fiber execution to maximize throughput.
    243              *
    244              * @param array<callable(): (FailureInterface|SuccessInterface)> $tasks               Array of tasks to execute concurrently
    245              * @param int                                                    $maxParallelRequests Maximum concurrent requests
    246              * @param bool                                                   $stopOnFirstError    Whether to stop on first error
    247              *
    248              * @throws Throwable If task execution fails
    249              *
    250              * @return array<FailureInterface|SuccessInterface> Results from all tasks in the same order as input
    251              */
    252             public function executeParallel(array $tasks, int $maxParallelRequests, bool $stopOnFirstError): array
    253             {
+   254   517x          if ([] === $tasks) {
+   255     1x              return [];
    256                 }
    257
    258                 // If no parallelism requested or only one task, execute sequentially
+   259   516x          if (1 >= $maxParallelRequests || 1 === count($tasks) || ! $this->concurrentExecutor->supportsConcurrency()) {
+   260   508x              return $this->executeSequential($tasks, $stopOnFirstError);
    261                 }
    262
    263                 // Use the concurrent executor for parallel execution
    264                 /** @var array<int, callable(): (FailureInterface|SuccessInterface)> $tasks */
+   265    10x          $results = $this->concurrentExecutor->executeParallel($tasks, $maxParallelRequests, $stopOnFirstError);
    266
    267                 // Convert any Throwables to Failure results
+   268    10x          return array_map(static function ($result): FailureInterface | SuccessInterface {
+   269    10x              if ($result instanceof Throwable) {
    270                         return new Failure($result);
    271                     }
    272
+   273    10x              return $result;
+   274    10x          }, $results);
    275             }
    276
    277             /**
    278              * @inheritDoc
    279              *
    280              * @throws InvalidArgumentException If message translation parameters are invalid
    281              * @throws LogicException           If the held HTTP client is not a PSR-18 client
    282              * @throws ReflectionException      If exception location capture fails
    283              */
    284             #[Override]
    285             public function getHttpClient(): ClientInterface
    286             {
+   287   539x          $httpClient = $this->httpClient();
    288
+   289   539x          if (! $httpClient instanceof ClientInterface) {
+   290    43x              $httpClient = Discover::httpClient();
    291
+   292    43x              if (null === $httpClient) {
+   293     2x                  throw ConfigurationError::HttpClientMissing->exception();
    294                     }
    295
+   296    41x              $this->httpClient = new SensitiveParameterValue($httpClient);
    297                 }
    298
+   299   537x          return $httpClient;
    300             }
    301
    302             /**
    303              * @inheritDoc
    304              *
    305              * @throws InvalidArgumentException If message translation parameters are invalid
    306              * @throws ReflectionException      If exception location capture fails
    307              */
    308             #[Override]
    309             public function getHttpRequestFactory(): RequestFactoryInterface
    310             {
+   311   540x          if (! $this->httpRequestFactory instanceof RequestFactoryInterface) {
+   312    42x              $httpRequestFactory = Discover::httpRequestFactory();
    313
+   314    42x              if (null === $httpRequestFactory) {
    315                         throw ConfigurationError::HttpRequestFactoryMissing->exception();
    316                     }
    317
+   318    42x              $this->httpRequestFactory = $httpRequestFactory;
    319                 }
    320
+   321   540x          return $this->httpRequestFactory;
    322             }
    323
    324             /**
    325              * @inheritDoc
    326              *
    327              * @throws InvalidArgumentException If message translation parameters are invalid
    328              * @throws ReflectionException      If exception location capture fails
    329              */
    330             #[Override]
    331             public function getHttpResponseFactory(): ResponseFactoryInterface
    332             {
+   333     1x          if (! $this->httpResponseFactory instanceof ResponseFactoryInterface) {
    334                     $httpResponseFactory = Discover::httpResponseFactory();
    335
    336                     if (null === $httpResponseFactory) {
    337                         throw ConfigurationError::HttpResponseFactoryMissing->exception();
    338                     }
    339
    340                     $this->httpResponseFactory = $httpResponseFactory;
    341                 }
    342
+   343     1x          return $this->httpResponseFactory;
    344             }
    345
    346             /**
    347              * @inheritDoc
    348              *
    349              * @throws InvalidArgumentException If message translation parameters are invalid
    350              * @throws ReflectionException      If exception location capture fails
    351              */
    352             #[Override]
    353             public function getHttpStreamFactory(): StreamFactoryInterface
    354             {
+   355   567x          if (! $this->httpStreamFactory instanceof StreamFactoryInterface) {
+   356    42x              $httpStreamFactory = Discover::httpStreamFactory();
    357
+   358    42x              if (null === $httpStreamFactory) {
    359                         throw ConfigurationError::HttpStreamFactoryMissing->exception();
    360                     }
    361
+   362    42x              $this->httpStreamFactory = $httpStreamFactory;
    363                 }
    364
+   365   567x          return $this->httpStreamFactory;
    366             }
    367
    368             /**
    369              * @inheritDoc
    370              *
    371              * @throws AuthenticationException  If the PSR-7 library rejects the Authorization header value: the SDK's, or
    372              *                                  the request context's own when the SDK has none
    373              * @throws InvalidArgumentException If message translation parameters are invalid
    374              * @throws ReflectionException      If exception location capture fails
    375              * @throws Throwable                If authentication header retrieval fails
    376              */
    377             #[Override]
    378             public function request(ClientRequestInterface $request): RequestInterface
    379             {
+   380   566x          $context = $request->getRequest($this->getHttpStreamFactory());
    381
+   382   566x          $method = $context->getMethod();
+   383   566x          $uri = $context->getUrl();
+   384   566x          $headers = $context->getHeaders();
+   385   566x          $body = $context->getBody();
    386
+   387   566x          if ($context->useApiUrl()) {
+   388   565x              $uri = $this->url . '/' . trim($uri, '/');
    389                 }
    390
+   391   566x          $headers['User-Agent'] = sprintf('openfga-sdk php/%s', Client::VERSION);
+   392   566x          $headers['Content-Type'] ??= 'application/json';
    393
    394                 // Try to get authorization header from authentication service first, then fall back to static header
+   395   566x          $authHeader = null;
    396
+   397   566x          if ($this->authenticationService instanceof AuthenticationServiceInterface) {
+   398   459x              $authHeader = $this->authenticationService->getAuthorizationHeader(
+   399   459x                  $this->getHttpStreamFactory(),
+   400   459x                  $this->sendAuthenticationRequest(...),
+   401   459x              );
    402                 }
    403
+   404   508x          $fromService = null !== $authHeader;
+   405   508x          $authHeader ??= $this->authorizationHeader();
    406
+   407   508x          $built = $this->getHttpRequestFactory()->createRequest(
+   408   508x              method: $method->value,
+   409   508x              uri: $uri,
+   410   508x          );
    411
+   412   508x          foreach ($headers as $name => $value) {
+   413   508x              if (0 === strcasecmp($name, 'Authorization')) {
+   414     6x                  $authHeader ??= $value;
    415
+   416     6x                  continue;
    417                     }
    418
+   419   508x              $built = $built->withHeader($name, $value);
    420                 }
    421
+   422   508x          if (null !== $authHeader) {
+   423   124x              $built = self::withAuthorization($built, $authHeader);
    424                 }
    425
+   426   503x          if ($body instanceof StreamInterface) {
+   427   248x              $built = $built->withBody($body);
    428                 }
    429
+   430   503x          if ($context->isResendable()) {
+   431   370x              $resendable = $this->resendable();
+   432   370x              $resendable[$built] = true;
    433                 }
    434
+   435   503x          if (! $context->retriesResponses()) {
+   436    80x              $responsesNotRetried = $this->responsesNotRetried();
+   437    80x              $responsesNotRetried[$built] = true;
    438                 }
    439
+   440   503x          if ($fromService) {
+   441    84x              $serviceAuthorized = $this->serviceAuthorized();
+   442    84x              $serviceAuthorized[$built] = true;
    443                 }
    444
+   445   503x          return $built;
    446             }
    447
    448             /**
    449              * @inheritDoc
    450              *
    451              * @throws InvalidArgumentException If message translation parameters are invalid
    452              * @throws ReflectionException      If exception location capture fails
    453              * @throws Throwable                If the request fails and cannot be recovered
    454              */
    455             #[Override]
    456             public function send(#[SensitiveParameter] RequestInterface $request): ResponseInterface
    457             {
+   458   471x          return $this->sendPrepared(
+   459   471x              RequestRedactor::request($request),
+   460   471x              new SensitiveParameterValue($request),
+   461   471x              $this->resendable()->offsetExists($request),
+   462   471x              ! $this->responsesNotRetried()->offsetExists($request),
+   463   471x              $this->serviceAuthorized()->offsetExists($request),
+   464   471x          );
    465             }
    466
    467             /**
    468              * Send requests built by request() at once, each exactly once.
    469              *
    470              * Use it to send a group of independent requests, such as the chunks of a
    471              * non-transactional write, concurrently through an HTTPlug async client. Check
    472              * sendsConcurrently() first. A telemetry span is opened for every request, with
    473              * its redacted copy, before any is sent, and each is closed with its result once
    474              * all of them have settled. Nothing is retried, neither after a transport failure
    475              * nor after a refused response such as a 429: each response comes back as it
    476              * arrived, whatever its status, for the caller to judge. Whatever the HTTP client
    477              * throws for a request becomes the same Request failure send() builds, carrying
    478              * the redacted request, the class name and cut message of what was thrown, and
    479              * never the throwable itself. A telemetry provider that throws fails only that
    480              * request in the same way; if it throws while opening a span, that request is
    481              * not sent.
    482              *
    483              * @internal Only HttpService calls this, to send the chunks of a write concurrently
    484              *
    485              * @param list<RequestInterface> $requests The requests to send, each as request() built it
    486              *
    487              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    488              * @throws InvalidArgumentException If message translation parameters are invalid
    489              * @throws LogicException           If the HTTP client cannot send asynchronously; check sendsConcurrently() first
    490              * @throws ReflectionException      If exception location capture fails
    491              *
    492              * @return list<NetworkException|ResponseInterface> Each request's response, or its Request failure, in request order
    493              */
    494             public function sendAll(#[SensitiveParameter] array $requests): array
    495             {
+   496    29x          $wrapper = $this->asyncWrapper();
    497
+   498    29x          if (! $wrapper instanceof PsrHttpClient) {
+   499     1x              throw new LogicException("sendAll() needs an HTTP client that implements HTTPlug's HttpAsyncClient; check sendsConcurrently() first.");
    500                 }
    501
+   502    28x          $results = [];
+   503    28x          $opened = [];
+   504    28x          $sending = [];
    505
+   506    28x          foreach ($requests as $index => $request) {
+   507    26x              $safe = RequestRedactor::request($request);
    508
    509                     try {
+   510    26x                  $opened[] = [$index, $safe, $this->telemetry?->startHttpRequest($safe)];
+   511    26x                  $sending[] = $request;
+   512     1x              } catch (Throwable $throwable) {
+   513     1x                  $results[$index] = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    514                     }
    515                 }
    516
+   517    28x          foreach ($wrapper->sendAll($sending) as $position => $outcome) {
+   518    26x              [$index, $safe, $span] = $opened[$position];
+   519    26x              $results[$index] = $this->closeSpan($safe, $span, $outcome);
    520                 }
    521
+   522    28x          ksort($results);
    523
+   524    28x          return array_values($results);
    525             }
    526
    527             /**
    528              * Tell whether sendAll() can send requests concurrently.
    529              *
    530              * True when the HTTP client wrapper is the SDK's own PsrHttpClient and the PSR-18
    531              * client it holds also implements HTTPlug's HttpAsyncClient. A custom wrapper never
    532              * sends concurrently.
    533              *
    534              * @internal Only HttpService calls this, to choose between send() and sendAll()
    535              *
    536              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    537              * @throws InvalidArgumentException If message translation parameters are invalid
    538              * @throws LogicException           If a held HTTP client or wrapper has the wrong type
    539              * @throws ReflectionException      If exception location capture fails
    540              *
    541              * @return bool True when sendAll() may be called
    542              */
    543             public function sendsConcurrently(): bool
    544             {
+   545    28x          return $this->asyncWrapper() instanceof PsrHttpClient;
    546             }
    547
    548             /**
    549              * Tell whether a response refuses a request that may be sent again.
    550              *
    551              * @param  ResponseInterface $response   The response to the request (for example a 429)
    552              * @param  bool              $resendable Whether the request is safe to repeat
    553              * @return bool              True for a 429, or for a 408, 422, 502, 503 or 504 to a resendable request
    554              */
    555             private static function isRefused(ResponseInterface $response, bool $resendable): bool
    556             {
+   557    86x          $status = $response->getStatusCode();
    558
+   559    86x          return 429 === $status || ($resendable && in_array($status, self::RESENDABLE_RETRY_STATUSES, true));
    560             }
    561
    562             /**
    563              * Parse error information from an HTTP error response.
    564              *
    565              * Extracts and processes error information from the response body of failed
    566              * HTTP requests. This method attempts to parse JSON error responses from the
    567              * OpenFGA API and falls back to raw response content or generic error messages
    568              * when structured error data is unavailable.
    569              *
    570              * The method handles various error response formats:
    571              * - JSON responses with string error messages
    572              * - JSON responses with structured error objects
    573              * - Plain text error responses
    574              * - Empty or malformed response bodies
    575              *
    576              * This error information is used to provide meaningful error messages in
    577              * exception contexts, helping developers understand and resolve API issues.
    578              * Text longer than 8 KiB is cut to 8 KiB.
    579              *
    580              * @param  ResponseInterface $response The HTTP error response to parse
    581              * @return string            A human-readable error message extracted from the response, or 'Unknown error' if no error information is available
    582              */
    583             private static function parseError(ResponseInterface $response): string
    584             {
+   585   162x          $error = '';
    586
    587                 try {
+   588   162x              $error = trim((string) $response->getBody());
    589
    590                     /** @var mixed $decoded */
+   591   162x              $decoded = json_decode($error, true, 512, JSON_THROW_ON_ERROR);
    592
+   593   151x              return ErrorText::cut(is_string($decoded) ? $decoded : $error);
+   594    11x          } catch (Exception) {
+   595    11x              if ('' !== $error) {
+   596     4x                  return ErrorText::cut($error);
    597                     }
    598                 }
    599
+   600     7x          return 'Unknown error';
    601             }
    602
    603             /**
    604              * Put an Authorization header on a request.
    605              *
    606              * @param RequestInterface $request The request to carry the header
    607              * @param string           $header  The header value (for example 'Bearer abc')
    608              *
    609              * @throws AuthenticationException  If the PSR-7 library rejects the value, such as a token with a line break
    610              * @throws InvalidArgumentException If message translation parameters are invalid
    611              * @throws ReflectionException      If exception location capture fails
    612              *
    613              * @return RequestInterface The request with the header set
    614              */
    615             private static function withAuthorization(
    616                 #[SensitiveParameter]
    617                 RequestInterface $request,
    618                 #[SensitiveParameter]
    619                 string $header,
    620             ): RequestInterface {
    621                 try {
+   622   124x              return $request->withHeader('Authorization', $header);
+   623     5x          } catch (Throwable $thrown) {
+   624     5x              throw AuthenticationError::TokenInvalid->exception(context: ['exception' => $thrown::class]);
    625                 }
    626             }
    627
    628             /**
    629              * Read the HTTP client wrapper when it can send concurrently.
    630              *
    631              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    632              * @throws InvalidArgumentException If message translation parameters are invalid
    633              * @throws LogicException           If a held HTTP client or wrapper has the wrong type
    634              * @throws ReflectionException      If exception location capture fails
    635              *
    636              * @return PsrHttpClient|null The wrapper when it is a PsrHttpClient that sends concurrently, or null
    637              */
    638             private function asyncWrapper(): ?PsrHttpClient
    639             {
+   640    36x          $wrapper = $this->getHttpClientWrapper();
    641
+   642    35x          return $wrapper instanceof PsrHttpClient && $wrapper->sendsConcurrently() ? $wrapper : null;
    643             }
    644
    645             /**
    646              * Read the static Authorization header value out of its SensitiveParameterValue.
    647              *
    648              * @throws LogicException If the held value is not a string
    649              *
    650              * @return string|null The header value given to the constructor (for example 'Bearer abc'), or null for none
    651              */
    652             private function authorizationHeader(): ?string
    653             {
+   654   422x          return null === $this->authorizationHeader ? null : HeldValue::string($this->authorizationHeader);
    655             }
    656
    657             /**
    658              * Close a request's telemetry span with what came back for it, and turn a throw into a Request failure.
    659              *
    660              * @param RequestInterface            $safe    The request with its credentials redacted
    661              * @param object|null                 $span    The span startHttpRequest() opened for the request
    662              * @param ResponseInterface|Throwable $outcome The response, or what the HTTP client threw for the request, which
    663              *                                             may hold the real request
    664              *
    665              * @throws InvalidArgumentException If message translation parameters are invalid
    666              * @throws ReflectionException      If exception location capture fails
    667              *
    668              * @return NetworkException|ResponseInterface The response, or the Request failure the span was closed with
    669              */
    670             private function closeSpan(
    671                 RequestInterface $safe,
    672                 ?object $span,
    673                 #[SensitiveParameter]
    674                 ResponseInterface | Throwable $outcome,
    675             ): NetworkException | ResponseInterface {
+   676    26x          if ($outcome instanceof Throwable) {
+   677     5x              $outcome = $this->requestFailure($safe, $outcome::class, $outcome->getMessage());
    678                 }
    679
    680                 try {
+   681    26x              $this->telemetry?->endHttpRequest(
+   682    26x                  $span,
+   683    26x                  $outcome instanceof ResponseInterface ? $outcome : null,
+   684    26x                  $outcome instanceof NetworkException ? $outcome : null,
+   685    26x              );
+   686     1x          } catch (Throwable $throwable) {
+   687     1x              return $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    688                 }
    689
+   690    26x          return $outcome;
    691             }
    692
    693             /**
    694              * Execute a single HTTP request without retry logic.
    695              *
    696              * Performs the actual HTTP request using the configured PSR-18 client. This
    697              * method is called once without a retry strategy, or by the retry strategy for
    698              * each attempt. Whatever the HTTP client throws may hold the real request, in a
    699              * property or in its trace, so every throwable is replaced by a Request failure
    700              * carrying the redacted copy, the original class name and its cut message before
    701              * telemetry or the retry strategy sees it.
    702              *
    703              * @param RequestInterface        $safe The request with its credentials redacted, given to telemetry
    704              * @param SensitiveParameterValue $real The request as it is sent on the wire
    705              *
    706              * @throws InvalidArgumentException If message translation parameters are invalid
    707              * @throws NetworkException         When the HTTP client throws anything at all
    708              * @throws ReflectionException      If exception location capture fails
    709              *
    710              * @return ResponseInterface The HTTP response
    711              */
    712             private function executeRequest(RequestInterface $safe, SensitiveParameterValue $real): ResponseInterface
    713             {
+   714   504x          $span = $this->telemetry?->startHttpRequest($safe);
    715
    716                 try {
+   717   504x              $response = $this->getHttpClientWrapper()->send(HeldValue::request($real));
+   718   395x              $this->telemetry?->endHttpRequest($span, $response);
    719
+   720   395x              return $response;
+   721   119x          } catch (Throwable $throwable) {
+   722   119x              $failure = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    723
+   724   119x              $this->telemetry?->endHttpRequest($span, null, $failure);
    725
+   726   119x              throw $failure;
    727                 }
    728             }
    729
    730             /**
    731              * Execute tasks sequentially without Fibers.
    732              *
    733              * @param  array<callable(): (FailureInterface|SuccessInterface)> $tasks            Array of tasks to execute
    734              * @param  bool                                                   $stopOnFirstError Whether to stop on first error
    735              * @return array<FailureInterface|SuccessInterface>
    736              */
    737             private function executeSequential(array $tasks, bool $stopOnFirstError): array
    738             {
+   739   508x          $results = [];
    740
+   741   508x          foreach ($tasks as $task) {
    742                     try {
+   743   508x                  $result = $task();
+   744   508x                  $results[] = $result;
    745
    746                         // Stop if we encounter an error and stopOnFirstError is enabled
+   747   508x                  if ($stopOnFirstError && $result instanceof FailureInterface) {
+   748   508x                      break;
    749                         }
    750                     } catch (Throwable $throwable) {
    751                         $results[] = new Failure($throwable);
    752
    753                         if ($stopOnFirstError) {
    754                             break;
    755                         }
    756                     }
    757                 }
    758
+   759   508x          return $results;
    760             }
    761
    762             /**
    763              * Execute a single HTTP request with retry logic.
    764              *
    765              * Handles the execution of a single HTTP request, applying retry logic
    766              * based on the configured maxRetries setting. A request that is not
    767              * resendable is attempted once after a transport error and never reaches
    768              * the retry strategy's execute(), because the server may already have
    769              * applied it. This method provides a unified execution path for both
    770              * single and concurrent requests.
    771              *
    772              * A response the server refused is answered by sending the request again: a
    773              * 429 for any request that retries responses, and a 408, 422, 502, 503 or 504
    774              * for one that is also resendable. Before each retry the refused response's body
    775              * is closed without being read, and the wait is what its `Retry-After` header
    776              * asks, or else the retry strategy's getRetryDelay() for the number of sends so
    777              * far, never more than 30 seconds. Each retry after a refused response is reported
    778              * to telemetry with that wait before the wait begins, and anything telemetry throws
    779              * while it records the retry is dropped. Transport retries and response retries share
    780              * one budget, so the request is sent at most maxRetries + 1 times in all. The
    781              * last response is returned as it arrived. Since the waits can outlast a token,
    782              * a request that request() built with the authentication service's Authorization
    783              * header carries the header the service gives at that moment when it is sent
    784              * again after a refused response. Any other request is sent again as it is.
    785              *
    786              * When a limit on waiting is set, the refused response is returned instead of
    787              * waiting once the next wait would take this request's total wait past it. A
    788              * limit of 0 returns the first refused response. Transport retries are not
    789              * counted against the limit.
    790              *
    791              * A NetworkException, including one a retry strategy throws, and an
    792              * AuthenticationException from fetching that header, are rethrown as they are;
    793              * anything else the retry strategy, or telemetry while it records an HTTP span,
    794              * throws becomes a Request failure that names its class and cut message but does
    795              * not chain it.
    796              *
    797              * @param RequestInterface        $safe                 The request with its credentials redacted, given to
    798              *                                                      telemetry, the retry strategy and exceptions
    799              * @param SensitiveParameterValue $real                 The request as it is sent on the wire
    800              * @param bool                    $resendable           Whether the request may be sent again after a transport
    801              *                                                      error or a 408, 422, 502, 503 or 504
    802              * @param bool                    $retryResponses       Whether the request may be sent again after a refused
    803              *                                                      response
    804              * @param bool                    $refreshAuthorization Whether a retry after a refused response carries a fresh
    805              *                                                      Authorization header (true only for a request request()
    806              *                                                      built with the authentication service's header)
    807              *
    808              * @throws ClientThrowable
    809              * @throws InvalidArgumentException
    810              * @throws NetworkException         If the request fails after all retries
    811              * @throws ReflectionException
    812              *
    813              * @return ResponseInterface The HTTP response
    814              */
    815             private function executeSingleRequest(
    816                 RequestInterface $safe,
    817                 SensitiveParameterValue $real,
    818                 bool $resendable,
    819                 bool $retryResponses,
    820                 bool $refreshAuthorization,
    821             ): ResponseInterface {
+   822   504x          $sends = 0;
+   823   504x          $waited = 0;
    824
    825                 try {
+   826   504x              while (true) {
+   827   504x                  $response = $this->transmit($safe, $real, $resendable, $sends);
    828
+   829   395x                  if ($sends > $this->maxRetries || ! $retryResponses || ! self::isRefused($response, $resendable)) {
+   830   386x                      return $response;
    831                         }
    832
+   833    54x                  $wait = RetryAfter::milliseconds($response)
+   834    22x                      ?? RetryAfter::cap($this->retryStrategy->getRetryDelay($sends));
+   835    54x                  $waited += $wait;
    836
+   837    54x                  if ($this->waitsTooLong($waited)) {
+   838     9x                      return $response;
    839                         }
    840
+   841    47x                  $this->recordRetry($safe, $sends + 1, static fn (): int => $wait, null);
+   842    47x                  $response->getBody()->close();
+   843    47x                  usleep($wait * 1000);
    844
+   845    47x                  if ($refreshAuthorization) {
+   846     1x                      $real = $this->withCurrentAuthorization($real);
    847                         }
    848                     }
+   849   111x          } catch (AuthenticationException | NetworkException $exception) {
+   850   111x              throw $exception;
    851                 } catch (Throwable $throwable) {
    852                     throw $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    853                 }
    854             }
    855
    856             /**
    857              * Get the HTTP client wrapper, creating it lazily if needed.
    858              *
    859              * @throws ClientThrowable
    860              * @throws InvalidArgumentException
    861              * @throws LogicException
    862              * @throws ReflectionException
    863              *
    864              * @return HttpClientInterface The HTTP client wrapper
    865              */
    866             private function getHttpClientWrapper(): HttpClientInterface
    867             {
+   868   538x          $wrapper = $this->httpClientWrapper();
    869
+   870   538x          if (! $wrapper instanceof HttpClientInterface) {
+   871   538x              $wrapper = new PsrHttpClient($this->getHttpClient());
+   872   536x              $this->httpClientWrapper = new SensitiveParameterValue($wrapper);
    873                 }
    874
+   875   536x          return $wrapper;
    876             }
    877
    878             /**
    879              * Read the PSR-18 client out of its SensitiveParameterValue.
    880              *
    881              * @throws LogicException If the held value is not a PSR-18 client
    882              *
    883              * @return ClientInterface|null The client given to the constructor or discovered, or null before discovery
    884              */
    885             private function httpClient(): ?ClientInterface
    886             {
+   887   539x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
    888             }
    889
    890             /**
    891              * Read the HTTP client wrapper out of its SensitiveParameterValue.
    892              *
    893              * @throws LogicException If the held value is not an HttpClientInterface
    894              *
    895              * @return HttpClientInterface|null The wrapper given to the constructor or built, or null before it is built
    896              */
    897             private function httpClientWrapper(): ?HttpClientInterface
    898             {
+   899   538x          return null === $this->httpClientWrapper ? null : HeldValue::httpClient($this->httpClientWrapper);
    900             }
    901
    902             /**
    903              * Report a retry to telemetry before the request is sent again.
    904              *
    905              * The retry is recorded with the outcome 'retry'. The delay is worked out only when there
    906              * is telemetry to record it, and anything that throws while it is worked out or recorded is
    907              * dropped, so recording a retry never changes what the request returns.
    908              *
    909              * @param RequestInterface $safe      The request with its credentials redacted; its path is the endpoint
    910              *                                    (for example '/stores')
    911              * @param int              $attempt   The 1-based number of the send about to happen (the first retry is 2)
    912              * @param callable(): int  $delayMs   Gives the milliseconds waited before this send: the wait after a
    913              *                                    refused response, or the time since a failed send ended
    914              * @param ?Throwable       $exception What the failed send threw, or null after a refused response
    915              */
    916             private function recordRetry(RequestInterface $safe, int $attempt, callable $delayMs, ?Throwable $exception): void
    917             {
    918                 try {
+   919    55x              $this->telemetry?->recordRetryAttempt(
+   920    55x                  $safe->getUri()->getPath(),
+   921    55x                  $attempt,
+   922    55x                  $delayMs(),
+   923    55x                  'retry',
+   924    55x                  $exception,
+   925    55x              );
+   926     2x          } catch (Throwable) {
    927                 }
    928             }
    929
    930             /**
    931              * Build the exception for a request the HTTP client could not send.
    932              *
    933              * The exception carries the redacted request, the failure's message cut to 8 KiB and
    934              * the class name of what was thrown. It takes them as strings and never the throwable
    935              * itself, so its own trace cannot hold the HTTP client's exception, which may hold the
    936              * real request, credentials included.
    937              *
    938              * @param RequestInterface $safe    The request with its credentials redacted
    939              * @param string           $class   The class of what was thrown
    940              *                                  (for example 'GuzzleHttp\Exception\ConnectException')
    941              * @param string           $message The message of what was thrown (for example 'Connection refused')
    942              *
    943              * @throws InvalidArgumentException If message translation parameters are invalid
    944              * @throws ReflectionException      If exception location capture fails
    945              *
    946              * @return NetworkException A Request failure whose context holds `message` and `exception`
    947              */
    948             private function requestFailure(RequestInterface $safe, string $class, string $message): NetworkException
    949             {
+   950   125x          return NetworkError::Request->exception(request: $safe, context: [
+   951   125x              'message' => Translator::trans(Messages::NETWORK_ERROR, ['message' => ErrorText::cut($message)]),
+   952   125x              'exception' => $class,
+   953   125x          ]);
    954             }
    955
    956             /**
    957              * Read the map of resendable requests out of its SensitiveParameterValue.
    958              *
    959              * @throws LogicException If the held value is not a WeakMap
    960              *
    961              * @return WeakMap<object, mixed> The requests built by request() that may be sent again, each mapped to true
    962              */
    963             private function resendable(): WeakMap
    964             {
+   965   485x          if ($this->resendable->getValue() instanceof WeakMap) {
+   966   485x              return $this->resendable->getValue();
    967                 }
    968
    969                 throw new LogicException('The resendable requests must be held in a WeakMap.');
    970             }
    971
    972             /**
    973              * Read the map of requests whose refused responses are not retried out of its SensitiveParameterValue.
    974              *
    975              * @throws LogicException If the held value is not a WeakMap
    976              *
    977              * @return WeakMap<object, mixed> The requests built by request() from a context that does not retry responses,
    978              *                                each mapped to true
    979              */
    980             private function responsesNotRetried(): WeakMap
    981             {
+   982   486x          if ($this->responsesNotRetried->getValue() instanceof WeakMap) {
+   983   486x              return $this->responsesNotRetried->getValue();
    984                 }
    985
    986                 throw new LogicException('The requests whose responses are not retried must be held in a WeakMap.');
    987             }
    988
    989             /**
    990              * Send a token request built by an authentication strategy.
    991              *
    992              * The request is built from the context exactly as given (method, URL, headers
    993              * and body) and sent through the HTTP client, with the usual retry policy when
    994              * the context says it may be resent. It bypasses HttpService, so it never
    995              * reaches the request events or getLastRequest(), and it never carries the
    996              * Authorization header. The retry strategy, telemetry and any exception
    997              * receive a copy without its body, which holds the client secret.
    998              *
    999              * @param RequestContext $context The token request built by the authentication strategy
   1000              *
   1001              * @throws ClientThrowable          If a PSR-17 factory or the HTTP client is not available
   1002              * @throws InvalidArgumentException If message translation parameters are invalid
   1003              * @throws ReflectionException      If exception location capture fails
   1004              * @throws Throwable                If the request fails and cannot be recovered
   1005              *
   1006              * @return ResponseInterface The issuer's response, whatever its status
   1007              */
   1008             private function sendAuthenticationRequest(#[SensitiveParameter] RequestContext $context): ResponseInterface
   1009             {
+  1010    61x          $request = $this->getHttpRequestFactory()->createRequest(
+  1011    61x              method: $context->getMethod()->value,
+  1012    61x              uri: $context->getUrl(),
+  1013    61x          );
   1014
+  1015    61x          foreach ($context->getHeaders() as $name => $value) {
+  1016    59x              $request = $request->withHeader($name, $value);
   1017                 }
   1018
+  1019    61x          $body = $context->getBody();
   1020
+  1021    61x          if ($body instanceof StreamInterface) {
+  1022    59x              $request = $request->withBody($body);
   1023                 }
   1024
+  1025    61x          return $this->sendPrepared(
+  1026    61x              RequestRedactor::withoutBody($request, $this->getHttpStreamFactory()),
+  1027    61x              new SensitiveParameterValue($request),
+  1028    61x              $context->isResendable(),
+  1029    61x              $context->retriesResponses(),
+  1030    61x              false,
+  1031    61x          );
   1032             }
   1033
   1034             /**
   1035              * Send a request whose real copy is hidden from traces and dumps.
   1036              *
   1037              * Every frame and closure below this point receives the redacted copy for
   1038              * telemetry, the retry strategy and exceptions, and the real request only
   1039              * wrapped in a SensitiveParameterValue, which is unwrapped solely for the
   1040              * PSR-18 client.
   1041              *
   1042              * @param RequestInterface        $safe                 The request with its credentials redacted
   1043              * @param SensitiveParameterValue $real                 The request as it is sent on the wire
   1044              * @param bool                    $resendable           Whether the request may be sent again after a transport
   1045              *                                                      error or a 408, 422, 502, 503 or 504
   1046              * @param bool                    $retryResponses       Whether the request may be sent again after a refused
   1047              *                                                      response
   1048              * @param bool                    $refreshAuthorization Whether a retry after a refused response carries a fresh
   1049              *                                                      Authorization header (true only for a request request()
   1050              *                                                      built with the authentication service's header)
   1051              *
   1052              * @throws InvalidArgumentException If message translation parameters are invalid
   1053              * @throws ReflectionException      If exception location capture fails
   1054              * @throws Throwable                If the request fails and cannot be recovered
   1055              *
   1056              * @return ResponseInterface The HTTP response
   1057              */
   1058             private function sendPrepared(
   1059                 RequestInterface $safe,
   1060                 SensitiveParameterValue $real,
   1061                 bool $resendable,
   1062                 bool $retryResponses,
   1063                 bool $refreshAuthorization,
   1064             ): ResponseInterface {
+  1065   504x          $task = function () use (
+  1066   504x              $safe,
+  1067   504x              $real,
+  1068   504x              $resendable,
+  1069   504x              $retryResponses,
+  1070   504x              $refreshAuthorization,
+  1071   504x          ): FailureInterface | SuccessInterface {
   1072                     try {
+  1073   504x                  $response = $this->executeSingleRequest(
+  1074   504x                      $safe,
+  1075   504x                      $real,
+  1076   504x                      $resendable,
+  1077   504x                      $retryResponses,
+  1078   504x                      $refreshAuthorization,
+  1079   504x                  );
   1080
+  1081   395x                  return new Success($response);
+  1082   111x              } catch (Throwable $throwable) {
+  1083   111x                  return new Failure($throwable);
   1084                     }
+  1085   504x          };
   1086
+  1087   504x          $results = $this->executeParallel([$task], 1, true);
   1088
+  1089   504x          if (! isset($results[0])) {
   1090                     $context = ['message' => 'No result returned from request execution'];
   1091
   1092                     throw new NetworkException(kind: NetworkError::Unexpected, context: $context);
   1093                 }
   1094
+  1095   504x          $result = $results[0];
   1096
+  1097   504x          if ($result instanceof FailureInterface) {
+  1098   111x              throw $result->err();
   1099                 }
   1100
   1101                 /** @var ResponseInterface */
+  1102   395x          return $result->unwrap();
   1103             }
   1104
   1105             /**
   1106              * Read the map of requests that carry the authentication service's header out of its SensitiveParameterValue.
   1107              *
   1108              * @throws LogicException If the held value is not a WeakMap
   1109              *
   1110              * @return WeakMap<object, mixed> The requests built by request() with the authentication service's
   1111              *                                Authorization header, each mapped to true
   1112              */
   1113             private function serviceAuthorized(): WeakMap
   1114             {
+  1115   476x          if ($this->serviceAuthorized->getValue() instanceof WeakMap) {
+  1116   476x              return $this->serviceAuthorized->getValue();
   1117                 }
   1118
   1119                 throw new LogicException('The requests that carry the service header must be held in a WeakMap.');
   1120             }
   1121
   1122             /**
   1123              * Send a request once, or through the retry strategy when it may be resent after a transport error.
   1124              *
   1125              * The retry strategy is given only the retries left of the request's budget, as
   1126              * `max_retries` in its config, and every send it makes is counted against that
   1127              * budget. Each send the retry strategy makes after the first is a retry after a
   1128              * transport error, and is reported to telemetry before it is sent, with the time
   1129              * since the failed send ended and what that send threw. Anything telemetry throws
   1130              * while it records the retry is dropped.
   1131              *
   1132              * @param RequestInterface        $safe       The request with its credentials redacted, given to telemetry
   1133              *                                            and the retry strategy
   1134              * @param SensitiveParameterValue $real       The request as it is sent on the wire
   1135              * @param bool                    $resendable Whether the retry strategy may send the request again
   1136              * @param int                     $sends      The number of times the request has been sent so far, raised by
   1137              *                                            one for each send made here
   1138              *
   1139              * @throws Throwable If the request fails and the retry strategy does not recover it
   1140              *
   1141              * @return ResponseInterface The HTTP response, whatever its status
   1142              */
   1143             private function transmit(
   1144                 RequestInterface $safe,
   1145                 SensitiveParameterValue $real,
   1146                 bool $resendable,
   1147                 int &$sends,
   1148             ): ResponseInterface {
+  1149   504x          $retriesLeft = $this->maxRetries - $sends;
   1150
+  1151   504x          if (0 >= $retriesLeft || ! $resendable) {
+  1152   389x              ++$sends;
   1153
+  1154   389x              return $this->executeRequest($safe, $real);
   1155                 }
   1156
+  1157   135x          $calls = 0;
+  1158   135x          $endedAt = 0;
+  1159   135x          $failure = null;
   1160
+  1161   135x          return $this->retryStrategy->execute(
+  1162   135x              function () use ($safe, $real, &$sends, &$calls, &$endedAt, &$failure): ResponseInterface {
+  1163   135x                  if (0 < $calls) {
+  1164    11x                      $this->recordRetry(
+  1165    11x                          $safe,
+  1166    11x                          $sends + 1,
+  1167    11x                          static fn (): int => (int) ((hrtime(true) - $endedAt) / 1_000_000),
+  1168    11x                          $failure,
+  1169    11x                      );
   1170                         }
   1171
+  1172   135x                  ++$calls;
+  1173   135x                  ++$sends;
   1174
   1175                         try {
+  1176   135x                      return $this->executeRequest($safe, $real);
+  1177    77x                  } catch (Throwable $throwable) {
+  1178    77x                      $failure = $throwable;
   1179
+  1180    77x                      throw $throwable;
   1181                         } finally {
+  1182   135x                      $endedAt = hrtime(true);
   1183                         }
+  1184   135x              },
+  1185   135x              ['request' => $safe, 'max_retries' => $retriesLeft],
+  1186   135x          );
   1187             }
   1188
   1189             /**
   1190              * Whether waiting the given total before the next response retry would pass the limit on waiting.
   1191              *
   1192              * With no limit nothing is too long. A limit of 0 makes every response retry too long, even one
   1193              * that would not wait at all.
   1194              *
   1195              * @param  int  $waited The milliseconds this request will have waited in all once the next wait ends
   1196              * @return bool True when the refused response should be returned instead of waiting and resending
   1197              */
   1198             private function waitsTooLong(int $waited): bool
   1199             {
+  1200    54x          return null !== $this->maxRetryAfterWaitMs
+  1201    54x              && (0.0 === $this->maxRetryAfterWaitMs || $this->maxRetryAfterWaitMs < $waited);
   1202             }
   1203
   1204             /**
   1205              * Give a request the Authorization header the authentication service gives now.
   1206              *
   1207              * A token can expire while a refused request waits to be sent again, so the
   1208              * header is asked for again, which refreshes the token when it is due. Without
   1209              * an authentication service, or when it gives no header, the request is kept
   1210              * as it is, with the header it was built with.
   1211              *
   1212              * @param SensitiveParameterValue $real The request as it is sent on the wire
   1213              *
   1214              * @throws AuthenticationException  If no usable header can be produced, or the PSR-7 library rejects it
   1215              * @throws ClientThrowable          If a PSR-17 factory is not available
   1216              * @throws InvalidArgumentException If message translation parameters are invalid
   1217              * @throws ReflectionException      If exception location capture fails
   1218              * @throws Throwable                If the token request fails
   1219              *
   1220              * @return SensitiveParameterValue The request to send next, held like the one given
   1221              */
   1222             private function withCurrentAuthorization(SensitiveParameterValue $real): SensitiveParameterValue
   1223             {
+  1224     1x          if (! $this->authenticationService instanceof AuthenticationServiceInterface) {
   1225                     return $real;
   1226                 }
   1227
+  1228     1x          $header = $this->authenticationService->getAuthorizationHeader(
+  1229     1x              $this->getHttpStreamFactory(),
+  1230     1x              $this->sendAuthenticationRequest(...),
+  1231     1x          );
   1232
+  1233     1x          if (null === $header) {
   1234                     return $real;
   1235                 }
   1236
+  1237     1x          return new SensitiveParameterValue(self::withAuthorization(HeldValue::request($real), $header));
   1238             }
   1239         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

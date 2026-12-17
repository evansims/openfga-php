[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestManager.php`

# `src/Network/RequestManager.php`

**100.0%** of lines covered: 295 of 295.

[View on GitHub](https://github.com/evansims/openfga-php/blob/36b41588429b6af8d07943855eab7631f2f965bc/src/Network/RequestManager.php) at `36b4158`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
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
      7         use const JSON_THROW_ON_ERROR;
      8
      9         use InvalidArgumentException;
     10         use JsonException;
     11         use LogicException;
     12         use OpenFGA\{Client, Messages};
     13         use OpenFGA\Exceptions\{
     14             AuthenticationError,
     15             AuthenticationException,
     16             ConfigurationError,
     17             ConfigurationException,
     18             NetworkError,
     19             NetworkException,
     20         };
     21         use OpenFGA\Exceptions\ClientThrowable;
     22         use OpenFGA\Observability\TelemetryInterface;
     23         use OpenFGA\Requests\RequestInterface as ClientRequestInterface;
     24         use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
     25         use OpenFGA\Services\AuthenticationServiceInterface;
     26         use OpenFGA\Translation\Translator;
     27         use Override;
     28         use Psr\Http\Client\ClientInterface;
     29         use Psr\Http\Message\{RequestFactoryInterface, RequestInterface, ResponseFactoryInterface, ResponseInterface, StreamFactoryInterface, StreamInterface};
     30         use PsrDiscovery\Discover;
     31         use ReflectionException;
     32         use SensitiveParameter;
     33         use SensitiveParameterValue;
     34         use Throwable;
     35         use WeakMap;
     36
     37         use function count;
     38         use function hrtime;
     39         use function in_array;
     40         use function is_array;
     41         use function is_nan;
     42         use function is_string;
     43         use function sprintf;
     44         use function strcasecmp;
     45
     46         /**
     47          * Concrete implementation of HTTP request management for OpenFGA API communication.
     48          *
     49          * This class provides the core HTTP communication layer for the OpenFGA SDK,
     50          * handling all aspects of request construction, execution, and response processing.
     51          * It integrates with PSR-7 HTTP message interfaces and PSR-18 HTTP clients to
     52          * provide a flexible, testable HTTP transport layer.
     53          *
     54          * The RequestManager manages:
     55          * - PSR-17 factory auto-discovery and configuration
     56          * - HTTP client configuration and request execution
     57          * - Authentication header management
     58          * - Request URL construction and routing
     59          * - Error response parsing and exception handling
     60          * - User-Agent header management for SDK identification
     61          *
     62          * The implementation uses lazy initialization for PSR components, automatically
     63          * discovering suitable implementations when not explicitly provided. This ensures
     64          * compatibility with a wide range of HTTP libraries while maintaining optimal
     65          * performance.
     66          *
     67          * @see RequestManagerInterface Request manager interface
     68          * @see ClientInterface PSR-18 HTTP client
     69          */
     70         final class RequestManager implements RequestManagerInterface
     71         {
     72             /**
     73              * The statuses that send a resendable request again, beside the 429 that sends any request again.
     74              */
     75             private const array RESENDABLE_RETRY_STATUSES = [408, 422, 502, 503, 504];
     76
     77             /**
     78              * The static Authorization header value, held so that only the request it is sent with reveals it, or null.
     79              */
     80             private readonly ?SensitiveParameterValue $authorizationHeader;
     81
     82             /**
     83              * Concurrent executor for parallel task execution.
     84              */
     85             private readonly ConcurrentExecutorInterface $concurrentExecutor;
     86
     87             /**
     88              * The most milliseconds one request may wait in all before resending refused responses, or null for no limit.
     89              */
     90             private readonly ?float $maxRetryAfterWaitMs;
     91
     92             /**
     93              * A WeakMap of the PSR-7 requests built by request() that may be sent again after a transport error.
     94              *
     95              * Each request carries its real headers, Authorization included, so the map is held where dumps cannot read it.
     96              */
     97             private readonly SensitiveParameterValue $resendable;
     98
     99             /**
    100              * A WeakMap of the PSR-7 requests built by request() whose refused responses are returned without a retry.
    101              *
    102              * It is held like the resendable requests, for the same reason.
    103              */
    104             private readonly SensitiveParameterValue $responsesNotRetried;
    105
    106             /**
    107              * Retry strategy for handling failures.
    108              */
    109             private readonly RetryStrategyInterface $retryStrategy;
    110
    111             /**
    112              * A WeakMap of the PSR-7 requests built by request() with the authentication service's Authorization header.
    113              *
    114              * Only these are given a fresh header when sent again, so the SDK's token never goes on a request
    115              * it did not build. It is held like the resendable requests, for the same reason.
    116              */
    117             private readonly SensitiveParameterValue $serviceAuthorized;
    118
    119             /**
    120              * The PSR-18 client, given or discovered on first use, held so that only the wrapper receives it, or null.
    121              */
    122             private ?SensitiveParameterValue $httpClient;
    123
    124             /**
    125              * HTTP client wrapper for making requests, given or built on first use, held like the PSR-18 client, or null.
    126              */
    127             private ?SensitiveParameterValue $httpClientWrapper;
    128
    129             /**
    130              * Create a new RequestManager for OpenFGA API communication.
    131              *
    132              * Constructs a request manager with the specified configuration for communicating
    133              * with the OpenFGA API. PSR components can be explicitly provided for testing
    134              * or specific HTTP client requirements, or left null for automatic discovery.
    135              *
    136              * @param string                              $url                   The base URL for the OpenFGA API endpoint
    137              * @param int                                 $maxRetries            Maximum number of retry attempts for failed requests
    138              * @param string|null                         $authorizationHeader   Optional Authorization header value for API authentication (deprecated - use authenticationService)
    139              * @param ClientInterface|null                $httpClient            Optional PSR-18 HTTP client, auto-discovered if not provided
    140              * @param ResponseFactoryInterface|null       $httpResponseFactory   Optional PSR-17 response factory, auto-discovered if not provided
    141              * @param StreamFactoryInterface|null         $httpStreamFactory     Optional PSR-17 stream factory, auto-discovered if not provided
    142              * @param RequestFactoryInterface|null        $httpRequestFactory    Optional PSR-17 request factory, auto-discovered if not provided
    143              * @param ?TelemetryInterface                 $telemetry
    144              * @param HttpClientInterface|null            $httpClientWrapper     Optional HTTP client wrapper
    145              * @param RetryStrategyInterface|null         $retryStrategy         Optional retry strategy
    146              * @param ConcurrentExecutorInterface|null    $concurrentExecutor    Optional concurrent executor
    147              * @param AuthenticationServiceInterface|null $authenticationService Optional authentication service for dynamic header resolution
    148              * @param float|null                          $maxRetryAfterWait     The most seconds one request may wait in all before resending refused responses (for example 2.0); null for no limit, and a negative or NaN value is treated as 0, which turns response retries off
    149              */
    150             public function __construct(
    151                 private readonly string $url,
    152                 private readonly int $maxRetries,
    153                 #[SensitiveParameter]
    154                 ?string $authorizationHeader = null,
    155                 #[SensitiveParameter]
    156                 ?ClientInterface $httpClient = null,
    157                 private ?ResponseFactoryInterface $httpResponseFactory = null,
    158                 private ?StreamFactoryInterface $httpStreamFactory = null,
    159                 private ?RequestFactoryInterface $httpRequestFactory = null,
    160                 private readonly ?TelemetryInterface $telemetry = null,
    161                 #[SensitiveParameter]
    162                 ?HttpClientInterface $httpClientWrapper = null,
    163                 ?RetryStrategyInterface $retryStrategy = null,
    164                 ?ConcurrentExecutorInterface $concurrentExecutor = null,
    165                 private readonly ?AuthenticationServiceInterface $authenticationService = null,
    166                 ?float $maxRetryAfterWait = null,
    167             ) {
+   168   655x          $this->authorizationHeader = null === $authorizationHeader
+   169   597x              ? null
+   170    59x              : new SensitiveParameterValue($authorizationHeader);
+   171   655x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
+   172   655x          $this->httpClientWrapper = null === $httpClientWrapper ? null : new SensitiveParameterValue($httpClientWrapper);
+   173   655x          $this->retryStrategy = $retryStrategy ?? new ExponentialBackoffRetryStrategy($this->maxRetries);
+   174   655x          $this->concurrentExecutor = $concurrentExecutor ?? new FiberConcurrentExecutor;
+   175   655x          $this->resendable = new SensitiveParameterValue(new WeakMap);
+   176   655x          $this->responsesNotRetried = new SensitiveParameterValue(new WeakMap);
+   177   655x          $this->serviceAuthorized = new SensitiveParameterValue(new WeakMap);
+   178   655x          $this->maxRetryAfterWaitMs = match (true) {
+   179   655x              null === $maxRetryAfterWait => null,
+   180    12x              is_nan($maxRetryAfterWait), 0.0 > $maxRetryAfterWait => 0.0,
+   181    10x              default => $maxRetryAfterWait * 1000.0,
+   182   655x          };
    183             }
    184
    185             /**
    186              * Describe the request manager for var_dump() and print_r() without revealing credentials.
    187              *
    188              * Only the base URL, the retry limit and whether a static Authorization header is
    189              * configured are shown. The header value, the HTTP client and the authentication
    190              * service are left out. dump(), var_export() and an (array) cast read the properties
    191              * directly: they see a SensitiveParameterValue in place of the header value, the
    192              * PSR-18 client, its wrapper and the requests kept for resending, and the other
    193              * collaborators as they are. serialize() of a request manager throws, because a
    194              * SensitiveParameterValue cannot be serialized.
    195              *
    196              * @return array{url: string, maxRetries: int, authorizationHeader: string|null} The base URL, the retry limit,
    197              *                                                                               and '[redacted]' or null for the
    198              *                                                                               static header
    199              */
    200             public function __debugInfo(): array
    201             {
+   202    37x          return [
+   203    37x              'url' => $this->url,
+   204    37x              'maxRetries' => $this->maxRetries,
+   205    37x              'authorizationHeader' => null === $this->authorizationHeader ? null : RequestRedactor::PLACEHOLDER,
+   206    37x          ];
    207             }
    208
    209             /**
    210              * @inheritDoc
    211              *
    212              * @throws InvalidArgumentException If message translation parameters are invalid
    213              * @throws ReflectionException      If exception location capture fails
    214              */
    215             #[Override]
    216             public static function handleResponseException(
    217                 ResponseInterface $response,
    218                 ?RequestInterface $request = null,
    219             ): never {
+   220   229x          $handles = [
+   221   229x              400 => NetworkError::Invalid,
+   222   229x              401 => NetworkError::Unauthenticated,
+   223   229x              403 => NetworkError::Forbidden,
+   224   229x              404 => NetworkError::UndefinedEndpoint,
+   225   229x              409 => NetworkError::Conflict,
+   226   229x              422 => NetworkError::Timeout,
+   227   229x              500 => NetworkError::Server,
+   228   229x          ];
    229
+   230   229x          $status = $response->getStatusCode();
+   231   229x          $kind = $handles[$status] ?? NetworkError::Unexpected;
+   232   229x          $fallback = isset($handles[$status])
+   233   177x              ? 'Unknown error'
+   234    55x              : Translator::trans(Messages::NETWORK_UNEXPECTED_STATUS, ['status_code' => $status]);
    235
+   236   229x          throw $kind->exception(request: $request, response: $response, context: self::parseError($response, $fallback));
    237             }
    238
    239             /**
    240              * Execute multiple tasks concurrently using Fibers.
    241              *
    242              * This method creates and manages Fibers for concurrent execution of the
    243              * provided tasks. It respects the maximum parallelism limit and efficiently
    244              * schedules fiber execution to maximize throughput.
    245              *
    246              * @param array<callable(): (FailureInterface|SuccessInterface)> $tasks               Array of tasks to execute concurrently
    247              * @param int                                                    $maxParallelRequests Maximum concurrent requests
    248              * @param bool                                                   $stopOnFirstError    Whether to stop on first error
    249              *
    250              * @throws Throwable If task execution fails
    251              *
    252              * @return array<FailureInterface|SuccessInterface> Results from all tasks in the same order as input
    253              */
    254             public function executeParallel(array $tasks, int $maxParallelRequests, bool $stopOnFirstError): array
    255             {
+   256   520x          if ([] === $tasks) {
+   257     1x              return [];
    258                 }
    259
    260                 // If no parallelism requested or only one task, execute sequentially
+   261   519x          if (1 >= $maxParallelRequests || 1 === count($tasks) || ! $this->concurrentExecutor->supportsConcurrency()) {
+   262   511x              return $this->executeSequential($tasks, $stopOnFirstError);
    263                 }
    264
    265                 // Use the concurrent executor for parallel execution
    266                 /** @var array<int, callable(): (FailureInterface|SuccessInterface)> $tasks */
+   267    10x          $results = $this->concurrentExecutor->executeParallel($tasks, $maxParallelRequests, $stopOnFirstError);
    268
    269                 // Convert any Throwables to Failure results
+   270    10x          return array_map(static function ($result): FailureInterface | SuccessInterface {
+   271    10x              if ($result instanceof Throwable) {
    272                         return new Failure($result);
    273                     }
    274
+   275    10x              return $result;
+   276    10x          }, $results);
    277             }
    278
    279             /**
    280              * @inheritDoc
    281              *
    282              * @throws InvalidArgumentException If message translation parameters are invalid
    283              * @throws LogicException           If the held HTTP client is not a PSR-18 client
    284              * @throws ReflectionException      If exception location capture fails
    285              */
    286             #[Override]
    287             public function getHttpClient(): ClientInterface
    288             {
+   289   546x          $httpClient = $this->httpClient();
    290
+   291   546x          if (! $httpClient instanceof ClientInterface) {
+   292    46x              $httpClient = Discover::httpClient();
    293
+   294    46x              if (null === $httpClient) {
+   295     5x                  throw ConfigurationError::HttpClientMissing->exception();
    296                     }
    297
+   298    41x              $this->httpClient = new SensitiveParameterValue($httpClient);
    299                 }
    300
+   301   541x          return $httpClient;
    302             }
    303
    304             /**
    305              * @inheritDoc
    306              *
    307              * @throws InvalidArgumentException If message translation parameters are invalid
    308              * @throws ReflectionException      If exception location capture fails
    309              */
    310             #[Override]
    311             public function getHttpRequestFactory(): RequestFactoryInterface
    312             {
+   313   546x          if (! $this->httpRequestFactory instanceof RequestFactoryInterface) {
+   314    44x              $httpRequestFactory = Discover::httpRequestFactory();
    315
+   316    44x              if (null === $httpRequestFactory) {
    317                         throw ConfigurationError::HttpRequestFactoryMissing->exception();
    318                     }
    319
+   320    44x              $this->httpRequestFactory = $httpRequestFactory;
    321                 }
    322
+   323   546x          return $this->httpRequestFactory;
    324             }
    325
    326             /**
    327              * @inheritDoc
    328              *
    329              * @throws InvalidArgumentException If message translation parameters are invalid
    330              * @throws ReflectionException      If exception location capture fails
    331              */
    332             #[Override]
    333             public function getHttpResponseFactory(): ResponseFactoryInterface
    334             {
+   335     1x          if (! $this->httpResponseFactory instanceof ResponseFactoryInterface) {
    336                     $httpResponseFactory = Discover::httpResponseFactory();
    337
    338                     if (null === $httpResponseFactory) {
    339                         throw ConfigurationError::HttpResponseFactoryMissing->exception();
    340                     }
    341
    342                     $this->httpResponseFactory = $httpResponseFactory;
    343                 }
    344
+   345     1x          return $this->httpResponseFactory;
    346             }
    347
    348             /**
    349              * @inheritDoc
    350              *
    351              * @throws InvalidArgumentException If message translation parameters are invalid
    352              * @throws ReflectionException      If exception location capture fails
    353              */
    354             #[Override]
    355             public function getHttpStreamFactory(): StreamFactoryInterface
    356             {
+   357   573x          if (! $this->httpStreamFactory instanceof StreamFactoryInterface) {
+   358    44x              $httpStreamFactory = Discover::httpStreamFactory();
    359
+   360    44x              if (null === $httpStreamFactory) {
    361                         throw ConfigurationError::HttpStreamFactoryMissing->exception();
    362                     }
    363
+   364    44x              $this->httpStreamFactory = $httpStreamFactory;
    365                 }
    366
+   367   573x          return $this->httpStreamFactory;
    368             }
    369
    370             /**
    371              * @inheritDoc
    372              *
    373              * @throws AuthenticationException  If the PSR-7 library rejects the Authorization header value: the SDK's, or
    374              *                                  the request context's own when the SDK has none
    375              * @throws InvalidArgumentException If message translation parameters are invalid
    376              * @throws ReflectionException      If exception location capture fails
    377              * @throws Throwable                If authentication header retrieval fails
    378              */
    379             #[Override]
    380             public function request(ClientRequestInterface $request): RequestInterface
    381             {
+   382   572x          $context = $request->getRequest($this->getHttpStreamFactory());
    383
+   384   572x          $method = $context->getMethod();
+   385   572x          $uri = $context->getUrl();
+   386   572x          $headers = $context->getHeaders();
+   387   572x          $body = $context->getBody();
    388
+   389   572x          if ($context->useApiUrl()) {
+   390   571x              $uri = $this->url . '/' . trim($uri, '/');
    391                 }
    392
+   393   572x          $headers['User-Agent'] = sprintf('openfga-sdk php/%s', Client::VERSION);
+   394   572x          $headers['Content-Type'] ??= 'application/json';
    395
    396                 // Try to get authorization header from authentication service first, then fall back to static header
+   397   572x          $authHeader = null;
    398
+   399   572x          if ($this->authenticationService instanceof AuthenticationServiceInterface) {
+   400   465x              $authHeader = $this->authenticationService->getAuthorizationHeader(
+   401   465x                  $this->getHttpStreamFactory(),
+   402   465x                  $this->sendAuthenticationRequest(...),
+   403   465x              );
    404                 }
    405
+   406   513x          $fromService = null !== $authHeader;
+   407   513x          $authHeader ??= $this->authorizationHeader();
    408
+   409   513x          $built = $this->getHttpRequestFactory()->createRequest(
+   410   513x              method: $method->value,
+   411   513x              uri: $uri,
+   412   513x          );
    413
+   414   513x          foreach ($headers as $name => $value) {
+   415   513x              if (0 === strcasecmp($name, 'Authorization')) {
+   416     6x                  $authHeader ??= $value;
    417
+   418     6x                  continue;
    419                     }
    420
+   421   513x              $built = $built->withHeader($name, $value);
    422                 }
    423
+   424   513x          if (null !== $authHeader) {
+   425   124x              $built = self::withAuthorization($built, $authHeader);
    426                 }
    427
+   428   508x          if ($body instanceof StreamInterface) {
+   429   248x              $built = $built->withBody($body);
    430                 }
    431
+   432   508x          if ($context->isResendable()) {
+   433   375x              $resendable = $this->resendable();
+   434   375x              $resendable[$built] = true;
    435                 }
    436
+   437   508x          if (! $context->retriesResponses()) {
+   438    80x              $responsesNotRetried = $this->responsesNotRetried();
+   439    80x              $responsesNotRetried[$built] = true;
    440                 }
    441
+   442   508x          if ($fromService) {
+   443    84x              $serviceAuthorized = $this->serviceAuthorized();
+   444    84x              $serviceAuthorized[$built] = true;
    445                 }
    446
+   447   508x          return $built;
    448             }
    449
    450             /**
    451              * @inheritDoc
    452              *
    453              * @throws ConfigurationException   If no PSR-18 HTTP client was given and none can be discovered
    454              * @throws InvalidArgumentException If message translation parameters are invalid
    455              * @throws ReflectionException      If exception location capture fails
    456              * @throws Throwable                If the request fails and cannot be recovered
    457              */
    458             #[Override]
    459             public function send(#[SensitiveParameter] RequestInterface $request): ResponseInterface
    460             {
+   461   477x          return $this->sendPrepared(
+   462   477x              RequestRedactor::request($request),
+   463   477x              new SensitiveParameterValue($request),
+   464   477x              $this->resendable()->offsetExists($request),
+   465   477x              ! $this->responsesNotRetried()->offsetExists($request),
+   466   477x              $this->serviceAuthorized()->offsetExists($request),
+   467   477x          );
    468             }
    469
    470             /**
    471              * Send requests built by request() at once, each exactly once.
    472              *
    473              * Use it to send a group of independent requests, such as the chunks of a
    474              * non-transactional write, concurrently through an HTTPlug async client. Check
    475              * sendsConcurrently() first. A telemetry span is opened for every request, with
    476              * its redacted copy, before any is sent, and each is closed with its result once
    477              * all of them have settled. Nothing is retried, neither after a transport failure
    478              * nor after a refused response such as a 429: each response comes back as it
    479              * arrived, whatever its status, for the caller to judge. Whatever the HTTP client
    480              * throws for a request becomes the same Request failure send() builds, carrying
    481              * the redacted request, the class name and cut message of what was thrown, and
    482              * never the throwable itself. A telemetry provider that throws fails only that
    483              * request in the same way; if it throws while opening a span, that request is
    484              * not sent.
    485              *
    486              * @internal Only HttpService calls this, to send the chunks of a write concurrently
    487              *
    488              * @param list<RequestInterface> $requests The requests to send, each as request() built it
    489              *
    490              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    491              * @throws InvalidArgumentException If message translation parameters are invalid
    492              * @throws LogicException           If the HTTP client cannot send asynchronously; check sendsConcurrently() first
    493              * @throws ReflectionException      If exception location capture fails
    494              *
    495              * @return list<NetworkException|ResponseInterface> Each request's response, or its Request failure, in request order
    496              */
    497             public function sendAll(#[SensitiveParameter] array $requests): array
    498             {
+   499    29x          $wrapper = $this->asyncWrapper();
    500
+   501    29x          if (! $wrapper instanceof PsrHttpClient) {
+   502     1x              throw new LogicException("sendAll() needs an HTTP client that implements HTTPlug's HttpAsyncClient; check sendsConcurrently() first.");
    503                 }
    504
+   505    28x          $results = [];
+   506    28x          $opened = [];
+   507    28x          $sending = [];
    508
+   509    28x          foreach ($requests as $index => $request) {
+   510    26x              $safe = RequestRedactor::request($request);
    511
    512                     try {
+   513    26x                  $opened[] = [$index, $safe, $this->telemetry?->startHttpRequest($safe)];
+   514    26x                  $sending[] = $request;
+   515     1x              } catch (Throwable $throwable) {
+   516     1x                  $results[$index] = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    517                     }
    518                 }
    519
+   520    28x          foreach ($wrapper->sendAll($sending) as $position => $outcome) {
+   521    26x              [$index, $safe, $span] = $opened[$position];
+   522    26x              $results[$index] = $this->closeSpan($safe, $span, $outcome);
    523                 }
    524
+   525    28x          ksort($results);
    526
+   527    28x          return array_values($results);
    528             }
    529
    530             /**
    531              * Tell whether sendAll() can send requests concurrently.
    532              *
    533              * True when the HTTP client wrapper is the SDK's own PsrHttpClient and the PSR-18
    534              * client it holds also implements HTTPlug's HttpAsyncClient. A custom wrapper never
    535              * sends concurrently.
    536              *
    537              * @internal Only HttpService calls this, to choose between send() and sendAll()
    538              *
    539              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    540              * @throws InvalidArgumentException If message translation parameters are invalid
    541              * @throws LogicException           If a held HTTP client or wrapper has the wrong type
    542              * @throws ReflectionException      If exception location capture fails
    543              *
    544              * @return bool True when sendAll() may be called
    545              */
    546             public function sendsConcurrently(): bool
    547             {
+   548    28x          return $this->asyncWrapper() instanceof PsrHttpClient;
    549             }
    550
    551             /**
    552              * Tell whether a response refuses a request that may be sent again.
    553              *
    554              * @param  ResponseInterface $response   The response to the request (for example a 429)
    555              * @param  bool              $resendable Whether the request is safe to repeat
    556              * @return bool              True for a 429, or for a 408, 422, 502, 503 or 504 to a resendable request
    557              */
    558             private static function isRefused(ResponseInterface $response, bool $resendable): bool
    559             {
+   560    86x          $status = $response->getStatusCode();
    561
+   562    86x          return 429 === $status || ($resendable && in_array($status, self::RESENDABLE_RETRY_STATUSES, true));
    563             }
    564
    565             /**
    566              * Read the server's error message and error code from an HTTP error response.
    567              *
    568              * OpenFGA answers an error with a JSON object such as
    569              * {"code":"validation_error","message":"invalid relation: nope"}. The message goes under
    570              * `error` and the code under `code`, each only when it is a string. A body that is a
    571              * JSON string gives that string, and any other body gives itself as it is under `error`,
    572              * with no `code`. An empty body gives the fallback. Text longer than 8 KiB is cut to 8 KiB.
    573              *
    574              * @param  ResponseInterface                   $response The HTTP error response to read
    575              * @param  string                              $fallback The text for an empty body (for example 'Unknown error')
    576              * @return array{error: string, code?: string} The server's message under error, and its code under code
    577              */
    578             private static function parseError(ResponseInterface $response, string $fallback): array
    579             {
+   580   229x          $body = trim((string) $response->getBody());
    581
+   582   229x          if ('' === $body) {
+   583    13x              return ['error' => $fallback];
    584                 }
    585
    586                 try {
    587                     /** @var mixed $decoded */
+   588   216x              $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
+   589     5x          } catch (JsonException) {
+   590     5x              return ['error' => ErrorText::cut($body)];
    591                 }
    592
+   593   211x          if (is_string($decoded)) {
+   594     3x              return ['error' => ErrorText::cut($decoded)];
    595                 }
    596
+   597   208x          if (! is_array($decoded)) {
+   598     2x              return ['error' => ErrorText::cut($body)];
    599                 }
    600
+   601   206x          $message = isset($decoded['message']) && is_string($decoded['message']) ? $decoded['message'] : $body;
+   602   206x          $error = ['error' => ErrorText::cut($message)];
    603
+   604   206x          if (isset($decoded['code']) && is_string($decoded['code'])) {
+   605   171x              $error['code'] = ErrorText::cut($decoded['code']);
    606                 }
    607
+   608   206x          return $error;
    609             }
    610
    611             /**
    612              * Put an Authorization header on a request.
    613              *
    614              * @param RequestInterface $request The request to carry the header
    615              * @param string           $header  The header value (for example 'Bearer abc')
    616              *
    617              * @throws AuthenticationException  If the PSR-7 library rejects the value, such as a token with a line break
    618              * @throws InvalidArgumentException If message translation parameters are invalid
    619              * @throws ReflectionException      If exception location capture fails
    620              *
    621              * @return RequestInterface The request with the header set
    622              */
    623             private static function withAuthorization(
    624                 #[SensitiveParameter]
    625                 RequestInterface $request,
    626                 #[SensitiveParameter]
    627                 string $header,
    628             ): RequestInterface {
    629                 try {
+   630   124x              return $request->withHeader('Authorization', $header);
+   631     5x          } catch (Throwable $thrown) {
+   632     5x              throw AuthenticationError::TokenInvalid->exception(context: ['exception' => $thrown::class]);
    633                 }
    634             }
    635
    636             /**
    637              * Read the HTTP client wrapper when it can send concurrently.
    638              *
    639              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    640              * @throws InvalidArgumentException If message translation parameters are invalid
    641              * @throws LogicException           If a held HTTP client or wrapper has the wrong type
    642              * @throws ReflectionException      If exception location capture fails
    643              *
    644              * @return PsrHttpClient|null The wrapper when it is a PsrHttpClient that sends concurrently, or null
    645              */
    646             private function asyncWrapper(): ?PsrHttpClient
    647             {
+   648    36x          $wrapper = $this->getHttpClientWrapper();
    649
+   650    35x          return $wrapper instanceof PsrHttpClient && $wrapper->sendsConcurrently() ? $wrapper : null;
    651             }
    652
    653             /**
    654              * Read the static Authorization header value out of its SensitiveParameterValue.
    655              *
    656              * @throws LogicException If the held value is not a string
    657              *
    658              * @return string|null The header value given to the constructor (for example 'Bearer abc'), or null for none
    659              */
    660             private function authorizationHeader(): ?string
    661             {
+   662   427x          return null === $this->authorizationHeader ? null : HeldValue::string($this->authorizationHeader);
    663             }
    664
    665             /**
    666              * Close a request's telemetry span with what came back for it, and turn a throw into a Request failure.
    667              *
    668              * @param RequestInterface            $safe    The request with its credentials redacted
    669              * @param object|null                 $span    The span startHttpRequest() opened for the request
    670              * @param ResponseInterface|Throwable $outcome The response, or what the HTTP client threw for the request, which
    671              *                                             may hold the real request
    672              *
    673              * @throws InvalidArgumentException If message translation parameters are invalid
    674              * @throws ReflectionException      If exception location capture fails
    675              *
    676              * @return NetworkException|ResponseInterface The response, or the Request failure the span was closed with
    677              */
    678             private function closeSpan(
    679                 RequestInterface $safe,
    680                 ?object $span,
    681                 #[SensitiveParameter]
    682                 ResponseInterface | Throwable $outcome,
    683             ): NetworkException | ResponseInterface {
+   684    26x          if ($outcome instanceof Throwable) {
+   685     5x              $outcome = $this->requestFailure($safe, $outcome::class, $outcome->getMessage());
    686                 }
    687
    688                 try {
+   689    26x              $this->telemetry?->endHttpRequest(
+   690    26x                  $span,
+   691    26x                  $outcome instanceof ResponseInterface ? $outcome : null,
+   692    26x                  $outcome instanceof NetworkException ? $outcome : null,
+   693    26x              );
+   694     1x          } catch (Throwable $throwable) {
+   695     1x              return $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    696                 }
    697
+   698    26x          return $outcome;
    699             }
    700
    701             /**
    702              * Execute a single HTTP request without retry logic.
    703              *
    704              * Performs the actual HTTP request using the configured PSR-18 client. This
    705              * method is called once without a retry strategy, or by the retry strategy for
    706              * each attempt. Whatever the HTTP client throws may hold the real request, in a
    707              * property or in its trace, so every throwable is replaced by a Request failure
    708              * carrying the redacted copy, the original class name and its cut message before
    709              * telemetry or the retry strategy sees it.
    710              *
    711              * @param RequestInterface        $safe The request with its credentials redacted, given to telemetry
    712              * @param SensitiveParameterValue $real The request as it is sent on the wire
    713              *
    714              * @throws InvalidArgumentException If message translation parameters are invalid
    715              * @throws NetworkException         When the HTTP client throws anything at all
    716              * @throws ReflectionException      If exception location capture fails
    717              *
    718              * @return ResponseInterface The HTTP response
    719              */
    720             private function executeRequest(RequestInterface $safe, SensitiveParameterValue $real): ResponseInterface
    721             {
+   722   507x          $span = $this->telemetry?->startHttpRequest($safe);
    723
    724                 try {
+   725   507x              $response = $this->getHttpClientWrapper()->send(HeldValue::request($real));
+   726   399x              $this->telemetry?->endHttpRequest($span, $response);
    727
+   728   399x              return $response;
+   729   118x          } catch (Throwable $throwable) {
+   730   118x              $failure = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    731
+   732   118x              $this->telemetry?->endHttpRequest($span, null, $failure);
    733
+   734   118x              throw $failure;
    735                 }
    736             }
    737
    738             /**
    739              * Execute tasks sequentially without Fibers.
    740              *
    741              * @param  array<callable(): (FailureInterface|SuccessInterface)> $tasks            Array of tasks to execute
    742              * @param  bool                                                   $stopOnFirstError Whether to stop on first error
    743              * @return array<FailureInterface|SuccessInterface>
    744              */
    745             private function executeSequential(array $tasks, bool $stopOnFirstError): array
    746             {
+   747   511x          $results = [];
    748
+   749   511x          foreach ($tasks as $task) {
    750                     try {
+   751   511x                  $result = $task();
+   752   511x                  $results[] = $result;
    753
    754                         // Stop if we encounter an error and stopOnFirstError is enabled
+   755   511x                  if ($stopOnFirstError && $result instanceof FailureInterface) {
+   756   511x                      break;
    757                         }
    758                     } catch (Throwable $throwable) {
    759                         $results[] = new Failure($throwable);
    760
    761                         if ($stopOnFirstError) {
    762                             break;
    763                         }
    764                     }
    765                 }
    766
+   767   511x          return $results;
    768             }
    769
    770             /**
    771              * Execute a single HTTP request with retry logic.
    772              *
    773              * Handles the execution of a single HTTP request, applying retry logic
    774              * based on the configured maxRetries setting. A request that is not
    775              * resendable is attempted once after a transport error and never reaches
    776              * the retry strategy's execute(), because the server may already have
    777              * applied it. This method provides a unified execution path for both
    778              * single and concurrent requests.
    779              *
    780              * A response the server refused is answered by sending the request again: a
    781              * 429 for any request that retries responses, and a 408, 422, 502, 503 or 504
    782              * for one that is also resendable. Before each retry the refused response's body
    783              * is closed without being read, and the wait is what its `Retry-After` header
    784              * asks, or else the retry strategy's getRetryDelay() for the number of sends so
    785              * far, never more than 30 seconds. Each retry after a refused response is reported
    786              * to telemetry with that wait before the wait begins, and anything telemetry throws
    787              * while it records the retry is dropped. Transport retries and response retries share
    788              * one budget, so the request is sent at most maxRetries + 1 times in all. The
    789              * last response is returned as it arrived. Since the waits can outlast a token,
    790              * a request that request() built with the authentication service's Authorization
    791              * header carries the header the service gives at that moment when it is sent
    792              * again after a refused response. Any other request is sent again as it is.
    793              *
    794              * When a limit on waiting is set, the refused response is returned instead of
    795              * waiting once the next wait would take this request's total wait past it. A
    796              * limit of 0 returns the first refused response. Transport retries are not
    797              * counted against the limit.
    798              *
    799              * A NetworkException, including one a retry strategy throws, and an
    800              * AuthenticationException from fetching that header, are rethrown as they are;
    801              * anything else the retry strategy, or telemetry while it records an HTTP span,
    802              * throws becomes a Request failure that names its class and cut message but does
    803              * not chain it.
    804              *
    805              * @param RequestInterface        $safe                 The request with its credentials redacted, given to
    806              *                                                      telemetry, the retry strategy and exceptions
    807              * @param SensitiveParameterValue $real                 The request as it is sent on the wire
    808              * @param bool                    $resendable           Whether the request may be sent again after a transport
    809              *                                                      error or a 408, 422, 502, 503 or 504
    810              * @param bool                    $retryResponses       Whether the request may be sent again after a refused
    811              *                                                      response
    812              * @param bool                    $refreshAuthorization Whether a retry after a refused response carries a fresh
    813              *                                                      Authorization header (true only for a request request()
    814              *                                                      built with the authentication service's header)
    815              *
    816              * @throws ClientThrowable
    817              * @throws InvalidArgumentException
    818              * @throws NetworkException         If the request fails after all retries
    819              * @throws ReflectionException
    820              *
    821              * @return ResponseInterface The HTTP response
    822              */
    823             private function executeSingleRequest(
    824                 RequestInterface $safe,
    825                 SensitiveParameterValue $real,
    826                 bool $resendable,
    827                 bool $retryResponses,
    828                 bool $refreshAuthorization,
    829             ): ResponseInterface {
+   830   507x          $sends = 0;
+   831   507x          $waited = 0;
    832
    833                 try {
+   834   507x              while (true) {
+   835   507x                  $response = $this->transmit($safe, $real, $resendable, $sends);
    836
+   837   399x                  if ($sends > $this->maxRetries || ! $retryResponses || ! self::isRefused($response, $resendable)) {
+   838   390x                      return $response;
    839                         }
    840
+   841    54x                  $wait = RetryAfter::milliseconds($response)
+   842    22x                      ?? RetryAfter::cap($this->retryStrategy->getRetryDelay($sends));
+   843    54x                  $waited += $wait;
    844
+   845    54x                  if ($this->waitsTooLong($waited)) {
+   846     9x                      return $response;
    847                         }
    848
+   849    47x                  $this->recordRetry($safe, $sends + 1, static fn (): int => $wait, null);
+   850    47x                  $response->getBody()->close();
+   851    47x                  usleep($wait * 1000);
    852
+   853    47x                  if ($refreshAuthorization) {
+   854     1x                      $real = $this->withCurrentAuthorization($real);
    855                         }
    856                     }
+   857   110x          } catch (AuthenticationException | NetworkException $exception) {
+   858   110x              throw $exception;
    859                 } catch (Throwable $throwable) {
    860                     throw $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    861                 }
    862             }
    863
    864             /**
    865              * Get the HTTP client wrapper, creating it lazily if needed.
    866              *
    867              * @throws ClientThrowable
    868              * @throws InvalidArgumentException
    869              * @throws LogicException
    870              * @throws ReflectionException
    871              *
    872              * @return HttpClientInterface The HTTP client wrapper
    873              */
    874             private function getHttpClientWrapper(): HttpClientInterface
    875             {
+   876   545x          $wrapper = $this->httpClientWrapper();
    877
+   878   545x          if (! $wrapper instanceof HttpClientInterface) {
+   879   545x              $wrapper = new PsrHttpClient($this->getHttpClient());
+   880   540x              $this->httpClientWrapper = new SensitiveParameterValue($wrapper);
    881                 }
    882
+   883   540x          return $wrapper;
    884             }
    885
    886             /**
    887              * Read the PSR-18 client out of its SensitiveParameterValue.
    888              *
    889              * @throws LogicException If the held value is not a PSR-18 client
    890              *
    891              * @return ClientInterface|null The client given to the constructor or discovered, or null before discovery
    892              */
    893             private function httpClient(): ?ClientInterface
    894             {
+   895   546x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
    896             }
    897
    898             /**
    899              * Read the HTTP client wrapper out of its SensitiveParameterValue.
    900              *
    901              * @throws LogicException If the held value is not an HttpClientInterface
    902              *
    903              * @return HttpClientInterface|null The wrapper given to the constructor or built, or null before it is built
    904              */
    905             private function httpClientWrapper(): ?HttpClientInterface
    906             {
+   907   545x          return null === $this->httpClientWrapper ? null : HeldValue::httpClient($this->httpClientWrapper);
    908             }
    909
    910             /**
    911              * Report a retry to telemetry before the request is sent again.
    912              *
    913              * The retry is recorded with the outcome 'retry'. The delay is worked out only when there
    914              * is telemetry to record it, and anything that throws while it is worked out or recorded is
    915              * dropped, so recording a retry never changes what the request returns.
    916              *
    917              * @param RequestInterface $safe      The request with its credentials redacted; its path is the endpoint
    918              *                                    (for example '/stores')
    919              * @param int              $attempt   The 1-based number of the send about to happen (the first retry is 2)
    920              * @param callable(): int  $delayMs   Gives the milliseconds waited before this send: the wait after a
    921              *                                    refused response, or the time since a failed send ended
    922              * @param ?Throwable       $exception What the failed send threw, or null after a refused response
    923              */
    924             private function recordRetry(RequestInterface $safe, int $attempt, callable $delayMs, ?Throwable $exception): void
    925             {
    926                 try {
+   927    55x              $this->telemetry?->recordRetryAttempt(
+   928    55x                  $safe->getUri()->getPath(),
+   929    55x                  $attempt,
+   930    55x                  $delayMs(),
+   931    55x                  'retry',
+   932    55x                  $exception,
+   933    55x              );
+   934     2x          } catch (Throwable) {
    935                 }
    936             }
    937
    938             /**
    939              * Build the exception for a request the HTTP client could not send.
    940              *
    941              * The exception carries the redacted request, the failure's message cut to 8 KiB and
    942              * the class name of what was thrown. It takes them as strings and never the throwable
    943              * itself, so its own trace cannot hold the HTTP client's exception, which may hold the
    944              * real request, credentials included.
    945              *
    946              * @param RequestInterface $safe    The request with its credentials redacted
    947              * @param string           $class   The class of what was thrown
    948              *                                  (for example 'GuzzleHttp\Exception\ConnectException')
    949              * @param string           $message The message of what was thrown (for example 'Connection refused')
    950              *
    951              * @throws InvalidArgumentException If message translation parameters are invalid
    952              * @throws ReflectionException      If exception location capture fails
    953              *
    954              * @return NetworkException A Request failure whose context holds `message` and `exception`
    955              */
    956             private function requestFailure(RequestInterface $safe, string $class, string $message): NetworkException
    957             {
+   958   124x          return NetworkError::Request->exception(request: $safe, context: [
+   959   124x              'message' => Translator::trans(Messages::NETWORK_ERROR, ['message' => ErrorText::cut($message)]),
+   960   124x              'exception' => $class,
+   961   124x          ]);
    962             }
    963
    964             /**
    965              * Read the map of resendable requests out of its SensitiveParameterValue.
    966              *
    967              * @throws LogicException If the held value is not a WeakMap
    968              *
    969              * @return WeakMap<object, mixed> The requests built by request() that may be sent again, each mapped to true
    970              */
    971             private function resendable(): WeakMap
    972             {
+   973   491x          if ($this->resendable->getValue() instanceof WeakMap) {
+   974   491x              return $this->resendable->getValue();
    975                 }
    976
    977                 throw new LogicException('The resendable requests must be held in a WeakMap.');
    978             }
    979
    980             /**
    981              * Read the map of requests whose refused responses are not retried out of its SensitiveParameterValue.
    982              *
    983              * @throws LogicException If the held value is not a WeakMap
    984              *
    985              * @return WeakMap<object, mixed> The requests built by request() from a context that does not retry responses,
    986              *                                each mapped to true
    987              */
    988             private function responsesNotRetried(): WeakMap
    989             {
+   990   492x          if ($this->responsesNotRetried->getValue() instanceof WeakMap) {
+   991   492x              return $this->responsesNotRetried->getValue();
    992                 }
    993
    994                 throw new LogicException('The requests whose responses are not retried must be held in a WeakMap.');
    995             }
    996
    997             /**
    998              * Send a token request built by an authentication strategy.
    999              *
   1000              * The request is built from the context exactly as given (method, URL, headers
   1001              * and body) and sent through the HTTP client, with the usual retry policy when
   1002              * the context says it may be resent. It bypasses HttpService, so it never
   1003              * reaches the request events or getLastRequest(), and it never carries the
   1004              * Authorization header. The retry strategy, telemetry and any exception
   1005              * receive a copy without its body, which holds the client secret.
   1006              *
   1007              * @param RequestContext $context The token request built by the authentication strategy
   1008              *
   1009              * @throws ClientThrowable          If a PSR-17 factory or the HTTP client is not available
   1010              * @throws InvalidArgumentException If message translation parameters are invalid
   1011              * @throws ReflectionException      If exception location capture fails
   1012              * @throws Throwable                If the request fails and cannot be recovered
   1013              *
   1014              * @return ResponseInterface The issuer's response, whatever its status
   1015              */
   1016             private function sendAuthenticationRequest(#[SensitiveParameter] RequestContext $context): ResponseInterface
   1017             {
+  1018    62x          $request = $this->getHttpRequestFactory()->createRequest(
+  1019    62x              method: $context->getMethod()->value,
+  1020    62x              uri: $context->getUrl(),
+  1021    62x          );
   1022
+  1023    62x          foreach ($context->getHeaders() as $name => $value) {
+  1024    60x              $request = $request->withHeader($name, $value);
   1025                 }
   1026
+  1027    62x          $body = $context->getBody();
   1028
+  1029    62x          if ($body instanceof StreamInterface) {
+  1030    60x              $request = $request->withBody($body);
   1031                 }
   1032
+  1033    62x          return $this->sendPrepared(
+  1034    62x              RequestRedactor::withoutBody($request, $this->getHttpStreamFactory()),
+  1035    62x              new SensitiveParameterValue($request),
+  1036    62x              $context->isResendable(),
+  1037    62x              $context->retriesResponses(),
+  1038    62x              false,
+  1039    62x          );
   1040             }
   1041
   1042             /**
   1043              * Send a request whose real copy is hidden from traces and dumps.
   1044              *
   1045              * Every frame and closure below this point receives the redacted copy for
   1046              * telemetry, the retry strategy and exceptions, and the real request only
   1047              * wrapped in a SensitiveParameterValue, which is unwrapped solely for the
   1048              * PSR-18 client.
   1049              *
   1050              * @param RequestInterface        $safe                 The request with its credentials redacted
   1051              * @param SensitiveParameterValue $real                 The request as it is sent on the wire
   1052              * @param bool                    $resendable           Whether the request may be sent again after a transport
   1053              *                                                      error or a 408, 422, 502, 503 or 504
   1054              * @param bool                    $retryResponses       Whether the request may be sent again after a refused
   1055              *                                                      response
   1056              * @param bool                    $refreshAuthorization Whether a retry after a refused response carries a fresh
   1057              *                                                      Authorization header (true only for a request request()
   1058              *                                                      built with the authentication service's header)
   1059              *
   1060              * @throws ConfigurationException   If no PSR-18 HTTP client was given and none can be discovered
   1061              * @throws InvalidArgumentException If message translation parameters are invalid
   1062              * @throws ReflectionException      If exception location capture fails
   1063              * @throws Throwable                If the request fails and cannot be recovered
   1064              *
   1065              * @return ResponseInterface The HTTP response
   1066              */
   1067             private function sendPrepared(
   1068                 RequestInterface $safe,
   1069                 SensitiveParameterValue $real,
   1070                 bool $resendable,
   1071                 bool $retryResponses,
   1072                 bool $refreshAuthorization,
   1073             ): ResponseInterface {
+  1074   511x          $this->getHttpClientWrapper();
   1075
+  1076   507x          $task = function () use (
+  1077   507x              $safe,
+  1078   507x              $real,
+  1079   507x              $resendable,
+  1080   507x              $retryResponses,
+  1081   507x              $refreshAuthorization,
+  1082   507x          ): FailureInterface | SuccessInterface {
   1083                     try {
+  1084   507x                  $response = $this->executeSingleRequest(
+  1085   507x                      $safe,
+  1086   507x                      $real,
+  1087   507x                      $resendable,
+  1088   507x                      $retryResponses,
+  1089   507x                      $refreshAuthorization,
+  1090   507x                  );
   1091
+  1092   399x                  return new Success($response);
+  1093   110x              } catch (Throwable $throwable) {
+  1094   110x                  return new Failure($throwable);
   1095                     }
+  1096   507x          };
   1097
+  1098   507x          $results = $this->executeParallel([$task], 1, true);
   1099
+  1100   507x          if (! isset($results[0])) {
   1101                     $context = ['message' => 'No result returned from request execution'];
   1102
   1103                     throw new NetworkException(kind: NetworkError::Unexpected, context: $context);
   1104                 }
   1105
+  1106   507x          $result = $results[0];
   1107
+  1108   507x          if ($result instanceof FailureInterface) {
+  1109   110x              throw $result->err();
   1110                 }
   1111
   1112                 /** @var ResponseInterface */
+  1113   399x          return $result->unwrap();
   1114             }
   1115
   1116             /**
   1117              * Read the map of requests that carry the authentication service's header out of its SensitiveParameterValue.
   1118              *
   1119              * @throws LogicException If the held value is not a WeakMap
   1120              *
   1121              * @return WeakMap<object, mixed> The requests built by request() with the authentication service's
   1122              *                                Authorization header, each mapped to true
   1123              */
   1124             private function serviceAuthorized(): WeakMap
   1125             {
+  1126   482x          if ($this->serviceAuthorized->getValue() instanceof WeakMap) {
+  1127   482x              return $this->serviceAuthorized->getValue();
   1128                 }
   1129
   1130                 throw new LogicException('The requests that carry the service header must be held in a WeakMap.');
   1131             }
   1132
   1133             /**
   1134              * Send a request once, or through the retry strategy when it may be resent after a transport error.
   1135              *
   1136              * The retry strategy is given only the retries left of the request's budget, as
   1137              * `max_retries` in its config, and every send it makes is counted against that
   1138              * budget. Each send the retry strategy makes after the first is a retry after a
   1139              * transport error, and is reported to telemetry before it is sent, with the time
   1140              * since the failed send ended and what that send threw. Anything telemetry throws
   1141              * while it records the retry is dropped.
   1142              *
   1143              * @param RequestInterface        $safe       The request with its credentials redacted, given to telemetry
   1144              *                                            and the retry strategy
   1145              * @param SensitiveParameterValue $real       The request as it is sent on the wire
   1146              * @param bool                    $resendable Whether the retry strategy may send the request again
   1147              * @param int                     $sends      The number of times the request has been sent so far, raised by
   1148              *                                            one for each send made here
   1149              *
   1150              * @throws Throwable If the request fails and the retry strategy does not recover it
   1151              *
   1152              * @return ResponseInterface The HTTP response, whatever its status
   1153              */
   1154             private function transmit(
   1155                 RequestInterface $safe,
   1156                 SensitiveParameterValue $real,
   1157                 bool $resendable,
   1158                 int &$sends,
   1159             ): ResponseInterface {
+  1160   507x          $retriesLeft = $this->maxRetries - $sends;
   1161
+  1162   507x          if (0 >= $retriesLeft || ! $resendable) {
+  1163   393x              ++$sends;
   1164
+  1165   393x              return $this->executeRequest($safe, $real);
   1166                 }
   1167
+  1168   134x          $calls = 0;
+  1169   134x          $endedAt = 0;
+  1170   134x          $failure = null;
   1171
+  1172   134x          return $this->retryStrategy->execute(
+  1173   134x              function () use ($safe, $real, &$sends, &$calls, &$endedAt, &$failure): ResponseInterface {
+  1174   134x                  if (0 < $calls) {
+  1175    11x                      $this->recordRetry(
+  1176    11x                          $safe,
+  1177    11x                          $sends + 1,
+  1178    11x                          static fn (): int => (int) ((hrtime(true) - $endedAt) / 1_000_000),
+  1179    11x                          $failure,
+  1180    11x                      );
   1181                         }
   1182
+  1183   134x                  ++$calls;
+  1184   134x                  ++$sends;
   1185
   1186                         try {
+  1187   134x                      return $this->executeRequest($safe, $real);
+  1188    76x                  } catch (Throwable $throwable) {
+  1189    76x                      $failure = $throwable;
   1190
+  1191    76x                      throw $throwable;
   1192                         } finally {
+  1193   134x                      $endedAt = hrtime(true);
   1194                         }
+  1195   134x              },
+  1196   134x              ['request' => $safe, 'max_retries' => $retriesLeft],
+  1197   134x          );
   1198             }
   1199
   1200             /**
   1201              * Whether waiting the given total before the next response retry would pass the limit on waiting.
   1202              *
   1203              * With no limit nothing is too long. A limit of 0 makes every response retry too long, even one
   1204              * that would not wait at all.
   1205              *
   1206              * @param  int  $waited The milliseconds this request will have waited in all once the next wait ends
   1207              * @return bool True when the refused response should be returned instead of waiting and resending
   1208              */
   1209             private function waitsTooLong(int $waited): bool
   1210             {
+  1211    54x          return null !== $this->maxRetryAfterWaitMs
+  1212    54x              && (0.0 === $this->maxRetryAfterWaitMs || $this->maxRetryAfterWaitMs < $waited);
   1213             }
   1214
   1215             /**
   1216              * Give a request the Authorization header the authentication service gives now.
   1217              *
   1218              * A token can expire while a refused request waits to be sent again, so the
   1219              * header is asked for again, which refreshes the token when it is due. Without
   1220              * an authentication service, or when it gives no header, the request is kept
   1221              * as it is, with the header it was built with.
   1222              *
   1223              * @param SensitiveParameterValue $real The request as it is sent on the wire
   1224              *
   1225              * @throws AuthenticationException  If no usable header can be produced, or the PSR-7 library rejects it
   1226              * @throws ClientThrowable          If a PSR-17 factory is not available
   1227              * @throws InvalidArgumentException If message translation parameters are invalid
   1228              * @throws ReflectionException      If exception location capture fails
   1229              * @throws Throwable                If the token request fails
   1230              *
   1231              * @return SensitiveParameterValue The request to send next, held like the one given
   1232              */
   1233             private function withCurrentAuthorization(SensitiveParameterValue $real): SensitiveParameterValue
   1234             {
+  1235     1x          if (! $this->authenticationService instanceof AuthenticationServiceInterface) {
   1236                     return $real;
   1237                 }
   1238
+  1239     1x          $header = $this->authenticationService->getAuthorizationHeader(
+  1240     1x              $this->getHttpStreamFactory(),
+  1241     1x              $this->sendAuthenticationRequest(...),
+  1242     1x          );
   1243
+  1244     1x          if (null === $header) {
   1245                     return $real;
   1246                 }
   1247
+  1248     1x          return new SensitiveParameterValue(self::withAuthorization(HeldValue::request($real), $header));
   1249             }
   1250         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

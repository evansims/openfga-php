[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestManager.php`

# `src/Network/RequestManager.php`

**100.0%** of lines covered: 250 of 250.

[View on GitHub](https://github.com/evansims/openfga-php/blob/6b05b0c9bc98adc36c0397a55ae741ee5c1a706e/src/Network/RequestManager.php) at `6b05b0c`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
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
     37         use function in_array;
     38         use function is_string;
     39         use function sprintf;
     40         use function strcasecmp;
     41
     42         /**
     43          * Concrete implementation of HTTP request management for OpenFGA API communication.
     44          *
     45          * This class provides the core HTTP communication layer for the OpenFGA SDK,
     46          * handling all aspects of request construction, execution, and response processing.
     47          * It integrates with PSR-7 HTTP message interfaces and PSR-18 HTTP clients to
     48          * provide a flexible, testable HTTP transport layer.
     49          *
     50          * The RequestManager manages:
     51          * - PSR-17 factory auto-discovery and configuration
     52          * - HTTP client configuration and request execution
     53          * - Authentication header management
     54          * - Request URL construction and routing
     55          * - Error response parsing and exception handling
     56          * - User-Agent header management for SDK identification
     57          *
     58          * The implementation uses lazy initialization for PSR components, automatically
     59          * discovering suitable implementations when not explicitly provided. This ensures
     60          * compatibility with a wide range of HTTP libraries while maintaining optimal
     61          * performance.
     62          *
     63          * @see RequestManagerInterface Request manager interface
     64          * @see ClientInterface PSR-18 HTTP client
     65          */
     66         final class RequestManager implements RequestManagerInterface
     67         {
     68             /**
     69              * The statuses that send a resendable request again, beside the 429 that sends any request again.
     70              */
     71             private const array RESENDABLE_RETRY_STATUSES = [408, 422, 502, 503, 504];
     72
     73             /**
     74              * The static Authorization header value, held so that only the request it is sent with reveals it, or null.
     75              */
     76             private readonly ?SensitiveParameterValue $authorizationHeader;
     77
     78             /**
     79              * Concurrent executor for parallel task execution.
     80              */
     81             private readonly ConcurrentExecutorInterface $concurrentExecutor;
     82
     83             /**
     84              * A WeakMap of the PSR-7 requests built by request() that may be sent again after a transport error.
     85              *
     86              * Each request carries its real headers, Authorization included, so the map is held where dumps cannot read it.
     87              */
     88             private readonly SensitiveParameterValue $resendable;
     89
     90             /**
     91              * A WeakMap of the PSR-7 requests built by request() whose refused responses are returned without a retry.
     92              *
     93              * It is held like the resendable requests, for the same reason.
     94              */
     95             private readonly SensitiveParameterValue $responsesNotRetried;
     96
     97             /**
     98              * Retry strategy for handling failures.
     99              */
    100             private readonly RetryStrategyInterface $retryStrategy;
    101
    102             /**
    103              * A WeakMap of the PSR-7 requests built by request() with the authentication service's Authorization header.
    104              *
    105              * Only these are given a fresh header when sent again, so the SDK's token never goes on a request
    106              * it did not build. It is held like the resendable requests, for the same reason.
    107              */
    108             private readonly SensitiveParameterValue $serviceAuthorized;
    109
    110             /**
    111              * The PSR-18 client, given or discovered on first use, held so that only the wrapper receives it, or null.
    112              */
    113             private ?SensitiveParameterValue $httpClient;
    114
    115             /**
    116              * HTTP client wrapper for making requests, given or built on first use, held like the PSR-18 client, or null.
    117              */
    118             private ?SensitiveParameterValue $httpClientWrapper;
    119
    120             /**
    121              * Create a new RequestManager for OpenFGA API communication.
    122              *
    123              * Constructs a request manager with the specified configuration for communicating
    124              * with the OpenFGA API. PSR components can be explicitly provided for testing
    125              * or specific HTTP client requirements, or left null for automatic discovery.
    126              *
    127              * @param string                              $url                   The base URL for the OpenFGA API endpoint
    128              * @param int                                 $maxRetries            Maximum number of retry attempts for failed requests
    129              * @param string|null                         $authorizationHeader   Optional Authorization header value for API authentication (deprecated - use authenticationService)
    130              * @param ClientInterface|null                $httpClient            Optional PSR-18 HTTP client, auto-discovered if not provided
    131              * @param ResponseFactoryInterface|null       $httpResponseFactory   Optional PSR-17 response factory, auto-discovered if not provided
    132              * @param StreamFactoryInterface|null         $httpStreamFactory     Optional PSR-17 stream factory, auto-discovered if not provided
    133              * @param RequestFactoryInterface|null        $httpRequestFactory    Optional PSR-17 request factory, auto-discovered if not provided
    134              * @param ?TelemetryInterface                 $telemetry
    135              * @param HttpClientInterface|null            $httpClientWrapper     Optional HTTP client wrapper
    136              * @param RetryStrategyInterface|null         $retryStrategy         Optional retry strategy
    137              * @param ConcurrentExecutorInterface|null    $concurrentExecutor    Optional concurrent executor
    138              * @param AuthenticationServiceInterface|null $authenticationService Optional authentication service for dynamic header resolution
    139              */
    140             public function __construct(
    141                 private readonly string $url,
    142                 private readonly int $maxRetries,
    143                 #[SensitiveParameter]
    144                 ?string $authorizationHeader = null,
    145                 #[SensitiveParameter]
    146                 ?ClientInterface $httpClient = null,
    147                 private ?ResponseFactoryInterface $httpResponseFactory = null,
    148                 private ?StreamFactoryInterface $httpStreamFactory = null,
    149                 private ?RequestFactoryInterface $httpRequestFactory = null,
    150                 private readonly ?TelemetryInterface $telemetry = null,
    151                 #[SensitiveParameter]
    152                 ?HttpClientInterface $httpClientWrapper = null,
    153                 ?RetryStrategyInterface $retryStrategy = null,
    154                 ?ConcurrentExecutorInterface $concurrentExecutor = null,
    155                 private readonly ?AuthenticationServiceInterface $authenticationService = null,
    156             ) {
+   157   585x          $this->authorizationHeader = null === $authorizationHeader
+   158   527x              ? null
+   159    59x              : new SensitiveParameterValue($authorizationHeader);
+   160   585x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
+   161   585x          $this->httpClientWrapper = null === $httpClientWrapper ? null : new SensitiveParameterValue($httpClientWrapper);
+   162   585x          $this->retryStrategy = $retryStrategy ?? new ExponentialBackoffRetryStrategy($this->maxRetries);
+   163   585x          $this->concurrentExecutor = $concurrentExecutor ?? new FiberConcurrentExecutor;
+   164   585x          $this->resendable = new SensitiveParameterValue(new WeakMap);
+   165   585x          $this->responsesNotRetried = new SensitiveParameterValue(new WeakMap);
+   166   585x          $this->serviceAuthorized = new SensitiveParameterValue(new WeakMap);
    167             }
    168
    169             /**
    170              * Describe the request manager for var_dump() and print_r() without revealing credentials.
    171              *
    172              * Only the base URL, the retry limit and whether a static Authorization header is
    173              * configured are shown. The header value, the HTTP client and the authentication
    174              * service are left out. dump(), var_export() and an (array) cast read the properties
    175              * directly: they see a SensitiveParameterValue in place of the header value, the
    176              * PSR-18 client, its wrapper and the requests kept for resending, and the other
    177              * collaborators as they are. serialize() of a request manager throws, because a
    178              * SensitiveParameterValue cannot be serialized.
    179              *
    180              * @return array{url: string, maxRetries: int, authorizationHeader: string|null} The base URL, the retry limit,
    181              *                                                                               and '[redacted]' or null for the
    182              *                                                                               static header
    183              */
    184             public function __debugInfo(): array
    185             {
+   186    37x          return [
+   187    37x              'url' => $this->url,
+   188    37x              'maxRetries' => $this->maxRetries,
+   189    37x              'authorizationHeader' => null === $this->authorizationHeader ? null : RequestRedactor::PLACEHOLDER,
+   190    37x          ];
    191             }
    192
    193             /**
    194              * @inheritDoc
    195              *
    196              * @throws InvalidArgumentException If message translation parameters are invalid
    197              * @throws ReflectionException      If exception location capture fails
    198              */
    199             #[Override]
    200             public static function handleResponseException(
    201                 ResponseInterface $response,
    202                 ?RequestInterface $request = null,
    203             ): never {
+   204   176x          $handles = [
+   205   176x              400 => NetworkError::Invalid,
+   206   176x              401 => NetworkError::Unauthenticated,
+   207   176x              403 => NetworkError::Forbidden,
+   208   176x              404 => NetworkError::UndefinedEndpoint,
+   209   176x              409 => NetworkError::Conflict,
+   210   176x              422 => NetworkError::Timeout,
+   211   176x              500 => NetworkError::Server,
+   212   176x          ];
    213
+   214   176x          if (isset($handles[$response->getStatusCode()])) {
+   215   135x              $error = self::parseError($response);
    216
+   217   135x              throw $handles[$response->getStatusCode()]->exception(request: $request, response: $response, context: ['%error%' => $error]);
    218                 }
    219
+   220    44x          throw NetworkError::Unexpected->exception(request: $request, response: $response, context: ['%error%' => Translator::trans(Messages::NETWORK_UNEXPECTED_STATUS, ['status_code' => $response->getStatusCode()])]);
    221             }
    222
    223             /**
    224              * Execute multiple tasks concurrently using Fibers.
    225              *
    226              * This method creates and manages Fibers for concurrent execution of the
    227              * provided tasks. It respects the maximum parallelism limit and efficiently
    228              * schedules fiber execution to maximize throughput.
    229              *
    230              * @param array<callable(): (FailureInterface|SuccessInterface)> $tasks               Array of tasks to execute concurrently
    231              * @param int                                                    $maxParallelRequests Maximum concurrent requests
    232              * @param bool                                                   $stopOnFirstError    Whether to stop on first error
    233              *
    234              * @throws Throwable If task execution fails
    235              *
    236              * @return array<FailureInterface|SuccessInterface> Results from all tasks in the same order as input
    237              */
    238             public function executeParallel(array $tasks, int $maxParallelRequests, bool $stopOnFirstError): array
    239             {
+   240   458x          if ([] === $tasks) {
+   241     1x              return [];
    242                 }
    243
    244                 // If no parallelism requested or only one task, execute sequentially
+   245   457x          if (1 >= $maxParallelRequests || 1 === count($tasks) || ! $this->concurrentExecutor->supportsConcurrency()) {
+   246   449x              return $this->executeSequential($tasks, $stopOnFirstError);
    247                 }
    248
    249                 // Use the concurrent executor for parallel execution
    250                 /** @var array<int, callable(): (FailureInterface|SuccessInterface)> $tasks */
+   251    10x          $results = $this->concurrentExecutor->executeParallel($tasks, $maxParallelRequests, $stopOnFirstError);
    252
    253                 // Convert any Throwables to Failure results
+   254    10x          return array_map(static function ($result): FailureInterface | SuccessInterface {
+   255    10x              if ($result instanceof Throwable) {
    256                         return new Failure($result);
    257                     }
    258
+   259    10x              return $result;
+   260    10x          }, $results);
    261             }
    262
    263             /**
    264              * @inheritDoc
    265              *
    266              * @throws InvalidArgumentException If message translation parameters are invalid
    267              * @throws LogicException           If the held HTTP client is not a PSR-18 client
    268              * @throws ReflectionException      If exception location capture fails
    269              */
    270             #[Override]
    271             public function getHttpClient(): ClientInterface
    272             {
+   273   479x          $httpClient = $this->httpClient();
    274
+   275   479x          if (! $httpClient instanceof ClientInterface) {
+   276    43x              $httpClient = Discover::httpClient();
    277
+   278    43x              if (null === $httpClient) {
+   279     2x                  throw ConfigurationError::HttpClientMissing->exception();
    280                     }
    281
+   282    41x              $this->httpClient = new SensitiveParameterValue($httpClient);
    283                 }
    284
+   285   477x          return $httpClient;
    286             }
    287
    288             /**
    289              * @inheritDoc
    290              *
    291              * @throws InvalidArgumentException If message translation parameters are invalid
    292              * @throws ReflectionException      If exception location capture fails
    293              */
    294             #[Override]
    295             public function getHttpRequestFactory(): RequestFactoryInterface
    296             {
+   297   479x          if (! $this->httpRequestFactory instanceof RequestFactoryInterface) {
+   298    42x              $httpRequestFactory = Discover::httpRequestFactory();
    299
+   300    42x              if (null === $httpRequestFactory) {
    301                         throw ConfigurationError::HttpRequestFactoryMissing->exception();
    302                     }
    303
+   304    42x              $this->httpRequestFactory = $httpRequestFactory;
    305                 }
    306
+   307   479x          return $this->httpRequestFactory;
    308             }
    309
    310             /**
    311              * @inheritDoc
    312              *
    313              * @throws InvalidArgumentException If message translation parameters are invalid
    314              * @throws ReflectionException      If exception location capture fails
    315              */
    316             #[Override]
    317             public function getHttpResponseFactory(): ResponseFactoryInterface
    318             {
+   319     1x          if (! $this->httpResponseFactory instanceof ResponseFactoryInterface) {
    320                     $httpResponseFactory = Discover::httpResponseFactory();
    321
    322                     if (null === $httpResponseFactory) {
    323                         throw ConfigurationError::HttpResponseFactoryMissing->exception();
    324                     }
    325
    326                     $this->httpResponseFactory = $httpResponseFactory;
    327                 }
    328
+   329     1x          return $this->httpResponseFactory;
    330             }
    331
    332             /**
    333              * @inheritDoc
    334              *
    335              * @throws InvalidArgumentException If message translation parameters are invalid
    336              * @throws ReflectionException      If exception location capture fails
    337              */
    338             #[Override]
    339             public function getHttpStreamFactory(): StreamFactoryInterface
    340             {
+   341   506x          if (! $this->httpStreamFactory instanceof StreamFactoryInterface) {
+   342    42x              $httpStreamFactory = Discover::httpStreamFactory();
    343
+   344    42x              if (null === $httpStreamFactory) {
    345                         throw ConfigurationError::HttpStreamFactoryMissing->exception();
    346                     }
    347
+   348    42x              $this->httpStreamFactory = $httpStreamFactory;
    349                 }
    350
+   351   506x          return $this->httpStreamFactory;
    352             }
    353
    354             /**
    355              * @inheritDoc
    356              *
    357              * @throws AuthenticationException  If the PSR-7 library rejects the Authorization header value: the SDK's, or
    358              *                                  the request context's own when the SDK has none
    359              * @throws InvalidArgumentException If message translation parameters are invalid
    360              * @throws ReflectionException      If exception location capture fails
    361              * @throws Throwable                If authentication header retrieval fails
    362              */
    363             #[Override]
    364             public function request(ClientRequestInterface $request): RequestInterface
    365             {
+   366   505x          $context = $request->getRequest($this->getHttpStreamFactory());
    367
+   368   505x          $method = $context->getMethod();
+   369   505x          $uri = $context->getUrl();
+   370   505x          $headers = $context->getHeaders();
+   371   505x          $body = $context->getBody();
    372
+   373   505x          if ($context->useApiUrl()) {
+   374   504x              $uri = $this->url . '/' . trim($uri, '/');
    375                 }
    376
+   377   505x          $headers['User-Agent'] = sprintf('openfga-sdk php/%s', Client::VERSION);
+   378   505x          $headers['Content-Type'] ??= 'application/json';
    379
    380                 // Try to get authorization header from authentication service first, then fall back to static header
+   381   505x          $authHeader = null;
    382
+   383   505x          if ($this->authenticationService instanceof AuthenticationServiceInterface) {
+   384   399x              $authHeader = $this->authenticationService->getAuthorizationHeader(
+   385   399x                  $this->getHttpStreamFactory(),
+   386   399x                  $this->sendAuthenticationRequest(...),
+   387   399x              );
    388                 }
    389
+   390   447x          $fromService = null !== $authHeader;
+   391   447x          $authHeader ??= $this->authorizationHeader();
    392
+   393   447x          $built = $this->getHttpRequestFactory()->createRequest(
+   394   447x              method: $method->value,
+   395   447x              uri: $uri,
+   396   447x          );
    397
+   398   447x          foreach ($headers as $name => $value) {
+   399   447x              if (0 === strcasecmp($name, 'Authorization')) {
+   400     6x                  $authHeader ??= $value;
    401
+   402     6x                  continue;
    403                     }
    404
+   405   447x              $built = $built->withHeader($name, $value);
    406                 }
    407
+   408   447x          if (null !== $authHeader) {
+   409   124x              $built = self::withAuthorization($built, $authHeader);
    410                 }
    411
+   412   442x          if ($body instanceof StreamInterface) {
+   413   227x              $built = $built->withBody($body);
    414                 }
    415
+   416   442x          if ($context->isResendable()) {
+   417   312x              $resendable = $this->resendable();
+   418   312x              $resendable[$built] = true;
    419                 }
    420
+   421   442x          if (! $context->retriesResponses()) {
+   422    79x              $responsesNotRetried = $this->responsesNotRetried();
+   423    79x              $responsesNotRetried[$built] = true;
    424                 }
    425
+   426   442x          if ($fromService) {
+   427    84x              $serviceAuthorized = $this->serviceAuthorized();
+   428    84x              $serviceAuthorized[$built] = true;
    429                 }
    430
+   431   442x          return $built;
    432             }
    433
    434             /**
    435              * @inheritDoc
    436              *
    437              * @throws InvalidArgumentException If message translation parameters are invalid
    438              * @throws ReflectionException      If exception location capture fails
    439              * @throws Throwable                If the request fails and cannot be recovered
    440              */
    441             #[Override]
    442             public function send(#[SensitiveParameter] RequestInterface $request): ResponseInterface
    443             {
+   444   412x          return $this->sendPrepared(
+   445   412x              RequestRedactor::request($request),
+   446   412x              new SensitiveParameterValue($request),
+   447   412x              $this->resendable()->offsetExists($request),
+   448   412x              ! $this->responsesNotRetried()->offsetExists($request),
+   449   412x              $this->serviceAuthorized()->offsetExists($request),
+   450   412x          );
    451             }
    452
    453             /**
    454              * Send requests built by request() at once, each exactly once.
    455              *
    456              * Use it to send a group of independent requests, such as the chunks of a
    457              * non-transactional write, concurrently through an HTTPlug async client. Check
    458              * sendsConcurrently() first. A telemetry span is opened for every request, with
    459              * its redacted copy, before any is sent, and each is closed with its result once
    460              * all of them have settled. Nothing is retried, neither after a transport failure
    461              * nor after a refused response such as a 429: each response comes back as it
    462              * arrived, whatever its status, for the caller to judge. Whatever the HTTP client
    463              * throws for a request becomes the same Request failure send() builds, carrying
    464              * the redacted request, the class name and cut message of what was thrown, and
    465              * never the throwable itself. A telemetry provider that throws fails only that
    466              * request in the same way; if it throws while opening a span, that request is
    467              * not sent.
    468              *
    469              * @internal Only HttpService calls this, to send the chunks of a write concurrently
    470              *
    471              * @param list<RequestInterface> $requests The requests to send, each as request() built it
    472              *
    473              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    474              * @throws InvalidArgumentException If message translation parameters are invalid
    475              * @throws LogicException           If the HTTP client cannot send asynchronously; check sendsConcurrently() first
    476              * @throws ReflectionException      If exception location capture fails
    477              *
    478              * @return list<NetworkException|ResponseInterface> Each request's response, or its Request failure, in request order
    479              */
    480             public function sendAll(#[SensitiveParameter] array $requests): array
    481             {
+   482    28x          $wrapper = $this->asyncWrapper();
    483
+   484    28x          if (! $wrapper instanceof PsrHttpClient) {
+   485     1x              throw new LogicException("sendAll() needs an HTTP client that implements HTTPlug's HttpAsyncClient; check sendsConcurrently() first.");
    486                 }
    487
+   488    27x          $results = [];
+   489    27x          $opened = [];
+   490    27x          $sending = [];
    491
+   492    27x          foreach ($requests as $index => $request) {
+   493    25x              $safe = RequestRedactor::request($request);
    494
    495                     try {
+   496    25x                  $opened[] = [$index, $safe, $this->telemetry?->startHttpRequest($safe)];
+   497    25x                  $sending[] = $request;
+   498     1x              } catch (Throwable $throwable) {
+   499     1x                  $results[$index] = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    500                     }
    501                 }
    502
+   503    27x          foreach ($wrapper->sendAll($sending) as $position => $outcome) {
+   504    25x              [$index, $safe, $span] = $opened[$position];
+   505    25x              $results[$index] = $this->closeSpan($safe, $span, $outcome);
    506                 }
    507
+   508    27x          ksort($results);
    509
+   510    27x          return array_values($results);
    511             }
    512
    513             /**
    514              * Tell whether sendAll() can send requests concurrently.
    515              *
    516              * True when the HTTP client wrapper is the SDK's own PsrHttpClient and the PSR-18
    517              * client it holds also implements HTTPlug's HttpAsyncClient. A custom wrapper never
    518              * sends concurrently.
    519              *
    520              * @internal Only HttpService calls this, to choose between send() and sendAll()
    521              *
    522              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    523              * @throws InvalidArgumentException If message translation parameters are invalid
    524              * @throws LogicException           If a held HTTP client or wrapper has the wrong type
    525              * @throws ReflectionException      If exception location capture fails
    526              *
    527              * @return bool True when sendAll() may be called
    528              */
    529             public function sendsConcurrently(): bool
    530             {
+   531    27x          return $this->asyncWrapper() instanceof PsrHttpClient;
    532             }
    533
    534             /**
    535              * Tell whether a response refuses a request that may be sent again.
    536              *
    537              * @param  ResponseInterface $response   The response to the request (for example a 429)
    538              * @param  bool              $resendable Whether the request is safe to repeat
    539              * @return bool              True for a 429, or for a 408, 422, 502, 503 or 504 to a resendable request
    540              */
    541             private static function isRefused(ResponseInterface $response, bool $resendable): bool
    542             {
+   543    67x          $status = $response->getStatusCode();
    544
+   545    67x          return 429 === $status || ($resendable && in_array($status, self::RESENDABLE_RETRY_STATUSES, true));
    546             }
    547
    548             /**
    549              * Parse error information from an HTTP error response.
    550              *
    551              * Extracts and processes error information from the response body of failed
    552              * HTTP requests. This method attempts to parse JSON error responses from the
    553              * OpenFGA API and falls back to raw response content or generic error messages
    554              * when structured error data is unavailable.
    555              *
    556              * The method handles various error response formats:
    557              * - JSON responses with string error messages
    558              * - JSON responses with structured error objects
    559              * - Plain text error responses
    560              * - Empty or malformed response bodies
    561              *
    562              * This error information is used to provide meaningful error messages in
    563              * exception contexts, helping developers understand and resolve API issues.
    564              * Text longer than 8 KiB is cut to 8 KiB.
    565              *
    566              * @param  ResponseInterface $response The HTTP error response to parse
    567              * @return string            A human-readable error message extracted from the response, or 'Unknown error' if no error information is available
    568              */
    569             private static function parseError(ResponseInterface $response): string
    570             {
+   571   135x          $error = '';
    572
    573                 try {
+   574   135x              $error = trim((string) $response->getBody());
    575
    576                     /** @var mixed $decoded */
+   577   135x              $decoded = json_decode($error, true, 512, JSON_THROW_ON_ERROR);
    578
+   579   124x              return ErrorText::cut(is_string($decoded) ? $decoded : $error);
+   580    11x          } catch (Exception) {
+   581    11x              if ('' !== $error) {
+   582     4x                  return ErrorText::cut($error);
    583                     }
    584                 }
    585
+   586     7x          return 'Unknown error';
    587             }
    588
    589             /**
    590              * Put an Authorization header on a request.
    591              *
    592              * @param RequestInterface $request The request to carry the header
    593              * @param string           $header  The header value (for example 'Bearer abc')
    594              *
    595              * @throws AuthenticationException  If the PSR-7 library rejects the value, such as a token with a line break
    596              * @throws InvalidArgumentException If message translation parameters are invalid
    597              * @throws ReflectionException      If exception location capture fails
    598              *
    599              * @return RequestInterface The request with the header set
    600              */
    601             private static function withAuthorization(
    602                 #[SensitiveParameter]
    603                 RequestInterface $request,
    604                 #[SensitiveParameter]
    605                 string $header,
    606             ): RequestInterface {
    607                 try {
+   608   124x              return $request->withHeader('Authorization', $header);
+   609     5x          } catch (Throwable $thrown) {
+   610     5x              throw AuthenticationError::TokenInvalid->exception(context: ['exception' => $thrown::class]);
    611                 }
    612             }
    613
    614             /**
    615              * Read the HTTP client wrapper when it can send concurrently.
    616              *
    617              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    618              * @throws InvalidArgumentException If message translation parameters are invalid
    619              * @throws LogicException           If a held HTTP client or wrapper has the wrong type
    620              * @throws ReflectionException      If exception location capture fails
    621              *
    622              * @return PsrHttpClient|null The wrapper when it is a PsrHttpClient that sends concurrently, or null
    623              */
    624             private function asyncWrapper(): ?PsrHttpClient
    625             {
+   626    35x          $wrapper = $this->getHttpClientWrapper();
    627
+   628    34x          return $wrapper instanceof PsrHttpClient && $wrapper->sendsConcurrently() ? $wrapper : null;
    629             }
    630
    631             /**
    632              * Read the static Authorization header value out of its SensitiveParameterValue.
    633              *
    634              * @throws LogicException If the held value is not a string
    635              *
    636              * @return string|null The header value given to the constructor (for example 'Bearer abc'), or null for none
    637              */
    638             private function authorizationHeader(): ?string
    639             {
+   640   361x          return null === $this->authorizationHeader ? null : HeldValue::string($this->authorizationHeader);
    641             }
    642
    643             /**
    644              * Close a request's telemetry span with what came back for it, and turn a throw into a Request failure.
    645              *
    646              * @param RequestInterface            $safe    The request with its credentials redacted
    647              * @param object|null                 $span    The span startHttpRequest() opened for the request
    648              * @param ResponseInterface|Throwable $outcome The response, or what the HTTP client threw for the request, which
    649              *                                             may hold the real request
    650              *
    651              * @throws InvalidArgumentException If message translation parameters are invalid
    652              * @throws ReflectionException      If exception location capture fails
    653              *
    654              * @return NetworkException|ResponseInterface The response, or the Request failure the span was closed with
    655              */
    656             private function closeSpan(
    657                 RequestInterface $safe,
    658                 ?object $span,
    659                 #[SensitiveParameter]
    660                 ResponseInterface | Throwable $outcome,
    661             ): NetworkException | ResponseInterface {
+   662    25x          if ($outcome instanceof Throwable) {
+   663     5x              $outcome = $this->requestFailure($safe, $outcome::class, $outcome->getMessage());
    664                 }
    665
    666                 try {
+   667    25x              $this->telemetry?->endHttpRequest(
+   668    25x                  $span,
+   669    25x                  $outcome instanceof ResponseInterface ? $outcome : null,
+   670    25x                  $outcome instanceof NetworkException ? $outcome : null,
+   671    25x              );
+   672     1x          } catch (Throwable $throwable) {
+   673     1x              return $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    674                 }
    675
+   676    25x          return $outcome;
    677             }
    678
    679             /**
    680              * Execute a single HTTP request without retry logic.
    681              *
    682              * Performs the actual HTTP request using the configured PSR-18 client. This
    683              * method is called once without a retry strategy, or by the retry strategy for
    684              * each attempt. Whatever the HTTP client throws may hold the real request, in a
    685              * property or in its trace, so every throwable is replaced by a Request failure
    686              * carrying the redacted copy, the original class name and its cut message before
    687              * telemetry or the retry strategy sees it.
    688              *
    689              * @param RequestInterface        $safe The request with its credentials redacted, given to telemetry
    690              * @param SensitiveParameterValue $real The request as it is sent on the wire
    691              *
    692              * @throws InvalidArgumentException If message translation parameters are invalid
    693              * @throws NetworkException         When the HTTP client throws anything at all
    694              * @throws ReflectionException      If exception location capture fails
    695              *
    696              * @return ResponseInterface The HTTP response
    697              */
    698             private function executeRequest(RequestInterface $safe, SensitiveParameterValue $real): ResponseInterface
    699             {
+   700   445x          $span = $this->telemetry?->startHttpRequest($safe);
    701
    702                 try {
+   703   445x              $response = $this->getHttpClientWrapper()->send(HeldValue::request($real));
+   704   336x              $this->telemetry?->endHttpRequest($span, $response);
    705
+   706   336x              return $response;
+   707   115x          } catch (Throwable $throwable) {
+   708   115x              $failure = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    709
+   710   115x              $this->telemetry?->endHttpRequest($span, null, $failure);
    711
+   712   115x              throw $failure;
    713                 }
    714             }
    715
    716             /**
    717              * Execute tasks sequentially without Fibers.
    718              *
    719              * @param  array<callable(): (FailureInterface|SuccessInterface)> $tasks            Array of tasks to execute
    720              * @param  bool                                                   $stopOnFirstError Whether to stop on first error
    721              * @return array<FailureInterface|SuccessInterface>
    722              */
    723             private function executeSequential(array $tasks, bool $stopOnFirstError): array
    724             {
+   725   449x          $results = [];
    726
+   727   449x          foreach ($tasks as $task) {
    728                     try {
+   729   449x                  $result = $task();
+   730   449x                  $results[] = $result;
    731
    732                         // Stop if we encounter an error and stopOnFirstError is enabled
+   733   449x                  if ($stopOnFirstError && $result instanceof FailureInterface) {
+   734   449x                      break;
    735                         }
    736                     } catch (Throwable $throwable) {
    737                         $results[] = new Failure($throwable);
    738
    739                         if ($stopOnFirstError) {
    740                             break;
    741                         }
    742                     }
    743                 }
    744
+   745   449x          return $results;
    746             }
    747
    748             /**
    749              * Execute a single HTTP request with retry logic.
    750              *
    751              * Handles the execution of a single HTTP request, applying retry logic
    752              * based on the configured maxRetries setting. A request that is not
    753              * resendable is attempted once after a transport error and never reaches
    754              * the retry strategy's execute(), because the server may already have
    755              * applied it. This method provides a unified execution path for both
    756              * single and concurrent requests.
    757              *
    758              * A response the server refused is answered by sending the request again: a
    759              * 429 for any request that retries responses, and a 408, 422, 502, 503 or 504
    760              * for one that is also resendable. Before each retry the refused response's body
    761              * is closed without being read, and the wait is what its `Retry-After` header
    762              * asks, or else the retry strategy's getRetryDelay() for the number of sends so
    763              * far, never more than 30 seconds. Transport retries and response retries share
    764              * one budget, so the request is sent at most maxRetries + 1 times in all. The
    765              * last response is returned as it arrived. Since the waits can outlast a token,
    766              * a request that request() built with the authentication service's Authorization
    767              * header carries the header the service gives at that moment when it is sent
    768              * again after a refused response. Any other request is sent again as it is.
    769              *
    770              * A NetworkException, including one a retry strategy throws, and an
    771              * AuthenticationException from fetching that header, are rethrown as they are;
    772              * anything else the retry strategy or telemetry throws becomes a Request
    773              * failure that names its class and cut message but does not chain it.
    774              *
    775              * @param RequestInterface        $safe                 The request with its credentials redacted, given to
    776              *                                                      telemetry, the retry strategy and exceptions
    777              * @param SensitiveParameterValue $real                 The request as it is sent on the wire
    778              * @param bool                    $resendable           Whether the request may be sent again after a transport
    779              *                                                      error or a 408, 422, 502, 503 or 504
    780              * @param bool                    $retryResponses       Whether the request may be sent again after a refused
    781              *                                                      response
    782              * @param bool                    $refreshAuthorization Whether a retry after a refused response carries a fresh
    783              *                                                      Authorization header (true only for a request request()
    784              *                                                      built with the authentication service's header)
    785              *
    786              * @throws ClientThrowable
    787              * @throws InvalidArgumentException
    788              * @throws NetworkException         If the request fails after all retries
    789              * @throws ReflectionException
    790              *
    791              * @return ResponseInterface The HTTP response
    792              */
    793             private function executeSingleRequest(
    794                 RequestInterface $safe,
    795                 SensitiveParameterValue $real,
    796                 bool $resendable,
    797                 bool $retryResponses,
    798                 bool $refreshAuthorization,
    799             ): ResponseInterface {
+   800   445x          $sends = 0;
    801
    802                 try {
+   803   445x              while (true) {
+   804   445x                  $response = $this->transmit($safe, $real, $resendable, $sends);
    805
+   806   336x                  if ($sends > $this->maxRetries || ! $retryResponses || ! self::isRefused($response, $resendable)) {
+   807   336x                      return $response;
    808                         }
    809
+   810    38x                  $wait = RetryAfter::milliseconds($response)
+   811    17x                      ?? RetryAfter::cap($this->retryStrategy->getRetryDelay($sends));
    812
+   813    38x                  $response->getBody()->close();
+   814    38x                  usleep($wait * 1000);
    815
+   816    38x                  if ($refreshAuthorization) {
+   817     1x                      $real = $this->withCurrentAuthorization($real);
    818                         }
    819                     }
+   820   111x          } catch (AuthenticationException | NetworkException $exception) {
+   821   111x              throw $exception;
    822                 } catch (Throwable $throwable) {
    823                     throw $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    824                 }
    825             }
    826
    827             /**
    828              * Get the HTTP client wrapper, creating it lazily if needed.
    829              *
    830              * @throws ClientThrowable
    831              * @throws InvalidArgumentException
    832              * @throws LogicException
    833              * @throws ReflectionException
    834              *
    835              * @return HttpClientInterface The HTTP client wrapper
    836              */
    837             private function getHttpClientWrapper(): HttpClientInterface
    838             {
+   839   478x          $wrapper = $this->httpClientWrapper();
    840
+   841   478x          if (! $wrapper instanceof HttpClientInterface) {
+   842   478x              $wrapper = new PsrHttpClient($this->getHttpClient());
+   843   476x              $this->httpClientWrapper = new SensitiveParameterValue($wrapper);
    844                 }
    845
+   846   476x          return $wrapper;
    847             }
    848
    849             /**
    850              * Read the PSR-18 client out of its SensitiveParameterValue.
    851              *
    852              * @throws LogicException If the held value is not a PSR-18 client
    853              *
    854              * @return ClientInterface|null The client given to the constructor or discovered, or null before discovery
    855              */
    856             private function httpClient(): ?ClientInterface
    857             {
+   858   479x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
    859             }
    860
    861             /**
    862              * Read the HTTP client wrapper out of its SensitiveParameterValue.
    863              *
    864              * @throws LogicException If the held value is not an HttpClientInterface
    865              *
    866              * @return HttpClientInterface|null The wrapper given to the constructor or built, or null before it is built
    867              */
    868             private function httpClientWrapper(): ?HttpClientInterface
    869             {
+   870   478x          return null === $this->httpClientWrapper ? null : HeldValue::httpClient($this->httpClientWrapper);
    871             }
    872
    873             /**
    874              * Build the exception for a request the HTTP client could not send.
    875              *
    876              * The exception carries the redacted request, the failure's message cut to 8 KiB and
    877              * the class name of what was thrown. It takes them as strings and never the throwable
    878              * itself, so its own trace cannot hold the HTTP client's exception, which may hold the
    879              * real request, credentials included.
    880              *
    881              * @param RequestInterface $safe    The request with its credentials redacted
    882              * @param string           $class   The class of what was thrown
    883              *                                  (for example 'GuzzleHttp\Exception\ConnectException')
    884              * @param string           $message The message of what was thrown (for example 'Connection refused')
    885              *
    886              * @throws InvalidArgumentException If message translation parameters are invalid
    887              * @throws ReflectionException      If exception location capture fails
    888              *
    889              * @return NetworkException A Request failure whose context holds `message` and `exception`
    890              */
    891             private function requestFailure(RequestInterface $safe, string $class, string $message): NetworkException
    892             {
+   893   121x          return NetworkError::Request->exception(request: $safe, context: [
+   894   121x              'message' => Translator::trans(Messages::NETWORK_ERROR, ['message' => ErrorText::cut($message)]),
+   895   121x              'exception' => $class,
+   896   121x          ]);
    897             }
    898
    899             /**
    900              * Read the map of resendable requests out of its SensitiveParameterValue.
    901              *
    902              * @throws LogicException If the held value is not a WeakMap
    903              *
    904              * @return WeakMap<object, mixed> The requests built by request() that may be sent again, each mapped to true
    905              */
    906             private function resendable(): WeakMap
    907             {
+   908   425x          if ($this->resendable->getValue() instanceof WeakMap) {
+   909   425x              return $this->resendable->getValue();
    910                 }
    911
    912                 throw new LogicException('The resendable requests must be held in a WeakMap.');
    913             }
    914
    915             /**
    916              * Read the map of requests whose refused responses are not retried out of its SensitiveParameterValue.
    917              *
    918              * @throws LogicException If the held value is not a WeakMap
    919              *
    920              * @return WeakMap<object, mixed> The requests built by request() from a context that does not retry responses,
    921              *                                each mapped to true
    922              */
    923             private function responsesNotRetried(): WeakMap
    924             {
+   925   426x          if ($this->responsesNotRetried->getValue() instanceof WeakMap) {
+   926   426x              return $this->responsesNotRetried->getValue();
    927                 }
    928
    929                 throw new LogicException('The requests whose responses are not retried must be held in a WeakMap.');
    930             }
    931
    932             /**
    933              * Send a token request built by an authentication strategy.
    934              *
    935              * The request is built from the context exactly as given (method, URL, headers
    936              * and body) and sent through the HTTP client, with the usual retry policy when
    937              * the context says it may be resent. It bypasses HttpService, so it never
    938              * reaches the request events or getLastRequest(), and it never carries the
    939              * Authorization header. The retry strategy, telemetry and any exception
    940              * receive a copy without its body, which holds the client secret.
    941              *
    942              * @param RequestContext $context The token request built by the authentication strategy
    943              *
    944              * @throws ClientThrowable          If a PSR-17 factory or the HTTP client is not available
    945              * @throws InvalidArgumentException If message translation parameters are invalid
    946              * @throws ReflectionException      If exception location capture fails
    947              * @throws Throwable                If the request fails and cannot be recovered
    948              *
    949              * @return ResponseInterface The issuer's response, whatever its status
    950              */
    951             private function sendAuthenticationRequest(#[SensitiveParameter] RequestContext $context): ResponseInterface
    952             {
+   953    61x          $request = $this->getHttpRequestFactory()->createRequest(
+   954    61x              method: $context->getMethod()->value,
+   955    61x              uri: $context->getUrl(),
+   956    61x          );
    957
+   958    61x          foreach ($context->getHeaders() as $name => $value) {
+   959    59x              $request = $request->withHeader($name, $value);
    960                 }
    961
+   962    61x          $body = $context->getBody();
    963
+   964    61x          if ($body instanceof StreamInterface) {
+   965    59x              $request = $request->withBody($body);
    966                 }
    967
+   968    61x          return $this->sendPrepared(
+   969    61x              RequestRedactor::withoutBody($request, $this->getHttpStreamFactory()),
+   970    61x              new SensitiveParameterValue($request),
+   971    61x              $context->isResendable(),
+   972    61x              $context->retriesResponses(),
+   973    61x              false,
+   974    61x          );
    975             }
    976
    977             /**
    978              * Send a request whose real copy is hidden from traces and dumps.
    979              *
    980              * Every frame and closure below this point receives the redacted copy for
    981              * telemetry, the retry strategy and exceptions, and the real request only
    982              * wrapped in a SensitiveParameterValue, which is unwrapped solely for the
    983              * PSR-18 client.
    984              *
    985              * @param RequestInterface        $safe                 The request with its credentials redacted
    986              * @param SensitiveParameterValue $real                 The request as it is sent on the wire
    987              * @param bool                    $resendable           Whether the request may be sent again after a transport
    988              *                                                      error or a 408, 422, 502, 503 or 504
    989              * @param bool                    $retryResponses       Whether the request may be sent again after a refused
    990              *                                                      response
    991              * @param bool                    $refreshAuthorization Whether a retry after a refused response carries a fresh
    992              *                                                      Authorization header (true only for a request request()
    993              *                                                      built with the authentication service's header)
    994              *
    995              * @throws InvalidArgumentException If message translation parameters are invalid
    996              * @throws ReflectionException      If exception location capture fails
    997              * @throws Throwable                If the request fails and cannot be recovered
    998              *
    999              * @return ResponseInterface The HTTP response
   1000              */
   1001             private function sendPrepared(
   1002                 RequestInterface $safe,
   1003                 SensitiveParameterValue $real,
   1004                 bool $resendable,
   1005                 bool $retryResponses,
   1006                 bool $refreshAuthorization,
   1007             ): ResponseInterface {
+  1008   445x          $task = function () use (
+  1009   445x              $safe,
+  1010   445x              $real,
+  1011   445x              $resendable,
+  1012   445x              $retryResponses,
+  1013   445x              $refreshAuthorization,
+  1014   445x          ): FailureInterface | SuccessInterface {
   1015                     try {
+  1016   445x                  $response = $this->executeSingleRequest(
+  1017   445x                      $safe,
+  1018   445x                      $real,
+  1019   445x                      $resendable,
+  1020   445x                      $retryResponses,
+  1021   445x                      $refreshAuthorization,
+  1022   445x                  );
   1023
+  1024   336x                  return new Success($response);
+  1025   111x              } catch (Throwable $throwable) {
+  1026   111x                  return new Failure($throwable);
   1027                     }
+  1028   445x          };
   1029
+  1030   445x          $results = $this->executeParallel([$task], 1, true);
   1031
+  1032   445x          if (! isset($results[0])) {
   1033                     $context = ['message' => 'No result returned from request execution'];
   1034
   1035                     throw new NetworkException(kind: NetworkError::Unexpected, context: $context);
   1036                 }
   1037
+  1038   445x          $result = $results[0];
   1039
+  1040   445x          if ($result instanceof FailureInterface) {
+  1041   111x              throw $result->err();
   1042                 }
   1043
   1044                 /** @var ResponseInterface */
+  1045   336x          return $result->unwrap();
   1046             }
   1047
   1048             /**
   1049              * Read the map of requests that carry the authentication service's header out of its SensitiveParameterValue.
   1050              *
   1051              * @throws LogicException If the held value is not a WeakMap
   1052              *
   1053              * @return WeakMap<object, mixed> The requests built by request() with the authentication service's
   1054              *                                Authorization header, each mapped to true
   1055              */
   1056             private function serviceAuthorized(): WeakMap
   1057             {
+  1058   417x          if ($this->serviceAuthorized->getValue() instanceof WeakMap) {
+  1059   417x              return $this->serviceAuthorized->getValue();
   1060                 }
   1061
   1062                 throw new LogicException('The requests that carry the service header must be held in a WeakMap.');
   1063             }
   1064
   1065             /**
   1066              * Send a request once, or through the retry strategy when it may be resent after a transport error.
   1067              *
   1068              * The retry strategy is given only the retries left of the request's budget, as
   1069              * `max_retries` in its config, and every send it makes is counted against that
   1070              * budget.
   1071              *
   1072              * @param RequestInterface        $safe       The request with its credentials redacted, given to telemetry
   1073              *                                            and the retry strategy
   1074              * @param SensitiveParameterValue $real       The request as it is sent on the wire
   1075              * @param bool                    $resendable Whether the retry strategy may send the request again
   1076              * @param int                     $sends      The number of times the request has been sent so far, raised by
   1077              *                                            one for each send made here
   1078              *
   1079              * @throws Throwable If the request fails and the retry strategy does not recover it
   1080              *
   1081              * @return ResponseInterface The HTTP response, whatever its status
   1082              */
   1083             private function transmit(
   1084                 RequestInterface $safe,
   1085                 SensitiveParameterValue $real,
   1086                 bool $resendable,
   1087                 int &$sends,
   1088             ): ResponseInterface {
+  1089   445x          $retriesLeft = $this->maxRetries - $sends;
   1090
+  1091   445x          if (0 >= $retriesLeft || ! $resendable) {
+  1092   349x              ++$sends;
   1093
+  1094   349x              return $this->executeRequest($safe, $real);
   1095                 }
   1096
+  1097   115x          return $this->retryStrategy->execute(
+  1098   115x              function () use ($safe, $real, &$sends): ResponseInterface {
+  1099   115x                  ++$sends;
   1100
+  1101   115x                  return $this->executeRequest($safe, $real);
+  1102   115x              },
+  1103   115x              ['request' => $safe, 'max_retries' => $retriesLeft],
+  1104   115x          );
   1105             }
   1106
   1107             /**
   1108              * Give a request the Authorization header the authentication service gives now.
   1109              *
   1110              * A token can expire while a refused request waits to be sent again, so the
   1111              * header is asked for again, which refreshes the token when it is due. Without
   1112              * an authentication service, or when it gives no header, the request is kept
   1113              * as it is, with the header it was built with.
   1114              *
   1115              * @param SensitiveParameterValue $real The request as it is sent on the wire
   1116              *
   1117              * @throws AuthenticationException  If no usable header can be produced, or the PSR-7 library rejects it
   1118              * @throws ClientThrowable          If a PSR-17 factory is not available
   1119              * @throws InvalidArgumentException If message translation parameters are invalid
   1120              * @throws ReflectionException      If exception location capture fails
   1121              * @throws Throwable                If the token request fails
   1122              *
   1123              * @return SensitiveParameterValue The request to send next, held like the one given
   1124              */
   1125             private function withCurrentAuthorization(SensitiveParameterValue $real): SensitiveParameterValue
   1126             {
+  1127     1x          if (! $this->authenticationService instanceof AuthenticationServiceInterface) {
   1128                     return $real;
   1129                 }
   1130
+  1131     1x          $header = $this->authenticationService->getAuthorizationHeader(
+  1132     1x              $this->getHttpStreamFactory(),
+  1133     1x              $this->sendAuthenticationRequest(...),
+  1134     1x          );
   1135
+  1136     1x          if (null === $header) {
   1137                     return $real;
   1138                 }
   1139
+  1140     1x          return new SensitiveParameterValue(self::withAuthorization(HeldValue::request($real), $header));
   1141             }
   1142         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

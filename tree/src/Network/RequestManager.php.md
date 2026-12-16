[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestManager.php`

# `src/Network/RequestManager.php`

**100.0%** of lines covered: 219 of 219.

[View on GitHub](https://github.com/evansims/openfga-php/blob/a1facae8b7c2b4e4a88c76ad9fb6703f5464a8f7/src/Network/RequestManager.php) at `a1facae`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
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
+   157   501x          $this->authorizationHeader = null === $authorizationHeader
+   158   477x              ? null
+   159    24x              : new SensitiveParameterValue($authorizationHeader);
+   160   501x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
+   161   501x          $this->httpClientWrapper = null === $httpClientWrapper ? null : new SensitiveParameterValue($httpClientWrapper);
+   162   501x          $this->retryStrategy = $retryStrategy ?? new ExponentialBackoffRetryStrategy($this->maxRetries);
+   163   501x          $this->concurrentExecutor = $concurrentExecutor ?? new FiberConcurrentExecutor;
+   164   501x          $this->resendable = new SensitiveParameterValue(new WeakMap);
+   165   501x          $this->responsesNotRetried = new SensitiveParameterValue(new WeakMap);
+   166   501x          $this->serviceAuthorized = new SensitiveParameterValue(new WeakMap);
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
+   204   156x          $handles = [
+   205   156x              400 => NetworkError::Invalid,
+   206   156x              401 => NetworkError::Unauthenticated,
+   207   156x              403 => NetworkError::Forbidden,
+   208   156x              404 => NetworkError::UndefinedEndpoint,
+   209   156x              409 => NetworkError::Conflict,
+   210   156x              422 => NetworkError::Timeout,
+   211   156x              500 => NetworkError::Server,
+   212   156x          ];
    213
+   214   156x          if (isset($handles[$response->getStatusCode()])) {
+   215   118x              $error = self::parseError($response);
    216
+   217   118x              throw $handles[$response->getStatusCode()]->exception(request: $request, response: $response, context: ['%error%' => $error]);
    218                 }
    219
+   220    40x          throw NetworkError::Unexpected->exception(request: $request, response: $response, context: ['%error%' => Translator::trans(Messages::NETWORK_UNEXPECTED_STATUS, ['status_code' => $response->getStatusCode()])]);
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
+   240   407x          if ([] === $tasks) {
+   241     1x              return [];
    242                 }
    243
    244                 // If no parallelism requested or only one task, execute sequentially
+   245   406x          if (1 >= $maxParallelRequests || 1 === count($tasks) || ! $this->concurrentExecutor->supportsConcurrency()) {
+   246   398x              return $this->executeSequential($tasks, $stopOnFirstError);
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
+   273   395x          $httpClient = $this->httpClient();
    274
+   275   395x          if (! $httpClient instanceof ClientInterface) {
+   276    41x              $httpClient = Discover::httpClient();
    277
+   278    41x              if (null === $httpClient) {
    279                         throw ConfigurationError::HttpClientMissing->exception();
    280                     }
    281
+   282    41x              $this->httpClient = new SensitiveParameterValue($httpClient);
    283                 }
    284
+   285   395x          return $httpClient;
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
+   297   401x          if (! $this->httpRequestFactory instanceof RequestFactoryInterface) {
+   298    41x              $httpRequestFactory = Discover::httpRequestFactory();
    299
+   300    41x              if (null === $httpRequestFactory) {
    301                         throw ConfigurationError::HttpRequestFactoryMissing->exception();
    302                     }
    303
+   304    41x              $this->httpRequestFactory = $httpRequestFactory;
    305                 }
    306
+   307   401x          return $this->httpRequestFactory;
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
+   341   428x          if (! $this->httpStreamFactory instanceof StreamFactoryInterface) {
+   342    41x              $httpStreamFactory = Discover::httpStreamFactory();
    343
+   344    41x              if (null === $httpStreamFactory) {
    345                         throw ConfigurationError::HttpStreamFactoryMissing->exception();
    346                     }
    347
+   348    41x              $this->httpStreamFactory = $httpStreamFactory;
    349                 }
    350
+   351   428x          return $this->httpStreamFactory;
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
+   366   427x          $context = $request->getRequest($this->getHttpStreamFactory());
    367
+   368   427x          $method = $context->getMethod();
+   369   427x          $uri = $context->getUrl();
+   370   427x          $headers = $context->getHeaders();
+   371   427x          $body = $context->getBody();
    372
+   373   427x          if ($context->useApiUrl()) {
+   374   426x              $uri = $this->url . '/' . trim($uri, '/');
    375                 }
    376
+   377   427x          $headers['User-Agent'] = sprintf('openfga-sdk php/%s', Client::VERSION);
+   378   427x          $headers['Content-Type'] ??= 'application/json';
    379
    380                 // Try to get authorization header from authentication service first, then fall back to static header
+   381   427x          $authHeader = null;
    382
+   383   427x          if ($this->authenticationService instanceof AuthenticationServiceInterface) {
+   384   346x              $authHeader = $this->authenticationService->getAuthorizationHeader(
+   385   346x                  $this->getHttpStreamFactory(),
+   386   346x                  $this->sendAuthenticationRequest(...),
+   387   346x              );
    388                 }
    389
+   390   369x          $fromService = null !== $authHeader;
+   391   369x          $authHeader ??= $this->authorizationHeader();
    392
+   393   369x          $built = $this->getHttpRequestFactory()->createRequest(
+   394   369x              method: $method->value,
+   395   369x              uri: $uri,
+   396   369x          );
    397
+   398   369x          foreach ($headers as $name => $value) {
+   399   369x              if (0 === strcasecmp($name, 'Authorization')) {
+   400     6x                  $authHeader ??= $value;
    401
+   402     6x                  continue;
    403                     }
    404
+   405   369x              $built = $built->withHeader($name, $value);
    406                 }
    407
+   408   369x          if (null !== $authHeader) {
+   409    95x              $built = self::withAuthorization($built, $authHeader);
    410                 }
    411
+   412   364x          if ($body instanceof StreamInterface) {
+   413   168x              $built = $built->withBody($body);
    414                 }
    415
+   416   364x          if ($context->isResendable()) {
+   417   251x              $resendable = $this->resendable();
+   418   251x              $resendable[$built] = true;
    419                 }
    420
+   421   364x          if (! $context->retriesResponses()) {
+   422    62x              $responsesNotRetried = $this->responsesNotRetried();
+   423    62x              $responsesNotRetried[$built] = true;
    424                 }
    425
+   426   364x          if ($fromService) {
+   427    80x              $serviceAuthorized = $this->serviceAuthorized();
+   428    80x              $serviceAuthorized[$built] = true;
    429                 }
    430
+   431   364x          return $built;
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
+   444   361x          return $this->sendPrepared(
+   445   361x              RequestRedactor::request($request),
+   446   361x              new SensitiveParameterValue($request),
+   447   361x              $this->resendable()->offsetExists($request),
+   448   361x              ! $this->responsesNotRetried()->offsetExists($request),
+   449   361x              $this->serviceAuthorized()->offsetExists($request),
+   450   361x          );
    451             }
    452
    453             /**
    454              * Tell whether a response refuses a request that may be sent again.
    455              *
    456              * @param  ResponseInterface $response   The response to the request (for example a 429)
    457              * @param  bool              $resendable Whether the request is safe to repeat
    458              * @return bool              True for a 429, or for a 408, 422, 502, 503 or 504 to a resendable request
    459              */
    460             private static function isRefused(ResponseInterface $response, bool $resendable): bool
    461             {
+   462    67x          $status = $response->getStatusCode();
    463
+   464    67x          return 429 === $status || ($resendable && in_array($status, self::RESENDABLE_RETRY_STATUSES, true));
    465             }
    466
    467             /**
    468              * Parse error information from an HTTP error response.
    469              *
    470              * Extracts and processes error information from the response body of failed
    471              * HTTP requests. This method attempts to parse JSON error responses from the
    472              * OpenFGA API and falls back to raw response content or generic error messages
    473              * when structured error data is unavailable.
    474              *
    475              * The method handles various error response formats:
    476              * - JSON responses with string error messages
    477              * - JSON responses with structured error objects
    478              * - Plain text error responses
    479              * - Empty or malformed response bodies
    480              *
    481              * This error information is used to provide meaningful error messages in
    482              * exception contexts, helping developers understand and resolve API issues.
    483              * Text longer than 8 KiB is cut to 8 KiB.
    484              *
    485              * @param  ResponseInterface $response The HTTP error response to parse
    486              * @return string            A human-readable error message extracted from the response, or 'Unknown error' if no error information is available
    487              */
    488             private static function parseError(ResponseInterface $response): string
    489             {
+   490   118x          $error = '';
    491
    492                 try {
+   493   118x              $error = trim((string) $response->getBody());
    494
    495                     /** @var mixed $decoded */
+   496   118x              $decoded = json_decode($error, true, 512, JSON_THROW_ON_ERROR);
    497
+   498   107x              return ErrorText::cut(is_string($decoded) ? $decoded : $error);
+   499    11x          } catch (Exception) {
+   500    11x              if ('' !== $error) {
+   501     4x                  return ErrorText::cut($error);
    502                     }
    503                 }
    504
+   505     7x          return 'Unknown error';
    506             }
    507
    508             /**
    509              * Put an Authorization header on a request.
    510              *
    511              * @param RequestInterface $request The request to carry the header
    512              * @param string           $header  The header value (for example 'Bearer abc')
    513              *
    514              * @throws AuthenticationException  If the PSR-7 library rejects the value, such as a token with a line break
    515              * @throws InvalidArgumentException If message translation parameters are invalid
    516              * @throws ReflectionException      If exception location capture fails
    517              *
    518              * @return RequestInterface The request with the header set
    519              */
    520             private static function withAuthorization(
    521                 #[SensitiveParameter]
    522                 RequestInterface $request,
    523                 #[SensitiveParameter]
    524                 string $header,
    525             ): RequestInterface {
    526                 try {
+   527    95x              return $request->withHeader('Authorization', $header);
+   528     5x          } catch (Throwable $thrown) {
+   529     5x              throw AuthenticationError::TokenInvalid->exception(context: ['exception' => $thrown::class]);
    530                 }
    531             }
    532
    533             /**
    534              * Read the static Authorization header value out of its SensitiveParameterValue.
    535              *
    536              * @throws LogicException If the held value is not a string
    537              *
    538              * @return string|null The header value given to the constructor (for example 'Bearer abc'), or null for none
    539              */
    540             private function authorizationHeader(): ?string
    541             {
+   542   287x          return null === $this->authorizationHeader ? null : HeldValue::string($this->authorizationHeader);
    543             }
    544
    545             /**
    546              * Execute a single HTTP request without retry logic.
    547              *
    548              * Performs the actual HTTP request using the configured PSR-18 client. This
    549              * method is called once without a retry strategy, or by the retry strategy for
    550              * each attempt. Whatever the HTTP client throws may hold the real request, in a
    551              * property or in its trace, so every throwable is replaced by a Request failure
    552              * carrying the redacted copy, the original class name and its cut message before
    553              * telemetry or the retry strategy sees it.
    554              *
    555              * @param RequestInterface        $safe The request with its credentials redacted, given to telemetry
    556              * @param SensitiveParameterValue $real The request as it is sent on the wire
    557              *
    558              * @throws InvalidArgumentException If message translation parameters are invalid
    559              * @throws NetworkException         When the HTTP client throws anything at all
    560              * @throws ReflectionException      If exception location capture fails
    561              *
    562              * @return ResponseInterface The HTTP response
    563              */
    564             private function executeRequest(RequestInterface $safe, SensitiveParameterValue $real): ResponseInterface
    565             {
+   566   394x          $span = $this->telemetry?->startHttpRequest($safe);
    567
    568                 try {
+   569   394x              $response = $this->getHttpClientWrapper()->send(HeldValue::request($real));
+   570   286x              $this->telemetry?->endHttpRequest($span, $response);
    571
+   572   286x              return $response;
+   573   114x          } catch (Throwable $throwable) {
+   574   114x              $failure = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    575
+   576   114x              $this->telemetry?->endHttpRequest($span, null, $failure);
    577
+   578   114x              throw $failure;
    579                 }
    580             }
    581
    582             /**
    583              * Execute tasks sequentially without Fibers.
    584              *
    585              * @param  array<callable(): (FailureInterface|SuccessInterface)> $tasks            Array of tasks to execute
    586              * @param  bool                                                   $stopOnFirstError Whether to stop on first error
    587              * @return array<FailureInterface|SuccessInterface>
    588              */
    589             private function executeSequential(array $tasks, bool $stopOnFirstError): array
    590             {
+   591   398x          $results = [];
    592
+   593   398x          foreach ($tasks as $task) {
    594                     try {
+   595   398x                  $result = $task();
+   596   398x                  $results[] = $result;
    597
    598                         // Stop if we encounter an error and stopOnFirstError is enabled
+   599   398x                  if ($stopOnFirstError && $result instanceof FailureInterface) {
+   600   398x                      break;
    601                         }
    602                     } catch (Throwable $throwable) {
    603                         $results[] = new Failure($throwable);
    604
    605                         if ($stopOnFirstError) {
    606                             break;
    607                         }
    608                     }
    609                 }
    610
+   611   398x          return $results;
    612             }
    613
    614             /**
    615              * Execute a single HTTP request with retry logic.
    616              *
    617              * Handles the execution of a single HTTP request, applying retry logic
    618              * based on the configured maxRetries setting. A request that is not
    619              * resendable is attempted once after a transport error and never reaches
    620              * the retry strategy's execute(), because the server may already have
    621              * applied it. This method provides a unified execution path for both
    622              * single and concurrent requests.
    623              *
    624              * A response the server refused is answered by sending the request again: a
    625              * 429 for any request that retries responses, and a 408, 422, 502, 503 or 504
    626              * for one that is also resendable. Before each retry the refused response's body
    627              * is closed without being read, and the wait is what its `Retry-After` header
    628              * asks, or else the retry strategy's getRetryDelay() for the number of sends so
    629              * far, never more than 30 seconds. Transport retries and response retries share
    630              * one budget, so the request is sent at most maxRetries + 1 times in all. The
    631              * last response is returned as it arrived. Since the waits can outlast a token,
    632              * a request that request() built with the authentication service's Authorization
    633              * header carries the header the service gives at that moment when it is sent
    634              * again after a refused response. Any other request is sent again as it is.
    635              *
    636              * A NetworkException, including one a retry strategy throws, and an
    637              * AuthenticationException from fetching that header, are rethrown as they are;
    638              * anything else the retry strategy or telemetry throws becomes a Request
    639              * failure that names its class and cut message but does not chain it.
    640              *
    641              * @param RequestInterface        $safe                 The request with its credentials redacted, given to
    642              *                                                      telemetry, the retry strategy and exceptions
    643              * @param SensitiveParameterValue $real                 The request as it is sent on the wire
    644              * @param bool                    $resendable           Whether the request may be sent again after a transport
    645              *                                                      error or a 408, 422, 502, 503 or 504
    646              * @param bool                    $retryResponses       Whether the request may be sent again after a refused
    647              *                                                      response
    648              * @param bool                    $refreshAuthorization Whether a retry after a refused response carries a fresh
    649              *                                                      Authorization header (true only for a request request()
    650              *                                                      built with the authentication service's header)
    651              *
    652              * @throws ClientThrowable
    653              * @throws InvalidArgumentException
    654              * @throws NetworkException         If the request fails after all retries
    655              * @throws ReflectionException
    656              *
    657              * @return ResponseInterface The HTTP response
    658              */
    659             private function executeSingleRequest(
    660                 RequestInterface $safe,
    661                 SensitiveParameterValue $real,
    662                 bool $resendable,
    663                 bool $retryResponses,
    664                 bool $refreshAuthorization,
    665             ): ResponseInterface {
+   666   394x          $sends = 0;
    667
    668                 try {
+   669   394x              while (true) {
+   670   394x                  $response = $this->transmit($safe, $real, $resendable, $sends);
    671
+   672   286x                  if ($sends > $this->maxRetries || ! $retryResponses || ! self::isRefused($response, $resendable)) {
+   673   286x                      return $response;
    674                         }
    675
+   676    38x                  $wait = RetryAfter::milliseconds($response)
+   677    17x                      ?? RetryAfter::cap($this->retryStrategy->getRetryDelay($sends));
    678
+   679    38x                  $response->getBody()->close();
+   680    38x                  usleep($wait * 1000);
    681
+   682    38x                  if ($refreshAuthorization) {
+   683     1x                      $real = $this->withCurrentAuthorization($real);
    684                         }
    685                     }
+   686   110x          } catch (AuthenticationException | NetworkException $exception) {
+   687   110x              throw $exception;
    688                 } catch (Throwable $throwable) {
    689                     throw $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    690                 }
    691             }
    692
    693             /**
    694              * Get the HTTP client wrapper, creating it lazily if needed.
    695              *
    696              * @throws ClientThrowable
    697              * @throws InvalidArgumentException
    698              * @throws LogicException
    699              * @throws ReflectionException
    700              *
    701              * @return HttpClientInterface The HTTP client wrapper
    702              */
    703             private function getHttpClientWrapper(): HttpClientInterface
    704             {
+   705   394x          $wrapper = $this->httpClientWrapper();
    706
+   707   394x          if (! $wrapper instanceof HttpClientInterface) {
+   708   394x              $wrapper = new PsrHttpClient($this->getHttpClient());
+   709   394x              $this->httpClientWrapper = new SensitiveParameterValue($wrapper);
    710                 }
    711
+   712   394x          return $wrapper;
    713             }
    714
    715             /**
    716              * Read the PSR-18 client out of its SensitiveParameterValue.
    717              *
    718              * @throws LogicException If the held value is not a PSR-18 client
    719              *
    720              * @return ClientInterface|null The client given to the constructor or discovered, or null before discovery
    721              */
    722             private function httpClient(): ?ClientInterface
    723             {
+   724   395x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
    725             }
    726
    727             /**
    728              * Read the HTTP client wrapper out of its SensitiveParameterValue.
    729              *
    730              * @throws LogicException If the held value is not an HttpClientInterface
    731              *
    732              * @return HttpClientInterface|null The wrapper given to the constructor or built, or null before it is built
    733              */
    734             private function httpClientWrapper(): ?HttpClientInterface
    735             {
+   736   394x          return null === $this->httpClientWrapper ? null : HeldValue::httpClient($this->httpClientWrapper);
    737             }
    738
    739             /**
    740              * Build the exception for a request the HTTP client could not send.
    741              *
    742              * The exception carries the redacted request, the failure's message cut to 8 KiB and
    743              * the class name of what was thrown. It takes them as strings and never the throwable
    744              * itself, so its own trace cannot hold the HTTP client's exception, which may hold the
    745              * real request, credentials included.
    746              *
    747              * @param RequestInterface $safe    The request with its credentials redacted
    748              * @param string           $class   The class of what was thrown
    749              *                                  (for example 'GuzzleHttp\Exception\ConnectException')
    750              * @param string           $message The message of what was thrown (for example 'Connection refused')
    751              *
    752              * @throws InvalidArgumentException If message translation parameters are invalid
    753              * @throws ReflectionException      If exception location capture fails
    754              *
    755              * @return NetworkException A Request failure whose context holds `message` and `exception`
    756              */
    757             private function requestFailure(RequestInterface $safe, string $class, string $message): NetworkException
    758             {
+   759   114x          return NetworkError::Request->exception(request: $safe, context: [
+   760   114x              'message' => Translator::trans(Messages::NETWORK_ERROR, ['message' => ErrorText::cut($message)]),
+   761   114x              'exception' => $class,
+   762   114x          ]);
    763             }
    764
    765             /**
    766              * Read the map of resendable requests out of its SensitiveParameterValue.
    767              *
    768              * @throws LogicException If the held value is not a WeakMap
    769              *
    770              * @return WeakMap<object, mixed> The requests built by request() that may be sent again, each mapped to true
    771              */
    772             private function resendable(): WeakMap
    773             {
+   774   361x          if ($this->resendable->getValue() instanceof WeakMap) {
+   775   361x              return $this->resendable->getValue();
    776                 }
    777
    778                 throw new LogicException('The resendable requests must be held in a WeakMap.');
    779             }
    780
    781             /**
    782              * Read the map of requests whose refused responses are not retried out of its SensitiveParameterValue.
    783              *
    784              * @throws LogicException If the held value is not a WeakMap
    785              *
    786              * @return WeakMap<object, mixed> The requests built by request() from a context that does not retry responses,
    787              *                                each mapped to true
    788              */
    789             private function responsesNotRetried(): WeakMap
    790             {
+   791   361x          if ($this->responsesNotRetried->getValue() instanceof WeakMap) {
+   792   361x              return $this->responsesNotRetried->getValue();
    793                 }
    794
    795                 throw new LogicException('The requests whose responses are not retried must be held in a WeakMap.');
    796             }
    797
    798             /**
    799              * Send a token request built by an authentication strategy.
    800              *
    801              * The request is built from the context exactly as given (method, URL, headers
    802              * and body) and sent through the HTTP client, with the usual retry policy when
    803              * the context says it may be resent. It bypasses HttpService, so it never
    804              * reaches the request events or getLastRequest(), and it never carries the
    805              * Authorization header. The retry strategy, telemetry and any exception
    806              * receive a copy without its body, which holds the client secret.
    807              *
    808              * @param RequestContext $context The token request built by the authentication strategy
    809              *
    810              * @throws ClientThrowable          If a PSR-17 factory or the HTTP client is not available
    811              * @throws InvalidArgumentException If message translation parameters are invalid
    812              * @throws ReflectionException      If exception location capture fails
    813              * @throws Throwable                If the request fails and cannot be recovered
    814              *
    815              * @return ResponseInterface The issuer's response, whatever its status
    816              */
    817             private function sendAuthenticationRequest(#[SensitiveParameter] RequestContext $context): ResponseInterface
    818             {
+   819    61x          $request = $this->getHttpRequestFactory()->createRequest(
+   820    61x              method: $context->getMethod()->value,
+   821    61x              uri: $context->getUrl(),
+   822    61x          );
    823
+   824    61x          foreach ($context->getHeaders() as $name => $value) {
+   825    59x              $request = $request->withHeader($name, $value);
    826                 }
    827
+   828    61x          $body = $context->getBody();
    829
+   830    61x          if ($body instanceof StreamInterface) {
+   831    59x              $request = $request->withBody($body);
    832                 }
    833
+   834    61x          return $this->sendPrepared(
+   835    61x              RequestRedactor::withoutBody($request, $this->getHttpStreamFactory()),
+   836    61x              new SensitiveParameterValue($request),
+   837    61x              $context->isResendable(),
+   838    61x              $context->retriesResponses(),
+   839    61x              false,
+   840    61x          );
    841             }
    842
    843             /**
    844              * Send a request whose real copy is hidden from traces and dumps.
    845              *
    846              * Every frame and closure below this point receives the redacted copy for
    847              * telemetry, the retry strategy and exceptions, and the real request only
    848              * wrapped in a SensitiveParameterValue, which is unwrapped solely for the
    849              * PSR-18 client.
    850              *
    851              * @param RequestInterface        $safe                 The request with its credentials redacted
    852              * @param SensitiveParameterValue $real                 The request as it is sent on the wire
    853              * @param bool                    $resendable           Whether the request may be sent again after a transport
    854              *                                                      error or a 408, 422, 502, 503 or 504
    855              * @param bool                    $retryResponses       Whether the request may be sent again after a refused
    856              *                                                      response
    857              * @param bool                    $refreshAuthorization Whether a retry after a refused response carries a fresh
    858              *                                                      Authorization header (true only for a request request()
    859              *                                                      built with the authentication service's header)
    860              *
    861              * @throws InvalidArgumentException If message translation parameters are invalid
    862              * @throws ReflectionException      If exception location capture fails
    863              * @throws Throwable                If the request fails and cannot be recovered
    864              *
    865              * @return ResponseInterface The HTTP response
    866              */
    867             private function sendPrepared(
    868                 RequestInterface $safe,
    869                 SensitiveParameterValue $real,
    870                 bool $resendable,
    871                 bool $retryResponses,
    872                 bool $refreshAuthorization,
    873             ): ResponseInterface {
+   874   394x          $task = function () use (
+   875   394x              $safe,
+   876   394x              $real,
+   877   394x              $resendable,
+   878   394x              $retryResponses,
+   879   394x              $refreshAuthorization,
+   880   394x          ): FailureInterface | SuccessInterface {
    881                     try {
+   882   394x                  $response = $this->executeSingleRequest(
+   883   394x                      $safe,
+   884   394x                      $real,
+   885   394x                      $resendable,
+   886   394x                      $retryResponses,
+   887   394x                      $refreshAuthorization,
+   888   394x                  );
    889
+   890   286x                  return new Success($response);
+   891   110x              } catch (Throwable $throwable) {
+   892   110x                  return new Failure($throwable);
    893                     }
+   894   394x          };
    895
+   896   394x          $results = $this->executeParallel([$task], 1, true);
    897
+   898   394x          if (! isset($results[0])) {
    899                     $context = ['message' => 'No result returned from request execution'];
    900
    901                     throw new NetworkException(kind: NetworkError::Unexpected, context: $context);
    902                 }
    903
+   904   394x          $result = $results[0];
    905
+   906   394x          if ($result instanceof FailureInterface) {
+   907   110x              throw $result->err();
    908                 }
    909
    910                 /** @var ResponseInterface */
+   911   286x          return $result->unwrap();
    912             }
    913
    914             /**
    915              * Read the map of requests that carry the authentication service's header out of its SensitiveParameterValue.
    916              *
    917              * @throws LogicException If the held value is not a WeakMap
    918              *
    919              * @return WeakMap<object, mixed> The requests built by request() with the authentication service's
    920              *                                Authorization header, each mapped to true
    921              */
    922             private function serviceAuthorized(): WeakMap
    923             {
+   924   362x          if ($this->serviceAuthorized->getValue() instanceof WeakMap) {
+   925   362x              return $this->serviceAuthorized->getValue();
    926                 }
    927
    928                 throw new LogicException('The requests that carry the service header must be held in a WeakMap.');
    929             }
    930
    931             /**
    932              * Send a request once, or through the retry strategy when it may be resent after a transport error.
    933              *
    934              * The retry strategy is given only the retries left of the request's budget, as
    935              * `max_retries` in its config, and every send it makes is counted against that
    936              * budget.
    937              *
    938              * @param RequestInterface        $safe       The request with its credentials redacted, given to telemetry
    939              *                                            and the retry strategy
    940              * @param SensitiveParameterValue $real       The request as it is sent on the wire
    941              * @param bool                    $resendable Whether the retry strategy may send the request again
    942              * @param int                     $sends      The number of times the request has been sent so far, raised by
    943              *                                            one for each send made here
    944              *
    945              * @throws Throwable If the request fails and the retry strategy does not recover it
    946              *
    947              * @return ResponseInterface The HTTP response, whatever its status
    948              */
    949             private function transmit(
    950                 RequestInterface $safe,
    951                 SensitiveParameterValue $real,
    952                 bool $resendable,
    953                 int &$sends,
    954             ): ResponseInterface {
+   955   394x          $retriesLeft = $this->maxRetries - $sends;
    956
+   957   394x          if (0 >= $retriesLeft || ! $resendable) {
+   958   299x              ++$sends;
    959
+   960   299x              return $this->executeRequest($safe, $real);
    961                 }
    962
+   963   114x          return $this->retryStrategy->execute(
+   964   114x              function () use ($safe, $real, &$sends): ResponseInterface {
+   965   114x                  ++$sends;
    966
+   967   114x                  return $this->executeRequest($safe, $real);
+   968   114x              },
+   969   114x              ['request' => $safe, 'max_retries' => $retriesLeft],
+   970   114x          );
    971             }
    972
    973             /**
    974              * Give a request the Authorization header the authentication service gives now.
    975              *
    976              * A token can expire while a refused request waits to be sent again, so the
    977              * header is asked for again, which refreshes the token when it is due. Without
    978              * an authentication service, or when it gives no header, the request is kept
    979              * as it is, with the header it was built with.
    980              *
    981              * @param SensitiveParameterValue $real The request as it is sent on the wire
    982              *
    983              * @throws AuthenticationException  If no usable header can be produced, or the PSR-7 library rejects it
    984              * @throws ClientThrowable          If a PSR-17 factory is not available
    985              * @throws InvalidArgumentException If message translation parameters are invalid
    986              * @throws ReflectionException      If exception location capture fails
    987              * @throws Throwable                If the token request fails
    988              *
    989              * @return SensitiveParameterValue The request to send next, held like the one given
    990              */
    991             private function withCurrentAuthorization(SensitiveParameterValue $real): SensitiveParameterValue
    992             {
+   993     1x          if (! $this->authenticationService instanceof AuthenticationServiceInterface) {
    994                     return $real;
    995                 }
    996
+   997     1x          $header = $this->authenticationService->getAuthorizationHeader(
+   998     1x              $this->getHttpStreamFactory(),
+   999     1x              $this->sendAuthenticationRequest(...),
+  1000     1x          );
   1001
+  1002     1x          if (null === $header) {
   1003                     return $real;
   1004                 }
   1005
+  1006     1x          return new SensitiveParameterValue(self::withAuthorization(HeldValue::request($real), $header));
   1007             }
   1008         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

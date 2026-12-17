[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestManager.php`

# `src/Network/RequestManager.php`

**100.0%** of lines covered: 261 of 261.

[View on GitHub](https://github.com/evansims/openfga-php/blob/23954728a8bdd4d60fa11e75cd64014fbaca01a0/src/Network/RequestManager.php) at `2395472`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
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
     37         use function in_array;
     38         use function is_nan;
     39         use function is_string;
     40         use function sprintf;
     41         use function strcasecmp;
     42
     43         /**
     44          * Concrete implementation of HTTP request management for OpenFGA API communication.
     45          *
     46          * This class provides the core HTTP communication layer for the OpenFGA SDK,
     47          * handling all aspects of request construction, execution, and response processing.
     48          * It integrates with PSR-7 HTTP message interfaces and PSR-18 HTTP clients to
     49          * provide a flexible, testable HTTP transport layer.
     50          *
     51          * The RequestManager manages:
     52          * - PSR-17 factory auto-discovery and configuration
     53          * - HTTP client configuration and request execution
     54          * - Authentication header management
     55          * - Request URL construction and routing
     56          * - Error response parsing and exception handling
     57          * - User-Agent header management for SDK identification
     58          *
     59          * The implementation uses lazy initialization for PSR components, automatically
     60          * discovering suitable implementations when not explicitly provided. This ensures
     61          * compatibility with a wide range of HTTP libraries while maintaining optimal
     62          * performance.
     63          *
     64          * @see RequestManagerInterface Request manager interface
     65          * @see ClientInterface PSR-18 HTTP client
     66          */
     67         final class RequestManager implements RequestManagerInterface
     68         {
     69             /**
     70              * The statuses that send a resendable request again, beside the 429 that sends any request again.
     71              */
     72             private const array RESENDABLE_RETRY_STATUSES = [408, 422, 502, 503, 504];
     73
     74             /**
     75              * The static Authorization header value, held so that only the request it is sent with reveals it, or null.
     76              */
     77             private readonly ?SensitiveParameterValue $authorizationHeader;
     78
     79             /**
     80              * Concurrent executor for parallel task execution.
     81              */
     82             private readonly ConcurrentExecutorInterface $concurrentExecutor;
     83
     84             /**
     85              * The most milliseconds one request may wait in all before resending refused responses, or null for no limit.
     86              */
     87             private readonly ?float $maxRetryAfterWaitMs;
     88
     89             /**
     90              * A WeakMap of the PSR-7 requests built by request() that may be sent again after a transport error.
     91              *
     92              * Each request carries its real headers, Authorization included, so the map is held where dumps cannot read it.
     93              */
     94             private readonly SensitiveParameterValue $resendable;
     95
     96             /**
     97              * A WeakMap of the PSR-7 requests built by request() whose refused responses are returned without a retry.
     98              *
     99              * It is held like the resendable requests, for the same reason.
    100              */
    101             private readonly SensitiveParameterValue $responsesNotRetried;
    102
    103             /**
    104              * Retry strategy for handling failures.
    105              */
    106             private readonly RetryStrategyInterface $retryStrategy;
    107
    108             /**
    109              * A WeakMap of the PSR-7 requests built by request() with the authentication service's Authorization header.
    110              *
    111              * Only these are given a fresh header when sent again, so the SDK's token never goes on a request
    112              * it did not build. It is held like the resendable requests, for the same reason.
    113              */
    114             private readonly SensitiveParameterValue $serviceAuthorized;
    115
    116             /**
    117              * The PSR-18 client, given or discovered on first use, held so that only the wrapper receives it, or null.
    118              */
    119             private ?SensitiveParameterValue $httpClient;
    120
    121             /**
    122              * HTTP client wrapper for making requests, given or built on first use, held like the PSR-18 client, or null.
    123              */
    124             private ?SensitiveParameterValue $httpClientWrapper;
    125
    126             /**
    127              * Create a new RequestManager for OpenFGA API communication.
    128              *
    129              * Constructs a request manager with the specified configuration for communicating
    130              * with the OpenFGA API. PSR components can be explicitly provided for testing
    131              * or specific HTTP client requirements, or left null for automatic discovery.
    132              *
    133              * @param string                              $url                   The base URL for the OpenFGA API endpoint
    134              * @param int                                 $maxRetries            Maximum number of retry attempts for failed requests
    135              * @param string|null                         $authorizationHeader   Optional Authorization header value for API authentication (deprecated - use authenticationService)
    136              * @param ClientInterface|null                $httpClient            Optional PSR-18 HTTP client, auto-discovered if not provided
    137              * @param ResponseFactoryInterface|null       $httpResponseFactory   Optional PSR-17 response factory, auto-discovered if not provided
    138              * @param StreamFactoryInterface|null         $httpStreamFactory     Optional PSR-17 stream factory, auto-discovered if not provided
    139              * @param RequestFactoryInterface|null        $httpRequestFactory    Optional PSR-17 request factory, auto-discovered if not provided
    140              * @param ?TelemetryInterface                 $telemetry
    141              * @param HttpClientInterface|null            $httpClientWrapper     Optional HTTP client wrapper
    142              * @param RetryStrategyInterface|null         $retryStrategy         Optional retry strategy
    143              * @param ConcurrentExecutorInterface|null    $concurrentExecutor    Optional concurrent executor
    144              * @param AuthenticationServiceInterface|null $authenticationService Optional authentication service for dynamic header resolution
    145              * @param float|null                          $maxRetryAfterWait     The most seconds one request may wait in all before resending refused responses (for example 2.0); null for no limit, and a negative or NaN value is treated as 0, which turns response retries off
    146              */
    147             public function __construct(
    148                 private readonly string $url,
    149                 private readonly int $maxRetries,
    150                 #[SensitiveParameter]
    151                 ?string $authorizationHeader = null,
    152                 #[SensitiveParameter]
    153                 ?ClientInterface $httpClient = null,
    154                 private ?ResponseFactoryInterface $httpResponseFactory = null,
    155                 private ?StreamFactoryInterface $httpStreamFactory = null,
    156                 private ?RequestFactoryInterface $httpRequestFactory = null,
    157                 private readonly ?TelemetryInterface $telemetry = null,
    158                 #[SensitiveParameter]
    159                 ?HttpClientInterface $httpClientWrapper = null,
    160                 ?RetryStrategyInterface $retryStrategy = null,
    161                 ?ConcurrentExecutorInterface $concurrentExecutor = null,
    162                 private readonly ?AuthenticationServiceInterface $authenticationService = null,
    163                 ?float $maxRetryAfterWait = null,
    164             ) {
+   165   599x          $this->authorizationHeader = null === $authorizationHeader
+   166   541x              ? null
+   167    59x              : new SensitiveParameterValue($authorizationHeader);
+   168   599x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
+   169   599x          $this->httpClientWrapper = null === $httpClientWrapper ? null : new SensitiveParameterValue($httpClientWrapper);
+   170   599x          $this->retryStrategy = $retryStrategy ?? new ExponentialBackoffRetryStrategy($this->maxRetries);
+   171   599x          $this->concurrentExecutor = $concurrentExecutor ?? new FiberConcurrentExecutor;
+   172   599x          $this->resendable = new SensitiveParameterValue(new WeakMap);
+   173   599x          $this->responsesNotRetried = new SensitiveParameterValue(new WeakMap);
+   174   599x          $this->serviceAuthorized = new SensitiveParameterValue(new WeakMap);
+   175   599x          $this->maxRetryAfterWaitMs = match (true) {
+   176   599x              null === $maxRetryAfterWait => null,
+   177    12x              is_nan($maxRetryAfterWait), 0.0 > $maxRetryAfterWait => 0.0,
+   178    10x              default => $maxRetryAfterWait * 1000.0,
+   179   599x          };
    180             }
    181
    182             /**
    183              * Describe the request manager for var_dump() and print_r() without revealing credentials.
    184              *
    185              * Only the base URL, the retry limit and whether a static Authorization header is
    186              * configured are shown. The header value, the HTTP client and the authentication
    187              * service are left out. dump(), var_export() and an (array) cast read the properties
    188              * directly: they see a SensitiveParameterValue in place of the header value, the
    189              * PSR-18 client, its wrapper and the requests kept for resending, and the other
    190              * collaborators as they are. serialize() of a request manager throws, because a
    191              * SensitiveParameterValue cannot be serialized.
    192              *
    193              * @return array{url: string, maxRetries: int, authorizationHeader: string|null} The base URL, the retry limit,
    194              *                                                                               and '[redacted]' or null for the
    195              *                                                                               static header
    196              */
    197             public function __debugInfo(): array
    198             {
+   199    37x          return [
+   200    37x              'url' => $this->url,
+   201    37x              'maxRetries' => $this->maxRetries,
+   202    37x              'authorizationHeader' => null === $this->authorizationHeader ? null : RequestRedactor::PLACEHOLDER,
+   203    37x          ];
    204             }
    205
    206             /**
    207              * @inheritDoc
    208              *
    209              * @throws InvalidArgumentException If message translation parameters are invalid
    210              * @throws ReflectionException      If exception location capture fails
    211              */
    212             #[Override]
    213             public static function handleResponseException(
    214                 ResponseInterface $response,
    215                 ?RequestInterface $request = null,
    216             ): never {
+   217   184x          $handles = [
+   218   184x              400 => NetworkError::Invalid,
+   219   184x              401 => NetworkError::Unauthenticated,
+   220   184x              403 => NetworkError::Forbidden,
+   221   184x              404 => NetworkError::UndefinedEndpoint,
+   222   184x              409 => NetworkError::Conflict,
+   223   184x              422 => NetworkError::Timeout,
+   224   184x              500 => NetworkError::Server,
+   225   184x          ];
    226
+   227   184x          if (isset($handles[$response->getStatusCode()])) {
+   228   135x              $error = self::parseError($response);
    229
+   230   135x              throw $handles[$response->getStatusCode()]->exception(request: $request, response: $response, context: ['%error%' => $error]);
    231                 }
    232
+   233    52x          throw NetworkError::Unexpected->exception(request: $request, response: $response, context: ['%error%' => Translator::trans(Messages::NETWORK_UNEXPECTED_STATUS, ['status_code' => $response->getStatusCode()])]);
    234             }
    235
    236             /**
    237              * Execute multiple tasks concurrently using Fibers.
    238              *
    239              * This method creates and manages Fibers for concurrent execution of the
    240              * provided tasks. It respects the maximum parallelism limit and efficiently
    241              * schedules fiber execution to maximize throughput.
    242              *
    243              * @param array<callable(): (FailureInterface|SuccessInterface)> $tasks               Array of tasks to execute concurrently
    244              * @param int                                                    $maxParallelRequests Maximum concurrent requests
    245              * @param bool                                                   $stopOnFirstError    Whether to stop on first error
    246              *
    247              * @throws Throwable If task execution fails
    248              *
    249              * @return array<FailureInterface|SuccessInterface> Results from all tasks in the same order as input
    250              */
    251             public function executeParallel(array $tasks, int $maxParallelRequests, bool $stopOnFirstError): array
    252             {
+   253   471x          if ([] === $tasks) {
+   254     1x              return [];
    255                 }
    256
    257                 // If no parallelism requested or only one task, execute sequentially
+   258   470x          if (1 >= $maxParallelRequests || 1 === count($tasks) || ! $this->concurrentExecutor->supportsConcurrency()) {
+   259   462x              return $this->executeSequential($tasks, $stopOnFirstError);
    260                 }
    261
    262                 // Use the concurrent executor for parallel execution
    263                 /** @var array<int, callable(): (FailureInterface|SuccessInterface)> $tasks */
+   264    10x          $results = $this->concurrentExecutor->executeParallel($tasks, $maxParallelRequests, $stopOnFirstError);
    265
    266                 // Convert any Throwables to Failure results
+   267    10x          return array_map(static function ($result): FailureInterface | SuccessInterface {
+   268    10x              if ($result instanceof Throwable) {
    269                         return new Failure($result);
    270                     }
    271
+   272    10x              return $result;
+   273    10x          }, $results);
    274             }
    275
    276             /**
    277              * @inheritDoc
    278              *
    279              * @throws InvalidArgumentException If message translation parameters are invalid
    280              * @throws LogicException           If the held HTTP client is not a PSR-18 client
    281              * @throws ReflectionException      If exception location capture fails
    282              */
    283             #[Override]
    284             public function getHttpClient(): ClientInterface
    285             {
+   286   493x          $httpClient = $this->httpClient();
    287
+   288   493x          if (! $httpClient instanceof ClientInterface) {
+   289    43x              $httpClient = Discover::httpClient();
    290
+   291    43x              if (null === $httpClient) {
+   292     2x                  throw ConfigurationError::HttpClientMissing->exception();
    293                     }
    294
+   295    41x              $this->httpClient = new SensitiveParameterValue($httpClient);
    296                 }
    297
+   298   491x          return $httpClient;
    299             }
    300
    301             /**
    302              * @inheritDoc
    303              *
    304              * @throws InvalidArgumentException If message translation parameters are invalid
    305              * @throws ReflectionException      If exception location capture fails
    306              */
    307             #[Override]
    308             public function getHttpRequestFactory(): RequestFactoryInterface
    309             {
+   310   493x          if (! $this->httpRequestFactory instanceof RequestFactoryInterface) {
+   311    42x              $httpRequestFactory = Discover::httpRequestFactory();
    312
+   313    42x              if (null === $httpRequestFactory) {
    314                         throw ConfigurationError::HttpRequestFactoryMissing->exception();
    315                     }
    316
+   317    42x              $this->httpRequestFactory = $httpRequestFactory;
    318                 }
    319
+   320   493x          return $this->httpRequestFactory;
    321             }
    322
    323             /**
    324              * @inheritDoc
    325              *
    326              * @throws InvalidArgumentException If message translation parameters are invalid
    327              * @throws ReflectionException      If exception location capture fails
    328              */
    329             #[Override]
    330             public function getHttpResponseFactory(): ResponseFactoryInterface
    331             {
+   332     1x          if (! $this->httpResponseFactory instanceof ResponseFactoryInterface) {
    333                     $httpResponseFactory = Discover::httpResponseFactory();
    334
    335                     if (null === $httpResponseFactory) {
    336                         throw ConfigurationError::HttpResponseFactoryMissing->exception();
    337                     }
    338
    339                     $this->httpResponseFactory = $httpResponseFactory;
    340                 }
    341
+   342     1x          return $this->httpResponseFactory;
    343             }
    344
    345             /**
    346              * @inheritDoc
    347              *
    348              * @throws InvalidArgumentException If message translation parameters are invalid
    349              * @throws ReflectionException      If exception location capture fails
    350              */
    351             #[Override]
    352             public function getHttpStreamFactory(): StreamFactoryInterface
    353             {
+   354   520x          if (! $this->httpStreamFactory instanceof StreamFactoryInterface) {
+   355    42x              $httpStreamFactory = Discover::httpStreamFactory();
    356
+   357    42x              if (null === $httpStreamFactory) {
    358                         throw ConfigurationError::HttpStreamFactoryMissing->exception();
    359                     }
    360
+   361    42x              $this->httpStreamFactory = $httpStreamFactory;
    362                 }
    363
+   364   520x          return $this->httpStreamFactory;
    365             }
    366
    367             /**
    368              * @inheritDoc
    369              *
    370              * @throws AuthenticationException  If the PSR-7 library rejects the Authorization header value: the SDK's, or
    371              *                                  the request context's own when the SDK has none
    372              * @throws InvalidArgumentException If message translation parameters are invalid
    373              * @throws ReflectionException      If exception location capture fails
    374              * @throws Throwable                If authentication header retrieval fails
    375              */
    376             #[Override]
    377             public function request(ClientRequestInterface $request): RequestInterface
    378             {
+   379   519x          $context = $request->getRequest($this->getHttpStreamFactory());
    380
+   381   519x          $method = $context->getMethod();
+   382   519x          $uri = $context->getUrl();
+   383   519x          $headers = $context->getHeaders();
+   384   519x          $body = $context->getBody();
    385
+   386   519x          if ($context->useApiUrl()) {
+   387   518x              $uri = $this->url . '/' . trim($uri, '/');
    388                 }
    389
+   390   519x          $headers['User-Agent'] = sprintf('openfga-sdk php/%s', Client::VERSION);
+   391   519x          $headers['Content-Type'] ??= 'application/json';
    392
    393                 // Try to get authorization header from authentication service first, then fall back to static header
+   394   519x          $authHeader = null;
    395
+   396   519x          if ($this->authenticationService instanceof AuthenticationServiceInterface) {
+   397   412x              $authHeader = $this->authenticationService->getAuthorizationHeader(
+   398   412x                  $this->getHttpStreamFactory(),
+   399   412x                  $this->sendAuthenticationRequest(...),
+   400   412x              );
    401                 }
    402
+   403   461x          $fromService = null !== $authHeader;
+   404   461x          $authHeader ??= $this->authorizationHeader();
    405
+   406   461x          $built = $this->getHttpRequestFactory()->createRequest(
+   407   461x              method: $method->value,
+   408   461x              uri: $uri,
+   409   461x          );
    410
+   411   461x          foreach ($headers as $name => $value) {
+   412   461x              if (0 === strcasecmp($name, 'Authorization')) {
+   413     6x                  $authHeader ??= $value;
    414
+   415     6x                  continue;
    416                     }
    417
+   418   461x              $built = $built->withHeader($name, $value);
    419                 }
    420
+   421   461x          if (null !== $authHeader) {
+   422   124x              $built = self::withAuthorization($built, $authHeader);
    423                 }
    424
+   425   456x          if ($body instanceof StreamInterface) {
+   426   228x              $built = $built->withBody($body);
    427                 }
    428
+   429   456x          if ($context->isResendable()) {
+   430   325x              $resendable = $this->resendable();
+   431   325x              $resendable[$built] = true;
    432                 }
    433
+   434   456x          if (! $context->retriesResponses()) {
+   435    80x              $responsesNotRetried = $this->responsesNotRetried();
+   436    80x              $responsesNotRetried[$built] = true;
    437                 }
    438
+   439   456x          if ($fromService) {
+   440    84x              $serviceAuthorized = $this->serviceAuthorized();
+   441    84x              $serviceAuthorized[$built] = true;
    442                 }
    443
+   444   456x          return $built;
    445             }
    446
    447             /**
    448              * @inheritDoc
    449              *
    450              * @throws InvalidArgumentException If message translation parameters are invalid
    451              * @throws ReflectionException      If exception location capture fails
    452              * @throws Throwable                If the request fails and cannot be recovered
    453              */
    454             #[Override]
    455             public function send(#[SensitiveParameter] RequestInterface $request): ResponseInterface
    456             {
+   457   425x          return $this->sendPrepared(
+   458   425x              RequestRedactor::request($request),
+   459   425x              new SensitiveParameterValue($request),
+   460   425x              $this->resendable()->offsetExists($request),
+   461   425x              ! $this->responsesNotRetried()->offsetExists($request),
+   462   425x              $this->serviceAuthorized()->offsetExists($request),
+   463   425x          );
    464             }
    465
    466             /**
    467              * Send requests built by request() at once, each exactly once.
    468              *
    469              * Use it to send a group of independent requests, such as the chunks of a
    470              * non-transactional write, concurrently through an HTTPlug async client. Check
    471              * sendsConcurrently() first. A telemetry span is opened for every request, with
    472              * its redacted copy, before any is sent, and each is closed with its result once
    473              * all of them have settled. Nothing is retried, neither after a transport failure
    474              * nor after a refused response such as a 429: each response comes back as it
    475              * arrived, whatever its status, for the caller to judge. Whatever the HTTP client
    476              * throws for a request becomes the same Request failure send() builds, carrying
    477              * the redacted request, the class name and cut message of what was thrown, and
    478              * never the throwable itself. A telemetry provider that throws fails only that
    479              * request in the same way; if it throws while opening a span, that request is
    480              * not sent.
    481              *
    482              * @internal Only HttpService calls this, to send the chunks of a write concurrently
    483              *
    484              * @param list<RequestInterface> $requests The requests to send, each as request() built it
    485              *
    486              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    487              * @throws InvalidArgumentException If message translation parameters are invalid
    488              * @throws LogicException           If the HTTP client cannot send asynchronously; check sendsConcurrently() first
    489              * @throws ReflectionException      If exception location capture fails
    490              *
    491              * @return list<NetworkException|ResponseInterface> Each request's response, or its Request failure, in request order
    492              */
    493             public function sendAll(#[SensitiveParameter] array $requests): array
    494             {
+   495    29x          $wrapper = $this->asyncWrapper();
    496
+   497    29x          if (! $wrapper instanceof PsrHttpClient) {
+   498     1x              throw new LogicException("sendAll() needs an HTTP client that implements HTTPlug's HttpAsyncClient; check sendsConcurrently() first.");
    499                 }
    500
+   501    28x          $results = [];
+   502    28x          $opened = [];
+   503    28x          $sending = [];
    504
+   505    28x          foreach ($requests as $index => $request) {
+   506    26x              $safe = RequestRedactor::request($request);
    507
    508                     try {
+   509    26x                  $opened[] = [$index, $safe, $this->telemetry?->startHttpRequest($safe)];
+   510    26x                  $sending[] = $request;
+   511     1x              } catch (Throwable $throwable) {
+   512     1x                  $results[$index] = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    513                     }
    514                 }
    515
+   516    28x          foreach ($wrapper->sendAll($sending) as $position => $outcome) {
+   517    26x              [$index, $safe, $span] = $opened[$position];
+   518    26x              $results[$index] = $this->closeSpan($safe, $span, $outcome);
    519                 }
    520
+   521    28x          ksort($results);
    522
+   523    28x          return array_values($results);
    524             }
    525
    526             /**
    527              * Tell whether sendAll() can send requests concurrently.
    528              *
    529              * True when the HTTP client wrapper is the SDK's own PsrHttpClient and the PSR-18
    530              * client it holds also implements HTTPlug's HttpAsyncClient. A custom wrapper never
    531              * sends concurrently.
    532              *
    533              * @internal Only HttpService calls this, to choose between send() and sendAll()
    534              *
    535              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    536              * @throws InvalidArgumentException If message translation parameters are invalid
    537              * @throws LogicException           If a held HTTP client or wrapper has the wrong type
    538              * @throws ReflectionException      If exception location capture fails
    539              *
    540              * @return bool True when sendAll() may be called
    541              */
    542             public function sendsConcurrently(): bool
    543             {
+   544    28x          return $this->asyncWrapper() instanceof PsrHttpClient;
    545             }
    546
    547             /**
    548              * Tell whether a response refuses a request that may be sent again.
    549              *
    550              * @param  ResponseInterface $response   The response to the request (for example a 429)
    551              * @param  bool              $resendable Whether the request is safe to repeat
    552              * @return bool              True for a 429, or for a 408, 422, 502, 503 or 504 to a resendable request
    553              */
    554             private static function isRefused(ResponseInterface $response, bool $resendable): bool
    555             {
+   556    79x          $status = $response->getStatusCode();
    557
+   558    79x          return 429 === $status || ($resendable && in_array($status, self::RESENDABLE_RETRY_STATUSES, true));
    559             }
    560
    561             /**
    562              * Parse error information from an HTTP error response.
    563              *
    564              * Extracts and processes error information from the response body of failed
    565              * HTTP requests. This method attempts to parse JSON error responses from the
    566              * OpenFGA API and falls back to raw response content or generic error messages
    567              * when structured error data is unavailable.
    568              *
    569              * The method handles various error response formats:
    570              * - JSON responses with string error messages
    571              * - JSON responses with structured error objects
    572              * - Plain text error responses
    573              * - Empty or malformed response bodies
    574              *
    575              * This error information is used to provide meaningful error messages in
    576              * exception contexts, helping developers understand and resolve API issues.
    577              * Text longer than 8 KiB is cut to 8 KiB.
    578              *
    579              * @param  ResponseInterface $response The HTTP error response to parse
    580              * @return string            A human-readable error message extracted from the response, or 'Unknown error' if no error information is available
    581              */
    582             private static function parseError(ResponseInterface $response): string
    583             {
+   584   135x          $error = '';
    585
    586                 try {
+   587   135x              $error = trim((string) $response->getBody());
    588
    589                     /** @var mixed $decoded */
+   590   135x              $decoded = json_decode($error, true, 512, JSON_THROW_ON_ERROR);
    591
+   592   124x              return ErrorText::cut(is_string($decoded) ? $decoded : $error);
+   593    11x          } catch (Exception) {
+   594    11x              if ('' !== $error) {
+   595     4x                  return ErrorText::cut($error);
    596                     }
    597                 }
    598
+   599     7x          return 'Unknown error';
    600             }
    601
    602             /**
    603              * Put an Authorization header on a request.
    604              *
    605              * @param RequestInterface $request The request to carry the header
    606              * @param string           $header  The header value (for example 'Bearer abc')
    607              *
    608              * @throws AuthenticationException  If the PSR-7 library rejects the value, such as a token with a line break
    609              * @throws InvalidArgumentException If message translation parameters are invalid
    610              * @throws ReflectionException      If exception location capture fails
    611              *
    612              * @return RequestInterface The request with the header set
    613              */
    614             private static function withAuthorization(
    615                 #[SensitiveParameter]
    616                 RequestInterface $request,
    617                 #[SensitiveParameter]
    618                 string $header,
    619             ): RequestInterface {
    620                 try {
+   621   124x              return $request->withHeader('Authorization', $header);
+   622     5x          } catch (Throwable $thrown) {
+   623     5x              throw AuthenticationError::TokenInvalid->exception(context: ['exception' => $thrown::class]);
    624                 }
    625             }
    626
    627             /**
    628              * Read the HTTP client wrapper when it can send concurrently.
    629              *
    630              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    631              * @throws InvalidArgumentException If message translation parameters are invalid
    632              * @throws LogicException           If a held HTTP client or wrapper has the wrong type
    633              * @throws ReflectionException      If exception location capture fails
    634              *
    635              * @return PsrHttpClient|null The wrapper when it is a PsrHttpClient that sends concurrently, or null
    636              */
    637             private function asyncWrapper(): ?PsrHttpClient
    638             {
+   639    36x          $wrapper = $this->getHttpClientWrapper();
    640
+   641    35x          return $wrapper instanceof PsrHttpClient && $wrapper->sendsConcurrently() ? $wrapper : null;
    642             }
    643
    644             /**
    645              * Read the static Authorization header value out of its SensitiveParameterValue.
    646              *
    647              * @throws LogicException If the held value is not a string
    648              *
    649              * @return string|null The header value given to the constructor (for example 'Bearer abc'), or null for none
    650              */
    651             private function authorizationHeader(): ?string
    652             {
+   653   375x          return null === $this->authorizationHeader ? null : HeldValue::string($this->authorizationHeader);
    654             }
    655
    656             /**
    657              * Close a request's telemetry span with what came back for it, and turn a throw into a Request failure.
    658              *
    659              * @param RequestInterface            $safe    The request with its credentials redacted
    660              * @param object|null                 $span    The span startHttpRequest() opened for the request
    661              * @param ResponseInterface|Throwable $outcome The response, or what the HTTP client threw for the request, which
    662              *                                             may hold the real request
    663              *
    664              * @throws InvalidArgumentException If message translation parameters are invalid
    665              * @throws ReflectionException      If exception location capture fails
    666              *
    667              * @return NetworkException|ResponseInterface The response, or the Request failure the span was closed with
    668              */
    669             private function closeSpan(
    670                 RequestInterface $safe,
    671                 ?object $span,
    672                 #[SensitiveParameter]
    673                 ResponseInterface | Throwable $outcome,
    674             ): NetworkException | ResponseInterface {
+   675    26x          if ($outcome instanceof Throwable) {
+   676     5x              $outcome = $this->requestFailure($safe, $outcome::class, $outcome->getMessage());
    677                 }
    678
    679                 try {
+   680    26x              $this->telemetry?->endHttpRequest(
+   681    26x                  $span,
+   682    26x                  $outcome instanceof ResponseInterface ? $outcome : null,
+   683    26x                  $outcome instanceof NetworkException ? $outcome : null,
+   684    26x              );
+   685     1x          } catch (Throwable $throwable) {
+   686     1x              return $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    687                 }
    688
+   689    26x          return $outcome;
    690             }
    691
    692             /**
    693              * Execute a single HTTP request without retry logic.
    694              *
    695              * Performs the actual HTTP request using the configured PSR-18 client. This
    696              * method is called once without a retry strategy, or by the retry strategy for
    697              * each attempt. Whatever the HTTP client throws may hold the real request, in a
    698              * property or in its trace, so every throwable is replaced by a Request failure
    699              * carrying the redacted copy, the original class name and its cut message before
    700              * telemetry or the retry strategy sees it.
    701              *
    702              * @param RequestInterface        $safe The request with its credentials redacted, given to telemetry
    703              * @param SensitiveParameterValue $real The request as it is sent on the wire
    704              *
    705              * @throws InvalidArgumentException If message translation parameters are invalid
    706              * @throws NetworkException         When the HTTP client throws anything at all
    707              * @throws ReflectionException      If exception location capture fails
    708              *
    709              * @return ResponseInterface The HTTP response
    710              */
    711             private function executeRequest(RequestInterface $safe, SensitiveParameterValue $real): ResponseInterface
    712             {
+   713   458x          $span = $this->telemetry?->startHttpRequest($safe);
    714
    715                 try {
+   716   458x              $response = $this->getHttpClientWrapper()->send(HeldValue::request($real));
+   717   349x              $this->telemetry?->endHttpRequest($span, $response);
    718
+   719   349x              return $response;
+   720   116x          } catch (Throwable $throwable) {
+   721   116x              $failure = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    722
+   723   116x              $this->telemetry?->endHttpRequest($span, null, $failure);
    724
+   725   116x              throw $failure;
    726                 }
    727             }
    728
    729             /**
    730              * Execute tasks sequentially without Fibers.
    731              *
    732              * @param  array<callable(): (FailureInterface|SuccessInterface)> $tasks            Array of tasks to execute
    733              * @param  bool                                                   $stopOnFirstError Whether to stop on first error
    734              * @return array<FailureInterface|SuccessInterface>
    735              */
    736             private function executeSequential(array $tasks, bool $stopOnFirstError): array
    737             {
+   738   462x          $results = [];
    739
+   740   462x          foreach ($tasks as $task) {
    741                     try {
+   742   462x                  $result = $task();
+   743   462x                  $results[] = $result;
    744
    745                         // Stop if we encounter an error and stopOnFirstError is enabled
+   746   462x                  if ($stopOnFirstError && $result instanceof FailureInterface) {
+   747   462x                      break;
    748                         }
    749                     } catch (Throwable $throwable) {
    750                         $results[] = new Failure($throwable);
    751
    752                         if ($stopOnFirstError) {
    753                             break;
    754                         }
    755                     }
    756                 }
    757
+   758   462x          return $results;
    759             }
    760
    761             /**
    762              * Execute a single HTTP request with retry logic.
    763              *
    764              * Handles the execution of a single HTTP request, applying retry logic
    765              * based on the configured maxRetries setting. A request that is not
    766              * resendable is attempted once after a transport error and never reaches
    767              * the retry strategy's execute(), because the server may already have
    768              * applied it. This method provides a unified execution path for both
    769              * single and concurrent requests.
    770              *
    771              * A response the server refused is answered by sending the request again: a
    772              * 429 for any request that retries responses, and a 408, 422, 502, 503 or 504
    773              * for one that is also resendable. Before each retry the refused response's body
    774              * is closed without being read, and the wait is what its `Retry-After` header
    775              * asks, or else the retry strategy's getRetryDelay() for the number of sends so
    776              * far, never more than 30 seconds. Transport retries and response retries share
    777              * one budget, so the request is sent at most maxRetries + 1 times in all. The
    778              * last response is returned as it arrived. Since the waits can outlast a token,
    779              * a request that request() built with the authentication service's Authorization
    780              * header carries the header the service gives at that moment when it is sent
    781              * again after a refused response. Any other request is sent again as it is.
    782              *
    783              * When a limit on waiting is set, the refused response is returned instead of
    784              * waiting once the next wait would take this request's total wait past it. A
    785              * limit of 0 returns the first refused response. Transport retries are not
    786              * counted against the limit.
    787              *
    788              * A NetworkException, including one a retry strategy throws, and an
    789              * AuthenticationException from fetching that header, are rethrown as they are;
    790              * anything else the retry strategy or telemetry throws becomes a Request
    791              * failure that names its class and cut message but does not chain it.
    792              *
    793              * @param RequestInterface        $safe                 The request with its credentials redacted, given to
    794              *                                                      telemetry, the retry strategy and exceptions
    795              * @param SensitiveParameterValue $real                 The request as it is sent on the wire
    796              * @param bool                    $resendable           Whether the request may be sent again after a transport
    797              *                                                      error or a 408, 422, 502, 503 or 504
    798              * @param bool                    $retryResponses       Whether the request may be sent again after a refused
    799              *                                                      response
    800              * @param bool                    $refreshAuthorization Whether a retry after a refused response carries a fresh
    801              *                                                      Authorization header (true only for a request request()
    802              *                                                      built with the authentication service's header)
    803              *
    804              * @throws ClientThrowable
    805              * @throws InvalidArgumentException
    806              * @throws NetworkException         If the request fails after all retries
    807              * @throws ReflectionException
    808              *
    809              * @return ResponseInterface The HTTP response
    810              */
    811             private function executeSingleRequest(
    812                 RequestInterface $safe,
    813                 SensitiveParameterValue $real,
    814                 bool $resendable,
    815                 bool $retryResponses,
    816                 bool $refreshAuthorization,
    817             ): ResponseInterface {
+   818   458x          $sends = 0;
+   819   458x          $waited = 0;
    820
    821                 try {
+   822   458x              while (true) {
+   823   458x                  $response = $this->transmit($safe, $real, $resendable, $sends);
    824
+   825   349x                  if ($sends > $this->maxRetries || ! $retryResponses || ! self::isRefused($response, $resendable)) {
+   826   340x                      return $response;
    827                         }
    828
+   829    50x                  $wait = RetryAfter::milliseconds($response)
+   830    22x                      ?? RetryAfter::cap($this->retryStrategy->getRetryDelay($sends));
+   831    50x                  $waited += $wait;
    832
+   833    50x                  if ($this->waitsTooLong($waited)) {
+   834     9x                      return $response;
    835                         }
    836
+   837    43x                  $response->getBody()->close();
+   838    43x                  usleep($wait * 1000);
    839
+   840    43x                  if ($refreshAuthorization) {
+   841     1x                      $real = $this->withCurrentAuthorization($real);
    842                         }
    843                     }
+   844   111x          } catch (AuthenticationException | NetworkException $exception) {
+   845   111x              throw $exception;
    846                 } catch (Throwable $throwable) {
    847                     throw $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    848                 }
    849             }
    850
    851             /**
    852              * Get the HTTP client wrapper, creating it lazily if needed.
    853              *
    854              * @throws ClientThrowable
    855              * @throws InvalidArgumentException
    856              * @throws LogicException
    857              * @throws ReflectionException
    858              *
    859              * @return HttpClientInterface The HTTP client wrapper
    860              */
    861             private function getHttpClientWrapper(): HttpClientInterface
    862             {
+   863   492x          $wrapper = $this->httpClientWrapper();
    864
+   865   492x          if (! $wrapper instanceof HttpClientInterface) {
+   866   492x              $wrapper = new PsrHttpClient($this->getHttpClient());
+   867   490x              $this->httpClientWrapper = new SensitiveParameterValue($wrapper);
    868                 }
    869
+   870   490x          return $wrapper;
    871             }
    872
    873             /**
    874              * Read the PSR-18 client out of its SensitiveParameterValue.
    875              *
    876              * @throws LogicException If the held value is not a PSR-18 client
    877              *
    878              * @return ClientInterface|null The client given to the constructor or discovered, or null before discovery
    879              */
    880             private function httpClient(): ?ClientInterface
    881             {
+   882   493x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
    883             }
    884
    885             /**
    886              * Read the HTTP client wrapper out of its SensitiveParameterValue.
    887              *
    888              * @throws LogicException If the held value is not an HttpClientInterface
    889              *
    890              * @return HttpClientInterface|null The wrapper given to the constructor or built, or null before it is built
    891              */
    892             private function httpClientWrapper(): ?HttpClientInterface
    893             {
+   894   492x          return null === $this->httpClientWrapper ? null : HeldValue::httpClient($this->httpClientWrapper);
    895             }
    896
    897             /**
    898              * Build the exception for a request the HTTP client could not send.
    899              *
    900              * The exception carries the redacted request, the failure's message cut to 8 KiB and
    901              * the class name of what was thrown. It takes them as strings and never the throwable
    902              * itself, so its own trace cannot hold the HTTP client's exception, which may hold the
    903              * real request, credentials included.
    904              *
    905              * @param RequestInterface $safe    The request with its credentials redacted
    906              * @param string           $class   The class of what was thrown
    907              *                                  (for example 'GuzzleHttp\Exception\ConnectException')
    908              * @param string           $message The message of what was thrown (for example 'Connection refused')
    909              *
    910              * @throws InvalidArgumentException If message translation parameters are invalid
    911              * @throws ReflectionException      If exception location capture fails
    912              *
    913              * @return NetworkException A Request failure whose context holds `message` and `exception`
    914              */
    915             private function requestFailure(RequestInterface $safe, string $class, string $message): NetworkException
    916             {
+   917   122x          return NetworkError::Request->exception(request: $safe, context: [
+   918   122x              'message' => Translator::trans(Messages::NETWORK_ERROR, ['message' => ErrorText::cut($message)]),
+   919   122x              'exception' => $class,
+   920   122x          ]);
    921             }
    922
    923             /**
    924              * Read the map of resendable requests out of its SensitiveParameterValue.
    925              *
    926              * @throws LogicException If the held value is not a WeakMap
    927              *
    928              * @return WeakMap<object, mixed> The requests built by request() that may be sent again, each mapped to true
    929              */
    930             private function resendable(): WeakMap
    931             {
+   932   438x          if ($this->resendable->getValue() instanceof WeakMap) {
+   933   438x              return $this->resendable->getValue();
    934                 }
    935
    936                 throw new LogicException('The resendable requests must be held in a WeakMap.');
    937             }
    938
    939             /**
    940              * Read the map of requests whose refused responses are not retried out of its SensitiveParameterValue.
    941              *
    942              * @throws LogicException If the held value is not a WeakMap
    943              *
    944              * @return WeakMap<object, mixed> The requests built by request() from a context that does not retry responses,
    945              *                                each mapped to true
    946              */
    947             private function responsesNotRetried(): WeakMap
    948             {
+   949   440x          if ($this->responsesNotRetried->getValue() instanceof WeakMap) {
+   950   440x              return $this->responsesNotRetried->getValue();
    951                 }
    952
    953                 throw new LogicException('The requests whose responses are not retried must be held in a WeakMap.');
    954             }
    955
    956             /**
    957              * Send a token request built by an authentication strategy.
    958              *
    959              * The request is built from the context exactly as given (method, URL, headers
    960              * and body) and sent through the HTTP client, with the usual retry policy when
    961              * the context says it may be resent. It bypasses HttpService, so it never
    962              * reaches the request events or getLastRequest(), and it never carries the
    963              * Authorization header. The retry strategy, telemetry and any exception
    964              * receive a copy without its body, which holds the client secret.
    965              *
    966              * @param RequestContext $context The token request built by the authentication strategy
    967              *
    968              * @throws ClientThrowable          If a PSR-17 factory or the HTTP client is not available
    969              * @throws InvalidArgumentException If message translation parameters are invalid
    970              * @throws ReflectionException      If exception location capture fails
    971              * @throws Throwable                If the request fails and cannot be recovered
    972              *
    973              * @return ResponseInterface The issuer's response, whatever its status
    974              */
    975             private function sendAuthenticationRequest(#[SensitiveParameter] RequestContext $context): ResponseInterface
    976             {
+   977    61x          $request = $this->getHttpRequestFactory()->createRequest(
+   978    61x              method: $context->getMethod()->value,
+   979    61x              uri: $context->getUrl(),
+   980    61x          );
    981
+   982    61x          foreach ($context->getHeaders() as $name => $value) {
+   983    59x              $request = $request->withHeader($name, $value);
    984                 }
    985
+   986    61x          $body = $context->getBody();
    987
+   988    61x          if ($body instanceof StreamInterface) {
+   989    59x              $request = $request->withBody($body);
    990                 }
    991
+   992    61x          return $this->sendPrepared(
+   993    61x              RequestRedactor::withoutBody($request, $this->getHttpStreamFactory()),
+   994    61x              new SensitiveParameterValue($request),
+   995    61x              $context->isResendable(),
+   996    61x              $context->retriesResponses(),
+   997    61x              false,
+   998    61x          );
    999             }
   1000
   1001             /**
   1002              * Send a request whose real copy is hidden from traces and dumps.
   1003              *
   1004              * Every frame and closure below this point receives the redacted copy for
   1005              * telemetry, the retry strategy and exceptions, and the real request only
   1006              * wrapped in a SensitiveParameterValue, which is unwrapped solely for the
   1007              * PSR-18 client.
   1008              *
   1009              * @param RequestInterface        $safe                 The request with its credentials redacted
   1010              * @param SensitiveParameterValue $real                 The request as it is sent on the wire
   1011              * @param bool                    $resendable           Whether the request may be sent again after a transport
   1012              *                                                      error or a 408, 422, 502, 503 or 504
   1013              * @param bool                    $retryResponses       Whether the request may be sent again after a refused
   1014              *                                                      response
   1015              * @param bool                    $refreshAuthorization Whether a retry after a refused response carries a fresh
   1016              *                                                      Authorization header (true only for a request request()
   1017              *                                                      built with the authentication service's header)
   1018              *
   1019              * @throws InvalidArgumentException If message translation parameters are invalid
   1020              * @throws ReflectionException      If exception location capture fails
   1021              * @throws Throwable                If the request fails and cannot be recovered
   1022              *
   1023              * @return ResponseInterface The HTTP response
   1024              */
   1025             private function sendPrepared(
   1026                 RequestInterface $safe,
   1027                 SensitiveParameterValue $real,
   1028                 bool $resendable,
   1029                 bool $retryResponses,
   1030                 bool $refreshAuthorization,
   1031             ): ResponseInterface {
+  1032   458x          $task = function () use (
+  1033   458x              $safe,
+  1034   458x              $real,
+  1035   458x              $resendable,
+  1036   458x              $retryResponses,
+  1037   458x              $refreshAuthorization,
+  1038   458x          ): FailureInterface | SuccessInterface {
   1039                     try {
+  1040   458x                  $response = $this->executeSingleRequest(
+  1041   458x                      $safe,
+  1042   458x                      $real,
+  1043   458x                      $resendable,
+  1044   458x                      $retryResponses,
+  1045   458x                      $refreshAuthorization,
+  1046   458x                  );
   1047
+  1048   349x                  return new Success($response);
+  1049   111x              } catch (Throwable $throwable) {
+  1050   111x                  return new Failure($throwable);
   1051                     }
+  1052   458x          };
   1053
+  1054   458x          $results = $this->executeParallel([$task], 1, true);
   1055
+  1056   458x          if (! isset($results[0])) {
   1057                     $context = ['message' => 'No result returned from request execution'];
   1058
   1059                     throw new NetworkException(kind: NetworkError::Unexpected, context: $context);
   1060                 }
   1061
+  1062   458x          $result = $results[0];
   1063
+  1064   458x          if ($result instanceof FailureInterface) {
+  1065   111x              throw $result->err();
   1066                 }
   1067
   1068                 /** @var ResponseInterface */
+  1069   349x          return $result->unwrap();
   1070             }
   1071
   1072             /**
   1073              * Read the map of requests that carry the authentication service's header out of its SensitiveParameterValue.
   1074              *
   1075              * @throws LogicException If the held value is not a WeakMap
   1076              *
   1077              * @return WeakMap<object, mixed> The requests built by request() with the authentication service's
   1078              *                                Authorization header, each mapped to true
   1079              */
   1080             private function serviceAuthorized(): WeakMap
   1081             {
+  1082   430x          if ($this->serviceAuthorized->getValue() instanceof WeakMap) {
+  1083   430x              return $this->serviceAuthorized->getValue();
   1084                 }
   1085
   1086                 throw new LogicException('The requests that carry the service header must be held in a WeakMap.');
   1087             }
   1088
   1089             /**
   1090              * Send a request once, or through the retry strategy when it may be resent after a transport error.
   1091              *
   1092              * The retry strategy is given only the retries left of the request's budget, as
   1093              * `max_retries` in its config, and every send it makes is counted against that
   1094              * budget.
   1095              *
   1096              * @param RequestInterface        $safe       The request with its credentials redacted, given to telemetry
   1097              *                                            and the retry strategy
   1098              * @param SensitiveParameterValue $real       The request as it is sent on the wire
   1099              * @param bool                    $resendable Whether the retry strategy may send the request again
   1100              * @param int                     $sends      The number of times the request has been sent so far, raised by
   1101              *                                            one for each send made here
   1102              *
   1103              * @throws Throwable If the request fails and the retry strategy does not recover it
   1104              *
   1105              * @return ResponseInterface The HTTP response, whatever its status
   1106              */
   1107             private function transmit(
   1108                 RequestInterface $safe,
   1109                 SensitiveParameterValue $real,
   1110                 bool $resendable,
   1111                 int &$sends,
   1112             ): ResponseInterface {
+  1113   458x          $retriesLeft = $this->maxRetries - $sends;
   1114
+  1115   458x          if (0 >= $retriesLeft || ! $resendable) {
+  1116   349x              ++$sends;
   1117
+  1118   349x              return $this->executeRequest($safe, $real);
   1119                 }
   1120
+  1121   128x          return $this->retryStrategy->execute(
+  1122   128x              function () use ($safe, $real, &$sends): ResponseInterface {
+  1123   128x                  ++$sends;
   1124
+  1125   128x                  return $this->executeRequest($safe, $real);
+  1126   128x              },
+  1127   128x              ['request' => $safe, 'max_retries' => $retriesLeft],
+  1128   128x          );
   1129             }
   1130
   1131             /**
   1132              * Whether waiting the given total before the next response retry would pass the limit on waiting.
   1133              *
   1134              * With no limit nothing is too long. A limit of 0 makes every response retry too long, even one
   1135              * that would not wait at all.
   1136              *
   1137              * @param  int  $waited The milliseconds this request will have waited in all once the next wait ends
   1138              * @return bool True when the refused response should be returned instead of waiting and resending
   1139              */
   1140             private function waitsTooLong(int $waited): bool
   1141             {
+  1142    50x          return null !== $this->maxRetryAfterWaitMs
+  1143    50x              && (0.0 === $this->maxRetryAfterWaitMs || $this->maxRetryAfterWaitMs < $waited);
   1144             }
   1145
   1146             /**
   1147              * Give a request the Authorization header the authentication service gives now.
   1148              *
   1149              * A token can expire while a refused request waits to be sent again, so the
   1150              * header is asked for again, which refreshes the token when it is due. Without
   1151              * an authentication service, or when it gives no header, the request is kept
   1152              * as it is, with the header it was built with.
   1153              *
   1154              * @param SensitiveParameterValue $real The request as it is sent on the wire
   1155              *
   1156              * @throws AuthenticationException  If no usable header can be produced, or the PSR-7 library rejects it
   1157              * @throws ClientThrowable          If a PSR-17 factory is not available
   1158              * @throws InvalidArgumentException If message translation parameters are invalid
   1159              * @throws ReflectionException      If exception location capture fails
   1160              * @throws Throwable                If the token request fails
   1161              *
   1162              * @return SensitiveParameterValue The request to send next, held like the one given
   1163              */
   1164             private function withCurrentAuthorization(SensitiveParameterValue $real): SensitiveParameterValue
   1165             {
+  1166     1x          if (! $this->authenticationService instanceof AuthenticationServiceInterface) {
   1167                     return $real;
   1168                 }
   1169
+  1170     1x          $header = $this->authenticationService->getAuthorizationHeader(
+  1171     1x              $this->getHttpStreamFactory(),
+  1172     1x              $this->sendAuthenticationRequest(...),
+  1173     1x          );
   1174
+  1175     1x          if (null === $header) {
   1176                     return $real;
   1177                 }
   1178
+  1179     1x          return new SensitiveParameterValue(self::withAuthorization(HeldValue::request($real), $header));
   1180             }
   1181         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

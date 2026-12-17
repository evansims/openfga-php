[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestManager.php`

# `src/Network/RequestManager.php`

**100.0%** of lines covered: 304 of 304.

[View on GitHub](https://github.com/evansims/openfga-php/blob/ce7156f901bbe67b6e38e62557bc5abd44cbb4e1/src/Network/RequestManager.php) at `ce7156f`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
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
      7         use const JSON_THROW_ON_ERROR;
      8         use const PHP_URL_PATH;
      9
     10         use InvalidArgumentException;
     11         use JsonException;
     12         use LogicException;
     13         use OpenFGA\{Client, Messages};
     14         use OpenFGA\Exceptions\{
     15             AuthenticationError,
     16             AuthenticationException,
     17             ConfigurationError,
     18             ConfigurationException,
     19             NetworkError,
     20             NetworkException,
     21         };
     22         use OpenFGA\Exceptions\ClientThrowable;
     23         use OpenFGA\Observability\TelemetryInterface;
     24         use OpenFGA\Requests\RequestInterface as ClientRequestInterface;
     25         use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
     26         use OpenFGA\Services\AuthenticationServiceInterface;
     27         use OpenFGA\Translation\Translator;
     28         use Override;
     29         use Psr\Http\Client\ClientInterface;
     30         use Psr\Http\Message\{RequestFactoryInterface, RequestInterface, ResponseFactoryInterface, ResponseInterface, StreamFactoryInterface, StreamInterface};
     31         use PsrDiscovery\Discover;
     32         use ReflectionException;
     33         use SensitiveParameter;
     34         use SensitiveParameterValue;
     35         use Throwable;
     36         use WeakMap;
     37
     38         use function array_key_exists;
     39         use function count;
     40         use function hrtime;
     41         use function in_array;
     42         use function is_array;
     43         use function is_nan;
     44         use function is_string;
     45         use function parse_url;
     46         use function sprintf;
     47         use function strcasecmp;
     48
     49         /**
     50          * Concrete implementation of HTTP request management for OpenFGA API communication.
     51          *
     52          * This class provides the core HTTP communication layer for the OpenFGA SDK,
     53          * handling all aspects of request construction, execution, and response processing.
     54          * It integrates with PSR-7 HTTP message interfaces and PSR-18 HTTP clients to
     55          * provide a flexible, testable HTTP transport layer.
     56          *
     57          * The RequestManager manages:
     58          * - PSR-17 factory auto-discovery and configuration
     59          * - HTTP client configuration and request execution
     60          * - Authentication header management
     61          * - Request URL construction and routing
     62          * - Error response parsing and exception handling
     63          * - User-Agent header management for SDK identification
     64          *
     65          * The implementation uses lazy initialization for PSR components, automatically
     66          * discovering suitable implementations when not explicitly provided. This ensures
     67          * compatibility with a wide range of HTTP libraries while maintaining optimal
     68          * performance.
     69          *
     70          * @see RequestManagerInterface Request manager interface
     71          * @see ClientInterface PSR-18 HTTP client
     72          */
     73         final class RequestManager implements RequestManagerInterface
     74         {
     75             /**
     76              * The statuses that send a resendable request again, beside the 429 that sends any request again.
     77              */
     78             private const array RESENDABLE_RETRY_STATUSES = [408, 422, 502, 503, 504];
     79
     80             /**
     81              * The static Authorization header value, held so that only the request it is sent with reveals it, or null.
     82              */
     83             private readonly ?SensitiveParameterValue $authorizationHeader;
     84
     85             /**
     86              * Concurrent executor for parallel task execution.
     87              */
     88             private readonly ConcurrentExecutorInterface $concurrentExecutor;
     89
     90             /**
     91              * The most milliseconds one request may wait in all before resending refused responses, or null for no limit.
     92              */
     93             private readonly ?float $maxRetryAfterWaitMs;
     94
     95             /**
     96              * A WeakMap of the PSR-7 requests built by request() that may be sent again after a transport error.
     97              *
     98              * Each request carries its real headers, Authorization included, so the map is held where dumps cannot read it.
     99              */
    100             private readonly SensitiveParameterValue $resendable;
    101
    102             /**
    103              * A WeakMap of the PSR-7 requests built by request() whose refused responses are returned without a retry.
    104              *
    105              * It is held like the resendable requests, for the same reason.
    106              */
    107             private readonly SensitiveParameterValue $responsesNotRetried;
    108
    109             /**
    110              * Retry strategy for handling failures.
    111              */
    112             private readonly RetryStrategyInterface $retryStrategy;
    113
    114             /**
    115              * A WeakMap of the PSR-7 requests built by request() with the authentication service's Authorization header.
    116              *
    117              * Only these are given a fresh header when sent again, so the SDK's token never goes on a request
    118              * it did not build. It is held like the resendable requests, for the same reason.
    119              */
    120             private readonly SensitiveParameterValue $serviceAuthorized;
    121
    122             /**
    123              * The PSR-18 client, given or discovered on first use, held so that only the wrapper receives it, or null.
    124              */
    125             private ?SensitiveParameterValue $httpClient;
    126
    127             /**
    128              * HTTP client wrapper for making requests, given or built on first use, held like the PSR-18 client, or null.
    129              */
    130             private ?SensitiveParameterValue $httpClientWrapper;
    131
    132             /**
    133              * Create a new RequestManager for OpenFGA API communication.
    134              *
    135              * Constructs a request manager with the specified configuration for communicating
    136              * with the OpenFGA API. PSR components can be explicitly provided for testing
    137              * or specific HTTP client requirements, or left null for automatic discovery.
    138              *
    139              * @param string                              $url                   The base URL for the OpenFGA API endpoint
    140              * @param int                                 $maxRetries            Maximum number of retry attempts for failed requests
    141              * @param string|null                         $authorizationHeader   Optional Authorization header value for API authentication (deprecated - use authenticationService)
    142              * @param ClientInterface|null                $httpClient            Optional PSR-18 HTTP client, auto-discovered if not provided
    143              * @param ResponseFactoryInterface|null       $httpResponseFactory   Optional PSR-17 response factory, auto-discovered if not provided
    144              * @param StreamFactoryInterface|null         $httpStreamFactory     Optional PSR-17 stream factory, auto-discovered if not provided
    145              * @param RequestFactoryInterface|null        $httpRequestFactory    Optional PSR-17 request factory, auto-discovered if not provided
    146              * @param ?TelemetryInterface                 $telemetry
    147              * @param HttpClientInterface|null            $httpClientWrapper     Optional HTTP client wrapper
    148              * @param RetryStrategyInterface|null         $retryStrategy         Optional retry strategy
    149              * @param ConcurrentExecutorInterface|null    $concurrentExecutor    Optional concurrent executor
    150              * @param AuthenticationServiceInterface|null $authenticationService Optional authentication service for dynamic header resolution
    151              * @param float|null                          $maxRetryAfterWait     The most seconds one request may wait in all before resending refused responses (for example 2.0); null for no limit, and a negative or NaN value is treated as 0, which turns response retries off
    152              */
    153             public function __construct(
    154                 private readonly string $url,
    155                 private readonly int $maxRetries,
    156                 #[SensitiveParameter]
    157                 ?string $authorizationHeader = null,
    158                 #[SensitiveParameter]
    159                 ?ClientInterface $httpClient = null,
    160                 private ?ResponseFactoryInterface $httpResponseFactory = null,
    161                 private ?StreamFactoryInterface $httpStreamFactory = null,
    162                 private ?RequestFactoryInterface $httpRequestFactory = null,
    163                 private readonly ?TelemetryInterface $telemetry = null,
    164                 #[SensitiveParameter]
    165                 ?HttpClientInterface $httpClientWrapper = null,
    166                 ?RetryStrategyInterface $retryStrategy = null,
    167                 ?ConcurrentExecutorInterface $concurrentExecutor = null,
    168                 private readonly ?AuthenticationServiceInterface $authenticationService = null,
    169                 ?float $maxRetryAfterWait = null,
    170             ) {
+   171   890x          $this->authorizationHeader = null === $authorizationHeader
+   172   832x              ? null
+   173    59x              : new SensitiveParameterValue($authorizationHeader);
+   174   890x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
+   175   890x          $this->httpClientWrapper = null === $httpClientWrapper ? null : new SensitiveParameterValue($httpClientWrapper);
+   176   890x          $this->retryStrategy = $retryStrategy ?? new ExponentialBackoffRetryStrategy($this->maxRetries);
+   177   890x          $this->concurrentExecutor = $concurrentExecutor ?? new FiberConcurrentExecutor;
+   178   890x          $this->resendable = new SensitiveParameterValue(new WeakMap);
+   179   890x          $this->responsesNotRetried = new SensitiveParameterValue(new WeakMap);
+   180   890x          $this->serviceAuthorized = new SensitiveParameterValue(new WeakMap);
+   181   890x          $this->maxRetryAfterWaitMs = match (true) {
+   182   890x              null === $maxRetryAfterWait => null,
+   183    12x              is_nan($maxRetryAfterWait), 0.0 > $maxRetryAfterWait => 0.0,
+   184    10x              default => $maxRetryAfterWait * 1000.0,
+   185   890x          };
    186             }
    187
    188             /**
    189              * Describe the request manager for var_dump() and print_r() without revealing credentials.
    190              *
    191              * Only the base URL, the retry limit and whether a static Authorization header is
    192              * configured are shown. The header value, the HTTP client and the authentication
    193              * service are left out. dump(), var_export() and an (array) cast read the properties
    194              * directly: they see a SensitiveParameterValue in place of the header value, the
    195              * PSR-18 client, its wrapper and the requests kept for resending, and the other
    196              * collaborators as they are. serialize() of a request manager throws, because a
    197              * SensitiveParameterValue cannot be serialized.
    198              *
    199              * @return array{url: string, maxRetries: int, authorizationHeader: string|null} The base URL, the retry limit,
    200              *                                                                               and '[redacted]' or null for the
    201              *                                                                               static header
    202              */
    203             public function __debugInfo(): array
    204             {
+   205    37x          return [
+   206    37x              'url' => $this->url,
+   207    37x              'maxRetries' => $this->maxRetries,
+   208    37x              'authorizationHeader' => null === $this->authorizationHeader ? null : RequestRedactor::PLACEHOLDER,
+   209    37x          ];
    210             }
    211
    212             /**
    213              * @inheritDoc
    214              *
    215              * @throws InvalidArgumentException If message translation parameters are invalid
    216              * @throws ReflectionException      If exception location capture fails
    217              */
    218             #[Override]
    219             public static function handleResponseException(
    220                 ResponseInterface $response,
    221                 ?RequestInterface $request = null,
    222             ): never {
+   223   236x          $handles = [
+   224   236x              400 => NetworkError::Invalid,
+   225   236x              401 => NetworkError::Unauthenticated,
+   226   236x              403 => NetworkError::Forbidden,
+   227   236x              404 => NetworkError::UndefinedEndpoint,
+   228   236x              409 => NetworkError::Conflict,
+   229   236x              422 => NetworkError::Timeout,
+   230   236x              500 => NetworkError::Server,
+   231   236x          ];
    232
+   233   236x          $status = $response->getStatusCode();
+   234   236x          $kind = $handles[$status] ?? NetworkError::Unexpected;
+   235   236x          $fallback = isset($handles[$status])
+   236   181x              ? 'Unknown error'
+   237    58x              : Translator::trans(Messages::NETWORK_UNEXPECTED_STATUS, ['status_code' => $status]);
    238
+   239   236x          throw $kind->exception(request: $request, response: $response, context: self::parseError($response, $fallback));
    240             }
    241
    242             /**
    243              * Read the path of the base URL every API request is sent under.
    244              *
    245              * @internal Only HttpService calls this, to name the operation a request path addresses
    246              *
    247              * @return string The base URL's path (for example '/fga' for 'https://gw.example/fga'), or '' when it has none
    248              */
    249             public function basePath(): string
    250             {
+   251   605x          $path = parse_url($this->url, PHP_URL_PATH);
    252
+   253   605x          return is_string($path) ? $path : '';
    254             }
    255
    256             /**
    257              * Execute multiple tasks concurrently using Fibers.
    258              *
    259              * This method creates and manages Fibers for concurrent execution of the
    260              * provided tasks. It respects the maximum parallelism limit and efficiently
    261              * schedules fiber execution to maximize throughput.
    262              *
    263              * @param array<callable(): (FailureInterface|SuccessInterface)> $tasks               Array of tasks to execute concurrently
    264              * @param int                                                    $maxParallelRequests Maximum concurrent requests
    265              * @param bool                                                   $stopOnFirstError    Whether to stop on first error
    266              *
    267              * @throws Throwable If task execution fails
    268              *
    269              * @return array<FailureInterface|SuccessInterface> Results from all tasks in the same order as input
    270              */
    271             public function executeParallel(array $tasks, int $maxParallelRequests, bool $stopOnFirstError): array
    272             {
+   273   725x          if ([] === $tasks) {
+   274     1x              return [];
    275                 }
    276
    277                 // If no parallelism requested or only one task, execute sequentially
+   278   724x          if (1 >= $maxParallelRequests || 1 === count($tasks) || ! $this->concurrentExecutor->supportsConcurrency()) {
+   279   716x              return $this->executeSequential($tasks, $stopOnFirstError);
    280                 }
    281
    282                 // Use the concurrent executor for parallel execution
    283                 /** @var array<int, callable(): (FailureInterface|SuccessInterface)> $tasks */
+   284    10x          $results = $this->concurrentExecutor->executeParallel($tasks, $maxParallelRequests, $stopOnFirstError);
    285
    286                 // Convert any Throwables to Failure results
+   287    10x          return array_map(static function ($result): FailureInterface | SuccessInterface {
+   288    10x              if ($result instanceof Throwable) {
    289                         return new Failure($result);
    290                     }
    291
+   292    10x              return $result;
+   293    10x          }, $results);
    294             }
    295
    296             /**
    297              * @inheritDoc
    298              *
    299              * @throws InvalidArgumentException If message translation parameters are invalid
    300              * @throws LogicException           If the held HTTP client is not a PSR-18 client
    301              * @throws ReflectionException      If exception location capture fails
    302              */
    303             #[Override]
    304             public function getHttpClient(): ClientInterface
    305             {
+   306   751x          $httpClient = $this->httpClient();
    307
+   308   751x          if (! $httpClient instanceof ClientInterface) {
+   309    46x              $httpClient = Discover::httpClient();
    310
+   311    46x              if (null === $httpClient) {
+   312     5x                  throw ConfigurationError::HttpClientMissing->exception();
    313                     }
    314
+   315    41x              $this->httpClient = new SensitiveParameterValue($httpClient);
    316                 }
    317
+   318   746x          return $httpClient;
    319             }
    320
    321             /**
    322              * @inheritDoc
    323              *
    324              * @throws InvalidArgumentException If message translation parameters are invalid
    325              * @throws ReflectionException      If exception location capture fails
    326              */
    327             #[Override]
    328             public function getHttpRequestFactory(): RequestFactoryInterface
    329             {
+   330   751x          if (! $this->httpRequestFactory instanceof RequestFactoryInterface) {
+   331    44x              $httpRequestFactory = Discover::httpRequestFactory();
    332
+   333    44x              if (null === $httpRequestFactory) {
    334                         throw ConfigurationError::HttpRequestFactoryMissing->exception();
    335                     }
    336
+   337    44x              $this->httpRequestFactory = $httpRequestFactory;
    338                 }
    339
+   340   751x          return $this->httpRequestFactory;
    341             }
    342
    343             /**
    344              * @inheritDoc
    345              *
    346              * @throws InvalidArgumentException If message translation parameters are invalid
    347              * @throws ReflectionException      If exception location capture fails
    348              */
    349             #[Override]
    350             public function getHttpResponseFactory(): ResponseFactoryInterface
    351             {
+   352     1x          if (! $this->httpResponseFactory instanceof ResponseFactoryInterface) {
    353                     $httpResponseFactory = Discover::httpResponseFactory();
    354
    355                     if (null === $httpResponseFactory) {
    356                         throw ConfigurationError::HttpResponseFactoryMissing->exception();
    357                     }
    358
    359                     $this->httpResponseFactory = $httpResponseFactory;
    360                 }
    361
+   362     1x          return $this->httpResponseFactory;
    363             }
    364
    365             /**
    366              * @inheritDoc
    367              *
    368              * @throws InvalidArgumentException If message translation parameters are invalid
    369              * @throws ReflectionException      If exception location capture fails
    370              */
    371             #[Override]
    372             public function getHttpStreamFactory(): StreamFactoryInterface
    373             {
+   374   778x          if (! $this->httpStreamFactory instanceof StreamFactoryInterface) {
+   375    44x              $httpStreamFactory = Discover::httpStreamFactory();
    376
+   377    44x              if (null === $httpStreamFactory) {
    378                         throw ConfigurationError::HttpStreamFactoryMissing->exception();
    379                     }
    380
+   381    44x              $this->httpStreamFactory = $httpStreamFactory;
    382                 }
    383
+   384   778x          return $this->httpStreamFactory;
    385             }
    386
    387             /**
    388              * @inheritDoc
    389              *
    390              * @throws AuthenticationException  If the PSR-7 library rejects the Authorization header value: the SDK's, or
    391              *                                  the request context's own when the SDK has none
    392              * @throws InvalidArgumentException If message translation parameters are invalid
    393              * @throws ReflectionException      If exception location capture fails
    394              * @throws Throwable                If authentication header retrieval fails
    395              */
    396             #[Override]
    397             public function request(ClientRequestInterface $request): RequestInterface
    398             {
+   399   777x          $context = $request->getRequest($this->getHttpStreamFactory());
    400
+   401   777x          $method = $context->getMethod();
+   402   777x          $uri = $context->getUrl();
+   403   777x          $headers = $context->getHeaders();
+   404   777x          $body = $context->getBody();
    405
+   406   777x          if ($context->useApiUrl()) {
+   407   775x              $uri = $this->url . '/' . trim($uri, '/');
    408                 }
    409
+   410   777x          $headers['User-Agent'] = sprintf('openfga-sdk php/%s', Client::VERSION);
+   411   777x          $headers['Content-Type'] ??= 'application/json';
    412
    413                 // Try to get authorization header from authentication service first, then fall back to static header
+   414   777x          $authHeader = null;
    415
+   416   777x          if ($this->authenticationService instanceof AuthenticationServiceInterface) {
+   417   465x              $authHeader = $this->authenticationService->getAuthorizationHeader(
+   418   465x                  $this->getHttpStreamFactory(),
+   419   465x                  $this->sendAuthenticationRequest(...),
+   420   465x              );
    421                 }
    422
+   423   718x          $fromService = null !== $authHeader;
+   424   718x          $authHeader ??= $this->authorizationHeader();
    425
+   426   718x          $built = $this->getHttpRequestFactory()->createRequest(
+   427   718x              method: $method->value,
+   428   718x              uri: $uri,
+   429   718x          );
    430
+   431   718x          foreach ($headers as $name => $value) {
+   432   718x              if (0 === strcasecmp($name, 'Authorization')) {
+   433     6x                  $authHeader ??= $value;
    434
+   435     6x                  continue;
    436                     }
    437
+   438   718x              $built = $built->withHeader($name, $value);
    439                 }
    440
+   441   718x          if (null !== $authHeader) {
+   442   124x              $built = self::withAuthorization($built, $authHeader);
    443                 }
    444
+   445   713x          if ($body instanceof StreamInterface) {
+   446   376x              $built = $built->withBody($body);
    447                 }
    448
+   449   713x          if ($context->isResendable()) {
+   450   543x              $resendable = $this->resendable();
+   451   543x              $resendable[$built] = true;
    452                 }
    453
+   454   713x          if (! $context->retriesResponses()) {
+   455    80x              $responsesNotRetried = $this->responsesNotRetried();
+   456    80x              $responsesNotRetried[$built] = true;
    457                 }
    458
+   459   713x          if ($fromService) {
+   460    84x              $serviceAuthorized = $this->serviceAuthorized();
+   461    84x              $serviceAuthorized[$built] = true;
    462                 }
    463
+   464   713x          return $built;
    465             }
    466
    467             /**
    468              * @inheritDoc
    469              *
    470              * @throws ConfigurationException   If no PSR-18 HTTP client was given and none can be discovered
    471              * @throws InvalidArgumentException If message translation parameters are invalid
    472              * @throws ReflectionException      If exception location capture fails
    473              * @throws Throwable                If the request fails and cannot be recovered
    474              */
    475             #[Override]
    476             public function send(#[SensitiveParameter] RequestInterface $request): ResponseInterface
    477             {
+   478   682x          return $this->sendPrepared(
+   479   682x              RequestRedactor::request($request),
+   480   682x              new SensitiveParameterValue($request),
+   481   682x              $this->resendable()->offsetExists($request),
+   482   682x              ! $this->responsesNotRetried()->offsetExists($request),
+   483   682x              $this->serviceAuthorized()->offsetExists($request),
+   484   682x          );
    485             }
    486
    487             /**
    488              * Send requests built by request() at once, each exactly once.
    489              *
    490              * Use it to send a group of independent requests, such as the chunks of a
    491              * non-transactional write, concurrently through an HTTPlug async client. Check
    492              * sendsConcurrently() first. A telemetry span is opened for every request, with
    493              * its redacted copy, before any is sent, and each is closed with its result once
    494              * all of them have settled. Nothing is retried, neither after a transport failure
    495              * nor after a refused response such as a 429: each response comes back as it
    496              * arrived, whatever its status, for the caller to judge. Whatever the HTTP client
    497              * throws for a request becomes the same Request failure send() builds, carrying
    498              * the redacted request, the class name and cut message of what was thrown, and
    499              * never the throwable itself. A telemetry provider that throws fails only that
    500              * request in the same way; if it throws while opening a span, that request is
    501              * not sent.
    502              *
    503              * @internal Only HttpService calls this, to send the chunks of a write concurrently
    504              *
    505              * @param list<RequestInterface> $requests The requests to send, each as request() built it
    506              *
    507              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    508              * @throws InvalidArgumentException If message translation parameters are invalid
    509              * @throws LogicException           If the HTTP client cannot send asynchronously; check sendsConcurrently() first
    510              * @throws ReflectionException      If exception location capture fails
    511              *
    512              * @return list<NetworkException|ResponseInterface> Each request's response, or its Request failure, in request order
    513              */
    514             public function sendAll(#[SensitiveParameter] array $requests): array
    515             {
+   516    29x          $wrapper = $this->asyncWrapper();
    517
+   518    29x          if (! $wrapper instanceof PsrHttpClient) {
+   519     1x              throw new LogicException("sendAll() needs an HTTP client that implements HTTPlug's HttpAsyncClient; check sendsConcurrently() first.");
    520                 }
    521
+   522    28x          $results = [];
+   523    28x          $opened = [];
+   524    28x          $sending = [];
    525
+   526    28x          foreach ($requests as $index => $request) {
+   527    26x              $safe = RequestRedactor::request($request);
    528
    529                     try {
+   530    26x                  $opened[] = [$index, $safe, $this->telemetry?->startHttpRequest($safe)];
+   531    26x                  $sending[] = $request;
+   532     1x              } catch (Throwable $throwable) {
+   533     1x                  $results[$index] = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    534                     }
    535                 }
    536
+   537    28x          foreach ($wrapper->sendAll($sending) as $position => $outcome) {
+   538    26x              [$index, $safe, $span] = $opened[$position];
+   539    26x              $results[$index] = $this->closeSpan($safe, $span, $outcome);
    540                 }
    541
+   542    28x          ksort($results);
    543
+   544    28x          return array_values($results);
    545             }
    546
    547             /**
    548              * Tell whether sendAll() can send requests concurrently.
    549              *
    550              * True when the HTTP client wrapper is the SDK's own PsrHttpClient and the PSR-18
    551              * client it holds also implements HTTPlug's HttpAsyncClient. A custom wrapper never
    552              * sends concurrently.
    553              *
    554              * @internal Only HttpService calls this, to choose between send() and sendAll()
    555              *
    556              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    557              * @throws InvalidArgumentException If message translation parameters are invalid
    558              * @throws LogicException           If a held HTTP client or wrapper has the wrong type
    559              * @throws ReflectionException      If exception location capture fails
    560              *
    561              * @return bool True when sendAll() may be called
    562              */
    563             public function sendsConcurrently(): bool
    564             {
+   565    28x          return $this->asyncWrapper() instanceof PsrHttpClient;
    566             }
    567
    568             /**
    569              * Tell whether a response refuses a request that may be sent again.
    570              *
    571              * @param  ResponseInterface $response   The response to the request (for example a 429)
    572              * @param  bool              $resendable Whether the request is safe to repeat
    573              * @return bool              True for a 429, or for a 408, 422, 502, 503 or 504 to a resendable request
    574              */
    575             private static function isRefused(ResponseInterface $response, bool $resendable): bool
    576             {
+   577    86x          $status = $response->getStatusCode();
    578
+   579    86x          return 429 === $status || ($resendable && in_array($status, self::RESENDABLE_RETRY_STATUSES, true));
    580             }
    581
    582             /**
    583              * Read the server's error message and error code from an HTTP error response.
    584              *
    585              * OpenFGA answers an error with a JSON object such as
    586              * {"code":"validation_error","message":"invalid relation: nope"}. The message goes under
    587              * `error` and the code under `code`, the code only when it is a string. When the message is
    588              * missing, blank or not a string, `error` holds the code instead, or else the response's
    589              * reason phrase (for example 'Bad Request'), or else the fallback. A body that is a JSON
    590              * string gives that string, and any other body, including a JSON object with neither a
    591              * message nor a code, gives itself as it is under `error`, with no `code`. An empty body
    592              * gives the fallback. Text longer than 8 KiB is cut to 8 KiB.
    593              *
    594              * @param  ResponseInterface                   $response The HTTP error response to read
    595              * @param  string                              $fallback The text for an empty body, or for an error with no
    596              *                                                       message, no code and no reason phrase (for example
    597              *                                                       'Unknown error')
    598              * @return array{error: string, code?: string} The server's message under error, and its code under code
    599              */
    600             private static function parseError(ResponseInterface $response, string $fallback): array
    601             {
+   602   236x          $body = trim((string) $response->getBody());
    603
+   604   236x          if ('' === $body) {
+   605    13x              return ['error' => $fallback];
    606                 }
    607
    608                 try {
    609                     /** @var mixed $decoded */
+   610   223x              $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
+   611     5x          } catch (JsonException) {
+   612     5x              return ['error' => ErrorText::cut($body)];
    613                 }
    614
+   615   218x          if (is_string($decoded)) {
+   616     3x              return ['error' => ErrorText::cut($decoded)];
    617                 }
    618
+   619   215x          if (! is_array($decoded) || (! array_key_exists('message', $decoded) && ! array_key_exists('code', $decoded))) {
+   620    38x              return ['error' => ErrorText::cut($body)];
    621                 }
    622
+   623   177x          $message = isset($decoded['message']) && is_string($decoded['message']) ? $decoded['message'] : '';
+   624   177x          $code = isset($decoded['code']) && is_string($decoded['code']) ? $decoded['code'] : null;
+   625   177x          $reason = $response->getReasonPhrase();
    626
+   627   177x          $error = ['error' => ErrorText::cut(match (true) {
+   628   177x              '' !== trim($message) => $message,
+   629     8x              null !== $code && '' !== trim($code) => $code,
+   630     4x              '' !== $reason => $reason,
+   631   177x              default => $fallback,
+   632   177x          })];
    633
+   634   177x          if (null !== $code) {
+   635   173x              $error['code'] = ErrorText::cut($code);
    636                 }
    637
+   638   177x          return $error;
    639             }
    640
    641             /**
    642              * Put an Authorization header on a request.
    643              *
    644              * @param RequestInterface $request The request to carry the header
    645              * @param string           $header  The header value (for example 'Bearer abc')
    646              *
    647              * @throws AuthenticationException  If the PSR-7 library rejects the value, such as a token with a line break
    648              * @throws InvalidArgumentException If message translation parameters are invalid
    649              * @throws ReflectionException      If exception location capture fails
    650              *
    651              * @return RequestInterface The request with the header set
    652              */
    653             private static function withAuthorization(
    654                 #[SensitiveParameter]
    655                 RequestInterface $request,
    656                 #[SensitiveParameter]
    657                 string $header,
    658             ): RequestInterface {
    659                 try {
+   660   124x              return $request->withHeader('Authorization', $header);
+   661     5x          } catch (Throwable $thrown) {
+   662     5x              throw AuthenticationError::TokenInvalid->exception(context: ['exception' => $thrown::class]);
    663                 }
    664             }
    665
    666             /**
    667              * Read the HTTP client wrapper when it can send concurrently.
    668              *
    669              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    670              * @throws InvalidArgumentException If message translation parameters are invalid
    671              * @throws LogicException           If a held HTTP client or wrapper has the wrong type
    672              * @throws ReflectionException      If exception location capture fails
    673              *
    674              * @return PsrHttpClient|null The wrapper when it is a PsrHttpClient that sends concurrently, or null
    675              */
    676             private function asyncWrapper(): ?PsrHttpClient
    677             {
+   678    36x          $wrapper = $this->getHttpClientWrapper();
    679
+   680    35x          return $wrapper instanceof PsrHttpClient && $wrapper->sendsConcurrently() ? $wrapper : null;
    681             }
    682
    683             /**
    684              * Read the static Authorization header value out of its SensitiveParameterValue.
    685              *
    686              * @throws LogicException If the held value is not a string
    687              *
    688              * @return string|null The header value given to the constructor (for example 'Bearer abc'), or null for none
    689              */
    690             private function authorizationHeader(): ?string
    691             {
+   692   632x          return null === $this->authorizationHeader ? null : HeldValue::string($this->authorizationHeader);
    693             }
    694
    695             /**
    696              * Close a request's telemetry span with what came back for it, and turn a throw into a Request failure.
    697              *
    698              * @param RequestInterface            $safe    The request with its credentials redacted
    699              * @param object|null                 $span    The span startHttpRequest() opened for the request
    700              * @param ResponseInterface|Throwable $outcome The response, or what the HTTP client threw for the request, which
    701              *                                             may hold the real request
    702              *
    703              * @throws InvalidArgumentException If message translation parameters are invalid
    704              * @throws ReflectionException      If exception location capture fails
    705              *
    706              * @return NetworkException|ResponseInterface The response, or the Request failure the span was closed with
    707              */
    708             private function closeSpan(
    709                 RequestInterface $safe,
    710                 ?object $span,
    711                 #[SensitiveParameter]
    712                 ResponseInterface | Throwable $outcome,
    713             ): NetworkException | ResponseInterface {
+   714    26x          if ($outcome instanceof Throwable) {
+   715     5x              $outcome = $this->requestFailure($safe, $outcome::class, $outcome->getMessage());
    716                 }
    717
    718                 try {
+   719    26x              $this->telemetry?->endHttpRequest(
+   720    26x                  $span,
+   721    26x                  $outcome instanceof ResponseInterface ? $outcome : null,
+   722    26x                  $outcome instanceof NetworkException ? $outcome : null,
+   723    26x              );
+   724     1x          } catch (Throwable $throwable) {
+   725     1x              return $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    726                 }
    727
+   728    26x          return $outcome;
    729             }
    730
    731             /**
    732              * Execute a single HTTP request without retry logic.
    733              *
    734              * Performs the actual HTTP request using the configured PSR-18 client. This
    735              * method is called once without a retry strategy, or by the retry strategy for
    736              * each attempt. Whatever the HTTP client throws may hold the real request, in a
    737              * property or in its trace, so every throwable is replaced by a Request failure
    738              * carrying the redacted copy, the original class name and its cut message before
    739              * telemetry or the retry strategy sees it.
    740              *
    741              * @param RequestInterface        $safe The request with its credentials redacted, given to telemetry
    742              * @param SensitiveParameterValue $real The request as it is sent on the wire
    743              *
    744              * @throws InvalidArgumentException If message translation parameters are invalid
    745              * @throws NetworkException         When the HTTP client throws anything at all
    746              * @throws ReflectionException      If exception location capture fails
    747              *
    748              * @return ResponseInterface The HTTP response
    749              */
    750             private function executeRequest(RequestInterface $safe, SensitiveParameterValue $real): ResponseInterface
    751             {
+   752   712x          $span = $this->telemetry?->startHttpRequest($safe);
    753
    754                 try {
+   755   712x              $response = $this->getHttpClientWrapper()->send(HeldValue::request($real));
+   756   604x              $this->telemetry?->endHttpRequest($span, $response);
    757
+   758   604x              return $response;
+   759   118x          } catch (Throwable $throwable) {
+   760   118x              $failure = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    761
+   762   118x              $this->telemetry?->endHttpRequest($span, null, $failure);
    763
+   764   118x              throw $failure;
    765                 }
    766             }
    767
    768             /**
    769              * Execute tasks sequentially without Fibers.
    770              *
    771              * @param  array<callable(): (FailureInterface|SuccessInterface)> $tasks            Array of tasks to execute
    772              * @param  bool                                                   $stopOnFirstError Whether to stop on first error
    773              * @return array<FailureInterface|SuccessInterface>
    774              */
    775             private function executeSequential(array $tasks, bool $stopOnFirstError): array
    776             {
+   777   716x          $results = [];
    778
+   779   716x          foreach ($tasks as $task) {
    780                     try {
+   781   716x                  $result = $task();
+   782   716x                  $results[] = $result;
    783
    784                         // Stop if we encounter an error and stopOnFirstError is enabled
+   785   716x                  if ($stopOnFirstError && $result instanceof FailureInterface) {
+   786   716x                      break;
    787                         }
    788                     } catch (Throwable $throwable) {
    789                         $results[] = new Failure($throwable);
    790
    791                         if ($stopOnFirstError) {
    792                             break;
    793                         }
    794                     }
    795                 }
    796
+   797   716x          return $results;
    798             }
    799
    800             /**
    801              * Execute a single HTTP request with retry logic.
    802              *
    803              * Handles the execution of a single HTTP request, applying retry logic
    804              * based on the configured maxRetries setting. A request that is not
    805              * resendable is attempted once after a transport error and never reaches
    806              * the retry strategy's execute(), because the server may already have
    807              * applied it. This method provides a unified execution path for both
    808              * single and concurrent requests.
    809              *
    810              * A response the server refused is answered by sending the request again: a
    811              * 429 for any request that retries responses, and a 408, 422, 502, 503 or 504
    812              * for one that is also resendable. Before each retry the refused response's body
    813              * is closed without being read, and the wait is what its `Retry-After` header
    814              * asks, or else the retry strategy's getRetryDelay() for the number of sends so
    815              * far, never more than 30 seconds. Each retry after a refused response is reported
    816              * to telemetry with that wait before the wait begins, and anything telemetry throws
    817              * while it records the retry is dropped. Transport retries and response retries share
    818              * one budget, so the request is sent at most maxRetries + 1 times in all. The
    819              * last response is returned as it arrived. Since the waits can outlast a token,
    820              * a request that request() built with the authentication service's Authorization
    821              * header carries the header the service gives at that moment when it is sent
    822              * again after a refused response. Any other request is sent again as it is.
    823              *
    824              * When a limit on waiting is set, the refused response is returned instead of
    825              * waiting once the next wait would take this request's total wait past it. A
    826              * limit of 0 returns the first refused response. Transport retries are not
    827              * counted against the limit.
    828              *
    829              * A NetworkException, including one a retry strategy throws, and an
    830              * AuthenticationException from fetching that header, are rethrown as they are;
    831              * anything else the retry strategy, or telemetry while it records an HTTP span,
    832              * throws becomes a Request failure that names its class and cut message but does
    833              * not chain it.
    834              *
    835              * @param RequestInterface        $safe                 The request with its credentials redacted, given to
    836              *                                                      telemetry, the retry strategy and exceptions
    837              * @param SensitiveParameterValue $real                 The request as it is sent on the wire
    838              * @param bool                    $resendable           Whether the request may be sent again after a transport
    839              *                                                      error or a 408, 422, 502, 503 or 504
    840              * @param bool                    $retryResponses       Whether the request may be sent again after a refused
    841              *                                                      response
    842              * @param bool                    $refreshAuthorization Whether a retry after a refused response carries a fresh
    843              *                                                      Authorization header (true only for a request request()
    844              *                                                      built with the authentication service's header)
    845              *
    846              * @throws ClientThrowable
    847              * @throws InvalidArgumentException
    848              * @throws NetworkException         If the request fails after all retries
    849              * @throws ReflectionException
    850              *
    851              * @return ResponseInterface The HTTP response
    852              */
    853             private function executeSingleRequest(
    854                 RequestInterface $safe,
    855                 SensitiveParameterValue $real,
    856                 bool $resendable,
    857                 bool $retryResponses,
    858                 bool $refreshAuthorization,
    859             ): ResponseInterface {
+   860   712x          $sends = 0;
+   861   712x          $waited = 0;
    862
    863                 try {
+   864   712x              while (true) {
+   865   712x                  $response = $this->transmit($safe, $real, $resendable, $sends);
    866
+   867   604x                  if ($sends > $this->maxRetries || ! $retryResponses || ! self::isRefused($response, $resendable)) {
+   868   595x                      return $response;
    869                         }
    870
+   871    54x                  $wait = RetryAfter::milliseconds($response)
+   872    22x                      ?? RetryAfter::cap($this->retryStrategy->getRetryDelay($sends));
+   873    54x                  $waited += $wait;
    874
+   875    54x                  if ($this->waitsTooLong($waited)) {
+   876     9x                      return $response;
    877                         }
    878
+   879    47x                  $this->recordRetry($safe, $sends + 1, static fn (): int => $wait, null);
+   880    47x                  $response->getBody()->close();
+   881    47x                  usleep($wait * 1000);
    882
+   883    47x                  if ($refreshAuthorization) {
+   884     1x                      $real = $this->withCurrentAuthorization($real);
    885                         }
    886                     }
+   887   110x          } catch (AuthenticationException | NetworkException $exception) {
+   888   110x              throw $exception;
    889                 } catch (Throwable $throwable) {
    890                     throw $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    891                 }
    892             }
    893
    894             /**
    895              * Get the HTTP client wrapper, creating it lazily if needed.
    896              *
    897              * @throws ClientThrowable
    898              * @throws InvalidArgumentException
    899              * @throws LogicException
    900              * @throws ReflectionException
    901              *
    902              * @return HttpClientInterface The HTTP client wrapper
    903              */
    904             private function getHttpClientWrapper(): HttpClientInterface
    905             {
+   906   750x          $wrapper = $this->httpClientWrapper();
    907
+   908   750x          if (! $wrapper instanceof HttpClientInterface) {
+   909   750x              $wrapper = new PsrHttpClient($this->getHttpClient());
+   910   745x              $this->httpClientWrapper = new SensitiveParameterValue($wrapper);
    911                 }
    912
+   913   745x          return $wrapper;
    914             }
    915
    916             /**
    917              * Read the PSR-18 client out of its SensitiveParameterValue.
    918              *
    919              * @throws LogicException If the held value is not a PSR-18 client
    920              *
    921              * @return ClientInterface|null The client given to the constructor or discovered, or null before discovery
    922              */
    923             private function httpClient(): ?ClientInterface
    924             {
+   925   751x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
    926             }
    927
    928             /**
    929              * Read the HTTP client wrapper out of its SensitiveParameterValue.
    930              *
    931              * @throws LogicException If the held value is not an HttpClientInterface
    932              *
    933              * @return HttpClientInterface|null The wrapper given to the constructor or built, or null before it is built
    934              */
    935             private function httpClientWrapper(): ?HttpClientInterface
    936             {
+   937   750x          return null === $this->httpClientWrapper ? null : HeldValue::httpClient($this->httpClientWrapper);
    938             }
    939
    940             /**
    941              * Report a retry to telemetry before the request is sent again.
    942              *
    943              * The retry is recorded with the outcome 'retry'. The delay is worked out only when there
    944              * is telemetry to record it, and anything that throws while it is worked out or recorded is
    945              * dropped, so recording a retry never changes what the request returns.
    946              *
    947              * @param RequestInterface $safe      The request with its credentials redacted; its path is the endpoint
    948              *                                    (for example '/stores')
    949              * @param int              $attempt   The 1-based number of the send about to happen (the first retry is 2)
    950              * @param callable(): int  $delayMs   Gives the milliseconds waited before this send: the wait after a
    951              *                                    refused response, or the time since a failed send ended
    952              * @param ?Throwable       $exception What the failed send threw, or null after a refused response
    953              */
    954             private function recordRetry(RequestInterface $safe, int $attempt, callable $delayMs, ?Throwable $exception): void
    955             {
    956                 try {
+   957    55x              $this->telemetry?->recordRetryAttempt(
+   958    55x                  $safe->getUri()->getPath(),
+   959    55x                  $attempt,
+   960    55x                  $delayMs(),
+   961    55x                  'retry',
+   962    55x                  $exception,
+   963    55x              );
+   964     2x          } catch (Throwable) {
    965                 }
    966             }
    967
    968             /**
    969              * Build the exception for a request the HTTP client could not send.
    970              *
    971              * The exception carries the redacted request, the failure's message cut to 8 KiB and
    972              * the class name of what was thrown. It takes them as strings and never the throwable
    973              * itself, so its own trace cannot hold the HTTP client's exception, which may hold the
    974              * real request, credentials included.
    975              *
    976              * @param RequestInterface $safe    The request with its credentials redacted
    977              * @param string           $class   The class of what was thrown
    978              *                                  (for example 'GuzzleHttp\Exception\ConnectException')
    979              * @param string           $message The message of what was thrown (for example 'Connection refused')
    980              *
    981              * @throws InvalidArgumentException If message translation parameters are invalid
    982              * @throws ReflectionException      If exception location capture fails
    983              *
    984              * @return NetworkException A Request failure whose context holds `message` and `exception`
    985              */
    986             private function requestFailure(RequestInterface $safe, string $class, string $message): NetworkException
    987             {
+   988   124x          return NetworkError::Request->exception(request: $safe, context: [
+   989   124x              'message' => Translator::trans(Messages::NETWORK_ERROR, ['message' => ErrorText::cut($message)]),
+   990   124x              'exception' => $class,
+   991   124x          ]);
    992             }
    993
    994             /**
    995              * Read the map of resendable requests out of its SensitiveParameterValue.
    996              *
    997              * @throws LogicException If the held value is not a WeakMap
    998              *
    999              * @return WeakMap<object, mixed> The requests built by request() that may be sent again, each mapped to true
   1000              */
   1001             private function resendable(): WeakMap
   1002             {
+  1003   696x          if ($this->resendable->getValue() instanceof WeakMap) {
+  1004   696x              return $this->resendable->getValue();
   1005                 }
   1006
   1007                 throw new LogicException('The resendable requests must be held in a WeakMap.');
   1008             }
   1009
   1010             /**
   1011              * Read the map of requests whose refused responses are not retried out of its SensitiveParameterValue.
   1012              *
   1013              * @throws LogicException If the held value is not a WeakMap
   1014              *
   1015              * @return WeakMap<object, mixed> The requests built by request() from a context that does not retry responses,
   1016              *                                each mapped to true
   1017              */
   1018             private function responsesNotRetried(): WeakMap
   1019             {
+  1020   697x          if ($this->responsesNotRetried->getValue() instanceof WeakMap) {
+  1021   697x              return $this->responsesNotRetried->getValue();
   1022                 }
   1023
   1024                 throw new LogicException('The requests whose responses are not retried must be held in a WeakMap.');
   1025             }
   1026
   1027             /**
   1028              * Send a token request built by an authentication strategy.
   1029              *
   1030              * The request is built from the context exactly as given (method, URL, headers
   1031              * and body) and sent through the HTTP client, with the usual retry policy when
   1032              * the context says it may be resent. It bypasses HttpService, so it never
   1033              * reaches the request events or getLastRequest(), and it never carries the
   1034              * Authorization header. The retry strategy, telemetry and any exception
   1035              * receive a copy without its body, which holds the client secret.
   1036              *
   1037              * @param RequestContext $context The token request built by the authentication strategy
   1038              *
   1039              * @throws ClientThrowable          If a PSR-17 factory or the HTTP client is not available
   1040              * @throws InvalidArgumentException If message translation parameters are invalid
   1041              * @throws ReflectionException      If exception location capture fails
   1042              * @throws Throwable                If the request fails and cannot be recovered
   1043              *
   1044              * @return ResponseInterface The issuer's response, whatever its status
   1045              */
   1046             private function sendAuthenticationRequest(#[SensitiveParameter] RequestContext $context): ResponseInterface
   1047             {
+  1048    62x          $request = $this->getHttpRequestFactory()->createRequest(
+  1049    62x              method: $context->getMethod()->value,
+  1050    62x              uri: $context->getUrl(),
+  1051    62x          );
   1052
+  1053    62x          foreach ($context->getHeaders() as $name => $value) {
+  1054    60x              $request = $request->withHeader($name, $value);
   1055                 }
   1056
+  1057    62x          $body = $context->getBody();
   1058
+  1059    62x          if ($body instanceof StreamInterface) {
+  1060    60x              $request = $request->withBody($body);
   1061                 }
   1062
+  1063    62x          return $this->sendPrepared(
+  1064    62x              RequestRedactor::withoutBody($request, $this->getHttpStreamFactory()),
+  1065    62x              new SensitiveParameterValue($request),
+  1066    62x              $context->isResendable(),
+  1067    62x              $context->retriesResponses(),
+  1068    62x              false,
+  1069    62x          );
   1070             }
   1071
   1072             /**
   1073              * Send a request whose real copy is hidden from traces and dumps.
   1074              *
   1075              * Every frame and closure below this point receives the redacted copy for
   1076              * telemetry, the retry strategy and exceptions, and the real request only
   1077              * wrapped in a SensitiveParameterValue, which is unwrapped solely for the
   1078              * PSR-18 client.
   1079              *
   1080              * @param RequestInterface        $safe                 The request with its credentials redacted
   1081              * @param SensitiveParameterValue $real                 The request as it is sent on the wire
   1082              * @param bool                    $resendable           Whether the request may be sent again after a transport
   1083              *                                                      error or a 408, 422, 502, 503 or 504
   1084              * @param bool                    $retryResponses       Whether the request may be sent again after a refused
   1085              *                                                      response
   1086              * @param bool                    $refreshAuthorization Whether a retry after a refused response carries a fresh
   1087              *                                                      Authorization header (true only for a request request()
   1088              *                                                      built with the authentication service's header)
   1089              *
   1090              * @throws ConfigurationException   If no PSR-18 HTTP client was given and none can be discovered
   1091              * @throws InvalidArgumentException If message translation parameters are invalid
   1092              * @throws ReflectionException      If exception location capture fails
   1093              * @throws Throwable                If the request fails and cannot be recovered
   1094              *
   1095              * @return ResponseInterface The HTTP response
   1096              */
   1097             private function sendPrepared(
   1098                 RequestInterface $safe,
   1099                 SensitiveParameterValue $real,
   1100                 bool $resendable,
   1101                 bool $retryResponses,
   1102                 bool $refreshAuthorization,
   1103             ): ResponseInterface {
+  1104   716x          $this->getHttpClientWrapper();
   1105
+  1106   712x          $task = function () use (
+  1107   712x              $safe,
+  1108   712x              $real,
+  1109   712x              $resendable,
+  1110   712x              $retryResponses,
+  1111   712x              $refreshAuthorization,
+  1112   712x          ): FailureInterface | SuccessInterface {
   1113                     try {
+  1114   712x                  $response = $this->executeSingleRequest(
+  1115   712x                      $safe,
+  1116   712x                      $real,
+  1117   712x                      $resendable,
+  1118   712x                      $retryResponses,
+  1119   712x                      $refreshAuthorization,
+  1120   712x                  );
   1121
+  1122   604x                  return new Success($response);
+  1123   110x              } catch (Throwable $throwable) {
+  1124   110x                  return new Failure($throwable);
   1125                     }
+  1126   712x          };
   1127
+  1128   712x          $results = $this->executeParallel([$task], 1, true);
   1129
+  1130   712x          if (! isset($results[0])) {
   1131                     $context = ['message' => 'No result returned from request execution'];
   1132
   1133                     throw new NetworkException(kind: NetworkError::Unexpected, context: $context);
   1134                 }
   1135
+  1136   712x          $result = $results[0];
   1137
+  1138   712x          if ($result instanceof FailureInterface) {
+  1139   110x              throw $result->err();
   1140                 }
   1141
   1142                 /** @var ResponseInterface */
+  1143   604x          return $result->unwrap();
   1144             }
   1145
   1146             /**
   1147              * Read the map of requests that carry the authentication service's header out of its SensitiveParameterValue.
   1148              *
   1149              * @throws LogicException If the held value is not a WeakMap
   1150              *
   1151              * @return WeakMap<object, mixed> The requests built by request() with the authentication service's
   1152              *                                Authorization header, each mapped to true
   1153              */
   1154             private function serviceAuthorized(): WeakMap
   1155             {
+  1156   687x          if ($this->serviceAuthorized->getValue() instanceof WeakMap) {
+  1157   687x              return $this->serviceAuthorized->getValue();
   1158                 }
   1159
   1160                 throw new LogicException('The requests that carry the service header must be held in a WeakMap.');
   1161             }
   1162
   1163             /**
   1164              * Send a request once, or through the retry strategy when it may be resent after a transport error.
   1165              *
   1166              * The retry strategy is given only the retries left of the request's budget, as
   1167              * `max_retries` in its config, and every send it makes is counted against that
   1168              * budget. Each send the retry strategy makes after the first is a retry after a
   1169              * transport error, and is reported to telemetry before it is sent, with the time
   1170              * since the failed send ended and what that send threw. Anything telemetry throws
   1171              * while it records the retry is dropped.
   1172              *
   1173              * @param RequestInterface        $safe       The request with its credentials redacted, given to telemetry
   1174              *                                            and the retry strategy
   1175              * @param SensitiveParameterValue $real       The request as it is sent on the wire
   1176              * @param bool                    $resendable Whether the retry strategy may send the request again
   1177              * @param int                     $sends      The number of times the request has been sent so far, raised by
   1178              *                                            one for each send made here
   1179              *
   1180              * @throws Throwable If the request fails and the retry strategy does not recover it
   1181              *
   1182              * @return ResponseInterface The HTTP response, whatever its status
   1183              */
   1184             private function transmit(
   1185                 RequestInterface $safe,
   1186                 SensitiveParameterValue $real,
   1187                 bool $resendable,
   1188                 int &$sends,
   1189             ): ResponseInterface {
+  1190   712x          $retriesLeft = $this->maxRetries - $sends;
   1191
+  1192   712x          if (0 >= $retriesLeft || ! $resendable) {
+  1193   598x              ++$sends;
   1194
+  1195   598x              return $this->executeRequest($safe, $real);
   1196                 }
   1197
+  1198   134x          $calls = 0;
+  1199   134x          $endedAt = 0;
+  1200   134x          $failure = null;
   1201
+  1202   134x          return $this->retryStrategy->execute(
+  1203   134x              function () use ($safe, $real, &$sends, &$calls, &$endedAt, &$failure): ResponseInterface {
+  1204   134x                  if (0 < $calls) {
+  1205    11x                      $this->recordRetry(
+  1206    11x                          $safe,
+  1207    11x                          $sends + 1,
+  1208    11x                          static fn (): int => (int) ((hrtime(true) - $endedAt) / 1_000_000),
+  1209    11x                          $failure,
+  1210    11x                      );
   1211                         }
   1212
+  1213   134x                  ++$calls;
+  1214   134x                  ++$sends;
   1215
   1216                         try {
+  1217   134x                      return $this->executeRequest($safe, $real);
+  1218    76x                  } catch (Throwable $throwable) {
+  1219    76x                      $failure = $throwable;
   1220
+  1221    76x                      throw $throwable;
   1222                         } finally {
+  1223   134x                      $endedAt = hrtime(true);
   1224                         }
+  1225   134x              },
+  1226   134x              ['request' => $safe, 'max_retries' => $retriesLeft],
+  1227   134x          );
   1228             }
   1229
   1230             /**
   1231              * Whether waiting the given total before the next response retry would pass the limit on waiting.
   1232              *
   1233              * With no limit nothing is too long. A limit of 0 makes every response retry too long, even one
   1234              * that would not wait at all.
   1235              *
   1236              * @param  int  $waited The milliseconds this request will have waited in all once the next wait ends
   1237              * @return bool True when the refused response should be returned instead of waiting and resending
   1238              */
   1239             private function waitsTooLong(int $waited): bool
   1240             {
+  1241    54x          return null !== $this->maxRetryAfterWaitMs
+  1242    54x              && (0.0 === $this->maxRetryAfterWaitMs || $this->maxRetryAfterWaitMs < $waited);
   1243             }
   1244
   1245             /**
   1246              * Give a request the Authorization header the authentication service gives now.
   1247              *
   1248              * A token can expire while a refused request waits to be sent again, so the
   1249              * header is asked for again, which refreshes the token when it is due. Without
   1250              * an authentication service, or when it gives no header, the request is kept
   1251              * as it is, with the header it was built with.
   1252              *
   1253              * @param SensitiveParameterValue $real The request as it is sent on the wire
   1254              *
   1255              * @throws AuthenticationException  If no usable header can be produced, or the PSR-7 library rejects it
   1256              * @throws ClientThrowable          If a PSR-17 factory is not available
   1257              * @throws InvalidArgumentException If message translation parameters are invalid
   1258              * @throws ReflectionException      If exception location capture fails
   1259              * @throws Throwable                If the token request fails
   1260              *
   1261              * @return SensitiveParameterValue The request to send next, held like the one given
   1262              */
   1263             private function withCurrentAuthorization(SensitiveParameterValue $real): SensitiveParameterValue
   1264             {
+  1265     1x          if (! $this->authenticationService instanceof AuthenticationServiceInterface) {
   1266                     return $real;
   1267                 }
   1268
+  1269     1x          $header = $this->authenticationService->getAuthorizationHeader(
+  1270     1x              $this->getHttpStreamFactory(),
+  1271     1x              $this->sendAuthenticationRequest(...),
+  1272     1x          );
   1273
+  1274     1x          if (null === $header) {
   1275                     return $real;
   1276                 }
   1277
+  1278     1x          return new SensitiveParameterValue(self::withAuthorization(HeldValue::request($real), $header));
   1279             }
   1280         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

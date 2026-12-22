[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestManager.php`

# `src/Network/RequestManager.php`

**100.0%** of lines covered: 304 of 304.

[View on GitHub](https://github.com/evansims/openfga-php/blob/48f7d283f929d0806b5f6c46375c9b056793007f/src/Network/RequestManager.php) at `48f7d28`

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
     82              *
     83              * @var SensitiveParameterValue<mixed>|null
     84              */
     85             private readonly ?SensitiveParameterValue $authorizationHeader;
     86
     87             /**
     88              * Concurrent executor for parallel task execution.
     89              */
     90             private readonly ConcurrentExecutorInterface $concurrentExecutor;
     91
     92             /**
     93              * The most milliseconds one request may wait in all before resending refused responses, or null for no limit.
     94              */
     95             private readonly ?float $maxRetryAfterWaitMs;
     96
     97             /**
     98              * A WeakMap of the PSR-7 requests built by request() that may be sent again after a transport error.
     99              *
    100              * Each request carries its real headers, Authorization included, so the map is held where dumps cannot read it.
    101              *
    102              * @var SensitiveParameterValue<mixed>
    103              */
    104             private readonly SensitiveParameterValue $resendable;
    105
    106             /**
    107              * A WeakMap of the PSR-7 requests built by request() whose refused responses are returned without a retry.
    108              *
    109              * It is held like the resendable requests, for the same reason.
    110              *
    111              * @var SensitiveParameterValue<mixed>
    112              */
    113             private readonly SensitiveParameterValue $responsesNotRetried;
    114
    115             /**
    116              * Retry strategy for handling failures.
    117              */
    118             private readonly RetryStrategyInterface $retryStrategy;
    119
    120             /**
    121              * A WeakMap of the PSR-7 requests built by request() with the authentication service's Authorization header.
    122              *
    123              * Only these are given a fresh header when sent again, so the SDK's token never goes on a request
    124              * it did not build. It is held like the resendable requests, for the same reason.
    125              *
    126              * @var SensitiveParameterValue<mixed>
    127              */
    128             private readonly SensitiveParameterValue $serviceAuthorized;
    129
    130             /**
    131              * The PSR-18 client, given or discovered on first use, held so that only the wrapper receives it, or null.
    132              *
    133              * @var SensitiveParameterValue<mixed>|null
    134              */
    135             private ?SensitiveParameterValue $httpClient;
    136
    137             /**
    138              * HTTP client wrapper for making requests, given or built on first use, held like the PSR-18 client, or null.
    139              *
    140              * @var SensitiveParameterValue<mixed>|null
    141              */
    142             private ?SensitiveParameterValue $httpClientWrapper;
    143
    144             /**
    145              * Create a new RequestManager for OpenFGA API communication.
    146              *
    147              * Constructs a request manager with the specified configuration for communicating
    148              * with the OpenFGA API. PSR components can be explicitly provided for testing
    149              * or specific HTTP client requirements, or left null for automatic discovery.
    150              *
    151              * @param string                              $url                   The base URL for the OpenFGA API endpoint
    152              * @param int                                 $maxRetries            Maximum number of retry attempts for failed requests
    153              * @param string|null                         $authorizationHeader   Optional Authorization header value for API authentication (deprecated - use authenticationService)
    154              * @param ClientInterface|null                $httpClient            Optional PSR-18 HTTP client, auto-discovered if not provided
    155              * @param ResponseFactoryInterface|null       $httpResponseFactory   Optional PSR-17 response factory, auto-discovered if not provided
    156              * @param StreamFactoryInterface|null         $httpStreamFactory     Optional PSR-17 stream factory, auto-discovered if not provided
    157              * @param RequestFactoryInterface|null        $httpRequestFactory    Optional PSR-17 request factory, auto-discovered if not provided
    158              * @param ?TelemetryInterface                 $telemetry
    159              * @param HttpClientInterface|null            $httpClientWrapper     Optional HTTP client wrapper
    160              * @param RetryStrategyInterface|null         $retryStrategy         Optional retry strategy
    161              * @param ConcurrentExecutorInterface|null    $concurrentExecutor    Optional concurrent executor
    162              * @param AuthenticationServiceInterface|null $authenticationService Optional authentication service for dynamic header resolution
    163              * @param float|null                          $maxRetryAfterWait     The most seconds one request may wait in all before resending refused responses (for example 2.0); null for no limit, and a negative or NaN value is treated as 0, which turns response retries off
    164              */
    165             public function __construct(
    166                 private readonly string $url,
    167                 private readonly int $maxRetries,
    168                 #[SensitiveParameter]
    169                 ?string $authorizationHeader = null,
    170                 #[SensitiveParameter]
    171                 ?ClientInterface $httpClient = null,
    172                 private ?ResponseFactoryInterface $httpResponseFactory = null,
    173                 private ?StreamFactoryInterface $httpStreamFactory = null,
    174                 private ?RequestFactoryInterface $httpRequestFactory = null,
    175                 private readonly ?TelemetryInterface $telemetry = null,
    176                 #[SensitiveParameter]
    177                 ?HttpClientInterface $httpClientWrapper = null,
    178                 ?RetryStrategyInterface $retryStrategy = null,
    179                 ?ConcurrentExecutorInterface $concurrentExecutor = null,
    180                 private readonly ?AuthenticationServiceInterface $authenticationService = null,
    181                 ?float $maxRetryAfterWait = null,
    182             ) {
+   183   890x          $this->authorizationHeader = null === $authorizationHeader
+   184   832x              ? null
+   185    59x              : new SensitiveParameterValue($authorizationHeader);
+   186   890x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
+   187   890x          $this->httpClientWrapper = null === $httpClientWrapper ? null : new SensitiveParameterValue($httpClientWrapper);
+   188   890x          $this->retryStrategy = $retryStrategy ?? new ExponentialBackoffRetryStrategy($this->maxRetries);
+   189   890x          $this->concurrentExecutor = $concurrentExecutor ?? new FiberConcurrentExecutor;
+   190   890x          $this->resendable = new SensitiveParameterValue(new WeakMap);
+   191   890x          $this->responsesNotRetried = new SensitiveParameterValue(new WeakMap);
+   192   890x          $this->serviceAuthorized = new SensitiveParameterValue(new WeakMap);
+   193   890x          $this->maxRetryAfterWaitMs = match (true) {
+   194   890x              null === $maxRetryAfterWait => null,
+   195    12x              is_nan($maxRetryAfterWait), 0.0 > $maxRetryAfterWait => 0.0,
+   196    10x              default => $maxRetryAfterWait * 1000.0,
+   197   890x          };
    198             }
    199
    200             /**
    201              * Describe the request manager for var_dump() and print_r() without revealing credentials.
    202              *
    203              * Only the base URL, the retry limit and whether a static Authorization header is
    204              * configured are shown. The header value, the HTTP client and the authentication
    205              * service are left out. dump(), var_export() and an (array) cast read the properties
    206              * directly: they see a SensitiveParameterValue in place of the header value, the
    207              * PSR-18 client, its wrapper and the requests kept for resending, and the other
    208              * collaborators as they are. serialize() of a request manager throws, because a
    209              * SensitiveParameterValue cannot be serialized.
    210              *
    211              * @return array{url: string, maxRetries: int, authorizationHeader: string|null} The base URL, the retry limit,
    212              *                                                                               and '[redacted]' or null for the
    213              *                                                                               static header
    214              */
    215             public function __debugInfo(): array
    216             {
+   217    37x          return [
+   218    37x              'url' => $this->url,
+   219    37x              'maxRetries' => $this->maxRetries,
+   220    37x              'authorizationHeader' => null === $this->authorizationHeader ? null : RequestRedactor::PLACEHOLDER,
+   221    37x          ];
    222             }
    223
    224             /**
    225              * @inheritDoc
    226              *
    227              * @throws InvalidArgumentException If message translation parameters are invalid
    228              * @throws ReflectionException      If exception location capture fails
    229              */
    230             #[Override]
    231             public static function handleResponseException(
    232                 ResponseInterface $response,
    233                 ?RequestInterface $request = null,
    234             ): never {
+   235   236x          $handles = [
+   236   236x              400 => NetworkError::Invalid,
+   237   236x              401 => NetworkError::Unauthenticated,
+   238   236x              403 => NetworkError::Forbidden,
+   239   236x              404 => NetworkError::UndefinedEndpoint,
+   240   236x              409 => NetworkError::Conflict,
+   241   236x              422 => NetworkError::Timeout,
+   242   236x              500 => NetworkError::Server,
+   243   236x          ];
    244
+   245   236x          $status = $response->getStatusCode();
+   246   236x          $kind = $handles[$status] ?? NetworkError::Unexpected;
+   247   236x          $fallback = isset($handles[$status])
+   248   181x              ? 'Unknown error'
+   249    58x              : Translator::trans(Messages::NETWORK_UNEXPECTED_STATUS, ['status_code' => $status]);
    250
+   251   236x          throw $kind->exception(request: $request, response: $response, context: self::parseError($response, $fallback));
    252             }
    253
    254             /**
    255              * Read the path of the base URL every API request is sent under.
    256              *
    257              * @internal Only HttpService calls this, to name the operation a request path addresses
    258              *
    259              * @return string The base URL's path (for example '/fga' for 'https://gw.example/fga'), or '' when it has none
    260              */
    261             public function basePath(): string
    262             {
+   263   605x          $path = parse_url($this->url, PHP_URL_PATH);
    264
+   265   605x          return is_string($path) ? $path : '';
    266             }
    267
    268             /**
    269              * Execute multiple tasks concurrently using Fibers.
    270              *
    271              * This method creates and manages Fibers for concurrent execution of the
    272              * provided tasks. It respects the maximum parallelism limit and efficiently
    273              * schedules fiber execution to maximize throughput.
    274              *
    275              * @param array<callable(): (FailureInterface|SuccessInterface)> $tasks               Array of tasks to execute concurrently
    276              * @param int                                                    $maxParallelRequests Maximum concurrent requests
    277              * @param bool                                                   $stopOnFirstError    Whether to stop on first error
    278              *
    279              * @throws Throwable If task execution fails
    280              *
    281              * @return array<FailureInterface|SuccessInterface> Results from all tasks in the same order as input
    282              */
    283             public function executeParallel(array $tasks, int $maxParallelRequests, bool $stopOnFirstError): array
    284             {
+   285   725x          if ([] === $tasks) {
+   286     1x              return [];
    287                 }
    288
    289                 // If no parallelism requested or only one task, execute sequentially
+   290   724x          if (1 >= $maxParallelRequests || 1 === count($tasks) || ! $this->concurrentExecutor->supportsConcurrency()) {
+   291   716x              return $this->executeSequential($tasks, $stopOnFirstError);
    292                 }
    293
    294                 // Use the concurrent executor for parallel execution
    295                 /** @var array<int, callable(): (FailureInterface|SuccessInterface)> $tasks */
+   296    10x          $results = $this->concurrentExecutor->executeParallel($tasks, $maxParallelRequests, $stopOnFirstError);
    297
    298                 // Convert any Throwables to Failure results
+   299    10x          return array_map(static function ($result): FailureInterface | SuccessInterface {
+   300    10x              if ($result instanceof Throwable) {
    301                         return new Failure($result);
    302                     }
    303
+   304    10x              return $result;
+   305    10x          }, $results);
    306             }
    307
    308             /**
    309              * @inheritDoc
    310              *
    311              * @throws InvalidArgumentException If message translation parameters are invalid
    312              * @throws LogicException           If the held HTTP client is not a PSR-18 client
    313              * @throws ReflectionException      If exception location capture fails
    314              */
    315             #[Override]
    316             public function getHttpClient(): ClientInterface
    317             {
+   318   751x          $httpClient = $this->httpClient();
    319
+   320   751x          if (! $httpClient instanceof ClientInterface) {
+   321    46x              $httpClient = Discover::httpClient();
    322
+   323    46x              if (null === $httpClient) {
+   324     5x                  throw ConfigurationError::HttpClientMissing->exception();
    325                     }
    326
+   327    41x              $this->httpClient = new SensitiveParameterValue($httpClient);
    328                 }
    329
+   330   746x          return $httpClient;
    331             }
    332
    333             /**
    334              * @inheritDoc
    335              *
    336              * @throws InvalidArgumentException If message translation parameters are invalid
    337              * @throws ReflectionException      If exception location capture fails
    338              */
    339             #[Override]
    340             public function getHttpRequestFactory(): RequestFactoryInterface
    341             {
+   342   751x          if (! $this->httpRequestFactory instanceof RequestFactoryInterface) {
+   343    44x              $httpRequestFactory = Discover::httpRequestFactory();
    344
+   345    44x              if (null === $httpRequestFactory) {
    346                         throw ConfigurationError::HttpRequestFactoryMissing->exception();
    347                     }
    348
+   349    44x              $this->httpRequestFactory = $httpRequestFactory;
    350                 }
    351
+   352   751x          return $this->httpRequestFactory;
    353             }
    354
    355             /**
    356              * @inheritDoc
    357              *
    358              * @throws InvalidArgumentException If message translation parameters are invalid
    359              * @throws ReflectionException      If exception location capture fails
    360              */
    361             #[Override]
    362             public function getHttpResponseFactory(): ResponseFactoryInterface
    363             {
+   364     1x          if (! $this->httpResponseFactory instanceof ResponseFactoryInterface) {
    365                     $httpResponseFactory = Discover::httpResponseFactory();
    366
    367                     if (null === $httpResponseFactory) {
    368                         throw ConfigurationError::HttpResponseFactoryMissing->exception();
    369                     }
    370
    371                     $this->httpResponseFactory = $httpResponseFactory;
    372                 }
    373
+   374     1x          return $this->httpResponseFactory;
    375             }
    376
    377             /**
    378              * @inheritDoc
    379              *
    380              * @throws InvalidArgumentException If message translation parameters are invalid
    381              * @throws ReflectionException      If exception location capture fails
    382              */
    383             #[Override]
    384             public function getHttpStreamFactory(): StreamFactoryInterface
    385             {
+   386   778x          if (! $this->httpStreamFactory instanceof StreamFactoryInterface) {
+   387    44x              $httpStreamFactory = Discover::httpStreamFactory();
    388
+   389    44x              if (null === $httpStreamFactory) {
    390                         throw ConfigurationError::HttpStreamFactoryMissing->exception();
    391                     }
    392
+   393    44x              $this->httpStreamFactory = $httpStreamFactory;
    394                 }
    395
+   396   778x          return $this->httpStreamFactory;
    397             }
    398
    399             /**
    400              * @inheritDoc
    401              *
    402              * @throws AuthenticationException  If the PSR-7 library rejects the Authorization header value: the SDK's, or
    403              *                                  the request context's own when the SDK has none
    404              * @throws InvalidArgumentException If message translation parameters are invalid
    405              * @throws ReflectionException      If exception location capture fails
    406              * @throws Throwable                If authentication header retrieval fails
    407              */
    408             #[Override]
    409             public function request(ClientRequestInterface $request): RequestInterface
    410             {
+   411   777x          $context = $request->getRequest($this->getHttpStreamFactory());
    412
+   413   777x          $method = $context->getMethod();
+   414   777x          $uri = $context->getUrl();
+   415   777x          $headers = $context->getHeaders();
+   416   777x          $body = $context->getBody();
    417
+   418   777x          if ($context->useApiUrl()) {
+   419   775x              $uri = $this->url . '/' . trim($uri, '/');
    420                 }
    421
+   422   777x          $headers['User-Agent'] = sprintf('openfga-sdk php/%s', Client::VERSION);
+   423   777x          $headers['Content-Type'] ??= 'application/json';
    424
    425                 // Try to get authorization header from authentication service first, then fall back to static header
+   426   777x          $authHeader = null;
    427
+   428   777x          if ($this->authenticationService instanceof AuthenticationServiceInterface) {
+   429   465x              $authHeader = $this->authenticationService->getAuthorizationHeader(
+   430   465x                  $this->getHttpStreamFactory(),
+   431   465x                  $this->sendAuthenticationRequest(...),
+   432   465x              );
    433                 }
    434
+   435   718x          $fromService = null !== $authHeader;
+   436   718x          $authHeader ??= $this->authorizationHeader();
    437
+   438   718x          $built = $this->getHttpRequestFactory()->createRequest(
+   439   718x              method: $method->value,
+   440   718x              uri: $uri,
+   441   718x          );
    442
+   443   718x          foreach ($headers as $name => $value) {
+   444   718x              if (0 === strcasecmp($name, 'Authorization')) {
+   445     6x                  $authHeader ??= $value;
    446
+   447     6x                  continue;
    448                     }
    449
+   450   718x              $built = $built->withHeader($name, $value);
    451                 }
    452
+   453   718x          if (null !== $authHeader) {
+   454   124x              $built = self::withAuthorization($built, $authHeader);
    455                 }
    456
+   457   713x          if ($body instanceof StreamInterface) {
+   458   376x              $built = $built->withBody($body);
    459                 }
    460
+   461   713x          if ($context->isResendable()) {
+   462   543x              $resendable = $this->resendable();
+   463   543x              $resendable[$built] = true;
    464                 }
    465
+   466   713x          if (! $context->retriesResponses()) {
+   467    80x              $responsesNotRetried = $this->responsesNotRetried();
+   468    80x              $responsesNotRetried[$built] = true;
    469                 }
    470
+   471   713x          if ($fromService) {
+   472    84x              $serviceAuthorized = $this->serviceAuthorized();
+   473    84x              $serviceAuthorized[$built] = true;
    474                 }
    475
+   476   713x          return $built;
    477             }
    478
    479             /**
    480              * @inheritDoc
    481              *
    482              * @throws ConfigurationException   If no PSR-18 HTTP client was given and none can be discovered
    483              * @throws InvalidArgumentException If message translation parameters are invalid
    484              * @throws ReflectionException      If exception location capture fails
    485              * @throws Throwable                If the request fails and cannot be recovered
    486              */
    487             #[Override]
    488             public function send(#[SensitiveParameter] RequestInterface $request): ResponseInterface
    489             {
+   490   682x          return $this->sendPrepared(
+   491   682x              RequestRedactor::request($request),
+   492   682x              new SensitiveParameterValue($request),
+   493   682x              $this->resendable()->offsetExists($request),
+   494   682x              ! $this->responsesNotRetried()->offsetExists($request),
+   495   682x              $this->serviceAuthorized()->offsetExists($request),
+   496   682x          );
    497             }
    498
    499             /**
    500              * Send requests built by request() at once, each exactly once.
    501              *
    502              * Use it to send a group of independent requests, such as the chunks of a
    503              * non-transactional write, concurrently through an HTTPlug async client. Check
    504              * sendsConcurrently() first. A telemetry span is opened for every request, with
    505              * its redacted copy, before any is sent, and each is closed with its result once
    506              * all of them have settled. Nothing is retried, neither after a transport failure
    507              * nor after a refused response such as a 429: each response comes back as it
    508              * arrived, whatever its status, for the caller to judge. Whatever the HTTP client
    509              * throws for a request becomes the same Request failure send() builds, carrying
    510              * the redacted request, the class name and cut message of what was thrown, and
    511              * never the throwable itself. A telemetry provider that throws fails only that
    512              * request in the same way; if it throws while opening a span, that request is
    513              * not sent.
    514              *
    515              * @internal Only HttpService calls this, to send the chunks of a write concurrently
    516              *
    517              * @param list<RequestInterface> $requests The requests to send, each as request() built it
    518              *
    519              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    520              * @throws InvalidArgumentException If message translation parameters are invalid
    521              * @throws LogicException           If the HTTP client cannot send asynchronously; check sendsConcurrently() first
    522              * @throws ReflectionException      If exception location capture fails
    523              *
    524              * @return list<NetworkException|ResponseInterface> Each request's response, or its Request failure, in request order
    525              */
    526             public function sendAll(#[SensitiveParameter] array $requests): array
    527             {
+   528    29x          $wrapper = $this->asyncWrapper();
    529
+   530    29x          if (! $wrapper instanceof PsrHttpClient) {
+   531     1x              throw new LogicException("sendAll() needs an HTTP client that implements HTTPlug's HttpAsyncClient; check sendsConcurrently() first.");
    532                 }
    533
+   534    28x          $results = [];
+   535    28x          $opened = [];
+   536    28x          $sending = [];
    537
+   538    28x          foreach ($requests as $index => $request) {
+   539    26x              $safe = RequestRedactor::request($request);
    540
    541                     try {
+   542    26x                  $opened[] = [$index, $safe, $this->telemetry?->startHttpRequest($safe)];
+   543    26x                  $sending[] = $request;
+   544     1x              } catch (Throwable $throwable) {
+   545     1x                  $results[$index] = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    546                     }
    547                 }
    548
+   549    28x          foreach ($wrapper->sendAll($sending) as $position => $outcome) {
+   550    26x              [$index, $safe, $span] = $opened[$position];
+   551    26x              $results[$index] = $this->closeSpan($safe, $span, $outcome);
    552                 }
    553
+   554    28x          ksort($results);
    555
+   556    28x          return array_values($results);
    557             }
    558
    559             /**
    560              * Tell whether sendAll() can send requests concurrently.
    561              *
    562              * True when the HTTP client wrapper is the SDK's own PsrHttpClient and the PSR-18
    563              * client it holds also implements HTTPlug's HttpAsyncClient. A custom wrapper never
    564              * sends concurrently.
    565              *
    566              * @internal Only HttpService calls this, to choose between send() and sendAll()
    567              *
    568              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    569              * @throws InvalidArgumentException If message translation parameters are invalid
    570              * @throws LogicException           If a held HTTP client or wrapper has the wrong type
    571              * @throws ReflectionException      If exception location capture fails
    572              *
    573              * @return bool True when sendAll() may be called
    574              */
    575             public function sendsConcurrently(): bool
    576             {
+   577    28x          return $this->asyncWrapper() instanceof PsrHttpClient;
    578             }
    579
    580             /**
    581              * Tell whether a response refuses a request that may be sent again.
    582              *
    583              * @param  ResponseInterface $response   The response to the request (for example a 429)
    584              * @param  bool              $resendable Whether the request is safe to repeat
    585              * @return bool              True for a 429, or for a 408, 422, 502, 503 or 504 to a resendable request
    586              */
    587             private static function isRefused(ResponseInterface $response, bool $resendable): bool
    588             {
+   589    86x          $status = $response->getStatusCode();
    590
+   591    86x          return 429 === $status || ($resendable && in_array($status, self::RESENDABLE_RETRY_STATUSES, true));
    592             }
    593
    594             /**
    595              * Read the server's error message and error code from an HTTP error response.
    596              *
    597              * OpenFGA answers an error with a JSON object such as
    598              * {"code":"validation_error","message":"invalid relation: nope"}. The message goes under
    599              * `error` and the code under `code`, the code only when it is a string. When the message is
    600              * missing, blank or not a string, `error` holds the code instead, or else the response's
    601              * reason phrase (for example 'Bad Request'), or else the fallback. A body that is a JSON
    602              * string gives that string, and any other body, including a JSON object with neither a
    603              * message nor a code, gives itself as it is under `error`, with no `code`. An empty body
    604              * gives the fallback. Text longer than 8 KiB is cut to 8 KiB.
    605              *
    606              * @param  ResponseInterface                   $response The HTTP error response to read
    607              * @param  string                              $fallback The text for an empty body, or for an error with no
    608              *                                                       message, no code and no reason phrase (for example
    609              *                                                       'Unknown error')
    610              * @return array{error: string, code?: string} The server's message under error, and its code under code
    611              */
    612             private static function parseError(ResponseInterface $response, string $fallback): array
    613             {
+   614   236x          $body = trim((string) $response->getBody());
    615
+   616   236x          if ('' === $body) {
+   617    13x              return ['error' => $fallback];
    618                 }
    619
    620                 try {
    621                     /** @var mixed $decoded */
+   622   223x              $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
+   623     5x          } catch (JsonException) {
+   624     5x              return ['error' => ErrorText::cut($body)];
    625                 }
    626
+   627   218x          if (is_string($decoded)) {
+   628     3x              return ['error' => ErrorText::cut($decoded)];
    629                 }
    630
+   631   215x          if (! is_array($decoded) || (! array_key_exists('message', $decoded) && ! array_key_exists('code', $decoded))) {
+   632    38x              return ['error' => ErrorText::cut($body)];
    633                 }
    634
+   635   177x          $message = isset($decoded['message']) && is_string($decoded['message']) ? $decoded['message'] : '';
+   636   177x          $code = isset($decoded['code']) && is_string($decoded['code']) ? $decoded['code'] : null;
+   637   177x          $reason = $response->getReasonPhrase();
    638
+   639   177x          $error = ['error' => ErrorText::cut(match (true) {
+   640   177x              '' !== trim($message) => $message,
+   641     8x              null !== $code && '' !== trim($code) => $code,
+   642     4x              '' !== $reason => $reason,
+   643   177x              default => $fallback,
+   644   177x          })];
    645
+   646   177x          if (null !== $code) {
+   647   173x              $error['code'] = ErrorText::cut($code);
    648                 }
    649
+   650   177x          return $error;
    651             }
    652
    653             /**
    654              * Put an Authorization header on a request.
    655              *
    656              * @param RequestInterface $request The request to carry the header
    657              * @param string           $header  The header value (for example 'Bearer abc')
    658              *
    659              * @throws AuthenticationException  If the PSR-7 library rejects the value, such as a token with a line break
    660              * @throws InvalidArgumentException If message translation parameters are invalid
    661              * @throws ReflectionException      If exception location capture fails
    662              *
    663              * @return RequestInterface The request with the header set
    664              */
    665             private static function withAuthorization(
    666                 #[SensitiveParameter]
    667                 RequestInterface $request,
    668                 #[SensitiveParameter]
    669                 string $header,
    670             ): RequestInterface {
    671                 try {
+   672   124x              return $request->withHeader('Authorization', $header);
+   673     5x          } catch (Throwable $thrown) {
+   674     5x              throw AuthenticationError::TokenInvalid->exception(context: ['exception' => $thrown::class]);
    675                 }
    676             }
    677
    678             /**
    679              * Read the HTTP client wrapper when it can send concurrently.
    680              *
    681              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    682              * @throws InvalidArgumentException If message translation parameters are invalid
    683              * @throws LogicException           If a held HTTP client or wrapper has the wrong type
    684              * @throws ReflectionException      If exception location capture fails
    685              *
    686              * @return PsrHttpClient|null The wrapper when it is a PsrHttpClient that sends concurrently, or null
    687              */
    688             private function asyncWrapper(): ?PsrHttpClient
    689             {
+   690    36x          $wrapper = $this->getHttpClientWrapper();
    691
+   692    35x          return $wrapper instanceof PsrHttpClient && $wrapper->sendsConcurrently() ? $wrapper : null;
    693             }
    694
    695             /**
    696              * Read the static Authorization header value out of its SensitiveParameterValue.
    697              *
    698              * @throws LogicException If the held value is not a string
    699              *
    700              * @return string|null The header value given to the constructor (for example 'Bearer abc'), or null for none
    701              */
    702             private function authorizationHeader(): ?string
    703             {
+   704   632x          return null === $this->authorizationHeader ? null : HeldValue::string($this->authorizationHeader);
    705             }
    706
    707             /**
    708              * Close a request's telemetry span with what came back for it, and turn a throw into a Request failure.
    709              *
    710              * @param RequestInterface            $safe    The request with its credentials redacted
    711              * @param object|null                 $span    The span startHttpRequest() opened for the request
    712              * @param ResponseInterface|Throwable $outcome The response, or what the HTTP client threw for the request, which
    713              *                                             may hold the real request
    714              *
    715              * @throws InvalidArgumentException If message translation parameters are invalid
    716              * @throws ReflectionException      If exception location capture fails
    717              *
    718              * @return NetworkException|ResponseInterface The response, or the Request failure the span was closed with
    719              */
    720             private function closeSpan(
    721                 RequestInterface $safe,
    722                 ?object $span,
    723                 #[SensitiveParameter]
    724                 ResponseInterface | Throwable $outcome,
    725             ): NetworkException | ResponseInterface {
+   726    26x          if ($outcome instanceof Throwable) {
+   727     5x              $outcome = $this->requestFailure($safe, $outcome::class, $outcome->getMessage());
    728                 }
    729
    730                 try {
+   731    26x              $this->telemetry?->endHttpRequest(
+   732    26x                  $span,
+   733    26x                  $outcome instanceof ResponseInterface ? $outcome : null,
+   734    26x                  $outcome instanceof NetworkException ? $outcome : null,
+   735    26x              );
+   736     1x          } catch (Throwable $throwable) {
+   737     1x              return $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    738                 }
    739
+   740    26x          return $outcome;
    741             }
    742
    743             /**
    744              * Execute a single HTTP request without retry logic.
    745              *
    746              * Performs the actual HTTP request using the configured PSR-18 client. This
    747              * method is called once without a retry strategy, or by the retry strategy for
    748              * each attempt. Whatever the HTTP client throws may hold the real request, in a
    749              * property or in its trace, so every throwable is replaced by a Request failure
    750              * carrying the redacted copy, the original class name and its cut message before
    751              * telemetry or the retry strategy sees it.
    752              *
    753              * @param RequestInterface               $safe The request with its credentials redacted, given to telemetry
    754              * @param SensitiveParameterValue<mixed> $real The request as it is sent on the wire
    755              *
    756              * @throws InvalidArgumentException If message translation parameters are invalid
    757              * @throws NetworkException         When the HTTP client throws anything at all
    758              * @throws ReflectionException      If exception location capture fails
    759              *
    760              * @return ResponseInterface The HTTP response
    761              */
    762             private function executeRequest(RequestInterface $safe, SensitiveParameterValue $real): ResponseInterface
    763             {
+   764   712x          $span = $this->telemetry?->startHttpRequest($safe);
    765
    766                 try {
+   767   712x              $response = $this->getHttpClientWrapper()->send(HeldValue::request($real));
+   768   604x              $this->telemetry?->endHttpRequest($span, $response);
    769
+   770   604x              return $response;
+   771   118x          } catch (Throwable $throwable) {
+   772   118x              $failure = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    773
+   774   118x              $this->telemetry?->endHttpRequest($span, null, $failure);
    775
+   776   118x              throw $failure;
    777                 }
    778             }
    779
    780             /**
    781              * Execute tasks sequentially without Fibers.
    782              *
    783              * @param  array<callable(): (FailureInterface|SuccessInterface)> $tasks            Array of tasks to execute
    784              * @param  bool                                                   $stopOnFirstError Whether to stop on first error
    785              * @return array<FailureInterface|SuccessInterface>
    786              */
    787             private function executeSequential(array $tasks, bool $stopOnFirstError): array
    788             {
+   789   716x          $results = [];
    790
+   791   716x          foreach ($tasks as $task) {
    792                     try {
+   793   716x                  $result = $task();
+   794   716x                  $results[] = $result;
    795
    796                         // Stop if we encounter an error and stopOnFirstError is enabled
+   797   716x                  if ($stopOnFirstError && $result instanceof FailureInterface) {
+   798   716x                      break;
    799                         }
    800                     } catch (Throwable $throwable) {
    801                         $results[] = new Failure($throwable);
    802
    803                         if ($stopOnFirstError) {
    804                             break;
    805                         }
    806                     }
    807                 }
    808
+   809   716x          return $results;
    810             }
    811
    812             /**
    813              * Execute a single HTTP request with retry logic.
    814              *
    815              * Handles the execution of a single HTTP request, applying retry logic
    816              * based on the configured maxRetries setting. A request that is not
    817              * resendable is attempted once after a transport error and never reaches
    818              * the retry strategy's execute(), because the server may already have
    819              * applied it. This method provides a unified execution path for both
    820              * single and concurrent requests.
    821              *
    822              * A response the server refused is answered by sending the request again: a
    823              * 429 for any request that retries responses, and a 408, 422, 502, 503 or 504
    824              * for one that is also resendable. Before each retry the refused response's body
    825              * is closed without being read, and the wait is what its `Retry-After` header
    826              * asks, or else the retry strategy's getRetryDelay() for the number of sends so
    827              * far, never more than 30 seconds. Each retry after a refused response is reported
    828              * to telemetry with that wait before the wait begins, and anything telemetry throws
    829              * while it records the retry is dropped. Transport retries and response retries share
    830              * one budget, so the request is sent at most maxRetries + 1 times in all. The
    831              * last response is returned as it arrived. Since the waits can outlast a token,
    832              * a request that request() built with the authentication service's Authorization
    833              * header carries the header the service gives at that moment when it is sent
    834              * again after a refused response. Any other request is sent again as it is.
    835              *
    836              * When a limit on waiting is set, the refused response is returned instead of
    837              * waiting once the next wait would take this request's total wait past it. A
    838              * limit of 0 returns the first refused response. Transport retries are not
    839              * counted against the limit.
    840              *
    841              * A NetworkException, including one a retry strategy throws, and an
    842              * AuthenticationException from fetching that header, are rethrown as they are;
    843              * anything else the retry strategy, or telemetry while it records an HTTP span,
    844              * throws becomes a Request failure that names its class and cut message but does
    845              * not chain it.
    846              *
    847              * @param RequestInterface               $safe                 The request with its credentials redacted, given to
    848              *                                                             telemetry, the retry strategy and exceptions
    849              * @param SensitiveParameterValue<mixed> $real                 The request as it is sent on the wire
    850              * @param bool                           $resendable           Whether the request may be sent again after a transport
    851              *                                                             error or a 408, 422, 502, 503 or 504
    852              * @param bool                           $retryResponses       Whether the request may be sent again after a refused
    853              *                                                             response
    854              * @param bool                           $refreshAuthorization Whether a retry after a refused response carries a fresh
    855              *                                                             Authorization header (true only for a request request()
    856              *                                                             built with the authentication service's header)
    857              *
    858              * @throws ClientThrowable
    859              * @throws InvalidArgumentException
    860              * @throws NetworkException         If the request fails after all retries
    861              * @throws ReflectionException
    862              *
    863              * @return ResponseInterface The HTTP response
    864              */
    865             private function executeSingleRequest(
    866                 RequestInterface $safe,
    867                 SensitiveParameterValue $real,
    868                 bool $resendable,
    869                 bool $retryResponses,
    870                 bool $refreshAuthorization,
    871             ): ResponseInterface {
+   872   712x          $sends = 0;
+   873   712x          $waited = 0;
    874
    875                 try {
+   876   712x              while (true) {
+   877   712x                  $response = $this->transmit($safe, $real, $resendable, $sends);
    878
+   879   604x                  if ($sends > $this->maxRetries || ! $retryResponses || ! self::isRefused($response, $resendable)) {
+   880   595x                      return $response;
    881                         }
    882
+   883    54x                  $wait = RetryAfter::milliseconds($response)
+   884    22x                      ?? RetryAfter::cap($this->retryStrategy->getRetryDelay($sends));
+   885    54x                  $waited += $wait;
    886
+   887    54x                  if ($this->waitsTooLong($waited)) {
+   888     9x                      return $response;
    889                         }
    890
+   891    47x                  $this->recordRetry($safe, $sends + 1, static fn (): int => $wait, null);
+   892    47x                  $response->getBody()->close();
+   893    47x                  usleep($wait * 1000);
    894
+   895    47x                  if ($refreshAuthorization) {
+   896     1x                      $real = $this->withCurrentAuthorization($real);
    897                         }
    898                     }
+   899   110x          } catch (AuthenticationException | NetworkException $exception) {
+   900   110x              throw $exception;
    901                 } catch (Throwable $throwable) {
    902                     throw $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    903                 }
    904             }
    905
    906             /**
    907              * Get the HTTP client wrapper, creating it lazily if needed.
    908              *
    909              * @throws ClientThrowable
    910              * @throws InvalidArgumentException
    911              * @throws LogicException
    912              * @throws ReflectionException
    913              *
    914              * @return HttpClientInterface The HTTP client wrapper
    915              */
    916             private function getHttpClientWrapper(): HttpClientInterface
    917             {
+   918   750x          $wrapper = $this->httpClientWrapper();
    919
+   920   750x          if (! $wrapper instanceof HttpClientInterface) {
+   921   750x              $wrapper = new PsrHttpClient($this->getHttpClient());
+   922   745x              $this->httpClientWrapper = new SensitiveParameterValue($wrapper);
    923                 }
    924
+   925   745x          return $wrapper;
    926             }
    927
    928             /**
    929              * Read the PSR-18 client out of its SensitiveParameterValue.
    930              *
    931              * @throws LogicException If the held value is not a PSR-18 client
    932              *
    933              * @return ClientInterface|null The client given to the constructor or discovered, or null before discovery
    934              */
    935             private function httpClient(): ?ClientInterface
    936             {
+   937   751x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
    938             }
    939
    940             /**
    941              * Read the HTTP client wrapper out of its SensitiveParameterValue.
    942              *
    943              * @throws LogicException If the held value is not an HttpClientInterface
    944              *
    945              * @return HttpClientInterface|null The wrapper given to the constructor or built, or null before it is built
    946              */
    947             private function httpClientWrapper(): ?HttpClientInterface
    948             {
+   949   750x          return null === $this->httpClientWrapper ? null : HeldValue::httpClient($this->httpClientWrapper);
    950             }
    951
    952             /**
    953              * Report a retry to telemetry before the request is sent again.
    954              *
    955              * The retry is recorded with the outcome 'retry'. The delay is worked out only when there
    956              * is telemetry to record it, and anything that throws while it is worked out or recorded is
    957              * dropped, so recording a retry never changes what the request returns.
    958              *
    959              * @param RequestInterface $safe      The request with its credentials redacted; its path is the endpoint
    960              *                                    (for example '/stores')
    961              * @param int              $attempt   The 1-based number of the send about to happen (the first retry is 2)
    962              * @param callable(): int  $delayMs   Gives the milliseconds waited before this send: the wait after a
    963              *                                    refused response, or the time since a failed send ended
    964              * @param ?Throwable       $exception What the failed send threw, or null after a refused response
    965              */
    966             private function recordRetry(RequestInterface $safe, int $attempt, callable $delayMs, ?Throwable $exception): void
    967             {
    968                 try {
+   969    55x              $this->telemetry?->recordRetryAttempt(
+   970    55x                  $safe->getUri()->getPath(),
+   971    55x                  $attempt,
+   972    55x                  $delayMs(),
+   973    55x                  'retry',
+   974    55x                  $exception,
+   975    55x              );
+   976     2x          } catch (Throwable) {
    977                 }
    978             }
    979
    980             /**
    981              * Build the exception for a request the HTTP client could not send.
    982              *
    983              * The exception carries the redacted request, the failure's message cut to 8 KiB and
    984              * the class name of what was thrown. It takes them as strings and never the throwable
    985              * itself, so its own trace cannot hold the HTTP client's exception, which may hold the
    986              * real request, credentials included.
    987              *
    988              * @param RequestInterface $safe    The request with its credentials redacted
    989              * @param string           $class   The class of what was thrown
    990              *                                  (for example 'GuzzleHttp\Exception\ConnectException')
    991              * @param string           $message The message of what was thrown (for example 'Connection refused')
    992              *
    993              * @throws InvalidArgumentException If message translation parameters are invalid
    994              * @throws ReflectionException      If exception location capture fails
    995              *
    996              * @return NetworkException A Request failure whose context holds `message` and `exception`
    997              */
    998             private function requestFailure(RequestInterface $safe, string $class, string $message): NetworkException
    999             {
+  1000   124x          return NetworkError::Request->exception(request: $safe, context: [
+  1001   124x              'message' => Translator::trans(Messages::NETWORK_ERROR, ['message' => ErrorText::cut($message)]),
+  1002   124x              'exception' => $class,
+  1003   124x          ]);
   1004             }
   1005
   1006             /**
   1007              * Read the map of resendable requests out of its SensitiveParameterValue.
   1008              *
   1009              * @throws LogicException If the held value is not a WeakMap
   1010              *
   1011              * @return WeakMap<object, mixed> The requests built by request() that may be sent again, each mapped to true
   1012              */
   1013             private function resendable(): WeakMap
   1014             {
+  1015   696x          if ($this->resendable->getValue() instanceof WeakMap) {
+  1016   696x              return $this->resendable->getValue();
   1017                 }
   1018
   1019                 throw new LogicException('The resendable requests must be held in a WeakMap.');
   1020             }
   1021
   1022             /**
   1023              * Read the map of requests whose refused responses are not retried out of its SensitiveParameterValue.
   1024              *
   1025              * @throws LogicException If the held value is not a WeakMap
   1026              *
   1027              * @return WeakMap<object, mixed> The requests built by request() from a context that does not retry responses,
   1028              *                                each mapped to true
   1029              */
   1030             private function responsesNotRetried(): WeakMap
   1031             {
+  1032   697x          if ($this->responsesNotRetried->getValue() instanceof WeakMap) {
+  1033   697x              return $this->responsesNotRetried->getValue();
   1034                 }
   1035
   1036                 throw new LogicException('The requests whose responses are not retried must be held in a WeakMap.');
   1037             }
   1038
   1039             /**
   1040              * Send a token request built by an authentication strategy.
   1041              *
   1042              * The request is built from the context exactly as given (method, URL, headers
   1043              * and body) and sent through the HTTP client, with the usual retry policy when
   1044              * the context says it may be resent. It bypasses HttpService, so it never
   1045              * reaches the request events or getLastRequest(), and it never carries the
   1046              * Authorization header. The retry strategy, telemetry and any exception
   1047              * receive a copy without its body, which holds the client secret.
   1048              *
   1049              * @param RequestContext $context The token request built by the authentication strategy
   1050              *
   1051              * @throws ClientThrowable          If a PSR-17 factory or the HTTP client is not available
   1052              * @throws InvalidArgumentException If message translation parameters are invalid
   1053              * @throws ReflectionException      If exception location capture fails
   1054              * @throws Throwable                If the request fails and cannot be recovered
   1055              *
   1056              * @return ResponseInterface The issuer's response, whatever its status
   1057              */
   1058             private function sendAuthenticationRequest(#[SensitiveParameter] RequestContext $context): ResponseInterface
   1059             {
+  1060    62x          $request = $this->getHttpRequestFactory()->createRequest(
+  1061    62x              method: $context->getMethod()->value,
+  1062    62x              uri: $context->getUrl(),
+  1063    62x          );
   1064
+  1065    62x          foreach ($context->getHeaders() as $name => $value) {
+  1066    60x              $request = $request->withHeader($name, $value);
   1067                 }
   1068
+  1069    62x          $body = $context->getBody();
   1070
+  1071    62x          if ($body instanceof StreamInterface) {
+  1072    60x              $request = $request->withBody($body);
   1073                 }
   1074
+  1075    62x          return $this->sendPrepared(
+  1076    62x              RequestRedactor::withoutBody($request, $this->getHttpStreamFactory()),
+  1077    62x              new SensitiveParameterValue($request),
+  1078    62x              $context->isResendable(),
+  1079    62x              $context->retriesResponses(),
+  1080    62x              false,
+  1081    62x          );
   1082             }
   1083
   1084             /**
   1085              * Send a request whose real copy is hidden from traces and dumps.
   1086              *
   1087              * Every frame and closure below this point receives the redacted copy for
   1088              * telemetry, the retry strategy and exceptions, and the real request only
   1089              * wrapped in a SensitiveParameterValue, which is unwrapped solely for the
   1090              * PSR-18 client.
   1091              *
   1092              * @param RequestInterface               $safe                 The request with its credentials redacted
   1093              * @param SensitiveParameterValue<mixed> $real                 The request as it is sent on the wire
   1094              * @param bool                           $resendable           Whether the request may be sent again after a transport
   1095              *                                                             error or a 408, 422, 502, 503 or 504
   1096              * @param bool                           $retryResponses       Whether the request may be sent again after a refused
   1097              *                                                             response
   1098              * @param bool                           $refreshAuthorization Whether a retry after a refused response carries a fresh
   1099              *                                                             Authorization header (true only for a request request()
   1100              *                                                             built with the authentication service's header)
   1101              *
   1102              * @throws ConfigurationException   If no PSR-18 HTTP client was given and none can be discovered
   1103              * @throws InvalidArgumentException If message translation parameters are invalid
   1104              * @throws ReflectionException      If exception location capture fails
   1105              * @throws Throwable                If the request fails and cannot be recovered
   1106              *
   1107              * @return ResponseInterface The HTTP response
   1108              */
   1109             private function sendPrepared(
   1110                 RequestInterface $safe,
   1111                 SensitiveParameterValue $real,
   1112                 bool $resendable,
   1113                 bool $retryResponses,
   1114                 bool $refreshAuthorization,
   1115             ): ResponseInterface {
+  1116   716x          $this->getHttpClientWrapper();
   1117
+  1118   712x          $task = function () use (
+  1119   712x              $safe,
+  1120   712x              $real,
+  1121   712x              $resendable,
+  1122   712x              $retryResponses,
+  1123   712x              $refreshAuthorization,
+  1124   712x          ): FailureInterface | SuccessInterface {
   1125                     try {
+  1126   712x                  $response = $this->executeSingleRequest(
+  1127   712x                      $safe,
+  1128   712x                      $real,
+  1129   712x                      $resendable,
+  1130   712x                      $retryResponses,
+  1131   712x                      $refreshAuthorization,
+  1132   712x                  );
   1133
+  1134   604x                  return new Success($response);
+  1135   110x              } catch (Throwable $throwable) {
+  1136   110x                  return new Failure($throwable);
   1137                     }
+  1138   712x          };
   1139
+  1140   712x          $results = $this->executeParallel([$task], 1, true);
   1141
+  1142   712x          if (! isset($results[0])) {
   1143                     $context = ['message' => 'No result returned from request execution'];
   1144
   1145                     throw new NetworkException(kind: NetworkError::Unexpected, context: $context);
   1146                 }
   1147
+  1148   712x          $result = $results[0];
   1149
+  1150   712x          if ($result instanceof FailureInterface) {
+  1151   110x              throw $result->err();
   1152                 }
   1153
   1154                 /** @var ResponseInterface */
+  1155   604x          return $result->unwrap();
   1156             }
   1157
   1158             /**
   1159              * Read the map of requests that carry the authentication service's header out of its SensitiveParameterValue.
   1160              *
   1161              * @throws LogicException If the held value is not a WeakMap
   1162              *
   1163              * @return WeakMap<object, mixed> The requests built by request() with the authentication service's
   1164              *                                Authorization header, each mapped to true
   1165              */
   1166             private function serviceAuthorized(): WeakMap
   1167             {
+  1168   687x          if ($this->serviceAuthorized->getValue() instanceof WeakMap) {
+  1169   687x              return $this->serviceAuthorized->getValue();
   1170                 }
   1171
   1172                 throw new LogicException('The requests that carry the service header must be held in a WeakMap.');
   1173             }
   1174
   1175             /**
   1176              * Send a request once, or through the retry strategy when it may be resent after a transport error.
   1177              *
   1178              * The retry strategy is given only the retries left of the request's budget, as
   1179              * `max_retries` in its config, and every send it makes is counted against that
   1180              * budget. Each send the retry strategy makes after the first is a retry after a
   1181              * transport error, and is reported to telemetry before it is sent, with the time
   1182              * since the failed send ended and what that send threw. Anything telemetry throws
   1183              * while it records the retry is dropped.
   1184              *
   1185              * @param RequestInterface               $safe       The request with its credentials redacted, given to telemetry
   1186              *                                                   and the retry strategy
   1187              * @param SensitiveParameterValue<mixed> $real       The request as it is sent on the wire
   1188              * @param bool                           $resendable Whether the retry strategy may send the request again
   1189              * @param int                            $sends      The number of times the request has been sent so far, raised by
   1190              *                                                   one for each send made here
   1191              *
   1192              * @throws Throwable If the request fails and the retry strategy does not recover it
   1193              *
   1194              * @return ResponseInterface The HTTP response, whatever its status
   1195              */
   1196             private function transmit(
   1197                 RequestInterface $safe,
   1198                 SensitiveParameterValue $real,
   1199                 bool $resendable,
   1200                 int &$sends,
   1201             ): ResponseInterface {
+  1202   712x          $retriesLeft = $this->maxRetries - $sends;
   1203
+  1204   712x          if (0 >= $retriesLeft || ! $resendable) {
+  1205   598x              ++$sends;
   1206
+  1207   598x              return $this->executeRequest($safe, $real);
   1208                 }
   1209
+  1210   134x          $calls = 0;
+  1211   134x          $endedAt = 0;
+  1212   134x          $failure = null;
   1213
+  1214   134x          return $this->retryStrategy->execute(
+  1215   134x              function () use ($safe, $real, &$sends, &$calls, &$endedAt, &$failure): ResponseInterface {
+  1216   134x                  if (0 < $calls) {
+  1217    11x                      $this->recordRetry(
+  1218    11x                          $safe,
+  1219    11x                          $sends + 1,
+  1220    11x                          static fn (): int => (int) ((hrtime(true) - $endedAt) / 1_000_000),
+  1221    11x                          $failure,
+  1222    11x                      );
   1223                         }
   1224
+  1225   134x                  ++$calls;
+  1226   134x                  ++$sends;
   1227
   1228                         try {
+  1229   134x                      return $this->executeRequest($safe, $real);
+  1230    76x                  } catch (Throwable $throwable) {
+  1231    76x                      $failure = $throwable;
   1232
+  1233    76x                      throw $throwable;
   1234                         } finally {
+  1235   134x                      $endedAt = hrtime(true);
   1236                         }
+  1237   134x              },
+  1238   134x              ['request' => $safe, 'max_retries' => $retriesLeft],
+  1239   134x          );
   1240             }
   1241
   1242             /**
   1243              * Whether waiting the given total before the next response retry would pass the limit on waiting.
   1244              *
   1245              * With no limit nothing is too long. A limit of 0 makes every response retry too long, even one
   1246              * that would not wait at all.
   1247              *
   1248              * @param  int  $waited The milliseconds this request will have waited in all once the next wait ends
   1249              * @return bool True when the refused response should be returned instead of waiting and resending
   1250              */
   1251             private function waitsTooLong(int $waited): bool
   1252             {
+  1253    54x          return null !== $this->maxRetryAfterWaitMs
+  1254    54x              && (0.0 === $this->maxRetryAfterWaitMs || $this->maxRetryAfterWaitMs < $waited);
   1255             }
   1256
   1257             /**
   1258              * Give a request the Authorization header the authentication service gives now.
   1259              *
   1260              * A token can expire while a refused request waits to be sent again, so the
   1261              * header is asked for again, which refreshes the token when it is due. Without
   1262              * an authentication service, or when it gives no header, the request is kept
   1263              * as it is, with the header it was built with.
   1264              *
   1265              * @param SensitiveParameterValue<mixed> $real The request as it is sent on the wire
   1266              *
   1267              * @throws AuthenticationException  If no usable header can be produced, or the PSR-7 library rejects it
   1268              * @throws ClientThrowable          If a PSR-17 factory is not available
   1269              * @throws InvalidArgumentException If message translation parameters are invalid
   1270              * @throws ReflectionException      If exception location capture fails
   1271              * @throws Throwable                If the token request fails
   1272              *
   1273              * @return SensitiveParameterValue<mixed> The request to send next, held like the one given
   1274              */
   1275             private function withCurrentAuthorization(SensitiveParameterValue $real): SensitiveParameterValue
   1276             {
+  1277     1x          if (! $this->authenticationService instanceof AuthenticationServiceInterface) {
   1278                     return $real;
   1279                 }
   1280
+  1281     1x          $header = $this->authenticationService->getAuthorizationHeader(
+  1282     1x              $this->getHttpStreamFactory(),
+  1283     1x              $this->sendAuthenticationRequest(...),
+  1284     1x          );
   1285
+  1286     1x          if (null === $header) {
   1287                     return $real;
   1288                 }
   1289
+  1290     1x          return new SensitiveParameterValue(self::withAuthorization(HeldValue::request($real), $header));
   1291             }
   1292         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

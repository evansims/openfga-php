[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestManager.php`

# `src/Network/RequestManager.php`

**100.0%** of lines covered: 329 of 329.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/Network/RequestManager.php) at `15127cd`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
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
     29         use OpenFGA\Services\{AuthenticationServiceInterface, RenewingAuthenticationService};
     30         use OpenFGA\Translation\Translator;
     31         use Override;
     32         use Psr\Http\Client\ClientInterface;
     33         use Psr\Http\Message\{RequestFactoryInterface, RequestInterface, ResponseFactoryInterface, ResponseInterface, StreamFactoryInterface, StreamInterface};
     34         use PsrDiscovery\Discover;
     35         use ReflectionException;
     36         use SensitiveParameter;
     37         use SensitiveParameterValue;
     38         use Throwable;
     39         use WeakMap;
     40
     41         use function array_key_exists;
     42         use function count;
     43         use function hrtime;
     44         use function in_array;
     45         use function is_array;
     46         use function is_int;
     47         use function is_nan;
     48         use function is_string;
     49         use function parse_url;
     50         use function sprintf;
     51         use function strcasecmp;
     52
     53         /**
     54          * Concrete implementation of HTTP request management for OpenFGA API communication.
     55          *
     56          * This class provides the core HTTP communication layer for the OpenFGA SDK,
     57          * handling all aspects of request construction, execution, and response processing.
     58          * It integrates with PSR-7 HTTP message interfaces and PSR-18 HTTP clients to
     59          * provide a flexible, testable HTTP transport layer.
     60          *
     61          * The RequestManager manages:
     62          * - PSR-17 factory auto-discovery and configuration
     63          * - HTTP client configuration and request execution
     64          * - Authentication header management
     65          * - Request URL construction and routing
     66          * - Error response parsing and exception handling
     67          * - User-Agent header management for SDK identification
     68          *
     69          * The implementation uses lazy initialization for PSR components, automatically
     70          * discovering suitable implementations when not explicitly provided. This ensures
     71          * compatibility with a wide range of HTTP libraries while maintaining optimal
     72          * performance.
     73          *
     74          * @see RequestManagerInterface Request manager interface
     75          * @see ClientInterface PSR-18 HTTP client
     76          */
     77         final class RequestManager implements RequestManagerInterface
     78         {
     79             /**
     80              * The statuses that send a resendable request again, beside the 429 that sends any request again.
     81              */
     82             private const array RESENDABLE_RETRY_STATUSES = [408, 422, 502, 503, 504];
     83
     84             /**
     85              * The static Authorization header value, held so that only the request it is sent with reveals it, or null.
     86              *
     87              * @var SensitiveParameterValue<mixed>|null
     88              */
     89             private readonly ?SensitiveParameterValue $authorizationHeader;
     90
     91             /**
     92              * Concurrent executor for parallel task execution.
     93              */
     94             private readonly ConcurrentExecutorInterface $concurrentExecutor;
     95
     96             /**
     97              * The most milliseconds one API request may wait in all before resending refused requests, or null for no limit.
     98              */
     99             private readonly ?float $maxRetryAfterWaitMs;
    100
    101             /**
    102              * A WeakMap of the PSR-7 requests built by request() that may be sent again after a transport error.
    103              *
    104              * Each request carries its real headers, Authorization included, so the map is held where dumps cannot read it.
    105              *
    106              * @var SensitiveParameterValue<mixed>
    107              */
    108             private readonly SensitiveParameterValue $resendable;
    109
    110             /**
    111              * A WeakMap of the PSR-7 requests built by request() whose answers have a size ceiling, each mapped to it in bytes.
    112              *
    113              * It is held like the resendable requests, for the same reason.
    114              *
    115              * @var SensitiveParameterValue<mixed>
    116              */
    117             private readonly SensitiveParameterValue $responseCeilings;
    118
    119             /**
    120              * A WeakMap of the PSR-7 requests built by request() whose refused responses are returned without a retry.
    121              *
    122              * It is held like the resendable requests, for the same reason.
    123              *
    124              * @var SensitiveParameterValue<mixed>
    125              */
    126             private readonly SensitiveParameterValue $responsesNotRetried;
    127
    128             /**
    129              * Retry strategy for handling failures.
    130              */
    131             private readonly RetryStrategyInterface $retryStrategy;
    132
    133             /**
    134              * A WeakMap of the PSR-7 requests built by request() with the authentication service's Authorization header.
    135              *
    136              * Each is mapped to the RetryWait its token request drew on, so sending it goes on from the same budget.
    137              * Only these are given a fresh header when sent again, so the SDK's token never goes on a request
    138              * it did not build. It is held like the resendable requests, for the same reason.
    139              *
    140              * @var SensitiveParameterValue<mixed>
    141              */
    142             private readonly SensitiveParameterValue $serviceAuthorized;
    143
    144             /**
    145              * The PSR-18 client, given or discovered on first use, held so that only the wrapper receives it, or null.
    146              *
    147              * @var SensitiveParameterValue<mixed>|null
    148              */
    149             private ?SensitiveParameterValue $httpClient;
    150
    151             /**
    152              * HTTP client wrapper for making requests, given or built on first use, held like the PSR-18 client, or null.
    153              *
    154              * @var SensitiveParameterValue<mixed>|null
    155              */
    156             private ?SensitiveParameterValue $httpClientWrapper;
    157
    158             /**
    159              * Create a new RequestManager for OpenFGA API communication.
    160              *
    161              * Constructs a request manager with the specified configuration for communicating
    162              * with the OpenFGA API. PSR components can be explicitly provided for testing
    163              * or specific HTTP client requirements, or left null for automatic discovery.
    164              *
    165              * @param string                              $url                   The base URL for the OpenFGA API endpoint
    166              * @param int                                 $maxRetries            Maximum number of retry attempts for failed requests
    167              * @param string|null                         $authorizationHeader   Optional Authorization header value for API authentication (deprecated - use authenticationService)
    168              * @param ClientInterface|null                $httpClient            Optional PSR-18 HTTP client, auto-discovered if not provided
    169              * @param ResponseFactoryInterface|null       $httpResponseFactory   Optional PSR-17 response factory, auto-discovered if not provided
    170              * @param StreamFactoryInterface|null         $httpStreamFactory     Optional PSR-17 stream factory, auto-discovered if not provided
    171              * @param RequestFactoryInterface|null        $httpRequestFactory    Optional PSR-17 request factory, auto-discovered if not provided
    172              * @param ?TelemetryInterface                 $telemetry
    173              * @param HttpClientInterface|null            $httpClientWrapper     Optional HTTP client wrapper
    174              * @param RetryStrategyInterface|null         $retryStrategy         Optional retry strategy
    175              * @param ConcurrentExecutorInterface|null    $concurrentExecutor    Optional concurrent executor
    176              * @param AuthenticationServiceInterface|null $authenticationService Optional authentication service for dynamic header resolution
    177              * @param float|null                          $maxRetryAfterWait     The most seconds one API request may wait in all before resending refused responses (for example 2.0), counting the waits of any token request made for it; 90 seconds by default, null for no limit, and a negative or NaN value is treated as 0, which turns response retries off
    178              */
    179             public function __construct(
    180                 private readonly string $url,
    181                 private readonly int $maxRetries,
    182                 #[SensitiveParameter]
    183                 ?string $authorizationHeader = null,
    184                 #[SensitiveParameter]
    185                 ?ClientInterface $httpClient = null,
    186                 private ?ResponseFactoryInterface $httpResponseFactory = null,
    187                 private ?StreamFactoryInterface $httpStreamFactory = null,
    188                 private ?RequestFactoryInterface $httpRequestFactory = null,
    189                 private readonly ?TelemetryInterface $telemetry = null,
    190                 #[SensitiveParameter]
    191                 ?HttpClientInterface $httpClientWrapper = null,
    192                 ?RetryStrategyInterface $retryStrategy = null,
    193                 ?ConcurrentExecutorInterface $concurrentExecutor = null,
    194                 private readonly ?AuthenticationServiceInterface $authenticationService = null,
    195                 ?float $maxRetryAfterWait = 90.0,
    196             ) {
+   197   933x          $this->authorizationHeader = null === $authorizationHeader
+   198   892x              ? null
+   199    42x              : new SensitiveParameterValue($authorizationHeader);
+   200   933x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
+   201   933x          $this->httpClientWrapper = null === $httpClientWrapper ? null : new SensitiveParameterValue($httpClientWrapper);
+   202   933x          $this->retryStrategy = $retryStrategy ?? new ExponentialBackoffRetryStrategy($this->maxRetries);
+   203   933x          $this->concurrentExecutor = $concurrentExecutor ?? new FiberConcurrentExecutor;
+   204   933x          $this->resendable = new SensitiveParameterValue(new WeakMap);
+   205   933x          $this->responseCeilings = new SensitiveParameterValue(new WeakMap);
+   206   933x          $this->responsesNotRetried = new SensitiveParameterValue(new WeakMap);
+   207   933x          $this->serviceAuthorized = new SensitiveParameterValue(new WeakMap);
+   208   933x          $this->maxRetryAfterWaitMs = match (true) {
+   209   933x              null === $maxRetryAfterWait => null,
+   210   929x              is_nan($maxRetryAfterWait), 0.0 > $maxRetryAfterWait => 0.0,
+   211   927x              default => $maxRetryAfterWait * 1000.0,
+   212   933x          };
    213             }
    214
    215             /**
    216              * Describe the request manager for var_dump() and print_r() without revealing credentials.
    217              *
    218              * Only the base URL, the retry limit and whether a static Authorization header is
    219              * configured are shown. The header value, the HTTP client and the authentication
    220              * service are left out. dump(), var_export() and an (array) cast read the properties
    221              * directly: they see a SensitiveParameterValue in place of the header value, the
    222              * PSR-18 client, its wrapper and the requests kept for resending, and the other
    223              * collaborators as they are. serialize() of a request manager throws, because a
    224              * SensitiveParameterValue cannot be serialized.
    225              *
    226              * @return array{url: string, maxRetries: int, authorizationHeader: string|null} The base URL, the retry limit,
    227              *                                                                               and '[redacted]' or null for the
    228              *                                                                               static header
    229              */
    230             public function __debugInfo(): array
    231             {
+   232    38x          return [
+   233    38x              'url' => $this->url,
+   234    38x              'maxRetries' => $this->maxRetries,
+   235    38x              'authorizationHeader' => null === $this->authorizationHeader ? null : RequestRedactor::PLACEHOLDER,
+   236    38x          ];
    237             }
    238
    239             /**
    240              * @inheritDoc
    241              *
    242              * @throws InvalidArgumentException If message translation parameters are invalid
    243              * @throws ReflectionException      If exception location capture fails
    244              */
    245             #[Override]
    246             public static function handleResponseException(
    247                 ResponseInterface $response,
    248                 ?RequestInterface $request = null,
    249             ): never {
+   250   242x          $handles = [
+   251   242x              400 => NetworkError::Invalid,
+   252   242x              401 => NetworkError::Unauthenticated,
+   253   242x              403 => NetworkError::Forbidden,
+   254   242x              404 => NetworkError::UndefinedEndpoint,
+   255   242x              409 => NetworkError::Conflict,
+   256   242x              422 => NetworkError::Timeout,
+   257   242x              500 => NetworkError::Server,
+   258   242x          ];
    259
+   260   242x          $status = $response->getStatusCode();
+   261   242x          $kind = $handles[$status] ?? NetworkError::Unexpected;
+   262   242x          $fallback = isset($handles[$status])
+   263   183x              ? 'Unknown error'
+   264    61x              : Translator::trans(Messages::NETWORK_UNEXPECTED_STATUS, ['status_code' => $status]);
    265
+   266   242x          throw $kind->exception(request: $request, response: $response, context: self::parseError($response, $fallback));
    267             }
    268
    269             /**
    270              * Read the path of the base URL every API request is sent under.
    271              *
    272              * @internal Only HttpService calls this, to name the operation a request path addresses
    273              *
    274              * @return string The base URL's path (for example '/fga' for 'https://gw.example/fga'), or '' when it has none
    275              */
    276             public function basePath(): string
    277             {
+   278   674x          $path = parse_url($this->url, PHP_URL_PATH);
    279
+   280   674x          return is_string($path) ? $path : '';
    281             }
    282
    283             /**
    284              * Execute multiple tasks concurrently using Fibers.
    285              *
    286              * This method creates and manages Fibers for concurrent execution of the
    287              * provided tasks. It respects the maximum parallelism limit and efficiently
    288              * schedules fiber execution to maximize throughput.
    289              *
    290              * @param array<callable(): (FailureInterface|SuccessInterface)> $tasks               Array of tasks to execute concurrently
    291              * @param int                                                    $maxParallelRequests Maximum concurrent requests
    292              * @param bool                                                   $stopOnFirstError    Whether to stop on first error
    293              *
    294              * @throws Throwable If task execution fails
    295              *
    296              * @return array<FailureInterface|SuccessInterface> Results from all tasks in the same order as input
    297              */
    298             public function executeParallel(array $tasks, int $maxParallelRequests, bool $stopOnFirstError): array
    299             {
+   300   774x          if ([] === $tasks) {
+   301     1x              return [];
    302                 }
    303
    304                 // If no parallelism requested or only one task, execute sequentially
+   305   773x          if (1 >= $maxParallelRequests || 1 === count($tasks) || ! $this->concurrentExecutor->supportsConcurrency()) {
+   306   765x              return $this->executeSequential($tasks, $stopOnFirstError);
    307                 }
    308
    309                 // Use the concurrent executor for parallel execution
    310                 /** @var array<int, callable(): (FailureInterface|SuccessInterface)> $tasks */
+   311     8x          $results = $this->concurrentExecutor->executeParallel($tasks, $maxParallelRequests, $stopOnFirstError);
    312
    313                 // Convert any Throwables to Failure results
+   314     8x          return array_map(static function ($result): FailureInterface | SuccessInterface {
+   315     8x              if ($result instanceof Throwable) {
+   316     1x                  return new Failure($result);
    317                     }
    318
+   319     8x              return $result;
+   320     8x          }, $results);
    321             }
    322
    323             /**
    324              * @inheritDoc
    325              *
    326              * @throws InvalidArgumentException If message translation parameters are invalid
    327              * @throws LogicException           If the held HTTP client is not a PSR-18 client
    328              * @throws ReflectionException      If exception location capture fails
    329              */
    330             #[Override]
    331             public function getHttpClient(): ClientInterface
    332             {
+   333   802x          $httpClient = $this->httpClient();
    334
+   335   802x          if (! $httpClient instanceof ClientInterface) {
+   336    53x              $httpClient = DiscoveredHttpClient::find();
    337
+   338    53x              if (null === $httpClient) {
+   339     5x                  throw ConfigurationError::HttpClientMissing->exception();
    340                     }
    341
+   342    48x              $this->httpClient = new SensitiveParameterValue($httpClient);
    343                 }
    344
+   345   797x          return $httpClient;
    346             }
    347
    348             /**
    349              * @inheritDoc
    350              *
    351              * @throws InvalidArgumentException If message translation parameters are invalid
    352              * @throws ReflectionException      If exception location capture fails
    353              */
    354             #[Override]
    355             public function getHttpRequestFactory(): RequestFactoryInterface
    356             {
+   357   800x          if (! $this->httpRequestFactory instanceof RequestFactoryInterface) {
+   358    44x              $httpRequestFactory = Discover::httpRequestFactory();
    359
+   360    44x              if (null === $httpRequestFactory) {
    361                         throw ConfigurationError::HttpRequestFactoryMissing->exception();
    362                     }
    363
+   364    44x              $this->httpRequestFactory = $httpRequestFactory;
    365                 }
    366
+   367   800x          return $this->httpRequestFactory;
    368             }
    369
    370             /**
    371              * @inheritDoc
    372              *
    373              * @throws InvalidArgumentException If message translation parameters are invalid
    374              * @throws ReflectionException      If exception location capture fails
    375              */
    376             #[Override]
    377             public function getHttpResponseFactory(): ResponseFactoryInterface
    378             {
+   379     1x          if (! $this->httpResponseFactory instanceof ResponseFactoryInterface) {
    380                     $httpResponseFactory = Discover::httpResponseFactory();
    381
    382                     if (null === $httpResponseFactory) {
    383                         throw ConfigurationError::HttpResponseFactoryMissing->exception();
    384                     }
    385
    386                     $this->httpResponseFactory = $httpResponseFactory;
    387                 }
    388
+   389     1x          return $this->httpResponseFactory;
    390             }
    391
    392             /**
    393              * @inheritDoc
    394              *
    395              * @throws InvalidArgumentException If message translation parameters are invalid
    396              * @throws ReflectionException      If exception location capture fails
    397              */
    398             #[Override]
    399             public function getHttpStreamFactory(): StreamFactoryInterface
    400             {
+   401   836x          if (! $this->httpStreamFactory instanceof StreamFactoryInterface) {
+   402    44x              $httpStreamFactory = Discover::httpStreamFactory();
    403
+   404    44x              if (null === $httpStreamFactory) {
    405                         throw ConfigurationError::HttpStreamFactoryMissing->exception();
    406                     }
    407
+   408    44x              $this->httpStreamFactory = $httpStreamFactory;
    409                 }
    410
+   411   836x          return $this->httpStreamFactory;
    412             }
    413
    414             /**
    415              * @inheritDoc
    416              *
    417              * @throws AuthenticationException  If the PSR-7 library rejects the Authorization header value: the SDK's, or
    418              *                                  the request context's own when the SDK has none
    419              * @throws InvalidArgumentException If message translation parameters are invalid
    420              * @throws ReflectionException      If exception location capture fails
    421              * @throws Throwable                If authentication header retrieval fails
    422              */
    423             #[Override]
    424             public function request(ClientRequestInterface $request): RequestInterface
    425             {
    426                 try {
+   427   835x              $context = $request->getRequest($this->getHttpStreamFactory());
+   428     9x          } catch (JsonException $jsonException) {
+   429     9x              if (JSON_ERROR_UTF8 !== $jsonException->getCode()) {
+   430     1x                  throw $jsonException;
    431                     }
    432
+   433     8x              $message = Translator::trans(Messages::REQUEST_INVALID_ENCODING);
    434
+   435     8x              throw ClientError::Validation->exception(context: ['message' => $message]);
    436                 }
    437
+   438   826x          $method = $context->getMethod();
+   439   826x          $uri = $context->getUrl();
+   440   826x          $headers = $context->getHeaders();
+   441   826x          $body = $context->getBody();
    442
+   443   826x          if ($context->useApiUrl()) {
+   444   824x              $uri = $this->url . '/' . trim($uri, '/');
    445                 }
    446
+   447   826x          $headers['User-Agent'] = sprintf('openfga-sdk php/%s', Client::VERSION);
+   448   826x          $headers['Content-Type'] ??= 'application/json';
    449
    450                 // Try to get authorization header from authentication service first, then fall back to static header
+   451   826x          $retryWait = new RetryWait($this->maxRetryAfterWaitMs);
+   452   826x          $authHeader = $this->serviceAuthorization($retryWait);
+   453   760x          $fromService = null !== $authHeader;
+   454   760x          $authHeader ??= $this->authorizationHeader();
    455
+   456   760x          $built = $this->getHttpRequestFactory()->createRequest(
+   457   760x              method: $method->value,
+   458   760x              uri: $uri,
+   459   760x          );
    460
+   461   760x          foreach ($headers as $name => $value) {
+   462   760x              if (0 === strcasecmp($name, 'Authorization')) {
+   463     6x                  $authHeader ??= $value;
    464
+   465     6x                  continue;
    466                     }
    467
+   468   760x              $built = $built->withHeader($name, $value);
    469                 }
    470
+   471   760x          if (null !== $authHeader) {
+   472   152x              $built = self::withAuthorization($built, $authHeader);
    473                 }
    474
+   475   755x          if ($body instanceof StreamInterface) {
+   476   363x              $built = $built->withBody($body);
    477                 }
    478
+   479   755x          if ($context->isResendable()) {
+   480   609x              $resendable = $this->resendable();
+   481   609x              $resendable[$built] = true;
    482                 }
    483
+   484   755x          if (! $context->retriesResponses()) {
+   485    55x              $responsesNotRetried = $this->responsesNotRetried();
+   486    55x              $responsesNotRetried[$built] = true;
    487                 }
    488
+   489   755x          if ($fromService) {
+   490   115x              $serviceAuthorized = $this->serviceAuthorized();
+   491   115x              $serviceAuthorized[$built] = $retryWait;
    492                 }
    493
+   494   755x          $ceiling = $context->maxResponseBytes();
    495
+   496   755x          if (null !== $ceiling) {
+   497   205x              $responseCeilings = $this->responseCeilings();
+   498   205x              $responseCeilings[$built] = $ceiling;
    499                 }
    500
+   501   755x          return $built;
    502             }
    503
    504             /**
    505              * Read the size ceiling of the answer to a request built by request().
    506              *
    507              * @internal Only HttpService calls this, to limit how much of the response it reads
    508              *
    509              * @param RequestInterface $request The request as request() built it
    510              *
    511              * @throws LogicException If the held ceilings are not in a WeakMap
    512              *
    513              * @return int|null The most bytes a valid answer takes (for example 1048576), or null when only the client's
    514              *                  limit applies
    515              */
    516             public function responseCeiling(#[SensitiveParameter] RequestInterface $request): ?int
    517             {
    518                 /** @var mixed $ceiling */
+   519   700x          $ceiling = $this->responseCeilings()[$request] ?? null;
    520
+   521   700x          return is_int($ceiling) ? $ceiling : null;
    522             }
    523
    524             /**
    525              * @inheritDoc
    526              *
    527              * @throws ConfigurationException   If no PSR-18 HTTP client was given and none can be discovered
    528              * @throws InvalidArgumentException If message translation parameters are invalid
    529              * @throws ReflectionException      If exception location capture fails
    530              * @throws Throwable                If the request fails and cannot be recovered
    531              */
    532             #[Override]
    533             public function send(#[SensitiveParameter] RequestInterface $request): ResponseInterface
    534             {
    535                 /** @var mixed $tokenWait */
+   536   724x          $tokenWait = $this->serviceAuthorized()[$request] ?? null;
    537
+   538   724x          return $this->sendPrepared(
+   539   724x              RequestRedactor::request($request),
+   540   724x              new SensitiveParameterValue($request),
+   541   724x              $this->resendable()->offsetExists($request),
+   542   724x              ! $this->responsesNotRetried()->offsetExists($request),
+   543   724x              $tokenWait instanceof RetryWait,
+   544   724x              $tokenWait instanceof RetryWait ? clone $tokenWait : new RetryWait($this->maxRetryAfterWaitMs),
+   545   724x          );
    546             }
    547
    548             /**
    549              * Send requests built by request() at once, each exactly once.
    550              *
    551              * Use it to send a group of independent requests, such as the chunks of a
    552              * non-transactional write, concurrently through an HTTPlug async client. Check
    553              * sendsConcurrently() first. A telemetry span is opened for every request, with
    554              * its redacted copy, before any is sent, and each is closed with its result once
    555              * all of them have settled. Nothing is retried, neither after a transport failure
    556              * nor after a refused response such as a 429: each response comes back as it
    557              * arrived, whatever its status, for the caller to judge. Whatever the HTTP client
    558              * throws for a request becomes the same Request failure send() builds, carrying
    559              * the redacted request, the class name and cut message of what was thrown, and
    560              * never the throwable itself. A telemetry provider that throws fails only that
    561              * request in the same way; if it throws while opening a span, that request is
    562              * not sent.
    563              *
    564              * @internal Only HttpService calls this, to send the chunks of a write concurrently
    565              *
    566              * @param list<RequestInterface> $requests The requests to send, each as request() built it
    567              *
    568              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    569              * @throws InvalidArgumentException If message translation parameters are invalid
    570              * @throws LogicException           If the HTTP client cannot send asynchronously; check sendsConcurrently() first
    571              * @throws ReflectionException      If exception location capture fails
    572              *
    573              * @return list<NetworkException|ResponseInterface> Each request's response, or its Request failure, in request order
    574              */
    575             public function sendAll(#[SensitiveParameter] array $requests): array
    576             {
+   577    30x          $wrapper = $this->asyncWrapper();
    578
+   579    30x          if (! $wrapper instanceof PsrHttpClient) {
+   580     1x              throw new LogicException("sendAll() needs an HTTP client that implements HTTPlug's HttpAsyncClient; check sendsConcurrently() first.");
    581                 }
    582
+   583    29x          $results = [];
+   584    29x          $opened = [];
+   585    29x          $sending = [];
    586
+   587    29x          foreach ($requests as $index => $request) {
+   588    27x              $safe = RequestRedactor::request($request);
    589
    590                     try {
+   591    27x                  $opened[] = [$index, $safe, $this->telemetry?->startHttpRequest($safe)];
+   592    27x                  $sending[] = $request;
+   593     1x              } catch (Throwable $throwable) {
+   594     1x                  $results[$index] = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    595                     }
    596                 }
    597
+   598    29x          foreach ($wrapper->sendAll($sending) as $position => $outcome) {
+   599    27x              [$index, $safe, $span] = $opened[$position];
+   600    27x              $results[$index] = $this->closeSpan($safe, $span, $outcome);
    601                 }
    602
+   603    29x          ksort($results);
    604
+   605    29x          return array_values($results);
    606             }
    607
    608             /**
    609              * Tell whether sendAll() can send requests concurrently.
    610              *
    611              * True when the HTTP client wrapper is the SDK's own PsrHttpClient and the PSR-18
    612              * client it holds also implements HTTPlug's HttpAsyncClient. A custom wrapper never
    613              * sends concurrently.
    614              *
    615              * @internal Only HttpService calls this, to choose between send() and sendAll()
    616              *
    617              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    618              * @throws InvalidArgumentException If message translation parameters are invalid
    619              * @throws LogicException           If a held HTTP client or wrapper has the wrong type
    620              * @throws ReflectionException      If exception location capture fails
    621              *
    622              * @return bool True when sendAll() may be called
    623              */
    624             public function sendsConcurrently(): bool
    625             {
+   626    29x          return $this->asyncWrapper() instanceof PsrHttpClient;
    627             }
    628
    629             /**
    630              * Tell whether a response refuses a request that may be sent again.
    631              *
    632              * @param  ResponseInterface $response   The response to the request (for example a 429)
    633              * @param  bool              $resendable Whether the request is safe to repeat
    634              * @return bool              True for a 429, or for a 408, 422, 502, 503 or 504 to a resendable request
    635              */
    636             private static function isRefused(ResponseInterface $response, bool $resendable): bool
    637             {
+   638   108x          $status = $response->getStatusCode();
    639
+   640   108x          return 429 === $status || ($resendable && in_array($status, self::RESENDABLE_RETRY_STATUSES, true));
    641             }
    642
    643             /**
    644              * Read the server's error message and error code from an HTTP error response.
    645              *
    646              * OpenFGA answers an error with a JSON object such as
    647              * {"code":"validation_error","message":"invalid relation: nope"}. The message goes under
    648              * `error` and the code under `code`, the code only when it is a string. When the message is
    649              * missing, blank or not a string, `error` holds the code instead, or else the response's
    650              * reason phrase (for example 'Bad Request'), or else the fallback. A body that is a JSON
    651              * string gives that string, and any other body, including a JSON object with neither a
    652              * message nor a code, gives itself as it is under `error`, with no `code`. An empty body
    653              * gives the fallback. Control characters in the text are escaped, such as a line break as
    654              * %0A, and text longer than 8 KiB is cut to 8 KiB.
    655              *
    656              * @param  ResponseInterface                   $response The HTTP error response to read
    657              * @param  string                              $fallback The text for an empty body, or for an error with no
    658              *                                                       message, no code and no reason phrase (for example
    659              *                                                       'Unknown error')
    660              * @return array{error: string, code?: string} The server's message under error, and its code under code
    661              */
    662             private static function parseError(ResponseInterface $response, string $fallback): array
    663             {
+   664   242x          $body = trim((string) $response->getBody());
    665
+   666   242x          if ('' === $body) {
+   667    13x              return ['error' => $fallback];
    668                 }
    669
    670                 try {
    671                     /** @var mixed $decoded */
+   672   229x              $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
+   673     6x          } catch (JsonException) {
+   674     6x              return ['error' => ErrorText::cut($body)];
    675                 }
    676
+   677   223x          if (is_string($decoded)) {
+   678     4x              return ['error' => ErrorText::cut($decoded)];
    679                 }
    680
+   681   219x          if (! is_array($decoded) || (! array_key_exists('message', $decoded) && ! array_key_exists('code', $decoded))) {
+   682    46x              return ['error' => ErrorText::cut($body)];
    683                 }
    684
+   685   173x          $message = isset($decoded['message']) && is_string($decoded['message']) ? $decoded['message'] : '';
+   686   173x          $code = isset($decoded['code']) && is_string($decoded['code']) ? $decoded['code'] : null;
+   687   173x          $reason = $response->getReasonPhrase();
    688
+   689   173x          $error = ['error' => ErrorText::cut(match (true) {
+   690   173x              '' !== trim($message) => $message,
+   691     8x              null !== $code && '' !== trim($code) => $code,
+   692     4x              '' !== $reason => $reason,
+   693   173x              default => $fallback,
+   694   173x          })];
    695
+   696   173x          if (null !== $code) {
+   697   169x              $error['code'] = ErrorText::cut($code);
    698                 }
    699
+   700   173x          return $error;
    701             }
    702
    703             /**
    704              * Put an Authorization header on a request.
    705              *
    706              * @param RequestInterface $request The request to carry the header
    707              * @param string           $header  The header value (for example 'Bearer abc')
    708              *
    709              * @throws AuthenticationException  If the PSR-7 library rejects the value, such as a token with a line break
    710              * @throws InvalidArgumentException If message translation parameters are invalid
    711              * @throws ReflectionException      If exception location capture fails
    712              *
    713              * @return RequestInterface The request with the header set
    714              */
    715             private static function withAuthorization(
    716                 #[SensitiveParameter]
    717                 RequestInterface $request,
    718                 #[SensitiveParameter]
    719                 string $header,
    720             ): RequestInterface {
    721                 try {
+   722   152x              return $request->withHeader('Authorization', $header);
+   723     5x          } catch (Throwable $thrown) {
+   724     5x              throw AuthenticationError::TokenInvalid->exception(context: ['exception' => $thrown::class]);
    725                 }
    726             }
    727
    728             /**
    729              * Read the HTTP client wrapper when it can send concurrently.
    730              *
    731              * @throws ClientThrowable          If the HTTP client is not available and cannot be discovered
    732              * @throws InvalidArgumentException If message translation parameters are invalid
    733              * @throws LogicException           If a held HTTP client or wrapper has the wrong type
    734              * @throws ReflectionException      If exception location capture fails
    735              *
    736              * @return PsrHttpClient|null The wrapper when it is a PsrHttpClient that sends concurrently, or null
    737              */
    738             private function asyncWrapper(): ?PsrHttpClient
    739             {
+   740    37x          $wrapper = $this->getHttpClientWrapper();
    741
+   742    36x          return $wrapper instanceof PsrHttpClient && $wrapper->sendsConcurrently() ? $wrapper : null;
    743             }
    744
    745             /**
    746              * Read the static Authorization header value out of its SensitiveParameterValue.
    747              *
    748              * @throws LogicException If the held value is not a string
    749              *
    750              * @return string|null The header value given to the constructor (for example 'Bearer abc'), or null for none
    751              */
    752             private function authorizationHeader(): ?string
    753             {
+   754   643x          return null === $this->authorizationHeader ? null : HeldValue::string($this->authorizationHeader);
    755             }
    756
    757             /**
    758              * Close a request's telemetry span with what came back for it, and turn a throw into a Request failure.
    759              *
    760              * @param RequestInterface            $safe    The request with its credentials redacted
    761              * @param object|null                 $span    The span startHttpRequest() opened for the request
    762              * @param ResponseInterface|Throwable $outcome The response, or what the HTTP client threw for the request, which
    763              *                                             may hold the real request
    764              *
    765              * @throws InvalidArgumentException If message translation parameters are invalid
    766              * @throws ReflectionException      If exception location capture fails
    767              *
    768              * @return NetworkException|ResponseInterface The response, or the Request failure the span was closed with
    769              */
    770             private function closeSpan(
    771                 RequestInterface $safe,
    772                 ?object $span,
    773                 #[SensitiveParameter]
    774                 ResponseInterface | Throwable $outcome,
    775             ): NetworkException | ResponseInterface {
+   776    27x          if ($outcome instanceof Throwable) {
+   777     5x              $outcome = $this->requestFailure($safe, $outcome::class, $outcome->getMessage());
    778                 }
    779
    780                 try {
+   781    27x              $this->telemetry?->endHttpRequest(
+   782    27x                  $span,
+   783    27x                  $outcome instanceof ResponseInterface ? $outcome : null,
+   784    27x                  $outcome instanceof NetworkException ? $outcome : null,
+   785    27x              );
+   786     1x          } catch (Throwable $throwable) {
+   787     1x              return $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    788                 }
    789
+   790    27x          return $outcome;
    791             }
    792
    793             /**
    794              * Execute a single HTTP request without retry logic.
    795              *
    796              * Performs the actual HTTP request using the configured PSR-18 client. This
    797              * method is called once without a retry strategy, or by the retry strategy for
    798              * each attempt. Whatever the HTTP client throws may hold the real request, in a
    799              * property or in its trace, so every throwable is replaced by a Request failure
    800              * carrying the redacted copy, the original class name and its cut message before
    801              * telemetry or the retry strategy sees it.
    802              *
    803              * @param RequestInterface               $safe The request with its credentials redacted, given to telemetry
    804              * @param SensitiveParameterValue<mixed> $real The request as it is sent on the wire
    805              *
    806              * @throws InvalidArgumentException If message translation parameters are invalid
    807              * @throws NetworkException         When the HTTP client throws anything at all
    808              * @throws ReflectionException      If exception location capture fails
    809              *
    810              * @return ResponseInterface The HTTP response
    811              */
    812             private function executeRequest(RequestInterface $safe, SensitiveParameterValue $real): ResponseInterface
    813             {
+   814   761x          $span = $this->telemetry?->startHttpRequest($safe);
    815
    816                 try {
+   817   761x              $response = $this->getHttpClientWrapper()->send(HeldValue::request($real));
+   818   651x              $this->telemetry?->endHttpRequest($span, $response);
    819
+   820   651x              return $response;
+   821   121x          } catch (Throwable $throwable) {
+   822   121x              $failure = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    823
+   824   121x              $this->telemetry?->endHttpRequest($span, null, $failure);
    825
+   826   121x              throw $failure;
    827                 }
    828             }
    829
    830             /**
    831              * Execute tasks sequentially without Fibers.
    832              *
    833              * @param  array<callable(): (FailureInterface|SuccessInterface)> $tasks            Array of tasks to execute
    834              * @param  bool                                                   $stopOnFirstError Whether to stop on first error
    835              * @return array<FailureInterface|SuccessInterface>
    836              */
    837             private function executeSequential(array $tasks, bool $stopOnFirstError): array
    838             {
+   839   765x          $results = [];
    840
+   841   765x          foreach ($tasks as $task) {
    842                     try {
+   843   765x                  $result = $task();
+   844   765x                  $results[] = $result;
    845
    846                         // Stop if we encounter an error and stopOnFirstError is enabled
+   847   765x                  if ($stopOnFirstError && $result instanceof FailureInterface) {
+   848   765x                      break;
    849                         }
    850                     } catch (Throwable $throwable) {
    851                         $results[] = new Failure($throwable);
    852
    853                         if ($stopOnFirstError) {
    854                             break;
    855                         }
    856                     }
    857                 }
    858
+   859   765x          return $results;
    860             }
    861
    862             /**
    863              * Execute a single HTTP request with retry logic.
    864              *
    865              * Handles the execution of a single HTTP request, applying retry logic
    866              * based on the configured maxRetries setting. A request that is not
    867              * resendable is attempted once after a transport error and never reaches
    868              * the retry strategy's execute(), because the server may already have
    869              * applied it. This method provides a unified execution path for both
    870              * single and concurrent requests.
    871              *
    872              * A response the server refused is answered by sending the request again: a
    873              * 429 for any request that retries responses, and a 408, 422, 502, 503 or 504
    874              * for one that is also resendable. Before each retry the refused response's body
    875              * is closed without being read, and the wait is what its `Retry-After` header
    876              * asks, or else the retry strategy's getRetryDelay() for the number of sends so
    877              * far, never more than 30 seconds. Each retry after a refused response is reported
    878              * to telemetry with that wait before the wait begins, and anything telemetry throws
    879              * while it records the retry is dropped. Transport retries and response retries share
    880              * one budget, so the request is sent at most maxRetries + 1 times in all, not
    881              * counting the resend after a 401 described below. The last response is returned as
    882              * it arrived. Since the waits can outlast a token, a request that request() built
    883              * with the authentication service's Authorization header carries the header the
    884              * service gives at that moment when it is sent again after a refused response. Any other request is sent again as it is.
    885              *
    886              * A 401 to a request that carries a client credentials token of the client's own
    887              * authentication service is answered by discarding that token and sending the
    888              * request once more with a new one, also when it is a write, does not retry
    889              * responses or has no retries left, because the server refused it before acting on
    890              * it. That happens once per SDK call, without a wait, is reported to telemetry as a
    891              * retry, and leaves the retry budget as it was.
    892              *
    893              * When a limit on waiting is set, the refused response is returned instead of
    894              * waiting once the next wait would take the API request's total wait past it,
    895              * counting the waits of the token requests made for it. A limit of 0 returns
    896              * the first refused response. Transport retries are not counted against the limit.
    897              *
    898              * A NetworkException, including one a retry strategy throws, and an
    899              * AuthenticationException from fetching that header, are rethrown as they are;
    900              * anything else the retry strategy, or telemetry while it records an HTTP span,
    901              * throws becomes a Request failure that names its class and cut message but does
    902              * not chain it.
    903              *
    904              * @param RequestInterface               $safe                 The request with its credentials redacted, given to
    905              *                                                             telemetry, the retry strategy and exceptions
    906              * @param SensitiveParameterValue<mixed> $real                 The request as it is sent on the wire
    907              * @param bool                           $resendable           Whether the request may be sent again after a transport
    908              *                                                             error or a 408, 422, 502, 503 or 504
    909              * @param bool                           $retryResponses       Whether the request may be sent again after a refused
    910              *                                                             response
    911              * @param bool                           $refreshAuthorization Whether a retry after a refused response carries a fresh
    912              *                                                             Authorization header, and a 401 may renew the token
    913              *                                                             (true only for a request request() built with the
    914              *                                                             authentication service's header)
    915              * @param RetryWait                      $retryWait            The waiting left to the API request and its token
    916              *                                                             requests
    917              *
    918              * @throws ClientThrowable
    919              * @throws InvalidArgumentException
    920              * @throws NetworkException         If the request fails after all retries
    921              * @throws ReflectionException
    922              *
    923              * @return ResponseInterface The HTTP response
    924              */
    925             private function executeSingleRequest(
    926                 RequestInterface $safe,
    927                 SensitiveParameterValue $real,
    928                 bool $resendable,
    929                 bool $retryResponses,
    930                 bool $refreshAuthorization,
    931                 RetryWait $retryWait,
    932             ): ResponseInterface {
+   933   761x          $sends = 0;
+   934   761x          $maxRetries = $this->maxRetries;
    935
    936                 try {
+   937   761x              while (true) {
+   938   761x                  $response = $this->transmit($safe, $real, $resendable, $maxRetries, $sends);
    939
+   940   651x                  if ($refreshAuthorization && $this->renewsAuthorization($response, $real)) {
+   941    20x                      $response->getBody()->close();
+   942    20x                      $real = $this->withCurrentAuthorization($real, $retryWait);
+   943    18x                      $this->recordRetry($safe, $sends + 1, static fn (): int => 0, null);
+   944    18x                      ++$maxRetries;
    945
+   946    18x                      continue;
    947                         }
    948
+   949   651x                  if ($sends > $maxRetries || ! $retryResponses || ! self::isRefused($response, $resendable)) {
+   950   640x                      return $response;
    951                         }
    952
+   953    66x                  $wait = RetryAfter::milliseconds($response)
+   954    23x                      ?? RetryAfter::cap($this->retryStrategy->getRetryDelay($sends));
    955
+   956    66x                  if (! $retryWait->take($wait)) {
+   957    15x                      return $response;
    958                         }
    959
+   960    59x                  $this->recordRetry($safe, $sends + 1, static fn (): int => $wait, null);
+   961    59x                  $response->getBody()->close();
+   962    59x                  usleep($wait * 1000);
    963
+   964    59x                  if ($refreshAuthorization) {
+   965     7x                      $real = $this->withCurrentAuthorization($real, $retryWait);
    966                         }
    967                     }
+   968   114x          } catch (AuthenticationException | NetworkException $exception) {
+   969   114x              throw $exception;
    970                 } catch (Throwable $throwable) {
    971                     throw $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    972                 }
    973             }
    974
    975             /**
    976              * Get the HTTP client wrapper, creating it lazily if needed.
    977              *
    978              * @throws ClientThrowable
    979              * @throws InvalidArgumentException
    980              * @throws LogicException
    981              * @throws ReflectionException
    982              *
    983              * @return HttpClientInterface The HTTP client wrapper
    984              */
    985             private function getHttpClientWrapper(): HttpClientInterface
    986             {
+   987   800x          $wrapper = $this->httpClientWrapper();
    988
+   989   800x          if (! $wrapper instanceof HttpClientInterface) {
+   990   800x              $wrapper = new PsrHttpClient($this->getHttpClient());
+   991   795x              $this->httpClientWrapper = new SensitiveParameterValue($wrapper);
    992                 }
    993
+   994   795x          return $wrapper;
    995             }
    996
    997             /**
    998              * Read the PSR-18 client out of its SensitiveParameterValue.
    999              *
   1000              * @throws LogicException If the held value is not a PSR-18 client
   1001              *
   1002              * @return ClientInterface|null The client given to the constructor or discovered, or null before discovery
   1003              */
   1004             private function httpClient(): ?ClientInterface
   1005             {
+  1006   802x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
   1007             }
   1008
   1009             /**
   1010              * Read the HTTP client wrapper out of its SensitiveParameterValue.
   1011              *
   1012              * @throws LogicException If the held value is not an HttpClientInterface
   1013              *
   1014              * @return HttpClientInterface|null The wrapper given to the constructor or built, or null before it is built
   1015              */
   1016             private function httpClientWrapper(): ?HttpClientInterface
   1017             {
+  1018   800x          return null === $this->httpClientWrapper ? null : HeldValue::httpClient($this->httpClientWrapper);
   1019             }
   1020
   1021             /**
   1022              * Report a retry to telemetry before the request is sent again.
   1023              *
   1024              * The retry is recorded with the outcome 'retry'. The delay is worked out only when there
   1025              * is telemetry to record it, and anything that throws while it is worked out or recorded is
   1026              * dropped, so recording a retry never changes what the request returns.
   1027              *
   1028              * @param RequestInterface $safe      The request with its credentials redacted; its path is the endpoint
   1029              *                                    (for example '/stores')
   1030              * @param int              $attempt   The 1-based number of the send about to happen (the first retry is 2)
   1031              * @param callable(): int  $delayMs   Gives the milliseconds waited before this send: the wait after a
   1032              *                                    refused response, or the time since a failed send ended
   1033              * @param ?Throwable       $exception What the failed send threw, or null after a refused response
   1034              */
   1035             private function recordRetry(RequestInterface $safe, int $attempt, callable $delayMs, ?Throwable $exception): void
   1036             {
   1037                 try {
+  1038    82x              $this->telemetry?->recordRetryAttempt(
+  1039    82x                  $safe->getUri()->getPath(),
+  1040    82x                  $attempt,
+  1041    82x                  $delayMs(),
+  1042    82x                  'retry',
+  1043    82x                  $exception,
+  1044    82x              );
+  1045     2x          } catch (Throwable) {
   1046                 }
   1047             }
   1048
   1049             /**
   1050              * Discard the client credentials token behind a 401, when this call may still renew it.
   1051              *
   1052              * @param ResponseInterface              $response The response to the request
   1053              * @param SensitiveParameterValue<mixed> $real     The request as it was sent on the wire
   1054              *
   1055              * @throws LogicException If the held value is not a PSR-7 request, or the held token is not a string
   1056              *
   1057              * @return bool True when the token was discarded and the request should be sent again with a new one
   1058              */
   1059             private function renewsAuthorization(ResponseInterface $response, SensitiveParameterValue $real): bool
   1060             {
+  1061    87x          return 401 === $response->getStatusCode()
+  1062    87x              && $this->authenticationService instanceof RenewingAuthenticationService
+  1063    87x              && $this->authenticationService->renew(HeldValue::request($real)->getHeaderLine('Authorization'));
   1064             }
   1065
   1066             /**
   1067              * Build the exception for a request the HTTP client could not send.
   1068              *
   1069              * The exception carries the redacted request, the failure's message and the class name
   1070              * of what was thrown. The message is shown as RequestRedactor::failureText() shows it: without
   1071              * the request URL's user info, query or fragment, its control characters escaped, and cut to
   1072              * 8 KiB. It takes them as strings and never the throwable itself, so its own trace cannot hold
   1073              * the HTTP client's exception, which may hold the real request, credentials included.
   1074              *
   1075              * @param RequestInterface $safe    The request with its credentials redacted
   1076              * @param string           $class   The class of what was thrown
   1077              *                                  (for example 'GuzzleHttp\Exception\ConnectException')
   1078              * @param string           $message The message of what was thrown (for example 'Connection refused')
   1079              *
   1080              * @throws InvalidArgumentException If message translation parameters are invalid
   1081              * @throws ReflectionException      If exception location capture fails
   1082              *
   1083              * @return NetworkException A Request failure whose context holds `message` and `exception`
   1084              */
   1085             private function requestFailure(
   1086                 RequestInterface $safe,
   1087                 string $class,
   1088                 #[SensitiveParameter]
   1089                 string $message,
   1090             ): NetworkException {
+  1091   127x          $shown = RequestRedactor::failureText($message, (string) $safe->getUri());
   1092
+  1093   127x          return NetworkError::Request->exception(request: $safe, context: [
+  1094   127x              'message' => Translator::trans(Messages::NETWORK_ERROR, ['message' => $shown]),
+  1095   127x              'exception' => $class,
+  1096   127x          ]);
   1097             }
   1098
   1099             /**
   1100              * Read the map of resendable requests out of its SensitiveParameterValue.
   1101              *
   1102              * @throws LogicException If the held value is not a WeakMap
   1103              *
   1104              * @return WeakMap<object, mixed> The requests built by request() that may be sent again, each mapped to true
   1105              */
   1106             private function resendable(): WeakMap
   1107             {
+  1108   738x          if ($this->resendable->getValue() instanceof WeakMap) {
+  1109   738x              return $this->resendable->getValue();
   1110                 }
   1111
   1112                 throw new LogicException('The resendable requests must be held in a WeakMap.');
   1113             }
   1114
   1115             /**
   1116              * Read the map of requests whose answers have a size ceiling out of its SensitiveParameterValue.
   1117              *
   1118              * @throws LogicException If the held value is not a WeakMap
   1119              *
   1120              * @return WeakMap<object, mixed> The requests built by request() from a context with a ceiling, each mapped to
   1121              *                                the ceiling in bytes
   1122              */
   1123             private function responseCeilings(): WeakMap
   1124             {
+  1125   702x          if ($this->responseCeilings->getValue() instanceof WeakMap) {
+  1126   702x              return $this->responseCeilings->getValue();
   1127                 }
   1128
   1129                 throw new LogicException('The response ceilings must be held in a WeakMap.');
   1130             }
   1131
   1132             /**
   1133              * Read the map of requests whose refused responses are not retried out of its SensitiveParameterValue.
   1134              *
   1135              * @throws LogicException If the held value is not a WeakMap
   1136              *
   1137              * @return WeakMap<object, mixed> The requests built by request() from a context that does not retry responses,
   1138              *                                each mapped to true
   1139              */
   1140             private function responsesNotRetried(): WeakMap
   1141             {
+  1142   740x          if ($this->responsesNotRetried->getValue() instanceof WeakMap) {
+  1143   740x              return $this->responsesNotRetried->getValue();
   1144                 }
   1145
   1146                 throw new LogicException('The requests whose responses are not retried must be held in a WeakMap.');
   1147             }
   1148
   1149             /**
   1150              * Send a token request built by an authentication strategy.
   1151              *
   1152              * The request is built from the context exactly as given (method, URL, headers
   1153              * and body) and sent through the HTTP client, with the usual retry policy when
   1154              * the context says it may be resent. It bypasses HttpService, so it never
   1155              * reaches the request events or getLastRequest(), and it never carries the
   1156              * Authorization header. The retry strategy, telemetry and any exception
   1157              * receive a copy without its body, which holds the client secret.
   1158              *
   1159              * @param RequestContext $context   The token request built by the authentication strategy
   1160              * @param RetryWait      $retryWait The waiting left to the API request the token is for, which this request's
   1161              *                                  retries draw on
   1162              *
   1163              * @throws ClientThrowable          If a PSR-17 factory or the HTTP client is not available
   1164              * @throws InvalidArgumentException If message translation parameters are invalid
   1165              * @throws ReflectionException      If exception location capture fails
   1166              * @throws Throwable                If the request fails and cannot be recovered
   1167              *
   1168              * @return ResponseInterface The issuer's response, whatever its status
   1169              */
   1170             private function sendAuthenticationRequest(
   1171                 #[SensitiveParameter]
   1172                 RequestContext $context,
   1173                 RetryWait $retryWait,
   1174             ): ResponseInterface {
+  1175    98x          $request = $this->getHttpRequestFactory()->createRequest(
+  1176    98x              method: $context->getMethod()->value,
+  1177    98x              uri: $context->getUrl(),
+  1178    98x          );
   1179
+  1180    98x          foreach ($context->getHeaders() as $name => $value) {
+  1181    96x              $request = $request->withHeader($name, $value);
   1182                 }
   1183
+  1184    98x          $body = $context->getBody();
   1185
+  1186    98x          if ($body instanceof StreamInterface) {
+  1187    96x              $request = $request->withBody($body);
   1188                 }
   1189
+  1190    98x          return $this->sendPrepared(
+  1191    98x              RequestRedactor::withoutBody($request, $this->getHttpStreamFactory()),
+  1192    98x              new SensitiveParameterValue($request),
+  1193    98x              $context->isResendable(),
+  1194    98x              $context->retriesResponses(),
+  1195    98x              false,
+  1196    98x              $retryWait,
+  1197    98x          );
   1198             }
   1199
   1200             /**
   1201              * Send a request whose real copy is hidden from traces and dumps.
   1202              *
   1203              * Every frame and closure below this point receives the redacted copy for
   1204              * telemetry, the retry strategy and exceptions, and the real request only
   1205              * wrapped in a SensitiveParameterValue, which is unwrapped solely for the
   1206              * PSR-18 client.
   1207              *
   1208              * @param RequestInterface               $safe                 The request with its credentials redacted
   1209              * @param SensitiveParameterValue<mixed> $real                 The request as it is sent on the wire
   1210              * @param bool                           $resendable           Whether the request may be sent again after a transport
   1211              *                                                             error or a 408, 422, 502, 503 or 504
   1212              * @param bool                           $retryResponses       Whether the request may be sent again after a refused
   1213              *                                                             response
   1214              * @param bool                           $refreshAuthorization Whether a retry after a refused response carries a fresh
   1215              *                                                             Authorization header (true only for a request request()
   1216              *                                                             built with the authentication service's header)
   1217              * @param RetryWait                      $retryWait            The waiting left to the API request and its token
   1218              *                                                             requests
   1219              *
   1220              * @throws ConfigurationException   If no PSR-18 HTTP client was given and none can be discovered
   1221              * @throws InvalidArgumentException If message translation parameters are invalid
   1222              * @throws ReflectionException      If exception location capture fails
   1223              * @throws Throwable                If the request fails and cannot be recovered
   1224              *
   1225              * @return ResponseInterface The HTTP response
   1226              */
   1227             private function sendPrepared(
   1228                 RequestInterface $safe,
   1229                 SensitiveParameterValue $real,
   1230                 bool $resendable,
   1231                 bool $retryResponses,
   1232                 bool $refreshAuthorization,
   1233                 RetryWait $retryWait,
   1234             ): ResponseInterface {
+  1235   765x          $this->getHttpClientWrapper();
   1236
+  1237   761x          $task = function () use (
+  1238   761x              $safe,
+  1239   761x              $real,
+  1240   761x              $resendable,
+  1241   761x              $retryResponses,
+  1242   761x              $refreshAuthorization,
+  1243   761x              $retryWait,
+  1244   761x          ): FailureInterface | SuccessInterface {
   1245                     try {
+  1246   761x                  $response = $this->executeSingleRequest(
+  1247   761x                      $safe,
+  1248   761x                      $real,
+  1249   761x                      $resendable,
+  1250   761x                      $retryResponses,
+  1251   761x                      $refreshAuthorization,
+  1252   761x                      $retryWait,
+  1253   761x                  );
   1254
+  1255   651x                  return new Success($response);
+  1256   114x              } catch (Throwable $throwable) {
+  1257   114x                  return new Failure($throwable);
   1258                     }
+  1259   761x          };
   1260
+  1261   761x          $results = $this->executeParallel([$task], 1, true);
   1262
+  1263   761x          if (! isset($results[0])) {
   1264                     $context = ['message' => 'No result returned from request execution'];
   1265
   1266                     throw new NetworkException(kind: NetworkError::Unexpected, context: $context);
   1267                 }
   1268
+  1269   761x          $result = $results[0];
   1270
+  1271   761x          if ($result instanceof FailureInterface) {
+  1272   114x              throw $result->err();
   1273                 }
   1274
   1275                 /** @var ResponseInterface */
+  1276   651x          return $result->unwrap();
   1277             }
   1278
   1279             /**
   1280              * Ask the authentication service for the Authorization header to send now.
   1281              *
   1282              * A token request the service makes for it waits on the budget of the API request the header is for.
   1283              *
   1284              * @param RetryWait $retryWait The waiting left to the API request
   1285              *
   1286              * @throws AuthenticationException  If no usable header can be produced
   1287              * @throws ClientThrowable          If a PSR-17 factory is not available
   1288              * @throws InvalidArgumentException If message translation parameters are invalid
   1289              * @throws ReflectionException      If exception location capture fails
   1290              * @throws Throwable                If the token request fails
   1291              *
   1292              * @return string|null The header value (for example 'Bearer abc'), or null without a service or when it gives none
   1293              */
   1294             private function serviceAuthorization(RetryWait $retryWait): ?string
   1295             {
+  1296   826x          return $this->authenticationService?->getAuthorizationHeader(
+  1297   826x              $this->getHttpStreamFactory(),
   1298                     fn (#[SensitiveParameter] RequestContext $context): ResponseInterface => $this->sendAuthenticationRequest(
+  1299   826x                  $context,
+  1300   826x                  $retryWait,
+  1301   826x              ),
+  1302   826x          );
   1303             }
   1304
   1305             /**
   1306              * Read the map of requests that carry the authentication service's header out of its SensitiveParameterValue.
   1307              *
   1308              * @throws LogicException If the held value is not a WeakMap
   1309              *
   1310              * @return WeakMap<object, mixed> The requests built by request() with the authentication service's
   1311              *                                Authorization header, each mapped to the RetryWait its token request drew on
   1312              */
   1313             private function serviceAuthorized(): WeakMap
   1314             {
+  1315   729x          if ($this->serviceAuthorized->getValue() instanceof WeakMap) {
+  1316   729x              return $this->serviceAuthorized->getValue();
   1317                 }
   1318
   1319                 throw new LogicException('The requests that carry the service header must be held in a WeakMap.');
   1320             }
   1321
   1322             /**
   1323              * Send a request once, or through the retry strategy when it may be resent after a transport error.
   1324              *
   1325              * The retry strategy is given only the retries left of the request's budget, as
   1326              * `max_retries` in its config, and every send it makes is counted against that
   1327              * budget. Each send the retry strategy makes after the first is a retry after a
   1328              * transport error, and is reported to telemetry before it is sent, with the time
   1329              * since the failed send ended and what that send threw. Anything telemetry throws
   1330              * while it records the retry is dropped.
   1331              *
   1332              * @param RequestInterface               $safe       The request with its credentials redacted, given to telemetry
   1333              *                                                   and the retry strategy
   1334              * @param SensitiveParameterValue<mixed> $real       The request as it is sent on the wire
   1335              * @param bool                           $resendable Whether the retry strategy may send the request again
   1336              * @param int                            $maxRetries The number of times the request may be sent again in all
   1337              * @param int                            $sends      The number of times the request has been sent so far, raised by
   1338              *                                                   one for each send made here
   1339              *
   1340              * @throws Throwable If the request fails and the retry strategy does not recover it
   1341              *
   1342              * @return ResponseInterface The HTTP response, whatever its status
   1343              */
   1344             private function transmit(
   1345                 RequestInterface $safe,
   1346                 SensitiveParameterValue $real,
   1347                 bool $resendable,
   1348                 int $maxRetries,
   1349                 int &$sends,
   1350             ): ResponseInterface {
+  1351   761x          $retriesLeft = $maxRetries - $sends;
   1352
+  1353   761x          if (0 >= $retriesLeft || ! $resendable) {
+  1354   630x              ++$sends;
   1355
+  1356   630x              return $this->executeRequest($safe, $real);
   1357                 }
   1358
+  1359   159x          $calls = 0;
+  1360   159x          $endedAt = 0;
+  1361   159x          $failure = null;
   1362
+  1363   159x          return $this->retryStrategy->execute(
+  1364   159x              function () use ($safe, $real, &$sends, &$calls, &$endedAt, &$failure): ResponseInterface {
+  1365   159x                  if (0 < $calls) {
+  1366    13x                      $this->recordRetry(
+  1367    13x                          $safe,
+  1368    13x                          $sends + 1,
+  1369    13x                          static fn (): int => (int) ((hrtime(true) - $endedAt) / 1_000_000),
+  1370    13x                          $failure,
+  1371    13x                      );
   1372                         }
   1373
+  1374   159x                  ++$calls;
+  1375   159x                  ++$sends;
   1376
   1377                         try {
+  1378   159x                      return $this->executeRequest($safe, $real);
+  1379    79x                  } catch (Throwable $throwable) {
+  1380    79x                      $failure = $throwable;
   1381
+  1382    79x                      throw $throwable;
   1383                         } finally {
+  1384   159x                      $endedAt = hrtime(true);
   1385                         }
+  1386   159x              },
+  1387   159x              ['request' => $safe, 'max_retries' => $retriesLeft],
+  1388   159x          );
   1389             }
   1390
   1391             /**
   1392              * Give a request the Authorization header the authentication service gives now.
   1393              *
   1394              * A token can expire while a refused request waits to be sent again, so the
   1395              * header is asked for again, which refreshes the token when it is due. Without
   1396              * an authentication service, or when it gives no header, the request is kept
   1397              * as it is, with the header it was built with.
   1398              *
   1399              * @param SensitiveParameterValue<mixed> $real      The request as it is sent on the wire
   1400              * @param RetryWait                      $retryWait The waiting left to the API request and its token requests
   1401              *
   1402              * @throws AuthenticationException  If no usable header can be produced, or the PSR-7 library rejects it
   1403              * @throws ClientThrowable          If a PSR-17 factory is not available
   1404              * @throws InvalidArgumentException If message translation parameters are invalid
   1405              * @throws ReflectionException      If exception location capture fails
   1406              * @throws Throwable                If the token request fails
   1407              *
   1408              * @return SensitiveParameterValue<mixed> The request to send next, held like the one given
   1409              */
   1410             private function withCurrentAuthorization(
   1411                 SensitiveParameterValue $real,
   1412                 RetryWait $retryWait,
   1413             ): SensitiveParameterValue {
+  1414    23x          $header = $this->serviceAuthorization($retryWait);
   1415
+  1416    22x          if (null === $header) {
   1417                     return $real;
   1418                 }
   1419
+  1420    22x          return new SensitiveParameterValue(self::withAuthorization(HeldValue::request($real), $header));
   1421             }
   1422         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

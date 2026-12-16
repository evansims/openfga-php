[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestManager.php`

# `src/Network/RequestManager.php`

**100.0%** of lines covered: 164 of 164.

[View on GitHub](https://github.com/evansims/openfga-php/blob/471fa586f6f3ec67442b803b95db5960ee285ec2/src/Network/RequestManager.php) at `471fa58`

## Uncovered lines

None.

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
     37         use function is_string;
     38         use function sprintf;
     39         use function strcasecmp;
     40
     41         /**
     42          * Concrete implementation of HTTP request management for OpenFGA API communication.
     43          *
     44          * This class provides the core HTTP communication layer for the OpenFGA SDK,
     45          * handling all aspects of request construction, execution, and response processing.
     46          * It integrates with PSR-7 HTTP message interfaces and PSR-18 HTTP clients to
     47          * provide a flexible, testable HTTP transport layer.
     48          *
     49          * The RequestManager manages:
     50          * - PSR-17 factory auto-discovery and configuration
     51          * - HTTP client configuration and request execution
     52          * - Authentication header management
     53          * - Request URL construction and routing
     54          * - Error response parsing and exception handling
     55          * - User-Agent header management for SDK identification
     56          *
     57          * The implementation uses lazy initialization for PSR components, automatically
     58          * discovering suitable implementations when not explicitly provided. This ensures
     59          * compatibility with a wide range of HTTP libraries while maintaining optimal
     60          * performance.
     61          *
     62          * @see RequestManagerInterface Request manager interface
     63          * @see ClientInterface PSR-18 HTTP client
     64          */
     65         final class RequestManager implements RequestManagerInterface
     66         {
     67             /**
     68              * The static Authorization header value, held so that only the request it is sent with reveals it, or null.
     69              */
     70             private readonly ?SensitiveParameterValue $authorizationHeader;
     71
     72             /**
     73              * Concurrent executor for parallel task execution.
     74              */
     75             private readonly ConcurrentExecutorInterface $concurrentExecutor;
     76
     77             /**
     78              * A WeakMap of the PSR-7 requests built by request() that may be sent again after a transport error.
     79              *
     80              * Each request carries its real headers, Authorization included, so the map is held where dumps cannot read it.
     81              */
     82             private readonly SensitiveParameterValue $resendable;
     83
     84             /**
     85              * Retry strategy for handling failures.
     86              */
     87             private readonly RetryStrategyInterface $retryStrategy;
     88
     89             /**
     90              * The PSR-18 client, given or discovered on first use, held so that only the wrapper receives it, or null.
     91              */
     92             private ?SensitiveParameterValue $httpClient;
     93
     94             /**
     95              * HTTP client wrapper for making requests, given or built on first use, held like the PSR-18 client, or null.
     96              */
     97             private ?SensitiveParameterValue $httpClientWrapper;
     98
     99             /**
    100              * Create a new RequestManager for OpenFGA API communication.
    101              *
    102              * Constructs a request manager with the specified configuration for communicating
    103              * with the OpenFGA API. PSR components can be explicitly provided for testing
    104              * or specific HTTP client requirements, or left null for automatic discovery.
    105              *
    106              * @param string                              $url                   The base URL for the OpenFGA API endpoint
    107              * @param int                                 $maxRetries            Maximum number of retry attempts for failed requests
    108              * @param string|null                         $authorizationHeader   Optional Authorization header value for API authentication (deprecated - use authenticationService)
    109              * @param ClientInterface|null                $httpClient            Optional PSR-18 HTTP client, auto-discovered if not provided
    110              * @param ResponseFactoryInterface|null       $httpResponseFactory   Optional PSR-17 response factory, auto-discovered if not provided
    111              * @param StreamFactoryInterface|null         $httpStreamFactory     Optional PSR-17 stream factory, auto-discovered if not provided
    112              * @param RequestFactoryInterface|null        $httpRequestFactory    Optional PSR-17 request factory, auto-discovered if not provided
    113              * @param ?TelemetryInterface                 $telemetry
    114              * @param HttpClientInterface|null            $httpClientWrapper     Optional HTTP client wrapper
    115              * @param RetryStrategyInterface|null         $retryStrategy         Optional retry strategy
    116              * @param ConcurrentExecutorInterface|null    $concurrentExecutor    Optional concurrent executor
    117              * @param AuthenticationServiceInterface|null $authenticationService Optional authentication service for dynamic header resolution
    118              */
    119             public function __construct(
    120                 private readonly string $url,
    121                 private readonly int $maxRetries,
    122                 #[SensitiveParameter]
    123                 ?string $authorizationHeader = null,
    124                 #[SensitiveParameter]
    125                 ?ClientInterface $httpClient = null,
    126                 private ?ResponseFactoryInterface $httpResponseFactory = null,
    127                 private ?StreamFactoryInterface $httpStreamFactory = null,
    128                 private ?RequestFactoryInterface $httpRequestFactory = null,
    129                 private readonly ?TelemetryInterface $telemetry = null,
    130                 #[SensitiveParameter]
    131                 ?HttpClientInterface $httpClientWrapper = null,
    132                 ?RetryStrategyInterface $retryStrategy = null,
    133                 ?ConcurrentExecutorInterface $concurrentExecutor = null,
    134                 private readonly ?AuthenticationServiceInterface $authenticationService = null,
    135             ) {
+   136   443x          $this->authorizationHeader = null === $authorizationHeader
+   137   420x              ? null
+   138    23x              : new SensitiveParameterValue($authorizationHeader);
+   139   443x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
+   140   443x          $this->httpClientWrapper = null === $httpClientWrapper ? null : new SensitiveParameterValue($httpClientWrapper);
+   141   443x          $this->retryStrategy = $retryStrategy ?? new ExponentialBackoffRetryStrategy($this->maxRetries);
+   142   443x          $this->concurrentExecutor = $concurrentExecutor ?? new FiberConcurrentExecutor;
+   143   443x          $this->resendable = new SensitiveParameterValue(new WeakMap);
    144             }
    145
    146             /**
    147              * Describe the request manager for var_dump() and print_r() without revealing credentials.
    148              *
    149              * Only the base URL, the retry limit and whether a static Authorization header is
    150              * configured are shown. The header value, the HTTP client and the authentication
    151              * service are left out. dump(), var_export() and an (array) cast read the properties
    152              * directly: they see a SensitiveParameterValue in place of the header value, the
    153              * PSR-18 client, its wrapper and the requests kept for resending, and the other
    154              * collaborators as they are. serialize() of a request manager throws, because a
    155              * SensitiveParameterValue cannot be serialized.
    156              *
    157              * @return array{url: string, maxRetries: int, authorizationHeader: string|null} The base URL, the retry limit,
    158              *                                                                               and '[redacted]' or null for the
    159              *                                                                               static header
    160              */
    161             public function __debugInfo(): array
    162             {
+   163    37x          return [
+   164    37x              'url' => $this->url,
+   165    37x              'maxRetries' => $this->maxRetries,
+   166    37x              'authorizationHeader' => null === $this->authorizationHeader ? null : RequestRedactor::PLACEHOLDER,
+   167    37x          ];
    168             }
    169
    170             /**
    171              * @inheritDoc
    172              *
    173              * @throws InvalidArgumentException If message translation parameters are invalid
    174              * @throws ReflectionException      If exception location capture fails
    175              */
    176             #[Override]
    177             public static function handleResponseException(
    178                 ResponseInterface $response,
    179                 ?RequestInterface $request = null,
    180             ): never {
+   181   134x          $handles = [
+   182   134x              400 => NetworkError::Invalid,
+   183   134x              401 => NetworkError::Unauthenticated,
+   184   134x              403 => NetworkError::Forbidden,
+   185   134x              404 => NetworkError::UndefinedEndpoint,
+   186   134x              409 => NetworkError::Conflict,
+   187   134x              422 => NetworkError::Timeout,
+   188   134x              500 => NetworkError::Server,
+   189   134x          ];
    190
+   191   134x          if (isset($handles[$response->getStatusCode()])) {
+   192   118x              $error = self::parseError($response);
    193
+   194   118x              throw $handles[$response->getStatusCode()]->exception(request: $request, response: $response, context: ['%error%' => $error]);
    195                 }
    196
+   197    18x          throw NetworkError::Unexpected->exception(request: $request, response: $response, context: ['%error%' => Translator::trans(Messages::NETWORK_UNEXPECTED_STATUS, ['status_code' => $response->getStatusCode()])]);
    198             }
    199
    200             /**
    201              * Execute multiple tasks concurrently using Fibers.
    202              *
    203              * This method creates and manages Fibers for concurrent execution of the
    204              * provided tasks. It respects the maximum parallelism limit and efficiently
    205              * schedules fiber execution to maximize throughput.
    206              *
    207              * @param array<callable(): (FailureInterface|SuccessInterface)> $tasks               Array of tasks to execute concurrently
    208              * @param int                                                    $maxParallelRequests Maximum concurrent requests
    209              * @param bool                                                   $stopOnFirstError    Whether to stop on first error
    210              *
    211              * @throws Throwable If task execution fails
    212              *
    213              * @return array<FailureInterface|SuccessInterface> Results from all tasks in the same order as input
    214              */
    215             public function executeParallel(array $tasks, int $maxParallelRequests, bool $stopOnFirstError): array
    216             {
+   217   349x          if ([] === $tasks) {
+   218     1x              return [];
    219                 }
    220
    221                 // If no parallelism requested or only one task, execute sequentially
+   222   348x          if (1 >= $maxParallelRequests || 1 === count($tasks) || ! $this->concurrentExecutor->supportsConcurrency()) {
+   223   340x              return $this->executeSequential($tasks, $stopOnFirstError);
    224                 }
    225
    226                 // Use the concurrent executor for parallel execution
    227                 /** @var array<int, callable(): (FailureInterface|SuccessInterface)> $tasks */
+   228    10x          $results = $this->concurrentExecutor->executeParallel($tasks, $maxParallelRequests, $stopOnFirstError);
    229
    230                 // Convert any Throwables to Failure results
+   231    10x          return array_map(static function ($result): FailureInterface | SuccessInterface {
+   232    10x              if ($result instanceof Throwable) {
    233                         return new Failure($result);
    234                     }
    235
+   236    10x              return $result;
+   237    10x          }, $results);
    238             }
    239
    240             /**
    241              * @inheritDoc
    242              *
    243              * @throws InvalidArgumentException If message translation parameters are invalid
    244              * @throws LogicException           If the held HTTP client is not a PSR-18 client
    245              * @throws ReflectionException      If exception location capture fails
    246              */
    247             #[Override]
    248             public function getHttpClient(): ClientInterface
    249             {
+   250   337x          $httpClient = $this->httpClient();
    251
+   252   337x          if (! $httpClient instanceof ClientInterface) {
+   253    41x              $httpClient = Discover::httpClient();
    254
+   255    41x              if (null === $httpClient) {
    256                         throw ConfigurationError::HttpClientMissing->exception();
    257                     }
    258
+   259    41x              $this->httpClient = new SensitiveParameterValue($httpClient);
    260                 }
    261
+   262   337x          return $httpClient;
    263             }
    264
    265             /**
    266              * @inheritDoc
    267              *
    268              * @throws InvalidArgumentException If message translation parameters are invalid
    269              * @throws ReflectionException      If exception location capture fails
    270              */
    271             #[Override]
    272             public function getHttpRequestFactory(): RequestFactoryInterface
    273             {
+   274   345x          if (! $this->httpRequestFactory instanceof RequestFactoryInterface) {
+   275    41x              $httpRequestFactory = Discover::httpRequestFactory();
    276
+   277    41x              if (null === $httpRequestFactory) {
    278                         throw ConfigurationError::HttpRequestFactoryMissing->exception();
    279                     }
    280
+   281    41x              $this->httpRequestFactory = $httpRequestFactory;
    282                 }
    283
+   284   345x          return $this->httpRequestFactory;
    285             }
    286
    287             /**
    288              * @inheritDoc
    289              *
    290              * @throws InvalidArgumentException If message translation parameters are invalid
    291              * @throws ReflectionException      If exception location capture fails
    292              */
    293             #[Override]
    294             public function getHttpResponseFactory(): ResponseFactoryInterface
    295             {
+   296     1x          if (! $this->httpResponseFactory instanceof ResponseFactoryInterface) {
    297                     $httpResponseFactory = Discover::httpResponseFactory();
    298
    299                     if (null === $httpResponseFactory) {
    300                         throw ConfigurationError::HttpResponseFactoryMissing->exception();
    301                     }
    302
    303                     $this->httpResponseFactory = $httpResponseFactory;
    304                 }
    305
+   306     1x          return $this->httpResponseFactory;
    307             }
    308
    309             /**
    310              * @inheritDoc
    311              *
    312              * @throws InvalidArgumentException If message translation parameters are invalid
    313              * @throws ReflectionException      If exception location capture fails
    314              */
    315             #[Override]
    316             public function getHttpStreamFactory(): StreamFactoryInterface
    317             {
+   318   372x          if (! $this->httpStreamFactory instanceof StreamFactoryInterface) {
+   319    41x              $httpStreamFactory = Discover::httpStreamFactory();
    320
+   321    41x              if (null === $httpStreamFactory) {
    322                         throw ConfigurationError::HttpStreamFactoryMissing->exception();
    323                     }
    324
+   325    41x              $this->httpStreamFactory = $httpStreamFactory;
    326                 }
    327
+   328   372x          return $this->httpStreamFactory;
    329             }
    330
    331             /**
    332              * @inheritDoc
    333              *
    334              * @throws AuthenticationException  If the PSR-7 library rejects the Authorization header value: the SDK's, or
    335              *                                  the request context's own when the SDK has none
    336              * @throws InvalidArgumentException If message translation parameters are invalid
    337              * @throws ReflectionException      If exception location capture fails
    338              * @throws Throwable                If authentication header retrieval fails
    339              */
    340             #[Override]
    341             public function request(ClientRequestInterface $request): RequestInterface
    342             {
+   343   371x          $context = $request->getRequest($this->getHttpStreamFactory());
    344
+   345   371x          $method = $context->getMethod();
+   346   371x          $uri = $context->getUrl();
+   347   371x          $headers = $context->getHeaders();
+   348   371x          $body = $context->getBody();
    349
+   350   371x          if ($context->useApiUrl()) {
+   351   370x              $uri = $this->url . '/' . trim($uri, '/');
    352                 }
    353
+   354   371x          $headers['User-Agent'] = sprintf('openfga-sdk php/%s', Client::VERSION);
+   355   371x          $headers['Content-Type'] ??= 'application/json';
    356
    357                 // Try to get authorization header from authentication service first, then fall back to static header
+   358   371x          $authHeader = null;
    359
+   360   371x          if ($this->authenticationService instanceof AuthenticationServiceInterface) {
+   361   322x              $authHeader = $this->authenticationService->getAuthorizationHeader(
+   362   322x                  $this->getHttpStreamFactory(),
+   363   322x                  $this->sendAuthenticationRequest(...),
+   364   322x              );
    365                 }
    366
+   367   313x          $authHeader ??= $this->authorizationHeader();
    368
+   369   313x          $built = $this->getHttpRequestFactory()->createRequest(
+   370   313x              method: $method->value,
+   371   313x              uri: $uri,
+   372   313x          );
    373
+   374   313x          foreach ($headers as $name => $value) {
+   375   313x              if (0 === strcasecmp($name, 'Authorization')) {
+   376     6x                  $authHeader ??= $value;
    377
+   378     6x                  continue;
    379                     }
    380
+   381   313x              $built = $built->withHeader($name, $value);
    382                 }
    383
+   384   313x          if (null !== $authHeader) {
    385                     try {
+   386    92x                  $built = $built->withHeader('Authorization', $authHeader);
+   387     5x              } catch (Throwable $thrown) {
+   388     5x                  throw AuthenticationError::TokenInvalid->exception(context: ['exception' => $thrown::class]);
    389                     }
    390                 }
    391
+   392   308x          if ($body instanceof StreamInterface) {
+   393   152x              $built = $built->withBody($body);
    394                 }
    395
+   396   308x          if ($context->isResendable()) {
+   397   209x              $resendable = $this->resendable();
+   398   209x              $resendable[$built] = true;
    399                 }
    400
+   401   308x          return $built;
    402             }
    403
    404             /**
    405              * @inheritDoc
    406              *
    407              * @throws InvalidArgumentException If message translation parameters are invalid
    408              * @throws ReflectionException      If exception location capture fails
    409              * @throws Throwable                If the request fails and cannot be recovered
    410              */
    411             #[Override]
    412             public function send(#[SensitiveParameter] RequestInterface $request): ResponseInterface
    413             {
+   414   303x          return $this->sendPrepared(
+   415   303x              RequestRedactor::request($request),
+   416   303x              new SensitiveParameterValue($request),
+   417   303x              $this->resendable()->offsetExists($request),
+   418   303x          );
    419             }
    420
    421             /**
    422              * Parse error information from an HTTP error response.
    423              *
    424              * Extracts and processes error information from the response body of failed
    425              * HTTP requests. This method attempts to parse JSON error responses from the
    426              * OpenFGA API and falls back to raw response content or generic error messages
    427              * when structured error data is unavailable.
    428              *
    429              * The method handles various error response formats:
    430              * - JSON responses with string error messages
    431              * - JSON responses with structured error objects
    432              * - Plain text error responses
    433              * - Empty or malformed response bodies
    434              *
    435              * This error information is used to provide meaningful error messages in
    436              * exception contexts, helping developers understand and resolve API issues.
    437              * Text longer than 8 KiB is cut to 8 KiB.
    438              *
    439              * @param  ResponseInterface $response The HTTP error response to parse
    440              * @return string            A human-readable error message extracted from the response, or 'Unknown error' if no error information is available
    441              */
    442             private static function parseError(ResponseInterface $response): string
    443             {
+   444   118x          $error = '';
    445
    446                 try {
+   447   118x              $error = trim((string) $response->getBody());
    448
    449                     /** @var mixed $decoded */
+   450   118x              $decoded = json_decode($error, true, 512, JSON_THROW_ON_ERROR);
    451
+   452   107x              return ErrorText::cut(is_string($decoded) ? $decoded : $error);
+   453    11x          } catch (Exception) {
+   454    11x              if ('' !== $error) {
+   455     4x                  return ErrorText::cut($error);
    456                     }
    457                 }
    458
+   459     7x          return 'Unknown error';
    460             }
    461
    462             /**
    463              * Read the static Authorization header value out of its SensitiveParameterValue.
    464              *
    465              * @throws LogicException If the held value is not a string
    466              *
    467              * @return string|null The header value given to the constructor (for example 'Bearer abc'), or null for none
    468              */
    469             private function authorizationHeader(): ?string
    470             {
+   471   233x          return null === $this->authorizationHeader ? null : HeldValue::string($this->authorizationHeader);
    472             }
    473
    474             /**
    475              * Execute a single HTTP request without retry logic.
    476              *
    477              * Performs the actual HTTP request using the configured PSR-18 client. This
    478              * method is called once without a retry strategy, or by the retry strategy for
    479              * each attempt. Whatever the HTTP client throws may hold the real request, in a
    480              * property or in its trace, so every throwable is replaced by a Request failure
    481              * carrying the redacted copy, the original class name and its cut message before
    482              * telemetry or the retry strategy sees it.
    483              *
    484              * @param RequestInterface        $safe The request with its credentials redacted, given to telemetry
    485              * @param SensitiveParameterValue $real The request as it is sent on the wire
    486              *
    487              * @throws InvalidArgumentException If message translation parameters are invalid
    488              * @throws NetworkException         When the HTTP client throws anything at all
    489              * @throws ReflectionException      If exception location capture fails
    490              *
    491              * @return ResponseInterface The HTTP response
    492              */
    493             private function executeRequest(RequestInterface $safe, SensitiveParameterValue $real): ResponseInterface
    494             {
+   495   336x          $span = $this->telemetry?->startHttpRequest($safe);
    496
    497                 try {
+   498   336x              $response = $this->getHttpClientWrapper()->send(HeldValue::request($real));
+   499   228x              $this->telemetry?->endHttpRequest($span, $response);
    500
+   501   228x              return $response;
+   502   112x          } catch (Throwable $throwable) {
+   503   112x              $failure = $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    504
+   505   112x              $this->telemetry?->endHttpRequest($span, null, $failure);
    506
+   507   112x              throw $failure;
    508                 }
    509             }
    510
    511             /**
    512              * Execute tasks sequentially without Fibers.
    513              *
    514              * @param  array<callable(): (FailureInterface|SuccessInterface)> $tasks            Array of tasks to execute
    515              * @param  bool                                                   $stopOnFirstError Whether to stop on first error
    516              * @return array<FailureInterface|SuccessInterface>
    517              */
    518             private function executeSequential(array $tasks, bool $stopOnFirstError): array
    519             {
+   520   340x          $results = [];
    521
+   522   340x          foreach ($tasks as $task) {
    523                     try {
+   524   340x                  $result = $task();
+   525   340x                  $results[] = $result;
    526
    527                         // Stop if we encounter an error and stopOnFirstError is enabled
+   528   340x                  if ($stopOnFirstError && $result instanceof FailureInterface) {
+   529   340x                      break;
    530                         }
    531                     } catch (Throwable $throwable) {
    532                         $results[] = new Failure($throwable);
    533
    534                         if ($stopOnFirstError) {
    535                             break;
    536                         }
    537                     }
    538                 }
    539
+   540   340x          return $results;
    541             }
    542
    543             /**
    544              * Execute a single HTTP request with retry logic.
    545              *
    546              * Handles the execution of a single HTTP request, applying retry logic
    547              * based on the configured maxRetries setting. A request that is not
    548              * resendable is attempted once and never reaches the retry strategy,
    549              * because the server may already have applied it. This method provides a
    550              * unified execution path for both single and concurrent requests. A
    551              * NetworkException, including one a retry strategy throws, is rethrown as it
    552              * is; anything else the retry strategy or telemetry throws becomes a Request
    553              * failure that names its class and cut message but does not chain it.
    554              *
    555              * @param RequestInterface        $safe       The request with its credentials redacted, given to telemetry,
    556              *                                            the retry strategy and exceptions
    557              * @param SensitiveParameterValue $real       The request as it is sent on the wire
    558              * @param bool                    $resendable Whether the retry strategy may send the request again
    559              *
    560              * @throws ClientThrowable
    561              * @throws InvalidArgumentException
    562              * @throws NetworkException         If the request fails after all retries
    563              * @throws ReflectionException
    564              *
    565              * @return ResponseInterface The HTTP response
    566              */
    567             private function executeSingleRequest(
    568                 RequestInterface $safe,
    569                 SensitiveParameterValue $real,
    570                 bool $resendable,
    571             ): ResponseInterface {
    572                 try {
+   573   336x              if (0 === $this->maxRetries || ! $resendable) {
+   574   263x                  return $this->executeRequest($safe, $real);
    575                     }
    576
+   577    73x              return $this->retryStrategy->execute(
+   578    73x                  fn (): ResponseInterface => $this->executeRequest($safe, $real),
+   579    73x                  ['request' => $safe],
+   580    73x              );
+   581   110x          } catch (NetworkException $networkException) {
+   582   110x              throw $networkException;
    583                 } catch (Throwable $throwable) {
    584                     throw $this->requestFailure($safe, $throwable::class, $throwable->getMessage());
    585                 }
    586             }
    587
    588             /**
    589              * Get the HTTP client wrapper, creating it lazily if needed.
    590              *
    591              * @throws ClientThrowable
    592              * @throws InvalidArgumentException
    593              * @throws LogicException
    594              * @throws ReflectionException
    595              *
    596              * @return HttpClientInterface The HTTP client wrapper
    597              */
    598             private function getHttpClientWrapper(): HttpClientInterface
    599             {
+   600   336x          $wrapper = $this->httpClientWrapper();
    601
+   602   336x          if (! $wrapper instanceof HttpClientInterface) {
+   603   336x              $wrapper = new PsrHttpClient($this->getHttpClient());
+   604   336x              $this->httpClientWrapper = new SensitiveParameterValue($wrapper);
    605                 }
    606
+   607   336x          return $wrapper;
    608             }
    609
    610             /**
    611              * Read the PSR-18 client out of its SensitiveParameterValue.
    612              *
    613              * @throws LogicException If the held value is not a PSR-18 client
    614              *
    615              * @return ClientInterface|null The client given to the constructor or discovered, or null before discovery
    616              */
    617             private function httpClient(): ?ClientInterface
    618             {
+   619   337x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
    620             }
    621
    622             /**
    623              * Read the HTTP client wrapper out of its SensitiveParameterValue.
    624              *
    625              * @throws LogicException If the held value is not an HttpClientInterface
    626              *
    627              * @return HttpClientInterface|null The wrapper given to the constructor or built, or null before it is built
    628              */
    629             private function httpClientWrapper(): ?HttpClientInterface
    630             {
+   631   336x          return null === $this->httpClientWrapper ? null : HeldValue::httpClient($this->httpClientWrapper);
    632             }
    633
    634             /**
    635              * Build the exception for a request the HTTP client could not send.
    636              *
    637              * The exception carries the redacted request, the failure's message cut to 8 KiB and
    638              * the class name of what was thrown. It takes them as strings and never the throwable
    639              * itself, so its own trace cannot hold the HTTP client's exception, which may hold the
    640              * real request, credentials included.
    641              *
    642              * @param RequestInterface $safe    The request with its credentials redacted
    643              * @param string           $class   The class of what was thrown
    644              *                                  (for example 'GuzzleHttp\Exception\ConnectException')
    645              * @param string           $message The message of what was thrown (for example 'Connection refused')
    646              *
    647              * @throws InvalidArgumentException If message translation parameters are invalid
    648              * @throws ReflectionException      If exception location capture fails
    649              *
    650              * @return NetworkException A Request failure whose context holds `message` and `exception`
    651              */
    652             private function requestFailure(RequestInterface $safe, string $class, string $message): NetworkException
    653             {
+   654   112x          return NetworkError::Request->exception(request: $safe, context: [
+   655   112x              'message' => Translator::trans(Messages::NETWORK_ERROR, ['message' => ErrorText::cut($message)]),
+   656   112x              'exception' => $class,
+   657   112x          ]);
    658             }
    659
    660             /**
    661              * Read the map of resendable requests out of its SensitiveParameterValue.
    662              *
    663              * @throws LogicException If the held value is not a WeakMap
    664              *
    665              * @return WeakMap<object, mixed> The requests built by request() that may be sent again, each mapped to true
    666              */
    667             private function resendable(): WeakMap
    668             {
+   669   303x          if ($this->resendable->getValue() instanceof WeakMap) {
+   670   303x              return $this->resendable->getValue();
    671                 }
    672
    673                 throw new LogicException('The resendable requests must be held in a WeakMap.');
    674             }
    675
    676             /**
    677              * Send a token request built by an authentication strategy.
    678              *
    679              * The request is built from the context exactly as given (method, URL, headers
    680              * and body) and sent through the HTTP client, with the usual retry policy when
    681              * the context says it may be resent. It bypasses HttpService, so it never
    682              * reaches the request events or getLastRequest(), and it never carries the
    683              * Authorization header. The retry strategy, telemetry and any exception
    684              * receive a copy without its body, which holds the client secret.
    685              *
    686              * @param RequestContext $context The token request built by the authentication strategy
    687              *
    688              * @throws ClientThrowable          If a PSR-17 factory or the HTTP client is not available
    689              * @throws InvalidArgumentException If message translation parameters are invalid
    690              * @throws ReflectionException      If exception location capture fails
    691              * @throws Throwable                If the request fails and cannot be recovered
    692              *
    693              * @return ResponseInterface The issuer's response, whatever its status
    694              */
    695             private function sendAuthenticationRequest(#[SensitiveParameter] RequestContext $context): ResponseInterface
    696             {
+   697    60x          $request = $this->getHttpRequestFactory()->createRequest(
+   698    60x              method: $context->getMethod()->value,
+   699    60x              uri: $context->getUrl(),
+   700    60x          );
    701
+   702    60x          foreach ($context->getHeaders() as $name => $value) {
+   703    58x              $request = $request->withHeader($name, $value);
    704                 }
    705
+   706    60x          $body = $context->getBody();
    707
+   708    60x          if ($body instanceof StreamInterface) {
+   709    58x              $request = $request->withBody($body);
    710                 }
    711
+   712    60x          return $this->sendPrepared(
+   713    60x              RequestRedactor::withoutBody($request, $this->getHttpStreamFactory()),
+   714    60x              new SensitiveParameterValue($request),
+   715    60x              $context->isResendable(),
+   716    60x          );
    717             }
    718
    719             /**
    720              * Send a request whose real copy is hidden from traces and dumps.
    721              *
    722              * Every frame and closure below this point receives the redacted copy for
    723              * telemetry, the retry strategy and exceptions, and the real request only
    724              * wrapped in a SensitiveParameterValue, which is unwrapped solely for the
    725              * PSR-18 client.
    726              *
    727              * @param RequestInterface        $safe       The request with its credentials redacted
    728              * @param SensitiveParameterValue $real       The request as it is sent on the wire
    729              * @param bool                    $resendable Whether the retry strategy may send the request again
    730              *
    731              * @throws InvalidArgumentException If message translation parameters are invalid
    732              * @throws ReflectionException      If exception location capture fails
    733              * @throws Throwable                If the request fails and cannot be recovered
    734              *
    735              * @return ResponseInterface The HTTP response
    736              */
    737             private function sendPrepared(
    738                 RequestInterface $safe,
    739                 SensitiveParameterValue $real,
    740                 bool $resendable,
    741             ): ResponseInterface {
+   742   336x          $task = function () use ($safe, $real, $resendable): FailureInterface | SuccessInterface {
    743                     try {
+   744   336x                  $response = $this->executeSingleRequest($safe, $real, $resendable);
    745
+   746   228x                  return new Success($response);
+   747   110x              } catch (Throwable $throwable) {
+   748   110x                  return new Failure($throwable);
    749                     }
+   750   336x          };
    751
+   752   336x          $results = $this->executeParallel([$task], 1, true);
    753
+   754   336x          if (! isset($results[0])) {
    755                     $context = ['message' => 'No result returned from request execution'];
    756
    757                     throw new NetworkException(kind: NetworkError::Unexpected, context: $context);
    758                 }
    759
+   760   336x          $result = $results[0];
    761
+   762   336x          if ($result instanceof FailureInterface) {
+   763   110x              throw $result->err();
    764                 }
    765
    766                 /** @var ResponseInterface */
+   767   228x          return $result->unwrap();
    768             }
    769         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

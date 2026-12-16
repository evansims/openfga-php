[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestManagerFactory.php`

# `src/Network/RequestManagerFactory.php`

**100.0%** of lines covered: 47 of 47.

[View on GitHub](https://github.com/evansims/openfga-php/blob/a1facae8b7c2b4e4a88c76ad9fb6703f5464a8f7/src/Network/RequestManagerFactory.php) at `a1facae`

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
      7         use LogicException;
      8         use OpenFGA\Observability\TelemetryInterface;
      9         use Psr\Http\Client\ClientInterface as PsrHttpClientInterface;
     10         use Psr\Http\Message\{RequestFactoryInterface, ResponseFactoryInterface, StreamFactoryInterface};
     11         use SensitiveParameter;
     12         use SensitiveParameterValue;
     13
     14         /**
     15          * Factory for creating RequestManager instances.
     16          *
     17          * This factory encapsulates the creation of RequestManager instances with
     18          * the appropriate configuration for different use cases (normal requests
     19          * vs batch operations).
     20          *
     21          * The static Authorization header, the PSR-18 client and the HTTP client wrapper are
     22          * held inside a SensitiveParameterValue, so dump(), var_export() and an (array) cast
     23          * of the factory never show them, and serialize() of a factory that holds one throws.
     24          */
     25         final readonly class RequestManagerFactory
     26         {
     27             /**
     28              * The static Authorization header value, held so that dumps never show it, or null.
     29              */
     30             private ?SensitiveParameterValue $authorizationHeader;
     31
     32             /**
     33              * The PSR-18 client, held so that dumps never show it, or null to let each manager discover one.
     34              */
     35             private ?SensitiveParameterValue $httpClient;
     36
     37             /**
     38              * The HTTP client wrapper, held like the PSR-18 client, or null to let each manager build one.
     39              */
     40             private ?SensitiveParameterValue $httpClientWrapper;
     41
     42             /**
     43              * Create a new RequestManagerFactory instance.
     44              *
     45              * @param string                           $url                 The base URL for API requests
     46              * @param string|null                      $authorizationHeader Optional authorization header value
     47              * @param PsrHttpClientInterface|null      $httpClient          PSR-18 HTTP client implementation
     48              * @param StreamFactoryInterface|null      $httpStreamFactory   PSR-17 stream factory
     49              * @param RequestFactoryInterface|null     $httpRequestFactory  PSR-17 request factory
     50              * @param ResponseFactoryInterface|null    $httpResponseFactory PSR-17 response factory
     51              * @param TelemetryInterface|null          $telemetry           Telemetry provider for observability
     52              * @param int                              $defaultMaxRetries   Default number of retry attempts
     53              * @param HttpClientInterface|null         $httpClientWrapper   Custom HTTP client wrapper
     54              * @param RetryStrategyInterface|null      $retryStrategy       Custom retry strategy implementation
     55              * @param ConcurrentExecutorInterface|null $concurrentExecutor  Executor for concurrent operations
     56              */
     57             public function __construct(
     58                 private string $url,
     59                 #[SensitiveParameter]
     60                 ?string $authorizationHeader,
     61                 #[SensitiveParameter]
     62                 ?PsrHttpClientInterface $httpClient,
     63                 private ?StreamFactoryInterface $httpStreamFactory,
     64                 private ?RequestFactoryInterface $httpRequestFactory,
     65                 private ?ResponseFactoryInterface $httpResponseFactory,
     66                 private ?TelemetryInterface $telemetry,
     67                 private int $defaultMaxRetries = 3,
     68                 #[SensitiveParameter]
     69                 ?HttpClientInterface $httpClientWrapper = null,
     70                 private ?RetryStrategyInterface $retryStrategy = null,
     71                 private ?ConcurrentExecutorInterface $concurrentExecutor = null,
     72             ) {
+    73    63x          $this->authorizationHeader = null === $authorizationHeader
+    74    47x              ? null
+    75    25x              : new SensitiveParameterValue($authorizationHeader);
+    76    63x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
+    77    63x          $this->httpClientWrapper = null === $httpClientWrapper ? null : new SensitiveParameterValue($httpClientWrapper);
     78             }
     79
     80             /**
     81              * Create a RequestManager for normal operations.
     82              *
     83              * @throws LogicException If a held header, client or wrapper has the wrong type
     84              *
     85              * @return RequestManager A RequestManager configured with default retry settings
     86              */
     87             public function create(): RequestManager
     88             {
+    89    10x          return new RequestManager(
+    90    10x              url: $this->url,
+    91    10x              maxRetries: $this->defaultMaxRetries,
+    92    10x              authorizationHeader: $this->authorizationHeader(),
+    93    10x              httpClient: $this->httpClient(),
+    94    10x              httpStreamFactory: $this->httpStreamFactory,
+    95    10x              httpRequestFactory: $this->httpRequestFactory,
+    96    10x              httpResponseFactory: $this->httpResponseFactory,
+    97    10x              telemetry: $this->telemetry,
+    98    10x              httpClientWrapper: $this->httpClientWrapper(),
+    99    10x              retryStrategy: $this->retryStrategy,
+   100    10x              concurrentExecutor: $this->concurrentExecutor,
+   101    10x          );
    102             }
    103
    104             /**
    105              * Create a RequestManager for batch operations (no HTTP retries).
    106              *
    107              * @throws LogicException If a held header, client or wrapper has the wrong type
    108              *
    109              * @return RequestManager A RequestManager configured with retries disabled
    110              */
    111             public function createForBatch(): RequestManager
    112             {
+   113    34x          return new RequestManager(
+   114    34x              url: $this->url,
+   115    34x              maxRetries: 0, // Disable HTTP retries for batch operations
+   116    34x              authorizationHeader: $this->authorizationHeader(),
+   117    34x              httpClient: $this->httpClient(),
+   118    34x              httpStreamFactory: $this->httpStreamFactory,
+   119    34x              httpRequestFactory: $this->httpRequestFactory,
+   120    34x              httpResponseFactory: $this->httpResponseFactory,
+   121    34x              telemetry: $this->telemetry,
+   122    34x              httpClientWrapper: $this->httpClientWrapper(),
+   123    34x              retryStrategy: $this->retryStrategy ?? new ExponentialBackoffRetryStrategy(0),
+   124    34x              concurrentExecutor: $this->concurrentExecutor,
+   125    34x          );
    126             }
    127
    128             /**
    129              * Create a RequestManager with custom retry configuration.
    130              *
    131              * @param int $maxRetries Maximum number of retry attempts
    132              *
    133              * @throws LogicException If a held header, client or wrapper has the wrong type
    134              *
    135              * @return RequestManager A RequestManager configured with the specified retry limit
    136              */
    137             public function createWithRetries(int $maxRetries): RequestManager
    138             {
+   139     7x          return new RequestManager(
+   140     7x              url: $this->url,
+   141     7x              maxRetries: $maxRetries,
+   142     7x              authorizationHeader: $this->authorizationHeader(),
+   143     7x              httpClient: $this->httpClient(),
+   144     7x              httpStreamFactory: $this->httpStreamFactory,
+   145     7x              httpRequestFactory: $this->httpRequestFactory,
+   146     7x              httpResponseFactory: $this->httpResponseFactory,
+   147     7x              telemetry: $this->telemetry,
+   148     7x              httpClientWrapper: $this->httpClientWrapper(),
+   149     7x              retryStrategy: $this->retryStrategy ?? new ExponentialBackoffRetryStrategy($maxRetries),
+   150     7x              concurrentExecutor: $this->concurrentExecutor,
+   151     7x          );
    152             }
    153
    154             /**
    155              * Read the static Authorization header value out of its SensitiveParameterValue.
    156              *
    157              * @throws LogicException If the held value is not a string
    158              *
    159              * @return string|null The header value given to the constructor (for example 'Bearer abc'), or null for none
    160              */
    161             private function authorizationHeader(): ?string
    162             {
+   163    51x          return null === $this->authorizationHeader ? null : HeldValue::string($this->authorizationHeader);
    164             }
    165
    166             /**
    167              * Read the PSR-18 client out of its SensitiveParameterValue.
    168              *
    169              * @throws LogicException If the held value is not a PSR-18 client
    170              *
    171              * @return PsrHttpClientInterface|null The client given to the constructor, or null for none
    172              */
    173             private function httpClient(): ?PsrHttpClientInterface
    174             {
+   175    51x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
    176             }
    177
    178             /**
    179              * Read the HTTP client wrapper out of its SensitiveParameterValue.
    180              *
    181              * @throws LogicException If the held value is not an HttpClientInterface
    182              *
    183              * @return HttpClientInterface|null The wrapper given to the constructor, or null for none
    184              */
    185             private function httpClientWrapper(): ?HttpClientInterface
    186             {
+   187    51x          return null === $this->httpClientWrapper ? null : HeldValue::httpClient($this->httpClientWrapper);
    188             }
    189         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

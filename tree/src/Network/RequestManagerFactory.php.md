[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestManagerFactory.php`

# `src/Network/RequestManagerFactory.php`

**100.0%** of lines covered: 47 of 47.

[View on GitHub](https://github.com/evansims/openfga-php/blob/48f7d283f929d0806b5f6c46375c9b056793007f/src/Network/RequestManagerFactory.php) at `48f7d28`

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
     29              *
     30              * @var SensitiveParameterValue<mixed>|null
     31              */
     32             private ?SensitiveParameterValue $authorizationHeader;
     33
     34             /**
     35              * The PSR-18 client, held so that dumps never show it, or null to let each manager discover one.
     36              *
     37              * @var SensitiveParameterValue<mixed>|null
     38              */
     39             private ?SensitiveParameterValue $httpClient;
     40
     41             /**
     42              * The HTTP client wrapper, held like the PSR-18 client, or null to let each manager build one.
     43              *
     44              * @var SensitiveParameterValue<mixed>|null
     45              */
     46             private ?SensitiveParameterValue $httpClientWrapper;
     47
     48             /**
     49              * Create a new RequestManagerFactory instance.
     50              *
     51              * @param string                           $url                 The base URL for API requests
     52              * @param string|null                      $authorizationHeader Optional authorization header value
     53              * @param PsrHttpClientInterface|null      $httpClient          PSR-18 HTTP client implementation
     54              * @param StreamFactoryInterface|null      $httpStreamFactory   PSR-17 stream factory
     55              * @param RequestFactoryInterface|null     $httpRequestFactory  PSR-17 request factory
     56              * @param ResponseFactoryInterface|null    $httpResponseFactory PSR-17 response factory
     57              * @param TelemetryInterface|null          $telemetry           Telemetry provider for observability
     58              * @param int                              $defaultMaxRetries   Default number of retry attempts
     59              * @param HttpClientInterface|null         $httpClientWrapper   Custom HTTP client wrapper
     60              * @param RetryStrategyInterface|null      $retryStrategy       Custom retry strategy implementation
     61              * @param ConcurrentExecutorInterface|null $concurrentExecutor  Executor for concurrent operations
     62              */
     63             public function __construct(
     64                 private string $url,
     65                 #[SensitiveParameter]
     66                 ?string $authorizationHeader,
     67                 #[SensitiveParameter]
     68                 ?PsrHttpClientInterface $httpClient,
     69                 private ?StreamFactoryInterface $httpStreamFactory,
     70                 private ?RequestFactoryInterface $httpRequestFactory,
     71                 private ?ResponseFactoryInterface $httpResponseFactory,
     72                 private ?TelemetryInterface $telemetry,
     73                 private int $defaultMaxRetries = 3,
     74                 #[SensitiveParameter]
     75                 ?HttpClientInterface $httpClientWrapper = null,
     76                 private ?RetryStrategyInterface $retryStrategy = null,
     77                 private ?ConcurrentExecutorInterface $concurrentExecutor = null,
     78             ) {
+    79    63x          $this->authorizationHeader = null === $authorizationHeader
+    80    47x              ? null
+    81    25x              : new SensitiveParameterValue($authorizationHeader);
+    82    63x          $this->httpClient = null === $httpClient ? null : new SensitiveParameterValue($httpClient);
+    83    63x          $this->httpClientWrapper = null === $httpClientWrapper ? null : new SensitiveParameterValue($httpClientWrapper);
     84             }
     85
     86             /**
     87              * Create a RequestManager for normal operations.
     88              *
     89              * @throws LogicException If a held header, client or wrapper has the wrong type
     90              *
     91              * @return RequestManager A RequestManager configured with default retry settings
     92              */
     93             public function create(): RequestManager
     94             {
+    95    10x          return new RequestManager(
+    96    10x              url: $this->url,
+    97    10x              maxRetries: $this->defaultMaxRetries,
+    98    10x              authorizationHeader: $this->authorizationHeader(),
+    99    10x              httpClient: $this->httpClient(),
+   100    10x              httpStreamFactory: $this->httpStreamFactory,
+   101    10x              httpRequestFactory: $this->httpRequestFactory,
+   102    10x              httpResponseFactory: $this->httpResponseFactory,
+   103    10x              telemetry: $this->telemetry,
+   104    10x              httpClientWrapper: $this->httpClientWrapper(),
+   105    10x              retryStrategy: $this->retryStrategy,
+   106    10x              concurrentExecutor: $this->concurrentExecutor,
+   107    10x          );
    108             }
    109
    110             /**
    111              * Create a RequestManager for batch operations (no HTTP retries).
    112              *
    113              * @throws LogicException If a held header, client or wrapper has the wrong type
    114              *
    115              * @return RequestManager A RequestManager configured with retries disabled
    116              */
    117             public function createForBatch(): RequestManager
    118             {
+   119    34x          return new RequestManager(
+   120    34x              url: $this->url,
+   121    34x              maxRetries: 0, // Disable HTTP retries for batch operations
+   122    34x              authorizationHeader: $this->authorizationHeader(),
+   123    34x              httpClient: $this->httpClient(),
+   124    34x              httpStreamFactory: $this->httpStreamFactory,
+   125    34x              httpRequestFactory: $this->httpRequestFactory,
+   126    34x              httpResponseFactory: $this->httpResponseFactory,
+   127    34x              telemetry: $this->telemetry,
+   128    34x              httpClientWrapper: $this->httpClientWrapper(),
+   129    34x              retryStrategy: $this->retryStrategy ?? new ExponentialBackoffRetryStrategy(0),
+   130    34x              concurrentExecutor: $this->concurrentExecutor,
+   131    34x          );
    132             }
    133
    134             /**
    135              * Create a RequestManager with custom retry configuration.
    136              *
    137              * @param int $maxRetries Maximum number of retry attempts
    138              *
    139              * @throws LogicException If a held header, client or wrapper has the wrong type
    140              *
    141              * @return RequestManager A RequestManager configured with the specified retry limit
    142              */
    143             public function createWithRetries(int $maxRetries): RequestManager
    144             {
+   145     7x          return new RequestManager(
+   146     7x              url: $this->url,
+   147     7x              maxRetries: $maxRetries,
+   148     7x              authorizationHeader: $this->authorizationHeader(),
+   149     7x              httpClient: $this->httpClient(),
+   150     7x              httpStreamFactory: $this->httpStreamFactory,
+   151     7x              httpRequestFactory: $this->httpRequestFactory,
+   152     7x              httpResponseFactory: $this->httpResponseFactory,
+   153     7x              telemetry: $this->telemetry,
+   154     7x              httpClientWrapper: $this->httpClientWrapper(),
+   155     7x              retryStrategy: $this->retryStrategy ?? new ExponentialBackoffRetryStrategy($maxRetries),
+   156     7x              concurrentExecutor: $this->concurrentExecutor,
+   157     7x          );
    158             }
    159
    160             /**
    161              * Read the static Authorization header value out of its SensitiveParameterValue.
    162              *
    163              * @throws LogicException If the held value is not a string
    164              *
    165              * @return string|null The header value given to the constructor (for example 'Bearer abc'), or null for none
    166              */
    167             private function authorizationHeader(): ?string
    168             {
+   169    51x          return null === $this->authorizationHeader ? null : HeldValue::string($this->authorizationHeader);
    170             }
    171
    172             /**
    173              * Read the PSR-18 client out of its SensitiveParameterValue.
    174              *
    175              * @throws LogicException If the held value is not a PSR-18 client
    176              *
    177              * @return PsrHttpClientInterface|null The client given to the constructor, or null for none
    178              */
    179             private function httpClient(): ?PsrHttpClientInterface
    180             {
+   181    51x          return null === $this->httpClient ? null : HeldValue::psrClient($this->httpClient);
    182             }
    183
    184             /**
    185              * Read the HTTP client wrapper out of its SensitiveParameterValue.
    186              *
    187              * @throws LogicException If the held value is not an HttpClientInterface
    188              *
    189              * @return HttpClientInterface|null The wrapper given to the constructor, or null for none
    190              */
    191             private function httpClientWrapper(): ?HttpClientInterface
    192             {
+   193    51x          return null === $this->httpClientWrapper ? null : HeldValue::httpClient($this->httpClientWrapper);
    194             }
    195         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

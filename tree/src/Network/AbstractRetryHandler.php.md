[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `AbstractRetryHandler.php`

# `src/Network/AbstractRetryHandler.php`

**100.0%** of lines covered: 71 of 71.

[View on GitHub](https://github.com/evansims/openfga-php/blob/a1facae8b7c2b4e4a88c76ad9fb6703f5464a8f7/src/Network/AbstractRetryHandler.php) at `a1facae`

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
      7         use const CASE_LOWER;
      8
      9         use OpenFGA\Exceptions\{NetworkError, NetworkException};
     10         use Override;
     11         use Psr\Http\Client\NetworkExceptionInterface;
     12         use Psr\Http\Message\{RequestInterface, ResponseInterface};
     13         use Throwable;
     14
     15         use function array_change_key_case;
     16         use function in_array;
     17         use function max;
     18         use function min;
     19         use function mt_rand;
     20         use function preg_match;
     21         use function time;
     22
     23         /**
     24          * Abstract retry handler with exponential backoff, jitter, and circuit breaker integration.
     25          *
     26          * This abstract class implements a sophisticated retry strategy for HTTP requests, providing:
     27          * - Exponential backoff with configurable jitter to prevent thundering herd
     28          * - Respect for server-provided retry timing via Retry-After and rate limit headers
     29          * - Circuit breaker integration to prevent cascade failures
     30          * - Context-aware retry limits based on operation type
     31          * - Comprehensive logging and monitoring support
     32          *
     33          * The retry handler categorizes errors and applies appropriate retry strategies:
     34          * - Network errors: Fast initial retry with exponential backoff
     35          * - Rate limits (429): Honor server timing headers, up to 30 seconds
     36          * - Server errors (5xx): Standard exponential backoff
     37          * - Maintenance (503): Extended delays for service recovery
     38          *
     39          * @see https://aws.amazon.com/builders-library/timeouts-retries-and-backoff-with-jitter/ AWS Retry Guidelines
     40          */
     41         abstract readonly class AbstractRetryHandler implements RetryHandlerInterface
     42         {
     43             /**
     44              * Base delay for exponential backoff in milliseconds.
     45              */
     46             private const int BASE_DELAY_MS = 100;
     47
     48             /**
     49              * Default maximum number of retry attempts.
     50              */
     51             private const int DEFAULT_MAX_RETRIES = 3;
     52
     53             /**
     54              * Fast retry delay for network connection issues in milliseconds.
     55              */
     56             private const int FAST_RETRY_DELAY_MS = 50;
     57
     58             /**
     59              * HTTP methods that are considered idempotent and safe to retry.
     60              *
     61              * @var array<string>
     62              */
     63             private const array IDEMPOTENT_METHODS = ['GET', 'HEAD', 'PUT', 'DELETE', 'OPTIONS', 'TRACE'];
     64
     65             /**
     66              * Jitter factor for randomizing delays (±25%).
     67              */
     68             private const float JITTER_FACTOR = 0.25;
     69
     70             /**
     71              * Extended delay for maintenance/service unavailable responses in milliseconds.
     72              */
     73             private const int MAINTENANCE_DELAY_MS = 5000;
     74
     75             /**
     76              * Maximum delay between retry attempts in milliseconds.
     77              */
     78             private const int MAX_DELAY_MS = 2000;
     79
     80             /**
     81              * HTTP status codes that should trigger retry attempts.
     82              *
     83              * @var array<int>
     84              */
     85             private const array RETRYABLE_STATUS_CODES = [429, 502, 503, 504];
     86
     87             /**
     88              * Create a new retry handler with circuit breaker integration.
     89              *
     90              * @param CircuitBreakerInterface $circuitBreaker The circuit breaker for tracking endpoint health
     91              * @param int                     $maxRetries     Maximum number of retry attempts (defaults to 3)
     92              */
     93             public function __construct(
     94                 private CircuitBreakerInterface $circuitBreaker,
     95                 private int $maxRetries = self::DEFAULT_MAX_RETRIES,
     96             ) {
+    97    63x      }
     98
     99             /**
    100              * @inheritDoc
    101              */
    102             #[Override]
    103             public function executeWithRetry(callable $requestExecutor, RequestInterface $request, string $endpoint): ResponseInterface
    104             {
    105                 // Check circuit breaker before attempting request
+   106    56x          if (! $this->circuitBreaker->shouldRetry($endpoint)) {
+   107     1x              throw new NetworkException(kind: NetworkError::Unexpected, request: $request, context: ['message' => 'Circuit breaker is open for endpoint']);
    108                 }
    109
+   110    55x          $attempt = 0;
    111
+   112    55x          while ($attempt <= $this->maxRetries) {
    113                     try {
+   114    55x                  $response = $requestExecutor();
    115
    116                         // Evaluate response for retry eligibility
+   117    53x                  if ($this->shouldRetryResponse($response, $request, $attempt)) {
+   118    46x                      $delay = $this->calculateResponseDelay($response, $attempt);
    119
+   120    46x                      if ($attempt < $this->maxRetries) {
+   121    46x                          $this->sleep($delay);
    122                             }
    123                         } else {
    124                             // Success or non-retryable response
+   125    52x                      $statusCode = $response->getStatusCode();
    126
+   127    52x                      if (200 <= $statusCode && 300 > $statusCode) {
+   128    48x                          $this->circuitBreaker->recordSuccess($endpoint);
    129
+   130    48x                          return $response;
    131                             }
    132
    133                             // Non-retryable error response
+   134     4x                      $statusCode = $response->getStatusCode();
+   135     4x                      $errorKind = match ($statusCode) {
+   136     1x                          400 => NetworkError::Invalid,
    137                                 401 => NetworkError::Unauthenticated,
    138                                 403 => NetworkError::Forbidden,
+   139     1x                          404 => NetworkError::UndefinedEndpoint,
    140                                 409 => NetworkError::Conflict,
    141                                 422 => NetworkError::Timeout,
    142                                 500 => NetworkError::Server,
+   143     2x                          default => NetworkError::Unexpected,
+   144     4x                      };
    145
+   146    49x                      throw new NetworkException(kind: $errorKind, request: $request, response: $response);
    147                         }
+   148    10x              } catch (NetworkExceptionInterface $networkException) {
    149                         // Handle network-level exceptions (connection errors, timeouts)
+   150     5x                  if (! $this->shouldRetryNetworkError($request, $attempt)) {
+   151     2x                      $this->circuitBreaker->recordFailure($endpoint);
    152
+   153     2x                      throw $networkException;
    154                         }
    155
    156                         // Use fast retry for network issues
+   157     4x                  $delay = $this->calculateNetworkErrorDelay($attempt);
    158
+   159     4x                  if ($attempt < $this->maxRetries) {
+   160     4x                      $this->sleep($delay);
    161                         }
+   162     5x              } catch (Throwable $exception) {
    163                         // Non-network exceptions are generally not retryable
+   164     5x                  $this->circuitBreaker->recordFailure($endpoint);
    165
+   166     5x                  throw $exception;
    167                     }
    168
+   169    50x              ++$attempt;
    170                 }
    171
    172                 // All retries exhausted
    173                 $this->circuitBreaker->recordFailure($endpoint);
    174
    175                 throw new NetworkException(kind: NetworkError::Unexpected, request: $request, context: ['message' => 'Maximum retry attempts exceeded']);
    176             }
    177
    178             /**
    179              * Suspends execution for the calculated delay period.
    180              *
    181              * This abstract method allows subclasses to implement their own sleep mechanism,
    182              * which is particularly useful for testing with reduced delays.
    183              *
    184              * @param int $delayMs Delay duration in milliseconds
    185              */
    186             abstract protected function sleep(int $delayMs): void;
    187
    188             /**
    189              * Get the base delay for exponential backoff in milliseconds.
    190              *
    191              * @return int Base delay in milliseconds
    192              */
    193             protected function getBaseDelayMs(): int
    194             {
+   195    43x          return self::BASE_DELAY_MS;
    196             }
    197
    198             /**
    199              * Get the fast retry delay for network errors in milliseconds.
    200              *
    201              * @return int Fast retry delay in milliseconds
    202              */
    203             protected function getFastRetryDelayMs(): int
    204             {
+   205     4x          return self::FAST_RETRY_DELAY_MS;
    206             }
    207
    208             /**
    209              * Get the jitter factor for delay randomization.
    210              *
    211              * @return float Jitter factor (0.0 to 1.0)
    212              */
    213             protected function getJitterFactor(): float
    214             {
    215                 return self::JITTER_FACTOR;
    216             }
    217
    218             /**
    219              * Get the maintenance delay for 503 status codes in milliseconds.
    220              *
    221              * @return int Maintenance delay in milliseconds
    222              */
    223             protected function getMaintenanceDelayMs(): int
    224             {
+   225     3x          return self::MAINTENANCE_DELAY_MS;
    226             }
    227
    228             /**
    229              * Get the maximum delay between retries in milliseconds.
    230              *
    231              * @return int Maximum delay in milliseconds
    232              */
    233             protected function getMaxDelayMs(): int
    234             {
+   235    43x          return self::MAX_DELAY_MS;
    236             }
    237
    238             /**
    239              * Bound a delay read from a response header.
    240              *
    241              * The result is never shorter than the backoff for the attempt and never longer
    242              * than 30 seconds, whatever the header said.
    243              *
    244              * @param  int $delayMs The delay the header asked for, in milliseconds
    245              * @param  int $attempt Current attempt number (0-indexed)
    246              * @return int Delay in milliseconds
    247              */
    248             private function boundedDelay(int $delayMs, int $attempt): int
    249             {
+   250    22x          return max($this->calculateExponentialBackoff($attempt), RetryAfter::cap($delayMs));
    251             }
    252
    253             /**
    254              * Calculate exponential backoff delay with jitter.
    255              *
    256              * Implements exponential backoff with randomized jitter to prevent
    257              * thundering herd scenarios in distributed systems.
    258              *
    259              * @param  int $attempt Current attempt number (0-indexed)
    260              * @return int Delay in milliseconds
    261              *
    262              * @psalm-return int<min, max>
    263              */
    264             private function calculateExponentialBackoff(int $attempt): int
    265             {
+   266    43x          $baseDelay = min($this->getBaseDelayMs() * (int) (2 ** $attempt), $this->getMaxDelayMs());
+   267    43x          $jitter = (int) ((float) $baseDelay * $this->getJitterFactor());
    268
+   269    43x          return $baseDelay + mt_rand(-$jitter, $jitter);
    270             }
    271
    272             /**
    273              * Calculate delay for network error retries.
    274              *
    275              * Network errors typically benefit from faster initial retries
    276              * before falling back to exponential backoff for subsequent attempts.
    277              *
    278              * @param  int $attempt Current attempt number (0-indexed)
    279              * @return int Delay in milliseconds before next retry attempt
    280              */
    281             private function calculateNetworkErrorDelay(int $attempt): int
    282             {
    283                 // Fast retry for first network error attempt
+   284     4x          if (0 === $attempt) {
+   285     4x              return $this->getFastRetryDelayMs();
    286                 }
    287
    288                 // Standard exponential backoff for subsequent attempts
    289                 return $this->calculateExponentialBackoff($attempt);
    290             }
    291
    292             /**
    293              * Calculate retry delay based on HTTP response headers and attempt number.
    294              *
    295              * Implements priority-based delay calculation:
    296              * 1. Retry-After header (highest priority)
    297              * 2. X-Rate-Limit-Reset header
    298              * 3. Maintenance delay for 503 responses
    299              * 4. Exponential backoff with jitter (fallback)
    300              *
    301              * A header value that cannot be read is ignored. A delay read from a header is
    302              * bounded to between the attempt's backoff and 30 seconds.
    303              *
    304              * @param  ResponseInterface $response The HTTP response containing delay headers
    305              * @param  int               $attempt  Current attempt number (0-indexed)
    306              * @return int               Delay in milliseconds before next retry attempt
    307              */
    308             private function calculateResponseDelay(ResponseInterface $response, int $attempt): int
    309             {
+   310    46x          $headers = array_change_key_case($response->getHeaders(), CASE_LOWER);
    311
    312                 // Priority 1: Retry-After header (RFC 7231)
+   313    46x          $delay = RetryAfter::milliseconds($response);
    314
+   315    46x          if (null !== $delay) {
+   316    18x              return $this->boundedDelay($delay, $attempt);
    317                 }
    318
    319                 // Priority 2: X-Rate-Limit-Reset header (common rate limit pattern)
+   320    28x          $delay = isset($headers['x-rate-limit-reset'][0])
+   321    11x              ? $this->parseRateLimitReset($headers['x-rate-limit-reset'][0])
+   322    17x              : null;
    323
+   324    28x          if (null !== $delay && 0 < $delay) {
+   325     4x              return $this->boundedDelay($delay, $attempt);
    326                 }
    327
    328                 // Priority 3: Special handling for maintenance status
+   329    24x          $statusCode = $response->getStatusCode();
    330
+   331    24x          if (503 === $statusCode) {
    332                     // Service unavailable - use longer delay
+   333     3x              return $this->getMaintenanceDelayMs();
    334                 }
    335
    336                 // Default: Exponential backoff with jitter
+   337    21x          return $this->calculateExponentialBackoff($attempt);
    338             }
    339
    340             /**
    341              * Parse an X-Rate-Limit-Reset header value.
    342              *
    343              * Accepts 1 to 10 ASCII digits, read as a Unix timestamp in seconds.
    344              *
    345              * @param  string   $resetTime The X-Rate-Limit-Reset header value
    346              * @return int|null Milliseconds until the reset time (negative once it has passed), or null if unreadable
    347              */
    348             private function parseRateLimitReset(string $resetTime): ?int
    349             {
+   350    11x          if (1 !== preg_match('/\A[0-9]{1,10}\z/', $resetTime)) {
+   351     5x              return null;
    352                 }
    353
+   354     6x          return ((int) $resetTime - time()) * 1000;
    355             }
    356
    357             /**
    358              * Determine if a network error should trigger a retry attempt.
    359              *
    360              * Evaluates network-level exceptions to determine retry eligibility.
    361              * Network errors are generally retryable unless they indicate
    362              * permanent connectivity issues.
    363              *
    364              * @param  RequestInterface $request The original request for context
    365              * @param  int              $attempt Current attempt number (0-indexed)
    366              * @return bool             True if the request should be retried, false otherwise
    367              */
    368             private function shouldRetryNetworkError(RequestInterface $request, int $attempt): bool
    369             {
    370                 // Don't retry if we've reached max attempts
+   371     5x          if ($attempt >= $this->maxRetries) {
+   372     1x              return false;
    373                 }
    374
    375                 // For non-idempotent methods, be more conservative with network retries
+   376     5x          if (! in_array($request->getMethod(), self::IDEMPOTENT_METHODS, true)) {
    377                     // Only retry the first attempt for non-idempotent methods
+   378     2x              return 0 === $attempt;
    379                 }
    380
+   381     3x          return true;
    382             }
    383
    384             /**
    385              * Determine if an HTTP response should trigger a retry attempt.
    386              *
    387              * Evaluates the HTTP response status code and request method to determine
    388              * if the request should be retried. Considers idempotency requirements
    389              * and server response codes.
    390              *
    391              * @param  ResponseInterface $response The HTTP response to evaluate
    392              * @param  RequestInterface  $request  The original request for context
    393              * @param  int               $attempt  Current attempt number (0-indexed)
    394              * @return bool              True if the request should be retried, false otherwise
    395              */
    396             private function shouldRetryResponse(ResponseInterface $response, RequestInterface $request, int $attempt): bool
    397             {
+   398    53x          $statusCode = $response->getStatusCode();
    399
    400                 // Don't retry if we've reached max attempts
+   401    53x          if ($attempt >= $this->maxRetries) {
+   402    34x              return false;
    403                 }
    404
    405                 // Only retry specific status codes
+   406    53x          if (! in_array($statusCode, self::RETRYABLE_STATUS_CODES, true)) {
+   407    17x              return false;
    408                 }
    409
    410                 // For non-idempotent methods, only retry on specific conditions
+   411    47x          if (! in_array($request->getMethod(), self::IDEMPOTENT_METHODS, true)) {
    412                     // Only retry 429 (rate limit) for non-idempotent methods
+   413     3x              return 429 === $statusCode;
    414                 }
    415
+   416    44x          return true;
    417             }
    418         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

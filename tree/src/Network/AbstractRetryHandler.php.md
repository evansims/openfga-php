[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `AbstractRetryHandler.php`

# `src/Network/AbstractRetryHandler.php`

**100.0%** of lines covered: 81 of 81.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Network/AbstractRetryHandler.php) at `47f6198`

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
      7         use const CASE_LOWER;
      8
      9         use DateTimeImmutable;
     10         use DateTimeZone;
     11         use OpenFGA\Exceptions\{NetworkError, NetworkException};
     12         use Override;
     13         use Psr\Http\Client\NetworkExceptionInterface;
     14         use Psr\Http\Message\{RequestInterface, ResponseInterface};
     15         use Throwable;
     16
     17         use function array_change_key_case;
     18         use function in_array;
     19         use function max;
     20         use function min;
     21         use function mt_rand;
     22         use function preg_match;
     23         use function time;
     24
     25         /**
     26          * Abstract retry handler with exponential backoff, jitter, and circuit breaker integration.
     27          *
     28          * This abstract class implements a sophisticated retry strategy for HTTP requests, providing:
     29          * - Exponential backoff with configurable jitter to prevent thundering herd
     30          * - Respect for server-provided retry timing via Retry-After and rate limit headers
     31          * - Circuit breaker integration to prevent cascade failures
     32          * - Context-aware retry limits based on operation type
     33          * - Comprehensive logging and monitoring support
     34          *
     35          * The retry handler categorizes errors and applies appropriate retry strategies:
     36          * - Network errors: Fast initial retry with exponential backoff
     37          * - Rate limits (429): Honor server timing headers, up to 30 seconds
     38          * - Server errors (5xx): Standard exponential backoff
     39          * - Maintenance (503): Extended delays for service recovery
     40          *
     41          * @see https://aws.amazon.com/builders-library/timeouts-retries-and-backoff-with-jitter/ AWS Retry Guidelines
     42          */
     43         abstract readonly class AbstractRetryHandler implements RetryHandlerInterface
     44         {
     45             /**
     46              * Base delay for exponential backoff in milliseconds.
     47              */
     48             private const int BASE_DELAY_MS = 100;
     49
     50             /**
     51              * Default maximum number of retry attempts.
     52              */
     53             private const int DEFAULT_MAX_RETRIES = 3;
     54
     55             /**
     56              * Fast retry delay for network connection issues in milliseconds.
     57              */
     58             private const int FAST_RETRY_DELAY_MS = 50;
     59
     60             /**
     61              * HTTP methods that are considered idempotent and safe to retry.
     62              *
     63              * @var array<string>
     64              */
     65             private const array IDEMPOTENT_METHODS = ['GET', 'HEAD', 'PUT', 'DELETE', 'OPTIONS', 'TRACE'];
     66
     67             /**
     68              * Jitter factor for randomizing delays (±25%).
     69              */
     70             private const float JITTER_FACTOR = 0.25;
     71
     72             /**
     73              * Extended delay for maintenance/service unavailable responses in milliseconds.
     74              */
     75             private const int MAINTENANCE_DELAY_MS = 5000;
     76
     77             /**
     78              * Maximum delay between retry attempts in milliseconds.
     79              */
     80             private const int MAX_DELAY_MS = 2000;
     81
     82             /**
     83              * Maximum delay taken from a response header in milliseconds.
     84              */
     85             private const int MAX_HEADER_DELAY_MS = 30_000;
     86
     87             /**
     88              * HTTP status codes that should trigger retry attempts.
     89              *
     90              * @var array<int>
     91              */
     92             private const array RETRYABLE_STATUS_CODES = [429, 502, 503, 504];
     93
     94             /**
     95              * Create a new retry handler with circuit breaker integration.
     96              *
     97              * @param CircuitBreakerInterface $circuitBreaker The circuit breaker for tracking endpoint health
     98              * @param int                     $maxRetries     Maximum number of retry attempts (defaults to 3)
     99              */
    100             public function __construct(
    101                 private CircuitBreakerInterface $circuitBreaker,
    102                 private int $maxRetries = self::DEFAULT_MAX_RETRIES,
    103             ) {
+   104    63x      }
    105
    106             /**
    107              * @inheritDoc
    108              */
    109             #[Override]
    110             public function executeWithRetry(callable $requestExecutor, RequestInterface $request, string $endpoint): ResponseInterface
    111             {
    112                 // Check circuit breaker before attempting request
+   113    56x          if (! $this->circuitBreaker->shouldRetry($endpoint)) {
+   114     1x              throw new NetworkException(kind: NetworkError::Unexpected, request: $request, context: ['message' => 'Circuit breaker is open for endpoint']);
    115                 }
    116
+   117    55x          $attempt = 0;
    118
+   119    55x          while ($attempt <= $this->maxRetries) {
    120                     try {
+   121    55x                  $response = $requestExecutor();
    122
    123                         // Evaluate response for retry eligibility
+   124    53x                  if ($this->shouldRetryResponse($response, $request, $attempt)) {
+   125    46x                      $delay = $this->calculateResponseDelay($response, $attempt);
    126
+   127    46x                      if ($attempt < $this->maxRetries) {
+   128    46x                          $this->sleep($delay);
    129                             }
    130                         } else {
    131                             // Success or non-retryable response
+   132    52x                      $statusCode = $response->getStatusCode();
    133
+   134    52x                      if (200 <= $statusCode && 300 > $statusCode) {
+   135    48x                          $this->circuitBreaker->recordSuccess($endpoint);
    136
+   137    48x                          return $response;
    138                             }
    139
    140                             // Non-retryable error response
+   141     4x                      $statusCode = $response->getStatusCode();
+   142     4x                      $errorKind = match ($statusCode) {
+   143     1x                          400 => NetworkError::Invalid,
    144                                 401 => NetworkError::Unauthenticated,
    145                                 403 => NetworkError::Forbidden,
+   146     1x                          404 => NetworkError::UndefinedEndpoint,
    147                                 409 => NetworkError::Conflict,
    148                                 422 => NetworkError::Timeout,
    149                                 500 => NetworkError::Server,
+   150     2x                          default => NetworkError::Unexpected,
+   151     4x                      };
    152
+   153    49x                      throw new NetworkException(kind: $errorKind, request: $request, response: $response);
    154                         }
+   155    10x              } catch (NetworkExceptionInterface $networkException) {
    156                         // Handle network-level exceptions (connection errors, timeouts)
+   157     5x                  if (! $this->shouldRetryNetworkError($request, $attempt)) {
+   158     2x                      $this->circuitBreaker->recordFailure($endpoint);
    159
+   160     2x                      throw $networkException;
    161                         }
    162
    163                         // Use fast retry for network issues
+   164     4x                  $delay = $this->calculateNetworkErrorDelay($attempt);
    165
+   166     4x                  if ($attempt < $this->maxRetries) {
+   167     4x                      $this->sleep($delay);
    168                         }
+   169     5x              } catch (Throwable $exception) {
    170                         // Non-network exceptions are generally not retryable
+   171     5x                  $this->circuitBreaker->recordFailure($endpoint);
    172
+   173     5x                  throw $exception;
    174                     }
    175
+   176    50x              ++$attempt;
    177                 }
    178
    179                 // All retries exhausted
    180                 $this->circuitBreaker->recordFailure($endpoint);
    181
    182                 throw new NetworkException(kind: NetworkError::Unexpected, request: $request, context: ['message' => 'Maximum retry attempts exceeded']);
    183             }
    184
    185             /**
    186              * Suspends execution for the calculated delay period.
    187              *
    188              * This abstract method allows subclasses to implement their own sleep mechanism,
    189              * which is particularly useful for testing with reduced delays.
    190              *
    191              * @param int $delayMs Delay duration in milliseconds
    192              */
    193             abstract protected function sleep(int $delayMs): void;
    194
    195             /**
    196              * Get the base delay for exponential backoff in milliseconds.
    197              *
    198              * @return int Base delay in milliseconds
    199              */
    200             protected function getBaseDelayMs(): int
    201             {
+   202    43x          return self::BASE_DELAY_MS;
    203             }
    204
    205             /**
    206              * Get the fast retry delay for network errors in milliseconds.
    207              *
    208              * @return int Fast retry delay in milliseconds
    209              */
    210             protected function getFastRetryDelayMs(): int
    211             {
+   212     4x          return self::FAST_RETRY_DELAY_MS;
    213             }
    214
    215             /**
    216              * Get the jitter factor for delay randomization.
    217              *
    218              * @return float Jitter factor (0.0 to 1.0)
    219              */
    220             protected function getJitterFactor(): float
    221             {
    222                 return self::JITTER_FACTOR;
    223             }
    224
    225             /**
    226              * Get the maintenance delay for 503 status codes in milliseconds.
    227              *
    228              * @return int Maintenance delay in milliseconds
    229              */
    230             protected function getMaintenanceDelayMs(): int
    231             {
+   232     3x          return self::MAINTENANCE_DELAY_MS;
    233             }
    234
    235             /**
    236              * Get the maximum delay between retries in milliseconds.
    237              *
    238              * @return int Maximum delay in milliseconds
    239              */
    240             protected function getMaxDelayMs(): int
    241             {
+   242    43x          return self::MAX_DELAY_MS;
    243             }
    244
    245             /**
    246              * Bound a delay read from a response header.
    247              *
    248              * The result is never shorter than the backoff for the attempt and never longer
    249              * than 30 seconds, whatever the header said. It is safe to sleep on because that
    250              * limit is applied here.
    251              *
    252              * @param  int $delayMs The delay the header asked for, in milliseconds
    253              * @param  int $attempt Current attempt number (0-indexed)
    254              * @return int Delay in milliseconds
    255              *
    256              * @psalm-taint-escape sleep
    257              */
    258             private function boundedDelay(int $delayMs, int $attempt): int
    259             {
+   260    22x          return max($this->calculateExponentialBackoff($attempt), min($delayMs, self::MAX_HEADER_DELAY_MS));
    261             }
    262
    263             /**
    264              * Calculate exponential backoff delay with jitter.
    265              *
    266              * Implements exponential backoff with randomized jitter to prevent
    267              * thundering herd scenarios in distributed systems.
    268              *
    269              * @param  int $attempt Current attempt number (0-indexed)
    270              * @return int Delay in milliseconds
    271              *
    272              * @psalm-return int<min, max>
    273              */
    274             private function calculateExponentialBackoff(int $attempt): int
    275             {
+   276    43x          $baseDelay = min($this->getBaseDelayMs() * (int) (2 ** $attempt), $this->getMaxDelayMs());
+   277    43x          $jitter = (int) ((float) $baseDelay * $this->getJitterFactor());
    278
+   279    43x          return $baseDelay + mt_rand(-$jitter, $jitter);
    280             }
    281
    282             /**
    283              * Calculate delay for network error retries.
    284              *
    285              * Network errors typically benefit from faster initial retries
    286              * before falling back to exponential backoff for subsequent attempts.
    287              *
    288              * @param  int $attempt Current attempt number (0-indexed)
    289              * @return int Delay in milliseconds before next retry attempt
    290              */
    291             private function calculateNetworkErrorDelay(int $attempt): int
    292             {
    293                 // Fast retry for first network error attempt
+   294     4x          if (0 === $attempt) {
+   295     4x              return $this->getFastRetryDelayMs();
    296                 }
    297
    298                 // Standard exponential backoff for subsequent attempts
    299                 return $this->calculateExponentialBackoff($attempt);
    300             }
    301
    302             /**
    303              * Calculate retry delay based on HTTP response headers and attempt number.
    304              *
    305              * Implements priority-based delay calculation:
    306              * 1. Retry-After header (highest priority)
    307              * 2. X-Rate-Limit-Reset header
    308              * 3. Maintenance delay for 503 responses
    309              * 4. Exponential backoff with jitter (fallback)
    310              *
    311              * A header value that cannot be read is ignored. A delay read from a header is
    312              * bounded to between the attempt's backoff and 30 seconds.
    313              *
    314              * @param  ResponseInterface $response The HTTP response containing delay headers
    315              * @param  int               $attempt  Current attempt number (0-indexed)
    316              * @return int               Delay in milliseconds before next retry attempt
    317              */
    318             private function calculateResponseDelay(ResponseInterface $response, int $attempt): int
    319             {
+   320    46x          $headers = array_change_key_case($response->getHeaders(), CASE_LOWER);
    321
    322                 // Priority 1: Retry-After header (RFC 7231)
+   323    46x          $delay = isset($headers['retry-after'][0]) ? $this->parseRetryAfter($headers['retry-after'][0]) : null;
    324
+   325    46x          if (null !== $delay) {
+   326    18x              return $this->boundedDelay($delay, $attempt);
    327                 }
    328
    329                 // Priority 2: X-Rate-Limit-Reset header (common rate limit pattern)
+   330    28x          $delay = isset($headers['x-rate-limit-reset'][0])
+   331    11x              ? $this->parseRateLimitReset($headers['x-rate-limit-reset'][0])
+   332    17x              : null;
    333
+   334    28x          if (null !== $delay && 0 < $delay) {
+   335     4x              return $this->boundedDelay($delay, $attempt);
    336                 }
    337
    338                 // Priority 3: Special handling for maintenance status
+   339    24x          $statusCode = $response->getStatusCode();
    340
+   341    24x          if (503 === $statusCode) {
    342                     // Service unavailable - use longer delay
+   343     3x              return $this->getMaintenanceDelayMs();
    344                 }
    345
    346                 // Default: Exponential backoff with jitter
+   347    21x          return $this->calculateExponentialBackoff($attempt);
    348             }
    349
    350             /**
    351              * Parse an X-Rate-Limit-Reset header value.
    352              *
    353              * Accepts 1 to 10 ASCII digits, read as a Unix timestamp in seconds.
    354              *
    355              * @param  string   $resetTime The X-Rate-Limit-Reset header value
    356              * @return int|null Milliseconds until the reset time (negative once it has passed), or null if unreadable
    357              */
    358             private function parseRateLimitReset(string $resetTime): ?int
    359             {
+   360    11x          if (1 !== preg_match('/\A[0-9]{1,10}\z/', $resetTime)) {
+   361     5x              return null;
    362                 }
    363
+   364     6x          return ((int) $resetTime - time()) * 1000;
    365             }
    366
    367             /**
    368              * Parse a Retry-After header value.
    369              *
    370              * Accepts delay-seconds as 1 to 9 ASCII digits, or an HTTP date in the IMF-fixdate
    371              * format of RFC 9110 (for example `Sun, 06 Nov 1994 08:49:37 GMT`).
    372              *
    373              * @param  string   $retryAfter The Retry-After header value
    374              * @return int|null Delay in milliseconds (negative for a date in the past), or null if unreadable
    375              */
    376             private function parseRetryAfter(string $retryAfter): ?int
    377             {
+   378    32x          if (1 === preg_match('/\A[0-9]{1,9}\z/', $retryAfter)) {
+   379    14x              return (int) $retryAfter * 1000;
    380                 }
    381
+   382    18x          $imfFixdate = '/\A[A-Za-z]{3}, [0-9]{2} [A-Za-z]{3} [0-9]{4} [0-9]{2}:[0-9]{2}:[0-9]{2} GMT\z/';
    383
+   384    18x          if (1 !== preg_match($imfFixdate, $retryAfter)) {
+   385    13x              return null;
    386                 }
    387
+   388     5x          $format = 'D, d M Y H:i:s \G\M\T';
+   389     5x          $date = DateTimeImmutable::createFromFormat('!' . $format, $retryAfter, new DateTimeZone('UTC'));
    390
+   391     5x          if (false === $date || $date->format($format) !== $retryAfter) {
+   392     1x              return null;
    393                 }
    394
+   395     4x          return ($date->getTimestamp() - time()) * 1000;
    396             }
    397
    398             /**
    399              * Determine if a network error should trigger a retry attempt.
    400              *
    401              * Evaluates network-level exceptions to determine retry eligibility.
    402              * Network errors are generally retryable unless they indicate
    403              * permanent connectivity issues.
    404              *
    405              * @param  RequestInterface $request The original request for context
    406              * @param  int              $attempt Current attempt number (0-indexed)
    407              * @return bool             True if the request should be retried, false otherwise
    408              */
    409             private function shouldRetryNetworkError(RequestInterface $request, int $attempt): bool
    410             {
    411                 // Don't retry if we've reached max attempts
+   412     5x          if ($attempt >= $this->maxRetries) {
+   413     1x              return false;
    414                 }
    415
    416                 // For non-idempotent methods, be more conservative with network retries
+   417     5x          if (! in_array($request->getMethod(), self::IDEMPOTENT_METHODS, true)) {
    418                     // Only retry the first attempt for non-idempotent methods
+   419     2x              return 0 === $attempt;
    420                 }
    421
+   422     3x          return true;
    423             }
    424
    425             /**
    426              * Determine if an HTTP response should trigger a retry attempt.
    427              *
    428              * Evaluates the HTTP response status code and request method to determine
    429              * if the request should be retried. Considers idempotency requirements
    430              * and server response codes.
    431              *
    432              * @param  ResponseInterface $response The HTTP response to evaluate
    433              * @param  RequestInterface  $request  The original request for context
    434              * @param  int               $attempt  Current attempt number (0-indexed)
    435              * @return bool              True if the request should be retried, false otherwise
    436              */
    437             private function shouldRetryResponse(ResponseInterface $response, RequestInterface $request, int $attempt): bool
    438             {
+   439    53x          $statusCode = $response->getStatusCode();
    440
    441                 // Don't retry if we've reached max attempts
+   442    53x          if ($attempt >= $this->maxRetries) {
+   443    34x              return false;
    444                 }
    445
    446                 // Only retry specific status codes
+   447    53x          if (! in_array($statusCode, self::RETRYABLE_STATUS_CODES, true)) {
+   448    17x              return false;
    449                 }
    450
    451                 // For non-idempotent methods, only retry on specific conditions
+   452    47x          if (! in_array($request->getMethod(), self::IDEMPOTENT_METHODS, true)) {
    453                     // Only retry 429 (rate limit) for non-idempotent methods
+   454     3x              return 429 === $statusCode;
    455                 }
    456
+   457    44x          return true;
    458             }
    459         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

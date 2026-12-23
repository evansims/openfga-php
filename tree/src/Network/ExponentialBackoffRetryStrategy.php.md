[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `ExponentialBackoffRetryStrategy.php`

# `src/Network/ExponentialBackoffRetryStrategy.php`

**100.0%** of lines covered: 49 of 49.

[View on GitHub](https://github.com/evansims/openfga-php/blob/30d9d7c7fbfc832435c220d05ad46545c90427a9/src/Network/ExponentialBackoffRetryStrategy.php) at `30d9d7c`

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
      7         use OpenFGA\Exceptions\NetworkException;
      8         use Override;
      9         use Psr\Http\Client\{NetworkExceptionInterface, RequestExceptionInterface};
     10         use Psr\Http\Message\ResponseInterface;
     11         use RuntimeException;
     12         use Throwable;
     13
     14         use function is_a;
     15         use function is_float;
     16         use function is_int;
     17         use function is_string;
     18         use function min;
     19         use function random_int;
     20         use function usleep;
     21
     22         /**
     23          * Exponential backoff retry strategy implementation.
     24          *
     25          * This strategy implements exponential backoff with jitter for retrying
     26          * failed operations. It increases the delay between retries exponentially
     27          * to reduce load on the server during failure scenarios, while adding
     28          * random jitter to prevent thundering herd problems.
     29          */
     30         final readonly class ExponentialBackoffRetryStrategy implements RetryStrategyInterface
     31         {
     32             private const float DEFAULT_BACKOFF_FACTOR = 2.0;
     33
     34             private const int DEFAULT_INITIAL_DELAY_MS = 100;
     35
     36             private const float DEFAULT_JITTER_FACTOR = 0.1;
     37
     38             private const int DEFAULT_MAX_DELAY_MS = 5000;
     39
     40             /**
     41              * Default configuration values.
     42              */
     43             private const int DEFAULT_MAX_RETRIES = 3;
     44
     45             /**
     46              * Create a new exponential backoff retry strategy.
     47              *
     48              * @param int   $maxRetries     Maximum number of retry attempts; the client passes its own limit instead
     49              * @param int   $initialDelayMs Initial delay in milliseconds
     50              * @param int   $maxDelayMs     Maximum delay in milliseconds, before jitter
     51              * @param float $backoffFactor  Multiplication factor for each retry
     52              * @param float $jitterFactor   How far a delay moves at random, as a share of it from 0.0 to 1.0: 0.1 is up to 10% shorter or longer
     53              */
     54             public function __construct(
     55                 private int $maxRetries = self::DEFAULT_MAX_RETRIES,
     56                 private int $initialDelayMs = self::DEFAULT_INITIAL_DELAY_MS,
     57                 private int $maxDelayMs = self::DEFAULT_MAX_DELAY_MS,
     58                 private float $backoffFactor = self::DEFAULT_BACKOFF_FACTOR,
     59                 private float $jitterFactor = self::DEFAULT_JITTER_FACTOR,
     60             ) {
+    61   914x      }
     62
     63             /**
     64              * @inheritDoc
     65              */
     66             #[Override]
     67             public function execute(callable $operation, array $config = []): mixed
     68             {
+    69    94x          $maxRetries = $this->getConfigInt($config, 'max_retries', $this->maxRetries);
+    70    94x          $lastException = null;
     71
+    72    94x          for ($attempt = 1; $attempt <= $maxRetries + 1; ++$attempt) {
     73                     try {
+    74    94x                  return $operation();
+    75    53x              } catch (Throwable $e) {
+    76    53x                  $lastException = $e;
     77
     78                         // Don't retry if we've exhausted attempts or exception is not retryable
+    79    53x                  if ($attempt > $maxRetries || ! $this->isRetryable($e)) {
+    80    43x                      throw $e;
     81                         }
     82
     83                         // Wait before retrying
+    84    16x                  $delay = $this->getRetryDelay($attempt, $config);
     85
+    86    16x                  if (0 < $delay) {
+    87     6x                      usleep($delay * 1000); // Convert milliseconds to microseconds
     88                         }
     89                     }
     90                 }
     91
     92                 // This should never be reached, but just in case
     93                 throw $lastException ?? new RuntimeException('Retry strategy failed without exception');
     94             }
     95
     96             /**
     97              * @inheritDoc
     98              */
     99             #[Override]
    100             public function getRetryDelay(int $attempt, array $config = []): int
    101             {
+   102    26x          $initialDelay = $this->getConfigInt($config, 'initial_delay_ms', $this->initialDelayMs);
+   103    26x          $maxDelay = $this->getConfigInt($config, 'max_delay_ms', $this->maxDelayMs);
+   104    26x          $backoffFactor = $this->getConfigFloat($config, 'backoff_factor', $this->backoffFactor);
+   105    26x          $jitterFactor = $this->getConfigFloat($config, 'jitter_factor', $this->jitterFactor);
    106
    107                 // Calculate exponential delay
+   108    26x          $delay = (int) ((float) $initialDelay * $backoffFactor ** (float) ($attempt - 1));
    109
    110                 // Cap at maximum delay
+   111    26x          $delay = min($delay, $maxDelay);
    112
    113                 // Add jitter to prevent thundering herd
+   114    26x          if (0 < $jitterFactor && 0 < $delay) {
+   115     4x              $jitterRange = (int) ((float) $delay * $jitterFactor);
+   116     4x              $jitter = random_int(-$jitterRange, $jitterRange);
+   117     4x              $delay = max(0, $delay + $jitter);
    118                 }
    119
+   120    26x          return $delay;
    121             }
    122
    123             /**
    124              * @inheritDoc
    125              *
    126              * A PSR-18 network or request exception is retried. So is a NetworkException that
    127              * carries no response, unless its context `exception` entry names a class that is
    128              * neither a PSR-18 network nor request exception: the SDK records there what the HTTP
    129              * client threw, and anything else it threw is not retried. A NetworkException with a
    130              * response is retried for 408, 429, 502, 503 and 504.
    131              */
    132             #[Override]
    133             public function isRetryable(Throwable $exception): bool
    134             {
    135                 // Check for PSR network exceptions
+   136    64x          if ($exception instanceof NetworkExceptionInterface
+   137    64x              || $exception instanceof RequestExceptionInterface) {
+   138     1x              return true;
    139                 }
    140
    141                 // Check for specific HTTP status codes if available
+   142    63x          if ($exception instanceof NetworkException) {
+   143    61x              $response = $exception->response();
    144
+   145    61x              if ($response instanceof ResponseInterface) {
+   146     2x                  $statusCode = $response->getStatusCode();
    147
    148                         // Retry on specific status codes
+   149     2x                  return match ($statusCode) {
+   150     2x                      408, // Request Timeout
+   151     2x                      429, // Too Many Requests
+   152     2x                      502, // Bad Gateway
+   153     2x                      503, // Service Unavailable
+   154     2x                      504  // Gateway Timeout
+   155     1x                          => true,
+   156     2x                      default => false,
+   157     2x                  };
    158                     }
    159
+   160    59x              return $this->wasTransportFailure($exception->context()['exception'] ?? null);
    161                 }
    162
+   163     2x          return false;
    164             }
    165
    166             /**
    167              * Get a float value from config with fallback.
    168              *
    169              * @param array<string, mixed> $config
    170              * @param string               $key
    171              * @param float                $default
    172              */
    173             private function getConfigFloat(array $config, string $key, float $default): float
    174             {
    175                 /** @var mixed $value */
+   176    26x          $value = $config[$key] ?? null;
    177
+   178    26x          return is_float($value) ? $value : $default;
    179             }
    180
    181             /**
    182              * Get an integer value from config with fallback.
    183              *
    184              * @param array<string, mixed> $config
    185              * @param string               $key
    186              * @param int                  $default
    187              */
    188             private function getConfigInt(array $config, string $key, int $default): int
    189             {
    190                 /** @var mixed $value */
+   191    98x          $value = $config[$key] ?? null;
    192
+   193    98x          return is_int($value) ? $value : $default;
    194             }
    195
    196             /**
    197              * Tell whether a failure without a response came from a retryable transport failure.
    198              *
    199              * @param  mixed $class The context `exception` entry: the class name of what the HTTP client threw, if any
    200              * @return bool  False when the entry names a class that is neither a PSR-18 network nor request exception
    201              */
    202             private function wasTransportFailure(mixed $class): bool
    203             {
+   204    59x          if (! is_string($class)) {
+   205     5x              return true;
    206                 }
    207
+   208    54x          return is_a($class, NetworkExceptionInterface::class, true)
+   209    54x              || is_a($class, RequestExceptionInterface::class, true);
    210             }
    211         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

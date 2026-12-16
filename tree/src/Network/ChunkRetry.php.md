[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `ChunkRetry.php`

# `src/Network/ChunkRetry.php`

**100.0%** of lines covered: 14 of 14.

[View on GitHub](https://github.com/evansims/openfga-php/blob/a1facae8b7c2b4e4a88c76ad9fb6703f5464a8f7/src/Network/ChunkRetry.php) at `a1facae`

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
      7         use OpenFGA\Exceptions\NetworkException;
      8         use Psr\Http\Message\ResponseInterface;
      9         use Throwable;
     10
     11         use function is_nan;
     12         use function max;
     13         use function min;
     14
     15         /**
     16          * Decide when a chunk of a non-transactional write is sent again, and how long to wait.
     17          *
     18          * A chunk is a write, so it is sent again only when the server answered and asked for
     19          * another attempt: 409, 429, or a 5xx status. A transport error leaves the outcome unknown,
     20          * because the server may have applied the chunk, so it is never retried. Retries and waits
     21          * are bounded so a caller cannot make one chunk hold a worker for hours.
     22          *
     23          * @internal
     24          */
     25         final class ChunkRetry
     26         {
     27             /**
     28              * The longest wait before one retry of a chunk, in seconds.
     29              */
     30             public const float MAX_DELAY_SECONDS = RetryAfter::MAX_DELAY_MS / 1000;
     31
     32             /**
     33              * The most times one chunk is sent again after its first attempt.
     34              */
     35             public const int MAX_RETRIES = 10;
     36
     37             /**
     38              * Static helpers only; there is nothing to construct.
     39              */
     40             private function __construct()
     41             {
     42             }
     43
     44             /**
     45              * The wait before the retry that follows an attempt, capped at 30 seconds.
     46              *
     47              * When the failed attempt's response carries a readable `Retry-After` header, the
     48              * wait is what the server asked for. Otherwise it doubles with each attempt.
     49              *
     50              * @param  float                  $baseSeconds The wait before the first retry in seconds (for example 1.0);
     51              *                                             below 0, or NAN, counts as 0
     52              * @param  int                    $attempt     The 0-based number of the attempt that just failed
     53              *                                             (for example 0 for the first)
     54              * @param  ResponseInterface|null $response    The response the attempt failed with, if the server answered
     55              * @return int                    The wait in microseconds, from 0 to 30,000,000
     56              */
     57             public static function delayMicroseconds(float $baseSeconds, int $attempt, ?ResponseInterface $response = null): int
     58             {
+    59    34x          $retryAfter = $response instanceof ResponseInterface ? RetryAfter::milliseconds($response) : null;
     60
+    61    34x          if (null !== $retryAfter) {
+    62     9x              return $retryAfter * 1000;
     63                 }
     64
+    65    25x          $base = is_nan($baseSeconds) ? 0.0 : max(0.0, $baseSeconds);
+    66    25x          $seconds = min(self::MAX_DELAY_SECONDS, $base * 2.0 ** $attempt);
     67
+    68    25x          return (int) ($seconds * 1_000_000.0);
     69             }
     70
     71             /**
     72              * The number of retries to allow for a chunk, limited to 0 through 10.
     73              *
     74              * @param  int $requested The retries the caller asked for (for example 3)
     75              * @return int The requested retries, raised to 0 or lowered to 10 when outside that range
     76              */
     77             public static function retries(int $requested): int
     78             {
+    79   153x          return max(0, min(self::MAX_RETRIES, $requested));
     80             }
     81
     82             /**
     83              * Whether a chunk that failed with this error may be sent again.
     84              *
     85              * @param  Throwable $error What the chunk failed with
     86              * @return bool      True only for a NetworkException carrying a 409, 429, or 5xx response
     87              */
     88             public static function shouldRetry(Throwable $error): bool
     89             {
+    90    47x          if (! $error instanceof NetworkException) {
+    91     5x              return false;
     92                 }
     93
+    94    42x          $response = $error->response();
     95
+    96    42x          if (! $response instanceof ResponseInterface) {
+    97     3x              return false;
     98                 }
     99
+   100    39x          $status = $response->getStatusCode();
    101
+   102    39x          return 409 === $status || 429 === $status || (500 <= $status && 599 >= $status);
    103             }
    104         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `CircuitBreaker.php`

# `src/Network/CircuitBreaker.php`

**100.0%** of lines covered: 17 of 17.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Network/CircuitBreaker.php) at `47f6198`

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
      7         use Override;
      8
      9         /**
     10          * Circuit breaker implementation for preventing cascade failures in distributed systems.
     11          *
     12          * This class implements the circuit breaker pattern to temporarily disable requests to
     13          * failing endpoints, preventing resource exhaustion and allowing time for recovery.
     14          * The circuit breaker tracks failures per endpoint and automatically opens/closes
     15          * based on failure thresholds and cooldown periods.
     16          *
     17          * The circuit breaker operates in three states:
     18          * - Closed: Normal operation, requests are allowed
     19          * - Open: Failures exceeded threshold, requests are blocked
     20          * - Half-Open: After cooldown, limited requests allowed to test recovery
     21          *
     22          * @see https://martinfowler.com/bliki/CircuitBreaker.html Circuit Breaker Pattern
     23          */
     24         final class CircuitBreaker implements CircuitBreakerInterface
     25         {
     26             /**
     27              * Cooldown period in seconds before allowing retry attempts.
     28              */
     29             private const int CIRCUIT_BREAKER_COOLDOWN = 30;
     30
     31             /**
     32              * Number of consecutive failures before opening the circuit.
     33              */
     34             private const int CIRCUIT_BREAKER_THRESHOLD = 5;
     35
     36             /**
     37              * Tracks failure counts per endpoint.
     38              *
     39              * @var array<string, int>
     40              */
     41             private array $failures = [];
     42
     43             /**
     44              * Tracks the timestamp of the last failure per endpoint.
     45              *
     46              * @var array<string, int>
     47              */
     48             private array $lastFailureTime = [];
     49
     50             /**
     51              * @inheritDoc
     52              */
     53             #[Override]
     54             public function getFailureCount(string $endpoint): int
     55             {
+    56    12x          $key = $this->getEndpointKey($endpoint);
     57
+    58    12x          return $this->failures[$key] ?? 0;
     59             }
     60
     61             /**
     62              * @inheritDoc
     63              */
     64             #[Override]
     65             public function isOpen(string $endpoint): bool
     66             {
+    67     7x          return ! $this->shouldRetry($endpoint);
     68             }
     69
     70             /**
     71              * @inheritDoc
     72              */
     73             #[Override]
     74             public function recordFailure(string $endpoint): void
     75             {
+    76    13x          $key = $this->getEndpointKey($endpoint);
+    77    13x          $this->failures[$key] = ($this->failures[$key] ?? 0) + 1;
+    78    13x          $this->lastFailureTime[$key] = time();
     79             }
     80
     81             /**
     82              * @inheritDoc
     83              */
     84             #[Override]
     85             public function recordSuccess(string $endpoint): void
     86             {
+    87    36x          $key = $this->getEndpointKey($endpoint);
+    88    36x          unset($this->failures[$key], $this->lastFailureTime[$key]);
     89             }
     90
     91             /**
     92              * @inheritDoc
     93              */
     94             #[Override]
     95             public function shouldRetry(string $endpoint): bool
     96             {
+    97    42x          $key = $this->getEndpointKey($endpoint);
     98
     99                 // Reset if cooldown period passed
+   100    42x          if (isset($this->lastFailureTime[$key])
+   101    42x              && self::CIRCUIT_BREAKER_COOLDOWN < time() - $this->lastFailureTime[$key]) {
    102                     unset($this->failures[$key], $this->lastFailureTime[$key]);
    103                 }
    104
+   105    42x          return ($this->failures[$key] ?? 0) < self::CIRCUIT_BREAKER_THRESHOLD;
    106             }
    107
    108             /**
    109              * Generate a normalized key for endpoint tracking.
    110              *
    111              * Creates a consistent key for tracking endpoint state by extracting
    112              * the host and path components from URLs while ignoring query parameters
    113              * and fragments that don't affect endpoint identity.
    114              *
    115              * @param  string $endpoint The endpoint URL or identifier
    116              * @return string A normalized key for internal tracking
    117              */
    118             private function getEndpointKey(string $endpoint): string
    119             {
    120                 // Parse URL to extract host and path for consistent keying
+   121    47x          $parsed = parse_url($endpoint);
    122
+   123    47x          if (false === $parsed) {
    124                     return $endpoint;
    125                 }
    126
+   127    47x          $host = $parsed['host'] ?? '';
+   128    47x          $path = $parsed['path'] ?? '';
    129
+   130    47x          return $host . $path;
    131             }
    132         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

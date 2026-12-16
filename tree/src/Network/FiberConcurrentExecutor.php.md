[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `FiberConcurrentExecutor.php`

# `src/Network/FiberConcurrentExecutor.php`

**100.0%** of lines covered: 33 of 33.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Network/FiberConcurrentExecutor.php) at `47f6198`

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
      7         use Fiber;
      8         use OpenFGA\Results\FailureInterface;
      9         use Override;
     10         use Throwable;
     11
     12         use function min;
     13
     14         /**
     15          * Fiber-based concurrent executor implementation.
     16          *
     17          * This implementation uses PHP 8.1+ Fibers to execute tasks concurrently
     18          * without the overhead of threads or processes. Fibers provide cooperative
     19          * multitasking, allowing efficient concurrent execution of I/O-bound tasks
     20          * such as HTTP requests.
     21          */
     22         final class FiberConcurrentExecutor implements ConcurrentExecutorInterface
     23         {
     24             /**
     25              * Default maximum concurrent executions.
     26              */
     27             private const int DEFAULT_MAX_CONCURRENT = 10;
     28
     29             /**
     30              * @inheritDoc
     31              */
     32             #[Override]
     33             public function executeParallel(array $tasks, int $maxConcurrent = self::DEFAULT_MAX_CONCURRENT, bool $stopOnFirstError = false): array
     34             {
+    35    16x          if (! $this->supportsConcurrency() || [] === $tasks) {
+    36     1x              return $this->executeSequential($tasks, $stopOnFirstError);
     37                 }
     38
+    39    15x          $maxConcurrent = max(1, min($maxConcurrent, $this->getMaxRecommendedConcurrency()));
     40
     41                 /** @var array<int, mixed> $results */
+    42    15x          $results = [];
+    43    15x          $fibers = [];
     44
     45                 // Initialize empty results array - will be populated in order during execution
     46
     47                 // Create all fibers
+    48    15x          foreach ($tasks as $index => $task) {
+    49    15x              $fibers[$index] = $this->createFiber($task);
     50                 }
     51
     52                 // Process fibers in batches
+    53    15x          $chunks = array_chunk($fibers, $maxConcurrent, true);
     54
+    55    15x          foreach ($chunks as $chunk) {
     56                     // Start fibers in this chunk
+    57    15x              foreach ($chunk as $index => $fiber) {
     58                         try {
+    59    15x                      $fiber->start();
+    60     3x                  } catch (Throwable $e) {
+    61     3x                      $results[$index] = $e;
     62
+    63     3x                      if ($stopOnFirstError) {
     64                                 return $results;
     65                             }
     66                         }
     67                     }
     68
     69                     // Wait for all fibers in chunk to complete
+    70    15x              foreach ($chunk as $index => $fiber) {
+    71    15x                  if (isset($results[$index])) {
+    72     3x                      continue; // Already failed during start
     73                         }
     74
+    75    15x                  $results = $this->addFiberResult($results, $index, $fiber);
     76
     77                         // Stop early on exception *or* Failure result
+    78    15x                  if ($stopOnFirstError && ($results[$index] instanceof Throwable || $results[$index] instanceof FailureInterface)) {
     79                             return $results;
     80                         }
     81                     }
     82                 }
     83
+    84    15x          return $results;
     85             }
     86
     87             /**
     88              * @inheritDoc
     89              */
     90             #[Override]
     91             public function getMaxRecommendedConcurrency(): int
     92             {
     93                 // Conservative default based on typical HTTP connection limits
     94                 // Can be adjusted based on system resources
+    95    16x          return 50;
     96             }
     97
     98             /**
     99              * @inheritDoc
    100              */
    101             #[Override]
    102             public function supportsConcurrency(): bool
    103             {
+   104    17x          return class_exists(Fiber::class);
    105             }
    106
    107             /**
    108              * Add fiber result to results array.
    109              *
    110              * @param array<int, mixed> $results The results array
    111              * @param int               $index   The index to store at
    112              * @param Fiber             $fiber   The fiber to execute
    113              *
    114              * @phpstan-param Fiber<void, void, mixed, void> $fiber
    115              *
    116              * @psalm-param Fiber $fiber
    117              *
    118              * @return array<int, mixed> Updated results array
    119              *
    120              * @psalm-suppress MixedAssignment
    121              */
    122             private function addFiberResult(array $results, int $index, Fiber $fiber): array
    123             {
+   124    15x          $fiberResult = $this->executeFiber($fiber);
    125
    126                 // This assignment is intentionally mixed as per the class design
+   127    15x          $results[$index] = $fiberResult;
    128
+   129    15x          return $results;
    130             }
    131
    132             /**
    133              * Create a fiber for executing a task.
    134              *
    135              * @param  callable(): mixed $task The task to execute
    136              * @return Fiber             The created fiber
    137              *
    138              * @phpstan-return Fiber<void, void, mixed, void>
    139              *
    140              * @psalm-return Fiber
    141              */
    142             private function createFiber(callable $task): Fiber
    143             {
    144                 /** @var Fiber<void, void, mixed, void> $fiber */
+   145    15x          $fiber = new Fiber(static fn (): mixed => $task());
    146
+   147    15x          return $fiber;
    148             }
    149
    150             /**
    151              * Execute a fiber and return its result.
    152              *
    153              * @param Fiber $fiber The fiber to execute
    154              *
    155              * @phpstan-param Fiber<void, void, mixed, void> $fiber
    156              *
    157              * @psalm-param Fiber $fiber
    158              *
    159              * @return mixed The fiber result or exception
    160              */
    161             private function executeFiber(Fiber $fiber): mixed
    162             {
    163                 try {
+   164    15x              while (! $fiber->isTerminated()) {
+   165     2x                  $fiber->resume();
    166                     }
    167
+   168    15x              return $fiber->getReturn();
    169                 } catch (Throwable $throwable) {
    170                     return $throwable;
    171                 }
    172             }
    173
    174             /**
    175              * Execute tasks sequentially as a fallback.
    176              *
    177              * @template T
    178              *
    179              * @param  array<int, callable(): T> $tasks            The tasks to execute
    180              * @param  bool                      $stopOnFirstError Stop execution on first error
    181              * @return array<int, T|Throwable>   Array of results or exceptions
    182              */
    183             private function executeSequential(array $tasks, bool $stopOnFirstError = false): array
    184             {
+   185     1x          $results = [];
    186
+   187     1x          foreach ($tasks as $index => $task) {
    188                     try {
    189                         $results[$index] = $task();
    190                     } catch (Throwable $e) {
    191                         $results[$index] = $e;
    192
    193                         if ($stopOnFirstError) {
    194                             break;
    195                         }
    196                     }
    197                 }
    198
+   199     1x          return $results;
    200             }
    201         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

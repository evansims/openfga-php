[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `TelemetryServiceInterface.php`

# `src/Services/TelemetryServiceInterface.php`

**100.0%** of lines covered: 10 of 10.

[View on GitHub](https://github.com/evansims/openfga-php/blob/8352251b8c127e6a5a3ce16f39105a971ec8e7e1/src/Services/TelemetryServiceInterface.php) at `8352251`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Services;
      6
      7         use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface};
      8         use Psr\Http\Message\{RequestInterface, ResponseInterface};
      9         use Throwable;
     10
     11         /**
     12          * Service interface for managing telemetry and observability in OpenFGA operations.
     13          *
     14          * This service provides a higher-level abstraction over the telemetry infrastructure,
     15          * handling the creation, management, and coordination of telemetry spans, metrics,
     16          * and events. It simplifies telemetry usage by providing business-focused methods
     17          * that handle common patterns like operation timing and error tracking.
     18          *
     19          * ## Core Functionality
     20          *
     21          * The service manages the lifecycle of telemetry data for:
     22          * - HTTP requests and responses with automatic span management
     23          * - Business operations with timing and success/failure tracking
     24          * - Error and exception handling with contextual information
     25          * - Performance metrics and operational insights
     26          *
     27          * ## Usage Example
     28          *
     29          * ```php
     30          * $telemetryService = new TelemetryService($telemetryProvider);
     31          *
     32          * // Track a complete operation
     33          * $context = $telemetryService->startOperation('check', $store, $model);
     34          * try {
     35          *     $result = $businessLogic();
     36          *     $telemetryService->recordSuccess($context, $result);
     37          *     return $result;
     38          * } catch (Throwable $error) {
     39          *     $telemetryService->recordFailure($context, $error);
     40          *     throw $error;
     41          * }
     42          * ```
     43          *
     44          * @see TelemetryInterface Lower-level telemetry provider
     45          */
     46         interface TelemetryServiceInterface
     47         {
     48             /**
     49              * Record an authentication event with duration and outcome.
     50              *
     51              * Tracks authentication-related operations including token acquisition,
     52              * renewal, and validation. Provides insights into authentication
     53              * performance and failure patterns.
     54              *
     55              * @param string               $event      The authentication event type
     56              * @param bool                 $success    Whether the event was successful
     57              * @param float                $duration   Event duration in seconds
     58              * @param array<string, mixed> $attributes Additional event context
     59              */
     60             public function recordAuthenticationEvent(
     61                 string $event,
     62                 bool $success,
     63                 float $duration,
     64                 array $attributes = [],
     65             ): void;
     66
     67             /**
     68              * Record a failed operation with error details.
     69              *
     70              * Completes an operation context with failure information, including
     71              * exception details and any additional error context. This provides
     72              * structured error tracking for debugging and monitoring.
     73              *
     74              * @param TelemetryContext $context   The operation context from startOperation()
     75              * @param Throwable        $exception The exception that caused the failure
     76              * @param mixed            $result    Optional partial result data
     77              */
     78             public function recordFailure(
     79                 TelemetryContext $context,
     80                 Throwable $exception,
     81                 mixed $result = null,
     82             ): void;
     83
     84             /**
     85              * Record an HTTP request/response pair with automatic span management.
     86              *
     87              * Opens a span for a request that has already finished and closes it at once with its
     88              * response or error. The span does not show how long the request took. To time a request,
     89              * call startHttpRequest() on the telemetry provider before you send it.
     90              *
     91              * @param RequestInterface       $request   The HTTP request being tracked
     92              * @param ResponseInterface|null $response  The HTTP response received
     93              * @param Throwable|null         $exception Optional exception that occurred
     94              * @param float|null             $duration  Not recorded
     95              */
     96             public function recordHttpRequest(
     97                 RequestInterface $request,
     98                 ?ResponseInterface $response = null,
     99                 ?Throwable $exception = null,
    100                 ?float $duration = null,
    101             ): void;
    102
    103             /**
    104              * Record operational metrics for performance monitoring.
    105              *
    106              * Tracks operation-level metrics including timing, throughput, and
    107              * contextual information about stores and models. Used for performance
    108              * analysis and capacity planning.
    109              *
    110              * @param string                                  $operation  The operation name
    111              * @param float                                   $duration   Operation duration in seconds
    112              * @param StoreInterface|string                   $store      The store context
    113              * @param AuthorizationModelInterface|string|null $model      Optional model context
    114              * @param array<string, mixed>                    $attributes Additional metrics context
    115              */
    116             public function recordOperationMetrics(
    117                 string $operation,
    118                 float $duration,
    119                 StoreInterface | string $store,
    120                 AuthorizationModelInterface | string | null $model = null,
    121                 array $attributes = [],
    122             ): void;
    123
    124             /**
    125              * Record a successful operation with results.
    126              *
    127              * Completes an operation context with success information and any
    128              * relevant result data. This tracks successful operation patterns
    129              * and performance characteristics.
    130              *
    131              * @param TelemetryContext $context The operation context from startOperation()
    132              * @param mixed            $result  The operation result data
    133              */
    134             public function recordSuccess(
    135                 TelemetryContext $context,
    136                 mixed $result = null,
    137             ): void;
    138
    139             /**
    140              * Start tracking a business operation.
    141              *
    142              * Creates a new telemetry context for tracking a complete business operation
    143              * including timing, success/failure status, and contextual information.
    144              * Returns a context object that should be passed to recordSuccess/recordFailure.
    145              *
    146              * @param  string                                  $operation  The operation name
    147              * @param  StoreInterface|string                   $store      The store context
    148              * @param  AuthorizationModelInterface|string|null $model      Optional model context
    149              * @param  array<string, mixed>                    $attributes Additional operation context
    150              * @return TelemetryContext                        Context for completing the operation tracking
    151              */
    152             public function startOperation(
    153                 string $operation,
    154                 StoreInterface | string $store,
    155                 AuthorizationModelInterface | string | null $model = null,
    156                 array $attributes = [],
    157             ): TelemetryContext;
    158         }
    159
    160         /**
    161          * Context object for tracking ongoing telemetry operations.
    162          *
    163          * Encapsulates the state needed to complete telemetry tracking for an operation,
    164          * including span information, timing data, and contextual metadata.
    165          */
    166         final readonly class TelemetryContext
    167         {
    168             /**
    169              * @param array<string, mixed>                    $attributes
    170              * @param string                                  $operation
    171              * @param StoreInterface|string                   $store
    172              * @param AuthorizationModelInterface|string|null $model
    173              * @param float                                   $startTime
    174              * @param object|null                             $span
    175              */
    176             public function __construct(
    177                 public string $operation,
    178                 public StoreInterface | string $store,
    179                 public AuthorizationModelInterface | string | null $model,
    180                 public float $startTime,
    181                 public object | null $span,
    182                 public array $attributes = [],
    183             ) {
+   184   732x      }
    185
    186             /**
    187              * Calculate the duration since operation start.
    188              *
    189              * @return float Duration in seconds
    190              */
    191             public function getDuration(): float
    192             {
+   193   705x          return microtime(true) - $this->startTime;
    194             }
    195
    196             /**
    197              * Get the model ID regardless of whether model is an object or string.
    198              *
    199              * @return string|null The model identifier
    200              */
    201             public function getModelId(): ?string
    202             {
+   203     3x          if (null === $this->model) {
+   204     1x              return null;
    205                 }
    206
+   207     2x          return $this->model instanceof AuthorizationModelInterface
+   208     1x              ? $this->model->getId()
+   209     2x              : $this->model;
    210             }
    211
    212             /**
    213              * Get the store ID regardless of whether store is an object or string.
    214              *
    215              * @return string The store identifier
    216              */
    217             public function getStoreId(): string
    218             {
+   219     2x          return $this->store instanceof StoreInterface
+   220     1x              ? $this->store->getId()
+   221     2x              : $this->store;
    222             }
    223         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

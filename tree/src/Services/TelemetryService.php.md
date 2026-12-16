[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `TelemetryService.php`

# `src/Services/TelemetryService.php`

**100.0%** of lines covered: 55 of 55.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Services/TelemetryService.php) at `47f6198`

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
      8         use OpenFGA\Observability\TelemetryInterface;
      9         use Override;
     10         use Psr\Http\Message\{RequestInterface, ResponseInterface};
     11         use Throwable;
     12
     13         /**
     14          * Service implementation for managing telemetry and observability in OpenFGA operations.
     15          *
     16          * Provides a higher-level abstraction over the telemetry infrastructure, simplifying
     17          * the creation and management of telemetry spans, metrics, and events. This service
     18          * handles common telemetry patterns and provides business-focused methods for
     19          * tracking operations, performance, and errors.
     20          *
     21          * @see TelemetryServiceInterface Service interface
     22          * @see TelemetryInterface Lower-level telemetry provider
     23          */
     24         final readonly class TelemetryService implements TelemetryServiceInterface
     25         {
     26             /**
     27              * Create a new telemetry service instance.
     28              *
     29              * @param TelemetryInterface $telemetry The underlying telemetry provider
     30              */
     31             public function __construct(
     32                 private TelemetryInterface $telemetry,
     33             ) {
+    34    15x      }
     35
     36             /**
     37              * @inheritDoc
     38              */
     39             #[Override]
     40             public function recordAuthenticationEvent(
     41                 string $event,
     42                 bool $success,
     43                 float $duration,
     44                 array $attributes = [],
     45             ): void {
+    46     1x          $this->telemetry->recordAuthenticationEvent($event, $success, $duration, $attributes);
     47             }
     48
     49             /**
     50              * @inheritDoc
     51              */
     52             #[Override]
     53             public function recordFailure(
     54                 TelemetryContext $context,
     55                 Throwable $exception,
     56                 mixed $result = null,
     57             ): void {
+    58     1x          $duration = $context->getDuration();
     59
     60                 // End the operation span with failure details
     61                 /** @var array<string, mixed> $attributes */
+    62     1x          $attributes = array_merge($context->attributes, [
+    63     1x              'result_type' => null !== $result ? get_debug_type($result) : null,
+    64     1x              'error_class' => $exception::class,
+    65     1x              'error_message' => $exception->getMessage(),
+    66     1x          ]);
     67
+    68     1x          $this->telemetry->endOperation(
+    69     1x              $context->span,
+    70     1x              false,
+    71     1x              $exception,
+    72     1x              $attributes,
+    73     1x          );
     74
     75                 // Record operation metrics with error flag
     76                 /** @var array<string, mixed> $errorAttributes */
+    77     1x          $errorAttributes = array_merge($context->attributes, [
+    78     1x              'error' => true,
+    79     1x              'error_type' => $exception::class,
+    80     1x          ]);
     81
+    82     1x          $this->recordOperationMetrics(
+    83     1x              $context->operation,
+    84     1x              $duration,
+    85     1x              $context->store,
+    86     1x              $context->model,
+    87     1x              $errorAttributes,
+    88     1x          );
     89             }
     90
     91             /**
     92              * @inheritDoc
     93              */
     94             #[Override]
     95             public function recordHttpRequest(
     96                 RequestInterface $request,
     97                 ?ResponseInterface $response = null,
     98                 ?Throwable $exception = null,
     99                 ?float $duration = null,
    100             ): void {
    101                 // For standalone HTTP request tracking, create a minimal span
+   102     2x          $span = $this->telemetry->startHttpRequest($request);
    103
    104                 // End the span immediately with the provided data
+   105     2x          $this->telemetry->endHttpRequest($span, $response, $exception);
    106             }
    107
    108             /**
    109              * @inheritDoc
    110              */
    111             #[Override]
    112             public function recordOperationMetrics(
    113                 string $operation,
    114                 float $duration,
    115                 StoreInterface | string $store,
    116                 AuthorizationModelInterface | string | null $model = null,
    117                 array $attributes = [],
    118             ): void {
+   119     3x          $this->telemetry->recordOperationMetrics($operation, $duration, $store, $model, $attributes);
    120             }
    121
    122             /**
    123              * @inheritDoc
    124              */
    125             #[Override]
    126             public function recordSuccess(
    127                 TelemetryContext $context,
    128                 mixed $result = null,
    129             ): void {
+   130     1x          $duration = $context->getDuration();
    131
    132                 // End the operation span with success details
    133                 /** @var array<string, mixed> $successAttributes */
+   134     1x          $successAttributes = array_merge($context->attributes, [
+   135     1x              'result_type' => null !== $result ? get_debug_type($result) : null,
+   136     1x          ]);
    137
+   138     1x          $this->telemetry->endOperation(
+   139     1x              $context->span,
+   140     1x              true,
+   141     1x              null,
+   142     1x              $successAttributes,
+   143     1x          );
    144
    145                 // Record operation metrics
+   146     1x          $this->recordOperationMetrics(
+   147     1x              $context->operation,
+   148     1x              $duration,
+   149     1x              $context->store,
+   150     1x              $context->model,
+   151     1x              $context->attributes,
+   152     1x          );
    153             }
    154
    155             /**
    156              * @inheritDoc
    157              */
    158             #[Override]
    159             public function startOperation(
    160                 string $operation,
    161                 StoreInterface | string $store,
    162                 AuthorizationModelInterface | string | null $model = null,
    163                 array $attributes = [],
    164             ): TelemetryContext {
+   165     2x          $startTime = microtime(true);
+   166     2x          $span = $this->telemetry->startOperation($operation, $store, $model, $attributes);
    167
+   168     2x          return new TelemetryContext(
+   169     2x              operation: $operation,
+   170     2x              store: $store,
+   171     2x              model: $model,
+   172     2x              startTime: $startTime,
+   173     2x              span: $span,
+   174     2x              attributes: $attributes,
+   175     2x          );
    176             }
    177         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

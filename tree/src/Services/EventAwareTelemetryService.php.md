[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `EventAwareTelemetryService.php`

# `src/Services/EventAwareTelemetryService.php`

**100.0%** of lines covered: 84 of 84.

[View on GitHub](https://github.com/evansims/openfga-php/blob/23954728a8bdd4d60fa11e75cd64014fbaca01a0/src/Services/EventAwareTelemetryService.php) at `2395472`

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
      7         use OpenFGA\Events\{EventDispatcherInterface, OperationCompletedEvent, OperationStartedEvent};
      8         use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface};
      9         use OpenFGA\Observability\TelemetryInterface;
     10         use Override;
     11         use Psr\Http\Message\{RequestInterface, ResponseInterface};
     12         use Throwable;
     13
     14         use function is_string;
     15
     16         /**
     17          * Event-aware telemetry service that emits domain events.
     18          *
     19          * This service extends the base TelemetryService functionality by emitting
     20          * domain events for operation lifecycle, enabling decoupled observability.
     21          */
     22         final readonly class EventAwareTelemetryService implements TelemetryServiceInterface
     23         {
     24             /**
     25              * Create a new event-aware telemetry service instance.
     26              *
     27              * @param TelemetryInterface|null       $telemetry       The underlying telemetry provider
     28              * @param EventDispatcherInterface|null $eventDispatcher Optional event dispatcher for domain events
     29              */
     30             public function __construct(
     31                 private ?TelemetryInterface $telemetry,
     32                 private ?EventDispatcherInterface $eventDispatcher = null,
     33             ) {
+    34   462x      }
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
+    46    90x          $this->telemetry?->recordAuthenticationEvent($event, $success, $duration, $attributes);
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
+    58     4x          $duration = $context->getDuration();
     59
     60                 // End the operation span with failure details
+    61     4x          $this->telemetry?->endOperation(
+    62     4x              $context->span,
+    63     4x              false,
+    64     4x              $exception,
+    65     4x              array_merge($context->attributes, [
+    66     4x                  'result_type' => null !== $result ? get_debug_type($result) : null,
+    67     4x                  'error_class' => $exception::class,
+    68     4x                  'error_message' => $exception->getMessage(),
+    69     4x              ]),
+    70     4x          );
     71
     72                 // Record operation metrics with error flag
+    73     4x          $this->recordOperationMetrics(
+    74     4x              $context->operation,
+    75     4x              $duration,
+    76     4x              $context->store,
+    77     4x              $context->model,
+    78     4x              array_merge($context->attributes, [
+    79     4x                  'error' => true,
+    80     4x                  'error_type' => $exception::class,
+    81     4x              ]),
+    82     4x          );
     83
     84                 // Emit operation completed event
+    85     4x          if ($this->eventDispatcher instanceof EventDispatcherInterface) {
+    86     3x              $this->eventDispatcher->dispatch(new OperationCompletedEvent(
+    87     3x                  operation: $context->operation,
+    88     3x                  success: false,
+    89     3x                  exception: $exception,
+    90     3x                  storeId: $this->extractStoreId($context->store),
+    91     3x                  modelId: $this->extractModelId($context->model),
+    92     3x                  context: $context->attributes,
+    93     3x                  result: $result,
+    94     3x              ));
     95                 }
     96             }
     97
     98             /**
     99              * @inheritDoc
    100              */
    101             #[Override]
    102             public function recordHttpRequest(
    103                 RequestInterface $request,
    104                 ?ResponseInterface $response = null,
    105                 ?Throwable $exception = null,
    106                 ?float $duration = null,
    107             ): void {
    108                 // For standalone HTTP request tracking, create a minimal span
+   109     2x          $span = $this->telemetry?->startHttpRequest($request);
    110
    111                 // End the span immediately with the provided data
+   112     2x          $this->telemetry?->endHttpRequest($span, $response, $exception);
    113             }
    114
    115             /**
    116              * @inheritDoc
    117              */
    118             #[Override]
    119             public function recordOperationMetrics(
    120                 string $operation,
    121                 float $duration,
    122                 StoreInterface | string $store,
    123                 AuthorizationModelInterface | string | null $model = null,
    124                 array $attributes = [],
    125             ): void {
+   126    11x          $this->telemetry?->recordOperationMetrics($operation, $duration, $store, $model, $attributes);
    127             }
    128
    129             /**
    130              * @inheritDoc
    131              */
    132             #[Override]
    133             public function recordSuccess(
    134                 TelemetryContext $context,
    135                 mixed $result = null,
    136             ): void {
+   137     4x          $duration = $context->getDuration();
    138
    139                 // End the operation span with success details
+   140     4x          $this->telemetry?->endOperation(
+   141     4x              $context->span,
+   142     4x              true,
+   143     4x              null,
+   144     4x              array_merge($context->attributes, [
+   145     4x                  'result_type' => null !== $result ? get_debug_type($result) : null,
+   146     4x              ]),
+   147     4x          );
    148
    149                 // Record operation metrics
+   150     4x          $this->recordOperationMetrics(
+   151     4x              $context->operation,
+   152     4x              $duration,
+   153     4x              $context->store,
+   154     4x              $context->model,
+   155     4x              $context->attributes,
+   156     4x          );
    157
    158                 // Emit operation completed event
+   159     4x          if ($this->eventDispatcher instanceof EventDispatcherInterface) {
+   160     3x              $this->eventDispatcher->dispatch(new OperationCompletedEvent(
+   161     3x                  operation: $context->operation,
+   162     3x                  success: true,
+   163     3x                  storeId: $this->extractStoreId($context->store),
+   164     3x                  modelId: $this->extractModelId($context->model),
+   165     3x                  context: $context->attributes,
+   166     3x                  result: $result,
+   167     3x              ));
    168                 }
    169             }
    170
    171             /**
    172              * @inheritDoc
    173              */
    174             #[Override]
    175             public function startOperation(
    176                 string $operation,
    177                 StoreInterface | string $store,
    178                 AuthorizationModelInterface | string | null $model = null,
    179                 array $attributes = [],
    180             ): TelemetryContext {
+   181     8x          $startTime = microtime(true);
+   182     8x          $span = $this->telemetry?->startOperation($operation, $store, $model, $attributes);
    183
    184                 // Emit operation started event
+   185     8x          if ($this->eventDispatcher instanceof EventDispatcherInterface) {
+   186     7x              $this->eventDispatcher->dispatch(new OperationStartedEvent(
+   187     7x                  operation: $operation,
+   188     7x                  storeId: $this->extractStoreId($store),
+   189     7x                  modelId: $this->extractModelId($model),
+   190     7x                  context: $attributes,
+   191     7x              ));
    192                 }
    193
+   194     8x          return new TelemetryContext(
+   195     8x              operation: $operation,
+   196     8x              store: $store,
+   197     8x              model: $model,
+   198     8x              startTime: $startTime,
+   199     8x              span: $span,
+   200     8x              attributes: $attributes,
+   201     8x          );
    202             }
    203
    204             /**
    205              * Extract model ID from model parameter.
    206              *
    207              * @param AuthorizationModelInterface|string|null $model
    208              */
    209             private function extractModelId(AuthorizationModelInterface | string | null $model): ?string
    210             {
+   211    13x          if ($model instanceof AuthorizationModelInterface) {
+   212     8x              return $model->getId();
    213                 }
    214
+   215     5x          return is_string($model) ? $model : null;
    216             }
    217
    218             /**
    219              * Extract store ID from store parameter.
    220              *
    221              * @param StoreInterface|string $store
    222              */
    223             private function extractStoreId(StoreInterface | string $store): string
    224             {
+   225    13x          if ($store instanceof StoreInterface) {
+   226    11x              return $store->getId();
    227                 }
    228
+   229     2x          return $store;
    230             }
    231         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

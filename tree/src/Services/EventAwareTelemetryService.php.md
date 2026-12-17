[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `EventAwareTelemetryService.php`

# `src/Services/EventAwareTelemetryService.php`

**100.0%** of lines covered: 83 of 83.

[View on GitHub](https://github.com/evansims/openfga-php/blob/36b41588429b6af8d07943855eab7631f2f965bc/src/Services/EventAwareTelemetryService.php) at `36b4158`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | no change | 100.0% | [#166 fix: record operation telemetry and export correct span status](https://github.com/evansims/openfga-php/pull/166) |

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
     14         /**
     15          * Event-aware telemetry service that emits domain events.
     16          *
     17          * This service extends the base TelemetryService functionality by emitting
     18          * domain events for operation lifecycle, enabling decoupled observability.
     19          * What the telemetry provider or an operation event listener throws while an
     20          * operation starts or ends is dropped, and the other steps still run, so every
     21          * started operation records its end and dispatches its OperationCompletedEvent.
     22          */
     23         final readonly class EventAwareTelemetryService implements TelemetryServiceInterface
     24         {
     25             /**
     26              * Create a new event-aware telemetry service instance.
     27              *
     28              * @param TelemetryInterface|null       $telemetry       The underlying telemetry provider
     29              * @param EventDispatcherInterface|null $eventDispatcher Optional event dispatcher for domain events
     30              */
     31             public function __construct(
     32                 private ?TelemetryInterface $telemetry,
     33                 private ?EventDispatcherInterface $eventDispatcher = null,
     34             ) {
+    35   573x      }
     36
     37             /**
     38              * @inheritDoc
     39              */
     40             #[Override]
     41             public function recordAuthenticationEvent(
     42                 string $event,
     43                 bool $success,
     44                 float $duration,
     45                 array $attributes = [],
     46             ): void {
+    47    91x          $this->telemetry?->recordAuthenticationEvent($event, $success, $duration, $attributes);
     48             }
     49
     50             /**
     51              * @inheritDoc
     52              */
     53             #[Override]
     54             public function recordFailure(
     55                 TelemetryContext $context,
     56                 Throwable $exception,
     57                 mixed $result = null,
     58             ): void {
+    59   353x          $duration = $context->getDuration();
     60
+    61   353x          $this->isolate(fn () => $this->telemetry?->endOperation(
+    62   353x              $context->span,
+    63   353x              false,
+    64   353x              $exception,
+    65   353x              array_merge($context->attributes, [
+    66   353x                  'result_type' => null !== $result ? get_debug_type($result) : null,
+    67   353x                  'error_class' => $exception::class,
+    68   353x                  'error_message' => $exception->getMessage(),
+    69   353x              ]),
+    70   353x          ));
     71
+    72   353x          $this->isolate(fn () => $this->recordOperationMetrics(
+    73   353x              $context->operation,
+    74   353x              $duration,
+    75   353x              $context->store,
+    76   353x              $context->model,
+    77   353x              array_merge($context->attributes, [
+    78   353x                  'error' => true,
+    79   353x                  'error_type' => $exception::class,
+    80   353x              ]),
+    81   353x          ));
     82
+    83   353x          $this->isolate(fn () => $this->eventDispatcher?->dispatch(new OperationCompletedEvent(
+    84   353x              operation: $context->operation,
+    85   353x              success: false,
+    86   353x              exception: $exception,
+    87   353x              storeId: $this->extractStoreId($context->store),
+    88   353x              modelId: $this->extractModelId($context->model),
+    89   353x              context: $context->attributes,
+    90   353x              result: $result,
+    91   353x          )));
     92             }
     93
     94             /**
     95              * @inheritDoc
     96              */
     97             #[Override]
     98             public function recordHttpRequest(
     99                 RequestInterface $request,
    100                 ?ResponseInterface $response = null,
    101                 ?Throwable $exception = null,
    102                 ?float $duration = null,
    103             ): void {
    104                 // For standalone HTTP request tracking, create a minimal span
+   105     2x          $span = $this->telemetry?->startHttpRequest($request);
    106
    107                 // End the span immediately with the provided data
+   108     2x          $this->telemetry?->endHttpRequest($span, $response, $exception);
    109             }
    110
    111             /**
    112              * @inheritDoc
    113              */
    114             #[Override]
    115             public function recordOperationMetrics(
    116                 string $operation,
    117                 float $duration,
    118                 StoreInterface | string $store,
    119                 AuthorizationModelInterface | string | null $model = null,
    120                 array $attributes = [],
    121             ): void {
+   122   554x          $this->telemetry?->recordOperationMetrics($operation, $duration, $store, $model, $attributes);
    123             }
    124
    125             /**
    126              * @inheritDoc
    127              */
    128             #[Override]
    129             public function recordSuccess(
    130                 TelemetryContext $context,
    131                 mixed $result = null,
    132             ): void {
+   133   212x          $duration = $context->getDuration();
    134
+   135   212x          $this->isolate(fn () => $this->telemetry?->endOperation(
+   136   212x              $context->span,
+   137   212x              true,
+   138   212x              null,
+   139   212x              array_merge($context->attributes, [
+   140   212x                  'result_type' => null !== $result ? get_debug_type($result) : null,
+   141   212x              ]),
+   142   212x          ));
    143
+   144   212x          $this->isolate(fn () => $this->recordOperationMetrics(
+   145   212x              $context->operation,
+   146   212x              $duration,
+   147   212x              $context->store,
+   148   212x              $context->model,
+   149   212x              $context->attributes,
+   150   212x          ));
    151
+   152   212x          $this->isolate(fn () => $this->eventDispatcher?->dispatch(new OperationCompletedEvent(
+   153   212x              operation: $context->operation,
+   154   212x              success: true,
+   155   212x              storeId: $this->extractStoreId($context->store),
+   156   212x              modelId: $this->extractModelId($context->model),
+   157   212x              context: $context->attributes,
+   158   212x              result: $result,
+   159   212x          )));
    160             }
    161
    162             /**
    163              * @inheritDoc
    164              */
    165             #[Override]
    166             public function startOperation(
    167                 string $operation,
    168                 StoreInterface | string $store,
    169                 AuthorizationModelInterface | string | null $model = null,
    170                 array $attributes = [],
    171             ): TelemetryContext {
+   172   553x          $startTime = microtime(true);
    173
+   174   553x          $this->isolate(fn () => $this->eventDispatcher?->dispatch(new OperationStartedEvent(
+   175   553x              operation: $operation,
+   176   553x              storeId: $this->extractStoreId($store),
+   177   553x              modelId: $this->extractModelId($model),
+   178   553x              context: $attributes,
+   179   553x          )));
    180
    181                 try {
+   182   553x              $span = $this->telemetry?->startOperation($operation, $store, $model, $attributes);
+   183     4x          } catch (Throwable) {
+   184     4x              $span = null;
    185                 }
    186
+   187   553x          return new TelemetryContext(
+   188   553x              operation: $operation,
+   189   553x              store: $store,
+   190   553x              model: $model,
+   191   553x              startTime: $startTime,
+   192   553x              span: $span,
+   193   553x              attributes: $attributes,
+   194   553x          );
    195             }
    196
    197             /**
    198              * Extract the model ID for an operation event, treating an empty one as absent.
    199              *
    200              * @param  AuthorizationModelInterface|string|null $model The operation's model (for example 'model-1'), if any
    201              * @return string|null                             The model ID, or null when there is none or it is empty
    202              */
    203             private function extractModelId(AuthorizationModelInterface | string | null $model): ?string
    204             {
+   205   558x          $modelId = $model instanceof AuthorizationModelInterface ? $model->getId() : $model;
    206
+   207   558x          return '' === $modelId ? null : $modelId;
    208             }
    209
    210             /**
    211              * Extract the store ID for an operation event, treating an empty one as absent.
    212              *
    213              * @param  StoreInterface|string $store The operation's store (for example 'store-1'), or '' for none
    214              * @return string|null           The store ID, or null when it is empty
    215              */
    216             private function extractStoreId(StoreInterface | string $store): ?string
    217             {
+   218   558x          $storeId = $store instanceof StoreInterface ? $store->getId() : $store;
    219
+   220   558x          return '' === $storeId ? null : $storeId;
    221             }
    222
    223             /**
    224              * Run one step of recording an operation, and drop anything it throws.
    225              *
    226              * Each step runs on its own, so a provider or an operation event listener that throws
    227              * in one step cannot skip the others: an operation that started always records its
    228              * end and metrics, and dispatches its OperationCompletedEvent.
    229              *
    230              * @param callable(): mixed $step The step to run (for example ending the operation span)
    231              */
    232             private function isolate(callable $step): void
    233             {
    234                 try {
+   235   561x              $step();
+   236    17x          } catch (Throwable) {
    237                 }
    238             }
    239         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

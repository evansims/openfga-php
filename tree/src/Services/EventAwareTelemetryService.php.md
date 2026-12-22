[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `EventAwareTelemetryService.php`

# `src/Services/EventAwareTelemetryService.php`

**100.0%** of lines covered: 83 of 83.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Services/EventAwareTelemetryService.php) at `693d5ea`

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
+    35   645x      }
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
+    47   124x          $this->telemetry?->recordAuthenticationEvent($event, $success, $duration, $attributes);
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
+    59   402x          $duration = $context->getDuration();
     60
+    61   402x          $this->isolate(fn () => $this->telemetry?->endOperation(
+    62   402x              $context->span,
+    63   402x              false,
+    64   402x              $exception,
+    65   402x              array_merge($context->attributes, [
+    66   402x                  'result_type' => null !== $result ? get_debug_type($result) : null,
+    67   402x                  'error_class' => $exception::class,
+    68   402x                  'error_message' => $exception->getMessage(),
+    69   402x              ]),
+    70   402x          ));
     71
+    72   402x          $this->isolate(fn () => $this->recordOperationMetrics(
+    73   402x              $context->operation,
+    74   402x              $duration,
+    75   402x              $context->store,
+    76   402x              $context->model,
+    77   402x              array_merge($context->attributes, [
+    78   402x                  'error' => true,
+    79   402x                  'error_type' => $exception::class,
+    80   402x              ]),
+    81   402x          ));
     82
+    83   402x          $this->isolate(fn () => $this->eventDispatcher?->dispatch(new OperationCompletedEvent(
+    84   402x              operation: $context->operation,
+    85   402x              success: false,
+    86   402x              exception: $exception,
+    87   402x              storeId: $this->extractStoreId($context->store),
+    88   402x              modelId: $this->extractModelId($context->model),
+    89   402x              context: $context->attributes,
+    90   402x              result: $result,
+    91   402x          )));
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
+   122   624x          $this->telemetry?->recordOperationMetrics($operation, $duration, $store, $model, $attributes);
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
+   133   235x          $duration = $context->getDuration();
    134
+   135   235x          $this->isolate(fn () => $this->telemetry?->endOperation(
+   136   235x              $context->span,
+   137   235x              true,
+   138   235x              null,
+   139   235x              array_merge($context->attributes, [
+   140   235x                  'result_type' => null !== $result ? get_debug_type($result) : null,
+   141   235x              ]),
+   142   235x          ));
    143
+   144   235x          $this->isolate(fn () => $this->recordOperationMetrics(
+   145   235x              $context->operation,
+   146   235x              $duration,
+   147   235x              $context->store,
+   148   235x              $context->model,
+   149   235x              $context->attributes,
+   150   235x          ));
    151
+   152   235x          $this->isolate(fn () => $this->eventDispatcher?->dispatch(new OperationCompletedEvent(
+   153   235x              operation: $context->operation,
+   154   235x              success: true,
+   155   235x              storeId: $this->extractStoreId($context->store),
+   156   235x              modelId: $this->extractModelId($context->model),
+   157   235x              context: $context->attributes,
+   158   235x              result: $result,
+   159   235x          )));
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
+   172   623x          $startTime = microtime(true);
    173
+   174   623x          $this->isolate(fn () => $this->eventDispatcher?->dispatch(new OperationStartedEvent(
+   175   623x              operation: $operation,
+   176   623x              storeId: $this->extractStoreId($store),
+   177   623x              modelId: $this->extractModelId($model),
+   178   623x              context: $attributes,
+   179   623x          )));
    180
    181                 try {
+   182   623x              $span = $this->telemetry?->startOperation($operation, $store, $model, $attributes);
+   183     4x          } catch (Throwable) {
+   184     4x              $span = null;
    185                 }
    186
+   187   623x          return new TelemetryContext(
+   188   623x              operation: $operation,
+   189   623x              store: $store,
+   190   623x              model: $model,
+   191   623x              startTime: $startTime,
+   192   623x              span: $span,
+   193   623x              attributes: $attributes,
+   194   623x          );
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
+   205   628x          $modelId = $model instanceof AuthorizationModelInterface ? $model->getId() : $model;
    206
+   207   628x          return '' === $modelId ? null : $modelId;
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
+   218   628x          $storeId = $store instanceof StoreInterface ? $store->getId() : $store;
    219
+   220   628x          return '' === $storeId ? null : $storeId;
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
+   235   631x              $step();
+   236    17x          } catch (Throwable) {
    237                 }
    238             }
    239         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

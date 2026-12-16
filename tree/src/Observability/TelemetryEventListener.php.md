[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Observability](README.md) / `TelemetryEventListener.php`

# `src/Observability/TelemetryEventListener.php`

**100.0%** of lines covered: 38 of 38.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Observability/TelemetryEventListener.php) at `47f6198`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Observability;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Events\{HttpRequestSentEvent, HttpResponseReceivedEvent, OperationCompletedEvent, OperationStartedEvent};
      9         use OpenFGA\Network\RequestRedactor;
     10         use Override;
     11         use Psr\Http\Message\ResponseInterface;
     12         use Throwable;
     13
     14         /**
     15          * Event listener that forwards domain events to the telemetry provider.
     16          *
     17          * This decouples business logic from telemetry by using events to communicate
     18          * what happened without the business logic needing to know about telemetry.
     19          */
     20         final readonly class TelemetryEventListener implements TelemetryEventListenerInterface
     21         {
     22             public function __construct(
     23                 private ?TelemetryInterface $telemetry,
     24             ) {
+    25   350x      }
     26
     27             /**
     28              * @inheritDoc
     29              *
     30              * @throws InvalidArgumentException If the PSR-7 implementation rejects an emptied URI part
     31              */
     32             #[Override]
     33             public function onHttpRequestSent(HttpRequestSentEvent $event): void
     34             {
+    35   256x          $request = $event->getRequest();
+    36   256x          $this->telemetry?->recordSpan('http.request.sent', [
+    37   256x              'http.method' => $request->getMethod(),
+    38   256x              'http.url' => RequestRedactor::url($request->getUri()),
+    39   256x              'http.request.body.size' => $request->getBody()->getSize(),
+    40   256x              'openfga.operation' => $event->getOperation(),
+    41   256x              'openfga.store_id' => $event->getStoreId(),
+    42   256x              'openfga.model_id' => $event->getModelId(),
+    43   256x          ]);
     44             }
     45
     46             /**
     47              * @inheritDoc
     48              */
     49             #[Override]
     50             public function onHttpResponseReceived(HttpResponseReceivedEvent $event): void
     51             {
+    52   254x          $response = $event->getResponse();
+    53   254x          $attributes = [
+    54   254x              'openfga.operation' => $event->getOperation(),
+    55   254x              'openfga.store_id' => $event->getStoreId(),
+    56   254x              'openfga.model_id' => $event->getModelId(),
+    57   254x          ];
     58
+    59   254x          if ($response instanceof ResponseInterface) {
+    60   168x              $attributes['http.status_code'] = $response->getStatusCode();
+    61   168x              $attributes['http.response.body.size'] = $response->getBody()->getSize();
     62                 }
     63
+    64   254x          if ($event->getException() instanceof Throwable) {
+    65   107x              $attributes['exception.type'] = $event->getException()::class;
+    66   107x              $attributes['exception.message'] = $event->getException()->getMessage();
     67                 }
     68
+    69   254x          $this->telemetry?->recordSpan('http.response.received', $attributes);
     70             }
     71
     72             /**
     73              * @inheritDoc
     74              */
     75             #[Override]
     76             public function onOperationCompleted(OperationCompletedEvent $event): void
     77             {
+    78     1x          $attributes = [
+    79     1x              'openfga.operation' => $event->getOperation(),
+    80     1x              'openfga.operation.success' => $event->isSuccessful(),
+    81     1x              'openfga.store_id' => $event->getStoreId(),
+    82     1x              'openfga.model_id' => $event->getModelId(),
+    83     1x              'openfga.context' => $event->getContext(),
+    84     1x          ];
     85
+    86     1x          if ($event->getException() instanceof Throwable) {
     87                     $attributes['exception.type'] = $event->getException()::class;
     88                     $attributes['exception.message'] = $event->getException()->getMessage();
     89                 }
     90
+    91     1x          $this->telemetry?->recordSpan('openfga.operation.completed', $attributes);
     92             }
     93
     94             /**
     95              * @inheritDoc
     96              */
     97             #[Override]
     98             public function onOperationStarted(OperationStartedEvent $event): void
     99             {
+   100     1x          $this->telemetry?->recordSpan('openfga.operation.started', [
+   101     1x              'openfga.operation' => $event->getOperation(),
+   102     1x              'openfga.store_id' => $event->getStoreId(),
+   103     1x              'openfga.model_id' => $event->getModelId(),
+   104     1x              'openfga.context' => $event->getContext(),
+   105     1x          ]);
    106             }
    107         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

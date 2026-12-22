[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Observability](README.md) / `TelemetryEventListener.php`

# `src/Observability/TelemetryEventListener.php`

**100.0%** of lines covered: 25 of 25.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Observability/TelemetryEventListener.php) at `693d5ea`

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
+    25   591x      }
     26
     27             /**
     28              * @inheritDoc
     29              *
     30              * @throws InvalidArgumentException If the PSR-7 implementation rejects an emptied URI part
     31              */
     32             #[Override]
     33             public function onHttpRequestSent(HttpRequestSentEvent $event): void
     34             {
+    35   454x          $request = $event->getRequest();
+    36   454x          $this->telemetry?->recordSpan('http.request.sent', [
+    37   454x              'http.method' => $request->getMethod(),
+    38   454x              'http.url' => RequestRedactor::url($request->getUri()),
+    39   454x              'http.request.body.size' => $request->getBody()->getSize(),
+    40   454x              'openfga.operation' => $event->getOperation(),
+    41   454x              'openfga.store_id' => $event->getStoreId(),
+    42   454x              'openfga.model_id' => $event->getModelId(),
+    43   454x          ]);
     44             }
     45
     46             /**
     47              * @inheritDoc
     48              */
     49             #[Override]
     50             public function onHttpResponseReceived(HttpResponseReceivedEvent $event): void
     51             {
+    52   451x          $response = $event->getResponse();
+    53   451x          $attributes = [
+    54   451x              'openfga.operation' => $event->getOperation(),
+    55   451x              'openfga.store_id' => $event->getStoreId(),
+    56   451x              'openfga.model_id' => $event->getModelId(),
+    57   451x          ];
     58
+    59   451x          if ($response instanceof ResponseInterface) {
+    60   359x              $attributes['http.status_code'] = $response->getStatusCode();
+    61   359x              $attributes['http.response.body.size'] = $response->getBody()->getSize();
     62                 }
     63
+    64   451x          if ($event->getException() instanceof Throwable) {
+    65   116x              $attributes['exception.type'] = $event->getException()::class;
+    66   116x              $attributes['exception.message'] = $event->getException()->getMessage();
     67                 }
     68
+    69   451x          $this->telemetry?->recordSpan('http.response.received', $attributes);
     70             }
     71
     72             /**
     73              * Record nothing for the end of an operation.
     74              *
     75              * The `openfga.{operation}` span that TelemetryInterface::startOperation() starts, and
     76              * TelemetryInterface::endOperation() ends, covers the operation, so the SDK's listener
     77              * records no span of its own for this event.
     78              *
     79              * @param OperationCompletedEvent $event The operation completed event
     80              */
     81             #[Override]
     82             public function onOperationCompleted(OperationCompletedEvent $event): void
     83             {
+    84   586x      }
     85
     86             /**
     87              * Record nothing for the start of an operation.
     88              *
     89              * The `openfga.{operation}` span that TelemetryInterface::startOperation() starts covers
     90              * the operation, so the SDK's listener records no span of its own for this event.
     91              *
     92              * @param OperationStartedEvent $event The operation started event
     93              */
     94             #[Override]
     95             public function onOperationStarted(OperationStartedEvent $event): void
     96             {
+    97   586x      }
     98         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

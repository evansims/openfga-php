[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Observability](README.md) / `TelemetryEventListener.php`

# `src/Observability/TelemetryEventListener.php`

**100.0%** of lines covered: 25 of 25.

[View on GitHub](https://github.com/evansims/openfga-php/blob/30d9d7c7fbfc832435c220d05ad46545c90427a9/src/Observability/TelemetryEventListener.php) at `30d9d7c`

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
     22             /**
     23              * Create a listener that records a client's HTTP events.
     24              *
     25              * @param TelemetryInterface|null $telemetry The provider that receives a span for each event, or null to record nothing
     26              */
     27             public function __construct(
     28                 private ?TelemetryInterface $telemetry,
     29             ) {
+    30   671x      }
     31
     32             /**
     33              * @inheritDoc
     34              *
     35              * @throws InvalidArgumentException If the PSR-7 implementation rejects an emptied URI part
     36              */
     37             #[Override]
     38             public function onHttpRequestSent(HttpRequestSentEvent $event): void
     39             {
+    40   528x          $request = $event->getRequest();
+    41   528x          $this->telemetry?->recordSpan('http.request.sent', [
+    42   528x              'http.method' => $request->getMethod(),
+    43   528x              'http.url' => RequestRedactor::url($request->getUri()),
+    44   528x              'http.request.body.size' => $request->getBody()->getSize(),
+    45   528x              'openfga.operation' => $event->getOperation(),
+    46   528x              'openfga.store_id' => $event->getStoreId(),
+    47   528x              'openfga.model_id' => $event->getModelId(),
+    48   528x          ]);
     49             }
     50
     51             /**
     52              * @inheritDoc
     53              */
     54             #[Override]
     55             public function onHttpResponseReceived(HttpResponseReceivedEvent $event): void
     56             {
+    57   525x          $response = $event->getResponse();
+    58   525x          $attributes = [
+    59   525x              'openfga.operation' => $event->getOperation(),
+    60   525x              'openfga.store_id' => $event->getStoreId(),
+    61   525x              'openfga.model_id' => $event->getModelId(),
+    62   525x          ];
     63
+    64   525x          if ($response instanceof ResponseInterface) {
+    65   433x              $attributes['http.status_code'] = $response->getStatusCode();
+    66   433x              $attributes['http.response.body.size'] = $response->getBody()->getSize();
     67                 }
     68
+    69   525x          if ($event->getException() instanceof Throwable) {
+    70   121x              $attributes['exception.type'] = $event->getException()::class;
+    71   121x              $attributes['exception.message'] = $event->getException()->getMessage();
     72                 }
     73
+    74   525x          $this->telemetry?->recordSpan('http.response.received', $attributes);
     75             }
     76
     77             /**
     78              * Record nothing for the end of an operation.
     79              *
     80              * The `openfga.{operation}` span that TelemetryInterface::startOperation() starts, and
     81              * TelemetryInterface::endOperation() ends, covers the operation, so the SDK's listener
     82              * records no span of its own for this event.
     83              *
     84              * @param OperationCompletedEvent $event The operation completed event
     85              */
     86             #[Override]
     87             public function onOperationCompleted(OperationCompletedEvent $event): void
     88             {
+    89   666x      }
     90
     91             /**
     92              * Record nothing for the start of an operation.
     93              *
     94              * The `openfga.{operation}` span that TelemetryInterface::startOperation() starts covers
     95              * the operation, so the SDK's listener records no span of its own for this event.
     96              *
     97              * @param OperationStartedEvent $event The operation started event
     98              */
     99             #[Override]
    100             public function onOperationStarted(OperationStartedEvent $event): void
    101             {
+   102   666x      }
    103         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

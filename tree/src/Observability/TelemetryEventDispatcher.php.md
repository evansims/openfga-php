[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Observability](README.md) / `TelemetryEventDispatcher.php`

# `src/Observability/TelemetryEventDispatcher.php`

**100.0%** of lines covered: 19 of 19.

[View on GitHub](https://github.com/evansims/openfga-php/blob/58d607d424188299c9373ade314102d3b89c2ff0/src/Observability/TelemetryEventDispatcher.php) at `58d607d`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | added | 100.0% | [#166 fix: record operation telemetry and export correct span status](https://github.com/evansims/openfga-php/pull/166) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Observability;
      6
      7         use OpenFGA\Events\{EventDispatcherInterface, EventInterface, HttpRequestSentEvent, HttpResponseReceivedEvent, OperationCompletedEvent, OperationStartedEvent};
      8         use Override;
      9         use Throwable;
     10
     11         /**
     12          * Event dispatcher that hands a client's own events to its telemetry listener.
     13          *
     14          * The client dispatches every HTTP and operation event through this wrapper, so its
     15          * telemetry listener hears that client's events and no other's, without anything
     16          * being registered on the dispatcher you pass to the client. Every event then goes
     17          * on to the wrapped dispatcher, whose listeners behave exactly as they would without
     18          * the wrapper.
     19          *
     20          * @internal
     21          */
     22         final readonly class TelemetryEventDispatcher implements EventDispatcherInterface
     23         {
     24             /**
     25              * @param EventDispatcherInterface        $dispatcher The dispatcher your own listeners are registered on
     26              * @param TelemetryEventListenerInterface $listener   The client's telemetry listener
     27              */
     28             public function __construct(
     29                 private EventDispatcherInterface $dispatcher,
     30                 private TelemetryEventListenerInterface $listener,
     31             ) {
+    32   622x      }
     33
     34             /**
     35              * @inheritDoc
     36              */
     37             #[Override]
     38             public function addListener(string $eventType, callable $listener): void
     39             {
+    40     1x          $this->dispatcher->addListener($eventType, $listener);
     41             }
     42
     43             /**
     44              * Hand the event to the telemetry listener, then dispatch it to the wrapped dispatcher.
     45              *
     46              * The telemetry listener hears the event before any of your listeners can stop its
     47              * propagation, and anything it throws is dropped. What your listeners throw reaches
     48              * the caller as it would without the wrapper.
     49              *
     50              * @param EventInterface $event The event to dispatch (for example an HttpRequestSentEvent)
     51              */
     52             #[Override]
     53             public function dispatch(EventInterface $event): void
     54             {
     55                 try {
+    56   620x              $this->notifyListener($event);
+    57     2x          } catch (Throwable) {
     58                 }
     59
+    60   620x          $this->dispatcher->dispatch($event);
     61             }
     62
     63             /**
     64              * @inheritDoc
     65              */
     66             #[Override]
     67             public function getListeners(string $eventType): array
     68             {
+    69     1x          return $this->dispatcher->getListeners($eventType);
     70             }
     71
     72             /**
     73              * @inheritDoc
     74              */
     75             #[Override]
     76             public function hasListeners(string $eventType): bool
     77             {
+    78     1x          return $this->dispatcher->hasListeners($eventType);
     79             }
     80
     81             /**
     82              * @inheritDoc
     83              */
     84             #[Override]
     85             public function removeListeners(string $eventType): void
     86             {
+    87     1x          $this->dispatcher->removeListeners($eventType);
     88             }
     89
     90             /**
     91              * Hand an HTTP or operation event to the telemetry listener method for its type.
     92              *
     93              * Any other event is not one the telemetry listener handles, so it is left alone.
     94              *
     95              * @param EventInterface $event The event being dispatched
     96              *
     97              * @throws Throwable If the telemetry listener throws
     98              */
     99             private function notifyListener(EventInterface $event): void
    100             {
+   101   620x          if ($event instanceof HttpRequestSentEvent) {
+   102   483x              $this->listener->onHttpRequestSent($event);
    103
+   104   481x              return;
    105                 }
    106
+   107   618x          if ($event instanceof HttpResponseReceivedEvent) {
+   108   479x              $this->listener->onHttpResponseReceived($event);
    109
+   110   478x              return;
    111                 }
    112
+   113   617x          if ($event instanceof OperationStartedEvent) {
+   114   617x              $this->listener->onOperationStarted($event);
    115
+   116   617x              return;
    117                 }
    118
+   119   616x          if ($event instanceof OperationCompletedEvent) {
+   120   616x              $this->listener->onOperationCompleted($event);
    121                 }
    122             }
    123         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

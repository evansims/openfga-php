[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Observability](README.md) / `OperationRecorder.php`

# `src/Observability/OperationRecorder.php`

**100.0%** of lines covered: 35 of 35.

[View on GitHub](https://github.com/evansims/openfga-php/blob/8352251b8c127e6a5a3ce16f39105a971ec8e7e1/src/Observability/OperationRecorder.php) at `8352251`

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
      7         use Generator;
      8         use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface};
      9         use OpenFGA\Results\{FailureInterface, Success, SuccessInterface};
     10         use OpenFGA\Services\{TelemetryContext, TelemetryServiceInterface};
     11         use Throwable;
     12
     13         /**
     14          * Run one client call as a recorded telemetry operation.
     15          *
     16          * The recorder starts the operation before the call and ends it exactly once with the
     17          * call's outcome: a Success, a Failure, or a throw. A streamed result ends its operation
     18          * when the stream is read to its end, fails while being read, or is dropped unfinished.
     19          * The operation's span is the active span only while the call runs, so your code that
     20          * reads a stream, and the calls it makes, are not inside it. Telemetry never changes the
     21          * call's result: anything the telemetry service, its provider or an operation event
     22          * listener throws while the operation starts or ends is dropped.
     23          *
     24          * @internal Only the client calls this, to record each of its calls
     25          */
     26         final class OperationRecorder
     27         {
     28             private bool $ended = false;
     29
     30             /**
     31              * @param TelemetryServiceInterface $telemetry The telemetry service that started the operation
     32              * @param TelemetryContext          $context   The started operation's context
     33              */
     34             private function __construct(
     35                 private readonly TelemetryServiceInterface $telemetry,
     36                 private readonly TelemetryContext $context,
     37             ) {
+    38   687x      }
     39
     40             /**
     41              * End the operation as a success when it has not ended yet.
     42              *
     43              * A stream that is dropped before it is read to its end, or before it is read at all,
     44              * ends its operation here.
     45              */
     46             public function __destruct()
     47             {
+    48   687x          $this->end(null);
     49             }
     50
     51             /**
     52              * Run a call as a recorded operation and return its result unchanged.
     53              *
     54              * When the call returns or throws, the operation's span stops being the active span,
     55              * even when a stream it returned keeps the operation open.
     56              *
     57              * @param callable(): TelemetryServiceInterface           $telemetry Gives the client's telemetry service
     58              * @param TelemetryInterface|null                         $provider  The client's telemetry provider, if any
     59              * @param string                                          $operation The operation name (for example 'check')
     60              * @param StoreInterface|string                           $store     The store the call targets, or '' for none
     61              * @param AuthorizationModelInterface|string|null         $model     The model the call targets, if any
     62              * @param callable(): (FailureInterface|SuccessInterface) $call      The call to run
     63              *
     64              * @throws Throwable What the call throws, after the operation is recorded as failed
     65              *
     66              * @return FailureInterface|SuccessInterface The call's result, with a stream wrapped to end the operation
     67              */
     68             public static function record(
     69                 callable $telemetry,
     70                 ?TelemetryInterface $provider,
     71                 string $operation,
     72                 StoreInterface | string $store,
     73                 AuthorizationModelInterface | string | null $model,
     74                 callable $call,
     75             ): FailureInterface | SuccessInterface {
     76                 try {
+    77   688x              $service = $telemetry();
+    78   687x              $context = $service->startOperation($operation, $store, $model);
+    79     1x          } catch (Throwable) {
+    80     1x              return $call();
     81                 }
     82
+    83   687x          $recorder = new self($service, $context);
     84
     85                 try {
+    86   687x              $result = $call();
+    87     2x          } catch (Throwable $throwable) {
+    88     2x              $recorder->end($throwable);
     89
+    90     2x              throw $throwable;
     91                 } finally {
+    92   687x              self::deactivate($provider, $context);
     93                 }
     94
+    95   685x          if ($result instanceof FailureInterface) {
+    96   409x              $recorder->end($result->err());
     97
+    98   409x              return $result;
     99                 }
    100
    101                 /** @var mixed $value */
+   102   292x          $value = $result->val();
    103
+   104   292x          if ($value instanceof Generator) {
+   105    21x              return new Success($recorder->stream($value));
    106                 }
    107
+   108   272x          $recorder->end(null, $value);
    109
+   110   272x          return $result;
    111             }
    112
    113             /**
    114              * Stop the operation's span being the active span, leaving it open, and drop anything that throws.
    115              *
    116              * Only an OpenTelemetryProvider makes the operation span active, so any other provider
    117              * is left alone.
    118              *
    119              * @param TelemetryInterface|null $provider The client's telemetry provider, if any
    120              * @param TelemetryContext        $context  The started operation's context
    121              */
    122             private static function deactivate(?TelemetryInterface $provider, TelemetryContext $context): void
    123             {
+   124   687x          if (! $provider instanceof OpenTelemetryProvider) {
+   125   686x              return;
    126                 }
    127
    128                 try {
+   129     1x              $provider->detachOperation($context->span);
    130                 } catch (Throwable) {
    131                 }
    132             }
    133
    134             /**
    135              * Record the operation's outcome once, dropping anything telemetry throws.
    136              *
    137              * @param Throwable|null $error The error the operation failed with, or null when it succeeded
    138              * @param mixed          $value The successful result to record
    139              */
    140             private function end(?Throwable $error, mixed $value = null): void
    141             {
+   142   687x          if ($this->ended) {
+   143   681x              return;
    144                 }
    145
+   146   687x          $this->ended = true;
    147
    148                 try {
+   149   687x              if ($error instanceof Throwable) {
+   150   416x                  $this->telemetry->recordFailure($this->context, $error);
    151                     } else {
+   152   687x                  $this->telemetry->recordSuccess($this->context, $value);
    153                     }
    154                 } catch (Throwable) {
    155                 }
    156             }
    157
    158             /**
    159              * Pass a stream through, ending the operation when the stream ends or fails.
    160              *
    161              * @param Generator<mixed, mixed, mixed, mixed> $inner The stream the call returned
    162              *
    163              * @throws Throwable What reading the stream throws, after the operation is recorded as failed
    164              *
    165              * @return Generator<mixed, mixed, mixed, mixed> The same items and keys, and what the stream returns
    166              */
    167             private function stream(Generator $inner): Generator
    168             {
    169                 try {
    170                     /** @var mixed $returned */
+   171    20x              $returned = yield from $inner;
+   172     5x          } catch (Throwable $throwable) {
+   173     5x              $this->end($throwable);
    174
+   175     5x              throw $throwable;
    176                 }
    177
+   178    10x          $this->end(null);
    179
+   180    10x          return $returned;
    181             }
    182         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

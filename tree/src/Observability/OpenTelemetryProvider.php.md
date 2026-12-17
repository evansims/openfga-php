[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Observability](README.md) / `OpenTelemetryProvider.php`

# `src/Observability/OpenTelemetryProvider.php`

**100.0%** of lines covered: 267 of 267.

[View on GitHub](https://github.com/evansims/openfga-php/blob/9cac047cb430a9f5251bcf83e662b28474bd77e7/src/Observability/OpenTelemetryProvider.php) at `9cac047`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | no change | 100.0% | [#178 chore: silence PHPUnit notices, fit the unit suite in 128M, and pin coverlint v1.8.0](https://github.com/evansims/openfga-php/pull/178) |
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
      8         use OpenFGA\Client;
      9         use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface};
     10         use OpenFGA\Network\RequestRedactor;
     11         use OpenTelemetry\API\Common\Attributes\Attributes;
     12         use Override;
     13         use Psr\Http\Message\{RequestInterface, ResponseInterface};
     14         use Throwable;
     15         use WeakMap;
     16
     17         use function is_array;
     18         use function is_int;
     19         use function is_object;
     20         use function is_string;
     21
     22         /**
     23          * OpenTelemetry implementation for OpenFGA SDK observability.
     24          *
     25          * This class provides comprehensive telemetry capabilities for the OpenFGA SDK
     26          * using OpenTelemetry APIs. It creates structured traces for all operations,
     27          * records performance metrics, and tracks reliability indicators such as retry
     28          * attempts.
     29          *
     30          * The implementation follows OpenTelemetry semantic conventions for HTTP clients
     31          * and RPC operations, ensuring compatibility with standard observability tools
     32          * and platforms. All telemetry is optional and gracefully degrades when
     33          * OpenTelemetry is not configured.
     34          *
     35          * @see https://opentelemetry.io/docs/specs/semconv/http/ HTTP semantic conventions
     36          * @see https://opentelemetry.io/docs/specs/semconv/rpc/ RPC semantic conventions
     37          */
     38         final readonly class OpenTelemetryProvider implements TelemetryInterface
     39         {
     40             private const int KIND_CLIENT = 1;
     41
     42             private const int KIND_INTERNAL = 0;
     43
     44             private const string STATUS_ERROR = 'Error';
     45
     46             private const string STATUS_OK = 'Ok';
     47
     48             /**
     49              * @var object Counter for authentication events
     50              */
     51             private object $authCounter;
     52
     53             /**
     54              * @var object Histogram for authentication duration
     55              */
     56             private object $authDuration;
     57
     58             /**
     59              * @var object Counter for circuit breaker state changes
     60              */
     61             private object $circuitBreakerCounter;
     62
     63             /**
     64              * @var object Counter for HTTP requests
     65              */
     66             private object $httpRequestCounter;
     67
     68             /**
     69              * @var object Counter for OpenFGA operations
     70              */
     71             private object $operationCounter;
     72
     73             /**
     74              * @var object Histogram for OpenFGA operation duration
     75              */
     76             private object $operationDuration;
     77
     78             /**
     79              * @var object Counter for retry attempts
     80              */
     81             private object $retryCounter;
     82
     83             /**
     84              * @var object Histogram for retry delays
     85              */
     86             private object $retryDelay;
     87
     88             /**
     89              * @var WeakMap<object, object> The context scope each active operation span was activated with
     90              */
     91             private WeakMap $scopes;
     92
     93             /**
     94              * Create a new OpenTelemetry provider for OpenFGA SDK observability.
     95              *
     96              * @param object $tracer The OpenTelemetry tracer for creating spans
     97              * @param object $meter  The OpenTelemetry meter for recording metrics
     98              */
     99             public function __construct(private object $tracer, private object $meter)
    100             {
+   101    39x          $this->scopes = new WeakMap;
    102
    103                 // Initialize operation metrics
+   104    39x          $this->operationCounter = $this->createCounter(
+   105    39x              $this->meter,
+   106    39x              'openfga.operations.total',
+   107    39x              'operations',
+   108    39x              'Total number of OpenFGA API operations',
+   109    39x          );
    110
+   111    39x          $this->operationDuration = $this->createHistogram(
+   112    39x              $this->meter,
+   113    39x              'openfga.operations.duration',
+   114    39x              'seconds',
+   115    39x              'Duration of OpenFGA API operations',
+   116    39x          );
    117
    118                 // Initialize HTTP metrics
+   119    39x          $this->httpRequestCounter = $this->createCounter(
+   120    39x              $this->meter,
+   121    39x              'openfga.http.requests.total',
+   122    39x              'requests',
+   123    39x              'Total number of HTTP requests to OpenFGA API',
+   124    39x          );
    125
    126                 // Initialize retry metrics
+   127    39x          $this->retryCounter = $this->createCounter(
+   128    39x              $this->meter,
+   129    39x              'openfga.retries.total',
+   130    39x              'attempts',
+   131    39x              'Total number of retry attempts',
+   132    39x          );
    133
+   134    39x          $this->retryDelay = $this->createHistogram(
+   135    39x              $this->meter,
+   136    39x              'openfga.retries.delay',
+   137    39x              'milliseconds',
+   138    39x              'Delay before retry attempts',
+   139    39x          );
    140
    141                 // Initialize circuit breaker metrics
+   142    39x          $this->circuitBreakerCounter = $this->createCounter(
+   143    39x              $this->meter,
+   144    39x              'openfga.circuit_breaker.state_changes.total',
+   145    39x              'changes',
+   146    39x              'Total number of circuit breaker state changes',
+   147    39x          );
    148
    149                 // Initialize authentication metrics
+   150    39x          $this->authCounter = $this->createCounter(
+   151    39x              $this->meter,
+   152    39x              'openfga.auth.events.total',
+   153    39x              'events',
+   154    39x              'Total number of authentication events',
+   155    39x          );
    156
+   157    39x          $this->authDuration = $this->createHistogram(
+   158    39x              $this->meter,
+   159    39x              'openfga.auth.duration',
+   160    39x              'seconds',
+   161    39x              'Duration of authentication operations',
+   162    39x          );
    163             }
    164
    165             /**
    166              * Stop an operation span being the active span, and leave it open to be ended later.
    167              *
    168              * The client calls this when a call returns, so the span of a streamed operation, which
    169              * ends only when its stream is read to its end or dropped, is not the active span while
    170              * your code reads the stream. endOperation() still ends the span. A span that is not
    171              * active, or was never made active, is left alone.
    172              *
    173              * @internal Only the client's operation recorder calls this; it is not part of TelemetryInterface
    174              *
    175              * @param object|null $span The operation span returned by startOperation()
    176              */
    177             public function detachOperation(object | null $span): void
    178             {
+   179     2x          if (is_object($span)) {
+   180     2x              $this->detach($span);
    181                 }
    182             }
    183
    184             /**
    185              * @inheritDoc
    186              */
    187             #[Override]
    188             public function endHttpRequest(
    189                 object | null $span,
    190                 ?ResponseInterface $response = null,
    191                 ?Throwable $exception = null,
    192             ): void {
+   193     7x          if (! is_object($span)) {
+   194     1x              return;
    195                 }
    196
    197                 // Record response details
+   198     6x          if ($response instanceof ResponseInterface) {
+   199     4x              $statusCode = $response->getStatusCode();
    200
+   201     4x              if (method_exists($span, 'setAttribute')) {
+   202     4x                  $span->setAttribute('http.status_code', $statusCode);
+   203     4x                  $contentLength = $response->getHeaderLine('Content-Length');
+   204     4x                  $span->setAttribute('http.response.size', '' !== $contentLength ? (int) $contentLength : 0);
    205                     }
    206
    207                     // Set span status based on HTTP status code
+   208     4x              if (method_exists($span, 'setStatus')) {
+   209     4x                  if (400 <= $statusCode) {
+   210     1x                      $span->setStatus(self::STATUS_ERROR, 'HTTP ' . $statusCode);
    211                         } else {
+   212     3x                      $span->setStatus(self::STATUS_OK);
    213                         }
    214                     }
    215                 }
    216
    217                 // Record exception if present
+   218     6x          if ($exception instanceof Throwable) {
+   219     1x              if (method_exists($span, 'recordException')) {
+   220     1x                  $span->recordException($exception);
    221                     }
    222
+   223     1x              if (method_exists($span, 'setStatus')) {
+   224     1x                  $span->setStatus(self::STATUS_ERROR, $exception->getMessage());
    225                     }
    226                 }
    227
    228                 // Extract details for metrics
+   229     6x          $method = 'unknown';
+   230     6x          $statusCode = 0;
    231
+   232     6x          if (method_exists($span, 'getAttribute')) {
    233                     /** @var mixed $methodAttribute */
+   234     5x              $methodAttribute = $span->getAttribute('http.method');
    235
    236                     /** @var mixed $statusCodeAttribute */
+   237     5x              $statusCodeAttribute = $span->getAttribute('http.status_code');
+   238     5x              $method = is_string($methodAttribute) ? $methodAttribute : 'unknown';
+   239     5x              $statusCode = is_int($statusCodeAttribute) ? $statusCodeAttribute : 0;
    240                 }
+   241     6x          $success = ! ($exception instanceof Throwable) && (0 === $statusCode || 400 > $statusCode);
    242
    243                 /** @var mixed $metricAttributes */
+   244     6x          $metricAttributes = $this->createAttributes([
+   245     6x              'method' => $method,
+   246     6x              'status_code' => (string) $statusCode,
+   247     6x              'success' => $success ? 'true' : 'false',
+   248     6x          ]);
    249
    250                 // Record HTTP request counter
+   251     6x          $this->safeCounterAdd($this->httpRequestCounter, 1, $metricAttributes);
    252
+   253     6x          if (method_exists($span, 'end')) {
+   254     5x              $span->end();
    255                 }
    256             }
    257
    258             /**
    259              * @inheritDoc
    260              */
    261             #[Override]
    262             public function endOperation(
    263                 object | null $span,
    264                 bool $success,
    265                 ?Throwable $exception = null,
    266                 array $attributes = [],
    267             ): void {
+   268    12x          if (! is_object($span)) {
+   269     1x              return;
    270                 }
    271
    272                 try {
+   273    11x              $this->detach($span);
    274                 } finally {
+   275    11x              $this->finishOperation($span, $success, $exception, $attributes);
    276                 }
    277             }
    278
    279             /**
    280              * @inheritDoc
    281              */
    282             #[Override]
    283             public function recordAuthenticationEvent(
    284                 string $event,
    285                 bool $success,
    286                 float $duration,
    287                 array $attributes = [],
    288             ): void {
    289                 /** @var mixed $metricAttributes */
+   290     3x          $metricAttributes = $this->createAttributes(array_merge([
+   291     3x              'event' => $event,
+   292     3x              'success' => $success ? 'true' : 'false',
+   293     3x          ], $attributes));
    294
    295                 // Record authentication event counter
+   296     3x          $this->safeCounterAdd($this->authCounter, 1, $metricAttributes);
    297
    298                 // Record authentication duration
+   299     3x          $this->safeHistogramRecord($this->authDuration, $duration, $metricAttributes);
    300
    301                 // Create a span for the authentication event
+   302     3x          $span = $this->createSpan($this->tracer, 'openfga.auth.' . $event, self::KIND_INTERNAL);
    303
+   304     3x          if (method_exists($span, 'setAttributes')) {
+   305     3x              $span->setAttributes($this->addAttribute($metricAttributes, 'auth.duration', $duration));
    306                 }
    307
+   308     3x          if (method_exists($span, 'setStatus')) {
+   309     3x              $span->setStatus($success ? self::STATUS_OK : self::STATUS_ERROR);
    310                 }
    311
+   312     3x          if (method_exists($span, 'end')) {
+   313     3x              $span->end();
    314                 }
    315             }
    316
    317             /**
    318              * @inheritDoc
    319              *
    320              * The client has no circuit breaker and never calls this, so
    321              * `openfga.circuit_breaker.state_changes.total` is emitted only when your
    322              * own code calls it.
    323              */
    324             #[Override]
    325             public function recordCircuitBreakerState(
    326                 string $endpoint,
    327                 string $state,
    328                 int $failures,
    329                 float $failureRate,
    330             ): void {
    331                 /** @var mixed $attributes */
+   332     2x          $attributes = $this->createAttributes([
+   333     2x              'endpoint' => $endpoint,
+   334     2x              'state' => $state,
+   335     2x              'failures' => $failures,
+   336     2x              'failure_rate' => $failureRate,
+   337     2x          ]);
    338
    339                 // Record circuit breaker state change
+   340     2x          $this->safeCounterAdd($this->circuitBreakerCounter, 1, $attributes);
    341
    342                 // Create a span for the state change
+   343     2x          $span = $this->createSpan($this->tracer, 'openfga.circuit_breaker_state_change', self::KIND_INTERNAL);
    344
+   345     2x          if (method_exists($span, 'setAttributes')) {
+   346     2x              $span->setAttributes($attributes);
    347                 }
    348
+   349     2x          if (method_exists($span, 'addEvent')) {
+   350     2x              $span->addEvent('circuit_breaker_state_changed', $attributes);
    351                 }
    352
+   353     2x          if (method_exists($span, 'setStatus')) {
+   354     2x              $span->setStatus(self::STATUS_OK);
    355                 }
    356
+   357     2x          if (method_exists($span, 'end')) {
+   358     2x              $span->end();
    359                 }
    360             }
    361
    362             /**
    363              * @inheritDoc
    364              */
    365             #[Override]
    366             public function recordOperationMetrics(
    367                 string $operation,
    368                 float $duration,
    369                 StoreInterface | string $store,
    370                 AuthorizationModelInterface | string | null $model = null,
    371                 array $attributes = [],
    372             ): void {
+   373     4x          $storeId = $this->identifier($store);
+   374     4x          $modelId = $this->identifier($model);
    375
    376                 /** @var mixed $metricAttributes */
+   377     4x          $metricAttributes = $this->createAttributes(array_merge(['operation' => $operation], $attributes));
    378
+   379     4x          if (null !== $storeId) {
    380                     /** @var mixed $metricAttributes */
+   381     3x              $metricAttributes = $this->addAttribute($metricAttributes, 'store_id', $storeId);
    382                 }
    383
+   384     4x          if (null !== $modelId) {
    385                     /** @var mixed $metricAttributes */
+   386     2x              $metricAttributes = $this->addAttribute($metricAttributes, 'model_id', $modelId);
    387                 }
    388
    389                 // Record operation duration
+   390     4x          $this->safeHistogramRecord($this->operationDuration, $duration, $metricAttributes);
    391             }
    392
    393             /**
    394              * @inheritDoc
    395              */
    396             #[Override]
    397             public function recordRetryAttempt(
    398                 string $endpoint,
    399                 int $attempt,
    400                 int $delayMs,
    401                 string $outcome,
    402                 ?Throwable $exception = null,
    403             ): void {
    404                 /** @var mixed $attributes */
+   405     5x          $attributes = $this->createAttributes([
+   406     5x              'endpoint' => $endpoint,
+   407     5x              'attempt' => $attempt,
+   408     5x              'outcome' => $outcome,
+   409     5x          ]);
    410
    411                 // Record retry attempt counter
+   412     5x          $this->safeCounterAdd($this->retryCounter, 1, $attributes);
    413
    414                 // Record retry delay histogram
+   415     5x          $this->safeHistogramRecord($this->retryDelay, $delayMs, $attributes);
    416
    417                 // Create a span for this retry attempt
+   418     5x          $span = $this->createSpan($this->tracer, 'openfga.retry_attempt', self::KIND_INTERNAL);
    419
+   420     5x          if (method_exists($span, 'setAttributes')) {
+   421     5x              $span->setAttributes($this->addAttribute($attributes, 'retry.delay_ms', $delayMs));
    422                 }
    423
+   424     5x          if ($exception instanceof Throwable && method_exists($span, 'recordException')) {
+   425     2x              $span->recordException($exception);
    426                 }
    427
+   428     5x          if ('retry' !== $outcome && method_exists($span, 'setStatus')) {
+   429     4x              if ($exception instanceof Throwable) {
+   430     1x                  $span->setStatus(self::STATUS_ERROR, $exception->getMessage());
    431                     } else {
+   432     4x                  $span->setStatus('success' === $outcome ? self::STATUS_OK : self::STATUS_ERROR);
    433                     }
    434                 }
    435
+   436     5x          if (method_exists($span, 'end')) {
+   437     5x              $span->end();
    438                 }
    439             }
    440
    441             /**
    442              * @inheritDoc
    443              */
    444             #[Override]
    445             public function recordSpan(string $name, array $attributes = []): void
    446             {
    447                 // Create a simple span for the event
+   448     3x          $span = $this->createSpan($this->tracer, $name, self::KIND_INTERNAL);
    449
+   450     3x          if (method_exists($span, 'setAttributes')) {
+   451     3x              $span->setAttributes($this->createAttributes($attributes));
    452                 }
    453
+   454     3x          if (method_exists($span, 'setStatus')) {
+   455     3x              $span->setStatus(self::STATUS_OK);
    456                 }
    457
+   458     3x          if (method_exists($span, 'end')) {
+   459     3x              $span->end();
    460                 }
    461             }
    462
    463             /**
    464              * @inheritDoc
    465              *
    466              * @throws InvalidArgumentException If the PSR-7 implementation rejects an emptied URI part
    467              */
    468             #[Override]
    469             public function startHttpRequest(RequestInterface $request): object
    470             {
+   471     5x          $method = $request->getMethod();
+   472     5x          $uri = $request->getUri();
+   473     5x          $url = RequestRedactor::url($uri);
    474
    475                 /** @var mixed $spanAttributes */
+   476     5x          $spanAttributes = $this->createAttributes([
+   477     5x              'http.method' => $method,
+   478     5x              'http.url' => $url,
+   479     5x              'http.scheme' => $uri->getScheme(),
+   480     5x              'http.host' => $uri->getHost(),
+   481     5x              'http.target' => $uri->getPath(),
+   482     5x              'http.user_agent' => $request->getHeaderLine('User-Agent'),
+   483     5x              'openfga.sdk.name' => 'openfga-php',
+   484     5x              'openfga.sdk.version' => Client::VERSION,
+   485     5x          ]);
    486
+   487     5x          $port = $uri->getPort();
    488
+   489     5x          if (null !== $port) {
    490                     /** @var mixed $spanAttributes */
    491                     $spanAttributes = $this->addAttribute($spanAttributes, 'net.peer.port', $port);
    492                 }
    493
+   494     5x          $span = $this->createSpan($this->tracer, 'HTTP ' . $method, self::KIND_CLIENT);
    495
+   496     5x          if (method_exists($span, 'setAttributes')) {
+   497     5x              $span->setAttributes($spanAttributes);
    498                 }
    499
+   500     5x          return $span;
    501             }
    502
    503             /**
    504              * @inheritDoc
    505              */
    506             #[Override]
    507             public function startOperation(
    508                 string $operation,
    509                 StoreInterface | string $store,
    510                 AuthorizationModelInterface | string | null $model = null,
    511                 array $attributes = [],
    512             ): object {
+   513    11x          $storeId = $this->identifier($store);
+   514    11x          $modelId = $this->identifier($model);
    515
    516                 /** @var mixed $spanAttributes */
+   517    11x          $spanAttributes = $this->createAttributes(array_merge([
+   518    11x              'openfga.operation' => $operation,
+   519    11x              'openfga.sdk.name' => 'openfga-php',
+   520    11x              'openfga.sdk.version' => Client::VERSION,
+   521    11x          ], $attributes));
    522
+   523    11x          if (null !== $storeId) {
    524                     /** @var mixed $spanAttributes */
+   525    10x              $spanAttributes = $this->addAttribute($spanAttributes, 'openfga.store_id', $storeId);
    526                 }
    527
+   528    11x          if (null !== $modelId) {
    529                     /** @var mixed $spanAttributes */
+   530    10x              $spanAttributes = $this->addAttribute($spanAttributes, 'openfga.model_id', $modelId);
    531                 }
    532
+   533    11x          $span = $this->createSpan($this->tracer, 'openfga.' . $operation, self::KIND_CLIENT);
    534
+   535    11x          if (method_exists($span, 'setAttributes')) {
+   536    10x              $span->setAttributes($spanAttributes);
    537                 }
    538
+   539    11x          if (! isset($this->scopes[$span]) && method_exists($span, 'activate')) {
    540                     /** @var mixed $scope */
+   541     9x              $scope = $span->activate();
    542
+   543     9x              if (is_object($scope)) {
+   544     9x                  $this->scopes[$span] = $scope;
    545                     }
    546                 }
    547
+   548    11x          return $span;
    549             }
    550
    551             /**
    552              * Add an attribute to an existing attributes object.
    553              *
    554              * @param mixed  $attributes
    555              * @param string $key
    556              * @param mixed  $value
    557              */
    558             private function addAttribute(mixed $attributes, string $key, mixed $value): mixed
    559             {
+   560    18x          if (is_object($attributes) && method_exists($attributes, 'with')) {
    561                     return $attributes->with($key, $value);
    562                 }
    563
+   564    18x          if (is_array($attributes)) {
    565                     /** @var array<string, mixed> $arrayAttributes */
+   566    18x              $arrayAttributes = $attributes;
    567                     // Add mixed telemetry attribute value to array
+   568    18x              $this->assignMixed($arrayAttributes, $key, $value);
    569
+   570    18x              return $arrayAttributes;
    571                 }
    572
    573                 return $attributes;
    574             }
    575
    576             /**
    577              * Safely assign a mixed value to an array to satisfy Psalm.
    578              *
    579              * @param array<string, mixed> $array The target array
    580              * @param string               $key   The array key
    581              * @param mixed                $value The value to assign
    582              *
    583              * @psalm-suppress MixedAssignment
    584              */
    585             private function assignMixed(array &$array, string $key, mixed $value): void
    586             {
+   587    18x          $array[$key] = $value;
    588             }
    589
    590             /**
    591              * Create OpenTelemetry attributes from an array.
    592              *
    593              * @param array<string, mixed> $attributes
    594              */
    595             private function createAttributes(array $attributes): mixed
    596             {
+   597    27x          if (class_exists('OpenTelemetry\API\Common\Attributes\Attributes')) {
    598                     return Attributes::create($attributes);
    599                 }
    600
+   601    27x          return $attributes;
    602             }
    603
    604             /**
    605              * Safely create a counter from a meter object.
    606              *
    607              * @param object $meter
    608              * @param string $name
    609              * @param string $unit
    610              * @param string $description
    611              */
    612             private function createCounter(object $meter, string $name, string $unit, string $description): object
    613             {
+   614    39x          if (method_exists($meter, 'createCounter')) {
    615                     /** @var mixed $counter */
+   616    39x              $counter = $meter->createCounter($name, $unit, $description);
    617
+   618    39x              if (is_object($counter)) {
+   619    39x                  return $counter;
    620                     }
    621                 }
    622
    623                 // Return a no-op object that safely handles method calls
+   624     1x          return new class {
    625                     public function add(int $amount, mixed $attributes = null): void
    626                     {
+   627     1x              }
+   628     1x          };
    629             }
    630
    631             /**
    632              * Safely create a histogram from a meter object.
    633              *
    634              * @param object $meter
    635              * @param string $name
    636              * @param string $unit
    637              * @param string $description
    638              */
    639             private function createHistogram(object $meter, string $name, string $unit, string $description): object
    640             {
+   641    39x          if (method_exists($meter, 'createHistogram')) {
    642                     /** @var mixed $histogram */
+   643    39x              $histogram = $meter->createHistogram($name, $unit, $description);
    644
+   645    39x              if (is_object($histogram)) {
+   646    39x                  return $histogram;
    647                     }
    648                 }
    649
    650                 // Return a no-op object that safely handles method calls
+   651     1x          return new class {
    652                     public function record(float $amount, mixed $attributes = null): void
    653                     {
+   654     1x              }
+   655     1x          };
    656             }
    657
    658             /**
    659              * Safely create a span from a tracer object.
    660              *
    661              * @param object $tracer
    662              * @param string $name
    663              * @param int    $spanKind
    664              */
    665             private function createSpan(object $tracer, string $name, int $spanKind = self::KIND_INTERNAL): object
    666             {
+   667    22x          if (method_exists($tracer, 'spanBuilder')) {
    668                     /** @var mixed $spanBuilder */
+   669    21x              $spanBuilder = $tracer->spanBuilder($name);
    670
+   671    21x              if (is_object($spanBuilder) && method_exists($spanBuilder, 'setSpanKind')) {
    672                         /** @var mixed $spanBuilder */
+   673    19x                  $spanBuilder = $spanBuilder->setSpanKind($spanKind);
    674                     }
    675
+   676    21x              if (is_object($spanBuilder) && method_exists($spanBuilder, 'startSpan')) {
    677                         /** @var mixed $span */
+   678    21x                  $span = $spanBuilder->startSpan();
    679
+   680    21x                  if (is_object($span)) {
+   681    21x                      return $span;
    682                         }
    683                     }
    684                 }
    685
    686                 // Return a no-op span object
+   687     1x          return new class {
    688                     public function setAttribute(string $key, mixed $value): static
    689                     {
    690                         return $this;
    691                     }
    692
    693                     public function setAttributes(mixed $attributes): static
    694                     {
+   695     1x                  return $this;
    696                     }
    697
    698                     public function setStatus(string $status, string $description = ''): static
    699                     {
+   700     1x                  return $this;
    701                     }
    702
    703                     public function recordException(Throwable $exception): static
    704                     {
    705                         return $this;
    706                     }
    707
    708                     public function addEvent(string $name, mixed $attributes = null): static
    709                     {
+   710     1x                  return $this;
    711                     }
    712
    713                     public function getAttribute(string $key): mixed
    714                     {
    715                         return null;
    716                     }
    717
    718                     public function end(): void
    719                     {
+   720     1x              }
+   721     1x          };
    722             }
    723
    724             /**
    725              * Detach the context scope an operation span was activated with, if it has one.
    726              *
    727              * Runs before anything else in endOperation(), so a span that throws while it is
    728              * being ended cannot leave its scope active and adopt the spans started after it.
    729              *
    730              * @param object $span The operation span returned by startOperation()
    731              */
    732             private function detach(object $span): void
    733             {
+   734    11x          $scope = $this->scopes[$span] ?? null;
+   735    11x          unset($this->scopes[$span]);
    736
+   737    11x          if (null !== $scope && method_exists($scope, 'detach')) {
+   738     9x              $scope->detach();
    739                 }
    740             }
    741
    742             /**
    743              * End an operation span with its outcome, and count the operation.
    744              *
    745              * @param object               $span       The operation span returned by startOperation()
    746              * @param bool                 $success    Whether the operation succeeded
    747              * @param Throwable|null       $exception  What the operation failed with, if anything
    748              * @param array<string, mixed> $attributes Attributes to set on the span before it ends
    749              */
    750             private function finishOperation(object $span, bool $success, ?Throwable $exception, array $attributes): void
    751             {
+   752    11x          if (method_exists($span, 'setAttribute')) {
    753                     /** @var mixed $value */
+   754     9x              foreach ($attributes as $key => $value) {
+   755     2x                  $span->setAttribute($key, $value);
    756                     }
    757                 }
    758
+   759    10x          if ($exception instanceof Throwable) {
+   760     1x              if (method_exists($span, 'recordException')) {
+   761     1x                  $span->recordException($exception);
    762                     }
    763
+   764     1x              if (method_exists($span, 'setStatus')) {
+   765     1x                  $span->setStatus(self::STATUS_ERROR, $exception->getMessage());
    766                     }
+   767     9x          } elseif (method_exists($span, 'setStatus')) {
+   768     7x              $span->setStatus($success ? self::STATUS_OK : self::STATUS_ERROR);
    769                 }
    770
+   771    10x          $operation = 'unknown';
+   772    10x          $storeId = null;
+   773    10x          $modelId = null;
    774
+   775    10x          if (method_exists($span, 'getAttribute')) {
    776                     /** @var mixed $operationAttribute */
+   777     7x              $operationAttribute = $span->getAttribute('openfga.operation');
    778
    779                     /** @var mixed $storeIdAttribute */
+   780     7x              $storeIdAttribute = $span->getAttribute('openfga.store_id');
    781
    782                     /** @var mixed $modelIdAttribute */
+   783     7x              $modelIdAttribute = $span->getAttribute('openfga.model_id');
+   784     7x              $operation = is_string($operationAttribute) ? $operationAttribute : 'unknown';
+   785     7x              $storeId = is_string($storeIdAttribute) && '' !== $storeIdAttribute ? $storeIdAttribute : null;
+   786     7x              $modelId = is_string($modelIdAttribute) && '' !== $modelIdAttribute ? $modelIdAttribute : null;
    787                 }
    788
    789                 /** @var mixed $metricAttributes */
+   790    10x          $metricAttributes = $this->createAttributes([
+   791    10x              'operation' => $operation,
+   792    10x              'success' => $success ? 'true' : 'false',
+   793    10x          ]);
    794
+   795    10x          if (null !== $storeId) {
    796                     /** @var mixed $metricAttributes */
+   797     6x              $metricAttributes = $this->addAttribute($metricAttributes, 'store_id', $storeId);
    798                 }
    799
+   800    10x          if (null !== $modelId) {
    801                     /** @var mixed $metricAttributes */
+   802     5x              $metricAttributes = $this->addAttribute($metricAttributes, 'model_id', $modelId);
    803                 }
    804
+   805    10x          $this->safeCounterAdd($this->operationCounter, 1, $metricAttributes);
    806
+   807    10x          if (method_exists($span, 'end')) {
+   808     9x              $span->end();
    809                 }
    810             }
    811
    812             /**
    813              * Resolve a store or model to its ID, treating an empty ID as absent.
    814              *
    815              * @param  AuthorizationModelInterface|StoreInterface|string|null $subject The store or model, or its ID
    816              * @return non-empty-string|null                                  The ID, or null when there is none
    817              */
    818             private function identifier(AuthorizationModelInterface | StoreInterface | string | null $subject): ?string
    819             {
+   820    13x          $id = $subject instanceof AuthorizationModelInterface || $subject instanceof StoreInterface
+   821     2x              ? $subject->getId()
+   822    12x              : $subject;
    823
+   824    13x          return null === $id || '' === $id ? null : $id;
    825             }
    826
    827             /**
    828              * Safely call add on a counter object.
    829              *
    830              * @param object     $counter
    831              * @param int        $amount
    832              * @param mixed|null $attributes
    833              */
    834             private function safeCounterAdd(object $counter, int $amount, mixed $attributes = null): void
    835             {
+   836    21x          if (method_exists($counter, 'add')) {
+   837    21x              $counter->add($amount, $attributes);
    838                 }
    839             }
    840
    841             /**
    842              * Safely call record on a histogram object.
    843              *
    844              * @param object     $histogram
    845              * @param float      $amount
    846              * @param mixed|null $attributes
    847              */
    848             private function safeHistogramRecord(object $histogram, float $amount, mixed $attributes = null): void
    849             {
+   850     9x          if (method_exists($histogram, 'record')) {
+   851     9x              $histogram->record($amount, $attributes);
    852                 }
    853             }
    854         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Observability](README.md) / `OpenTelemetryProvider.php`

# `src/Observability/OpenTelemetryProvider.php`

**100.0%** of lines covered: 238 of 238.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Observability/OpenTelemetryProvider.php) at `47f6198`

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
      8         use OpenFGA\Client;
      9         use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface};
     10         use OpenFGA\Network\RequestRedactor;
     11         use OpenTelemetry\API\Common\Attributes\Attributes;
     12         use Override;
     13         use Psr\Http\Message\{RequestInterface, ResponseInterface};
     14         use Throwable;
     15
     16         use function is_array;
     17         use function is_int;
     18         use function is_object;
     19         use function is_string;
     20
     21         /**
     22          * OpenTelemetry implementation for OpenFGA SDK observability.
     23          *
     24          * This class provides comprehensive telemetry capabilities for the OpenFGA SDK
     25          * using OpenTelemetry APIs. It creates structured traces for all operations,
     26          * records performance metrics, and tracks reliability indicators such as retry
     27          * attempts and circuit breaker state changes.
     28          *
     29          * The implementation follows OpenTelemetry semantic conventions for HTTP clients
     30          * and RPC operations, ensuring compatibility with standard observability tools
     31          * and platforms. All telemetry is optional and gracefully degrades when
     32          * OpenTelemetry is not configured.
     33          *
     34          * @see https://opentelemetry.io/docs/specs/semconv/http/ HTTP semantic conventions
     35          * @see https://opentelemetry.io/docs/specs/semconv/rpc/ RPC semantic conventions
     36          */
     37         final readonly class OpenTelemetryProvider implements TelemetryInterface
     38         {
     39             /**
     40              * @var object Counter for authentication events
     41              */
     42             private object $authCounter;
     43
     44             /**
     45              * @var object Histogram for authentication duration
     46              */
     47             private object $authDuration;
     48
     49             /**
     50              * @var object Counter for circuit breaker state changes
     51              */
     52             private object $circuitBreakerCounter;
     53
     54             /**
     55              * @var object Counter for HTTP requests
     56              */
     57             private object $httpRequestCounter;
     58
     59             /**
     60              * @var object Counter for OpenFGA operations
     61              */
     62             private object $operationCounter;
     63
     64             /**
     65              * @var object Histogram for OpenFGA operation duration
     66              */
     67             private object $operationDuration;
     68
     69             /**
     70              * @var object Counter for retry attempts
     71              */
     72             private object $retryCounter;
     73
     74             /**
     75              * @var object Histogram for retry delays
     76              */
     77             private object $retryDelay;
     78
     79             /**
     80              * Create a new OpenTelemetry provider for OpenFGA SDK observability.
     81              *
     82              * @param object $tracer The OpenTelemetry tracer for creating spans
     83              * @param object $meter  The OpenTelemetry meter for recording metrics
     84              */
     85             public function __construct(private object $tracer, private object $meter)
     86             {
     87                 // Initialize operation metrics
+    88    25x          $this->operationCounter = $this->createCounter(
+    89    25x              $this->meter,
+    90    25x              'openfga.operations.total',
+    91    25x              'operations',
+    92    25x              'Total number of OpenFGA API operations',
+    93    25x          );
     94
+    95    25x          $this->operationDuration = $this->createHistogram(
+    96    25x              $this->meter,
+    97    25x              'openfga.operations.duration',
+    98    25x              'seconds',
+    99    25x              'Duration of OpenFGA API operations',
+   100    25x          );
    101
    102                 // Initialize HTTP metrics
+   103    25x          $this->httpRequestCounter = $this->createCounter(
+   104    25x              $this->meter,
+   105    25x              'openfga.http.requests.total',
+   106    25x              'requests',
+   107    25x              'Total number of HTTP requests to OpenFGA API',
+   108    25x          );
    109
    110                 // Initialize retry metrics
+   111    25x          $this->retryCounter = $this->createCounter(
+   112    25x              $this->meter,
+   113    25x              'openfga.retries.total',
+   114    25x              'attempts',
+   115    25x              'Total number of retry attempts',
+   116    25x          );
    117
+   118    25x          $this->retryDelay = $this->createHistogram(
+   119    25x              $this->meter,
+   120    25x              'openfga.retries.delay',
+   121    25x              'milliseconds',
+   122    25x              'Delay before retry attempts',
+   123    25x          );
    124
    125                 // Initialize circuit breaker metrics
+   126    25x          $this->circuitBreakerCounter = $this->createCounter(
+   127    25x              $this->meter,
+   128    25x              'openfga.circuit_breaker.state_changes.total',
+   129    25x              'changes',
+   130    25x              'Total number of circuit breaker state changes',
+   131    25x          );
    132
    133                 // Initialize authentication metrics
+   134    25x          $this->authCounter = $this->createCounter(
+   135    25x              $this->meter,
+   136    25x              'openfga.auth.events.total',
+   137    25x              'events',
+   138    25x              'Total number of authentication events',
+   139    25x          );
    140
+   141    25x          $this->authDuration = $this->createHistogram(
+   142    25x              $this->meter,
+   143    25x              'openfga.auth.duration',
+   144    25x              'seconds',
+   145    25x              'Duration of authentication operations',
+   146    25x          );
    147             }
    148
    149             /**
    150              * @inheritDoc
    151              */
    152             #[Override]
    153             public function endHttpRequest(
    154                 object | null $span,
    155                 ?ResponseInterface $response = null,
    156                 ?Throwable $exception = null,
    157             ): void {
+   158     4x          if (! is_object($span)) {
+   159     1x              return;
    160                 }
    161
    162                 // Record response details
+   163     3x          if ($response instanceof ResponseInterface) {
+   164     1x              $statusCode = $response->getStatusCode();
    165
+   166     1x              if (method_exists($span, 'setAttribute')) {
+   167     1x                  $span->setAttribute('http.status_code', $statusCode);
+   168     1x                  $contentLength = $response->getHeaderLine('Content-Length');
+   169     1x                  $span->setAttribute('http.response.size', '' !== $contentLength ? (int) $contentLength : 0);
    170                     }
    171
    172                     // Set span status based on HTTP status code
+   173     1x              if (method_exists($span, 'setStatus')) {
+   174     1x                  if (400 <= $statusCode) {
    175                             $span->setStatus('ERROR', 'HTTP ' . $statusCode);
    176                         } else {
+   177     1x                      $span->setStatus('OK');
    178                         }
    179                     }
    180                 }
    181
    182                 // Record exception if present
+   183     3x          if ($exception instanceof Throwable) {
+   184     1x              if (method_exists($span, 'recordException')) {
+   185     1x                  $span->recordException($exception);
    186                     }
    187
+   188     1x              if (method_exists($span, 'setStatus')) {
+   189     1x                  $span->setStatus('ERROR', $exception->getMessage()); // STATUS_ERROR
    190                     }
    191                 }
    192
    193                 // Extract details for metrics
+   194     3x          $method = 'unknown';
+   195     3x          $statusCode = 0;
    196
+   197     3x          if (method_exists($span, 'getAttribute')) {
    198                     /** @var mixed $methodAttribute */
+   199     2x              $methodAttribute = $span->getAttribute('http.method');
    200
    201                     /** @var mixed $statusCodeAttribute */
+   202     2x              $statusCodeAttribute = $span->getAttribute('http.status_code');
+   203     2x              $method = is_string($methodAttribute) ? $methodAttribute : 'unknown';
+   204     2x              $statusCode = is_int($statusCodeAttribute) ? $statusCodeAttribute : 0;
    205                 }
+   206     3x          $success = ! ($exception instanceof Throwable) && (0 === $statusCode || 400 > $statusCode);
    207
    208                 /** @var mixed $metricAttributes */
+   209     3x          $metricAttributes = $this->createAttributes([
+   210     3x              'method' => $method,
+   211     3x              'status_code' => (string) $statusCode,
+   212     3x              'success' => $success ? 'true' : 'false',
+   213     3x          ]);
    214
    215                 // Record HTTP request counter
+   216     3x          $this->safeCounterAdd($this->httpRequestCounter, 1, $metricAttributes);
    217
+   218     3x          if (method_exists($span, 'end')) {
+   219     2x              $span->end();
    220                 }
    221             }
    222
    223             /**
    224              * @inheritDoc
    225              */
    226             #[Override]
    227             public function endOperation(
    228                 object | null $span,
    229                 bool $success,
    230                 ?Throwable $exception = null,
    231                 array $attributes = [],
    232             ): void {
+   233     3x          if (! is_object($span)) {
+   234     1x              return;
    235                 }
    236
    237                 // Set additional attributes
+   238     2x          if (method_exists($span, 'setAttribute')) {
    239                     /** @var mixed $value */
+   240     1x              foreach ($attributes as $key => $value) {
    241                         $span->setAttribute($key, $value);
    242                     }
    243                 }
    244
    245                 // Record exception if present
+   246     2x          if ($exception instanceof Throwable) {
    247                     if (method_exists($span, 'recordException')) {
    248                         $span->recordException($exception);
    249                     }
    250
    251                     if (method_exists($span, 'setStatus')) {
    252                         $span->setStatus('ERROR', $exception->getMessage()); // STATUS_ERROR
    253                     }
+   254     2x          } elseif (method_exists($span, 'setStatus')) {
+   255     1x              $span->setStatus($success ? 'OK' : 'ERROR');
    256                     // STATUS_OK : STATUS_ERROR
    257                 }
    258
    259                 // Extract operation details for metrics
+   260     2x          $operation = 'unknown';
+   261     2x          $storeId = 'unknown';
+   262     2x          $modelId = null;
    263
+   264     2x          if (method_exists($span, 'getAttribute')) {
    265                     /** @var mixed $operationAttribute */
+   266     1x              $operationAttribute = $span->getAttribute('openfga.operation');
    267
    268                     /** @var mixed $storeIdAttribute */
+   269     1x              $storeIdAttribute = $span->getAttribute('openfga.store_id');
+   270     1x              $operation = is_string($operationAttribute) ? $operationAttribute : 'unknown';
+   271     1x              $storeId = is_string($storeIdAttribute) ? $storeIdAttribute : 'unknown';
    272
    273                     /** @var mixed $modelId */
+   274     1x              $modelId = $span->getAttribute('openfga.model_id');
    275                 }
    276
    277                 /** @var mixed $metricAttributes */
+   278     2x          $metricAttributes = $this->createAttributes([
+   279     2x              'operation' => $operation,
+   280     2x              'store_id' => $storeId,
+   281     2x              'success' => $success ? 'true' : 'false',
+   282     2x          ]);
    283
+   284     2x          if (null !== $modelId && is_string($modelId)) {
    285                     /** @var mixed $metricAttributes */
    286                     $metricAttributes = $this->addAttribute($metricAttributes, 'model_id', $modelId);
    287                 }
    288
    289                 // Record operation counter
+   290     2x          $this->safeCounterAdd($this->operationCounter, 1, $metricAttributes);
    291
+   292     2x          if (method_exists($span, 'end')) {
+   293     1x              $span->end();
    294                 }
    295             }
    296
    297             /**
    298              * @inheritDoc
    299              */
    300             #[Override]
    301             public function recordAuthenticationEvent(
    302                 string $event,
    303                 bool $success,
    304                 float $duration,
    305                 array $attributes = [],
    306             ): void {
    307                 /** @var mixed $metricAttributes */
+   308     2x          $metricAttributes = $this->createAttributes(array_merge([
+   309     2x              'event' => $event,
+   310     2x              'success' => $success ? 'true' : 'false',
+   311     2x          ], $attributes));
    312
    313                 // Record authentication event counter
+   314     2x          $this->safeCounterAdd($this->authCounter, 1, $metricAttributes);
    315
    316                 // Record authentication duration
+   317     2x          $this->safeHistogramRecord($this->authDuration, $duration, $metricAttributes);
    318
    319                 // Create a span for the authentication event
+   320     2x          $span = $this->createSpan($this->tracer, 'openfga.auth.' . $event, 1); // KIND_INTERNAL
    321
+   322     2x          if (method_exists($span, 'setAttributes')) {
+   323     2x              $span->setAttributes($this->addAttribute($metricAttributes, 'auth.duration', $duration));
    324                 }
    325
+   326     2x          if (method_exists($span, 'setStatus')) {
+   327     2x              $span->setStatus($success ? 'OK' : 'ERROR'); // STATUS_OK : STATUS_ERROR
    328                 }
    329
+   330     2x          if (method_exists($span, 'end')) {
+   331     2x              $span->end();
    332                 }
    333             }
    334
    335             /**
    336              * @inheritDoc
    337              */
    338             #[Override]
    339             public function recordCircuitBreakerState(
    340                 string $endpoint,
    341                 string $state,
    342                 int $failures,
    343                 float $failureRate,
    344             ): void {
    345                 /** @var mixed $attributes */
+   346     2x          $attributes = $this->createAttributes([
+   347     2x              'endpoint' => $endpoint,
+   348     2x              'state' => $state,
+   349     2x              'failures' => $failures,
+   350     2x              'failure_rate' => $failureRate,
+   351     2x          ]);
    352
    353                 // Record circuit breaker state change
+   354     2x          $this->safeCounterAdd($this->circuitBreakerCounter, 1, $attributes);
    355
    356                 // Create a span for the state change
+   357     2x          $span = $this->createSpan($this->tracer, 'openfga.circuit_breaker_state_change', 1); // KIND_INTERNAL
    358
+   359     2x          if (method_exists($span, 'setAttributes')) {
+   360     2x              $span->setAttributes($attributes);
    361                 }
    362
+   363     2x          if (method_exists($span, 'addEvent')) {
+   364     2x              $span->addEvent('circuit_breaker_state_changed', $attributes);
    365                 }
    366
+   367     2x          if (method_exists($span, 'setStatus')) {
+   368     2x              $span->setStatus('OK'); // STATUS_OK
    369                 }
    370
+   371     2x          if (method_exists($span, 'end')) {
+   372     2x              $span->end();
    373                 }
    374             }
    375
    376             /**
    377              * @inheritDoc
    378              */
    379             #[Override]
    380             public function recordOperationMetrics(
    381                 string $operation,
    382                 float $duration,
    383                 StoreInterface | string $store,
    384                 AuthorizationModelInterface | string | null $model = null,
    385                 array $attributes = [],
    386             ): void {
+   387     2x          $storeId = $store instanceof StoreInterface ? $store->getId() : $store;
+   388     2x          $modelId = null;
    389
+   390     2x          if ($model instanceof AuthorizationModelInterface) {
    391                     $modelId = $model->getId();
+   392     2x          } elseif (is_string($model)) {
+   393     1x              $modelId = $model;
    394                 }
    395
    396                 /** @var mixed $metricAttributes */
+   397     2x          $metricAttributes = $this->createAttributes(array_merge([
+   398     2x              'operation' => $operation,
+   399     2x              'store_id' => $storeId,
+   400     2x          ], $attributes));
    401
+   402     2x          if (null !== $modelId) {
    403                     /** @var mixed $metricAttributes */
+   404     1x              $metricAttributes = $this->addAttribute($metricAttributes, 'model_id', $modelId);
    405                 }
    406
    407                 // Record operation duration
+   408     2x          $this->safeHistogramRecord($this->operationDuration, $duration, $metricAttributes);
    409             }
    410
    411             /**
    412              * @inheritDoc
    413              */
    414             #[Override]
    415             public function recordRetryAttempt(
    416                 string $endpoint,
    417                 int $attempt,
    418                 int $delayMs,
    419                 string $outcome,
    420                 ?Throwable $exception = null,
    421             ): void {
    422                 /** @var mixed $attributes */
+   423     2x          $attributes = $this->createAttributes([
+   424     2x              'endpoint' => $endpoint,
+   425     2x              'attempt' => $attempt,
+   426     2x              'outcome' => $outcome,
+   427     2x          ]);
    428
    429                 // Record retry attempt counter
+   430     2x          $this->safeCounterAdd($this->retryCounter, 1, $attributes);
    431
    432                 // Record retry delay histogram
+   433     2x          $this->safeHistogramRecord($this->retryDelay, $delayMs, $attributes);
    434
    435                 // Create a span for this retry attempt
+   436     2x          $span = $this->createSpan($this->tracer, 'openfga.retry_attempt', 1); // KIND_INTERNAL
    437
+   438     2x          if (method_exists($span, 'setAttributes')) {
+   439     2x              $span->setAttributes($this->addAttribute($attributes, 'retry.delay_ms', $delayMs));
    440                 }
    441
+   442     2x          if ($exception instanceof Throwable) {
    443                     if (method_exists($span, 'recordException')) {
    444                         $span->recordException($exception);
    445                     }
    446
    447                     if (method_exists($span, 'setStatus')) {
    448                         $span->setStatus('ERROR', $exception->getMessage()); // STATUS_ERROR
    449                     }
+   450     2x          } elseif (method_exists($span, 'setStatus')) {
+   451     2x              $span->setStatus('success' === $outcome ? 'OK' : 'ERROR');
    452                     // STATUS_OK : STATUS_ERROR
    453                 }
    454
+   455     2x          if (method_exists($span, 'end')) {
+   456     2x              $span->end();
    457                 }
    458             }
    459
    460             /**
    461              * @inheritDoc
    462              */
    463             #[Override]
    464             public function recordSpan(string $name, array $attributes = []): void
    465             {
    466                 // Create a simple span for the event
    467                 $span = $this->createSpan($this->tracer, $name, 1); // KIND_INTERNAL
    468
    469                 if (method_exists($span, 'setAttributes')) {
    470                     $span->setAttributes($this->createAttributes($attributes));
    471                 }
    472
    473                 if (method_exists($span, 'setStatus')) {
    474                     $span->setStatus('OK'); // STATUS_OK
    475                 }
    476
    477                 if (method_exists($span, 'end')) {
    478                     $span->end();
    479                 }
    480             }
    481
    482             /**
    483              * @inheritDoc
    484              *
    485              * @throws InvalidArgumentException If the PSR-7 implementation rejects an emptied URI part
    486              */
    487             #[Override]
    488             public function startHttpRequest(RequestInterface $request): object
    489             {
+   490     2x          $method = $request->getMethod();
+   491     2x          $uri = $request->getUri();
+   492     2x          $url = RequestRedactor::url($uri);
    493
    494                 /** @var mixed $spanAttributes */
+   495     2x          $spanAttributes = $this->createAttributes([
+   496     2x              'http.method' => $method,
+   497     2x              'http.url' => $url,
+   498     2x              'http.scheme' => $uri->getScheme(),
+   499     2x              'http.host' => $uri->getHost(),
+   500     2x              'http.target' => $uri->getPath(),
+   501     2x              'http.user_agent' => $request->getHeaderLine('User-Agent'),
+   502     2x              'openfga.sdk.name' => 'openfga-php',
+   503     2x              'openfga.sdk.version' => Client::VERSION,
+   504     2x          ]);
    505
+   506     2x          $port = $uri->getPort();
    507
+   508     2x          if (null !== $port) {
    509                     /** @var mixed $spanAttributes */
    510                     $spanAttributes = $this->addAttribute($spanAttributes, 'net.peer.port', $port);
    511                 }
    512
+   513     2x          $span = $this->createSpan($this->tracer, 'HTTP ' . $method, 3); // KIND_CLIENT
    514
+   515     2x          if (method_exists($span, 'setAttributes')) {
+   516     2x              $span->setAttributes($spanAttributes);
    517                 }
    518
+   519     2x          return $span;
    520             }
    521
    522             /**
    523              * @inheritDoc
    524              */
    525             #[Override]
    526             public function startOperation(
    527                 string $operation,
    528                 StoreInterface | string $store,
    529                 AuthorizationModelInterface | string | null $model = null,
    530                 array $attributes = [],
    531             ): object {
+   532     2x          $storeId = $store instanceof StoreInterface ? $store->getId() : $store;
+   533     2x          $modelId = null;
    534
+   535     2x          if ($model instanceof AuthorizationModelInterface) {
+   536     1x              $modelId = $model->getId();
+   537     1x          } elseif (is_string($model)) {
+   538     1x              $modelId = $model;
    539                 }
    540
    541                 /** @var mixed $spanAttributes */
+   542     2x          $spanAttributes = $this->createAttributes(array_merge([
+   543     2x              'openfga.operation' => $operation,
+   544     2x              'openfga.store_id' => $storeId,
+   545     2x              'openfga.sdk.name' => 'openfga-php',
+   546     2x              'openfga.sdk.version' => Client::VERSION,
+   547     2x          ], $attributes));
    548
+   549     2x          if (null !== $modelId) {
    550                     /** @var mixed $spanAttributes */
+   551     2x              $spanAttributes = $this->addAttribute($spanAttributes, 'openfga.model_id', $modelId);
    552                 }
    553
+   554     2x          $span = $this->createSpan($this->tracer, 'openfga.' . $operation, 3); // KIND_CLIENT
    555
+   556     2x          if (method_exists($span, 'setAttributes')) {
+   557     2x              $span->setAttributes($spanAttributes);
    558                 }
    559
+   560     2x          return $span;
    561             }
    562
    563             /**
    564              * Add an attribute to an existing attributes object.
    565              *
    566              * @param mixed  $attributes
    567              * @param string $key
    568              * @param mixed  $value
    569              */
    570             private function addAttribute(mixed $attributes, string $key, mixed $value): mixed
    571             {
+   572     6x          if (is_object($attributes) && method_exists($attributes, 'with')) {
    573                     return $attributes->with($key, $value);
    574                 }
    575
+   576     6x          if (is_array($attributes)) {
    577                     /** @var array<string, mixed> $arrayAttributes */
+   578     6x              $arrayAttributes = $attributes;
    579                     // Add mixed telemetry attribute value to array
+   580     6x              $this->assignMixed($arrayAttributes, $key, $value);
    581
+   582     6x              return $arrayAttributes;
    583                 }
    584
    585                 return $attributes;
    586             }
    587
    588             /**
    589              * Safely assign a mixed value to an array to satisfy Psalm.
    590              *
    591              * @param array<string, mixed> $array The target array
    592              * @param string               $key   The array key
    593              * @param mixed                $value The value to assign
    594              *
    595              * @psalm-suppress MixedAssignment
    596              */
    597             private function assignMixed(array &$array, string $key, mixed $value): void
    598             {
+   599     6x          $array[$key] = $value;
    600             }
    601
    602             /**
    603              * Create OpenTelemetry attributes from an array.
    604              *
    605              * @param array<string, mixed> $attributes
    606              */
    607             private function createAttributes(array $attributes): mixed
    608             {
+   609    13x          if (class_exists('OpenTelemetry\API\Common\Attributes\Attributes')) {
    610                     return Attributes::create($attributes);
    611                 }
    612
+   613    13x          return $attributes;
    614             }
    615
    616             /**
    617              * Safely create a counter from a meter object.
    618              *
    619              * @param object $meter
    620              * @param string $name
    621              * @param string $unit
    622              * @param string $description
    623              */
    624             private function createCounter(object $meter, string $name, string $unit, string $description): object
    625             {
+   626    25x          if (method_exists($meter, 'createCounter')) {
    627                     /** @var mixed $counter */
+   628    25x              $counter = $meter->createCounter($name, $unit, $description);
    629
+   630    25x              if (is_object($counter)) {
+   631    25x                  return $counter;
    632                     }
    633                 }
    634
    635                 // Return a no-op object that safely handles method calls
+   636     1x          return new class {
    637                     public function add(int $amount, mixed $attributes = null): void
    638                     {
+   639     1x              }
+   640     1x          };
    641             }
    642
    643             /**
    644              * Safely create a histogram from a meter object.
    645              *
    646              * @param object $meter
    647              * @param string $name
    648              * @param string $unit
    649              * @param string $description
    650              */
    651             private function createHistogram(object $meter, string $name, string $unit, string $description): object
    652             {
+   653    25x          if (method_exists($meter, 'createHistogram')) {
    654                     /** @var mixed $histogram */
+   655    25x              $histogram = $meter->createHistogram($name, $unit, $description);
    656
+   657    25x              if (is_object($histogram)) {
+   658    25x                  return $histogram;
    659                     }
    660                 }
    661
    662                 // Return a no-op object that safely handles method calls
+   663     1x          return new class {
    664                     public function record(float $amount, mixed $attributes = null): void
    665                     {
+   666     1x              }
+   667     1x          };
    668             }
    669
    670             /**
    671              * Safely create a span from a tracer object.
    672              *
    673              * @param object $tracer
    674              * @param string $name
    675              * @param int    $spanKind
    676              */
    677             private function createSpan(object $tracer, string $name, int $spanKind = 1): object
    678             {
+   679     8x          if (method_exists($tracer, 'spanBuilder')) {
    680                     /** @var mixed $spanBuilder */
+   681     7x              $spanBuilder = $tracer->spanBuilder($name);
    682
+   683     7x              if (is_object($spanBuilder) && method_exists($spanBuilder, 'setSpanKind')) {
    684                         /** @var mixed $spanBuilder */
+   685     7x                  $spanBuilder = $spanBuilder->setSpanKind($spanKind);
    686                     }
    687
+   688     7x              if (is_object($spanBuilder) && method_exists($spanBuilder, 'startSpan')) {
    689                         /** @var mixed $span */
+   690     7x                  $span = $spanBuilder->startSpan();
    691
+   692     7x                  if (is_object($span)) {
+   693     7x                      return $span;
    694                         }
    695                     }
    696                 }
    697
    698                 // Return a no-op span object
+   699     1x          return new class {
    700                     public function setAttribute(string $key, mixed $value): static
    701                     {
    702                         return $this;
    703                     }
    704
    705                     public function setAttributes(mixed $attributes): static
    706                     {
+   707     1x                  return $this;
    708                     }
    709
    710                     public function setStatus(string $status, string $description = ''): static
    711                     {
+   712     1x                  return $this;
    713                     }
    714
    715                     public function recordException(Throwable $exception): static
    716                     {
    717                         return $this;
    718                     }
    719
    720                     public function addEvent(string $name, mixed $attributes = null): static
    721                     {
+   722     1x                  return $this;
    723                     }
    724
    725                     public function getAttribute(string $key): mixed
    726                     {
    727                         return null;
    728                     }
    729
    730                     public function end(): void
    731                     {
+   732     1x              }
+   733     1x          };
    734             }
    735
    736             /**
    737              * Safely call add on a counter object.
    738              *
    739              * @param object     $counter
    740              * @param int        $amount
    741              * @param mixed|null $attributes
    742              */
    743             private function safeCounterAdd(object $counter, int $amount, mixed $attributes = null): void
    744             {
+   745     8x          if (method_exists($counter, 'add')) {
+   746     8x              $counter->add($amount, $attributes);
    747                 }
    748             }
    749
    750             /**
    751              * Safely call record on a histogram object.
    752              *
    753              * @param object     $histogram
    754              * @param float      $amount
    755              * @param mixed|null $attributes
    756              */
    757             private function safeHistogramRecord(object $histogram, float $amount, mixed $attributes = null): void
    758             {
+   759     4x          if (method_exists($histogram, 'record')) {
+   760     4x              $histogram->record($amount, $attributes);
    761                 }
    762             }
    763         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Events](README.md) / `HttpResponseReceivedEvent.php`

# `src/Events/HttpResponseReceivedEvent.php`

**100.0%** of lines covered: 19 of 19.

[View on GitHub](https://github.com/evansims/openfga-php/blob/c30c84f82bbd555639931078447b1c9bb1fbf7d9/src/Events/HttpResponseReceivedEvent.php) at `c30c84f`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Events;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Network\RequestRedactor;
      9         use Psr\Http\Message\{RequestInterface, ResponseInterface};
     10         use Throwable;
     11
     12         /**
     13          * Event fired when an HTTP response is received from the OpenFGA API.
     14          *
     15          * This event contains both the request and response for complete telemetry tracking.
     16          * The request shows the values of the Authorization, Proxy-Authorization and Cookie
     17          * headers as '[redacted]'.
     18          */
     19         final class HttpResponseReceivedEvent extends AbstractEvent
     20         {
     21             /**
     22              * The sent request with its credential headers redacted.
     23              */
     24             private readonly RequestInterface $request;
     25
     26             /**
     27              * Create a new HTTP response received event.
     28              *
     29              * @param RequestInterface       $request   The HTTP request that was sent; the event keeps a redacted copy
     30              * @param ResponseInterface|null $response  The HTTP response received (null if exception occurred)
     31              * @param Throwable|null         $exception The exception if the request failed
     32              * @param string                 $operation The OpenFGA operation name (for example, 'check', 'write')
     33              * @param string|null            $storeId   The store ID for the operation
     34              * @param string|null            $modelId   The model ID for the operation
     35              *
     36              * @throws InvalidArgumentException If the PSR-7 implementation rejects a redacted header
     37              */
     38             public function __construct(
     39                 RequestInterface $request,
     40                 private readonly ?ResponseInterface $response = null,
     41                 private readonly ?Throwable $exception = null,
     42                 private readonly string $operation = '',
     43                 private readonly ?string $storeId = null,
     44                 private readonly ?string $modelId = null,
     45             ) {
+    46   290x          $this->request = RequestRedactor::request($request);
     47
+    48   290x          parent::__construct([
+    49   290x              'method' => $this->request->getMethod(),
+    50   290x              'uri' => RequestRedactor::url($this->request->getUri()),
+    51   290x              'operation' => $this->operation,
+    52   290x              'store_id' => $this->storeId,
+    53   290x              'model_id' => $this->modelId,
+    54   290x              'status_code' => $this->response?->getStatusCode(),
+    55   290x              'response_size' => $this->response?->getBody()->getSize(),
+    56   290x              'success' => ! $this->exception instanceof Throwable,
+    57   290x              'error_message' => $this->exception?->getMessage(),
+    58   290x          ]);
     59             }
     60
     61             /**
     62              * Get the exception if the request failed.
     63              *
     64              * @return Throwable|null The exception or null if the request succeeded
     65              */
     66             public function getException(): ?Throwable
     67             {
+    68   286x          return $this->exception;
     69             }
     70
     71             /**
     72              * Get the model ID for the operation.
     73              *
     74              * @return string|null The model ID or null if not applicable
     75              */
     76             public function getModelId(): ?string
     77             {
+    78   285x          return $this->modelId;
     79             }
     80
     81             /**
     82              * Get the OpenFGA operation name.
     83              *
     84              * @return string The operation name (for example, 'check', 'write', 'read')
     85              */
     86             public function getOperation(): string
     87             {
+    88   285x          return $this->operation;
     89             }
     90
     91             /**
     92              * Get the HTTP request that was sent.
     93              *
     94              * @return RequestInterface The PSR-7 request, with '[redacted]' in place of credential header values
     95              */
     96             public function getRequest(): RequestInterface
     97             {
+    98     5x          return $this->request;
     99             }
    100
    101             /**
    102              * Get the HTTP response received.
    103              *
    104              * @return ResponseInterface|null The PSR-7 response object or null if an exception occurred
    105              */
    106             public function getResponse(): ?ResponseInterface
    107             {
+   108   286x          return $this->response;
    109             }
    110
    111             /**
    112              * Get the store ID for the operation.
    113              *
    114              * @return string|null The store ID or null if not applicable
    115              */
    116             public function getStoreId(): ?string
    117             {
+   118   285x          return $this->storeId;
    119             }
    120
    121             /**
    122              * Check if the HTTP request was successful.
    123              *
    124              * @return bool True if no exception occurred, false otherwise
    125              */
    126             public function isSuccessful(): bool
    127             {
+   128     2x          return ! $this->exception instanceof Throwable;
    129             }
    130         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

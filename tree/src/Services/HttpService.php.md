[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `HttpService.php`

# `src/Services/HttpService.php`

**100.0%** of lines covered: 111 of 111.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Services/HttpService.php) at `47f6198`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Services;
      6
      7         use InvalidArgumentException;
      8         use JsonException;
      9         use OpenFGA\Events\{EventDispatcherInterface, HttpRequestSentEvent, HttpResponseReceivedEvent};
     10         use OpenFGA\Exceptions\{ClientThrowable, NetworkError, NetworkException};
     11         use OpenFGA\Messages;
     12         use OpenFGA\Network\{ErrorText, RequestManager, RequestManagerInterface, RequestRedactor};
     13         use OpenFGA\Requests\{RequestInterface, StreamedListObjectsRequestInterface};
     14         use OpenFGA\Translation\Translator;
     15         use Override;
     16         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     17         use ReflectionException;
     18         use RuntimeException;
     19         use Throwable;
     20
     21         use function min;
     22         use function preg_match;
     23         use function strcmp;
     24         use function strlen;
     25
     26         /**
     27          * Default implementation of HttpServiceInterface.
     28          *
     29          * This implementation delegates to RequestManager for actual HTTP operations,
     30          * providing a clean abstraction layer between the Client and network concerns.
     31          * It emits events for telemetry and observability without direct coupling.
     32          */
     33         final class HttpService implements HttpServiceInterface
     34         {
     35             /**
     36              * The last HTTP request sent, with its credential headers redacted.
     37              */
     38             private ?HttpRequestInterface $lastRequest = null;
     39
     40             /**
     41              * The response to the last request sent, or null when that request got no response.
     42              */
     43             private ?HttpResponseInterface $lastResponse = null;
     44
     45             /**
     46              * Create a new HttpService instance.
     47              *
     48              * @param RequestManagerInterface       $requestManager   The request manager for handling HTTP operations
     49              * @param EventDispatcherInterface|null $eventDispatcher  Optional event dispatcher for telemetry events
     50              * @param positive-int                  $maxResponseBytes Largest body to read, in bytes (for example 1048576);
     51              *                                                        a streamed list of objects answered with 200 is exempt
     52              */
     53             public function __construct(
     54                 private readonly RequestManagerInterface $requestManager,
     55                 private readonly ?EventDispatcherInterface $eventDispatcher = null,
     56                 private readonly int $maxResponseBytes = 16_777_216,
     57             ) {
+    58   394x      }
     59
     60             /**
     61              * @inheritDoc
     62              */
     63             #[Override]
     64             public function getLastRequest(): ?HttpRequestInterface
     65             {
+    66   195x          return $this->lastRequest;
     67             }
     68
     69             /**
     70              * @inheritDoc
     71              */
     72             #[Override]
     73             public function getLastResponse(): ?HttpResponseInterface
     74             {
+    75    47x          return $this->lastResponse;
     76             }
     77
     78             /**
     79              * @inheritDoc
     80              *
     81              * @throws ClientThrowable          If request processing fails
     82              * @throws InvalidArgumentException If request parameters are invalid
     83              * @throws JsonException            If request serialization fails
     84              * @throws Throwable                If an unexpected error occurs
     85              */
     86             #[Override]
     87             public function send(RequestInterface $request): HttpResponseInterface
     88             {
     89                 // Convert OpenFGA request to HTTP request
+    90   358x          $httpRequest = $this->requestManager->request($request);
+    91   298x          $safeRequest = RequestRedactor::request($httpRequest);
+    92   298x          $this->lastRequest = $safeRequest;
+    93   298x          $this->lastResponse = null;
     94
     95                 // Extract operation context from HTTP request
+    96   298x          $operation = $this->extractOperation($safeRequest);
+    97   298x          $storeId = $this->extractStoreId($safeRequest);
+    98   298x          $modelId = $this->extractModelId($safeRequest);
     99
    100                 // Emit request sent event
+   101   298x          if ($this->eventDispatcher instanceof EventDispatcherInterface) {
+   102   256x              $this->eventDispatcher->dispatch(new HttpRequestSentEvent(
+   103   256x                  request: $safeRequest,
+   104   256x                  operation: $operation,
+   105   256x                  storeId: $storeId,
+   106   256x                  modelId: $modelId,
+   107   256x              ));
    108                 }
    109
    110                 try {
    111                     // Send the request and get response
+   112   298x              $httpResponse = $this->requestManager->send($httpRequest);
+   113   209x              $this->lastResponse = $httpResponse;
    114
+   115   209x              if (! $request instanceof StreamedListObjectsRequestInterface || 200 !== $httpResponse->getStatusCode()) {
+   116   207x                  $httpResponse = $this->limitedResponse($httpResponse, $safeRequest);
+   117   187x                  $this->lastResponse = $httpResponse;
    118                     }
    119
    120                     // Emit successful response event
+   121   189x              if ($this->eventDispatcher instanceof EventDispatcherInterface) {
+   122   151x                  $this->eventDispatcher->dispatch(new HttpResponseReceivedEvent(
+   123   151x                      request: $safeRequest,
+   124   151x                      response: $httpResponse,
+   125   151x                      operation: $operation,
+   126   151x                      storeId: $storeId,
+   127   151x                      modelId: $modelId,
+   128   151x                  ));
    129                     }
    130
+   131   189x              return $httpResponse;
+   132   112x          } catch (Throwable $throwable) {
    133                     // Capture the response from NetworkException if available
+   134   112x              if ($throwable instanceof NetworkException && $throwable->response() instanceof HttpResponseInterface) {
+   135    21x                  $this->lastResponse = $throwable->response();
    136                     }
    137
    138                     // Emit failed response event
+   139   112x              if ($this->eventDispatcher instanceof EventDispatcherInterface) {
+   140   107x                  $this->eventDispatcher->dispatch(new HttpResponseReceivedEvent(
+   141   107x                      request: $safeRequest,
+   142   107x                      response: $this->lastResponse,
+   143   107x                      exception: $throwable,
+   144   107x                      operation: $operation,
+   145   107x                      storeId: $storeId,
+   146   107x                      modelId: $modelId,
+   147   107x                  ));
    148                     }
    149
+   150   112x              throw $throwable;
    151                 }
    152             }
    153
    154             /**
    155              * Tell whether a Content-Length header declares a body larger than the limit.
    156              *
    157              * Only a value made of digits counts; anything else, including an empty header,
    158              * declares nothing. The comparison is done on the digits, so a value too large
    159              * for an integer still counts as over the limit.
    160              *
    161              * @param string $contentLength The Content-Length header line (for example '2048')
    162              */
    163             private function declaresMoreThanLimit(string $contentLength): bool
    164             {
+   165   207x          if (1 !== preg_match('/\A[0-9]+\z/', $contentLength)) {
+   166   197x              return false;
    167                 }
    168
+   169    10x          $declared = ltrim($contentLength, '0');
+   170    10x          $limit = (string) $this->maxResponseBytes;
    171
+   172    10x          if (strlen($declared) !== strlen($limit)) {
+   173     3x              return strlen($declared) > strlen($limit);
    174                 }
    175
+   176     7x          return 0 < strcmp($declared, $limit);
    177             }
    178
    179             /**
    180              * Extract model ID from request URL.
    181              *
    182              * @param HttpRequestInterface $request
    183              */
    184             private function extractModelId(HttpRequestInterface $request): ?string
    185             {
+   186   298x          $path = (string) $request->getUri();
    187
    188                 // Extract model ID from URL pattern .../authorization-models/{model_id}/...
+   189   298x          $result = preg_match('/\/authorization-models\/([^\/]+)/', $path, $matches);
    190
+   191   298x          if (1 === $result && isset($matches[1])) {
+   192     6x              return rawurldecode($matches[1]);
    193                 }
    194
+   195   294x          return null;
    196             }
    197
    198             /**
    199              * Extract operation name from request URL.
    200              *
    201              * @param HttpRequestInterface $request
    202              */
    203             private function extractOperation(HttpRequestInterface $request): string
    204             {
+   205   298x          $path = (string) $request->getUri();
    206
    207                 // Extract operation from URL path
+   208   298x          if (str_contains($path, '/check')) {
+   209     6x              return 'check';
    210                 }
    211
+   212   292x          if (str_contains($path, '/batch-check')) {
+   213    10x              return 'batchCheck';
    214                 }
    215
+   216   285x          if (str_contains($path, '/expand')) {
+   217     3x              return 'expand';
    218                 }
    219
+   220   282x          if (str_contains($path, '/list-objects')) {
+   221     3x              return 'listObjects';
    222                 }
    223
+   224   279x          if (str_contains($path, '/list-users')) {
+   225     4x              return 'listUsers';
    226                 }
    227
+   228   275x          if (str_contains($path, '/read')) {
+   229    21x              return 'readTuples';
    230                 }
    231
+   232   255x          if (str_contains($path, '/write')) {
+   233    81x              return 'writeTuples';
    234                 }
    235
+   236   174x          if (str_contains($path, '/stores')) {
+   237   168x              if (str_contains($path, '/authorization-models')) {
+   238    22x                  return str_contains($path, '/assertions') ? 'assertions' : 'authorizationModels';
    239                     }
    240
+   241   149x              return 'stores';
    242                 }
    243
+   244     6x          return 'unknown';
    245             }
    246
    247             /**
    248              * Extract store ID from request URL.
    249              *
    250              * @param HttpRequestInterface $request
    251              */
    252             private function extractStoreId(HttpRequestInterface $request): ?string
    253             {
+   254   298x          $path = (string) $request->getUri();
    255
    256                 // Extract store ID from URL pattern /stores/{store_id}/...
+   257   298x          $result = preg_match('/\/stores\/([^\/]+)/', $path, $matches);
    258
+   259   298x          if (1 === $result && isset($matches[1])) {
+   260   180x              return rawurldecode($matches[1]);
    261                 }
    262
+   263   118x          return null;
    264             }
    265
    266             /**
    267              * Check a response body against the limit before anything parses it.
    268              *
    269              * A Content-Length over the limit fails the call without reading the body. Otherwise
    270              * at most one byte more than the limit is read, so a missing or false Content-Length
    271              * cannot lift the limit. The response passed on reads the same bytes from the start:
    272              * its own body rewound when the body is seekable and was read to its end, or else a new
    273              * stream of what was read, so a read that comes back empty before the end cannot hand
    274              * the parser more than was counted.
    275              *
    276              * When the body throws while it is rewound or read, the call fails with a Request
    277              * failure that carries this response, the stream exception's class name and its
    278              * message cut to 8 KiB, and not the stream exception itself.
    279              *
    280              * @param HttpResponseInterface $response The response as the HTTP client returned it
    281              * @param HttpRequestInterface  $request  The request with its credentials redacted, for the exception
    282              *
    283              * @throws ClientThrowable          If no PSR-17 stream factory is available for a body that cannot be rewound
    284              * @throws InvalidArgumentException If message translation parameters are invalid
    285              * @throws NetworkException         If the body is larger than the limit, or fails while it is rewound or read
    286              * @throws ReflectionException      If exception location capture fails
    287              *
    288              * @return HttpResponseInterface A response whose body reads from its first byte
    289              */
    290             private function limitedResponse(
    291                 HttpResponseInterface $response,
    292                 HttpRequestInterface $request,
    293             ): HttpResponseInterface {
+   294   207x          if ($this->declaresMoreThanLimit($response->getHeaderLine('Content-Length'))) {
+   295     5x              throw $this->responseTooLarge($request, $response);
    296                 }
    297
    298                 try {
+   299   202x              [$content, $rewound] = $this->readBody($response);
+   300     4x          } catch (Throwable $throwable) {
+   301     4x              throw $this->unreadableBody($request, $response, $throwable::class, $throwable->getMessage());
    302                 }
    303
+   304   199x          if (strlen($content) > $this->maxResponseBytes) {
+   305    12x              throw $this->responseTooLarge($request, $response);
    306                 }
    307
+   308   187x          if ($rewound) {
+   309   185x              return $response;
    310                 }
    311
+   312     2x          return $response->withBody($this->requestManager->getHttpStreamFactory()->createStream($content));
    313             }
    314
    315             /**
    316              * Read a body from its start up to one byte more than the limit.
    317              *
    318              * A seekable body is rewound first. When what was read fits the limit and the body is
    319              * seekable and at its end, it is rewound again, so the response can be passed on as it is.
    320              *
    321              * @param HttpResponseInterface $response The response whose body is read
    322              *
    323              * @throws RuntimeException If the body cannot be read or rewound
    324              *
    325              * @return array{string, bool} What was read, and whether the body was rewound after it
    326              */
    327             private function readBody(HttpResponseInterface $response): array
    328             {
+   329   202x          $body = $response->getBody();
    330
+   331   202x          if ($body->isSeekable()) {
+   332   200x              $body->rewind();
    333                 }
    334
+   335   201x          $content = '';
    336
+   337   201x          while (! $body->eof() && strlen($content) <= $this->maxResponseBytes) {
+   338   184x              $chunk = $body->read(min(8192, $this->maxResponseBytes + 1 - strlen($content)));
    339
+   340   183x              if ('' === $chunk) {
+   341    11x                  break;
    342                     }
    343
+   344   174x              $content .= $chunk;
    345                 }
    346
+   347   199x          if (strlen($content) <= $this->maxResponseBytes && $body->isSeekable() && $body->eof()) {
+   348   185x              $body->rewind();
    349
+   350   185x              return [$content, true];
    351                 }
    352
+   353    14x          return [$content, false];
    354             }
    355
    356             /**
    357              * Build the failure for a response body larger than the limit.
    358              *
    359              * @param HttpRequestInterface  $request  The request with its credentials redacted
    360              * @param HttpResponseInterface $response The response whose body is too large
    361              *
    362              * @throws InvalidArgumentException If message translation parameters are invalid
    363              * @throws ReflectionException      If exception location capture fails
    364              *
    365              * @return NetworkException An Unexpected failure whose context message names the limit
    366              */
    367             private function responseTooLarge(HttpRequestInterface $request, HttpResponseInterface $response): NetworkException
    368             {
+   369    17x          return NetworkError::Unexpected->exception(request: $request, response: $response, context: [
+   370    17x              'message' => Translator::trans(Messages::NETWORK_RESPONSE_TOO_LARGE, ['limit' => $this->maxResponseBytes]),
+   371    17x          ]);
    372             }
    373
    374             /**
    375              * Build the failure for a response body that threw while it was rewound or read.
    376              *
    377              * @param HttpRequestInterface  $request  The request with its credentials redacted
    378              * @param HttpResponseInterface $response The response whose body failed
    379              * @param string                $class    The class of what the body threw (for example 'RuntimeException')
    380              * @param string                $message  The message of what the body threw (for example 'Connection reset')
    381              *
    382              * @throws InvalidArgumentException If message translation parameters are invalid
    383              * @throws ReflectionException      If exception location capture fails
    384              *
    385              * @return NetworkException A Request failure whose context holds `message` and `exception`
    386              */
    387             private function unreadableBody(
    388                 HttpRequestInterface $request,
    389                 HttpResponseInterface $response,
    390                 string $class,
    391                 string $message,
    392             ): NetworkException {
+   393     4x          return NetworkError::Request->exception(request: $request, response: $response, context: [
+   394     4x              'message' => ErrorText::cut($message),
+   395     4x              'exception' => $class,
+   396     4x          ]);
    397             }
    398         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

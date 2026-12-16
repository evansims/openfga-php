[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `HttpService.php`

# `src/Services/HttpService.php`

**100.0%** of lines covered: 139 of 139.

[View on GitHub](https://github.com/evansims/openfga-php/blob/c30c84f82bbd555639931078447b1c9bb1fbf7d9/src/Services/HttpService.php) at `c30c84f`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-16 | no change | 100.0% | [#161 feat: write chunks concurrently through an HTTPlug async client](https://github.com/evansims/openfga-php/pull/161) |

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
      9         use LogicException;
     10         use OpenFGA\Events\{EventDispatcherInterface, HttpRequestSentEvent, HttpResponseReceivedEvent};
     11         use OpenFGA\Exceptions\{ClientThrowable, NetworkError, NetworkException};
     12         use OpenFGA\Messages;
     13         use OpenFGA\Network\{ErrorText, RequestManager, RequestManagerInterface, RequestRedactor};
     14         use OpenFGA\Requests\{RequestInterface, StreamedListObjectsRequestInterface};
     15         use OpenFGA\Translation\Translator;
     16         use Override;
     17         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     18         use ReflectionException;
     19         use RuntimeException;
     20         use Throwable;
     21
     22         use function array_map;
     23         use function min;
     24         use function preg_match;
     25         use function strcmp;
     26         use function strlen;
     27
     28         /**
     29          * Default implementation of HttpServiceInterface.
     30          *
     31          * This implementation delegates to RequestManager for actual HTTP operations,
     32          * providing a clean abstraction layer between the Client and network concerns.
     33          * It emits events for telemetry and observability without direct coupling.
     34          */
     35         final class HttpService implements HttpServiceInterface
     36         {
     37             /**
     38              * The last HTTP request sent, with its credential headers redacted.
     39              */
     40             private ?HttpRequestInterface $lastRequest = null;
     41
     42             /**
     43              * The response to the last request sent, or null when that request got no response.
     44              */
     45             private ?HttpResponseInterface $lastResponse = null;
     46
     47             /**
     48              * Create a new HttpService instance.
     49              *
     50              * @param RequestManagerInterface       $requestManager   The request manager for handling HTTP operations
     51              * @param EventDispatcherInterface|null $eventDispatcher  Optional event dispatcher for telemetry events
     52              * @param positive-int                  $maxResponseBytes Largest body to read, in bytes (for example 1048576);
     53              *                                                        a streamed list of objects answered with 200 is exempt
     54              */
     55             public function __construct(
     56                 private readonly RequestManagerInterface $requestManager,
     57                 private readonly ?EventDispatcherInterface $eventDispatcher = null,
     58                 private readonly int $maxResponseBytes = 16_777_216,
     59             ) {
+    60   451x      }
     61
     62             /**
     63              * @inheritDoc
     64              */
     65             #[Override]
     66             public function getLastRequest(): ?HttpRequestInterface
     67             {
+    68   232x          return $this->lastRequest;
     69             }
     70
     71             /**
     72              * @inheritDoc
     73              */
     74             #[Override]
     75             public function getLastResponse(): ?HttpResponseInterface
     76             {
+    77    52x          return $this->lastResponse;
     78             }
     79
     80             /**
     81              * @inheritDoc
     82              *
     83              * @throws ClientThrowable          If request processing fails
     84              * @throws InvalidArgumentException If request parameters are invalid
     85              * @throws JsonException            If request serialization fails
     86              * @throws Throwable                If an unexpected error occurs
     87              */
     88             #[Override]
     89             public function send(RequestInterface $request): HttpResponseInterface
     90             {
+    91   392x          $httpRequest = $this->requestManager->request($request);
+    92   332x          $safeRequest = RequestRedactor::request($httpRequest);
+    93   332x          $this->requestSent($safeRequest);
     94
     95                 try {
+    96   332x              $outcome = $this->requestManager->send($httpRequest);
+    97    93x          } catch (Throwable $throwable) {
+    98    93x              $outcome = $throwable;
     99                 }
    100
+   101   332x          $outcome = $this->responseReceived($request, $safeRequest, $outcome);
    102
+   103   332x          if ($outcome instanceof Throwable) {
+   104   114x              throw $outcome;
    105                 }
    106
+   107   221x          return $outcome;
    108             }
    109
    110             /**
    111              * Send a group of requests at once, such as the chunks of a non-transactional write.
    112              *
    113              * Every request is built first, in order, so its Authorization header is fetched or
    114              * refreshed before anything in the group goes out; a throw while building propagates
    115              * and sends nothing. A request sent event fires for each, then all are sent through
    116              * the request manager concurrently, each exactly once and never retried. Each result is
    117              * then handled as send() handles one: its body is held to the response size limit and
    118              * a response received event fires, with the failure for a request that failed. A
    119              * failure belongs to its own request only and is returned, not thrown. Afterwards
    120              * getLastRequest() and getLastResponse() describe the last request in the list.
    121              * Check sendsConcurrently() first.
    122              *
    123              * @internal Only the tuple repository calls this, to send the chunks of a write concurrently
    124              *
    125              * @param list<RequestInterface> $requests The requests to send, in chunk order
    126              *
    127              * @throws ClientThrowable          If a request cannot be built, for example when authentication fails
    128              * @throws InvalidArgumentException If message translation parameters are invalid
    129              * @throws JsonException            If a request body cannot be serialized
    130              * @throws LogicException           If the request manager cannot send concurrently; check sendsConcurrently()
    131              * @throws ReflectionException      If exception location capture fails
    132              * @throws Throwable                If authentication fails unexpectedly while a request is built
    133              *
    134              * @return list<array{HttpRequestInterface, HttpResponseInterface|Throwable}> Each request with its credentials
    135              *                                                                            redacted, paired with its response
    136              *                                                                            or its failure, in request order
    137              */
    138             public function sendAll(array $requests): array
    139             {
+   140    23x          $manager = $this->requestManager;
    141
+   142    23x          if (! $manager instanceof RequestManager || ! $this->sendsConcurrently()) {
+   143     2x              throw new LogicException('sendAll() needs a request manager that sends concurrently.');
    144                 }
    145
+   146    21x          $httpRequests = [];
    147
+   148    21x          foreach ($requests as $request) {
+   149    20x              $httpRequests[] = $manager->request($request);
    150                 }
    151
+   152    20x          $safeRequests = array_map(RequestRedactor::request(...), $httpRequests);
    153
+   154    20x          foreach ($safeRequests as $safeRequest) {
+   155    19x              $this->requestSent($safeRequest);
    156                 }
    157
+   158    20x          $results = [];
    159
+   160    20x          foreach ($manager->sendAll($httpRequests) as $index => $outcome) {
+   161    19x              $results[] = [
+   162    19x                  $safeRequests[$index],
+   163    19x                  $this->responseReceived($requests[$index], $safeRequests[$index], $outcome),
+   164    19x              ];
    165                 }
    166
+   167    20x          return $results;
    168             }
    169
    170             /**
    171              * Tell whether sendAll() can send requests concurrently.
    172              *
    173              * True when the request manager is the SDK's own and its HTTP client implements
    174              * HTTPlug's HttpAsyncClient. A request manager you supply never sends concurrently,
    175              * and neither does one whose HTTP client cannot be discovered.
    176              *
    177              * @internal Only the tuple repository calls this, to choose between send() and sendAll()
    178              *
    179              * @throws InvalidArgumentException If message translation parameters are invalid
    180              * @throws LogicException           If the request manager holds an HTTP client or wrapper of the wrong type
    181              * @throws ReflectionException      If exception location capture fails
    182              *
    183              * @return bool True when sendAll() may be called
    184              */
    185             public function sendsConcurrently(): bool
    186             {
+   187    27x          if (! $this->requestManager instanceof RequestManager) {
+   188     1x              return false;
    189                 }
    190
    191                 try {
+   192    26x              return $this->requestManager->sendsConcurrently();
+   193     1x          } catch (ClientThrowable) {
+   194     1x              return false;
    195                 }
    196             }
    197
    198             /**
    199              * Accept a response: hold its body to the limit, record it and fire the response received event.
    200              *
    201              * A streamed list of objects answered with 200 is exempt from the limit.
    202              *
    203              * @param RequestInterface      $request     The SDK request the response answers
    204              * @param HttpRequestInterface  $safeRequest The request with its credentials redacted
    205              * @param HttpResponseInterface $response    The response as the request manager returned it
    206              *
    207              * @throws ClientThrowable          If no PSR-17 stream factory is available for a body that cannot be rewound
    208              * @throws InvalidArgumentException If message translation parameters are invalid
    209              * @throws NetworkException         If the body is larger than the limit, or fails while it is rewound or read
    210              * @throws ReflectionException      If exception location capture fails
    211              * @throws Throwable                If an event listener throws
    212              *
    213              * @return HttpResponseInterface The response, whose body reads from its first byte
    214              */
    215             private function accepted(
    216                 RequestInterface $request,
    217                 HttpRequestInterface $safeRequest,
    218                 HttpResponseInterface $response,
    219             ): HttpResponseInterface {
+   220   260x          $this->lastResponse = $response;
    221
+   222   260x          if (! $request instanceof StreamedListObjectsRequestInterface || 200 !== $response->getStatusCode()) {
+   223   258x              $response = $this->limitedResponse($response, $safeRequest);
+   224   238x              $this->lastResponse = $response;
    225                 }
    226
+   227   240x          $this->eventDispatcher?->dispatch(new HttpResponseReceivedEvent(
+   228   240x              request: $safeRequest,
+   229   240x              response: $response,
+   230   240x              operation: $this->extractOperation($safeRequest),
+   231   240x              storeId: $this->extractStoreId($safeRequest),
+   232   240x              modelId: $this->extractModelId($safeRequest),
+   233   240x          ));
    234
+   235   240x          return $response;
    236             }
    237
    238             /**
    239              * Tell whether a Content-Length header declares a body larger than the limit.
    240              *
    241              * Only a value made of digits counts; anything else, including an empty header,
    242              * declares nothing. The comparison is done on the digits, so a value too large
    243              * for an integer still counts as over the limit.
    244              *
    245              * @param string $contentLength The Content-Length header line (for example '2048')
    246              */
    247             private function declaresMoreThanLimit(string $contentLength): bool
    248             {
+   249   258x          if (1 !== preg_match('/\A[0-9]+\z/', $contentLength)) {
+   250   248x              return false;
    251                 }
    252
+   253    10x          $declared = ltrim($contentLength, '0');
+   254    10x          $limit = (string) $this->maxResponseBytes;
    255
+   256    10x          if (strlen($declared) !== strlen($limit)) {
+   257     3x              return strlen($declared) > strlen($limit);
    258                 }
    259
+   260     7x          return 0 < strcmp($declared, $limit);
    261             }
    262
    263             /**
    264              * Extract model ID from request URL.
    265              *
    266              * @param HttpRequestInterface $request
    267              */
    268             private function extractModelId(HttpRequestInterface $request): ?string
    269             {
+   270   289x          $path = (string) $request->getUri();
    271
    272                 // Extract model ID from URL pattern .../authorization-models/{model_id}/...
+   273   289x          $result = preg_match('/\/authorization-models\/([^\/]+)/', $path, $matches);
    274
+   275   289x          if (1 === $result && isset($matches[1])) {
+   276     7x              return rawurldecode($matches[1]);
    277                 }
    278
+   279   284x          return null;
    280             }
    281
    282             /**
    283              * Extract operation name from request URL.
    284              *
    285              * @param HttpRequestInterface $request
    286              */
    287             private function extractOperation(HttpRequestInterface $request): string
    288             {
+   289   289x          $path = (string) $request->getUri();
    290
    291                 // Extract operation from URL path
+   292   289x          if (str_contains($path, '/check')) {
+   293     8x              return 'check';
    294                 }
    295
+   296   281x          if (str_contains($path, '/batch-check')) {
+   297    12x              return 'batchCheck';
    298                 }
    299
+   300   272x          if (str_contains($path, '/expand')) {
+   301     4x              return 'expand';
    302                 }
    303
+   304   268x          if (str_contains($path, '/list-objects')) {
+   305     4x              return 'listObjects';
    306                 }
    307
+   308   264x          if (str_contains($path, '/list-users')) {
+   309     5x              return 'listUsers';
    310                 }
    311
+   312   259x          if (str_contains($path, '/read')) {
+   313    23x              return 'readTuples';
    314                 }
    315
+   316   237x          if (str_contains($path, '/write')) {
+   317    59x              return 'writeTuples';
    318                 }
    319
+   320   178x          if (str_contains($path, '/stores')) {
+   321   178x              if (str_contains($path, '/authorization-models')) {
+   322    22x                  return str_contains($path, '/assertions') ? 'assertions' : 'authorizationModels';
    323                     }
    324
+   325   159x              return 'stores';
    326                 }
    327
    328                 return 'unknown';
    329             }
    330
    331             /**
    332              * Extract store ID from request URL.
    333              *
    334              * @param HttpRequestInterface $request
    335              */
    336             private function extractStoreId(HttpRequestInterface $request): ?string
    337             {
+   338   289x          $path = (string) $request->getUri();
    339
    340                 // Extract store ID from URL pattern /stores/{store_id}/...
+   341   289x          $result = preg_match('/\/stores\/([^\/]+)/', $path, $matches);
    342
+   343   289x          if (1 === $result && isset($matches[1])) {
+   344   173x              return rawurldecode($matches[1]);
    345                 }
    346
+   347   116x          return null;
    348             }
    349
    350             /**
    351              * Check a response body against the limit before anything parses it.
    352              *
    353              * A Content-Length over the limit fails the call without reading the body. Otherwise
    354              * at most one byte more than the limit is read, so a missing or false Content-Length
    355              * cannot lift the limit. The response passed on reads the same bytes from the start:
    356              * its own body rewound when the body is seekable and was read to its end, or else a new
    357              * stream of what was read, so a read that comes back empty before the end cannot hand
    358              * the parser more than was counted.
    359              *
    360              * When the body throws while it is rewound or read, the call fails with a Request
    361              * failure that carries this response, the stream exception's class name and its
    362              * message cut to 8 KiB, and not the stream exception itself.
    363              *
    364              * @param HttpResponseInterface $response The response as the HTTP client returned it
    365              * @param HttpRequestInterface  $request  The request with its credentials redacted, for the exception
    366              *
    367              * @throws ClientThrowable          If no PSR-17 stream factory is available for a body that cannot be rewound
    368              * @throws InvalidArgumentException If message translation parameters are invalid
    369              * @throws NetworkException         If the body is larger than the limit, or fails while it is rewound or read
    370              * @throws ReflectionException      If exception location capture fails
    371              *
    372              * @return HttpResponseInterface A response whose body reads from its first byte
    373              */
    374             private function limitedResponse(
    375                 HttpResponseInterface $response,
    376                 HttpRequestInterface $request,
    377             ): HttpResponseInterface {
+   378   258x          if ($this->declaresMoreThanLimit($response->getHeaderLine('Content-Length'))) {
+   379     5x              throw $this->responseTooLarge($request, $response);
    380                 }
    381
    382                 try {
+   383   253x              [$content, $rewound] = $this->readBody($response);
+   384     4x          } catch (Throwable $throwable) {
+   385     4x              throw $this->unreadableBody($request, $response, $throwable::class, $throwable->getMessage());
    386                 }
    387
+   388   250x          if (strlen($content) > $this->maxResponseBytes) {
+   389    14x              throw $this->responseTooLarge($request, $response);
    390                 }
    391
+   392   238x          if ($rewound) {
+   393   236x              return $response;
    394                 }
    395
+   396     2x          return $response->withBody($this->requestManager->getHttpStreamFactory()->createStream($content));
    397             }
    398
    399             /**
    400              * Read a body from its start up to one byte more than the limit.
    401              *
    402              * A seekable body is rewound first. When what was read fits the limit and the body is
    403              * seekable and at its end, it is rewound again, so the response can be passed on as it is.
    404              *
    405              * @param HttpResponseInterface $response The response whose body is read
    406              *
    407              * @throws RuntimeException If the body cannot be read or rewound
    408              *
    409              * @return array{string, bool} What was read, and whether the body was rewound after it
    410              */
    411             private function readBody(HttpResponseInterface $response): array
    412             {
+   413   253x          $body = $response->getBody();
    414
+   415   253x          if ($body->isSeekable()) {
+   416   251x              $body->rewind();
    417                 }
    418
+   419   252x          $content = '';
    420
+   421   252x          while (! $body->eof() && strlen($content) <= $this->maxResponseBytes) {
+   422   235x              $chunk = $body->read(min(8192, $this->maxResponseBytes + 1 - strlen($content)));
    423
+   424   234x              if ('' === $chunk) {
+   425    15x                  break;
    426                     }
    427
+   428   222x              $content .= $chunk;
    429                 }
    430
+   431   250x          if (strlen($content) <= $this->maxResponseBytes && $body->isSeekable() && $body->eof()) {
+   432   236x              $body->rewind();
    433
+   434   236x              return [$content, true];
    435                 }
    436
+   437    16x          return [$content, false];
    438             }
    439
    440             /**
    441              * Record a request as the last one sent and fire its request sent event.
    442              *
    443              * @param HttpRequestInterface $safeRequest The request with its credentials redacted
    444              *
    445              * @throws Throwable If an event listener throws
    446              */
    447             private function requestSent(HttpRequestInterface $safeRequest): void
    448             {
+   449   351x          $this->lastRequest = $safeRequest;
+   450   351x          $this->lastResponse = null;
    451
+   452   351x          $this->eventDispatcher?->dispatch(new HttpRequestSentEvent(
+   453   351x              request: $safeRequest,
+   454   351x              operation: $this->extractOperation($safeRequest),
+   455   351x              storeId: $this->extractStoreId($safeRequest),
+   456   351x              modelId: $this->extractModelId($safeRequest),
+   457   351x          ));
    458             }
    459
    460             /**
    461              * Handle what came back for a request as send() does, returning a failure instead of throwing it.
    462              *
    463              * The request becomes the last one. A response is accepted: its body is held to the limit
    464              * and the response received event fires. A failure, including one raised while the response
    465              * was accepted, fires the response received event with that failure; the last response is
    466              * then the one a NetworkException carries, if any.
    467              *
    468              * @param  RequestInterface                $request     The SDK request that was sent
    469              * @param  HttpRequestInterface            $safeRequest The request with its credentials redacted
    470              * @param  HttpResponseInterface|Throwable $outcome     The response, or what sending the request threw
    471              * @return HttpResponseInterface|Throwable The response to pass on, or the failure to report
    472              */
    473             private function responseReceived(
    474                 RequestInterface $request,
    475                 HttpRequestInterface $safeRequest,
    476                 HttpResponseInterface | Throwable $outcome,
    477             ): HttpResponseInterface | Throwable {
+   478   351x          $this->lastRequest = $safeRequest;
+   479   351x          $this->lastResponse = null;
    480
+   481   351x          if ($outcome instanceof HttpResponseInterface) {
    482                     try {
+   483   260x                  return $this->accepted($request, $safeRequest, $outcome);
+   484    24x              } catch (Throwable $throwable) {
+   485    24x                  $outcome = $throwable;
    486                     }
    487                 }
    488
+   489   119x          if ($outcome instanceof NetworkException && $outcome->response() instanceof HttpResponseInterface) {
+   490    23x              $this->lastResponse = $outcome->response();
    491                 }
    492
    493                 try {
+   494   119x              $this->eventDispatcher?->dispatch(new HttpResponseReceivedEvent(
+   495   119x                  request: $safeRequest,
+   496   119x                  response: $this->lastResponse,
+   497   119x                  exception: $outcome,
+   498   119x                  operation: $this->extractOperation($safeRequest),
+   499   119x                  storeId: $this->extractStoreId($safeRequest),
+   500   119x                  modelId: $this->extractModelId($safeRequest),
+   501   119x              ));
+   502     1x          } catch (Throwable $throwable) {
+   503     1x              return $throwable;
    504                 }
    505
+   506   118x          return $outcome;
    507             }
    508
    509             /**
    510              * Build the failure for a response body larger than the limit.
    511              *
    512              * @param HttpRequestInterface  $request  The request with its credentials redacted
    513              * @param HttpResponseInterface $response The response whose body is too large
    514              *
    515              * @throws InvalidArgumentException If message translation parameters are invalid
    516              * @throws ReflectionException      If exception location capture fails
    517              *
    518              * @return NetworkException An Unexpected failure whose context message names the limit
    519              */
    520             private function responseTooLarge(HttpRequestInterface $request, HttpResponseInterface $response): NetworkException
    521             {
+   522    19x          return NetworkError::Unexpected->exception(request: $request, response: $response, context: [
+   523    19x              'message' => Translator::trans(Messages::NETWORK_RESPONSE_TOO_LARGE, ['limit' => $this->maxResponseBytes]),
+   524    19x          ]);
    525             }
    526
    527             /**
    528              * Build the failure for a response body that threw while it was rewound or read.
    529              *
    530              * @param HttpRequestInterface  $request  The request with its credentials redacted
    531              * @param HttpResponseInterface $response The response whose body failed
    532              * @param string                $class    The class of what the body threw (for example 'RuntimeException')
    533              * @param string                $message  The message of what the body threw (for example 'Connection reset')
    534              *
    535              * @throws InvalidArgumentException If message translation parameters are invalid
    536              * @throws ReflectionException      If exception location capture fails
    537              *
    538              * @return NetworkException A Request failure whose context holds `message` and `exception`
    539              */
    540             private function unreadableBody(
    541                 HttpRequestInterface $request,
    542                 HttpResponseInterface $response,
    543                 string $class,
    544                 string $message,
    545             ): NetworkException {
+   546     4x          return NetworkError::Request->exception(request: $request, response: $response, context: [
+   547     4x              'message' => ErrorText::cut($message),
+   548     4x              'exception' => $class,
+   549     4x          ]);
    550             }
    551         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

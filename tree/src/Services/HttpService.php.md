[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `HttpService.php`

# `src/Services/HttpService.php`

**100.0%** of lines covered: 149 of 149.

[View on GitHub](https://github.com/evansims/openfga-php/blob/23954728a8bdd4d60fa11e75cd64014fbaca01a0/src/Services/HttpService.php) at `2395472`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | no change | 100.0% | [#162 feat: add an experimental AuthZEN client](https://github.com/evansims/openfga-php/pull/162) |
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
+    60   518x      }
     61
     62             /**
     63              * @inheritDoc
     64              */
     65             #[Override]
     66             public function getLastRequest(): ?HttpRequestInterface
     67             {
+    68   292x          return $this->lastRequest;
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
+    91   458x          $httpRequest = $this->requestManager->request($request);
+    92   398x          $safeRequest = RequestRedactor::request($httpRequest);
+    93   398x          $this->requestSent($safeRequest);
     94
     95                 try {
+    96   398x              $outcome = $this->requestManager->send($httpRequest);
+    97    94x          } catch (Throwable $throwable) {
+    98    94x              $outcome = $throwable;
     99                 }
    100
+   101   398x          $outcome = $this->responseReceived($request, $safeRequest, $outcome);
    102
+   103   398x          if ($outcome instanceof Throwable) {
+   104   115x              throw $outcome;
    105                 }
    106
+   107   286x          return $outcome;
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
+   140    24x          $manager = $this->requestManager;
    141
+   142    24x          if (! $manager instanceof RequestManager || ! $this->sendsConcurrently()) {
+   143     2x              throw new LogicException('sendAll() needs a request manager that sends concurrently.');
    144                 }
    145
+   146    22x          $httpRequests = [];
    147
+   148    22x          foreach ($requests as $request) {
+   149    21x              $httpRequests[] = $manager->request($request);
    150                 }
    151
+   152    21x          $safeRequests = array_map(RequestRedactor::request(...), $httpRequests);
    153
+   154    21x          foreach ($safeRequests as $safeRequest) {
+   155    20x              $this->requestSent($safeRequest);
    156                 }
    157
+   158    21x          $results = [];
    159
+   160    21x          foreach ($manager->sendAll($httpRequests) as $index => $outcome) {
+   161    20x              $results[] = [
+   162    20x                  $safeRequests[$index],
+   163    20x                  $this->responseReceived($requests[$index], $safeRequests[$index], $outcome),
+   164    20x              ];
    165                 }
    166
+   167    21x          return $results;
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
+   187    28x          if (! $this->requestManager instanceof RequestManager) {
+   188     1x              return false;
    189                 }
    190
    191                 try {
+   192    27x              return $this->requestManager->sendsConcurrently();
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
+   220   326x          $this->lastResponse = $response;
    221
+   222   326x          if (! $request instanceof StreamedListObjectsRequestInterface || 200 !== $response->getStatusCode()) {
+   223   324x              $response = $this->limitedResponse($response, $safeRequest);
+   224   304x              $this->lastResponse = $response;
    225                 }
    226
+   227   306x          $this->eventDispatcher?->dispatch(new HttpResponseReceivedEvent(
+   228   306x              request: $safeRequest,
+   229   306x              response: $response,
+   230   306x              operation: $this->extractOperation($safeRequest),
+   231   306x              storeId: $this->extractStoreId($safeRequest),
+   232   306x              modelId: $this->extractModelId($safeRequest),
+   233   306x          ));
    234
+   235   306x          return $response;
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
+   249   324x          if (1 !== preg_match('/\A[0-9]+\z/', $contentLength)) {
+   250   314x              return false;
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
    264              * Name the AuthZEN operation a request URL addresses.
    265              *
    266              * AuthZEN paths sit under a store, so they are named before any other path is matched.
    267              * A store ID is encoded as one path segment, so it cannot itself hold these paths.
    268              *
    269              * @param  string      $path The request URL (for example 'https://api.fga.example/stores/01J/access/v1/evaluation')
    270              * @return string|null The operation name (for example 'authZenEvaluation'), or null for a URL that is not AuthZEN
    271              */
    272             private function extractAuthZenOperation(string $path): ?string
    273             {
    274                 return match (true) {
+   275   356x              str_contains($path, '/access/v1/evaluations') => 'authZenEvaluations',
+   276   349x              str_contains($path, '/access/v1/evaluation') => 'authZenEvaluation',
+   277   342x              str_contains($path, '/access/v1/search/subject') => 'authZenSearchSubjects',
+   278   333x              str_contains($path, '/access/v1/search/resource') => 'authZenSearchResources',
+   279   324x              str_contains($path, '/access/v1/search/action') => 'authZenSearchActions',
+   280   315x              str_contains($path, '/.well-known/authzen-configuration/') => 'authZenConfiguration',
+   281   356x              default => null,
    282                 };
    283             }
    284
    285             /**
    286              * Extract model ID from request URL.
    287              *
    288              * @param HttpRequestInterface $request
    289              */
    290             private function extractModelId(HttpRequestInterface $request): ?string
    291             {
+   292   356x          $path = (string) $request->getUri();
    293
    294                 // Extract model ID from URL pattern .../authorization-models/{model_id}/...
+   295   356x          $result = preg_match('/\/authorization-models\/([^\/]+)/', $path, $matches);
    296
+   297   356x          if (1 === $result && isset($matches[1])) {
+   298     7x              return rawurldecode($matches[1]);
    299                 }
    300
+   301   351x          return null;
    302             }
    303
    304             /**
    305              * Extract operation name from request URL.
    306              *
    307              * @param HttpRequestInterface $request
    308              */
    309             private function extractOperation(HttpRequestInterface $request): string
    310             {
+   311   356x          $path = (string) $request->getUri();
    312
+   313   356x          $authZenOperation = $this->extractAuthZenOperation($path);
    314
+   315   356x          if (null !== $authZenOperation) {
+   316    53x              return $authZenOperation;
    317                 }
    318
    319                 // Extract operation from URL path
+   320   310x          if (str_contains($path, '/check')) {
+   321     9x              return 'check';
    322                 }
    323
+   324   301x          if (str_contains($path, '/batch-check')) {
+   325    12x              return 'batchCheck';
    326                 }
    327
+   328   292x          if (str_contains($path, '/expand')) {
+   329     4x              return 'expand';
    330                 }
    331
+   332   288x          if (str_contains($path, '/list-objects')) {
+   333     4x              return 'listObjects';
    334                 }
    335
+   336   284x          if (str_contains($path, '/list-users')) {
+   337     5x              return 'listUsers';
    338                 }
    339
+   340   279x          if (str_contains($path, '/read')) {
+   341    23x              return 'readTuples';
    342                 }
    343
+   344   257x          if (str_contains($path, '/write')) {
+   345    60x              return 'writeTuples';
    346                 }
    347
+   348   197x          if (str_contains($path, '/stores')) {
+   349   197x              if (str_contains($path, '/authorization-models')) {
+   350    22x                  return str_contains($path, '/assertions') ? 'assertions' : 'authorizationModels';
    351                     }
    352
+   353   178x              return 'stores';
    354                 }
    355
    356                 return 'unknown';
    357             }
    358
    359             /**
    360              * Extract store ID from request URL.
    361              *
    362              * @param HttpRequestInterface $request
    363              */
    364             private function extractStoreId(HttpRequestInterface $request): ?string
    365             {
+   366   356x          $path = (string) $request->getUri();
    367
    368                 // Extract store ID from URL pattern /stores/{store_id}/...
+   369   356x          $result = preg_match('/\/stores\/([^\/]+)/', $path, $matches);
    370
+   371   356x          if (1 === $result && isset($matches[1])) {
+   372   223x              return rawurldecode($matches[1]);
    373                 }
    374
+   375   134x          return null;
    376             }
    377
    378             /**
    379              * Check a response body against the limit before anything parses it.
    380              *
    381              * A Content-Length over the limit fails the call without reading the body. Otherwise
    382              * at most one byte more than the limit is read, so a missing or false Content-Length
    383              * cannot lift the limit. The response passed on reads the same bytes from the start:
    384              * its own body rewound when the body is seekable and was read to its end, or else a new
    385              * stream of what was read, so a read that comes back empty before the end cannot hand
    386              * the parser more than was counted.
    387              *
    388              * When the body throws while it is rewound or read, the call fails with a Request
    389              * failure that carries this response, the stream exception's class name and its
    390              * message cut to 8 KiB, and not the stream exception itself.
    391              *
    392              * @param HttpResponseInterface $response The response as the HTTP client returned it
    393              * @param HttpRequestInterface  $request  The request with its credentials redacted, for the exception
    394              *
    395              * @throws ClientThrowable          If no PSR-17 stream factory is available for a body that cannot be rewound
    396              * @throws InvalidArgumentException If message translation parameters are invalid
    397              * @throws NetworkException         If the body is larger than the limit, or fails while it is rewound or read
    398              * @throws ReflectionException      If exception location capture fails
    399              *
    400              * @return HttpResponseInterface A response whose body reads from its first byte
    401              */
    402             private function limitedResponse(
    403                 HttpResponseInterface $response,
    404                 HttpRequestInterface $request,
    405             ): HttpResponseInterface {
+   406   324x          if ($this->declaresMoreThanLimit($response->getHeaderLine('Content-Length'))) {
+   407     5x              throw $this->responseTooLarge($request, $response);
    408                 }
    409
    410                 try {
+   411   319x              [$content, $rewound] = $this->readBody($response);
+   412     4x          } catch (Throwable $throwable) {
+   413     4x              throw $this->unreadableBody($request, $response, $throwable::class, $throwable->getMessage());
    414                 }
    415
+   416   316x          if (strlen($content) > $this->maxResponseBytes) {
+   417    14x              throw $this->responseTooLarge($request, $response);
    418                 }
    419
+   420   304x          if ($rewound) {
+   421   302x              return $response;
    422                 }
    423
+   424     2x          return $response->withBody($this->requestManager->getHttpStreamFactory()->createStream($content));
    425             }
    426
    427             /**
    428              * Read a body from its start up to one byte more than the limit.
    429              *
    430              * A seekable body is rewound first. When what was read fits the limit and the body is
    431              * seekable and at its end, it is rewound again, so the response can be passed on as it is.
    432              *
    433              * @param HttpResponseInterface $response The response whose body is read
    434              *
    435              * @throws RuntimeException If the body cannot be read or rewound
    436              *
    437              * @return array{string, bool} What was read, and whether the body was rewound after it
    438              */
    439             private function readBody(HttpResponseInterface $response): array
    440             {
+   441   319x          $body = $response->getBody();
    442
+   443   319x          if ($body->isSeekable()) {
+   444   317x              $body->rewind();
    445                 }
    446
+   447   318x          $content = '';
    448
+   449   318x          while (! $body->eof() && strlen($content) <= $this->maxResponseBytes) {
+   450   301x              $chunk = $body->read(min(8192, $this->maxResponseBytes + 1 - strlen($content)));
    451
+   452   300x              if ('' === $chunk) {
+   453    21x                  break;
    454                     }
    455
+   456   282x              $content .= $chunk;
    457                 }
    458
+   459   316x          if (strlen($content) <= $this->maxResponseBytes && $body->isSeekable() && $body->eof()) {
+   460   302x              $body->rewind();
    461
+   462   302x              return [$content, true];
    463                 }
    464
+   465    16x          return [$content, false];
    466             }
    467
    468             /**
    469              * Record a request as the last one sent and fire its request sent event.
    470              *
    471              * @param HttpRequestInterface $safeRequest The request with its credentials redacted
    472              *
    473              * @throws Throwable If an event listener throws
    474              */
    475             private function requestSent(HttpRequestInterface $safeRequest): void
    476             {
+   477   418x          $this->lastRequest = $safeRequest;
+   478   418x          $this->lastResponse = null;
    479
+   480   418x          $this->eventDispatcher?->dispatch(new HttpRequestSentEvent(
+   481   418x              request: $safeRequest,
+   482   418x              operation: $this->extractOperation($safeRequest),
+   483   418x              storeId: $this->extractStoreId($safeRequest),
+   484   418x              modelId: $this->extractModelId($safeRequest),
+   485   418x          ));
    486             }
    487
    488             /**
    489              * Handle what came back for a request as send() does, returning a failure instead of throwing it.
    490              *
    491              * The request becomes the last one. A response is accepted: its body is held to the limit
    492              * and the response received event fires. A failure, including one raised while the response
    493              * was accepted, fires the response received event with that failure; the last response is
    494              * then the one a NetworkException carries, if any.
    495              *
    496              * @param  RequestInterface                $request     The SDK request that was sent
    497              * @param  HttpRequestInterface            $safeRequest The request with its credentials redacted
    498              * @param  HttpResponseInterface|Throwable $outcome     The response, or what sending the request threw
    499              * @return HttpResponseInterface|Throwable The response to pass on, or the failure to report
    500              */
    501             private function responseReceived(
    502                 RequestInterface $request,
    503                 HttpRequestInterface $safeRequest,
    504                 HttpResponseInterface | Throwable $outcome,
    505             ): HttpResponseInterface | Throwable {
+   506   418x          $this->lastRequest = $safeRequest;
+   507   418x          $this->lastResponse = null;
    508
+   509   418x          if ($outcome instanceof HttpResponseInterface) {
    510                     try {
+   511   326x                  return $this->accepted($request, $safeRequest, $outcome);
+   512    24x              } catch (Throwable $throwable) {
+   513    24x                  $outcome = $throwable;
    514                     }
    515                 }
    516
+   517   120x          if ($outcome instanceof NetworkException && $outcome->response() instanceof HttpResponseInterface) {
+   518    23x              $this->lastResponse = $outcome->response();
    519                 }
    520
    521                 try {
+   522   120x              $this->eventDispatcher?->dispatch(new HttpResponseReceivedEvent(
+   523   120x                  request: $safeRequest,
+   524   120x                  response: $this->lastResponse,
+   525   120x                  exception: $outcome,
+   526   120x                  operation: $this->extractOperation($safeRequest),
+   527   120x                  storeId: $this->extractStoreId($safeRequest),
+   528   120x                  modelId: $this->extractModelId($safeRequest),
+   529   120x              ));
+   530     1x          } catch (Throwable $throwable) {
+   531     1x              return $throwable;
    532                 }
    533
+   534   119x          return $outcome;
    535             }
    536
    537             /**
    538              * Build the failure for a response body larger than the limit.
    539              *
    540              * @param HttpRequestInterface  $request  The request with its credentials redacted
    541              * @param HttpResponseInterface $response The response whose body is too large
    542              *
    543              * @throws InvalidArgumentException If message translation parameters are invalid
    544              * @throws ReflectionException      If exception location capture fails
    545              *
    546              * @return NetworkException An Unexpected failure whose context message names the limit
    547              */
    548             private function responseTooLarge(HttpRequestInterface $request, HttpResponseInterface $response): NetworkException
    549             {
+   550    19x          return NetworkError::Unexpected->exception(request: $request, response: $response, context: [
+   551    19x              'message' => Translator::trans(Messages::NETWORK_RESPONSE_TOO_LARGE, ['limit' => $this->maxResponseBytes]),
+   552    19x          ]);
    553             }
    554
    555             /**
    556              * Build the failure for a response body that threw while it was rewound or read.
    557              *
    558              * @param HttpRequestInterface  $request  The request with its credentials redacted
    559              * @param HttpResponseInterface $response The response whose body failed
    560              * @param string                $class    The class of what the body threw (for example 'RuntimeException')
    561              * @param string                $message  The message of what the body threw (for example 'Connection reset')
    562              *
    563              * @throws InvalidArgumentException If message translation parameters are invalid
    564              * @throws ReflectionException      If exception location capture fails
    565              *
    566              * @return NetworkException A Request failure whose context holds `message` and `exception`
    567              */
    568             private function unreadableBody(
    569                 HttpRequestInterface $request,
    570                 HttpResponseInterface $response,
    571                 string $class,
    572                 string $message,
    573             ): NetworkException {
+   574     4x          return NetworkError::Request->exception(request: $request, response: $response, context: [
+   575     4x              'message' => ErrorText::cut($message),
+   576     4x              'exception' => $class,
+   577     4x          ]);
    578             }
    579         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

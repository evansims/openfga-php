[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `HttpService.php`

# `src/Services/HttpService.php`

**100.0%** of lines covered: 141 of 141.

[View on GitHub](https://github.com/evansims/openfga-php/blob/fda6cb8374d10eaa686b6d60144d0c384d4210df/src/Services/HttpService.php) at `fda6cb8`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | no change | 100.0% | [#166 fix: record operation telemetry and export correct span status](https://github.com/evansims/openfga-php/pull/166) |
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
     38              * The operation each endpoint under a store is named after, keyed by the path segment after the store ID.
     39              */
     40             private const array STORE_ENDPOINT_OPERATIONS = [
     41                 '/batch-check' => 'batchCheck',
     42                 '/changes' => 'listTupleChanges',
     43                 '/check' => 'check',
     44                 '/expand' => 'expand',
     45                 '/list-objects' => 'listObjects',
     46                 '/list-users' => 'listUsers',
     47                 '/read' => 'readTuples',
     48                 '/streamed-list-objects' => 'streamedListObjects',
     49                 '/write' => 'writeTuples',
     50             ];
     51
     52             /**
     53              * The last HTTP request sent, with its credential headers redacted.
     54              */
     55             private ?HttpRequestInterface $lastRequest = null;
     56
     57             /**
     58              * The response to the last request sent, or null when that request got no response.
     59              */
     60             private ?HttpResponseInterface $lastResponse = null;
     61
     62             /**
     63              * Create a new HttpService instance.
     64              *
     65              * @param RequestManagerInterface       $requestManager   The request manager for handling HTTP operations
     66              * @param EventDispatcherInterface|null $eventDispatcher  Optional event dispatcher for telemetry events
     67              * @param positive-int                  $maxResponseBytes Largest body to read, in bytes (for example 1048576);
     68              *                                                        a streamed list of objects answered with 200 is exempt
     69              */
     70             public function __construct(
     71                 private readonly RequestManagerInterface $requestManager,
     72                 private readonly ?EventDispatcherInterface $eventDispatcher = null,
     73                 private readonly int $maxResponseBytes = 16_777_216,
     74             ) {
+    75   578x      }
     76
     77             /**
     78              * @inheritDoc
     79              */
     80             #[Override]
     81             public function getLastRequest(): ?HttpRequestInterface
     82             {
+    83   337x          return $this->lastRequest;
     84             }
     85
     86             /**
     87              * @inheritDoc
     88              */
     89             #[Override]
     90             public function getLastResponse(): ?HttpResponseInterface
     91             {
+    92    52x          return $this->lastResponse;
     93             }
     94
     95             /**
     96              * @inheritDoc
     97              *
     98              * @throws ClientThrowable          If request processing fails
     99              * @throws InvalidArgumentException If request parameters are invalid
    100              * @throws JsonException            If request serialization fails
    101              * @throws Throwable                If an unexpected error occurs
    102              */
    103             #[Override]
    104             public function send(RequestInterface $request): HttpResponseInterface
    105             {
+   106   516x          $httpRequest = $this->requestManager->request($request);
+   107   455x          $safeRequest = RequestRedactor::request($httpRequest);
+   108   455x          $this->requestSent($safeRequest);
    109
    110                 try {
+   111   454x              $outcome = $this->requestManager->send($httpRequest);
+   112    95x          } catch (Throwable $throwable) {
+   113    95x              $outcome = $throwable;
    114                 }
    115
+   116   454x          $outcome = $this->responseReceived($request, $safeRequest, $outcome);
    117
+   118   454x          if ($outcome instanceof Throwable) {
+   119   117x              throw $outcome;
    120                 }
    121
+   122   340x          return $outcome;
    123             }
    124
    125             /**
    126              * Send a group of requests at once, such as the chunks of a non-transactional write.
    127              *
    128              * Every request is built first, in order, so its Authorization header is fetched or
    129              * refreshed before anything in the group goes out; a throw while building propagates
    130              * and sends nothing. A request sent event fires for each, then all are sent through
    131              * the request manager concurrently, each exactly once and never retried. Each result is
    132              * then handled as send() handles one: its body is held to the response size limit and
    133              * a response received event fires, with the failure for a request that failed. A
    134              * failure belongs to its own request only and is returned, not thrown. Afterwards
    135              * getLastRequest() and getLastResponse() describe the last request in the list.
    136              * Check sendsConcurrently() first.
    137              *
    138              * @internal Only the tuple repository calls this, to send the chunks of a write concurrently
    139              *
    140              * @param list<RequestInterface> $requests The requests to send, in chunk order
    141              *
    142              * @throws ClientThrowable          If a request cannot be built, for example when authentication fails
    143              * @throws InvalidArgumentException If message translation parameters are invalid
    144              * @throws JsonException            If a request body cannot be serialized
    145              * @throws LogicException           If the request manager cannot send concurrently; check sendsConcurrently()
    146              * @throws ReflectionException      If exception location capture fails
    147              * @throws Throwable                If authentication fails unexpectedly while a request is built
    148              *
    149              * @return list<array{HttpRequestInterface, HttpResponseInterface|Throwable}> Each request with its credentials
    150              *                                                                            redacted, paired with its response
    151              *                                                                            or its failure, in request order
    152              */
    153             public function sendAll(array $requests): array
    154             {
+   155    24x          $manager = $this->requestManager;
    156
+   157    24x          if (! $manager instanceof RequestManager || ! $this->sendsConcurrently()) {
+   158     2x              throw new LogicException('sendAll() needs a request manager that sends concurrently.');
    159                 }
    160
+   161    22x          $httpRequests = [];
    162
+   163    22x          foreach ($requests as $request) {
+   164    21x              $httpRequests[] = $manager->request($request);
    165                 }
    166
+   167    21x          $safeRequests = array_map(RequestRedactor::request(...), $httpRequests);
    168
+   169    21x          foreach ($safeRequests as $safeRequest) {
+   170    20x              $this->requestSent($safeRequest);
    171                 }
    172
+   173    21x          $results = [];
    174
+   175    21x          foreach ($manager->sendAll($httpRequests) as $index => $outcome) {
+   176    20x              $results[] = [
+   177    20x                  $safeRequests[$index],
+   178    20x                  $this->responseReceived($requests[$index], $safeRequests[$index], $outcome),
+   179    20x              ];
    180                 }
    181
+   182    21x          return $results;
    183             }
    184
    185             /**
    186              * Tell whether sendAll() can send requests concurrently.
    187              *
    188              * True when the request manager is the SDK's own and its HTTP client implements
    189              * HTTPlug's HttpAsyncClient. A request manager you supply never sends concurrently,
    190              * and neither does one whose HTTP client cannot be discovered.
    191              *
    192              * @internal Only the tuple repository calls this, to choose between send() and sendAll()
    193              *
    194              * @throws InvalidArgumentException If message translation parameters are invalid
    195              * @throws LogicException           If the request manager holds an HTTP client or wrapper of the wrong type
    196              * @throws ReflectionException      If exception location capture fails
    197              *
    198              * @return bool True when sendAll() may be called
    199              */
    200             public function sendsConcurrently(): bool
    201             {
+   202    28x          if (! $this->requestManager instanceof RequestManager) {
+   203     1x              return false;
    204                 }
    205
    206                 try {
+   207    27x              return $this->requestManager->sendsConcurrently();
+   208     1x          } catch (ClientThrowable) {
+   209     1x              return false;
    210                 }
    211             }
    212
    213             /**
    214              * Accept a response: hold its body to the limit, record it and fire the response received event.
    215              *
    216              * A streamed list of objects answered with 200 is exempt from the limit.
    217              *
    218              * @param RequestInterface      $request     The SDK request the response answers
    219              * @param HttpRequestInterface  $safeRequest The request with its credentials redacted
    220              * @param HttpResponseInterface $response    The response as the request manager returned it
    221              *
    222              * @throws ClientThrowable          If no PSR-17 stream factory is available for a body that cannot be rewound
    223              * @throws InvalidArgumentException If message translation parameters are invalid
    224              * @throws NetworkException         If the body is larger than the limit, or fails while it is rewound or read
    225              * @throws ReflectionException      If exception location capture fails
    226              * @throws Throwable                If an event listener throws
    227              *
    228              * @return HttpResponseInterface The response, whose body reads from its first byte
    229              */
    230             private function accepted(
    231                 RequestInterface $request,
    232                 HttpRequestInterface $safeRequest,
    233                 HttpResponseInterface $response,
    234             ): HttpResponseInterface {
+   235   381x          $this->lastResponse = $response;
    236
+   237   381x          if (! $request instanceof StreamedListObjectsRequestInterface || 200 !== $response->getStatusCode()) {
+   238   377x              $response = $this->limitedResponse($response, $safeRequest);
+   239   357x              $this->lastResponse = $response;
    240                 }
    241
+   242   361x          $this->eventDispatcher?->dispatch(new HttpResponseReceivedEvent(
+   243   361x              request: $safeRequest,
+   244   361x              response: $response,
+   245   361x              operation: $this->extractOperation($safeRequest),
+   246   361x              storeId: $this->extractStoreId($safeRequest),
+   247   361x              modelId: $this->extractModelId($safeRequest),
+   248   361x          ));
    249
+   250   360x          return $response;
    251             }
    252
    253             /**
    254              * Tell whether a Content-Length header declares a body larger than the limit.
    255              *
    256              * Only a value made of digits counts; anything else, including an empty header,
    257              * declares nothing. The comparison is done on the digits, so a value too large
    258              * for an integer still counts as over the limit.
    259              *
    260              * @param string $contentLength The Content-Length header line (for example '2048')
    261              */
    262             private function declaresMoreThanLimit(string $contentLength): bool
    263             {
+   264   377x          if (1 !== preg_match('/\A[0-9]+\z/', $contentLength)) {
+   265   367x              return false;
    266                 }
    267
+   268    10x          $declared = ltrim($contentLength, '0');
+   269    10x          $limit = (string) $this->maxResponseBytes;
    270
+   271    10x          if (strlen($declared) !== strlen($limit)) {
+   272     3x              return strlen($declared) > strlen($limit);
    273                 }
    274
+   275     7x          return 0 < strcmp($declared, $limit);
    276             }
    277
    278             /**
    279              * Name the AuthZEN operation a request path addresses.
    280              *
    281              * AuthZEN paths sit under a store, so they are named before any other path is matched.
    282              * A store ID is encoded as one path segment, so it cannot itself hold these paths.
    283              *
    284              * @param  string      $path The request path (for example '/stores/01J/access/v1/evaluation')
    285              * @return string|null The operation name (for example 'authZenEvaluation'), or null for a path that is not AuthZEN
    286              */
    287             private function extractAuthZenOperation(string $path): ?string
    288             {
    289                 return match (true) {
+   290   413x              str_contains($path, '/access/v1/evaluations') => 'authZenEvaluations',
+   291   405x              str_contains($path, '/access/v1/evaluation') => 'authZenEvaluation',
+   292   397x              str_contains($path, '/access/v1/search/subject') => 'authZenSearchSubjects',
+   293   387x              str_contains($path, '/access/v1/search/resource') => 'authZenSearchResources',
+   294   377x              str_contains($path, '/access/v1/search/action') => 'authZenSearchActions',
+   295   367x              str_contains($path, '/.well-known/authzen-configuration/') => 'authZenConfiguration',
+   296   413x              default => null,
    297                 };
    298             }
    299
    300             /**
    301              * Extract model ID from request URL.
    302              *
    303              * @param HttpRequestInterface $request
    304              */
    305             private function extractModelId(HttpRequestInterface $request): ?string
    306             {
+   307   413x          $path = (string) $request->getUri();
    308
    309                 // Extract model ID from URL pattern .../authorization-models/{model_id}/...
+   310   413x          $result = preg_match('/\/authorization-models\/([^\/]+)/', $path, $matches);
    311
+   312   413x          if (1 === $result && isset($matches[1])) {
+   313     8x              return rawurldecode($matches[1]);
    314                 }
    315
+   316   407x          return null;
    317             }
    318
    319             /**
    320              * Name the operation a request addresses, from the request path.
    321              *
    322              * Only the path is matched, so a host or base path that holds an endpoint's name, such as
    323              * https://changes.example.com or https://gw.example.com/check-proxy, cannot rename the
    324              * operation. An endpoint that acts on a store is matched as the segment after the store ID,
    325              * at the end of the path, so a store ID cannot rename it either.
    326              *
    327              * @param  HttpRequestInterface $request The request with its credentials redacted
    328              * @return string               The operation name (for example 'readTuples'), or 'unknown'
    329              */
    330             private function extractOperation(HttpRequestInterface $request): string
    331             {
+   332   413x          $path = $request->getUri()->getPath();
    333
+   334   413x          $authZenOperation = $this->extractAuthZenOperation($path);
    335
+   336   413x          if (null !== $authZenOperation) {
+   337    59x              return $authZenOperation;
    338                 }
    339
+   340   361x          if (1 === preg_match('#/stores/[^/]+(/[a-z-]+)$#', $path, $matches)
+   341   361x              && isset(self::STORE_ENDPOINT_OPERATIONS[$matches[1]])) {
+   342   143x              return self::STORE_ENDPOINT_OPERATIONS[$matches[1]];
    343                 }
    344
+   345   223x          if (str_contains($path, '/stores')) {
+   346   206x              if (str_contains($path, '/authorization-models')) {
+   347    24x                  return str_contains($path, '/assertions') ? 'assertions' : 'authorizationModels';
    348                     }
    349
+   350   185x              if (str_contains($path, '/assertions/')) {
+   351    19x                  return 'assertions';
    352                     }
    353
+   354   166x              return 'stores';
    355                 }
    356
+   357    17x          return 'unknown';
    358             }
    359
    360             /**
    361              * Extract store ID from request URL.
    362              *
    363              * @param HttpRequestInterface $request
    364              */
    365             private function extractStoreId(HttpRequestInterface $request): ?string
    366             {
+   367   413x          $path = (string) $request->getUri();
    368
    369                 // Extract store ID from URL pattern /stores/{store_id}/...
+   370   413x          $result = preg_match('/\/stores\/([^\/]+)/', $path, $matches);
    371
+   372   413x          if (1 === $result && isset($matches[1])) {
+   373   259x              return rawurldecode($matches[1]);
    374                 }
    375
+   376   156x          return null;
    377             }
    378
    379             /**
    380              * Check a response body against the limit before anything parses it.
    381              *
    382              * A Content-Length over the limit fails the call without reading the body. Otherwise
    383              * at most one byte more than the limit is read, so a missing or false Content-Length
    384              * cannot lift the limit. The response passed on reads the same bytes from the start:
    385              * its own body rewound when the body is seekable and was read to its end, or else a new
    386              * stream of what was read, so a read that comes back empty before the end cannot hand
    387              * the parser more than was counted.
    388              *
    389              * When the body throws while it is rewound or read, the call fails with a Request
    390              * failure that carries this response, the stream exception's class name and its
    391              * message cut to 8 KiB, and not the stream exception itself.
    392              *
    393              * @param HttpResponseInterface $response The response as the HTTP client returned it
    394              * @param HttpRequestInterface  $request  The request with its credentials redacted, for the exception
    395              *
    396              * @throws ClientThrowable          If no PSR-17 stream factory is available for a body that cannot be rewound
    397              * @throws InvalidArgumentException If message translation parameters are invalid
    398              * @throws NetworkException         If the body is larger than the limit, or fails while it is rewound or read
    399              * @throws ReflectionException      If exception location capture fails
    400              *
    401              * @return HttpResponseInterface A response whose body reads from its first byte
    402              */
    403             private function limitedResponse(
    404                 HttpResponseInterface $response,
    405                 HttpRequestInterface $request,
    406             ): HttpResponseInterface {
+   407   377x          if ($this->declaresMoreThanLimit($response->getHeaderLine('Content-Length'))) {
+   408     5x              throw $this->responseTooLarge($request, $response);
    409                 }
    410
    411                 try {
+   412   372x              [$content, $rewound] = $this->readBody($response);
+   413     4x          } catch (Throwable $throwable) {
+   414     4x              throw $this->unreadableBody($request, $response, $throwable::class, $throwable->getMessage());
    415                 }
    416
+   417   369x          if (strlen($content) > $this->maxResponseBytes) {
+   418    14x              throw $this->responseTooLarge($request, $response);
    419                 }
    420
+   421   357x          if ($rewound) {
+   422   355x              return $response;
    423                 }
    424
+   425     2x          return $response->withBody($this->requestManager->getHttpStreamFactory()->createStream($content));
    426             }
    427
    428             /**
    429              * Read a body from its start up to one byte more than the limit.
    430              *
    431              * A seekable body is rewound first. When what was read fits the limit and the body is
    432              * seekable and at its end, it is rewound again, so the response can be passed on as it is.
    433              *
    434              * @param HttpResponseInterface $response The response whose body is read
    435              *
    436              * @throws RuntimeException If the body cannot be read or rewound
    437              *
    438              * @return array{string, bool} What was read, and whether the body was rewound after it
    439              */
    440             private function readBody(HttpResponseInterface $response): array
    441             {
+   442   372x          $body = $response->getBody();
    443
+   444   372x          if ($body->isSeekable()) {
+   445   370x              $body->rewind();
    446                 }
    447
+   448   371x          $content = '';
    449
+   450   371x          while (! $body->eof() && strlen($content) <= $this->maxResponseBytes) {
+   451   354x              $chunk = $body->read(min(8192, $this->maxResponseBytes + 1 - strlen($content)));
    452
+   453   353x              if ('' === $chunk) {
+   454    29x                  break;
    455                     }
    456
+   457   327x              $content .= $chunk;
    458                 }
    459
+   460   369x          if (strlen($content) <= $this->maxResponseBytes && $body->isSeekable() && $body->eof()) {
+   461   355x              $body->rewind();
    462
+   463   355x              return [$content, true];
    464                 }
    465
+   466    16x          return [$content, false];
    467             }
    468
    469             /**
    470              * Record a request as the last one sent and fire its request sent event.
    471              *
    472              * @param HttpRequestInterface $safeRequest The request with its credentials redacted
    473              *
    474              * @throws Throwable If an event listener throws
    475              */
    476             private function requestSent(HttpRequestInterface $safeRequest): void
    477             {
+   478   475x          $this->lastRequest = $safeRequest;
+   479   475x          $this->lastResponse = null;
    480
+   481   475x          $this->eventDispatcher?->dispatch(new HttpRequestSentEvent(
+   482   475x              request: $safeRequest,
+   483   475x              operation: $this->extractOperation($safeRequest),
+   484   475x              storeId: $this->extractStoreId($safeRequest),
+   485   475x              modelId: $this->extractModelId($safeRequest),
+   486   475x          ));
    487             }
    488
    489             /**
    490              * Handle what came back for a request as send() does, returning a failure instead of throwing it.
    491              *
    492              * The request becomes the last one. A response is accepted: its body is held to the limit
    493              * and the response received event fires. A failure, including one raised while the response
    494              * was accepted, fires the response received event with that failure; the last response is
    495              * then the one a NetworkException carries, if any.
    496              *
    497              * @param  RequestInterface                $request     The SDK request that was sent
    498              * @param  HttpRequestInterface            $safeRequest The request with its credentials redacted
    499              * @param  HttpResponseInterface|Throwable $outcome     The response, or what sending the request threw
    500              * @return HttpResponseInterface|Throwable The response to pass on, or the failure to report
    501              */
    502             private function responseReceived(
    503                 RequestInterface $request,
    504                 HttpRequestInterface $safeRequest,
    505                 HttpResponseInterface | Throwable $outcome,
    506             ): HttpResponseInterface | Throwable {
+   507   474x          $this->lastRequest = $safeRequest;
+   508   474x          $this->lastResponse = null;
    509
+   510   474x          if ($outcome instanceof HttpResponseInterface) {
    511                     try {
+   512   381x                  return $this->accepted($request, $safeRequest, $outcome);
+   513    25x              } catch (Throwable $throwable) {
+   514    25x                  $outcome = $throwable;
    515                     }
    516                 }
    517
+   518   122x          if ($outcome instanceof NetworkException && $outcome->response() instanceof HttpResponseInterface) {
+   519    23x              $this->lastResponse = $outcome->response();
    520                 }
    521
    522                 try {
+   523   122x              $this->eventDispatcher?->dispatch(new HttpResponseReceivedEvent(
+   524   122x                  request: $safeRequest,
+   525   122x                  response: $this->lastResponse,
+   526   122x                  exception: $outcome,
+   527   122x                  operation: $this->extractOperation($safeRequest),
+   528   122x                  storeId: $this->extractStoreId($safeRequest),
+   529   122x                  modelId: $this->extractModelId($safeRequest),
+   530   122x              ));
+   531     2x          } catch (Throwable $throwable) {
+   532     2x              return $throwable;
    533                 }
    534
+   535   120x          return $outcome;
    536             }
    537
    538             /**
    539              * Build the failure for a response body larger than the limit.
    540              *
    541              * @param HttpRequestInterface  $request  The request with its credentials redacted
    542              * @param HttpResponseInterface $response The response whose body is too large
    543              *
    544              * @throws InvalidArgumentException If message translation parameters are invalid
    545              * @throws ReflectionException      If exception location capture fails
    546              *
    547              * @return NetworkException An Unexpected failure whose context message names the limit
    548              */
    549             private function responseTooLarge(HttpRequestInterface $request, HttpResponseInterface $response): NetworkException
    550             {
+   551    19x          return NetworkError::Unexpected->exception(request: $request, response: $response, context: [
+   552    19x              'message' => Translator::trans(Messages::NETWORK_RESPONSE_TOO_LARGE, ['limit' => $this->maxResponseBytes]),
+   553    19x          ]);
    554             }
    555
    556             /**
    557              * Build the failure for a response body that threw while it was rewound or read.
    558              *
    559              * @param HttpRequestInterface  $request  The request with its credentials redacted
    560              * @param HttpResponseInterface $response The response whose body failed
    561              * @param string                $class    The class of what the body threw (for example 'RuntimeException')
    562              * @param string                $message  The message of what the body threw (for example 'Connection reset')
    563              *
    564              * @throws InvalidArgumentException If message translation parameters are invalid
    565              * @throws ReflectionException      If exception location capture fails
    566              *
    567              * @return NetworkException A Request failure whose context holds `message` and `exception`
    568              */
    569             private function unreadableBody(
    570                 HttpRequestInterface $request,
    571                 HttpResponseInterface $response,
    572                 string $class,
    573                 string $message,
    574             ): NetworkException {
+   575     4x          return NetworkError::Request->exception(request: $request, response: $response, context: [
+   576     4x              'message' => ErrorText::cut($message),
+   577     4x              'exception' => $class,
+   578     4x          ]);
    579             }
    580         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

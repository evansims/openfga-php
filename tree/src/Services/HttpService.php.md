[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `HttpService.php`

# `src/Services/HttpService.php`

**100.0%** of lines covered: 139 of 139.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Services/HttpService.php) at `693d5ea`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | no change | 100.0% | [#175 fix: name HTTP operations from the route, and describe errors with no message](https://github.com/evansims/openfga-php/pull/175) |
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
     13         use OpenFGA\Network\{RequestManager, RequestManagerInterface, RequestRedactor};
     14         use OpenFGA\Requests\{RequestInterface, StreamedListObjectsRequestInterface};
     15         use OpenFGA\Translation\Translator;
     16         use Override;
     17         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     18         use ReflectionException;
     19         use RuntimeException;
     20         use SensitiveParameter;
     21         use Throwable;
     22
     23         use function array_key_last;
     24         use function array_keys;
     25         use function array_map;
     26         use function array_slice;
     27         use function count;
     28         use function explode;
     29         use function implode;
     30         use function ltrim;
     31         use function min;
     32         use function preg_match;
     33         use function rawurldecode;
     34         use function rtrim;
     35         use function strcmp;
     36         use function strlen;
     37
     38         /**
     39          * Default implementation of HttpServiceInterface.
     40          *
     41          * This implementation delegates to RequestManager for actual HTTP operations,
     42          * providing a clean abstraction layer between the Client and network concerns.
     43          * It emits events for telemetry and observability without direct coupling.
     44          */
     45         final class HttpService implements HttpServiceInterface
     46         {
     47             /**
     48              * The OpenFGA routes, each a pattern for the request path under the base URL with its operation name.
     49              *
     50              * The store and model IDs are the `store` and `model` groups, each exactly one path segment.
     51              */
     52             private const array ROUTES = [
     53                 '#\Astores\z#' => 'stores',
     54                 '#\Astores/(?<store>[^/]*)\z#' => 'stores',
     55                 '#\Astores/(?<store>[^/]*)/authorization-models(?:/(?<model>[^/]*))?\z#' => 'authorizationModels',
     56                 '#\Astores/(?<store>[^/]*)/assertions/(?<model>[^/]*)\z#' => 'assertions',
     57                 '#\Astores/(?<store>[^/]*)/batch-check\z#' => 'batchCheck',
     58                 '#\Astores/(?<store>[^/]*)/changes\z#' => 'listTupleChanges',
     59                 '#\Astores/(?<store>[^/]*)/check\z#' => 'check',
     60                 '#\Astores/(?<store>[^/]*)/expand\z#' => 'expand',
     61                 '#\Astores/(?<store>[^/]*)/list-objects\z#' => 'listObjects',
     62                 '#\Astores/(?<store>[^/]*)/list-users\z#' => 'listUsers',
     63                 '#\Astores/(?<store>[^/]*)/read\z#' => 'readTuples',
     64                 '#\Astores/(?<store>[^/]*)/streamed-list-objects\z#' => 'streamedListObjects',
     65                 '#\Astores/(?<store>[^/]*)/write\z#' => 'writeTuples',
     66                 '#\Astores/(?<store>[^/]*)/access/v1/evaluation\z#' => 'authZenEvaluation',
     67                 '#\Astores/(?<store>[^/]*)/access/v1/evaluations\z#' => 'authZenEvaluations',
     68                 '#\Astores/(?<store>[^/]*)/access/v1/search/action\z#' => 'authZenSearchActions',
     69                 '#\Astores/(?<store>[^/]*)/access/v1/search/resource\z#' => 'authZenSearchResources',
     70                 '#\Astores/(?<store>[^/]*)/access/v1/search/subject\z#' => 'authZenSearchSubjects',
     71                 '#\A\.well-known/authzen-configuration/(?<store>[^/]*)\z#' => 'authZenConfiguration',
     72             ];
     73
     74             /**
     75              * The last HTTP request sent, with its credential headers redacted.
     76              */
     77             private ?HttpRequestInterface $lastRequest = null;
     78
     79             /**
     80              * The response to the last request sent, or null when that request got no response.
     81              */
     82             private ?HttpResponseInterface $lastResponse = null;
     83
     84             /**
     85              * Create a new HttpService instance.
     86              *
     87              * @param RequestManagerInterface       $requestManager   The request manager for handling HTTP operations
     88              * @param EventDispatcherInterface|null $eventDispatcher  Optional event dispatcher for telemetry events
     89              * @param positive-int                  $maxResponseBytes Largest body to read, in bytes (for example 1048576);
     90              *                                                        a streamed list of objects answered with 200 is exempt
     91              */
     92             public function __construct(
     93                 private readonly RequestManagerInterface $requestManager,
     94                 private readonly ?EventDispatcherInterface $eventDispatcher = null,
     95                 private readonly int $maxResponseBytes = 16_777_216,
     96             ) {
+    97   878x      }
     98
     99             /**
    100              * @inheritDoc
    101              */
    102             #[Override]
    103             public function getLastRequest(): ?HttpRequestInterface
    104             {
+   105   392x          return $this->lastRequest;
    106             }
    107
    108             /**
    109              * @inheritDoc
    110              */
    111             #[Override]
    112             public function getLastResponse(): ?HttpResponseInterface
    113             {
+   114    53x          return $this->lastResponse;
    115             }
    116
    117             /**
    118              * @inheritDoc
    119              *
    120              * @throws ClientThrowable          If request processing fails
    121              * @throws InvalidArgumentException If request parameters are invalid
    122              * @throws JsonException            If request serialization fails
    123              * @throws Throwable                If an unexpected error occurs
    124              */
    125             #[Override]
    126             public function send(RequestInterface $request): HttpResponseInterface
    127             {
+   128   816x          $httpRequest = $this->requestManager->request($request);
+   129   739x          $safeRequest = RequestRedactor::request($httpRequest);
+   130   739x          $this->requestSent($safeRequest);
    131
    132                 try {
+   133   738x              $outcome = $this->requestManager->send($httpRequest);
+   134    98x          } catch (Throwable $throwable) {
+   135    98x              $outcome = $throwable;
    136                 }
    137
+   138   738x          $outcome = $this->responseReceived($request, $safeRequest, $outcome);
    139
+   140   738x          if ($outcome instanceof Throwable) {
+   141   121x              throw $outcome;
    142                 }
    143
+   144   621x          return $outcome;
    145             }
    146
    147             /**
    148              * Send a group of requests at once, such as the chunks of a non-transactional write.
    149              *
    150              * Every request is built first, in order, so its Authorization header is fetched or
    151              * refreshed before anything in the group goes out; a throw while building propagates
    152              * and sends nothing. A request sent event fires for each, then all are sent through
    153              * the request manager concurrently, each exactly once and never retried. Each result is
    154              * then handled as send() handles one: its body is held to the response size limit and
    155              * a response received event fires, with the failure for a request that failed. A
    156              * failure belongs to its own request only and is returned, not thrown. Afterwards
    157              * getLastRequest() and getLastResponse() describe the last request in the list.
    158              * Check sendsConcurrently() first.
    159              *
    160              * @internal Only the tuple repository calls this, to send the chunks of a write concurrently
    161              *
    162              * @param list<RequestInterface> $requests The requests to send, in chunk order
    163              *
    164              * @throws ClientThrowable          If a request cannot be built, for example when authentication fails
    165              * @throws InvalidArgumentException If message translation parameters are invalid
    166              * @throws JsonException            If a request body cannot be serialized
    167              * @throws LogicException           If the request manager cannot send concurrently; check sendsConcurrently()
    168              * @throws ReflectionException      If exception location capture fails
    169              * @throws Throwable                If authentication fails unexpectedly while a request is built
    170              *
    171              * @return list<array{HttpRequestInterface, HttpResponseInterface|Throwable}> Each request with its credentials
    172              *                                                                            redacted, paired with its response
    173              *                                                                            or its failure, in request order
    174              */
    175             public function sendAll(array $requests): array
    176             {
+   177    24x          $manager = $this->requestManager;
    178
+   179    24x          if (! $manager instanceof RequestManager || ! $this->sendsConcurrently()) {
+   180     2x              throw new LogicException('sendAll() needs a request manager that sends concurrently.');
    181                 }
    182
+   183    22x          $httpRequests = [];
    184
+   185    22x          foreach ($requests as $request) {
+   186    21x              $httpRequests[] = $manager->request($request);
    187                 }
    188
+   189    21x          $safeRequests = array_map(RequestRedactor::request(...), $httpRequests);
    190
+   191    21x          foreach ($safeRequests as $safeRequest) {
+   192    20x              $this->requestSent($safeRequest);
    193                 }
    194
+   195    21x          $results = [];
    196
+   197    21x          foreach ($manager->sendAll($httpRequests) as $index => $outcome) {
+   198    20x              $results[] = [
+   199    20x                  $safeRequests[$index],
+   200    20x                  $this->responseReceived($requests[$index], $safeRequests[$index], $outcome),
+   201    20x              ];
    202                 }
    203
+   204    21x          return $results;
    205             }
    206
    207             /**
    208              * Tell whether sendAll() can send requests concurrently.
    209              *
    210              * True when the request manager is the SDK's own and its HTTP client implements
    211              * HTTPlug's HttpAsyncClient. A request manager you supply never sends concurrently,
    212              * and neither does one whose HTTP client cannot be discovered.
    213              *
    214              * @internal Only the tuple repository calls this, to choose between send() and sendAll()
    215              *
    216              * @throws InvalidArgumentException If message translation parameters are invalid
    217              * @throws LogicException           If the request manager holds an HTTP client or wrapper of the wrong type
    218              * @throws ReflectionException      If exception location capture fails
    219              *
    220              * @return bool True when sendAll() may be called
    221              */
    222             public function sendsConcurrently(): bool
    223             {
+   224    28x          if (! $this->requestManager instanceof RequestManager) {
+   225     1x              return false;
    226                 }
    227
    228                 try {
+   229    27x              return $this->requestManager->sendsConcurrently();
+   230     1x          } catch (ClientThrowable) {
+   231     1x              return false;
    232                 }
    233             }
    234
    235             /**
    236              * Decode an ID read from one path segment.
    237              *
    238              * @param  string      $segment The encoded segment (for example 'a%2Fb')
    239              * @return string|null The ID (for example 'a/b'), or null for an empty segment
    240              */
    241             private static function pathId(string $segment): ?string
    242             {
+   243   673x          return '' === $segment ? null : rawurldecode($segment);
    244             }
    245
    246             /**
    247              * Accept a response: hold its body to the limit, record it and fire the response received event.
    248              *
    249              * A streamed list of objects answered with 200 is exempt from the limit.
    250              *
    251              * @param RequestInterface      $request     The SDK request the response answers
    252              * @param HttpRequestInterface  $safeRequest The request with its credentials redacted
    253              * @param HttpResponseInterface $response    The response as the request manager returned it
    254              *
    255              * @throws ClientThrowable          If no PSR-17 stream factory is available for a body that cannot be rewound
    256              * @throws InvalidArgumentException If message translation parameters are invalid
    257              * @throws NetworkException         If the body is larger than the limit, or fails while it is rewound or read
    258              * @throws ReflectionException      If exception location capture fails
    259              * @throws Throwable                If an event listener throws
    260              *
    261              * @return HttpResponseInterface The response, whose body reads from its first byte
    262              */
    263             private function accepted(
    264                 RequestInterface $request,
    265                 HttpRequestInterface $safeRequest,
    266                 HttpResponseInterface $response,
    267             ): HttpResponseInterface {
+   268   663x          $this->lastResponse = $response;
    269
+   270   663x          if (! $request instanceof StreamedListObjectsRequestInterface || 200 !== $response->getStatusCode()) {
+   271   649x              $response = $this->limitedResponse($response, $safeRequest);
+   272   628x              $this->lastResponse = $response;
    273                 }
    274
+   275   642x          if ($this->eventDispatcher instanceof EventDispatcherInterface) {
+   276   584x              [$operation, $storeId, $modelId] = $this->route($safeRequest);
    277
+   278   584x              $this->eventDispatcher->dispatch(new HttpResponseReceivedEvent(
+   279   584x                  request: $safeRequest,
+   280   584x                  response: $response,
+   281   584x                  operation: $operation,
+   282   584x                  storeId: $storeId,
+   283   584x                  modelId: $modelId,
+   284   584x              ));
    285                 }
    286
+   287   641x          return $response;
    288             }
    289
    290             /**
    291              * Read the path of the base URL the request manager sends requests under.
    292              *
    293              * Only the SDK's own request manager tells its base URL; for any other the path is unknown.
    294              *
    295              * @return string|null The base URL's path (for example '/fga'), '' when it has none, or null when unknown
    296              */
    297             private function basePath(): ?string
    298             {
+   299   697x          return $this->requestManager instanceof RequestManager ? $this->requestManager->basePath() : null;
    300             }
    301
    302             /**
    303              * Tell whether a Content-Length header declares a body larger than the limit.
    304              *
    305              * Only a value made of digits counts; anything else, including an empty header,
    306              * declares nothing. The comparison is done on the digits, so a value too large
    307              * for an integer still counts as over the limit.
    308              *
    309              * @param string $contentLength The Content-Length header line (for example '2048')
    310              */
    311             private function declaresMoreThanLimit(string $contentLength): bool
    312             {
+   313   649x          if (1 !== preg_match('/\A[0-9]+\z/', $contentLength)) {
+   314   639x              return false;
    315                 }
    316
+   317    10x          $declared = ltrim($contentLength, '0');
+   318    10x          $limit = (string) $this->maxResponseBytes;
    319
+   320    10x          if (strlen($declared) !== strlen($limit)) {
+   321     3x              return strlen($declared) > strlen($limit);
    322                 }
    323
+   324     7x          return 0 < strcmp($declared, $limit);
    325             }
    326
    327             /**
    328              * Check a response body against the limit before anything parses it.
    329              *
    330              * A Content-Length over the limit fails the call without reading the body. Otherwise
    331              * at most one byte more than the limit is read, so a missing or false Content-Length
    332              * cannot lift the limit. The response passed on reads the same bytes from the start:
    333              * its own body rewound when the body is seekable and was read to its end, or else a new
    334              * stream of what was read, so a read that comes back empty before the end cannot hand
    335              * the parser more than was counted.
    336              *
    337              * When the body throws while it is rewound or read, the call fails with a Request
    338              * failure that carries this response, the stream exception's class name and its
    339              * message cut to 8 KiB, and not the stream exception itself.
    340              *
    341              * @param HttpResponseInterface $response The response as the HTTP client returned it
    342              * @param HttpRequestInterface  $request  The request with its credentials redacted, for the exception
    343              *
    344              * @throws ClientThrowable          If no PSR-17 stream factory is available for a body that cannot be rewound
    345              * @throws InvalidArgumentException If message translation parameters are invalid
    346              * @throws NetworkException         If the body is larger than the limit, or fails while it is rewound or read
    347              * @throws ReflectionException      If exception location capture fails
    348              *
    349              * @return HttpResponseInterface A response whose body reads from its first byte
    350              */
    351             private function limitedResponse(
    352                 HttpResponseInterface $response,
    353                 HttpRequestInterface $request,
    354             ): HttpResponseInterface {
+   355   649x          if ($this->declaresMoreThanLimit($response->getHeaderLine('Content-Length'))) {
+   356     5x              throw $this->responseTooLarge($request, $response);
    357                 }
    358
    359                 try {
+   360   644x              [$content, $rewound] = $this->readBody($response);
+   361     5x          } catch (Throwable $throwable) {
+   362     5x              throw $this->unreadableBody($request, $response, $throwable::class, $throwable->getMessage());
    363                 }
    364
+   365   640x          if (strlen($content) > $this->maxResponseBytes) {
+   366    14x              throw $this->responseTooLarge($request, $response);
    367                 }
    368
+   369   628x          if ($rewound) {
+   370   625x              return $response;
    371                 }
    372
+   373     3x          return $response->withBody($this->requestManager->getHttpStreamFactory()->createStream($content));
    374             }
    375
    376             /**
    377              * Read a body from its start up to one byte more than the limit.
    378              *
    379              * A seekable body is rewound first. When what was read fits the limit and the body is
    380              * seekable and at its end, it is rewound again, so the response can be passed on as it is.
    381              *
    382              * @param HttpResponseInterface $response The response whose body is read
    383              *
    384              * @throws RuntimeException If the body cannot be read or rewound
    385              *
    386              * @return array{string, bool} What was read, and whether the body was rewound after it
    387              */
    388             private function readBody(HttpResponseInterface $response): array
    389             {
+   390   644x          $body = $response->getBody();
    391
+   392   644x          if ($body->isSeekable()) {
+   393   640x              $body->rewind();
    394                 }
    395
+   396   643x          $content = '';
    397
+   398   643x          while (! $body->eof() && strlen($content) <= $this->maxResponseBytes) {
+   399   625x              $chunk = $body->read(min(8192, $this->maxResponseBytes + 1 - strlen($content)));
    400
+   401   623x              if ('' === $chunk) {
+   402   250x                  break;
    403                     }
    404
+   405   377x              $content .= $chunk;
    406                 }
    407
+   408   640x          if (strlen($content) <= $this->maxResponseBytes && $body->isSeekable() && $body->eof()) {
+   409   625x              $body->rewind();
    410
+   411   625x              return [$content, true];
    412                 }
    413
+   414    17x          return [$content, false];
    415             }
    416
    417             /**
    418              * Record a request as the last one sent and fire its request sent event.
    419              *
    420              * @param HttpRequestInterface $safeRequest The request with its credentials redacted
    421              *
    422              * @throws Throwable If an event listener throws
    423              */
    424             private function requestSent(HttpRequestInterface $safeRequest): void
    425             {
+   426   759x          $this->lastRequest = $safeRequest;
+   427   759x          $this->lastResponse = null;
    428
+   429   759x          if (! $this->eventDispatcher instanceof EventDispatcherInterface) {
+   430    62x              return;
    431                 }
    432
+   433   697x          [$operation, $storeId, $modelId] = $this->route($safeRequest);
    434
+   435   697x          $this->eventDispatcher->dispatch(new HttpRequestSentEvent(
+   436   697x              request: $safeRequest,
+   437   697x              operation: $operation,
+   438   697x              storeId: $storeId,
+   439   697x              modelId: $modelId,
+   440   697x          ));
    441             }
    442
    443             /**
    444              * Handle what came back for a request as send() does, returning a failure instead of throwing it.
    445              *
    446              * The request becomes the last one. A response is accepted: its body is held to the limit
    447              * and the response received event fires. A failure, including one raised while the response
    448              * was accepted, fires the response received event with that failure; the last response is
    449              * then the one a NetworkException carries, if any.
    450              *
    451              * @param  RequestInterface                $request     The SDK request that was sent
    452              * @param  HttpRequestInterface            $safeRequest The request with its credentials redacted
    453              * @param  HttpResponseInterface|Throwable $outcome     The response, or what sending the request threw
    454              * @return HttpResponseInterface|Throwable The response to pass on, or the failure to report
    455              */
    456             private function responseReceived(
    457                 RequestInterface $request,
    458                 HttpRequestInterface $safeRequest,
    459                 HttpResponseInterface | Throwable $outcome,
    460             ): HttpResponseInterface | Throwable {
+   461   758x          $this->lastRequest = $safeRequest;
+   462   758x          $this->lastResponse = null;
    463
+   464   758x          if ($outcome instanceof HttpResponseInterface) {
    465                     try {
+   466   663x                  return $this->accepted($request, $safeRequest, $outcome);
+   467    26x              } catch (Throwable $throwable) {
+   468    26x                  $outcome = $throwable;
    469                     }
    470                 }
    471
+   472   126x          if ($outcome instanceof NetworkException && $outcome->response() instanceof HttpResponseInterface) {
+   473    24x              $this->lastResponse = $outcome->response();
    474                 }
    475
+   476   126x          if (! $this->eventDispatcher instanceof EventDispatcherInterface) {
+   477     8x              return $outcome;
    478                 }
    479
+   480   118x          [$operation, $storeId, $modelId] = $this->route($safeRequest);
    481
    482                 try {
+   483   118x              $this->eventDispatcher->dispatch(new HttpResponseReceivedEvent(
+   484   118x                  request: $safeRequest,
+   485   118x                  response: $this->lastResponse,
+   486   118x                  exception: $outcome,
+   487   118x                  operation: $operation,
+   488   118x                  storeId: $storeId,
+   489   118x                  modelId: $modelId,
+   490   118x              ));
+   491     2x          } catch (Throwable $throwable) {
+   492     2x              return $throwable;
    493                 }
    494
+   495   116x          return $outcome;
    496             }
    497
    498             /**
    499              * Build the failure for a response body larger than the limit.
    500              *
    501              * @param HttpRequestInterface  $request  The request with its credentials redacted
    502              * @param HttpResponseInterface $response The response whose body is too large
    503              *
    504              * @throws InvalidArgumentException If message translation parameters are invalid
    505              * @throws ReflectionException      If exception location capture fails
    506              *
    507              * @return NetworkException An Unexpected failure whose context message names the limit
    508              */
    509             private function responseTooLarge(HttpRequestInterface $request, HttpResponseInterface $response): NetworkException
    510             {
+   511    19x          return NetworkError::Unexpected->exception(request: $request, response: $response, context: [
+   512    19x              'message' => Translator::trans(Messages::NETWORK_RESPONSE_TOO_LARGE, ['limit' => $this->maxResponseBytes]),
+   513    19x          ]);
    514             }
    515
    516             /**
    517              * Name the operation a request addresses, with the store and model IDs its path holds.
    518              *
    519              * Only the request path under the base URL's path is matched, and it must match an OpenFGA
    520              * route exactly, so neither the host nor the base path can rename the operation or supply
    521              * an ID. When the base URL's path is unknown, the longest suffix of the path that matches a
    522              * route exactly names it. An empty ID is reported as null.
    523              *
    524              * @param  HttpRequestInterface                    $request The request with its credentials redacted
    525              * @return array{string, string|null, string|null} The operation name (for example 'readTuples', or 'unknown'),
    526              *                                                 the store ID and the model ID, decoded
    527              */
    528             private function route(HttpRequestInterface $request): array
    529             {
+   530   697x          foreach ($this->routeCandidates($request->getUri()->getPath()) as $path) {
+   531   696x              foreach (self::ROUTES as $pattern => $operation) {
+   532   696x                  if (1 === preg_match($pattern, $path, $matches)) {
+   533   673x                      return [$operation, self::pathId($matches['store'] ?? ''), self::pathId($matches['model'] ?? '')];
    534                         }
    535                     }
    536                 }
    537
+   538    24x          return ['unknown', null, null];
    539             }
    540
    541             /**
    542              * List the parts of a request path that may be its route, in the order they are tried.
    543              *
    544              * With the base URL's path known, the only candidate is the path under it: the request
    545              * manager sends each request to the base URL followed by its route, so the path starts
    546              * with the segments of the base URL's path, compared decoded, and a path that does not
    547              * has no candidate. With it unknown, as for a request manager you supply, every suffix
    548              * that starts at a segment boundary is a candidate, longest first, so a route under a
    549              * prefix still resolves; a path that ends in `stores` is the stores route alone, because
    550              * a prefix such as '/fga/stores' cannot be told from a store ID. Empty segments at the
    551              * start of a candidate are dropped.
    552              *
    553              * @param  string       $path The request path (for example '/fga/stores/01J/check' under 'https://gw.example/fga')
    554              * @return list<string> The candidate routes (for example ['stores/01J/check'])
    555              */
    556             private function routeCandidates(string $path): array
    557             {
+   558   697x          $segments = explode('/', $path);
+   559   697x          $basePath = $this->basePath();
    560
+   561   697x          if (null === $basePath) {
+   562    38x              if ('stores' === $segments[array_key_last($segments)]) {
+   563     5x                  return ['stores'];
    564                     }
    565
+   566    33x              $candidates = [];
    567
+   568    33x              foreach (array_keys($segments) as $start) {
+   569    33x                  $candidates[] = ltrim(implode('/', array_slice($segments, $start)), '/');
    570                     }
    571
+   572    33x              return $candidates;
    573                 }
    574
+   575   659x          $base = explode('/', rtrim($basePath, '/'));
+   576   659x          $prefix = array_slice($segments, 0, count($base));
    577
+   578   659x          if (array_map(rawurldecode(...), $prefix) !== array_map(rawurldecode(...), $base)) {
+   579     1x              return [];
    580                 }
    581
+   582   658x          return [ltrim(implode('/', array_slice($segments, count($base))), '/')];
    583             }
    584
    585             /**
    586              * Build the failure for a response body that threw while it was rewound or read.
    587              *
    588              * @param HttpRequestInterface  $request  The request with its credentials redacted
    589              * @param HttpResponseInterface $response The response whose body failed
    590              * @param string                $class    The class of what the body threw (for example 'RuntimeException')
    591              * @param string                $message  The message of what the body threw (for example 'Connection reset')
    592              *
    593              * @throws InvalidArgumentException If message translation parameters are invalid
    594              * @throws ReflectionException      If exception location capture fails
    595              *
    596              * @return NetworkException A Request failure whose context holds `message` and `exception`
    597              */
    598             private function unreadableBody(
    599                 HttpRequestInterface $request,
    600                 HttpResponseInterface $response,
    601                 string $class,
    602                 #[SensitiveParameter]
    603                 string $message,
    604             ): NetworkException {
+   605     5x          return NetworkError::Request->exception(request: $request, response: $response, context: [
+   606     5x              'message' => RequestRedactor::failureText($message, (string) $request->getUri()),
+   607     5x              'exception' => $class,
+   608     5x          ]);
    609             }
    610         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

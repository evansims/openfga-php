[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `HttpService.php`

# `src/Services/HttpService.php`

**100.0%** of lines covered: 139 of 139.

[View on GitHub](https://github.com/evansims/openfga-php/blob/ce7156f901bbe67b6e38e62557bc5abd44cbb4e1/src/Services/HttpService.php) at `ce7156f`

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
     13         use OpenFGA\Network\{ErrorText, RequestManager, RequestManagerInterface, RequestRedactor};
     14         use OpenFGA\Requests\{RequestInterface, StreamedListObjectsRequestInterface};
     15         use OpenFGA\Translation\Translator;
     16         use Override;
     17         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     18         use ReflectionException;
     19         use RuntimeException;
     20         use Throwable;
     21
     22         use function array_key_last;
     23         use function array_keys;
     24         use function array_map;
     25         use function array_slice;
     26         use function count;
     27         use function explode;
     28         use function implode;
     29         use function ltrim;
     30         use function min;
     31         use function preg_match;
     32         use function rawurldecode;
     33         use function rtrim;
     34         use function strcmp;
     35         use function strlen;
     36
     37         /**
     38          * Default implementation of HttpServiceInterface.
     39          *
     40          * This implementation delegates to RequestManager for actual HTTP operations,
     41          * providing a clean abstraction layer between the Client and network concerns.
     42          * It emits events for telemetry and observability without direct coupling.
     43          */
     44         final class HttpService implements HttpServiceInterface
     45         {
     46             /**
     47              * The OpenFGA routes, each a pattern for the request path under the base URL with its operation name.
     48              *
     49              * The store and model IDs are the `store` and `model` groups, each exactly one path segment.
     50              */
     51             private const array ROUTES = [
     52                 '#\Astores\z#' => 'stores',
     53                 '#\Astores/(?<store>[^/]*)\z#' => 'stores',
     54                 '#\Astores/(?<store>[^/]*)/authorization-models(?:/(?<model>[^/]*))?\z#' => 'authorizationModels',
     55                 '#\Astores/(?<store>[^/]*)/assertions/(?<model>[^/]*)\z#' => 'assertions',
     56                 '#\Astores/(?<store>[^/]*)/batch-check\z#' => 'batchCheck',
     57                 '#\Astores/(?<store>[^/]*)/changes\z#' => 'listTupleChanges',
     58                 '#\Astores/(?<store>[^/]*)/check\z#' => 'check',
     59                 '#\Astores/(?<store>[^/]*)/expand\z#' => 'expand',
     60                 '#\Astores/(?<store>[^/]*)/list-objects\z#' => 'listObjects',
     61                 '#\Astores/(?<store>[^/]*)/list-users\z#' => 'listUsers',
     62                 '#\Astores/(?<store>[^/]*)/read\z#' => 'readTuples',
     63                 '#\Astores/(?<store>[^/]*)/streamed-list-objects\z#' => 'streamedListObjects',
     64                 '#\Astores/(?<store>[^/]*)/write\z#' => 'writeTuples',
     65                 '#\Astores/(?<store>[^/]*)/access/v1/evaluation\z#' => 'authZenEvaluation',
     66                 '#\Astores/(?<store>[^/]*)/access/v1/evaluations\z#' => 'authZenEvaluations',
     67                 '#\Astores/(?<store>[^/]*)/access/v1/search/action\z#' => 'authZenSearchActions',
     68                 '#\Astores/(?<store>[^/]*)/access/v1/search/resource\z#' => 'authZenSearchResources',
     69                 '#\Astores/(?<store>[^/]*)/access/v1/search/subject\z#' => 'authZenSearchSubjects',
     70                 '#\A\.well-known/authzen-configuration/(?<store>[^/]*)\z#' => 'authZenConfiguration',
     71             ];
     72
     73             /**
     74              * The last HTTP request sent, with its credential headers redacted.
     75              */
     76             private ?HttpRequestInterface $lastRequest = null;
     77
     78             /**
     79              * The response to the last request sent, or null when that request got no response.
     80              */
     81             private ?HttpResponseInterface $lastResponse = null;
     82
     83             /**
     84              * Create a new HttpService instance.
     85              *
     86              * @param RequestManagerInterface       $requestManager   The request manager for handling HTTP operations
     87              * @param EventDispatcherInterface|null $eventDispatcher  Optional event dispatcher for telemetry events
     88              * @param positive-int                  $maxResponseBytes Largest body to read, in bytes (for example 1048576);
     89              *                                                        a streamed list of objects answered with 200 is exempt
     90              */
     91             public function __construct(
     92                 private readonly RequestManagerInterface $requestManager,
     93                 private readonly ?EventDispatcherInterface $eventDispatcher = null,
     94                 private readonly int $maxResponseBytes = 16_777_216,
     95             ) {
+    96   808x      }
     97
     98             /**
     99              * @inheritDoc
    100              */
    101             #[Override]
    102             public function getLastRequest(): ?HttpRequestInterface
    103             {
+   104   341x          return $this->lastRequest;
    105             }
    106
    107             /**
    108              * @inheritDoc
    109              */
    110             #[Override]
    111             public function getLastResponse(): ?HttpResponseInterface
    112             {
+   113    52x          return $this->lastResponse;
    114             }
    115
    116             /**
    117              * @inheritDoc
    118              *
    119              * @throws ClientThrowable          If request processing fails
    120              * @throws InvalidArgumentException If request parameters are invalid
    121              * @throws JsonException            If request serialization fails
    122              * @throws Throwable                If an unexpected error occurs
    123              */
    124             #[Override]
    125             public function send(RequestInterface $request): HttpResponseInterface
    126             {
+   127   746x          $httpRequest = $this->requestManager->request($request);
+   128   685x          $safeRequest = RequestRedactor::request($httpRequest);
+   129   685x          $this->requestSent($safeRequest);
    130
    131                 try {
+   132   684x              $outcome = $this->requestManager->send($httpRequest);
+   133    95x          } catch (Throwable $throwable) {
+   134    95x              $outcome = $throwable;
    135                 }
    136
+   137   684x          $outcome = $this->responseReceived($request, $safeRequest, $outcome);
    138
+   139   684x          if ($outcome instanceof Throwable) {
+   140   117x              throw $outcome;
    141                 }
    142
+   143   570x          return $outcome;
    144             }
    145
    146             /**
    147              * Send a group of requests at once, such as the chunks of a non-transactional write.
    148              *
    149              * Every request is built first, in order, so its Authorization header is fetched or
    150              * refreshed before anything in the group goes out; a throw while building propagates
    151              * and sends nothing. A request sent event fires for each, then all are sent through
    152              * the request manager concurrently, each exactly once and never retried. Each result is
    153              * then handled as send() handles one: its body is held to the response size limit and
    154              * a response received event fires, with the failure for a request that failed. A
    155              * failure belongs to its own request only and is returned, not thrown. Afterwards
    156              * getLastRequest() and getLastResponse() describe the last request in the list.
    157              * Check sendsConcurrently() first.
    158              *
    159              * @internal Only the tuple repository calls this, to send the chunks of a write concurrently
    160              *
    161              * @param list<RequestInterface> $requests The requests to send, in chunk order
    162              *
    163              * @throws ClientThrowable          If a request cannot be built, for example when authentication fails
    164              * @throws InvalidArgumentException If message translation parameters are invalid
    165              * @throws JsonException            If a request body cannot be serialized
    166              * @throws LogicException           If the request manager cannot send concurrently; check sendsConcurrently()
    167              * @throws ReflectionException      If exception location capture fails
    168              * @throws Throwable                If authentication fails unexpectedly while a request is built
    169              *
    170              * @return list<array{HttpRequestInterface, HttpResponseInterface|Throwable}> Each request with its credentials
    171              *                                                                            redacted, paired with its response
    172              *                                                                            or its failure, in request order
    173              */
    174             public function sendAll(array $requests): array
    175             {
+   176    24x          $manager = $this->requestManager;
    177
+   178    24x          if (! $manager instanceof RequestManager || ! $this->sendsConcurrently()) {
+   179     2x              throw new LogicException('sendAll() needs a request manager that sends concurrently.');
    180                 }
    181
+   182    22x          $httpRequests = [];
    183
+   184    22x          foreach ($requests as $request) {
+   185    21x              $httpRequests[] = $manager->request($request);
    186                 }
    187
+   188    21x          $safeRequests = array_map(RequestRedactor::request(...), $httpRequests);
    189
+   190    21x          foreach ($safeRequests as $safeRequest) {
+   191    20x              $this->requestSent($safeRequest);
    192                 }
    193
+   194    21x          $results = [];
    195
+   196    21x          foreach ($manager->sendAll($httpRequests) as $index => $outcome) {
+   197    20x              $results[] = [
+   198    20x                  $safeRequests[$index],
+   199    20x                  $this->responseReceived($requests[$index], $safeRequests[$index], $outcome),
+   200    20x              ];
    201                 }
    202
+   203    21x          return $results;
    204             }
    205
    206             /**
    207              * Tell whether sendAll() can send requests concurrently.
    208              *
    209              * True when the request manager is the SDK's own and its HTTP client implements
    210              * HTTPlug's HttpAsyncClient. A request manager you supply never sends concurrently,
    211              * and neither does one whose HTTP client cannot be discovered.
    212              *
    213              * @internal Only the tuple repository calls this, to choose between send() and sendAll()
    214              *
    215              * @throws InvalidArgumentException If message translation parameters are invalid
    216              * @throws LogicException           If the request manager holds an HTTP client or wrapper of the wrong type
    217              * @throws ReflectionException      If exception location capture fails
    218              *
    219              * @return bool True when sendAll() may be called
    220              */
    221             public function sendsConcurrently(): bool
    222             {
+   223    28x          if (! $this->requestManager instanceof RequestManager) {
+   224     1x              return false;
    225                 }
    226
    227                 try {
+   228    27x              return $this->requestManager->sendsConcurrently();
+   229     1x          } catch (ClientThrowable) {
+   230     1x              return false;
    231                 }
    232             }
    233
    234             /**
    235              * Decode an ID read from one path segment.
    236              *
    237              * @param  string      $segment The encoded segment (for example 'a%2Fb')
    238              * @return string|null The ID (for example 'a/b'), or null for an empty segment
    239              */
    240             private static function pathId(string $segment): ?string
    241             {
+   242   619x          return '' === $segment ? null : rawurldecode($segment);
    243             }
    244
    245             /**
    246              * Accept a response: hold its body to the limit, record it and fire the response received event.
    247              *
    248              * A streamed list of objects answered with 200 is exempt from the limit.
    249              *
    250              * @param RequestInterface      $request     The SDK request the response answers
    251              * @param HttpRequestInterface  $safeRequest The request with its credentials redacted
    252              * @param HttpResponseInterface $response    The response as the request manager returned it
    253              *
    254              * @throws ClientThrowable          If no PSR-17 stream factory is available for a body that cannot be rewound
    255              * @throws InvalidArgumentException If message translation parameters are invalid
    256              * @throws NetworkException         If the body is larger than the limit, or fails while it is rewound or read
    257              * @throws ReflectionException      If exception location capture fails
    258              * @throws Throwable                If an event listener throws
    259              *
    260              * @return HttpResponseInterface The response, whose body reads from its first byte
    261              */
    262             private function accepted(
    263                 RequestInterface $request,
    264                 HttpRequestInterface $safeRequest,
    265                 HttpResponseInterface $response,
    266             ): HttpResponseInterface {
+   267   611x          $this->lastResponse = $response;
    268
+   269   611x          if (! $request instanceof StreamedListObjectsRequestInterface || 200 !== $response->getStatusCode()) {
+   270   600x              $response = $this->limitedResponse($response, $safeRequest);
+   271   580x              $this->lastResponse = $response;
    272                 }
    273
+   274   591x          if ($this->eventDispatcher instanceof EventDispatcherInterface) {
+   275   533x              [$operation, $storeId, $modelId] = $this->route($safeRequest);
    276
+   277   533x              $this->eventDispatcher->dispatch(new HttpResponseReceivedEvent(
+   278   533x                  request: $safeRequest,
+   279   533x                  response: $response,
+   280   533x                  operation: $operation,
+   281   533x                  storeId: $storeId,
+   282   533x                  modelId: $modelId,
+   283   533x              ));
    284                 }
    285
+   286   590x          return $response;
    287             }
    288
    289             /**
    290              * Read the path of the base URL the request manager sends requests under.
    291              *
    292              * Only the SDK's own request manager tells its base URL; for any other the path is unknown.
    293              *
    294              * @return string|null The base URL's path (for example '/fga'), '' when it has none, or null when unknown
    295              */
    296             private function basePath(): ?string
    297             {
+   298   643x          return $this->requestManager instanceof RequestManager ? $this->requestManager->basePath() : null;
    299             }
    300
    301             /**
    302              * Tell whether a Content-Length header declares a body larger than the limit.
    303              *
    304              * Only a value made of digits counts; anything else, including an empty header,
    305              * declares nothing. The comparison is done on the digits, so a value too large
    306              * for an integer still counts as over the limit.
    307              *
    308              * @param string $contentLength The Content-Length header line (for example '2048')
    309              */
    310             private function declaresMoreThanLimit(string $contentLength): bool
    311             {
+   312   600x          if (1 !== preg_match('/\A[0-9]+\z/', $contentLength)) {
+   313   590x              return false;
    314                 }
    315
+   316    10x          $declared = ltrim($contentLength, '0');
+   317    10x          $limit = (string) $this->maxResponseBytes;
    318
+   319    10x          if (strlen($declared) !== strlen($limit)) {
+   320     3x              return strlen($declared) > strlen($limit);
    321                 }
    322
+   323     7x          return 0 < strcmp($declared, $limit);
    324             }
    325
    326             /**
    327              * Check a response body against the limit before anything parses it.
    328              *
    329              * A Content-Length over the limit fails the call without reading the body. Otherwise
    330              * at most one byte more than the limit is read, so a missing or false Content-Length
    331              * cannot lift the limit. The response passed on reads the same bytes from the start:
    332              * its own body rewound when the body is seekable and was read to its end, or else a new
    333              * stream of what was read, so a read that comes back empty before the end cannot hand
    334              * the parser more than was counted.
    335              *
    336              * When the body throws while it is rewound or read, the call fails with a Request
    337              * failure that carries this response, the stream exception's class name and its
    338              * message cut to 8 KiB, and not the stream exception itself.
    339              *
    340              * @param HttpResponseInterface $response The response as the HTTP client returned it
    341              * @param HttpRequestInterface  $request  The request with its credentials redacted, for the exception
    342              *
    343              * @throws ClientThrowable          If no PSR-17 stream factory is available for a body that cannot be rewound
    344              * @throws InvalidArgumentException If message translation parameters are invalid
    345              * @throws NetworkException         If the body is larger than the limit, or fails while it is rewound or read
    346              * @throws ReflectionException      If exception location capture fails
    347              *
    348              * @return HttpResponseInterface A response whose body reads from its first byte
    349              */
    350             private function limitedResponse(
    351                 HttpResponseInterface $response,
    352                 HttpRequestInterface $request,
    353             ): HttpResponseInterface {
+   354   600x          if ($this->declaresMoreThanLimit($response->getHeaderLine('Content-Length'))) {
+   355     5x              throw $this->responseTooLarge($request, $response);
    356                 }
    357
    358                 try {
+   359   595x              [$content, $rewound] = $this->readBody($response);
+   360     4x          } catch (Throwable $throwable) {
+   361     4x              throw $this->unreadableBody($request, $response, $throwable::class, $throwable->getMessage());
    362                 }
    363
+   364   592x          if (strlen($content) > $this->maxResponseBytes) {
+   365    14x              throw $this->responseTooLarge($request, $response);
    366                 }
    367
+   368   580x          if ($rewound) {
+   369   578x              return $response;
    370                 }
    371
+   372     2x          return $response->withBody($this->requestManager->getHttpStreamFactory()->createStream($content));
    373             }
    374
    375             /**
    376              * Read a body from its start up to one byte more than the limit.
    377              *
    378              * A seekable body is rewound first. When what was read fits the limit and the body is
    379              * seekable and at its end, it is rewound again, so the response can be passed on as it is.
    380              *
    381              * @param HttpResponseInterface $response The response whose body is read
    382              *
    383              * @throws RuntimeException If the body cannot be read or rewound
    384              *
    385              * @return array{string, bool} What was read, and whether the body was rewound after it
    386              */
    387             private function readBody(HttpResponseInterface $response): array
    388             {
+   389   595x          $body = $response->getBody();
    390
+   391   595x          if ($body->isSeekable()) {
+   392   593x              $body->rewind();
    393                 }
    394
+   395   594x          $content = '';
    396
+   397   594x          while (! $body->eof() && strlen($content) <= $this->maxResponseBytes) {
+   398   577x              $chunk = $body->read(min(8192, $this->maxResponseBytes + 1 - strlen($content)));
    399
+   400   576x              if ('' === $chunk) {
+   401   248x                  break;
    402                     }
    403
+   404   331x              $content .= $chunk;
    405                 }
    406
+   407   592x          if (strlen($content) <= $this->maxResponseBytes && $body->isSeekable() && $body->eof()) {
+   408   578x              $body->rewind();
    409
+   410   578x              return [$content, true];
    411                 }
    412
+   413    16x          return [$content, false];
    414             }
    415
    416             /**
    417              * Record a request as the last one sent and fire its request sent event.
    418              *
    419              * @param HttpRequestInterface $safeRequest The request with its credentials redacted
    420              *
    421              * @throws Throwable If an event listener throws
    422              */
    423             private function requestSent(HttpRequestInterface $safeRequest): void
    424             {
+   425   705x          $this->lastRequest = $safeRequest;
+   426   705x          $this->lastResponse = null;
    427
+   428   705x          if (! $this->eventDispatcher instanceof EventDispatcherInterface) {
+   429    62x              return;
    430                 }
    431
+   432   643x          [$operation, $storeId, $modelId] = $this->route($safeRequest);
    433
+   434   643x          $this->eventDispatcher->dispatch(new HttpRequestSentEvent(
+   435   643x              request: $safeRequest,
+   436   643x              operation: $operation,
+   437   643x              storeId: $storeId,
+   438   643x              modelId: $modelId,
+   439   643x          ));
    440             }
    441
    442             /**
    443              * Handle what came back for a request as send() does, returning a failure instead of throwing it.
    444              *
    445              * The request becomes the last one. A response is accepted: its body is held to the limit
    446              * and the response received event fires. A failure, including one raised while the response
    447              * was accepted, fires the response received event with that failure; the last response is
    448              * then the one a NetworkException carries, if any.
    449              *
    450              * @param  RequestInterface                $request     The SDK request that was sent
    451              * @param  HttpRequestInterface            $safeRequest The request with its credentials redacted
    452              * @param  HttpResponseInterface|Throwable $outcome     The response, or what sending the request threw
    453              * @return HttpResponseInterface|Throwable The response to pass on, or the failure to report
    454              */
    455             private function responseReceived(
    456                 RequestInterface $request,
    457                 HttpRequestInterface $safeRequest,
    458                 HttpResponseInterface | Throwable $outcome,
    459             ): HttpResponseInterface | Throwable {
+   460   704x          $this->lastRequest = $safeRequest;
+   461   704x          $this->lastResponse = null;
    462
+   463   704x          if ($outcome instanceof HttpResponseInterface) {
    464                     try {
+   465   611x                  return $this->accepted($request, $safeRequest, $outcome);
+   466    25x              } catch (Throwable $throwable) {
+   467    25x                  $outcome = $throwable;
    468                     }
    469                 }
    470
+   471   122x          if ($outcome instanceof NetworkException && $outcome->response() instanceof HttpResponseInterface) {
+   472    23x              $this->lastResponse = $outcome->response();
    473                 }
    474
+   475   122x          if (! $this->eventDispatcher instanceof EventDispatcherInterface) {
+   476     8x              return $outcome;
    477                 }
    478
+   479   114x          [$operation, $storeId, $modelId] = $this->route($safeRequest);
    480
    481                 try {
+   482   114x              $this->eventDispatcher->dispatch(new HttpResponseReceivedEvent(
+   483   114x                  request: $safeRequest,
+   484   114x                  response: $this->lastResponse,
+   485   114x                  exception: $outcome,
+   486   114x                  operation: $operation,
+   487   114x                  storeId: $storeId,
+   488   114x                  modelId: $modelId,
+   489   114x              ));
+   490     2x          } catch (Throwable $throwable) {
+   491     2x              return $throwable;
    492                 }
    493
+   494   112x          return $outcome;
    495             }
    496
    497             /**
    498              * Build the failure for a response body larger than the limit.
    499              *
    500              * @param HttpRequestInterface  $request  The request with its credentials redacted
    501              * @param HttpResponseInterface $response The response whose body is too large
    502              *
    503              * @throws InvalidArgumentException If message translation parameters are invalid
    504              * @throws ReflectionException      If exception location capture fails
    505              *
    506              * @return NetworkException An Unexpected failure whose context message names the limit
    507              */
    508             private function responseTooLarge(HttpRequestInterface $request, HttpResponseInterface $response): NetworkException
    509             {
+   510    19x          return NetworkError::Unexpected->exception(request: $request, response: $response, context: [
+   511    19x              'message' => Translator::trans(Messages::NETWORK_RESPONSE_TOO_LARGE, ['limit' => $this->maxResponseBytes]),
+   512    19x          ]);
    513             }
    514
    515             /**
    516              * Name the operation a request addresses, with the store and model IDs its path holds.
    517              *
    518              * Only the request path under the base URL's path is matched, and it must match an OpenFGA
    519              * route exactly, so neither the host nor the base path can rename the operation or supply
    520              * an ID. When the base URL's path is unknown, the longest suffix of the path that matches a
    521              * route exactly names it. An empty ID is reported as null.
    522              *
    523              * @param  HttpRequestInterface                    $request The request with its credentials redacted
    524              * @return array{string, string|null, string|null} The operation name (for example 'readTuples', or 'unknown'),
    525              *                                                 the store ID and the model ID, decoded
    526              */
    527             private function route(HttpRequestInterface $request): array
    528             {
+   529   643x          foreach ($this->routeCandidates($request->getUri()->getPath()) as $path) {
+   530   642x              foreach (self::ROUTES as $pattern => $operation) {
+   531   642x                  if (1 === preg_match($pattern, $path, $matches)) {
+   532   619x                      return [$operation, self::pathId($matches['store'] ?? ''), self::pathId($matches['model'] ?? '')];
    533                         }
    534                     }
    535                 }
    536
+   537    24x          return ['unknown', null, null];
    538             }
    539
    540             /**
    541              * List the parts of a request path that may be its route, in the order they are tried.
    542              *
    543              * With the base URL's path known, the only candidate is the path under it: the request
    544              * manager sends each request to the base URL followed by its route, so the path starts
    545              * with the segments of the base URL's path, compared decoded, and a path that does not
    546              * has no candidate. With it unknown, as for a request manager you supply, every suffix
    547              * that starts at a segment boundary is a candidate, longest first, so a route under a
    548              * prefix still resolves; a path that ends in `stores` is the stores route alone, because
    549              * a prefix such as '/fga/stores' cannot be told from a store ID. Empty segments at the
    550              * start of a candidate are dropped.
    551              *
    552              * @param  string       $path The request path (for example '/fga/stores/01J/check' under 'https://gw.example/fga')
    553              * @return list<string> The candidate routes (for example ['stores/01J/check'])
    554              */
    555             private function routeCandidates(string $path): array
    556             {
+   557   643x          $segments = explode('/', $path);
+   558   643x          $basePath = $this->basePath();
    559
+   560   643x          if (null === $basePath) {
+   561    38x              if ('stores' === $segments[array_key_last($segments)]) {
+   562     5x                  return ['stores'];
    563                     }
    564
+   565    33x              $candidates = [];
    566
+   567    33x              foreach (array_keys($segments) as $start) {
+   568    33x                  $candidates[] = ltrim(implode('/', array_slice($segments, $start)), '/');
    569                     }
    570
+   571    33x              return $candidates;
    572                 }
    573
+   574   605x          $base = explode('/', rtrim($basePath, '/'));
+   575   605x          $prefix = array_slice($segments, 0, count($base));
    576
+   577   605x          if (array_map(rawurldecode(...), $prefix) !== array_map(rawurldecode(...), $base)) {
+   578     1x              return [];
    579                 }
    580
+   581   604x          return [ltrim(implode('/', array_slice($segments, count($base))), '/')];
    582             }
    583
    584             /**
    585              * Build the failure for a response body that threw while it was rewound or read.
    586              *
    587              * @param HttpRequestInterface  $request  The request with its credentials redacted
    588              * @param HttpResponseInterface $response The response whose body failed
    589              * @param string                $class    The class of what the body threw (for example 'RuntimeException')
    590              * @param string                $message  The message of what the body threw (for example 'Connection reset')
    591              *
    592              * @throws InvalidArgumentException If message translation parameters are invalid
    593              * @throws ReflectionException      If exception location capture fails
    594              *
    595              * @return NetworkException A Request failure whose context holds `message` and `exception`
    596              */
    597             private function unreadableBody(
    598                 HttpRequestInterface $request,
    599                 HttpResponseInterface $response,
    600                 string $class,
    601                 string $message,
    602             ): NetworkException {
+   603     4x          return NetworkError::Request->exception(request: $request, response: $response, context: [
+   604     4x              'message' => ErrorText::cut($message),
+   605     4x              'exception' => $class,
+   606     4x          ]);
    607             }
    608         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `HttpService.php`

# `src/Services/HttpService.php`

**100.0%** of lines covered: 155 of 155.

[View on GitHub](https://github.com/evansims/openfga-php/blob/8352251b8c127e6a5a3ce16f39105a971ec8e7e1/src/Services/HttpService.php) at `8352251`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-23 | no change | 100.0% | [#201 fix: model calls return a Failure; never redact the live request; correct docblocks](https://github.com/evansims/openfga-php/pull/201) |
| 2026-12-22 | no change | 100.0% | [#194 feat: bound responses and retry waits; drop unused network classes](https://github.com/evansims/openfga-php/pull/194) |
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
     31         use function max;
     32         use function min;
     33         use function preg_match;
     34         use function rawurldecode;
     35         use function rtrim;
     36         use function strcmp;
     37         use function strlen;
     38
     39         /**
     40          * Default implementation of HttpServiceInterface.
     41          *
     42          * This implementation delegates to RequestManager for actual HTTP operations,
     43          * providing a clean abstraction layer between the Client and network concerns.
     44          * It emits events for telemetry and observability without direct coupling.
     45          */
     46         final class HttpService implements HttpServiceInterface
     47         {
     48             /**
     49              * The OpenFGA routes, each a pattern for the request path under the base URL with its operation name.
     50              *
     51              * The store and model IDs are the `store` and `model` groups, each exactly one path segment.
     52              */
     53             private const array ROUTES = [
     54                 '#\Astores\z#' => 'stores',
     55                 '#\Astores/(?<store>[^/]*)\z#' => 'stores',
     56                 '#\Astores/(?<store>[^/]*)/authorization-models(?:/(?<model>[^/]*))?\z#' => 'authorizationModels',
     57                 '#\Astores/(?<store>[^/]*)/assertions/(?<model>[^/]*)\z#' => 'assertions',
     58                 '#\Astores/(?<store>[^/]*)/batch-check\z#' => 'batchCheck',
     59                 '#\Astores/(?<store>[^/]*)/changes\z#' => 'listTupleChanges',
     60                 '#\Astores/(?<store>[^/]*)/check\z#' => 'check',
     61                 '#\Astores/(?<store>[^/]*)/expand\z#' => 'expand',
     62                 '#\Astores/(?<store>[^/]*)/list-objects\z#' => 'listObjects',
     63                 '#\Astores/(?<store>[^/]*)/list-users\z#' => 'listUsers',
     64                 '#\Astores/(?<store>[^/]*)/read\z#' => 'readTuples',
     65                 '#\Astores/(?<store>[^/]*)/streamed-list-objects\z#' => 'streamedListObjects',
     66                 '#\Astores/(?<store>[^/]*)/write\z#' => 'writeTuples',
     67                 '#\Astores/(?<store>[^/]*)/access/v1/evaluation\z#' => 'authZenEvaluation',
     68                 '#\Astores/(?<store>[^/]*)/access/v1/evaluations\z#' => 'authZenEvaluations',
     69                 '#\Astores/(?<store>[^/]*)/access/v1/search/action\z#' => 'authZenSearchActions',
     70                 '#\Astores/(?<store>[^/]*)/access/v1/search/resource\z#' => 'authZenSearchResources',
     71                 '#\Astores/(?<store>[^/]*)/access/v1/search/subject\z#' => 'authZenSearchSubjects',
     72                 '#\A\.well-known/authzen-configuration/(?<store>[^/]*)\z#' => 'authZenConfiguration',
     73             ];
     74
     75             /**
     76              * The last HTTP request sent, with its credential headers redacted.
     77              */
     78             private ?HttpRequestInterface $lastRequest = null;
     79
     80             /**
     81              * The response to the last request sent, or null when that request got no response.
     82              */
     83             private ?HttpResponseInterface $lastResponse = null;
     84
     85             /**
     86              * Create a new HttpService instance.
     87              *
     88              * @param RequestManagerInterface       $requestManager   The request manager for handling HTTP operations
     89              * @param EventDispatcherInterface|null $eventDispatcher  Optional event dispatcher for telemetry events
     90              * @param positive-int                  $maxResponseBytes Largest body to read, in bytes (for example 1048576);
     91              *                                                        an operation whose answers are always small has a lower
     92              *                                                        ceiling of its own, and a streamed list of objects
     93              *                                                        answered with 200 is exempt
     94              */
     95             public function __construct(
     96                 private readonly RequestManagerInterface $requestManager,
     97                 private readonly ?EventDispatcherInterface $eventDispatcher = null,
     98                 private readonly int $maxResponseBytes = 16_777_216,
     99             ) {
+   100   929x      }
    101
    102             /**
    103              * @inheritDoc
    104              */
    105             #[Override]
    106             public function getLastRequest(): ?HttpRequestInterface
    107             {
+   108   424x          return $this->lastRequest;
    109             }
    110
    111             /**
    112              * @inheritDoc
    113              */
    114             #[Override]
    115             public function getLastResponse(): ?HttpResponseInterface
    116             {
+   117    22x          return $this->lastResponse;
    118             }
    119
    120             /**
    121              * @inheritDoc
    122              *
    123              * @throws ClientThrowable          If request processing fails
    124              * @throws InvalidArgumentException If request parameters are invalid
    125              * @throws JsonException            If request serialization fails
    126              * @throws Throwable                If an unexpected error occurs
    127              */
    128             #[Override]
    129             public function send(RequestInterface $request): HttpResponseInterface
    130             {
+   131   860x          $httpRequest = $this->requestManager->request($request);
+   132   780x          $safeRequest = $this->redacted($httpRequest);
+   133   780x          $this->requestSent($safeRequest);
    134
    135                 try {
+   136   779x              $outcome = $this->requestManager->send($httpRequest);
+   137    95x          } catch (Throwable $throwable) {
+   138    95x              $outcome = $throwable;
    139                 }
    140
+   141   779x          $outcome = $this->responseReceived($request, $safeRequest, $outcome, $this->responseLimit($httpRequest));
    142
+   143   779x          if ($outcome instanceof Throwable) {
+   144   124x              throw $outcome;
    145                 }
    146
+   147   658x          return $outcome;
    148             }
    149
    150             /**
    151              * Send a group of requests at once, such as the chunks of a non-transactional write.
    152              *
    153              * Every request is built first, in order, so its Authorization header is fetched or
    154              * refreshed before anything in the group goes out; a throw while building propagates
    155              * and sends nothing. A request sent event fires for each, then all are sent through
    156              * the request manager concurrently, each exactly once and never retried. Each result is
    157              * then handled as send() handles one: its body is held to the response size limit and
    158              * a response received event fires, with the failure for a request that failed. A
    159              * failure belongs to its own request only and is returned, not thrown. Afterwards
    160              * getLastRequest() and getLastResponse() describe the last request in the list.
    161              * Check sendsConcurrently() first.
    162              *
    163              * @internal Only the tuple repository calls this, to send the chunks of a write concurrently
    164              *
    165              * @param list<RequestInterface> $requests The requests to send, in chunk order
    166              *
    167              * @throws ClientThrowable          If a request cannot be built, for example when authentication fails
    168              * @throws InvalidArgumentException If message translation parameters are invalid
    169              * @throws JsonException            If a request body cannot be serialized
    170              * @throws LogicException           If the request manager cannot send concurrently; check sendsConcurrently()
    171              * @throws ReflectionException      If exception location capture fails
    172              * @throws Throwable                If authentication fails unexpectedly while a request is built
    173              *
    174              * @return list<array{HttpRequestInterface, HttpResponseInterface|Throwable}> Each request with its credentials
    175              *                                                                            redacted, paired with its response
    176              *                                                                            or its failure, in request order
    177              */
    178             public function sendAll(array $requests): array
    179             {
+   180    28x          $manager = $this->requestManager;
    181
+   182    28x          if (! $manager instanceof RequestManager || ! $this->sendsConcurrently()) {
+   183     2x              throw new LogicException('sendAll() needs a request manager that sends concurrently.');
    184                 }
    185
+   186    26x          $httpRequests = [];
    187
+   188    26x          foreach ($requests as $request) {
+   189    25x              $httpRequests[] = $manager->request($request);
    190                 }
    191
+   192    25x          $safeRequests = array_map($this->redacted(...), $httpRequests);
    193
+   194    25x          foreach ($safeRequests as $safeRequest) {
+   195    24x              $this->requestSent($safeRequest);
    196                 }
    197
+   198    25x          $results = [];
    199
+   200    25x          foreach ($manager->sendAll($httpRequests) as $index => $outcome) {
+   201    24x              $results[] = [
+   202    24x                  $safeRequests[$index],
+   203    24x                  $this->responseReceived(
+   204    24x                      $requests[$index],
+   205    24x                      $safeRequests[$index],
+   206    24x                      $outcome,
+   207    24x                      $this->responseLimit($httpRequests[$index]),
+   208    24x                  ),
+   209    24x              ];
    210                 }
    211
+   212    25x          return $results;
    213             }
    214
    215             /**
    216              * Tell whether sendAll() can send requests concurrently.
    217              *
    218              * True when the request manager is the SDK's own and its HTTP client implements
    219              * HTTPlug's HttpAsyncClient. A request manager you supply never sends concurrently,
    220              * and neither does one whose HTTP client cannot be discovered.
    221              *
    222              * @internal Only the tuple repository calls this, to choose between send() and sendAll()
    223              *
    224              * @throws InvalidArgumentException If message translation parameters are invalid
    225              * @throws LogicException           If the request manager holds an HTTP client or wrapper of the wrong type
    226              * @throws ReflectionException      If exception location capture fails
    227              *
    228              * @return bool True when sendAll() may be called
    229              */
    230             public function sendsConcurrently(): bool
    231             {
+   232    32x          if (! $this->requestManager instanceof RequestManager) {
+   233     1x              return false;
    234                 }
    235
    236                 try {
+   237    31x              return $this->requestManager->sendsConcurrently();
+   238     1x          } catch (ClientThrowable) {
+   239     1x              return false;
    240                 }
    241             }
    242
    243             /**
    244              * Decode an ID read from one path segment.
    245              *
    246              * @param  string      $segment The encoded segment (for example 'a%2Fb')
    247              * @return string|null The ID (for example 'a/b'), or null for an empty segment
    248              */
    249             private static function pathId(string $segment): ?string
    250             {
+   251   747x          return '' === $segment ? null : rawurldecode($segment);
    252             }
    253
    254             /**
    255              * Accept a response: hold its body to the limit, record it and fire the response received event.
    256              *
    257              * A streamed list of objects answered with 200 is exempt from the limit.
    258              *
    259              * @param RequestInterface      $request     The SDK request the response answers
    260              * @param HttpRequestInterface  $safeRequest The request with its credentials redacted
    261              * @param HttpResponseInterface $response    The response as the request manager returned it
    262              * @param int                   $limit       The most bytes to read of the body (for example 1048576)
    263              *
    264              * @throws ClientThrowable          If no PSR-17 stream factory is available for a body that cannot be rewound
    265              * @throws InvalidArgumentException If message translation parameters are invalid
    266              * @throws NetworkException         If the body is larger than the limit, or fails while it is rewound or read
    267              * @throws ReflectionException      If exception location capture fails
    268              * @throws Throwable                If an event listener throws
    269              *
    270              * @return HttpResponseInterface The response, whose body reads from its first byte
    271              */
    272             private function accepted(
    273                 RequestInterface $request,
    274                 HttpRequestInterface $safeRequest,
    275                 HttpResponseInterface $response,
    276                 int $limit,
    277             ): HttpResponseInterface {
+   278   710x          $this->lastResponse = $response;
    279
+   280   710x          if (! $request instanceof StreamedListObjectsRequestInterface || 200 !== $response->getStatusCode()) {
+   281   689x              $response = $this->limitedResponse($response, $safeRequest, $limit);
+   282   661x              $this->lastResponse = $response;
    283                 }
    284
+   285   682x          if ($this->eventDispatcher instanceof EventDispatcherInterface) {
+   286   653x              [$operation, $storeId, $modelId] = $this->route($safeRequest);
    287
+   288   653x              $this->eventDispatcher->dispatch(new HttpResponseReceivedEvent(
+   289   653x                  request: $safeRequest,
+   290   653x                  response: $response,
+   291   653x                  operation: $operation,
+   292   653x                  storeId: $storeId,
+   293   653x                  modelId: $modelId,
+   294   653x              ));
    295                 }
    296
+   297   681x          return $response;
    298             }
    299
    300             /**
    301              * Read the path of the base URL the request manager sends requests under.
    302              *
    303              * Only the SDK's own request manager tells its base URL; for any other the path is unknown.
    304              *
    305              * @return string|null The base URL's path (for example '/fga'), '' when it has none, or null when unknown
    306              */
    307             private function basePath(): ?string
    308             {
+   309   771x          return $this->requestManager instanceof RequestManager ? $this->requestManager->basePath() : null;
    310             }
    311
    312             /**
    313              * Tell whether a Content-Length header declares a body larger than the limit.
    314              *
    315              * Only a value made of digits counts; anything else, including an empty header,
    316              * declares nothing. The comparison is done on the digits, so a value too large
    317              * for an integer still counts as over the limit.
    318              *
    319              * @param string $contentLength The Content-Length header line (for example '2048')
    320              * @param int    $limit         The most bytes to read of the body (for example 1048576)
    321              */
    322             private function declaresMoreThanLimit(string $contentLength, int $limit): bool
    323             {
+   324   689x          if (1 !== preg_match('/\A[0-9]+\z/', $contentLength)) {
+   325   679x              return false;
    326                 }
    327
+   328    10x          $declared = ltrim($contentLength, '0');
+   329    10x          $allowed = (string) $limit;
    330
+   331    10x          if (strlen($declared) !== strlen($allowed)) {
+   332     3x              return strlen($declared) > strlen($allowed);
    333                 }
    334
+   335     7x          return 0 < strcmp($declared, $allowed);
    336             }
    337
    338             /**
    339              * Check a response body against the limit before anything parses it.
    340              *
    341              * A Content-Length over the limit fails the call without reading the body. Otherwise
    342              * at most one byte more than the limit is read, so a missing or false Content-Length
    343              * cannot lift the limit. The response passed on reads the same bytes from the start:
    344              * its own body rewound when the body is seekable and was read to its end, or else a new
    345              * stream of what was read, so a read that comes back empty before the end cannot hand
    346              * the parser more than was counted.
    347              *
    348              * When the body throws while it is rewound or read, the call fails with a Request
    349              * failure that carries this response, the stream exception's class name and its
    350              * message cut to 8 KiB, and not the stream exception itself.
    351              *
    352              * @param HttpResponseInterface $response The response as the HTTP client returned it
    353              * @param HttpRequestInterface  $request  The request with its credentials redacted, for the exception
    354              * @param int                   $limit    The most bytes to read of the body (for example 1048576)
    355              *
    356              * @throws ClientThrowable          If no PSR-17 stream factory is available for a body that cannot be rewound
    357              * @throws InvalidArgumentException If message translation parameters are invalid
    358              * @throws NetworkException         If the body is larger than the limit, or fails while it is rewound or read
    359              * @throws ReflectionException      If exception location capture fails
    360              *
    361              * @return HttpResponseInterface A response whose body reads from its first byte
    362              */
    363             private function limitedResponse(
    364                 HttpResponseInterface $response,
    365                 HttpRequestInterface $request,
    366                 int $limit,
    367             ): HttpResponseInterface {
+   368   689x          if ($this->declaresMoreThanLimit($response->getHeaderLine('Content-Length'), $limit)) {
+   369     5x              throw $this->responseTooLarge($request, $response, $limit);
    370                 }
    371
    372                 try {
+   373   684x              [$content, $rewound] = $this->readBody($response, $limit);
+   374     5x          } catch (Throwable $throwable) {
+   375     5x              throw $this->unreadableBody($request, $response, $throwable::class, $throwable->getMessage());
    376                 }
    377
+   378   680x          if (strlen($content) > $limit) {
+   379    21x              throw $this->responseTooLarge($request, $response, $limit);
    380                 }
    381
+   382   661x          if ($rewound) {
+   383   656x              return $response;
    384                 }
    385
+   386     5x          return (clone $response)->withBody($this->requestManager->getHttpStreamFactory()->createStream($content));
    387             }
    388
    389             /**
    390              * Read a body from its start up to one byte more than the limit.
    391              *
    392              * A seekable body is rewound first. When what was read fits the limit and the body is
    393              * seekable and at its end, it is rewound again, so the response can be passed on as it is.
    394              *
    395              * @param HttpResponseInterface $response The response whose body is read
    396              * @param int                   $limit    The most bytes to read of the body (for example 1048576)
    397              *
    398              * @throws RuntimeException If the body cannot be read or rewound
    399              *
    400              * @return array{string, bool} What was read, and whether the body was rewound after it
    401              */
    402             private function readBody(HttpResponseInterface $response, int $limit): array
    403             {
+   404   684x          $body = $response->getBody();
    405
+   406   684x          if ($body->isSeekable()) {
+   407   678x              $body->rewind();
    408                 }
    409
+   410   683x          $content = '';
    411
+   412   683x          while (! $body->eof() && strlen($content) <= $limit) {
+   413   664x              $chunk = $body->read(min(8192, $limit + 1 - strlen($content)));
    414
+   415   662x              if ('' === $chunk) {
+   416   248x                  break;
    417                     }
    418
+   419   417x              $content .= $chunk;
    420                 }
    421
+   422   680x          if (strlen($content) <= $limit && $body->isSeekable() && $body->eof()) {
+   423   656x              $body->rewind();
    424
+   425   656x              return [$content, true];
    426                 }
    427
+   428    26x          return [$content, false];
    429             }
    430
    431             /**
    432              * Copy a request that is still to be sent, with its credentials redacted.
    433              *
    434              * With the SDK's own request manager the copy is a new request, so nothing an application does to it
    435              * reaches the request that is sent. A request manager you supply may have no working PSR-17
    436              * factories, so the request is cloned instead, or passed on as it is when it holds no credentials.
    437              *
    438              * @param HttpRequestInterface $request The request as it is sent on the wire
    439              *
    440              * @throws ClientThrowable          If no PSR-17 factory is available
    441              * @throws InvalidArgumentException If the PSR-7 implementation rejects a header it returned itself
    442              * @throws ReflectionException      If exception location capture fails
    443              * @throws RuntimeException         If the request's body cannot be read
    444              *
    445              * @return HttpRequestInterface The request with its credentials redacted
    446              */
    447             private function redacted(#[SensitiveParameter] HttpRequestInterface $request): HttpRequestInterface
    448             {
+   449   804x          $manager = $this->requestManager;
    450
+   451   804x          return $manager instanceof RequestManager
+   452   760x              ? RequestRedactor::copy($request, $manager->getHttpRequestFactory(), $manager->getHttpStreamFactory())
+   453   804x              : RequestRedactor::request($request);
    454             }
    455
    456             /**
    457              * Record a request as the last one sent and fire its request sent event.
    458              *
    459              * @param HttpRequestInterface $safeRequest The request with its credentials redacted
    460              *
    461              * @throws Throwable If an event listener throws
    462              */
    463             private function requestSent(HttpRequestInterface $safeRequest): void
    464             {
+   465   804x          $this->lastRequest = $safeRequest;
+   466   804x          $this->lastResponse = null;
    467
+   468   804x          if (! $this->eventDispatcher instanceof EventDispatcherInterface) {
+   469    33x              return;
    470                 }
    471
+   472   771x          [$operation, $storeId, $modelId] = $this->route($safeRequest);
    473
+   474   771x          $this->eventDispatcher->dispatch(new HttpRequestSentEvent(
+   475   771x              request: $safeRequest,
+   476   771x              operation: $operation,
+   477   771x              storeId: $storeId,
+   478   771x              modelId: $modelId,
+   479   771x          ));
    480             }
    481
    482             /**
    483              * Work out how much of the response to a request may be read.
    484              *
    485              * An operation whose valid answers are always small has a ceiling of its own, which applies
    486              * when it is below the client's limit. Only the SDK's own request manager knows the ceiling.
    487              *
    488              * @param HttpRequestInterface $request The request as the request manager built it
    489              *
    490              * @throws LogicException If the request manager holds the ceilings in the wrong type
    491              *
    492              * @return int The most bytes to read of the body (for example 1048576)
    493              */
    494             private function responseLimit(#[SensitiveParameter] HttpRequestInterface $request): int
    495             {
+   496   803x          $ceiling = $this->requestManager instanceof RequestManager
+   497   759x              ? $this->requestManager->responseCeiling($request)
+   498    44x              : null;
    499
+   500   803x          return null === $ceiling ? $this->maxResponseBytes : max(1, min($this->maxResponseBytes, $ceiling));
    501             }
    502
    503             /**
    504              * Handle what came back for a request as send() does, returning a failure instead of throwing it.
    505              *
    506              * The request becomes the last one. A response is accepted: its body is held to the limit
    507              * and the response received event fires. A failure, including one raised while the response
    508              * was accepted, fires the response received event with that failure; the last response is
    509              * then the one a NetworkException carries, if any.
    510              *
    511              * @param  RequestInterface                $request     The SDK request that was sent
    512              * @param  HttpRequestInterface            $safeRequest The request with its credentials redacted
    513              * @param  HttpResponseInterface|Throwable $outcome     The response, or what sending the request threw
    514              * @param  int                             $limit       The most bytes to read of the body (for example 1048576)
    515              * @return HttpResponseInterface|Throwable The response to pass on, or the failure to report
    516              */
    517             private function responseReceived(
    518                 RequestInterface $request,
    519                 HttpRequestInterface $safeRequest,
    520                 HttpResponseInterface | Throwable $outcome,
    521                 int $limit,
    522             ): HttpResponseInterface | Throwable {
+   523   803x          $this->lastRequest = $safeRequest;
+   524   803x          $this->lastResponse = null;
    525
+   526   803x          if ($outcome instanceof HttpResponseInterface) {
    527                     try {
+   528   710x                  return $this->accepted($request, $safeRequest, $outcome, $limit);
+   529    33x              } catch (Throwable $throwable) {
+   530    33x                  $outcome = $throwable;
    531                     }
    532                 }
    533
+   534   130x          if ($outcome instanceof NetworkException && $outcome->response() instanceof HttpResponseInterface) {
+   535    31x              $this->lastResponse = $outcome->response();
    536                 }
    537
+   538   130x          if (! $this->eventDispatcher instanceof EventDispatcherInterface) {
+   539     7x              return $outcome;
    540                 }
    541
+   542   123x          [$operation, $storeId, $modelId] = $this->route($safeRequest);
    543
    544                 try {
+   545   123x              $this->eventDispatcher->dispatch(new HttpResponseReceivedEvent(
+   546   123x                  request: $safeRequest,
+   547   123x                  response: $this->lastResponse,
+   548   123x                  exception: $outcome,
+   549   123x                  operation: $operation,
+   550   123x                  storeId: $storeId,
+   551   123x                  modelId: $modelId,
+   552   123x              ));
+   553     2x          } catch (Throwable $throwable) {
+   554     2x              return $throwable;
    555                 }
    556
+   557   121x          return $outcome;
    558             }
    559
    560             /**
    561              * Build the failure for a response body larger than the limit.
    562              *
    563              * When the operation's own ceiling applied, the message says that httpMaxResponseBytes cannot raise it.
    564              *
    565              * @param HttpRequestInterface  $request  The request with its credentials redacted
    566              * @param HttpResponseInterface $response The response whose body is too large
    567              * @param int                   $limit    The limit that applied, in bytes (for example 1048576)
    568              *
    569              * @throws InvalidArgumentException If message translation parameters are invalid
    570              * @throws ReflectionException      If exception location capture fails
    571              *
    572              * @return NetworkException An Unexpected failure whose context message names the limit
    573              */
    574             private function responseTooLarge(
    575                 HttpRequestInterface $request,
    576                 HttpResponseInterface $response,
    577                 int $limit,
    578             ): NetworkException {
+   579    26x          $message = $limit < $this->maxResponseBytes
+   580     6x              ? Messages::NETWORK_OPERATION_RESPONSE_TOO_LARGE
+   581    20x              : Messages::NETWORK_RESPONSE_TOO_LARGE;
    582
+   583    26x          return NetworkError::Unexpected->exception(request: $request, response: $response, context: [
+   584    26x              'message' => Translator::trans($message, ['limit' => $limit]),
+   585    26x          ]);
    586             }
    587
    588             /**
    589              * Name the operation a request addresses, with the store and model IDs its path holds.
    590              *
    591              * Only the request path under the base URL's path is matched, and it must match an OpenFGA
    592              * route exactly, so neither the host nor the base path can rename the operation or supply
    593              * an ID. When the base URL's path is unknown, the longest suffix of the path that matches a
    594              * route exactly names it. An empty ID is reported as null.
    595              *
    596              * @param  HttpRequestInterface                    $request The request with its credentials redacted
    597              * @return array{string, string|null, string|null} The operation name (for example 'readTuples', or 'unknown'),
    598              *                                                 the store ID and the model ID, decoded
    599              */
    600             private function route(HttpRequestInterface $request): array
    601             {
+   602   771x          foreach ($this->routeCandidates($request->getUri()->getPath()) as $path) {
+   603   770x              foreach (self::ROUTES as $pattern => $operation) {
+   604   770x                  if (1 === preg_match($pattern, $path, $matches)) {
+   605   747x                      return [$operation, self::pathId($matches['store'] ?? ''), self::pathId($matches['model'] ?? '')];
    606                         }
    607                     }
    608                 }
    609
+   610    26x          return ['unknown', null, null];
    611             }
    612
    613             /**
    614              * List the parts of a request path that may be its route, in the order they are tried.
    615              *
    616              * With the base URL's path known, the only candidate is the path under it: the request
    617              * manager sends each request to the base URL followed by its route, so the path starts
    618              * with the segments of the base URL's path, compared decoded, and a path that does not
    619              * has no candidate. With it unknown, as for a request manager you supply, every suffix
    620              * that starts at a segment boundary is a candidate, longest first, so a route under a
    621              * prefix still resolves; a path that ends in `stores` is the stores route alone, because
    622              * a prefix such as '/fga/stores' cannot be told from a store ID. Empty segments at the
    623              * start of a candidate are dropped.
    624              *
    625              * @param  string       $path The request path (for example '/fga/stores/01J/check' under 'https://gw.example/fga')
    626              * @return list<string> The candidate routes (for example ['stores/01J/check'])
    627              */
    628             private function routeCandidates(string $path): array
    629             {
+   630   771x          $segments = explode('/', $path);
+   631   771x          $basePath = $this->basePath();
    632
+   633   771x          if (null === $basePath) {
+   634    38x              if ('stores' === $segments[array_key_last($segments)]) {
+   635     5x                  return ['stores'];
    636                     }
    637
+   638    33x              $candidates = [];
    639
+   640    33x              foreach (array_keys($segments) as $start) {
+   641    33x                  $candidates[] = ltrim(implode('/', array_slice($segments, $start)), '/');
    642                     }
    643
+   644    33x              return $candidates;
    645                 }
    646
+   647   733x          $base = explode('/', rtrim($basePath, '/'));
+   648   733x          $prefix = array_slice($segments, 0, count($base));
    649
+   650   733x          if (array_map(rawurldecode(...), $prefix) !== array_map(rawurldecode(...), $base)) {
+   651     1x              return [];
    652                 }
    653
+   654   732x          return [ltrim(implode('/', array_slice($segments, count($base))), '/')];
    655             }
    656
    657             /**
    658              * Build the failure for a response body that threw while it was rewound or read.
    659              *
    660              * @param HttpRequestInterface  $request  The request with its credentials redacted
    661              * @param HttpResponseInterface $response The response whose body failed
    662              * @param string                $class    The class of what the body threw (for example 'RuntimeException')
    663              * @param string                $message  The message of what the body threw (for example 'Connection reset')
    664              *
    665              * @throws InvalidArgumentException If message translation parameters are invalid
    666              * @throws ReflectionException      If exception location capture fails
    667              *
    668              * @return NetworkException A Request failure whose context holds `message` and `exception`
    669              */
    670             private function unreadableBody(
    671                 HttpRequestInterface $request,
    672                 HttpResponseInterface $response,
    673                 string $class,
    674                 #[SensitiveParameter]
    675                 string $message,
    676             ): NetworkException {
+   677     5x          return NetworkError::Request->exception(request: $request, response: $response, context: [
+   678     5x              'message' => RequestRedactor::failureText($message, (string) $request->getUri()),
+   679     5x              'exception' => $class,
+   680     5x          ]);
    681             }
    682         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

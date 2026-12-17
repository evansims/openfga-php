[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Repositories](README.md) / `HttpTupleRepository.php`

# `src/Repositories/HttpTupleRepository.php`

**100.0%** of lines covered: 258 of 258.

[View on GitHub](https://github.com/evansims/openfga-php/blob/23954728a8bdd4d60fa11e75cd64014fbaca01a0/src/Repositories/HttpTupleRepository.php) at `2395472`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-16 | no change | 100.0% | [#161 feat: write chunks concurrently through an HTTPlug async client](https://github.com/evansims/openfga-php/pull/161) |
| 2026-12-16 | no change | 100.0% | [#160 fix: retry refused responses, honor Retry-After and bound result-less streams](https://github.com/evansims/openfga-php/pull/160) |
| 2026-12-16 | no change | 100.0% | [#159 feat: request parity with OpenFGA v1.23.1](https://github.com/evansims/openfga-php/pull/159) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Repositories;
      6
      7         use DateTimeImmutable;
      8         use InvalidArgumentException;
      9         use OpenFGA\Exceptions\{AuthenticationException, ClientError, ClientThrowable, NetworkException};
     10         use OpenFGA\Messages;
     11         use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface, TupleKeyInterface};
     12         use OpenFGA\Models\Collections\TupleKeysInterface;
     13         use OpenFGA\Models\Enums\{Consistency, OnDuplicateWrites, OnMissingDeletes};
     14         use OpenFGA\Network\ChunkRetry;
     15         use OpenFGA\Requests\{ListTupleChangesRequest, ReadTuplesRequest, WriteTuplesRequest};
     16         use OpenFGA\Responses\{ListTupleChangesResponse, ReadTuplesResponse, WriteTuplesResponse};
     17         use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
     18         use OpenFGA\Schemas\SchemaValidatorInterface;
     19         use OpenFGA\Services\{HttpService, HttpServiceInterface, TupleFilterServiceInterface};
     20         use OpenFGA\Translation\Translator;
     21         use Override;
     22         use Psr\Http\Message\{RequestInterface, ResponseInterface};
     23         use ReflectionException;
     24         use RuntimeException;
     25         use Throwable;
     26
     27         use function array_fill;
     28         use function array_keys;
     29         use function array_map;
     30         use function array_splice;
     31         use function array_values;
     32         use function count;
     33         use function ksort;
     34         use function max;
     35         use function min;
     36         use function usleep;
     37
     38         /**
     39          * HTTP implementation of the tuple repository.
     40          *
     41          * This repository handles tuple operations via HTTP requests to the OpenFGA API.
     42          * It converts domain objects to API requests, sends them via the HTTP service,
     43          * and transforms responses back to domain objects. Supports both transactional
     44          * and non-transactional tuple operations with proper error handling.
     45          *
     46          * @see TupleRepositoryInterface For the domain contract
     47          * @see https://openfga.dev/docs/api#/Relationship%20Tuples Tuple operations documentation
     48          */
     49         final readonly class HttpTupleRepository implements TupleRepositoryInterface
     50         {
     51             private const int MAX_PAGE_SIZE = 100;
     52
     53             private const int MAX_TRANSACTIONAL_OPERATIONS = 100;
     54
     55             /**
     56              * @param HttpServiceInterface        $httpService        Service for making HTTP requests
     57              * @param TupleFilterServiceInterface $tupleFilterService Service for filtering duplicate tuples
     58              * @param SchemaValidatorInterface    $validator          Validator for API responses
     59              */
     60             public function __construct(
     61                 private HttpServiceInterface $httpService,
     62                 private TupleFilterServiceInterface $tupleFilterService,
     63                 private SchemaValidatorInterface $validator,
     64             ) {
+    65   170x      }
     66
     67             /**
     68              * @inheritDoc
     69              */
     70             #[Override]
     71             public function delete(
     72                 StoreInterface $store,
     73                 ?AuthorizationModelInterface $model,
     74                 TupleKeysInterface $tuples,
     75                 bool $transactional = true,
     76                 array $options = [],
     77                 ?OnMissingDeletes $onMissingDeletes = null,
     78             ): FailureInterface | SuccessInterface {
     79                 /** @var array{maxParallelRequests?: int, maxTuplesPerChunk?: int, maxRetries?: int, retryDelaySeconds?: float, stopOnFirstError?: bool} $options */
     80                 try {
     81                     // Filter duplicates before deletion
+    82     7x              [, $filteredDeletes] = $this->tupleFilterService->filterDuplicates(null, $tuples);
     83
     84                     // Check if we have any tuples to delete
+    85     6x              if (! $filteredDeletes instanceof TupleKeysInterface || 0 === $filteredDeletes->count()) {
+    86     1x                  return new Success(new WriteTuplesResponse(
+    87     1x                      transactional: $transactional,
+    88     1x                      totalOperations: 0,
+    89     1x                      totalChunks: 0,
+    90     1x                      successfulChunks: 0,
+    91     1x                      failedChunks: 0,
+    92     1x                  ));
     93                     }
     94
     95                     // Validate transactional limit
+    96     5x              if ($transactional && self::MAX_TRANSACTIONAL_OPERATIONS < $filteredDeletes->count()) {
+    97     1x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED, ['count' => $filteredDeletes->count()], )], );
     98                     }
     99
    100                     // Create write request with deletes only
+   101     4x              $request = new WriteTuplesRequest(
+   102     4x                  store: $store->getId(),
+   103     4x                  model: $model?->getId(),
+   104     4x                  writes: null,
+   105     4x                  deletes: $filteredDeletes,
+   106     4x                  transactional: $transactional,
+   107     4x                  maxParallelRequests: $options['maxParallelRequests'] ?? 1,
+   108     4x                  maxTuplesPerChunk: $options['maxTuplesPerChunk'] ?? 100,
+   109     4x                  maxRetries: $options['maxRetries'] ?? 0,
+   110     4x                  retryDelaySeconds: $options['retryDelaySeconds'] ?? 1.0,
+   111     4x                  stopOnFirstError: $options['stopOnFirstError'] ?? false,
+   112     4x                  onMissingDeletes: $onMissingDeletes,
+   113     4x              );
    114
    115                     // Process the request
+   116     4x              return $this->processWriteRequest($request);
+   117     2x          } catch (Throwable $throwable) {
+   118     2x              return new Failure($throwable);
    119                 }
    120             }
    121
    122             /**
    123              * @inheritDoc
    124              */
    125             #[Override]
    126             public function listChanges(
    127                 StoreInterface $store,
    128                 ?string $type = null,
    129                 ?DateTimeImmutable $startTime = null,
    130                 ?string $continuationToken = null,
    131                 ?int $pageSize = null,
    132             ): FailureInterface | SuccessInterface {
    133                 try {
    134                     // Normalize page size
+   135    17x              $pageSize = null !== $pageSize ? max(1, min($pageSize, self::MAX_PAGE_SIZE)) : null;
    136
+   137    17x              $request = new ListTupleChangesRequest(
+   138    17x                  store: $store->getId(),
+   139    17x                  continuationToken: $continuationToken,
+   140    17x                  pageSize: $pageSize,
+   141    17x                  type: $type,
+   142    17x                  startTime: $startTime,
+   143    17x              );
    144
+   145    17x              $response = $this->httpService->send($request);
    146
+   147    12x              $lastRequest = $this->httpService->getLastRequest();
    148
+   149    12x              if (! $lastRequest instanceof RequestInterface) {
+   150     1x                  throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request'], );
    151                     }
    152
+   153    11x              return new Success(ListTupleChangesResponse::fromResponse(
+   154    11x                  $response,
+   155    11x                  $lastRequest,
+   156    11x                  $this->validator,
+   157    11x              ));
+   158     7x          } catch (Throwable $throwable) {
+   159     7x              return new Failure($throwable);
    160                 }
    161             }
    162
    163             /**
    164              * @inheritDoc
    165              */
    166             #[Override]
    167             public function read(
    168                 StoreInterface $store,
    169                 TupleKeyInterface $filter,
    170                 ?string $continuationToken = null,
    171                 ?int $pageSize = null,
    172                 ?Consistency $consistency = null,
    173             ): FailureInterface | SuccessInterface {
    174                 try {
    175                     // Normalize page size
+   176    31x              $pageSize = null !== $pageSize ? max(1, min($pageSize, self::MAX_PAGE_SIZE)) : null;
    177
+   178    31x              $request = new ReadTuplesRequest(
+   179    31x                  tupleKey: $filter,
+   180    31x                  store: $store->getId(),
+   181    31x                  continuationToken: $continuationToken,
+   182    31x                  pageSize: $pageSize,
+   183    31x                  consistency: $consistency,
+   184    31x              );
    185
+   186    30x              $response = $this->httpService->send($request);
    187
+   188    25x              $lastRequest = $this->httpService->getLastRequest();
    189
+   190    25x              if (! $lastRequest instanceof RequestInterface) {
+   191     1x                  throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request'], );
    192                     }
    193
+   194    24x              return new Success(ReadTuplesResponse::fromResponse(
+   195    24x                  $response,
+   196    24x                  $lastRequest,
+   197    24x                  $this->validator,
+   198    24x              ));
+   199     9x          } catch (Throwable $throwable) {
+   200     9x              return new Failure($throwable);
    201                 }
    202             }
    203
    204             /**
    205              * @inheritDoc
    206              */
    207             #[Override]
    208             public function write(
    209                 StoreInterface $store,
    210                 ?AuthorizationModelInterface $model,
    211                 TupleKeysInterface $tuples,
    212                 bool $transactional = true,
    213                 array $options = [],
    214                 ?OnDuplicateWrites $onDuplicateWrites = null,
    215             ): FailureInterface | SuccessInterface {
    216                 /** @var array{maxParallelRequests?: int, maxTuplesPerChunk?: int, maxRetries?: int, retryDelaySeconds?: float, stopOnFirstError?: bool} $options */
    217                 try {
    218                     // Filter duplicates before writing
+   219    31x              [$filteredWrites, ] = $this->tupleFilterService->filterDuplicates($tuples, null);
    220
    221                     // Check if we have any tuples to write
+   222    31x              if (! $filteredWrites instanceof TupleKeysInterface || 0 === $filteredWrites->count()) {
+   223     1x                  return new Success(new WriteTuplesResponse(
+   224     1x                      transactional: $transactional,
+   225     1x                      totalOperations: 0,
+   226     1x                      totalChunks: 0,
+   227     1x                      successfulChunks: 0,
+   228     1x                      failedChunks: 0,
+   229     1x                  ));
    230                     }
    231
    232                     // Validate transactional limit
+   233    30x              if ($transactional && self::MAX_TRANSACTIONAL_OPERATIONS < $filteredWrites->count()) {
+   234     1x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED, ['count' => $filteredWrites->count()], )], );
    235                     }
    236
    237                     // Create write request with writes only
+   238    29x              $request = new WriteTuplesRequest(
+   239    29x                  store: $store->getId(),
+   240    29x                  model: $model?->getId(),
+   241    29x                  writes: $filteredWrites,
+   242    29x                  deletes: null,
+   243    29x                  transactional: $transactional,
+   244    29x                  maxParallelRequests: $options['maxParallelRequests'] ?? 1,
+   245    29x                  maxTuplesPerChunk: $options['maxTuplesPerChunk'] ?? 100,
+   246    29x                  maxRetries: $options['maxRetries'] ?? 0,
+   247    29x                  retryDelaySeconds: $options['retryDelaySeconds'] ?? 1.0,
+   248    29x                  stopOnFirstError: $options['stopOnFirstError'] ?? false,
+   249    29x                  onDuplicateWrites: $onDuplicateWrites,
+   250    29x              );
    251
    252                     // Process the request
+   253    29x              return $this->processWriteRequest($request);
+   254     1x          } catch (Throwable $throwable) {
+   255     1x              return new Failure($throwable);
    256                 }
    257             }
    258
    259             /**
    260              * Write and delete tuples in a single operation.
    261              *
    262              * @param  StoreInterface                    $store             The store to operate on
    263              * @param  AuthorizationModelInterface|null  $model             The authorization model to validate against, or null
    264              *                                                              for the store's latest model
    265              * @param  TupleKeysInterface|null           $writes            Tuples to write (optional)
    266              * @param  TupleKeysInterface|null           $deletes           Tuples to delete (optional)
    267              * @param  bool                              $transactional     Whether to use transactional mode
    268              * @param  array<string, mixed>              $options           Additional options for non-transactional mode
    269              * @param  OnDuplicateWrites|null            $onDuplicateWrites How the server treats a write of a tuple already
    270              *                                                              stored; null or Error fails, Ignore skips it only
    271              *                                                              when its condition matches
    272              * @param  OnMissingDeletes|null             $onMissingDeletes  How the server treats a delete of a tuple that
    273              *                                                              does not exist; null or Error fails, Ignore skips it
    274              * @return FailureInterface|SuccessInterface Result of the operation
    275              */
    276             #[Override]
    277             public function writeAndDelete(
    278                 StoreInterface $store,
    279                 ?AuthorizationModelInterface $model,
    280                 ?TupleKeysInterface $writes = null,
    281                 ?TupleKeysInterface $deletes = null,
    282                 bool $transactional = true,
    283                 array $options = [],
    284                 ?OnDuplicateWrites $onDuplicateWrites = null,
    285                 ?OnMissingDeletes $onMissingDeletes = null,
    286             ): FailureInterface | SuccessInterface {
    287                 /** @var array{maxParallelRequests?: int, maxTuplesPerChunk?: int, maxRetries?: int, retryDelaySeconds?: float, stopOnFirstError?: bool} $options */
    288                 try {
    289                     // Filter duplicates
+   290    72x              [$filteredWrites, $filteredDeletes] = $this->tupleFilterService->filterDuplicates($writes, $deletes);
    291
    292                     // Check if we have any operations
+   293    66x              $writeCount = $filteredWrites?->count() ?? 0;
+   294    66x              $deleteCount = $filteredDeletes?->count() ?? 0;
+   295    66x              $totalOperations = $writeCount + $deleteCount;
    296
+   297    66x              if (0 === $totalOperations) {
    298                         return new Success(new WriteTuplesResponse(
    299                             transactional: $transactional,
    300                             totalOperations: 0,
    301                             totalChunks: 0,
    302                             successfulChunks: 0,
    303                             failedChunks: 0,
    304                         ));
    305                     }
    306
    307                     // Validate transactional limit
+   308    66x              if ($transactional && self::MAX_TRANSACTIONAL_OPERATIONS < $totalOperations) {
+   309     3x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED, ['count' => $totalOperations], ), ]);
    310                     }
    311
    312                     // Create write request with both writes and deletes
+   313    63x              $request = new WriteTuplesRequest(
+   314    63x                  store: $store->getId(),
+   315    63x                  model: $model?->getId(),
+   316    63x                  writes: $filteredWrites,
+   317    63x                  deletes: $filteredDeletes,
+   318    63x                  transactional: $transactional,
+   319    63x                  maxParallelRequests: $options['maxParallelRequests'] ?? 1,
+   320    63x                  maxTuplesPerChunk: $options['maxTuplesPerChunk'] ?? 100,
+   321    63x                  maxRetries: $options['maxRetries'] ?? 0,
+   322    63x                  retryDelaySeconds: $options['retryDelaySeconds'] ?? 1.0,
+   323    63x                  stopOnFirstError: $options['stopOnFirstError'] ?? false,
+   324    63x                  onDuplicateWrites: $onDuplicateWrites,
+   325    63x                  onMissingDeletes: $onMissingDeletes,
+   326    63x              );
    327
    328                     // Process the request
+   329    63x              return $this->processWriteRequest($request);
+   330     9x          } catch (Throwable $throwable) {
+   331     9x              return new Failure($throwable);
    332                 }
    333             }
    334
    335             /**
    336              * Judge what came back for one chunk sent in a concurrent group.
    337              *
    338              * @param  RequestInterface            $request The chunk's request with its credentials redacted
    339              * @param  ResponseInterface|Throwable $outcome The chunk's response, or what it failed with
    340              * @return Throwable|null              Null when the server confirmed the chunk, or else what it failed with
    341              */
    342             private function chunkError(RequestInterface $request, ResponseInterface | Throwable $outcome): ?Throwable
    343             {
+   344    15x          if ($outcome instanceof Throwable) {
+   345     2x              return $outcome;
    346                 }
    347
    348                 try {
+   349    15x              WriteTuplesResponse::fromResponse($outcome, $request, $this->validator);
+   350     7x          } catch (Throwable $throwable) {
+   351     7x              return $throwable;
    352                 }
    353
+   354    13x          return null;
    355             }
    356
    357             /**
    358              * Return the HTTP service when the chunks of a write may be sent concurrently.
    359              *
    360              * They may when more than one chunk may be in flight at once, there is more than
    361              * one chunk, and the service is the SDK's own HttpService over an HTTP client that
    362              * sends asynchronously.
    363              *
    364              * @param  WriteTuplesRequest $request    The non-transactional write
    365              * @param  int                $chunkCount The number of chunks the write was split into
    366              * @return HttpService|null   The service to send groups through, or null to send the chunks one at a time
    367              */
    368             private function concurrentService(WriteTuplesRequest $request, int $chunkCount): ?HttpService
    369             {
+   370    61x          if (1 >= $request->getMaxParallelRequests() || 1 >= $chunkCount) {
+   371    43x              return null;
    372                 }
    373
+   374    18x          if (! $this->httpService instanceof HttpService || ! $this->httpService->sendsConcurrently()) {
+   375     3x              return null;
    376                 }
    377
+   378    15x          return $this->httpService;
    379             }
    380
    381             /**
    382              * Process a single chunk with retry logic.
    383              *
    384              * The chunk is sent again, after a growing wait, only when the server
    385              * answered 409, 429, or 5xx and retries remain. Any other failure is
    386              * returned at once: a transport error leaves the outcome unknown, since
    387              * the server may have applied the chunk, and any other answer would not
    388              * change on a second try.
    389              *
    390              * @param WriteTuplesRequest $chunk           The chunk to process
    391              * @param WriteTuplesRequest $originalRequest The original request for retry settings
    392              *
    393              * @throws RuntimeException If retry logic fails unexpectedly
    394              *
    395              * @return FailureInterface|SuccessInterface Result of the chunk processing
    396              */
    397             private function processChunkWithRetries(
    398                 WriteTuplesRequest $chunk,
    399                 WriteTuplesRequest $originalRequest,
    400             ): FailureInterface | SuccessInterface {
+   401    46x          $attempt = 0;
+   402    46x          $maxRetries = $originalRequest->getMaxRetries();
+   403    46x          $retryDelaySeconds = $originalRequest->getRetryDelaySeconds();
    404
+   405    46x          while ($attempt <= $maxRetries) {
    406                     try {
+   407    46x                  $response = $this->httpService->send($chunk);
    408
+   409    39x                  $lastRequest = $this->httpService->getLastRequest();
    410
+   411    39x                  if (! $lastRequest instanceof RequestInterface) {
    412                             // For successful responses, we can create a basic WriteTuplesResponse
    413                             // even if we couldn't capture the request (for example in test scenarios)
+   414     1x                      if (200 <= $response->getStatusCode() && 300 > $response->getStatusCode()) {
+   415     1x                          return new Success(new WriteTuplesResponse(
+   416     1x                              transactional: $originalRequest->isTransactional(),
+   417     1x                              totalOperations: $chunk->getTotalOperations(),
+   418     1x                              totalChunks: 1,
+   419     1x                              successfulChunks: 1,
+   420     1x                              failedChunks: 0,
+   421     1x                          ));
    422                             }
    423
    424                             throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request'], );
    425                         }
    426
+   427    38x                  return new Success(WriteTuplesResponse::fromResponse(
+   428    38x                      $response,
+   429    38x                      $lastRequest,
+   430    38x                      $this->validator,
+   431    38x                  ));
+   432    32x              } catch (Throwable $throwable) {
+   433    32x                  if ($attempt === $maxRetries || ! ChunkRetry::shouldRetry($throwable)) {
+   434    29x                      return new Failure($throwable);
    435                         }
    436
+   437    11x                  usleep(ChunkRetry::delayMicroseconds(
+   438    11x                      $retryDelaySeconds,
+   439    11x                      $attempt,
+   440    11x                      $throwable instanceof NetworkException ? $throwable->response() : null,
+   441    11x                  ));
    442
+   443    11x                  ++$attempt;
    444                     }
    445                 }
    446
    447                 // This should never be reached, but satisfy static analysis
    448                 throw new RuntimeException('Unexpected error in retry logic');
    449             }
    450
    451             /**
    452              * Send the chunks of a non-transactional write in concurrent groups.
    453              *
    454              * Each group holds up to maxParallelRequests chunks and is sent at once through
    455              * HttpService::sendAll(), each chunk exactly once. A chunk the server refused with
    456              * 409, 429 or 5xx while retries remain goes back to the front of the queue, after
    457              * the longest wait any refused chunk of the group asks for, so it is sent again in
    458              * a later group; chunks that succeeded are never resent. Any other failure is final
    459              * for its chunk. With stopOnFirstError, no new group starts once a chunk has failed
    460              * for good, and every chunk already sent that was waiting for a retry is reported
    461              * as failed with its last error. When a group's requests cannot be built, nothing in
    462              * that group is sent and every chunk in it fails with that error; an authentication
    463              * failure fails the write. Results are counted and errors listed in chunk order, as
    464              * the sequential path reports them.
    465              *
    466              * @param  HttpService                       $httpService The service that sends each group
    467              * @param  WriteTuplesRequest                $request     The non-transactional write
    468              * @param  array<WriteTuplesRequest>         $chunks      The write split into chunks, in order
    469              * @return FailureInterface|SuccessInterface Success with the per-chunk WriteTuplesResponse, or Failure with the first error
    470              */
    471             private function processConcurrently(
    472                 HttpService $httpService,
    473                 WriteTuplesRequest $request,
    474                 array $chunks,
    475             ): FailureInterface | SuccessInterface {
+   476    15x          $chunks = array_values($chunks);
+   477    15x          $maxRetries = $request->getMaxRetries();
+   478    15x          $queue = array_map(static fn (int $index): array => [$index, 0], array_keys($chunks));
+   479    15x          $successfulChunks = 0;
    480
    481                 /** @var array<int, Throwable> $errors */
+   482    15x          $errors = [];
    483
+   484    15x          while ([] !== $queue) {
+   485    15x              $group = array_splice($queue, 0, $request->getMaxParallelRequests());
    486
+   487    15x              $groupErrors = $this->sendGroup($httpService, array_map(
+   488    15x                  static fn (array $item): WriteTuplesRequest => $chunks[$item[0]],
+   489    15x                  $group,
+   490    15x              ));
+   491    15x              $retry = [];
+   492    15x              $waiting = [];
+   493    15x              $delay = 0;
+   494    15x              $failed = false;
    495
+   496    15x              foreach ($group as $position => [$index, $attempt]) {
+   497    15x                  $error = $groupErrors[$position];
    498
+   499    15x                  if (! $error instanceof Throwable) {
+   500    13x                      ++$successfulChunks;
    501
+   502    13x                      continue;
    503                         }
    504
+   505    11x                  if ($error instanceof AuthenticationException) {
+   506     1x                      return new Failure($error);
    507                         }
    508
+   509    10x                  if ($attempt < $maxRetries && ChunkRetry::shouldRetry($error)) {
+   510     4x                      $retry[] = [$index, $attempt + 1];
+   511     4x                      $waiting[$index] = $error;
+   512     4x                      $delay = max($delay, ChunkRetry::delayMicroseconds(
+   513     4x                          $request->getRetryDelaySeconds(),
+   514     4x                          $attempt,
+   515     4x                          $error instanceof NetworkException ? $error->response() : null,
+   516     4x                      ));
    517
+   518     4x                      continue;
    519                         }
    520
+   521     9x                  $errors[$index] = $error;
+   522     9x                  $failed = true;
    523                     }
    524
+   525    15x              if ($failed && $request->getStopOnFirstError()) {
+   526     3x                  $errors += $waiting;
    527
+   528     3x                  break;
    529                     }
    530
+   531    13x              if ([] !== $retry) {
+   532     3x                  usleep($delay);
+   533     3x                  $queue = [...$retry, ...$queue];
    534                     }
    535                 }
    536
+   537    14x          ksort($errors);
+   538    14x          $errors = array_values($errors);
    539
+   540    14x          if (0 === $successfulChunks && [] !== $errors) {
+   541     2x              return new Failure($errors[0]);
    542                 }
    543
+   544    12x          return new Success(new WriteTuplesResponse(
+   545    12x              transactional: false,
+   546    12x              totalOperations: $request->getTotalOperations(),
+   547    12x              totalChunks: count($chunks),
+   548    12x              successfulChunks: $successfulChunks,
+   549    12x              failedChunks: count($errors),
+   550    12x              errors: $errors,
+   551    12x          ));
    552             }
    553
    554             /**
    555              * Process a non-transactional write request in chunks.
    556              *
    557              * The write succeeds when the server confirmed at least one chunk; the
    558              * response then lists every chunk that failed. When no chunk was confirmed,
    559              * or any chunk failed authentication, the write fails with that error and
    560              * no further chunks are sent after an authentication failure. Chunks are
    561              * sent in concurrent groups when concurrentService() allows it, and one at
    562              * a time otherwise.
    563              *
    564              * @param WriteTuplesRequest $request The request to process
    565              *
    566              * @throws ClientThrowable          If a chunk cannot be built or a failed chunk error cannot be retrieved
    567              * @throws InvalidArgumentException If chunk size is invalid
    568              * @throws ReflectionException      If exception location capture fails
    569              * @throws RuntimeException         If retry logic fails unexpectedly
    570              *
    571              * @return FailureInterface|SuccessInterface Success with the per-chunk WriteTuplesResponse, or Failure with the first error
    572              */
    573             private function processNonTransactional(WriteTuplesRequest $request): FailureInterface | SuccessInterface
    574             {
+   575    61x          $chunks = $request->chunk($request->getMaxTuplesPerChunk());
+   576    61x          $concurrentService = $this->concurrentService($request, count($chunks));
    577
+   578    61x          if ($concurrentService instanceof HttpService) {
+   579    15x              return $this->processConcurrently($concurrentService, $request, $chunks);
    580                 }
    581
+   582    46x          $totalChunks = count($chunks);
+   583    46x          $successfulChunks = 0;
+   584    46x          $failedChunks = 0;
    585
    586                 /** @var list<Throwable> $errors */
+   587    46x          $errors = [];
    588
+   589    46x          foreach ($chunks as $chunk) {
+   590    46x              $result = $this->processChunkWithRetries($chunk, $request);
    591
+   592    46x              if ($result instanceof SuccessInterface) {
+   593    22x                  ++$successfulChunks;
    594
+   595    22x                  continue;
    596                     }
    597
+   598    29x              $error = $result->err();
    599
+   600    29x              if ($error instanceof AuthenticationException) {
+   601     3x                  return new Failure($error);
    602                     }
    603
+   604    26x              ++$failedChunks;
+   605    26x              $errors[] = $error;
    606
+   607    26x              if ($request->getStopOnFirstError()) {
+   608     3x                  break;
    609                     }
    610                 }
    611
+   612    43x          if (0 === $successfulChunks && [] !== $errors) {
+   613    22x              return new Failure($errors[0]);
    614                 }
    615
+   616    21x          return new Success(new WriteTuplesResponse(
+   617    21x              transactional: false,
+   618    21x              totalOperations: $request->getTotalOperations(),
+   619    21x              totalChunks: $totalChunks,
+   620    21x              successfulChunks: $successfulChunks,
+   621    21x              failedChunks: $failedChunks,
+   622    21x              errors: $errors,
+   623    21x          ));
    624             }
    625
    626             /**
    627              * Process a write request in either transactional or non-transactional mode.
    628              *
    629              * @param WriteTuplesRequest $request The request to process
    630              *
    631              * @throws ClientThrowable          If request processing fails
    632              * @throws InvalidArgumentException If request validation fails
    633              * @throws ReflectionException      If exception location capture fails
    634              * @throws RuntimeException         If retry logic fails unexpectedly
    635              *
    636              * @return FailureInterface|SuccessInterface Success with WriteTuplesResponse when the server confirmed the write, or Failure with the error
    637              */
    638             private function processWriteRequest(WriteTuplesRequest $request): FailureInterface | SuccessInterface
    639             {
    640                 // Handle empty requests
+   641    96x          if ($request->isEmpty()) {
    642                     return new Success(new WriteTuplesResponse(
    643                         transactional: $request->isTransactional(),
    644                         totalOperations: 0,
    645                         totalChunks: 0,
    646                         successfulChunks: 0,
    647                         failedChunks: 0,
    648                     ));
    649                 }
    650
    651                 // Transactional mode - single request
+   652    96x          if ($request->isTransactional()) {
    653                     try {
+   654    35x                  $response = $this->httpService->send($request);
    655
+   656    27x                  $lastRequest = $this->httpService->getLastRequest();
    657
+   658    27x                  if (! $lastRequest instanceof RequestInterface) {
    659                             throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request'], );
    660                         }
    661
+   662    27x                  return new Success(WriteTuplesResponse::fromResponse(
+   663    27x                      $response,
+   664    27x                      $lastRequest,
+   665    27x                      $this->validator,
+   666    27x                  ));
+   667    17x              } catch (Throwable $throwable) {
+   668    17x                  return new Failure($throwable);
    669                     }
    670                 }
    671
    672                 // Non-transactional mode - process in chunks
+   673    61x          return $this->processNonTransactional($request);
    674             }
    675
    676             /**
    677              * Send one concurrent group of chunks and judge what came back for each.
    678              *
    679              * When the group's requests cannot be built, nothing in it is sent and every
    680              * chunk fails with what building threw.
    681              *
    682              * @param  HttpService              $httpService The service that sends the group
    683              * @param  list<WriteTuplesRequest> $chunks      The chunks of the group, in chunk order
    684              * @return list<Throwable|null>     For each chunk, null when the server confirmed it, or else what it failed with
    685              */
    686             private function sendGroup(HttpService $httpService, array $chunks): array
    687             {
    688                 try {
+   689    15x              $results = $httpService->sendAll($chunks);
+   690     3x          } catch (Throwable $throwable) {
+   691     3x              return array_fill(0, count($chunks), $throwable);
    692                 }
    693
+   694    15x          return array_map(
+   695    15x              fn (array $result): ?Throwable => $this->chunkError($result[0], $result[1]),
+   696    15x              $results,
+   697    15x          );
    698             }
    699         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

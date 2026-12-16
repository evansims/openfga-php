[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Repositories](README.md) / `HttpTupleRepository.php`

# `src/Repositories/HttpTupleRepository.php`

**100.0%** of lines covered: 186 of 186.

[View on GitHub](https://github.com/evansims/openfga-php/blob/a1facae8b7c2b4e4a88c76ad9fb6703f5464a8f7/src/Repositories/HttpTupleRepository.php) at `a1facae`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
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
     19         use OpenFGA\Services\{HttpServiceInterface, TupleFilterServiceInterface};
     20         use OpenFGA\Translation\Translator;
     21         use Override;
     22         use Psr\Http\Message\RequestInterface;
     23         use ReflectionException;
     24         use RuntimeException;
     25         use Throwable;
     26
     27         use function count;
     28         use function max;
     29         use function min;
     30         use function usleep;
     31
     32         /**
     33          * HTTP implementation of the tuple repository.
     34          *
     35          * This repository handles tuple operations via HTTP requests to the OpenFGA API.
     36          * It converts domain objects to API requests, sends them via the HTTP service,
     37          * and transforms responses back to domain objects. Supports both transactional
     38          * and non-transactional tuple operations with proper error handling.
     39          *
     40          * @see TupleRepositoryInterface For the domain contract
     41          * @see https://openfga.dev/docs/api#/Relationship%20Tuples Tuple operations documentation
     42          */
     43         final readonly class HttpTupleRepository implements TupleRepositoryInterface
     44         {
     45             private const int MAX_PAGE_SIZE = 100;
     46
     47             private const int MAX_TRANSACTIONAL_OPERATIONS = 100;
     48
     49             /**
     50              * @param HttpServiceInterface        $httpService        Service for making HTTP requests
     51              * @param TupleFilterServiceInterface $tupleFilterService Service for filtering duplicate tuples
     52              * @param SchemaValidatorInterface    $validator          Validator for API responses
     53              */
     54             public function __construct(
     55                 private HttpServiceInterface $httpService,
     56                 private TupleFilterServiceInterface $tupleFilterService,
     57                 private SchemaValidatorInterface $validator,
     58             ) {
+    59   152x      }
     60
     61             /**
     62              * @inheritDoc
     63              */
     64             #[Override]
     65             public function delete(
     66                 StoreInterface $store,
     67                 ?AuthorizationModelInterface $model,
     68                 TupleKeysInterface $tuples,
     69                 bool $transactional = true,
     70                 array $options = [],
     71                 ?OnMissingDeletes $onMissingDeletes = null,
     72             ): FailureInterface | SuccessInterface {
     73                 /** @var array{maxParallelRequests?: int, maxTuplesPerChunk?: int, maxRetries?: int, retryDelaySeconds?: float, stopOnFirstError?: bool} $options */
     74                 try {
     75                     // Filter duplicates before deletion
+    76     7x              [, $filteredDeletes] = $this->tupleFilterService->filterDuplicates(null, $tuples);
     77
     78                     // Check if we have any tuples to delete
+    79     6x              if (! $filteredDeletes instanceof TupleKeysInterface || 0 === $filteredDeletes->count()) {
+    80     1x                  return new Success(new WriteTuplesResponse(
+    81     1x                      transactional: $transactional,
+    82     1x                      totalOperations: 0,
+    83     1x                      totalChunks: 0,
+    84     1x                      successfulChunks: 0,
+    85     1x                      failedChunks: 0,
+    86     1x                  ));
     87                     }
     88
     89                     // Validate transactional limit
+    90     5x              if ($transactional && self::MAX_TRANSACTIONAL_OPERATIONS < $filteredDeletes->count()) {
+    91     1x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED, ['count' => $filteredDeletes->count()], )], );
     92                     }
     93
     94                     // Create write request with deletes only
+    95     4x              $request = new WriteTuplesRequest(
+    96     4x                  store: $store->getId(),
+    97     4x                  model: $model?->getId(),
+    98     4x                  writes: null,
+    99     4x                  deletes: $filteredDeletes,
+   100     4x                  transactional: $transactional,
+   101     4x                  maxParallelRequests: $options['maxParallelRequests'] ?? 1,
+   102     4x                  maxTuplesPerChunk: $options['maxTuplesPerChunk'] ?? 100,
+   103     4x                  maxRetries: $options['maxRetries'] ?? 0,
+   104     4x                  retryDelaySeconds: $options['retryDelaySeconds'] ?? 1.0,
+   105     4x                  stopOnFirstError: $options['stopOnFirstError'] ?? false,
+   106     4x                  onMissingDeletes: $onMissingDeletes,
+   107     4x              );
    108
    109                     // Process the request
+   110     4x              return $this->processWriteRequest($request);
+   111     2x          } catch (Throwable $throwable) {
+   112     2x              return new Failure($throwable);
    113                 }
    114             }
    115
    116             /**
    117              * @inheritDoc
    118              */
    119             #[Override]
    120             public function listChanges(
    121                 StoreInterface $store,
    122                 ?string $type = null,
    123                 ?DateTimeImmutable $startTime = null,
    124                 ?string $continuationToken = null,
    125                 ?int $pageSize = null,
    126             ): FailureInterface | SuccessInterface {
    127                 try {
    128                     // Normalize page size
+   129    17x              $pageSize = null !== $pageSize ? max(1, min($pageSize, self::MAX_PAGE_SIZE)) : null;
    130
+   131    17x              $request = new ListTupleChangesRequest(
+   132    17x                  store: $store->getId(),
+   133    17x                  continuationToken: $continuationToken,
+   134    17x                  pageSize: $pageSize,
+   135    17x                  type: $type,
+   136    17x                  startTime: $startTime,
+   137    17x              );
    138
+   139    17x              $response = $this->httpService->send($request);
    140
+   141    12x              $lastRequest = $this->httpService->getLastRequest();
    142
+   143    12x              if (! $lastRequest instanceof RequestInterface) {
+   144     1x                  throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request'], );
    145                     }
    146
+   147    11x              return new Success(ListTupleChangesResponse::fromResponse(
+   148    11x                  $response,
+   149    11x                  $lastRequest,
+   150    11x                  $this->validator,
+   151    11x              ));
+   152     7x          } catch (Throwable $throwable) {
+   153     7x              return new Failure($throwable);
    154                 }
    155             }
    156
    157             /**
    158              * @inheritDoc
    159              */
    160             #[Override]
    161             public function read(
    162                 StoreInterface $store,
    163                 TupleKeyInterface $filter,
    164                 ?string $continuationToken = null,
    165                 ?int $pageSize = null,
    166                 ?Consistency $consistency = null,
    167             ): FailureInterface | SuccessInterface {
    168                 try {
    169                     // Normalize page size
+   170    31x              $pageSize = null !== $pageSize ? max(1, min($pageSize, self::MAX_PAGE_SIZE)) : null;
    171
+   172    31x              $request = new ReadTuplesRequest(
+   173    31x                  tupleKey: $filter,
+   174    31x                  store: $store->getId(),
+   175    31x                  continuationToken: $continuationToken,
+   176    31x                  pageSize: $pageSize,
+   177    31x                  consistency: $consistency,
+   178    31x              );
    179
+   180    30x              $response = $this->httpService->send($request);
    181
+   182    25x              $lastRequest = $this->httpService->getLastRequest();
    183
+   184    25x              if (! $lastRequest instanceof RequestInterface) {
+   185     1x                  throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request'], );
    186                     }
    187
+   188    24x              return new Success(ReadTuplesResponse::fromResponse(
+   189    24x                  $response,
+   190    24x                  $lastRequest,
+   191    24x                  $this->validator,
+   192    24x              ));
+   193     9x          } catch (Throwable $throwable) {
+   194     9x              return new Failure($throwable);
    195                 }
    196             }
    197
    198             /**
    199              * @inheritDoc
    200              */
    201             #[Override]
    202             public function write(
    203                 StoreInterface $store,
    204                 ?AuthorizationModelInterface $model,
    205                 TupleKeysInterface $tuples,
    206                 bool $transactional = true,
    207                 array $options = [],
    208                 ?OnDuplicateWrites $onDuplicateWrites = null,
    209             ): FailureInterface | SuccessInterface {
    210                 /** @var array{maxParallelRequests?: int, maxTuplesPerChunk?: int, maxRetries?: int, retryDelaySeconds?: float, stopOnFirstError?: bool} $options */
    211                 try {
    212                     // Filter duplicates before writing
+   213    15x              [$filteredWrites, ] = $this->tupleFilterService->filterDuplicates($tuples, null);
    214
    215                     // Check if we have any tuples to write
+   216    15x              if (! $filteredWrites instanceof TupleKeysInterface || 0 === $filteredWrites->count()) {
+   217     1x                  return new Success(new WriteTuplesResponse(
+   218     1x                      transactional: $transactional,
+   219     1x                      totalOperations: 0,
+   220     1x                      totalChunks: 0,
+   221     1x                      successfulChunks: 0,
+   222     1x                      failedChunks: 0,
+   223     1x                  ));
    224                     }
    225
    226                     // Validate transactional limit
+   227    14x              if ($transactional && self::MAX_TRANSACTIONAL_OPERATIONS < $filteredWrites->count()) {
+   228     1x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED, ['count' => $filteredWrites->count()], )], );
    229                     }
    230
    231                     // Create write request with writes only
+   232    13x              $request = new WriteTuplesRequest(
+   233    13x                  store: $store->getId(),
+   234    13x                  model: $model?->getId(),
+   235    13x                  writes: $filteredWrites,
+   236    13x                  deletes: null,
+   237    13x                  transactional: $transactional,
+   238    13x                  maxParallelRequests: $options['maxParallelRequests'] ?? 1,
+   239    13x                  maxTuplesPerChunk: $options['maxTuplesPerChunk'] ?? 100,
+   240    13x                  maxRetries: $options['maxRetries'] ?? 0,
+   241    13x                  retryDelaySeconds: $options['retryDelaySeconds'] ?? 1.0,
+   242    13x                  stopOnFirstError: $options['stopOnFirstError'] ?? false,
+   243    13x                  onDuplicateWrites: $onDuplicateWrites,
+   244    13x              );
    245
    246                     // Process the request
+   247    13x              return $this->processWriteRequest($request);
+   248     1x          } catch (Throwable $throwable) {
+   249     1x              return new Failure($throwable);
    250                 }
    251             }
    252
    253             /**
    254              * Write and delete tuples in a single operation.
    255              *
    256              * @param  StoreInterface                    $store             The store to operate on
    257              * @param  AuthorizationModelInterface|null  $model             The authorization model to validate against, or null
    258              *                                                              for the store's latest model
    259              * @param  TupleKeysInterface|null           $writes            Tuples to write (optional)
    260              * @param  TupleKeysInterface|null           $deletes           Tuples to delete (optional)
    261              * @param  bool                              $transactional     Whether to use transactional mode
    262              * @param  array<string, mixed>              $options           Additional options for non-transactional mode
    263              * @param  OnDuplicateWrites|null            $onDuplicateWrites How the server treats a write of a tuple already
    264              *                                                              stored; null or Error fails, Ignore skips it only
    265              *                                                              when its condition matches
    266              * @param  OnMissingDeletes|null             $onMissingDeletes  How the server treats a delete of a tuple that
    267              *                                                              does not exist; null or Error fails, Ignore skips it
    268              * @return FailureInterface|SuccessInterface Result of the operation
    269              */
    270             #[Override]
    271             public function writeAndDelete(
    272                 StoreInterface $store,
    273                 ?AuthorizationModelInterface $model,
    274                 ?TupleKeysInterface $writes = null,
    275                 ?TupleKeysInterface $deletes = null,
    276                 bool $transactional = true,
    277                 array $options = [],
    278                 ?OnDuplicateWrites $onDuplicateWrites = null,
    279                 ?OnMissingDeletes $onMissingDeletes = null,
    280             ): FailureInterface | SuccessInterface {
    281                 /** @var array{maxParallelRequests?: int, maxTuplesPerChunk?: int, maxRetries?: int, retryDelaySeconds?: float, stopOnFirstError?: bool} $options */
    282                 try {
    283                     // Filter duplicates
+   284    70x              [$filteredWrites, $filteredDeletes] = $this->tupleFilterService->filterDuplicates($writes, $deletes);
    285
    286                     // Check if we have any operations
+   287    64x              $writeCount = $filteredWrites?->count() ?? 0;
+   288    64x              $deleteCount = $filteredDeletes?->count() ?? 0;
+   289    64x              $totalOperations = $writeCount + $deleteCount;
    290
+   291    64x              if (0 === $totalOperations) {
    292                         return new Success(new WriteTuplesResponse(
    293                             transactional: $transactional,
    294                             totalOperations: 0,
    295                             totalChunks: 0,
    296                             successfulChunks: 0,
    297                             failedChunks: 0,
    298                         ));
    299                     }
    300
    301                     // Validate transactional limit
+   302    64x              if ($transactional && self::MAX_TRANSACTIONAL_OPERATIONS < $totalOperations) {
+   303     3x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED, ['count' => $totalOperations], ), ]);
    304                     }
    305
    306                     // Create write request with both writes and deletes
+   307    61x              $request = new WriteTuplesRequest(
+   308    61x                  store: $store->getId(),
+   309    61x                  model: $model?->getId(),
+   310    61x                  writes: $filteredWrites,
+   311    61x                  deletes: $filteredDeletes,
+   312    61x                  transactional: $transactional,
+   313    61x                  maxParallelRequests: $options['maxParallelRequests'] ?? 1,
+   314    61x                  maxTuplesPerChunk: $options['maxTuplesPerChunk'] ?? 100,
+   315    61x                  maxRetries: $options['maxRetries'] ?? 0,
+   316    61x                  retryDelaySeconds: $options['retryDelaySeconds'] ?? 1.0,
+   317    61x                  stopOnFirstError: $options['stopOnFirstError'] ?? false,
+   318    61x                  onDuplicateWrites: $onDuplicateWrites,
+   319    61x                  onMissingDeletes: $onMissingDeletes,
+   320    61x              );
    321
    322                     // Process the request
+   323    61x              return $this->processWriteRequest($request);
+   324     9x          } catch (Throwable $throwable) {
+   325     9x              return new Failure($throwable);
    326                 }
    327             }
    328
    329             /**
    330              * Process a single chunk with retry logic.
    331              *
    332              * The chunk is sent again, after a growing wait, only when the server
    333              * answered 409, 429, or 5xx and retries remain. Any other failure is
    334              * returned at once: a transport error leaves the outcome unknown, since
    335              * the server may have applied the chunk, and any other answer would not
    336              * change on a second try.
    337              *
    338              * @param WriteTuplesRequest $chunk           The chunk to process
    339              * @param WriteTuplesRequest $originalRequest The original request for retry settings
    340              *
    341              * @throws RuntimeException If retry logic fails unexpectedly
    342              *
    343              * @return FailureInterface|SuccessInterface Result of the chunk processing
    344              */
    345             private function processChunkWithRetries(
    346                 WriteTuplesRequest $chunk,
    347                 WriteTuplesRequest $originalRequest,
    348             ): FailureInterface | SuccessInterface {
+   349    43x          $attempt = 0;
+   350    43x          $maxRetries = $originalRequest->getMaxRetries();
+   351    43x          $retryDelaySeconds = $originalRequest->getRetryDelaySeconds();
    352
+   353    43x          while ($attempt <= $maxRetries) {
    354                     try {
+   355    43x                  $response = $this->httpService->send($chunk);
    356
+   357    36x                  $lastRequest = $this->httpService->getLastRequest();
    358
+   359    36x                  if (! $lastRequest instanceof RequestInterface) {
    360                             // For successful responses, we can create a basic WriteTuplesResponse
    361                             // even if we couldn't capture the request (for example in test scenarios)
+   362     1x                      if (200 <= $response->getStatusCode() && 300 > $response->getStatusCode()) {
+   363     1x                          return new Success(new WriteTuplesResponse(
+   364     1x                              transactional: $originalRequest->isTransactional(),
+   365     1x                              totalOperations: $chunk->getTotalOperations(),
+   366     1x                              totalChunks: 1,
+   367     1x                              successfulChunks: 1,
+   368     1x                              failedChunks: 0,
+   369     1x                          ));
    370                             }
    371
    372                             throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request'], );
    373                         }
    374
+   375    35x                  return new Success(WriteTuplesResponse::fromResponse(
+   376    35x                      $response,
+   377    35x                      $lastRequest,
+   378    35x                      $this->validator,
+   379    35x                  ));
+   380    32x              } catch (Throwable $throwable) {
+   381    32x                  if ($attempt === $maxRetries || ! ChunkRetry::shouldRetry($throwable)) {
+   382    29x                      return new Failure($throwable);
    383                         }
    384
+   385    11x                  usleep(ChunkRetry::delayMicroseconds(
+   386    11x                      $retryDelaySeconds,
+   387    11x                      $attempt,
+   388    11x                      $throwable instanceof NetworkException ? $throwable->response() : null,
+   389    11x                  ));
    390
+   391    11x                  ++$attempt;
    392                     }
    393                 }
    394
    395                 // This should never be reached, but satisfy static analysis
    396                 throw new RuntimeException('Unexpected error in retry logic');
    397             }
    398
    399             /**
    400              * Process a non-transactional write request in chunks.
    401              *
    402              * The write succeeds when the server confirmed at least one chunk; the
    403              * response then lists every chunk that failed. When no chunk was confirmed,
    404              * or any chunk failed authentication, the write fails with that error and
    405              * no further chunks are sent after an authentication failure.
    406              *
    407              * @param WriteTuplesRequest $request The request to process
    408              *
    409              * @throws ClientThrowable          If a chunk cannot be built or a failed chunk error cannot be retrieved
    410              * @throws InvalidArgumentException If chunk size is invalid
    411              * @throws ReflectionException      If exception location capture fails
    412              * @throws RuntimeException         If retry logic fails unexpectedly
    413              *
    414              * @return FailureInterface|SuccessInterface Success with the per-chunk WriteTuplesResponse, or Failure with the first error
    415              */
    416             private function processNonTransactional(WriteTuplesRequest $request): FailureInterface | SuccessInterface
    417             {
+   418    43x          $chunks = $request->chunk($request->getMaxTuplesPerChunk());
+   419    43x          $totalChunks = count($chunks);
+   420    43x          $successfulChunks = 0;
+   421    43x          $failedChunks = 0;
    422
    423                 /** @var list<Throwable> $errors */
+   424    43x          $errors = [];
    425
+   426    43x          foreach ($chunks as $chunk) {
+   427    43x              $result = $this->processChunkWithRetries($chunk, $request);
    428
+   429    43x              if ($result instanceof SuccessInterface) {
+   430    19x                  ++$successfulChunks;
    431
+   432    19x                  continue;
    433                     }
    434
+   435    29x              $error = $result->err();
    436
+   437    29x              if ($error instanceof AuthenticationException) {
+   438     3x                  return new Failure($error);
    439                     }
    440
+   441    26x              ++$failedChunks;
+   442    26x              $errors[] = $error;
    443
+   444    26x              if ($request->getStopOnFirstError()) {
+   445     3x                  break;
    446                     }
    447                 }
    448
+   449    40x          if (0 === $successfulChunks && [] !== $errors) {
+   450    22x              return new Failure($errors[0]);
    451                 }
    452
+   453    18x          return new Success(new WriteTuplesResponse(
+   454    18x              transactional: false,
+   455    18x              totalOperations: $request->getTotalOperations(),
+   456    18x              totalChunks: $totalChunks,
+   457    18x              successfulChunks: $successfulChunks,
+   458    18x              failedChunks: $failedChunks,
+   459    18x              errors: $errors,
+   460    18x          ));
    461             }
    462
    463             /**
    464              * Process a write request in either transactional or non-transactional mode.
    465              *
    466              * @param WriteTuplesRequest $request The request to process
    467              *
    468              * @throws ClientThrowable          If request processing fails
    469              * @throws InvalidArgumentException If request validation fails
    470              * @throws ReflectionException      If exception location capture fails
    471              * @throws RuntimeException         If retry logic fails unexpectedly
    472              *
    473              * @return FailureInterface|SuccessInterface Success with WriteTuplesResponse when the server confirmed the write, or Failure with the error
    474              */
    475             private function processWriteRequest(WriteTuplesRequest $request): FailureInterface | SuccessInterface
    476             {
    477                 // Handle empty requests
+   478    78x          if ($request->isEmpty()) {
    479                     return new Success(new WriteTuplesResponse(
    480                         transactional: $request->isTransactional(),
    481                         totalOperations: 0,
    482                         totalChunks: 0,
    483                         successfulChunks: 0,
    484                         failedChunks: 0,
    485                     ));
    486                 }
    487
    488                 // Transactional mode - single request
+   489    78x          if ($request->isTransactional()) {
    490                     try {
+   491    35x                  $response = $this->httpService->send($request);
    492
+   493    27x                  $lastRequest = $this->httpService->getLastRequest();
    494
+   495    27x                  if (! $lastRequest instanceof RequestInterface) {
    496                             throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request'], );
    497                         }
    498
+   499    27x                  return new Success(WriteTuplesResponse::fromResponse(
+   500    27x                      $response,
+   501    27x                      $lastRequest,
+   502    27x                      $this->validator,
+   503    27x                  ));
+   504    17x              } catch (Throwable $throwable) {
+   505    17x                  return new Failure($throwable);
    506                     }
    507                 }
    508
    509                 // Non-transactional mode - process in chunks
+   510    43x          return $this->processNonTransactional($request);
    511             }
    512         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Repositories](README.md) / `HttpTupleRepository.php`

# `src/Repositories/HttpTupleRepository.php`

**100.0%** of lines covered: 182 of 182.

[View on GitHub](https://github.com/evansims/openfga-php/blob/471fa586f6f3ec67442b803b95db5960ee285ec2/src/Repositories/HttpTupleRepository.php) at `471fa58`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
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
      9         use OpenFGA\Exceptions\{AuthenticationException, ClientError, ClientThrowable};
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
+    59   145x      }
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
+   129    16x              $pageSize = null !== $pageSize ? max(1, min($pageSize, self::MAX_PAGE_SIZE)) : null;
    130
+   131    16x              $request = new ListTupleChangesRequest(
+   132    16x                  store: $store->getId(),
+   133    16x                  continuationToken: $continuationToken,
+   134    16x                  pageSize: $pageSize,
+   135    16x                  type: $type,
+   136    16x                  startTime: $startTime,
+   137    16x              );
    138
+   139    16x              $response = $this->httpService->send($request);
    140
+   141    11x              $lastRequest = $this->httpService->getLastRequest();
    142
+   143    11x              if (! $lastRequest instanceof RequestInterface) {
+   144     1x                  throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request'], );
    145                     }
    146
+   147    10x              return new Success(ListTupleChangesResponse::fromResponse(
+   148    10x                  $response,
+   149    10x                  $lastRequest,
+   150    10x                  $this->validator,
+   151    10x              ));
+   152     6x          } catch (Throwable $throwable) {
+   153     6x              return new Failure($throwable);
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
+   170    30x              $pageSize = null !== $pageSize ? max(1, min($pageSize, self::MAX_PAGE_SIZE)) : null;
    171
+   172    30x              $request = new ReadTuplesRequest(
+   173    30x                  tupleKey: $filter,
+   174    30x                  store: $store->getId(),
+   175    30x                  continuationToken: $continuationToken,
+   176    30x                  pageSize: $pageSize,
+   177    30x                  consistency: $consistency,
+   178    30x              );
    179
+   180    29x              $response = $this->httpService->send($request);
    181
+   182    24x              $lastRequest = $this->httpService->getLastRequest();
    183
+   184    24x              if (! $lastRequest instanceof RequestInterface) {
+   185     1x                  throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request'], );
    186                     }
    187
+   188    23x              return new Success(ReadTuplesResponse::fromResponse(
+   189    23x                  $response,
+   190    23x                  $lastRequest,
+   191    23x                  $this->validator,
+   192    23x              ));
+   193     8x          } catch (Throwable $throwable) {
+   194     8x              return new Failure($throwable);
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
+   213    14x              [$filteredWrites, ] = $this->tupleFilterService->filterDuplicates($tuples, null);
    214
    215                     // Check if we have any tuples to write
+   216    14x              if (! $filteredWrites instanceof TupleKeysInterface || 0 === $filteredWrites->count()) {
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
+   227    13x              if ($transactional && self::MAX_TRANSACTIONAL_OPERATIONS < $filteredWrites->count()) {
+   228     1x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED, ['count' => $filteredWrites->count()], )], );
    229                     }
    230
    231                     // Create write request with writes only
+   232    12x              $request = new WriteTuplesRequest(
+   233    12x                  store: $store->getId(),
+   234    12x                  model: $model?->getId(),
+   235    12x                  writes: $filteredWrites,
+   236    12x                  deletes: null,
+   237    12x                  transactional: $transactional,
+   238    12x                  maxParallelRequests: $options['maxParallelRequests'] ?? 1,
+   239    12x                  maxTuplesPerChunk: $options['maxTuplesPerChunk'] ?? 100,
+   240    12x                  maxRetries: $options['maxRetries'] ?? 0,
+   241    12x                  retryDelaySeconds: $options['retryDelaySeconds'] ?? 1.0,
+   242    12x                  stopOnFirstError: $options['stopOnFirstError'] ?? false,
+   243    12x                  onDuplicateWrites: $onDuplicateWrites,
+   244    12x              );
    245
    246                     // Process the request
+   247    12x              return $this->processWriteRequest($request);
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
+   284    66x              [$filteredWrites, $filteredDeletes] = $this->tupleFilterService->filterDuplicates($writes, $deletes);
    285
    286                     // Check if we have any operations
+   287    60x              $writeCount = $filteredWrites?->count() ?? 0;
+   288    60x              $deleteCount = $filteredDeletes?->count() ?? 0;
+   289    60x              $totalOperations = $writeCount + $deleteCount;
    290
+   291    60x              if (0 === $totalOperations) {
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
+   302    60x              if ($transactional && self::MAX_TRANSACTIONAL_OPERATIONS < $totalOperations) {
+   303     3x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED, ['count' => $totalOperations], ), ]);
    304                     }
    305
    306                     // Create write request with both writes and deletes
+   307    57x              $request = new WriteTuplesRequest(
+   308    57x                  store: $store->getId(),
+   309    57x                  model: $model?->getId(),
+   310    57x                  writes: $filteredWrites,
+   311    57x                  deletes: $filteredDeletes,
+   312    57x                  transactional: $transactional,
+   313    57x                  maxParallelRequests: $options['maxParallelRequests'] ?? 1,
+   314    57x                  maxTuplesPerChunk: $options['maxTuplesPerChunk'] ?? 100,
+   315    57x                  maxRetries: $options['maxRetries'] ?? 0,
+   316    57x                  retryDelaySeconds: $options['retryDelaySeconds'] ?? 1.0,
+   317    57x                  stopOnFirstError: $options['stopOnFirstError'] ?? false,
+   318    57x                  onDuplicateWrites: $onDuplicateWrites,
+   319    57x                  onMissingDeletes: $onMissingDeletes,
+   320    57x              );
    321
    322                     // Process the request
+   323    57x              return $this->processWriteRequest($request);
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
+   349    40x          $attempt = 0;
+   350    40x          $maxRetries = $originalRequest->getMaxRetries();
+   351    40x          $retryDelaySeconds = $originalRequest->getRetryDelaySeconds();
    352
+   353    40x          while ($attempt <= $maxRetries) {
    354                     try {
+   355    40x                  $response = $this->httpService->send($chunk);
    356
+   357    33x                  $lastRequest = $this->httpService->getLastRequest();
    358
+   359    33x                  if (! $lastRequest instanceof RequestInterface) {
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
+   375    32x                  return new Success(WriteTuplesResponse::fromResponse(
+   376    32x                      $response,
+   377    32x                      $lastRequest,
+   378    32x                      $this->validator,
+   379    32x                  ));
+   380    29x              } catch (Throwable $throwable) {
+   381    29x                  if ($attempt === $maxRetries || ! ChunkRetry::shouldRetry($throwable)) {
+   382    27x                      return new Failure($throwable);
    383                         }
    384
+   385     9x                  usleep(ChunkRetry::delayMicroseconds($retryDelaySeconds, $attempt));
    386
+   387     9x                  ++$attempt;
    388                     }
    389                 }
    390
    391                 // This should never be reached, but satisfy static analysis
    392                 throw new RuntimeException('Unexpected error in retry logic');
    393             }
    394
    395             /**
    396              * Process a non-transactional write request in chunks.
    397              *
    398              * The write succeeds when the server confirmed at least one chunk; the
    399              * response then lists every chunk that failed. When no chunk was confirmed,
    400              * or any chunk failed authentication, the write fails with that error and
    401              * no further chunks are sent after an authentication failure.
    402              *
    403              * @param WriteTuplesRequest $request The request to process
    404              *
    405              * @throws ClientThrowable          If a chunk cannot be built or a failed chunk error cannot be retrieved
    406              * @throws InvalidArgumentException If chunk size is invalid
    407              * @throws ReflectionException      If exception location capture fails
    408              * @throws RuntimeException         If retry logic fails unexpectedly
    409              *
    410              * @return FailureInterface|SuccessInterface Success with the per-chunk WriteTuplesResponse, or Failure with the first error
    411              */
    412             private function processNonTransactional(WriteTuplesRequest $request): FailureInterface | SuccessInterface
    413             {
+   414    40x          $chunks = $request->chunk($request->getMaxTuplesPerChunk());
+   415    40x          $totalChunks = count($chunks);
+   416    40x          $successfulChunks = 0;
+   417    40x          $failedChunks = 0;
    418
    419                 /** @var list<Throwable> $errors */
+   420    40x          $errors = [];
    421
+   422    40x          foreach ($chunks as $chunk) {
+   423    40x              $result = $this->processChunkWithRetries($chunk, $request);
    424
+   425    40x              if ($result instanceof SuccessInterface) {
+   426    18x                  ++$successfulChunks;
    427
+   428    18x                  continue;
    429                     }
    430
+   431    27x              $error = $result->err();
    432
+   433    27x              if ($error instanceof AuthenticationException) {
+   434     3x                  return new Failure($error);
    435                     }
    436
+   437    24x              ++$failedChunks;
+   438    24x              $errors[] = $error;
    439
+   440    24x              if ($request->getStopOnFirstError()) {
+   441     3x                  break;
    442                     }
    443                 }
    444
+   445    37x          if (0 === $successfulChunks && [] !== $errors) {
+   446    20x              return new Failure($errors[0]);
    447                 }
    448
+   449    17x          return new Success(new WriteTuplesResponse(
+   450    17x              transactional: false,
+   451    17x              totalOperations: $request->getTotalOperations(),
+   452    17x              totalChunks: $totalChunks,
+   453    17x              successfulChunks: $successfulChunks,
+   454    17x              failedChunks: $failedChunks,
+   455    17x              errors: $errors,
+   456    17x          ));
    457             }
    458
    459             /**
    460              * Process a write request in either transactional or non-transactional mode.
    461              *
    462              * @param WriteTuplesRequest $request The request to process
    463              *
    464              * @throws ClientThrowable          If request processing fails
    465              * @throws InvalidArgumentException If request validation fails
    466              * @throws ReflectionException      If exception location capture fails
    467              * @throws RuntimeException         If retry logic fails unexpectedly
    468              *
    469              * @return FailureInterface|SuccessInterface Success with WriteTuplesResponse when the server confirmed the write, or Failure with the error
    470              */
    471             private function processWriteRequest(WriteTuplesRequest $request): FailureInterface | SuccessInterface
    472             {
    473                 // Handle empty requests
+   474    73x          if ($request->isEmpty()) {
    475                     return new Success(new WriteTuplesResponse(
    476                         transactional: $request->isTransactional(),
    477                         totalOperations: 0,
    478                         totalChunks: 0,
    479                         successfulChunks: 0,
    480                         failedChunks: 0,
    481                     ));
    482                 }
    483
    484                 // Transactional mode - single request
+   485    73x          if ($request->isTransactional()) {
    486                     try {
+   487    33x                  $response = $this->httpService->send($request);
    488
+   489    25x                  $lastRequest = $this->httpService->getLastRequest();
    490
+   491    25x                  if (! $lastRequest instanceof RequestInterface) {
    492                             throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request'], );
    493                         }
    494
+   495    25x                  return new Success(WriteTuplesResponse::fromResponse(
+   496    25x                      $response,
+   497    25x                      $lastRequest,
+   498    25x                      $this->validator,
+   499    25x                  ));
+   500    16x              } catch (Throwable $throwable) {
+   501    16x                  return new Failure($throwable);
    502                     }
    503                 }
    504
    505                 // Non-transactional mode - process in chunks
+   506    40x          return $this->processNonTransactional($request);
    507             }
    508         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

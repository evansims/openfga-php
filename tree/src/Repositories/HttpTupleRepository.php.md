[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Repositories](README.md) / `HttpTupleRepository.php`

# `src/Repositories/HttpTupleRepository.php`

**100.0%** of lines covered: 177 of 177.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Repositories/HttpTupleRepository.php) at `47f6198`

## Uncovered lines

None.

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
     13         use OpenFGA\Network\ChunkRetry;
     14         use OpenFGA\Requests\{ListTupleChangesRequest, ReadTuplesRequest, WriteTuplesRequest};
     15         use OpenFGA\Responses\{ListTupleChangesResponse, ReadTuplesResponse, WriteTuplesResponse};
     16         use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
     17         use OpenFGA\Schemas\SchemaValidatorInterface;
     18         use OpenFGA\Services\{HttpServiceInterface, TupleFilterServiceInterface};
     19         use OpenFGA\Translation\Translator;
     20         use Override;
     21         use Psr\Http\Message\RequestInterface;
     22         use ReflectionException;
     23         use RuntimeException;
     24         use Throwable;
     25
     26         use function count;
     27         use function max;
     28         use function min;
     29         use function usleep;
     30
     31         /**
     32          * HTTP implementation of the tuple repository.
     33          *
     34          * This repository handles tuple operations via HTTP requests to the OpenFGA API.
     35          * It converts domain objects to API requests, sends them via the HTTP service,
     36          * and transforms responses back to domain objects. Supports both transactional
     37          * and non-transactional tuple operations with proper error handling.
     38          *
     39          * @see TupleRepositoryInterface For the domain contract
     40          * @see https://openfga.dev/docs/api#/Relationship%20Tuples Tuple operations documentation
     41          */
     42         final readonly class HttpTupleRepository implements TupleRepositoryInterface
     43         {
     44             private const int MAX_PAGE_SIZE = 100;
     45
     46             private const int MAX_TRANSACTIONAL_OPERATIONS = 100;
     47
     48             /**
     49              * @param HttpServiceInterface        $httpService        Service for making HTTP requests
     50              * @param TupleFilterServiceInterface $tupleFilterService Service for filtering duplicate tuples
     51              * @param SchemaValidatorInterface    $validator          Validator for API responses
     52              */
     53             public function __construct(
     54                 private HttpServiceInterface $httpService,
     55                 private TupleFilterServiceInterface $tupleFilterService,
     56                 private SchemaValidatorInterface $validator,
     57             ) {
+    58   133x      }
     59
     60             /**
     61              * @inheritDoc
     62              */
     63             #[Override]
     64             public function delete(
     65                 StoreInterface $store,
     66                 AuthorizationModelInterface $model,
     67                 TupleKeysInterface $tuples,
     68                 bool $transactional = true,
     69                 array $options = [],
     70             ): FailureInterface | SuccessInterface {
     71                 /** @var array{maxParallelRequests?: int, maxTuplesPerChunk?: int, maxRetries?: int, retryDelaySeconds?: float, stopOnFirstError?: bool} $options */
     72                 try {
     73                     // Filter duplicates before deletion
+    74     5x              [, $filteredDeletes] = $this->tupleFilterService->filterDuplicates(null, $tuples);
     75
     76                     // Check if we have any tuples to delete
+    77     4x              if (! $filteredDeletes instanceof TupleKeysInterface || 0 === $filteredDeletes->count()) {
+    78     1x                  return new Success(new WriteTuplesResponse(
+    79     1x                      transactional: $transactional,
+    80     1x                      totalOperations: 0,
+    81     1x                      totalChunks: 0,
+    82     1x                      successfulChunks: 0,
+    83     1x                      failedChunks: 0,
+    84     1x                  ));
     85                     }
     86
     87                     // Validate transactional limit
+    88     3x              if ($transactional && self::MAX_TRANSACTIONAL_OPERATIONS < $filteredDeletes->count()) {
+    89     1x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED, ['count' => $filteredDeletes->count()], )], );
     90                     }
     91
     92                     // Create write request with deletes only
+    93     2x              $request = new WriteTuplesRequest(
+    94     2x                  store: $store->getId(),
+    95     2x                  model: $model->getId(),
+    96     2x                  writes: null,
+    97     2x                  deletes: $filteredDeletes,
+    98     2x                  transactional: $transactional,
+    99     2x                  maxParallelRequests: $options['maxParallelRequests'] ?? 1,
+   100     2x                  maxTuplesPerChunk: $options['maxTuplesPerChunk'] ?? 100,
+   101     2x                  maxRetries: $options['maxRetries'] ?? 0,
+   102     2x                  retryDelaySeconds: $options['retryDelaySeconds'] ?? 1.0,
+   103     2x                  stopOnFirstError: $options['stopOnFirstError'] ?? false,
+   104     2x              );
    105
    106                     // Process the request
+   107     2x              return $this->processWriteRequest($request);
+   108     2x          } catch (Throwable $throwable) {
+   109     2x              return new Failure($throwable);
    110                 }
    111             }
    112
    113             /**
    114              * @inheritDoc
    115              */
    116             #[Override]
    117             public function listChanges(
    118                 StoreInterface $store,
    119                 ?string $type = null,
    120                 ?DateTimeImmutable $startTime = null,
    121                 ?string $continuationToken = null,
    122                 ?int $pageSize = null,
    123             ): FailureInterface | SuccessInterface {
    124                 try {
    125                     // Normalize page size
+   126    16x              $pageSize = null !== $pageSize ? max(1, min($pageSize, self::MAX_PAGE_SIZE)) : null;
    127
+   128    16x              $request = new ListTupleChangesRequest(
+   129    16x                  store: $store->getId(),
+   130    16x                  continuationToken: $continuationToken,
+   131    16x                  pageSize: $pageSize,
+   132    16x                  type: $type,
+   133    16x                  startTime: $startTime,
+   134    16x              );
    135
+   136    16x              $response = $this->httpService->send($request);
    137
+   138    11x              $lastRequest = $this->httpService->getLastRequest();
    139
+   140    11x              if (! $lastRequest instanceof RequestInterface) {
+   141     1x                  throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request'], );
    142                     }
    143
+   144    10x              return new Success(ListTupleChangesResponse::fromResponse(
+   145    10x                  $response,
+   146    10x                  $lastRequest,
+   147    10x                  $this->validator,
+   148    10x              ));
+   149     6x          } catch (Throwable $throwable) {
+   150     6x              return new Failure($throwable);
    151                 }
    152             }
    153
    154             /**
    155              * @inheritDoc
    156              */
    157             #[Override]
    158             public function read(
    159                 StoreInterface $store,
    160                 TupleKeyInterface $filter,
    161                 ?string $continuationToken = null,
    162                 ?int $pageSize = null,
    163             ): FailureInterface | SuccessInterface {
    164                 try {
    165                     // Normalize page size
+   166    28x              $pageSize = null !== $pageSize ? max(1, min($pageSize, self::MAX_PAGE_SIZE)) : null;
    167
+   168    28x              $request = new ReadTuplesRequest(
+   169    28x                  tupleKey: $filter,
+   170    28x                  store: $store->getId(),
+   171    28x                  continuationToken: $continuationToken,
+   172    28x                  pageSize: $pageSize,
+   173    28x                  consistency: null, // Can be added to options if needed
+   174    28x              );
    175
+   176    27x              $response = $this->httpService->send($request);
    177
+   178    22x              $lastRequest = $this->httpService->getLastRequest();
    179
+   180    22x              if (! $lastRequest instanceof RequestInterface) {
+   181     1x                  throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request'], );
    182                     }
    183
+   184    21x              return new Success(ReadTuplesResponse::fromResponse(
+   185    21x                  $response,
+   186    21x                  $lastRequest,
+   187    21x                  $this->validator,
+   188    21x              ));
+   189     8x          } catch (Throwable $throwable) {
+   190     8x              return new Failure($throwable);
    191                 }
    192             }
    193
    194             /**
    195              * @inheritDoc
    196              */
    197             #[Override]
    198             public function write(
    199                 StoreInterface $store,
    200                 AuthorizationModelInterface $model,
    201                 TupleKeysInterface $tuples,
    202                 bool $transactional = true,
    203                 array $options = [],
    204             ): FailureInterface | SuccessInterface {
    205                 /** @var array{maxParallelRequests?: int, maxTuplesPerChunk?: int, maxRetries?: int, retryDelaySeconds?: float, stopOnFirstError?: bool} $options */
    206                 try {
    207                     // Filter duplicates before writing
+   208    12x              [$filteredWrites, ] = $this->tupleFilterService->filterDuplicates($tuples, null);
    209
    210                     // Check if we have any tuples to write
+   211    12x              if (! $filteredWrites instanceof TupleKeysInterface || 0 === $filteredWrites->count()) {
+   212     1x                  return new Success(new WriteTuplesResponse(
+   213     1x                      transactional: $transactional,
+   214     1x                      totalOperations: 0,
+   215     1x                      totalChunks: 0,
+   216     1x                      successfulChunks: 0,
+   217     1x                      failedChunks: 0,
+   218     1x                  ));
    219                     }
    220
    221                     // Validate transactional limit
+   222    11x              if ($transactional && self::MAX_TRANSACTIONAL_OPERATIONS < $filteredWrites->count()) {
+   223     1x                  throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED, ['count' => $filteredWrites->count()], )], );
    224                     }
    225
    226                     // Create write request with writes only
+   227    10x              $request = new WriteTuplesRequest(
+   228    10x                  store: $store->getId(),
+   229    10x                  model: $model->getId(),
+   230    10x                  writes: $filteredWrites,
+   231    10x                  deletes: null,
+   232    10x                  transactional: $transactional,
+   233    10x                  maxParallelRequests: $options['maxParallelRequests'] ?? 1,
+   234    10x                  maxTuplesPerChunk: $options['maxTuplesPerChunk'] ?? 100,
+   235    10x                  maxRetries: $options['maxRetries'] ?? 0,
+   236    10x                  retryDelaySeconds: $options['retryDelaySeconds'] ?? 1.0,
+   237    10x                  stopOnFirstError: $options['stopOnFirstError'] ?? false,
+   238    10x              );
    239
    240                     // Process the request
+   241    10x              return $this->processWriteRequest($request);
+   242     1x          } catch (Throwable $throwable) {
+   243     1x              return new Failure($throwable);
    244                 }
    245             }
    246
    247             /**
    248              * Write and delete tuples in a single operation.
    249              *
    250              * @param  StoreInterface                    $store         The store to operate on
    251              * @param  AuthorizationModelInterface       $model         The authorization model to validate against
    252              * @param  TupleKeysInterface|null           $writes        Tuples to write (optional)
    253              * @param  TupleKeysInterface|null           $deletes       Tuples to delete (optional)
    254              * @param  bool                              $transactional Whether to use transactional mode
    255              * @param  array<string, mixed>              $options       Additional options for non-transactional mode
    256              * @return FailureInterface|SuccessInterface Result of the operation
    257              */
    258             #[Override]
    259             public function writeAndDelete(
    260                 StoreInterface $store,
    261                 AuthorizationModelInterface $model,
    262                 ?TupleKeysInterface $writes = null,
    263                 ?TupleKeysInterface $deletes = null,
    264                 bool $transactional = true,
    265                 array $options = [],
    266             ): FailureInterface | SuccessInterface {
    267                 /** @var array{maxParallelRequests?: int, maxTuplesPerChunk?: int, maxRetries?: int, retryDelaySeconds?: float, stopOnFirstError?: bool} $options */
    268                 try {
    269                     // Filter duplicates
+   270    56x              [$filteredWrites, $filteredDeletes] = $this->tupleFilterService->filterDuplicates($writes, $deletes);
    271
    272                     // Check if we have any operations
+   273    50x              $writeCount = $filteredWrites?->count() ?? 0;
+   274    50x              $deleteCount = $filteredDeletes?->count() ?? 0;
+   275    50x              $totalOperations = $writeCount + $deleteCount;
    276
+   277    50x              if (0 === $totalOperations) {
    278                         return new Success(new WriteTuplesResponse(
    279                             transactional: $transactional,
    280                             totalOperations: 0,
    281                             totalChunks: 0,
    282                             successfulChunks: 0,
    283                             failedChunks: 0,
    284                         ));
    285                     }
    286
    287                     // Validate transactional limit
+   288    50x              if ($transactional && self::MAX_TRANSACTIONAL_OPERATIONS < $totalOperations) {
    289                         throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED, ['count' => $totalOperations], ), ]);
    290                     }
    291
    292                     // Create write request with both writes and deletes
+   293    50x              $request = new WriteTuplesRequest(
+   294    50x                  store: $store->getId(),
+   295    50x                  model: $model->getId(),
+   296    50x                  writes: $filteredWrites,
+   297    50x                  deletes: $filteredDeletes,
+   298    50x                  transactional: $transactional,
+   299    50x                  maxParallelRequests: $options['maxParallelRequests'] ?? 1,
+   300    50x                  maxTuplesPerChunk: $options['maxTuplesPerChunk'] ?? 100,
+   301    50x                  maxRetries: $options['maxRetries'] ?? 0,
+   302    50x                  retryDelaySeconds: $options['retryDelaySeconds'] ?? 1.0,
+   303    50x                  stopOnFirstError: $options['stopOnFirstError'] ?? false,
+   304    50x              );
    305
    306                     // Process the request
+   307    50x              return $this->processWriteRequest($request);
+   308     6x          } catch (Throwable $throwable) {
+   309     6x              return new Failure($throwable);
    310                 }
    311             }
    312
    313             /**
    314              * Process a single chunk with retry logic.
    315              *
    316              * The chunk is sent again, after a growing wait, only when the server
    317              * answered 409, 429, or 5xx and retries remain. Any other failure is
    318              * returned at once: a transport error leaves the outcome unknown, since
    319              * the server may have applied the chunk, and any other answer would not
    320              * change on a second try.
    321              *
    322              * @param WriteTuplesRequest $chunk           The chunk to process
    323              * @param WriteTuplesRequest $originalRequest The original request for retry settings
    324              *
    325              * @throws RuntimeException If retry logic fails unexpectedly
    326              *
    327              * @return FailureInterface|SuccessInterface Result of the chunk processing
    328              */
    329             private function processChunkWithRetries(
    330                 WriteTuplesRequest $chunk,
    331                 WriteTuplesRequest $originalRequest,
    332             ): FailureInterface | SuccessInterface {
+   333    40x          $attempt = 0;
+   334    40x          $maxRetries = $originalRequest->getMaxRetries();
+   335    40x          $retryDelaySeconds = $originalRequest->getRetryDelaySeconds();
    336
+   337    40x          while ($attempt <= $maxRetries) {
    338                     try {
+   339    40x                  $response = $this->httpService->send($chunk);
    340
+   341    33x                  $lastRequest = $this->httpService->getLastRequest();
    342
+   343    33x                  if (! $lastRequest instanceof RequestInterface) {
    344                             // For successful responses, we can create a basic WriteTuplesResponse
    345                             // even if we couldn't capture the request (for example in test scenarios)
+   346     1x                      if (200 <= $response->getStatusCode() && 300 > $response->getStatusCode()) {
+   347     1x                          return new Success(new WriteTuplesResponse(
+   348     1x                              transactional: $originalRequest->isTransactional(),
+   349     1x                              totalOperations: $chunk->getTotalOperations(),
+   350     1x                              totalChunks: 1,
+   351     1x                              successfulChunks: 1,
+   352     1x                              failedChunks: 0,
+   353     1x                          ));
    354                             }
    355
    356                             throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request'], );
    357                         }
    358
+   359    32x                  return new Success(WriteTuplesResponse::fromResponse(
+   360    32x                      $response,
+   361    32x                      $lastRequest,
+   362    32x                      $this->validator,
+   363    32x                  ));
+   364    29x              } catch (Throwable $throwable) {
+   365    29x                  if ($attempt === $maxRetries || ! ChunkRetry::shouldRetry($throwable)) {
+   366    27x                      return new Failure($throwable);
    367                         }
    368
+   369     9x                  usleep(ChunkRetry::delayMicroseconds($retryDelaySeconds, $attempt));
    370
+   371     9x                  ++$attempt;
    372                     }
    373                 }
    374
    375                 // This should never be reached, but satisfy static analysis
    376                 throw new RuntimeException('Unexpected error in retry logic');
    377             }
    378
    379             /**
    380              * Process a non-transactional write request in chunks.
    381              *
    382              * The write succeeds when the server confirmed at least one chunk; the
    383              * response then lists every chunk that failed. When no chunk was confirmed,
    384              * or any chunk failed authentication, the write fails with that error and
    385              * no further chunks are sent after an authentication failure.
    386              *
    387              * @param WriteTuplesRequest $request The request to process
    388              *
    389              * @throws ClientThrowable          If a chunk cannot be built or a failed chunk error cannot be retrieved
    390              * @throws InvalidArgumentException If chunk size is invalid
    391              * @throws ReflectionException      If exception location capture fails
    392              * @throws RuntimeException         If retry logic fails unexpectedly
    393              *
    394              * @return FailureInterface|SuccessInterface Success with the per-chunk WriteTuplesResponse, or Failure with the first error
    395              */
    396             private function processNonTransactional(WriteTuplesRequest $request): FailureInterface | SuccessInterface
    397             {
+   398    40x          $chunks = $request->chunk($request->getMaxTuplesPerChunk());
+   399    40x          $totalChunks = count($chunks);
+   400    40x          $successfulChunks = 0;
+   401    40x          $failedChunks = 0;
    402
    403                 /** @var list<Throwable> $errors */
+   404    40x          $errors = [];
    405
+   406    40x          foreach ($chunks as $chunk) {
+   407    40x              $result = $this->processChunkWithRetries($chunk, $request);
    408
+   409    40x              if ($result instanceof SuccessInterface) {
+   410    18x                  ++$successfulChunks;
    411
+   412    18x                  continue;
    413                     }
    414
+   415    27x              $error = $result->err();
    416
+   417    27x              if ($error instanceof AuthenticationException) {
+   418     3x                  return new Failure($error);
    419                     }
    420
+   421    24x              ++$failedChunks;
+   422    24x              $errors[] = $error;
    423
+   424    24x              if ($request->getStopOnFirstError()) {
+   425     3x                  break;
    426                     }
    427                 }
    428
+   429    37x          if (0 === $successfulChunks && [] !== $errors) {
+   430    20x              return new Failure($errors[0]);
    431                 }
    432
+   433    17x          return new Success(new WriteTuplesResponse(
+   434    17x              transactional: false,
+   435    17x              totalOperations: $request->getTotalOperations(),
+   436    17x              totalChunks: $totalChunks,
+   437    17x              successfulChunks: $successfulChunks,
+   438    17x              failedChunks: $failedChunks,
+   439    17x              errors: $errors,
+   440    17x          ));
    441             }
    442
    443             /**
    444              * Process a write request in either transactional or non-transactional mode.
    445              *
    446              * @param WriteTuplesRequest $request The request to process
    447              *
    448              * @throws ClientThrowable          If request processing fails
    449              * @throws InvalidArgumentException If request validation fails
    450              * @throws ReflectionException      If exception location capture fails
    451              * @throws RuntimeException         If retry logic fails unexpectedly
    452              *
    453              * @return FailureInterface|SuccessInterface Success with WriteTuplesResponse when the server confirmed the write, or Failure with the error
    454              */
    455             private function processWriteRequest(WriteTuplesRequest $request): FailureInterface | SuccessInterface
    456             {
    457                 // Handle empty requests
+   458    62x          if ($request->isEmpty()) {
    459                     return new Success(new WriteTuplesResponse(
    460                         transactional: $request->isTransactional(),
    461                         totalOperations: 0,
    462                         totalChunks: 0,
    463                         successfulChunks: 0,
    464                         failedChunks: 0,
    465                     ));
    466                 }
    467
    468                 // Transactional mode - single request
+   469    62x          if ($request->isTransactional()) {
    470                     try {
+   471    22x                  $response = $this->httpService->send($request);
    472
+   473    16x                  $lastRequest = $this->httpService->getLastRequest();
    474
+   475    16x                  if (! $lastRequest instanceof RequestInterface) {
    476                             throw ClientError::Network->exception(context: ['message' => 'Failed to capture HTTP request'], );
    477                         }
    478
+   479    16x                  return new Success(WriteTuplesResponse::fromResponse(
+   480    16x                      $response,
+   481    16x                      $lastRequest,
+   482    16x                      $this->validator,
+   483    16x                  ));
+   484    14x              } catch (Throwable $throwable) {
+   485    14x                  return new Failure($throwable);
    486                     }
    487                 }
    488
    489                 // Non-transactional mode - process in chunks
+   490    40x          return $this->processNonTransactional($request);
    491             }
    492         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

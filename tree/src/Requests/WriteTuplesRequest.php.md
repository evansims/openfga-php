[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `WriteTuplesRequest.php`

# `src/Requests/WriteTuplesRequest.php`

**100.0%** of lines covered: 71 of 71.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Requests/WriteTuplesRequest.php) at `47f6198`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Requests;
      6
      7         use const JSON_THROW_ON_ERROR;
      8
      9         use InvalidArgumentException;
     10         use JsonException;
     11         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
     12         use OpenFGA\Messages;
     13         use OpenFGA\Models\Collections\{TupleKeys, TupleKeysInterface};
     14         use OpenFGA\Models\TupleKeyInterface;
     15         use OpenFGA\Network\{ChunkRetry, RequestContext, RequestMethod};
     16         use OpenFGA\Translation\Translator;
     17         use Override;
     18         use Psr\Http\Message\StreamFactoryInterface;
     19         use ReflectionException;
     20
     21         use function is_nan;
     22         use function max;
     23         use function min;
     24
     25         /**
     26          * Request for writing and deleting relationship tuples in OpenFGA.
     27          *
     28          * This request enables batch creation and deletion of relationship tuples,
     29          * supporting both transactional (all-or-nothing) and non-transactional
     30          * (independent operations) modes. Transactional mode ensures atomic changes,
     31          * while non-transactional mode allows for parallel processing with detailed
     32          * success/failure tracking.
     33          *
     34          * @see WriteTuplesRequestInterface For the complete API specification
     35          * @see https://openfga.dev/docs/api#/Relationship%20Tuples/Write Tuple write API endpoint
     36          */
     37         final readonly class WriteTuplesRequest implements WriteTuplesRequestInterface
     38         {
     39             private int $maxParallelRequests;
     40
     41             private int $maxRetries;
     42
     43             private int $maxTuplesPerChunk;
     44
     45             private float $retryDelaySeconds;
     46
     47             /**
     48              * @param string                  $store               The store ID
     49              * @param string                  $model               Authorization model ID
     50              * @param TupleKeysInterface|null $writes              Tuples to write (optional)
     51              * @param TupleKeysInterface|null $deletes             Tuples to delete (optional)
     52              * @param bool                    $transactional       Whether to use transactional mode (default: true)
     53              * @param int                     $maxParallelRequests Maximum parallel requests for non-transactional mode (default: 1)
     54              * @param int                     $maxTuplesPerChunk   Maximum tuples per chunk for non-transactional mode (default: 100)
     55              * @param int                     $maxRetries          Maximum retries for failed chunks, 0 to 10 (default: 0)
     56              * @param float                   $retryDelaySeconds   Retry delay, 0 to 30 seconds; NAN is 0 (default: 1.0)
     57              * @param bool                    $stopOnFirstError    Stop processing on first error (default: false)
     58              *
     59              * @throws ClientThrowable          If the store ID is empty, "." or "..", or the model ID is empty
     60              * @throws InvalidArgumentException If message translation parameters are invalid
     61              * @throws ReflectionException      If exception location capture fails
     62              */
     63             public function __construct(
     64                 private string $store,
     65                 private string $model,
     66                 private ?TupleKeysInterface $writes = null,
     67                 private ?TupleKeysInterface $deletes = null,
     68                 private bool $transactional = true,
     69                 int $maxParallelRequests = 1,
     70                 int $maxTuplesPerChunk = 100,
     71                 int $maxRetries = 0,
     72                 float $retryDelaySeconds = 1.0,
     73                 private bool $stopOnFirstError = false,
     74             ) {
+    75   122x          if ('' === $this->store) {
+    76     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     77                 }
     78
+    79   121x          PathSegment::assertStore($this->store);
     80
+    81   120x          if ('' === $this->model) {
+    82     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
     83                 }
     84
     85                 // Normalize parameters during initialization
+    86   119x          $this->maxParallelRequests = max(1, $maxParallelRequests);
+    87   119x          $this->maxTuplesPerChunk = max(1, min($maxTuplesPerChunk, 100));
+    88   119x          $this->maxRetries = ChunkRetry::retries($maxRetries);
+    89   119x          $this->retryDelaySeconds = is_nan($retryDelaySeconds)
+    90     1x              ? 0.0
+    91   118x              : min(ChunkRetry::MAX_DELAY_SECONDS, max(0.0, $retryDelaySeconds));
     92             }
     93
     94             /**
     95              * Split this request into smaller chunks for non-transactional processing.
     96              *
     97              * @param int $chunkSize Maximum tuples per chunk (1-100)
     98              *
     99              * @throws ClientThrowable          If a chunk's tuple collection fails validation
    100              * @throws InvalidArgumentException If chunk size is invalid
    101              * @throws ReflectionException      If exception location capture fails
    102              *
    103              * @return array<WriteTuplesRequest> Array of chunked requests
    104              */
    105             public function chunk(int $chunkSize): array
    106             {
    107                 // Validate chunk size
+   108    70x          if (0 >= $chunkSize) {
    109                     throw new InvalidArgumentException('Chunk size must be a positive integer');
    110                 }
    111
+   112    70x          if (100 < $chunkSize) {
    113                     throw new InvalidArgumentException('Chunk size cannot exceed 100');
    114                 }
    115
    116                 // Empty operations should return empty array
+   117    70x          if ($this->isEmpty()) {
    118                     return [];
    119                 }
    120
    121                 // If no chunking needed, return self
+   122    70x          if ($this->getTotalOperations() <= $chunkSize) {
+   123    39x              return [$this];
    124                 }
    125
+   126    31x          $chunks = [];
    127
    128                 /** @var array<TupleKeyInterface> $writes */
+   129    31x          $writes = $this->writes instanceof TupleKeysInterface ? [...$this->writes] : [];
    130
    131                 /** @var array<TupleKeyInterface> $deletes */
+   132    31x          $deletes = $this->deletes instanceof TupleKeysInterface ? [...$this->deletes] : [];
    133
+   134    31x          while ([] !== $writes || [] !== $deletes) {
    135                     /** @var array<TupleKeyInterface> $chunkWrites */
+   136    31x              $chunkWrites = [];
    137
    138                     /** @var array<TupleKeyInterface> $chunkDeletes */
+   139    31x              $chunkDeletes = [];
+   140    31x              $remaining = $chunkSize;
    141
    142                     // Take writes first, up to the remaining capacity
+   143    31x              while ([] !== $writes && 0 < $remaining) {
+   144    30x                  $chunkWrites[] = array_shift($writes);
+   145    30x                  --$remaining;
    146                     }
    147
    148                     // Take deletes with remaining capacity
+   149    31x              while ([] !== $deletes && 0 < $remaining) {
+   150     2x                  $chunkDeletes[] = array_shift($deletes);
+   151     2x                  --$remaining;
    152                     }
    153
+   154    31x              $chunks[] = new self(
+   155    31x                  store: $this->store,
+   156    31x                  model: $this->model,
+   157    31x                  writes: [] !== $chunkWrites ? new TupleKeys($chunkWrites) : null,
+   158    31x                  deletes: [] !== $chunkDeletes ? new TupleKeys($chunkDeletes) : null,
+   159    31x                  transactional: false, // Chunks are always non-transactional
+   160    31x                  maxParallelRequests: $this->maxParallelRequests,
+   161    31x                  maxTuplesPerChunk: $this->maxTuplesPerChunk,
+   162    31x                  maxRetries: $this->maxRetries,
+   163    31x                  retryDelaySeconds: $this->retryDelaySeconds,
+   164    31x                  stopOnFirstError: $this->stopOnFirstError,
+   165    31x              );
    166                 }
    167
+   168    31x          return $chunks;
    169             }
    170
    171             /**
    172              * @inheritDoc
    173              */
    174             #[Override]
    175             public function getDeletes(): ?TupleKeysInterface
    176             {
+   177     6x          return $this->deletes;
    178             }
    179
    180             /**
    181              * @inheritDoc
    182              */
    183             #[Override]
    184             public function getMaxParallelRequests(): int
    185             {
+   186    30x          return $this->maxParallelRequests;
    187             }
    188
    189             /**
    190              * @inheritDoc
    191              */
    192             #[Override]
    193             public function getMaxRetries(): int
    194             {
+   195    72x          return $this->maxRetries;
    196             }
    197
    198             /**
    199              * @inheritDoc
    200              */
    201             #[Override]
    202             public function getMaxTuplesPerChunk(): int
    203             {
+   204    69x          return $this->maxTuplesPerChunk;
    205             }
    206
    207             /**
    208              * @inheritDoc
    209              */
    210             #[Override]
    211             public function getModel(): string
    212             {
+   213     6x          return $this->model;
    214             }
    215
    216             /**
    217              * @inheritDoc
    218              *
    219              * @throws JsonException
    220              */
    221             #[Override]
    222             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
    223             {
+   224    91x          $body = array_filter([
+   225    91x              'authorization_model_id' => $this->model,
+   226    91x              'writes' => $this->writes?->jsonSerialize(),
+   227    91x              'deletes' => null === $this->deletes ? null : self::withoutConditions($this->deletes),
+   228    91x          ], static fn ($value): bool => null !== $value);
    229
+   230    91x          $stream = $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR));
    231
+   232    91x          return new RequestContext(
+   233    91x              method: RequestMethod::POST,
+   234    91x              url: '/stores/' . PathSegment::encode($this->store) . '/write',
+   235    91x              body: $stream,
+   236    91x          );
    237             }
    238
    239             /**
    240              * @inheritDoc
    241              */
    242             #[Override]
    243             public function getRetryDelaySeconds(): float
    244             {
+   245    51x          return $this->retryDelaySeconds;
    246             }
    247
    248             /**
    249              * @inheritDoc
    250              */
    251             #[Override]
    252             public function getStopOnFirstError(): bool
    253             {
+   254    54x          return $this->stopOnFirstError;
    255             }
    256
    257             /**
    258              * @inheritDoc
    259              */
    260             #[Override]
    261             public function getStore(): string
    262             {
+   263     6x          return $this->store;
    264             }
    265
    266             /**
    267              * Get the total number of tuple operations in this request.
    268              *
    269              * @return int Total count of write and delete operations
    270              */
    271             public function getTotalOperations(): int
    272             {
+   273    98x          $writeCount = $this->writes?->count() ?? 0;
+   274    98x          $deleteCount = $this->deletes?->count() ?? 0;
    275
+   276    98x          return $writeCount + $deleteCount;
    277             }
    278
    279             /**
    280              * @inheritDoc
    281              */
    282             #[Override]
    283             public function getWrites(): ?TupleKeysInterface
    284             {
+   285     6x          return $this->writes;
    286             }
    287
    288             /**
    289              * Check if this request contains any operations.
    290              *
    291              * @return bool True if the request has no operations
    292              */
    293             public function isEmpty(): bool
    294             {
+   295    98x          return 0 === $this->getTotalOperations();
    296             }
    297
    298             /**
    299              * @inheritDoc
    300              */
    301             #[Override]
    302             public function isTransactional(): bool
    303             {
+   304    97x          return $this->transactional;
    305             }
    306
    307             /**
    308              * Serialize tuples to delete the way the API takes them, without their conditions.
    309              *
    310              * The API identifies a tuple to delete by its user, relation and object alone, so a tuple read from the server
    311              * can be deleted as it is, condition and all.
    312              *
    313              * @param  TupleKeysInterface                            $tuples The tuples to delete, such as tuples read with
    314              *                                                               `readTuples()`
    315              * @return array{tuple_keys: list<array<string, mixed>>} The `deletes` body
    316              */
    317             private static function withoutConditions(TupleKeysInterface $tuples): array
    318             {
+   319    14x          $keys = [];
    320
+   321    14x          foreach ($tuples as $tuple) {
+   322    13x              $keys[] = array_diff_key($tuple->jsonSerialize(), ['condition' => null]);
    323                 }
    324
+   325    14x          return ['tuple_keys' => $keys];
    326             }
    327         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

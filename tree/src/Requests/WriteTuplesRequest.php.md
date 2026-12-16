[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `WriteTuplesRequest.php`

# `src/Requests/WriteTuplesRequest.php`

**100.0%** of lines covered: 83 of 83.

[View on GitHub](https://github.com/evansims/openfga-php/blob/471fa586f6f3ec67442b803b95db5960ee285ec2/src/Requests/WriteTuplesRequest.php) at `471fa58`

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
      5         namespace OpenFGA\Requests;
      6
      7         use const JSON_THROW_ON_ERROR;
      8
      9         use InvalidArgumentException;
     10         use JsonException;
     11         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
     12         use OpenFGA\Messages;
     13         use OpenFGA\Models\Collections\{TupleKeys, TupleKeysInterface};
     14         use OpenFGA\Models\Enums\{OnDuplicateWrites, OnMissingDeletes};
     15         use OpenFGA\Models\TupleKeyInterface;
     16         use OpenFGA\Network\{ChunkRetry, RequestContext, RequestMethod};
     17         use OpenFGA\Translation\Translator;
     18         use Override;
     19         use Psr\Http\Message\StreamFactoryInterface;
     20         use ReflectionException;
     21
     22         use function is_nan;
     23         use function max;
     24         use function min;
     25
     26         /**
     27          * Request for writing and deleting relationship tuples in OpenFGA.
     28          *
     29          * This request enables batch creation and deletion of relationship tuples,
     30          * supporting both transactional (all-or-nothing) and non-transactional
     31          * (independent operations) modes. Transactional mode ensures atomic changes,
     32          * while non-transactional mode allows for parallel processing with detailed
     33          * success/failure tracking.
     34          *
     35          * @see WriteTuplesRequestInterface For the complete API specification
     36          * @see https://openfga.dev/docs/api#/Relationship%20Tuples/Write Tuple write API endpoint
     37          */
     38         final readonly class WriteTuplesRequest implements WriteTuplesRequestInterface
     39         {
     40             private int $maxParallelRequests;
     41
     42             private int $maxRetries;
     43
     44             private int $maxTuplesPerChunk;
     45
     46             private float $retryDelaySeconds;
     47
     48             /**
     49              * @param string                  $store               The store ID
     50              * @param string|null             $model               Authorization model ID, or null for the store's latest model
     51              * @param TupleKeysInterface|null $writes              Tuples to write (optional)
     52              * @param TupleKeysInterface|null $deletes             Tuples to delete (optional)
     53              * @param bool                    $transactional       Whether to use transactional mode (default: true)
     54              * @param int                     $maxParallelRequests Maximum parallel requests for non-transactional mode (default: 1)
     55              * @param int                     $maxTuplesPerChunk   Maximum tuples per chunk for non-transactional mode (default: 100)
     56              * @param int                     $maxRetries          Maximum retries for failed chunks, 0 to 10 (default: 0)
     57              * @param float                   $retryDelaySeconds   Retry delay, 0 to 30 seconds; NAN is 0 (default: 1.0)
     58              * @param bool                    $stopOnFirstError    Stop processing on first error (default: false)
     59              * @param OnDuplicateWrites|null  $onDuplicateWrites   How the server treats a write of a tuple already stored;
     60              *                                                     Ignore skips it only when its condition matches, and
     61              *                                                     null leaves the server's default, which fails
     62              * @param OnMissingDeletes|null   $onMissingDeletes    How the server treats a delete of a tuple that does not
     63              *                                                     exist; null leaves the server's default, which fails
     64              *
     65              * @throws ClientThrowable          If the store ID is empty, "." or "..", or the model ID is an empty string
     66              * @throws InvalidArgumentException If message translation parameters are invalid
     67              * @throws ReflectionException      If exception location capture fails
     68              */
     69             public function __construct(
     70                 private string $store,
     71                 private ?string $model,
     72                 private ?TupleKeysInterface $writes = null,
     73                 private ?TupleKeysInterface $deletes = null,
     74                 private bool $transactional = true,
     75                 int $maxParallelRequests = 1,
     76                 int $maxTuplesPerChunk = 100,
     77                 int $maxRetries = 0,
     78                 float $retryDelaySeconds = 1.0,
     79                 private bool $stopOnFirstError = false,
     80                 private ?OnDuplicateWrites $onDuplicateWrites = null,
     81                 private ?OnMissingDeletes $onMissingDeletes = null,
     82             ) {
+    83   142x          if ('' === $this->store) {
+    84     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     85                 }
     86
+    87   141x          PathSegment::assertStore($this->store);
     88
+    89   140x          if ('' === $this->model) {
+    90     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
     91                 }
     92
     93                 // Normalize parameters during initialization
+    94   139x          $this->maxParallelRequests = max(1, $maxParallelRequests);
+    95   139x          $this->maxTuplesPerChunk = max(1, min($maxTuplesPerChunk, 100));
+    96   139x          $this->maxRetries = ChunkRetry::retries($maxRetries);
+    97   139x          $this->retryDelaySeconds = is_nan($retryDelaySeconds)
+    98     1x              ? 0.0
+    99   138x              : min(ChunkRetry::MAX_DELAY_SECONDS, max(0.0, $retryDelaySeconds));
    100             }
    101
    102             /**
    103              * Split this request into smaller chunks for non-transactional processing.
    104              *
    105              * @param int $chunkSize Maximum tuples per chunk (1-100)
    106              *
    107              * @throws ClientThrowable          If a chunk's tuple collection fails validation
    108              * @throws InvalidArgumentException If chunk size is invalid
    109              * @throws ReflectionException      If exception location capture fails
    110              *
    111              * @return array<WriteTuplesRequest> Array of chunked requests
    112              */
    113             public function chunk(int $chunkSize): array
    114             {
    115                 // Validate chunk size
+   116    72x          if (0 >= $chunkSize) {
    117                     throw new InvalidArgumentException('Chunk size must be a positive integer');
    118                 }
    119
+   120    72x          if (100 < $chunkSize) {
    121                     throw new InvalidArgumentException('Chunk size cannot exceed 100');
    122                 }
    123
    124                 // Empty operations should return empty array
+   125    72x          if ($this->isEmpty()) {
    126                     return [];
    127                 }
    128
    129                 // If no chunking needed, return self
+   130    72x          if ($this->getTotalOperations() <= $chunkSize) {
+   131    39x              return [$this];
    132                 }
    133
+   134    33x          $chunks = [];
    135
    136                 /** @var array<TupleKeyInterface> $writes */
+   137    33x          $writes = $this->writes instanceof TupleKeysInterface ? [...$this->writes] : [];
    138
    139                 /** @var array<TupleKeyInterface> $deletes */
+   140    33x          $deletes = $this->deletes instanceof TupleKeysInterface ? [...$this->deletes] : [];
    141
+   142    33x          while ([] !== $writes || [] !== $deletes) {
    143                     /** @var array<TupleKeyInterface> $chunkWrites */
+   144    33x              $chunkWrites = [];
    145
    146                     /** @var array<TupleKeyInterface> $chunkDeletes */
+   147    33x              $chunkDeletes = [];
+   148    33x              $remaining = $chunkSize;
    149
    150                     // Take writes first, up to the remaining capacity
+   151    33x              while ([] !== $writes && 0 < $remaining) {
+   152    32x                  $chunkWrites[] = array_shift($writes);
+   153    32x                  --$remaining;
    154                     }
    155
    156                     // Take deletes with remaining capacity
+   157    33x              while ([] !== $deletes && 0 < $remaining) {
+   158     2x                  $chunkDeletes[] = array_shift($deletes);
+   159     2x                  --$remaining;
    160                     }
    161
+   162    33x              $chunks[] = new self(
+   163    33x                  store: $this->store,
+   164    33x                  model: $this->model,
+   165    33x                  writes: [] !== $chunkWrites ? new TupleKeys($chunkWrites) : null,
+   166    33x                  deletes: [] !== $chunkDeletes ? new TupleKeys($chunkDeletes) : null,
+   167    33x                  transactional: false, // Chunks are always non-transactional
+   168    33x                  maxParallelRequests: $this->maxParallelRequests,
+   169    33x                  maxTuplesPerChunk: $this->maxTuplesPerChunk,
+   170    33x                  maxRetries: $this->maxRetries,
+   171    33x                  retryDelaySeconds: $this->retryDelaySeconds,
+   172    33x                  stopOnFirstError: $this->stopOnFirstError,
+   173    33x                  onDuplicateWrites: $this->onDuplicateWrites,
+   174    33x                  onMissingDeletes: $this->onMissingDeletes,
+   175    33x              );
    176                 }
    177
+   178    33x          return $chunks;
    179             }
    180
    181             /**
    182              * @inheritDoc
    183              */
    184             #[Override]
    185             public function getDeletes(): ?TupleKeysInterface
    186             {
+   187     6x          return $this->deletes;
    188             }
    189
    190             /**
    191              * @inheritDoc
    192              */
    193             #[Override]
    194             public function getMaxParallelRequests(): int
    195             {
+   196    30x          return $this->maxParallelRequests;
    197             }
    198
    199             /**
    200              * @inheritDoc
    201              */
    202             #[Override]
    203             public function getMaxRetries(): int
    204             {
+   205    72x          return $this->maxRetries;
    206             }
    207
    208             /**
    209              * @inheritDoc
    210              */
    211             #[Override]
    212             public function getMaxTuplesPerChunk(): int
    213             {
+   214    69x          return $this->maxTuplesPerChunk;
    215             }
    216
    217             /**
    218              * @inheritDoc
    219              */
    220             #[Override]
    221             public function getModel(): ?string
    222             {
+   223    10x          return $this->model;
    224             }
    225
    226             /**
    227              * @inheritDoc
    228              */
    229             #[Override]
    230             public function getOnDuplicateWrites(): ?OnDuplicateWrites
    231             {
+   232     8x          return $this->onDuplicateWrites;
    233             }
    234
    235             /**
    236              * @inheritDoc
    237              */
    238             #[Override]
    239             public function getOnMissingDeletes(): ?OnMissingDeletes
    240             {
+   241     8x          return $this->onMissingDeletes;
    242             }
    243
    244             /**
    245              * @inheritDoc
    246              *
    247              * @throws JsonException
    248              */
    249             #[Override]
    250             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
    251             {
+   252   107x          $body = array_filter([
+   253   107x              'authorization_model_id' => $this->model,
+   254   107x              'writes' => null === $this->writes ? null : $this->writesBody($this->writes),
+   255   107x              'deletes' => null === $this->deletes ? null : $this->deletesBody($this->deletes),
+   256   107x          ], static fn ($value): bool => null !== $value);
    257
+   258   107x          $stream = $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR));
    259
+   260   107x          return new RequestContext(
+   261   107x              method: RequestMethod::POST,
+   262   107x              url: '/stores/' . PathSegment::encode($this->store) . '/write',
+   263   107x              body: $stream,
+   264   107x          );
    265             }
    266
    267             /**
    268              * @inheritDoc
    269              */
    270             #[Override]
    271             public function getRetryDelaySeconds(): float
    272             {
+   273    51x          return $this->retryDelaySeconds;
    274             }
    275
    276             /**
    277              * @inheritDoc
    278              */
    279             #[Override]
    280             public function getStopOnFirstError(): bool
    281             {
+   282    54x          return $this->stopOnFirstError;
    283             }
    284
    285             /**
    286              * @inheritDoc
    287              */
    288             #[Override]
    289             public function getStore(): string
    290             {
+   291     6x          return $this->store;
    292             }
    293
    294             /**
    295              * Get the total number of tuple operations in this request.
    296              *
    297              * @return int Total count of write and delete operations
    298              */
    299             public function getTotalOperations(): int
    300             {
+   301   111x          $writeCount = $this->writes?->count() ?? 0;
+   302   111x          $deleteCount = $this->deletes?->count() ?? 0;
    303
+   304   111x          return $writeCount + $deleteCount;
    305             }
    306
    307             /**
    308              * @inheritDoc
    309              */
    310             #[Override]
    311             public function getWrites(): ?TupleKeysInterface
    312             {
+   313     6x          return $this->writes;
    314             }
    315
    316             /**
    317              * Check if this request contains any operations.
    318              *
    319              * @return bool True if the request has no operations
    320              */
    321             public function isEmpty(): bool
    322             {
+   323   111x          return 0 === $this->getTotalOperations();
    324             }
    325
    326             /**
    327              * @inheritDoc
    328              */
    329             #[Override]
    330             public function isTransactional(): bool
    331             {
+   332   108x          return $this->transactional;
    333             }
    334
    335             /**
    336              * Serialize tuples to delete the way the API takes them, without their conditions.
    337              *
    338              * The API identifies a tuple to delete by its user, relation and object alone, so a tuple read from the server
    339              * can be deleted as it is, condition and all.
    340              *
    341              * @param  TupleKeysInterface                            $tuples The tuples to delete, such as tuples read with
    342              *                                                               `readTuples()`
    343              * @return array{tuple_keys: list<array<string, mixed>>} The `deletes` body
    344              */
    345             private static function withoutConditions(TupleKeysInterface $tuples): array
    346             {
+   347    20x          $keys = [];
    348
+   349    20x          foreach ($tuples as $tuple) {
+   350    19x              $keys[] = array_diff_key($tuple->jsonSerialize(), ['condition' => null]);
    351                 }
    352
+   353    20x          return ['tuple_keys' => $keys];
    354             }
    355
    356             /**
    357              * Build the `deletes` body: the tuples without their conditions, and `on_missing` when missing tuples are ignored.
    358              *
    359              * The server's default fails a delete of a missing tuple, so `on_missing` is sent only for
    360              * OnMissingDeletes::IGNORE.
    361              *
    362              * @param  TupleKeysInterface   $tuples The tuples to delete
    363              * @return array<string, mixed> The `deletes` body
    364              */
    365             private function deletesBody(TupleKeysInterface $tuples): array
    366             {
+   367    20x          $body = self::withoutConditions($tuples);
    368
+   369    20x          if (OnMissingDeletes::IGNORE === $this->onMissingDeletes) {
+   370     2x              $body['on_missing'] = OnMissingDeletes::IGNORE->value;
    371                 }
    372
+   373    20x          return $body;
    374             }
    375
    376             /**
    377              * Build the `writes` body: the tuples, and `on_duplicate` when identical stored tuples are ignored.
    378              *
    379              * The server's default fails a write of a tuple that already exists, so `on_duplicate` is sent
    380              * only for OnDuplicateWrites::IGNORE.
    381              *
    382              * @param  TupleKeysInterface       $tuples The tuples to write
    383              * @return array<int|string, mixed> The `writes` body
    384              */
    385             private function writesBody(TupleKeysInterface $tuples): array
    386             {
+   387    94x          $body = $tuples->jsonSerialize();
    388
+   389    94x          if (OnDuplicateWrites::IGNORE === $this->onDuplicateWrites) {
+   390     3x              $body['on_duplicate'] = OnDuplicateWrites::IGNORE->value;
    391                 }
    392
+   393    94x          return $body;
    394             }
    395         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

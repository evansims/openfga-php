[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `WriteTuplesRequest.php`

# `src/Requests/WriteTuplesRequest.php`

**100.0%** of lines covered: 84 of 84.

[View on GitHub](https://github.com/evansims/openfga-php/blob/c30c84f82bbd555639931078447b1c9bb1fbf7d9/src/Requests/WriteTuplesRequest.php) at `c30c84f`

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
+    83   167x          if ('' === $this->store) {
+    84     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     85                 }
     86
+    87   166x          PathSegment::assertStore($this->store);
     88
+    89   165x          if ('' === $this->model) {
+    90     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
     91                 }
     92
     93                 // Normalize parameters during initialization
+    94   164x          $this->maxParallelRequests = max(1, $maxParallelRequests);
+    95   164x          $this->maxTuplesPerChunk = max(1, min($maxTuplesPerChunk, 100));
+    96   164x          $this->maxRetries = ChunkRetry::retries($maxRetries);
+    97   164x          $this->retryDelaySeconds = is_nan($retryDelaySeconds)
+    98     1x              ? 0.0
+    99   163x              : min(ChunkRetry::MAX_DELAY_SECONDS, max(0.0, $retryDelaySeconds));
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
+   116    94x          if (0 >= $chunkSize) {
    117                     throw new InvalidArgumentException('Chunk size must be a positive integer');
    118                 }
    119
+   120    94x          if (100 < $chunkSize) {
    121                     throw new InvalidArgumentException('Chunk size cannot exceed 100');
    122                 }
    123
    124                 // Empty operations should return empty array
+   125    94x          if ($this->isEmpty()) {
    126                     return [];
    127                 }
    128
    129                 // If no chunking needed, return self
+   130    94x          if ($this->getTotalOperations() <= $chunkSize) {
+   131    44x              return [$this];
    132                 }
    133
+   134    50x          $chunks = [];
    135
    136                 /** @var array<TupleKeyInterface> $writes */
+   137    50x          $writes = $this->writes instanceof TupleKeysInterface ? [...$this->writes] : [];
    138
    139                 /** @var array<TupleKeyInterface> $deletes */
+   140    50x          $deletes = $this->deletes instanceof TupleKeysInterface ? [...$this->deletes] : [];
    141
+   142    50x          while ([] !== $writes || [] !== $deletes) {
    143                     /** @var array<TupleKeyInterface> $chunkWrites */
+   144    50x              $chunkWrites = [];
    145
    146                     /** @var array<TupleKeyInterface> $chunkDeletes */
+   147    50x              $chunkDeletes = [];
+   148    50x              $remaining = $chunkSize;
    149
    150                     // Take writes first, up to the remaining capacity
+   151    50x              while ([] !== $writes && 0 < $remaining) {
+   152    49x                  $chunkWrites[] = array_shift($writes);
+   153    49x                  --$remaining;
    154                     }
    155
    156                     // Take deletes with remaining capacity
+   157    50x              while ([] !== $deletes && 0 < $remaining) {
+   158     2x                  $chunkDeletes[] = array_shift($deletes);
+   159     2x                  --$remaining;
    160                     }
    161
+   162    50x              $chunks[] = new self(
+   163    50x                  store: $this->store,
+   164    50x                  model: $this->model,
+   165    50x                  writes: [] !== $chunkWrites ? new TupleKeys($chunkWrites) : null,
+   166    50x                  deletes: [] !== $chunkDeletes ? new TupleKeys($chunkDeletes) : null,
+   167    50x                  transactional: false, // Chunks are always non-transactional
+   168    50x                  maxParallelRequests: $this->maxParallelRequests,
+   169    50x                  maxTuplesPerChunk: $this->maxTuplesPerChunk,
+   170    50x                  maxRetries: $this->maxRetries,
+   171    50x                  retryDelaySeconds: $this->retryDelaySeconds,
+   172    50x                  stopOnFirstError: $this->stopOnFirstError,
+   173    50x                  onDuplicateWrites: $this->onDuplicateWrites,
+   174    50x                  onMissingDeletes: $this->onMissingDeletes,
+   175    50x              );
    176                 }
    177
+   178    50x          return $chunks;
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
+   196    90x          return $this->maxParallelRequests;
    197             }
    198
    199             /**
    200              * @inheritDoc
    201              */
    202             #[Override]
    203             public function getMaxRetries(): int
    204             {
+   205    93x          return $this->maxRetries;
    206             }
    207
    208             /**
    209              * @inheritDoc
    210              */
    211             #[Override]
    212             public function getMaxTuplesPerChunk(): int
    213             {
+   214    90x          return $this->maxTuplesPerChunk;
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
+   252   131x          $body = array_filter([
+   253   131x              'authorization_model_id' => $this->model,
+   254   131x              'writes' => null === $this->writes ? null : $this->writesBody($this->writes),
+   255   131x              'deletes' => null === $this->deletes ? null : $this->deletesBody($this->deletes),
+   256   131x          ], static fn ($value): bool => null !== $value);
    257
+   258   131x          $stream = $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR));
    259
+   260   131x          return new RequestContext(
+   261   131x              method: RequestMethod::POST,
+   262   131x              url: '/stores/' . PathSegment::encode($this->store) . '/write',
+   263   131x              body: $stream,
+   264   131x              retryResponses: $this->isTransactional(),
+   265   131x          );
    266             }
    267
    268             /**
    269              * @inheritDoc
    270              */
    271             #[Override]
    272             public function getRetryDelaySeconds(): float
    273             {
+   274    62x          return $this->retryDelaySeconds;
    275             }
    276
    277             /**
    278              * @inheritDoc
    279              */
    280             #[Override]
    281             public function getStopOnFirstError(): bool
    282             {
+   283    66x          return $this->stopOnFirstError;
    284             }
    285
    286             /**
    287              * @inheritDoc
    288              */
    289             #[Override]
    290             public function getStore(): string
    291             {
+   292     6x          return $this->store;
    293             }
    294
    295             /**
    296              * Get the total number of tuple operations in this request.
    297              *
    298              * @return int Total count of write and delete operations
    299              */
    300             public function getTotalOperations(): int
    301             {
+   302   135x          $writeCount = $this->writes?->count() ?? 0;
+   303   135x          $deleteCount = $this->deletes?->count() ?? 0;
    304
+   305   135x          return $writeCount + $deleteCount;
    306             }
    307
    308             /**
    309              * @inheritDoc
    310              */
    311             #[Override]
    312             public function getWrites(): ?TupleKeysInterface
    313             {
+   314     6x          return $this->writes;
    315             }
    316
    317             /**
    318              * Check if this request contains any operations.
    319              *
    320              * @return bool True if the request has no operations
    321              */
    322             public function isEmpty(): bool
    323             {
+   324   135x          return 0 === $this->getTotalOperations();
    325             }
    326
    327             /**
    328              * @inheritDoc
    329              */
    330             #[Override]
    331             public function isTransactional(): bool
    332             {
+   333   151x          return $this->transactional;
    334             }
    335
    336             /**
    337              * Serialize tuples to delete the way the API takes them, without their conditions.
    338              *
    339              * The API identifies a tuple to delete by its user, relation and object alone, so a tuple read from the server
    340              * can be deleted as it is, condition and all.
    341              *
    342              * @param  TupleKeysInterface                            $tuples The tuples to delete, such as tuples read with
    343              *                                                               `readTuples()`
    344              * @return array{tuple_keys: list<array<string, mixed>>} The `deletes` body
    345              */
    346             private static function withoutConditions(TupleKeysInterface $tuples): array
    347             {
+   348    20x          $keys = [];
    349
+   350    20x          foreach ($tuples as $tuple) {
+   351    19x              $keys[] = array_diff_key($tuple->jsonSerialize(), ['condition' => null]);
    352                 }
    353
+   354    20x          return ['tuple_keys' => $keys];
    355             }
    356
    357             /**
    358              * Build the `deletes` body: the tuples without their conditions, and `on_missing` when missing tuples are ignored.
    359              *
    360              * The server's default fails a delete of a missing tuple, so `on_missing` is sent only for
    361              * OnMissingDeletes::IGNORE.
    362              *
    363              * @param  TupleKeysInterface   $tuples The tuples to delete
    364              * @return array<string, mixed> The `deletes` body
    365              */
    366             private function deletesBody(TupleKeysInterface $tuples): array
    367             {
+   368    20x          $body = self::withoutConditions($tuples);
    369
+   370    20x          if (OnMissingDeletes::IGNORE === $this->onMissingDeletes) {
+   371     2x              $body['on_missing'] = OnMissingDeletes::IGNORE->value;
    372                 }
    373
+   374    20x          return $body;
    375             }
    376
    377             /**
    378              * Build the `writes` body: the tuples, and `on_duplicate` when identical stored tuples are ignored.
    379              *
    380              * The server's default fails a write of a tuple that already exists, so `on_duplicate` is sent
    381              * only for OnDuplicateWrites::IGNORE.
    382              *
    383              * @param  TupleKeysInterface       $tuples The tuples to write
    384              * @return array<int|string, mixed> The `writes` body
    385              */
    386             private function writesBody(TupleKeysInterface $tuples): array
    387             {
+   388   118x          $body = $tuples->jsonSerialize();
    389
+   390   118x          if (OnDuplicateWrites::IGNORE === $this->onDuplicateWrites) {
+   391     3x              $body['on_duplicate'] = OnDuplicateWrites::IGNORE->value;
    392                 }
    393
+   394   118x          return $body;
    395             }
    396         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

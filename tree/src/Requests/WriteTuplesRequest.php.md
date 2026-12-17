[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `WriteTuplesRequest.php`

# `src/Requests/WriteTuplesRequest.php`

**100.0%** of lines covered: 84 of 84.

[View on GitHub](https://github.com/evansims/openfga-php/blob/3e3e6b4db0466c6a253835d5cd7c16b6f6e3e693/src/Requests/WriteTuplesRequest.php) at `3e3e6b4`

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
     40             public const int MAX_PARALLEL_REQUESTS = 20;
     41
     42             private int $maxParallelRequests;
     43
     44             private int $maxRetries;
     45
     46             private int $maxTuplesPerChunk;
     47
     48             private float $retryDelaySeconds;
     49
     50             /**
     51              * @param string                  $store               The store ID
     52              * @param string|null             $model               Authorization model ID, or null for the store's latest model
     53              * @param TupleKeysInterface|null $writes              Tuples to write (optional)
     54              * @param TupleKeysInterface|null $deletes             Tuples to delete (optional)
     55              * @param bool                    $transactional       Whether to use transactional mode (default: true)
     56              * @param int                     $maxParallelRequests Maximum parallel requests for non-transactional mode, 1 to 20 (default: 1)
     57              * @param int                     $maxTuplesPerChunk   Maximum tuples per chunk for non-transactional mode (default: 100)
     58              * @param int                     $maxRetries          Maximum retries for failed chunks, 0 to 10 (default: 0)
     59              * @param float                   $retryDelaySeconds   Retry delay, 0 to 30 seconds; NAN is 0 (default: 1.0)
     60              * @param bool                    $stopOnFirstError    Stop processing on first error (default: false)
     61              * @param OnDuplicateWrites|null  $onDuplicateWrites   How the server treats a write of a tuple already stored;
     62              *                                                     Ignore skips it only when its condition matches, and
     63              *                                                     null leaves the server's default, which fails
     64              * @param OnMissingDeletes|null   $onMissingDeletes    How the server treats a delete of a tuple that does not
     65              *                                                     exist; null leaves the server's default, which fails
     66              *
     67              * @throws ClientThrowable          If the store ID is empty, "." or "..", or the model ID is an empty string
     68              * @throws InvalidArgumentException If message translation parameters are invalid
     69              * @throws ReflectionException      If exception location capture fails
     70              */
     71             public function __construct(
     72                 private string $store,
     73                 private ?string $model,
     74                 private ?TupleKeysInterface $writes = null,
     75                 private ?TupleKeysInterface $deletes = null,
     76                 private bool $transactional = true,
     77                 int $maxParallelRequests = 1,
     78                 int $maxTuplesPerChunk = 100,
     79                 int $maxRetries = 0,
     80                 float $retryDelaySeconds = 1.0,
     81                 private bool $stopOnFirstError = false,
     82                 private ?OnDuplicateWrites $onDuplicateWrites = null,
     83                 private ?OnMissingDeletes $onMissingDeletes = null,
     84             ) {
+    85   172x          if ('' === $this->store) {
+    86     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     87                 }
     88
+    89   171x          PathSegment::assertStore($this->store);
     90
+    91   170x          if ('' === $this->model) {
+    92     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
     93                 }
     94
     95                 // Normalize parameters during initialization
+    96   169x          $this->maxParallelRequests = max(1, min($maxParallelRequests, self::MAX_PARALLEL_REQUESTS));
+    97   169x          $this->maxTuplesPerChunk = max(1, min($maxTuplesPerChunk, 100));
+    98   169x          $this->maxRetries = ChunkRetry::retries($maxRetries);
+    99   169x          $this->retryDelaySeconds = is_nan($retryDelaySeconds)
+   100     1x              ? 0.0
+   101   168x              : min(ChunkRetry::MAX_DELAY_SECONDS, max(0.0, $retryDelaySeconds));
    102             }
    103
    104             /**
    105              * Split this request into smaller chunks for non-transactional processing.
    106              *
    107              * @param int $chunkSize Maximum tuples per chunk (1-100)
    108              *
    109              * @throws ClientThrowable          If a chunk's tuple collection fails validation
    110              * @throws InvalidArgumentException If chunk size is invalid
    111              * @throws ReflectionException      If exception location capture fails
    112              *
    113              * @return array<WriteTuplesRequest> Array of chunked requests
    114              */
    115             public function chunk(int $chunkSize): array
    116             {
    117                 // Validate chunk size
+   118    95x          if (0 >= $chunkSize) {
    119                     throw new InvalidArgumentException('Chunk size must be a positive integer');
    120                 }
    121
+   122    95x          if (100 < $chunkSize) {
    123                     throw new InvalidArgumentException('Chunk size cannot exceed 100');
    124                 }
    125
    126                 // Empty operations should return empty array
+   127    95x          if ($this->isEmpty()) {
    128                     return [];
    129                 }
    130
    131                 // If no chunking needed, return self
+   132    95x          if ($this->getTotalOperations() <= $chunkSize) {
+   133    44x              return [$this];
    134                 }
    135
+   136    51x          $chunks = [];
    137
    138                 /** @var array<TupleKeyInterface> $writes */
+   139    51x          $writes = $this->writes instanceof TupleKeysInterface ? [...$this->writes] : [];
    140
    141                 /** @var array<TupleKeyInterface> $deletes */
+   142    51x          $deletes = $this->deletes instanceof TupleKeysInterface ? [...$this->deletes] : [];
    143
+   144    51x          while ([] !== $writes || [] !== $deletes) {
    145                     /** @var array<TupleKeyInterface> $chunkWrites */
+   146    51x              $chunkWrites = [];
    147
    148                     /** @var array<TupleKeyInterface> $chunkDeletes */
+   149    51x              $chunkDeletes = [];
+   150    51x              $remaining = $chunkSize;
    151
    152                     // Take writes first, up to the remaining capacity
+   153    51x              while ([] !== $writes && 0 < $remaining) {
+   154    50x                  $chunkWrites[] = array_shift($writes);
+   155    50x                  --$remaining;
    156                     }
    157
    158                     // Take deletes with remaining capacity
+   159    51x              while ([] !== $deletes && 0 < $remaining) {
+   160     2x                  $chunkDeletes[] = array_shift($deletes);
+   161     2x                  --$remaining;
    162                     }
    163
+   164    51x              $chunks[] = new self(
+   165    51x                  store: $this->store,
+   166    51x                  model: $this->model,
+   167    51x                  writes: [] !== $chunkWrites ? new TupleKeys($chunkWrites) : null,
+   168    51x                  deletes: [] !== $chunkDeletes ? new TupleKeys($chunkDeletes) : null,
+   169    51x                  transactional: false, // Chunks are always non-transactional
+   170    51x                  maxParallelRequests: $this->maxParallelRequests,
+   171    51x                  maxTuplesPerChunk: $this->maxTuplesPerChunk,
+   172    51x                  maxRetries: $this->maxRetries,
+   173    51x                  retryDelaySeconds: $this->retryDelaySeconds,
+   174    51x                  stopOnFirstError: $this->stopOnFirstError,
+   175    51x                  onDuplicateWrites: $this->onDuplicateWrites,
+   176    51x                  onMissingDeletes: $this->onMissingDeletes,
+   177    51x              );
    178                 }
    179
+   180    51x          return $chunks;
    181             }
    182
    183             /**
    184              * @inheritDoc
    185              */
    186             #[Override]
    187             public function getDeletes(): ?TupleKeysInterface
    188             {
+   189     6x          return $this->deletes;
    190             }
    191
    192             /**
    193              * @inheritDoc
    194              */
    195             #[Override]
    196             public function getMaxParallelRequests(): int
    197             {
+   198    94x          return $this->maxParallelRequests;
    199             }
    200
    201             /**
    202              * @inheritDoc
    203              */
    204             #[Override]
    205             public function getMaxRetries(): int
    206             {
+   207    94x          return $this->maxRetries;
    208             }
    209
    210             /**
    211              * @inheritDoc
    212              */
    213             #[Override]
    214             public function getMaxTuplesPerChunk(): int
    215             {
+   216    91x          return $this->maxTuplesPerChunk;
    217             }
    218
    219             /**
    220              * @inheritDoc
    221              */
    222             #[Override]
    223             public function getModel(): ?string
    224             {
+   225    10x          return $this->model;
    226             }
    227
    228             /**
    229              * @inheritDoc
    230              */
    231             #[Override]
    232             public function getOnDuplicateWrites(): ?OnDuplicateWrites
    233             {
+   234     8x          return $this->onDuplicateWrites;
    235             }
    236
    237             /**
    238              * @inheritDoc
    239              */
    240             #[Override]
    241             public function getOnMissingDeletes(): ?OnMissingDeletes
    242             {
+   243     8x          return $this->onMissingDeletes;
    244             }
    245
    246             /**
    247              * @inheritDoc
    248              *
    249              * @throws JsonException
    250              */
    251             #[Override]
    252             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
    253             {
+   254   133x          $body = array_filter([
+   255   133x              'authorization_model_id' => $this->model,
+   256   133x              'writes' => null === $this->writes ? null : $this->writesBody($this->writes),
+   257   133x              'deletes' => null === $this->deletes ? null : $this->deletesBody($this->deletes),
+   258   133x          ], static fn ($value): bool => null !== $value);
    259
+   260   133x          $stream = $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR));
    261
+   262   133x          return new RequestContext(
+   263   133x              method: RequestMethod::POST,
+   264   133x              url: '/stores/' . PathSegment::encode($this->store) . '/write',
+   265   133x              body: $stream,
+   266   133x              retryResponses: $this->isTransactional(),
+   267   133x          );
    268             }
    269
    270             /**
    271              * @inheritDoc
    272              */
    273             #[Override]
    274             public function getRetryDelaySeconds(): float
    275             {
+   276    62x          return $this->retryDelaySeconds;
    277             }
    278
    279             /**
    280              * @inheritDoc
    281              */
    282             #[Override]
    283             public function getStopOnFirstError(): bool
    284             {
+   285    66x          return $this->stopOnFirstError;
    286             }
    287
    288             /**
    289              * @inheritDoc
    290              */
    291             #[Override]
    292             public function getStore(): string
    293             {
+   294     6x          return $this->store;
    295             }
    296
    297             /**
    298              * Get the total number of tuple operations in this request.
    299              *
    300              * @return int Total count of write and delete operations
    301              */
    302             public function getTotalOperations(): int
    303             {
+   304   137x          $writeCount = $this->writes?->count() ?? 0;
+   305   137x          $deleteCount = $this->deletes?->count() ?? 0;
    306
+   307   137x          return $writeCount + $deleteCount;
    308             }
    309
    310             /**
    311              * @inheritDoc
    312              */
    313             #[Override]
    314             public function getWrites(): ?TupleKeysInterface
    315             {
+   316     6x          return $this->writes;
    317             }
    318
    319             /**
    320              * Check if this request contains any operations.
    321              *
    322              * @return bool True if the request has no operations
    323              */
    324             public function isEmpty(): bool
    325             {
+   326   137x          return 0 === $this->getTotalOperations();
    327             }
    328
    329             /**
    330              * @inheritDoc
    331              */
    332             #[Override]
    333             public function isTransactional(): bool
    334             {
+   335   153x          return $this->transactional;
    336             }
    337
    338             /**
    339              * Serialize tuples to delete the way the API takes them, without their conditions.
    340              *
    341              * The API identifies a tuple to delete by its user, relation and object alone, so a tuple read from the server
    342              * can be deleted as it is, condition and all.
    343              *
    344              * @param  TupleKeysInterface                            $tuples The tuples to delete, such as tuples read with
    345              *                                                               `readTuples()`
    346              * @return array{tuple_keys: list<array<string, mixed>>} The `deletes` body
    347              */
    348             private static function withoutConditions(TupleKeysInterface $tuples): array
    349             {
+   350    20x          $keys = [];
    351
+   352    20x          foreach ($tuples as $tuple) {
+   353    19x              $keys[] = array_diff_key($tuple->jsonSerialize(), ['condition' => null]);
    354                 }
    355
+   356    20x          return ['tuple_keys' => $keys];
    357             }
    358
    359             /**
    360              * Build the `deletes` body: the tuples without their conditions, and `on_missing` when missing tuples are ignored.
    361              *
    362              * The server's default fails a delete of a missing tuple, so `on_missing` is sent only for
    363              * OnMissingDeletes::IGNORE.
    364              *
    365              * @param  TupleKeysInterface   $tuples The tuples to delete
    366              * @return array<string, mixed> The `deletes` body
    367              */
    368             private function deletesBody(TupleKeysInterface $tuples): array
    369             {
+   370    20x          $body = self::withoutConditions($tuples);
    371
+   372    20x          if (OnMissingDeletes::IGNORE === $this->onMissingDeletes) {
+   373     2x              $body['on_missing'] = OnMissingDeletes::IGNORE->value;
    374                 }
    375
+   376    20x          return $body;
    377             }
    378
    379             /**
    380              * Build the `writes` body: the tuples, and `on_duplicate` when identical stored tuples are ignored.
    381              *
    382              * The server's default fails a write of a tuple that already exists, so `on_duplicate` is sent
    383              * only for OnDuplicateWrites::IGNORE.
    384              *
    385              * @param  TupleKeysInterface       $tuples The tuples to write
    386              * @return array<int|string, mixed> The `writes` body
    387              */
    388             private function writesBody(TupleKeysInterface $tuples): array
    389             {
+   390   120x          $body = $tuples->jsonSerialize();
    391
+   392   120x          if (OnDuplicateWrites::IGNORE === $this->onDuplicateWrites) {
+   393     3x              $body['on_duplicate'] = OnDuplicateWrites::IGNORE->value;
    394                 }
    395
+   396   120x          return $body;
    397             }
    398         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

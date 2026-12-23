[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `WriteTuplesRequest.php`

# `src/Requests/WriteTuplesRequest.php`

**100.0%** of lines covered: 74 of 74.

[View on GitHub](https://github.com/evansims/openfga-php/blob/30d9d7c7fbfc832435c220d05ad46545c90427a9/src/Requests/WriteTuplesRequest.php) at `30d9d7c`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-22 | no change | 100.0% | [#194 feat: bound responses and retry waits; drop unused network classes](https://github.com/evansims/openfga-php/pull/194) |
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
     13         use OpenFGA\Models\Collections\TupleKeysInterface;
     14         use OpenFGA\Models\Enums\{OnDuplicateWrites, OnMissingDeletes};
     15         use OpenFGA\Models\TupleChunks;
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
     57              * @param int                     $maxTuplesPerChunk   Maximum tuples per chunk for non-transactional mode, 1 to 100 (default: 100)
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
+    85   156x          if ('' === $this->store) {
+    86     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     87                 }
     88
+    89   155x          PathSegment::assertStore($this->store);
     90
+    91   154x          if ('' === $this->model) {
+    92     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
     93                 }
     94
     95                 // Normalize parameters during initialization
+    96   153x          $this->maxParallelRequests = max(1, min($maxParallelRequests, self::MAX_PARALLEL_REQUESTS));
+    97   153x          $this->maxTuplesPerChunk = max(1, min($maxTuplesPerChunk, 100));
+    98   153x          $this->maxRetries = ChunkRetry::retries($maxRetries);
+    99   153x          $this->retryDelaySeconds = is_nan($retryDelaySeconds)
+   100     1x              ? 0.0
+   101   152x              : min(ChunkRetry::MAX_DELAY_SECONDS, max(0.0, $retryDelaySeconds));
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
+   118    79x          if (0 >= $chunkSize) {
    119                     throw new InvalidArgumentException('Chunk size must be a positive integer');
    120                 }
    121
+   122    79x          if (100 < $chunkSize) {
    123                     throw new InvalidArgumentException('Chunk size cannot exceed 100');
    124                 }
    125
    126                 // Empty operations should return empty array
+   127    79x          if ($this->isEmpty()) {
    128                     return [];
    129                 }
    130
    131                 // If no chunking needed, return self
+   132    79x          if ($this->getTotalOperations() <= $chunkSize) {
+   133    28x              return [$this];
    134                 }
    135
+   136    51x          $chunks = [];
    137
+   138    51x          foreach (TupleChunks::split($this->writes, $this->deletes, $chunkSize) as [$writes, $deletes]) {
+   139    51x              $chunks[] = new self(
+   140    51x                  store: $this->store,
+   141    51x                  model: $this->model,
+   142    51x                  writes: $writes,
+   143    51x                  deletes: $deletes,
+   144    51x                  transactional: false, // Chunks are always non-transactional
+   145    51x                  maxParallelRequests: $this->maxParallelRequests,
+   146    51x                  maxTuplesPerChunk: $this->maxTuplesPerChunk,
+   147    51x                  maxRetries: $this->maxRetries,
+   148    51x                  retryDelaySeconds: $this->retryDelaySeconds,
+   149    51x                  stopOnFirstError: $this->stopOnFirstError,
+   150    51x                  onDuplicateWrites: $this->onDuplicateWrites,
+   151    51x                  onMissingDeletes: $this->onMissingDeletes,
+   152    51x              );
    153                 }
    154
+   155    51x          return $chunks;
    156             }
    157
    158             /**
    159              * @inheritDoc
    160              */
    161             #[Override]
    162             public function getDeletes(): ?TupleKeysInterface
    163             {
+   164    11x          return $this->deletes;
    165             }
    166
    167             /**
    168              * @inheritDoc
    169              */
    170             #[Override]
    171             public function getMaxParallelRequests(): int
    172             {
+   173    72x          return $this->maxParallelRequests;
    174             }
    175
    176             /**
    177              * @inheritDoc
    178              */
    179             #[Override]
    180             public function getMaxRetries(): int
    181             {
+   182    73x          return $this->maxRetries;
    183             }
    184
    185             /**
    186              * @inheritDoc
    187              */
    188             #[Override]
    189             public function getMaxTuplesPerChunk(): int
    190             {
+   191    69x          return $this->maxTuplesPerChunk;
    192             }
    193
    194             /**
    195              * @inheritDoc
    196              */
    197             #[Override]
    198             public function getModel(): ?string
    199             {
+   200    10x          return $this->model;
    201             }
    202
    203             /**
    204              * @inheritDoc
    205              */
    206             #[Override]
    207             public function getOnDuplicateWrites(): ?OnDuplicateWrites
    208             {
+   209     8x          return $this->onDuplicateWrites;
    210             }
    211
    212             /**
    213              * @inheritDoc
    214              */
    215             #[Override]
    216             public function getOnMissingDeletes(): ?OnMissingDeletes
    217             {
+   218     8x          return $this->onMissingDeletes;
    219             }
    220
    221             /**
    222              * @inheritDoc
    223              *
    224              * @throws JsonException
    225              */
    226             #[Override]
    227             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
    228             {
+   229   123x          $body = array_filter([
+   230   123x              'authorization_model_id' => $this->model,
+   231   123x              'writes' => null === $this->writes ? null : $this->writesBody($this->writes),
+   232   123x              'deletes' => null === $this->deletes ? null : $this->deletesBody($this->deletes),
+   233   123x          ], static fn ($value): bool => null !== $value);
    234
+   235   123x          $stream = $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR));
    236
+   237   120x          return new RequestContext(
+   238   120x              method: RequestMethod::POST,
+   239   120x              url: '/stores/' . PathSegment::encode($this->store) . '/write',
+   240   120x              body: $stream,
+   241   120x              retryResponses: $this->isTransactional(),
+   242   120x              maxResponseBytes: RequestContext::SMALL_RESPONSE_BYTES,
+   243   120x          );
    244             }
    245
    246             /**
    247              * @inheritDoc
    248              */
    249             #[Override]
    250             public function getRetryDelaySeconds(): float
    251             {
+   252    60x          return $this->retryDelaySeconds;
    253             }
    254
    255             /**
    256              * @inheritDoc
    257              */
    258             #[Override]
    259             public function getStopOnFirstError(): bool
    260             {
+   261    39x          return $this->stopOnFirstError;
    262             }
    263
    264             /**
    265              * @inheritDoc
    266              */
    267             #[Override]
    268             public function getStore(): string
    269             {
+   270     6x          return $this->store;
    271             }
    272
    273             /**
    274              * Get the total number of tuple operations in this request.
    275              *
    276              * @return int Total count of write and delete operations
    277              */
    278             public function getTotalOperations(): int
    279             {
+   280   119x          $writeCount = $this->writes?->count() ?? 0;
+   281   119x          $deleteCount = $this->deletes?->count() ?? 0;
    282
+   283   119x          return $writeCount + $deleteCount;
    284             }
    285
    286             /**
    287              * @inheritDoc
    288              */
    289             #[Override]
    290             public function getWrites(): ?TupleKeysInterface
    291             {
+   292    11x          return $this->writes;
    293             }
    294
    295             /**
    296              * Check if this request contains any operations.
    297              *
    298              * @return bool True if the request has no operations
    299              */
    300             public function isEmpty(): bool
    301             {
+   302   119x          return 0 === $this->getTotalOperations();
    303             }
    304
    305             /**
    306              * @inheritDoc
    307              */
    308             #[Override]
    309             public function isTransactional(): bool
    310             {
+   311   140x          return $this->transactional;
    312             }
    313
    314             /**
    315              * Serialize tuples to delete the way the API takes them, without their conditions.
    316              *
    317              * The API identifies a tuple to delete by its user, relation and object alone, so a tuple read from the server
    318              * can be deleted as it is, condition and all.
    319              *
    320              * @param  TupleKeysInterface                            $tuples The tuples to delete, such as tuples read with
    321              *                                                               `readTuples()`
    322              * @return array{tuple_keys: list<array<string, mixed>>} The `deletes` body
    323              */
    324             private static function withoutConditions(TupleKeysInterface $tuples): array
    325             {
+   326    18x          $keys = [];
    327
+   328    18x          foreach ($tuples as $tuple) {
+   329    17x              $keys[] = array_diff_key($tuple->jsonSerialize(), ['condition' => null]);
    330                 }
    331
+   332    18x          return ['tuple_keys' => $keys];
    333             }
    334
    335             /**
    336              * Build the `deletes` body: the tuples without their conditions, and `on_missing` when missing tuples are ignored.
    337              *
    338              * The server's default fails a delete of a missing tuple, so `on_missing` is sent only for
    339              * OnMissingDeletes::IGNORE.
    340              *
    341              * @param  TupleKeysInterface   $tuples The tuples to delete
    342              * @return array<string, mixed> The `deletes` body
    343              */
    344             private function deletesBody(TupleKeysInterface $tuples): array
    345             {
+   346    18x          $body = self::withoutConditions($tuples);
    347
+   348    18x          if (OnMissingDeletes::IGNORE === $this->onMissingDeletes) {
+   349     2x              $body['on_missing'] = OnMissingDeletes::IGNORE->value;
    350                 }
    351
+   352    18x          return $body;
    353             }
    354
    355             /**
    356              * Build the `writes` body: the tuples, and `on_duplicate` when identical stored tuples are ignored.
    357              *
    358              * The server's default fails a write of a tuple that already exists, so `on_duplicate` is sent
    359              * only for OnDuplicateWrites::IGNORE.
    360              *
    361              * @param  TupleKeysInterface       $tuples The tuples to write
    362              * @return array<int|string, mixed> The `writes` body
    363              */
    364             private function writesBody(TupleKeysInterface $tuples): array
    365             {
+   366   111x          $body = $tuples->jsonSerialize();
    367
+   368   111x          if (OnDuplicateWrites::IGNORE === $this->onDuplicateWrites) {
+   369     3x              $body['on_duplicate'] = OnDuplicateWrites::IGNORE->value;
    370                 }
    371
+   372   111x          return $body;
    373             }
    374         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

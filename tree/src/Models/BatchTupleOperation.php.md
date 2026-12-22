[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `BatchTupleOperation.php`

# `src/Models/BatchTupleOperation.php`

**100.0%** of lines covered: 31 of 31.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/Models/BatchTupleOperation.php) at `15127cd`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-22 | no change | 100.0% | [#194 feat: bound responses and retry waits; drop unused network classes](https://github.com/evansims/openfga-php/pull/194) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Models;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
      9         use OpenFGA\{Messages, Translation\Translator};
     10         use OpenFGA\Models\Collections\{TupleKeys, TupleKeysInterface};
     11         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
     12         use Override;
     13         use ReflectionException;
     14
     15         /**
     16          * Represents a batch tuple operation containing both writes and deletes.
     17          *
     18          * This model organizes tuple operations for batch processing, allowing you to
     19          * specify both tuples to write and tuples to delete in a single operation.
     20          * The batch processor will automatically chunk these operations to respect
     21          * API limits while maintaining the grouping of related changes.
     22          *
     23          * @see https://openfga.dev/docs/api#/Relationship%20Tuples/Write
     24          */
     25         final class BatchTupleOperation implements BatchTupleOperationInterface
     26         {
     27             /**
     28              * Maximum number of tuples allowed per API request.
     29              */
     30             public const int MAX_TUPLES_PER_REQUEST = 100;
     31
     32             public const string OPENAPI_MODEL = 'BatchTupleOperation';
     33
     34             private static ?SchemaInterface $schema = null;
     35
     36             /**
     37              * Create a new batch tuple operation.
     38              *
     39              * @param TupleKeysInterface|null $writes  Collection of tuples to write
     40              * @param TupleKeysInterface|null $deletes Collection of tuples to delete
     41              */
     42             public function __construct(
     43                 private readonly ?TupleKeysInterface $writes = null,
     44                 private readonly ?TupleKeysInterface $deletes = null,
     45             ) {
+    46    36x      }
     47
     48             /**
     49              * @inheritDoc
     50              */
     51             #[Override]
     52             public static function schema(): SchemaInterface
     53             {
     54                 return self::$schema ??= new Schema(
     55                     className: self::class,
     56                     properties: [
     57                         new SchemaProperty(name: 'writes', type: 'object', className: TupleKeys::class, required: false),
     58                         new SchemaProperty(name: 'deletes', type: 'object', className: TupleKeys::class, required: false),
     59                     ],
     60                 );
     61             }
     62
     63             /**
     64              * @inheritDoc
     65              *
     66              * @throws ClientThrowable          If chunk size is invalid
     67              * @throws InvalidArgumentException If message translation parameters are invalid
     68              * @throws ReflectionException      If exception location capture fails
     69              */
     70             #[Override]
     71             public function chunk(int $chunkSize = self::MAX_TUPLES_PER_REQUEST): array
     72             {
     73                 // Validate chunk size
+    74    20x          if (0 >= $chunkSize) {
+    75     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::BATCH_TUPLE_CHUNK_SIZE_POSITIVE)]);
     76                 }
     77
+    78    19x          if (self::MAX_TUPLES_PER_REQUEST < $chunkSize) {
+    79     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::BATCH_TUPLE_CHUNK_SIZE_EXCEEDED, ['max_size' => self::MAX_TUPLES_PER_REQUEST])]);
     80                 }
     81
     82                 // Empty operations should return empty array
+    83    17x          if ($this->isEmpty()) {
+    84     2x              return [];
     85                 }
     86
+    87    15x          if (! $this->requiresChunking($chunkSize)) {
+    88     2x              return [$this];
     89                 }
     90
+    91    13x          $chunks = [];
     92
+    93    13x          foreach (TupleChunks::split($this->writes, $this->deletes, $chunkSize) as [$writes, $deletes]) {
+    94    13x              $chunks[] = new self(
+    95    13x                  writes: $writes,
+    96    13x                  deletes: $deletes,
+    97    13x              );
     98                 }
     99
+   100    13x          return $chunks;
    101             }
    102
    103             /**
    104              * @inheritDoc
    105              */
    106             #[Override]
    107             public function getDeletes(): ?TupleKeysInterface
    108             {
+   109    14x          return $this->deletes;
    110             }
    111
    112             /**
    113              * @inheritDoc
    114              */
    115             #[Override]
    116             public function getTotalOperations(): int
    117             {
+   118    28x          $writeCount = $this->writes?->count() ?? 0;
+   119    28x          $deleteCount = $this->deletes?->count() ?? 0;
    120
+   121    28x          return $writeCount + $deleteCount;
    122             }
    123
    124             /**
    125              * @inheritDoc
    126              */
    127             #[Override]
    128             public function getWrites(): ?TupleKeysInterface
    129             {
+   130    15x          return $this->writes;
    131             }
    132
    133             /**
    134              * @inheritDoc
    135              */
    136             #[Override]
    137             public function isEmpty(): bool
    138             {
+   139    24x          return 0 === $this->getTotalOperations();
    140             }
    141
    142             /**
    143              * @inheritDoc
    144              *
    145              * Writes keep their conditions. Deletes are written without them, as a write request sends them, since the API
    146              * identifies a tuple to delete by its user, relation and object alone.
    147              *
    148              * @return array<string, mixed>
    149              */
    150             #[Override]
    151             public function jsonSerialize(): array
    152             {
+   153     4x          return array_filter([
+   154     4x              'writes' => $this->writes?->jsonSerialize(),
+   155     4x              'deletes' => null === $this->deletes ? null : self::withoutConditions($this->deletes),
+   156     4x          ], static fn ($value): bool => null !== $value);
    157             }
    158
    159             /**
    160              * @inheritDoc
    161              */
    162             #[Override]
    163             public function requiresChunking(int $chunkSize = self::MAX_TUPLES_PER_REQUEST): bool
    164             {
+   165    19x          return $chunkSize < $this->getTotalOperations();
    166             }
    167
    168             /**
    169              * Serialize tuples to delete the way the API takes them, without their conditions.
    170              *
    171              * @param  TupleKeysInterface                            $tuples The tuples to delete, such as tuples read with
    172              *                                                               `readTuples()`
    173              * @return array{tuple_keys: list<array<string, mixed>>} The `deletes` body
    174              */
    175             private static function withoutConditions(TupleKeysInterface $tuples): array
    176             {
+   177     2x          $keys = [];
    178
+   179     2x          foreach ($tuples as $tuple) {
+   180     2x              $keys[] = array_diff_key($tuple->jsonSerialize(), ['condition' => null]);
    181                 }
    182
+   183     2x          return ['tuple_keys' => $keys];
    184             }
    185         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

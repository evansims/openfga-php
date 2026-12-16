[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `BatchTupleOperation.php`

# `src/Models/BatchTupleOperation.php`

**100.0%** of lines covered: 42 of 42.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Models/BatchTupleOperation.php) at `47f6198`

## Uncovered lines

None.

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
+    46    31x      }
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
+    74    15x          if (0 >= $chunkSize) {
+    75     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::BATCH_TUPLE_CHUNK_SIZE_POSITIVE)]);
     76                 }
     77
+    78    14x          if (self::MAX_TUPLES_PER_REQUEST < $chunkSize) {
+    79     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::BATCH_TUPLE_CHUNK_SIZE_EXCEEDED, ['max_size' => self::MAX_TUPLES_PER_REQUEST])]);
     80                 }
     81
     82                 // Empty operations should return empty array
+    83    12x          if ($this->isEmpty()) {
+    84     2x              return [];
     85                 }
     86
+    87    10x          if (! $this->requiresChunking($chunkSize)) {
+    88     2x              return [$this];
     89                 }
     90
+    91     8x          $chunks = [];
     92
     93                 /** @var array<TupleKeyInterface> $writes */
+    94     8x          $writes = $this->writes instanceof TupleKeysInterface ? [...$this->writes] : [];
     95
     96                 /** @var array<TupleKeyInterface> $deletes */
+    97     8x          $deletes = $this->deletes instanceof TupleKeysInterface ? [...$this->deletes] : [];
     98
+    99     8x          while ([] !== $writes || [] !== $deletes) {
    100                     /** @var array<TupleKeyInterface> $chunkWrites */
+   101     8x              $chunkWrites = [];
    102
    103                     /** @var array<TupleKeyInterface> $chunkDeletes */
+   104     8x              $chunkDeletes = [];
+   105     8x              $remaining = $chunkSize;
    106
    107                     // Take writes first, up to the remaining capacity
+   108     8x              while ([] !== $writes && 0 < $remaining) {
+   109     7x                  $chunkWrites[] = array_shift($writes);
+   110     7x                  --$remaining;
    111                     }
    112
    113                     // Take deletes with remaining capacity
+   114     8x              while ([] !== $deletes && 0 < $remaining) {
+   115     4x                  $chunkDeletes[] = array_shift($deletes);
+   116     4x                  --$remaining;
    117                     }
    118
+   119     8x              $chunks[] = new self(
+   120     8x                  writes: [] !== $chunkWrites ? new TupleKeys($chunkWrites) : null,
+   121     8x                  deletes: [] !== $chunkDeletes ? new TupleKeys($chunkDeletes) : null,
+   122     8x              );
    123                 }
    124
+   125     8x          return $chunks;
    126             }
    127
    128             /**
    129              * @inheritDoc
    130              */
    131             #[Override]
    132             public function getDeletes(): ?TupleKeysInterface
    133             {
+   134     9x          return $this->deletes;
    135             }
    136
    137             /**
    138              * @inheritDoc
    139              */
    140             #[Override]
    141             public function getTotalOperations(): int
    142             {
+   143    23x          $writeCount = $this->writes?->count() ?? 0;
+   144    23x          $deleteCount = $this->deletes?->count() ?? 0;
    145
+   146    23x          return $writeCount + $deleteCount;
    147             }
    148
    149             /**
    150              * @inheritDoc
    151              */
    152             #[Override]
    153             public function getWrites(): ?TupleKeysInterface
    154             {
+   155    10x          return $this->writes;
    156             }
    157
    158             /**
    159              * @inheritDoc
    160              */
    161             #[Override]
    162             public function isEmpty(): bool
    163             {
+   164    19x          return 0 === $this->getTotalOperations();
    165             }
    166
    167             /**
    168              * @inheritDoc
    169              *
    170              * Writes keep their conditions. Deletes are written without them, as a write request sends them, since the API
    171              * identifies a tuple to delete by its user, relation and object alone.
    172              *
    173              * @return array<string, mixed>
    174              */
    175             #[Override]
    176             public function jsonSerialize(): array
    177             {
+   178     4x          return array_filter([
+   179     4x              'writes' => $this->writes?->jsonSerialize(),
+   180     4x              'deletes' => null === $this->deletes ? null : self::withoutConditions($this->deletes),
+   181     4x          ], static fn ($value): bool => null !== $value);
    182             }
    183
    184             /**
    185              * @inheritDoc
    186              */
    187             #[Override]
    188             public function requiresChunking(int $chunkSize = self::MAX_TUPLES_PER_REQUEST): bool
    189             {
+   190    14x          return $chunkSize < $this->getTotalOperations();
    191             }
    192
    193             /**
    194              * Serialize tuples to delete the way the API takes them, without their conditions.
    195              *
    196              * @param  TupleKeysInterface                            $tuples The tuples to delete, such as tuples read with
    197              *                                                               `readTuples()`
    198              * @return array{tuple_keys: list<array<string, mixed>>} The `deletes` body
    199              */
    200             private static function withoutConditions(TupleKeysInterface $tuples): array
    201             {
+   202     2x          $keys = [];
    203
+   204     2x          foreach ($tuples as $tuple) {
+   205     2x              $keys[] = array_diff_key($tuple->jsonSerialize(), ['condition' => null]);
    206                 }
    207
+   208     2x          return ['tuple_keys' => $keys];
    209             }
    210         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

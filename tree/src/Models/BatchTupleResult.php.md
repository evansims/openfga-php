[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `BatchTupleResult.php`

# `src/Models/BatchTupleResult.php`

**100.0%** of lines covered: 45 of 45.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Models/BatchTupleResult.php) at `47f6198`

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
      7         use OpenFGA\Exceptions\ClientThrowable;
      8         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
      9         use Override;
     10         use RuntimeException;
     11         use Throwable;
     12
     13         use function sprintf;
     14
     15         /**
     16          * Represents the result of a batch tuple operation.
     17          *
     18          * This model tracks the results of processing a batch of tuple operations,
     19          * including successful chunks, failed chunks, and overall statistics.
     20          * It provides methods to analyze the success rate and retrieve details
     21          * about any failures that occurred during processing.
     22          *
     23          * @see BatchTupleOperationInterface
     24          */
     25         final class BatchTupleResult implements BatchTupleResultInterface
     26         {
     27             public const string OPENAPI_MODEL = 'BatchTupleResult';
     28
     29             private static ?SchemaInterface $schema = null;
     30
     31             /**
     32              * Create a new batch tuple result.
     33              *
     34              * @param int              $totalOperations  Total number of tuple operations requested
     35              * @param int              $totalChunks      Total number of chunks processed
     36              * @param int              $successfulChunks Number of chunks that completed successfully
     37              * @param int              $failedChunks     Number of chunks that failed
     38              * @param array<mixed>     $responses        Successful responses from completed chunks
     39              * @param array<Throwable> $errors           Errors from failed chunks
     40              */
     41             public function __construct(
     42                 private readonly int $totalOperations,
     43                 private readonly int $totalChunks,
     44                 private readonly int $successfulChunks,
     45                 private readonly int $failedChunks,
     46                 /**
     47                  * @var array<mixed>
     48                  */
     49                 private readonly array $responses = [],
     50                 /**
     51                  * @var array<Throwable>
     52                  */
     53                 private readonly array $errors = [],
     54             ) {
+    55    19x      }
     56
     57             /**
     58              * @inheritDoc
     59              */
     60             #[Override]
     61             public static function schema(): SchemaInterface
     62             {
+    63     2x          return self::$schema ??= new Schema(
+    64     2x              className: self::class,
+    65     2x              properties: [
+    66     2x                  new SchemaProperty(name: 'totalOperations', type: 'integer', required: true),
+    67     2x                  new SchemaProperty(name: 'totalChunks', type: 'integer', required: true),
+    68     2x                  new SchemaProperty(name: 'successfulChunks', type: 'integer', required: true),
+    69     2x                  new SchemaProperty(name: 'failedChunks', type: 'integer', required: true),
+    70     2x                  new SchemaProperty(name: 'successRate', type: 'number', required: true),
+    71     2x                  new SchemaProperty(name: 'isCompleteSuccess', type: 'boolean', required: true),
+    72     2x                  new SchemaProperty(name: 'isCompleteFailure', type: 'boolean', required: true),
+    73     2x                  new SchemaProperty(name: 'isPartialSuccess', type: 'boolean', required: true),
+    74     2x              ],
+    75     2x          );
     76             }
     77
     78             /**
     79              * @inheritDoc
     80              */
     81             #[Override]
     82             public function getErrors(): array
     83             {
+    84     3x          return $this->errors;
     85             }
     86
     87             /**
     88              * @inheritDoc
     89              */
     90             #[Override]
     91             public function getFailedChunks(): int
     92             {
+    93     2x          return $this->failedChunks;
     94             }
     95
     96             /**
     97              * @inheritDoc
     98              */
     99             #[Override]
    100             public function getFirstError(): ?Throwable
    101             {
+   102     7x          return $this->errors[0] ?? null;
    103             }
    104
    105             /**
    106              * @inheritDoc
    107              */
    108             #[Override]
    109             public function getResponses(): array
    110             {
+   111     3x          return $this->responses;
    112             }
    113
    114             /**
    115              * @inheritDoc
    116              */
    117             #[Override]
    118             public function getSuccessfulChunks(): int
    119             {
+   120     2x          return $this->successfulChunks;
    121             }
    122
    123             /**
    124              * @inheritDoc
    125              */
    126             #[Override]
    127             public function getSuccessRate(): float
    128             {
+   129     4x          if (0 === $this->totalChunks) {
+   130     1x              return 0.0;
    131                 }
    132
+   133     3x          return $this->successfulChunks / $this->totalChunks;
    134             }
    135
    136             /**
    137              * @inheritDoc
    138              */
    139             #[Override]
    140             public function getTotalChunks(): int
    141             {
+   142     2x          return $this->totalChunks;
    143             }
    144
    145             /**
    146              * @inheritDoc
    147              */
    148             #[Override]
    149             public function getTotalOperations(): int
    150             {
+   151     2x          return $this->totalOperations;
    152             }
    153
    154             /**
    155              * @inheritDoc
    156              */
    157             #[Override]
    158             public function isCompleteFailure(): bool
    159             {
+   160     6x          return 0 === $this->successfulChunks && 0 < $this->totalChunks;
    161             }
    162
    163             /**
    164              * @inheritDoc
    165              */
    166             #[Override]
    167             public function isCompleteSuccess(): bool
    168             {
+   169     6x          return 0 === $this->failedChunks && 0 < $this->totalChunks;
    170             }
    171
    172             /**
    173              * @inheritDoc
    174              */
    175             #[Override]
    176             public function isPartialSuccess(): bool
    177             {
+   178     6x          return 0 < $this->successfulChunks && 0 < $this->failedChunks;
    179             }
    180
    181             /**
    182              * @inheritDoc
    183              *
    184              * @return array<string, mixed>
    185              */
    186             #[Override]
    187             public function jsonSerialize(): array
    188             {
+   189     2x          return [
+   190     2x              'totalOperations' => $this->totalOperations,
+   191     2x              'totalChunks' => $this->totalChunks,
+   192     2x              'successfulChunks' => $this->successfulChunks,
+   193     2x              'failedChunks' => $this->failedChunks,
+   194     2x              'successRate' => $this->getSuccessRate(),
+   195     2x              'isCompleteSuccess' => $this->isCompleteSuccess(),
+   196     2x              'isCompleteFailure' => $this->isCompleteFailure(),
+   197     2x              'isPartialSuccess' => $this->isPartialSuccess(),
+   198     2x          ];
    199             }
    200
    201             /**
    202              * @inheritDoc
    203              */
    204             #[Override]
    205             public function throwOnFailure(): void
    206             {
+   207     4x          if (0 === $this->failedChunks) {
+   208     1x              return;
    209                 }
    210
+   211     3x          $firstError = $this->getFirstError();
    212
+   213     3x          if ($firstError instanceof ClientThrowable) {
+   214     1x              throw $firstError;
    215                 }
    216
+   217     2x          if ($firstError instanceof Throwable) {
+   218     1x              throw $firstError;
    219                 }
    220
+   221     1x          throw new RuntimeException(sprintf('Batch operation failed: %s of %d chunks failed', $this->failedChunks, $this->totalChunks));
    222             }
    223         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

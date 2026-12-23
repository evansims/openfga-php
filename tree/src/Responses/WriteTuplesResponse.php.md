[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Responses](README.md) / `WriteTuplesResponse.php`

# `src/Responses/WriteTuplesResponse.php`

**100.0%** of lines covered: 27 of 27.

[View on GitHub](https://github.com/evansims/openfga-php/blob/8352251b8c127e6a5a3ce16f39105a971ec8e7e1/src/Responses/WriteTuplesResponse.php) at `8352251`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Responses;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Exceptions\{ClientThrowable, NetworkException, SerializationException};
      9         use OpenFGA\Network\RequestManager;
     10         use OpenFGA\Schemas\SchemaValidatorInterface;
     11         use Override;
     12         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     13         use ReflectionException;
     14         use RuntimeException;
     15         use Throwable;
     16
     17         use function sprintf;
     18
     19         /**
     20          * Response for tuple writing operations supporting both transactional and non-transactional modes.
     21          *
     22          * This response handles results from both transactional writes (all-or-nothing) and
     23          * non-transactional writes (independent operations with detailed tracking).
     24          *
     25          * @see WriteTuplesResponseInterface For the complete API specification
     26          * @see https://openfga.dev/docs/api#/Relationship%20Tuples/Write
     27          */
     28         final class WriteTuplesResponse extends Response implements WriteTuplesResponseInterface
     29         {
     30             /**
     31              * Create a new WriteTuplesResponse.
     32              *
     33              * @param bool             $transactional    Whether the operation was transactional
     34              * @param int              $totalOperations  Total number of operations
     35              * @param int              $totalChunks      Total number of chunks processed
     36              * @param int              $successfulChunks Number of successful chunks
     37              * @param int              $failedChunks     Number of failed chunks
     38              * @param array<Throwable> $errors           Errors from failed operations
     39              */
     40             public function __construct(
     41                 private readonly bool $transactional = true,
     42                 private readonly int $totalOperations = 0,
     43                 private readonly int $totalChunks = 1,
     44                 private readonly int $successfulChunks = 1,
     45                 private readonly int $failedChunks = 0,
     46                 /**
     47                  * @var array<Throwable>
     48                  */
     49                 private readonly array $errors = [],
     50             ) {
+    51   193x      }
     52
     53             /**
     54              * @inheritDoc
     55              *
     56              * @throws InvalidArgumentException If message translation parameters are invalid
     57              * @throws NetworkException         If the API returns an error response
     58              * @throws ReflectionException      If exception location capture fails
     59              * @throws SerializationException   If JSON parsing or schema validation fails
     60              */
     61             #[Override]
     62             public static function fromResponse(
     63                 HttpResponseInterface $response,
     64                 HttpRequestInterface $request,
     65                 SchemaValidatorInterface $validator,
     66             ): WriteTuplesResponseInterface {
+    67   101x          if (200 === $response->getStatusCode() || 204 === $response->getStatusCode()) {
     68                     // Simple transactional success
+    69    64x              return new self;
     70                 }
     71
+    72    47x          RequestManager::handleResponseException(
+    73    47x              response: $response,
+    74    47x              request: $request,
+    75    47x          );
     76             }
     77
     78             /**
     79              * @inheritDoc
     80              */
     81             #[Override]
     82             public function getErrors(): array
     83             {
+    84     9x          return $this->errors;
     85             }
     86
     87             /**
     88              * @inheritDoc
     89              */
     90             #[Override]
     91             public function getFailedChunks(): int
     92             {
+    93    23x          return $this->failedChunks;
     94             }
     95
     96             /**
     97              * @inheritDoc
     98              */
     99             #[Override]
    100             public function getFirstError(): ?Throwable
    101             {
+   102    10x          return $this->errors[0] ?? null;
    103             }
    104
    105             /**
    106              * @inheritDoc
    107              */
    108             #[Override]
    109             public function getSuccessfulChunks(): int
    110             {
+   111    29x          return $this->successfulChunks;
    112             }
    113
    114             /**
    115              * @inheritDoc
    116              */
    117             #[Override]
    118             public function getSuccessRate(): float
    119             {
+   120     3x          if (0 === $this->totalChunks) {
+   121     1x              return 0.0;
    122                 }
    123
+   124     2x          return $this->successfulChunks / $this->totalChunks;
    125             }
    126
    127             /**
    128              * @inheritDoc
    129              */
    130             #[Override]
    131             public function getTotalChunks(): int
    132             {
+   133    22x          return $this->totalChunks;
    134             }
    135
    136             /**
    137              * @inheritDoc
    138              */
    139             #[Override]
    140             public function getTotalOperations(): int
    141             {
+   142    13x          return $this->totalOperations;
    143             }
    144
    145             /**
    146              * @inheritDoc
    147              */
    148             #[Override]
    149             public function isCompleteFailure(): bool
    150             {
+   151     4x          return 0 === $this->successfulChunks && 0 < $this->totalChunks;
    152             }
    153
    154             /**
    155              * @inheritDoc
    156              */
    157             #[Override]
    158             public function isCompleteSuccess(): bool
    159             {
+   160     8x          return 0 === $this->failedChunks && 0 < $this->totalChunks;
    161             }
    162
    163             /**
    164              * @inheritDoc
    165              */
    166             #[Override]
    167             public function isPartialSuccess(): bool
    168             {
+   169     6x          return 0 < $this->successfulChunks && 0 < $this->failedChunks;
    170             }
    171
    172             /**
    173              * @inheritDoc
    174              */
    175             #[Override]
    176             public function isTransactional(): bool
    177             {
+   178     8x          return $this->transactional;
    179             }
    180
    181             /**
    182              * @inheritDoc
    183              */
    184             #[Override]
    185             public function throwOnFailure(): void
    186             {
+   187    22x          if (0 === $this->failedChunks) {
+   188    18x              return;
    189                 }
    190
+   191     4x          $firstError = $this->getFirstError();
    192
+   193     4x          if ($firstError instanceof ClientThrowable) {
    194                     throw $firstError;
    195                 }
    196
+   197     4x          if ($firstError instanceof Throwable) {
+   198     3x              throw $firstError;
    199                 }
    200
+   201     1x          throw new RuntimeException(sprintf('Batch operation failed: %d of %d chunks failed', $this->failedChunks, $this->totalChunks));
    202             }
    203         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

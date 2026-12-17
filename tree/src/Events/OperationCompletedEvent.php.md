[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Events](README.md) / `OperationCompletedEvent.php`

# `src/Events/OperationCompletedEvent.php`

**100.0%** of lines covered: 15 of 15.

[View on GitHub](https://github.com/evansims/openfga-php/blob/fda6cb8374d10eaa686b6d60144d0c384d4210df/src/Events/OperationCompletedEvent.php) at `fda6cb8`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | no change | 100.0% | [#166 fix: record operation telemetry and export correct span status](https://github.com/evansims/openfga-php/pull/166) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Events;
      6
      7         use Throwable;
      8
      9         use function is_object;
     10
     11         /**
     12          * Event fired when a high-level operation completes.
     13          *
     14          * This event tracks the completion of business operations with success/failure information.
     15          */
     16         final class OperationCompletedEvent extends AbstractEvent
     17         {
     18             /**
     19              * @param array<string, mixed> $context
     20              * @param string               $operation
     21              * @param bool                 $success
     22              * @param ?Throwable           $exception
     23              * @param ?string              $storeId
     24              * @param ?string              $modelId
     25              * @param mixed|null           $result
     26              */
     27             public function __construct(
     28                 private readonly string $operation,
     29                 private readonly bool $success,
     30                 private readonly ?Throwable $exception = null,
     31                 private readonly ?string $storeId = null,
     32                 private readonly ?string $modelId = null,
     33                 private readonly array $context = [],
     34                 private readonly mixed $result = null,
     35             ) {
+    36   547x          parent::__construct([
+    37   547x              'operation' => $this->operation,
+    38   547x              'success' => $this->success,
+    39   547x              'store_id' => $this->storeId,
+    40   547x              'model_id' => $this->modelId,
+    41   547x              'context' => $this->context,
+    42   547x              'error_message' => $this->exception?->getMessage(),
+    43   547x              'result_type' => is_object($this->result) ? $this->result::class : null,
+    44   547x          ]);
     45             }
     46
     47             /**
     48              * @return array<string, mixed>
     49              */
     50             public function getContext(): array
     51             {
     52                 return $this->context;
     53             }
     54
     55             /**
     56              * Get the exception if the operation failed.
     57              *
     58              * @return Throwable|null The exception or null if the operation succeeded
     59              */
     60             public function getException(): ?Throwable
     61             {
+    62     2x          return $this->exception;
     63             }
     64
     65             /**
     66              * Get the model ID for the operation.
     67              *
     68              * @return string|null The model ID or null if not applicable
     69              */
     70             public function getModelId(): ?string
     71             {
+    72     4x          return $this->modelId;
     73             }
     74
     75             /**
     76              * Get the OpenFGA operation name.
     77              *
     78              * @return string The operation name (for example, 'check', 'write', 'read')
     79              */
     80             public function getOperation(): string
     81             {
+    82     3x          return $this->operation;
     83             }
     84
     85             /**
     86              * Get the result of the operation.
     87              *
     88              * @return mixed The operation result (typically a Response object) or null if failed
     89              */
     90             public function getResult(): mixed
     91             {
+    92     4x          return $this->result;
     93             }
     94
     95             /**
     96              * Get the store ID for the operation.
     97              *
     98              * @return string|null The store ID or null if not applicable
     99              */
    100             public function getStoreId(): ?string
    101             {
+   102     4x          return $this->storeId;
    103             }
    104
    105             /**
    106              * Check if the operation completed successfully.
    107              *
    108              * @return bool True if the operation succeeded, false otherwise
    109              */
    110             public function isSuccessful(): bool
    111             {
+   112    21x          return $this->success;
    113             }
    114         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

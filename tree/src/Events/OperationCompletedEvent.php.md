[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Events](README.md) / `OperationCompletedEvent.php`

# `src/Events/OperationCompletedEvent.php`

**100.0%** of lines covered: 15 of 15.

[View on GitHub](https://github.com/evansims/openfga-php/blob/30d9d7c7fbfc832435c220d05ad46545c90427a9/src/Events/OperationCompletedEvent.php) at `30d9d7c`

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
     19              * Create a new operation completed event.
     20              *
     21              * @param string               $operation The OpenFGA operation name (for example, 'check', 'write')
     22              * @param bool                 $success   Whether the operation succeeded
     23              * @param ?Throwable           $exception The error the operation failed with, or null when it succeeded
     24              * @param ?string              $storeId   The store ID for the operation, or null if not applicable
     25              * @param ?string              $modelId   The model ID for the operation, or null if not applicable
     26              * @param array<string, mixed> $context   Attributes recorded with the operation, by name
     27              * @param mixed                $result    The result of the operation, typically a response object, or null for none
     28              */
     29             public function __construct(
     30                 private readonly string $operation,
     31                 private readonly bool $success,
     32                 private readonly ?Throwable $exception = null,
     33                 private readonly ?string $storeId = null,
     34                 private readonly ?string $modelId = null,
     35                 private readonly array $context = [],
     36                 private readonly mixed $result = null,
     37             ) {
+    38   701x          parent::__construct([
+    39   701x              'operation' => $this->operation,
+    40   701x              'success' => $this->success,
+    41   701x              'store_id' => $this->storeId,
+    42   701x              'model_id' => $this->modelId,
+    43   701x              'context' => $this->context,
+    44   701x              'error_message' => $this->exception?->getMessage(),
+    45   701x              'result_type' => is_object($this->result) ? $this->result::class : null,
+    46   701x          ]);
     47             }
     48
     49             /**
     50              * @return array<string, mixed>
     51              */
     52             public function getContext(): array
     53             {
     54                 return $this->context;
     55             }
     56
     57             /**
     58              * Get the exception if the operation failed.
     59              *
     60              * @return Throwable|null The exception or null if the operation succeeded
     61              */
     62             public function getException(): ?Throwable
     63             {
+    64     2x          return $this->exception;
     65             }
     66
     67             /**
     68              * Get the model ID for the operation.
     69              *
     70              * @return string|null The model ID or null if not applicable
     71              */
     72             public function getModelId(): ?string
     73             {
+    74     4x          return $this->modelId;
     75             }
     76
     77             /**
     78              * Get the OpenFGA operation name.
     79              *
     80              * @return string The operation name (for example, 'check', 'write', 'read')
     81              */
     82             public function getOperation(): string
     83             {
+    84     3x          return $this->operation;
     85             }
     86
     87             /**
     88              * Get the result of the operation.
     89              *
     90              * @return mixed The operation result (typically a Response object) or null if failed
     91              */
     92             public function getResult(): mixed
     93             {
+    94     4x          return $this->result;
     95             }
     96
     97             /**
     98              * Get the store ID for the operation.
     99              *
    100              * @return string|null The store ID or null if not applicable
    101              */
    102             public function getStoreId(): ?string
    103             {
+   104     4x          return $this->storeId;
    105             }
    106
    107             /**
    108              * Check if the operation completed successfully.
    109              *
    110              * @return bool True if the operation succeeded, false otherwise
    111              */
    112             public function isSuccessful(): bool
    113             {
+   114    21x          return $this->success;
    115             }
    116         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

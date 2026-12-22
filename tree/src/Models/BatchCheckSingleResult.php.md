[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `BatchCheckSingleResult.php`

# `src/Models/BatchCheckSingleResult.php`

**100.0%** of lines covered: 37 of 37.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Models/BatchCheckSingleResult.php) at `693d5ea`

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
      8         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
      9         use Override;
     10         use ReflectionException;
     11         use stdClass;
     12
     13         use function get_object_vars;
     14         use function is_array;
     15         use function is_bool;
     16         use function is_object;
     17
     18         /**
     19          * Represents the result of a single check within a batch check response.
     20          *
     21          * Each result contains whether the check was allowed and, when the check could not
     22          * be answered, the server's error as a CheckError with a message and an input error
     23          * or internal error code.
     24          *
     25          * @see BatchCheckSingleResultInterface For the complete API specification
     26          * @see https://openfga.dev/docs/api#/Relationship%20Queries/BatchCheck
     27          */
     28         final class BatchCheckSingleResult implements BatchCheckSingleResultInterface
     29         {
     30             public const string OPENAPI_MODEL = 'BatchCheckSingleResult';
     31
     32             private static ?SchemaInterface $schema = null;
     33
     34             /**
     35              * Create a new batch check single result.
     36              *
     37              * @param ?bool                $allowed Whether this check was allowed
     38              * @param ?CheckErrorInterface $error   The server's error if the check failed, for example
     39              *                                      new CheckError(message: '...', inputError: 'validation_error')
     40              */
     41             public function __construct(
     42                 private readonly ?bool $allowed = null,
     43                 private readonly ?CheckErrorInterface $error = null,
     44             ) {
+    45    68x      }
     46
     47             /**
     48              * @inheritDoc
     49              *
     50              * @param array<string, mixed> $data
     51              *
     52              * @throws InvalidArgumentException If the provided data structure is invalid
     53              * @throws ReflectionException      If schema reflection fails
     54              */
     55             public static function fromArray(array $data): static
     56             {
+    57    36x          $allowed = null;
     58
+    59    36x          if (isset($data['allowed']) && is_bool($data['allowed'])) {
+    60    22x              $allowed = $data['allowed'];
     61                 }
     62
+    63    36x          $error = null;
     64
+    65    36x          if (isset($data['error']) && is_array($data['error'])) {
+    66     7x              $error = CheckError::fromArray($data['error']);
+    67    29x          } elseif (isset($data['error']) && $data['error'] instanceof CheckErrorInterface) {
+    68     5x              $error = $data['error'];
+    69    24x          } elseif (isset($data['error']) && is_object($data['error'])) {
+    70     3x              $error = CheckError::fromArray(get_object_vars($data['error']));
     71                 }
     72
+    73    36x          return new self(
+    74    36x              allowed: $allowed,
+    75    36x              error: $error,
+    76    36x          );
     77             }
     78
     79             /**
     80              * @inheritDoc
     81              *
     82              * @throws ReflectionException If schema reflection fails
     83              */
     84             #[Override]
     85             public static function schema(): SchemaInterface
     86             {
+    87     3x          return self::$schema ??= new Schema(
+    88     3x              className: self::class,
+    89     3x              properties: [
+    90     3x                  new SchemaProperty(name: 'allowed', type: 'boolean', required: false),
+    91     3x                  new SchemaProperty(name: 'error', type: 'object', className: CheckError::class, required: false),
+    92     3x              ],
+    93     3x          );
     94             }
     95
     96             /**
     97              * @inheritDoc
     98              */
     99             #[Override]
    100             public function getAllowed(): ?bool
    101             {
+   102    48x          return $this->allowed;
    103             }
    104
    105             /**
    106              * @inheritDoc
    107              */
    108             #[Override]
    109             public function getError(): ?CheckErrorInterface
    110             {
+   111    44x          return $this->error;
    112             }
    113
    114             /**
    115              * @inheritDoc
    116              *
    117              * @return array<string, mixed>
    118              */
    119             #[Override]
    120             public function jsonSerialize(): array
    121             {
+   122    13x          $data = [];
    123
+   124    13x          if (null !== $this->allowed) {
+   125     3x              $data['allowed'] = $this->allowed;
    126                 }
    127
+   128    13x          if ($this->error instanceof CheckErrorInterface) {
+   129    10x              $error = $this->error->jsonSerialize();
+   130    10x              $data['error'] = [] === $error ? new stdClass : $error;
    131                 }
    132
+   133    13x          return $data;
    134             }
    135
    136             /**
    137              * @inheritDoc
    138              *
    139              * @return array<string, mixed>
    140              */
    141             public function toArray(): array
    142             {
+   143     6x          $data = [];
    144
+   145     6x          if (null !== $this->allowed) {
+   146     3x              $data['allowed'] = $this->allowed;
    147                 }
    148
+   149     6x          if (null !== $this->error) {
+   150     3x              $data['error'] = $this->error;
    151                 }
    152
+   153     6x          return $data;
    154             }
    155         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

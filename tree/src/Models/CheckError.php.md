[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `CheckError.php`

# `src/Models/CheckError.php`

**100.0%** of lines covered: 31 of 31.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Models/CheckError.php) at `47f6198`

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
      7         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
      8         use Override;
      9
     10         use function is_string;
     11
     12         /**
     13          * The error OpenFGA reports for one check of a batch check.
     14          *
     15          * A check inside `batchCheck()` that the server cannot answer comes back with this error in place of
     16          * an answer. It holds the server's message and an input error or internal error code, each as the
     17          * server sent it.
     18          *
     19          * @see CheckErrorInterface For the complete API specification
     20          * @see https://openfga.dev/docs/api#/Relationship%20Queries/BatchCheck
     21          */
     22         final class CheckError implements CheckErrorInterface
     23         {
     24             public const string OPENAPI_MODEL = 'CheckError';
     25
     26             private static ?SchemaInterface $schema = null;
     27
     28             /**
     29              * Create the error of one check.
     30              *
     31              * @param string|null $message       The server's description, such as "relation 'document#approver' not found"
     32              * @param string|null $inputError    The code for a check that was wrong, such as "validation_error"
     33              * @param string|null $internalError The code for a check the server failed, such as "internal_error"
     34              */
     35             public function __construct(
     36                 private readonly ?string $message = null,
     37                 private readonly ?string $inputError = null,
     38                 private readonly ?string $internalError = null,
     39             ) {
+    40    38x      }
     41
     42             /**
     43              * Create the error from the fields the server sent.
     44              *
     45              * Each of `message`, `input_error` and `internal_error` is kept when it is a string and read as
     46              * null otherwise. Any other field is ignored.
     47              *
     48              * @param  array<array-key, mixed> $data The decoded error, for example
     49              *                                       ['input_error' => 'validation_error', 'message' => '...']
     50              * @return static                  The created CheckError
     51              */
     52             public static function fromArray(array $data): static
     53             {
+    54    20x          return new self(
+    55    20x              message: self::stringField($data, 'message'),
+    56    20x              inputError: self::stringField($data, 'input_error'),
+    57    20x              internalError: self::stringField($data, 'internal_error'),
+    58    20x          );
     59             }
     60
     61             /**
     62              * @inheritDoc
     63              */
     64             #[Override]
     65             public static function schema(): SchemaInterface
     66             {
+    67     2x          return self::$schema ??= new Schema(
+    68     2x              className: self::class,
+    69     2x              properties: [
+    70     2x                  new SchemaProperty(name: 'input_error', type: 'string', required: false, parameterName: 'inputError'),
+    71     2x                  new SchemaProperty(
+    72     2x                      name: 'internal_error',
+    73     2x                      type: 'string',
+    74     2x                      required: false,
+    75     2x                      parameterName: 'internalError',
+    76     2x                  ),
+    77     2x                  new SchemaProperty(name: 'message', type: 'string', required: false),
+    78     2x              ],
+    79     2x          );
     80             }
     81
     82             /**
     83              * @inheritDoc
     84              */
     85             #[Override]
     86             public function getInputError(): ?string
     87             {
+    88    19x          return $this->inputError;
     89             }
     90
     91             /**
     92              * @inheritDoc
     93              */
     94             #[Override]
     95             public function getInternalError(): ?string
     96             {
+    97    16x          return $this->internalError;
     98             }
     99
    100             /**
    101              * @inheritDoc
    102              */
    103             #[Override]
    104             public function getMessage(): ?string
    105             {
+   106    24x          return $this->message;
    107             }
    108
    109             /**
    110              * @inheritDoc
    111              *
    112              * @return array{input_error?: string, internal_error?: string, message?: string}
    113              */
    114             #[Override]
    115             public function jsonSerialize(): array
    116             {
+   117    16x          $data = [];
    118
+   119    16x          if (null !== $this->inputError) {
+   120     6x              $data['input_error'] = $this->inputError;
    121                 }
    122
+   123    16x          if (null !== $this->internalError) {
+   124     8x              $data['internal_error'] = $this->internalError;
    125                 }
    126
+   127    16x          if (null !== $this->message) {
+   128     9x              $data['message'] = $this->message;
    129                 }
    130
+   131    16x          return $data;
    132             }
    133
    134             /**
    135              * Read one field of the server's error when it is a string.
    136              *
    137              * @param  array<array-key, mixed> $data  The decoded error, for example ['message' => '...']
    138              * @param  string                  $field The field to read, such as "input_error"
    139              * @return string|null             The field's value, or null when it is missing or not a string
    140              */
    141             private static function stringField(array $data, string $field): ?string
    142             {
+   143    20x          return isset($data[$field]) && is_string($data[$field]) ? $data[$field] : null;
    144             }
    145         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

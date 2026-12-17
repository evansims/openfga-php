[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Results](README.md) / `Success.php`

# `src/Results/Success.php`

**100.0%** of lines covered: 14 of 14.

[View on GitHub](https://github.com/evansims/openfga-php/blob/36b41588429b6af8d07943855eab7631f2f965bc/src/Results/Success.php) at `36b4158`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Results;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
      9         use OpenFGA\Messages;
     10         use OpenFGA\Translation\Translator;
     11         use Override;
     12         use ReflectionException;
     13         use Throwable;
     14
     15         /**
     16          * Concrete implementation of a successful result containing a value.
     17          *
     18          * This class represents the successful outcome of an operation, storing the
     19          * resulting value and providing type-safe access through the Result pattern's
     20          * fluent interface.
     21          */
     22         final class Success extends Result implements SuccessInterface
     23         {
     24             /**
     25              * Creates a new successful result containing the provided value.
     26              *
     27              * @param mixed $value The successful value to store in this result
     28              */
     29             public function __construct(private readonly mixed $value)
     30             {
+    31   781x      }
     32
     33             /**
     34              * @inheritDoc
     35              *
     36              * @throws ClientThrowable          Always throws since successes have no error
     37              * @throws InvalidArgumentException If message translation parameters are invalid
     38              * @throws ReflectionException      If exception location capture fails
     39              */
     40             #[Override]
     41             public function err(): never
     42             {
+    43     1x          throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::RESULT_SUCCESS_NO_ERROR)]);
     44             }
     45
     46             /**
     47              * @inheritDoc
     48              */
     49             #[Override]
     50             public function failed(): bool
     51             {
+    52   617x          return false;
     53             }
     54
     55             /**
     56              * @inheritDoc
     57              */
     58             #[Override]
     59             public function failure(callable $fn): ResultInterface
     60             {
+    61     2x          return $this;
     62             }
     63
     64             /**
     65              * @inheritDoc
     66              */
     67             #[Override]
     68             public function recover(callable $fn): ResultInterface
     69             {
+    70     3x          return $this;
     71             }
     72
     73             /**
     74              * @inheritDoc
     75              */
     76             #[Override]
     77             public function rethrow(?Throwable $throwable = null): ResultInterface
     78             {
+    79     3x          return $this;
     80             }
     81
     82             /**
     83              * @inheritDoc
     84              */
     85             #[Override]
     86             public function succeeded(): bool
     87             {
+    88    90x          return true;
     89             }
     90
     91             /**
     92              * @inheritDoc
     93              */
     94             #[Override]
     95             public function success(callable $fn): ResultInterface
     96             {
+    97    32x          $fn($this->value);
     98
+    99    30x          return $this;
    100             }
    101
    102             /**
    103              * @inheritDoc
    104              *
    105              * @throws Throwable Any exception thrown by the transformation callback
    106              */
    107             #[Override]
    108             public function then(callable $fn): ResultInterface
    109             {
    110                 /** @var mixed $result */
+   111     4x          $result = $fn($this->val());
    112
+   113     4x          if ($result instanceof ResultInterface) {
+   114     3x              return $result;
    115                 }
    116
+   117     1x          return new self($result);
    118             }
    119
    120             /**
    121              * @inheritDoc
    122              */
    123             #[Override]
    124             public function val(): mixed
    125             {
+   126   665x          return $this->value;
    127             }
    128         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

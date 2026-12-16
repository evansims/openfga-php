[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Results](README.md) / `Failure.php`

# `src/Results/Failure.php`

**100.0%** of lines covered: 14 of 14.

[View on GitHub](https://github.com/evansims/openfga-php/blob/471fa586f6f3ec67442b803b95db5960ee285ec2/src/Results/Failure.php) at `471fa58`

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
     16          * Concrete implementation of a failed result containing an error.
     17          *
     18          * This class represents the failed outcome of an operation, storing the
     19          * error that caused the failure and providing safe access through the
     20          * Result pattern's fluent interface.
     21          */
     22         final class Failure extends Result implements FailureInterface
     23         {
     24             /**
     25              * Creates a new failed result containing the provided error.
     26              *
     27              * @param Throwable $error The error that caused the failure
     28              */
     29             public function __construct(private readonly Throwable $error)
     30             {
+    31   474x      }
     32
     33             /**
     34              * @inheritDoc
     35              */
     36             #[Override]
     37             public function err(): Throwable
     38             {
+    39   394x          return $this->error;
     40             }
     41
     42             /**
     43              * @inheritDoc
     44              */
     45             #[Override]
     46             public function failed(): bool
     47             {
+    48    88x          return true;
     49             }
     50
     51             /**
     52              * @inheritDoc
     53              */
     54             #[Override]
     55             public function failure(callable $fn): ResultInterface
     56             {
+    57     6x          $fn($this->error);
     58
+    59     6x          return $this;
     60             }
     61
     62             /**
     63              * @inheritDoc
     64              *
     65              * @throws Throwable Any exception thrown by the recovery callback
     66              */
     67             #[Override]
     68             public function recover(callable $fn): ResultInterface
     69             {
     70                 /** @var mixed $result */
+    71    16x          $result = $fn($this->err());
     72
+    73    16x          if ($result instanceof ResultInterface) {
+    74    15x              return $result;
     75                 }
     76
+    77     1x          return new Success($result);
     78             }
     79
     80             /**
     81              * @inheritDoc
     82              */
     83             #[Override]
     84             public function rethrow(?Throwable $throwable = null): ResultInterface
     85             {
+    86     2x          throw $throwable ?? $this->error;
     87             }
     88
     89             /**
     90              * @inheritDoc
     91              */
     92             #[Override]
     93             public function succeeded(): bool
     94             {
+    95     6x          return false;
     96             }
     97
     98             /**
     99              * @inheritDoc
    100              */
    101             #[Override]
    102             public function success(callable $fn): ResultInterface
    103             {
+   104    10x          return $this;
    105             }
    106
    107             /**
    108              * @inheritDoc
    109              */
    110             #[Override]
    111             public function then(callable $fn): ResultInterface
    112             {
+   113     2x          return $this;
    114             }
    115
    116             /**
    117              * @inheritDoc
    118              *
    119              * @throws ClientThrowable          Always throws since failures have no value
    120              * @throws InvalidArgumentException If message translation parameters are invalid
    121              * @throws ReflectionException      If exception location capture fails
    122              */
    123             #[Override]
    124             public function val(): never
    125             {
+   126     1x          throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::RESULT_FAILURE_NO_VALUE)]);
    127             }
    128         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

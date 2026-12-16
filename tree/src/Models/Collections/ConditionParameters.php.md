[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [Models](../README.md) / [Collections](README.md) / `ConditionParameters.php`

# `src/Models/Collections/ConditionParameters.php`

**100.0%** of lines covered: 11 of 11.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Models/Collections/ConditionParameters.php) at `47f6198`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Models\Collections;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
      9         use OpenFGA\Messages;
     10         use OpenFGA\Models\{ConditionParameter, ConditionParameterInterface, ModelInterface};
     11         use OpenFGA\Translation\Translator;
     12         use Override;
     13         use ReflectionException;
     14
     15         use function is_string;
     16
     17         /**
     18          * The typed parameters of a condition, keyed by parameter name.
     19          *
     20          * A condition's CEL expression refers to its parameters by name, so the API takes them as a map from
     21          * each name to its type. Key the array you pass by parameter name, the way you write them in the DSL:
     22          * `condition in_region(region: string)` becomes `['region' => new ConditionParameter(TypeName::STRING)]`.
     23          *
     24          * @extends KeyedCollection<\OpenFGA\Models\ConditionParameterInterface>
     25          *
     26          * @see https://openfga.dev/docs/modeling/conditions OpenFGA Conditions
     27          */
     28         final class ConditionParameters extends KeyedCollection implements ConditionParametersInterface
     29         {
     30             /**
     31              * @phpstan-var class-string<ConditionParameterInterface>
     32              *
     33              * @psalm-var class-string<ModelInterface>
     34              *
     35              * @var class-string<ModelInterface>
     36              */
     37             protected static string $itemType = ConditionParameter::class;
     38
     39             /**
     40              * Create the parameters of a condition from an array keyed by parameter name.
     41              *
     42              * A list, an empty name, or any key PHP stores as an integer (such as `'1'`), is refused: the API needs every
     43              * parameter's name, and a parameter without one would be dropped when the condition is sent.
     44              *
     45              * @param array<array-key, ConditionParameterInterface> $items The parameters, keyed by name, for example
     46              *                                                             `['region' => new ConditionParameter(...)]`
     47              *
     48              * @throws ClientThrowable          If a key is not a parameter name, or an item is not a condition parameter
     49              * @throws InvalidArgumentException If message translation parameters are invalid
     50              * @throws ReflectionException      If exception location capture fails
     51              */
     52             public function __construct(array $items)
     53             {
+    54    89x          foreach (array_keys($items) as $name) {
+    55    69x              self::assertName($name);
     56                 }
     57
+    58    87x          parent::__construct($items);
     59             }
     60
     61             /**
     62              * @inheritDoc
     63              *
     64              * An empty name, or one PHP would store as an integer key, such as `'1'`, is refused like a missing name.
     65              *
     66              * @throws ClientThrowable          If the name is not a parameter name, or the item is not a condition parameter
     67              * @throws InvalidArgumentException If message translation parameters are invalid
     68              * @throws ReflectionException      If exception location capture fails
     69              */
     70             #[Override]
     71             public function add(string $key, ModelInterface $item): static
     72             {
+    73    71x          self::assertName($key);
     74
+    75    68x          return parent::add($key, $item);
     76             }
     77
     78             /**
     79              * @inheritDoc
     80              *
     81              * An offset that is not a parameter name, such as `'1'`, `''` or none at all, is refused like a missing name.
     82              *
     83              * @throws ClientThrowable          If the offset is not a parameter name, or the value is not a condition parameter
     84              * @throws InvalidArgumentException If message translation parameters are invalid
     85              * @throws ReflectionException      If exception location capture fails
     86              */
     87             #[Override]
     88             public function offsetSet(mixed $offset, mixed $value): void
     89             {
+    90     7x          self::assertName($offset);
     91
+    92     2x          parent::offsetSet($offset, $value);
     93             }
     94
     95             /**
     96              * Refuse anything but a non-empty name PHP keeps as a string key, because the API needs every parameter's name.
     97              *
     98              * @param mixed $name The key given for a parameter (for example `'region'`)
     99              *
    100              * @throws ClientThrowable          If the key is not a string, is empty, or PHP would store it as an integer
    101              *                                  (such as `'1'`)
    102              * @throws InvalidArgumentException If message translation parameters are invalid
    103              * @throws ReflectionException      If exception location capture fails
    104              */
    105             private static function assertName(mixed $name): void
    106             {
+   107    80x          if (is_string($name) && '' !== $name && (string) (int) $name !== $name) {
+   108    70x              return;
    109                 }
    110
+   111    11x          $message = Translator::trans(Messages::MODEL_CONDITION_PARAMETER_NAME_REQUIRED);
    112
+   113    11x          throw ClientError::Validation->exception(context: ['message' => $message]);
    114             }
    115         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

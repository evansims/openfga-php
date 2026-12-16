[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [Models](../README.md) / [Collections](README.md) / `Conditions.php`

# `src/Models/Collections/Conditions.php`

**100.0%** of lines covered: 19 of 19.

[View on GitHub](https://github.com/evansims/openfga-php/blob/c30c84f82bbd555639931078447b1c9bb1fbf7d9/src/Models/Collections/Conditions.php) at `c30c84f`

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
     10         use OpenFGA\Models\{Condition, ConditionInterface, ModelInterface};
     11         use OpenFGA\Schemas\{CollectionSchema, CollectionSchemaInterface};
     12         use OpenFGA\Translation\Translator;
     13         use Override;
     14         use ReflectionException;
     15
     16         use function is_int;
     17         use function is_string;
     18
     19         /**
     20          * Collection implementation for OpenFGA condition objects.
     21          *
     22          * This class provides a concrete implementation for managing collections of
     23          * condition objects that enable context-aware authorization decisions in
     24          * OpenFGA authorization models. Conditions allow for dynamic access control
     25          * based on runtime attributes and environmental factors.
     26          *
     27          * Each condition in the collection defines an expression, parameters, and
     28          * metadata that determine how authorization decisions should be evaluated
     29          * when specific contextual criteria are met.
     30          *
     31          * You build and read the collection as a list, and it is sent to the API as a map
     32          * keyed by each condition's name. A model reads its conditions from that map in
     33          * the order the server sends them. Since a name keys the map, the collection
     34          * refuses a condition whose name it already holds.
     35          *
     36          * @extends IndexedCollection<\OpenFGA\Models\ConditionInterface>
     37          */
     38         final class Conditions extends IndexedCollection implements ConditionsInterface
     39         {
     40             /**
     41              * @phpstan-var class-string<ConditionInterface>
     42              *
     43              * @psalm-var class-string<ModelInterface>
     44              *
     45              * @var class-string<ModelInterface>
     46              */
     47             protected static string $itemType = Condition::class;
     48
     49             private static ?CollectionSchemaInterface $schema = null;
     50
     51             /**
     52              * @inheritDoc
     53              */
     54             #[Override]
     55             public static function schema(): CollectionSchemaInterface
     56             {
+    57   872x          return self::$schema ??= new CollectionSchema(
+    58   872x              className: self::class,
+    59   872x              itemType: /** @var class-string */ self::$itemType,
+    60   872x              requireItems: false,
+    61   872x          );
     62             }
     63
     64             /**
     65              * @inheritDoc
     66              *
     67              * A condition whose name the collection already holds is refused, since the API keys a model's conditions by
     68              * name. The constructor and `withItems()` add each condition here, so they refuse it too.
     69              *
     70              * @throws ClientThrowable          If the item is not a condition, or the collection holds a condition of its name
     71              * @throws InvalidArgumentException If message translation parameters are invalid
     72              * @throws ReflectionException      If exception location capture fails
     73              */
     74             #[Override]
     75             public function add($item): static
     76             {
+    77    20x          $this->assertNameIsFree($item);
     78
+    79    20x          return parent::add($item);
     80             }
     81
     82             /**
     83              * @inheritDoc
     84              *
     85              * @return array<string, array<string, mixed>>
     86              */
     87             #[Override]
     88             public function jsonSerialize(): array
     89             {
+    90    16x          $conditions = [];
     91
+    92    16x          foreach ($this->toArray() as $condition) {
+    93    15x              $conditions[$condition->getName()] = $condition->jsonSerialize();
     94                 }
     95
+    96    16x          return $conditions;
     97             }
     98
     99             /**
    100              * @inheritDoc
    101              *
    102              * A condition whose name another index holds is refused, since the API keys a model's conditions by name.
    103              * Replacing a condition with one of the same name at its own index, such as `$conditions[0] = $changed`,
    104              * is allowed.
    105              *
    106              * @throws ClientThrowable          If the value is not a condition, or another index holds a condition of its name
    107              * @throws InvalidArgumentException If message translation parameters are invalid
    108              * @throws ReflectionException      If exception location capture fails
    109              */
    110             #[Override]
    111             public function offsetSet(mixed $offset, mixed $value): void
    112             {
+   113    41x          $this->assertNameIsFree($value, is_int($offset) || is_string($offset) ? (string) $offset : null);
    114
+   115    39x          parent::offsetSet($offset, $value);
    116             }
    117
    118             /**
    119              * Refuse a condition whose name a condition in the collection already has, reading the collection in place.
    120              *
    121              * A value that is not a condition passes, so that the collection refuses it for its type instead. The condition
    122              * at the index being replaced, if any, is skipped, since the candidate takes its place.
    123              *
    124              * @param mixed       $candidate The value to add, such as a condition named `in_region`
    125              * @param string|null $replacing The index the candidate replaces, such as '0', or null when it is added
    126              *
    127              * @throws ClientThrowable          If another condition in the collection has the condition's name
    128              * @throws InvalidArgumentException If message translation parameters are invalid
    129              * @throws ReflectionException      If exception location capture fails
    130              */
    131             private function assertNameIsFree(mixed $candidate, ?string $replacing = null): void
    132             {
+   133    58x          if (! $candidate instanceof ConditionInterface) {
    134                     return;
    135                 }
    136
+   137    58x          $name = $candidate->getName();
    138
+   139    58x          foreach ($this->toArray() as $index => $other) {
+   140    21x              if ((string) $index !== $replacing && $other->getName() === $name) {
+   141     5x                  $message = Translator::trans(Messages::MODEL_DUPLICATE_CONDITION, ['condition' => $name]);
    142
+   143     5x                  throw ClientError::Validation->exception(context: ['message' => $message]);
    144                     }
    145                 }
    146             }
    147         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

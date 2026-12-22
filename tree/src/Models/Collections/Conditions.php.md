[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [Models](../README.md) / [Collections](README.md) / `Conditions.php`

# `src/Models/Collections/Conditions.php`

**100.0%** of lines covered: 45 of 45.

[View on GitHub](https://github.com/evansims/openfga-php/blob/58d607d424188299c9373ade314102d3b89c2ff0/src/Models/Collections/Conditions.php) at `58d607d`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-22 | no change | 100.0% | [#192 fix: harden the SDK against hostile servers and credential exposure](https://github.com/evansims/openfga-php/pull/192) |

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
      8         use OpenFGA\Exceptions\{ClientError, ClientThrowable, ErrorText};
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
     52              * The conditions keyed by name, or null when the map has to be built from the collection.
     53              *
     54              * @var array<array-key, ConditionInterface>|null
     55              */
     56             private ?array $byName = null;
     57
     58             /**
     59              * @inheritDoc
     60              */
     61             #[Override]
     62             public static function schema(): CollectionSchemaInterface
     63             {
+    64  1068x          return self::$schema ??= new CollectionSchema(
+    65  1068x              className: self::class,
+    66  1068x              itemType: /** @var class-string */ self::$itemType,
+    67  1068x              requireItems: false,
+    68  1068x          );
     69             }
     70
     71             /**
     72              * @inheritDoc
     73              *
     74              * A condition whose name the collection already holds is refused, since the API keys a model's conditions by
     75              * name. The constructor and `withItems()` add each condition here, so they refuse it too.
     76              *
     77              * @throws ClientThrowable          If the item is not a condition, or the collection holds a condition of its name
     78              * @throws InvalidArgumentException If message translation parameters are invalid
     79              * @throws ReflectionException      If exception location capture fails
     80              */
     81             #[Override]
     82             public function add($item): static
     83             {
+    84    34x          $this->assertNameIsFree($item);
     85
+    86    34x          parent::add($item);
+    87    34x          $this->renew(null, $item);
     88
+    89    34x          return $this;
     90             }
     91
     92             /**
     93              * @inheritDoc
     94              */
     95             #[Override]
     96             public function clear(): void
     97             {
+    98     2x          parent::clear();
+    99     2x          $this->byName = null;
    100             }
    101
    102             /**
    103              * @inheritDoc
    104              *
    105              * @return array<string, array<string, mixed>>
    106              */
    107             #[Override]
    108             public function jsonSerialize(): array
    109             {
+   110    23x          $conditions = [];
    111
+   112    23x          foreach ($this->toArray() as $condition) {
+   113    22x              $conditions[$condition->getName()] = $condition->jsonSerialize();
    114                 }
    115
+   116    23x          return $conditions;
    117             }
    118
    119             /**
    120              * @inheritDoc
    121              *
    122              * A condition whose name another index holds is refused, since the API keys a model's conditions by name.
    123              * Replacing a condition with one of the same name at its own index, such as `$conditions[0] = $changed`,
    124              * is allowed.
    125              *
    126              * @throws ClientThrowable          If the value is not a condition, or another index holds a condition of its name
    127              * @throws InvalidArgumentException If message translation parameters are invalid
    128              * @throws ReflectionException      If exception location capture fails
    129              */
    130             #[Override]
    131             public function offsetSet(mixed $offset, mixed $value): void
    132             {
+   133    47x          $index = is_int($offset) || is_string($offset) ? $offset : null;
+   134    47x          $this->assertNameIsFree($value, $index);
+   135    45x          $replaced = $this->offsetGet($index);
    136
+   137    45x          parent::offsetSet($offset, $value);
    138
+   139    44x          if ($index !== $offset) {
+   140     1x              $this->byName = null;
    141
+   142     1x              return;
    143                 }
    144
+   145    43x          $this->renew($replaced, $value);
    146             }
    147
    148             /**
    149              * @inheritDoc
    150              */
    151             #[Override]
    152             public function offsetUnset(mixed $offset): void
    153             {
+   154     6x          $removed = $this->offsetGet($offset);
    155
+   156     6x          parent::offsetUnset($offset);
+   157     6x          $this->renew($removed, null);
    158             }
    159
    160             /**
    161              * Refuse a condition whose name a condition in the collection already has.
    162              *
    163              * A value that is not a condition passes, so that the collection refuses it for its type instead. The condition
    164              * at the index being replaced, if any, may share the name, since the candidate takes its place.
    165              *
    166              * @param mixed           $candidate The value to add, such as a condition named `in_region`
    167              * @param int|string|null $replacing The index the candidate replaces, such as 0, or null when it is added
    168              *
    169              * @throws ClientThrowable          If another condition in the collection has the condition's name
    170              * @throws InvalidArgumentException If message translation parameters are invalid
    171              * @throws ReflectionException      If exception location capture fails
    172              */
    173             private function assertNameIsFree(mixed $candidate, int | string | null $replacing = null): void
    174             {
+   175    73x          if (! $candidate instanceof ConditionInterface) {
+   176     1x              return;
    177                 }
    178
+   179    73x          $name = $candidate->getName();
+   180    73x          $holder = $this->conditionsByName()[$name] ?? null;
    181
+   182    73x          if (null === $holder || (null !== $replacing && $holder === $this->offsetGet($replacing))) {
+   183    73x              return;
    184                 }
    185
+   186    13x          $message = Translator::trans(Messages::MODEL_DUPLICATE_CONDITION, ['condition' => ErrorText::cut($name)]);
    187
+   188    13x          throw ClientError::Validation->exception(context: ['message' => $message]);
    189             }
    190
    191             /**
    192              * Get the conditions keyed by name, building the map when it is not known.
    193              *
    194              * @return array<array-key, ConditionInterface>
    195              */
    196             private function conditionsByName(): array
    197             {
+   198    73x          if (null === $this->byName) {
+   199    73x              $this->byName = [];
    200
+   201    73x              foreach ($this->toArray() as $condition) {
+   202     1x                  $this->byName[$condition->getName()] = $condition;
    203                     }
    204                 }
    205
+   206    73x          return $this->byName;
    207             }
    208
    209             /**
    210              * Record that one condition took the place of another in the collection, or was added or removed.
    211              *
    212              * @param ConditionInterface|null $removed The condition no longer in the collection, or null when none left it
    213              * @param ConditionInterface|null $added   The condition now in the collection, or null when none joined it
    214              */
    215             private function renew(?ConditionInterface $removed, ?ConditionInterface $added): void
    216             {
+   217    73x          if (null === $this->byName) {
+   218     1x              return;
    219                 }
    220
+   221    73x          if ($removed instanceof ConditionInterface) {
+   222     8x              unset($this->byName[$removed->getName()]);
    223                 }
    224
+   225    73x          if ($added instanceof ConditionInterface) {
+   226    73x              $this->byName[$added->getName()] = $added;
    227                 }
    228             }
    229         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

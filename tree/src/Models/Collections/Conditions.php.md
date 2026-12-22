[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [Models](../README.md) / [Collections](README.md) / `Conditions.php`

# `src/Models/Collections/Conditions.php`

**100.0%** of lines covered: 45 of 45.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Models/Collections/Conditions.php) at `693d5ea`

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
      8         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
      9         use OpenFGA\Messages;
     10         use OpenFGA\Models\{Condition, ConditionInterface, ModelInterface};
     11         use OpenFGA\Network\ErrorText;
     12         use OpenFGA\Schemas\{CollectionSchema, CollectionSchemaInterface};
     13         use OpenFGA\Translation\Translator;
     14         use Override;
     15         use ReflectionException;
     16
     17         use function is_int;
     18         use function is_string;
     19
     20         /**
     21          * Collection implementation for OpenFGA condition objects.
     22          *
     23          * This class provides a concrete implementation for managing collections of
     24          * condition objects that enable context-aware authorization decisions in
     25          * OpenFGA authorization models. Conditions allow for dynamic access control
     26          * based on runtime attributes and environmental factors.
     27          *
     28          * Each condition in the collection defines an expression, parameters, and
     29          * metadata that determine how authorization decisions should be evaluated
     30          * when specific contextual criteria are met.
     31          *
     32          * You build and read the collection as a list, and it is sent to the API as a map
     33          * keyed by each condition's name. A model reads its conditions from that map in
     34          * the order the server sends them. Since a name keys the map, the collection
     35          * refuses a condition whose name it already holds.
     36          *
     37          * @extends IndexedCollection<\OpenFGA\Models\ConditionInterface>
     38          */
     39         final class Conditions extends IndexedCollection implements ConditionsInterface
     40         {
     41             /**
     42              * @phpstan-var class-string<ConditionInterface>
     43              *
     44              * @psalm-var class-string<ModelInterface>
     45              *
     46              * @var class-string<ModelInterface>
     47              */
     48             protected static string $itemType = Condition::class;
     49
     50             private static ?CollectionSchemaInterface $schema = null;
     51
     52             /**
     53              * The conditions keyed by name, or null when the map has to be built from the collection.
     54              *
     55              * @var array<array-key, ConditionInterface>|null
     56              */
     57             private ?array $byName = null;
     58
     59             /**
     60              * @inheritDoc
     61              */
     62             #[Override]
     63             public static function schema(): CollectionSchemaInterface
     64             {
+    65  1044x          return self::$schema ??= new CollectionSchema(
+    66  1044x              className: self::class,
+    67  1044x              itemType: /** @var class-string */ self::$itemType,
+    68  1044x              requireItems: false,
+    69  1044x          );
     70             }
     71
     72             /**
     73              * @inheritDoc
     74              *
     75              * A condition whose name the collection already holds is refused, since the API keys a model's conditions by
     76              * name. The constructor and `withItems()` add each condition here, so they refuse it too.
     77              *
     78              * @throws ClientThrowable          If the item is not a condition, or the collection holds a condition of its name
     79              * @throws InvalidArgumentException If message translation parameters are invalid
     80              * @throws ReflectionException      If exception location capture fails
     81              */
     82             #[Override]
     83             public function add($item): static
     84             {
+    85    34x          $this->assertNameIsFree($item);
     86
+    87    34x          parent::add($item);
+    88    34x          $this->renew(null, $item);
     89
+    90    34x          return $this;
     91             }
     92
     93             /**
     94              * @inheritDoc
     95              */
     96             #[Override]
     97             public function clear(): void
     98             {
+    99     2x          parent::clear();
+   100     2x          $this->byName = null;
    101             }
    102
    103             /**
    104              * @inheritDoc
    105              *
    106              * @return array<string, array<string, mixed>>
    107              */
    108             #[Override]
    109             public function jsonSerialize(): array
    110             {
+   111    23x          $conditions = [];
    112
+   113    23x          foreach ($this->toArray() as $condition) {
+   114    22x              $conditions[$condition->getName()] = $condition->jsonSerialize();
    115                 }
    116
+   117    23x          return $conditions;
    118             }
    119
    120             /**
    121              * @inheritDoc
    122              *
    123              * A condition whose name another index holds is refused, since the API keys a model's conditions by name.
    124              * Replacing a condition with one of the same name at its own index, such as `$conditions[0] = $changed`,
    125              * is allowed.
    126              *
    127              * @throws ClientThrowable          If the value is not a condition, or another index holds a condition of its name
    128              * @throws InvalidArgumentException If message translation parameters are invalid
    129              * @throws ReflectionException      If exception location capture fails
    130              */
    131             #[Override]
    132             public function offsetSet(mixed $offset, mixed $value): void
    133             {
+   134    47x          $index = is_int($offset) || is_string($offset) ? $offset : null;
+   135    47x          $this->assertNameIsFree($value, $index);
+   136    45x          $replaced = $this->offsetGet($index);
    137
+   138    45x          parent::offsetSet($offset, $value);
    139
+   140    44x          if ($index !== $offset) {
+   141     1x              $this->byName = null;
    142
+   143     1x              return;
    144                 }
    145
+   146    43x          $this->renew($replaced, $value);
    147             }
    148
    149             /**
    150              * @inheritDoc
    151              */
    152             #[Override]
    153             public function offsetUnset(mixed $offset): void
    154             {
+   155     6x          $removed = $this->offsetGet($offset);
    156
+   157     6x          parent::offsetUnset($offset);
+   158     6x          $this->renew($removed, null);
    159             }
    160
    161             /**
    162              * Refuse a condition whose name a condition in the collection already has.
    163              *
    164              * A value that is not a condition passes, so that the collection refuses it for its type instead. The condition
    165              * at the index being replaced, if any, may share the name, since the candidate takes its place.
    166              *
    167              * @param mixed           $candidate The value to add, such as a condition named `in_region`
    168              * @param int|string|null $replacing The index the candidate replaces, such as 0, or null when it is added
    169              *
    170              * @throws ClientThrowable          If another condition in the collection has the condition's name
    171              * @throws InvalidArgumentException If message translation parameters are invalid
    172              * @throws ReflectionException      If exception location capture fails
    173              */
    174             private function assertNameIsFree(mixed $candidate, int | string | null $replacing = null): void
    175             {
+   176    73x          if (! $candidate instanceof ConditionInterface) {
+   177     1x              return;
    178                 }
    179
+   180    73x          $name = $candidate->getName();
+   181    73x          $holder = $this->conditionsByName()[$name] ?? null;
    182
+   183    73x          if (null === $holder || (null !== $replacing && $holder === $this->offsetGet($replacing))) {
+   184    73x              return;
    185                 }
    186
+   187    13x          $message = Translator::trans(Messages::MODEL_DUPLICATE_CONDITION, ['condition' => ErrorText::cut($name)]);
    188
+   189    13x          throw ClientError::Validation->exception(context: ['message' => $message]);
    190             }
    191
    192             /**
    193              * Get the conditions keyed by name, building the map when it is not known.
    194              *
    195              * @return array<array-key, ConditionInterface>
    196              */
    197             private function conditionsByName(): array
    198             {
+   199    73x          if (null === $this->byName) {
+   200    73x              $this->byName = [];
    201
+   202    73x              foreach ($this->toArray() as $condition) {
+   203     1x                  $this->byName[$condition->getName()] = $condition;
    204                     }
    205                 }
    206
+   207    73x          return $this->byName;
    208             }
    209
    210             /**
    211              * Record that one condition took the place of another in the collection, or was added or removed.
    212              *
    213              * @param ConditionInterface|null $removed The condition no longer in the collection, or null when none left it
    214              * @param ConditionInterface|null $added   The condition now in the collection, or null when none joined it
    215              */
    216             private function renew(?ConditionInterface $removed, ?ConditionInterface $added): void
    217             {
+   218    73x          if (null === $this->byName) {
+   219     1x              return;
    220                 }
    221
+   222    73x          if ($removed instanceof ConditionInterface) {
+   223     8x              unset($this->byName[$removed->getName()]);
    224                 }
    225
+   226    73x          if ($added instanceof ConditionInterface) {
+   227    73x              $this->byName[$added->getName()] = $added;
    228                 }
    229             }
    230         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

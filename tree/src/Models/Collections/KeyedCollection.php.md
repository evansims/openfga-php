[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [Models](../README.md) / [Collections](README.md) / `KeyedCollection.php`

# `src/Models/Collections/KeyedCollection.php`

**100.0%** of lines covered: 82 of 82.

[View on GitHub](https://github.com/evansims/openfga-php/blob/58d607d424188299c9373ade314102d3b89c2ff0/src/Models/Collections/KeyedCollection.php) at `58d607d`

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
      8         use OpenFGA\Exceptions\{ClientError, ClientThrowable, SerializationError};
      9         use OpenFGA\Messages;
     10         use OpenFGA\Models\ModelInterface;
     11         use OpenFGA\Schemas\{CollectionSchema, CollectionSchemaInterface};
     12         use OpenFGA\Translation\Translator;
     13         use Override;
     14         use ReflectionClass;
     15         use ReflectionException;
     16
     17         use function count;
     18         use function is_string;
     19
     20         /**
     21          * Base implementation for string-keyed collections in the OpenFGA SDK.
     22          *
     23          * This abstract class provides a foundation for collections that are indexed
     24          * by strings, similar to JSON objects or associative arrays. It includes
     25          * validation, iteration, and manipulation methods while ensuring type safety.
     26          *
     27          * Collections extending this class can hold any type of model that implements
     28          * ModelInterface, with runtime type checking to ensure data integrity and
     29          * proper key-value associations.
     30          *
     31          * @template T of ModelInterface
     32          *
     33          * @implements KeyedCollectionInterface<T>
     34          */
     35         abstract class KeyedCollection implements KeyedCollectionInterface
     36         {
     37             /**
     38              * @phpstan-var class-string<T>
     39              *
     40              * @psalm-var class-string<ModelInterface>
     41              *
     42              * @var class-string<ModelInterface>
     43              */
     44             protected static string $itemType;
     45
     46             /**
     47              * @var array<class-string, CollectionSchemaInterface>
     48              */
     49             private static array $cachedSchemas = [];
     50
     51             /**
     52              * The keys of the models in order, kept while an iteration is past its first item, or null when not known.
     53              *
     54              * @var list<int|string>|null
     55              */
     56             private ?array $keys = null;
     57
     58             /**
     59              * @var array<int|string, T>
     60              */
     61             private array $models = [];
     62
     63             private int $position = 0;
     64
     65             /**
     66              * @param array<int|string, T> $items
     67              *
     68              * @throws ClientThrowable          When item type is not defined or invalid
     69              * @throws InvalidArgumentException If message translation parameters are invalid
     70              * @throws ReflectionException      If exception location capture fails
     71              */
     72             public function __construct(array $items)
     73             {
+    74   565x          $reflection = new ReflectionClass(static::class);
+    75   565x          $property = $reflection->getProperty('itemType');
     76
+    77   565x          if (! $property->isInitialized()) {
+    78     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_UNDEFINED_ITEM_TYPE, ['class' => static::class])]);
     79                 }
     80
+    81   564x          if (! is_a(static::$itemType, ModelInterface::class, true)) {
+    82     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_ITEM_TYPE_INTERFACE, ['interface' => ModelInterface::class, 'given' => static::$itemType])]);
     83                 }
     84
+    85   563x          $isAssoc = ! array_is_list($items);
     86
+    87   563x          if ($isAssoc) {
     88                     // For associative arrays, use the provided keys
+    89   502x              foreach ($items as $key => $item) {
+    90   502x                  $this->add((string) $key, $item);
     91                     }
     92                 } else {
     93                     // For numeric arrays, use numeric indices as strings
+    94   326x              foreach ($items as $index => $item) {
+    95     2x                  $this->add((string) $index, $item);
     96                     }
     97                 }
     98             }
     99
    100             /**
    101              * @inheritDoc
    102              *
    103              * @throws ClientThrowable          If item type is not defined or invalid
    104              * @throws InvalidArgumentException If message translation parameters are invalid
    105              * @throws ReflectionException      If exception location capture fails
    106              */
    107             #[Override]
    108             public static function schema(): CollectionSchemaInterface
    109             {
+   110  1071x          if (isset(self::$cachedSchemas[static::class])) {
+   111  1067x              return self::$cachedSchemas[static::class];
    112                 }
    113
+   114     4x          $reflection = new ReflectionClass(static::class);
+   115     4x          $property = $reflection->getProperty('itemType');
    116
+   117     4x          if (! $property->isInitialized()) {
+   118     1x              throw SerializationError::UndefinedItemType->exception();
    119                 }
    120
+   121     3x          if (! is_a(static::$itemType, ModelInterface::class, true)) {
+   122     1x              throw SerializationError::InvalidItemType->exception();
    123                 }
    124
+   125     2x          $schema = new CollectionSchema(
+   126     2x              className: static::class,
+   127     2x              itemType: static::$itemType,
+   128     2x              requireItems: false,
+   129     2x          );
+   130     2x          self::$cachedSchemas[static::class] = $schema;
    131
+   132     2x          return $schema;
    133             }
    134
    135             /**
    136              * @inheritDoc
    137              *
    138              * @throws ClientThrowable          If the item is not an instance of the expected type
    139              * @throws InvalidArgumentException If message translation parameters are invalid
    140              * @throws ReflectionException      If exception location capture fails
    141              */
    142             #[Override]
    143             public function add(string $key, ModelInterface $item): static
    144             {
+   145   514x          if (! $item instanceof static::$itemType) {
+   146     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_ITEM_INSTANCE, ['expected' => static::$itemType, 'given' => $item::class])]);
    147                 }
    148
+   149   513x          $this->models[$key] = $item;
+   150   513x          $this->noteNewKey();
    151
+   152   513x          return $this;
    153             }
    154
    155             /**
    156              * @inheritDoc
    157              *
    158              * @return int<0, max>
    159              */
    160             #[Override]
    161             public function count(): int
    162             {
+   163   381x          return count($this->models);
    164             }
    165
    166             /**
    167              * @inheritDoc
    168              *
    169              * @throws ClientThrowable          If the current key is not a string
    170              * @throws InvalidArgumentException If message translation parameters are invalid
    171              * @throws ReflectionException      If exception location capture fails
    172              */
    173             #[Override]
    174             public function current(): ModelInterface
    175             {
+   176   364x          $key = $this->key();
    177
+   178   364x          return $this->models[$key];
    179             }
    180
    181             /**
    182              * @inheritDoc
    183              */
    184             #[Override]
    185             public function get(string $key)
    186             {
+   187   398x          return $this->models[$key] ?? null;
    188             }
    189
    190             /**
    191              * @inheritDoc
    192              */
    193             #[Override]
    194             public function has(string $key): bool
    195             {
+   196   356x          return isset($this->models[$key]);
    197             }
    198
    199             /**
    200              * @inheritDoc
    201              */
    202             #[Override]
    203             public function isEmpty(): bool
    204             {
+   205    15x          return [] === $this->models;
    206             }
    207
    208             /**
    209              * @inheritDoc
    210              *
    211              * @return array<string, mixed>
    212              */
    213             #[Override]
    214             public function jsonSerialize(): array
    215             {
    216                 /** @var array<string, mixed> $result */
+   217   195x          $result = [];
    218
+   219   195x          foreach ($this->models as $key => $model) {
+   220   192x              if (is_string($key)) {
    221                         /** @var array<string, mixed> $serialized */
+   222   192x                  $serialized = $model->jsonSerialize();
+   223   192x                  $result[$key] = $serialized;
    224                     }
    225                 }
    226
+   227   195x          return $result;
    228             }
    229
    230             /**
    231              * @inheritDoc
    232              *
    233              * @throws ClientThrowable          If the current key is not a string
    234              * @throws InvalidArgumentException If message translation parameters are invalid
    235              * @throws ReflectionException      If exception location capture fails
    236              */
    237             #[Override]
    238             public function key(): string
    239             {
+   240   370x          $key = $this->keyAtPosition();
    241
+   242   370x          if (! is_string($key)) {
+   243     5x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_KEY_TYPE, ['given' => get_debug_type($key)])]);
    244                 }
    245
+   246   365x          return $key;
    247             }
    248
    249             /**
    250              * @inheritDoc
    251              */
    252             #[Override]
    253             public function next(): void
    254             {
+   255   363x          ++$this->position;
    256
+   257   363x          if (! $this->valid()) {
+   258   362x              $this->keys = null;
    259                 }
    260             }
    261
    262             /**
    263              * @inheritDoc
    264              */
    265             #[Override]
    266             public function offsetExists(mixed $offset): bool
    267             {
+   268     6x          if (! is_string($offset)) {
    269                     return false;
    270                 }
    271
+   272     6x          return isset($this->models[$offset]);
    273             }
    274
    275             /**
    276              * @inheritDoc
    277              */
    278             #[Override]
    279             public function offsetGet(mixed $offset): ?ModelInterface
    280             {
+   281     4x          if (! is_string($offset)) {
    282                     return null;
    283                 }
    284
+   285     4x          return $this->models[$offset] ?? null;
    286             }
    287
    288             /**
    289              * @inheritDoc
    290              *
    291              * @throws ClientThrowable          If the value is not an instance of the expected type or offset is not a string
    292              * @throws InvalidArgumentException If message translation parameters are invalid
    293              * @throws ReflectionException      If exception location capture fails
    294              */
    295             #[Override]
    296             public function offsetSet(mixed $offset, mixed $value): void
    297             {
+   298     8x          if (! $value instanceof static::$itemType) {
+   299     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_VALUE_TYPE, ['expected' => static::$itemType, 'given' => get_debug_type($value)])]);
    300                 }
    301
+   302     6x          if (! is_string($offset)) {
+   303     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_KEY_MUST_BE_STRING)]);
    304                 }
    305
+   306     5x          $this->models[$offset] = $value;
+   307     5x          $this->noteNewKey();
    308             }
    309
    310             /**
    311              * @inheritDoc
    312              */
    313             #[Override]
    314             public function offsetUnset(mixed $offset): void
    315             {
+   316     8x          if (is_string($offset) && isset($this->models[$offset])) {
+   317     7x              unset($this->models[$offset]);
+   318     7x              $this->keys = null;
    319                 }
    320             }
    321
    322             /**
    323              * @inheritDoc
    324              */
    325             #[Override]
    326             public function rewind(): void
    327             {
+   328   366x          $this->position = 0;
+   329   366x          $this->keys = null;
    330             }
    331
    332             /**
    333              * @inheritDoc
    334              */
    335             #[Override]
    336             public function toArray(): array
    337             {
+   338    16x          $copy = [];
    339
+   340    16x          foreach ($this->models as $key => $value) {
+   341    14x              if (! is_string($key)) {
+   342     1x                  continue;
    343                     }
    344
+   345    14x              $copy[$key] = $value;
    346                 }
    347
+   348    16x          return $copy;
    349             }
    350
    351             /**
    352              * @inheritDoc
    353              */
    354             #[Override]
    355             public function valid(): bool
    356             {
+   357   373x          return $this->position < count($this->models);
    358             }
    359
    360             /**
    361              * Find the key of the model at the iterator's position without listing every key at each step.
    362              *
    363              * The keys are listed once per iteration, on its second step, and noteNewKey() keeps the list current.
    364              *
    365              * @return int|string|null The key, or null when the position is past the last model
    366              */
    367             private function keyAtPosition(): int | string | null
    368             {
+   369   370x          if (! $this->valid()) {
+   370     1x              return null;
    371                 }
    372
+   373   369x          if (0 === $this->position) {
+   374   367x              return array_key_first($this->models);
    375                 }
    376
+   377   349x          $this->keys ??= array_keys($this->models);
    378
+   379   349x          return $this->keys[$this->position] ?? null;
    380             }
    381
    382             /**
    383              * Add the last model's key to the known keys when the model just stored was given a new one.
    384              */
    385             private function noteNewKey(): void
    386             {
+   387   514x          $last = array_key_last($this->models);
    388
+   389   514x          if (null !== $this->keys && null !== $last && count($this->keys) < count($this->models)) {
+   390     2x              $this->keys[] = $last;
    391                 }
    392             }
    393         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

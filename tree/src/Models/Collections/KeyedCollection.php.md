[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [Models](../README.md) / [Collections](README.md) / `KeyedCollection.php`

# `src/Models/Collections/KeyedCollection.php`

**100.0%** of lines covered: 68 of 68.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Models/Collections/KeyedCollection.php) at `47f6198`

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
     52              * @var array<int|string, T>
     53              */
     54             private array $models = [];
     55
     56             private int $position = 0;
     57
     58             /**
     59              * @param array<int|string, T> $items
     60              *
     61              * @throws ClientThrowable          When item type is not defined or invalid
     62              * @throws InvalidArgumentException If message translation parameters are invalid
     63              * @throws ReflectionException      If exception location capture fails
     64              */
     65             public function __construct(array $items)
     66             {
+    67   552x          $reflection = new ReflectionClass(static::class);
+    68   552x          $property = $reflection->getProperty('itemType');
     69
+    70   552x          if (! $property->isInitialized()) {
+    71     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_UNDEFINED_ITEM_TYPE, ['class' => static::class])]);
     72                 }
     73
+    74   551x          if (! is_a(static::$itemType, ModelInterface::class, true)) {
+    75     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_ITEM_TYPE_INTERFACE, ['interface' => ModelInterface::class, 'given' => static::$itemType])]);
     76                 }
     77
+    78   550x          $isAssoc = ! array_is_list($items);
     79
+    80   550x          if ($isAssoc) {
     81                     // For associative arrays, use the provided keys
+    82   490x              foreach ($items as $key => $item) {
+    83   490x                  $this->add((string) $key, $item);
     84                     }
     85                 } else {
     86                     // For numeric arrays, use numeric indices as strings
+    87   325x              foreach ($items as $index => $item) {
+    88     2x                  $this->add((string) $index, $item);
     89                     }
     90                 }
     91             }
     92
     93             /**
     94              * @inheritDoc
     95              *
     96              * @throws ClientThrowable          If item type is not defined or invalid
     97              * @throws InvalidArgumentException If message translation parameters are invalid
     98              * @throws ReflectionException      If exception location capture fails
     99              */
    100             #[Override]
    101             public static function schema(): CollectionSchemaInterface
    102             {
+   103   854x          if (isset(self::$cachedSchemas[static::class])) {
+   104   850x              return self::$cachedSchemas[static::class];
    105                 }
    106
+   107     4x          $reflection = new ReflectionClass(static::class);
+   108     4x          $property = $reflection->getProperty('itemType');
    109
+   110     4x          if (! $property->isInitialized()) {
+   111     1x              throw SerializationError::UndefinedItemType->exception();
    112                 }
    113
+   114     3x          if (! is_a(static::$itemType, ModelInterface::class, true)) {
+   115     1x              throw SerializationError::InvalidItemType->exception();
    116                 }
    117
+   118     2x          $schema = new CollectionSchema(
+   119     2x              className: static::class,
+   120     2x              itemType: static::$itemType,
+   121     2x              requireItems: false,
+   122     2x          );
+   123     2x          self::$cachedSchemas[static::class] = $schema;
    124
+   125     2x          return $schema;
    126             }
    127
    128             /**
    129              * @inheritDoc
    130              *
    131              * @throws ClientThrowable          If the item is not an instance of the expected type
    132              * @throws InvalidArgumentException If message translation parameters are invalid
    133              * @throws ReflectionException      If exception location capture fails
    134              */
    135             #[Override]
    136             public function add(string $key, ModelInterface $item): static
    137             {
+   138   502x          if (! $item instanceof static::$itemType) {
+   139     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_ITEM_INSTANCE, ['expected' => static::$itemType, 'given' => $item::class])]);
    140                 }
    141
+   142   501x          $this->models[$key] = $item;
    143
+   144   501x          return $this;
    145             }
    146
    147             /**
    148              * @inheritDoc
    149              *
    150              * @return int<0, max>
    151              */
    152             #[Override]
    153             public function count(): int
    154             {
+   155   381x          return count($this->models);
    156             }
    157
    158             /**
    159              * @inheritDoc
    160              *
    161              * @throws ClientThrowable          If the current key is not a string
    162              * @throws InvalidArgumentException If message translation parameters are invalid
    163              * @throws ReflectionException      If exception location capture fails
    164              */
    165             #[Override]
    166             public function current(): ModelInterface
    167             {
+   168   353x          $key = $this->key();
    169
+   170   353x          return $this->models[$key];
    171             }
    172
    173             /**
    174              * @inheritDoc
    175              */
    176             #[Override]
    177             public function get(string $key)
    178             {
+   179   398x          return $this->models[$key] ?? null;
    180             }
    181
    182             /**
    183              * @inheritDoc
    184              */
    185             #[Override]
    186             public function has(string $key): bool
    187             {
+   188   356x          return isset($this->models[$key]);
    189             }
    190
    191             /**
    192              * @inheritDoc
    193              */
    194             #[Override]
    195             public function isEmpty(): bool
    196             {
+   197    15x          return [] === $this->models;
    198             }
    199
    200             /**
    201              * @inheritDoc
    202              *
    203              * @return array<string, mixed>
    204              */
    205             #[Override]
    206             public function jsonSerialize(): array
    207             {
    208                 /** @var array<string, mixed> $result */
+   209   195x          $result = [];
    210
+   211   195x          foreach ($this->models as $key => $model) {
+   212   192x              if (is_string($key)) {
    213                         /** @var array<string, mixed> $serialized */
+   214   192x                  $serialized = $model->jsonSerialize();
+   215   192x                  $result[$key] = $serialized;
    216                     }
    217                 }
    218
+   219   195x          return $result;
    220             }
    221
    222             /**
    223              * @inheritDoc
    224              *
    225              * @throws ClientThrowable          If the current key is not a string
    226              * @throws InvalidArgumentException If message translation parameters are invalid
    227              * @throws ReflectionException      If exception location capture fails
    228              */
    229             #[Override]
    230             public function key(): string
    231             {
+   232   358x          $key = array_keys($this->models)[$this->position] ?? null;
    233
+   234   358x          if (! is_string($key)) {
+   235     5x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_KEY_TYPE, ['given' => get_debug_type($key)])]);
    236                 }
    237
+   238   353x          return $key;
    239             }
    240
    241             /**
    242              * @inheritDoc
    243              */
    244             #[Override]
    245             public function next(): void
    246             {
+   247   351x          ++$this->position;
    248             }
    249
    250             /**
    251              * @inheritDoc
    252              */
    253             #[Override]
    254             public function offsetExists(mixed $offset): bool
    255             {
+   256     6x          if (! is_string($offset)) {
    257                     return false;
    258                 }
    259
+   260     6x          return isset($this->models[$offset]);
    261             }
    262
    263             /**
    264              * @inheritDoc
    265              */
    266             #[Override]
    267             public function offsetGet(mixed $offset): ?ModelInterface
    268             {
+   269     4x          if (! is_string($offset)) {
    270                     return null;
    271                 }
    272
+   273     4x          return $this->models[$offset] ?? null;
    274             }
    275
    276             /**
    277              * @inheritDoc
    278              *
    279              * @throws ClientThrowable          If the value is not an instance of the expected type or offset is not a string
    280              * @throws InvalidArgumentException If message translation parameters are invalid
    281              * @throws ReflectionException      If exception location capture fails
    282              */
    283             #[Override]
    284             public function offsetSet(mixed $offset, mixed $value): void
    285             {
+   286     5x          if (! $value instanceof static::$itemType) {
+   287     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_VALUE_TYPE, ['expected' => static::$itemType, 'given' => get_debug_type($value)])]);
    288                 }
    289
+   290     3x          if (! is_string($offset)) {
+   291     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_KEY_MUST_BE_STRING)]);
    292                 }
    293
+   294     2x          $this->models[$offset] = $value;
    295             }
    296
    297             /**
    298              * @inheritDoc
    299              */
    300             #[Override]
    301             public function offsetUnset(mixed $offset): void
    302             {
+   303     2x          if (is_string($offset) && isset($this->models[$offset])) {
+   304     1x              unset($this->models[$offset]);
    305                 }
    306             }
    307
    308             /**
    309              * @inheritDoc
    310              */
    311             #[Override]
    312             public function rewind(): void
    313             {
+   314   355x          $this->position = 0;
    315             }
    316
    317             /**
    318              * @inheritDoc
    319              */
    320             #[Override]
    321             public function toArray(): array
    322             {
+   323    16x          $copy = [];
    324
+   325    16x          foreach ($this->models as $key => $value) {
+   326    14x              if (! is_string($key)) {
+   327     1x                  continue;
    328                     }
    329
+   330    14x              $copy[$key] = $value;
    331                 }
    332
+   333    16x          return $copy;
    334             }
    335
    336             /**
    337              * @inheritDoc
    338              */
    339             #[Override]
    340             public function valid(): bool
    341             {
+   342   354x          $keys = array_keys($this->models);
    343
+   344   354x          return isset($keys[$this->position]);
    345             }
    346         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

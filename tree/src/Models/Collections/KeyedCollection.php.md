[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [Models](../README.md) / [Collections](README.md) / `KeyedCollection.php`

# `src/Models/Collections/KeyedCollection.php`

**100.0%** of lines covered: 82 of 82.

[View on GitHub](https://github.com/evansims/openfga-php/blob/30d9d7c7fbfc832435c220d05ad46545c90427a9/src/Models/Collections/KeyedCollection.php) at `30d9d7c`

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
     66              * Create a collection from models by key.
     67              *
     68              * @param array<int|string, T> $items The models by key; the keys of a list become '0', '1' and so on
     69              *
     70              * @throws ClientThrowable          If an item is not of the type the collection holds
     71              * @throws InvalidArgumentException If message translation parameters are invalid
     72              * @throws ReflectionException      If exception location capture fails
     73              */
     74             public function __construct(array $items)
     75             {
+    76   565x          $reflection = new ReflectionClass(static::class);
+    77   565x          $property = $reflection->getProperty('itemType');
     78
+    79   565x          if (! $property->isInitialized()) {
+    80     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_UNDEFINED_ITEM_TYPE, ['class' => static::class])]);
     81                 }
     82
+    83   564x          if (! is_a(static::$itemType, ModelInterface::class, true)) {
+    84     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_ITEM_TYPE_INTERFACE, ['interface' => ModelInterface::class, 'given' => static::$itemType])]);
     85                 }
     86
+    87   563x          $isAssoc = ! array_is_list($items);
     88
+    89   563x          if ($isAssoc) {
     90                     // For associative arrays, use the provided keys
+    91   502x              foreach ($items as $key => $item) {
+    92   502x                  $this->add((string) $key, $item);
     93                     }
     94                 } else {
     95                     // For numeric arrays, use numeric indices as strings
+    96   326x              foreach ($items as $index => $item) {
+    97     2x                  $this->add((string) $index, $item);
     98                     }
     99                 }
    100             }
    101
    102             /**
    103              * @inheritDoc
    104              *
    105              * @throws ClientThrowable          If item type is not defined or invalid
    106              * @throws InvalidArgumentException If message translation parameters are invalid
    107              * @throws ReflectionException      If exception location capture fails
    108              */
    109             #[Override]
    110             public static function schema(): CollectionSchemaInterface
    111             {
+   112  1114x          if (isset(self::$cachedSchemas[static::class])) {
+   113  1110x              return self::$cachedSchemas[static::class];
    114                 }
    115
+   116     4x          $reflection = new ReflectionClass(static::class);
+   117     4x          $property = $reflection->getProperty('itemType');
    118
+   119     4x          if (! $property->isInitialized()) {
+   120     1x              throw SerializationError::UndefinedItemType->exception();
    121                 }
    122
+   123     3x          if (! is_a(static::$itemType, ModelInterface::class, true)) {
+   124     1x              throw SerializationError::InvalidItemType->exception();
    125                 }
    126
+   127     2x          $schema = new CollectionSchema(
+   128     2x              className: static::class,
+   129     2x              itemType: static::$itemType,
+   130     2x              requireItems: false,
+   131     2x          );
+   132     2x          self::$cachedSchemas[static::class] = $schema;
    133
+   134     2x          return $schema;
    135             }
    136
    137             /**
    138              * @inheritDoc
    139              *
    140              * @throws ClientThrowable          If the item is not an instance of the expected type
    141              * @throws InvalidArgumentException If message translation parameters are invalid
    142              * @throws ReflectionException      If exception location capture fails
    143              */
    144             #[Override]
    145             public function add(string $key, ModelInterface $item): static
    146             {
+   147   514x          if (! $item instanceof static::$itemType) {
+   148     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_ITEM_INSTANCE, ['expected' => static::$itemType, 'given' => $item::class])]);
    149                 }
    150
+   151   513x          $this->models[$key] = $item;
+   152   513x          $this->noteNewKey();
    153
+   154   513x          return $this;
    155             }
    156
    157             /**
    158              * @inheritDoc
    159              *
    160              * @return int<0, max>
    161              */
    162             #[Override]
    163             public function count(): int
    164             {
+   165   381x          return count($this->models);
    166             }
    167
    168             /**
    169              * @inheritDoc
    170              *
    171              * @throws ClientThrowable          If the current key is not a string
    172              * @throws InvalidArgumentException If message translation parameters are invalid
    173              * @throws ReflectionException      If exception location capture fails
    174              */
    175             #[Override]
    176             public function current(): ModelInterface
    177             {
+   178   364x          $key = $this->key();
    179
+   180   364x          return $this->models[$key];
    181             }
    182
    183             /**
    184              * @inheritDoc
    185              */
    186             #[Override]
    187             public function get(string $key)
    188             {
+   189   398x          return $this->models[$key] ?? null;
    190             }
    191
    192             /**
    193              * @inheritDoc
    194              */
    195             #[Override]
    196             public function has(string $key): bool
    197             {
+   198   356x          return isset($this->models[$key]);
    199             }
    200
    201             /**
    202              * @inheritDoc
    203              */
    204             #[Override]
    205             public function isEmpty(): bool
    206             {
+   207    15x          return [] === $this->models;
    208             }
    209
    210             /**
    211              * @inheritDoc
    212              *
    213              * @return array<string, mixed>
    214              */
    215             #[Override]
    216             public function jsonSerialize(): array
    217             {
    218                 /** @var array<string, mixed> $result */
+   219   195x          $result = [];
    220
+   221   195x          foreach ($this->models as $key => $model) {
+   222   192x              if (is_string($key)) {
    223                         /** @var array<string, mixed> $serialized */
+   224   192x                  $serialized = $model->jsonSerialize();
+   225   192x                  $result[$key] = $serialized;
    226                     }
    227                 }
    228
+   229   195x          return $result;
    230             }
    231
    232             /**
    233              * @inheritDoc
    234              *
    235              * @throws ClientThrowable          If the current key is not a string
    236              * @throws InvalidArgumentException If message translation parameters are invalid
    237              * @throws ReflectionException      If exception location capture fails
    238              */
    239             #[Override]
    240             public function key(): string
    241             {
+   242   370x          $key = $this->keyAtPosition();
    243
+   244   370x          if (! is_string($key)) {
+   245     5x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_KEY_TYPE, ['given' => get_debug_type($key)])]);
    246                 }
    247
+   248   365x          return $key;
    249             }
    250
    251             /**
    252              * @inheritDoc
    253              */
    254             #[Override]
    255             public function next(): void
    256             {
+   257   363x          ++$this->position;
    258
+   259   363x          if (! $this->valid()) {
+   260   362x              $this->keys = null;
    261                 }
    262             }
    263
    264             /**
    265              * @inheritDoc
    266              */
    267             #[Override]
    268             public function offsetExists(mixed $offset): bool
    269             {
+   270     6x          if (! is_string($offset)) {
    271                     return false;
    272                 }
    273
+   274     6x          return isset($this->models[$offset]);
    275             }
    276
    277             /**
    278              * @inheritDoc
    279              */
    280             #[Override]
    281             public function offsetGet(mixed $offset): ?ModelInterface
    282             {
+   283     4x          if (! is_string($offset)) {
    284                     return null;
    285                 }
    286
+   287     4x          return $this->models[$offset] ?? null;
    288             }
    289
    290             /**
    291              * @inheritDoc
    292              *
    293              * @throws ClientThrowable          If the value is not an instance of the expected type or offset is not a string
    294              * @throws InvalidArgumentException If message translation parameters are invalid
    295              * @throws ReflectionException      If exception location capture fails
    296              */
    297             #[Override]
    298             public function offsetSet(mixed $offset, mixed $value): void
    299             {
+   300     8x          if (! $value instanceof static::$itemType) {
+   301     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_VALUE_TYPE, ['expected' => static::$itemType, 'given' => get_debug_type($value)])]);
    302                 }
    303
+   304     6x          if (! is_string($offset)) {
+   305     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_KEY_MUST_BE_STRING)]);
    306                 }
    307
+   308     5x          $this->models[$offset] = $value;
+   309     5x          $this->noteNewKey();
    310             }
    311
    312             /**
    313              * @inheritDoc
    314              */
    315             #[Override]
    316             public function offsetUnset(mixed $offset): void
    317             {
+   318     8x          if (is_string($offset) && isset($this->models[$offset])) {
+   319     7x              unset($this->models[$offset]);
+   320     7x              $this->keys = null;
    321                 }
    322             }
    323
    324             /**
    325              * @inheritDoc
    326              */
    327             #[Override]
    328             public function rewind(): void
    329             {
+   330   366x          $this->position = 0;
+   331   366x          $this->keys = null;
    332             }
    333
    334             /**
    335              * @inheritDoc
    336              */
    337             #[Override]
    338             public function toArray(): array
    339             {
+   340    16x          $copy = [];
    341
+   342    16x          foreach ($this->models as $key => $value) {
+   343    14x              if (! is_string($key)) {
+   344     1x                  continue;
    345                     }
    346
+   347    14x              $copy[$key] = $value;
    348                 }
    349
+   350    16x          return $copy;
    351             }
    352
    353             /**
    354              * @inheritDoc
    355              */
    356             #[Override]
    357             public function valid(): bool
    358             {
+   359   373x          return $this->position < count($this->models);
    360             }
    361
    362             /**
    363              * Find the key of the model at the iterator's position without listing every key at each step.
    364              *
    365              * The keys are listed once per iteration, on its second step, and noteNewKey() keeps the list current.
    366              *
    367              * @return int|string|null The key, or null when the position is past the last model
    368              */
    369             private function keyAtPosition(): int | string | null
    370             {
+   371   370x          if (! $this->valid()) {
+   372     1x              return null;
    373                 }
    374
+   375   369x          if (0 === $this->position) {
+   376   367x              return array_key_first($this->models);
    377                 }
    378
+   379   349x          $this->keys ??= array_keys($this->models);
    380
+   381   349x          return $this->keys[$this->position] ?? null;
    382             }
    383
    384             /**
    385              * Add the last model's key to the known keys when the model just stored was given a new one.
    386              */
    387             private function noteNewKey(): void
    388             {
+   389   514x          $last = array_key_last($this->models);
    390
+   391   514x          if (null !== $this->keys && null !== $last && count($this->keys) < count($this->models)) {
+   392     2x              $this->keys[] = $last;
    393                 }
    394             }
    395         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

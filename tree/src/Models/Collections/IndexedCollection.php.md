[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [Models](../README.md) / [Collections](README.md) / `IndexedCollection.php`

# `src/Models/Collections/IndexedCollection.php`

**100.0%** of lines covered: 98 of 98.

[View on GitHub](https://github.com/evansims/openfga-php/blob/471fa586f6f3ec67442b803b95db5960ee285ec2/src/Models/Collections/IndexedCollection.php) at `471fa58`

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
      7         use Generator;
      8         use InvalidArgumentException;
      9         use OpenFGA\Exceptions\{ClientError, ClientThrowable, SerializationError};
     10         use OpenFGA\Messages;
     11         use OpenFGA\Models\ModelInterface;
     12         use OpenFGA\Schemas\{CollectionSchema, CollectionSchemaInterface};
     13         use OpenFGA\Translation\Translator;
     14         use Override;
     15         use ReflectionClass;
     16         use ReflectionException;
     17
     18         use function count;
     19         use function is_a;
     20         use function is_int;
     21         use function is_iterable;
     22         use function is_string;
     23
     24         /**
     25          * Base implementation for integer-indexed collections in the OpenFGA SDK.
     26          *
     27          * This abstract class provides a foundation for collections that are indexed
     28          * by integers, similar to JSON arrays. It includes validation, iteration,
     29          * and manipulation methods while ensuring type safety for contained items.
     30          *
     31          * Collections extending this class can hold any type of model that implements
     32          * ModelInterface, with runtime type checking to ensure data integrity.
     33          *
     34          * @template T of ModelInterface
     35          *
     36          * @implements IndexedCollectionInterface<T>
     37          */
     38         abstract class IndexedCollection implements IndexedCollectionInterface
     39         {
     40             /**
     41              * @phpstan-var class-string<T>
     42              *
     43              * @psalm-var class-string<ModelInterface>
     44              *
     45              * @var class-string<ModelInterface>
     46              */
     47             protected static string $itemType;
     48
     49             /**
     50              * @var array<class-string, CollectionSchemaInterface>
     51              */
     52             private static array $cachedSchemas = [];
     53
     54             /**
     55              * @var array<int|string, T>
     56              */
     57             private array $models = [];
     58
     59             private int $position = 0;
     60
     61             /**
     62              * @param iterable<T>|T ...$items
     63              *
     64              * @throws ClientThrowable          When validation fails
     65              * @throws InvalidArgumentException If parameters are invalid or message translation fails
     66              * @throws ReflectionException      If exception location capture fails
     67              */
     68             final public function __construct(...$items)
     69             {
+    70  1545x          $reflection = new ReflectionClass(static::class);
     71
+    72  1545x          if (! $reflection->hasProperty('itemType')) {
     73                     throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_UNDEFINED_ITEM_TYPE, ['class' => static::class])]);
     74                 }
     75
+    76  1545x          $property = $reflection->getProperty('itemType');
     77
+    78  1545x          if (! $property->isInitialized()) {
+    79     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_UNDEFINED_ITEM_TYPE, ['class' => static::class])]);
     80                 }
     81
+    82  1544x          if (! is_a(static::$itemType, ModelInterface::class, true)) {
+    83     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_ITEM_TYPE_INTERFACE, ['interface' => ModelInterface::class, 'given' => static::$itemType])]);
     84                 }
     85
+    86  1543x          foreach ($this->normalizeItems($items) as $item) {
+    87  1014x              $this->add($item);
     88                 }
     89             }
     90
     91             /**
     92              * @inheritDoc
     93              *
     94              * @throws ClientThrowable          If item type is not defined or invalid
     95              * @throws InvalidArgumentException If message translation parameters are invalid
     96              * @throws ReflectionException      If exception location capture fails
     97              */
     98             #[Override]
     99             public static function schema(): CollectionSchemaInterface
    100             {
+   101   876x          if (isset(self::$cachedSchemas[static::class])) {
+   102   869x              return self::$cachedSchemas[static::class];
    103                 }
    104
+   105     8x          $reflection = new ReflectionClass(static::class);
    106
+   107     8x          if (! $reflection->hasProperty('itemType')) {
    108                     throw SerializationError::UndefinedItemType->exception();
    109                 }
    110
+   111     8x          $property = $reflection->getProperty('itemType');
    112
+   113     8x          if (! $property->isInitialized()) {
+   114     1x              throw SerializationError::UndefinedItemType->exception();
    115                 }
    116
+   117     7x          if (! is_a(static::$itemType, ModelInterface::class, true)) {
+   118     1x              throw SerializationError::InvalidItemType->exception();
    119                 }
    120
+   121     6x          $itemTypeString = static::$itemType;
    122
+   123     6x          $schema = new CollectionSchema(
+   124     6x              className: static::class,
+   125     6x              itemType: $itemTypeString,
+   126     6x              requireItems: false,
+   127     6x          );
    128
+   129     6x          self::$cachedSchemas[static::class] = $schema;
    130
+   131     6x          return $schema;
    132             }
    133
    134             /**
    135              * @inheritDoc
    136              *
    137              * @throws ClientThrowable          If the item is not an instance of the expected type
    138              * @throws InvalidArgumentException If message translation parameters are invalid
    139              * @throws ReflectionException      If exception location capture fails
    140              */
    141             #[Override]
    142             public function add($item): static
    143             {
+   144  1076x          if (! $item instanceof static::$itemType) {
+   145     6x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_ITEM_INSTANCE, ['expected' => static::$itemType, 'given' => $item::class])]);
    146                 }
    147
+   148  1070x          $this->models[] = $item;
    149
+   150  1070x          return $this;
    151             }
    152
    153             /**
    154              * @inheritDoc
    155              */
    156             #[Override]
    157             public function clear(): void
    158             {
+   159     3x          $this->models = [];
+   160     3x          $this->position = 0;
    161             }
    162
    163             /**
    164              * @inheritDoc
    165              *
    166              * @return int<0, max>
    167              */
    168             #[Override]
    169             public function count(): int
    170             {
+   171   845x          return count($this->models);
    172             }
    173
    174             /**
    175              * @inheritDoc
    176              *
    177              * @throws ClientThrowable          If the current position key is not an integer
    178              * @throws InvalidArgumentException If message translation parameters are invalid
    179              * @throws ReflectionException      If exception location capture fails
    180              */
    181             #[Override]
    182             public function current(): ModelInterface
    183             {
+   184   698x          $key = $this->key();
    185
+   186   698x          return $this->models[$key];
    187             }
    188
    189             /**
    190              * @inheritDoc
    191              */
    192             #[Override]
    193             public function every(callable $callback): bool
    194             {
+   195     4x          foreach ($this->models as $model) {
+   196     3x              if (! $callback($model)) {
+   197     2x                  return false;
    198                     }
    199                 }
    200
+   201     3x          return true;
    202             }
    203
    204             /**
    205              * @inheritDoc
    206              *
    207              * @throws ClientThrowable          If the filtered items fail validation during construction
    208              * @throws InvalidArgumentException If message translation parameters are invalid
    209              * @throws ReflectionException      If exception location capture fails
    210              *
    211              * @psalm-suppress UnsafeGenericInstantiation
    212              */
    213             #[Override]
    214             public function filter(callable $callback): static
    215             {
+   216     3x          $new = new static;
    217
+   218     3x          foreach ($this->models as $model) {
+   219     3x              if ($callback($model)) {
+   220     2x                  $new->add($model);
    221                     }
    222                 }
    223
+   224     3x          return $new;
    225             }
    226
    227             /**
    228              * @inheritDoc
    229              */
    230             #[Override]
    231             public function first(?callable $callback = null)
    232             {
+   233    60x          if (null === $callback) {
+   234    58x              return $this->models[0] ?? null;
    235                 }
    236
+   237     2x          foreach ($this->models as $model) {
+   238     2x              if ($callback($model)) {
+   239     1x                  return $model;
    240                     }
    241                 }
    242
+   243     1x          return null;
    244             }
    245
    246             /**
    247              * @inheritDoc
    248              */
    249             #[Override]
    250             public function get(int $offset)
    251             {
+   252   120x          return $this->models[$offset] ?? null;
    253             }
    254
    255             /**
    256              * @inheritDoc
    257              */
    258             #[Override]
    259             public function isEmpty(): bool
    260             {
+   261    55x          return [] === $this->models;
    262             }
    263
    264             /**
    265              * @inheritDoc
    266              */
    267             #[Override]
    268             public function jsonSerialize(): array
    269             {
+   270   397x          return array_map(
+   271   397x              static fn (ModelInterface $model): mixed => $model->jsonSerialize(),
+   272   397x              $this->models,
+   273   397x          );
    274             }
    275
    276             /**
    277              * @inheritDoc
    278              *
    279              * @throws ClientThrowable          If the current position key is not an integer
    280              * @throws InvalidArgumentException If message translation parameters are invalid
    281              * @throws ReflectionException      If exception location capture fails
    282              */
    283             #[Override]
    284             public function key(): int
    285             {
+   286   699x          $key = array_keys($this->models)[$this->position] ?? null;
    287
+   288   699x          if (! is_int($key)) {
+   289     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_POSITION)]);
    290                 }
    291
+   292   698x          return $key;
    293             }
    294
    295             /**
    296              * @inheritDoc
    297              */
    298             #[Override]
    299             public function next(): void
    300             {
+   301   682x          ++$this->position;
    302             }
    303
    304             /**
    305              * @inheritDoc
    306              */
    307             #[Override]
    308             public function offsetExists(mixed $offset): bool
    309             {
+   310    18x          if (! is_int($offset) && ! is_string($offset)) {
    311                     return false;
    312                 }
    313
+   314    18x          return isset($this->models[$offset]);
    315             }
    316
    317             /**
    318              * @inheritDoc
    319              */
    320             #[Override]
    321             public function offsetGet(mixed $offset): ?ModelInterface
    322             {
+   323    14x          if (! is_int($offset) && ! is_string($offset)) {
    324                     return null;
    325                 }
    326
+   327    14x          return $this->models[$offset] ?? null;
    328             }
    329
    330             /**
    331              * @inheritDoc
    332              *
    333              * @throws ClientThrowable          If the value is not an instance of the expected type
    334              * @throws InvalidArgumentException If message translation parameters are invalid
    335              * @throws ReflectionException      If exception location capture fails
    336              */
    337             #[Override]
    338             public function offsetSet(mixed $offset, mixed $value): void
    339             {
+   340   349x          if (! $value instanceof static::$itemType) {
+   341     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_VALUE_TYPE, ['expected' => static::$itemType, 'given' => get_debug_type($value)])]);
    342                 }
    343
+   344   348x          if (null === $offset) {
+   345    11x              $this->models[] = $value;
    346                 } else {
+   347   338x              $this->models[$offset] = $value;
    348                 }
    349             }
    350
    351             /**
    352              * @inheritDoc
    353              */
    354             #[Override]
    355             public function offsetUnset(mixed $offset): void
    356             {
+   357     3x          if ((is_int($offset) || is_string($offset)) && isset($this->models[$offset])) {
+   358     3x              $isNumeric = is_int($offset);
+   359     3x              unset($this->models[$offset]);
    360
+   361     3x              if ($isNumeric) {
+   362     2x                  $this->models = array_values($this->models);
+   363     2x                  $this->position = 0;
    364                     }
    365                 }
    366             }
    367
    368             /**
    369              * @inheritDoc
    370              */
    371             #[Override]
    372             public function reduce(mixed $initial, callable $callback): mixed
    373             {
+   374     3x          $result = $initial;
    375
+   376     3x          foreach ($this->models as $model) {
+   377     2x              $result = $callback($result, $model);
    378                 }
    379
+   380     3x          return $result;
    381             }
    382
    383             /**
    384              * @inheritDoc
    385              */
    386             #[Override]
    387             public function rewind(): void
    388             {
+   389   727x          $this->position = 0;
    390             }
    391
    392             /**
    393              * @inheritDoc
    394              */
    395             #[Override]
    396             public function some(callable $callback): bool
    397             {
+   398     4x          foreach ($this->models as $model) {
+   399     3x              if ($callback($model)) {
+   400     2x                  return true;
    401                     }
    402                 }
    403
+   404     3x          return false;
    405             }
    406
    407             /**
    408              * @inheritDoc
    409              */
    410             #[Override]
    411             public function toArray(): array
    412             {
+   413   165x          return $this->models;
    414             }
    415
    416             /**
    417              * @inheritDoc
    418              */
    419             #[Override]
    420             public function valid(): bool
    421             {
+   422   727x          $keys = array_keys($this->models);
    423
+   424   727x          return isset($keys[$this->position]);
    425             }
    426
    427             /**
    428              * @inheritDoc
    429              *
    430              * @throws ClientThrowable          If any items fail validation during addition
    431              * @throws InvalidArgumentException If message translation parameters are invalid
    432              * @throws ReflectionException      If exception location capture fails
    433              */
    434             #[Override]
    435             public function withItems(...$items): static
    436             {
+   437     3x          $new = clone $this;
+   438     3x          $new->addItems(...$items);
    439
+   440     2x          return $new;
    441             }
    442
    443             /**
    444              * @param iterable<T>|T ...$items
    445              *
    446              * @throws ClientThrowable          If any items fail validation during addition
    447              * @throws InvalidArgumentException If message translation parameters are invalid
    448              * @throws ReflectionException      If exception location capture fails
    449              */
    450             protected function addItems(...$items): void
    451             {
+   452     3x          foreach ($this->normalizeItems($items) as $item) {
+   453     3x              $this->add($item);
    454                 }
    455             }
    456
    457             /**
    458              * @param array<int|string, iterable<T>|T> $items
    459              *
    460              * @psalm-return Generator<int, T, mixed, void>
    461              */
    462             protected function normalizeItems(array $items): Generator
    463             {
+   464  1543x          foreach ($items as $item) {
+   465  1134x              if (is_iterable($item)) {
    466                         /** @var iterable<T> $item */
+   467  1073x                  foreach ($item as $i) {
+   468   954x                      yield $i;
    469                         }
    470                     } else {
+   471    66x                  yield $item;
    472                     }
    473                 }
    474             }
    475         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [Models](../README.md) / [Collections](README.md) / `IndexedCollection.php`

# `src/Models/Collections/IndexedCollection.php`

**100.0%** of lines covered: 114 of 114.

[View on GitHub](https://github.com/evansims/openfga-php/blob/58d607d424188299c9373ade314102d3b89c2ff0/src/Models/Collections/IndexedCollection.php) at `58d607d`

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
     55              * The keys of the models in order, kept while an iteration is past its first item, or null when not known.
     56              *
     57              * @var list<int|string>|null
     58              */
     59             private ?array $keys = null;
     60
     61             /**
     62              * @var array<int|string, T>
     63              */
     64             private array $models = [];
     65
     66             private int $position = 0;
     67
     68             /**
     69              * @param iterable<T>|T ...$items
     70              *
     71              * @throws ClientThrowable          When validation fails
     72              * @throws InvalidArgumentException If parameters are invalid or message translation fails
     73              * @throws ReflectionException      If exception location capture fails
     74              */
     75             final public function __construct(...$items)
     76             {
+    77  1758x          $reflection = new ReflectionClass(static::class);
     78
+    79  1758x          if (! $reflection->hasProperty('itemType')) {
     80                     throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_UNDEFINED_ITEM_TYPE, ['class' => static::class])]);
     81                 }
     82
+    83  1758x          $property = $reflection->getProperty('itemType');
     84
+    85  1758x          if (! $property->isInitialized()) {
+    86     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_UNDEFINED_ITEM_TYPE, ['class' => static::class])]);
     87                 }
     88
+    89  1757x          if (! is_a(static::$itemType, ModelInterface::class, true)) {
+    90     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_ITEM_TYPE_INTERFACE, ['interface' => ModelInterface::class, 'given' => static::$itemType])]);
     91                 }
     92
+    93  1756x          foreach ($this->normalizeItems($items) as $item) {
+    94  1099x              $this->add($item);
     95                 }
     96             }
     97
     98             /**
     99              * @inheritDoc
    100              *
    101              * @throws ClientThrowable          If item type is not defined or invalid
    102              * @throws InvalidArgumentException If message translation parameters are invalid
    103              * @throws ReflectionException      If exception location capture fails
    104              */
    105             #[Override]
    106             public static function schema(): CollectionSchemaInterface
    107             {
+   108  1089x          if (isset(self::$cachedSchemas[static::class])) {
+   109  1082x              return self::$cachedSchemas[static::class];
    110                 }
    111
+   112     8x          $reflection = new ReflectionClass(static::class);
    113
+   114     8x          if (! $reflection->hasProperty('itemType')) {
    115                     throw SerializationError::UndefinedItemType->exception();
    116                 }
    117
+   118     8x          $property = $reflection->getProperty('itemType');
    119
+   120     8x          if (! $property->isInitialized()) {
+   121     1x              throw SerializationError::UndefinedItemType->exception();
    122                 }
    123
+   124     7x          if (! is_a(static::$itemType, ModelInterface::class, true)) {
+   125     1x              throw SerializationError::InvalidItemType->exception();
    126                 }
    127
+   128     6x          $itemTypeString = static::$itemType;
    129
+   130     6x          $schema = new CollectionSchema(
+   131     6x              className: static::class,
+   132     6x              itemType: $itemTypeString,
+   133     6x              requireItems: false,
+   134     6x          );
    135
+   136     6x          self::$cachedSchemas[static::class] = $schema;
    137
+   138     6x          return $schema;
    139             }
    140
    141             /**
    142              * @inheritDoc
    143              *
    144              * @throws ClientThrowable          If the item is not an instance of the expected type
    145              * @throws InvalidArgumentException If message translation parameters are invalid
    146              * @throws ReflectionException      If exception location capture fails
    147              */
    148             #[Override]
    149             public function add($item): static
    150             {
+   151  1167x          if (! $item instanceof static::$itemType) {
+   152    11x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_ITEM_INSTANCE, ['expected' => static::$itemType, 'given' => $item::class])]);
    153                 }
    154
+   155  1156x          $this->models[] = $item;
+   156  1156x          $this->noteNewKey();
    157
+   158  1156x          return $this;
    159             }
    160
    161             /**
    162              * @inheritDoc
    163              */
    164             #[Override]
    165             public function clear(): void
    166             {
+   167     8x          $this->models = [];
+   168     8x          $this->keys = null;
+   169     8x          $this->position = 0;
    170             }
    171
    172             /**
    173              * @inheritDoc
    174              *
    175              * @return int<0, max>
    176              */
    177             #[Override]
    178             public function count(): int
    179             {
+   180   919x          return count($this->models);
    181             }
    182
    183             /**
    184              * @inheritDoc
    185              *
    186              * @throws ClientThrowable          If the current position key is not an integer
    187              * @throws InvalidArgumentException If message translation parameters are invalid
    188              * @throws ReflectionException      If exception location capture fails
    189              */
    190             #[Override]
    191             public function current(): ModelInterface
    192             {
+   193   758x          $key = $this->key();
    194
+   195   758x          return $this->models[$key];
    196             }
    197
    198             /**
    199              * @inheritDoc
    200              */
    201             #[Override]
    202             public function every(callable $callback): bool
    203             {
+   204     4x          foreach ($this->models as $model) {
+   205     3x              if (! $callback($model)) {
+   206     2x                  return false;
    207                     }
    208                 }
    209
+   210     3x          return true;
    211             }
    212
    213             /**
    214              * @inheritDoc
    215              *
    216              * @throws ClientThrowable          If the filtered items fail validation during construction
    217              * @throws InvalidArgumentException If message translation parameters are invalid
    218              * @throws ReflectionException      If exception location capture fails
    219              *
    220              * @psalm-suppress UnsafeGenericInstantiation
    221              */
    222             #[Override]
    223             public function filter(callable $callback): static
    224             {
+   225     3x          $new = new static;
    226
+   227     3x          foreach ($this->models as $model) {
+   228     3x              if ($callback($model)) {
+   229     2x                  $new->add($model);
    230                     }
    231                 }
    232
+   233     3x          return $new;
    234             }
    235
    236             /**
    237              * @inheritDoc
    238              */
    239             #[Override]
    240             public function first(?callable $callback = null)
    241             {
+   242    60x          if (null === $callback) {
+   243    58x              return $this->models[0] ?? null;
    244                 }
    245
+   246     2x          foreach ($this->models as $model) {
+   247     2x              if ($callback($model)) {
+   248     1x                  return $model;
    249                     }
    250                 }
    251
+   252     1x          return null;
    253             }
    254
    255             /**
    256              * @inheritDoc
    257              */
    258             #[Override]
    259             public function get(int $offset)
    260             {
+   261   134x          return $this->models[$offset] ?? null;
    262             }
    263
    264             /**
    265              * @inheritDoc
    266              */
    267             #[Override]
    268             public function isEmpty(): bool
    269             {
+   270    55x          return [] === $this->models;
    271             }
    272
    273             /**
    274              * @inheritDoc
    275              */
    276             #[Override]
    277             public function jsonSerialize(): array
    278             {
+   279   481x          return array_map(
+   280   481x              static fn (ModelInterface $model): mixed => $model->jsonSerialize(),
+   281   481x              $this->models,
+   282   481x          );
    283             }
    284
    285             /**
    286              * @inheritDoc
    287              *
    288              * @throws ClientThrowable          If the current position key is not an integer
    289              * @throws InvalidArgumentException If message translation parameters are invalid
    290              * @throws ReflectionException      If exception location capture fails
    291              */
    292             #[Override]
    293             public function key(): int
    294             {
+   295   760x          $key = $this->keyAtPosition();
    296
+   297   760x          if (! is_int($key)) {
+   298     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_POSITION)]);
    299                 }
    300
+   301   759x          return $key;
    302             }
    303
    304             /**
    305              * @inheritDoc
    306              */
    307             #[Override]
    308             public function next(): void
    309             {
+   310   743x          ++$this->position;
    311
+   312   743x          if (! $this->valid()) {
+   313   709x              $this->keys = null;
    314                 }
    315             }
    316
    317             /**
    318              * @inheritDoc
    319              */
    320             #[Override]
    321             public function offsetExists(mixed $offset): bool
    322             {
+   323    18x          if (! is_int($offset) && ! is_string($offset)) {
    324                     return false;
    325                 }
    326
+   327    18x          return isset($this->models[$offset]);
    328             }
    329
    330             /**
    331              * @inheritDoc
    332              */
    333             #[Override]
    334             public function offsetGet(mixed $offset): ?ModelInterface
    335             {
+   336    66x          if (! is_int($offset) && ! is_string($offset)) {
+   337     1x              return null;
    338                 }
    339
+   340    65x          return $this->models[$offset] ?? null;
    341             }
    342
    343             /**
    344              * @inheritDoc
    345              *
    346              * @throws ClientThrowable          If the value is not an instance of the expected type
    347              * @throws InvalidArgumentException If message translation parameters are invalid
    348              * @throws ReflectionException      If exception location capture fails
    349              */
    350             #[Override]
    351             public function offsetSet(mixed $offset, mixed $value): void
    352             {
+   353   406x          if (! $value instanceof static::$itemType) {
+   354     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_VALUE_TYPE, ['expected' => static::$itemType, 'given' => get_debug_type($value)])]);
    355                 }
    356
+   357   404x          if (null === $offset) {
+   358    12x              $this->models[] = $value;
    359                 } else {
+   360   393x              $this->models[$offset] = $value;
    361                 }
    362
+   363   404x          $this->noteNewKey();
    364             }
    365
    366             /**
    367              * @inheritDoc
    368              */
    369             #[Override]
    370             public function offsetUnset(mixed $offset): void
    371             {
+   372    15x          if ((is_int($offset) || is_string($offset)) && isset($this->models[$offset])) {
+   373    12x              $isNumeric = is_int($offset);
+   374    12x              unset($this->models[$offset]);
+   375    12x              $this->keys = null;
    376
+   377    12x              if ($isNumeric) {
+   378     7x                  $this->models = array_values($this->models);
+   379     7x                  $this->position = 0;
    380                     }
    381                 }
    382             }
    383
    384             /**
    385              * @inheritDoc
    386              */
    387             #[Override]
    388             public function reduce(mixed $initial, callable $callback): mixed
    389             {
+   390     3x          $result = $initial;
    391
+   392     3x          foreach ($this->models as $model) {
+   393     2x              $result = $callback($result, $model);
    394                 }
    395
+   396     3x          return $result;
    397             }
    398
    399             /**
    400              * @inheritDoc
    401              */
    402             #[Override]
    403             public function rewind(): void
    404             {
+   405   794x          $this->position = 0;
+   406   794x          $this->keys = null;
    407             }
    408
    409             /**
    410              * @inheritDoc
    411              */
    412             #[Override]
    413             public function some(callable $callback): bool
    414             {
+   415     4x          foreach ($this->models as $model) {
+   416     3x              if ($callback($model)) {
+   417     2x                  return true;
    418                     }
    419                 }
    420
+   421     3x          return false;
    422             }
    423
    424             /**
    425              * @inheritDoc
    426              */
    427             #[Override]
    428             public function toArray(): array
    429             {
+   430   190x          return $this->models;
    431             }
    432
    433             /**
    434              * @inheritDoc
    435              */
    436             #[Override]
    437             public function valid(): bool
    438             {
+   439   795x          return $this->position < count($this->models);
    440             }
    441
    442             /**
    443              * @inheritDoc
    444              *
    445              * @throws ClientThrowable          If any items fail validation during addition
    446              * @throws InvalidArgumentException If message translation parameters are invalid
    447              * @throws ReflectionException      If exception location capture fails
    448              */
    449             #[Override]
    450             public function withItems(...$items): static
    451             {
+   452     6x          $new = clone $this;
+   453     6x          $new->addItems(...$items);
    454
+   455     5x          return $new;
    456             }
    457
    458             /**
    459              * @param iterable<T>|T ...$items
    460              *
    461              * @throws ClientThrowable          If any items fail validation during addition
    462              * @throws InvalidArgumentException If message translation parameters are invalid
    463              * @throws ReflectionException      If exception location capture fails
    464              */
    465             protected function addItems(...$items): void
    466             {
+   467     6x          foreach ($this->normalizeItems($items) as $item) {
+   468     6x              $this->add($item);
    469                 }
    470             }
    471
    472             /**
    473              * @param array<int|string, iterable<T>|T> $items
    474              *
    475              * @psalm-return Generator<int, T, mixed, void>
    476              */
    477             protected function normalizeItems(array $items): Generator
    478             {
+   479  1756x          foreach ($items as $item) {
+   480  1226x              if (is_iterable($item)) {
    481                         /** @var iterable<T> $item */
+   482  1140x                  foreach ($item as $i) {
+   483  1014x                      yield $i;
    484                         }
    485                     } else {
+   486    92x                  yield $item;
    487                     }
    488                 }
    489             }
    490
    491             /**
    492              * Find the key of the model at the iterator's position without listing every key at each step.
    493              *
    494              * The keys are listed once per iteration, on its second step, and noteNewKey() keeps the list current.
    495              *
    496              * @return int|string|null The key, or null when the position is past the last model
    497              */
    498             private function keyAtPosition(): int | string | null
    499             {
+   500   760x          if (! $this->valid()) {
+   501     1x              return null;
    502                 }
    503
+   504   759x          if (0 === $this->position) {
+   505   757x              return array_key_first($this->models);
    506                 }
    507
+   508   598x          $this->keys ??= array_keys($this->models);
    509
+   510   598x          return $this->keys[$this->position] ?? null;
    511             }
    512
    513             /**
    514              * Add the last model's key to the known keys when the model just stored was given a new one.
    515              */
    516             private function noteNewKey(): void
    517             {
+   518  1393x          $last = array_key_last($this->models);
    519
+   520  1393x          if (null !== $this->keys && null !== $last && count($this->keys) < count($this->models)) {
+   521     2x              $this->keys[] = $last;
    522                 }
    523             }
    524         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

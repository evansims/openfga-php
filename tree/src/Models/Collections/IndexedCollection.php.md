[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [Models](../README.md) / [Collections](README.md) / `IndexedCollection.php`

# `src/Models/Collections/IndexedCollection.php`

**100.0%** of lines covered: 114 of 114.

[View on GitHub](https://github.com/evansims/openfga-php/blob/30d9d7c7fbfc832435c220d05ad46545c90427a9/src/Models/Collections/IndexedCollection.php) at `30d9d7c`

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
     69              * Create a collection from models, in order.
     70              *
     71              * @param iterable<T>|T ...$items The models, each on its own or in an iterable such as an array
     72              *
     73              * @throws ClientThrowable          If an item is not of the type the collection holds
     74              * @throws InvalidArgumentException If message translation parameters are invalid
     75              * @throws ReflectionException      If exception location capture fails
     76              */
     77             final public function __construct(...$items)
     78             {
+    79  1817x          $reflection = new ReflectionClass(static::class);
     80
+    81  1817x          if (! $reflection->hasProperty('itemType')) {
     82                     throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_UNDEFINED_ITEM_TYPE, ['class' => static::class])]);
     83                 }
     84
+    85  1817x          $property = $reflection->getProperty('itemType');
     86
+    87  1817x          if (! $property->isInitialized()) {
+    88     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_UNDEFINED_ITEM_TYPE, ['class' => static::class])]);
     89                 }
     90
+    91  1816x          if (! is_a(static::$itemType, ModelInterface::class, true)) {
+    92     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_ITEM_TYPE_INTERFACE, ['interface' => ModelInterface::class, 'given' => static::$itemType])]);
     93                 }
     94
+    95  1815x          foreach ($this->normalizeItems($items) as $item) {
+    96  1109x              $this->add($item);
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
+   110  1132x          if (isset(self::$cachedSchemas[static::class])) {
+   111  1125x              return self::$cachedSchemas[static::class];
    112                 }
    113
+   114     8x          $reflection = new ReflectionClass(static::class);
    115
+   116     8x          if (! $reflection->hasProperty('itemType')) {
    117                     throw SerializationError::UndefinedItemType->exception();
    118                 }
    119
+   120     8x          $property = $reflection->getProperty('itemType');
    121
+   122     8x          if (! $property->isInitialized()) {
+   123     1x              throw SerializationError::UndefinedItemType->exception();
    124                 }
    125
+   126     7x          if (! is_a(static::$itemType, ModelInterface::class, true)) {
+   127     1x              throw SerializationError::InvalidItemType->exception();
    128                 }
    129
+   130     6x          $itemTypeString = static::$itemType;
    131
+   132     6x          $schema = new CollectionSchema(
+   133     6x              className: static::class,
+   134     6x              itemType: $itemTypeString,
+   135     6x              requireItems: false,
+   136     6x          );
    137
+   138     6x          self::$cachedSchemas[static::class] = $schema;
    139
+   140     6x          return $schema;
    141             }
    142
    143             /**
    144              * @inheritDoc
    145              *
    146              * @throws ClientThrowable          If the item is not an instance of the expected type
    147              * @throws InvalidArgumentException If message translation parameters are invalid
    148              * @throws ReflectionException      If exception location capture fails
    149              */
    150             #[Override]
    151             public function add($item): static
    152             {
+   153  1185x          if (! $item instanceof static::$itemType) {
+   154    11x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_ITEM_INSTANCE, ['expected' => static::$itemType, 'given' => $item::class])]);
    155                 }
    156
+   157  1174x          $this->models[] = $item;
+   158  1174x          $this->noteNewKey();
    159
+   160  1174x          return $this;
    161             }
    162
    163             /**
    164              * @inheritDoc
    165              */
    166             #[Override]
    167             public function clear(): void
    168             {
+   169     8x          $this->models = [];
+   170     8x          $this->keys = null;
+   171     8x          $this->position = 0;
    172             }
    173
    174             /**
    175              * @inheritDoc
    176              *
    177              * @return int<0, max>
    178              */
    179             #[Override]
    180             public function count(): int
    181             {
+   182   950x          return count($this->models);
    183             }
    184
    185             /**
    186              * @inheritDoc
    187              *
    188              * @throws ClientThrowable          If the current position key is not an integer
    189              * @throws InvalidArgumentException If message translation parameters are invalid
    190              * @throws ReflectionException      If exception location capture fails
    191              */
    192             #[Override]
    193             public function current(): ModelInterface
    194             {
+   195   794x          $key = $this->key();
    196
+   197   794x          return $this->models[$key];
    198             }
    199
    200             /**
    201              * @inheritDoc
    202              */
    203             #[Override]
    204             public function every(callable $callback): bool
    205             {
+   206     4x          foreach ($this->models as $model) {
+   207     3x              if (! $callback($model)) {
+   208     2x                  return false;
    209                     }
    210                 }
    211
+   212     3x          return true;
    213             }
    214
    215             /**
    216              * @inheritDoc
    217              *
    218              * @throws ClientThrowable          If the filtered items fail validation during construction
    219              * @throws InvalidArgumentException If message translation parameters are invalid
    220              * @throws ReflectionException      If exception location capture fails
    221              *
    222              * @psalm-suppress UnsafeGenericInstantiation
    223              */
    224             #[Override]
    225             public function filter(callable $callback): static
    226             {
+   227     3x          $new = new static;
    228
+   229     3x          foreach ($this->models as $model) {
+   230     3x              if ($callback($model)) {
+   231     2x                  $new->add($model);
    232                     }
    233                 }
    234
+   235     3x          return $new;
    236             }
    237
    238             /**
    239              * @inheritDoc
    240              */
    241             #[Override]
    242             public function first(?callable $callback = null)
    243             {
+   244    60x          if (null === $callback) {
+   245    58x              return $this->models[0] ?? null;
    246                 }
    247
+   248     2x          foreach ($this->models as $model) {
+   249     2x              if ($callback($model)) {
+   250     1x                  return $model;
    251                     }
    252                 }
    253
+   254     1x          return null;
    255             }
    256
    257             /**
    258              * @inheritDoc
    259              */
    260             #[Override]
    261             public function get(int $offset)
    262             {
+   263   136x          return $this->models[$offset] ?? null;
    264             }
    265
    266             /**
    267              * @inheritDoc
    268              */
    269             #[Override]
    270             public function isEmpty(): bool
    271             {
+   272    55x          return [] === $this->models;
    273             }
    274
    275             /**
    276              * @inheritDoc
    277              */
    278             #[Override]
    279             public function jsonSerialize(): array
    280             {
+   281   484x          return array_map(
+   282   484x              static fn (ModelInterface $model): mixed => $model->jsonSerialize(),
+   283   484x              $this->models,
+   284   484x          );
    285             }
    286
    287             /**
    288              * @inheritDoc
    289              *
    290              * @throws ClientThrowable          If the current position key is not an integer
    291              * @throws InvalidArgumentException If message translation parameters are invalid
    292              * @throws ReflectionException      If exception location capture fails
    293              */
    294             #[Override]
    295             public function key(): int
    296             {
+   297   796x          $key = $this->keyAtPosition();
    298
+   299   796x          if (! is_int($key)) {
+   300     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_POSITION)]);
    301                 }
    302
+   303   795x          return $key;
    304             }
    305
    306             /**
    307              * @inheritDoc
    308              */
    309             #[Override]
    310             public function next(): void
    311             {
+   312   779x          ++$this->position;
    313
+   314   779x          if (! $this->valid()) {
+   315   740x              $this->keys = null;
    316                 }
    317             }
    318
    319             /**
    320              * @inheritDoc
    321              */
    322             #[Override]
    323             public function offsetExists(mixed $offset): bool
    324             {
+   325    18x          if (! is_int($offset) && ! is_string($offset)) {
    326                     return false;
    327                 }
    328
+   329    18x          return isset($this->models[$offset]);
    330             }
    331
    332             /**
    333              * @inheritDoc
    334              */
    335             #[Override]
    336             public function offsetGet(mixed $offset): ?ModelInterface
    337             {
+   338    66x          if (! is_int($offset) && ! is_string($offset)) {
+   339     1x              return null;
    340                 }
    341
+   342    65x          return $this->models[$offset] ?? null;
    343             }
    344
    345             /**
    346              * @inheritDoc
    347              *
    348              * @throws ClientThrowable          If the value is not an instance of the expected type
    349              * @throws InvalidArgumentException If message translation parameters are invalid
    350              * @throws ReflectionException      If exception location capture fails
    351              */
    352             #[Override]
    353             public function offsetSet(mixed $offset, mixed $value): void
    354             {
+   355   425x          if (! $value instanceof static::$itemType) {
+   356     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::COLLECTION_INVALID_VALUE_TYPE, ['expected' => static::$itemType, 'given' => get_debug_type($value)])]);
    357                 }
    358
+   359   423x          if (null === $offset) {
+   360    12x              $this->models[] = $value;
    361                 } else {
+   362   412x              $this->models[$offset] = $value;
    363                 }
    364
+   365   423x          $this->noteNewKey();
    366             }
    367
    368             /**
    369              * @inheritDoc
    370              */
    371             #[Override]
    372             public function offsetUnset(mixed $offset): void
    373             {
+   374    15x          if ((is_int($offset) || is_string($offset)) && isset($this->models[$offset])) {
+   375    12x              $isNumeric = is_int($offset);
+   376    12x              unset($this->models[$offset]);
+   377    12x              $this->keys = null;
    378
+   379    12x              if ($isNumeric) {
+   380     7x                  $this->models = array_values($this->models);
+   381     7x                  $this->position = 0;
    382                     }
    383                 }
    384             }
    385
    386             /**
    387              * @inheritDoc
    388              */
    389             #[Override]
    390             public function reduce(mixed $initial, callable $callback): mixed
    391             {
+   392     3x          $result = $initial;
    393
+   394     3x          foreach ($this->models as $model) {
+   395     2x              $result = $callback($result, $model);
    396                 }
    397
+   398     3x          return $result;
    399             }
    400
    401             /**
    402              * @inheritDoc
    403              */
    404             #[Override]
    405             public function rewind(): void
    406             {
+   407   830x          $this->position = 0;
+   408   830x          $this->keys = null;
    409             }
    410
    411             /**
    412              * @inheritDoc
    413              */
    414             #[Override]
    415             public function some(callable $callback): bool
    416             {
+   417     4x          foreach ($this->models as $model) {
+   418     3x              if ($callback($model)) {
+   419     2x                  return true;
    420                     }
    421                 }
    422
+   423     3x          return false;
    424             }
    425
    426             /**
    427              * @inheritDoc
    428              */
    429             #[Override]
    430             public function toArray(): array
    431             {
+   432   190x          return $this->models;
    433             }
    434
    435             /**
    436              * @inheritDoc
    437              */
    438             #[Override]
    439             public function valid(): bool
    440             {
+   441   831x          return $this->position < count($this->models);
    442             }
    443
    444             /**
    445              * @inheritDoc
    446              *
    447              * @throws ClientThrowable          If any items fail validation during addition
    448              * @throws InvalidArgumentException If message translation parameters are invalid
    449              * @throws ReflectionException      If exception location capture fails
    450              */
    451             #[Override]
    452             public function withItems(...$items): static
    453             {
+   454     6x          $new = clone $this;
+   455     6x          $new->addItems(...$items);
    456
+   457     5x          return $new;
    458             }
    459
    460             /**
    461              * @param iterable<T>|T ...$items
    462              *
    463              * @throws ClientThrowable          If any items fail validation during addition
    464              * @throws InvalidArgumentException If message translation parameters are invalid
    465              * @throws ReflectionException      If exception location capture fails
    466              */
    467             protected function addItems(...$items): void
    468             {
+   469     6x          foreach ($this->normalizeItems($items) as $item) {
+   470     6x              $this->add($item);
    471                 }
    472             }
    473
    474             /**
    475              * @param array<int|string, iterable<T>|T> $items
    476              *
    477              * @psalm-return Generator<int, T, mixed, void>
    478              */
    479             protected function normalizeItems(array $items): Generator
    480             {
+   481  1815x          foreach ($items as $item) {
+   482  1237x              if (is_iterable($item)) {
    483                         /** @var iterable<T> $item */
+   484  1151x                  foreach ($item as $i) {
+   485  1024x                      yield $i;
    486                         }
    487                     } else {
+   488    92x                  yield $item;
    489                     }
    490                 }
    491             }
    492
    493             /**
    494              * Find the key of the model at the iterator's position without listing every key at each step.
    495              *
    496              * The keys are listed once per iteration, on its second step, and noteNewKey() keeps the list current.
    497              *
    498              * @return int|string|null The key, or null when the position is past the last model
    499              */
    500             private function keyAtPosition(): int | string | null
    501             {
+   502   796x          if (! $this->valid()) {
+   503     1x              return null;
    504                 }
    505
+   506   795x          if (0 === $this->position) {
+   507   793x              return array_key_first($this->models);
    508                 }
    509
+   510   630x          $this->keys ??= array_keys($this->models);
    511
+   512   630x          return $this->keys[$this->position] ?? null;
    513             }
    514
    515             /**
    516              * Add the last model's key to the known keys when the model just stored was given a new one.
    517              */
    518             private function noteNewKey(): void
    519             {
+   520  1430x          $last = array_key_last($this->models);
    521
+   522  1430x          if (null !== $this->keys && null !== $last && count($this->keys) < count($this->models)) {
+   523     2x              $this->keys[] = $last;
    524                 }
    525             }
    526         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `BatchCheckItem.php`

# `src/Models/BatchCheckItem.php`

**100.0%** of lines covered: 89 of 89.

[View on GitHub](https://github.com/evansims/openfga-php/blob/30d9d7c7fbfc832435c220d05ad46545c90427a9/src/Models/BatchCheckItem.php) at `30d9d7c`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Models;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Exceptions\{ClientError, ClientThrowable, ErrorText};
      9         use OpenFGA\Messages;
     10         use OpenFGA\Models\Collections\{TupleKeys, TupleKeysInterface};
     11         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
     12         use OpenFGA\Translation\Translator;
     13         use Override;
     14         use ReflectionException;
     15
     16         use function is_array;
     17         use function is_object;
     18         use function is_string;
     19         use function preg_match;
     20
     21         /**
     22          * Represents a single item in a batch check request.
     23          *
     24          * Each batch check item contains a tuple key to check, an optional context,
     25          * optional contextual tuples, and a correlation ID to map the result back
     26          * to this specific check.
     27          *
     28          * @see BatchCheckItemInterface For the complete API specification
     29          * @see https://openfga.dev/docs/api#/Relationship%20Queries/BatchCheck
     30          */
     31         final class BatchCheckItem implements BatchCheckItemInterface
     32         {
     33             public const string OPENAPI_MODEL = 'BatchCheckItem';
     34
     35             private static ?SchemaInterface $schema = null;
     36
     37             /**
     38              * Create a new batch check item.
     39              *
     40              * @param TupleKeyInterface   $tupleKey         The tuple key to check
     41              * @param string              $correlationId    Unique identifier for this check (1 to 36 letters, digits, underscores or hyphens)
     42              * @param ?TupleKeysInterface $contextualTuples Optional contextual tuples for this check
     43              * @param ?object             $context          Optional context object for this check
     44              *
     45              * @throws ClientThrowable          If the correlation ID is invalid
     46              * @throws InvalidArgumentException If message translation parameters are invalid
     47              * @throws ReflectionException      If exception location capture fails
     48              */
     49             public function __construct(
     50                 private readonly TupleKeyInterface $tupleKey,
     51                 private readonly string $correlationId,
     52                 private readonly ?TupleKeysInterface $contextualTuples = null,
     53                 private readonly ?object $context = null,
     54             ) {
     55                 // Validate correlation ID format
+    56   109x          if (1 !== preg_match('/^[\w\d-]{1,36}$/D', $this->correlationId)) {
+    57     4x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::INVALID_CORRELATION_ID, ['correlationId' => ErrorText::cut($this->correlationId), 'pattern' => '^[\w\d-]{1,36}$', ], ), ]);
     58                 }
     59             }
     60
     61             /**
     62              * Read an item from an array, such as one `toArray()` or `jsonSerialize()` writes.
     63              *
     64              * It reads both shapes an item is written in. `toArray()` is the in-process round trip: it keeps the checked
     65              * tuple's condition, and `fromArray($item->toArray())` gives back the same item. `jsonSerialize()` is the wire
     66              * shape the API takes: the checked tuple's condition is not in it, so it is read back without one. A context is
     67              * read as an object, or as an array such as `json_decode($json, true)` gives, which becomes an object holding the
     68              * same keys. Only that top level becomes an object: nested values are kept as given, so a nested `{}` that
     69              * `json_decode($json, true)` read as `[]` stays an empty array and is sent as `[]`.
     70              *
     71              * The checked tuple's condition is never sent, so a condition on it that cannot be read, such as one without a
     72              * name, is ignored and the tuple is read without it; a readable one is kept. A contextual tuple whose user,
     73              * relation, object or condition cannot be read is skipped.
     74              *
     75              * @param array<string, mixed> $data The item, such as `$item->toArray()` or a decoded batch check item
     76              *
     77              * @throws ClientThrowable          If the batch check item creation fails
     78              * @throws InvalidArgumentException If the provided data structure is invalid
     79              * @throws ReflectionException      If schema reflection fails
     80              *
     81              * @return static The batch check item the data describes
     82              */
     83             public static function fromArray(array $data): static
     84             {
     85                 // Create TupleKey manually since it doesn't have fromArray
+    86    20x          if (! isset($data['tuple_key']) || ! is_array($data['tuple_key'])) {
+    87     2x              throw new InvalidArgumentException('Missing or invalid tuple_key data');
     88                 }
     89
+    90    18x          $tupleKeyData = $data['tuple_key'];
     91
+    92    18x          $condition = RelationshipConditionReader::from($tupleKeyData['condition'] ?? null);
     93
+    94    18x          if (! is_string($tupleKeyData['user'] ?? null)
+    95    18x              || ! is_string($tupleKeyData['relation'] ?? null)
+    96    18x              || ! is_string($tupleKeyData['object'] ?? null)) {
+    97     2x              throw new InvalidArgumentException('Invalid tuple key data structure');
     98                 }
     99
+   100    16x          $user = $tupleKeyData['user'] ?? throw new InvalidArgumentException('Missing user in tuple key data');
    101
+   102    16x          $relation = $tupleKeyData['relation'] ?? throw new InvalidArgumentException('Missing relation in tuple key data');
    103
+   104    16x          $object = $tupleKeyData['object'] ?? throw new InvalidArgumentException('Missing object in tuple key data');
    105
+   106    16x          $tupleKey = new TupleKey(
+   107    16x              user: $user,
+   108    16x              relation: $relation,
+   109    16x              object: $object,
+   110    16x              condition: false === $condition ? null : $condition,
+   111    16x          );
    112
+   113    16x          if (! isset($data['correlation_id']) || ! is_string($data['correlation_id'])) {
+   114     1x              throw new InvalidArgumentException('Missing or invalid correlation_id');
    115                 }
    116
+   117    15x          $correlationId = $data['correlation_id'];
    118
+   119    15x          $contextualTuples = null;
    120
+   121    15x          if (isset($data['contextual_tuples']) && is_array($data['contextual_tuples'])) {
+   122     9x              $tuples = new TupleKeys;
    123
    124                     // Handle both serialized format (with 'tuple_keys' wrapper) and direct array format
+   125     9x              $tuplesArray = $data['contextual_tuples'];
    126
+   127     9x              if (isset($tuplesArray['tuple_keys']) && is_array($tuplesArray['tuple_keys'])) {
+   128     3x                  $tuplesArray = $tuplesArray['tuple_keys'];
    129                     }
    130
    131                     /** @var mixed $tupleArray */
+   132     9x              foreach ($tuplesArray as $tupleArray) {
+   133     9x                  if (! is_array($tupleArray)) {
    134                             continue;
    135                         }
    136
+   137     9x                  $tupleCondition = RelationshipConditionReader::from($tupleArray['condition'] ?? null);
    138
+   139     9x                  if (isset($tupleArray['user'], $tupleArray['relation'], $tupleArray['object'])
+   140     9x                      && is_string($tupleArray['user'])
+   141     9x                      && is_string($tupleArray['relation'])
+   142     9x                      && is_string($tupleArray['object'])
+   143     9x                      && false !== $tupleCondition) {
+   144     9x                      $tuples->add(new TupleKey(
+   145     9x                          user: $tupleArray['user'],
+   146     9x                          relation: $tupleArray['relation'],
+   147     9x                          object: $tupleArray['object'],
+   148     9x                          condition: $tupleCondition,
+   149     9x                      ));
    150                         }
    151                     }
+   152     9x              $contextualTuples = $tuples;
    153                 }
    154
+   155    15x          $context = null;
    156
+   157    15x          if (isset($data['context']) && is_object($data['context'])) {
+   158     3x              $context = $data['context'];
+   159    12x          } elseif (isset($data['context']) && is_array($data['context'])) {
+   160     1x              $context = (object) $data['context'];
    161                 }
    162
+   163    15x          return new self(
+   164    15x              tupleKey: $tupleKey,
+   165    15x              correlationId: $correlationId,
+   166    15x              contextualTuples: $contextualTuples,
+   167    15x              context: $context,
+   168    15x          );
    169             }
    170
    171             /**
    172              * @inheritDoc
    173              *
    174              * @throws ReflectionException If schema reflection fails
    175              */
    176             #[Override]
    177             public static function schema(): SchemaInterface
    178             {
+   179     1x          return self::$schema ??= new Schema(
+   180     1x              className: self::class,
+   181     1x              properties: [
+   182     1x                  new SchemaProperty(name: 'tuple_key', type: 'object', required: true),
+   183     1x                  new SchemaProperty(name: 'correlation_id', type: 'string', required: true),
+   184     1x                  new SchemaProperty(name: 'contextual_tuples', type: 'array', required: false),
+   185     1x                  new SchemaProperty(name: 'context', type: 'object', required: false),
+   186     1x              ],
+   187     1x          );
    188             }
    189
    190             /**
    191              * @inheritDoc
    192              */
    193             #[Override]
    194             public function getContext(): ?object
    195             {
+   196    15x          return $this->context;
    197             }
    198
    199             /**
    200              * @inheritDoc
    201              */
    202             #[Override]
    203             public function getContextualTuples(): ?TupleKeysInterface
    204             {
+   205    20x          return $this->contextualTuples;
    206             }
    207
    208             /**
    209              * @inheritDoc
    210              */
    211             #[Override]
    212             public function getCorrelationId(): string
    213             {
+   214    32x          return $this->correlationId;
    215             }
    216
    217             /**
    218              * @inheritDoc
    219              */
    220             #[Override]
    221             public function getTupleKey(): TupleKeyInterface
    222             {
+   223    28x          return $this->tupleKey;
    224             }
    225
    226             /**
    227              * @inheritDoc
    228              *
    229              * This is the wire shape the API takes for a batch check item: the checked tuple is sent by its user, relation
    230              * and object alone, without its condition. To keep the condition when you store an item and read it back in
    231              * your own code, use `toArray()` and `fromArray()`.
    232              *
    233              * @return array<string, mixed>
    234              */
    235             #[Override]
    236             public function jsonSerialize(): array
    237             {
+   238    41x          return array_filter([
+   239    41x              'tuple_key' => [
+   240    41x                  'user' => $this->tupleKey->getUser(),
+   241    41x                  'relation' => $this->tupleKey->getRelation(),
+   242    41x                  'object' => $this->tupleKey->getObject(),
+   243    41x              ],
+   244    41x              'correlation_id' => $this->correlationId,
+   245    41x              'contextual_tuples' => $this->contextualTuples?->jsonSerialize(),
+   246    41x              'context' => $this->context,
+   247    41x          ], static fn ($value): bool => null !== $value);
    248             }
    249
    250             /**
    251              * Write the item as an array that `fromArray()` reads back as the same item.
    252              *
    253              * This is the in-process round trip, such as for caching an item or queueing a check: `tuple_key` holds the
    254              * checked tuple with its condition, `contextual_tuples` a list of tuple arrays with their conditions, and
    255              * `context` the context object as it is. It is not what the API takes; `jsonSerialize()` writes that shape.
    256              *
    257              * @return array<string, mixed> The item, such as `['tuple_key' => [...], 'correlation_id' => 'check-1']`
    258              */
    259             public function toArray(): array
    260             {
+   261     2x          $data = [
+   262     2x              'tuple_key' => $this->tupleKey->jsonSerialize(),
+   263     2x              'correlation_id' => $this->correlationId,
+   264     2x          ];
    265
+   266     2x          if ($this->contextualTuples instanceof TupleKeysInterface) {
+   267     2x              $data['contextual_tuples'] = array_map(
+   268     2x                  static fn (TupleKeyInterface $tuple): array => $tuple->jsonSerialize(),
+   269     2x                  $this->contextualTuples->toArray(),
+   270     2x              );
    271                 }
    272
+   273     2x          if (null !== $this->context) {
+   274     2x              $data['context'] = $this->context;
    275                 }
    276
+   277     2x          return $data;
    278             }
    279         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

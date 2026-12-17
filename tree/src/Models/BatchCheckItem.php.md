[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `BatchCheckItem.php`

# `src/Models/BatchCheckItem.php`

**100.0%** of lines covered: 89 of 89.

[View on GitHub](https://github.com/evansims/openfga-php/blob/ce7156f901bbe67b6e38e62557bc5abd44cbb4e1/src/Models/BatchCheckItem.php) at `ce7156f`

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
      8         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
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
     41              * @param string              $correlationId    Unique identifier for this check (max 36 chars, alphanumeric + hyphens)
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
+    56   103x          if (1 !== preg_match('/^[\w\d-]{1,36}$/', $this->correlationId)) {
+    57     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::INVALID_CORRELATION_ID, ['correlationId' => $this->correlationId, 'pattern' => '^[\w\d-]{1,36}$', ], ), ]);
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
     80              */
     81             public static function fromArray(array $data): static
     82             {
     83                 // Create TupleKey manually since it doesn't have fromArray
+    84    20x          if (! isset($data['tuple_key']) || ! is_array($data['tuple_key'])) {
+    85     2x              throw new InvalidArgumentException('Missing or invalid tuple_key data');
     86                 }
     87
+    88    18x          $tupleKeyData = $data['tuple_key'];
     89
+    90    18x          $condition = RelationshipConditionReader::from($tupleKeyData['condition'] ?? null);
     91
+    92    18x          if (! is_string($tupleKeyData['user'] ?? null)
+    93    18x              || ! is_string($tupleKeyData['relation'] ?? null)
+    94    18x              || ! is_string($tupleKeyData['object'] ?? null)) {
+    95     2x              throw new InvalidArgumentException('Invalid tuple key data structure');
     96                 }
     97
+    98    16x          $user = $tupleKeyData['user'] ?? throw new InvalidArgumentException('Missing user in tuple key data');
     99
+   100    16x          $relation = $tupleKeyData['relation'] ?? throw new InvalidArgumentException('Missing relation in tuple key data');
    101
+   102    16x          $object = $tupleKeyData['object'] ?? throw new InvalidArgumentException('Missing object in tuple key data');
    103
+   104    16x          $tupleKey = new TupleKey(
+   105    16x              user: $user,
+   106    16x              relation: $relation,
+   107    16x              object: $object,
+   108    16x              condition: false === $condition ? null : $condition,
+   109    16x          );
    110
+   111    16x          if (! isset($data['correlation_id']) || ! is_string($data['correlation_id'])) {
+   112     1x              throw new InvalidArgumentException('Missing or invalid correlation_id');
    113                 }
    114
+   115    15x          $correlationId = $data['correlation_id'];
    116
+   117    15x          $contextualTuples = null;
    118
+   119    15x          if (isset($data['contextual_tuples']) && is_array($data['contextual_tuples'])) {
+   120     9x              $tuples = new TupleKeys;
    121
    122                     // Handle both serialized format (with 'tuple_keys' wrapper) and direct array format
+   123     9x              $tuplesArray = $data['contextual_tuples'];
    124
+   125     9x              if (isset($tuplesArray['tuple_keys']) && is_array($tuplesArray['tuple_keys'])) {
+   126     3x                  $tuplesArray = $tuplesArray['tuple_keys'];
    127                     }
    128
    129                     /** @var mixed $tupleArray */
+   130     9x              foreach ($tuplesArray as $tupleArray) {
+   131     9x                  if (! is_array($tupleArray)) {
    132                             continue;
    133                         }
    134
+   135     9x                  $tupleCondition = RelationshipConditionReader::from($tupleArray['condition'] ?? null);
    136
+   137     9x                  if (isset($tupleArray['user'], $tupleArray['relation'], $tupleArray['object'])
+   138     9x                      && is_string($tupleArray['user'])
+   139     9x                      && is_string($tupleArray['relation'])
+   140     9x                      && is_string($tupleArray['object'])
+   141     9x                      && false !== $tupleCondition) {
+   142     9x                      $tuples->add(new TupleKey(
+   143     9x                          user: $tupleArray['user'],
+   144     9x                          relation: $tupleArray['relation'],
+   145     9x                          object: $tupleArray['object'],
+   146     9x                          condition: $tupleCondition,
+   147     9x                      ));
    148                         }
    149                     }
+   150     9x              $contextualTuples = $tuples;
    151                 }
    152
+   153    15x          $context = null;
    154
+   155    15x          if (isset($data['context']) && is_object($data['context'])) {
+   156     3x              $context = $data['context'];
+   157    12x          } elseif (isset($data['context']) && is_array($data['context'])) {
+   158     1x              $context = (object) $data['context'];
    159                 }
    160
+   161    15x          return new self(
+   162    15x              tupleKey: $tupleKey,
+   163    15x              correlationId: $correlationId,
+   164    15x              contextualTuples: $contextualTuples,
+   165    15x              context: $context,
+   166    15x          );
    167             }
    168
    169             /**
    170              * @inheritDoc
    171              *
    172              * @throws ReflectionException If schema reflection fails
    173              */
    174             #[Override]
    175             public static function schema(): SchemaInterface
    176             {
+   177     1x          return self::$schema ??= new Schema(
+   178     1x              className: self::class,
+   179     1x              properties: [
+   180     1x                  new SchemaProperty(name: 'tuple_key', type: 'object', required: true),
+   181     1x                  new SchemaProperty(name: 'correlation_id', type: 'string', required: true),
+   182     1x                  new SchemaProperty(name: 'contextual_tuples', type: 'array', required: false),
+   183     1x                  new SchemaProperty(name: 'context', type: 'object', required: false),
+   184     1x              ],
+   185     1x          );
    186             }
    187
    188             /**
    189              * @inheritDoc
    190              */
    191             #[Override]
    192             public function getContext(): ?object
    193             {
+   194    15x          return $this->context;
    195             }
    196
    197             /**
    198              * @inheritDoc
    199              */
    200             #[Override]
    201             public function getContextualTuples(): ?TupleKeysInterface
    202             {
+   203    20x          return $this->contextualTuples;
    204             }
    205
    206             /**
    207              * @inheritDoc
    208              */
    209             #[Override]
    210             public function getCorrelationId(): string
    211             {
+   212    31x          return $this->correlationId;
    213             }
    214
    215             /**
    216              * @inheritDoc
    217              */
    218             #[Override]
    219             public function getTupleKey(): TupleKeyInterface
    220             {
+   221    28x          return $this->tupleKey;
    222             }
    223
    224             /**
    225              * @inheritDoc
    226              *
    227              * This is the wire shape the API takes for a batch check item: the checked tuple is sent by its user, relation
    228              * and object alone, without its condition. To keep the condition when you store an item and read it back in
    229              * your own code, use `toArray()` and `fromArray()`.
    230              *
    231              * @return array<string, mixed>
    232              */
    233             #[Override]
    234             public function jsonSerialize(): array
    235             {
+   236    39x          return array_filter([
+   237    39x              'tuple_key' => [
+   238    39x                  'user' => $this->tupleKey->getUser(),
+   239    39x                  'relation' => $this->tupleKey->getRelation(),
+   240    39x                  'object' => $this->tupleKey->getObject(),
+   241    39x              ],
+   242    39x              'correlation_id' => $this->correlationId,
+   243    39x              'contextual_tuples' => $this->contextualTuples?->jsonSerialize(),
+   244    39x              'context' => $this->context,
+   245    39x          ], static fn ($value): bool => null !== $value);
    246             }
    247
    248             /**
    249              * Write the item as an array that `fromArray()` reads back as the same item.
    250              *
    251              * This is the in-process round trip, such as for caching an item or queueing a check: `tuple_key` holds the
    252              * checked tuple with its condition, `contextual_tuples` a list of tuple arrays with their conditions, and
    253              * `context` the context object as it is. It is not what the API takes; `jsonSerialize()` writes that shape.
    254              *
    255              * @return array<string, mixed> The item, such as `['tuple_key' => [...], 'correlation_id' => 'check-1']`
    256              */
    257             public function toArray(): array
    258             {
+   259     2x          $data = [
+   260     2x              'tuple_key' => $this->tupleKey->jsonSerialize(),
+   261     2x              'correlation_id' => $this->correlationId,
+   262     2x          ];
    263
+   264     2x          if ($this->contextualTuples instanceof TupleKeysInterface) {
+   265     2x              $data['contextual_tuples'] = array_map(
+   266     2x                  static fn (TupleKeyInterface $tuple): array => $tuple->jsonSerialize(),
+   267     2x                  $this->contextualTuples->toArray(),
+   268     2x              );
    269                 }
    270
+   271     2x          if (null !== $this->context) {
+   272     2x              $data['context'] = $this->context;
    273                 }
    274
+   275     2x          return $data;
    276             }
    277         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

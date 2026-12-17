[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `Assertion.php`

# `src/Models/Assertion.php`

**100.0%** of lines covered: 74 of 74.

[View on GitHub](https://github.com/evansims/openfga-php/blob/3e3e6b4db0466c6a253835d5cd7c16b6f6e3e693/src/Models/Assertion.php) at `3e3e6b4`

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
     15         use stdClass;
     16
     17         use function is_array;
     18         use function is_string;
     19
     20         /**
     21          * Tests whether your authorization model behaves correctly for specific scenarios.
     22          *
     23          * Assertions are test cases that verify your authorization rules work as expected.
     24          * Each assertion checks if a specific authorization question (like "can user:anne read document:budget")
     25          * returns the expected result (true for granted, false for denied).
     26          *
     27          * Use assertions to validate your authorization model during development and
     28          * catch permission logic errors before they reach production. They're especially
     29          * valuable when making changes to complex authorization rules.
     30          */
     31         final class Assertion implements AssertionInterface
     32         {
     33             public const string OPENAPI_MODEL = 'Assertion';
     34
     35             private static ?SchemaInterface $schema = null;
     36
     37             /**
     38              * Create a new assertion to test authorization model correctness.
     39              *
     40              * @param AssertionTupleKeyInterface   $tupleKey         The tuple key defining what authorization question to test
     41              *                                                       (user, relation, object)
     42              * @param bool                         $expectation      Whether the authorization check should return true
     43              *                                                       (granted) or false (denied)
     44              * @param TupleKeysInterface|null      $contextualTuples Optional temporary tuples that exist only for this
     45              *                                                       assertion evaluation
     46              * @param array<array-key, mixed>|null $context          Optional context data for evaluating ABAC conditions,
     47              *                                                       for example `['region' => 'us']`. It is always sent as
     48              *                                                       a JSON object; an empty object nested inside a context
     49              *                                                       value still reads back as `[]`
     50              */
     51             public function __construct(
     52                 private readonly AssertionTupleKeyInterface $tupleKey,
     53                 private readonly bool $expectation,
     54                 private readonly ?TupleKeysInterface $contextualTuples = null,
     55                 private readonly ?array $context = null,
     56             ) {
+    57   118x      }
     58
     59             /**
     60              * Create an Assertion from array data.
     61              *
     62              * The context may be an array, the `stdClass` that `jsonSerialize()` writes for an empty or list context,
     63              * or a JSON string that decodes to an array. A string that does not is kept under a `raw` key, and any
     64              * other value under a `value` key.
     65              *
     66              * A contextual tuple is a tuple key object or an array with string `user`, `relation` and `object` keys
     67              * and an optional `condition`: a condition object, or the array `jsonSerialize()` writes for one, such as
     68              * `['name' => 'in_region', 'context' => ['allowed' => ['us']]]`. A contextual tuple whose user, relation,
     69              * object or condition cannot be read, such as a condition without a name, is skipped.
     70              *
     71              * @param array{
     72              *     tuple_key: array{user?: string, relation?: string, object?: string}|AssertionTupleKeyInterface,
     73              *     expectation: bool,
     74              *     contextual_tuples?: array<array<string, mixed>|TupleKeyInterface>|null,
     75              *     context?: mixed
     76              * } $data
     77              *
     78              * @throws ClientThrowable          If the tuple_key is not a valid AssertionTupleKeyInterface
     79              * @throws InvalidArgumentException If message translation parameters are invalid
     80              * @throws ReflectionException      If exception location capture fails
     81              *
     82              * @return self The assertion the data describes
     83              */
     84             public static function fromArray(array $data): self
     85             {
+    86    26x          $contextualTuples = null;
     87
+    88    26x          if (isset($data['contextual_tuples'])) {
+    89    11x              $tupleKeys = new TupleKeys;
     90
     91                     // Handle wrapped format (with tuple_keys key) or direct array
+    92    11x              $tuplesArray = $data['contextual_tuples'];
     93
+    94    11x              if (isset($tuplesArray['tuple_keys']) && is_array($tuplesArray['tuple_keys'])) {
+    95     1x                  $tuplesArray = $tuplesArray['tuple_keys'];
     96                     }
     97
     98                     /** @var mixed $tupleArray */
+    99    11x              foreach ($tuplesArray as $tupleArray) {
    100                         // Handle both cases: already-transformed TupleKey objects or raw arrays
+   101    10x                  if ($tupleArray instanceof TupleKeyInterface) {
+   102     2x                      $tupleKeys[] = $tupleArray;
+   103     9x                  } elseif (is_array($tupleArray) && isset($tupleArray['user'], $tupleArray['relation'], $tupleArray['object'])) {
+   104     9x                      $condition = RelationshipConditionReader::from($tupleArray['condition'] ?? null);
    105
    106                             /** @var mixed $user */
+   107     9x                      $user = $tupleArray['user'];
    108
    109                             /** @var mixed $relation */
+   110     9x                      $relation = $tupleArray['relation'];
    111
    112                             /** @var mixed $object */
+   113     9x                      $object = $tupleArray['object'];
    114
+   115     9x                      if (false !== $condition && is_string($user) && is_string($relation) && is_string($object)) {
+   116     9x                          $tupleKeys[] = new TupleKey(
+   117     9x                              user: $user,
+   118     9x                              relation: $relation,
+   119     9x                              object: $object,
+   120     9x                              condition: $condition,
+   121     9x                          );
    122                             }
    123                         }
    124                     }
+   125    11x              $contextualTuples = $tupleKeys;
    126                 }
    127
    128                 // Handle tuple_key - it might be an array that needs to be converted
+   129    26x          $tupleKey = $data['tuple_key'];
    130
+   131    26x          if (is_array($tupleKey) && isset($tupleKey['user'], $tupleKey['relation'], $tupleKey['object'])) {
+   132    17x              $tupleKey = new AssertionTupleKey(
+   133    17x                  user: $tupleKey['user'],
+   134    17x                  relation: $tupleKey['relation'],
+   135    17x                  object: $tupleKey['object'],
+   136    17x              );
    137                 }
    138
+   139    26x          if (! $tupleKey instanceof AssertionTupleKeyInterface) {
    140                     throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::MODEL_INVALID_TUPLE_KEY)]);
    141                 }
    142
    143                 // Handle context - ensure it's an array or null
    144                 /** @var mixed $contextData */
+   145    26x          $contextData = $data['context'] ?? null;
+   146    26x          $context = null;
    147
+   148    26x          if (null !== $contextData) {
+   149     9x              if (is_string($contextData)) {
    150                         // If context is a string, try to decode it as JSON
    151                         /** @var mixed $decodedContext */
    152                         $decodedContext = json_decode($contextData, true);
    153                         $context = is_array($decodedContext) ? self::normalizeArrayKeys($decodedContext) : ['raw' => $contextData];
+   154     9x              } elseif (is_array($contextData)) {
    155                         // Ensure array keys are strings
+   156     7x                  $context = self::normalizeArrayKeys($contextData);
+   157     2x              } elseif ($contextData instanceof stdClass) {
+   158     2x                  $context = self::normalizeArrayKeys((array) $contextData);
    159                     } else {
    160                         // If context is neither string, array, nor null, convert to array
    161                         $context = ['value' => $contextData];
    162                     }
    163                 }
    164
+   165    26x          return new self(
+   166    26x              tupleKey: $tupleKey,
+   167    26x              expectation: $data['expectation'],
+   168    26x              contextualTuples: $contextualTuples,
+   169    26x              context: $context,
+   170    26x          );
    171             }
    172
    173             /**
    174              * @inheritDoc
    175              */
    176             #[Override]
    177             public static function schema(): SchemaInterface
    178             {
+   179    17x          return self::$schema ??= new Schema(
+   180    17x              className: self::class,
+   181    17x              properties: [
+   182    17x                  new SchemaProperty(name: 'tuple_key', type: 'object', className: AssertionTupleKey::class, required: true),
+   183    17x                  new SchemaProperty(name: 'expectation', type: 'boolean', required: true),
+   184    17x                  new SchemaProperty(name: 'contextual_tuples', type: 'array', items: ['type' => 'object', 'className' => TupleKey::class], required: false),
+   185    17x                  new SchemaProperty(name: 'context', type: 'object', format: 'map', required: false),
+   186    17x              ],
+   187    17x          );
    188             }
    189
    190             /**
    191              * @inheritDoc
    192              */
    193             #[Override]
    194             public function getContext(): ?array
    195             {
+   196    31x          return $this->context;
    197             }
    198
    199             /**
    200              * @inheritDoc
    201              */
    202             #[Override]
    203             public function getContextualTuples(): ?TupleKeysInterface
    204             {
+   205    34x          return $this->contextualTuples;
    206             }
    207
    208             /**
    209              * @inheritDoc
    210              */
    211             #[Override]
    212             public function getExpectation(): bool
    213             {
+   214    27x          return $this->expectation;
    215             }
    216
    217             /**
    218              * @inheritDoc
    219              */
    220             #[Override]
    221             public function getTupleKey(): AssertionTupleKeyInterface
    222             {
+   223    41x          return $this->tupleKey;
    224             }
    225
    226             /**
    227              * @inheritDoc
    228              */
    229             #[Override]
    230             public function jsonSerialize(): array
    231             {
+   232    21x          $data = [
+   233    21x              'tuple_key' => $this->tupleKey->jsonSerialize(),
+   234    21x              'expectation' => $this->expectation,
+   235    21x          ];
    236
+   237    21x          if ($this->contextualTuples instanceof TupleKeysInterface) {
+   238     6x              $serialized = $this->contextualTuples->jsonSerialize();
    239
+   240     6x              if (isset($serialized['tuple_keys']) && is_array($serialized['tuple_keys'])) {
+   241     6x                  $data['contextual_tuples'] = $serialized['tuple_keys'];
    242                     }
    243                 }
    244
+   245    21x          if (null !== $this->context) {
+   246     7x              $data['context'] = JsonObject::from($this->context);
    247                 }
    248
+   249    21x          return $data;
    250             }
    251
    252             /**
    253              * Safely assign a mixed value to an array to satisfy Psalm.
    254              *
    255              * @param array<string, mixed> $array The target array
    256              * @param string               $key   The array key
    257              * @param mixed                $value The value to assign
    258              *
    259              * @psalm-suppress MixedAssignment
    260              */
    261             private static function assignMixed(array &$array, string $key, mixed $value): void
    262             {
+   263     7x          $array[$key] = $value;
    264             }
    265
    266             /**
    267              * Normalize array keys to strings while preserving values.
    268              *
    269              * @param  array<array-key, mixed> $input
    270              * @return array<array-key, mixed>
    271              */
    272             private static function normalizeArrayKeys(array $input): array
    273             {
+   274     9x          $result = [];
    275
    276                 /** @var mixed $value */
+   277     9x          foreach ($input as $key => $value) {
    278                     // Convert array key to string and preserve mixed value from JSON API data
+   279     7x              self::assignMixed($result, (string) $key, $value);
    280                 }
    281
+   282     9x          return $result;
    283             }
    284         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

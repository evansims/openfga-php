[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `TupleFilterService.php`

# `src/Services/TupleFilterService.php`

**100.0%** of lines covered: 67 of 67.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/Services/TupleFilterService.php) at `15127cd`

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
      5         namespace OpenFGA\Services;
      6
      7         use InvalidArgumentException;
      8         use JsonException;
      9         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
     10         use OpenFGA\Messages;
     11         use OpenFGA\Models\Collections\{TupleKeys, TupleKeysInterface};
     12         use OpenFGA\Models\{RelationshipConditionInterface, TupleKeyInterface};
     13         use OpenFGA\Translation\Translator;
     14         use Override;
     15         use ReflectionException;
     16
     17         use function is_array;
     18
     19         /**
     20          * Default implementation of TupleFilterServiceInterface.
     21          *
     22          * Deduplicates writes on the whole tuple key, condition included, and deletes on user, relation and
     23          * object, the fields a delete sends. A write is cancelled only by a delete with the same whole key,
     24          * even when that delete is a duplicate that is not sent. A write whose tuple is deleted only with
     25          * other conditions, or without one, and a second write of one tuple with another condition, or
     26          * without one, are refused before anything is sent.
     27          * Each pass uses hash-based lookups, so filtering is O(n).
     28          */
     29         final class TupleFilterService implements TupleFilterServiceInterface
     30         {
     31             /**
     32              * @inheritDoc
     33              *
     34              * @throws ClientThrowable          If a write and a delete, or two writes, of one tuple have different conditions
     35              * @throws InvalidArgumentException If message translation parameters are invalid
     36              * @throws ReflectionException      If exception location capture fails
     37              */
     38             #[Override]
     39             public function filterDuplicates(?TupleKeysInterface $writes, ?TupleKeysInterface $deletes): array
     40             {
+    41   146x          $uniqueDeletes = [];
+    42   146x          $deletedTuples = [];
+    43   146x          $deleteKeys = [];
     44
+    45   146x          if ($deletes instanceof TupleKeysInterface) {
+    46    39x              foreach ($deletes as $delete) {
+    47    38x                  $deleteKeys[$this->getTupleKey($delete)] = true;
+    48    38x                  $tuple = $this->getTupleIdentity($delete);
     49
+    50    38x                  if (! isset($deletedTuples[$tuple])) {
+    51    38x                      $deletedTuples[$tuple] = true;
+    52    38x                      $uniqueDeletes[] = $delete;
     53                         }
     54                     }
     55                 }
     56
+    57   146x          $uniqueWrites = [];
+    58   146x          $writtenTuples = [];
     59
+    60   146x          if ($writes instanceof TupleKeysInterface) {
+    61   136x              foreach ($writes as $write) {
+    62   135x                  $key = $this->getTupleKey($write);
+    63   135x                  $tuple = $this->getTupleIdentity($write);
     64
+    65   135x                  if (! isset($deleteKeys[$key]) && isset($deletedTuples[$tuple])) {
+    66    11x                      $this->refuse(Messages::TUPLE_WRITE_DELETE_CONFLICT, $write);
     67                         }
     68
+    69   126x                  if (isset($writtenTuples[$tuple])) {
+    70    37x                      if ($writtenTuples[$tuple] !== $key) {
+    71    13x                          $this->refuse(Messages::TUPLE_WRITTEN_TWICE, $write);
     72                             }
     73
+    74    24x                      continue;
     75                         }
     76
+    77   126x                  $writtenTuples[$tuple] = $key;
     78
+    79   126x                  if (! isset($deleteKeys[$key])) {
+    80   117x                      $uniqueWrites[] = $write;
     81                         }
     82                     }
     83                 }
     84
+    85   122x          return [
+    86   122x              [] !== $uniqueWrites ? new TupleKeys($uniqueWrites) : null,
+    87   122x              [] !== $uniqueDeletes ? new TupleKeys($uniqueDeletes) : null,
+    88   122x          ];
     89             }
     90
     91             /**
     92              * Encode the fields that identify a tuple as one string.
     93              *
     94              * @param  array<string, mixed> $keyData The fields to encode, for example ['u' => 'user:anne']
     95              * @return string               The JSON encoding, or a PHP serialization when JSON encoding fails,
     96              *                              such as for invalid UTF-8 or NaN in a context
     97              */
     98             private function encode(array $keyData): string
     99             {
    100                 try {
+   101   144x              return json_encode($keyData, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
+   102     3x          } catch (JsonException) {
+   103     3x              return serialize($keyData);
    104                 }
    105             }
    106
    107             /**
    108              * Generate the key a delete is deduplicated on: the tuple's user, relation and object.
    109              *
    110              * OpenFGA identifies a stored tuple by these three fields and a delete sends no condition, so
    111              * two deletes of one tuple given with different conditions, or one with and one without, are
    112              * the same delete.
    113              *
    114              * @param  TupleKeyInterface $tuple The tuple to identify, for example user:anne reader document:budget
    115              * @return string            A key that is equal for two tuples with the same user, relation and object
    116              */
    117             private function getTupleIdentity(TupleKeyInterface $tuple): string
    118             {
+   119   144x          return $this->encode([
+   120   144x              'u' => $tuple->getUser(),
+   121   144x              'r' => $tuple->getRelation(),
+   122   144x              'o' => $tuple->getObject(),
+   123   144x          ]);
    124             }
    125
    126             /**
    127              * Generate the whole key of a tuple: user, relation, object and condition.
    128              *
    129              * Writes are deduplicated on this key, and a write is cancelled by a delete with the same key.
    130              * The condition contributes its name and, when it is not empty, its context with every level
    131              * of keys sorted, so two contexts that differ only in key order give the same key.
    132              *
    133              * @param  TupleKeyInterface $tuple The tuple to generate a key for
    134              * @return string            A unique key for the tuple
    135              */
    136             private function getTupleKey(TupleKeyInterface $tuple): string
    137             {
+   138   144x          $keyData = [
+   139   144x              'u' => $tuple->getUser(),
+   140   144x              'r' => $tuple->getRelation(),
+   141   144x              'o' => $tuple->getObject(),
+   142   144x          ];
    143
+   144   144x          $condition = $tuple->getCondition();
    145
+   146   144x          if ($condition instanceof RelationshipConditionInterface) {
+   147    51x              $keyData['cond_name'] = $condition->getName();
+   148    51x              $context = $condition->getContext();
    149
+   150    51x              if (null !== $context && [] !== $context) {
+   151    28x                  $keyData['cond_ctx'] = $this->normalizeContext($context);
    152                     }
    153                 }
    154
+   155   144x          return $this->encode($keyData);
    156             }
    157
    158             /**
    159              * Normalize context data by fully serializing and recursively sorting.
    160              *
    161              * This method ensures that contexts containing JsonSerializable objects
    162              * or other complex structures are normalized to a consistent representation
    163              * regardless of internal object ordering or structure.
    164              *
    165              * @param  array<mixed, mixed> $context The context array to normalize
    166              * @return array<mixed, mixed> The normalized and sorted context
    167              *
    168              * @psalm-suppress MixedAssignment
    169              */
    170             private function normalizeContext(array $context): array
    171             {
    172                 // First, fully serialize the context to expand any JsonSerializable objects
    173                 // and ensure all nested structures are converted to primitive arrays
    174                 try {
+   175    28x              $serialized = json_encode($context, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
+   176    27x              $fullyExpanded = json_decode($serialized, true, 512, JSON_THROW_ON_ERROR);
    177
    178                     // Ensure json_decode returned an array
+   179    27x              if (! is_array($fullyExpanded)) {
+   180    27x                  $fullyExpanded = $context;
    181                     }
+   182     1x          } catch (JsonException) {
    183                     // If JSON encoding/decoding fails, fall back to the original context
+   184     1x              $fullyExpanded = $context;
    185                 }
    186
    187                 // Then apply recursive sorting to the fully expanded structure
+   188    28x          return $this->recursiveSort($fullyExpanded);
    189             }
    190
    191             /**
    192              * Recursively sort arrays by keys to ensure consistent ordering.
    193              *
    194              * This method ensures that nested arrays at any depth are sorted
    195              * by their keys, creating a stable representation for hashing
    196              * regardless of the original key order.
    197              *
    198              * @param  array<mixed, mixed> $array The array to sort recursively
    199              * @return array<mixed, mixed> The sorted array
    200              *
    201              * @psalm-suppress MixedAssignment
    202              */
    203             private function recursiveSort(array $array): array
    204             {
+   205    28x          foreach ($array as $key => $value) {
+   206    28x              if (is_array($value)) {
+   207    14x                  $array[$key] = $this->recursiveSort($value);
    208                     }
    209                 }
    210
+   211    28x          ksort($array);
    212
+   213    28x          return $array;
    214             }
    215
    216             /**
    217              * Refuse the request before anything is sent, naming the tuple that makes it ambiguous.
    218              *
    219              * @param Messages          $message The reason, such as Messages::TUPLE_WRITTEN_TWICE
    220              * @param TupleKeyInterface $tuple   The tuple, such as user:anne viewer document:1
    221              *
    222              * @throws ClientThrowable          Always, a validation error with the translated message
    223              * @throws InvalidArgumentException If message translation parameters are invalid
    224              * @throws ReflectionException      If exception location capture fails
    225              */
    226             private function refuse(Messages $message, TupleKeyInterface $tuple): never
    227             {
+   228    24x          $text = Translator::trans($message, [
+   229    24x              'user' => $tuple->getUser(),
+   230    24x              'relation' => $tuple->getRelation(),
+   231    24x              'object' => $tuple->getObject(),
+   232    24x          ]);
    233
+   234    24x          throw ClientError::Validation->exception(context: ['message' => $text]);
    235             }
    236         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

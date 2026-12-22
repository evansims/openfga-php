[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Schemas](README.md) / `ValidationService.php`

# `src/Schemas/ValidationService.php`

**100.0%** of lines covered: 93 of 93.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Schemas/ValidationService.php) at `693d5ea`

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
      5         namespace OpenFGA\Schemas;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Exceptions\SerializationError;
      9         use OpenFGA\Network\ErrorText;
     10         use Override;
     11         use ReflectionException;
     12
     13         use function array_key_exists;
     14         use function in_array;
     15         use function is_array;
     16         use function is_bool;
     17         use function is_float;
     18         use function is_int;
     19         use function is_object;
     20         use function is_string;
     21         use function sprintf;
     22
     23         /**
     24          * Service for validating data against schemas.
     25          *
     26          * This service encapsulates validation logic, separating it from object construction
     27          * concerns in SchemaValidator. It provides validation for both complete data structures
     28          * and individual properties, with detailed error reporting.
     29          */
     30         final class ValidationService implements ValidationServiceInterface
     31         {
     32             /**
     33              * @var array<string, SchemaInterface>
     34              */
     35             private array $schemas = [];
     36
     37             /**
     38              * @inheritDoc
     39              */
     40             #[Override]
     41             public function hasSchema(string $className): bool
     42             {
+    43     4x          return isset($this->schemas[$className]);
     44             }
     45
     46             /**
     47              * @inheritDoc
     48              */
     49             #[Override]
     50             public function registerSchema(SchemaInterface $schema): self
     51             {
+    52  1234x          $this->schemas[$schema->getClassName()] = $schema;
     53
+    54  1234x          return $this;
     55             }
     56
     57             /**
     58              * @inheritDoc
     59              *
     60              * @throws InvalidArgumentException If message translation parameters are invalid
     61              * @throws ReflectionException      If exception location capture fails
     62              *
     63              * @return array<string, mixed>
     64              */
     65             #[Override]
     66             public function validate(mixed $data, string $className): array
     67             {
+    68    16x          if (! is_array($data)) {
+    69     2x              throw SerializationError::InvalidItemType->exception(context: self::mismatch($className, 'array', $data));
     70                 }
     71
+    72    14x          if (! isset($this->schemas[$className])) {
+    73     1x              throw SerializationError::UndefinedItemType->exception(context: ['className' => $className]);
     74                 }
     75
+    76    13x          $schema = $this->schemas[$className];
     77
     78                 /** @var array<string, mixed> $validatedData Schema validation produces mixed types by design */
+    79    13x          $validatedData = [];
     80
     81                 // Validate each property against the schema
+    82    13x          foreach ($schema->getProperties() as $schemaProperty) {
+    83    13x              $name = $schemaProperty->getName();
+    84    13x              $required = $schemaProperty->isRequired();
     85
     86                     // Check if required property exists
+    87    13x              if (! array_key_exists($name, $data)) {
+    88     8x                  if ($required) {
+    89     2x                      $context = self::mismatch(sprintf('%s.%s', $className, $name), $schemaProperty->getType(), null);
     90
+    91     2x                      throw SerializationError::InvalidItemType->exception(context: $context);
     92                         }
     93
     94                         // Use default value for optional properties
     95                         /** @var mixed $default */
+    96     6x                  $default = $schemaProperty->getDefault();
     97                         // Schema validation produces mixed types by design
+    98     6x                  $validatedData = array_merge($validatedData, [$name => $default]);
     99
+   100     6x                  continue;
    101                     }
    102
    103                     /** @var mixed $validatedValue */
+   104    11x              $validatedValue = $this->validateProperty(
+   105    11x                  $data[$name],
+   106    11x                  $schemaProperty,
+   107    11x                  sprintf('%s.%s', $className, $name),
+   108    11x              );
+   109    10x              $validatedData = array_merge($validatedData, [$name => $validatedValue]);
    110                 }
    111
+   112     5x          return $validatedData;
    113             }
    114
    115             /**
    116              * @inheritDoc
    117              *
    118              * @throws InvalidArgumentException If message translation parameters are invalid
    119              * @throws ReflectionException      If exception location capture fails
    120              */
    121             #[Override]
    122             public function validateProperty(mixed $value, SchemaPropertyInterface $property, string $path): mixed
    123             {
+   124    23x          $type = $property->getType();
+   125    23x          $format = $property->getFormat();
+   126    23x          $enum = $property->getEnum();
    127
    128                 // Type validation
+   129    23x          if (! $this->validateType($value, $type, $format, $enum)) {
+   130     6x              throw SerializationError::InvalidItemType->exception(context: self::mismatch($path, $type, $value));
    131                 }
    132
    133                 // Handle nested objects
+   134    18x          if ('object' === $type && null !== $property->getClassName()) {
+   135     3x              if (! is_array($value)) {
+   136     1x                  $context = self::mismatch($path, 'array (for object)', $value);
    137
+   138     1x                  throw SerializationError::InvalidItemType->exception(context: $context);
    139                     }
    140
+   141     2x              return $this->validate($value, $property->getClassName());
    142                 }
    143
    144                 // Handle arrays
+   145    18x          if ('array' === $type && null !== $property->getItems()) {
+   146     6x              if (! is_array($value)) {
    147                         throw SerializationError::InvalidItemType->exception(context: self::mismatch($path, 'array', $value));
    148                     }
    149
    150                     /** @var array<int, mixed> $validatedArray Array validation produces mixed types by design */
+   151     6x              $validatedArray = [];
+   152     6x              $items = $property->getItems();
+   153     6x              $itemType = $items['type'];
+   154     6x              $itemClassName = $items['className'] ?? null;
    155
    156                     /** @var array<array-key, mixed> $value */
    157                     /** @var mixed $item */
+   158     6x              foreach ($value as $index => $item) {
+   159     6x                  $itemPath = sprintf('%s[%s]', $path, $index);
    160
+   161     6x                  if ('object' === $itemType && null !== $itemClassName) {
+   162     3x                      if (! is_array($item)) {
+   163     2x                          $context = self::mismatch($itemPath, 'array (for object)', $item);
    164
+   165     2x                          throw SerializationError::InvalidItemType->exception(context: $context);
    166                             }
+   167     3x                      $validatedItem = $this->validate($item, $itemClassName);
+   168     3x                      $validatedArray[] = $validatedItem;
    169                         } else {
+   170     3x                      if (! $this->validateType($item, $itemType)) {
+   171     3x                          $context = self::mismatch($itemPath, $itemType, $item);
    172
+   173     3x                          throw SerializationError::InvalidItemType->exception(context: $context);
    174                             }
    175
    176                             // Array validation produces mixed types by design
    177                             /** @var list<mixed> $validatedArray */
+   178     2x                      $validatedArray = [...$validatedArray, $item];
    179                         }
    180                     }
    181
+   182     1x              return $validatedArray;
    183                 }
    184
+   185    18x          return $value;
    186             }
    187
    188             /**
    189              * Build the context of an InvalidItemType exception for a value at a path, with every key its message uses.
    190              *
    191              * A path has the form `ClassName.property`, as validate() builds it, such as `Condition.parameters` or
    192              * `TypeDefinition.relations[2]`: the message names the property after the first "." and the class before
    193              * it. A path without a "." names both. The path can hold a key the server chose, so its control characters
    194              * are escaped and it is cut to 8 KiB.
    195              *
    196              * @param  string                $path     The path of the value, such as 'Condition.parameters'
    197              * @param  string                $expected The type the value should have, such as 'string'
    198              * @param  mixed                 $value    The value read, whose type the message names
    199              * @return array<string, string> The context for SerializationError::InvalidItemType
    200              */
    201             private static function mismatch(string $path, string $expected, mixed $value): array
    202             {
+   203    16x          $path = ErrorText::cut($path);
+   204    16x          $separator = strpos($path, '.');
    205
+   206    16x          return [
+   207    16x              'property' => false === $separator ? $path : substr($path, $separator + 1),
+   208    16x              'className' => false === $separator ? $path : substr($path, 0, $separator),
+   209    16x              'path' => $path,
+   210    16x              'expected' => $expected,
+   211    16x              'actual_type' => get_debug_type($value),
+   212    16x          ];
    213             }
    214
    215             /**
    216              * Validate a value against a type specification.
    217              *
    218              * @param  mixed              $value  The value to validate
    219              * @param  string             $type   The expected type
    220              * @param  string|null        $format Optional format: 'map' for an object whose keys may all be integers
    221              *                                    (such as `{"1": "a"}`), the same rule as SchemaValidator
    222              * @param  array<string>|null $enum   Optional enumeration values
    223              * @return bool               True if the value matches the type specification
    224              */
    225             private function validateType(mixed $value, string $type, ?string $format = null, ?array $enum = null): bool
    226             {
    227                 switch ($type) {
+   228    23x              case 'string':
+   229    14x                  if (! is_string($value)) {
+   230     5x                      return false;
    231                         }
    232
+   233    12x                  if (null !== $enum) {
+   234     2x                      return in_array($value, $enum, true);
    235                         }
    236
+   237    10x                  return true;
    238
+   239    17x              case 'integer':
+   240     6x                  return is_int($value);
    241
+   242    15x              case 'number':
+   243     1x                  return is_float($value) || is_int($value);
    244
+   245    14x              case 'boolean':
+   246     1x                  return is_bool($value);
    247
+   248    13x              case 'array':
+   249     6x                  return is_array($value);
    250
+   251     7x              case 'object':
    252                         // Accept objects or associative arrays
+   253     6x                  if (is_object($value)) {
+   254     2x                      return true;
    255                         }
    256
+   257     5x                  if (is_array($value)) {
+   258     5x                      if ('map' === $format) {
+   259     1x                          return true;
    260                             }
    261
    262                             // Empty array is valid for empty object
+   263     4x                      if ([] === $value) {
+   264     1x                          return true;
    265                             }
    266
    267                             // Check if it's an associative array
+   268     4x                      foreach (array_keys($value) as $k) {
+   269     4x                          if (! is_int($k)) {
+   270     3x                              return true;
    271                                 }
    272                             }
    273
+   274     1x                      return false;
    275                         }
    276
    277                         return false;
    278
+   279     1x              case 'null':
+   280     1x                  return null === $value;
    281
    282                     case 'mixed':
    283                         return true;
    284
    285                     default:
    286                         return false;
    287                 }
    288             }
    289         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

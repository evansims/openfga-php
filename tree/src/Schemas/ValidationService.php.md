[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Schemas](README.md) / `ValidationService.php`

# `src/Schemas/ValidationService.php`

**100.0%** of lines covered: 93 of 93.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/Schemas/ValidationService.php) at `15127cd`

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
      8         use OpenFGA\Exceptions\{ErrorText, SerializationError};
      9         use Override;
     10         use ReflectionException;
     11
     12         use function array_key_exists;
     13         use function in_array;
     14         use function is_array;
     15         use function is_bool;
     16         use function is_float;
     17         use function is_int;
     18         use function is_object;
     19         use function is_string;
     20         use function sprintf;
     21
     22         /**
     23          * Service for validating data against schemas.
     24          *
     25          * This service encapsulates validation logic, separating it from object construction
     26          * concerns in SchemaValidator. It provides validation for both complete data structures
     27          * and individual properties, with detailed error reporting.
     28          */
     29         final class ValidationService implements ValidationServiceInterface
     30         {
     31             /**
     32              * @var array<string, SchemaInterface>
     33              */
     34             private array $schemas = [];
     35
     36             /**
     37              * @inheritDoc
     38              */
     39             #[Override]
     40             public function hasSchema(string $className): bool
     41             {
+    42     4x          return isset($this->schemas[$className]);
     43             }
     44
     45             /**
     46              * @inheritDoc
     47              */
     48             #[Override]
     49             public function registerSchema(SchemaInterface $schema): self
     50             {
+    51  1244x          $this->schemas[$schema->getClassName()] = $schema;
     52
+    53  1244x          return $this;
     54             }
     55
     56             /**
     57              * @inheritDoc
     58              *
     59              * @throws InvalidArgumentException If message translation parameters are invalid
     60              * @throws ReflectionException      If exception location capture fails
     61              *
     62              * @return array<string, mixed>
     63              */
     64             #[Override]
     65             public function validate(mixed $data, string $className): array
     66             {
+    67    16x          if (! is_array($data)) {
+    68     2x              throw SerializationError::InvalidItemType->exception(context: self::mismatch($className, 'array', $data));
     69                 }
     70
+    71    14x          if (! isset($this->schemas[$className])) {
+    72     1x              throw SerializationError::UndefinedItemType->exception(context: ['className' => $className]);
     73                 }
     74
+    75    13x          $schema = $this->schemas[$className];
     76
     77                 /** @var array<string, mixed> $validatedData Schema validation produces mixed types by design */
+    78    13x          $validatedData = [];
     79
     80                 // Validate each property against the schema
+    81    13x          foreach ($schema->getProperties() as $schemaProperty) {
+    82    13x              $name = $schemaProperty->getName();
+    83    13x              $required = $schemaProperty->isRequired();
     84
     85                     // Check if required property exists
+    86    13x              if (! array_key_exists($name, $data)) {
+    87     8x                  if ($required) {
+    88     2x                      $context = self::mismatch(sprintf('%s.%s', $className, $name), $schemaProperty->getType(), null);
     89
+    90     2x                      throw SerializationError::InvalidItemType->exception(context: $context);
     91                         }
     92
     93                         // Use default value for optional properties
     94                         /** @var mixed $default */
+    95     6x                  $default = $schemaProperty->getDefault();
     96                         // Schema validation produces mixed types by design
+    97     6x                  $validatedData = array_merge($validatedData, [$name => $default]);
     98
+    99     6x                  continue;
    100                     }
    101
    102                     /** @var mixed $validatedValue */
+   103    11x              $validatedValue = $this->validateProperty(
+   104    11x                  $data[$name],
+   105    11x                  $schemaProperty,
+   106    11x                  sprintf('%s.%s', $className, $name),
+   107    11x              );
+   108    10x              $validatedData = array_merge($validatedData, [$name => $validatedValue]);
    109                 }
    110
+   111     5x          return $validatedData;
    112             }
    113
    114             /**
    115              * @inheritDoc
    116              *
    117              * @throws InvalidArgumentException If message translation parameters are invalid
    118              * @throws ReflectionException      If exception location capture fails
    119              */
    120             #[Override]
    121             public function validateProperty(mixed $value, SchemaPropertyInterface $property, string $path): mixed
    122             {
+   123    23x          $type = $property->getType();
+   124    23x          $format = $property->getFormat();
+   125    23x          $enum = $property->getEnum();
    126
    127                 // Type validation
+   128    23x          if (! $this->validateType($value, $type, $format, $enum)) {
+   129     6x              throw SerializationError::InvalidItemType->exception(context: self::mismatch($path, $type, $value));
    130                 }
    131
    132                 // Handle nested objects
+   133    18x          if ('object' === $type && null !== $property->getClassName()) {
+   134     3x              if (! is_array($value)) {
+   135     1x                  $context = self::mismatch($path, 'array (for object)', $value);
    136
+   137     1x                  throw SerializationError::InvalidItemType->exception(context: $context);
    138                     }
    139
+   140     2x              return $this->validate($value, $property->getClassName());
    141                 }
    142
    143                 // Handle arrays
+   144    18x          if ('array' === $type && null !== $property->getItems()) {
+   145     6x              if (! is_array($value)) {
    146                         throw SerializationError::InvalidItemType->exception(context: self::mismatch($path, 'array', $value));
    147                     }
    148
    149                     /** @var array<int, mixed> $validatedArray Array validation produces mixed types by design */
+   150     6x              $validatedArray = [];
+   151     6x              $items = $property->getItems();
+   152     6x              $itemType = $items['type'];
+   153     6x              $itemClassName = $items['className'] ?? null;
    154
    155                     /** @var array<array-key, mixed> $value */
    156                     /** @var mixed $item */
+   157     6x              foreach ($value as $index => $item) {
+   158     6x                  $itemPath = sprintf('%s[%s]', $path, $index);
    159
+   160     6x                  if ('object' === $itemType && null !== $itemClassName) {
+   161     3x                      if (! is_array($item)) {
+   162     2x                          $context = self::mismatch($itemPath, 'array (for object)', $item);
    163
+   164     2x                          throw SerializationError::InvalidItemType->exception(context: $context);
    165                             }
+   166     3x                      $validatedItem = $this->validate($item, $itemClassName);
+   167     3x                      $validatedArray[] = $validatedItem;
    168                         } else {
+   169     3x                      if (! $this->validateType($item, $itemType)) {
+   170     3x                          $context = self::mismatch($itemPath, $itemType, $item);
    171
+   172     3x                          throw SerializationError::InvalidItemType->exception(context: $context);
    173                             }
    174
    175                             // Array validation produces mixed types by design
    176                             /** @var list<mixed> $validatedArray */
+   177     2x                      $validatedArray = [...$validatedArray, $item];
    178                         }
    179                     }
    180
+   181     1x              return $validatedArray;
    182                 }
    183
+   184    18x          return $value;
    185             }
    186
    187             /**
    188              * Build the context of an InvalidItemType exception for a value at a path, with every key its message uses.
    189              *
    190              * A path has the form `ClassName.property`, as validate() builds it, such as `Condition.parameters` or
    191              * `TypeDefinition.relations[2]`: the message names the property after the first "." and the class before
    192              * it. A path without a "." names both. The path can hold a key the server chose, so its control characters
    193              * are escaped and it is cut to 8 KiB.
    194              *
    195              * @param  string                $path     The path of the value, such as 'Condition.parameters'
    196              * @param  string                $expected The type the value should have, such as 'string'
    197              * @param  mixed                 $value    The value read, whose type the message names
    198              * @return array<string, string> The context for SerializationError::InvalidItemType
    199              */
    200             private static function mismatch(string $path, string $expected, mixed $value): array
    201             {
+   202    16x          $path = ErrorText::cut($path);
+   203    16x          $separator = strpos($path, '.');
    204
+   205    16x          return [
+   206    16x              'property' => false === $separator ? $path : substr($path, $separator + 1),
+   207    16x              'className' => false === $separator ? $path : substr($path, 0, $separator),
+   208    16x              'path' => $path,
+   209    16x              'expected' => $expected,
+   210    16x              'actual_type' => get_debug_type($value),
+   211    16x          ];
    212             }
    213
    214             /**
    215              * Validate a value against a type specification.
    216              *
    217              * @param  mixed              $value  The value to validate
    218              * @param  string             $type   The expected type
    219              * @param  string|null        $format Optional format: 'map' for an object whose keys may all be integers
    220              *                                    (such as `{"1": "a"}`), the same rule as SchemaValidator
    221              * @param  array<string>|null $enum   Optional enumeration values
    222              * @return bool               True if the value matches the type specification
    223              */
    224             private function validateType(mixed $value, string $type, ?string $format = null, ?array $enum = null): bool
    225             {
    226                 switch ($type) {
+   227    23x              case 'string':
+   228    14x                  if (! is_string($value)) {
+   229     5x                      return false;
    230                         }
    231
+   232    12x                  if (null !== $enum) {
+   233     2x                      return in_array($value, $enum, true);
    234                         }
    235
+   236    10x                  return true;
    237
+   238    17x              case 'integer':
+   239     6x                  return is_int($value);
    240
+   241    15x              case 'number':
+   242     1x                  return is_float($value) || is_int($value);
    243
+   244    14x              case 'boolean':
+   245     1x                  return is_bool($value);
    246
+   247    13x              case 'array':
+   248     6x                  return is_array($value);
    249
+   250     7x              case 'object':
    251                         // Accept objects or associative arrays
+   252     6x                  if (is_object($value)) {
+   253     2x                      return true;
    254                         }
    255
+   256     5x                  if (is_array($value)) {
+   257     5x                      if ('map' === $format) {
+   258     1x                          return true;
    259                             }
    260
    261                             // Empty array is valid for empty object
+   262     4x                      if ([] === $value) {
+   263     1x                          return true;
    264                             }
    265
    266                             // Check if it's an associative array
+   267     4x                      foreach (array_keys($value) as $k) {
+   268     4x                          if (! is_int($k)) {
+   269     3x                              return true;
    270                                 }
    271                             }
    272
+   273     1x                      return false;
    274                         }
    275
    276                         return false;
    277
+   278     1x              case 'null':
+   279     1x                  return null === $value;
    280
    281                     case 'mixed':
    282                         return true;
    283
    284                     default:
    285                         return false;
    286                 }
    287             }
    288         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

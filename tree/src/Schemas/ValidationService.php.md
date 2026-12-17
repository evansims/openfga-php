[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Schemas](README.md) / `ValidationService.php`

# `src/Schemas/ValidationService.php`

**100.0%** of lines covered: 92 of 92.

[View on GitHub](https://github.com/evansims/openfga-php/blob/23954728a8bdd4d60fa11e75cd64014fbaca01a0/src/Schemas/ValidationService.php) at `2395472`

## Uncovered lines

None.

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
+    51  1114x          $this->schemas[$schema->getClassName()] = $schema;
     52
+    53  1114x          return $this;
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
+    67    15x          if (! is_array($data)) {
+    68     2x              throw SerializationError::InvalidItemType->exception(context: self::mismatch($className, 'array', $data));
     69                 }
     70
+    71    13x          if (! isset($this->schemas[$className])) {
+    72     1x              throw SerializationError::UndefinedItemType->exception(context: ['className' => $className]);
     73                 }
     74
+    75    12x          $schema = $this->schemas[$className];
     76
     77                 /** @var array<string, mixed> $validatedData Schema validation produces mixed types by design */
+    78    12x          $validatedData = [];
     79
     80                 // Validate each property against the schema
+    81    12x          foreach ($schema->getProperties() as $schemaProperty) {
+    82    12x              $name = $schemaProperty->getName();
+    83    12x              $required = $schemaProperty->isRequired();
     84
     85                     // Check if required property exists
+    86    12x              if (! array_key_exists($name, $data)) {
+    87     7x                  if ($required) {
+    88     2x                      $context = self::mismatch(sprintf('%s.%s', $className, $name), $schemaProperty->getType(), null);
     89
+    90     2x                      throw SerializationError::InvalidItemType->exception(context: $context);
     91                         }
     92
     93                         // Use default value for optional properties
     94                         /** @var mixed $default */
+    95     5x                  $default = $schemaProperty->getDefault();
     96                         // Schema validation produces mixed types by design
+    97     5x                  $validatedData = array_merge($validatedData, [$name => $default]);
     98
+    99     5x                  continue;
    100                     }
    101
    102                     /** @var mixed $validatedValue */
+   103    10x              $validatedValue = $this->validateProperty(
+   104    10x                  $data[$name],
+   105    10x                  $schemaProperty,
+   106    10x                  sprintf('%s.%s', $className, $name),
+   107    10x              );
+   108     9x              $validatedData = array_merge($validatedData, [$name => $validatedValue]);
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
+   123    22x          $type = $property->getType();
+   124    22x          $format = $property->getFormat();
+   125    22x          $enum = $property->getEnum();
    126
    127                 // Type validation
+   128    22x          if (! $this->validateType($value, $type, $format, $enum)) {
+   129     6x              throw SerializationError::InvalidItemType->exception(context: self::mismatch($path, $type, $value));
    130                 }
    131
    132                 // Handle nested objects
+   133    17x          if ('object' === $type && null !== $property->getClassName()) {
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
+   144    17x          if ('array' === $type && null !== $property->getItems()) {
+   145     5x              if (! is_array($value)) {
    146                         throw SerializationError::InvalidItemType->exception(context: self::mismatch($path, 'array', $value));
    147                     }
    148
    149                     /** @var array<int, mixed> $validatedArray Array validation produces mixed types by design */
+   150     5x              $validatedArray = [];
+   151     5x              $items = $property->getItems();
+   152     5x              $itemType = $items['type'];
+   153     5x              $itemClassName = $items['className'] ?? null;
    154
    155                     /** @var array<array-key, mixed> $value */
    156                     /** @var mixed $item */
+   157     5x              foreach ($value as $index => $item) {
+   158     5x                  $itemPath = sprintf('%s[%s]', $path, $index);
    159
+   160     5x                  if ('object' === $itemType && null !== $itemClassName) {
+   161     3x                      if (! is_array($item)) {
+   162     2x                          $context = self::mismatch($itemPath, 'array (for object)', $item);
    163
+   164     2x                          throw SerializationError::InvalidItemType->exception(context: $context);
    165                             }
+   166     3x                      $validatedItem = $this->validate($item, $itemClassName);
+   167     3x                      $validatedArray[] = $validatedItem;
    168                         } else {
+   169     2x                      if (! $this->validateType($item, $itemType)) {
+   170     2x                          $context = self::mismatch($itemPath, $itemType, $item);
    171
+   172     2x                          throw SerializationError::InvalidItemType->exception(context: $context);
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
+   184    17x          return $value;
    185             }
    186
    187             /**
    188              * Build the context of an InvalidItemType exception for a value at a path, with every key its message uses.
    189              *
    190              * A path has the form `ClassName.property`, as validate() builds it, such as `Condition.parameters` or
    191              * `TypeDefinition.relations[2]`: the message names the property after the first "." and the class before
    192              * it. A path without a "." names both.
    193              *
    194              * @param  string                $path     The path of the value, such as 'Condition.parameters'
    195              * @param  string                $expected The type the value should have, such as 'string'
    196              * @param  mixed                 $value    The value read, whose type the message names
    197              * @return array<string, string> The context for SerializationError::InvalidItemType
    198              */
    199             private static function mismatch(string $path, string $expected, mixed $value): array
    200             {
+   201    15x          $separator = strpos($path, '.');
    202
+   203    15x          return [
+   204    15x              'property' => false === $separator ? $path : substr($path, $separator + 1),
+   205    15x              'className' => false === $separator ? $path : substr($path, 0, $separator),
+   206    15x              'path' => $path,
+   207    15x              'expected' => $expected,
+   208    15x              'actual_type' => get_debug_type($value),
+   209    15x          ];
    210             }
    211
    212             /**
    213              * Validate a value against a type specification.
    214              *
    215              * @param  mixed              $value  The value to validate
    216              * @param  string             $type   The expected type
    217              * @param  string|null        $format Optional format: 'map' for an object whose keys may all be integers
    218              *                                    (such as `{"1": "a"}`), the same rule as SchemaValidator
    219              * @param  array<string>|null $enum   Optional enumeration values
    220              * @return bool               True if the value matches the type specification
    221              */
    222             private function validateType(mixed $value, string $type, ?string $format = null, ?array $enum = null): bool
    223             {
    224                 switch ($type) {
+   225    22x              case 'string':
+   226    13x                  if (! is_string($value)) {
+   227     4x                      return false;
    228                         }
    229
+   230    11x                  if (null !== $enum) {
+   231     2x                      return in_array($value, $enum, true);
    232                         }
    233
+   234     9x                  return true;
    235
+   236    16x              case 'integer':
+   237     6x                  return is_int($value);
    238
+   239    14x              case 'number':
+   240     1x                  return is_float($value) || is_int($value);
    241
+   242    13x              case 'boolean':
+   243     1x                  return is_bool($value);
    244
+   245    12x              case 'array':
+   246     5x                  return is_array($value);
    247
+   248     7x              case 'object':
    249                         // Accept objects or associative arrays
+   250     6x                  if (is_object($value)) {
+   251     2x                      return true;
    252                         }
    253
+   254     5x                  if (is_array($value)) {
+   255     5x                      if ('map' === $format) {
+   256     1x                          return true;
    257                             }
    258
    259                             // Empty array is valid for empty object
+   260     4x                      if ([] === $value) {
+   261     1x                          return true;
    262                             }
    263
    264                             // Check if it's an associative array
+   265     4x                      foreach (array_keys($value) as $k) {
+   266     4x                          if (! is_int($k)) {
+   267     3x                              return true;
    268                                 }
    269                             }
    270
+   271     1x                      return false;
    272                         }
    273
    274                         return false;
    275
+   276     1x              case 'null':
+   277     1x                  return null === $value;
    278
    279                     case 'mixed':
    280                         return true;
    281
    282                     default:
    283                         return false;
    284                 }
    285             }
    286         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

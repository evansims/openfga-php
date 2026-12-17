[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Schemas](README.md) / `SchemaValidator.php`

# `src/Schemas/SchemaValidator.php`

**100.0%** of lines covered: 203 of 203.

[View on GitHub](https://github.com/evansims/openfga-php/blob/6b05b0c9bc98adc36c0397a55ae741ee5c1a706e/src/Schemas/SchemaValidator.php) at `6b05b0c`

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
      7         use ArrayAccess;
      8         use BackedEnum;
      9         use DateTimeImmutable;
     10         use Exception;
     11         use InvalidArgumentException;
     12         use OpenFGA\Exceptions\{ClientThrowable, SerializationError};
     13         use OpenFGA\Models\Collections\KeyedCollection;
     14         use OpenFGA\Models\UsersListUser;
     15         use Override;
     16         use ReflectionClass;
     17         use ReflectionException;
     18         use ReflectionNamedType;
     19         use ReflectionParameter;
     20
     21         use function array_key_exists;
     22         use function count;
     23         use function in_array;
     24         use function is_array;
     25         use function is_bool;
     26         use function is_float;
     27         use function is_int;
     28         use function is_numeric;
     29         use function is_object;
     30         use function is_scalar;
     31         use function is_string;
     32         use function method_exists;
     33         use function sprintf;
     34
     35         /**
     36          * Validates and transforms data according to registered JSON schemas.
     37          *
     38          * This validator ensures that API response data conforms to expected schemas
     39          * and transforms raw arrays into strongly typed model objects. It handles
     40          * nested objects, collections, and complex validation rules while providing
     41          * detailed error reporting for schema violations.
     42          *
     43          * @see SchemaValidatorInterface For the complete API specification
     44          */
     45         final class SchemaValidator implements SchemaValidatorInterface
     46         {
     47             /**
     48              * The validation service for separating validation from construction.
     49              */
     50             private readonly ValidationServiceInterface $validationService;
     51
     52             /**
     53              * @var array<string, SchemaInterface>
     54              */
     55             private array $schemas = [];
     56
     57             /**
     58              * Create a new schema validator instance.
     59              *
     60              * @param ValidationServiceInterface|null $validationService Optional validation service
     61              */
     62             public function __construct(?ValidationServiceInterface $validationService = null)
     63             {
+    64  1375x          $this->validationService = $validationService ?? new ValidationService;
     65             }
     66
     67             /**
     68              * @inheritDoc
     69              */
     70             #[Override]
     71             public function getSchemas(): array
     72             {
+    73     2x          return $this->schemas;
     74             }
     75
     76             /**
     77              * @inheritDoc
     78              */
     79             #[Override]
     80             public function registerSchema(SchemaInterface $schema): self
     81             {
+    82  1084x          $this->schemas[$schema->getClassName()] = $schema;
+    83  1084x          $this->validationService->registerSchema($schema);
     84
+    85  1084x          return $this;
     86             }
     87
     88             /**
     89              * @inheritDoc
     90              *
     91              * @throws InvalidArgumentException If message translation parameters are invalid
     92              * @throws ReflectionException      If exception location capture fails
     93              */
     94             #[Override]
     95             public function validateAndTransform(mixed $data, string $className): object
     96             {
+    97   595x          if (! is_array($data)) {
+    98     3x              $context = self::mismatch($className, $className, 'array', $data);
     99
+   100     3x              throw SerializationError::InvalidItemType->exception(context: $context);
    101                 }
    102
+   103   592x          if (! isset($this->schemas[$className])) {
+   104     2x              throw SerializationError::UndefinedItemType->exception(context: ['className' => $className]);
    105                 }
    106
+   107   590x          $schema = $this->schemas[$className];
    108
+   109   590x          if ($schema instanceof CollectionSchemaInterface) {
    110                     // Check if the collection expects data wrapped in a specific key
+   111   465x              $wrapperKey = $schema->getWrapperKey();
    112
+   113   465x              if (null !== $wrapperKey && array_key_exists($wrapperKey, $data)) {
+   114   184x                  if (! is_array($data[$wrapperKey])) {
+   115     1x                      $context = self::mismatch($wrapperKey, $className, 'array', $data[$wrapperKey]);
    116
+   117     1x                      throw SerializationError::InvalidItemType->exception(context: $context);
    118                         }
+   119   183x                  $data = $data[$wrapperKey];
    120                     }
    121
    122                     // Only convert to list for IndexedCollections, preserve keys for KeyedCollections
+   123   464x              if (! array_is_list($data) && ! is_subclass_of($className, KeyedCollection::class)) {
+   124    38x                  $data = array_values($data);
    125                     }
    126
+   127   464x              return $this->validateAndTransformCollection($data, $schema, $className);
    128                 }
    129
    130                 /** @var array<string, mixed> $transformedData */
+   131   589x          $transformedData = [];
    132
    133                 // Validate against schema
+   134   589x          foreach ($schema->getProperties() as $schemaProperty) {
+   135   589x              $name = $schemaProperty->name;
+   136   589x              $type = $schemaProperty->type;
+   137   589x              $required = $schemaProperty->required;
+   138   589x              $format = $schemaProperty->format;
+   139   589x              $enum = $schemaProperty->enum;
+   140   589x              $items = $schemaProperty->items;
+   141   589x              $propClassName = $schemaProperty->className;
    142
    143                     // Handle 'self' type - it's a recursive reference to the same class
+   144   589x              if ('self' === $type) {
    145                         $type = 'object';
    146                         $propClassName = $className;
    147                     }
    148
    149                     // Check if required property exists
+   150   589x              if (! isset($data[$name])) {
+   151   464x                  if ($required) {
+   152    15x                      $context = self::mismatch($name, $className, $schemaProperty->type, null);
    153
+   154    15x                      throw SerializationError::InvalidItemType->exception(context: $context);
    155                         }
    156
    157                         /** @var mixed $default */
+   158   455x                  $default = $schemaProperty->default;
    159
    160                         // Explicitly assign mixed default value to transformedData array
+   161   455x                  $this->assignMixed($transformedData, $name, $default);
    162
+   163   455x                  continue;
    164                     }
    165
    166                     /** @var mixed $value */
+   167   575x              $value = $data[$name];
    168
    169                     // Type validation (skip for object types with className as they're handled recursively)
+   170   575x              if (! ('object' === $type && null !== $propClassName) && ! $this->validateType($value, $type, $format, $enum)) {
+   171    21x                  $context = self::mismatch($name, $className, $schemaProperty->type, $value);
    172
+   173    21x                  throw SerializationError::InvalidItemType->exception(context: $context);
    174                     }
    175
    176                     // Handle nested objects and arrays
+   177   556x              if ('object' === $type && null !== $propClassName) {
+   178   475x                  if (! is_array($value)) {
+   179     2x                      $context = self::mismatch($name, $className, $type, $value);
    180
+   181     2x                      throw SerializationError::InvalidItemType->exception(context: $context);
    182                         }
    183
+   184   473x                  $transformedData[$name] = $this->validateAndTransform($value, $propClassName);
+   185   509x              } elseif ('object' === $type && null === $propClassName) {
    186                         // Plain object without specific class - accept as-is
+   187   302x                  $this->assignMixed($transformedData, $name, $value);
+   188   507x              } elseif ('array' === $type && null !== $items) {
+   189    25x                  $itemType = $items['type'] ?? null;
+   190    25x                  $itemClassName = $items['className'] ?? null;
    191
+   192    25x                  if (! is_array($value)) {
    193                             $context = self::mismatch($name, $className, $type, $value);
    194
    195                             throw SerializationError::InvalidItemType->exception(context: $context);
    196                         }
    197
    198                         /** @var array<int, mixed> $transformedArray */
+   199    25x                  $transformedArray = [];
    200
    201                         /** @var array<array-key, mixed> $value */
    202                         /** @var mixed $item */
+   203    25x                  foreach ($value as $index => $item) {
+   204    22x                      if ('object' === $itemType && null !== $itemClassName) {
+   205     9x                          if (! is_array($item)) {
+   206     3x                              $context = self::mismatch(sprintf('%s[%s]', $name, $index), $className, 'array', $item);
    207
+   208     3x                              throw SerializationError::InvalidItemType->exception(context: $context);
    209                                 }
    210
+   211     8x                          $transformedItem = $this->validateAndTransform($item, $itemClassName);
+   212     7x                          $transformedArray[] = $transformedItem;
    213                             } else {
+   214    13x                          $validationItemType = $itemType ?? 'mixed';
    215
+   216    13x                          if (! $this->validateType($item, $validationItemType, null, null)) {
+   217     5x                              $property = sprintf('%s[%s]', $name, $index);
+   218     5x                              $context = self::mismatch($property, $className, $validationItemType, $item);
    219
+   220     5x                              throw SerializationError::InvalidItemType->exception(context: $context);
    221                                 }
    222
    223                                 // Add validated item to array - type already validated above
+   224    12x                          $this->appendMixed($transformedArray, $item);
    225                             }
    226                         }
    227
+   228    15x                  $transformedData[$name] = $transformedArray;
    229                     } else {
    230                         // Ensure the type is one of the expected scalar values (object and array handled above)
+   231   493x                  $validTypes = ['string', 'integer', 'number', 'boolean', 'null'];
    232
+   233   493x                  if (! in_array($type, $validTypes, true)) {
    234                             $type = 'string'; // Default to string for unknown types
    235                         }
+   236   493x                  $transformedData[$name] = $this->transformValue($value, $type, $format);
    237                     }
    238                 }
    239
    240                 // Create data class instance using reflection
+   241   554x          return $this->createInstance($className, $transformedData);
    242             }
    243
    244             /**
    245              * Build the context of an InvalidItemType exception, with every key its message uses.
    246              *
    247              * @param  string                $property  The property, index or key of the value, such as 'data[2]'
    248              * @param  string                $className The class being read, such as `AuthorizationModel::class`
    249              * @param  string                $expected  The type the value should have, such as 'array'
    250              * @param  mixed                 $value     The value read, whose type the message names
    251              * @return array<string, string> The context for SerializationError::InvalidItemType
    252              */
    253             private static function mismatch(string $property, string $className, string $expected, mixed $value): array
    254             {
+   255    51x          return [
+   256    51x              'property' => $property,
+   257    51x              'className' => $className,
+   258    51x              'expected' => $expected,
+   259    51x              'actual_type' => get_debug_type($value),
+   260    51x          ];
    261             }
    262
    263             /**
    264              * Safely append a mixed value to an array to satisfy Psalm.
    265              *
    266              * @param array<mixed> $array The target array
    267              * @param mixed        $value The value to append
    268              *
    269              * @psalm-suppress MixedAssignment
    270              */
    271             private function appendMixed(array &$array, mixed $value): void
    272             {
+   273    12x          $array[] = $value;
    274             }
    275
    276             /**
    277              * Safely assign a mixed value to an array to satisfy Psalm.
    278              *
    279              * @param array<string, mixed> $array The target array
    280              * @param string               $key   The array key
    281              * @param mixed                $value The value to assign
    282              *
    283              * @psalm-suppress MixedAssignment
    284              */
    285             private function assignMixed(array &$array, string $key, mixed $value): void
    286             {
+   287   519x          $array[$key] = $value;
    288             }
    289
    290             /**
    291              * Convert camelCase to snake_case.
    292              *
    293              * @param  string $input The camelCase string to convert
    294              * @return string The converted snake_case string
    295              */
    296             private function camelToSnakeCase(string $input): string
    297             {
+   298   514x          $result = preg_replace('/([a-z])([A-Z])/', '$1_$2', $input);
    299
+   300   514x          return strtolower($result ?? $input);
    301             }
    302
    303             /**
    304              * Create a collection instance with the given items.
    305              *
    306              * @template T of object
    307              *
    308              * @param class-string<T>          $className The fully qualified class name of the collection to create
    309              * @param array<int|string, mixed> $items     The items to populate the collection with
    310              *
    311              * @throws ClientThrowable          If the collection cannot be populated with items
    312              * @throws InvalidArgumentException If message translation parameters are invalid
    313              * @throws ReflectionException      If exception location capture fails
    314              * @throws ReflectionException      If the class cannot be reflected or instantiated
    315              *
    316              * @return T The created and populated collection instance
    317              */
    318             private function createCollectionInstance(string $className, array $items)
    319             {
+   320   463x          $reflection = new ReflectionClass($className);
+   321   463x          $constructor = $reflection->getConstructor();
    322
+   323   463x          if (null !== $constructor && 1 === $constructor->getNumberOfParameters()) {
+   324   463x              $parameters = $constructor->getParameters();
    325
+   326   463x              if (! isset($parameters[0])) {
    327                         throw SerializationError::InvalidItemType->exception(context: ['className' => $className, 'message' => 'Constructor parameter not found']);
    328                     }
+   329   463x              $param = $parameters[0];
+   330   463x              $paramType = $param->getType();
    331
+   332   463x              if ($paramType instanceof ReflectionNamedType && 'array' === $paramType->getName()) {
+   333   295x                  return $reflection->newInstance($items);
    334                     }
    335                 }
    336
+   337   463x          $instance = $reflection->newInstance();
    338
+   339   463x          if ($instance instanceof ArrayAccess) {
    340                     /** @var ArrayAccess<int|string, mixed>&T $arrayInstance */
+   341   463x              $arrayInstance = $instance;
    342
    343                     /** @var mixed $item */
+   344   463x              foreach ($items as $key => $item) {
+   345   376x                  $arrayInstance->offsetSet($key, $item);
    346                     }
    347                 } elseif ($reflection->hasMethod('add')) {
    348                     $addMethod = $reflection->getMethod('add');
    349                     $params = $addMethod->getParameters();
    350                     $paramCount = count($params);
    351
    352                     /** @var mixed $item */
    353                     foreach ($items as $key => $item) {
    354                         if (2 === $paramCount) {
    355                             // If add() accepts two parameters, pass both key and item
    356                             $addMethod->invoke($instance, $key, $item);
    357                         } else {
    358                             // Otherwise, just pass the item
    359                             $addMethod->invoke($instance, $item);
    360                         }
    361                     }
    362                 } else {
    363                     throw SerializationError::CouldNotAddItemsToCollection->exception(context: ['className' => $className]);
    364                 }
    365
+   366   463x          return $instance;
    367             }
    368
    369             /**
    370              * Create a data class instance.
    371              *
    372              * @template T of object
    373              *
    374              * @param array<string, mixed> $data      The validated data to use for object creation
    375              * @param class-string<T>      $className The fully qualified class name to instantiate
    376              *
    377              * @throws ClientThrowable          If object creation fails or required constructor parameters are missing
    378              * @throws InvalidArgumentException If message translation parameters are invalid
    379              * @throws ReflectionException      If exception location capture fails
    380              * @throws ReflectionException      If the class cannot be reflected or instantiated
    381              *
    382              * @return T The created and initialized object instance
    383              */
    384             private function createInstance(string $className, array $data): object
    385             {
+   386   554x          $reflection = new ReflectionClass($className);
    387
    388                 // Check if the class has a static fromArray method
+   389   554x          if ($reflection->hasMethod('fromArray') && $reflection->getMethod('fromArray')->isStatic()) {
+   390    19x              $method = $reflection->getMethod('fromArray');
    391
    392                     /** @var T */
+   393    19x              return $method->invoke(null, $data);
    394                 }
    395
+   396   553x          $constructor = $reflection->getConstructor();
    397
    398                 // If there's a constructor, try to use it with named parameters
+   399   553x          if (null !== $constructor) {
    400                     /** @var array<string, mixed> $params */
+   401   514x              $params = [];
    402
    403                     // Get schema if available to check for parameter mappings
+   404   514x              $schema = $this->schemas[$className] ?? SchemaRegistry::get($className);
+   405   514x              $parameterMappings = [];
    406
+   407   514x              if (null !== $schema) {
+   408   514x                  foreach ($schema->getProperties() as $schemaProperty) {
+   409   514x                      if (null !== $schemaProperty->parameterName) {
+   410   305x                          $parameterMappings[$schemaProperty->parameterName] = $schemaProperty->name;
    411                             }
    412                         }
    413                     }
    414
+   415   514x              foreach ($constructor->getParameters() as $parameter) {
+   416   514x                  $paramName = $parameter->getName();
+   417   514x                  $snakeCaseName = $this->camelToSnakeCase($paramName);
    418
    419                         // Check if there's a custom mapping for this parameter
+   420   514x                  $mappedFieldName = $parameterMappings[$paramName] ?? null;
    421
+   422   514x                  if (null !== $mappedFieldName && array_key_exists($mappedFieldName, $data)) {
    423                             // Use the mapped field name
    424                             /** @var mixed $transformedValue */
+   425   305x                      $transformedValue = $this->transformParameterValue($data[$mappedFieldName], $parameter);
    426
    427                             // Assign transformed parameter value to constructor params
+   428   305x                      $this->assignMixed($params, $paramName, $transformedValue);
+   429   513x                  } elseif (array_key_exists($paramName, $data)) {
    430                             /** @var mixed $transformedValue */
+   431   510x                      $transformedValue = $this->transformParameterValue($data[$paramName], $parameter);
    432
    433                             // Assign transformed parameter value to constructor params
+   434   510x                      $this->assignMixed($params, $paramName, $transformedValue);
+   435   442x                  } elseif (array_key_exists($snakeCaseName, $data)) {
    436                             /** @var mixed $transformedValue */
+   437   442x                      $transformedValue = $this->transformParameterValue($data[$snakeCaseName], $parameter);
    438
    439                             // Assign transformed parameter value to constructor params
+   440   442x                      $this->assignMixed($params, $paramName, $transformedValue);
    441                         } elseif ($parameter->isDefaultValueAvailable()) {
    442                             /** @var mixed $defaultValue */
    443                             $defaultValue = $parameter->getDefaultValue();
    444
    445                             // Assign default parameter value to constructor params
    446                             $this->assignMixed($params, $paramName, $defaultValue);
    447                         } else {
    448                             throw SerializationError::MissingRequiredConstructorParameter->exception(context: ['className' => $className, 'paramName' => $paramName]);
    449                         }
    450                     }
    451
+   452   514x              $instance = $reflection->newInstanceArgs($params);
    453                 } else {
    454                     // Create instance without constructor
+   455    40x              $instance = $reflection->newInstanceWithoutConstructor();
    456                 }
    457
    458                 // Set public properties (skip readonly properties)
    459                 /** @var mixed $value */
+   460   553x          foreach ($data as $name => $value) {
+   461   553x              if ($reflection->hasProperty($name)) {
+   462   549x                  $schemaProperty = $reflection->getProperty($name);
    463
+   464   549x                  if (! $schemaProperty->isReadOnly()) {
+   465    43x                      $schemaProperty->setValue($instance, $value);
    466                         }
    467                     }
    468                 }
    469
+   470   553x          return $instance;
    471             }
    472
    473             /**
    474              * Transform a parameter value to match the expected type.
    475              *
    476              * @param  mixed               $value     The raw value to transform
    477              * @param  ReflectionParameter $parameter The constructor parameter reflection for type information
    478              * @return mixed               The transformed value matching the expected parameter type
    479              */
    480             private function transformParameterValue(mixed $value, ReflectionParameter $parameter): mixed
    481             {
+   482   514x          $type = $parameter->getType();
    483
+   484   514x          if ($type instanceof ReflectionNamedType) {
+   485   514x              $typeName = $type->getName();
    486
    487                     // Handle enum types
+   488   514x              if (enum_exists($typeName) && is_string($value)) {
    489                         /** @var class-string<BackedEnum> $enumClass */
+   490   302x                  $enumClass = $typeName;
    491
+   492   302x                  return $enumClass::from($value);
    493                     }
    494
    495                     // Handle object types - convert empty arrays to stdClass
+   496   514x              if ('object' === $typeName && is_array($value)) {
+   497     9x                  return (object) $value;
    498                     }
    499                 }
    500
+   501   514x          return $value;
    502             }
    503
    504             /**
    505              * Transform string values with format handling.
    506              *
    507              * @param  mixed                         $value  The value to transform
    508              * @param  string|null                   $format Optional format specification
    509              * @return DateTimeImmutable|string|null The transformed string or date value
    510              */
    511             private function transformStringValue(mixed $value, ?string $format): null | DateTimeImmutable | string
    512             {
+   513   469x          if ('date' === $format) {
+   514     1x              if ($value instanceof DateTimeImmutable) {
    515                         return $value;
    516                     }
    517
+   518     1x              if (is_string($value)) {
+   519     1x                  $date = DateTimeImmutable::createFromFormat('Y-m-d', $value);
    520
+   521     1x                  if (false !== $date) {
+   522     1x                      return $date;
    523                         }
    524                     }
    525
    526                     return null;
    527                 }
    528
+   529   468x          if ('datetime' === $format) {
+   530    34x              if ($value instanceof DateTimeImmutable) {
    531                         return $value;
    532                     }
    533
+   534    34x              if (is_string($value)) {
    535                         try {
+   536    34x                      return new DateTimeImmutable($value);
    537                         } catch (Exception) {
    538                         }
    539                     }
    540
    541                     return null;
    542                 }
    543
+   544   463x          if (is_string($value)) {
+   545   463x              return $value;
    546                 }
    547
    548                 if (is_scalar($value) || (is_object($value) && method_exists($value, '__toString'))) {
    549                     return (string) $value;
    550                 }
    551
    552                 return '';
    553             }
    554
    555             /**
    556              * Transform a value to the correct type.
    557              *
    558              * @param  mixed                                          $value  The raw value to transform
    559              * @param  string                                         $type   The target type to transform to
    560              * @param  string|null                                    $format Optional format constraint for string types (for example 'date', 'datetime')
    561              * @return array<mixed>|bool|float|int|object|string|null The transformed value in the correct type
    562              */
    563             private function transformValue(mixed $value, string $type, ?string $format = null): mixed
    564             {
+   565   493x          return match ($type) {
+   566    36x              'integer' => is_int($value) ? $value : (is_numeric($value) ? (int) $value : 0),
+   567     2x              'number' => is_float($value) ? $value : (is_int($value) ? (float) $value : (float) 0),
+   568    34x              'boolean' => is_bool($value) ? $value : (bool) $value,
    569                     'array' => is_array($value) ? $value : [],
    570                     'object' => is_object($value) ? $value : (object) (is_array($value) ? $value : []),
    571                     'null' => null,
+   572   469x              'string' => $this->transformStringValue($value, $format),
+   573   493x              default => $this->transformStringValue($value, $format),
+   574   493x          };
    575             }
    576
    577             /**
    578              * Validate and transform a collection (direct array).
    579              *
    580              * @template T of object
    581              *
    582              * @param array<int|string, mixed>  $data      Array of items to validate and transform
    583              * @param CollectionSchemaInterface $schema    The collection schema defining validation rules
    584              * @param class-string<T>           $className The fully qualified class name of the collection to create
    585              *
    586              * @throws ClientThrowable          If validation fails or collection cannot be created
    587              * @throws InvalidArgumentException If message translation parameters are invalid
    588              * @throws ReflectionException      If exception location capture fails
    589              *
    590              * @return T The validated and populated collection instance
    591              */
    592             private function validateAndTransformCollection(array $data, CollectionSchemaInterface $schema, string $className): object
    593             {
    594                 /** @var array<mixed> $transformedItems */
+   595   464x          $transformedItems = [];
+   596   464x          $itemType = $schema->getItemType();
    597
    598                 /** @var class-string<T> $itemType */
    599
    600                 // Check if collection requires items
+   601   464x          if ($schema->requiresItems() && [] === $data) {
    602                     throw SerializationError::EmptyCollection->exception();
    603                 }
    604
    605                 // Validate each item in the array
    606                 /** @var array<mixed> $data */
    607                 /** @var mixed $item */
+   608   464x          foreach ($data as $key => $item) {
    609                     // Special handling for UsersListUser - API returns strings directly
+   610   377x              if (UsersListUser::class === $itemType && is_string($item)) {
    611                         $transformedItems[$key] = $this->validateAndTransform(['user' => $item], $itemType);
+   612   377x              } elseif (! is_array($item)) {
+   613     1x                  $context = self::mismatch(sprintf('[%s]', $key), $className, 'array', $item);
    614
+   615     1x                  throw SerializationError::InvalidItemType->exception(context: $context);
    616                     } else {
+   617   377x                  $transformedItems[$key] = $this->validateAndTransform($item, $itemType);
    618                     }
    619                 }
    620
+   621   463x          return $this->createCollectionInstance($className, $transformedItems);
    622             }
    623
    624             /**
    625              * Validate a value against a type.
    626              *
    627              * @param  mixed              $value  The value to validate
    628              * @param  string             $type   The expected type (string, integer, boolean, etc.)
    629              * @param  string|null        $format Optional format constraint: 'date' or 'datetime' for a string, or 'map'
    630              *                                    for an object whose keys may all be integers (such as `{"1": "a"}`)
    631              * @param  array<string>|null $enum   Optional array of allowed values for enumeration validation
    632              * @return bool               True if the value matches the expected type and constraints, false otherwise
    633              */
    634             private function validateType(mixed $value, string $type, ?string $format = null, ?array $enum = null): bool
    635             {
    636                 switch ($type) {
+   637   528x              case 'string':
+   638   487x                  if (! is_string($value) && ! $value instanceof DateTimeImmutable) {
+   639     9x                      return false;
    640                         }
    641
+   642   481x                  if ('date' === $format) {
+   643     3x                      return is_string($value) && false !== DateTimeImmutable::createFromFormat('Y-m-d', $value);
    644                         }
    645
+   646   478x                  if ('datetime' === $format) {
+   647    36x                      if (! is_string($value)) {
    648                                 return false;
    649                             }
    650
    651                             try {
+   652    36x                          new DateTimeImmutable($value);
+   653     3x                      } catch (Exception) {
+   654     3x                          return false;
    655                             }
    656
+   657    34x                      return true;
    658                         }
    659
+   660   471x                  if (null !== $enum) {
+   661    38x                      return in_array($value, $enum, true);
    662                         }
    663
+   664   468x                  return true;
    665
+   666   380x              case 'integer':
+   667    40x                  return is_int($value) || (is_string($value) && ctype_digit($value) && $value === (string) (int) $value);
    668
+   669   348x              case 'number':
+   670     9x                  return is_float($value) || is_int($value) || (is_string($value) && is_numeric($value));
    671
+   672   345x              case 'boolean':
+   673    35x                  return is_bool($value);
    674
+   675   327x              case 'array':
+   676    25x                  return is_array($value);
    677
+   678   303x              case 'object':
    679                         // Accept actual objects
+   680   303x                  if (is_object($value)) {
+   681   259x                      return true;
    682                         }
    683
    684                         // Accept arrays as objects (PHP's json_decode converts JSON objects to arrays)
    685                         // Empty objects {} in JSON become empty arrays [] in PHP
+   686    44x                  if (is_array($value)) {
+   687    44x                      if ('map' === $format) {
+   688    34x                          return true;
    689                             }
    690
    691                             // Empty array is valid for empty object
+   692    10x                      if ([] === $value) {
+   693     8x                          return true;
    694                             }
    695
    696                             // Check if it's an associative array (object-like)
+   697     2x                      foreach (array_keys($value) as $k) {
+   698     2x                          if (! is_int($k)) {
+   699     1x                              return true;
    700                                 }
    701                             }
    702
    703                             // Numeric arrays are not valid objects
+   704     1x                      return false;
    705                         }
    706
    707                         return false;
    708
    709                     case 'null':
    710                         return null === $value;
    711
    712                     default:
    713                         return false;
    714                 }
    715             }
    716         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

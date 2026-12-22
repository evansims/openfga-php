[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Schemas](README.md) / `SchemaValidator.php`

# `src/Schemas/SchemaValidator.php`

**100.0%** of lines covered: 211 of 211.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Schemas/SchemaValidator.php) at `693d5ea`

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
      7         use ArrayAccess;
      8         use BackedEnum;
      9         use DateTimeImmutable;
     10         use Exception;
     11         use InvalidArgumentException;
     12         use OpenFGA\Exceptions\{ClientThrowable, SerializationError};
     13         use OpenFGA\Messages;
     14         use OpenFGA\Models\Collections\KeyedCollection;
     15         use OpenFGA\Models\UsersListUser;
     16         use OpenFGA\Network\ErrorText;
     17         use OpenFGA\Translation\Translator;
     18         use Override;
     19         use ReflectionClass;
     20         use ReflectionException;
     21         use ReflectionNamedType;
     22         use ReflectionParameter;
     23         use ValueError;
     24
     25         use function array_key_exists;
     26         use function count;
     27         use function in_array;
     28         use function is_array;
     29         use function is_bool;
     30         use function is_float;
     31         use function is_int;
     32         use function is_numeric;
     33         use function is_object;
     34         use function is_scalar;
     35         use function is_string;
     36         use function method_exists;
     37         use function sprintf;
     38
     39         /**
     40          * Validates and transforms data according to registered JSON schemas.
     41          *
     42          * This validator ensures that API response data conforms to expected schemas
     43          * and transforms raw arrays into strongly typed model objects. It handles
     44          * nested objects, collections, and complex validation rules while providing
     45          * detailed error reporting for schema violations.
     46          *
     47          * @see SchemaValidatorInterface For the complete API specification
     48          */
     49         final class SchemaValidator implements SchemaValidatorInterface
     50         {
     51             /**
     52              * The validation service for separating validation from construction.
     53              */
     54             private readonly ValidationServiceInterface $validationService;
     55
     56             /**
     57              * @var array<string, SchemaInterface>
     58              */
     59             private array $schemas = [];
     60
     61             /**
     62              * Create a new schema validator instance.
     63              *
     64              * @param ValidationServiceInterface|null $validationService Optional validation service
     65              */
     66             public function __construct(?ValidationServiceInterface $validationService = null)
     67             {
+    68  1522x          $this->validationService = $validationService ?? new ValidationService;
     69             }
     70
     71             /**
     72              * @inheritDoc
     73              */
     74             #[Override]
     75             public function getSchemas(): array
     76             {
+    77     2x          return $this->schemas;
     78             }
     79
     80             /**
     81              * @inheritDoc
     82              */
     83             #[Override]
     84             public function registerSchema(SchemaInterface $schema): self
     85             {
+    86  1216x          $this->schemas[$schema->getClassName()] = $schema;
+    87  1216x          $this->validationService->registerSchema($schema);
     88
+    89  1216x          return $this;
     90             }
     91
     92             /**
     93              * @inheritDoc
     94              *
     95              * @throws InvalidArgumentException If message translation parameters are invalid
     96              * @throws ReflectionException      If exception location capture fails
     97              */
     98             #[Override]
     99             public function validateAndTransform(mixed $data, string $className): object
    100             {
+   101   644x          if (! is_array($data)) {
+   102     3x              $context = self::mismatch($className, $className, 'array', $data);
    103
+   104     3x              throw SerializationError::InvalidItemType->exception(context: $context);
    105                 }
    106
+   107   641x          if (! isset($this->schemas[$className])) {
+   108     2x              throw SerializationError::UndefinedItemType->exception(context: ['className' => $className]);
    109                 }
    110
+   111   639x          $schema = $this->schemas[$className];
    112
+   113   639x          if ($schema instanceof CollectionSchemaInterface) {
    114                     // Check if the collection expects data wrapped in a specific key
+   115   512x              $wrapperKey = $schema->getWrapperKey();
    116
+   117   512x              if (null !== $wrapperKey && array_key_exists($wrapperKey, $data)) {
+   118   184x                  if (! is_array($data[$wrapperKey])) {
+   119     1x                      $context = self::mismatch($wrapperKey, $className, 'array', $data[$wrapperKey]);
    120
+   121     1x                      throw SerializationError::InvalidItemType->exception(context: $context);
    122                         }
+   123   183x                  $data = $data[$wrapperKey];
    124                     }
    125
    126                     // Only convert to list for IndexedCollections, preserve keys for KeyedCollections
+   127   511x              if (! array_is_list($data) && ! is_subclass_of($className, KeyedCollection::class)) {
+   128    39x                  $data = array_values($data);
    129                     }
    130
+   131   511x              return $this->validateAndTransformCollection($data, $schema, $className);
    132                 }
    133
    134                 /** @var array<string, mixed> $transformedData */
+   135   638x          $transformedData = [];
    136
    137                 // Validate against schema
+   138   638x          foreach ($schema->getProperties() as $schemaProperty) {
+   139   638x              $name = $schemaProperty->name;
+   140   638x              $type = $schemaProperty->type;
+   141   638x              $required = $schemaProperty->required;
+   142   638x              $format = $schemaProperty->format;
+   143   638x              $enum = $schemaProperty->enum;
+   144   638x              $items = $schemaProperty->items;
+   145   638x              $propClassName = $schemaProperty->className;
    146
    147                     // Handle 'self' type - it's a recursive reference to the same class
+   148   638x              if ('self' === $type) {
    149                         $type = 'object';
    150                         $propClassName = $className;
    151                     }
    152
    153                     // Check if required property exists
+   154   638x              if (! isset($data[$name])) {
+   155   485x                  if ($required) {
+   156    16x                      $context = self::mismatch($name, $className, $schemaProperty->type, null);
    157
+   158    16x                      throw SerializationError::InvalidItemType->exception(context: $context);
    159                         }
    160
    161                         /** @var mixed $default */
+   162   475x                  $default = $schemaProperty->default;
    163
    164                         // Explicitly assign mixed default value to transformedData array
+   165   475x                  $this->assignMixed($transformedData, $name, $default);
    166
+   167   475x                  continue;
    168                     }
    169
    170                     /** @var mixed $value */
+   171   623x              $value = $data[$name];
    172
    173                     // Type validation (skip for object types with className as they're handled recursively)
+   174   623x              if (! ('object' === $type && null !== $propClassName) && ! $this->validateType($value, $type, $format, $enum)) {
+   175    21x                  $context = self::mismatch($name, $className, $schemaProperty->type, $value);
    176
+   177    21x                  throw SerializationError::InvalidItemType->exception(context: $context);
    178                     }
    179
    180                     // Handle nested objects and arrays
+   181   604x              if ('object' === $type && null !== $propClassName) {
+   182   522x                  if (! is_array($value)) {
+   183     2x                      $context = self::mismatch($name, $className, $type, $value);
    184
+   185     2x                      throw SerializationError::InvalidItemType->exception(context: $context);
    186                         }
    187
+   188   520x                  $transformedData[$name] = $this->validateAndTransform($value, $propClassName);
+   189   550x              } elseif ('object' === $type && null === $propClassName) {
    190                         // Plain object without specific class - accept as-is
+   191   302x                  $this->assignMixed($transformedData, $name, $value);
+   192   548x              } elseif ('array' === $type && null !== $items) {
+   193    25x                  $itemType = $items['type'] ?? null;
+   194    25x                  $itemClassName = $items['className'] ?? null;
    195
+   196    25x                  if (! is_array($value)) {
    197                             $context = self::mismatch($name, $className, $type, $value);
    198
    199                             throw SerializationError::InvalidItemType->exception(context: $context);
    200                         }
    201
    202                         /** @var array<int, mixed> $transformedArray */
+   203    25x                  $transformedArray = [];
    204
    205                         /** @var array<array-key, mixed> $value */
    206                         /** @var mixed $item */
+   207    25x                  foreach ($value as $index => $item) {
+   208    22x                      if ('object' === $itemType && null !== $itemClassName) {
+   209     9x                          if (! is_array($item)) {
+   210     3x                              $context = self::mismatch(sprintf('%s[%s]', $name, $index), $className, 'array', $item);
    211
+   212     3x                              throw SerializationError::InvalidItemType->exception(context: $context);
    213                                 }
    214
+   215     8x                          $transformedItem = $this->validateAndTransform($item, $itemClassName);
+   216     7x                          $transformedArray[] = $transformedItem;
    217                             } else {
+   218    13x                          $validationItemType = $itemType ?? 'mixed';
    219
+   220    13x                          if (! $this->validateType($item, $validationItemType, null, null)) {
+   221     5x                              $property = sprintf('%s[%s]', $name, $index);
+   222     5x                              $context = self::mismatch($property, $className, $validationItemType, $item);
    223
+   224     5x                              throw SerializationError::InvalidItemType->exception(context: $context);
    225                                 }
    226
    227                                 // Add validated item to array - type already validated above
+   228    12x                          $this->appendMixed($transformedArray, $item);
    229                             }
    230                         }
    231
+   232    15x                  $transformedData[$name] = $transformedArray;
    233                     } else {
    234                         // Ensure the type is one of the expected scalar values (object and array handled above)
+   235   534x                  $validTypes = ['string', 'integer', 'number', 'boolean', 'null'];
    236
+   237   534x                  if (! in_array($type, $validTypes, true)) {
    238                             $type = 'string'; // Default to string for unknown types
    239                         }
+   240   534x                  $transformedData[$name] = $this->transformValue($value, $type, $format);
    241                     }
    242                 }
    243
    244                 // Create data class instance using reflection
    245                 try {
+   246   601x              return $this->createInstance($className, $transformedData);
+   247     5x          } catch (InvalidArgumentException | ValueError $error) {
+   248     5x              $message = Translator::trans(Messages::SCHEMA_VALUE_NOT_ACCEPTED, ['className' => $className]);
+   249     5x              $context = [
+   250     5x                  'message' => $message,
+   251     5x                  'className' => $className,
+   252     5x                  'error' => ErrorText::cut($error->getMessage()),
+   253     5x              ];
    254
+   255     5x              throw SerializationError::InvalidItemType->exception(context: $context);
    256                 }
    257             }
    258
    259             /**
    260              * Build the context of an InvalidItemType exception, with every key its message uses.
    261              *
    262              * The property can hold a key the server chose, so its control characters are escaped and it is cut to 8 KiB.
    263              *
    264              * @param  string                $property  The property, index or key of the value, such as 'data[2]'
    265              * @param  string                $className The class being read, such as `AuthorizationModel::class`
    266              * @param  string                $expected  The type the value should have, such as 'array'
    267              * @param  mixed                 $value     The value read, whose type the message names
    268              * @return array<string, string> The context for SerializationError::InvalidItemType
    269              */
    270             private static function mismatch(string $property, string $className, string $expected, mixed $value): array
    271             {
+   272    53x          return [
+   273    53x              'property' => ErrorText::cut($property),
+   274    53x              'className' => $className,
+   275    53x              'expected' => $expected,
+   276    53x              'actual_type' => get_debug_type($value),
+   277    53x          ];
    278             }
    279
    280             /**
    281              * Safely append a mixed value to an array to satisfy Psalm.
    282              *
    283              * @param array<mixed> $array The target array
    284              * @param mixed        $value The value to append
    285              *
    286              * @psalm-suppress MixedAssignment
    287              */
    288             private function appendMixed(array &$array, mixed $value): void
    289             {
+   290    12x          $array[] = $value;
    291             }
    292
    293             /**
    294              * Safely assign a mixed value to an array to satisfy Psalm.
    295              *
    296              * @param array<string, mixed> $array The target array
    297              * @param string               $key   The array key
    298              * @param mixed                $value The value to assign
    299              *
    300              * @psalm-suppress MixedAssignment
    301              */
    302             private function assignMixed(array &$array, string $key, mixed $value): void
    303             {
+   304   566x          $array[$key] = $value;
    305             }
    306
    307             /**
    308              * Convert camelCase to snake_case.
    309              *
    310              * @param  string $input The camelCase string to convert
    311              * @return string The converted snake_case string
    312              */
    313             private function camelToSnakeCase(string $input): string
    314             {
+   315   561x          $result = preg_replace('/([a-z])([A-Z])/', '$1_$2', $input);
    316
+   317   561x          return strtolower($result ?? $input);
    318             }
    319
    320             /**
    321              * Create a collection instance with the given items.
    322              *
    323              * @template T of object
    324              *
    325              * @param class-string<T>          $className The fully qualified class name of the collection to create
    326              * @param array<int|string, mixed> $items     The items to populate the collection with
    327              *
    328              * @throws ClientThrowable          If the collection cannot be populated with items
    329              * @throws InvalidArgumentException If message translation parameters are invalid
    330              * @throws ReflectionException      If exception location capture fails
    331              * @throws ReflectionException      If the class cannot be reflected or instantiated
    332              *
    333              * @return T The created and populated collection instance
    334              */
    335             private function createCollectionInstance(string $className, array $items)
    336             {
+   337   505x          $reflection = new ReflectionClass($className);
+   338   505x          $constructor = $reflection->getConstructor();
    339
+   340   505x          if (null !== $constructor && 1 === $constructor->getNumberOfParameters()) {
+   341   505x              $parameters = $constructor->getParameters();
    342
+   343   505x              if (! isset($parameters[0])) {
    344                         throw SerializationError::InvalidItemType->exception(context: ['className' => $className, 'message' => 'Constructor parameter not found']);
    345                     }
+   346   505x              $param = $parameters[0];
+   347   505x              $paramType = $param->getType();
    348
+   349   505x              if ($paramType instanceof ReflectionNamedType && 'array' === $paramType->getName()) {
+   350   296x                  return $reflection->newInstance($items);
    351                     }
    352                 }
    353
+   354   505x          $instance = $reflection->newInstance();
    355
+   356   505x          if ($instance instanceof ArrayAccess) {
    357                     /** @var ArrayAccess<int|string, mixed>&T $arrayInstance */
+   358   505x              $arrayInstance = $instance;
    359
    360                     /** @var mixed $item */
+   361   505x              foreach ($items as $key => $item) {
+   362   383x                  $arrayInstance->offsetSet($key, $item);
    363                     }
    364                 } elseif ($reflection->hasMethod('add')) {
    365                     $addMethod = $reflection->getMethod('add');
    366                     $params = $addMethod->getParameters();
    367                     $paramCount = count($params);
    368
    369                     /** @var mixed $item */
    370                     foreach ($items as $key => $item) {
    371                         if (2 === $paramCount) {
    372                             // If add() accepts two parameters, pass both key and item
    373                             $addMethod->invoke($instance, $key, $item);
    374                         } else {
    375                             // Otherwise, just pass the item
    376                             $addMethod->invoke($instance, $item);
    377                         }
    378                     }
    379                 } else {
    380                     throw SerializationError::CouldNotAddItemsToCollection->exception(context: ['className' => $className]);
    381                 }
    382
+   383   505x          return $instance;
    384             }
    385
    386             /**
    387              * Create a data class instance.
    388              *
    389              * @template T of object
    390              *
    391              * @param array<string, mixed> $data      The validated data to use for object creation
    392              * @param class-string<T>      $className The fully qualified class name to instantiate
    393              *
    394              * @throws ClientThrowable          If object creation fails or required constructor parameters are missing
    395              * @throws InvalidArgumentException If message translation parameters are invalid
    396              * @throws ReflectionException      If exception location capture fails
    397              * @throws ReflectionException      If the class cannot be reflected or instantiated
    398              *
    399              * @return T The created and initialized object instance
    400              */
    401             private function createInstance(string $className, array $data): object
    402             {
+   403   601x          $reflection = new ReflectionClass($className);
    404
    405                 // Check if the class has a static fromArray method
+   406   601x          if ($reflection->hasMethod('fromArray') && $reflection->getMethod('fromArray')->isStatic()) {
+   407    22x              $method = $reflection->getMethod('fromArray');
    408
    409                     /** @var T */
+   410    22x              return $method->invoke(null, $data);
    411                 }
    412
+   413   600x          $constructor = $reflection->getConstructor();
    414
    415                 // If there's a constructor, try to use it with named parameters
+   416   600x          if (null !== $constructor) {
    417                     /** @var array<string, mixed> $params */
+   418   561x              $params = [];
    419
    420                     // Get schema if available to check for parameter mappings
+   421   561x              $schema = $this->schemas[$className] ?? SchemaRegistry::get($className);
+   422   561x              $parameterMappings = [];
    423
+   424   561x              if (null !== $schema) {
+   425   561x                  foreach ($schema->getProperties() as $schemaProperty) {
+   426   561x                      if (null !== $schemaProperty->parameterName) {
+   427   308x                          $parameterMappings[$schemaProperty->parameterName] = $schemaProperty->name;
    428                             }
    429                         }
    430                     }
    431
+   432   561x              foreach ($constructor->getParameters() as $parameter) {
+   433   561x                  $paramName = $parameter->getName();
+   434   561x                  $snakeCaseName = $this->camelToSnakeCase($paramName);
    435
    436                         // Check if there's a custom mapping for this parameter
+   437   561x                  $mappedFieldName = $parameterMappings[$paramName] ?? null;
    438
+   439   561x                  if (null !== $mappedFieldName && array_key_exists($mappedFieldName, $data)) {
    440                             // Use the mapped field name
    441                             /** @var mixed $transformedValue */
+   442   308x                      $transformedValue = $this->transformParameterValue($data[$mappedFieldName], $parameter);
    443
    444                             // Assign transformed parameter value to constructor params
+   445   308x                      $this->assignMixed($params, $paramName, $transformedValue);
+   446   560x                  } elseif (array_key_exists($paramName, $data)) {
    447                             /** @var mixed $transformedValue */
+   448   556x                      $transformedValue = $this->transformParameterValue($data[$paramName], $parameter);
    449
    450                             // Assign transformed parameter value to constructor params
+   451   556x                      $this->assignMixed($params, $paramName, $transformedValue);
+   452   483x                  } elseif (array_key_exists($snakeCaseName, $data)) {
    453                             /** @var mixed $transformedValue */
+   454   483x                      $transformedValue = $this->transformParameterValue($data[$snakeCaseName], $parameter);
    455
    456                             // Assign transformed parameter value to constructor params
+   457   482x                      $this->assignMixed($params, $paramName, $transformedValue);
    458                         } elseif ($parameter->isDefaultValueAvailable()) {
    459                             /** @var mixed $defaultValue */
    460                             $defaultValue = $parameter->getDefaultValue();
    461
    462                             // Assign default parameter value to constructor params
    463                             $this->assignMixed($params, $paramName, $defaultValue);
    464                         } else {
    465                             throw SerializationError::MissingRequiredConstructorParameter->exception(context: ['className' => $className, 'paramName' => $paramName]);
    466                         }
    467                     }
    468
+   469   561x              $instance = $reflection->newInstanceArgs($params);
    470                 } else {
    471                     // Create instance without constructor
+   472    40x              $instance = $reflection->newInstanceWithoutConstructor();
    473                 }
    474
    475                 // Set public properties (skip readonly properties)
    476                 /** @var mixed $value */
+   477   599x          foreach ($data as $name => $value) {
+   478   599x              if ($reflection->hasProperty($name)) {
+   479   594x                  $schemaProperty = $reflection->getProperty($name);
    480
+   481   594x                  if (! $schemaProperty->isReadOnly()) {
+   482    43x                      $schemaProperty->setValue($instance, $value);
    483                         }
    484                     }
    485                 }
    486
+   487   599x          return $instance;
    488             }
    489
    490             /**
    491              * Transform a parameter value to match the expected type.
    492              *
    493              * @param  mixed               $value     The raw value to transform
    494              * @param  ReflectionParameter $parameter The constructor parameter reflection for type information
    495              * @return mixed               The transformed value matching the expected parameter type
    496              */
    497             private function transformParameterValue(mixed $value, ReflectionParameter $parameter): mixed
    498             {
+   499   561x          $type = $parameter->getType();
    500
+   501   561x          if ($type instanceof ReflectionNamedType) {
+   502   561x              $typeName = $type->getName();
    503
    504                     // Handle enum types
+   505   561x              if (enum_exists($typeName) && is_string($value)) {
    506                         /** @var class-string<BackedEnum> $enumClass */
+   507   306x                  $enumClass = $typeName;
    508
+   509   306x                  return $enumClass::from($value);
    510                     }
    511
    512                     // Handle object types - convert empty arrays to stdClass
+   513   561x              if ('object' === $typeName && is_array($value)) {
+   514     9x                  return (object) $value;
    515                     }
    516                 }
    517
+   518   561x          return $value;
    519             }
    520
    521             /**
    522              * Transform string values with format handling.
    523              *
    524              * @param  mixed                         $value  The value to transform
    525              * @param  string|null                   $format Optional format specification
    526              * @return DateTimeImmutable|string|null The transformed string or date value
    527              */
    528             private function transformStringValue(mixed $value, ?string $format): null | DateTimeImmutable | string
    529             {
+   530   509x          if ('date' === $format) {
+   531     1x              if ($value instanceof DateTimeImmutable) {
    532                         return $value;
    533                     }
    534
+   535     1x              if (is_string($value)) {
+   536     1x                  $date = DateTimeImmutable::createFromFormat('Y-m-d', $value);
    537
+   538     1x                  if (false !== $date) {
+   539     1x                      return $date;
    540                         }
    541                     }
    542
    543                     return null;
    544                 }
    545
+   546   508x          if ('datetime' === $format) {
+   547    39x              if ($value instanceof DateTimeImmutable) {
    548                         return $value;
    549                     }
    550
+   551    39x              if (is_string($value)) {
    552                         try {
+   553    39x                      return new DateTimeImmutable($value);
    554                         } catch (Exception) {
    555                         }
    556                     }
    557
    558                     return null;
    559                 }
    560
+   561   503x          if (is_string($value)) {
+   562   503x              return $value;
    563                 }
    564
    565                 if (is_scalar($value) || (is_object($value) && method_exists($value, '__toString'))) {
    566                     return (string) $value;
    567                 }
    568
    569                 return '';
    570             }
    571
    572             /**
    573              * Transform a value to the correct type.
    574              *
    575              * @param  mixed                                          $value  The raw value to transform
    576              * @param  string                                         $type   The target type to transform to
    577              * @param  string|null                                    $format Optional format constraint for string types (for example 'date', 'datetime')
    578              * @return array<mixed>|bool|float|int|object|string|null The transformed value in the correct type
    579              */
    580             private function transformValue(mixed $value, string $type, ?string $format = null): mixed
    581             {
+   582   534x          return match ($type) {
+   583    36x              'integer' => is_int($value) ? $value : (is_numeric($value) ? (int) $value : 0),
+   584     2x              'number' => is_float($value) ? $value : (is_int($value) ? (float) $value : (float) 0),
+   585    35x              'boolean' => is_bool($value) ? $value : (bool) $value,
    586                     'array' => is_array($value) ? $value : [],
    587                     'object' => is_object($value) ? $value : (object) (is_array($value) ? $value : []),
    588                     'null' => null,
+   589   509x              'string' => $this->transformStringValue($value, $format),
+   590   534x              default => $this->transformStringValue($value, $format),
+   591   534x          };
    592             }
    593
    594             /**
    595              * Validate and transform a collection (direct array).
    596              *
    597              * @template T of object
    598              *
    599              * @param array<int|string, mixed>  $data      Array of items to validate and transform
    600              * @param CollectionSchemaInterface $schema    The collection schema defining validation rules
    601              * @param class-string<T>           $className The fully qualified class name of the collection to create
    602              *
    603              * @throws ClientThrowable          If validation fails or collection cannot be created
    604              * @throws InvalidArgumentException If message translation parameters are invalid
    605              * @throws ReflectionException      If exception location capture fails
    606              *
    607              * @return T The validated and populated collection instance
    608              */
    609             private function validateAndTransformCollection(array $data, CollectionSchemaInterface $schema, string $className): object
    610             {
    611                 /** @var array<mixed> $transformedItems */
+   612   511x          $transformedItems = [];
+   613   511x          $itemType = $schema->getItemType();
    614
    615                 /** @var class-string<T> $itemType */
    616
    617                 // Check if collection requires items
+   618   511x          if ($schema->requiresItems() && [] === $data) {
    619                     throw SerializationError::EmptyCollection->exception();
    620                 }
    621
    622                 // Validate each item in the array
    623                 /** @var array<mixed> $data */
    624                 /** @var mixed $item */
+   625   511x          foreach ($data as $key => $item) {
    626                     // Special handling for UsersListUser - API returns strings directly
+   627   389x              if (UsersListUser::class === $itemType && is_string($item)) {
    628                         $transformedItems[$key] = $this->validateAndTransform(['user' => $item], $itemType);
+   629   389x              } elseif (! is_array($item)) {
+   630     2x                  $context = self::mismatch(sprintf('[%s]', $key), $className, 'array', $item);
    631
+   632     2x                  throw SerializationError::InvalidItemType->exception(context: $context);
    633                     } else {
+   634   389x                  $transformedItems[$key] = $this->validateAndTransform($item, $itemType);
    635                     }
    636                 }
    637
+   638   505x          return $this->createCollectionInstance($className, $transformedItems);
    639             }
    640
    641             /**
    642              * Validate a value against a type.
    643              *
    644              * @param  mixed              $value  The value to validate
    645              * @param  string             $type   The expected type (string, integer, boolean, etc.)
    646              * @param  string|null        $format Optional format constraint: 'date' or 'datetime' for a string, or 'map'
    647              *                                    for an object whose keys may all be integers (such as `{"1": "a"}`)
    648              * @param  array<string>|null $enum   Optional array of allowed values for enumeration validation
    649              * @return bool               True if the value matches the expected type and constraints, false otherwise
    650              */
    651             private function validateType(mixed $value, string $type, ?string $format = null, ?array $enum = null): bool
    652             {
    653                 switch ($type) {
+   654   569x              case 'string':
+   655   527x                  if (! is_string($value) && ! $value instanceof DateTimeImmutable) {
+   656     9x                      return false;
    657                         }
    658
+   659   521x                  if ('date' === $format) {
+   660     3x                      return is_string($value) && false !== DateTimeImmutable::createFromFormat('Y-m-d', $value);
    661                         }
    662
+   663   518x                  if ('datetime' === $format) {
+   664    41x                      if (! is_string($value)) {
    665                                 return false;
    666                             }
    667
    668                             try {
+   669    41x                          new DateTimeImmutable($value);
+   670     3x                      } catch (Exception) {
+   671     3x                          return false;
    672                             }
    673
+   674    39x                      return true;
    675                         }
    676
+   677   511x                  if (null !== $enum) {
+   678    38x                      return in_array($value, $enum, true);
    679                         }
    680
+   681   508x                  return true;
    682
+   683   381x              case 'integer':
+   684    40x                  return is_int($value) || (is_string($value) && ctype_digit($value) && $value === (string) (int) $value);
    685
+   686   349x              case 'number':
+   687     9x                  return is_float($value) || is_int($value) || (is_string($value) && is_numeric($value));
    688
+   689   346x              case 'boolean':
+   690    36x                  return is_bool($value);
    691
+   692   327x              case 'array':
+   693    25x                  return is_array($value);
    694
+   695   303x              case 'object':
    696                         // Accept actual objects
+   697   303x                  if (is_object($value)) {
+   698   259x                      return true;
    699                         }
    700
    701                         // Accept arrays as objects (PHP's json_decode converts JSON objects to arrays)
    702                         // Empty objects {} in JSON become empty arrays [] in PHP
+   703    44x                  if (is_array($value)) {
+   704    44x                      if ('map' === $format) {
+   705    34x                          return true;
    706                             }
    707
    708                             // Empty array is valid for empty object
+   709    10x                      if ([] === $value) {
+   710     8x                          return true;
    711                             }
    712
    713                             // Check if it's an associative array (object-like)
+   714     2x                      foreach (array_keys($value) as $k) {
+   715     2x                          if (! is_int($k)) {
+   716     1x                              return true;
    717                                 }
    718                             }
    719
    720                             // Numeric arrays are not valid objects
+   721     1x                      return false;
    722                         }
    723
    724                         return false;
    725
    726                     case 'null':
    727                         return null === $value;
    728
    729                     default:
    730                         return false;
    731                 }
    732             }
    733         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

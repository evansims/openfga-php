[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Schemas](README.md) / `SchemaValidator.php`

# `src/Schemas/SchemaValidator.php`

**100.0%** of lines covered: 211 of 211.

[View on GitHub](https://github.com/evansims/openfga-php/blob/58d607d424188299c9373ade314102d3b89c2ff0/src/Schemas/SchemaValidator.php) at `58d607d`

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
     12         use OpenFGA\Exceptions\{ClientThrowable, ErrorText, SerializationError};
     13         use OpenFGA\Messages;
     14         use OpenFGA\Models\Collections\KeyedCollection;
     15         use OpenFGA\Models\UsersListUser;
     16         use OpenFGA\Translation\Translator;
     17         use Override;
     18         use ReflectionClass;
     19         use ReflectionException;
     20         use ReflectionNamedType;
     21         use ReflectionParameter;
     22         use ValueError;
     23
     24         use function array_key_exists;
     25         use function count;
     26         use function in_array;
     27         use function is_array;
     28         use function is_bool;
     29         use function is_float;
     30         use function is_int;
     31         use function is_numeric;
     32         use function is_object;
     33         use function is_scalar;
     34         use function is_string;
     35         use function method_exists;
     36         use function sprintf;
     37
     38         /**
     39          * Validates and transforms data according to registered JSON schemas.
     40          *
     41          * This validator ensures that API response data conforms to expected schemas
     42          * and transforms raw arrays into strongly typed model objects. It handles
     43          * nested objects, collections, and complex validation rules while providing
     44          * detailed error reporting for schema violations.
     45          *
     46          * @see SchemaValidatorInterface For the complete API specification
     47          */
     48         final class SchemaValidator implements SchemaValidatorInterface
     49         {
     50             /**
     51              * The validation service for separating validation from construction.
     52              */
     53             private readonly ValidationServiceInterface $validationService;
     54
     55             /**
     56              * @var array<string, SchemaInterface>
     57              */
     58             private array $schemas = [];
     59
     60             /**
     61              * Create a new schema validator instance.
     62              *
     63              * @param ValidationServiceInterface|null $validationService Optional validation service
     64              */
     65             public function __construct(?ValidationServiceInterface $validationService = null)
     66             {
+    67  1522x          $this->validationService = $validationService ?? new ValidationService;
     68             }
     69
     70             /**
     71              * @inheritDoc
     72              */
     73             #[Override]
     74             public function getSchemas(): array
     75             {
+    76     2x          return $this->schemas;
     77             }
     78
     79             /**
     80              * @inheritDoc
     81              */
     82             #[Override]
     83             public function registerSchema(SchemaInterface $schema): self
     84             {
+    85  1241x          $this->schemas[$schema->getClassName()] = $schema;
+    86  1241x          $this->validationService->registerSchema($schema);
     87
+    88  1241x          return $this;
     89             }
     90
     91             /**
     92              * @inheritDoc
     93              *
     94              * @throws InvalidArgumentException If message translation parameters are invalid
     95              * @throws ReflectionException      If exception location capture fails
     96              */
     97             #[Override]
     98             public function validateAndTransform(mixed $data, string $className): object
     99             {
+   100   654x          if (! is_array($data)) {
+   101     3x              $context = self::mismatch($className, $className, 'array', $data);
    102
+   103     3x              throw SerializationError::InvalidItemType->exception(context: $context);
    104                 }
    105
+   106   651x          if (! isset($this->schemas[$className])) {
+   107     2x              throw SerializationError::UndefinedItemType->exception(context: ['className' => $className]);
    108                 }
    109
+   110   649x          $schema = $this->schemas[$className];
    111
+   112   649x          if ($schema instanceof CollectionSchemaInterface) {
    113                     // Check if the collection expects data wrapped in a specific key
+   114   521x              $wrapperKey = $schema->getWrapperKey();
    115
+   116   521x              if (null !== $wrapperKey && array_key_exists($wrapperKey, $data)) {
+   117   184x                  if (! is_array($data[$wrapperKey])) {
+   118     1x                      $context = self::mismatch($wrapperKey, $className, 'array', $data[$wrapperKey]);
    119
+   120     1x                      throw SerializationError::InvalidItemType->exception(context: $context);
    121                         }
+   122   183x                  $data = $data[$wrapperKey];
    123                     }
    124
    125                     // Only convert to list for IndexedCollections, preserve keys for KeyedCollections
+   126   520x              if (! array_is_list($data) && ! is_subclass_of($className, KeyedCollection::class)) {
+   127    39x                  $data = array_values($data);
    128                     }
    129
+   130   520x              return $this->validateAndTransformCollection($data, $schema, $className);
    131                 }
    132
    133                 /** @var array<string, mixed> $transformedData */
+   134   648x          $transformedData = [];
    135
    136                 // Validate against schema
+   137   648x          foreach ($schema->getProperties() as $schemaProperty) {
+   138   648x              $name = $schemaProperty->name;
+   139   648x              $type = $schemaProperty->type;
+   140   648x              $required = $schemaProperty->required;
+   141   648x              $format = $schemaProperty->format;
+   142   648x              $enum = $schemaProperty->enum;
+   143   648x              $items = $schemaProperty->items;
+   144   648x              $propClassName = $schemaProperty->className;
    145
    146                     // Handle 'self' type - it's a recursive reference to the same class
+   147   648x              if ('self' === $type) {
    148                         $type = 'object';
    149                         $propClassName = $className;
    150                     }
    151
    152                     // Check if required property exists
+   153   648x              if (! isset($data[$name])) {
+   154   486x                  if ($required) {
+   155    16x                      $context = self::mismatch($name, $className, $schemaProperty->type, null);
    156
+   157    16x                      throw SerializationError::InvalidItemType->exception(context: $context);
    158                         }
    159
    160                         /** @var mixed $default */
+   161   476x                  $default = $schemaProperty->default;
    162
    163                         // Explicitly assign mixed default value to transformedData array
+   164   476x                  $this->assignMixed($transformedData, $name, $default);
    165
+   166   476x                  continue;
    167                     }
    168
    169                     /** @var mixed $value */
+   170   633x              $value = $data[$name];
    171
    172                     // Type validation (skip for object types with className as they're handled recursively)
+   173   633x              if (! ('object' === $type && null !== $propClassName) && ! $this->validateType($value, $type, $format, $enum)) {
+   174    21x                  $context = self::mismatch($name, $className, $schemaProperty->type, $value);
    175
+   176    21x                  throw SerializationError::InvalidItemType->exception(context: $context);
    177                     }
    178
    179                     // Handle nested objects and arrays
+   180   614x              if ('object' === $type && null !== $propClassName) {
+   181   531x                  if (! is_array($value)) {
+   182     2x                      $context = self::mismatch($name, $className, $type, $value);
    183
+   184     2x                      throw SerializationError::InvalidItemType->exception(context: $context);
    185                         }
    186
+   187   529x                  $transformedData[$name] = $this->validateAndTransform($value, $propClassName);
+   188   560x              } elseif ('object' === $type && null === $propClassName) {
    189                         // Plain object without specific class - accept as-is
+   190   302x                  $this->assignMixed($transformedData, $name, $value);
+   191   558x              } elseif ('array' === $type && null !== $items) {
+   192    25x                  $itemType = $items['type'] ?? null;
+   193    25x                  $itemClassName = $items['className'] ?? null;
    194
+   195    25x                  if (! is_array($value)) {
    196                             $context = self::mismatch($name, $className, $type, $value);
    197
    198                             throw SerializationError::InvalidItemType->exception(context: $context);
    199                         }
    200
    201                         /** @var array<int, mixed> $transformedArray */
+   202    25x                  $transformedArray = [];
    203
    204                         /** @var array<array-key, mixed> $value */
    205                         /** @var mixed $item */
+   206    25x                  foreach ($value as $index => $item) {
+   207    22x                      if ('object' === $itemType && null !== $itemClassName) {
+   208     9x                          if (! is_array($item)) {
+   209     3x                              $context = self::mismatch(sprintf('%s[%s]', $name, $index), $className, 'array', $item);
    210
+   211     3x                              throw SerializationError::InvalidItemType->exception(context: $context);
    212                                 }
    213
+   214     8x                          $transformedItem = $this->validateAndTransform($item, $itemClassName);
+   215     7x                          $transformedArray[] = $transformedItem;
    216                             } else {
+   217    13x                          $validationItemType = $itemType ?? 'mixed';
    218
+   219    13x                          if (! $this->validateType($item, $validationItemType, null, null)) {
+   220     5x                              $property = sprintf('%s[%s]', $name, $index);
+   221     5x                              $context = self::mismatch($property, $className, $validationItemType, $item);
    222
+   223     5x                              throw SerializationError::InvalidItemType->exception(context: $context);
    224                                 }
    225
    226                                 // Add validated item to array - type already validated above
+   227    12x                          $this->appendMixed($transformedArray, $item);
    228                             }
    229                         }
    230
+   231    15x                  $transformedData[$name] = $transformedArray;
    232                     } else {
    233                         // Ensure the type is one of the expected scalar values (object and array handled above)
+   234   544x                  $validTypes = ['string', 'integer', 'number', 'boolean', 'null'];
    235
+   236   544x                  if (! in_array($type, $validTypes, true)) {
    237                             $type = 'string'; // Default to string for unknown types
    238                         }
+   239   544x                  $transformedData[$name] = $this->transformValue($value, $type, $format);
    240                     }
    241                 }
    242
    243                 // Create data class instance using reflection
    244                 try {
+   245   611x              return $this->createInstance($className, $transformedData);
+   246     5x          } catch (InvalidArgumentException | ValueError $error) {
+   247     5x              $message = Translator::trans(Messages::SCHEMA_VALUE_NOT_ACCEPTED, ['className' => $className]);
+   248     5x              $context = [
+   249     5x                  'message' => $message,
+   250     5x                  'className' => $className,
+   251     5x                  'error' => ErrorText::cut($error->getMessage()),
+   252     5x              ];
    253
+   254     5x              throw SerializationError::InvalidItemType->exception(context: $context);
    255                 }
    256             }
    257
    258             /**
    259              * Build the context of an InvalidItemType exception, with every key its message uses.
    260              *
    261              * The property can hold a key the server chose, so its control characters are escaped and it is cut to 8 KiB.
    262              *
    263              * @param  string                $property  The property, index or key of the value, such as 'data[2]'
    264              * @param  string                $className The class being read, such as `AuthorizationModel::class`
    265              * @param  string                $expected  The type the value should have, such as 'array'
    266              * @param  mixed                 $value     The value read, whose type the message names
    267              * @return array<string, string> The context for SerializationError::InvalidItemType
    268              */
    269             private static function mismatch(string $property, string $className, string $expected, mixed $value): array
    270             {
+   271    53x          return [
+   272    53x              'property' => ErrorText::cut($property),
+   273    53x              'className' => $className,
+   274    53x              'expected' => $expected,
+   275    53x              'actual_type' => get_debug_type($value),
+   276    53x          ];
    277             }
    278
    279             /**
    280              * Safely append a mixed value to an array to satisfy Psalm.
    281              *
    282              * @param array<mixed> $array The target array
    283              * @param mixed        $value The value to append
    284              *
    285              * @psalm-suppress MixedAssignment
    286              */
    287             private function appendMixed(array &$array, mixed $value): void
    288             {
+   289    12x          $array[] = $value;
    290             }
    291
    292             /**
    293              * Safely assign a mixed value to an array to satisfy Psalm.
    294              *
    295              * @param array<string, mixed> $array The target array
    296              * @param string               $key   The array key
    297              * @param mixed                $value The value to assign
    298              *
    299              * @psalm-suppress MixedAssignment
    300              */
    301             private function assignMixed(array &$array, string $key, mixed $value): void
    302             {
+   303   576x          $array[$key] = $value;
    304             }
    305
    306             /**
    307              * Convert camelCase to snake_case.
    308              *
    309              * @param  string $input The camelCase string to convert
    310              * @return string The converted snake_case string
    311              */
    312             private function camelToSnakeCase(string $input): string
    313             {
+   314   571x          $result = preg_replace('/([a-z])([A-Z])/', '$1_$2', $input);
    315
+   316   571x          return strtolower($result ?? $input);
    317             }
    318
    319             /**
    320              * Create a collection instance with the given items.
    321              *
    322              * @template T of object
    323              *
    324              * @param class-string<T>          $className The fully qualified class name of the collection to create
    325              * @param array<int|string, mixed> $items     The items to populate the collection with
    326              *
    327              * @throws ClientThrowable          If the collection cannot be populated with items
    328              * @throws InvalidArgumentException If message translation parameters are invalid
    329              * @throws ReflectionException      If exception location capture fails
    330              * @throws ReflectionException      If the class cannot be reflected or instantiated
    331              *
    332              * @return T The created and populated collection instance
    333              */
    334             private function createCollectionInstance(string $className, array $items)
    335             {
+   336   514x          $reflection = new ReflectionClass($className);
+   337   514x          $constructor = $reflection->getConstructor();
    338
+   339   514x          if (null !== $constructor && 1 === $constructor->getNumberOfParameters()) {
+   340   514x              $parameters = $constructor->getParameters();
    341
+   342   514x              if (! isset($parameters[0])) {
    343                         throw SerializationError::InvalidItemType->exception(context: ['className' => $className, 'message' => 'Constructor parameter not found']);
    344                     }
+   345   514x              $param = $parameters[0];
+   346   514x              $paramType = $param->getType();
    347
+   348   514x              if ($paramType instanceof ReflectionNamedType && 'array' === $paramType->getName()) {
+   349   296x                  return $reflection->newInstance($items);
    350                     }
    351                 }
    352
+   353   514x          $instance = $reflection->newInstance();
    354
+   355   514x          if ($instance instanceof ArrayAccess) {
    356                     /** @var ArrayAccess<int|string, mixed>&T $arrayInstance */
+   357   514x              $arrayInstance = $instance;
    358
    359                     /** @var mixed $item */
+   360   514x              foreach ($items as $key => $item) {
+   361   383x                  $arrayInstance->offsetSet($key, $item);
    362                     }
    363                 } elseif ($reflection->hasMethod('add')) {
    364                     $addMethod = $reflection->getMethod('add');
    365                     $params = $addMethod->getParameters();
    366                     $paramCount = count($params);
    367
    368                     /** @var mixed $item */
    369                     foreach ($items as $key => $item) {
    370                         if (2 === $paramCount) {
    371                             // If add() accepts two parameters, pass both key and item
    372                             $addMethod->invoke($instance, $key, $item);
    373                         } else {
    374                             // Otherwise, just pass the item
    375                             $addMethod->invoke($instance, $item);
    376                         }
    377                     }
    378                 } else {
    379                     throw SerializationError::CouldNotAddItemsToCollection->exception(context: ['className' => $className]);
    380                 }
    381
+   382   514x          return $instance;
    383             }
    384
    385             /**
    386              * Create a data class instance.
    387              *
    388              * @template T of object
    389              *
    390              * @param array<string, mixed> $data      The validated data to use for object creation
    391              * @param class-string<T>      $className The fully qualified class name to instantiate
    392              *
    393              * @throws ClientThrowable          If object creation fails or required constructor parameters are missing
    394              * @throws InvalidArgumentException If message translation parameters are invalid
    395              * @throws ReflectionException      If exception location capture fails
    396              * @throws ReflectionException      If the class cannot be reflected or instantiated
    397              *
    398              * @return T The created and initialized object instance
    399              */
    400             private function createInstance(string $className, array $data): object
    401             {
+   402   611x          $reflection = new ReflectionClass($className);
    403
    404                 // Check if the class has a static fromArray method
+   405   611x          if ($reflection->hasMethod('fromArray') && $reflection->getMethod('fromArray')->isStatic()) {
+   406    22x              $method = $reflection->getMethod('fromArray');
    407
    408                     /** @var T */
+   409    22x              return $method->invoke(null, $data);
    410                 }
    411
+   412   610x          $constructor = $reflection->getConstructor();
    413
    414                 // If there's a constructor, try to use it with named parameters
+   415   610x          if (null !== $constructor) {
    416                     /** @var array<string, mixed> $params */
+   417   571x              $params = [];
    418
    419                     // Get schema if available to check for parameter mappings
+   420   571x              $schema = $this->schemas[$className] ?? SchemaRegistry::get($className);
+   421   571x              $parameterMappings = [];
    422
+   423   571x              if (null !== $schema) {
+   424   571x                  foreach ($schema->getProperties() as $schemaProperty) {
+   425   571x                      if (null !== $schemaProperty->parameterName) {
+   426   308x                          $parameterMappings[$schemaProperty->parameterName] = $schemaProperty->name;
    427                             }
    428                         }
    429                     }
    430
+   431   571x              foreach ($constructor->getParameters() as $parameter) {
+   432   571x                  $paramName = $parameter->getName();
+   433   571x                  $snakeCaseName = $this->camelToSnakeCase($paramName);
    434
    435                         // Check if there's a custom mapping for this parameter
+   436   571x                  $mappedFieldName = $parameterMappings[$paramName] ?? null;
    437
+   438   571x                  if (null !== $mappedFieldName && array_key_exists($mappedFieldName, $data)) {
    439                             // Use the mapped field name
    440                             /** @var mixed $transformedValue */
+   441   308x                      $transformedValue = $this->transformParameterValue($data[$mappedFieldName], $parameter);
    442
    443                             // Assign transformed parameter value to constructor params
+   444   308x                      $this->assignMixed($params, $paramName, $transformedValue);
+   445   570x                  } elseif (array_key_exists($paramName, $data)) {
    446                             /** @var mixed $transformedValue */
+   447   566x                      $transformedValue = $this->transformParameterValue($data[$paramName], $parameter);
    448
    449                             // Assign transformed parameter value to constructor params
+   450   566x                      $this->assignMixed($params, $paramName, $transformedValue);
+   451   492x                  } elseif (array_key_exists($snakeCaseName, $data)) {
    452                             /** @var mixed $transformedValue */
+   453   492x                      $transformedValue = $this->transformParameterValue($data[$snakeCaseName], $parameter);
    454
    455                             // Assign transformed parameter value to constructor params
+   456   491x                      $this->assignMixed($params, $paramName, $transformedValue);
    457                         } elseif ($parameter->isDefaultValueAvailable()) {
    458                             /** @var mixed $defaultValue */
    459                             $defaultValue = $parameter->getDefaultValue();
    460
    461                             // Assign default parameter value to constructor params
    462                             $this->assignMixed($params, $paramName, $defaultValue);
    463                         } else {
    464                             throw SerializationError::MissingRequiredConstructorParameter->exception(context: ['className' => $className, 'paramName' => $paramName]);
    465                         }
    466                     }
    467
+   468   571x              $instance = $reflection->newInstanceArgs($params);
    469                 } else {
    470                     // Create instance without constructor
+   471    40x              $instance = $reflection->newInstanceWithoutConstructor();
    472                 }
    473
    474                 // Set public properties (skip readonly properties)
    475                 /** @var mixed $value */
+   476   609x          foreach ($data as $name => $value) {
+   477   609x              if ($reflection->hasProperty($name)) {
+   478   604x                  $schemaProperty = $reflection->getProperty($name);
    479
+   480   604x                  if (! $schemaProperty->isReadOnly()) {
+   481    43x                      $schemaProperty->setValue($instance, $value);
    482                         }
    483                     }
    484                 }
    485
+   486   609x          return $instance;
    487             }
    488
    489             /**
    490              * Transform a parameter value to match the expected type.
    491              *
    492              * @param  mixed               $value     The raw value to transform
    493              * @param  ReflectionParameter $parameter The constructor parameter reflection for type information
    494              * @return mixed               The transformed value matching the expected parameter type
    495              */
    496             private function transformParameterValue(mixed $value, ReflectionParameter $parameter): mixed
    497             {
+   498   571x          $type = $parameter->getType();
    499
+   500   571x          if ($type instanceof ReflectionNamedType) {
+   501   571x              $typeName = $type->getName();
    502
    503                     // Handle enum types
+   504   571x              if (enum_exists($typeName) && is_string($value)) {
    505                         /** @var class-string<BackedEnum> $enumClass */
+   506   306x                  $enumClass = $typeName;
    507
+   508   306x                  return $enumClass::from($value);
    509                     }
    510
    511                     // Handle object types - convert empty arrays to stdClass
+   512   571x              if ('object' === $typeName && is_array($value)) {
+   513     9x                  return (object) $value;
    514                     }
    515                 }
    516
+   517   571x          return $value;
    518             }
    519
    520             /**
    521              * Transform string values with format handling.
    522              *
    523              * @param  mixed                         $value  The value to transform
    524              * @param  string|null                   $format Optional format specification
    525              * @return DateTimeImmutable|string|null The transformed string or date value
    526              */
    527             private function transformStringValue(mixed $value, ?string $format): null | DateTimeImmutable | string
    528             {
+   529   518x          if ('date' === $format) {
+   530     1x              if ($value instanceof DateTimeImmutable) {
    531                         return $value;
    532                     }
    533
+   534     1x              if (is_string($value)) {
+   535     1x                  $date = DateTimeImmutable::createFromFormat('Y-m-d', $value);
    536
+   537     1x                  if (false !== $date) {
+   538     1x                      return $date;
    539                         }
    540                     }
    541
    542                     return null;
    543                 }
    544
+   545   517x          if ('datetime' === $format) {
+   546    39x              if ($value instanceof DateTimeImmutable) {
    547                         return $value;
    548                     }
    549
+   550    39x              if (is_string($value)) {
    551                         try {
+   552    39x                      return new DateTimeImmutable($value);
    553                         } catch (Exception) {
    554                         }
    555                     }
    556
    557                     return null;
    558                 }
    559
+   560   512x          if (is_string($value)) {
+   561   512x              return $value;
    562                 }
    563
    564                 if (is_scalar($value) || (is_object($value) && method_exists($value, '__toString'))) {
    565                     return (string) $value;
    566                 }
    567
    568                 return '';
    569             }
    570
    571             /**
    572              * Transform a value to the correct type.
    573              *
    574              * @param  mixed                                          $value  The raw value to transform
    575              * @param  string                                         $type   The target type to transform to
    576              * @param  string|null                                    $format Optional format constraint for string types (for example 'date', 'datetime')
    577              * @return array<mixed>|bool|float|int|object|string|null The transformed value in the correct type
    578              */
    579             private function transformValue(mixed $value, string $type, ?string $format = null): mixed
    580             {
+   581   544x          return match ($type) {
+   582    36x              'integer' => is_int($value) ? $value : (is_numeric($value) ? (int) $value : 0),
+   583     2x              'number' => is_float($value) ? $value : (is_int($value) ? (float) $value : (float) 0),
+   584    36x              'boolean' => is_bool($value) ? $value : (bool) $value,
    585                     'array' => is_array($value) ? $value : [],
    586                     'object' => is_object($value) ? $value : (object) (is_array($value) ? $value : []),
    587                     'null' => null,
+   588   518x              'string' => $this->transformStringValue($value, $format),
+   589   544x              default => $this->transformStringValue($value, $format),
+   590   544x          };
    591             }
    592
    593             /**
    594              * Validate and transform a collection (direct array).
    595              *
    596              * @template T of object
    597              *
    598              * @param array<int|string, mixed>  $data      Array of items to validate and transform
    599              * @param CollectionSchemaInterface $schema    The collection schema defining validation rules
    600              * @param class-string<T>           $className The fully qualified class name of the collection to create
    601              *
    602              * @throws ClientThrowable          If validation fails or collection cannot be created
    603              * @throws InvalidArgumentException If message translation parameters are invalid
    604              * @throws ReflectionException      If exception location capture fails
    605              *
    606              * @return T The validated and populated collection instance
    607              */
    608             private function validateAndTransformCollection(array $data, CollectionSchemaInterface $schema, string $className): object
    609             {
    610                 /** @var array<mixed> $transformedItems */
+   611   520x          $transformedItems = [];
+   612   520x          $itemType = $schema->getItemType();
    613
    614                 /** @var class-string<T> $itemType */
    615
    616                 // Check if collection requires items
+   617   520x          if ($schema->requiresItems() && [] === $data) {
    618                     throw SerializationError::EmptyCollection->exception();
    619                 }
    620
    621                 // Validate each item in the array
    622                 /** @var array<mixed> $data */
    623                 /** @var mixed $item */
+   624   520x          foreach ($data as $key => $item) {
    625                     // Special handling for UsersListUser - API returns strings directly
+   626   389x              if (UsersListUser::class === $itemType && is_string($item)) {
    627                         $transformedItems[$key] = $this->validateAndTransform(['user' => $item], $itemType);
+   628   389x              } elseif (! is_array($item)) {
+   629     2x                  $context = self::mismatch(sprintf('[%s]', $key), $className, 'array', $item);
    630
+   631     2x                  throw SerializationError::InvalidItemType->exception(context: $context);
    632                     } else {
+   633   389x                  $transformedItems[$key] = $this->validateAndTransform($item, $itemType);
    634                     }
    635                 }
    636
+   637   514x          return $this->createCollectionInstance($className, $transformedItems);
    638             }
    639
    640             /**
    641              * Validate a value against a type.
    642              *
    643              * @param  mixed              $value  The value to validate
    644              * @param  string             $type   The expected type (string, integer, boolean, etc.)
    645              * @param  string|null        $format Optional format constraint: 'date' or 'datetime' for a string, or 'map'
    646              *                                    for an object whose keys may all be integers (such as `{"1": "a"}`)
    647              * @param  array<string>|null $enum   Optional array of allowed values for enumeration validation
    648              * @return bool               True if the value matches the expected type and constraints, false otherwise
    649              */
    650             private function validateType(mixed $value, string $type, ?string $format = null, ?array $enum = null): bool
    651             {
    652                 switch ($type) {
+   653   579x              case 'string':
+   654   536x                  if (! is_string($value) && ! $value instanceof DateTimeImmutable) {
+   655     9x                      return false;
    656                         }
    657
+   658   530x                  if ('date' === $format) {
+   659     3x                      return is_string($value) && false !== DateTimeImmutable::createFromFormat('Y-m-d', $value);
    660                         }
    661
+   662   527x                  if ('datetime' === $format) {
+   663    41x                      if (! is_string($value)) {
    664                                 return false;
    665                             }
    666
    667                             try {
+   668    41x                          new DateTimeImmutable($value);
+   669     3x                      } catch (Exception) {
+   670     3x                          return false;
    671                             }
    672
+   673    39x                      return true;
    674                         }
    675
+   676   520x                  if (null !== $enum) {
+   677    38x                      return in_array($value, $enum, true);
    678                         }
    679
+   680   517x                  return true;
    681
+   682   382x              case 'integer':
+   683    40x                  return is_int($value) || (is_string($value) && ctype_digit($value) && $value === (string) (int) $value);
    684
+   685   350x              case 'number':
+   686     9x                  return is_float($value) || is_int($value) || (is_string($value) && is_numeric($value));
    687
+   688   347x              case 'boolean':
+   689    37x                  return is_bool($value);
    690
+   691   327x              case 'array':
+   692    25x                  return is_array($value);
    693
+   694   303x              case 'object':
    695                         // Accept actual objects
+   696   303x                  if (is_object($value)) {
+   697   259x                      return true;
    698                         }
    699
    700                         // Accept arrays as objects (PHP's json_decode converts JSON objects to arrays)
    701                         // Empty objects {} in JSON become empty arrays [] in PHP
+   702    44x                  if (is_array($value)) {
+   703    44x                      if ('map' === $format) {
+   704    34x                          return true;
    705                             }
    706
    707                             // Empty array is valid for empty object
+   708    10x                      if ([] === $value) {
+   709     8x                          return true;
    710                             }
    711
    712                             // Check if it's an associative array (object-like)
+   713     2x                      foreach (array_keys($value) as $k) {
+   714     2x                          if (! is_int($k)) {
+   715     1x                              return true;
    716                                 }
    717                             }
    718
    719                             // Numeric arrays are not valid objects
+   720     1x                      return false;
    721                         }
    722
    723                         return false;
    724
    725                     case 'null':
    726                         return null === $value;
    727
    728                     default:
    729                         return false;
    730                 }
    731             }
    732         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

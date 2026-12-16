[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [Models](../README.md) / [Enums](README.md) / `TypeName.php`

# `src/Models/Enums/TypeName.php`

**100.0%** of lines covered: 38 of 38.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Models/Enums/TypeName.php) at `47f6198`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Models\Enums;
      6
      7         /**
      8          * Data types supported in OpenFGA condition parameters.
      9          *
     10          * This enum defines the available data types that can be used for parameters
     11          * in OpenFGA authorization model conditions. These types enable type-safe
     12          * evaluation of conditional logic within authorization rules.
     13          *
     14          * @see https://openfga.dev/docs/modeling/conditions OpenFGA Conditions Documentation
     15          */
     16         enum TypeName: string
     17         {
     18             /**
     19              * Any type - accepts values of any supported data type.
     20              *
     21              * This type provides maximum flexibility by accepting any value,
     22              * useful for generic parameters or when the exact type is determined at runtime.
     23              */
     24             case ANY = 'TYPE_NAME_ANY';
     25
     26             /**
     27              * Boolean type for true/false values.
     28              *
     29              * Used for parameters that represent binary states or flags
     30              * in authorization conditions.
     31              */
     32             case BOOL = 'TYPE_NAME_BOOL';
     33
     34             /**
     35              * Double-precision floating-point number type.
     36              *
     37              * Used for parameters that require decimal precision,
     38              * such as monetary amounts or scientific calculations.
     39              */
     40             case DOUBLE = 'TYPE_NAME_DOUBLE';
     41
     42             /**
     43              * Duration type for time spans.
     44              *
     45              * Used for parameters representing periods of time,
     46              * such as session timeouts or validity periods.
     47              */
     48             case DURATION = 'TYPE_NAME_DURATION';
     49
     50             /**
     51              * Signed integer type for whole numbers.
     52              *
     53              * Used for parameters that represent counts, IDs,
     54              * or other whole number values that can be negative.
     55              */
     56             case INT = 'TYPE_NAME_INT';
     57
     58             /**
     59              * IP address type for network addresses.
     60              *
     61              * Used for parameters representing IPv4 or IPv6 addresses
     62              * in network-based authorization conditions.
     63              */
     64             case IPADDRESS = 'TYPE_NAME_IPADDRESS';
     65
     66             /**
     67              * List type for ordered collections of values.
     68              *
     69              * Used for parameters that contain multiple values
     70              * of the same or different types in a specific order.
     71              */
     72             case LIST = 'TYPE_NAME_LIST';
     73
     74             /**
     75              * Map type for key-value collections.
     76              *
     77              * Used for parameters that represent associative arrays
     78              * or dictionary-like structures with named properties.
     79              */
     80             case MAP = 'TYPE_NAME_MAP';
     81
     82             /**
     83              * String type for textual data.
     84              *
     85              * Used for parameters containing text values such as
     86              * names, descriptions, or other string-based identifiers.
     87              */
     88             case STRING = 'TYPE_NAME_STRING';
     89
     90             /**
     91              * Timestamp type for specific points in time.
     92              *
     93              * Used for parameters representing exact moments,
     94              * such as creation dates or expiration times.
     95              */
     96             case TIMESTAMP = 'TYPE_NAME_TIMESTAMP';
     97
     98             /**
     99              * Unsigned integer type for non-negative whole numbers.
    100              *
    101              * Used for parameters that represent counts, sizes,
    102              * or other whole number values that cannot be negative.
    103              */
    104             case UINT = 'TYPE_NAME_UINT';
    105
    106             /**
    107              * Unspecified type - type is not explicitly defined.
    108              *
    109              * Used when the parameter type is determined by context
    110              * or when type checking is deferred to runtime.
    111              */
    112             case UNSPECIFIED = 'TYPE_NAME_UNSPECIFIED';
    113
    114             /**
    115              * Get the corresponding PHP type for this OpenFGA type.
    116              *
    117              * Returns the equivalent PHP type name that would be used
    118              * for values of this type in PHP code.
    119              *
    120              * @return string The PHP type name
    121              */
    122             public function getPhpType(): string
    123             {
+   124    12x          return match ($this) {
+   125    12x              self::BOOL => 'bool',
+   126    11x              self::INT => 'int',
+   127    11x              self::UINT => 'int',
+   128    10x              self::DOUBLE => 'float',
+   129     8x              self::STRING => 'string',
+   130     8x              self::LIST => 'array',
+   131     8x              self::MAP => 'array',
+   132     7x              self::DURATION => 'string',
+   133     7x              self::TIMESTAMP => 'string',
+   134     6x              self::IPADDRESS => 'string',
+   135     5x              self::ANY => 'mixed',
+   136    12x              self::UNSPECIFIED => 'mixed',
+   137    12x          };
    138             }
    139
    140             /**
    141              * Check if this type represents a collection of values.
    142              *
    143              * Useful for determining if iteration or collection-specific
    144              * operations can be performed on parameters of this type.
    145              *
    146              * @return bool True if the type is a collection, false otherwise
    147              */
    148             public function isCollection(): bool
    149             {
+   150    16x          return match ($this) {
+   151    16x              self::LIST, self::MAP => true,
+   152    16x              self::ANY, self::BOOL, self::DOUBLE, self::DURATION,
+   153    16x              self::INT, self::IPADDRESS, self::STRING, self::TIMESTAMP,
+   154    16x              self::UINT, self::UNSPECIFIED => false,
+   155    16x          };
    156             }
    157
    158             /**
    159              * Check if this type accepts flexible or dynamic values.
    160              *
    161              * Useful for determining if runtime type checking is needed
    162              * or if strict type validation can be bypassed.
    163              *
    164              * @return bool True if the type is flexible, false otherwise
    165              */
    166             public function isFlexible(): bool
    167             {
+   168     6x          return match ($this) {
+   169     6x              self::ANY, self::UNSPECIFIED => true,
+   170     6x              self::BOOL, self::DOUBLE, self::DURATION, self::INT,
+   171     6x              self::IPADDRESS, self::LIST, self::MAP, self::STRING,
+   172     6x              self::TIMESTAMP, self::UINT => false,
+   173     6x          };
    174             }
    175
    176             /**
    177              * Check if this type represents a numeric value.
    178              *
    179              * Useful for validation and type checking in condition parameter
    180              * processing where numeric operations are involved.
    181              *
    182              * @return bool True if the type is numeric, false otherwise
    183              */
    184             public function isNumeric(): bool
    185             {
+   186     8x          return match ($this) {
+   187     8x              self::INT, self::UINT, self::DOUBLE => true,
+   188     8x              self::ANY, self::BOOL, self::DURATION, self::IPADDRESS,
+   189     8x              self::LIST, self::MAP, self::STRING, self::TIMESTAMP,
+   190     8x              self::UNSPECIFIED => false,
+   191     8x          };
    192             }
    193
    194             /**
    195              * Check if this type represents a temporal value.
    196              *
    197              * Useful for determining if time-based operations can be
    198              * performed on parameters of this type.
    199              *
    200              * @return bool True if the type is temporal, false otherwise
    201              */
    202             public function isTemporal(): bool
    203             {
+   204     8x          return match ($this) {
+   205     8x              self::DURATION, self::TIMESTAMP => true,
+   206     8x              self::ANY, self::BOOL, self::DOUBLE, self::INT,
+   207     8x              self::IPADDRESS, self::LIST, self::MAP, self::STRING,
+   208     8x              self::UINT, self::UNSPECIFIED => false,
+   209     8x          };
    210             }
    211         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

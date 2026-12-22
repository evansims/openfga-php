[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Schemas](README.md) / `SchemaProperty.php`

# `src/Schemas/SchemaProperty.php`

**100.0%** of lines covered: 10 of 10.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Schemas/SchemaProperty.php) at `693d5ea`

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
      7         use Override;
      8
      9         /**
     10          * Represents a single property definition within a schema.
     11          *
     12          * This class defines the validation rules, type information, and metadata for
     13          * individual properties of OpenFGA model objects. Each property specifies how
     14          * a field should be validated, transformed, and mapped during object creation.
     15          *
     16          * Properties support various data types including primitives (string, int, bool),
     17          * complex objects, arrays, and collections, with optional validation constraints
     18          * such as required status, default values, format restrictions, and enumeration
     19          * limits.
     20          */
     21         final readonly class SchemaProperty implements SchemaPropertyInterface
     22         {
     23             /**
     24              * Create a new schema property definition.
     25              *
     26              * @param string                                             $name          The property name as it appears in the data
     27              * @param string                                             $type          The data type (string, integer, boolean, array, object, etc.)
     28              * @param bool                                               $required      Whether this property is required for validation
     29              * @param mixed                                              $default       Default value to use when property is missing (for optional properties)
     30              * @param string|null                                        $format        Additional format constraint:
     31              *                                                                          'date' (such as `2024-01-31`) or
     32              *                                                                          'datetime' for a string; 'map' for an
     33              *                                                                          object, which then also accepts an array
     34              *                                                                          whose keys are all integers, because a
     35              *                                                                          decoded JSON object with numeric keys,
     36              *                                                                          such as `{"1": "a"}`, cannot be told
     37              *                                                                          from a list
     38              * @param array<string>|null                                 $enum          Array of allowed values for enumeration validation
     39              * @param array{type: string, className?: class-string}|null $items         Type specification for array items (when type is 'array')
     40              * @param class-string|null                                  $className     Fully qualified class name for object types
     41              * @param string|null                                        $parameterName Alternative parameter name for constructor mapping
     42              */
     43             public function __construct(
     44                 public string $name,
     45                 public string $type,
     46                 public bool $required = false,
     47                 public mixed $default = null,
     48                 public ?string $format = null,
     49                 public ?array $enum = null,
     50                 public ?array $items = null,
     51                 public ?string $className = null,
     52                 public ?string $parameterName = null,
     53             ) {
+    54   177x      }
     55
     56             /**
     57              * @inheritDoc
     58              */
     59             #[Override]
     60             public function getClassName(): ?string
     61             {
+    62     7x          return $this->className;
     63             }
     64
     65             /**
     66              * @inheritDoc
     67              */
     68             #[Override]
     69             public function getDefault(): mixed
     70             {
+    71     9x          return $this->default;
     72             }
     73
     74             /**
     75              * @inheritDoc
     76              */
     77             #[Override]
     78             public function getEnum(): ?array
     79             {
+    80    25x          return $this->enum;
     81             }
     82
     83             /**
     84              * @inheritDoc
     85              */
     86             #[Override]
     87             public function getFormat(): ?string
     88             {
+    89    25x          return $this->format;
     90             }
     91
     92             /**
     93              * @inheritDoc
     94              */
     95             #[Override]
     96             public function getItems(): ?array
     97             {
+    98     9x          return $this->items;
     99             }
    100
    101             /**
    102              * @inheritDoc
    103              */
    104             #[Override]
    105             public function getName(): string
    106             {
+   107    17x          return $this->name;
    108             }
    109
    110             /**
    111              * @inheritDoc
    112              */
    113             #[Override]
    114             public function getParameterName(): ?string
    115             {
+   116     2x          return $this->parameterName;
    117             }
    118
    119             /**
    120              * @inheritDoc
    121              */
    122             #[Override]
    123             public function getType(): string
    124             {
+   125    29x          return $this->type;
    126             }
    127
    128             /**
    129              * @inheritDoc
    130              */
    131             #[Override]
    132             public function isRequired(): bool
    133             {
+   134    16x          return $this->required;
    135             }
    136         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

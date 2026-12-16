[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Schemas](README.md) / `SchemaBuilder.php`

# `src/Schemas/SchemaBuilder.php`

**100.0%** of lines covered: 65 of 65.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Schemas/SchemaBuilder.php) at `47f6198`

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
     10          * Fluent builder for creating JSON schemas for data validation and transformation.
     11          *
     12          * This builder provides a fluent API for defining validation schemas for model classes,
     13          * supporting various data types, formats, and validation constraints. It's used internally
     14          * by the SDK to validate API responses and ensure data integrity.
     15          *
     16          * @see SchemaBuilderInterface For the complete API specification
     17          */
     18         final class SchemaBuilder implements SchemaBuilderInterface
     19         {
     20             /**
     21              * @var array<SchemaProperty>
     22              */
     23             private array $properties = [];
     24
     25             /**
     26              * Create a new schema builder for the specified class.
     27              *
     28              * @param class-string $className The fully qualified class name to build a schema for
     29              */
     30             public function __construct(
     31                 private readonly string $className,
     32             ) {
+    33    83x      }
     34
     35             /**
     36              * @inheritDoc
     37              */
     38             #[Override]
     39             public function array(string $name, array $items, bool $required = false, mixed $default = null): self
     40             {
+    41    21x          $this->properties[] = new SchemaProperty(
+    42    21x              name: $name,
+    43    21x              type: 'array',
+    44    21x              required: $required,
+    45    21x              default: $default,
+    46    21x              items: $items,
+    47    21x          );
     48
+    49    21x          return $this;
     50             }
     51
     52             /**
     53              * @inheritDoc
     54              */
     55             #[Override]
     56             public function boolean(string $name, bool $required = false, mixed $default = null): self
     57             {
+    58     4x          $this->properties[] = new SchemaProperty(
+    59     4x              name: $name,
+    60     4x              type: 'boolean',
+    61     4x              required: $required,
+    62     4x              default: $default,
+    63     4x          );
     64
+    65     4x          return $this;
     66             }
     67
     68             /**
     69              * @inheritDoc
     70              */
     71             #[Override]
     72             public function date(string $name, bool $required = false, mixed $default = null): self
     73             {
+    74     2x          $this->properties[] = new SchemaProperty(
+    75     2x              name: $name,
+    76     2x              type: 'string',
+    77     2x              format: 'date',
+    78     2x              required: $required,
+    79     2x              default: $default,
+    80     2x          );
     81
+    82     2x          return $this;
     83             }
     84
     85             /**
     86              * @inheritDoc
     87              */
     88             #[Override]
     89             public function datetime(string $name, bool $required = false, mixed $default = null): self
     90             {
+    91     3x          $this->properties[] = new SchemaProperty(
+    92     3x              name: $name,
+    93     3x              type: 'string',
+    94     3x              format: 'datetime',
+    95     3x              required: $required,
+    96     3x              default: $default,
+    97     3x          );
     98
+    99     3x          return $this;
    100             }
    101
    102             /**
    103              * @inheritDoc
    104              */
    105             #[Override]
    106             public function integer(string $name, bool $required = false, mixed $default = null): self
    107             {
+   108    27x          $this->properties[] = new SchemaProperty(
+   109    27x              name: $name,
+   110    27x              type: 'integer',
+   111    27x              required: $required,
+   112    27x              default: $default,
+   113    27x          );
    114
+   115    27x          return $this;
    116             }
    117
    118             /**
    119              * @inheritDoc
    120              */
    121             #[Override]
    122             public function number(string $name, bool $required = false, mixed $default = null): self
    123             {
+   124     6x          $this->properties[] = new SchemaProperty(
+   125     6x              name: $name,
+   126     6x              type: 'number',
+   127     6x              required: $required,
+   128     6x              default: $default,
+   129     6x          );
    130
+   131     6x          return $this;
    132             }
    133
    134             /**
    135              * @inheritDoc
    136              */
    137             #[Override]
    138             public function object(string $name, string $className, bool $required = false): self
    139             {
+   140    10x          $this->properties[] = new SchemaProperty(
+   141    10x              name: $name,
+   142    10x              type: 'object',
+   143    10x              required: $required,
+   144    10x              className: $className,
+   145    10x          );
    146
+   147    10x          return $this;
    148             }
    149
    150             /**
    151              * @inheritDoc
    152              */
    153             #[Override]
    154             public function register(): Schema
    155             {
+   156    81x          $schema = new Schema($this->className, $this->properties);
+   157    81x          SchemaRegistry::register($schema);
    158
+   159    81x          return $schema;
    160             }
    161
    162             /**
    163              * @inheritDoc
    164              */
    165             #[Override]
    166             public function string(string $name, bool $required = false, ?string $format = null, ?array $enum = null, mixed $default = null): self
    167             {
+   168    55x          $this->properties[] = new SchemaProperty(
+   169    55x              name: $name,
+   170    55x              type: 'string',
+   171    55x              required: $required,
+   172    55x              format: $format,
+   173    55x              enum: $enum,
+   174    55x              default: $default,
+   175    55x          );
    176
+   177    55x          return $this;
    178             }
    179         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `ConditionParameter.php`

# `src/Models/ConditionParameter.php`

**100.0%** of lines covered: 24 of 24.

[View on GitHub](https://github.com/evansims/openfga-php/blob/471fa586f6f3ec67442b803b95db5960ee285ec2/src/Models/ConditionParameter.php) at `471fa58`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Models;
      6
      7         use OpenFGA\Models\Collections\{ConditionGenericTypes, ConditionGenericTypesInterface};
      8         use OpenFGA\Models\Enums\TypeName;
      9         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
     10         use Override;
     11
     12         /**
     13          * Represents a parameter type definition for ABAC conditions.
     14          *
     15          * ConditionParameter defines the type structure for parameters used in
     16          * attribute-based access control conditions. It specifies the data type
     17          * (string, int, list, map, etc.) and, for a list or a map, the generic type
     18          * of its elements.
     19          *
     20          * Use this when defining the expected parameter types for conditions
     21          * in your authorization model. The parameter's name is the key you give it
     22          * in ConditionParameters.
     23          *
     24          * @see https://openfga.dev/docs/modeling/conditions OpenFGA Conditions
     25          */
     26         final class ConditionParameter implements ConditionParameterInterface
     27         {
     28             public const string OPENAPI_MODEL = 'ConditionParamTypeRef';
     29
     30             private static ?SchemaInterface $schema = null;
     31
     32             /**
     33              * Create the type of a condition parameter, or of an element of a list or a map.
     34              *
     35              * @param TypeName                            $typeName     The parameter's type (for example TypeName::LIST)
     36              * @param ConditionGenericTypesInterface|null $genericTypes The generic types of a list or map, in order
     37              *                                                          (for example `string` for a `list<string>`)
     38              */
     39             public function __construct(
     40                 private readonly TypeName $typeName,
     41                 private readonly ?ConditionGenericTypesInterface $genericTypes = null,
     42             ) {
+    43    90x      }
     44
     45             /**
     46              * @inheritDoc
     47              */
     48             #[Override]
     49             public static function schema(): SchemaInterface
     50             {
+    51   857x          return self::$schema ??= new Schema(
+    52   857x              className: self::class,
+    53   857x              properties: [
+    54   857x                  new SchemaProperty(
+    55   857x                      name: 'type_name',
+    56   857x                      type: 'string',
+    57   857x                      required: true,
+    58   857x                      enum: array_map(static fn (TypeName $type): string => $type->value, TypeName::cases()),
+    59   857x                  ),
+    60   857x                  new SchemaProperty(
+    61   857x                      name: 'generic_types',
+    62   857x                      type: 'object',
+    63   857x                      className: ConditionGenericTypes::class,
+    64   857x                      required: false,
+    65   857x                  ),
+    66   857x              ],
+    67   857x          );
     68             }
     69
     70             /**
     71              * @inheritDoc
     72              */
     73             #[Override]
     74             public function getGenericTypes(): ?ConditionGenericTypesInterface
     75             {
+    76    15x          return $this->genericTypes;
     77             }
     78
     79             /**
     80              * @inheritDoc
     81              */
     82             #[Override]
     83             public function getTypeName(): TypeName
     84             {
+    85    19x          return $this->typeName;
     86             }
     87
     88             /**
     89              * @inheritDoc
     90              */
     91             #[Override]
     92             public function jsonSerialize(): array
     93             {
+    94    17x          return array_filter([
+    95    17x              'type_name' => $this->typeName->value,
+    96    17x              'generic_types' => $this->genericTypes?->jsonSerialize(),
+    97    17x          ], static fn ($value): bool => null !== $value);
     98             }
     99         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

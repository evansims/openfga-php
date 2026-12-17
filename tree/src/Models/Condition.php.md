[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `Condition.php`

# `src/Models/Condition.php`

**100.0%** of lines covered: 23 of 23.

[View on GitHub](https://github.com/evansims/openfga-php/blob/23954728a8bdd4d60fa11e75cd64014fbaca01a0/src/Models/Condition.php) at `2395472`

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
      7         use OpenFGA\Models\Collections\{ConditionParameters, ConditionParametersInterface};
      8         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
      9         use Override;
     10
     11         /**
     12          * Represents an ABAC (Attribute-Based Access Control) condition in your authorization model.
     13          *
     14          * A Condition defines a logical expression that must evaluate to true for
     15          * authorization to be granted. It includes the expression code, parameter
     16          * definitions, and optional metadata. Conditions enable context-aware
     17          * authorization decisions based on attributes of users, resources, and environment.
     18          *
     19          * Use this when implementing fine-grained access control that depends on
     20          * runtime attributes and contextual information.
     21          */
     22         final class Condition implements ConditionInterface
     23         {
     24             public const string OPENAPI_MODEL = 'Condition';
     25
     26             private static ?SchemaInterface $schema = null;
     27
     28             /**
     29              * @param string                            $name       A unique name for the condition
     30              * @param string                            $expression A Google CEL expression, expressed as a string
     31              * @param ConditionParametersInterface|null $parameters A collection of parameter names to the parameter's defined type reference
     32              * @param ConditionMetadataInterface|null   $metadata   The collection of metadata that should be associated with the condition
     33              * @param array<string, mixed>|null         $context    The context for the condition
     34              */
     35             public function __construct(
     36                 private readonly string $name,
     37                 private readonly string $expression,
     38                 private readonly ?ConditionParametersInterface $parameters = null,
     39                 private readonly ?ConditionMetadataInterface $metadata = null,
     40                 private readonly ?array $context = null,
     41             ) {
+    42   112x      }
     43
     44             /**
     45              * @inheritDoc
     46              */
     47             #[Override]
     48             public static function schema(): SchemaInterface
     49             {
+    50   934x          return self::$schema ??= new Schema(
+    51   934x              className: self::class,
+    52   934x              properties: [
+    53   934x                  new SchemaProperty(name: 'name', type: 'string', required: true),
+    54   934x                  new SchemaProperty(name: 'expression', type: 'string', required: true),
+    55   934x                  new SchemaProperty(name: 'parameters', type: 'object', className: ConditionParameters::class, required: false),
+    56   934x                  new SchemaProperty(name: 'metadata', type: 'object', className: ConditionMetadata::class, required: false),
+    57   934x                  new SchemaProperty(name: 'context', type: 'object', required: false),
+    58   934x              ],
+    59   934x          );
     60             }
     61
     62             /**
     63              * @inheritDoc
     64              */
     65             #[Override]
     66             public function getContext(): ?array
     67             {
+    68    27x          return $this->context;
     69             }
     70
     71             /**
     72              * @inheritDoc
     73              */
     74             #[Override]
     75             public function getExpression(): string
     76             {
+    77    30x          return $this->expression;
     78             }
     79
     80             /**
     81              * @inheritDoc
     82              */
     83             #[Override]
     84             public function getMetadata(): ?ConditionMetadataInterface
     85             {
+    86     7x          return $this->metadata;
     87             }
     88
     89             /**
     90              * @inheritDoc
     91              */
     92             #[Override]
     93             public function getName(): string
     94             {
+    95    89x          return $this->name;
     96             }
     97
     98             /**
     99              * @inheritDoc
    100              */
    101             #[Override]
    102             public function getParameters(): ?ConditionParametersInterface
    103             {
+   104    19x          return $this->parameters;
    105             }
    106
    107             /**
    108              * @inheritDoc
    109              *
    110              * @return array<string, mixed>
    111              */
    112             #[Override]
    113             public function jsonSerialize(): array
    114             {
+   115    18x          return array_filter([
+   116    18x              'name' => $this->name,
+   117    18x              'expression' => $this->expression,
+   118    18x              'parameters' => null === $this->parameters ? null : JsonObject::from($this->parameters->jsonSerialize()),
+   119    18x              'metadata' => $this->metadata?->jsonSerialize(),
+   120    18x              'context' => $this->context,
+   121    18x          ], static fn ($value): bool => null !== $value);
    122             }
    123         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

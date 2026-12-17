[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `RelationReference.php`

# `src/Models/RelationReference.php`

**100.0%** of lines covered: 22 of 22.

[View on GitHub](https://github.com/evansims/openfga-php/blob/36b41588429b6af8d07943855eab7631f2f965bc/src/Models/RelationReference.php) at `36b4158`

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
      7         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
      8         use Override;
      9
     10         /**
     11          * Represents a reference to a specific relation with optional conditions.
     12          *
     13          * A RelationReference identifies a relation within your authorization model,
     14          * optionally with an associated condition that must be satisfied. This enables
     15          * conditional relationships where the relation is only valid when certain
     16          * runtime conditions are met.
     17          *
     18          * Use this when defining relation constraints or implementing attribute-based
     19          * access control patterns in your authorization model.
     20          */
     21         final class RelationReference implements RelationReferenceInterface
     22         {
     23             public const string OPENAPI_MODEL = 'RelationReference';
     24
     25             private static ?SchemaInterface $schema = null;
     26
     27             /**
     28              * @param string      $type      The type name for the relation reference
     29              * @param string|null $relation  Optional relation name
     30              * @param object|null $wildcard  Optional wildcard object
     31              * @param string|null $condition Optional condition name
     32              */
     33             public function __construct(
     34                 private readonly string $type,
     35                 private readonly ?string $relation = null,
     36                 private readonly ?object $wildcard = null,
     37                 private readonly ?string $condition = null,
     38             ) {
+    39   437x      }
     40
     41             /**
     42              * @inheritDoc
     43              */
     44             #[Override]
     45             public static function schema(): SchemaInterface
     46             {
+    47   983x          return self::$schema ??= new Schema(
+    48   983x              className: self::class,
+    49   983x              properties: [
+    50   983x                  new SchemaProperty(name: 'type', type: 'string', required: true),
+    51   983x                  new SchemaProperty(name: 'relation', type: 'string', required: false),
+    52   983x                  new SchemaProperty(name: 'wildcard', type: 'object', required: false),
+    53   983x                  new SchemaProperty(name: 'condition', type: 'string', required: false),
+    54   983x              ],
+    55   983x          );
     56             }
     57
     58             /**
     59              * @inheritDoc
     60              */
     61             #[Override]
     62             public function getCondition(): ?string
     63             {
+    64   357x          return $this->condition;
     65             }
     66
     67             /**
     68              * @inheritDoc
     69              */
     70             #[Override]
     71             public function getRelation(): ?string
     72             {
+    73   354x          return $this->relation;
     74             }
     75
     76             /**
     77              * @inheritDoc
     78              */
     79             #[Override]
     80             public function getType(): string
     81             {
+    82   365x          return $this->type;
     83             }
     84
     85             /**
     86              * @inheritDoc
     87              */
     88             #[Override]
     89             public function getWildcard(): ?object
     90             {
+    91   353x          return $this->wildcard;
     92             }
     93
     94             /**
     95              * @inheritDoc
     96              */
     97             #[Override]
     98             public function jsonSerialize(): array
     99             {
+   100   183x          $result = ['type' => $this->type];
    101
+   102   183x          if (null !== $this->relation && '' !== $this->relation) {
+   103    57x              $result['relation'] = $this->relation;
    104                 }
    105
+   106   183x          if (null !== $this->wildcard) {
+   107    56x              $result['wildcard'] = $this->wildcard;
    108                 }
    109
+   110   183x          if (null !== $this->condition && '' !== $this->condition) {
+   111     7x              $result['condition'] = $this->condition;
    112                 }
    113
+   114   183x          return $result;
    115             }
    116         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

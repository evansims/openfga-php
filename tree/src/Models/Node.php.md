[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `Node.php`

# `src/Models/Node.php`

**100.0%** of lines covered: 23 of 23.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Models/Node.php) at `47f6198`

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
     11          * Represents a node in the authorization evaluation tree structure.
     12          *
     13          * When OpenFGA evaluates complex authorization rules, it builds a tree of nodes
     14          * representing different evaluation paths. Each node can contain unions, intersections,
     15          * differences, or leaf computations that contribute to the final authorization decision.
     16          *
     17          * This is the fundamental building block for representing how authorization
     18          * decisions are computed and provides insight into the evaluation process.
     19          */
     20         final class Node implements NodeInterface
     21         {
     22             public const string OPENAPI_MODEL = 'Node';
     23
     24             private static ?SchemaInterface $schema = null;
     25
     26             /**
     27              * @param string                                $name         The name of the node
     28              * @param LeafInterface|null                    $leaf         Optional leaf node
     29              * @param UsersetTreeDifferenceInterface|null   $difference   Optional difference operation
     30              * @param NodeInterface|NodeUnionInterface|null $union        Optional union operation
     31              * @param NodeInterface|NodeUnionInterface|null $intersection Optional intersection operation
     32              */
     33             public function __construct(
     34                 private readonly string $name,
     35                 private readonly ?LeafInterface $leaf = null,
     36                 private readonly ?UsersetTreeDifferenceInterface $difference = null,
     37                 private readonly null | NodeInterface | NodeUnionInterface $union = null,
     38                 private readonly null | NodeInterface | NodeUnionInterface $intersection = null,
     39             ) {
+    40    37x      }
     41
     42             /**
     43              * @inheritDoc
     44              */
     45             #[Override]
     46             public static function schema(): SchemaInterface
     47             {
+    48     8x          return self::$schema ??= new Schema(
+    49     8x              className: self::class,
+    50     8x              properties: [
+    51     8x                  new SchemaProperty(name: 'name', type: 'string', required: true),
+    52     8x                  new SchemaProperty(name: 'leaf', type: 'object', className: Leaf::class, required: false),
+    53     8x                  new SchemaProperty(name: 'difference', type: 'object', className: UsersetTreeDifference::class, required: false),
+    54     8x                  new SchemaProperty(name: 'union', type: 'object', required: false, className: NodeUnion::class),
+    55     8x                  new SchemaProperty(name: 'intersection', type: 'object', required: false, className: NodeUnion::class),
+    56     8x              ],
+    57     8x          );
     58             }
     59
     60             /**
     61              * @inheritDoc
     62              */
     63             #[Override]
     64             public function getDifference(): ?UsersetTreeDifferenceInterface
     65             {
+    66     5x          return $this->difference;
     67             }
     68
     69             /**
     70              * @inheritDoc
     71              */
     72             #[Override]
     73             public function getIntersection(): null | NodeInterface | NodeUnionInterface
     74             {
+    75     5x          return $this->intersection;
     76             }
     77
     78             /**
     79              * @inheritDoc
     80              */
     81             #[Override]
     82             public function getLeaf(): ?LeafInterface
     83             {
+    84     6x          return $this->leaf;
     85             }
     86
     87             /**
     88              * @inheritDoc
     89              */
     90             #[Override]
     91             public function getName(): string
     92             {
+    93    10x          return $this->name;
     94             }
     95
     96             /**
     97              * @inheritDoc
     98              */
     99             #[Override]
    100             public function getUnion(): null | NodeInterface | NodeUnionInterface
    101             {
+   102     7x          return $this->union;
    103             }
    104
    105             /**
    106              * @inheritDoc
    107              */
    108             #[Override]
    109             public function jsonSerialize(): array
    110             {
+   111    11x          return array_filter([
+   112    11x              'name' => $this->name,
+   113    11x              'leaf' => $this->leaf?->jsonSerialize(),
+   114    11x              'difference' => $this->difference?->jsonSerialize(),
+   115    11x              'union' => $this->union?->jsonSerialize(),
+   116    11x              'intersection' => $this->intersection?->jsonSerialize(),
+   117    11x          ], static fn ($value): bool => null !== $value);
    118             }
    119         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

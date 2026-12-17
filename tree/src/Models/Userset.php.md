[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `Userset.php`

# `src/Models/Userset.php`

**100.0%** of lines covered: 32 of 32.

[View on GitHub](https://github.com/evansims/openfga-php/blob/6b05b0c9bc98adc36c0397a55ae741ee5c1a706e/src/Models/Userset.php) at `6b05b0c`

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
      7         use OpenFGA\Models\Collections\{Usersets, UsersetsInterface};
      8         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
      9         use Override;
     10         use stdClass;
     11
     12         /**
     13          * Represents a userset specification for computing groups of users.
     14          *
     15          * A Userset defines how to compute a collection of users through various means:
     16          * computed relationships, tuple-to-userset operations, unions, intersections,
     17          * or differences. This is a fundamental building block for complex authorization
     18          * patterns where user groups are derived dynamically.
     19          *
     20          * Use this when defining how groups of users should be computed in your
     21          * authorization model rules.
     22          */
     23         final class Userset implements UsersetInterface
     24         {
     25             public const string OPENAPI_MODEL = 'Userset';
     26
     27             private static ?SchemaInterface $schema = null;
     28
     29             /**
     30              * @param object|null                    $direct
     31              * @param ObjectRelationInterface|null   $computedUserset
     32              * @param TupleToUsersetV1Interface|null $tupleToUserset
     33              * @param UsersetsInterface|null         $union
     34              * @param UsersetsInterface|null         $intersection
     35              * @param DifferenceV1Interface|null     $difference
     36              */
     37             public function __construct(
     38                 private readonly ?object $direct = null,
     39                 private readonly ?ObjectRelationInterface $computedUserset = null,
     40                 private readonly ?TupleToUsersetV1Interface $tupleToUserset = null,
     41                 private readonly ?UsersetsInterface $union = null,
     42                 private readonly ?UsersetsInterface $intersection = null,
     43                 private readonly ?DifferenceV1Interface $difference = null,
     44             ) {
+    45   483x      }
     46
     47             /**
     48              * @inheritDoc
     49              */
     50             #[Override]
     51             public static function schema(): SchemaInterface
     52             {
+    53   927x          return self::$schema ??= new Schema(
+    54   927x              className: self::class,
+    55   927x              properties: [
+    56   927x                  new SchemaProperty(name: 'this', type: 'object', required: false, parameterName: 'direct'),
+    57   927x                  new SchemaProperty(name: 'computedUserset', type: 'object', className: ObjectRelation::class, required: false),
+    58   927x                  new SchemaProperty(name: 'tupleToUserset', type: 'object', className: TupleToUsersetV1::class, required: false),
+    59   927x                  new SchemaProperty(name: 'union', type: 'object', className: Usersets::class, required: false),
+    60   927x                  new SchemaProperty(name: 'intersection', type: 'object', className: Usersets::class, required: false),
+    61   927x                  new SchemaProperty(name: 'difference', type: 'object', className: DifferenceV1::class, required: false),
+    62   927x              ],
+    63   927x          );
     64             }
     65
     66             /**
     67              * @inheritDoc
     68              */
     69             #[Override]
     70             public function getComputedUserset(): ?ObjectRelationInterface
     71             {
+    72   366x          return $this->computedUserset;
     73             }
     74
     75             /**
     76              * @inheritDoc
     77              */
     78             #[Override]
     79             public function getDifference(): ?DifferenceV1Interface
     80             {
+    81   365x          return $this->difference;
     82             }
     83
     84             /**
     85              * @inheritDoc
     86              */
     87             #[Override]
     88             public function getDirect(): ?object
     89             {
+    90   347x          return $this->direct;
     91             }
     92
     93             /**
     94              * @inheritDoc
     95              */
     96             #[Override]
     97             public function getIntersection(): ?UsersetsInterface
     98             {
+    99   352x          return $this->intersection;
    100             }
    101
    102             /**
    103              * @inheritDoc
    104              */
    105             #[Override]
    106             public function getTupleToUserset(): ?TupleToUsersetV1Interface
    107             {
+   108   356x          return $this->tupleToUserset;
    109             }
    110
    111             /**
    112              * @inheritDoc
    113              */
    114             #[Override]
    115             public function getUnion(): ?UsersetsInterface
    116             {
+   117   359x          return $this->union;
    118             }
    119
    120             /**
    121              * @inheritDoc
    122              */
    123             #[Override]
    124             public function jsonSerialize(): array
    125             {
+   126   201x          $data = [];
    127
+   128   201x          if (null !== $this->direct) {
    129                     // 'this' should be an empty object in JSON
+   130   189x              $data['this'] = new stdClass;
    131                 }
    132
+   133   201x          if ($this->computedUserset instanceof ObjectRelationInterface) {
+   134   132x              $data['computedUserset'] = $this->computedUserset->jsonSerialize();
    135                 }
    136
+   137   201x          if ($this->tupleToUserset instanceof TupleToUsersetV1Interface) {
+   138    55x              $data['tupleToUserset'] = $this->tupleToUserset->jsonSerialize();
    139                 }
    140
+   141   201x          if ($this->union instanceof UsersetsInterface) {
+   142   109x              $data['union'] = $this->union->jsonSerialize();
    143                 }
    144
+   145   201x          if ($this->intersection instanceof UsersetsInterface) {
+   146    94x              $data['intersection'] = $this->intersection->jsonSerialize();
    147                 }
    148
+   149   201x          if ($this->difference instanceof DifferenceV1Interface) {
+   150   100x              $data['difference'] = $this->difference->jsonSerialize();
    151                 }
    152
+   153   201x          return $data;
    154             }
    155         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

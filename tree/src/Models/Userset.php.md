[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `Userset.php`

# `src/Models/Userset.php`

**100.0%** of lines covered: 32 of 32.

[View on GitHub](https://github.com/evansims/openfga-php/blob/30d9d7c7fbfc832435c220d05ad46545c90427a9/src/Models/Userset.php) at `30d9d7c`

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
     30              * Create a userset. Set the one parameter that says how its users are found.
     31              *
     32              * @param object|null                    $direct          Any object, such as `new stdClass`, for the users a tuple relates
     33              *                                                        directly; it is always sent as an empty object
     34              * @param ObjectRelationInterface|null   $computedUserset The users of another relation of the same object
     35              * @param TupleToUsersetV1Interface|null $tupleToUserset  The users of a relation of a related object
     36              * @param UsersetsInterface|null         $union           The usersets of which a user must be in at least one
     37              * @param UsersetsInterface|null         $intersection    The usersets of which a user must be in every one
     38              * @param DifferenceV1Interface|null     $difference      The userset a user must be in, and the one they must not
     39              */
     40             public function __construct(
     41                 private readonly ?object $direct = null,
     42                 private readonly ?ObjectRelationInterface $computedUserset = null,
     43                 private readonly ?TupleToUsersetV1Interface $tupleToUserset = null,
     44                 private readonly ?UsersetsInterface $union = null,
     45                 private readonly ?UsersetsInterface $intersection = null,
     46                 private readonly ?DifferenceV1Interface $difference = null,
     47             ) {
+    48   483x      }
     49
     50             /**
     51              * @inheritDoc
     52              */
     53             #[Override]
     54             public static function schema(): SchemaInterface
     55             {
+    56  1118x          return self::$schema ??= new Schema(
+    57  1118x              className: self::class,
+    58  1118x              properties: [
+    59  1118x                  new SchemaProperty(name: 'this', type: 'object', required: false, parameterName: 'direct'),
+    60  1118x                  new SchemaProperty(name: 'computedUserset', type: 'object', className: ObjectRelation::class, required: false),
+    61  1118x                  new SchemaProperty(name: 'tupleToUserset', type: 'object', className: TupleToUsersetV1::class, required: false),
+    62  1118x                  new SchemaProperty(name: 'union', type: 'object', className: Usersets::class, required: false),
+    63  1118x                  new SchemaProperty(name: 'intersection', type: 'object', className: Usersets::class, required: false),
+    64  1118x                  new SchemaProperty(name: 'difference', type: 'object', className: DifferenceV1::class, required: false),
+    65  1118x              ],
+    66  1118x          );
     67             }
     68
     69             /**
     70              * @inheritDoc
     71              */
     72             #[Override]
     73             public function getComputedUserset(): ?ObjectRelationInterface
     74             {
+    75   366x          return $this->computedUserset;
     76             }
     77
     78             /**
     79              * @inheritDoc
     80              */
     81             #[Override]
     82             public function getDifference(): ?DifferenceV1Interface
     83             {
+    84   365x          return $this->difference;
     85             }
     86
     87             /**
     88              * @inheritDoc
     89              */
     90             #[Override]
     91             public function getDirect(): ?object
     92             {
+    93   347x          return $this->direct;
     94             }
     95
     96             /**
     97              * @inheritDoc
     98              */
     99             #[Override]
    100             public function getIntersection(): ?UsersetsInterface
    101             {
+   102   352x          return $this->intersection;
    103             }
    104
    105             /**
    106              * @inheritDoc
    107              */
    108             #[Override]
    109             public function getTupleToUserset(): ?TupleToUsersetV1Interface
    110             {
+   111   356x          return $this->tupleToUserset;
    112             }
    113
    114             /**
    115              * @inheritDoc
    116              */
    117             #[Override]
    118             public function getUnion(): ?UsersetsInterface
    119             {
+   120   359x          return $this->union;
    121             }
    122
    123             /**
    124              * @inheritDoc
    125              */
    126             #[Override]
    127             public function jsonSerialize(): array
    128             {
+   129   201x          $data = [];
    130
+   131   201x          if (null !== $this->direct) {
    132                     // 'this' should be an empty object in JSON
+   133   189x              $data['this'] = new stdClass;
    134                 }
    135
+   136   201x          if ($this->computedUserset instanceof ObjectRelationInterface) {
+   137   132x              $data['computedUserset'] = $this->computedUserset->jsonSerialize();
    138                 }
    139
+   140   201x          if ($this->tupleToUserset instanceof TupleToUsersetV1Interface) {
+   141    55x              $data['tupleToUserset'] = $this->tupleToUserset->jsonSerialize();
    142                 }
    143
+   144   201x          if ($this->union instanceof UsersetsInterface) {
+   145   109x              $data['union'] = $this->union->jsonSerialize();
    146                 }
    147
+   148   201x          if ($this->intersection instanceof UsersetsInterface) {
+   149    94x              $data['intersection'] = $this->intersection->jsonSerialize();
    150                 }
    151
+   152   201x          if ($this->difference instanceof DifferenceV1Interface) {
+   153   100x              $data['difference'] = $this->difference->jsonSerialize();
    154                 }
    155
+   156   201x          return $data;
    157             }
    158         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

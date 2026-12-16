[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `Leaf.php`

# `src/Models/Leaf.php`

**100.0%** of lines covered: 18 of 18.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Models/Leaf.php) at `47f6198`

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
      7         use InvalidArgumentException;
      8         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
      9         use OpenFGA\Messages;
     10         use OpenFGA\Models\Collections\{UsersList, UsersListInterface};
     11         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
     12         use OpenFGA\Translation\Translator;
     13         use Override;
     14         use ReflectionException;
     15
     16         /**
     17          * Represents a leaf node in authorization evaluation trees containing specific users.
     18          *
     19          * A Leaf is a terminal node in the authorization evaluation tree that contains
     20          * a concrete set of users rather than further computation rules. It represents
     21          * the final resolved users at the end of an authorization evaluation path.
     22          *
     23          * Use this when you need to represent the actual users that result from
     24          * authorization rule evaluation, as opposed to computed or derived usersets.
     25          */
     26         final class Leaf implements LeafInterface
     27         {
     28             public const string OPENAPI_MODEL = 'Leaf';
     29
     30             private static ?SchemaInterface $schema = null;
     31
     32             /**
     33              * @param UsersListInterface|null                 $users
     34              * @param ComputedInterface|null                  $computed
     35              * @param UsersetTreeTupleToUsersetInterface|null $tupleToUserset
     36              *
     37              * @throws ClientThrowable          If none of the leaf content parameters are provided
     38              * @throws InvalidArgumentException If message translation parameters are invalid
     39              * @throws ReflectionException      If exception location capture fails
     40              */
     41             public function __construct(
     42                 private readonly ?UsersListInterface $users = null,
     43                 private readonly ?ComputedInterface $computed = null,
     44                 private readonly ?UsersetTreeTupleToUsersetInterface $tupleToUserset = null,
     45             ) {
+    46    30x          if (! $users instanceof UsersListInterface && ! $computed instanceof ComputedInterface && ! $tupleToUserset instanceof UsersetTreeTupleToUsersetInterface) {
+    47     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::MODEL_LEAF_MISSING_CONTENT)]);
     48                 }
     49             }
     50
     51             /**
     52              * @inheritDoc
     53              */
     54             #[Override]
     55             public static function schema(): SchemaInterface
     56             {
+    57     8x          return self::$schema ??= new Schema(
+    58     8x              className: self::class,
+    59     8x              properties: [
+    60     8x                  new SchemaProperty(name: 'users', type: 'object', className: UsersList::class, required: false),
+    61     8x                  new SchemaProperty(name: 'computed', type: 'object', className: Computed::class, required: false),
+    62     8x                  new SchemaProperty(name: 'tupleToUserset', type: 'object', className: UsersetTreeTupleToUserset::class, required: false),
+    63     8x              ],
+    64     8x          );
     65             }
     66
     67             /**
     68              * @inheritDoc
     69              */
     70             #[Override]
     71             public function getComputed(): ?ComputedInterface
     72             {
+    73     3x          return $this->computed;
     74             }
     75
     76             /**
     77              * @inheritDoc
     78              */
     79             #[Override]
     80             public function getTupleToUserset(): ?UsersetTreeTupleToUsersetInterface
     81             {
+    82     3x          return $this->tupleToUserset;
     83             }
     84
     85             /**
     86              * @inheritDoc
     87              */
     88             #[Override]
     89             public function getUsers(): ?UsersListInterface
     90             {
+    91     3x          return $this->users;
     92             }
     93
     94             /**
     95              * @inheritDoc
     96              */
     97             #[Override]
     98             public function jsonSerialize(): array
     99             {
+   100    14x          return array_filter([
+   101    14x              'users' => $this->users?->jsonSerialize(),
+   102    14x              'computed' => $this->computed?->jsonSerialize(),
+   103    14x              'tupleToUserset' => $this->tupleToUserset?->jsonSerialize(),
+   104    14x          ], static fn ($value): bool => null !== $value);
    105             }
    106         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

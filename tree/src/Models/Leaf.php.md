[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `Leaf.php`

# `src/Models/Leaf.php`

**100.0%** of lines covered: 18 of 18.

[View on GitHub](https://github.com/evansims/openfga-php/blob/30d9d7c7fbfc832435c220d05ad46545c90427a9/src/Models/Leaf.php) at `30d9d7c`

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
     33              * Create a leaf from at least one kind of content.
     34              *
     35              * @param UsersListInterface|null                 $users          The users with direct access, or null if not used
     36              * @param ComputedInterface|null                  $computed       The userset the users come from, or null if not used
     37              * @param UsersetTreeTupleToUsersetInterface|null $tupleToUserset The usersets reached through related objects, or
     38              *                                                                null if not used
     39              *
     40              * @throws ClientThrowable          If every parameter is null
     41              * @throws InvalidArgumentException If message translation parameters are invalid
     42              * @throws ReflectionException      If exception location capture fails
     43              */
     44             public function __construct(
     45                 private readonly ?UsersListInterface $users = null,
     46                 private readonly ?ComputedInterface $computed = null,
     47                 private readonly ?UsersetTreeTupleToUsersetInterface $tupleToUserset = null,
     48             ) {
+    49    30x          if (! $users instanceof UsersListInterface && ! $computed instanceof ComputedInterface && ! $tupleToUserset instanceof UsersetTreeTupleToUsersetInterface) {
+    50     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::MODEL_LEAF_MISSING_CONTENT)]);
     51                 }
     52             }
     53
     54             /**
     55              * @inheritDoc
     56              */
     57             #[Override]
     58             public static function schema(): SchemaInterface
     59             {
+    60     8x          return self::$schema ??= new Schema(
+    61     8x              className: self::class,
+    62     8x              properties: [
+    63     8x                  new SchemaProperty(name: 'users', type: 'object', className: UsersList::class, required: false),
+    64     8x                  new SchemaProperty(name: 'computed', type: 'object', className: Computed::class, required: false),
+    65     8x                  new SchemaProperty(name: 'tupleToUserset', type: 'object', className: UsersetTreeTupleToUserset::class, required: false),
+    66     8x              ],
+    67     8x          );
     68             }
     69
     70             /**
     71              * @inheritDoc
     72              */
     73             #[Override]
     74             public function getComputed(): ?ComputedInterface
     75             {
+    76     3x          return $this->computed;
     77             }
     78
     79             /**
     80              * @inheritDoc
     81              */
     82             #[Override]
     83             public function getTupleToUserset(): ?UsersetTreeTupleToUsersetInterface
     84             {
+    85     3x          return $this->tupleToUserset;
     86             }
     87
     88             /**
     89              * @inheritDoc
     90              */
     91             #[Override]
     92             public function getUsers(): ?UsersListInterface
     93             {
+    94     3x          return $this->users;
     95             }
     96
     97             /**
     98              * @inheritDoc
     99              */
    100             #[Override]
    101             public function jsonSerialize(): array
    102             {
+   103    14x          return array_filter([
+   104    14x              'users' => $this->users?->jsonSerialize(),
+   105    14x              'computed' => $this->computed?->jsonSerialize(),
+   106    14x              'tupleToUserset' => $this->tupleToUserset?->jsonSerialize(),
+   107    14x          ], static fn ($value): bool => null !== $value);
    108             }
    109         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

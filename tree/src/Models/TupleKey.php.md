[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `TupleKey.php`

# `src/Models/TupleKey.php`

**100.0%** of lines covered: 31 of 31.

[View on GitHub](https://github.com/evansims/openfga-php/blob/fab9cf94edd8760e45355f90fc00991942305e7b/src/Models/TupleKey.php) at `fab9cf9`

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
      8         use OpenFGA\Exceptions\{ClientError, ClientException, ErrorText};
      9         use OpenFGA\Messages;
     10         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
     11         use OpenFGA\Translation\Translator;
     12         use Override;
     13         use ReflectionException;
     14
     15         /**
     16          * Represents a relationship tuple key defining a connection between user, relation, and object.
     17          *
     18          * A TupleKey is the fundamental unit of authorization in OpenFGA, representing
     19          * a specific relationship like "user:anne is reader of document:budget."
     20          * It consists of three parts: user (who), relation (what type of access),
     21          * and object (what resource), optionally with a condition for attribute-based access.
     22          *
     23          * Use this when creating, querying, or managing specific relationships in your
     24          * authorization system.
     25          */
     26         final class TupleKey implements TupleKeyInterface
     27         {
     28             public const string OPENAPI_MODEL = 'TupleKey';
     29
     30             private static ?SchemaInterface $schema = null;
     31
     32             /**
     33              * @param string                              $user      The user associated with the tuple key
     34              * @param string                              $relation  The relation associated with the tuple key
     35              * @param string                              $object    The object associated with the tuple key
     36              * @param RelationshipConditionInterface|null $condition Optional condition for the tuple key, such as
     37              *                                                       `new RelationshipCondition('in_region')`
     38              *
     39              * @throws ClientException          If the user or object identifier format is invalid
     40              * @throws InvalidArgumentException If translation parameters are invalid
     41              * @throws ReflectionException      If exception location capture fails
     42              */
     43             public function __construct(
     44                 private readonly string $user,
     45                 private readonly string $relation,
     46                 private readonly string $object,
     47                 private readonly ?RelationshipConditionInterface $condition = null,
     48             ) {
     49                 // Validate that identifiers don't contain internal whitespace
     50                 // We check for whitespace between non-whitespace characters, not leading/trailing
+    51   794x          if (1 === preg_match('/\S\s+\S/', $this->user)) {
+    52     3x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::MODEL_INVALID_IDENTIFIER_FORMAT, ['identifier' => ErrorText::cut($this->user), ])]);
     53                 }
     54
+    55   791x          if (1 === preg_match('/\S\s+\S/', $this->object)) {
+    56     3x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::MODEL_INVALID_IDENTIFIER_FORMAT, ['identifier' => ErrorText::cut($this->object), ])]);
     57                 }
     58             }
     59
     60             /**
     61              * @inheritDoc
     62              */
     63             #[Override]
     64             public static function schema(): SchemaInterface
     65             {
+    66    71x          return self::$schema ??= new Schema(
+    67    71x              className: self::class,
+    68    71x              properties: [
+    69    71x                  new SchemaProperty(name: 'user', type: 'string', required: true),
+    70    71x                  new SchemaProperty(name: 'relation', type: 'string', required: true),
+    71    71x                  new SchemaProperty(name: 'object', type: 'string', required: true),
+    72    71x                  new SchemaProperty(
+    73    71x                      name: 'condition',
+    74    71x                      type: 'object',
+    75    71x                      className: RelationshipCondition::class,
+    76    71x                      required: false,
+    77    71x                  ),
+    78    71x              ],
+    79    71x          );
     80             }
     81
     82             /**
     83              * @inheritDoc
     84              */
     85             #[Override]
     86             public function getCondition(): ?RelationshipConditionInterface
     87             {
+    88   178x          return $this->condition;
     89             }
     90
     91             /**
     92              * @inheritDoc
     93              */
     94             #[Override]
     95             public function getObject(): string
     96             {
+    97   330x          return $this->object;
     98             }
     99
    100             /**
    101              * @inheritDoc
    102              */
    103             #[Override]
    104             public function getRelation(): string
    105             {
+   106   333x          return $this->relation;
    107             }
    108
    109             /**
    110              * @inheritDoc
    111              */
    112             #[Override]
    113             public function getUser(): string
    114             {
+   115   374x          return $this->user;
    116             }
    117
    118             /**
    119              * @inheritDoc
    120              */
    121             #[Override]
    122             public function jsonSerialize(): array
    123             {
+   124   224x          $condition = null === $this->condition
+   125   201x              ? null
+   126    25x              : new RelationshipCondition($this->condition->getName(), $this->condition->getContext());
    127
+   128   224x          return array_filter([
+   129   224x              'user' => $this->user,
+   130   224x              'relation' => $this->relation,
+   131   224x              'object' => $this->object,
+   132   224x              'condition' => $condition?->jsonSerialize(),
+   133   224x          ], static fn ($value): bool => null !== $value);
    134             }
    135         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

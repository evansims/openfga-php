[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `TupleKey.php`

# `src/Models/TupleKey.php`

**100.0%** of lines covered: 31 of 31.

[View on GitHub](https://github.com/evansims/openfga-php/blob/fda6cb8374d10eaa686b6d60144d0c384d4210df/src/Models/TupleKey.php) at `fda6cb8`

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
      8         use OpenFGA\Exceptions\{ClientError, ClientException};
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
+    51   736x          if (1 === preg_match('/\S\s+\S/', $this->user)) {
+    52     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::MODEL_INVALID_IDENTIFIER_FORMAT, ['identifier' => $this->user, ])]);
     53                 }
     54
+    55   735x          if (1 === preg_match('/\S\s+\S/', $this->object)) {
+    56     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::MODEL_INVALID_IDENTIFIER_FORMAT, ['identifier' => $this->object, ])]);
     57                 }
     58             }
     59
     60             /**
     61              * @inheritDoc
     62              */
     63             #[Override]
     64             public static function schema(): SchemaInterface
     65             {
+    66    51x          return self::$schema ??= new Schema(
+    67    51x              className: self::class,
+    68    51x              properties: [
+    69    51x                  new SchemaProperty(name: 'user', type: 'string', required: true),
+    70    51x                  new SchemaProperty(name: 'relation', type: 'string', required: true),
+    71    51x                  new SchemaProperty(name: 'object', type: 'string', required: true),
+    72    51x                  new SchemaProperty(
+    73    51x                      name: 'condition',
+    74    51x                      type: 'object',
+    75    51x                      className: RelationshipCondition::class,
+    76    51x                      required: false,
+    77    51x                  ),
+    78    51x              ],
+    79    51x          );
     80             }
     81
     82             /**
     83              * @inheritDoc
     84              */
     85             #[Override]
     86             public function getCondition(): ?RelationshipConditionInterface
     87             {
+    88   169x          return $this->condition;
     89             }
     90
     91             /**
     92              * @inheritDoc
     93              */
     94             #[Override]
     95             public function getObject(): string
     96             {
+    97   267x          return $this->object;
     98             }
     99
    100             /**
    101              * @inheritDoc
    102              */
    103             #[Override]
    104             public function getRelation(): string
    105             {
+   106   277x          return $this->relation;
    107             }
    108
    109             /**
    110              * @inheritDoc
    111              */
    112             #[Override]
    113             public function getUser(): string
    114             {
+   115   291x          return $this->user;
    116             }
    117
    118             /**
    119              * @inheritDoc
    120              */
    121             #[Override]
    122             public function jsonSerialize(): array
    123             {
+   124   218x          $condition = null === $this->condition
+   125   196x              ? null
+   126    24x              : new RelationshipCondition($this->condition->getName(), $this->condition->getContext());
    127
+   128   218x          return array_filter([
+   129   218x              'user' => $this->user,
+   130   218x              'relation' => $this->relation,
+   131   218x              'object' => $this->object,
+   132   218x              'condition' => $condition?->jsonSerialize(),
+   133   218x          ], static fn ($value): bool => null !== $value);
    134             }
    135         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

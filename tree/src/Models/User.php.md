[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `User.php`

# `src/Models/User.php`

**100.0%** of lines covered: 50 of 50.

[View on GitHub](https://github.com/evansims/openfga-php/blob/471fa586f6f3ec67442b803b95db5960ee285ec2/src/Models/User.php) at `471fa58`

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
      7         use JsonSerializable;
      8         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
      9         use Override;
     10
     11         use function is_array;
     12         use function is_object;
     13         use function is_string;
     14
     15         /**
     16          * Represents a user or user specification in authorization contexts.
     17          *
     18          * A User can represent different types of entities in your authorization system:
     19          * a specific user object, a userset (group of users), a wildcard (all users
     20          * of a type), or a complex difference operation between user groups.
     21          *
     22          * This flexible model allows OpenFGA to handle various user identification
     23          * patterns, from simple "user:alice" references to complex computed user
     24          * groups based on relationships and rules.
     25          */
     26         final class User implements UserInterface
     27         {
     28             public const string OPENAPI_MODEL = 'User';
     29
     30             private static ?SchemaInterface $schema = null;
     31
     32             /**
     33              * @param mixed                       $object     The user object (string, UserObjectInterface, or other types)
     34              * @param UsersetUserInterface|null   $userset    Optional userset user specification
     35              * @param TypedWildcardInterface|null $wildcard   Optional wildcard type specification
     36              * @param DifferenceV1Interface|null  $difference Optional difference operation
     37              */
     38             public function __construct(
     39                 private readonly mixed $object = null,
     40                 private readonly ?UsersetUserInterface $userset = null,
     41                 private readonly ?TypedWildcardInterface $wildcard = null,
     42                 private readonly ?DifferenceV1Interface $difference = null,
     43             ) {
+    44    45x      }
     45
     46             /**
     47              * @inheritDoc
     48              */
     49             #[Override]
     50             public static function schema(): SchemaInterface
     51             {
+    52     4x          return self::$schema ??= new Schema(
+    53     4x              className: self::class,
+    54     4x              properties: [
+    55     4x                  new SchemaProperty(name: 'object', type: 'object', required: false),
+    56     4x                  new SchemaProperty(name: 'userset', type: 'object', className: UsersetUser::class, required: false),
+    57     4x                  new SchemaProperty(name: 'wildcard', type: 'object', className: TypedWildcard::class, required: false),
+    58     4x                  new SchemaProperty(name: 'difference', type: 'object', className: DifferenceV1::class, required: false),
+    59     4x              ],
+    60     4x          );
     61             }
     62
     63             /**
     64              * @inheritDoc
     65              */
     66             #[Override]
     67             public function getDifference(): ?DifferenceV1Interface
     68             {
+    69     3x          return $this->difference;
     70             }
     71
     72             /**
     73              * @inheritDoc
     74              */
     75             #[Override]
     76             public function getObject(): null | UserObjectInterface | string
     77             {
+    78    21x          if (null === $this->object || is_string($this->object) || $this->object instanceof UserObjectInterface) {
+    79    12x              return $this->object;
     80                 }
     81
     82                 // Handle plain object with type and id properties
+    83     9x          if (is_object($this->object) && property_exists($this->object, 'type') && property_exists($this->object, 'id')) {
     84                     /** @var mixed $type */
+    85     2x              $type = $this->object->type;
     86
     87                     /** @var mixed $id */
+    88     2x              $id = $this->object->id;
     89
+    90     2x              if (is_string($type) && is_string($id)) {
+    91     1x                  return new UserObject(
+    92     1x                      type: $type,
+    93     1x                      id: $id,
+    94     1x                  );
     95                     }
     96                 }
     97
     98                 // Handle array with type and id properties (from JSON decode)
+    99     8x          if (is_array($this->object) && isset($this->object['type'], $this->object['id'])) {
    100                     /** @var mixed $type */
+   101     1x              $type = $this->object['type'];
    102
    103                     /** @var mixed $id */
+   104     1x              $id = $this->object['id'];
    105
+   106     1x              if (is_string($type) && is_string($id)) {
+   107     1x                  return new UserObject(
+   108     1x                      type: $type,
+   109     1x                      id: $id,
+   110     1x                  );
    111                     }
    112                 }
    113
    114                 // If it's an object that can be converted to string
+   115     7x          if (is_object($this->object) && method_exists($this->object, '__toString')) {
+   116     1x              return (string) $this->object;
    117                 }
    118
    119                 // For legacy/test purposes, if it's a plain object with an id property, return it as a string
+   120     6x          if (is_object($this->object) && property_exists($this->object, 'id') && is_string($this->object->id)) {
+   121     3x              return $this->object->id;
    122                 }
    123
    124                 // For any other case, return null since we can't convert it
+   125     3x          return null;
    126             }
    127
    128             /**
    129              * @inheritDoc
    130              */
    131             #[Override]
    132             public function getUserset(): ?UsersetUserInterface
    133             {
+   134     6x          return $this->userset;
    135             }
    136
    137             /**
    138              * @inheritDoc
    139              */
    140             #[Override]
    141             public function getWildcard(): ?TypedWildcardInterface
    142             {
+   143     6x          return $this->wildcard;
    144             }
    145
    146             /**
    147              * @inheritDoc
    148              *
    149              * @return array<string, mixed>
    150              */
    151             #[Override]
    152             public function jsonSerialize(): array
    153             {
+   154    10x          return array_filter([
+   155    10x              'object' => $this->serializeObject(),
+   156    10x              'userset' => $this->userset?->jsonSerialize(),
+   157    10x              'wildcard' => $this->wildcard?->jsonSerialize(),
+   158    10x              'difference' => $this->difference?->jsonSerialize(),
+   159    10x          ], static fn ($value): bool => null !== $value);
    160             }
    161
    162             /**
    163              * Serializes the object property for JSON representation.
    164              *
    165              * Handles various object types including JsonSerializable objects,
    166              * objects with __toString methods, and plain objects.
    167              *
    168              * @return mixed The serialized object representation
    169              */
    170             private function serializeObject(): mixed
    171             {
+   172    10x          if (null === $this->object) {
+   173     6x              return null;
    174                 }
    175
+   176     6x          if ($this->object instanceof JsonSerializable) {
+   177     1x              return $this->object->jsonSerialize();
    178                 }
    179
+   180     5x          if (is_object($this->object) && method_exists($this->object, '__toString')) {
+   181     1x              return (string) $this->object;
    182                 }
    183
+   184     4x          if (is_object($this->object)) {
+   185     4x              return get_object_vars($this->object);
    186                 }
    187
    188                 // For arrays or other types, return as-is
    189                 return $this->object;
    190             }
    191         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

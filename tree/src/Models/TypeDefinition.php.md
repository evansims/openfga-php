[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `TypeDefinition.php`

# `src/Models/TypeDefinition.php`

**100.0%** of lines covered: 22 of 22.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Models/TypeDefinition.php) at `693d5ea`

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
      7         use OpenFGA\Models\Collections\{TypeDefinitionRelations, TypeDefinitionRelationsInterface};
      8         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
      9         use Override;
     10         use stdClass;
     11
     12         /**
     13          * Represents a type definition in your authorization model.
     14          *
     15          * A TypeDefinition defines an object type (like "document," "folder," "user")
     16          * and specifies the relations that can exist for objects of this type.
     17          * Each relation defines how users can be related to objects, such as "owner,"
     18          * "editor," or "viewer" relationships.
     19          *
     20          * Use this when defining the schema of object types and their allowed
     21          * relationships in your authorization model.
     22          */
     23         final class TypeDefinition implements TypeDefinitionInterface
     24         {
     25             public const string OPENAPI_MODEL = 'TypeDefinition';
     26
     27             private static ?SchemaInterface $schema = null;
     28
     29             /**
     30              * @param string                                $type      the type of the object that this definition is for
     31              * @param TypeDefinitionRelationsInterface|null $relations an array of relation names to Userset definitions
     32              * @param MetadataInterface|null                $metadata  An array whose keys are the name of the relation and whose value is the Metadata for that relation. It also holds information around the module name and source file if this model was constructed from a modular model.
     33              */
     34             public function __construct(
     35                 private readonly string $type,
     36                 private readonly ?TypeDefinitionRelationsInterface $relations = null,
     37                 private readonly ?MetadataInterface $metadata = null,
     38             ) {
+    39   541x      }
     40
     41             /**
     42              * @inheritDoc
     43              */
     44             #[Override]
     45             public static function schema(): SchemaInterface
     46             {
+    47  1045x          return self::$schema ??= new Schema(
+    48  1045x              className: self::class,
+    49  1045x              properties: [
+    50  1045x                  new SchemaProperty(name: 'type', type: 'string', required: true),
+    51  1045x                  new SchemaProperty(name: 'relations', type: 'object', className: TypeDefinitionRelations::class, required: false),
+    52  1045x                  new SchemaProperty(name: 'metadata', type: 'object', className: Metadata::class, required: false),
+    53  1045x              ],
+    54  1045x          );
     55             }
     56
     57             /**
     58              * @inheritDoc
     59              */
     60             #[Override]
     61             public function getMetadata(): ?MetadataInterface
     62             {
+    63   369x          return $this->metadata;
     64             }
     65
     66             /**
     67              * @inheritDoc
     68              */
     69             #[Override]
     70             public function getRelations(): ?TypeDefinitionRelationsInterface
     71             {
+    72   394x          return $this->relations;
     73             }
     74
     75             /**
     76              * @inheritDoc
     77              */
     78             #[Override]
     79             public function getType(): string
     80             {
+    81   404x          return $this->type;
     82             }
     83
     84             /**
     85              * @inheritDoc
     86              */
     87             #[Override]
     88             public function jsonSerialize(): array
     89             {
+    90   198x          $data = [
+    91   198x              'type' => $this->type,
+    92   198x          ];
     93
     94                 // Always include relations (even if empty)
+    95   198x          $relations = $this->relations;
     96
+    97   198x          if ($relations instanceof TypeDefinitionRelationsInterface && 0 < $relations->count()) {
+    98   177x              $data['relations'] = $relations->jsonSerialize();
     99                 } else {
+   100   195x              $data['relations'] = new stdClass; // Empty object for empty relations
    101                 }
    102
+   103   198x          if ($this->metadata instanceof MetadataInterface) {
+   104   181x              $data['metadata'] = $this->metadata->jsonSerialize();
    105                 }
    106
+   107   198x          return $data;
    108             }
    109         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

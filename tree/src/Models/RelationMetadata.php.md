[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `RelationMetadata.php`

# `src/Models/RelationMetadata.php`

**100.0%** of lines covered: 20 of 20.

[View on GitHub](https://github.com/evansims/openfga-php/blob/30d9d7c7fbfc832435c220d05ad46545c90427a9/src/Models/RelationMetadata.php) at `30d9d7c`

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
      7         use OpenFGA\Models\Collections\{RelationReferences, RelationReferencesInterface};
      8         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
      9         use Override;
     10
     11         /**
     12          * Contains metadata information about a relation in your authorization model.
     13          *
     14          * RelationMetadata provides additional context about how a relation behaves,
     15          * including which user types can be directly assigned to it and source
     16          * information for debugging. This helps with model validation and provides
     17          * insights into your authorization structure.
     18          *
     19          * Use this when you need to understand the constraints and properties of
     20          * specific relations in your authorization model.
     21          */
     22         final class RelationMetadata implements RelationMetadataInterface
     23         {
     24             public const string OPENAPI_MODEL = 'RelationMetadata';
     25
     26             private static ?SchemaInterface $schema = null;
     27
     28             /**
     29              * Create new metadata for a relation.
     30              *
     31              * @param string|null                      $module                   The module that defines the relation, or null for none
     32              * @param RelationReferencesInterface|null $directlyRelatedUserTypes The user types a tuple may give the relation to,
     33              *                                                                   such as `user` or `group#member`, or null for none
     34              * @param SourceInfoInterface|null         $sourceInfo               The file that defines the relation, or null if not known
     35              */
     36             public function __construct(
     37                 private readonly ?string $module = null,
     38                 private readonly ?RelationReferencesInterface $directlyRelatedUserTypes = null,
     39                 private readonly ?SourceInfoInterface $sourceInfo = null,
     40             ) {
+    41   439x      }
     42
     43             /**
     44              * @inheritDoc
     45              */
     46             #[Override]
     47             public static function schema(): SchemaInterface
     48             {
+    49  1112x          return self::$schema ??= new Schema(
+    50  1112x              className: self::class,
+    51  1112x              properties: [
+    52  1112x                  new SchemaProperty(name: 'module', type: 'string', required: false),
+    53  1112x                  new SchemaProperty(name: 'directly_related_user_types', type: 'object', className: RelationReferences::class, required: false),
+    54  1112x                  new SchemaProperty(name: 'source_info', type: 'object', className: SourceInfo::class, required: false),
+    55  1112x              ],
+    56  1112x          );
     57             }
     58
     59             /**
     60              * @inheritDoc
     61              */
     62             #[Override]
     63             public function getDirectlyRelatedUserTypes(): ?RelationReferencesInterface
     64             {
+    65   367x          return $this->directlyRelatedUserTypes;
     66             }
     67
     68             /**
     69              * @inheritDoc
     70              */
     71             #[Override]
     72             public function getModule(): ?string
     73             {
+    74     7x          return $this->module;
     75             }
     76
     77             /**
     78              * @inheritDoc
     79              */
     80             #[Override]
     81             public function getSourceInfo(): ?SourceInfoInterface
     82             {
+    83     5x          return $this->sourceInfo;
     84             }
     85
     86             /**
     87              * @inheritDoc
     88              */
     89             #[Override]
     90             public function jsonSerialize(): array
     91             {
+    92   185x          $result = [];
     93
+    94   185x          if (null !== $this->module && '' !== $this->module) {
+    95     6x              $result['module'] = $this->module;
     96                 }
     97
+    98   185x          if ($this->directlyRelatedUserTypes instanceof RelationReferencesInterface) {
+    99   179x              $result['directly_related_user_types'] = $this->directlyRelatedUserTypes->jsonSerialize();
    100                 }
    101
+   102   185x          if ($this->sourceInfo instanceof SourceInfoInterface) {
+   103     5x              $result['source_info'] = $this->sourceInfo->jsonSerialize();
    104                 }
    105
+   106   185x          return $result;
    107             }
    108         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

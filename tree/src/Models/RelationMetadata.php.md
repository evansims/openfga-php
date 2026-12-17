[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `RelationMetadata.php`

# `src/Models/RelationMetadata.php`

**100.0%** of lines covered: 20 of 20.

[View on GitHub](https://github.com/evansims/openfga-php/blob/23954728a8bdd4d60fa11e75cd64014fbaca01a0/src/Models/RelationMetadata.php) at `2395472`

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
     29              * @param string|null                      $module
     30              * @param RelationReferencesInterface|null $directlyRelatedUserTypes
     31              * @param SourceInfoInterface|null         $sourceInfo
     32              */
     33             public function __construct(
     34                 private readonly ?string $module = null,
     35                 private readonly ?RelationReferencesInterface $directlyRelatedUserTypes = null,
     36                 private readonly ?SourceInfoInterface $sourceInfo = null,
     37             ) {
+    38   439x      }
     39
     40             /**
     41              * @inheritDoc
     42              */
     43             #[Override]
     44             public static function schema(): SchemaInterface
     45             {
+    46   934x          return self::$schema ??= new Schema(
+    47   934x              className: self::class,
+    48   934x              properties: [
+    49   934x                  new SchemaProperty(name: 'module', type: 'string', required: false),
+    50   934x                  new SchemaProperty(name: 'directly_related_user_types', type: 'object', className: RelationReferences::class, required: false),
+    51   934x                  new SchemaProperty(name: 'source_info', type: 'object', className: SourceInfo::class, required: false),
+    52   934x              ],
+    53   934x          );
     54             }
     55
     56             /**
     57              * @inheritDoc
     58              */
     59             #[Override]
     60             public function getDirectlyRelatedUserTypes(): ?RelationReferencesInterface
     61             {
+    62   367x          return $this->directlyRelatedUserTypes;
     63             }
     64
     65             /**
     66              * @inheritDoc
     67              */
     68             #[Override]
     69             public function getModule(): ?string
     70             {
+    71     7x          return $this->module;
     72             }
     73
     74             /**
     75              * @inheritDoc
     76              */
     77             #[Override]
     78             public function getSourceInfo(): ?SourceInfoInterface
     79             {
+    80     5x          return $this->sourceInfo;
     81             }
     82
     83             /**
     84              * @inheritDoc
     85              */
     86             #[Override]
     87             public function jsonSerialize(): array
     88             {
+    89   185x          $result = [];
     90
+    91   185x          if (null !== $this->module && '' !== $this->module) {
+    92     6x              $result['module'] = $this->module;
     93                 }
     94
+    95   185x          if ($this->directlyRelatedUserTypes instanceof RelationReferencesInterface) {
+    96   179x              $result['directly_related_user_types'] = $this->directlyRelatedUserTypes->jsonSerialize();
     97                 }
     98
+    99   185x          if ($this->sourceInfo instanceof SourceInfoInterface) {
+   100     5x              $result['source_info'] = $this->sourceInfo->jsonSerialize();
    101                 }
    102
+   103   185x          return $result;
    104             }
    105         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

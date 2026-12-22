[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `Metadata.php`

# `src/Models/Metadata.php`

**100.0%** of lines covered: 20 of 20.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Models/Metadata.php) at `693d5ea`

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
      7         use OpenFGA\Models\Collections\RelationMetadataCollection;
      8         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
      9         use Override;
     10
     11         /**
     12          * Contains metadata information about type definitions in your authorization model.
     13          *
     14          * Metadata provides additional context about how your authorization types behave,
     15          * including module information, relation constraints, and source details.
     16          * This information helps with model validation, debugging, and understanding
     17          * the structure of your authorization system.
     18          *
     19          * Use this when you need insights into the properties and constraints of
     20          * your authorization model's type definitions.
     21          */
     22         final class Metadata implements MetadataInterface
     23         {
     24             public const string OPENAPI_MODEL = 'Metadata';
     25
     26             private static ?SchemaInterface $schema = null;
     27
     28             /**
     29              * Create new metadata for a type definition.
     30              *
     31              * @param string|null                     $module     Optional module name for organization
     32              * @param RelationMetadataCollection|null $relations  Optional collection of relation metadata
     33              * @param SourceInfoInterface|null        $sourceInfo Optional source information for debugging
     34              */
     35             public function __construct(
     36                 private readonly ?string $module = null,
     37                 private readonly ?RelationMetadataCollection $relations = null,
     38                 private readonly ?SourceInfoInterface $sourceInfo = null,
     39             ) {
+    40   435x      }
     41
     42             /**
     43              * @inheritDoc
     44              */
     45             #[Override]
     46             public static function schema(): SchemaInterface
     47             {
+    48  1045x          return self::$schema ??= new Schema(
+    49  1045x              className: self::class,
+    50  1045x              properties: [
+    51  1045x                  new SchemaProperty(name: 'module', type: 'string', required: false),
+    52  1045x                  new SchemaProperty(name: 'relations', type: 'object', className: RelationMetadataCollection::class, required: false),
+    53  1045x                  new SchemaProperty(name: 'source_info', type: 'object', className: SourceInfo::class, required: false),
+    54  1045x              ],
+    55  1045x          );
     56             }
     57
     58             /**
     59              * @inheritDoc
     60              */
     61             #[Override]
     62             public function getModule(): ?string
     63             {
+    64     6x          return $this->module;
     65             }
     66
     67             /**
     68              * @inheritDoc
     69              */
     70             #[Override]
     71             public function getRelations(): ?RelationMetadataCollection
     72             {
+    73   371x          return $this->relations;
     74             }
     75
     76             /**
     77              * @inheritDoc
     78              */
     79             #[Override]
     80             public function getSourceInfo(): ?SourceInfoInterface
     81             {
+    82     5x          return $this->sourceInfo;
     83             }
     84
     85             /**
     86              * @inheritDoc
     87              */
     88             #[Override]
     89             public function jsonSerialize(): array
     90             {
+    91   183x          $result = [];
     92
+    93   183x          if (null !== $this->module && '' !== $this->module) {
+    94     7x              $result['module'] = $this->module;
     95                 }
     96
+    97   183x          if ($this->relations instanceof RelationMetadataCollection) {
+    98   180x              $result['relations'] = $this->relations->jsonSerialize();
     99                 }
    100
+   101   183x          if ($this->sourceInfo instanceof SourceInfoInterface) {
+   102     6x              $result['source_info'] = $this->sourceInfo->jsonSerialize();
    103                 }
    104
+   105   183x          return $result;
    106             }
    107         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

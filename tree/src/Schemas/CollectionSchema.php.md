[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Schemas](README.md) / `CollectionSchema.php`

# `src/Schemas/CollectionSchema.php`

**100.0%** of lines covered: 10 of 10.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/Schemas/CollectionSchema.php) at `15127cd`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Schemas;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
      9         use OpenFGA\Messages;
     10         use OpenFGA\Translation\Translator;
     11         use Override;
     12         use ReflectionException;
     13
     14         /**
     15          * Schema definition specifically for validating and transforming collection data structures.
     16          *
     17          * This specialized schema handles arrays of objects, providing validation rules
     18          * for collections while ensuring each item conforms to the specified item type.
     19          * It supports wrapper keys for nested collection data and optional item requirements.
     20          *
     21          * @see CollectionSchemaInterface For the complete API specification
     22          */
     23         final readonly class CollectionSchema implements CollectionSchemaInterface
     24         {
     25             /**
     26              * Create a new collection schema definition.
     27              *
     28              * @param class-string $className    The fully qualified collection class name this schema defines
     29              * @param class-string $itemType     The fully qualified class name for individual items in the collection
     30              * @param bool         $requireItems Whether the collection must contain at least one item for validation to pass
     31              * @param string|null  $wrapperKey   Optional wrapper key for collections that expect data nested under a specific key (for example 'child' for Usersets)
     32              *
     33              * @throws ClientThrowable          If className or itemType are not valid, autoloadable classes
     34              * @throws InvalidArgumentException If message translation parameters are invalid
     35              * @throws ReflectionException      If exception location capture fails
     36              */
     37             public function __construct(
     38                 private string $className,
     39                 private string $itemType,
     40                 private bool $requireItems = false,
     41                 private ?string $wrapperKey = null,
     42             ) {
+    43    25x          if (! class_exists($this->className)) {
+    44     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::SCHEMA_CLASS_NOT_FOUND, ['className' => $this->className])]);
     45                 }
     46
+    47    24x          if (! class_exists($this->itemType)) {
+    48     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::SCHEMA_ITEM_TYPE_NOT_FOUND, ['itemType' => $this->itemType])]);
     49                 }
     50             }
     51
     52             /**
     53              * @inheritDoc
     54              */
     55             #[Override]
     56             public function getClassName(): string
     57             {
+    58  1127x          return $this->className;
     59             }
     60
     61             /**
     62              * @inheritDoc
     63              */
     64             #[Override]
     65             public function getItemType(): string
     66             {
+    67   523x          return $this->itemType;
     68             }
     69
     70             /**
     71              * @inheritDoc
     72              */
     73             #[Override]
     74             public function getProperties(): array
     75             {
     76                 // Collection schemas don't have properties in the traditional sense
+    77     1x          return [];
     78             }
     79
     80             /**
     81              * @inheritDoc
     82              */
     83             #[Override]
     84             public function getProperty(string $name): ?SchemaProperty
     85             {
     86                 // Collection schemas don't have properties in the traditional sense
+    87     1x          return null;
     88             }
     89
     90             /**
     91              * @inheritDoc
     92              */
     93             #[Override]
     94             public function getWrapperKey(): ?string
     95             {
+    96   513x          return $this->wrapperKey;
     97             }
     98
     99             /**
    100              * @inheritDoc
    101              */
    102             #[Override]
    103             public function requiresItems(): bool
    104             {
+   105   520x          return $this->requireItems;
    106             }
    107         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

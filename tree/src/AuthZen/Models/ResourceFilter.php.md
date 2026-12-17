[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [AuthZen](../README.md) / [Models](README.md) / `ResourceFilter.php`

# `src/AuthZen/Models/ResourceFilter.php`

**100.0%** of lines covered: 17 of 17.

[View on GitHub](https://github.com/evansims/openfga-php/blob/6b05b0c9bc98adc36c0397a55ae741ee5c1a706e/src/AuthZen/Models/ResourceFilter.php) at `6b05b0c`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | added | 100.0% | [#162 feat: add an experimental AuthZEN client](https://github.com/evansims/openfga-php/pull/162) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\AuthZen\Models;
      6
      7         use OpenFGA\Models\JsonObject;
      8         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
      9         use Override;
     10
     11         /**
     12          * The type of resource an AuthZEN resource search returns.
     13          *
     14          * Use one to ask, for example, which documents a user may read: `new ResourceFilter('document')`. The
     15          * search returns every matching resource of that type.
     16          *
     17          * @experimental Experimental in OpenFGA; may change in a minor release.
     18          *
     19          * @see ResourceFilterInterface
     20          * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
     21          */
     22         final class ResourceFilter implements ResourceFilterInterface
     23         {
     24             public const string OPENAPI_MODEL = 'ResourceFilter';
     25
     26             private static ?SchemaInterface $schema = null;
     27
     28             /**
     29              * @param string                    $type       The type of resource to search for, for example `'document'`
     30              * @param string|null               $id         An optional resource identifier, which the search ignores
     31              * @param array<string, mixed>|null $properties Optional attributes of the filter, for example
     32              *                                              `['owner' => 'anne']`; always sent as a JSON object
     33              *
     34              * @experimental Experimental in OpenFGA; may change in a minor release.
     35              */
     36             public function __construct(
     37                 private readonly string $type,
     38                 private readonly ?string $id = null,
     39                 private readonly ?array $properties = null,
     40             ) {
+    41    39x      }
     42
     43             /**
     44              * @inheritDoc
     45              *
     46              * @experimental Experimental in OpenFGA; may change in a minor release.
     47              */
     48             #[Override]
     49             public static function schema(): SchemaInterface
     50             {
+    51     3x          return self::$schema ??= new Schema(
+    52     3x              className: self::class,
+    53     3x              properties: [
+    54     3x                  new SchemaProperty(name: 'type', type: 'string', required: true),
+    55     3x                  new SchemaProperty(name: 'id', type: 'string', required: false),
+    56     3x                  new SchemaProperty(name: 'properties', type: 'object', format: 'map', required: false),
+    57     3x              ],
+    58     3x          );
     59             }
     60
     61             /**
     62              * @inheritDoc
     63              *
     64              * @experimental Experimental in OpenFGA; may change in a minor release.
     65              */
     66             #[Override]
     67             public function getId(): ?string
     68             {
+    69     2x          return $this->id;
     70             }
     71
     72             /**
     73              * @inheritDoc
     74              *
     75              * @experimental Experimental in OpenFGA; may change in a minor release.
     76              */
     77             #[Override]
     78             public function getProperties(): ?array
     79             {
+    80     2x          return $this->properties;
     81             }
     82
     83             /**
     84              * @inheritDoc
     85              *
     86              * @experimental Experimental in OpenFGA; may change in a minor release.
     87              */
     88             #[Override]
     89             public function getType(): string
     90             {
+    91     1x          return $this->type;
     92             }
     93
     94             /**
     95              * @inheritDoc
     96              *
     97              * @experimental Experimental in OpenFGA; may change in a minor release.
     98              */
     99             #[Override]
    100             public function jsonSerialize(): array
    101             {
+   102    21x          return array_filter([
+   103    21x              'type' => $this->type,
+   104    21x              'id' => $this->id,
+   105    21x              'properties' => null === $this->properties ? null : JsonObject::from($this->properties),
+   106    21x          ], static fn ($value): bool => null !== $value);
    107             }
    108         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

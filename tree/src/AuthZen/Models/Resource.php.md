[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [AuthZen](../README.md) / [Models](README.md) / `Resource.php`

# `src/AuthZen/Models/Resource.php`

**100.0%** of lines covered: 17 of 17.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/AuthZen/Models/Resource.php) at `693d5ea`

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
     12          * The object an AuthZEN request asks about, such as a document, folder or repository.
     13          *
     14          * Create one with the type and id of an object in your authorization model, such as
     15          * `new Resource('document', 'roadmap')`, to ask whether a subject may act on it. A resource search returns
     16          * its results as resources too.
     17          *
     18          * @experimental Experimental in OpenFGA; may change in a minor release.
     19          *
     20          * @see ResourceInterface
     21          * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
     22          */
     23         final class Resource implements ResourceInterface
     24         {
     25             public const string OPENAPI_MODEL = 'Resource';
     26
     27             private static ?SchemaInterface $schema = null;
     28
     29             /**
     30              * @param string                    $type       The resource's type in your authorization model, for example
     31              *                                              `'document'`
     32              * @param string                    $id         The resource's identifier within its type, for example `'roadmap'`
     33              * @param array<string, mixed>|null $properties Optional attributes of the resource, for example
     34              *                                              `['owner' => 'anne']`; always sent as a JSON object
     35              *
     36              * @experimental Experimental in OpenFGA; may change in a minor release.
     37              */
     38             public function __construct(
     39                 private readonly string $type,
     40                 private readonly string $id,
     41                 private readonly ?array $properties = null,
     42             ) {
+    43   122x      }
     44
     45             /**
     46              * @inheritDoc
     47              *
     48              * @experimental Experimental in OpenFGA; may change in a minor release.
     49              */
     50             #[Override]
     51             public static function schema(): SchemaInterface
     52             {
+    53    18x          return self::$schema ??= new Schema(
+    54    18x              className: self::class,
+    55    18x              properties: [
+    56    18x                  new SchemaProperty(name: 'type', type: 'string', required: true),
+    57    18x                  new SchemaProperty(name: 'id', type: 'string', required: true),
+    58    18x                  new SchemaProperty(name: 'properties', type: 'object', format: 'map', required: false),
+    59    18x              ],
+    60    18x          );
     61             }
     62
     63             /**
     64              * @inheritDoc
     65              *
     66              * @experimental Experimental in OpenFGA; may change in a minor release.
     67              */
     68             #[Override]
     69             public function getId(): string
     70             {
+    71     3x          return $this->id;
     72             }
     73
     74             /**
     75              * @inheritDoc
     76              *
     77              * @experimental Experimental in OpenFGA; may change in a minor release.
     78              */
     79             #[Override]
     80             public function getProperties(): ?array
     81             {
+    82     3x          return $this->properties;
     83             }
     84
     85             /**
     86              * @inheritDoc
     87              *
     88              * @experimental Experimental in OpenFGA; may change in a minor release.
     89              */
     90             #[Override]
     91             public function getType(): string
     92             {
+    93     2x          return $this->type;
     94             }
     95
     96             /**
     97              * @inheritDoc
     98              *
     99              * @experimental Experimental in OpenFGA; may change in a minor release.
    100              */
    101             #[Override]
    102             public function jsonSerialize(): array
    103             {
+   104    94x          return array_filter([
+   105    94x              'type' => $this->type,
+   106    94x              'id' => $this->id,
+   107    94x              'properties' => null === $this->properties ? null : JsonObject::from($this->properties),
+   108    94x          ], static fn ($value): bool => null !== $value);
    109             }
    110         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

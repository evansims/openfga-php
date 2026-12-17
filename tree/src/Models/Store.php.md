[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `Store.php`

# `src/Models/Store.php`

**100.0%** of lines covered: 27 of 27.

[View on GitHub](https://github.com/evansims/openfga-php/blob/3e3e6b4db0466c6a253835d5cd7c16b6f6e3e693/src/Models/Store.php) at `3e3e6b4`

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
      7         use DateTimeImmutable;
      8         use DateTimeInterface;
      9         use DateTimeZone;
     10         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
     11         use Override;
     12
     13         /**
     14          * Represents an OpenFGA authorization store that contains your permission data.
     15          *
     16          * A Store is a container for all your authorization data - the models, relationships,
     17          * and permission rules for a specific application or tenant. Each store is isolated
     18          * from others, allowing you to manage permissions for different applications or
     19          * environments separately.
     20          *
     21          * Think of a store as your application's dedicated permission database that holds
     22          * all the "who can do what" information for your system.
     23          */
     24         final class Store implements StoreInterface
     25         {
     26             public const string OPENAPI_MODEL = 'Store';
     27
     28             private static ?SchemaInterface $schema = null;
     29
     30             /**
     31              * @param string             $id        The unique identifier of the store
     32              * @param string             $name      The display name of the store
     33              * @param DateTimeInterface  $createdAt The timestamp when the store was created
     34              * @param DateTimeInterface  $updatedAt The timestamp when the store was last updated
     35              * @param ?DateTimeInterface $deletedAt Optional timestamp when the store was deleted
     36              */
     37             public function __construct(
     38                 private readonly string $id,
     39                 private readonly string $name,
     40                 private readonly DateTimeInterface $createdAt,
     41                 private readonly DateTimeInterface $updatedAt,
     42                 private readonly ?DateTimeInterface $deletedAt = null,
     43             ) {
+    44   396x      }
     45
     46             /**
     47              * @inheritDoc
     48              */
     49             #[Override]
     50             public static function schema(): SchemaInterface
     51             {
+    52    90x          return self::$schema ??= new Schema(
+    53    90x              className: self::class,
+    54    90x              properties: [
+    55    90x                  new SchemaProperty(name: 'id', type: 'string', required: true),
+    56    90x                  new SchemaProperty(name: 'name', type: 'string', required: true),
+    57    90x                  new SchemaProperty(name: 'created_at', type: 'string', format: 'datetime', required: true),
+    58    90x                  new SchemaProperty(name: 'updated_at', type: 'string', format: 'datetime', required: true),
+    59    90x                  new SchemaProperty(name: 'deleted_at', type: 'string', format: 'datetime', required: false),
+    60    90x              ],
+    61    90x          );
     62             }
     63
     64             /**
     65              * @inheritDoc
     66              */
     67             #[Override]
     68             public function getCreatedAt(): DateTimeInterface
     69             {
+    70     6x          return $this->createdAt;
     71             }
     72
     73             /**
     74              * @inheritDoc
     75              */
     76             #[Override]
     77             public function getDeletedAt(): ?DateTimeInterface
     78             {
+    79     7x          return $this->deletedAt;
     80             }
     81
     82             /**
     83              * @inheritDoc
     84              */
     85             #[Override]
     86             public function getId(): string
     87             {
+    88   203x          return $this->id;
     89             }
     90
     91             /**
     92              * @inheritDoc
     93              */
     94             #[Override]
     95             public function getName(): string
     96             {
+    97    18x          return $this->name;
     98             }
     99
    100             /**
    101              * @inheritDoc
    102              */
    103             #[Override]
    104             public function getUpdatedAt(): DateTimeInterface
    105             {
+   106     5x          return $this->updatedAt;
    107             }
    108
    109             /**
    110              * @inheritDoc
    111              */
    112             #[Override]
    113             public function jsonSerialize(): array
    114             {
+   115     5x          return array_filter([
+   116     5x              'id' => $this->id,
+   117     5x              'name' => $this->name,
+   118     5x              'created_at' => self::getUtcTimestamp($this->createdAt) ?? '',
+   119     5x              'updated_at' => self::getUtcTimestamp($this->updatedAt) ?? '',
+   120     5x              'deleted_at' => self::getUtcTimestamp($this->deletedAt),
+   121     5x          ], static fn ($value): bool => null !== $value);
    122             }
    123
    124             /**
    125              * Converts a DateTimeInterface to a UTC timestamp string in RFC3339 format.
    126              *
    127              * @param  ?DateTimeInterface $dateTime The datetime to convert, or null
    128              * @return string|null        The UTC timestamp string, or null if input is null
    129              */
    130             private static function getUtcTimestamp(?DateTimeInterface $dateTime): string | null
    131             {
+   132     5x          if (! $dateTime instanceof DateTimeInterface) {
+   133     4x              return null;
    134                 }
    135
+   136     5x          return ($dateTime instanceof DateTimeImmutable ? $dateTime : DateTimeImmutable::createFromInterface($dateTime))
+   137     5x              ->setTimezone(new DateTimeZone('UTC'))->format(DateTimeInterface::RFC3339);
    138             }
    139         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Models](README.md) / `TupleChange.php`

# `src/Models/TupleChange.php`

**100.0%** of lines covered: 24 of 24.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Models/TupleChange.php) at `693d5ea`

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
     10         use OpenFGA\Models\Enums\TupleOperation;
     11         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
     12         use Override;
     13
     14         /**
     15          * Represents a change to a relationship tuple in your authorization store.
     16          *
     17          * When you modify relationships in OpenFGA (adding or removing tuples), each change
     18          * is tracked as a TupleChange. This allows you to see the history of authorization
     19          * changes, audit permissions over time, and understand when relationships were
     20          * established or removed.
     21          *
     22          * Use this when you need to track or review the history of relationship changes
     23          * in your application, such as for compliance auditing or debugging permission issues.
     24          */
     25         final class TupleChange implements TupleChangeInterface
     26         {
     27             public const string OPENAPI_MODEL = 'TupleChange';
     28
     29             private static ?SchemaInterface $schema = null;
     30
     31             /**
     32              * Create a new tuple change record.
     33              *
     34              * @param TupleKeyInterface $tupleKey  The relationship tuple that was changed (user, relation, object)
     35              * @param TupleOperation    $operation Whether this was a WRITE (add) or DELETE (remove) operation
     36              * @param DateTimeImmutable $timestamp When this change occurred
     37              */
     38             public function __construct(
     39                 private readonly TupleKeyInterface $tupleKey,
     40                 private readonly TupleOperation $operation,
     41                 private readonly DateTimeImmutable $timestamp,
     42             ) {
+    43    33x      }
     44
     45             /**
     46              * Create TupleChange from array data.
     47              *
     48              * @param  array{tuple_key: TupleKeyInterface, operation: string, timestamp: DateTimeImmutable} $data The array data to convert
     49              * @return self                                                                                 The created TupleChange instance
     50              */
     51             public static function fromArray(array $data): self
     52             {
+    53    14x          return new self(
+    54    14x              tupleKey: $data['tuple_key'],
+    55    14x              operation: TupleOperation::from($data['operation']),
+    56    14x              timestamp: $data['timestamp'],
+    57    14x          );
     58             }
     59
     60             /**
     61              * @inheritDoc
     62              */
     63             #[Override]
     64             public static function schema(): SchemaInterface
     65             {
+    66    17x          return self::$schema ??= new Schema(
+    67    17x              className: self::class,
+    68    17x              properties: [
+    69    17x                  new SchemaProperty(name: 'tuple_key', type: 'object', className: TupleKey::class, required: true),
+    70    17x                  new SchemaProperty(name: 'operation', type: 'string', required: true),
+    71    17x                  new SchemaProperty(name: 'timestamp', type: 'string', format: 'datetime', required: true),
+    72    17x              ],
+    73    17x          );
     74             }
     75
     76             /**
     77              * @inheritDoc
     78              */
     79             #[Override]
     80             public function getOperation(): TupleOperation
     81             {
+    82     8x          return $this->operation;
     83             }
     84
     85             /**
     86              * @inheritDoc
     87              */
     88             #[Override]
     89             public function getTimestamp(): DateTimeImmutable
     90             {
+    91     7x          return $this->timestamp;
     92             }
     93
     94             /**
     95              * @inheritDoc
     96              */
     97             #[Override]
     98             public function getTupleKey(): TupleKeyInterface
     99             {
+   100    13x          return $this->tupleKey;
    101             }
    102
    103             /**
    104              * @inheritDoc
    105              */
    106             #[Override]
    107             public function jsonSerialize(): array
    108             {
+   109     5x          return [
+   110     5x              'tuple_key' => $this->tupleKey->jsonSerialize(),
+   111     5x              'operation' => $this->operation->value,
+   112     5x              'timestamp' => self::getUtcTimestamp($this->timestamp),
+   113     5x          ];
    114             }
    115
    116             /**
    117              * Converts a DateTimeInterface to a UTC timestamp string in RFC3339 format.
    118              *
    119              * @param  DateTimeInterface $dateTime The datetime to convert
    120              * @return string            The UTC timestamp string in RFC3339 format
    121              */
    122             private static function getUtcTimestamp(DateTimeInterface $dateTime): string
    123             {
+   124     5x          return ($dateTime instanceof DateTimeImmutable ? $dateTime : DateTimeImmutable::createFromInterface($dateTime))
+   125     5x              ->setTimezone(new DateTimeZone('UTC'))->format(DateTimeInterface::RFC3339);
    126             }
    127         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

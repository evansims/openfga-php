[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [Models](../README.md) / [Enums](README.md) / `Consistency.php`

# `src/Models/Enums/Consistency.php`

**100.0%** of lines covered: 13 of 13.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Models/Enums/Consistency.php) at `47f6198`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Models\Enums;
      6
      7         use OpenFGA\{Messages, Translation\Translator};
      8
      9         /**
     10          * Consistency levels for OpenFGA authorization queries.
     11          *
     12          * This enum defines the available consistency levels that control the trade-off
     13          * between data consistency and query performance in OpenFGA operations. Different
     14          * consistency levels affect how fresh the data needs to be when processing
     15          * authorization checks.
     16          *
     17          * @see https://openfga.dev/docs/interacting/consistency OpenFGA Consistency Documentation
     18          */
     19         enum Consistency: string
     20         {
     21             /**
     22              * Prioritize data consistency over query performance.
     23              *
     24              * This option ensures that authorization checks are performed against
     25              * the most up-to-date data, potentially at the cost of increased latency.
     26              * Use when accuracy is more important than speed.
     27              */
     28             case HIGHER_CONSISTENCY = 'HIGHER_CONSISTENCY';
     29
     30             /**
     31              * Prioritize query performance over data consistency.
     32              *
     33              * This option allows for faster authorization checks by potentially
     34              * using slightly stale data. Use when speed is more important than
     35              * having the absolute latest data.
     36              */
     37             case MINIMIZE_LATENCY = 'MINIMIZE_LATENCY';
     38
     39             /**
     40              * Use the default consistency level determined by the OpenFGA server.
     41              *
     42              * This option delegates the consistency decision to the server's
     43              * configuration, which may change based on deployment settings.
     44              */
     45             case UNSPECIFIED = 'UNSPECIFIED';
     46
     47             /**
     48              * Get a user-friendly description of this consistency level.
     49              *
     50              * Provides a descriptive explanation of what this consistency level means
     51              * for query behavior and performance characteristics.
     52              *
     53              * @return string A descriptive explanation of the consistency level
     54              */
     55             public function getDescription(): string
     56             {
+    57    13x          return match ($this) {
+    58    13x              self::HIGHER_CONSISTENCY => Translator::trans(Messages::CONSISTENCY_HIGHER_CONSISTENCY_DESCRIPTION),
+    59    10x              self::MINIMIZE_LATENCY => Translator::trans(Messages::CONSISTENCY_MINIMIZE_LATENCY_DESCRIPTION),
+    60    13x              self::UNSPECIFIED => Translator::trans(Messages::CONSISTENCY_UNSPECIFIED_DESCRIPTION),
+    61    13x          };
     62             }
     63
     64             /**
     65              * Check if this consistency level prioritizes data freshness.
     66              *
     67              * Useful for determining if a query will potentially have higher latency
     68              * in exchange for more up-to-date data.
     69              *
     70              * @return bool True if consistency is prioritized over performance, false otherwise
     71              */
     72             public function prioritizesConsistency(): bool
     73             {
+    74    17x          return match ($this) {
+    75    17x              self::HIGHER_CONSISTENCY => true,
+    76    17x              self::MINIMIZE_LATENCY, self::UNSPECIFIED => false,
+    77    17x          };
     78             }
     79
     80             /**
     81              * Check if this consistency level prioritizes query performance.
     82              *
     83              * Useful for determining if a query will potentially use stale data
     84              * in exchange for better performance.
     85              *
     86              * @return bool True if performance is prioritized over consistency, false otherwise
     87              */
     88             public function prioritizesPerformance(): bool
     89             {
+    90    17x          return match ($this) {
+    91    17x              self::MINIMIZE_LATENCY => true,
+    92    17x              self::HIGHER_CONSISTENCY, self::UNSPECIFIED => false,
+    93    17x          };
     94             }
     95         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

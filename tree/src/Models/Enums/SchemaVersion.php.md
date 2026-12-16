[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [Models](../README.md) / [Enums](README.md) / `SchemaVersion.php`

# `src/Models/Enums/SchemaVersion.php`

**100.0%** of lines covered: 11 of 11.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Models/Enums/SchemaVersion.php) at `47f6198`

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
      7         /**
      8          * OpenFGA authorization model schema versions.
      9          *
     10          * This enum defines the supported schema versions for authorization models in OpenFGA,
     11          * ensuring compatibility between client libraries and the OpenFGA service. Each schema
     12          * version represents a specific format and feature set for authorization models, with
     13          * newer versions introducing enhanced capabilities while maintaining backward compatibility
     14          * wherever possible.
     15          *
     16          * Schema versioning enables:
     17          * - Gradual migration between OpenFGA versions
     18          * - Feature availability validation
     19          * - Compatibility checking between clients and servers
     20          * - Forward and backward compatibility planning
     21          *
     22          * When creating authorization models, choose the appropriate schema version based on
     23          * the features you need and the OpenFGA service version you're targeting. Newer
     24          * schema versions provide access to the latest OpenFGA capabilities but may require
     25          * minimum service versions.
     26          *
     27          * @see https://openfga.dev/docs/modeling/getting-started OpenFGA Authorization Models
     28          * @see https://openfga.dev/docs/concepts#what-is-an-authorization-model Model Concepts
     29          */
     30         enum SchemaVersion: string
     31         {
     32             /**
     33              * Schema version 1.0 - Legacy authorization model format.
     34              *
     35              * This foundational schema version provides core relationship modeling capabilities
     36              * including basic type definitions, relations, and usersets. While still supported
     37              * for backward compatibility with existing deployments, this version has limitations
     38              * compared to newer schema versions.
     39              *
     40              * Features available in v1.0:
     41              * - Basic type definitions and relations
     42              * - Simple userset operations (direct, union, intersection)
     43              * - Fundamental relationship modeling
     44              *
     45              * Consider upgrading to v1.1 for access to advanced features like conditions
     46              * and enhanced relationship modeling capabilities.
     47              */
     48             case V1_0 = '1.0';
     49
     50             /**
     51              * Schema version 1.1 - Current standard authorization model format.
     52              *
     53              * This is the recommended schema version for new OpenFGA deployments, providing
     54              * comprehensive authorization modeling capabilities including advanced features
     55              * that enable sophisticated access control patterns. This version represents
     56              * the current state of the art in OpenFGA authorization modeling.
     57              *
     58              * Enhanced features in v1.1:
     59              * - Conditional relationships with runtime parameter evaluation
     60              * - Advanced type definition metadata and configuration
     61              * - Improved userset operations and relationship inheritance
     62              * - Enhanced debugging and introspection capabilities
     63              * - Full compatibility with all current OpenFGA service features
     64              *
     65              * Use this version for new projects and when migrating from v1.0 to access
     66              * the latest OpenFGA capabilities and performance improvements.
     67              */
     68             case V1_1 = '1.1';
     69
     70             /**
     71              * Compare this schema version with another version.
     72              *
     73              * Returns negative, zero, or positive value if this version is respectively
     74              * less than, equal to, or greater than the compared version.
     75              *
     76              * @param  SchemaVersion $other The version to compare against
     77              * @return int           Comparison result (-1, 0, or 1)
     78              *
     79              * @psalm-return -1|0|1
     80              */
     81             public function compareTo(SchemaVersion $other): int
     82             {
+    83     5x          return $this->getNumericVersion() <=> $other->getNumericVersion();
     84             }
     85
     86             /**
     87              * Get the numeric version as a float for comparison operations.
     88              *
     89              * Useful for version comparison logic and feature detection.
     90              *
     91              * @return float The numeric representation of the schema version
     92              */
     93             public function getNumericVersion(): float
     94             {
+    95     9x          return (float) $this->value;
     96             }
     97
     98             /**
     99              * Check if this is the latest schema version.
    100              *
    101              * Useful for determining if an authorization model is using the most
    102              * current feature set and capabilities.
    103              *
    104              * @return bool True if this is the latest schema version, false otherwise
    105              */
    106             public function isLatest(): bool
    107             {
+   108     7x          return self::V1_1 === $this;
    109             }
    110
    111             /**
    112              * Check if this is a legacy schema version.
    113              *
    114              * Legacy versions are still supported but may lack features available
    115              * in newer versions. Consider upgrading for better functionality.
    116              *
    117              * @return bool True if this is a legacy version, false otherwise
    118              */
    119             public function isLegacy(): bool
    120             {
+   121     4x          return match ($this) {
+   122     4x              self::V1_0 => true,
+   123     4x              self::V1_1 => false,
+   124     4x          };
    125             }
    126
    127             /**
    128              * Check if this schema version supports conditional relationships.
    129              *
    130              * Conditional relationships allow runtime parameter evaluation to determine
    131              * relationship validity, enabling context-aware authorization decisions.
    132              *
    133              * @return bool True if conditional relationships are supported, false otherwise
    134              */
    135             public function supportsConditions(): bool
    136             {
+   137     4x          return match ($this) {
+   138     4x              self::V1_1 => true,
+   139     4x              self::V1_0 => false,
+   140     4x          };
    141             }
    142         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

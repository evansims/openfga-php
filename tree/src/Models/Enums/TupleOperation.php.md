[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [Models](../README.md) / [Enums](README.md) / `TupleOperation.php`

# `src/Models/Enums/TupleOperation.php`

**100.0%** of lines covered: 13 of 13.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Models/Enums/TupleOperation.php) at `47f6198`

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
     10          * Operations that can be performed on relationship tuples in OpenFGA.
     11          *
     12          * This enum defines the available operations for managing relationship tuples through
     13          * the OpenFGA write API. Tuples represent the actual relationships between users,
     14          * objects, and relations that form the foundation of all authorization decisions.
     15          * These operations enable dynamic management of authorization data by adding and
     16          * removing relationships as your system evolves.
     17          *
     18          * Tuple operations are atomic and transactional, ensuring consistency in authorization
     19          * data. They can be batched together in write requests to perform multiple relationship
     20          * changes simultaneously, maintaining referential integrity across related permissions.
     21          *
     22          * These operations support:
     23          * - Dynamic permission assignment and revocation
     24          * - User lifecycle management (onboarding/offboarding)
     25          * - Role-based access control updates
     26          * - Temporary access grants and restrictions
     27          * - Organizational structure changes
     28          *
     29          * @see https://openfga.dev/docs/concepts#relationship-tuples OpenFGA Relationship Tuples
     30          * @see https://openfga.dev/docs/api/service#/Relationship%20Tuples/Write Write API Documentation
     31          */
     32         enum TupleOperation: string
     33         {
     34             /**
     35              * Delete operation for removing existing relationship tuples.
     36              *
     37              * This operation removes an existing relationship tuple from the authorization store,
     38              * effectively revoking the relationship between the specified user, object, and
     39              * relation. The deletion is immediate and will affect subsequent authorization
     40              * checks that depend on this relationship.
     41              *
     42              * Use cases for delete operations:
     43              * - Revoking user permissions when access should be removed
     44              * - User offboarding and access cleanup
     45              * - Removing temporary access grants that have expired
     46              * - Correcting incorrectly assigned permissions
     47              * - Organizational changes that require permission updates
     48              *
     49              * Deleting a tuple that does not exist is rejected by the server (HTTP 400)
     50              * and surfaces as a failure, so read before deleting when you are unsure
     51              * whether a relationship is present.
     52              */
     53             case TUPLE_OPERATION_DELETE = 'TUPLE_OPERATION_DELETE';
     54
     55             /**
     56              * Write operation for adding new relationship tuples.
     57              *
     58              * This operation adds a new relationship tuple to the authorization store,
     59              * establishing a relationship between the specified user, object, and relation.
     60              * The new relationship becomes immediately available for authorization checks
     61              * and will be considered in all relevant permission evaluations.
     62              *
     63              * Use cases for write operations:
     64              * - Granting users new permissions on resources
     65              * - User onboarding and initial access setup
     66              * - Dynamic role assignments and promotions
     67              * - Sharing permissions and delegation scenarios
     68              * - Creating group memberships and organizational relationships
     69              *
     70              * Writing a tuple that already exists is rejected by the server (HTTP 400)
     71              * and surfaces as a failure, so a grant cannot be blindly repeated.
     72              */
     73             case TUPLE_OPERATION_WRITE = 'TUPLE_OPERATION_WRITE';
     74
     75             /**
     76              * Get a user-friendly description of what this operation does.
     77              *
     78              * Provides a clear explanation of the operation's effect on authorization
     79              * data, useful for logging, auditing, and user interfaces.
     80              *
     81              * @return string A descriptive explanation of the operation
     82              */
     83             public function getDescription(): string
     84             {
+    85    11x          return match ($this) {
+    86    11x              self::TUPLE_OPERATION_WRITE => Translator::trans(Messages::TUPLE_OPERATION_WRITE_DESCRIPTION),
+    87    11x              self::TUPLE_OPERATION_DELETE => Translator::trans(Messages::TUPLE_OPERATION_DELETE_DESCRIPTION),
+    88    11x          };
     89             }
     90
     91             /**
     92              * Check if this operation adds permissions to the authorization store.
     93              *
     94              * Useful for understanding whether an operation will grant new access
     95              * or capabilities to users within the system.
     96              *
     97              * @return bool True if the operation adds permissions, false otherwise
     98              */
     99             public function grantsPermissions(): bool
    100             {
+   101    11x          return match ($this) {
+   102    11x              self::TUPLE_OPERATION_WRITE => true,
+   103    11x              self::TUPLE_OPERATION_DELETE => false,
+   104    11x          };
    105             }
    106
    107             /**
    108              * Check if this operation can be repeated without changing the outcome.
    109              *
    110              * Neither operation can be repeated blindly. OpenFGA rejects a write of a tuple
    111              * that already exists and a delete of a tuple that does not, so repeating an
    112              * operation that already succeeded fails. Read the tuple first when you are
    113              * unsure whether an earlier attempt reached the server.
    114              *
    115              * @return false Always false: OpenFGA rejects a repeated write or delete
    116              */
    117             public function isIdempotent(): bool
    118             {
+   119     8x          return false;
    120             }
    121
    122             /**
    123              * Check if this operation removes permissions from the authorization store.
    124              *
    125              * Useful for understanding whether an operation will revoke existing access
    126              * or capabilities from users within the system.
    127              *
    128              * @return bool True if the operation removes permissions, false otherwise
    129              */
    130             public function revokesPermissions(): bool
    131             {
+   132    11x          return match ($this) {
+   133    11x              self::TUPLE_OPERATION_DELETE => true,
+   134    11x              self::TUPLE_OPERATION_WRITE => false,
+   135    11x          };
    136             }
    137         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

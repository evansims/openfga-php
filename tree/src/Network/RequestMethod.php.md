[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestMethod.php`

# `src/Network/RequestMethod.php`

**100.0%** of lines covered: 12 of 12.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Network/RequestMethod.php) at `47f6198`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Network;
      6
      7         /**
      8          * HTTP request methods supported by the OpenFGA API.
      9          *
     10          * This enum defines the specific HTTP methods used for communicating with the OpenFGA
     11          * service, following standard HTTP semantics for different types of operations. Each
     12          * method corresponds to specific types of API operations based on their intended
     13          * semantic meaning and expected behavior.
     14          *
     15          * The OpenFGA API uses different HTTP methods to indicate the nature of the operation
     16          * being performed, following RESTful principles:
     17          * - GET for retrieving data without side effects
     18          * - POST for creating resources or performing operations with side effects
     19          * - PUT for updating or replacing existing resources
     20          * - DELETE for removing resources from the system
     21          *
     22          * Using the appropriate HTTP method ensures proper caching behavior, idempotency
     23          * characteristics, and compatibility with HTTP infrastructure components like
     24          * proxies, load balancers, and CDNs.
     25          *
     26          * @see https://openfga.dev/docs/api OpenFGA API Documentation
     27          * @see https://tools.ietf.org/html/rfc7231#section-4 HTTP Method Definitions
     28          */
     29         enum RequestMethod: string
     30         {
     31             /**
     32              * DELETE method for removing resources.
     33              *
     34              * Used for operations that remove resources from the OpenFGA system,
     35              * such as deleting stores, removing relationship tuples, or clearing
     36              * authorization data. DELETE operations are idempotent, meaning that
     37              * multiple identical requests have the same effect as a single request.
     38              *
     39              * Common OpenFGA operations using DELETE:
     40              * - Deleting authorization stores
     41              * - Removing relationship tuples
     42              * - Clearing assertion data
     43              */
     44             case DELETE = 'DELETE';
     45
     46             /**
     47              * GET method for retrieving data.
     48              *
     49              * Used for operations that retrieve information from the OpenFGA system
     50              * without causing any side effects or state changes. GET requests are
     51              * safe and idempotent, making them suitable for caching and repeated
     52              * execution without concern for unintended consequences.
     53              *
     54              * Common OpenFGA operations using GET:
     55              * - Listing authorization stores
     56              * - Reading relationship tuples
     57              * - Retrieving authorization models
     58              * - Fetching store metadata
     59              */
     60             case GET = 'GET';
     61
     62             /**
     63              * POST method for creating resources and performing operations.
     64              *
     65              * Used for operations that create new resources or perform actions that
     66              * may have side effects on the OpenFGA system. POST requests are neither
     67              * safe nor idempotent, as each request may create new resources or trigger
     68              * different system behaviors.
     69              *
     70              * Common OpenFGA operations using POST:
     71              * - Performing authorization checks
     72              * - Writing relationship tuples
     73              * - Creating authorization models
     74              * - Creating new stores
     75              * - Expanding relationship queries
     76              */
     77             case POST = 'POST';
     78
     79             /**
     80              * PUT method for updating or replacing resources.
     81              *
     82              * Used for operations that update existing resources or create resources
     83              * with client-specified identifiers. PUT requests are idempotent, meaning
     84              * that multiple identical requests result in the same final system state.
     85              *
     86              * Common OpenFGA operations using PUT:
     87              * - Updating store metadata
     88              * - Replacing authorization model configurations
     89              * - Updating assertion data
     90              */
     91             case PUT = 'PUT';
     92
     93             /**
     94              * Check if this HTTP method typically expects a request body.
     95              *
     96              * Useful for client implementations to determine whether to include
     97              * request body serialization and content-type headers.
     98              *
     99              * @return bool True if the method typically has a request body, false otherwise
    100              */
    101             public function hasRequestBody(): bool
    102             {
+   103    12x          return match ($this) {
+   104    12x              self::POST, self::PUT => true,
+   105    12x              self::GET, self::DELETE => false,
+   106    12x          };
    107             }
    108
    109             /**
    110              * Check if this HTTP method is idempotent.
    111              *
    112              * Idempotent methods can be called multiple times with the same effect.
    113              * This is useful for retry logic and caching decisions in HTTP clients.
    114              *
    115              * @return bool True if the method is idempotent, false otherwise
    116              */
    117             public function isIdempotent(): bool
    118             {
+   119    15x          return match ($this) {
+   120    15x              self::GET, self::PUT, self::DELETE => true,
+   121    15x              self::POST => false,
+   122    15x          };
    123             }
    124
    125             /**
    126              * Check if this HTTP method is safe.
    127              *
    128              * Safe methods do not modify server state and can be cached.
    129              * This is important for HTTP middleware and caching strategies.
    130              *
    131              * @return bool True if the method is safe, false otherwise
    132              */
    133             public function isSafe(): bool
    134             {
+   135    15x          return match ($this) {
+   136    15x              self::GET => true,
+   137    15x              self::POST, self::PUT, self::DELETE => false,
+   138    15x          };
    139             }
    140         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

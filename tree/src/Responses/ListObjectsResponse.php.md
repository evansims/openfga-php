[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Responses](README.md) / `ListObjectsResponse.php`

# `src/Responses/ListObjectsResponse.php`

**100.0%** of lines covered: 16 of 16.

[View on GitHub](https://github.com/evansims/openfga-php/blob/3e3e6b4db0466c6a253835d5cd7c16b6f6e3e693/src/Responses/ListObjectsResponse.php) at `3e3e6b4`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-16 | no change | 100.0% | [#160 fix: retry refused responses, honor Retry-After and bound result-less streams](https://github.com/evansims/openfga-php/pull/160) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Responses;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Exceptions\{NetworkException, SerializationException};
      9         use OpenFGA\Network\RequestManager;
     10         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
     11         use Override;
     12         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     13         use ReflectionException;
     14
     15         /**
     16          * Response containing a list of objects that a user has a specific relationship with.
     17          *
     18          * This response provides an array of object identifiers that the specified user
     19          * has the given relationship with. Use this to discover what resources a user
     20          * can access in your authorization system.
     21          *
     22          * @see ListObjectsResponseInterface For the complete API specification
     23          * @see https://openfga.dev/docs/api#/Relationship%20Queries/ListObjects
     24          */
     25         final class ListObjectsResponse extends Response implements ListObjectsResponseInterface
     26         {
     27             private static ?SchemaInterface $schema = null;
     28
     29             /**
     30              * Create a new list objects response instance.
     31              *
     32              * @param array<int, string> $objects The array of object identifiers returned by the list operation
     33              */
     34             public function __construct(
     35                 private readonly array $objects,
     36             ) {
+    37    11x      }
     38
     39             /**
     40              * @inheritDoc
     41              *
     42              * @throws InvalidArgumentException If message translation parameters are invalid
     43              * @throws NetworkException         If the API returns an error response
     44              * @throws ReflectionException      If exception location capture fails
     45              * @throws SerializationException   If JSON parsing or schema validation fails
     46              */
     47             #[Override]
     48             public static function fromResponse(
     49                 HttpResponseInterface $response,
     50                 HttpRequestInterface $request,
     51                 SchemaValidatorInterface $validator,
     52             ): ListObjectsResponseInterface {
     53                 // Handle successful responses
+    54     3x          if (200 === $response->getStatusCode()) {
+    55     1x              $data = self::parseResponse($response, $request);
     56
+    57     1x              $validator->registerSchema(self::schema());
     58
+    59     1x              return $validator->validateAndTransform($data, self::class);
     60                 }
     61
     62                 // Handle network errors
+    63     2x          RequestManager::handleResponseException(
+    64     2x              response: $response,
+    65     2x              request: $request,
+    66     2x          );
     67             }
     68
     69             /**
     70              * @inheritDoc
     71              */
     72             #[Override]
     73             public static function schema(): SchemaInterface
     74             {
+    75     3x          return self::$schema ??= new Schema(
+    76     3x              className: self::class,
+    77     3x              properties: [
+    78     3x                  new SchemaProperty(name: 'objects', type: 'array', items: ['type' => 'string'], required: true),
+    79     3x              ],
+    80     3x          );
     81             }
     82
     83             /**
     84              * @inheritDoc
     85              */
     86             #[Override]
     87             public function getObjects(): array
     88             {
+    89     9x          return $this->objects;
     90             }
     91         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Responses](README.md) / `ListTupleChangesResponse.php`

# `src/Responses/ListTupleChangesResponse.php`

**100.0%** of lines covered: 22 of 22.

[View on GitHub](https://github.com/evansims/openfga-php/blob/fab9cf94edd8760e45355f90fc00991942305e7b/src/Responses/ListTupleChangesResponse.php) at `fab9cf9`

## Uncovered lines

None.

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
      8         use JsonException;
      9         use OpenFGA\Exceptions\ClientThrowable;
     10         use OpenFGA\Models\Collections\{TupleChanges, TupleChangesInterface};
     11         use OpenFGA\Models\{RelationshipCondition, TupleChange, TupleKey};
     12         use OpenFGA\Network\RequestManager;
     13         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
     14         use Override;
     15         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     16         use ReflectionException;
     17
     18         /**
     19          * Response containing a paginated list of tuple changes from the store.
     20          *
     21          * This response provides a collection of tuple changes (additions, deletions) along
     22          * with pagination information for retrieving additional pages of results. Use this
     23          * to track the history of relationship changes in your authorization store.
     24          *
     25          * @see ListTupleChangesResponseInterface For the complete API specification
     26          * @see https://openfga.dev/docs/api#/Relationship%20Tuples/ReadChanges
     27          */
     28         final class ListTupleChangesResponse extends Response implements ListTupleChangesResponseInterface
     29         {
     30             private static ?SchemaInterface $schema = null;
     31
     32             /**
     33              * Create a new list tuple changes response instance.
     34              *
     35              * @param TupleChangesInterface $changes           The collection of tuple changes for the current page
     36              * @param ?string               $continuationToken Pagination token for fetching additional results, or null if no more pages exist
     37              */
     38             public function __construct(
     39                 private readonly TupleChangesInterface $changes,
     40                 private readonly ?string $continuationToken,
     41             ) {
+    42    26x      }
     43
     44             /**
     45              * @inheritDoc
     46              *
     47              * @throws ClientThrowable          If the response format is invalid or status code indicates an error
     48              * @throws InvalidArgumentException If message translation parameters are invalid
     49              * @throws JsonException            If the response body is not valid JSON
     50              * @throws ReflectionException      If exception location capture fails
     51              */
     52             #[Override]
     53             public static function fromResponse(
     54                 HttpResponseInterface $response,
     55                 HttpRequestInterface $request,
     56                 SchemaValidatorInterface $validator,
     57             ): ListTupleChangesResponseInterface {
+    58    25x          if (200 === $response->getStatusCode()) {
+    59    20x              $data = self::parseResponse($response, $request);
     60
+    61    20x              $validator->registerSchema(RelationshipCondition::schema());
+    62    20x              $validator->registerSchema(TupleKey::schema());
+    63    20x              $validator->registerSchema(TupleChange::schema());
+    64    20x              $validator->registerSchema(TupleChanges::schema());
+    65    20x              $validator->registerSchema(self::schema());
     66
+    67    20x              return $validator->validateAndTransform($data, self::class);
     68                 }
     69
+    70     5x          RequestManager::handleResponseException(
+    71     5x              response: $response,
+    72     5x              request: $request,
+    73     5x          );
     74             }
     75
     76             /**
     77              * @inheritDoc
     78              */
     79             #[Override]
     80             public static function schema(): SchemaInterface
     81             {
+    82    22x          return self::$schema ??= new Schema(
+    83    22x              className: self::class,
+    84    22x              properties: [
+    85    22x                  new SchemaProperty(name: 'changes', type: 'object', className: TupleChanges::class, required: true),
+    86    22x                  new SchemaProperty(name: 'continuation_token', type: 'string', required: false),
+    87    22x              ],
+    88    22x          );
     89             }
     90
     91             /**
     92              * @inheritDoc
     93              */
     94             #[Override]
     95             public function getChanges(): TupleChangesInterface
     96             {
+    97    17x          return $this->changes;
     98             }
     99
    100             /**
    101              * @inheritDoc
    102              */
    103             #[Override]
    104             public function getContinuationToken(): ?string
    105             {
+   106    19x          return '' === $this->continuationToken ? null : $this->continuationToken;
    107             }
    108         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

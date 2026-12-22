[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Responses](README.md) / `ReadTuplesResponse.php`

# `src/Responses/ReadTuplesResponse.php`

**100.0%** of lines covered: 22 of 22.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Responses/ReadTuplesResponse.php) at `693d5ea`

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
      8         use OpenFGA\Exceptions\{NetworkException, SerializationException};
      9         use OpenFGA\Models\Collections\{Tuples, TuplesInterface};
     10         use OpenFGA\Models\{RelationshipCondition, Tuple, TupleKey};
     11         use OpenFGA\Network\RequestManager;
     12         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
     13         use Override;
     14         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     15         use ReflectionException;
     16
     17         /**
     18          * Response containing a paginated list of relationship tuples.
     19          *
     20          * This response provides access to relationship tuples that match the query criteria,
     21          * with pagination support for handling large result sets. Each tuple represents a
     22          * specific relationship between a user and an object.
     23          *
     24          * @see ReadTuplesResponseInterface For the complete API specification
     25          */
     26         final class ReadTuplesResponse extends Response implements ReadTuplesResponseInterface
     27         {
     28             private static ?SchemaInterface $schema = null;
     29
     30             /**
     31              * Create a new read tuples response instance.
     32              *
     33              * @param TuplesInterface $tuples            The collection of relationship tuples for the current page
     34              * @param string|null     $continuationToken Pagination token for fetching additional results, or null if no more pages exist
     35              */
     36             public function __construct(
     37                 private readonly TuplesInterface $tuples,
     38                 private readonly ?string $continuationToken = null,
     39             ) {
+    40    56x      }
     41
     42             /**
     43              * @inheritDoc
     44              *
     45              * @throws InvalidArgumentException If message translation parameters are invalid
     46              * @throws NetworkException         If the API returns an error response
     47              * @throws ReflectionException      If exception location capture fails
     48              * @throws SerializationException   If JSON parsing or schema validation fails
     49              */
     50             #[Override]
     51             public static function fromResponse(
     52                 HttpResponseInterface $response,
     53                 HttpRequestInterface $request,
     54                 SchemaValidatorInterface $validator,
     55             ): ReadTuplesResponseInterface {
+    56    34x          if (200 === $response->getStatusCode()) {
+    57    26x              $data = self::parseResponse($response, $request);
     58
+    59    26x              $validator->registerSchema(RelationshipCondition::schema());
+    60    26x              $validator->registerSchema(TupleKey::schema());
+    61    26x              $validator->registerSchema(Tuple::schema());
+    62    26x              $validator->registerSchema(Tuples::schema());
+    63    26x              $validator->registerSchema(self::schema());
     64
+    65    26x              return $validator->validateAndTransform($data, self::class);
     66                 }
     67
+    68     8x          RequestManager::handleResponseException(
+    69     8x              response: $response,
+    70     8x              request: $request,
+    71     8x          );
     72             }
     73
     74             /**
     75              * @inheritDoc
     76              */
     77             #[Override]
     78             public static function schema(): SchemaInterface
     79             {
+    80    28x          return self::$schema ??= new Schema(
+    81    28x              className: self::class,
+    82    28x              properties: [
+    83    28x                  new SchemaProperty(name: 'tuples', type: 'object', className: Tuples::class, required: true),
+    84    28x                  new SchemaProperty(name: 'continuation_token', type: 'string', required: false),
+    85    28x              ],
+    86    28x          );
     87             }
     88
     89             /**
     90              * @inheritDoc
     91              */
     92             #[Override]
     93             public function getContinuationToken(): ?string
     94             {
+    95    29x          return '' === $this->continuationToken ? null : $this->continuationToken;
     96             }
     97
     98             /**
     99              * @inheritDoc
    100              */
    101             #[Override]
    102             public function getTuples(): TuplesInterface
    103             {
+   104    46x          return $this->tuples;
    105             }
    106         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

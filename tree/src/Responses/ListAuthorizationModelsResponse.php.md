[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Responses](README.md) / `ListAuthorizationModelsResponse.php`

# `src/Responses/ListAuthorizationModelsResponse.php`

**100.0%** of lines covered: 19 of 19.

[View on GitHub](https://github.com/evansims/openfga-php/blob/fab9cf94edd8760e45355f90fc00991942305e7b/src/Responses/ListAuthorizationModelsResponse.php) at `fab9cf9`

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
      9         use OpenFGA\Models\Collections\{AuthorizationModels, AuthorizationModelsInterface};
     10         use OpenFGA\Network\RequestManager;
     11         use OpenFGA\Schemas\{AuthorizationModelSchemas, Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
     12         use Override;
     13         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     14         use ReflectionException;
     15
     16         /**
     17          * Response containing a paginated list of authorization models.
     18          *
     19          * This response provides access to authorization models within a store, including
     20          * pagination support for handling large numbers of models. Each model includes
     21          * its ID, schema version, and complete type definitions.
     22          *
     23          * @see ListAuthorizationModelsResponseInterface For the complete API specification
     24          */
     25         final class ListAuthorizationModelsResponse extends Response implements ListAuthorizationModelsResponseInterface
     26         {
     27             private static ?SchemaInterface $schema = null;
     28
     29             /**
     30              * Create a new list authorization models response instance.
     31              *
     32              * @param AuthorizationModelsInterface $models            The collection of authorization models for the current page
     33              * @param ?string                      $continuationToken Pagination token for fetching additional results, or null if no more pages exist
     34              */
     35             public function __construct(
     36                 private readonly AuthorizationModelsInterface $models,
     37                 private readonly ?string $continuationToken = null,
     38             ) {
+    39    37x      }
     40
     41             /**
     42              * @inheritDoc
     43              *
     44              * @throws InvalidArgumentException If message translation parameters are invalid
     45              * @throws NetworkException         If the API returns an error response
     46              * @throws ReflectionException      If exception location capture fails
     47              * @throws SerializationException   If JSON parsing or schema validation fails
     48              */
     49             #[Override]
     50             public static function fromResponse(
     51                 HttpResponseInterface $response,
     52                 HttpRequestInterface $request,
     53                 SchemaValidatorInterface $validator,
     54             ): ListAuthorizationModelsResponseInterface {
+    55    32x          if (200 === $response->getStatusCode()) {
+    56    26x              $data = self::parseResponse($response, $request);
     57
+    58    26x              AuthorizationModelSchemas::register($validator);
+    59    26x              $validator->registerSchema(self::schema());
     60
+    61    26x              return $validator->validateAndTransform($data, self::class);
     62                 }
     63
+    64     6x          RequestManager::handleResponseException(
+    65     6x              response: $response,
+    66     6x              request: $request,
+    67     6x          );
     68             }
     69
     70             /**
     71              * @inheritDoc
     72              */
     73             #[Override]
     74             public static function schema(): SchemaInterface
     75             {
+    76    28x          return self::$schema ??= new Schema(
+    77    28x              className: self::class,
+    78    28x              properties: [
+    79    28x                  new SchemaProperty(name: 'authorization_models', type: 'object', className: AuthorizationModels::class, required: true, parameterName: 'models'),
+    80    28x                  new SchemaProperty(name: 'continuation_token', type: 'string', required: false),
+    81    28x              ],
+    82    28x          );
     83             }
     84
     85             /**
     86              * @inheritDoc
     87              */
     88             #[Override]
     89             public function getContinuationToken(): ?string
     90             {
+    91    19x          return '' === $this->continuationToken ? null : $this->continuationToken;
     92             }
     93
     94             /**
     95              * @inheritDoc
     96              */
     97             #[Override]
     98             public function getModels(): AuthorizationModelsInterface
     99             {
+   100    32x          return $this->models;
    101             }
    102         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

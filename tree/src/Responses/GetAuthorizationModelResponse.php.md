[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Responses](README.md) / `GetAuthorizationModelResponse.php`

# `src/Responses/GetAuthorizationModelResponse.php`

**100.0%** of lines covered: 17 of 17.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Responses/GetAuthorizationModelResponse.php) at `47f6198`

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
      9         use OpenFGA\Models\{AuthorizationModel, AuthorizationModelInterface};
     10         use OpenFGA\Network\RequestManager;
     11         use OpenFGA\Schemas\{AuthorizationModelSchemas, Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
     12         use Override;
     13         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     14         use ReflectionException;
     15
     16         /**
     17          * Response containing a specific authorization model from the store.
     18          *
     19          * This response provides the complete authorization model including type definitions,
     20          * relationships, and conditions. Use this to retrieve and examine the authorization
     21          * schema that defines how permissions work in your application.
     22          *
     23          * @see GetAuthorizationModelResponseInterface For the complete API specification
     24          * @see https://openfga.dev/docs/api#/Authorization%20Models/ReadAuthorizationModel
     25          */
     26         final class GetAuthorizationModelResponse extends Response implements GetAuthorizationModelResponseInterface
     27         {
     28             private static ?SchemaInterface $schema = null;
     29
     30             /**
     31              * Create a new get authorization model response instance.
     32              *
     33              * @param ?AuthorizationModelInterface $model The authorization model retrieved from the API
     34              */
     35             public function __construct(
     36                 private readonly ?AuthorizationModelInterface $model = null,
     37             ) {
+    38    24x      }
     39
     40             /**
     41              * @inheritDoc
     42              *
     43              * @throws InvalidArgumentException If message translation parameters are invalid
     44              * @throws NetworkException         If the API returns an error response
     45              * @throws ReflectionException      If exception location capture fails
     46              * @throws SerializationException   If JSON parsing or schema validation fails
     47              */
     48             #[Override]
     49             public static function fromResponse(
     50                 HttpResponseInterface $response,
     51                 HttpRequestInterface $request,
     52                 SchemaValidatorInterface $validator,
     53             ): GetAuthorizationModelResponseInterface {
     54                 // Handle successful responses
+    55    13x          if (200 === $response->getStatusCode()) {
+    56     9x              $data = self::parseResponse($response, $request);
     57
+    58     9x              AuthorizationModelSchemas::register($validator);
+    59     9x              $validator->registerSchema(self::schema());
     60
+    61     9x              return $validator->validateAndTransform($data, self::class);
     62                 }
     63
     64                 // Handle network errors
+    65     4x          RequestManager::handleResponseException(
+    66     4x              response: $response,
+    67     4x              request: $request,
+    68     4x          );
     69             }
     70
     71             /**
     72              * @inheritDoc
     73              */
     74             #[Override]
     75             public static function schema(): SchemaInterface
     76             {
+    77    11x          return self::$schema ??= new Schema(
+    78    11x              className: self::class,
+    79    11x              properties: [
+    80    11x                  new SchemaProperty(name: 'authorization_model', type: 'object', className: AuthorizationModel::class, required: false, parameterName: 'model'),
+    81    11x              ],
+    82    11x          );
     83             }
     84
     85             /**
     86              * @inheritDoc
     87              */
     88             #[Override]
     89             public function getModel(): ?AuthorizationModelInterface
     90             {
+    91    22x          return $this->model;
     92             }
     93         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

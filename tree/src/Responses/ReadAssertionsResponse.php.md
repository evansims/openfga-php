[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Responses](README.md) / `ReadAssertionsResponse.php`

# `src/Responses/ReadAssertionsResponse.php`

**100.0%** of lines covered: 24 of 24.

[View on GitHub](https://github.com/evansims/openfga-php/blob/a1facae8b7c2b4e4a88c76ad9fb6703f5464a8f7/src/Responses/ReadAssertionsResponse.php) at `a1facae`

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
      9         use OpenFGA\Models\{Assertion, AssertionTupleKey, RelationshipCondition, TupleKey};
     10         use OpenFGA\Models\Collections\{Assertions, AssertionsInterface, TupleKeys};
     11         use OpenFGA\Network\RequestManager;
     12         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
     13         use Override;
     14         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     15         use ReflectionException;
     16
     17         /**
     18          * Response containing test assertions associated with an authorization model.
     19          *
     20          * This response provides access to test assertions that validate authorization
     21          * model behavior. These assertions define expected outcomes for specific
     22          * authorization scenarios and help ensure model correctness.
     23          *
     24          * @see ReadAssertionsResponseInterface For the complete API specification
     25          */
     26         final class ReadAssertionsResponse extends Response implements ReadAssertionsResponseInterface
     27         {
     28             private static ?SchemaInterface $schema = null;
     29
     30             /**
     31              * Create a new read assertions response instance.
     32              *
     33              * @param ?AssertionsInterface $assertions The collection of assertions from the authorization model, or null if none defined
     34              * @param string               $model      The authorization model identifier containing these assertions
     35              */
     36             public function __construct(
     37                 private readonly ?AssertionsInterface $assertions,
     38                 private readonly string $model,
     39             ) {
+    40    38x      }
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
     55             ): ReadAssertionsResponseInterface {
+    56    18x          if (200 === $response->getStatusCode()) {
+    57    13x              $data = self::parseResponse($response, $request);
     58
     59                     // Register all required schemas
+    60    13x              $validator->registerSchema(AssertionTupleKey::schema());
+    61    13x              $validator->registerSchema(RelationshipCondition::schema());
+    62    13x              $validator->registerSchema(TupleKey::schema());
+    63    13x              $validator->registerSchema(TupleKeys::schema());
+    64    13x              $validator->registerSchema(Assertion::schema());
+    65    13x              $validator->registerSchema(Assertions::schema());
+    66    13x              $validator->registerSchema(self::schema());
     67
+    68    13x              return $validator->validateAndTransform($data, self::class);
     69                 }
     70
+    71     5x          RequestManager::handleResponseException(
+    72     5x              response: $response,
+    73     5x              request: $request,
+    74     5x          );
     75             }
     76
     77             /**
     78              * @inheritDoc
     79              */
     80             #[Override]
     81             public static function schema(): SchemaInterface
     82             {
+    83    15x          return self::$schema ??= new Schema(
+    84    15x              className: self::class,
+    85    15x              properties: [
+    86    15x                  new SchemaProperty(name: 'assertions', type: 'object', className: Assertions::class, required: false),
+    87    15x                  new SchemaProperty(name: 'authorization_model_id', type: 'string', required: true, parameterName: 'model'),
+    88    15x              ],
+    89    15x          );
     90             }
     91
     92             /**
     93              * @inheritDoc
     94              */
     95             #[Override]
     96             public function getAssertions(): ?AssertionsInterface
     97             {
+    98    36x          return $this->assertions;
     99             }
    100
    101             /**
    102              * @inheritDoc
    103              */
    104             #[Override]
    105             public function getModel(): string
    106             {
+   107    11x          return $this->model;
    108             }
    109         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

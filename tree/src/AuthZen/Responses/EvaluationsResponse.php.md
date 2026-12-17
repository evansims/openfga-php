[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [AuthZen](../README.md) / [Responses](README.md) / `EvaluationsResponse.php`

# `src/AuthZen/Responses/EvaluationsResponse.php`

**100.0%** of lines covered: 23 of 23.

[View on GitHub](https://github.com/evansims/openfga-php/blob/6b05b0c9bc98adc36c0397a55ae741ee5c1a706e/src/AuthZen/Responses/EvaluationsResponse.php) at `6b05b0c`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | added | 100.0% | [#162 feat: add an experimental AuthZEN client](https://github.com/evansims/openfga-php/pull/162) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\AuthZen\Responses;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\AuthZen\Models\Collections\{EvaluationResults, EvaluationResultsInterface};
      9         use OpenFGA\AuthZen\Models\EvaluationResult;
     10         use OpenFGA\Exceptions\{NetworkException, SerializationException};
     11         use OpenFGA\Network\RequestManager;
     12         use OpenFGA\Responses\Response;
     13         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
     14         use Override;
     15         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     16         use ReflectionException;
     17
     18         /**
     19          * The answers to a batch of AuthZEN access evaluations, decoded from the server's response.
     20          *
     21          * A response without evaluations reads as no results.
     22          *
     23          * @experimental Experimental in OpenFGA; may change in a minor release.
     24          *
     25          * @see EvaluationsResponseInterface
     26          * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
     27          */
     28         final class EvaluationsResponse extends Response implements EvaluationsResponseInterface
     29         {
     30             private readonly EvaluationResultsInterface $evaluations;
     31
     32             private static ?SchemaInterface $schema = null;
     33
     34             /**
     35              * @param EvaluationResultsInterface|null $evaluations The results in the order the server returned them, or null
     36              *                                                     for none
     37              *
     38              * @experimental Experimental in OpenFGA; may change in a minor release.
     39              */
     40             public function __construct(?EvaluationResultsInterface $evaluations = null)
     41             {
+    42    11x          $this->evaluations = $evaluations ?? new EvaluationResults;
     43             }
     44
     45             /**
     46              * @inheritDoc
     47              *
     48              * @throws InvalidArgumentException If message translation parameters are invalid
     49              * @throws NetworkException         If the API returns an error response, such as 404 when AuthZEN is not enabled
     50              * @throws ReflectionException      If exception location capture fails
     51              * @throws SerializationException   If JSON parsing or schema validation fails
     52              *
     53              * @experimental Experimental in OpenFGA; may change in a minor release.
     54              */
     55             #[Override]
     56             public static function fromResponse(
     57                 HttpResponseInterface $response,
     58                 HttpRequestInterface $request,
     59                 SchemaValidatorInterface $validator,
     60             ): EvaluationsResponseInterface {
+    61    11x          if (200 === $response->getStatusCode()) {
+    62     9x              $data = self::parseResponse($response, $request);
     63
+    64     9x              $validator->registerSchema(EvaluationResult::schema());
+    65     9x              $validator->registerSchema(EvaluationResults::schema());
+    66     9x              $validator->registerSchema(self::schema());
     67
+    68     9x              return $validator->validateAndTransform($data, self::class);
     69                 }
     70
+    71     2x          RequestManager::handleResponseException(
+    72     2x              response: $response,
+    73     2x              request: $request,
+    74     2x          );
     75             }
     76
     77             /**
     78              * @inheritDoc
     79              *
     80              * @experimental Experimental in OpenFGA; may change in a minor release.
     81              */
     82             #[Override]
     83             public static function schema(): SchemaInterface
     84             {
+    85     9x          return self::$schema ??= new Schema(
+    86     9x              className: self::class,
+    87     9x              properties: [
+    88     9x                  new SchemaProperty(
+    89     9x                      name: 'evaluations',
+    90     9x                      type: 'object',
+    91     9x                      className: EvaluationResults::class,
+    92     9x                      required: false,
+    93     9x                  ),
+    94     9x              ],
+    95     9x          );
     96             }
     97
     98             /**
     99              * @inheritDoc
    100              *
    101              * @experimental Experimental in OpenFGA; may change in a minor release.
    102              */
    103             #[Override]
    104             public function getEvaluations(): EvaluationResultsInterface
    105             {
+   106     5x          return $this->evaluations;
    107             }
    108         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

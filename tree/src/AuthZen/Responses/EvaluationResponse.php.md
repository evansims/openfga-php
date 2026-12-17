[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [AuthZen](../README.md) / [Responses](README.md) / `EvaluationResponse.php`

# `src/AuthZen/Responses/EvaluationResponse.php`

**100.0%** of lines covered: 18 of 18.

[View on GitHub](https://github.com/evansims/openfga-php/blob/6b05b0c9bc98adc36c0397a55ae741ee5c1a706e/src/AuthZen/Responses/EvaluationResponse.php) at `6b05b0c`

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
      8         use OpenFGA\Exceptions\{NetworkException, SerializationException};
      9         use OpenFGA\Network\RequestManager;
     10         use OpenFGA\Responses\Response;
     11         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
     12         use Override;
     13         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     14         use ReflectionException;
     15
     16         /**
     17          * The answer to an AuthZEN access evaluation, decoded from the server's response.
     18          *
     19          * @experimental Experimental in OpenFGA; may change in a minor release.
     20          *
     21          * @see EvaluationResponseInterface
     22          * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
     23          */
     24         final class EvaluationResponse extends Response implements EvaluationResponseInterface
     25         {
     26             private static ?SchemaInterface $schema = null;
     27
     28             /**
     29              * @param bool                      $decision Whether the subject may perform the action on the resource
     30              * @param array<string, mixed>|null $context  Details the server returned with the decision, or null for none
     31              *
     32              * @experimental Experimental in OpenFGA; may change in a minor release.
     33              */
     34             public function __construct(
     35                 private readonly bool $decision,
     36                 private readonly ?array $context = null,
     37             ) {
+    38    12x      }
     39
     40             /**
     41              * @inheritDoc
     42              *
     43              * @throws InvalidArgumentException If message translation parameters are invalid
     44              * @throws NetworkException         If the API returns an error response, such as 404 when AuthZEN is not enabled
     45              * @throws ReflectionException      If exception location capture fails
     46              * @throws SerializationException   If JSON parsing or schema validation fails
     47              *
     48              * @experimental Experimental in OpenFGA; may change in a minor release.
     49              */
     50             #[Override]
     51             public static function fromResponse(
     52                 HttpResponseInterface $response,
     53                 HttpRequestInterface $request,
     54                 SchemaValidatorInterface $validator,
     55             ): EvaluationResponseInterface {
+    56    14x          if (200 === $response->getStatusCode()) {
+    57    11x              $data = self::parseResponse($response, $request);
     58
+    59    11x              $validator->registerSchema(self::schema());
     60
+    61    11x              return $validator->validateAndTransform($data, self::class);
     62                 }
     63
+    64     3x          RequestManager::handleResponseException(
+    65     3x              response: $response,
+    66     3x              request: $request,
+    67     3x          );
     68             }
     69
     70             /**
     71              * @inheritDoc
     72              *
     73              * @experimental Experimental in OpenFGA; may change in a minor release.
     74              */
     75             #[Override]
     76             public static function schema(): SchemaInterface
     77             {
+    78    11x          return self::$schema ??= new Schema(
+    79    11x              className: self::class,
+    80    11x              properties: [
+    81    11x                  new SchemaProperty(name: 'decision', type: 'boolean', required: false, default: false),
+    82    11x                  new SchemaProperty(name: 'context', type: 'object', format: 'map', required: false),
+    83    11x              ],
+    84    11x          );
     85             }
     86
     87             /**
     88              * @inheritDoc
     89              *
     90              * @experimental Experimental in OpenFGA; may change in a minor release.
     91              */
     92             #[Override]
     93             public function getContext(): ?array
     94             {
+    95     5x          return $this->context;
     96             }
     97
     98             /**
     99              * @inheritDoc
    100              *
    101              * @experimental Experimental in OpenFGA; may change in a minor release.
    102              */
    103             #[Override]
    104             public function getDecision(): bool
    105             {
+   106     5x          return $this->decision;
    107             }
    108         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

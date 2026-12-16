[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Responses](README.md) / `BatchCheckResponse.php`

# `src/Responses/BatchCheckResponse.php`

**100.0%** of lines covered: 22 of 22.

[View on GitHub](https://github.com/evansims/openfga-php/blob/a1facae8b7c2b4e4a88c76ad9fb6703f5464a8f7/src/Responses/BatchCheckResponse.php) at `a1facae`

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
      9         use OpenFGA\Models\{BatchCheckSingleResult, BatchCheckSingleResultInterface};
     10         use OpenFGA\Network\RequestManager;
     11         use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
     12         use Override;
     13         use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
     14         use ReflectionException;
     15
     16         use function is_array;
     17         use function is_string;
     18
     19         /**
     20          * Response containing the results of a batch authorization check.
     21          *
     22          * This response contains a map of correlation IDs to check results, allowing
     23          * you to match each result back to the original check request using the
     24          * correlation ID that was provided in the batch request.
     25          *
     26          * @see BatchCheckResponseInterface For the complete API specification
     27          * @see https://openfga.dev/docs/api#/Relationship%20Queries/BatchCheck
     28          */
     29         final class BatchCheckResponse extends Response implements BatchCheckResponseInterface
     30         {
     31             private static ?SchemaInterface $schema = null;
     32
     33             /**
     34              * Create a new batch check response instance.
     35              *
     36              * @param array<string, BatchCheckSingleResultInterface> $result Map of correlation ID to check result
     37              */
     38             public function __construct(
     39                 private readonly array $result = [],
     40             ) {
+    41    28x      }
     42
     43             /**
     44              * @inheritDoc
     45              *
     46              * @throws InvalidArgumentException If message translation parameters are invalid
     47              * @throws NetworkException         If the API returns an error response
     48              * @throws ReflectionException      If exception location capture fails
     49              * @throws SerializationException   If JSON parsing or schema validation fails
     50              */
     51             #[Override]
     52             public static function fromResponse(
     53                 HttpResponseInterface $response,
     54                 HttpRequestInterface $request,
     55                 SchemaValidatorInterface $validator,
     56             ): static {
+    57    13x          if (200 === $response->getStatusCode()) {
+    58    12x              $body = self::parseResponse($response, $request);
     59
+    60    12x              $validator->registerSchema(self::schema());
     61
+    62    12x              $result = [];
     63
+    64    12x              if (isset($body['result']) && is_array($body['result'])) {
     65                         /** @var mixed $resultData */
+    66     9x                  foreach ($body['result'] as $correlationId => $resultData) {
+    67     7x                      if (is_string($correlationId) && is_array($resultData)) {
     68                                 /** @var array<string, mixed> $resultData */
+    69     7x                          $result[$correlationId] = BatchCheckSingleResult::fromArray($resultData);
     70                             }
     71                         }
     72                     }
     73
+    74    12x              return new self(result: $result);
     75                 }
     76
+    77     1x          RequestManager::handleResponseException(
+    78     1x              response: $response,
+    79     1x              request: $request,
+    80     1x          );
     81             }
     82
     83             /**
     84              * @inheritDoc
     85              *
     86              * @throws ReflectionException If schema reflection fails
     87              */
     88             public static function schema(): SchemaInterface
     89             {
+    90    14x          return self::$schema ??= new Schema(
+    91    14x              className: self::class,
+    92    14x              properties: [
+    93    14x                  new SchemaProperty(name: 'result', type: 'object', required: false),
+    94    14x              ],
+    95    14x          );
     96             }
     97
     98             /**
     99              * @inheritDoc
    100              */
    101             #[Override]
    102             public function getResult(): array
    103             {
+   104     7x          return $this->result;
    105             }
    106
    107             /**
    108              * @inheritDoc
    109              */
    110             #[Override]
    111             public function getResultForCorrelationId(string $correlationId): ?BatchCheckSingleResultInterface
    112             {
+   113    20x          return $this->result[$correlationId] ?? null;
    114             }
    115         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Responses](README.md) / `BatchCheckResponse.php`

# `src/Responses/BatchCheckResponse.php`

**100.0%** of lines covered: 22 of 22.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Responses/BatchCheckResponse.php) at `693d5ea`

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
     17
     18         /**
     19          * Response containing the results of a batch authorization check.
     20          *
     21          * This response contains a map of correlation IDs to check results, allowing
     22          * you to match each result back to the original check request using the
     23          * correlation ID that was provided in the batch request.
     24          *
     25          * @see BatchCheckResponseInterface For the complete API specification
     26          * @see https://openfga.dev/docs/api#/Relationship%20Queries/BatchCheck
     27          */
     28         final class BatchCheckResponse extends Response implements BatchCheckResponseInterface
     29         {
     30             private static ?SchemaInterface $schema = null;
     31
     32             /**
     33              * Create a new batch check response instance.
     34              *
     35              * @param array<array-key, BatchCheckSingleResultInterface> $result Map of correlation ID to check result
     36              */
     37             public function __construct(
     38                 private readonly array $result = [],
     39             ) {
+    40    35x      }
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
     55             ): static {
+    56    21x          if (200 === $response->getStatusCode()) {
+    57    19x              $body = self::parseResponse($response, $request);
     58
+    59    19x              $validator->registerSchema(self::schema());
     60
+    61    19x              $result = [];
     62
+    63    19x              if (isset($body['result']) && is_array($body['result'])) {
     64                         /** @var mixed $resultData */
+    65    16x                  foreach ($body['result'] as $correlationId => $resultData) {
+    66    14x                      if (is_array($resultData)) {
     67                                 /** @var array<string, mixed> $resultData */
+    68    14x                          $result[$correlationId] = BatchCheckSingleResult::fromArray($resultData);
     69                             }
     70                         }
     71                     }
     72
+    73    19x              return new self(result: $result);
     74                 }
     75
+    76     2x          RequestManager::handleResponseException(
+    77     2x              response: $response,
+    78     2x              request: $request,
+    79     2x          );
     80             }
     81
     82             /**
     83              * @inheritDoc
     84              *
     85              * @throws ReflectionException If schema reflection fails
     86              */
     87             public static function schema(): SchemaInterface
     88             {
+    89    21x          return self::$schema ??= new Schema(
+    90    21x              className: self::class,
+    91    21x              properties: [
+    92    21x                  new SchemaProperty(name: 'result', type: 'object', required: false),
+    93    21x              ],
+    94    21x          );
     95             }
     96
     97             /**
     98              * @inheritDoc
     99              */
    100             #[Override]
    101             public function getResult(): array
    102             {
+   103    13x          return $this->result;
    104             }
    105
    106             /**
    107              * @inheritDoc
    108              */
    109             #[Override]
    110             public function getResultForCorrelationId(string $correlationId): ?BatchCheckSingleResultInterface
    111             {
+   112    26x          return $this->result[$correlationId] ?? null;
    113             }
    114         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

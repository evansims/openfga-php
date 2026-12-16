[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Repositories](README.md) / `HttpAssertionRepository.php`

# `src/Repositories/HttpAssertionRepository.php`

**100.0%** of lines covered: 33 of 33.

[View on GitHub](https://github.com/evansims/openfga-php/blob/a1facae8b7c2b4e4a88c76ad9fb6703f5464a8f7/src/Repositories/HttpAssertionRepository.php) at `a1facae`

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
      5         namespace OpenFGA\Repositories;
      6
      7         use OpenFGA\Models\Collections\AssertionsInterface;
      8         use OpenFGA\Requests\{ReadAssertionsRequest, WriteAssertionsRequest};
      9         use OpenFGA\Responses\{ReadAssertionsResponse, WriteAssertionsResponse};
     10         use OpenFGA\Results\{Failure, Success, SuccessInterface};
     11         use OpenFGA\Schemas\SchemaValidatorInterface;
     12         use OpenFGA\Services\HttpServiceInterface;
     13         use Override;
     14         use Psr\Http\Message\RequestInterface;
     15         use RuntimeException;
     16         use Throwable;
     17
     18         /**
     19          * HTTP implementation of assertion repository for OpenFGA API communication.
     20          *
     21          * This repository handles assertion operations by communicating with the OpenFGA
     22          * HTTP API. It transforms business operations into HTTP requests and responses,
     23          * handling serialization, deserialization, and error management.
     24          *
     25          * @see AssertionRepositoryInterface Repository interface
     26          * @see HttpServiceInterface HTTP service dependency
     27          */
     28         final readonly class HttpAssertionRepository implements AssertionRepositoryInterface
     29         {
     30             /**
     31              * Create a new HTTP assertion repository instance.
     32              *
     33              * @param HttpServiceInterface     $httpService HTTP service for API communication
     34              * @param SchemaValidatorInterface $validator   Schema validator for response validation
     35              * @param string                   $storeId     Store ID for scoped operations
     36              */
     37             public function __construct(
     38                 private HttpServiceInterface $httpService,
     39                 private SchemaValidatorInterface $validator,
     40                 private string $storeId,
     41             ) {
+    42    30x      }
     43
     44             /**
     45              * @inheritDoc
     46              */
     47             #[Override]
     48             public function read(string $authorizationModelId): Failure | Success | SuccessInterface
     49             {
     50                 try {
+    51    14x              $request = new ReadAssertionsRequest(
+    52    14x                  store: $this->storeId,
+    53    14x                  model: $authorizationModelId,
+    54    14x              );
     55
+    56    14x              $httpResponse = $this->httpService->send($request);
     57
+    58    10x              $lastRequest = $this->httpService->getLastRequest();
     59
+    60    10x              if (! $lastRequest instanceof RequestInterface) {
+    61     1x                  throw new RuntimeException('No HTTP request available');
     62                     }
     63
+    64     9x              $response = ReadAssertionsResponse::fromResponse(
+    65     9x                  $httpResponse,
+    66     9x                  $lastRequest,
+    67     9x                  $this->validator,
+    68     9x              );
     69
+    70     6x              return new Success($response);
+    71     8x          } catch (Throwable $throwable) {
+    72     8x              return new Failure($throwable);
     73                 }
     74             }
     75
     76             /**
     77              * @inheritDoc
     78              */
     79             #[Override]
     80             public function write(string $authorizationModelId, AssertionsInterface $assertions): Failure | Success | SuccessInterface
     81             {
     82                 try {
+    83     7x              $request = new WriteAssertionsRequest(
+    84     7x                  assertions: $assertions,
+    85     7x                  store: $this->storeId,
+    86     7x                  model: $authorizationModelId,
+    87     7x              );
     88
+    89     7x              $httpResponse = $this->httpService->send($request);
     90
+    91     2x              $lastRequest = $this->httpService->getLastRequest();
     92
+    93     2x              if (! $lastRequest instanceof RequestInterface) {
+    94     1x                  throw new RuntimeException('No HTTP request available');
     95                     }
     96
+    97     1x              WriteAssertionsResponse::fromResponse(
+    98     1x                  $httpResponse,
+    99     1x                  $lastRequest,
+   100     1x                  $this->validator,
+   101     1x              );
    102
    103                     return new Success(true);
+   104     7x          } catch (Throwable $throwable) {
+   105     7x              return new Failure($throwable);
    106                 }
    107             }
    108         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

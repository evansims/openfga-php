[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Repositories](README.md) / `HttpAssertionRepository.php`

# `src/Repositories/HttpAssertionRepository.php`

**100.0%** of lines covered: 28 of 28.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Repositories/HttpAssertionRepository.php) at `47f6198`

## Uncovered lines

None.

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
+    42    28x      }
     43
     44             /**
     45              * @inheritDoc
     46              */
     47             #[Override]
     48             public function read(string $authorizationModelId): Failure | Success | SuccessInterface
     49             {
     50                 try {
+    51    13x              $request = new ReadAssertionsRequest(
+    52    13x                  store: $this->storeId,
+    53    13x                  model: $authorizationModelId,
+    54    13x              );
     55
+    56    13x              $httpResponse = $this->httpService->send($request);
     57
+    58     9x              $lastRequest = $this->httpService->getLastRequest();
     59
+    60     9x              if (! $lastRequest instanceof RequestInterface) {
+    61     1x                  throw new RuntimeException('No HTTP request available');
     62                     }
     63
+    64     8x              $response = ReadAssertionsResponse::fromResponse(
+    65     8x                  $httpResponse,
+    66     8x                  $lastRequest,
+    67     8x                  $this->validator,
+    68     8x              );
     69
+    70     6x              return new Success($response);
+    71     7x          } catch (Throwable $throwable) {
+    72     7x              return new Failure($throwable);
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
+    83     6x              $request = new WriteAssertionsRequest(
+    84     6x                  assertions: $assertions,
+    85     6x                  store: $this->storeId,
+    86     6x                  model: $authorizationModelId,
+    87     6x              );
     88
+    89     6x              $httpResponse = $this->httpService->send($request);
     90
+    91     1x              $lastRequest = $this->httpService->getLastRequest();
     92
+    93     1x              if (! $lastRequest instanceof RequestInterface) {
+    94     1x                  throw new RuntimeException('No HTTP request available');
     95                     }
     96
     97                     WriteAssertionsResponse::fromResponse(
     98                         $httpResponse,
     99                         $lastRequest,
    100                         $this->validator,
    101                     );
    102
    103                     return new Success(true);
+   104     6x          } catch (Throwable $throwable) {
+   105     6x              return new Failure($throwable);
    106                 }
    107             }
    108         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `ListAuthorizationModelsRequest.php`

# `src/Requests/ListAuthorizationModelsRequest.php`

**100.0%** of lines covered: 16 of 16.

[View on GitHub](https://github.com/evansims/openfga-php/blob/a1facae8b7c2b4e4a88c76ad9fb6703f5464a8f7/src/Requests/ListAuthorizationModelsRequest.php) at `a1facae`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Requests;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
      9         use OpenFGA\Messages;
     10         use OpenFGA\Network\{RequestContext, RequestMethod};
     11         use OpenFGA\Translation\Translator;
     12         use Override;
     13         use Psr\Http\Message\StreamFactoryInterface;
     14         use ReflectionException;
     15
     16         /**
     17          * Request for listing all authorization models in a store.
     18          *
     19          * This request retrieves a paginated list of authorization models, including
     20          * their IDs and metadata. It's useful for browsing available models, model
     21          * management interfaces, and selecting models for operations.
     22          *
     23          * @see ListAuthorizationModelsRequestInterface For the complete API specification
     24          * @see https://openfga.dev/docs/api#/Authorization%20Models/ListAuthorizationModels List authorization models API endpoint
     25          */
     26         final readonly class ListAuthorizationModelsRequest implements ListAuthorizationModelsRequestInterface
     27         {
     28             /**
     29              * Create a new authorization models listing request.
     30              *
     31              * @param string      $store             The ID of the store containing the authorization models
     32              * @param string|null $continuationToken Token for pagination to get the next page of results
     33              * @param int|null    $pageSize          Maximum number of models to return per page
     34              *
     35              * @throws ClientThrowable          If the store ID is empty, "." or ".."
     36              * @throws InvalidArgumentException If message translation parameters are invalid
     37              * @throws ReflectionException      If exception location capture fails
     38              */
     39             public function __construct(
     40                 private string $store,
     41                 private ?string $continuationToken = null,
     42                 private ?int $pageSize = null,
     43             ) {
+    44    29x          if ('' === $this->store) {
+    45     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     46                 }
     47
+    48    28x          PathSegment::assertStore($this->store);
     49             }
     50
     51             /**
     52              * @inheritDoc
     53              */
     54             #[Override]
     55             public function getContinuationToken(): ?string
     56             {
+    57    25x          return $this->continuationToken;
     58             }
     59
     60             /**
     61              * @inheritDoc
     62              */
     63             #[Override]
     64             public function getPageSize(): ?int
     65             {
+    66    25x          return $this->pageSize;
     67             }
     68
     69             /**
     70              * @inheritDoc
     71              */
     72             #[Override]
     73             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
     74             {
+    75    23x          $params = array_filter([
+    76    23x              'continuation_token' => $this->getContinuationToken(),
+    77    23x              'page_size' => $this->getPageSize(),
+    78    23x          ], static fn ($v): bool => null !== $v);
     79
+    80    23x          $query = [] !== $params ? '?' . http_build_query($params) : '';
     81
+    82    23x          return new RequestContext(
+    83    23x              method: RequestMethod::GET,
+    84    23x              url: '/stores/' . PathSegment::encode($this->store) . '/authorization-models' . $query,
+    85    23x              resendable: true,
+    86    23x          );
     87             }
     88
     89             /**
     90              * @inheritDoc
     91              */
     92             #[Override]
     93             public function getStore(): string
     94             {
+    95     2x          return $this->store;
     96             }
     97         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

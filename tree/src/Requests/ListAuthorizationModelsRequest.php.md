[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `ListAuthorizationModelsRequest.php`

# `src/Requests/ListAuthorizationModelsRequest.php`

**100.0%** of lines covered: 18 of 18.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/Requests/ListAuthorizationModelsRequest.php) at `15127cd`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | no change | 100.0% | [#167 fix: correct nine SDK bugs found by the docs pass](https://github.com/evansims/openfga-php/pull/167) |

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
     35              * @throws ClientThrowable          If the store ID is empty, "." or "..", or the continuation token is empty
     36              *                                  (but not null)
     37              * @throws InvalidArgumentException If message translation parameters are invalid
     38              * @throws ReflectionException      If exception location capture fails
     39              */
     40             public function __construct(
     41                 private string $store,
     42                 private ?string $continuationToken = null,
     43                 private ?int $pageSize = null,
     44             ) {
+    45    36x          if ('' === $this->store) {
+    46     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     47                 }
     48
+    49    35x          PathSegment::assertStore($this->store);
     50
+    51    34x          if ('' === $this->continuationToken) {
+    52     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_CONTINUATION_TOKEN_EMPTY)]);
     53                 }
     54             }
     55
     56             /**
     57              * @inheritDoc
     58              */
     59             #[Override]
     60             public function getContinuationToken(): ?string
     61             {
+    62    38x          return $this->continuationToken;
     63             }
     64
     65             /**
     66              * @inheritDoc
     67              */
     68             #[Override]
     69             public function getPageSize(): ?int
     70             {
+    71    38x          return $this->pageSize;
     72             }
     73
     74             /**
     75              * @inheritDoc
     76              */
     77             #[Override]
     78             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
     79             {
+    80    36x          $params = array_filter([
+    81    36x              'continuation_token' => $this->getContinuationToken(),
+    82    36x              'page_size' => $this->getPageSize(),
+    83    36x          ], static fn ($v): bool => null !== $v);
     84
+    85    36x          $query = [] !== $params ? '?' . http_build_query($params) : '';
     86
+    87    36x          return new RequestContext(
+    88    36x              method: RequestMethod::GET,
+    89    36x              url: '/stores/' . PathSegment::encode($this->store) . '/authorization-models' . $query,
+    90    36x              resendable: true,
+    91    36x          );
     92             }
     93
     94             /**
     95              * @inheritDoc
     96              */
     97             #[Override]
     98             public function getStore(): string
     99             {
+   100     2x          return $this->store;
    101             }
    102         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

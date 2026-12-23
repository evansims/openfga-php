[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `ListStoresRequest.php`

# `src/Requests/ListStoresRequest.php`

**100.0%** of lines covered: 16 of 16.

[View on GitHub](https://github.com/evansims/openfga-php/blob/8352251b8c127e6a5a3ce16f39105a971ec8e7e1/src/Requests/ListStoresRequest.php) at `8352251`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-16 | no change | 100.0% | [#159 feat: request parity with OpenFGA v1.23.1](https://github.com/evansims/openfga-php/pull/159) |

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
     17          * Request for listing all available stores with pagination support.
     18          *
     19          * This request retrieves a paginated list of stores accessible to the
     20          * authenticated user or application. It's useful for store selection
     21          * interfaces, administrative dashboards, and multi-tenant applications.
     22          *
     23          * @see ListStoresRequestInterface For the complete API specification
     24          * @see https://openfga.dev/docs/api#/Stores/ListStores List stores API endpoint
     25          */
     26         final readonly class ListStoresRequest implements ListStoresRequestInterface
     27         {
     28             /**
     29              * Create a new stores listing request.
     30              *
     31              * @param string|null $continuationToken Token for pagination to get the next page of results
     32              * @param int|null    $pageSize          Maximum number of stores to return per page
     33              * @param string|null $name              Return only the stores with exactly this name; '' is sent as it is
     34              *
     35              * @throws ClientThrowable          If the continuation token is empty (but not null)
     36              * @throws InvalidArgumentException If message translation parameters are invalid
     37              * @throws ReflectionException      If exception location capture fails
     38              */
     39             public function __construct(
     40                 private ?string $continuationToken = null,
     41                 private ?int $pageSize = null,
     42                 private ?string $name = null,
     43             ) {
+    44   308x          if (null !== $this->continuationToken && '' === $this->continuationToken) {
+    45     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_CONTINUATION_TOKEN_EMPTY)]);
     46                 }
     47             }
     48
     49             /**
     50              * @inheritDoc
     51              */
     52             #[Override]
     53             public function getContinuationToken(): ?string
     54             {
+    55   311x          return $this->continuationToken;
     56             }
     57
     58             /**
     59              * @inheritDoc
     60              */
     61             #[Override]
     62             public function getName(): ?string
     63             {
+    64   307x          return $this->name;
     65             }
     66
     67             /**
     68              * @inheritDoc
     69              */
     70             #[Override]
     71             public function getPageSize(): ?int
     72             {
+    73   311x          return $this->pageSize;
     74             }
     75
     76             /**
     77              * @inheritDoc
     78              */
     79             #[Override]
     80             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
     81             {
+    82   305x          $params = array_filter([
+    83   305x              'continuation_token' => $this->getContinuationToken(),
+    84   305x              'page_size' => $this->getPageSize(),
+    85   305x              'name' => $this->getName(),
+    86   305x          ], static fn ($v): bool => null !== $v);
     87
+    88   305x          $query = [] !== $params ? '?' . http_build_query($params) : '';
     89
+    90   305x          return new RequestContext(
+    91   305x              method: RequestMethod::GET,
+    92   305x              url: '/stores' . $query,
+    93   305x              resendable: true,
+    94   305x          );
     95             }
     96         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

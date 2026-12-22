[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `ReadTuplesRequest.php`

# `src/Requests/ReadTuplesRequest.php`

**100.0%** of lines covered: 29 of 29.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Requests/ReadTuplesRequest.php) at `693d5ea`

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
      7         use const JSON_THROW_ON_ERROR;
      8
      9         use InvalidArgumentException;
     10         use JsonException;
     11         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
     12         use OpenFGA\Messages;
     13         use OpenFGA\Models\Enums\Consistency;
     14         use OpenFGA\Models\{JsonObject, TupleKeyInterface};
     15         use OpenFGA\Network\{RequestContext, RequestMethod};
     16         use OpenFGA\Translation\Translator;
     17         use Override;
     18         use Psr\Http\Message\StreamFactoryInterface;
     19         use ReflectionException;
     20
     21         /**
     22          * Request for reading relationship tuples that match specified criteria.
     23          *
     24          * This request retrieves tuples from a store based on filtering criteria,
     25          * with support for pagination and consistency levels. It's essential for
     26          * querying existing relationships, debugging authorization data, and building
     27          * administrative interfaces.
     28          *
     29          * @see ReadTuplesRequestInterface For the complete API specification
     30          * @see https://openfga.dev/docs/api#/Relationship%20Tuples/ReadTuples Read tuples API endpoint
     31          */
     32         final readonly class ReadTuplesRequest implements ReadTuplesRequestInterface
     33         {
     34             /**
     35              * Create a new tuples reading request.
     36              *
     37              * @param string            $store             The ID of the store containing the tuples
     38              * @param TupleKeyInterface $tupleKey          The tuple key filter for reading specific tuples
     39              * @param string|null       $continuationToken Token for pagination to get the next page of results
     40              * @param int|null          $pageSize          Maximum number of tuples to return per page
     41              * @param Consistency|null  $consistency       The read consistency level for the operation
     42              *
     43              * @throws ClientThrowable          If the store ID is empty, "." or "..", page size is invalid,
     44              *                                  or continuation token is empty (but not null)
     45              * @throws InvalidArgumentException If message translation parameters are invalid
     46              * @throws ReflectionException      If exception location capture fails
     47              */
     48             public function __construct(
     49                 private string $store,
     50                 private TupleKeyInterface $tupleKey,
     51                 private ?string $continuationToken = null,
     52                 private ?int $pageSize = null,
     53                 private ?Consistency $consistency = null,
     54             ) {
+    55    51x          if ('' === $this->store) {
+    56     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     57                 }
     58
+    59    49x          PathSegment::assertStore($this->store);
     60
+    61    48x          if (null !== $pageSize && 0 >= $pageSize) {
+    62     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_PAGE_SIZE_INVALID, ['className' => 'ReadTuplesRequest'])]);
     63                 }
     64
+    65    46x          if (null !== $continuationToken && '' === $continuationToken) {
+    66     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_CONTINUATION_TOKEN_EMPTY)]);
     67                 }
     68             }
     69
     70             /**
     71              * @inheritDoc
     72              */
     73             #[Override]
     74             public function getConsistency(): ?Consistency
     75             {
+    76     3x          return $this->consistency;
     77             }
     78
     79             /**
     80              * @inheritDoc
     81              */
     82             #[Override]
     83             public function getContinuationToken(): ?string
     84             {
+    85     4x          return $this->continuationToken;
     86             }
     87
     88             /**
     89              * @inheritDoc
     90              */
     91             #[Override]
     92             public function getPageSize(): ?int
     93             {
+    94     6x          return $this->pageSize;
     95             }
     96
     97             /**
     98              * @inheritDoc
     99              *
    100              * @throws JsonException If the request body cannot be serialized to JSON
    101              */
    102             #[Override]
    103             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
    104             {
    105                 // Only include tuple_key if it has meaningful values
+   106    44x          $tupleKeyData = array_diff_key($this->tupleKey->jsonSerialize(), ['condition' => null]);
+   107    44x          $hasMeaningfulTupleKey = (isset($tupleKeyData['user']) && '' !== $tupleKeyData['user'])
+   108    44x              || (isset($tupleKeyData['relation']) && '' !== $tupleKeyData['relation'])
+   109    44x              || (isset($tupleKeyData['object']) && '' !== $tupleKeyData['object']);
    110
+   111    44x          $body = array_filter([
+   112    44x              'tuple_key' => $hasMeaningfulTupleKey ? $tupleKeyData : null,
+   113    44x              'consistency' => $this->consistency?->value,
+   114    44x              'page_size' => $this->pageSize,
+   115    44x              'continuation_token' => $this->continuationToken,
+   116    44x          ], static fn ($value): bool => null !== $value);
    117
+   118    44x          $stream = $streamFactory->createStream(json_encode(JsonObject::from($body), JSON_THROW_ON_ERROR));
    119
+   120    44x          return new RequestContext(
+   121    44x              method: RequestMethod::POST,
+   122    44x              url: '/stores/' . PathSegment::encode($this->store) . '/read',
+   123    44x              body: $stream,
+   124    44x              resendable: true,
+   125    44x          );
    126             }
    127
    128             /**
    129              * @inheritDoc
    130              */
    131             #[Override]
    132             public function getStore(): string
    133             {
+   134     3x          return $this->store;
    135             }
    136
    137             /**
    138              * @inheritDoc
    139              */
    140             #[Override]
    141             public function getTupleKey(): TupleKeyInterface
    142             {
+   143     3x          return $this->tupleKey;
    144             }
    145         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

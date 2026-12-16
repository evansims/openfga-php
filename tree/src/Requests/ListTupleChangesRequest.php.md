[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `ListTupleChangesRequest.php`

# `src/Requests/ListTupleChangesRequest.php`

**100.0%** of lines covered: 26 of 26.

[View on GitHub](https://github.com/evansims/openfga-php/blob/a1facae8b7c2b4e4a88c76ad9fb6703f5464a8f7/src/Requests/ListTupleChangesRequest.php) at `a1facae`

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
      7         use DateTimeImmutable;
      8         use DateTimeInterface;
      9         use DateTimeZone;
     10         use InvalidArgumentException;
     11         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
     12         use OpenFGA\Messages;
     13         use OpenFGA\Network\{RequestContext, RequestMethod};
     14         use OpenFGA\Translation\Translator;
     15         use Override;
     16         use Psr\Http\Message\StreamFactoryInterface;
     17         use ReflectionException;
     18
     19         /**
     20          * Request for listing changes to relationship tuples over time.
     21          *
     22          * This request retrieves a chronological list of tuple modifications (creates, updates, deletes)
     23          * within a store. It's essential for auditing, change tracking, and building event-driven
     24          * authorization systems that react to permission changes.
     25          *
     26          * @see ListTupleChangesRequestInterface For the complete API specification
     27          * @see https://openfga.dev/docs/api#/Relationship%20Tuples/ListTupleChanges List tuple changes API endpoint
     28          */
     29         final readonly class ListTupleChangesRequest implements ListTupleChangesRequestInterface
     30         {
     31             /**
     32              * Create a new tuple changes listing request.
     33              *
     34              * @param string                 $store             The ID of the store to list tuple changes from
     35              * @param string|null            $continuationToken Token for pagination to get the next page of results
     36              * @param int|null               $pageSize          Maximum number of changes to return per page
     37              * @param string|null            $type              Object type to filter changes by
     38              * @param DateTimeImmutable|null $startTime         Earliest time to include changes from
     39              *
     40              * @throws ClientThrowable          If the store ID is empty, "." or "..", or the continuation token is empty
     41              *                                  (but not null)
     42              * @throws InvalidArgumentException If message translation parameters are invalid
     43              * @throws ReflectionException      If exception location capture fails
     44              */
     45             public function __construct(
     46                 private string $store,
     47                 private ?string $continuationToken = null,
     48                 private ?int $pageSize = null,
     49                 private ?string $type = null,
     50                 private ?DateTimeImmutable $startTime = null,
     51             ) {
+    52    30x          if ('' === $this->store) {
+    53     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     54                 }
     55
+    56    29x          PathSegment::assertStore($this->store);
     57
+    58    28x          if (null !== $this->continuationToken && '' === $this->continuationToken) {
+    59     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_CONTINUATION_TOKEN_EMPTY)]);
     60                 }
     61             }
     62
     63             /**
     64              * @inheritDoc
     65              */
     66             #[Override]
     67             public function getContinuationToken(): ?string
     68             {
+    69    23x          return $this->continuationToken;
     70             }
     71
     72             /**
     73              * @inheritDoc
     74              */
     75             #[Override]
     76             public function getPageSize(): ?int
     77             {
+    78    24x          return $this->pageSize;
     79             }
     80
     81             /**
     82              * @inheritDoc
     83              */
     84             #[Override]
     85             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
     86             {
+    87    19x          $params = array_filter([
+    88    19x              'continuation_token' => $this->getContinuationToken(),
+    89    19x              'page_size' => $this->getPageSize(),
+    90    19x              'type' => $this->getType(),
+    91    19x              'start_time' => self::getUtcTimestamp($this->getStartTime()),
+    92    19x          ], static fn ($v): bool => null !== $v);
     93
+    94    19x          $query = [] !== $params ? '?' . http_build_query($params) : '';
     95
+    96    19x          return new RequestContext(
+    97    19x              method: RequestMethod::GET,
+    98    19x              url: '/stores/' . PathSegment::encode($this->store) . '/changes' . $query,
+    99    19x              resendable: true,
+   100    19x          );
    101             }
    102
    103             /**
    104              * @inheritDoc
    105              */
    106             #[Override]
    107             public function getStartTime(): ?DateTimeImmutable
    108             {
+   109    23x          return $this->startTime;
    110             }
    111
    112             /**
    113              * @inheritDoc
    114              */
    115             #[Override]
    116             public function getStore(): string
    117             {
+   118     3x          return $this->store;
    119             }
    120
    121             /**
    122              * @inheritDoc
    123              */
    124             #[Override]
    125             public function getType(): ?string
    126             {
+   127    23x          return $this->type;
    128             }
    129
    130             private static function getUtcTimestamp(?DateTimeInterface $dateTime): string | null
    131             {
+   132    19x          if (! $dateTime instanceof DateTimeInterface) {
+   133    15x              return null;
    134                 }
    135
+   136     4x          return ($dateTime instanceof DateTimeImmutable ? $dateTime : DateTimeImmutable::createFromInterface($dateTime))
+   137     4x              ->setTimezone(new DateTimeZone('UTC'))->format(DateTimeInterface::RFC3339);
    138             }
    139         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

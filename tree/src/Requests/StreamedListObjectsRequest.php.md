[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `StreamedListObjectsRequest.php`

# `src/Requests/StreamedListObjectsRequest.php`

**100.0%** of lines covered: 36 of 36.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/Requests/StreamedListObjectsRequest.php) at `15127cd`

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
     13         use OpenFGA\Models\Collections\TupleKeysInterface;
     14         use OpenFGA\Models\Enums\Consistency;
     15         use OpenFGA\Network\{RequestContext, RequestMethod};
     16         use OpenFGA\Translation\Translator;
     17         use Override;
     18         use Psr\Http\Message\StreamFactoryInterface;
     19         use ReflectionException;
     20
     21         use function is_array;
     22
     23         /**
     24          * Request for streaming objects that a user has a specific relationship with.
     25          *
     26          * This request finds all objects of a given type where the specified user has
     27          * the requested relationship, returning results as a stream for efficient processing
     28          * of large datasets. It's useful for building resource lists, dashboards,
     29          * or any interface that shows what a user can access when dealing with thousands
     30          * of objects.
     31          *
     32          * @see StreamedListObjectsRequestInterface For the complete API specification
     33          * @see https://openfga.dev/api/service#/Relationship%20Queries/StreamedListObjects Streamed list objects API endpoint
     34          */
     35         final readonly class StreamedListObjectsRequest implements StreamedListObjectsRequestInterface
     36         {
     37             /**
     38              * @param string              $store            The store ID
     39              * @param string              $type             The object type
     40              * @param string              $relation         The relation
     41              * @param string              $user             The user
     42              * @param ?string             $model            Authorization model ID (optional)
     43              * @param ?object             $context          Context object (optional)
     44              * @param ?TupleKeysInterface $contextualTuples Contextual tuples (optional)
     45              * @param ?Consistency        $consistency      Consistency requirement (optional)
     46              *
     47              * @throws ClientThrowable          If the store ID, type, relation, user, or model ID (when provided) is empty,
     48              *                                  or the store ID is "." or ".."
     49              * @throws InvalidArgumentException If message translation parameters are invalid
     50              * @throws ReflectionException      If exception location capture fails
     51              */
     52             public function __construct(
     53                 private string $store,
     54                 private string $type,
     55                 private string $relation,
     56                 private string $user,
     57                 private ?string $model = null,
     58                 private ?object $context = null,
     59                 private ?TupleKeysInterface $contextualTuples = null,
     60                 private ?Consistency $consistency = null,
     61             ) {
+    62    35x          if ('' === $this->store) {
+    63     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     64                 }
     65
+    66    34x          PathSegment::assertStore($this->store);
     67
+    68    33x          if ('' === $this->type) {
+    69     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_TYPE_EMPTY)]);
     70                 }
     71
+    72    32x          if ('' === $this->relation) {
+    73     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_RELATION_EMPTY)]);
     74                 }
     75
+    76    31x          if ('' === $this->user) {
+    77     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_USER_EMPTY)]);
     78                 }
     79
+    80    30x          if (null !== $this->model && '' === $this->model) {
+    81     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
     82                 }
     83             }
     84
     85             /**
     86              * @inheritDoc
     87              */
     88             #[Override]
     89             public function getConsistency(): ?Consistency
     90             {
+    91     2x          return $this->consistency;
     92             }
     93
     94             /**
     95              * @inheritDoc
     96              */
     97             #[Override]
     98             public function getContext(): ?object
     99             {
+   100     2x          return $this->context;
    101             }
    102
    103             /**
    104              * @inheritDoc
    105              */
    106             #[Override]
    107             public function getContextualTuples(): ?TupleKeysInterface
    108             {
+   109     2x          return $this->contextualTuples;
    110             }
    111
    112             /**
    113              * @inheritDoc
    114              */
    115             #[Override]
    116             public function getModel(): ?string
    117             {
+   118     4x          return $this->model;
    119             }
    120
    121             /**
    122              * @inheritDoc
    123              */
    124             #[Override]
    125             public function getRelation(): string
    126             {
+   127     2x          return $this->relation;
    128             }
    129
    130             /**
    131              * @inheritDoc
    132              *
    133              * @throws JsonException
    134              */
    135             #[Override]
    136             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
    137             {
+   138    33x          $contextualTuples = $this->contextualTuples?->jsonSerialize();
    139
+   140    33x          $body = array_filter([
+   141    33x              'type' => $this->type,
+   142    33x              'relation' => $this->relation,
+   143    33x              'user' => $this->user,
+   144    33x              'authorization_model_id' => $this->model,
+   145    33x              'context' => $this->context,
+   146    33x              'contextual_tuples' => $contextualTuples,
+   147    33x              'consistency' => $this->consistency?->value,
+   148    33x          ], static fn ($value): bool => null !== $value && (! is_array($value) || [] !== $value));
    149
+   150    33x          $stream = $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR));
    151
+   152    33x          return new RequestContext(
+   153    33x              method: RequestMethod::POST,
+   154    33x              url: '/stores/' . PathSegment::encode($this->store) . '/streamed-list-objects',
+   155    33x              body: $stream,
+   156    33x              resendable: true,
+   157    33x          );
    158             }
    159
    160             /**
    161              * @inheritDoc
    162              */
    163             #[Override]
    164             public function getStore(): string
    165             {
+   166     2x          return $this->store;
    167             }
    168
    169             /**
    170              * @inheritDoc
    171              */
    172             #[Override]
    173             public function getType(): string
    174             {
+   175     2x          return $this->type;
    176             }
    177
    178             /**
    179              * @inheritDoc
    180              */
    181             #[Override]
    182             public function getUser(): string
    183             {
+   184     2x          return $this->user;
    185             }
    186         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

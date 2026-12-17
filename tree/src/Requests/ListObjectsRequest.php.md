[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `ListObjectsRequest.php`

# `src/Requests/ListObjectsRequest.php`

**100.0%** of lines covered: 36 of 36.

[View on GitHub](https://github.com/evansims/openfga-php/blob/3e3e6b4db0466c6a253835d5cd7c16b6f6e3e693/src/Requests/ListObjectsRequest.php) at `3e3e6b4`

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
     24          * Request for listing objects that a user has a specific relationship with.
     25          *
     26          * This request finds all objects of a given type where the specified user has
     27          * the requested relationship. It's useful for building resource lists, dashboards,
     28          * or any interface that shows what a user can access.
     29          *
     30          * @see ListObjectsRequestInterface For the complete API specification
     31          * @see https://openfga.dev/docs/api#/Relationship%20Queries/ListObjects List objects API endpoint
     32          */
     33         final readonly class ListObjectsRequest implements ListObjectsRequestInterface
     34         {
     35             /**
     36              * @param string              $store            The store ID
     37              * @param string              $type             The object type
     38              * @param string              $relation         The relation
     39              * @param string              $user             The user
     40              * @param ?string             $model            Authorization model ID (optional)
     41              * @param ?object             $context          Context object (optional)
     42              * @param ?TupleKeysInterface $contextualTuples Contextual tuples (optional)
     43              * @param ?Consistency        $consistency      Consistency requirement (optional)
     44              *
     45              * @throws ClientThrowable          If the store ID, type, relation, user, or model ID (when provided) is empty,
     46              *                                  or the store ID is "." or ".."
     47              * @throws InvalidArgumentException If message translation parameters are invalid
     48              * @throws ReflectionException      If exception location capture fails
     49              */
     50             public function __construct(
     51                 private string $store,
     52                 private string $type,
     53                 private string $relation,
     54                 private string $user,
     55                 private ?string $model = null,
     56                 private ?object $context = null,
     57                 private ?TupleKeysInterface $contextualTuples = null,
     58                 private ?Consistency $consistency = null,
     59             ) {
+    60    25x          if ('' === $this->store) {
+    61     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     62                 }
     63
+    64    24x          PathSegment::assertStore($this->store);
     65
+    66    23x          if ('' === $this->type) {
+    67     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_TYPE_EMPTY)]);
     68                 }
     69
+    70    22x          if ('' === $this->relation) {
+    71     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_RELATION_EMPTY)]);
     72                 }
     73
+    74    21x          if ('' === $this->user) {
+    75     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_USER_EMPTY)]);
     76                 }
     77
+    78    20x          if (null !== $this->model && '' === $this->model) {
+    79     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
     80                 }
     81             }
     82
     83             /**
     84              * @inheritDoc
     85              */
     86             #[Override]
     87             public function getConsistency(): ?Consistency
     88             {
+    89     2x          return $this->consistency;
     90             }
     91
     92             /**
     93              * @inheritDoc
     94              */
     95             #[Override]
     96             public function getContext(): ?object
     97             {
+    98     2x          return $this->context;
     99             }
    100
    101             /**
    102              * @inheritDoc
    103              */
    104             #[Override]
    105             public function getContextualTuples(): ?TupleKeysInterface
    106             {
+   107     2x          return $this->contextualTuples;
    108             }
    109
    110             /**
    111              * @inheritDoc
    112              */
    113             #[Override]
    114             public function getModel(): ?string
    115             {
+   116     4x          return $this->model;
    117             }
    118
    119             /**
    120              * @inheritDoc
    121              */
    122             #[Override]
    123             public function getRelation(): string
    124             {
+   125     2x          return $this->relation;
    126             }
    127
    128             /**
    129              * @inheritDoc
    130              *
    131              * @throws JsonException
    132              */
    133             #[Override]
    134             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
    135             {
+   136    15x          $contextualTuples = $this->contextualTuples?->jsonSerialize();
    137
+   138    15x          $body = array_filter([
+   139    15x              'type' => $this->type,
+   140    15x              'relation' => $this->relation,
+   141    15x              'user' => $this->user,
+   142    15x              'authorization_model_id' => $this->model,
+   143    15x              'context' => $this->context,
+   144    15x              'contextual_tuples' => $contextualTuples,
+   145    15x              'consistency' => $this->consistency?->value,
+   146    15x          ], static fn ($value): bool => null !== $value && (! is_array($value) || [] !== $value));
    147
+   148    15x          $stream = $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR));
    149
+   150    15x          return new RequestContext(
+   151    15x              method: RequestMethod::POST,
+   152    15x              url: '/stores/' . PathSegment::encode($this->store) . '/list-objects',
+   153    15x              body: $stream,
+   154    15x              resendable: true,
+   155    15x          );
    156             }
    157
    158             /**
    159              * @inheritDoc
    160              */
    161             #[Override]
    162             public function getStore(): string
    163             {
+   164     2x          return $this->store;
    165             }
    166
    167             /**
    168              * @inheritDoc
    169              */
    170             #[Override]
    171             public function getType(): string
    172             {
+   173     2x          return $this->type;
    174             }
    175
    176             /**
    177              * @inheritDoc
    178              */
    179             #[Override]
    180             public function getUser(): string
    181             {
+   182     2x          return $this->user;
    183             }
    184         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

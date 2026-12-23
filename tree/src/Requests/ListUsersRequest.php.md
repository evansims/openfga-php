[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `ListUsersRequest.php`

# `src/Requests/ListUsersRequest.php`

**100.0%** of lines covered: 38 of 38.

[View on GitHub](https://github.com/evansims/openfga-php/blob/fab9cf94edd8760e45355f90fc00991942305e7b/src/Requests/ListUsersRequest.php) at `fab9cf9`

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
     13         use OpenFGA\Models\Collections\{TupleKeysInterface, UserTypeFiltersInterface};
     14         use OpenFGA\Models\Enums\Consistency;
     15         use OpenFGA\Network\{RequestContext, RequestMethod};
     16         use OpenFGA\Translation\Translator;
     17         use Override;
     18         use Psr\Http\Message\StreamFactoryInterface;
     19         use ReflectionException;
     20
     21         use function count;
     22         use function is_array;
     23
     24         /**
     25          * Request for listing users who have a specific relationship with an object.
     26          *
     27          * This request finds all users (or usersets) that have the specified relationship
     28          * with a given object, filtered by user type. It's useful for building access
     29          * management interfaces, member lists, and permission auditing tools.
     30          *
     31          * @see ListUsersRequestInterface For the complete API specification
     32          * @see https://openfga.dev/docs/api#/Relationship%20Queries/ListUsers List users API endpoint
     33          */
     34         final readonly class ListUsersRequest implements ListUsersRequestInterface
     35         {
     36             /**
     37              * @param string                   $store            The store ID
     38              * @param ?string                  $model            Authorization model ID, or null for the store's latest model
     39              * @param string                   $object           The object
     40              * @param string                   $relation         The relation
     41              * @param UserTypeFiltersInterface $userFilters      The type of user to include; OpenFGA v1.23.1 accepts exactly
     42              *                                                   one filter per request
     43              * @param ?object                  $context          Context object (optional)
     44              * @param ?TupleKeysInterface      $contextualTuples Contextual tuples (optional)
     45              * @param ?Consistency             $consistency      Consistency requirement (optional)
     46              *
     47              * @throws ClientThrowable          If the store ID, model ID (when provided), object, or relation is empty,
     48              *                                  or the store ID is "." or ".."
     49              * @throws InvalidArgumentException If message translation parameters are invalid
     50              * @throws ReflectionException      If exception location capture fails
     51              */
     52             public function __construct(
     53                 private string $store,
     54                 private ?string $model,
     55                 private string $object,
     56                 private string $relation,
     57                 private UserTypeFiltersInterface $userFilters,
     58                 private ?object $context = null,
     59                 private ?TupleKeysInterface $contextualTuples = null,
     60                 private ?Consistency $consistency = null,
     61             ) {
+    62    26x          if ('' === $this->store) {
+    63     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     64                 }
     65
+    66    25x          PathSegment::assertStore($this->store);
     67
+    68    24x          if ('' === $this->model) {
+    69     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
     70                 }
     71
+    72    22x          if ('' === $this->object) {
+    73     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_OBJECT_EMPTY)]);
     74                 }
     75
+    76    21x          if ('' === $this->relation) {
+    77     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_RELATION_EMPTY)]);
     78                 }
     79             }
     80
     81             /**
     82              * @inheritDoc
     83              */
     84             #[Override]
     85             public function getConsistency(): ?Consistency
     86             {
+    87     2x          return $this->consistency;
     88             }
     89
     90             /**
     91              * @inheritDoc
     92              */
     93             #[Override]
     94             public function getContext(): ?object
     95             {
+    96     2x          return $this->context;
     97             }
     98
     99             /**
    100              * @inheritDoc
    101              */
    102             #[Override]
    103             public function getContextualTuples(): ?TupleKeysInterface
    104             {
+   105     2x          return $this->contextualTuples;
    106             }
    107
    108             /**
    109              * @inheritDoc
    110              */
    111             #[Override]
    112             public function getModel(): ?string
    113             {
+   114     4x          return $this->model;
    115             }
    116
    117             /**
    118              * @inheritDoc
    119              */
    120             #[Override]
    121             public function getObject(): string
    122             {
+   123     2x          return $this->object;
    124             }
    125
    126             /**
    127              * @inheritDoc
    128              */
    129             #[Override]
    130             public function getRelation(): string
    131             {
+   132     2x          return $this->relation;
    133             }
    134
    135             /**
    136              * @inheritDoc
    137              *
    138              * @throws JsonException
    139              */
    140             #[Override]
    141             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
    142             {
    143                 // Parse the object string into type and id
+   144    23x          $objectParts = explode(':', $this->object, 2);
+   145    23x          $objectData = 2 === count($objectParts)
+   146    21x              ? ['type' => $objectParts[0], 'id' => $objectParts[1]]
+   147     2x              : $this->object;
    148
    149                 /** @var mixed $contextualTuples */
+   150    23x          $contextualTuples = $this->contextualTuples?->jsonSerialize()['tuple_keys'] ?? null;
    151
+   152    23x          $body = array_filter([
+   153    23x              'authorization_model_id' => $this->model,
+   154    23x              'object' => $objectData,
+   155    23x              'relation' => $this->relation,
+   156    23x              'user_filters' => $this->userFilters->jsonSerialize(),
+   157    23x              'context' => $this->context,
+   158    23x              'contextual_tuples' => $contextualTuples,
+   159    23x              'consistency' => $this->consistency?->value,
+   160    23x          ], static fn ($value): bool => null !== $value && (! is_array($value) || [] !== $value));
    161
+   162    23x          $stream = $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR));
    163
+   164    23x          return new RequestContext(
+   165    23x              method: RequestMethod::POST,
+   166    23x              url: '/stores/' . PathSegment::encode($this->store) . '/list-users',
+   167    23x              body: $stream,
+   168    23x              resendable: true,
+   169    23x          );
    170             }
    171
    172             /**
    173              * @inheritDoc
    174              */
    175             #[Override]
    176             public function getStore(): string
    177             {
+   178     2x          return $this->store;
    179             }
    180
    181             /**
    182              * @inheritDoc
    183              */
    184             #[Override]
    185             public function getUserFilters(): UserTypeFiltersInterface
    186             {
+   187     2x          return $this->userFilters;
    188             }
    189         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

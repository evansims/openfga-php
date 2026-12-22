[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `ListUsersRequest.php`

# `src/Requests/ListUsersRequest.php`

**100.0%** of lines covered: 38 of 38.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/Requests/ListUsersRequest.php) at `15127cd`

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
     41              * @param UserTypeFiltersInterface $userFilters      User type filters
     42              * @param ?object                  $context          Context object (optional)
     43              * @param ?TupleKeysInterface      $contextualTuples Contextual tuples (optional)
     44              * @param ?Consistency             $consistency      Consistency requirement (optional)
     45              *
     46              * @throws ClientThrowable          If the store ID, model ID (when provided), object, or relation is empty,
     47              *                                  or the store ID is "." or ".."
     48              * @throws InvalidArgumentException If message translation parameters are invalid
     49              * @throws ReflectionException      If exception location capture fails
     50              */
     51             public function __construct(
     52                 private string $store,
     53                 private ?string $model,
     54                 private string $object,
     55                 private string $relation,
     56                 private UserTypeFiltersInterface $userFilters,
     57                 private ?object $context = null,
     58                 private ?TupleKeysInterface $contextualTuples = null,
     59                 private ?Consistency $consistency = null,
     60             ) {
+    61    26x          if ('' === $this->store) {
+    62     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     63                 }
     64
+    65    25x          PathSegment::assertStore($this->store);
     66
+    67    24x          if ('' === $this->model) {
+    68     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
     69                 }
     70
+    71    22x          if ('' === $this->object) {
+    72     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_OBJECT_EMPTY)]);
     73                 }
     74
+    75    21x          if ('' === $this->relation) {
+    76     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_RELATION_EMPTY)]);
     77                 }
     78             }
     79
     80             /**
     81              * @inheritDoc
     82              */
     83             #[Override]
     84             public function getConsistency(): ?Consistency
     85             {
+    86     2x          return $this->consistency;
     87             }
     88
     89             /**
     90              * @inheritDoc
     91              */
     92             #[Override]
     93             public function getContext(): ?object
     94             {
+    95     2x          return $this->context;
     96             }
     97
     98             /**
     99              * @inheritDoc
    100              */
    101             #[Override]
    102             public function getContextualTuples(): ?TupleKeysInterface
    103             {
+   104     2x          return $this->contextualTuples;
    105             }
    106
    107             /**
    108              * @inheritDoc
    109              */
    110             #[Override]
    111             public function getModel(): ?string
    112             {
+   113     4x          return $this->model;
    114             }
    115
    116             /**
    117              * @inheritDoc
    118              */
    119             #[Override]
    120             public function getObject(): string
    121             {
+   122     2x          return $this->object;
    123             }
    124
    125             /**
    126              * @inheritDoc
    127              */
    128             #[Override]
    129             public function getRelation(): string
    130             {
+   131     2x          return $this->relation;
    132             }
    133
    134             /**
    135              * @inheritDoc
    136              *
    137              * @throws JsonException
    138              */
    139             #[Override]
    140             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
    141             {
    142                 // Parse the object string into type and id
+   143    23x          $objectParts = explode(':', $this->object, 2);
+   144    23x          $objectData = 2 === count($objectParts)
+   145    21x              ? ['type' => $objectParts[0], 'id' => $objectParts[1]]
+   146     2x              : $this->object;
    147
    148                 /** @var mixed $contextualTuples */
+   149    23x          $contextualTuples = $this->contextualTuples?->jsonSerialize()['tuple_keys'] ?? null;
    150
+   151    23x          $body = array_filter([
+   152    23x              'authorization_model_id' => $this->model,
+   153    23x              'object' => $objectData,
+   154    23x              'relation' => $this->relation,
+   155    23x              'user_filters' => $this->userFilters->jsonSerialize(),
+   156    23x              'context' => $this->context,
+   157    23x              'contextual_tuples' => $contextualTuples,
+   158    23x              'consistency' => $this->consistency?->value,
+   159    23x          ], static fn ($value): bool => null !== $value && (! is_array($value) || [] !== $value));
    160
+   161    23x          $stream = $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR));
    162
+   163    23x          return new RequestContext(
+   164    23x              method: RequestMethod::POST,
+   165    23x              url: '/stores/' . PathSegment::encode($this->store) . '/list-users',
+   166    23x              body: $stream,
+   167    23x              resendable: true,
+   168    23x          );
    169             }
    170
    171             /**
    172              * @inheritDoc
    173              */
    174             #[Override]
    175             public function getStore(): string
    176             {
+   177     2x          return $this->store;
    178             }
    179
    180             /**
    181              * @inheritDoc
    182              */
    183             #[Override]
    184             public function getUserFilters(): UserTypeFiltersInterface
    185             {
+   186     2x          return $this->userFilters;
    187             }
    188         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

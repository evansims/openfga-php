[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `CheckRequest.php`

# `src/Requests/CheckRequest.php`

**100.0%** of lines covered: 33 of 33.

[View on GitHub](https://github.com/evansims/openfga-php/blob/30d9d7c7fbfc832435c220d05ad46545c90427a9/src/Requests/CheckRequest.php) at `30d9d7c`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-22 | no change | 100.0% | [#194 feat: bound responses and retry waits; drop unused network classes](https://github.com/evansims/openfga-php/pull/194) |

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
     10         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
     11         use OpenFGA\Messages;
     12         use OpenFGA\Models\Collections\TupleKeysInterface;
     13         use OpenFGA\Models\Enums\Consistency;
     14         use OpenFGA\Models\TupleKeyInterface;
     15         use OpenFGA\Network\{RequestContext, RequestMethod};
     16         use OpenFGA\Translation\Translator;
     17         use Override;
     18         use Psr\Http\Message\StreamFactoryInterface;
     19         use ReflectionException;
     20
     21         use function is_array;
     22
     23         /**
     24          * Request for performing authorization checks in OpenFGA.
     25          *
     26          * This request determines whether a user has a specific relationship with an object
     27          * based on the configured authorization model and relationship tuples. It's the core
     28          * operation for making authorization decisions in your application.
     29          *
     30          * The check operation supports contextual tuples, custom contexts, and tracing to
     31          * provide comprehensive authorization decisions with detailed debugging information.
     32          *
     33          * @see CheckRequestInterface For the complete API specification
     34          * @see https://openfga.dev/docs/api#/Relationship%20Queries/Check Authorization check API endpoint
     35          */
     36         final readonly class CheckRequest implements CheckRequestInterface
     37         {
     38             /**
     39              * Create a new check request.
     40              *
     41              * @param string              $store            The store ID
     42              * @param ?string             $model            The authorization model ID, or null for the store's latest model
     43              * @param TupleKeyInterface   $tupleKey         The user, relation and object to check; a condition on it is not sent
     44              * @param ?bool               $trace            Whether to ask for the trace of the decision, or null for the server's default
     45              * @param ?object             $context          Values for conditions, for example `(object) ['ip' => '10.0.0.1']`
     46              * @param ?TupleKeysInterface $contextualTuples Tuples that count for this check only
     47              * @param ?Consistency        $consistency      The consistency level, or null for the server's default
     48              *
     49              * @throws ClientThrowable          If the store ID is empty, "." or "..", or the model ID is an empty string
     50              * @throws InvalidArgumentException If message translation parameters are invalid
     51              * @throws ReflectionException      If exception location capture fails
     52              */
     53             public function __construct(
     54                 private string $store,
     55                 private ?string $model,
     56                 private TupleKeyInterface $tupleKey,
     57                 private ?bool $trace = null,
     58                 private ?object $context = null,
     59                 private ?TupleKeysInterface $contextualTuples = null,
     60                 private ?Consistency $consistency = null,
     61             ) {
+    62    48x          if ('' === $this->store) {
+    63     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     64                 }
     65
+    66    47x          PathSegment::assertStore($this->store);
     67
+    68    46x          if ('' === $this->model) {
+    69     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
     70                 }
     71             }
     72
     73             /**
     74              * @inheritDoc
     75              */
     76             #[Override]
     77             public function getAuthorizationModel(): ?string
     78             {
+    79     4x          return $this->model;
     80             }
     81
     82             /**
     83              * @inheritDoc
     84              */
     85             #[Override]
     86             public function getConsistency(): ?Consistency
     87             {
+    88     3x          return $this->consistency;
     89             }
     90
     91             /**
     92              * @inheritDoc
     93              */
     94             #[Override]
     95             public function getContext(): ?object
     96             {
+    97     2x          return $this->context;
     98             }
     99
    100             /**
    101              * @inheritDoc
    102              */
    103             #[Override]
    104             public function getContextualTuples(): ?TupleKeysInterface
    105             {
+   106     2x          return $this->contextualTuples;
    107             }
    108
    109             /**
    110              * @inheritDoc
    111              */
    112             #[Override]
    113             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
    114             {
+   115    46x          $contextualTuples = $this->contextualTuples?->jsonSerialize();
    116
+   117    46x          $body = array_filter([
+   118    46x              'tuple_key' => [
+   119    46x                  'user' => $this->tupleKey->getUser(),
+   120    46x                  'relation' => $this->tupleKey->getRelation(),
+   121    46x                  'object' => $this->tupleKey->getObject(),
+   122    46x              ],
+   123    46x              'authorization_model_id' => $this->model,
+   124    46x              'trace' => $this->trace,
+   125    46x              'context' => $this->context,
+   126    46x              'consistency' => $this->consistency?->value,
+   127    46x              'contextual_tuples' => $contextualTuples,
+   128    46x          ], static fn ($value): bool => null !== $value && (! is_array($value) || [] !== $value));
    129
+   130    46x          $stream = $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR));
    131
+   132    42x          return new RequestContext(
+   133    42x              method: RequestMethod::POST,
+   134    42x              url: '/stores/' . PathSegment::encode($this->store) . '/check',
+   135    42x              body: $stream,
+   136    42x              resendable: true,
+   137    42x              maxResponseBytes: RequestContext::SMALL_RESPONSE_BYTES,
+   138    42x          );
    139             }
    140
    141             /**
    142              * @inheritDoc
    143              */
    144             #[Override]
    145             public function getStore(): string
    146             {
+   147     2x          return $this->store;
    148             }
    149
    150             /**
    151              * @inheritDoc
    152              */
    153             #[Override]
    154             public function getTrace(): ?bool
    155             {
+   156     3x          return $this->trace;
    157             }
    158
    159             /**
    160              * @inheritDoc
    161              */
    162             #[Override]
    163             public function getTupleKey(): TupleKeyInterface
    164             {
+   165     2x          return $this->tupleKey;
    166             }
    167         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

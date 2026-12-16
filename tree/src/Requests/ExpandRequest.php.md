[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `ExpandRequest.php`

# `src/Requests/ExpandRequest.php`

**100.0%** of lines covered: 25 of 25.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Requests/ExpandRequest.php) at `47f6198`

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
     15         use OpenFGA\Models\TupleKeyInterface;
     16         use OpenFGA\Network\{RequestContext, RequestMethod};
     17         use OpenFGA\Translation\Translator;
     18         use Override;
     19         use Psr\Http\Message\StreamFactoryInterface;
     20         use ReflectionException;
     21
     22         use function is_array;
     23
     24         /**
     25          * Request for expanding a relationship to show all users who have that relationship.
     26          *
     27          * This request returns the complete set of users and usersets that have the specified
     28          * relationship with an object. It's useful for debugging authorization models, auditing
     29          * permissions, and understanding the complete authorization tree.
     30          *
     31          * @see ExpandRequestInterface For the complete API specification
     32          * @see https://openfga.dev/docs/api#/Relationship%20Queries/Expand Expand API endpoint
     33          */
     34         final readonly class ExpandRequest implements ExpandRequestInterface
     35         {
     36             /**
     37              * @param string              $store            The store ID
     38              * @param TupleKeyInterface   $tupleKey         The tuple key to expand
     39              * @param ?string             $model            Authorization model ID (optional)
     40              * @param ?TupleKeysInterface $contextualTuples Contextual tuples (optional)
     41              * @param ?Consistency        $consistency      Consistency requirement (optional)
     42              *
     43              * @throws ClientThrowable          If the store ID is empty, "." or "..", or the model ID is empty (when provided)
     44              * @throws InvalidArgumentException If message translation parameters are invalid
     45              * @throws ReflectionException      If exception location capture fails
     46              */
     47             public function __construct(
     48                 private string $store,
     49                 private TupleKeyInterface $tupleKey,
     50                 private ?string $model = null,
     51                 private ?TupleKeysInterface $contextualTuples = null,
     52                 private ?Consistency $consistency = null,
     53             ) {
+    54    16x          if ('' === $this->store) {
+    55     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     56                 }
     57
+    58    15x          PathSegment::assertStore($this->store);
     59             }
     60
     61             /**
     62              * @inheritDoc
     63              */
     64             #[Override]
     65             public function getConsistency(): ?Consistency
     66             {
+    67     2x          return $this->consistency;
     68             }
     69
     70             /**
     71              * @inheritDoc
     72              */
     73             #[Override]
     74             public function getContextualTuples(): ?TupleKeysInterface
     75             {
+    76     2x          return $this->contextualTuples;
     77             }
     78
     79             /**
     80              * @inheritDoc
     81              */
     82             #[Override]
     83             public function getModel(): ?string
     84             {
+    85     3x          return $this->model;
     86             }
     87
     88             /**
     89              * @inheritDoc
     90              *
     91              * @throws JsonException
     92              */
     93             #[Override]
     94             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
     95             {
+    96    10x          $contextualTuples = $this->contextualTuples?->jsonSerialize();
     97
+    98    10x          $body = array_filter([
+    99    10x              'tuple_key' => [
+   100    10x                  'relation' => $this->tupleKey->getRelation(),
+   101    10x                  'object' => $this->tupleKey->getObject(),
+   102    10x              ],
+   103    10x              'authorization_model_id' => $this->model,
+   104    10x              'consistency' => $this->consistency?->value,
+   105    10x              'contextual_tuples' => $contextualTuples,
+   106    10x          ], static fn ($value): bool => null !== $value && (! is_array($value) || [] !== $value));
    107
+   108    10x          $stream = $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR));
    109
+   110    10x          return new RequestContext(
+   111    10x              method: RequestMethod::POST,
+   112    10x              url: '/stores/' . PathSegment::encode($this->store) . '/expand',
+   113    10x              body: $stream,
+   114    10x              resendable: true,
+   115    10x          );
    116             }
    117
    118             /**
    119              * @inheritDoc
    120              */
    121             #[Override]
    122             public function getStore(): string
    123             {
+   124     2x          return $this->store;
    125             }
    126
    127             /**
    128              * @inheritDoc
    129              */
    130             #[Override]
    131             public function getTupleKey(): TupleKeyInterface
    132             {
+   133     2x          return $this->tupleKey;
    134             }
    135         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

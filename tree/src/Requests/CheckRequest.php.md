[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `CheckRequest.php`

# `src/Requests/CheckRequest.php`

**100.0%** of lines covered: 33 of 33.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/Requests/CheckRequest.php) at `15127cd`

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
     39              * @param string              $store
     40              * @param ?string             $model            The authorization model ID, or null for the store's latest model
     41              * @param TupleKeyInterface   $tupleKey
     42              * @param ?bool               $trace
     43              * @param ?object             $context
     44              * @param ?TupleKeysInterface $contextualTuples
     45              * @param ?Consistency        $consistency
     46              *
     47              * @throws ClientThrowable          If the store ID is empty, "." or "..", or the model ID is an empty string
     48              * @throws InvalidArgumentException If message translation parameters are invalid
     49              * @throws ReflectionException      If exception location capture fails
     50              */
     51             public function __construct(
     52                 private string $store,
     53                 private ?string $model,
     54                 private TupleKeyInterface $tupleKey,
     55                 private ?bool $trace = null,
     56                 private ?object $context = null,
     57                 private ?TupleKeysInterface $contextualTuples = null,
     58                 private ?Consistency $consistency = null,
     59             ) {
+    60    48x          if ('' === $this->store) {
+    61     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     62                 }
     63
+    64    47x          PathSegment::assertStore($this->store);
     65
+    66    46x          if ('' === $this->model) {
+    67     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
     68                 }
     69             }
     70
     71             /**
     72              * @inheritDoc
     73              */
     74             #[Override]
     75             public function getAuthorizationModel(): ?string
     76             {
+    77     4x          return $this->model;
     78             }
     79
     80             /**
     81              * @inheritDoc
     82              */
     83             #[Override]
     84             public function getConsistency(): ?Consistency
     85             {
+    86     3x          return $this->consistency;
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
    111             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
    112             {
+   113    46x          $contextualTuples = $this->contextualTuples?->jsonSerialize();
    114
+   115    46x          $body = array_filter([
+   116    46x              'tuple_key' => [
+   117    46x                  'user' => $this->tupleKey->getUser(),
+   118    46x                  'relation' => $this->tupleKey->getRelation(),
+   119    46x                  'object' => $this->tupleKey->getObject(),
+   120    46x              ],
+   121    46x              'authorization_model_id' => $this->model,
+   122    46x              'trace' => $this->trace,
+   123    46x              'context' => $this->context,
+   124    46x              'consistency' => $this->consistency?->value,
+   125    46x              'contextual_tuples' => $contextualTuples,
+   126    46x          ], static fn ($value): bool => null !== $value && (! is_array($value) || [] !== $value));
    127
+   128    46x          $stream = $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR));
    129
+   130    42x          return new RequestContext(
+   131    42x              method: RequestMethod::POST,
+   132    42x              url: '/stores/' . PathSegment::encode($this->store) . '/check',
+   133    42x              body: $stream,
+   134    42x              resendable: true,
+   135    42x              maxResponseBytes: RequestContext::SMALL_RESPONSE_BYTES,
+   136    42x          );
    137             }
    138
    139             /**
    140              * @inheritDoc
    141              */
    142             #[Override]
    143             public function getStore(): string
    144             {
+   145     2x          return $this->store;
    146             }
    147
    148             /**
    149              * @inheritDoc
    150              */
    151             #[Override]
    152             public function getTrace(): ?bool
    153             {
+   154     3x          return $this->trace;
    155             }
    156
    157             /**
    158              * @inheritDoc
    159              */
    160             #[Override]
    161             public function getTupleKey(): TupleKeyInterface
    162             {
+   163     2x          return $this->tupleKey;
    164             }
    165         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

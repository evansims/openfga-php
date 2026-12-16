[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `CheckRequest.php`

# `src/Requests/CheckRequest.php`

**100.0%** of lines covered: 32 of 32.

[View on GitHub](https://github.com/evansims/openfga-php/blob/a1facae8b7c2b4e4a88c76ad9fb6703f5464a8f7/src/Requests/CheckRequest.php) at `a1facae`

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
+    60    33x          if ('' === $this->store) {
+    61     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     62                 }
     63
+    64    32x          PathSegment::assertStore($this->store);
     65
+    66    31x          if ('' === $this->model) {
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
+   113    19x          $contextualTuples = $this->contextualTuples?->jsonSerialize();
    114
+   115    19x          $body = array_filter([
+   116    19x              'tuple_key' => [
+   117    19x                  'user' => $this->tupleKey->getUser(),
+   118    19x                  'relation' => $this->tupleKey->getRelation(),
+   119    19x                  'object' => $this->tupleKey->getObject(),
+   120    19x              ],
+   121    19x              'authorization_model_id' => $this->model,
+   122    19x              'trace' => $this->trace,
+   123    19x              'context' => $this->context,
+   124    19x              'consistency' => $this->consistency?->value,
+   125    19x              'contextual_tuples' => $contextualTuples,
+   126    19x          ], static fn ($value): bool => null !== $value && (! is_array($value) || [] !== $value));
    127
+   128    19x          $stream = $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR));
    129
+   130    19x          return new RequestContext(
+   131    19x              method: RequestMethod::POST,
+   132    19x              url: '/stores/' . PathSegment::encode($this->store) . '/check',
+   133    19x              body: $stream,
+   134    19x              resendable: true,
+   135    19x          );
    136             }
    137
    138             /**
    139              * @inheritDoc
    140              */
    141             #[Override]
    142             public function getStore(): string
    143             {
+   144     2x          return $this->store;
    145             }
    146
    147             /**
    148              * @inheritDoc
    149              */
    150             #[Override]
    151             public function getTrace(): ?bool
    152             {
+   153     3x          return $this->trace;
    154             }
    155
    156             /**
    157              * @inheritDoc
    158              */
    159             #[Override]
    160             public function getTupleKey(): TupleKeyInterface
    161             {
+   162     2x          return $this->tupleKey;
    163             }
    164         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

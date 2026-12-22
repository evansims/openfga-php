[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [AuthZen](../README.md) / [Requests](README.md) / `EvaluationRequest.php`

# `src/AuthZen/Requests/EvaluationRequest.php`

**100.0%** of lines covered: 26 of 26.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/AuthZen/Requests/EvaluationRequest.php) at `15127cd`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-22 | no change | 100.0% | [#194 feat: bound responses and retry waits; drop unused network classes](https://github.com/evansims/openfga-php/pull/194) |
| 2026-12-17 | added | 100.0% | [#162 feat: add an experimental AuthZEN client](https://github.com/evansims/openfga-php/pull/162) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\AuthZen\Requests;
      6
      7         use const JSON_THROW_ON_ERROR;
      8
      9         use InvalidArgumentException;
     10         use JsonException;
     11         use OpenFGA\AuthZen\Models\{ActionInterface, ResourceInterface, SubjectInterface};
     12         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
     13         use OpenFGA\Messages;
     14         use OpenFGA\Network\{RequestContext, RequestMethod};
     15         use OpenFGA\Requests\PathSegment;
     16         use OpenFGA\Translation\Translator;
     17         use Override;
     18         use Psr\Http\Message\StreamFactoryInterface;
     19         use ReflectionException;
     20
     21         /**
     22          * Request for an AuthZEN access evaluation: may this subject perform this action on this resource?
     23          *
     24          * The request is sent to `POST /stores/{store_id}/access/v1/evaluation`. A model ID, when given, is sent as the
     25          * `Openfga-Authorization-Model-Id` header.
     26          *
     27          * @experimental Experimental in OpenFGA; may change in a minor release.
     28          *
     29          * @see EvaluationRequestInterface
     30          * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
     31          */
     32         final readonly class EvaluationRequest implements EvaluationRequestInterface
     33         {
     34             /**
     35              * @param string            $store    The store ID
     36              * @param SubjectInterface  $subject  The subject asking for access, for example `new Subject('user', 'anne')`
     37              * @param ActionInterface   $action   The action, whose name is a relation, for example `new Action('viewer')`
     38              * @param ResourceInterface $resource The resource, for example `new Resource('document', 'roadmap')`
     39              * @param object|null       $context  Values for conditions, for example `(object) ['ip' => '10.0.0.1']`; sent as
     40              *                                    `json_encode()` writes it, as for `check()`
     41              * @param string|null       $model    The authorization model ID, or null for the store's latest model
     42              *
     43              * @throws ClientThrowable          If the store ID or the model ID (when given) is empty, or the store ID is "." or
     44              *                                  ".."
     45              * @throws InvalidArgumentException If message translation parameters are invalid
     46              * @throws ReflectionException      If exception location capture fails
     47              *
     48              * @experimental Experimental in OpenFGA; may change in a minor release.
     49              */
     50             public function __construct(
     51                 private string $store,
     52                 private SubjectInterface $subject,
     53                 private ActionInterface $action,
     54                 private ResourceInterface $resource,
     55                 private ?object $context = null,
     56                 private ?string $model = null,
     57             ) {
+    58    22x          if ('' === $this->store) {
+    59     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     60                 }
     61
+    62    20x          PathSegment::assertStore($this->store);
     63
+    64    19x          if ('' === $this->model) {
+    65     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
     66                 }
     67             }
     68
     69             /**
     70              * @inheritDoc
     71              *
     72              * @experimental Experimental in OpenFGA; may change in a minor release.
     73              */
     74             #[Override]
     75             public function getAction(): ActionInterface
     76             {
+    77     1x          return $this->action;
     78             }
     79
     80             /**
     81              * @inheritDoc
     82              *
     83              * @experimental Experimental in OpenFGA; may change in a minor release.
     84              */
     85             #[Override]
     86             public function getContext(): ?object
     87             {
+    88     1x          return $this->context;
     89             }
     90
     91             /**
     92              * @inheritDoc
     93              *
     94              * @experimental Experimental in OpenFGA; may change in a minor release.
     95              */
     96             #[Override]
     97             public function getModel(): ?string
     98             {
+    99     1x          return $this->model;
    100             }
    101
    102             /**
    103              * @inheritDoc
    104              *
    105              * @throws JsonException If the body cannot be encoded as JSON
    106              *
    107              * @experimental Experimental in OpenFGA; may change in a minor release.
    108              */
    109             #[Override]
    110             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
    111             {
+   112    28x          $body = array_filter([
+   113    28x              'subject' => $this->subject->jsonSerialize(),
+   114    28x              'action' => $this->action->jsonSerialize(),
+   115    28x              'resource' => $this->resource->jsonSerialize(),
+   116    28x              'context' => $this->context,
+   117    28x          ], static fn ($value): bool => null !== $value);
    118
+   119    28x          return new RequestContext(
+   120    28x              method: RequestMethod::POST,
+   121    28x              url: '/stores/' . PathSegment::encode($this->store) . '/access/v1/evaluation',
+   122    28x              body: $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR)),
+   123    28x              headers: null === $this->model ? [] : ['Openfga-Authorization-Model-Id' => $this->model],
+   124    28x              useApiUrl: true,
+   125    28x              resendable: true,
+   126    28x              maxResponseBytes: RequestContext::SMALL_RESPONSE_BYTES,
+   127    28x          );
    128             }
    129
    130             /**
    131              * @inheritDoc
    132              *
    133              * @experimental Experimental in OpenFGA; may change in a minor release.
    134              */
    135             #[Override]
    136             public function getResource(): ResourceInterface
    137             {
+   138     1x          return $this->resource;
    139             }
    140
    141             /**
    142              * @inheritDoc
    143              *
    144              * @experimental Experimental in OpenFGA; may change in a minor release.
    145              */
    146             #[Override]
    147             public function getStore(): string
    148             {
+   149     1x          return $this->store;
    150             }
    151
    152             /**
    153              * @inheritDoc
    154              *
    155              * @experimental Experimental in OpenFGA; may change in a minor release.
    156              */
    157             #[Override]
    158             public function getSubject(): SubjectInterface
    159             {
+   160     1x          return $this->subject;
    161             }
    162         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [AuthZen](../README.md) / [Requests](README.md) / `EvaluationsRequest.php`

# `src/AuthZen/Requests/EvaluationsRequest.php`

**100.0%** of lines covered: 29 of 29.

[View on GitHub](https://github.com/evansims/openfga-php/blob/3e3e6b4db0466c6a253835d5cd7c16b6f6e3e693/src/AuthZen/Requests/EvaluationsRequest.php) at `3e3e6b4`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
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
     12         use OpenFGA\AuthZen\Models\Collections\EvaluationItemsInterface;
     13         use OpenFGA\AuthZen\Models\Enums\EvaluationsSemantic;
     14         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
     15         use OpenFGA\Messages;
     16         use OpenFGA\Network\{RequestContext, RequestMethod};
     17         use OpenFGA\Requests\PathSegment;
     18         use OpenFGA\Translation\Translator;
     19         use Override;
     20         use Psr\Http\Message\StreamFactoryInterface;
     21         use ReflectionException;
     22
     23         /**
     24          * Request for a batch of AuthZEN access evaluations that share defaults.
     25          *
     26          * The request is sent to `POST /stores/{store_id}/access/v1/evaluations`. The defaults are sent once, each
     27          * evaluation with only what it sets, and the semantic, when given, as `options.evaluations_semantic`. A model ID,
     28          * when given, is sent as the `Openfga-Authorization-Model-Id` header.
     29          *
     30          * @experimental Experimental in OpenFGA; may change in a minor release.
     31          *
     32          * @see EvaluationsRequestInterface
     33          * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
     34          */
     35         final readonly class EvaluationsRequest implements EvaluationsRequestInterface
     36         {
     37             /**
     38              * @param string                   $store       The store ID
     39              * @param EvaluationItemsInterface $evaluations The evaluations, each setting only what differs from the
     40              *                                              defaults, for example
     41              *                                              `new EvaluationItem(action: new Action('editor'))`
     42              * @param SubjectInterface|null    $subject     The subject every evaluation uses unless it sets its own
     43              * @param ActionInterface|null     $action      The action every evaluation uses unless it sets its own
     44              * @param ResourceInterface|null   $resource    The resource every evaluation uses unless it sets its own
     45              * @param object|null              $context     Values for conditions every evaluation uses unless it sets its
     46              *                                              own; sent as `json_encode()` writes it, as for `check()`
     47              * @param EvaluationsSemantic|null $semantic    How the server proceeds after each decision, or null for its
     48              *                                              default of running every evaluation
     49              * @param string|null              $model       The authorization model ID, or null for the store's latest model
     50              *
     51              * @throws ClientThrowable          If the store ID or the model ID (when given) is empty, or the store ID is "." or
     52              *                                  ".."
     53              * @throws InvalidArgumentException If message translation parameters are invalid
     54              * @throws ReflectionException      If exception location capture fails
     55              *
     56              * @experimental Experimental in OpenFGA; may change in a minor release.
     57              */
     58             public function __construct(
     59                 private string $store,
     60                 private EvaluationItemsInterface $evaluations,
     61                 private ?SubjectInterface $subject = null,
     62                 private ?ActionInterface $action = null,
     63                 private ?ResourceInterface $resource = null,
     64                 private ?object $context = null,
     65                 private ?EvaluationsSemantic $semantic = null,
     66                 private ?string $model = null,
     67             ) {
+    68    20x          if ('' === $this->store) {
+    69     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     70                 }
     71
+    72    18x          PathSegment::assertStore($this->store);
     73
+    74    17x          if ('' === $this->model) {
+    75     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
     76                 }
     77             }
     78
     79             /**
     80              * @inheritDoc
     81              *
     82              * @experimental Experimental in OpenFGA; may change in a minor release.
     83              */
     84             #[Override]
     85             public function getAction(): ?ActionInterface
     86             {
+    87     2x          return $this->action;
     88             }
     89
     90             /**
     91              * @inheritDoc
     92              *
     93              * @experimental Experimental in OpenFGA; may change in a minor release.
     94              */
     95             #[Override]
     96             public function getContext(): ?object
     97             {
+    98     2x          return $this->context;
     99             }
    100
    101             /**
    102              * @inheritDoc
    103              *
    104              * @experimental Experimental in OpenFGA; may change in a minor release.
    105              */
    106             #[Override]
    107             public function getEvaluations(): EvaluationItemsInterface
    108             {
+   109     1x          return $this->evaluations;
    110             }
    111
    112             /**
    113              * @inheritDoc
    114              *
    115              * @experimental Experimental in OpenFGA; may change in a minor release.
    116              */
    117             #[Override]
    118             public function getModel(): ?string
    119             {
+   120     2x          return $this->model;
    121             }
    122
    123             /**
    124              * @inheritDoc
    125              *
    126              * @throws JsonException If the body cannot be encoded as JSON
    127              *
    128              * @experimental Experimental in OpenFGA; may change in a minor release.
    129              */
    130             #[Override]
    131             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
    132             {
+   133    13x          $body = array_filter([
+   134    13x              'subject' => $this->subject?->jsonSerialize(),
+   135    13x              'action' => $this->action?->jsonSerialize(),
+   136    13x              'resource' => $this->resource?->jsonSerialize(),
+   137    13x              'context' => $this->context,
+   138    13x              'evaluations' => $this->evaluations->jsonSerialize(),
+   139    13x              'options' => null === $this->semantic ? null : ['evaluations_semantic' => $this->semantic->value],
+   140    13x          ], static fn ($value): bool => null !== $value);
    141
+   142    13x          return new RequestContext(
+   143    13x              method: RequestMethod::POST,
+   144    13x              url: '/stores/' . PathSegment::encode($this->store) . '/access/v1/evaluations',
+   145    13x              body: $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR)),
+   146    13x              headers: null === $this->model ? [] : ['Openfga-Authorization-Model-Id' => $this->model],
+   147    13x              useApiUrl: true,
+   148    13x              resendable: true,
+   149    13x          );
    150             }
    151
    152             /**
    153              * @inheritDoc
    154              *
    155              * @experimental Experimental in OpenFGA; may change in a minor release.
    156              */
    157             #[Override]
    158             public function getResource(): ?ResourceInterface
    159             {
+   160     2x          return $this->resource;
    161             }
    162
    163             /**
    164              * @inheritDoc
    165              *
    166              * @experimental Experimental in OpenFGA; may change in a minor release.
    167              */
    168             #[Override]
    169             public function getSemantic(): ?EvaluationsSemantic
    170             {
+   171     2x          return $this->semantic;
    172             }
    173
    174             /**
    175              * @inheritDoc
    176              *
    177              * @experimental Experimental in OpenFGA; may change in a minor release.
    178              */
    179             #[Override]
    180             public function getStore(): string
    181             {
+   182     1x          return $this->store;
    183             }
    184
    185             /**
    186              * @inheritDoc
    187              *
    188              * @experimental Experimental in OpenFGA; may change in a minor release.
    189              */
    190             #[Override]
    191             public function getSubject(): ?SubjectInterface
    192             {
+   193     2x          return $this->subject;
    194             }
    195         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

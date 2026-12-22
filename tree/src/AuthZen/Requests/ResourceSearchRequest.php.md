[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [AuthZen](../README.md) / [Requests](README.md) / `ResourceSearchRequest.php`

# `src/AuthZen/Requests/ResourceSearchRequest.php`

**100.0%** of lines covered: 29 of 29.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/AuthZen/Requests/ResourceSearchRequest.php) at `15127cd`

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
     11         use OpenFGA\AuthZen\Models\{ActionInterface, ResourceFilterInterface, SubjectInterface};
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
     22          * Request for an AuthZEN resource search: which resources of a type may this subject perform this action on?
     23          *
     24          * The request is sent to `POST /stores/{store_id}/access/v1/search/resource`. A page token or limit, when given, is
     25          * sent as `page`; a model ID, when given, as the `Openfga-Authorization-Model-Id` header. The SDK fetches one page
     26          * per request: pass the next token of a page to fetch the page after it.
     27          *
     28          * @experimental Experimental in OpenFGA; may change in a minor release.
     29          *
     30          * @see ResourceSearchRequestInterface
     31          * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
     32          */
     33         final readonly class ResourceSearchRequest implements ResourceSearchRequestInterface
     34         {
     35             /**
     36              * @param string                  $store     The store ID
     37              * @param SubjectInterface        $subject   The subject asking for access, for example
     38              *                                           `new Subject('user', 'anne')`
     39              * @param ActionInterface         $action    The action the subject may perform, for example `new Action('viewer')`
     40              * @param ResourceFilterInterface $resource  The type of resource to find, for example
     41              *                                           `new ResourceFilter('document')`
     42              * @param object|null             $context   Values for conditions, for example `(object) ['ip' => '10.0.0.1']`;
     43              *                                           sent as `json_encode()` writes it, as for `check()`
     44              * @param string|null             $pageToken The next token of the previous page, or null for the first page
     45              * @param int|null                $pageLimit The most results the page may hold, from 1 to 1000, or null for the
     46              *                                           server's default
     47              * @param string|null             $model     The authorization model ID, or null for the store's latest model
     48              *
     49              * @throws ClientThrowable          If the store ID or the model ID (when given) is empty, the store ID is "." or
     50              *                                  "..", or the page limit is outside 1 to 1000
     51              * @throws InvalidArgumentException If message translation parameters are invalid
     52              * @throws ReflectionException      If exception location capture fails
     53              *
     54              * @experimental Experimental in OpenFGA; may change in a minor release.
     55              */
     56             public function __construct(
     57                 private string $store,
     58                 private SubjectInterface $subject,
     59                 private ActionInterface $action,
     60                 private ResourceFilterInterface $resource,
     61                 private ?object $context = null,
     62                 private ?string $pageToken = null,
     63                 private ?int $pageLimit = null,
     64                 private ?string $model = null,
     65             ) {
+    66    33x          if ('' === $this->store) {
+    67     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     68                 }
     69
+    70    31x          PathSegment::assertStore($this->store);
     71
+    72    30x          if ('' === $this->model) {
+    73     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
     74                 }
     75
+    76    28x          Paging::assertLimit($this->pageLimit);
     77             }
     78
     79             /**
     80              * @inheritDoc
     81              *
     82              * @experimental Experimental in OpenFGA; may change in a minor release.
     83              */
     84             #[Override]
     85             public function getAction(): ActionInterface
     86             {
+    87     1x          return $this->action;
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
    107             public function getModel(): ?string
    108             {
+   109     2x          return $this->model;
    110             }
    111
    112             /**
    113              * @inheritDoc
    114              *
    115              * @experimental Experimental in OpenFGA; may change in a minor release.
    116              */
    117             #[Override]
    118             public function getPageLimit(): ?int
    119             {
+   120     2x          return $this->pageLimit;
    121             }
    122
    123             /**
    124              * @inheritDoc
    125              *
    126              * @experimental Experimental in OpenFGA; may change in a minor release.
    127              */
    128             #[Override]
    129             public function getPageToken(): ?string
    130             {
+   131     2x          return $this->pageToken;
    132             }
    133
    134             /**
    135              * @inheritDoc
    136              *
    137              * @throws JsonException If the body cannot be encoded as JSON
    138              *
    139              * @experimental Experimental in OpenFGA; may change in a minor release.
    140              */
    141             #[Override]
    142             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
    143             {
+   144    27x          $body = array_filter([
+   145    27x              'subject' => $this->subject->jsonSerialize(),
+   146    27x              'action' => $this->action->jsonSerialize(),
+   147    27x              'resource' => $this->resource->jsonSerialize(),
+   148    27x              'context' => $this->context,
+   149    27x              'page' => Paging::body($this->pageToken, $this->pageLimit),
+   150    27x          ], static fn ($value): bool => null !== $value);
    151
+   152    27x          return new RequestContext(
+   153    27x              method: RequestMethod::POST,
+   154    27x              url: '/stores/' . PathSegment::encode($this->store) . '/access/v1/search/resource',
+   155    27x              body: $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR)),
+   156    27x              headers: null === $this->model ? [] : ['Openfga-Authorization-Model-Id' => $this->model],
+   157    27x              useApiUrl: true,
+   158    27x              resendable: true,
+   159    27x          );
    160             }
    161
    162             /**
    163              * @inheritDoc
    164              *
    165              * @experimental Experimental in OpenFGA; may change in a minor release.
    166              */
    167             #[Override]
    168             public function getResource(): ResourceFilterInterface
    169             {
+   170     1x          return $this->resource;
    171             }
    172
    173             /**
    174              * @inheritDoc
    175              *
    176              * @experimental Experimental in OpenFGA; may change in a minor release.
    177              */
    178             #[Override]
    179             public function getStore(): string
    180             {
+   181     1x          return $this->store;
    182             }
    183
    184             /**
    185              * @inheritDoc
    186              *
    187              * @experimental Experimental in OpenFGA; may change in a minor release.
    188              */
    189             #[Override]
    190             public function getSubject(): SubjectInterface
    191             {
+   192     1x          return $this->subject;
    193             }
    194         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

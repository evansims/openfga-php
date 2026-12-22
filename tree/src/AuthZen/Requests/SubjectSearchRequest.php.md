[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [AuthZen](../README.md) / [Requests](README.md) / `SubjectSearchRequest.php`

# `src/AuthZen/Requests/SubjectSearchRequest.php`

**100.0%** of lines covered: 29 of 29.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/AuthZen/Requests/SubjectSearchRequest.php) at `15127cd`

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
     11         use OpenFGA\AuthZen\Models\{ActionInterface, ResourceInterface, SubjectFilterInterface};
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
     22          * Request for an AuthZEN subject search: which subjects of a type may perform this action on this resource?
     23          *
     24          * The request is sent to `POST /stores/{store_id}/access/v1/search/subject`. A page token or limit, when given, is
     25          * sent as `page`; a model ID, when given, as the `Openfga-Authorization-Model-Id` header. The SDK fetches one page
     26          * per request: pass the next token of a page to fetch the page after it.
     27          *
     28          * @experimental Experimental in OpenFGA; may change in a minor release.
     29          *
     30          * @see SubjectSearchRequestInterface
     31          * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
     32          */
     33         final readonly class SubjectSearchRequest implements SubjectSearchRequestInterface
     34         {
     35             /**
     36              * @param string                 $store     The store ID
     37              * @param ResourceInterface      $resource  The resource the subjects may act on, for example
     38              *                                          `new Resource('document', 'roadmap')`
     39              * @param ActionInterface        $action    The action the subjects may perform, for example `new Action('viewer')`
     40              * @param SubjectFilterInterface $subject   The type of subject to find, for example `new SubjectFilter('user')`
     41              * @param object|null            $context   Values for conditions, for example `(object) ['ip' => '10.0.0.1']`; sent
     42              *                                          as `json_encode()` writes it, as for `check()`
     43              * @param string|null            $pageToken The next token of the previous page, or null for the first page
     44              * @param int|null               $pageLimit The most results the page may hold, from 1 to 1000, or null for the
     45              *                                          server's default
     46              * @param string|null            $model     The authorization model ID, or null for the store's latest model
     47              *
     48              * @throws ClientThrowable          If the store ID or the model ID (when given) is empty, the store ID is "." or
     49              *                                  "..", or the page limit is outside 1 to 1000
     50              * @throws InvalidArgumentException If message translation parameters are invalid
     51              * @throws ReflectionException      If exception location capture fails
     52              *
     53              * @experimental Experimental in OpenFGA; may change in a minor release.
     54              */
     55             public function __construct(
     56                 private string $store,
     57                 private ResourceInterface $resource,
     58                 private ActionInterface $action,
     59                 private SubjectFilterInterface $subject,
     60                 private ?object $context = null,
     61                 private ?string $pageToken = null,
     62                 private ?int $pageLimit = null,
     63                 private ?string $model = null,
     64             ) {
+    65    33x          if ('' === $this->store) {
+    66     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     67                 }
     68
+    69    31x          PathSegment::assertStore($this->store);
     70
+    71    30x          if ('' === $this->model) {
+    72     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
     73                 }
     74
+    75    28x          Paging::assertLimit($this->pageLimit);
     76             }
     77
     78             /**
     79              * @inheritDoc
     80              *
     81              * @experimental Experimental in OpenFGA; may change in a minor release.
     82              */
     83             #[Override]
     84             public function getAction(): ActionInterface
     85             {
+    86     1x          return $this->action;
     87             }
     88
     89             /**
     90              * @inheritDoc
     91              *
     92              * @experimental Experimental in OpenFGA; may change in a minor release.
     93              */
     94             #[Override]
     95             public function getContext(): ?object
     96             {
+    97     2x          return $this->context;
     98             }
     99
    100             /**
    101              * @inheritDoc
    102              *
    103              * @experimental Experimental in OpenFGA; may change in a minor release.
    104              */
    105             #[Override]
    106             public function getModel(): ?string
    107             {
+   108     2x          return $this->model;
    109             }
    110
    111             /**
    112              * @inheritDoc
    113              *
    114              * @experimental Experimental in OpenFGA; may change in a minor release.
    115              */
    116             #[Override]
    117             public function getPageLimit(): ?int
    118             {
+   119     2x          return $this->pageLimit;
    120             }
    121
    122             /**
    123              * @inheritDoc
    124              *
    125              * @experimental Experimental in OpenFGA; may change in a minor release.
    126              */
    127             #[Override]
    128             public function getPageToken(): ?string
    129             {
+   130     2x          return $this->pageToken;
    131             }
    132
    133             /**
    134              * @inheritDoc
    135              *
    136              * @throws JsonException If the body cannot be encoded as JSON
    137              *
    138              * @experimental Experimental in OpenFGA; may change in a minor release.
    139              */
    140             #[Override]
    141             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
    142             {
+   143    27x          $body = array_filter([
+   144    27x              'resource' => $this->resource->jsonSerialize(),
+   145    27x              'action' => $this->action->jsonSerialize(),
+   146    27x              'subject' => $this->subject->jsonSerialize(),
+   147    27x              'context' => $this->context,
+   148    27x              'page' => Paging::body($this->pageToken, $this->pageLimit),
+   149    27x          ], static fn ($value): bool => null !== $value);
    150
+   151    27x          return new RequestContext(
+   152    27x              method: RequestMethod::POST,
+   153    27x              url: '/stores/' . PathSegment::encode($this->store) . '/access/v1/search/subject',
+   154    27x              body: $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR)),
+   155    27x              headers: null === $this->model ? [] : ['Openfga-Authorization-Model-Id' => $this->model],
+   156    27x              useApiUrl: true,
+   157    27x              resendable: true,
+   158    27x          );
    159             }
    160
    161             /**
    162              * @inheritDoc
    163              *
    164              * @experimental Experimental in OpenFGA; may change in a minor release.
    165              */
    166             #[Override]
    167             public function getResource(): ResourceInterface
    168             {
+   169     1x          return $this->resource;
    170             }
    171
    172             /**
    173              * @inheritDoc
    174              *
    175              * @experimental Experimental in OpenFGA; may change in a minor release.
    176              */
    177             #[Override]
    178             public function getStore(): string
    179             {
+   180     1x          return $this->store;
    181             }
    182
    183             /**
    184              * @inheritDoc
    185              *
    186              * @experimental Experimental in OpenFGA; may change in a minor release.
    187              */
    188             #[Override]
    189             public function getSubject(): SubjectFilterInterface
    190             {
+   191     1x          return $this->subject;
    192             }
    193         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

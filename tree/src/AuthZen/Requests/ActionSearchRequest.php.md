[evansims/openfga-php](../../../../README.md) / [src](../../README.md) / [AuthZen](../README.md) / [Requests](README.md) / `ActionSearchRequest.php`

# `src/AuthZen/Requests/ActionSearchRequest.php`

**100.0%** of lines covered: 27 of 27.

[View on GitHub](https://github.com/evansims/openfga-php/blob/ce7156f901bbe67b6e38e62557bc5abd44cbb4e1/src/AuthZen/Requests/ActionSearchRequest.php) at `ce7156f`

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
     11         use OpenFGA\AuthZen\Models\{ResourceInterface, SubjectInterface};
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
     22          * Request for an AuthZEN action search: which actions may this subject perform on this resource?
     23          *
     24          * The request is sent to `POST /stores/{store_id}/access/v1/search/action`. A page token or limit, when given, is
     25          * sent as `page`; a model ID, when given, as the `Openfga-Authorization-Model-Id` header. The SDK fetches one page
     26          * per request: pass the next token of a page to fetch the page after it.
     27          *
     28          * @experimental Experimental in OpenFGA; may change in a minor release.
     29          *
     30          * @see ActionSearchRequestInterface
     31          * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
     32          */
     33         final readonly class ActionSearchRequest implements ActionSearchRequestInterface
     34         {
     35             /**
     36              * @param string            $store     The store ID
     37              * @param SubjectInterface  $subject   The subject asking for access, for example `new Subject('user', 'bob')`
     38              * @param ResourceInterface $resource  The resource to act on, for example `new Resource('document', 'roadmap')`
     39              * @param object|null       $context   Values for conditions, for example `(object) ['ip' => '10.0.0.1']`; sent as
     40              *                                     `json_encode()` writes it, as for `check()`
     41              * @param string|null       $pageToken The next token of the previous page, or null for the first page
     42              * @param int|null          $pageLimit The most results the page may hold, from 1 to 1000, or null for the
     43              *                                     server's default
     44              * @param string|null       $model     The authorization model ID, or null for the store's latest model
     45              *
     46              * @throws ClientThrowable          If the store ID or the model ID (when given) is empty, the store ID is "." or
     47              *                                  "..", or the page limit is outside 1 to 1000
     48              * @throws InvalidArgumentException If message translation parameters are invalid
     49              * @throws ReflectionException      If exception location capture fails
     50              *
     51              * @experimental Experimental in OpenFGA; may change in a minor release.
     52              */
     53             public function __construct(
     54                 private string $store,
     55                 private SubjectInterface $subject,
     56                 private ResourceInterface $resource,
     57                 private ?object $context = null,
     58                 private ?string $pageToken = null,
     59                 private ?int $pageLimit = null,
     60                 private ?string $model = null,
     61             ) {
+    62    33x          if ('' === $this->store) {
+    63     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     64                 }
     65
+    66    31x          PathSegment::assertStore($this->store);
     67
+    68    30x          if ('' === $this->model) {
+    69     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
     70                 }
     71
+    72    28x          Paging::assertLimit($this->pageLimit);
     73             }
     74
     75             /**
     76              * @inheritDoc
     77              *
     78              * @experimental Experimental in OpenFGA; may change in a minor release.
     79              */
     80             #[Override]
     81             public function getContext(): ?object
     82             {
+    83     2x          return $this->context;
     84             }
     85
     86             /**
     87              * @inheritDoc
     88              *
     89              * @experimental Experimental in OpenFGA; may change in a minor release.
     90              */
     91             #[Override]
     92             public function getModel(): ?string
     93             {
+    94     2x          return $this->model;
     95             }
     96
     97             /**
     98              * @inheritDoc
     99              *
    100              * @experimental Experimental in OpenFGA; may change in a minor release.
    101              */
    102             #[Override]
    103             public function getPageLimit(): ?int
    104             {
+   105     2x          return $this->pageLimit;
    106             }
    107
    108             /**
    109              * @inheritDoc
    110              *
    111              * @experimental Experimental in OpenFGA; may change in a minor release.
    112              */
    113             #[Override]
    114             public function getPageToken(): ?string
    115             {
+   116     2x          return $this->pageToken;
    117             }
    118
    119             /**
    120              * @inheritDoc
    121              *
    122              * @throws JsonException If the body cannot be encoded as JSON
    123              *
    124              * @experimental Experimental in OpenFGA; may change in a minor release.
    125              */
    126             #[Override]
    127             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
    128             {
+   129    26x          $body = array_filter([
+   130    26x              'subject' => $this->subject->jsonSerialize(),
+   131    26x              'resource' => $this->resource->jsonSerialize(),
+   132    26x              'context' => $this->context,
+   133    26x              'page' => Paging::body($this->pageToken, $this->pageLimit),
+   134    26x          ], static fn ($value): bool => null !== $value);
    135
+   136    26x          return new RequestContext(
+   137    26x              method: RequestMethod::POST,
+   138    26x              url: '/stores/' . PathSegment::encode($this->store) . '/access/v1/search/action',
+   139    26x              body: $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR)),
+   140    26x              headers: null === $this->model ? [] : ['Openfga-Authorization-Model-Id' => $this->model],
+   141    26x              useApiUrl: true,
+   142    26x              resendable: true,
+   143    26x          );
    144             }
    145
    146             /**
    147              * @inheritDoc
    148              *
    149              * @experimental Experimental in OpenFGA; may change in a minor release.
    150              */
    151             #[Override]
    152             public function getResource(): ResourceInterface
    153             {
+   154     1x          return $this->resource;
    155             }
    156
    157             /**
    158              * @inheritDoc
    159              *
    160              * @experimental Experimental in OpenFGA; may change in a minor release.
    161              */
    162             #[Override]
    163             public function getStore(): string
    164             {
+   165     1x          return $this->store;
    166             }
    167
    168             /**
    169              * @inheritDoc
    170              *
    171              * @experimental Experimental in OpenFGA; may change in a minor release.
    172              */
    173             #[Override]
    174             public function getSubject(): SubjectInterface
    175             {
+   176     1x          return $this->subject;
    177             }
    178         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

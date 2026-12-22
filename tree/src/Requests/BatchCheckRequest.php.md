[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `BatchCheckRequest.php`

# `src/Requests/BatchCheckRequest.php`

**100.0%** of lines covered: 22 of 22.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Requests/BatchCheckRequest.php) at `693d5ea`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-16 | no change | 100.0% | [#159 feat: request parity with OpenFGA v1.23.1](https://github.com/evansims/openfga-php/pull/159) |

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
     12         use OpenFGA\Models\Collections\BatchCheckItemsInterface;
     13         use OpenFGA\Models\Enums\Consistency;
     14         use OpenFGA\Network\{RequestContext, RequestMethod};
     15         use OpenFGA\Translation\Translator;
     16         use Override;
     17         use Psr\Http\Message\StreamFactoryInterface;
     18         use ReflectionException;
     19
     20         /**
     21          * Request for performing multiple authorization checks in a single batch.
     22          *
     23          * This request allows checking multiple user-object relationships simultaneously
     24          * for better performance when multiple authorization decisions are needed.
     25          * Each check in the batch has a correlation ID to map results back to the
     26          * original requests.
     27          *
     28          * @see BatchCheckRequestInterface For the complete API specification
     29          * @see https://openfga.dev/docs/api#/Relationship%20Queries/BatchCheck
     30          */
     31         final readonly class BatchCheckRequest implements BatchCheckRequestInterface
     32         {
     33             /**
     34              * @param string                   $store       The store ID
     35              * @param string|null              $model       The authorization model ID, or null for the store's latest model
     36              * @param BatchCheckItemsInterface $checks      The batch check items
     37              * @param Consistency|null         $consistency The consistency level for every check, or null for the default
     38              *
     39              * @throws ClientThrowable          If the store ID is empty, "." or "..", or the model ID is an empty string
     40              * @throws InvalidArgumentException If message translation parameters are invalid
     41              * @throws ReflectionException      If exception location capture fails
     42              */
     43             public function __construct(
     44                 private string $store,
     45                 private ?string $model,
     46                 private BatchCheckItemsInterface $checks,
     47                 private ?Consistency $consistency = null,
     48             ) {
+    49    28x          if ('' === $this->store) {
+    50     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY), ]);
     51                 }
     52
+    53    27x          PathSegment::assertStore($this->store);
     54
+    55    26x          if ('' === $this->model) {
+    56     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY), ]);
     57                 }
     58
+    59    24x          if (0 === $this->checks->count()) {
+    60     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::INVALID_BATCH_CHECK_EMPTY), ]);
     61                 }
     62             }
     63
     64             /**
     65              * @inheritDoc
     66              */
     67             #[Override]
     68             public function getChecks(): BatchCheckItemsInterface
     69             {
+    70     1x          return $this->checks;
     71             }
     72
     73             /**
     74              * @inheritDoc
     75              */
     76             #[Override]
     77             public function getConsistency(): ?Consistency
     78             {
+    79     1x          return $this->consistency;
     80             }
     81
     82             /**
     83              * @inheritDoc
     84              */
     85             #[Override]
     86             public function getModel(): ?string
     87             {
+    88     2x          return $this->model;
     89             }
     90
     91             /**
     92              * @inheritDoc
     93              */
     94             #[Override]
     95             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
     96             {
+    97    28x          $body = array_filter([
+    98    28x              'authorization_model_id' => $this->model,
+    99    28x              'checks' => $this->checks->jsonSerialize(),
+   100    28x              'consistency' => $this->consistency?->value,
+   101    28x          ], static fn ($value): bool => null !== $value);
    102
+   103    28x          $stream = $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR));
    104
+   105    28x          return new RequestContext(
+   106    28x              method: RequestMethod::POST,
+   107    28x              url: '/stores/' . PathSegment::encode($this->store) . '/batch-check',
+   108    28x              body: $stream,
+   109    28x              resendable: true,
+   110    28x          );
    111             }
    112         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

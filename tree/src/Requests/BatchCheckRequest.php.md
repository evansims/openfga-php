[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `BatchCheckRequest.php`

# `src/Requests/BatchCheckRequest.php`

**100.0%** of lines covered: 22 of 22.

[View on GitHub](https://github.com/evansims/openfga-php/blob/30d9d7c7fbfc832435c220d05ad46545c90427a9/src/Requests/BatchCheckRequest.php) at `30d9d7c`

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
     39              * @throws ClientThrowable          If the store ID is empty, "." or "..", the model ID is an empty string, or there
     40              *                                  is no check
     41              * @throws InvalidArgumentException If message translation parameters are invalid
     42              * @throws ReflectionException      If exception location capture fails
     43              */
     44             public function __construct(
     45                 private string $store,
     46                 private ?string $model,
     47                 private BatchCheckItemsInterface $checks,
     48                 private ?Consistency $consistency = null,
     49             ) {
+    50    29x          if ('' === $this->store) {
+    51     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY), ]);
     52                 }
     53
+    54    28x          PathSegment::assertStore($this->store);
     55
+    56    27x          if ('' === $this->model) {
+    57     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY), ]);
     58                 }
     59
+    60    25x          if (0 === $this->checks->count()) {
+    61     2x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::INVALID_BATCH_CHECK_EMPTY), ]);
     62                 }
     63             }
     64
     65             /**
     66              * @inheritDoc
     67              */
     68             #[Override]
     69             public function getChecks(): BatchCheckItemsInterface
     70             {
+    71     1x          return $this->checks;
     72             }
     73
     74             /**
     75              * @inheritDoc
     76              */
     77             #[Override]
     78             public function getConsistency(): ?Consistency
     79             {
+    80     1x          return $this->consistency;
     81             }
     82
     83             /**
     84              * @inheritDoc
     85              */
     86             #[Override]
     87             public function getModel(): ?string
     88             {
+    89     2x          return $this->model;
     90             }
     91
     92             /**
     93              * @inheritDoc
     94              */
     95             #[Override]
     96             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
     97             {
+    98    29x          $body = array_filter([
+    99    29x              'authorization_model_id' => $this->model,
+   100    29x              'checks' => $this->checks->jsonSerialize(),
+   101    29x              'consistency' => $this->consistency?->value,
+   102    29x          ], static fn ($value): bool => null !== $value);
    103
+   104    29x          $stream = $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR));
    105
+   106    29x          return new RequestContext(
+   107    29x              method: RequestMethod::POST,
+   108    29x              url: '/stores/' . PathSegment::encode($this->store) . '/batch-check',
+   109    29x              body: $stream,
+   110    29x              resendable: true,
+   111    29x          );
    112             }
    113         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

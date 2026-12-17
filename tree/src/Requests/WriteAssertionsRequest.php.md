[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `WriteAssertionsRequest.php`

# `src/Requests/WriteAssertionsRequest.php`

**100.0%** of lines covered: 17 of 17.

[View on GitHub](https://github.com/evansims/openfga-php/blob/3e3e6b4db0466c6a253835d5cd7c16b6f6e3e693/src/Requests/WriteAssertionsRequest.php) at `3e3e6b4`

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
     13         use OpenFGA\Models\Collections\AssertionsInterface;
     14         use OpenFGA\Network\{RequestContext, RequestMethod};
     15         use OpenFGA\Translation\Translator;
     16         use Override;
     17         use Psr\Http\Message\StreamFactoryInterface;
     18         use ReflectionException;
     19
     20         /**
     21          * Request for writing test assertions to validate authorization model behavior.
     22          *
     23          * This request stores test assertions that define expected authorization outcomes
     24          * for specific scenarios. Assertions are used to validate that authorization models
     25          * behave correctly and can be run as part of testing and validation workflows.
     26          *
     27          * @see WriteAssertionsRequestInterface For the complete API specification
     28          * @see https://openfga.dev/docs/api#/Assertions/WriteAssertions Write assertions API endpoint
     29          */
     30         final readonly class WriteAssertionsRequest implements WriteAssertionsRequestInterface
     31         {
     32             /**
     33              * Create a new assertions writing request.
     34              *
     35              * @param AssertionsInterface $assertions The collection of assertions to write
     36              * @param string              $store      The ID of the store to write assertions to
     37              * @param string              $model      The ID of the authorization model to write assertions for
     38              *
     39              * @throws ClientThrowable          If the store ID or model ID is empty, "." or ".."
     40              * @throws InvalidArgumentException If message translation parameters are invalid
     41              * @throws ReflectionException      If exception location capture fails
     42              */
     43             public function __construct(
     44                 private AssertionsInterface $assertions,
     45                 private string $store,
     46                 private string $model,
     47             ) {
+    48    20x          if ('' === $this->store) {
+    49     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     50                 }
     51
+    52    19x          PathSegment::assertStore($this->store);
     53
+    54    18x          if ('' === $this->model) {
+    55     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
     56                 }
     57
+    58    17x          PathSegment::assertModel($this->model);
     59             }
     60
     61             /**
     62              * @inheritDoc
     63              */
     64             #[Override]
     65             public function getAssertions(): AssertionsInterface
     66             {
+    67     2x          return $this->assertions;
     68             }
     69
     70             /**
     71              * @inheritDoc
     72              */
     73             #[Override]
     74             public function getModel(): string
     75             {
+    76     2x          return $this->model;
     77             }
     78
     79             /**
     80              * @inheritDoc
     81              *
     82              * @throws JsonException
     83              */
     84             #[Override]
     85             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
     86             {
+    87    10x          $body = ['assertions' => $this->assertions->jsonSerialize()];
     88
+    89    10x          $stream = $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR));
     90
+    91    10x          return new RequestContext(
+    92    10x              method: RequestMethod::PUT,
+    93    10x              url: '/stores/' . PathSegment::encode($this->store) . '/assertions/' . PathSegment::encode($this->model),
+    94    10x              body: $stream,
+    95    10x              resendable: true,
+    96    10x          );
     97             }
     98
     99             /**
    100              * @inheritDoc
    101              */
    102             #[Override]
    103             public function getStore(): string
    104             {
+   105     3x          return $this->store;
    106             }
    107         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>

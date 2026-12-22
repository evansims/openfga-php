[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Requests](README.md) / `CreateAuthorizationModelRequest.php`

# `src/Requests/CreateAuthorizationModelRequest.php`

**100.0%** of lines covered: 23 of 23.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/Requests/CreateAuthorizationModelRequest.php) at `15127cd`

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
     10         use JsonException;
     11         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
     12         use OpenFGA\Messages;
     13         use OpenFGA\Models\Collections\{ConditionsInterface, TypeDefinitionsInterface};
     14         use OpenFGA\Models\Enums\SchemaVersion;
     15         use OpenFGA\Network\{RequestContext, RequestMethod};
     16         use OpenFGA\Translation\Translator;
     17         use Override;
     18         use Psr\Http\Message\StreamFactoryInterface;
     19         use ReflectionException;
     20
     21         /**
     22          * Request for creating a new authorization model in OpenFGA.
     23          *
     24          * Authorization models define the permission structure for your application,
     25          * including object types, relationships, and how permissions are computed.
     26          * Models are immutable once created and identified by a unique ID.
     27          *
     28          * @see CreateAuthorizationModelRequestInterface For the complete API specification
     29          * @see https://openfga.dev/docs/api#/Authorization%20Models/WriteAuthorizationModel Authorization model creation API endpoint
     30          */
     31         final readonly class CreateAuthorizationModelRequest implements CreateAuthorizationModelRequestInterface
     32         {
     33             /**
     34              * @param string                   $store           The store ID
     35              * @param TypeDefinitionsInterface $typeDefinitions Type definitions
     36              * @param SchemaVersion            $schemaVersion   Schema version
     37              * @param ?ConditionsInterface     $conditions      Conditions (optional)
     38              *
     39              * @throws ClientThrowable          If the store ID is empty, "." or ".."
     40              * @throws InvalidArgumentException If message translation parameters are invalid
     41              * @throws ReflectionException      If exception location capture fails
     42              */
     43             public function __construct(
     44                 private string $store,
     45                 private TypeDefinitionsInterface $typeDefinitions,
     46                 private SchemaVersion $schemaVersion = SchemaVersion::V1_1,
     47                 private ?ConditionsInterface $conditions = null,
     48             ) {
+    49    15x          if ('' === $this->store) {
+    50     1x              throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
     51                 }
     52
+    53    14x          PathSegment::assertStore($this->store);
     54             }
     55
     56             /**
     57              * @inheritDoc
     58              */
     59             #[Override]
     60             public function getConditions(): ?ConditionsInterface
     61             {
+    62    19x          return $this->conditions;
     63             }
     64
     65             /**
     66              * @inheritDoc
     67              *
     68              * @throws JsonException
     69              */
     70             #[Override]
     71             public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
     72             {
+    73    17x          $conditions = null;
+    74    17x          $conditionsCollection = $this->getConditions();
     75
+    76    17x          if ($conditionsCollection instanceof ConditionsInterface && 0 < $conditionsCollection->count()) {
+    77     2x              $conditions = $conditionsCollection->jsonSerialize();
     78                 }
     79
+    80    17x          $body = array_filter([
+    81    17x              'schema_version' => $this->getSchemaVersion()->value,
+    82    17x              'type_definitions' => $this->getTypeDefinitions()->jsonSerialize(),
+    83    17x              'conditions' => $conditions,
+    84    17x          ], static fn ($value): bool => null !== $value);
     85
+    86    17x          $stream = $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR));
     87
+    88    17x          return new RequestContext(
+    89    17x              method: RequestMethod::POST,
+    90    17x              url: '/stores/' . PathSegment::encode($this->store) . '/authorization-models',
+    91    17x              body: $stream,
+    92    17x              maxResponseBytes: RequestContext::SMALL_RESPONSE_BYTES,
+    93    17x          );
     94             }
     95
     96             /**
     97              * @inheritDoc
     98              */
     99             #[Override]
    100             public function getSchemaVersion(): SchemaVersion
    101             {
+   102    19x          return $this->schemaVersion;
    103             }
    104
    105             /**
    106              * @inheritDoc
    107              */
    108             #[Override]
    109             public function getStore(): string
    110             {
+   111     2x          return $this->store;
    112             }
    113
    114             /**
    115              * @inheritDoc
    116              */
    117             #[Override]
    118             public function getTypeDefinitions(): TypeDefinitionsInterface
    119             {
+   120    19x          return $this->typeDefinitions;
    121             }
    122         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
